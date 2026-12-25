<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RedirectController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Redirect::query()
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('from_path', 'like', "%{$search}%")
                    ->orWhere('to_path', 'like', "%{$search}%")
            ))
            ->orderBy('from_path')
            ->paginate(25)
            ->withQueryString();

        return view('admin.redirects.index', [
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        // Prefilled when the form is opened from an entry in the 404 log.
        $fromPath = trim((string) $request->query('from_path', ''));

        return view('admin.redirects.form', [
            'redirect' => new Redirect([
                'status_code' => 301,
                'from_path' => $fromPath !== '' ? Redirect::normalizePath($fromPath) : null,
            ]),
            'action' => route('admin.redirects.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $redirect = new Redirect;
        $this->saveFromRequest($request, $redirect);

        return redirect()->route('admin.redirects.index')->with('status', 'Redirect created.');
    }

    public function edit(int $id): View
    {
        $redirect = Redirect::query()->findOrFail($id);

        return view('admin.redirects.form', [
            'redirect' => $redirect,
            'action' => route('admin.redirects.update', $redirect->id),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $redirect = Redirect::query()->findOrFail($id);
        $this->saveFromRequest($request, $redirect);

        return redirect()->route('admin.redirects.edit', $redirect->id)->with('status', 'Redirect updated.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Redirect::query()->findOrFail($id)->delete();

        return redirect()->route('admin.redirects.index')->with('status', 'Redirect deleted.');
    }

    protected function saveFromRequest(Request $request, Redirect $redirect): void
    {
        $data = $request->validate([
            'from_path' => ['required', 'string', 'max:2048'],
            'to_path' => ['required', 'string', 'max:2048', 'regex:/^\/.*$/'],
            'status_code' => ['required', Rule::in([301, 302, 307, 308])],
        ], [
            'to_path.regex' => 'The destination must start with a forward slash, e.g. /new-page/.',
        ]);

        $data['from_path'] = Redirect::normalizePath($data['from_path']);
        $data['to_path'] = Redirect::normalizePath($data['to_path']);

        $duplicate = Redirect::query()
            ->where('from_path', $data['from_path'])
            ->when($redirect->exists, fn ($query) => $query->where('id', '!=', $redirect->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'from_path' => 'A redirect from this path already exists.',
            ]);
        }

        $redirect->fill($data)->save();

        // A redirect for a logged missing page resolves its 404 log entry.
        NotFoundLog::query()->where('path', $redirect->from_path)->delete();
    }
}
