@extends('admin.layout')

@section('title', 'Categories & tags')
@section('breadcrumb', 'Library / Categories & tags')

@section('content')
    <x-admin.page-header :title="'Categories & tags'" description="Taxonomies used by guides, restaurants, activities and nightlife listings.">
        <x-admin.button :href="route('admin.terms.create', ['taxonomy' => $taxonomy ?: 'category'])" icon="fa-plus">Add term</x-admin.button>
    </x-admin.page-header>

    <nav class="flex flex-wrap gap-1.5" aria-label="Taxonomies">
        <a href="{{ route('admin.terms.index') }}" @if($taxonomy === '') aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold transition {{ $taxonomy === '' ? 'border-brand-900 bg-brand-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
            All terms
        </a>
        @foreach($taxonomies as $taxKey => $taxLabel)
            <a href="{{ route('admin.terms.index', ['taxonomy' => $taxKey]) }}" @if($taxonomy === $taxKey) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 font-ui text-xs font-semibold transition {{ $taxonomy === $taxKey ? 'border-brand-900 bg-brand-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                {{ $taxLabel }}
                <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $taxonomy === $taxKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$taxKey] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    <section class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card">
        <form method="GET" action="{{ route('admin.terms.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            @if($taxonomy !== '')
                <input type="hidden" name="taxonomy" value="{{ $taxonomy }}">
            @endif
            <div class="relative min-w-[220px] flex-1">
                <label for="term-search" class="sr-only">Search terms</label>
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs text-slate-400" aria-hidden="true"></i>
                <input id="term-search" type="search" name="q" value="{{ $search }}" placeholder="Term name or slug&hellip;" class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
            </button>
            @if($search !== '')
                <a href="{{ route('admin.terms.index', array_filter(['taxonomy' => $taxonomy])) }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-sm font-semibold text-brand-700 transition hover:text-accent">Clear</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50/80 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Name</th>
                        <th class="px-5 py-3 font-semibold">Slug</th>
                        <th class="px-5 py-3 font-semibold">Taxonomy</th>
                        <th class="px-5 py-3 font-semibold">Used by</th>
                        <th class="px-5 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $term)
                        <tr class="transition hover:bg-brand-50/40">
                            <td class="px-5 py-3 font-medium text-brand-800">{{ $term->name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $term->slug }}</td>
                            <td class="px-5 py-3">
                                <x-admin.badge tone="brand">{{ $term->taxonomyLabel() }}</x-admin.badge>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $term->contents_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <x-admin.button :href="route('admin.terms.edit', $term->id)" variant="secondary" size="sm" icon="fa-pen">Edit</x-admin.button>
                                    <form method="POST" action="{{ route('admin.terms.destroy', $term->id) }}" data-confirm="Delete this term? It will be removed from all content.">
                                        @csrf
                                        @method('DELETE')
                                        <x-admin.button type="submit" variant="icon-danger" icon="fa-trash-can" aria-label="Delete term" />
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-6">
                                <x-admin.empty icon="fa-tags" title="No terms found" description="Try a different search, or add a new term.">
                                    <x-admin.button :href="route('admin.terms.create', ['taxonomy' => $taxonomy ?: 'category'])" size="sm" icon="fa-plus">Add term</x-admin.button>
                                </x-admin.empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @include('admin.partials.pagination', ['paginator' => $items])
@endsection

