<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Term;
use App\Models\User;
use App\Services\Admin\ContentChecklist;
use App\Services\Admin\ContentSchema;
use App\Services\Admin\ContentWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function __construct(
        private readonly ContentWriter $writer,
        private readonly ContentChecklist $checklist,
    ) {}

    public function index(Request $request, string $type): View
    {
        $this->ensureType($type);

        $modelClass = Content::modelClassForType($type);
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $items = $modelClass::query()
            ->with(['featuredImage', 'terms'])
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
            ))
            ->when(in_array($status, ['publish', 'draft'], true), fn ($query) => $query->where('status', $status))
            ->orderByDesc('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.contents.index', [
            'type' => $type,
            'typeLabel' => Content::TYPE_LABELS[$type] ?? ucfirst($type),
            'items' => $items,
            'search' => $search,
            'status' => $status,
            'counts' => Content::query()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
        ]);
    }

    public function create(Request $request, string $type): View
    {
        $this->ensureType($type);

        $modelClass = Content::modelClassForType($type);
        $content = new $modelClass;
        $content->type = $type;
        $content->status = 'publish';
        $content->author_id = $request->user()->id;
        $content->menu_order = 0;

        return view('admin.contents.form', $this->formData($content));
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $this->ensureType($type);

        $modelClass = Content::modelClassForType($type);
        $content = new $modelClass;
        $content->type = $type;

        $this->saveFromRequest($request, $content);

        return redirect()
            ->route('admin.contents.edit', [$type, $content->id])
            ->with('status', 'Created "'.$content->title.'".');
    }

    public function edit(string $type, int $id): View
    {
        $this->ensureType($type);

        return view('admin.contents.form', $this->formData($this->findContent($type, $id)));
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $this->ensureType($type);

        $content = $this->findContent($type, $id);
        $this->saveFromRequest($request, $content);

        return redirect()
            ->route('admin.contents.edit', [$type, $content->id])
            ->with('status', 'Changes saved.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $this->ensureType($type);

        $content = $this->findContent($type, $id);
        $title = $content->title;
        $this->writer->delete($content);

        return redirect()
            ->route('admin.contents.index', $type)
            ->with('status', 'Deleted "'.$title.'".');
    }

    protected function saveFromRequest(Request $request, Content $content): void
    {
        $type = (string) $content->type;

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255',
                Rule::unique('contents', 'slug')->where('type', $type)->ignore($content->id),
            ],
            'status' => ['required', Rule::in(['publish', 'draft'])],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string'],
            'view' => ['nullable', 'string', Rule::in(array_keys(ContentSchema::PAGE_VIEWS))],
            'author_id' => ['nullable', 'integer', 'exists:users,id'],
            'featured_image_id' => ['nullable', 'integer', 'exists:media,id'],
            'menu_order' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'published_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
            'canonical_url' => ['nullable', 'url', 'max:2048'],
            'robots_noindex' => ['nullable', 'boolean'],
            'robots_nofollow' => ['nullable', 'boolean'],
            'meta' => ['nullable', 'array'],
            'faqs' => ['nullable', 'array'],
            'faqs.*.question' => ['nullable', 'string', 'max:500'],
            'faqs.*.answer' => ['nullable', 'string'],
            'terms' => ['nullable', 'array'],
            'terms.*' => ['integer'],
        ]);

        $attributes = [
            'title' => $data['title'],
            'slug' => $data['slug'] ?? null,
            'status' => $data['status'],
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'] ?? null,
            'author_id' => $data['author_id'] ?? $content->author_id ?? $request->user()->id,
            'featured_image_id' => $data['featured_image_id'] ?? null,
            'menu_order' => (int) ($data['menu_order'] ?? 0),
            'published_at' => ! empty($data['published_at']) ? Carbon::parse($data['published_at']) : null,
            'modified_at' => now(),
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'canonical_url' => $data['canonical_url'] ?? null,
            'robots_noindex' => $request->boolean('robots_noindex'),
            'robots_nofollow' => $request->boolean('robots_nofollow'),
        ];

        if ($type === 'page') {
            $attributes['view'] = $data['view'] ?? null;
        }

        $this->writer->save(
            $content,
            $attributes,
            $data['meta'] ?? [],
            $data['faqs'] ?? [],
            $data['terms'] ?? []
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function formData(Content $content): array
    {
        $type = (string) $content->type;
        $taxonomies = ContentSchema::taxonomiesFor($type);

        return [
            'content' => $content,
            'type' => $type,
            'typeLabel' => Content::TYPE_LABELS[$type] ?? ucfirst($type),
            'sections' => ContentSchema::sectionsFor($content),
            'taxonomyTerms' => $taxonomies === []
                ? collect()
                : Term::query()->whereIn('taxonomy', $taxonomies)->orderBy('name')->get()->groupBy('taxonomy'),
            'selectedTermIds' => $content->exists
                ? $content->terms()->pluck('terms.id')->map(static fn ($id) => (string) $id)->all()
                : [],
            'faqRows' => $content->exists ? $content->faqs()->get() : collect(),
            'checklist' => $this->checklist->for($content),
            'authors' => User::query()->orderBy('name')->get(['id', 'name']),
            'pageViews' => ContentSchema::PAGE_VIEWS,
            'action' => $content->exists
                ? route('admin.contents.update', [$type, $content->id])
                : route('admin.contents.store', $type),
        ];
    }

    protected function findContent(string $type, int $id): Content
    {
        $modelClass = Content::modelClassForType($type);
        abort_if($modelClass === null, 404);

        return $modelClass::query()->findOrFail($id);
    }

    protected function ensureType(string $type): void
    {
        abort_unless(array_key_exists($type, Content::TYPE_MODELS), 404);
    }
}
