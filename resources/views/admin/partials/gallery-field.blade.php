@php
    $ordered = \App\Services\Admin\ContentSchema::galleryItems((array) ($value ?? []));
@endphp

<div class="rounded-xl border border-slate-200 bg-white p-3" data-gallery-field>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500">Select several images at once in the media library, then reorder them with the arrows.</p>
        <button type="button" id="{{ $id ?? '' }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50" data-gallery-choose>
            <i class="fa-solid fa-images text-[11px]" aria-hidden="true"></i> Add images
        </button>
    </div>
    <p class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-3 py-6 text-center text-sm text-slate-500 {{ $ordered->isEmpty() ? '' : 'hidden' }}" data-gallery-empty>No gallery images yet.</p>
    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4" data-gallery-items>
        @foreach($ordered as $media)
            @include('admin.partials.gallery-item', [
                'inputName' => $inputName,
                'mediaId' => $media->id,
                'thumb' => $media->url('thumbnail'),
                'title' => $media->title ?: $media->filename(),
            ])
        @endforeach
    </div>
    <template data-gallery-item-template>
        @include('admin.partials.gallery-item', [
            'inputName' => $inputName,
            'mediaId' => '',
            'thumb' => '',
            'title' => '',
        ])
    </template>
</div>
