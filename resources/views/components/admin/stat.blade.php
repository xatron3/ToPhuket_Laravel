@props(['label', 'value', 'icon' => null, 'href' => null, 'hint' => null, 'tone' => 'brand'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'amber' => 'bg-amber-50 text-amber-600',
        'rose' => 'bg-rose-50 text-rose-600',
        'sky' => 'bg-sky-50 text-sky-600',
        'slate' => 'bg-slate-100 text-slate-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class([
    'group flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-card transition duration-200',
    'hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift' => (bool) $href,
]) }}>
    @if($icon)
        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i>
        </span>
    @endif
    <span class="min-w-0">
        <span class="block font-display text-xl font-bold leading-none text-brand-900">{{ $value }}</span>
        <span class="mt-1 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</span>
        @if($hint)
            <span class="mt-0.5 block text-xs text-slate-400">{{ $hint }}</span>
        @endif
    </span>
</{{ $tag }}>
