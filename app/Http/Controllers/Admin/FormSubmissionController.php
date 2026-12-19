<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = FormSubmission::query()
            ->when($search !== '', fn ($query) => $query->where(
                fn ($inner) => $inner->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
            ))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.submissions.index', [
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function show(int $id): View
    {
        return view('admin.submissions.show', [
            'submission' => FormSubmission::query()->findOrFail($id),
        ]);
    }

    public function destroy(int $id): RedirectResponse
    {
        FormSubmission::query()->findOrFail($id)->delete();

        return redirect()->route('admin.submissions.index')->with('status', 'Message deleted.');
    }
}
