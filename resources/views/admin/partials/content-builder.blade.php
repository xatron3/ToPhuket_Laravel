@php
    $builderBlocks = [
        'paragraph' => ['label' => 'Paragraph', 'icon' => 'fa-align-left'],
        'heading' => ['label' => 'Heading', 'icon' => 'fa-heading'],
        'image' => ['label' => 'Image', 'icon' => 'fa-image'],
        'list' => ['label' => 'List', 'icon' => 'fa-list-ul'],
        'quote' => ['label' => 'Quote', 'icon' => 'fa-quote-left'],
        'button' => ['label' => 'Button', 'icon' => 'fa-hand-pointer'],
        'divider' => ['label' => 'Divider', 'icon' => 'fa-minus'],
        'html' => ['label' => 'HTML', 'icon' => 'fa-code'],
    ];
    $tabClass = 'rounded-full px-3.5 py-1.5 font-ui text-[11px] font-semibold transition';
    $addButtonClass = 'inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
    $inlineButtonClass = 'rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-600 transition hover:border-brand-400 hover:text-brand-700';
    $builderValue = $value ?? '';
@endphp

<div data-content-builder>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white p-1" role="tablist" aria-label="Content editor mode">
            <button type="button" role="tab" aria-selected="true" data-builder-tab="builder" class="{{ $tabClass }} bg-brand-900 text-white">Content builder</button>
            <button type="button" role="tab" aria-selected="false" data-builder-tab="source" class="{{ $tabClass }} text-slate-600 hover:text-brand-700">HTML source</button>
        </div>
        <div class="flex flex-wrap gap-1.5" aria-label="Inline formatting" data-builder-inline-toolbar>
            <button type="button" data-builder-inline="bold" class="{{ $inlineButtonClass }}">Bold</button>
            <button type="button" data-builder-inline="italic" class="{{ $inlineButtonClass }}">Italic</button>
            <button type="button" data-builder-inline="link" class="{{ $inlineButtonClass }}">Link</button>
        </div>
    </div>

    <div data-builder-pane="builder">
        <div class="space-y-3" data-builder-blocks></div>
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-8 text-center" data-builder-empty>
            <p class="font-card text-sm font-semibold text-brand-900">Start building your content</p>
            <p class="mt-1 text-xs text-slate-500">Add headings, paragraphs, images and more with the buttons below.</p>
        </div>
        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3">
            <p class="font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">Add block</p>
            <div class="mt-2 flex flex-wrap gap-1.5">
                @foreach($builderBlocks as $blockType => $blockMeta)
                    <button type="button" data-builder-add="{{ $blockType }}" class="{{ $addButtonClass }}">
                        <i class="fa-solid {{ $blockMeta['icon'] }} text-[11px]" aria-hidden="true"></i> {{ $blockMeta['label'] }}
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    <div class="hidden" data-builder-pane="source">
        @include('admin.partials.code-editor', [
            'inputName' => $fieldName ?? 'content',
            'id' => $fieldId ?? 'content',
            'value' => $builderValue,
            'rows' => 16,
            'toolbar' => true,
        ])
    </div>

    <p class="mt-1.5 text-xs text-slate-500">Blocks are saved as clean HTML inside the styled content area. Switch to HTML source to paste or fine-tune raw markup.</p>
</div>
