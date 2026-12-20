@props(['href' => null, 'variant' => 'primary', 'icon' => null, 'size' => 'md'])

@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap font-card font-medium leading-tight transition focus:outline-none focus-visible:ring-4 focus-visible:ring-brand-500/25 disabled:cursor-not-allowed disabled:opacity-50';
    $sizes = [
        'sm' => 'px-3.5 py-1.5 text-xs',
        'md' => 'px-5 py-2.5 text-sm',
    ];
    $variants = [
        'primary' => 'rounded-full bg-accent text-white shadow-sm hover:bg-accent-dark',
        'dark' => 'rounded-full bg-brand-900 text-white hover:bg-brand-700',
        'secondary' => 'rounded-full border border-slate-200 bg-white text-brand-800 hover:border-brand-300 hover:bg-brand-50',
        'outline' => 'rounded-full border border-brand-200 bg-white text-brand-700 hover:border-brand-600 hover:bg-brand-50',
        'ghost' => 'rounded-full text-slate-500 hover:bg-slate-100 hover:text-brand-800',
        'danger' => 'rounded-full border border-rose-200 bg-white text-rose-600 hover:bg-rose-50',
        'icon' => 'h-9 w-9 rounded-xl border border-slate-200 bg-white text-slate-500 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700',
        'icon-danger' => 'h-9 w-9 rounded-xl border border-slate-200 bg-white text-slate-400 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600',
    ];
    $isIcon = in_array($variant, ['icon', 'icon-danger'], true);
    $classes = $base.' '.($isIcon ? '' : ($sizes[$size] ?? $sizes['md'])).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        @if($icon)<i class="fa-solid {{ $icon }} text-[11px]" aria-hidden="true"></i>@endif{{ $slot }}
    </a>
@else
    <button type="{{ $attributes->get('type', 'button') }}" {{ $attributes->except('type')->class($classes) }}>
        @if($icon)<i class="fa-solid {{ $icon }} text-[11px]" aria-hidden="true"></i>@endif{{ $slot }}
    </button>
@endif
