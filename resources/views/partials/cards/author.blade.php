@php
    $profilePath = $author->profilePath();
    $expertise = $author->expertiseList();
    $count = (int) ($author->published_count ?? 0);
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift">
    @if($profilePath)<a href="{{ $profilePath }}" class="flex h-full flex-col text-inherit no-underline hover:no-underline">@endif
        <div class="relative h-24 overflow-hidden bg-gradient-to-br from-brand-700 via-brand-800 to-brand-900">
            <div class="pointer-events-none absolute -right-8 -top-10 h-28 w-28 rounded-full bg-sun/25 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-10 left-8 h-24 w-24 rounded-full bg-cyan-400/15 blur-2xl" aria-hidden="true"></div>
        </div>
        <div class="relative z-10 -mt-12 px-5">
            @if($author->avatar)
                <img src="{{ $author->avatar->url('medium') }}" alt="{{ $author->name }}" width="96" height="96" loading="lazy" class="h-24 w-24 rounded-full object-cover shadow-card ring-4 ring-white">
            @else
                <span class="inline-flex h-24 w-24 items-center justify-center rounded-full bg-brand-600 font-display text-3xl font-bold text-white shadow-card ring-4 ring-white">{{ $author->initials() }}</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col px-5 pb-5 pt-3">
            <h2 class="font-display text-xl font-bold text-brand-900 transition-colors group-hover:text-brand-600">{{ $author->name }}</h2>
            <p class="mt-0.5 font-ui text-xs font-semibold text-brand-600">{{ $author->roleLabel() }}</p>
            @if($author->location)
                <p class="mt-2 inline-flex items-center gap-1.5 text-[13px] text-slate-500"><i class="fa-solid fa-location-dot text-brand-400" aria-hidden="true"></i>{{ $author->location }}</p>
            @endif
            @if($author->bio)
                <p class="mt-3 text-[15px] leading-relaxed text-slate-600 line-clamp-3">{{ \App\Support\Html::plainText($author->bio, 150) }}</p>
            @endif
            @if($expertise !== [])
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach(array_slice($expertise, 0, 3) as $topic)
                        <span class="rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700">{{ $topic }}</span>
                    @endforeach
                </div>
            @endif
            <div class="mt-auto flex items-center justify-between gap-2 border-t border-slate-100 pt-4 font-ui text-xs text-slate-500">
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-pen-nib text-brand-500" aria-hidden="true"></i>{{ $count }} {{ \Illuminate\Support\Str::plural('article', $count) }}</span>
                <span class="inline-flex items-center gap-1 font-semibold text-brand-600 transition group-hover:text-accent">View profile <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i></span>
            </div>
        </div>
    @if($profilePath)</a>@endif
</article>
