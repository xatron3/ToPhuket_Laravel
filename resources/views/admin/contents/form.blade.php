@extends('admin.layout')

@section('title', $content->exists ? 'Edit '.$typeLabel : 'New '.$typeLabel)
@section('breadcrumb', 'Content / '.$typeLabel.' / '.($content->exists ? 'Edit' : 'New'))

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $viewUrl = $content->exists
            ? ($content->status === 'publish' ? url($content->urlPath()) : route('admin.contents.preview', [$type, $content->id]))
            : url('/');
        $viewLabel = $content->exists
            ? ($content->status === 'publish' ? 'View on site' : 'Preview draft')
            : 'View site';
        $jumpLinks = [['#basics', 'Basics', 'fa-align-left']];
        foreach ($sections as $section) {
            $jumpLinks[] = ['#section-'.\Illuminate\Support\Str::slug($section['title']), $section['title'], 'fa-sliders'];
        }
        $jumpLinks[] = ['#faqs', 'FAQs', 'fa-circle-question'];
        $jumpLinks[] = ['#publish', 'Publish', 'fa-circle-up'];
        $jumpLinks[] = ['#featured-image', 'Featured image', 'fa-image'];
        if ($taxonomyTerms->isNotEmpty()) {
            $jumpLinks[] = ['#categories-tags', 'Categories & tags', 'fa-tags'];
        }
        $jumpLinks[] = ['#seo', 'SEO', 'fa-magnifying-glass-chart'];
    @endphp

    <x-admin.page-header :eyebrow="$typeLabel" :title="$content->exists ? ($content->title ?: 'Untitled '.$typeLabel) : 'New '.$typeLabel" :description="$content->exists ? 'Last updated '.($content->updated_at?->diffForHumans() ?? 'just now').'.' : 'Fill in the basics and save. You can fine-tune everything else afterwards.'">
        @if($content->exists)
            <x-admin.badge :tone="$content->status === 'publish' ? 'emerald' : 'amber'">{{ $content->status === 'publish' ? 'Published' : 'Draft' }}</x-admin.badge>
        @endif
        <x-admin.button :href="route('admin.contents.index', $type)" variant="secondary" size="sm" icon="fa-arrow-left">All {{ strtolower($typeLabel) }}</x-admin.button>
        <x-admin.button :href="$viewUrl" target="_blank" rel="noopener" variant="outline" size="sm" icon="fa-arrow-up-right-from-square">{{ $viewLabel }}</x-admin.button>
    </x-admin.page-header>

    <nav class="sticky top-16 z-20 -mx-4 flex gap-1.5 overflow-x-auto border-y border-slate-200/70 bg-slate-50/95 px-4 py-2 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8" aria-label="Form sections">
        @foreach($jumpLinks as [$href, $label, $icon])
            <a href="{{ $href }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 font-ui text-[11px] font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
                <i class="fa-solid {{ $icon }} text-[10px] text-brand-500" aria-hidden="true"></i> {{ $label }}
            </a>
        @endforeach
    </nav>

    <form method="POST" action="{{ $action }}" class="space-y-6" data-dirty-guard>
        @csrf
        @if($content->exists)
            @method('PUT')
        @endif

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
            <div class="min-w-0 space-y-6">
                <x-admin.card id="basics" title="Basics" description="Title, URL and the main body shown on the page." icon="fa-align-left" class="scroll-mt-36">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="title" class="{{ $labelClass }}">Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $content->title) }}" required data-slug-source class="{{ $inputClass }} text-base font-medium">
                            @error('title')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="slug" class="{{ $labelClass }}">Slug</label>
                            <input id="slug" name="slug" type="text" value="{{ old('slug', $content->slug) }}" data-slug-input class="{{ $inputClass }} font-mono text-[13px]">
                            <p class="mt-1.5 text-xs text-slate-500">Used in the URL. Leave empty to generate it from the title.</p>
                            @error('slug')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="excerpt" class="{{ $labelClass }}">Excerpt</label>
                            <textarea id="excerpt" name="excerpt" rows="2" class="{{ $inputClass }}">{{ old('excerpt', $content->excerpt) }}</textarea>
                            <p class="mt-1.5 text-xs text-slate-500">Shown on cards, archives and search results. One or two sentences works best.</p>
                        </div>
                        <div id="content-field" class="scroll-mt-36 sm:col-span-2">
                            <label for="content" class="{{ $labelClass }}">Main content</label>
                            @include('admin.partials.content-builder', [
                                'fieldName' => 'content',
                                'fieldId' => 'content',
                                'value' => old('content', $content->content),
                            ])
                        </div>
                    </div>
                </x-admin.card>

                @foreach($sections as $section)
                    <x-admin.card
                        :id="'section-'.\Illuminate\Support\Str::slug($section['title'])"
                        :title="$section['title']"
                        :description="$section['note'] ?? null"
                        icon="fa-sliders"
                        class="scroll-mt-36"
                    >
                        <div class="grid gap-5 sm:grid-cols-2">
                            @foreach($section['fields'] as $field)
                                @include('admin.partials.field', ['field' => $field, 'content' => $content, 'prefix' => 'meta'])
                            @endforeach
                        </div>
                    </x-admin.card>
                @endforeach

                <x-admin.card id="faqs" title="FAQs" description="Shown in the FAQ accordion and FAQ structured data." icon="fa-circle-question" class="scroll-mt-36" data-repeater>
                    <x-slot name="actions">
                        <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                            <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add FAQ
                        </button>
                    </x-slot>
                    <div class="space-y-3" data-repeater-rows>
                        @php $rows = old('faqs', $faqRows->map(fn ($faq) => ['question' => $faq->question, 'answer' => $faq->answer])->all()); @endphp
                        @foreach($rows as $index => $row)
                            @include('admin.partials.faq-row', ['index' => $index, 'question' => $row['question'] ?? '', 'answer' => $row['answer'] ?? ''])
                        @endforeach
                    </div>
                    <template data-repeater-template>
                        @include('admin.partials.faq-row', ['index' => '__INDEX__', 'question' => '', 'answer' => ''])
                    </template>
                </x-admin.card>
            </div>

            <div class="space-y-6">
                @include('admin.contents._sidebar')
            </div>
        </div>

        @include('admin.partials.save-bar', [
            'saveLabel' => $content->exists ? 'Save changes' : 'Create',
            'cancelUrl' => route('admin.contents.index', $type),
            'viewUrl' => $viewUrl,
            'viewLabel' => $viewLabel,
        ])
    </form>

    @if($content->exists)
        <form id="push-content-form" method="POST" action="{{ route('admin.push.store') }}" class="hidden">
            @csrf
            <input type="hidden" name="single" value="{{ $type }}:{{ $content->id }}">
        </form>
    @endif
@endsection

