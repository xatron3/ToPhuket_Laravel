@props([
    'eyebrow' => null,
    'title' => '',
    'intro' => null,
    'align' => 'left',
    'tone' => 'light',
])

<div {{ $attributes->class([
    'max-w-2xl' => $align === 'left',
    'mx-auto max-w-3xl text-center' => $align === 'center',
]) }}>
    @if($eyebrow)
        <p class="mb-2 font-ui text-xs font-semibold uppercase tracking-[0.18em] {{ $tone === 'dark' ? 'text-sand' : 'text-accent' }}">{{ $eyebrow }}</p>
    @endif

    <h2 class="font-display text-2xl font-bold leading-tight sm:text-3xl {{ $tone === 'dark' ? 'text-white' : 'text-brand-900' }}">{{ $title }}</h2>

    @if($intro)
        <p class="mt-3 text-[17px] leading-relaxed {{ $tone === 'dark' ? 'text-brand-100' : 'text-slate-600' }}">{{ $intro }}</p>
    @endif
</div>
