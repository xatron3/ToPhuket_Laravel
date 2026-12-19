@php
    $variant = $variant ?? 'page';
    $inputId = $inputId ?? ($variant === 'hero' ? 'hero-search-field' : 'search-field');
    $placeholder = $placeholder ?? 'Search Phuket guides, beaches, restaurants…';
    $value = $value ?? (string) request('s', '');

    $wrapperClass = $variant === 'hero'
        ? 'relative mx-auto mt-8 w-full max-w-2xl'
        : 'relative w-full max-w-xl';

    $formClass = $variant === 'hero'
        ? 'flex w-full flex-col gap-2 rounded-2xl bg-white/95 p-2 shadow-lift backdrop-blur sm:flex-row sm:rounded-full'
        : 'flex w-full gap-2';

    $inputClass = $variant === 'hero'
        ? 'min-w-0 flex-1 rounded-xl border-0 bg-transparent px-5 py-3 text-base text-slate-800 outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-brand-500/15 sm:rounded-full'
        : 'min-w-0 flex-1 rounded-full border-0 bg-white px-5 py-3 text-base text-slate-800 shadow-lift outline-none transition placeholder:text-slate-400 focus:ring-4 focus:ring-sand/70';

    $buttonClass = $variant === 'hero'
        ? 'inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-accent px-7 py-3 font-card text-[15px] font-medium text-white transition hover:bg-accent-dark sm:rounded-full'
        : 'inline-flex shrink-0 items-center gap-2 rounded-full bg-accent px-6 py-3 font-card text-sm font-medium text-white transition hover:bg-accent-dark';
@endphp

<div class="{{ $wrapperClass }}" data-search-autocomplete data-suggest-url="/search/suggestions">
    <form class="{{ $formClass }}" action="/" method="get" role="search" autocomplete="off">
        <label class="screen-reader-text" for="{{ $inputId }}">Search</label>
        <input
            id="{{ $inputId }}"
            type="search"
            name="s"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            class="{{ $inputClass }}"
            autocomplete="off"
            autocapitalize="off"
            spellcheck="false"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $inputId }}-suggestions"
            aria-haspopup="listbox"
            data-search-input
        >
        <button type="submit" class="{{ $buttonClass }}">
            <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i><span>Search</span>
        </button>
    </form>

    <div
        id="{{ $inputId }}-suggestions"
        class="absolute left-0 right-0 top-full z-40 mt-2 hidden max-h-[70vh] overflow-y-auto overscroll-contain rounded-2xl border border-slate-200 bg-white py-1.5 text-left shadow-lift"
        role="listbox"
        aria-label="Search suggestions"
        data-search-panel
    ></div>
    <p class="sr-only" role="status" aria-live="polite" data-search-status></p>
</div>
