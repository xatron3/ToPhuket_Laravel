<div class="group overflow-hidden rounded-xl border border-slate-200 bg-white" data-gallery-item data-media-id="{{ $mediaId }}">
    <input type="hidden" name="{{ $inputName }}[]" value="{{ $mediaId }}" data-gallery-input>
    <div class="relative aspect-[4/3] overflow-hidden bg-brand-50">
        <img src="{{ $thumb }}" alt="" data-gallery-thumb class="h-full w-full object-cover">
        <div class="absolute right-1.5 top-1.5 flex gap-1 opacity-90 transition group-hover:opacity-100">
            <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white/95 text-[11px] text-slate-600 shadow-card transition hover:bg-white hover:text-brand-700" data-gallery-move="up" aria-label="Move image earlier">
                <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
            </button>
            <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white/95 text-[11px] text-slate-600 shadow-card transition hover:bg-white hover:text-brand-700" data-gallery-move="down" aria-label="Move image later">
                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
            </button>
            <button type="button" class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-white/95 text-[11px] text-slate-600 shadow-card transition hover:bg-rose-50 hover:text-rose-600" data-gallery-remove aria-label="Remove image">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <p class="truncate px-2.5 py-1.5 font-ui text-[11px] font-medium text-slate-600" data-gallery-caption>{{ $title }}</p>
</div>
