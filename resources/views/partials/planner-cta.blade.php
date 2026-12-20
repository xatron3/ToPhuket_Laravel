@php
    $plannerUrl = route('planner.index', array_filter([
        'plan' => 1,
        'base_city' => isset($baseCity) && $baseCity ? $baseCity->slug : null,
    ]));
    $plannerHeadline = $headline ?? 'Turn this into a day-by-day plan';
    $plannerText = $text ?? 'Tell us your dates, travel style and interests — get a personalised Phuket trip plan in seconds. Free to try.';
@endphp

<div class="relative overflow-hidden rounded-2xl bg-brand-900 p-6 text-white shadow-card">
    <div class="pointer-events-none absolute -right-12 -top-12 h-36 w-36 rounded-full bg-sun/20 blur-2xl"></div>
    <div class="pointer-events-none absolute -bottom-16 -left-10 h-36 w-36 rounded-full bg-cyan-400/15 blur-2xl"></div>
    <div class="relative">
        <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.18em] text-sand">Phuket trip planner</p>
        <h2 class="mt-1 font-display text-lg font-bold leading-snug text-white">{{ $plannerHeadline }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-brand-50/85">{{ $plannerText }}</p>
        <ul class="mt-3 space-y-1.5 text-xs text-brand-50/85">
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand text-[10px]" aria-hidden="true"></i> Personalised day-by-day trip plan</li>
            <li class="flex items-center gap-2"><i class="fa-solid fa-circle-check text-sand text-[10px]" aria-hidden="true"></i> Save, edit and share it for free</li>
        </ul>
        <a href="{{ $plannerUrl }}" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
            Open the trip planner <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    </div>
</div>
