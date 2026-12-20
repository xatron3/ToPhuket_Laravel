@extends('account.layout')

@section('account-title', 'My reviews')
@section('account-subtitle', 'Ratings and reviews you have shared with other travellers.')

@section('account-content')
    @if($reviews->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-brand-50 text-brand-600"><i class="fa-regular fa-star text-lg" aria-hidden="true"></i></span>
            <h2 class="mt-4 font-display text-xl font-bold text-brand-900">No reviews yet</h2>
            <p class="mx-auto mt-1.5 max-w-md text-[15px] text-slate-500">Open any place page and scroll to the reviews section to share your experience.</p>
            <a href="/restaurants-phuket/" class="mt-5 inline-flex items-center justify-center rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Find a place to review</a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($reviews as $review)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            @if($review->content)
                                <a href="{{ $review->content->urlPath() }}#reviews" class="font-card text-lg font-semibold text-brand-900 transition hover:text-accent">{{ $review->content->title }}</a>
                            @else
                                <span class="font-card text-lg font-semibold text-brand-900">Removed place</span>
                            @endif
                            <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                <span class="flex items-center gap-0.5" aria-label="Rated {{ $review->rating }} out of 5">
                                    @for($star = 1; $star <= 5; $star++)
                                        <i class="fa-solid fa-star text-[11px] {{ $star <= $review->rating ? 'text-sun' : 'text-slate-200' }}" aria-hidden="true"></i>
                                    @endfor
                                </span>
                                <span>{{ $review->reviewedAt()?->format('j M Y') }}</span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider {{ $review->isApproved() ? 'bg-emerald-50 text-emerald-700' : ($review->isRejected() ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ $review->statusLabel() }}</span>
                            </p>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @if($review->content)
                                <a href="{{ $review->content->urlPath() }}#write-review" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-3.5 py-2 font-ui text-xs font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                    <i class="fa-solid fa-pen text-[11px]" aria-hidden="true"></i> Edit
                                </a>
                            @endif
                            <form method="POST" action="{{ route('reviews.destroy', $review) }}" data-confirm="Delete your review?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white px-3.5 py-2 font-ui text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                    @if($review->title)
                        <h3 class="mt-3 font-card text-base font-semibold text-brand-900">{{ $review->title }}</h3>
                    @endif
                    @if($review->body)
                        <p class="mt-1.5 text-[15px] leading-relaxed text-slate-600">{{ $review->body }}</p>
                    @endif
                </article>
            @endforeach
        </div>

        @include('partials.pagination', ['paginator' => $reviews, 'label' => 'Reviews pagination'])
    @endif
@endsection
