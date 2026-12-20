@php
    $mediaId = (int) ($value ?? 0);
    $media = $mediaId ? \App\Models\Media::query()->find($mediaId) : null;
    $previewUrl = $media?->url('thumbnail');
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-3" data-media-field>
    <input type="hidden" name="{{ $inputName }}" value="{{ $media ? $media->id : '' }}" data-media-input>
    <div class="flex items-center gap-3">
        <div class="flex h-16 w-24 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-brand-50 text-slate-400" data-media-preview>
            @if($previewUrl)
                <img src="{{ $previewUrl }}" alt="" class="h-full w-full object-cover">
            @else
                <i class="fa-regular fa-image text-lg" aria-hidden="true"></i>
            @endif
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-3.5 py-1.5 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50" data-media-choose>
                    <i class="fa-solid fa-images text-[11px]" aria-hidden="true"></i> Choose image
                </button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 font-card text-xs font-medium text-slate-500 transition hover:bg-rose-50 hover:text-rose-600" data-media-clear>
                    Remove
                </button>
            </div>
            <p class="mt-1.5 truncate text-xs text-slate-500" data-media-caption>{{ $media?->title }}</p>
        </div>
    </div>
</div>
