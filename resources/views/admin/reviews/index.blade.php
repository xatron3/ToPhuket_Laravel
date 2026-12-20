@extends('admin.layout')

@section('title', 'Reviews')
@section('breadcrumb', 'Audience / Reviews')

@section('content')
    @php
        $statusTones = ['pending' => 'amber', 'approved' => 'emerald', 'rejected' => 'rose'];
        $hasFilters = $filters['status'] !== '' || $filters['source'] !== '' || $filters['type'] !== '' || $filters['q'] !== '';
        $selectClass = 'rounded-xl border border-slate-200 bg-white px-3 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    @endphp

    <x-admin.page-header title="Reviews" :description="'Moderate member reviews and imported external reviews. '.$pendingCount.' waiting for moderation.'">
        <x-admin.button :href="route('admin.reviews.google.index')" variant="secondary" icon="fa-brands fa-google">Google reviews</x-admin.button>
    </x-admin.page-header>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4" data-auto-submit>
            <div class="relative min-w-[220px] flex-1">
                <label for="review-search" class="sr-only">Search reviews</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="review-search" type="search" name="q" value="{{ $filters['q'] }}" placeholder="Reviewer, place or review text&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <select name="status" aria-label="Status" class="{{ $selectClass }}">
                <option value="">All statuses</option>
                @foreach($statusLabels as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="source" aria-label="Source" class="{{ $selectClass }}">
                <option value="">All sources</option>
                @foreach($sourceLabels as $key => $label)
                    <option value="{{ $key }}" @selected($filters['source'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="type" aria-label="Place type" class="{{ $selectClass }}">
                <option value="">All place types</option>
                @foreach($types as $key => $label)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($hasFilters)
                <a href="{{ route('admin.reviews.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Reviewer</th>
                        <th class="px-5 py-3 font-semibold">Place</th>
                        <th class="px-5 py-3 font-semibold">Rating</th>
                        <th class="px-5 py-3 font-semibold">Review</th>
                        <th class="px-5 py-3 font-semibold">Source</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $review)
                        <tr class="align-top transition hover:bg-brand-50/40">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2.5">
                                    @if($review->user?->avatar)
                                        <img src="{{ $review->user->avatar->url('thumbnail') }}" alt="" width="32" height="32" class="h-8 w-8 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-50 font-ui text-[11px] font-semibold text-brand-700">{{ $review->authorInitials() }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-brand-800">{{ $review->authorName() }}</p>
                                        <p class="truncate text-xs text-slate-500">{{ $review->user?->email ?: ($review->author_url ?: 'External reviewer') }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $review->reviewedAt()?->format('j M Y') }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                @if($review->content)
                                    <a href="{{ route('admin.contents.edit', [$review->content->type, $review->content->id]) }}" class="font-medium text-brand-800 transition hover:text-accent">{{ $review->content->title }}</a>
                                    <p class="font-ui text-[11px] uppercase tracking-wider text-slate-400">{{ $review->content->typeLabel() }}</p>
                                @else
                                    <span class="text-slate-400">Removed</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="flex items-center gap-0.5" aria-label="Rated {{ $review->rating }} out of 5">
                                    @for($star = 1; $star <= 5; $star++)
                                        <i class="fa-solid fa-star text-[11px] {{ $star <= $review->rating ? 'text-sun' : 'text-slate-200' }}" aria-hidden="true"></i>
                                    @endfor
                                </span>
                            </td>
                            <td class="max-w-[320px] px-5 py-3">
                                @if($review->title)
                                    <p class="line-clamp-1 font-medium text-brand-800">{{ $review->title }}</p>
                                @endif
                                <p class="line-clamp-2 text-[13px] leading-relaxed text-slate-500">{{ $review->body ?: 'No written review.' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-admin.badge :tone="$review->isExternal() ? 'sky' : 'slate'">{{ $review->sourceLabel() }}</x-admin.badge>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <x-admin.badge :tone="$statusTones[$review->status] ?? 'slate'">{{ $review->statusLabel() }}</x-admin.badge>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-1.5">
                                    @if(! $review->isApproved())
                                        <form method="POST" action="{{ route('admin.reviews.status', $review->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="approved">
                                            <x-admin.button type="submit" variant="secondary" size="sm" icon="fa-check">Approve</x-admin.button>
                                        </form>
                                    @endif
                                    @if(! $review->isRejected())
                                        <form method="POST" action="{{ route('admin.reviews.status', $review->id) }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="rejected">
                                            <x-admin.button type="submit" variant="secondary" size="sm" icon="fa-ban">Reject</x-admin.button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review->id) }}" data-confirm="Delete this review permanently?">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete review" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-6">
                                <x-admin.empty icon="fa-star" title="No reviews found" description="Member reviews and imported Google reviews will appear here.">
                                    <x-admin.button :href="route('admin.reviews.google.index')" size="sm" variant="secondary" icon="fa-brands fa-google">Import Google reviews</x-admin.button>
                                </x-admin.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection
