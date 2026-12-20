@props(['title', 'description' => null, 'eyebrow' => null])

<header {{ $attributes->class('flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between') }}>
    <div class="min-w-0">
        @if($eyebrow)
            <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-brand-600">{{ $eyebrow }}</p>
        @endif
        <h1 class="font-display text-2xl font-bold leading-tight tracking-tight text-brand-900 sm:text-[28px]">{{ $title }}</h1>
        @if($description)
            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @if($slot->isNotEmpty())
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</header>
