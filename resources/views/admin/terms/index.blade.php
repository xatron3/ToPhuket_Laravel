@extends('admin.layout')

@section('title', 'Categories & tags')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-brand-900">Categories &amp; tags</h2>
                <p class="mt-1 text-sm text-slate-500">Taxonomies used by guides, restaurants, activities and nightlife listings.</p>
            </div>
            <a href="{{ route('admin.terms.create', ['taxonomy' => $taxonomy ?: 'category']) }}" class="inline-flex items-center gap-2 rounded-full bg-accent px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i> Add term
            </a>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.terms.index') }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $taxonomy === '' ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                All terms
            </a>
            @foreach($taxonomies as $taxKey => $taxLabel)
                <a href="{{ route('admin.terms.index', ['taxonomy' => $taxKey]) }}" class="inline-flex items-center gap-2 rounded-full border px-4 py-2 font-ui text-xs font-semibold transition {{ $taxonomy === $taxKey ? 'border-brand-600 bg-brand-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-brand-300 hover:text-brand-700' }}">
                    {{ $taxLabel }}
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] {{ $taxonomy === $taxKey ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500' }}">{{ (int) ($counts[$taxKey] ?? 0) }}</span>
                </a>
            @endforeach
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-card">
            <form method="GET" action="{{ route('admin.terms.index') }}" class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
                @if($taxonomy !== '')
                    <input type="hidden" name="taxonomy" value="{{ $taxonomy }}">
                @endif
                <div class="min-w-[200px] flex-1">
                    <label for="term-search" class="mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Search</label>
                    <input id="term-search" type="search" name="q" value="{{ $search }}" placeholder="Term name or slug..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-brand-600 px-5 py-2.5 font-card text-sm font-medium text-white transition hover:bg-brand-700">
                    <i class="fa-solid fa-magnifying-glass text-xs" aria-hidden="true"></i> Search
                </button>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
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
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $term->slug }}</td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-brand-700">{{ $term->taxonomyLabel() }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $term->contents_count }}</td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('admin.terms.edit', $term->id) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-pen text-[10px]" aria-hidden="true"></i> Edit
                                        </a>
                                        <form method="POST" action="{{ route('admin.terms.destroy', $term->id) }}" data-confirm="Delete this term? It will be removed from all content.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" aria-label="Delete term">
                                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">No terms found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @include('admin.partials.pagination', ['paginator' => $items])
    </div>
@endsection