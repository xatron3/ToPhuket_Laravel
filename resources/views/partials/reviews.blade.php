@if($content->isReviewable())
    <section id="reviews" class="scroll-mt-28">
        @if(session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[15px] text-emerald-800" role="status">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[15px] text-red-800" role="alert">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[15px] text-red-800" role="alert">
                Please check the highlighted fields and try again.
            </div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">Visitor reviews</p>
                <h2 class="mt-1 font-display text-2xl font-bold text-brand-900">What visitors say about {{ $content->title }}</h2>
            </div>
            @if(($reviewSummary['count'] ?? 0) > 0)
                <div class="flex items-center gap-3 rounded-2xl bg-brand-50 px-4 py-3">
                    <span class="font-display text-3xl font-bold leading-none text-brand-900">{{ number_format((float) $reviewSummary['average'], 1) }}</span>
                    <div>
                        <div class="flex items-center gap-0.5" aria-hidden="true">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="fa-solid fa-star text-xs {{ $star <= round((float) $reviewSummary['average']) ? 'text-sun' : 'text-slate-300' }}"></i>
                            @endfor
                        </div>
                        <p class="mt-0.5 font-ui text-[11px] font-medium text-slate-500">
                            {{ $reviewSummary['count'] }} {{ \Illuminate\Support\Str::plural('review', $reviewSummary['count']) }}
                        </p>
                    </div>
                </div>
            @endif
        </div>

        <div class="mt-6 space-y-4">
            @forelse(($reviews ?? collect()) as $review)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            @if($review->authorAvatarUrl())
                                <img src="{{ $review->authorAvatarUrl() }}" alt="" width="40" height="40" loading="lazy" class="h-10 w-10 shrink-0 rounded-full object-cover" referrerpolicy="no-referrer">
                            @else
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 font-ui text-xs font-semibold text-brand-700">{{ $review->authorInitials() }}</span>
                            @endif
                            <div>
                                <p class="flex flex-wrap items-center gap-1.5 font-ui text-sm font-semibold text-brand-900">
                                    {{ $review->authorName() }}
                                    @if($review->isExternal())
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-0.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                            <i class="fa-brands fa-google text-[9px]" aria-hidden="true"></i> {{ $review->sourceLabel() }}
                                        </span>
                                    @endif
                                </p>
                                <p class="text-xs text-slate-500">{{ $review->reviewedAt()?->format('j M Y') }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-0.5" aria-label="Rated {{ $review->rating }} out of 5">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="fa-solid fa-star text-xs {{ $star <= $review->rating ? 'text-sun' : 'text-slate-200' }}" aria-hidden="true"></i>
                            @endfor
                        </div>
                    </div>
                    @if($review->title)
                        <h3 class="mt-3 font-card text-base font-semibold text-brand-900">{{ $review->title }}</h3>
                    @endif
                    @if($review->body)
                        <p class="mt-1.5 text-[15px] leading-relaxed text-slate-600">{{ $review->body }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 px-5 py-6 text-center text-[15px] text-slate-500">
                    No reviews yet. Be the first to share your experience.
                </p>
            @endforelse
        </div>

        <div id="write-review" class="mt-8 scroll-mt-28 rounded-2xl border border-slate-200 bg-brand-50/50 p-5 sm:p-6">
            @auth
                @if($userReview)
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="font-display text-lg font-bold text-brand-900">Your review</h3>
                            <p class="mt-0.5 flex flex-wrap items-center gap-2 text-sm text-slate-600">
                                Status:
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-ui text-[11px] font-semibold {{ $userReview->isApproved() ? 'bg-emerald-50 text-emerald-700' : ($userReview->isRejected() ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">{{ $userReview->statusLabel() }}</span>
                                @if($userReview->isPending())
                                    <span>Only you can see this while it waits for moderation.</span>
                                @endif
                            </p>
                        </div>
                        <form method="POST" action="{{ route('reviews.destroy', $userReview) }}" data-confirm="Delete your review?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-rose-200 bg-white px-3.5 py-2 font-ui text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i> Delete review
                            </button>
                        </form>
                    </div>
                    <form method="POST" action="{{ route('reviews.update', $userReview) }}" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')
                        @include('partials.review-fields', [
                            'rating' => $userReview->rating,
                            'reviewTitle' => $userReview->title,
                            'reviewBody' => $userReview->body,
                        ])
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">
                            Update review
                        </button>
                    </form>
                @else
                    <h3 class="font-display text-lg font-bold text-brand-900">Share your experience</h3>
                    <p class="mt-1 text-sm text-slate-600">Been to {{ $content->title }}? Help other travellers with an honest review.</p>
                    <form method="POST" action="{{ route('reviews.store', $content->id) }}" class="mt-4 space-y-4">
                        @csrf
                        @include('partials.review-fields', [
                            'rating' => 0,
                            'reviewTitle' => '',
                            'reviewBody' => '',
                        ])
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark">
                            Submit review
                        </button>
                    </form>
                @endif
            @else
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-display text-lg font-bold text-brand-900">Been here? Leave a review</h3>
                        <p class="mt-1 text-sm text-slate-600">Sign in to rate {{ $content->title }} and save it to your favorites.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('account.login') }}" class="inline-flex items-center justify-center rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">Sign in</a>
                        <a href="{{ route('account.register') }}" class="inline-flex items-center justify-center rounded-full border border-brand-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">Create account</a>
                    </div>
                </div>
            @endauth
        </div>
    </section>
@endif
