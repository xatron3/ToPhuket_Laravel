@php
    $author = $author ?? null;
    $profilePath = $author?->profilePath();
    $expertise = $author?->expertiseList() ?? [];
    $socials = $author?->socialProfiles() ?? [];
@endphp

@if($author)
    <section class="rounded-2xl border border-slate-200 bg-brand-50/70 p-5 shadow-card sm:p-6" aria-label="About the author">
        <div class="flex flex-col gap-5 sm:flex-row">
            <div class="shrink-0">
                @if($profilePath)<a href="{{ $profilePath }}" aria-label="View {{ $author->name }}'s profile" class="block w-fit">@endif
                @if($author->avatar)
                    <img src="{{ $author->avatar->url('thumbnail') }}" alt="{{ $author->name }}" width="96" height="96" loading="lazy" class="h-20 w-20 rounded-full object-cover shadow-card ring-4 ring-white sm:h-24 sm:w-24">
                @else
                    <span class="inline-flex h-20 w-20 items-center justify-center rounded-full bg-brand-600 font-display text-2xl font-bold text-white shadow-card ring-4 ring-white sm:h-24 sm:w-24">{{ $author->initials() }}</span>
                @endif
                @if($profilePath)</a>@endif
            </div>
            <div class="min-w-0">
                <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-accent">Written by</p>
                <h2 class="mt-1 font-display text-xl font-bold text-brand-900">
                    @if($profilePath)<a href="{{ $profilePath }}" class="transition hover:text-brand-600">{{ $author->name }}</a>@else{{ $author->name }}@endif
                </h2>
                <p class="mt-0.5 font-ui text-xs font-semibold text-brand-600">{{ $author->roleLabel() }}</p>
                @if($author->bio)
                    <p class="mt-3 text-[15px] leading-relaxed text-slate-600">{{ \App\Support\Html::plainText($author->bio, 320) }}</p>
                @endif
                @if($expertise !== [])
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach($expertise as $topic)
                            <span class="rounded-full bg-white px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700 ring-1 ring-brand-100">{{ $topic }}</span>
                        @endforeach
                    </div>
                @endif
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @foreach($socials as $social)
                        <a href="{{ $social['url'] }}" target="_blank" rel="noopener me" aria-label="{{ $author->name }} on {{ $social['label'] }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-brand-200 bg-white text-brand-700 transition hover:border-brand-600 hover:bg-brand-600 hover:text-white">
                            <i class="{{ $social['icon'] }} text-xs" aria-hidden="true"></i>
                        </a>
                    @endforeach
                    @if($profilePath)
                        <a href="{{ $profilePath }}" class="sm:ml-auto inline-flex items-center gap-1.5 rounded-full bg-brand-900 px-4 py-2 font-card text-xs font-semibold text-white transition hover:bg-brand-700">
                            Full profile <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endif
