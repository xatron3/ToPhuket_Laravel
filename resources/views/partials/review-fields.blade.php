@php
    // Keep these variable names explicit: the partial is included from content
    // views where `$body` is the rendered page HTML. Never fall back to it.
    $selectedRating = (int) old('rating', $rating ?? 0);
    $ratingLabels = [1 => 'Poor', 2 => 'Fair', 3 => 'Good', 4 => 'Very good', 5 => 'Excellent'];
    $fieldTitle = (string) old('title', $reviewTitle ?? '');
    $fieldBody = (string) old('body', $reviewBody ?? '');
@endphp

<div>
    <span class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Your rating</span>
    <div class="flex flex-wrap items-center gap-1.5" data-star-rating data-rating-labels='@json($ratingLabels)'>
        @for($star = 1; $star <= 5; $star++)
            <label class="cursor-pointer" title="{{ $star }} star{{ $star > 1 ? 's' : '' }} &middot; {{ $ratingLabels[$star] }}">
                <input type="radio" name="rating" value="{{ $star }}" class="peer sr-only" @checked($selectedRating === $star) required>
                <span class="review-star peer-focus-visible:ring-4 peer-focus-visible:ring-brand-500/15 {{ $star <= $selectedRating ? 'is-active' : '' }}" data-star-value="{{ $star }}">
                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                </span>
                <span class="sr-only">{{ $star }} out of 5 &mdash; {{ $ratingLabels[$star] }}</span>
            </label>
        @endfor
        <span class="ml-2 font-ui text-xs text-slate-500" data-rating-label>{{ $selectedRating > 0 ? $selectedRating.' / 5' : 'Tap a star to rate' }}</span>
    </div>
    @error('rating') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
</div>

<div>
    <label for="review-title" class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Headline <span class="font-normal text-slate-400">(optional)</span></label>
    <input id="review-title" type="text" name="title" value="{{ $fieldTitle }}" maxlength="{{ (int) config('members.reviews.title_max', 120) }}" placeholder="Sum up your visit in a few words" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
    @error('title') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
</div>

<div>
    <label for="review-body" class="mb-1.5 block font-ui text-[13px] font-semibold text-brand-800">Your review</label>
    <textarea id="review-body" name="body" rows="5" required minlength="{{ (int) config('members.reviews.body_min', 10) }}" maxlength="{{ (int) config('members.reviews.body_max', 3000) }}" placeholder="What was it like? Share tips for other travellers&hellip;" class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">{{ $fieldBody }}</textarea>
    @error('body') <span class="mt-1 block text-[13px] text-red-700">{{ $message }}</span> @enderror
</div>
