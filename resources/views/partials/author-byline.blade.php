@php
    $author = $author ?? null;
    $content = $content ?? null;
    $tone = $tone ?? 'light';
    $showReadingTime = $showReadingTime ?? false;
    $isDark = $tone === 'dark';
    $profilePath = $author?->profilePath();
    $published = $content?->published_at;
    $modified = $content?->modified_at;
    $wasUpdated = $published && $modified && $modified->gt($published->copy()->addDay());
    $muted = $isDark ? 'text-brand-50/80' : 'text-slate-500';
    $strong = $isDark ? 'text-white' : 'text-brand-800';
    $icon = $isDark ? 'text-sand' : 'text-brand-600';
    $separator = $isDark ? 'text-white/30' : 'text-slate-300';
@endphp

<div class="flex flex-wrap items-center gap-x-3 gap-y-2 font-ui text-[13px] {{ $muted }}">
    @if($author)
        @if($profilePath)
            <a href="{{ $profilePath }}" class="group inline-flex items-center gap-2 font-medium {{ $strong }} transition hover:text-accent">
                @if($author->avatar)
                    <img src="{{ $author->avatar->url('thumbnail') }}" alt="{{ $author->name }}" width="28" height="28" loading="lazy" class="h-7 w-7 rounded-full object-cover ring-2 {{ $isDark ? 'ring-white/30' : 'ring-white' }}">
                @else
                    <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-brand-100 font-ui text-[10px] font-bold text-brand-700">{{ $author->initials() }}</span>
                @endif
                <span>By {{ $author->name }}</span>
            </a>
        @else
            <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-user {{ $icon }}" aria-hidden="true"></i>{{ $author->name }}</span>
        @endif
        @if($author->jobTitle() !== '')
            <span class="hidden sm:inline {{ $muted }}">{{ $author->jobTitle() }}</span>
        @endif
    @endif
    @if($published)
        <span class="{{ $separator }}" aria-hidden="true">·</span>
        <time class="inline-flex items-center gap-1.5" datetime="{{ $published->toIso8601String() }}">
            <i class="fa-regular fa-calendar {{ $icon }}" aria-hidden="true"></i>{{ $published->format('F j, Y') }}
        </time>
    @endif
    @if($wasUpdated)
        <span class="{{ $separator }}" aria-hidden="true">·</span>
        <span class="inline-flex items-center gap-1.5">
            <i class="fa-solid fa-rotate {{ $icon }}" aria-hidden="true"></i>Updated <time datetime="{{ $modified->toIso8601String() }}">{{ $modified->format('F j, Y') }}</time>
        </span>
    @endif
    @if($showReadingTime && $content)
        <span class="{{ $separator }}" aria-hidden="true">·</span>
        <span class="inline-flex items-center gap-1.5"><i class="fa-regular fa-clock {{ $icon }}" aria-hidden="true"></i>{{ $content->readingTime() }} min read</span>
    @endif
</div>
