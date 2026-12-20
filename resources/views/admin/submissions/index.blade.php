@extends('admin.layout')

@section('title', 'Messages')
@section('breadcrumb', 'Audience / Messages')

@section('content')
    <x-admin.page-header title="Contact messages" description="Submissions sent through the contact form." />

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.submissions.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            <div class="relative min-w-[220px] flex-1">
                <label for="submission-search" class="sr-only">Search messages</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="submission-search" type="search" name="q" value="{{ $search }}" placeholder="Name, email or message&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($search !== '')
                <a href="{{ route('admin.submissions.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                            <td class="hidden px-5 py-3 md:table-cell">
                                <x-admin.badge tone="slate">{{ $submission->source ?: 'contact-form' }}</x-admin.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $submission->created_at?->format('M j, Y H:i') }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.submissions.show', $submission->id)" variant="secondary" size="sm" icon="fa-eye">View</x-admin.button>
                                    <form method="POST" action="{{ route('admin.submissions.destroy', $submission->id) }}" data-confirm="Delete this message?">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete message" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6">
                                <x-admin.empty icon="fa-inbox" title="No messages found" description="New contact form submissions will appear here." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection
