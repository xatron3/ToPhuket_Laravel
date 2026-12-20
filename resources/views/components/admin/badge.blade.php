@props(['tone' => 'slate', 'icon' => null])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'rose' => 'bg-rose-50 text-rose-700',
        'sky' => 'bg-sky-50 text-sky-700',
        'slate' => 'bg-slate-100 text-slate-600',
        'accent' => 'bg-accent/10 text-accent-dark',
    ];
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold leading-none',
    $tones[$tone] ?? $tones['slate'],
]) }}>
    @if($icon)<i class="fa-solid {{ $icon }} text-[9px]" aria-hidden="true"></i>@endif{{ $slot }}
</span>
