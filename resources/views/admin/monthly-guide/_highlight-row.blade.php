@php
    $monthOptions = [
        1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June',
        7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
    ];
    $selectClass = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    $labelClass = 'mb-1 block font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500';
@endphp

<div class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 sm:grid-cols-[130px_minmax(0,1.4fr)_140px_minmax(0,1fr)_auto]" data-repeater-row>
    <div>
        <label class="{{ $labelClass }}" for="highlight-month-{{ $index }}">Month</label>
        <select id="highlight-month-{{ $index }}" name="highlights[{{ $index }}][month]" class="{{ $selectClass }}">
            <option value="">Select month</option>
            @foreach($monthOptions as $number => $label)
                <option value="{{ $number }}" @selected((string) $month === (string) $number)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="{{ $labelClass }}" for="highlight-slug-{{ $index }}">Guide</label>
        <select id="highlight-slug-{{ $index }}" name="highlights[{{ $index }}][slug]" class="{{ $selectClass }}">
            <option value="">Select a guide</option>
            @foreach($guides as $slug => $title)
                <option value="{{ $slug }}" @selected((string) $slug === (string) $slugSelected)>{{ $title }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="{{ $labelClass }}" for="highlight-icon-{{ $index }}">Icon</label>
        <select id="highlight-icon-{{ $index }}" name="highlights[{{ $index }}][icon]" class="{{ $selectClass }}">
            @foreach($icons as $iconClass => $iconLabel)
                <option value="{{ $iconClass }}" @selected((string) $icon === (string) $iconClass)>{{ $iconLabel }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="{{ $labelClass }}" for="highlight-hint-{{ $index }}">Hint</label>
        <input id="highlight-hint-{{ $index }}" type="text" name="highlights[{{ $index }}][hint]" value="{{ $hint }}" placeholder="Short teaser text" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
    </div>
    <div class="flex items-end">
        <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" data-repeater-remove aria-label="Remove highlight">
            <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
        </button>
    </div>
</div>
