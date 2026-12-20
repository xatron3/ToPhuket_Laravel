<div class="grid gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto]" data-repeater-row>
    <div>
        <label class="mb-1 block font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500" for="{{ $prefix }}-label-{{ $index }}">Label</label>
        <input id="{{ $prefix }}-label-{{ $index }}" type="text" name="{{ $prefix }}[{{ $index }}][label]" value="{{ $label }}" placeholder="Weather Guide" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
    </div>
    <div>
        <label class="mb-1 block font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-500" for="{{ $prefix }}-url-{{ $index }}">URL</label>
        <input id="{{ $prefix }}-url-{{ $index }}" type="text" name="{{ $prefix }}[{{ $index }}][url]" value="{{ $url }}" placeholder="/weather-guide/" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
    </div>
    <div class="flex items-end">
        <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" data-repeater-remove aria-label="Remove link">
            <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
        </button>
    </div>
</div>
