<div id="media-picker-modal" class="fixed inset-0 z-[100] hidden" role="dialog" aria-modal="true" aria-label="Choose an image" data-picker-url="{{ route('admin.media.picker') }}" data-upload-url="{{ route('admin.media.store') }}">
    <div class="absolute inset-0 bg-brand-950/60 backdrop-blur-sm" data-media-close></div>
    <div class="absolute inset-x-3 bottom-6 top-6 mx-auto flex max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-lift sm:inset-x-6">
        <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 p-4">
            <h2 class="font-display text-lg font-bold text-brand-900" data-picker-title>Media library</h2>
            <div class="relative min-w-[180px] flex-1">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input type="search" id="media-picker-search" placeholder="Search images&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15" autocomplete="off">
            </div>
            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full bg-accent px-4 py-2 font-card text-xs font-semibold text-white transition hover:bg-accent-dark focus-within:ring-4 focus-within:ring-accent/30">
                <i class="fa-solid fa-upload text-[10px]" aria-hidden="true"></i>
                <span>Upload images</span>
                <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="sr-only" data-media-upload-input>
            </label>
            <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 text-slate-600 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" data-media-close aria-label="Close media picker">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <p class="border-b border-slate-100 bg-slate-50/70 px-4 py-2 text-xs text-slate-500" data-upload-status aria-live="polite">Click <strong class="font-semibold text-slate-700">Upload images</strong> or drop image files anywhere in this window.</p>
        <div id="media-picker-results" class="grid flex-1 grid-cols-2 gap-3 overflow-y-auto p-4 transition sm:grid-cols-4 lg:grid-cols-6" data-media-dropzone></div>
        <div class="flex-wrap items-center justify-between gap-3 border-t border-slate-200 p-4" style="display: none;" data-picker-footer>
            <p class="text-sm text-slate-500"><span data-picker-count>0</span> selected</p>
            <button type="button" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-semibold text-white transition hover:bg-accent-dark disabled:cursor-not-allowed disabled:opacity-50" data-picker-confirm>
                <i class="fa-solid fa-check text-xs" aria-hidden="true"></i> Add selected
            </button>
        </div>
    </div>
</div>
