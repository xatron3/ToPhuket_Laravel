@php
    $saveLabel = $saveLabel ?? 'Save changes';
    $cancelUrl = $cancelUrl ?? null;
    $cancelLabel = $cancelLabel ?? 'Cancel';
    $viewUrl = $viewUrl ?? null;
    $viewLabel = $viewLabel ?? 'View site';
@endphp

<div class="sticky bottom-3 z-30 flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-slate-200/80 bg-white/95 p-3 shadow-lift backdrop-blur {{ $barClass ?? '' }}" data-save-bar>
    <div class="flex flex-wrap items-center gap-2">
        <button type="submit" @if(! empty($formId)) form="{{ $formId }}" @endif class="inline-flex items-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-semibold text-white shadow-sm transition hover:bg-accent-dark focus:outline-none focus-visible:ring-4 focus-visible:ring-accent/30">
            <i class="fa-solid fa-floppy-disk text-xs" aria-hidden="true"></i> {{ $saveLabel }}
        </button>
        @if($cancelUrl)
            <a href="{{ $cancelUrl }}" class="inline-flex items-center justify-center rounded-full border border-slate-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
                {{ $cancelLabel }}
            </a>
        @endif
        @if($viewUrl)
            <a href="{{ $viewUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-300 hover:bg-brand-50">
                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i> {{ $viewLabel }}
            </a>
        @endif
    </div>

    @isset($checklist)
        @php $missingCount = (int) ($checklist['missing'] ?? 0); @endphp
        <a href="#content-checklist" data-checklist-badge class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-ui text-[11px] font-semibold transition {{ $missingCount === 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
            <i class="fa-solid {{ $missingCount === 0 ? 'fa-circle-check' : 'fa-circle-exclamation' }}" aria-hidden="true" data-checklist-badge-icon></i>
            <span data-checklist-badge-label>{{ $missingCount === 0 ? 'All complete' : $missingCount.' missing' }}</span>
        </a>
    @endisset
</div>
