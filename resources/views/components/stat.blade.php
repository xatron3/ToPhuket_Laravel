@props(['value', 'label'])

<div class="rounded-xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
    <p class="font-display text-2xl font-bold text-white">{{ $value }}</p>
    <p class="mt-0.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-100">{{ $label }}</p>
</div>
