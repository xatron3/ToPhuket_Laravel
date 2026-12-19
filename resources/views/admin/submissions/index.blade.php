@extends('admin.layout')

@section('title', 'Messages')

@section('content')
    <div class="space-y-5">
        <div>
            <h2 class="font-display text-2xl font-bold text-brand-900">Contact messages</h2>
            <p class="mt-1 text-sm text-slate-500">Submissions sent through the contact form.</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <form method="GET" action="{{ route('admin.submissions.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
                <div class="min-w-[200px] flex-1">
                    <label for="submission-search" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Search</label>
                    <input id="submission-search" type="search" name="q" value="{{ $search }}" placeholder="Name, email or message..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
                </button>
                @if($search !== '')
                    <a href="{{ route('admin.submissions.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">From</th>
                            <th class="px-5 py-3 font-semibold">Message</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Source</th>
                            <th class="px-5 py-3 font-semibold">Received</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $submission)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.submissions.show', $submission->id) }}" class="font-medium text-brand-800 transition hover:text-accent">{{ $submission->name ?: 'Unknown sender' }}</a>
                                    <p class="text-xs text-slate-500">{{ $submission->email }}</p>
                                </td>
                                <td class="max-w-md px-5 py-3 text-slate-600">
                                    <a href="{{ route('admin.submissions.show', $submission->id) }}" class="line-clamp-2">{{ $submission->message }}</a>
                                </td>
                                <td class="hidden px-5 py-3 text-xs text-slate-500 md:table-cell">{{ $submission->source ?: 'contact-form' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $submission->created_at?->format('M j, Y H:i') }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.submissions.show', $submission->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i> View
                                        </a>
                                        <form method="POST" action="{{ route('admin.submissions.destroy', $submission->id) }}" data-confirm="Delete this message?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete message">
                                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No messages found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])
    </div>
@endsection
