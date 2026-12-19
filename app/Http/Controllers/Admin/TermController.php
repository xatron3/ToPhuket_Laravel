<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TermController extends Controller
{
    /**
     * @var array<string, string>
     */
    public const TAXONOMIES = [
        'category' => 'Categories',
        'post_tag' => 'Tags',
        'location-type' => 'Location types',
        'bar_type' => 'Bar types',
    ];

    public function index(Request $request): View
    {
        $taxonomy = (string) $request->query('taxonomy', '');
        $search = trim((string) $request->query('q', ''));

        $items = Term::query()
            ->withCount('contents')
            ->when(array_key_exists($taxonomy, self::TAXONOMIES), fn ($query) => $query->where('taxonomy', $taxonomy))
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
            ))
            ->orderBy('taxonomy')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.terms.index', [
            'items' => $items,
            'taxonomy' => $taxonomy,
            'search' => $search,
            'taxonomies' => self::TAXONOMIES,
            'counts' => Term::query()->selectRaw('taxonomy, count(*) as total')->groupBy('taxonomy')->pluck('total', 'taxonomy'),
        ]);
    }

    public function create(Request $request): View
    {
        $term = new Term(['taxonomy' => (string) $request->query('taxonomy', 'category')]);

        return view('admin.terms.form', $this->formData($term));
    }

    public function store(Request $request): RedirectResponse
    {
        $term = new Term;
        $this->saveFromRequest($request, $term);

        return redirect()
            ->route('admin.terms.index', ['taxonomy' => $term->taxonomy])
            ->with('status', 'Term created.');
    }

    public function edit(int $id): View
    {
        return view('admin.terms.form', $this->formData(Term::query()->findOrFail($id)));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $term = Term::query()->findOrFail($id);
        $this->saveFromRequest($request, $term);

        return redirect()
            ->route('admin.terms.edit', $term->id)
            ->with('status', 'Term updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $term = Term::query()->findOrFail($id);
        $taxonomy = $term->taxonomy;

        $term->contents()->detach();
        $term->delete();

        return redirect()
            ->route('admin.terms.index', ['taxonomy' => $taxonomy])
            ->with('status', 'Term deleted.');
    }

    protected function saveFromRequest(Request $request, Term $term): void
    {
        $data = $request->validate([
            'taxonomy' => ['required', Rule::in(array_keys(self::TAXONOMIES))],
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer', 'exists:terms,id'],
        ]);

        $term->fill($data);

        if (blank($term->slug)) {
            $term->slug = $this->uniqueSlug((string) $term->taxonomy, (string) $term->name, $term->id);
        }

        if ($term->parent_id && (int) $term->parent_id === (int) $term->id) {
            $term->parent_id = null;
        }

        $term->save();
    }

    protected function uniqueSlug(string $taxonomy, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'term';
        $slug = $base;
        $suffix = 2;

        while (Term::query()
            ->where('taxonomy', $taxonomy)
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(Term $term): array
    {
        return [
            'term' => $term,
            'taxonomies' => self::TAXONOMIES,
            'parents' => Term::query()
                ->where('taxonomy', $term->taxonomy ?: 'category')
                ->when($term->exists, fn ($query) => $query->where('id', '!=', $term->id))
                ->orderBy('name')
                ->get(['id', 'name']),
            'action' => $term->exists
                ? route('admin.terms.update', $term->id)
                : route('admin.terms.store'),
        ];
    }
}
