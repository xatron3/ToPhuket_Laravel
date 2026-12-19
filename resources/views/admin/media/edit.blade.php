@extends('admin.layout')

@section('title', 'Edit image')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
        <form method="POST" action="{{ route('admin.media.update', $media->id) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-lg font-bold text-brand-900">Image details</h2>
                    <a href="{{ route('admin.media.index') }}" class="font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">Back to library</a>
                </div>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="title" class="{{ $labelClass }}">Title</label>
                        <input id="title" name="title" type="text" required value="{{ old('title', $media->title) }}" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="slug" class="{{ $labelClass }}">Slug</label>
                        <input id="slug" name="slug" type="text" value="{{ old('slug', $media->slug) }}" class="{{ $inputClass }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="alt" class="{{ $labelClass }}">Alt text</label>
                        <input id="alt" name="alt" type="text" value="{{ old('alt', $media->alt) }}" class="{{ $inputClass }}">
                        <p class="mt-1.5 text-xs text-slate-500">Describe the image for screen readers and search engines.</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="caption" class="{{ $labelClass }}">Caption</label>
                        <input id="caption" name="caption" type="text" value="{{ old('caption', $media->caption) }}" class="{{ $inputClass }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="description" class="{{ $labelClass }}">Description</label>
                        <textarea id="description" name="description" rows="4" class="{{ $inputClass }}">{{ old('description', $media->description) }}</textarea>
                    </div>
                </div>
            </section>

            @include('admin.partials.save-bar', [
                'saveLabel' => 'Save changes',
                'cancelUrl' => route('admin.media.index'),
                'viewUrl' => $media->absoluteUrl(),
                'viewLabel' => 'View image',
            ])
        </form>

        <aside class="space-y-6">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card">
                <div class="bg-brand-50">
                    <img src="{{ $media->url() }}" alt="{{ $media->altText() }}" class="max-h-72 w-full object-contain">
                </div>
                <dl class="space-y-2 p-5 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">File</dt><dd class="truncate text-right font-medium text-brand-900">{{ $media->filename() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Dimensions</dt><dd class="font-medium text-brand-900">{{ $media->width && $media->height ? $media->width.' x '.$media->height : 'Unknown' }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Type</dt><dd class="font-medium text-brand-900">{{ $media->mime_type }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Size</dt><dd class="font-medium text-brand-900">{{ $media->filesize ? \App\Support\Format::fileSize($media->filesize) : 'Unknown' }}</dd></div>
                </dl>
                <div class="border-t border-slate-100 p-5">
                    <label for="media-url" class="{{ $labelClass }}">File URL</label>
                    <div class="flex items-center gap-2">
                        <input id="media-url" type="text" readonly value="{{ $media->absoluteUrl() }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-[11px] text-slate-600">
                        <button type="button" data-copy="{{ $media->absoluteUrl() }}" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:border-brand-300 hover:text-brand-700" aria-label="Copy file URL">
                            <i class="fa-solid fa-copy text-xs" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.media.destroy', $media->id) }}" data-confirm="Delete this image from the media library? This cannot be undone." class="rounded-2xl border border-rose-200 bg-rose-50 p-5">
                @csrf
                @method('DELETE')
                <p class="text-sm font-medium text-rose-800">Delete image</p>
                <p class="mt-1 text-xs text-rose-700">The file is removed from the uploads folder. Content that uses it as a featured image loses its image.</p>
                <button type="submit" class="mt-3 inline-flex items-center gap-2 rounded-full border border-rose-300 bg-white px-4 py-2 font-card text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                    <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i> Delete permanently
                </button>
            </form>
        </aside>
    </div>
@endsection