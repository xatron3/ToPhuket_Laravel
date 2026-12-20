@props(['title' => null, 'description' => null, 'icon' => null, 'padded' => true])

<section {{ $attributes->class([
    'rounded-2xl border border-slate-200/80 bg-white shadow-card',
    'p-5 sm:p-6' => $padded,
]) }}>
    @if($title)
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                @if($icon)
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                        <i class="fa-solid {{ $icon }} text-sm" aria-hidden="true"></i>
                    </span>
                @endif
                <div class="min-w-0">
                    <h2 class="font-display text-base font-bold leading-snug text-brand-900 sm:text-lg">{{ $title }}</h2>
                    @if($description)
                        <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
        <div class="mt-4">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</section>
