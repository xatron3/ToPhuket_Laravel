@extends('admin.layout')

@section('title', 'Media library')
@section('breadcrumb', 'Library / Media')

@section('content')
    <x-admin.page-header title="Media library" description="Upload images once and reuse them as featured images, gallery photos and page backgrounds." />

    <x-admin.card title="Upload a new image" icon="fa-cloud-arrow-up">
        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.4fr)_auto] lg:items-end">
            @csrf
            <div>
                <label for="file" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Image file</label>
                <input id="file" type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 font-sans text-sm text-slate-600 outline-none transition file:mr-3 file:rounded-full file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-ui file:text-xs file:font-semibold file:text-brand-700 focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <div>
                <label for="title" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Title (optional)</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" placeholder="e.g. Patong Beach sunset" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <div>
                <label for="alt" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Alt text (optional)</label>
                <input id="alt" type="text" name="alt" value="{{ old('alt') }}" placeholder="Describe the image" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-medium text-white shadow-sm transition hover:bg-accent-dark">
                <i class="fa-solid fa-upload text-xs" aria-hidden="true"></i> Upload image
            </button>
            <p class="text-xs text-slate-500 sm:col-span-2 lg:col-span-4">JPG, PNG, WebP or GIF, up to 8 MB. Images are stored in the public uploads folder.</p>
        </form>
    </x-admin.card>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.media.index') }}" class="relative w-full sm:max-w-xs">
            <label for="media-search" class="sr-only">Search media</label>
            <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
            <input id="media-search" type="search" name="q" value="{{ $search }}" placeholder="Search title, alt or file&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
        </form>
        <p class="font-ui text-xs font-medium text-slate-500">{{ $items->total() }} {{ \Illuminate\Support\Str::plural('image', $items->total()) }}</p>
    </div>

    @if($items->isEmpty())
        <x-admin.empty icon="fa-images" title="No images found" description="Try a different search, or upload your first image above." />
    @else
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
            @foreach($items as $media)
                <article class="flex flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                    <a href="{{ route('admin.media.edit', $media->id) }}" class="aspect-[4/3] overflow-hidden bg-brand-50">
                        <img src="{{ $media->url('thumbnail') }}" alt="{{ $media->altText() }}" loading="lazy" class="h-full w-full object-cover transition duration-500 hover:scale-105">
                    </a>
                    <div class="flex flex-1 flex-col p-3">
                        <p class="line-clamp-1 text-sm font-medium text-brand-900">{{ $media->title ?: $media->filename() }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            @if($media->width && $media->height){{ $media->width }}&times;{{ $media->height }} &middot; @endif
                            @if($media->filesize){{ \App\Support\Format::fileSize($media->filesize) }}@endif
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('admin.media.edit', $media->id) }}" class="inline-flex items-center gap-1 rounded-full border border-brand-200 bg-white px-2.5 py-1 font-ui text-[10px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-pen text-[9px]" aria-hidden="true"></i> Edit</a>
                            <button type="button" data-copy="{{ $media->absoluteUrl() }}" class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-1 font-ui text-[10px] font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-700"><i class="fa-solid fa-copy text-[9px]" aria-hidden="true"></i> Copy URL</button>
                            <form method="POST" action="{{ route('admin.media.destroy', $media->id) }}" data-confirm="Delete this image? It will be removed from the media library.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex h-6 w-6 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete image"><i class="fa-solid fa-trash-can text-[9px]" aria-hidden="true"></i></button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection

