@extends('admin.layout')

@section('title', $typeLabel)
@section('breadcrumb', 'Content / '.$typeLabel)

@section('content')
    <x-admin.page-header :title="$typeLabel" :description="'Create, edit and publish '.strtolower($typeLabel).' across the site.'">
        @if($type === 'hotel')
            <x-admin.button :href="route('admin.hotels.import')" variant="secondary" icon="fa-wand-magic-sparkles">Prompt import</x-admin.button>
        @endif
        <x-admin.button :href="route('admin.contents.create', $type)" icon="fa-plus">Add new</x-admin.button>
    </x-admin.page-header>

    <nav class="flex flex-wrap gap-1.5" aria-label="Content types">
        @foreach(\App\Models\Content::TYPE_LABELS as $tabType => $tabLabel)
            @php $active = $tabType === $type; @endphp
            <a href="{{ route('admin.contents.index', $tabType) }}" @if($active) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold transition {{ $active ? 'border-brand-900 bg-brand-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                {{ $tabLabel }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$tabType] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.contents.index', $type) }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4" data-auto-submit>
            <div class="relative min-w-[220px] flex-1">
                <label for="content-search" class="sr-only">Search</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="content-search" type="search" name="q" value="{{ $search }}" placeholder="Search by title or slug&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <div>
                <label for="content-status" class="sr-only">Status</label>
                <select id="content-status" name="status" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                    <option value="">All statuses</option>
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
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Title</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="hidden px-5 py-3 font-semibold md:table-cell">Published</th>
                        <th class="hidden px-5 py-3 font-semibold lg:table-cell">Terms</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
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
                                <x-admin.badge :tone="$item->status === 'publish' ? 'emerald' : 'amber'">{{ $item->status === 'publish' ? 'Published' : 'Draft' }}</x-admin.badge>
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 text-xs text-slate-500 md:table-cell">{{ $item->published_at?->format('M j, Y') ?? '' }}</td>
                            <td class="hidden px-5 py-3 lg:table-cell">
                                <div class="flex flex-wrap gap-1">
                                    @foreach($item->terms->take(3) as $term)
                                        <span class="rounded-full bg-brand-50 px-2 py-0.5 font-ui text-[10px] font-medium text-brand-700">{{ $term->name }}</span>
                                    @endforeach
                                </div>
                            </td>

                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.contents.edit', [$type, $item->id])" variant="secondary" size="sm" icon="fa-pen">Edit</x-admin.button>
                                    @if(\App\Support\ContentPush::configured())
                                        <button type="submit" form="push-item-form" name="single" value="{{ $type }}:{{ $item->id }}" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" aria-label="Push to live" title="Push to live">
                                            <i class="fa-solid fa-cloud-arrow-up text-[11px]" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                    @if($item->status === 'publish')
                                        <a href="{{ url($item->urlPath()) }}" target="_blank" rel="noopener" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" aria-label="View on the site" title="View on the site">
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    @else
                                        <a href="{{ route('admin.contents.preview', [$type, $item->id]) }}" target="_blank" rel="noopener" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition hover:border-brand-300 hover:bg-brand-50 hover:text-brand-700" aria-label="Preview draft" title="Preview draft">
                                            <i class="fa-solid fa-eye text-[10px]" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.contents.destroy', [$type, $item->id]) }}" data-confirm="Delete this item? This cannot be undone.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete">
                                            <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6">
                                <x-admin.empty icon="fa-file-circle-plus" title="Nothing here yet" description="Try a different search, or create your first entry.">
                                    <x-admin.button :href="route('admin.contents.create', $type)" size="sm" icon="fa-plus">Add new</x-admin.button>
                                </x-admin.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])

    @if(\App\Support\ContentPush::configured())
        <form id="push-item-form" method="POST" action="{{ route('admin.push.store') }}" class="hidden">
            @csrf
        </form>
    @endif
@endsection


