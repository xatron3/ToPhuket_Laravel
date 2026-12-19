@extends('admin.layout')

@section('title', $typeLabel)

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">{{ $typeLabel }}</h2>
                <p class="mt-1 text-sm text-slate-500">Create, edit and publish {{ strtolower($typeLabel) }}.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($type === 'hotel')
                    <a href="{{ route('admin.hotels.import') }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-5 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                        <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i> Prompt import
                    </a>
                @endif
                <a href="{{ route('admin.contents.create', $type) }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                    <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add new
                </a>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach(\App\Models\Content::TYPE_LABELS as $tabType => $tabLabel)
                @php $active = $tabType === $type; @endphp
                <a href="{{ route('admin.contents.index', $tabType) }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $active ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                    {{ $tabLabel }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$tabType] ?? 0) }}</span>
                </a>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <form method="GET" action="{{ route('admin.contents.index', $type) }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
                <div class="min-w-[200px] flex-1">
                    <label for="content-search" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Search</label>
                    <input id="content-search" type="search" name="q" value="{{ $search }}" placeholder="Title or slug..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </div>
                <div>
                    <label for="content-status" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
                    <select id="content-status" name="status" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                        <option value="">All</option>
                        <option value="publish" @selected($status === 'publish')>Published</option>
                        <option value="draft" @selected($status === 'draft')>Draft</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-filter text-xs" aria-hidden="true"></i> Filter
                </button>
                @if($search !== '' || $status !== '')
                    <a href="{{ route('admin.contents.index', $type) }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
                @endif
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Title</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="hidden px-5 py-3 font-semibold md:table-cell">Published</th>
                            <th class="hidden px-5 py-3 font-semibold lg:table-cell">Terms</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">                        @forelse($items as $item)
                            <tr class="transition hover:bg-brand-50/40">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-11 w-16 shrink-0 overflow-hidden rounded-lg bg-brand-50">
                                            @if($item->featuredImage)
                                                <img src="{{ $item->featuredImage->url('thumbnail') }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.contents.edit', [$type, $item->id]) }}" class="line-clamp-1 font-medium text-brand-800 transition hover:text-accent">{{ $item->title ?: '(untitled)' }}</a>
                                            <p class="truncate text-xs text-slate-400">/{{ $item->slug }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 font-ui text-[11px] font-semibold {{ $item->status === 'publish' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                        {{ $item->status === 'publish' ? 'Published' : 'Draft' }}
                                    </span>
                                </td>
                                <td class="hidden px-5 py-3 text-xs text-slate-500 md:table-cell">{{ $item->published_at?->format('M j, Y') ?? '' }}</td>
                                <td class="hidden px-5 py-3 lg:table-cell">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($item->terms->take(3) as $term)
                                            <span class="rounded-full bg-brand-50 px-2 py-0.5 font-ui text-[10px] font-medium text-brand-700">{{ $term->name }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.contents.edit', [$type, $item->id]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        @if(\App\Support\ContentPush::configured())
                                            <button type="submit" form="push-item-form" name="single" value="{{ $type }}:{{ $item->id }}" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-brand-300 hover:text-brand-700" aria-label="Push to live" title="Push to live">
                                                <i class="fa-solid fa-cloud-arrow-up text-[10px]" aria-hidden="true"></i>
                                            </button>
                                        @endif
                                        @if($item->status === 'publish')
                                            <a href="{{ url($item->urlPath()) }}" target="_blank" rel="noopener" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-brand-300 hover:text-brand-700" aria-label="View on the site" title="View on the site">
                                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        @else
                                            <a href="{{ route('admin.contents.preview', [$type, $item->id]) }}" target="_blank" rel="noopener" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-500 transition hover:border-brand-300 hover:text-brand-700" aria-label="Preview draft" title="Preview draft">
                                                <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.contents.destroy', [$type, $item->id]) }}" data-confirm="Delete this item? This cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete">
                                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center">
                                    <p class="font-card text-base font-semibold text-brand-900">Nothing here yet</p>
                                    <p class="mt-1 text-sm text-slate-500">Try a different search, or create your first entry.</p>
                                    <a href="{{ route('admin.contents.create', $type) }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                                        <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add new
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])

        @if(\App\Support\ContentPush::configured())
            <form id="push-item-form" method="POST" action="{{ route('admin.push.store') }}" class="hidden">
                @csrf
            </form>
        @endif
    </div>
@endsection