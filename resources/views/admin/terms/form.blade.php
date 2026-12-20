@extends('admin.layout')

@section('title', $term->exists ? 'Edit term' : 'New term')
@section('breadcrumb', 'Library / Categories & tags / '.($term->exists ? 'Edit' : 'New'))

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
    @endphp

    <x-admin.page-header :title="$term->exists ? ($term->name ?: 'Edit term') : 'New term'" eyebrow="Categories & tags" :description="$term->exists ? 'Update the term details and archive URL.' : 'Create a term to organise guides and listings.'">
        <x-admin.button :href="route('admin.terms.index')" variant="secondary" size="sm" icon="fa-arrow-left">All terms</x-admin.button>
    </x-admin.page-header>

    <form method="POST" action="{{ $action }}" class="mx-auto max-w-2xl space-y-6" data-dirty-guard>
        @csrf
        @if($term->exists)
            @method('PUT')
        @endif

        <x-admin.card title="Term details" icon="fa-tag">
            <div class="grid gap-5">
                <div>
                    <label for="taxonomy" class="{{ $labelClass }}">Taxonomy</label>
                    <select id="taxonomy" name="taxonomy" class="{{ $inputClass }}">
                        @foreach($taxonomies as $taxKey => $taxLabel)
                            <option value="{{ $taxKey }}" @selected((string) old('taxonomy', $term->taxonomy) === (string) $taxKey)>{{ $taxLabel }}</option>
                        @endforeach
                    </select>
                    @error('taxonomy')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="name" class="{{ $labelClass }}">Name</label>
                    <input id="name" name="name" type="text" required value="{{ old('name', $term->name) }}" class="{{ $inputClass }}">
                    @error('name')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="slug" class="{{ $labelClass }}">Slug</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $term->slug) }}" class="{{ $inputClass }} font-mono text-[13px]">
                    <p class="mt-1.5 text-xs text-slate-500">Used in archive URLs. Leave empty to generate it from the name.</p>
                </div>
                <div>
                    <label for="parent_id" class="{{ $labelClass }}">Parent term (optional)</label>
                    <select id="parent_id" name="parent_id" class="{{ $inputClass }}">
                        <option value="">None</option>
                        @foreach($parents as $parent)
                            <option value="{{ $parent->id }}" @selected((string) old('parent_id', $term->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="description" class="{{ $labelClass }}">Description</label>
                    <textarea id="description" name="description" rows="4" class="{{ $inputClass }}">{{ old('description', $term->description) }}</textarea>
                </div>
            </div>
        </x-admin.card>

        @include('admin.partials.save-bar', [
            'saveLabel' => $term->exists ? 'Save changes' : 'Create term',
            'cancelUrl' => route('admin.terms.index'),
        ])
    </form>
@endsection
