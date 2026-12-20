@props(['icon' => 'fa-inbox', 'title' => 'Nothing here yet', 'description' => null])

<div {{ $attributes->class('flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center') }}>
    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
        <i class="fa-solid {{ $icon }} text-lg" aria-hidden="true"></i>
    </span>
    <p class="mt-3 font-card text-base font-semibold text-brand-900">{{ $title }}</p>
    @if($description)
        <p class="mt-1 max-w-md text-sm leading-relaxed text-slate-500">{{ $description }}</p>
    @endif
    @if($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap items-center justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
