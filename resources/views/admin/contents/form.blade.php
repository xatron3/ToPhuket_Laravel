@extends('admin.layout')

@section('title', $content->exists ? 'Edit '.$typeLabel : 'New '.$typeLabel)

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
    @endphp

    <form method="POST" action="{{ $action }}" class="space-y-6">
        @csrf
        @if($content->exists)
            @method('PUT')
        @endif

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
            <div class="min-w-0 space-y-6">
                <section id="basics" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                    <h2 class="font-display text-lg font-bold text-brand-900">Basics</h2>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="title" class="{{ $labelClass }}">Title</label>
                            <input id="title" name="title" type="text" value="{{ old('title', $content->title) }}" required data-slug-source class="{{ $inputClass }}">
                            @error('title')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="slug" class="{{ $labelClass }}">Slug</label>
                            <input id="slug" name="slug" type="text" value="{{ old('slug', $content->slug) }}" data-slug-input class="{{ $inputClass }}">
                            <p class="mt-1.5 text-xs text-slate-500">Used in the URL. Leave empty to generate it from the title.</p>
                            @error('slug')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="excerpt" class="{{ $labelClass }}">Excerpt</label>
                            <textarea id="excerpt" name="excerpt" rows="2" class="{{ $inputClass }}">{{ old('excerpt', $content->excerpt) }}</textarea>
                        </div>
                        <div id="content-field" class="scroll-mt-24 sm:col-span-2">
                            <label for="content" class="{{ $labelClass }}">Main content</label>
                            @include('admin.partials.content-builder', [
                                'fieldName' => 'content',
                                'fieldId' => 'content',
                                'value' => old('content', $content->content),
                            ])
                        </div>
                    </div>
                </section>

                @foreach($sections as $section)
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                        <h2 class="font-display text-lg font-bold text-brand-900">{{ $section['title'] }}</h2>
                        @if(! empty($section['note']))
                            <p class="mt-1 text-sm text-slate-500">{{ $section['note'] }}</p>
                        @endif
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                            @foreach($section['fields'] as $field)
                                @include('admin.partials.field', ['field' => $field, 'content' => $content, 'prefix' => 'meta'])
                            @endforeach
                        </div>
                    </section>
                @endforeach

                <section id="faqs" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" data-repeater>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-display text-lg font-bold text-brand-900">FAQs</h2>
                            <p class="mt-1 text-sm text-slate-500">Shown in the FAQ accordion and FAQ structured data.</p>
                        </div>
                        <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                            <i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add FAQ
                        </button>
                    </div>
                    <div class="mt-4 space-y-3" data-repeater-rows>
                        @php $rows = old('faqs', $faqRows->map(fn ($faq) => ['question' => $faq->question, 'answer' => $faq->answer])->all()); @endphp
                        @foreach($rows as $index => $row)
                            @include('admin.partials.faq-row', ['index' => $index, 'question' => $row['question'] ?? '', 'answer' => $row['answer'] ?? ''])
                        @endforeach
                    </div>
                    <template data-repeater-template>
                        @include('admin.partials.faq-row', ['index' => '__INDEX__', 'question' => '', 'answer' => ''])
                    </template>
                </section>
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
