@php
    $editorId = $id ?? 'code-'.str_replace(['_', '.', '[', ']'], '-', $inputName);
    $editorRows = $rows ?? 8;
    $editorToolbar = $toolbar ?? true;
    $editorTags = [
        ['h2', 'H2'],
        ['h3', 'H3'],
        ['p', 'P'],
        ['strong', 'Bold'],
        ['em', 'Italic'],
        ['a', 'Link'],
        ['ul', 'List'],
        ['blockquote', 'Quote'],
        ['hr', 'Divider'],
    ];
    $toolbarButtonClass = 'rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-ui text-[11px] font-semibold text-slate-600 transition hover:border-brand-400 hover:text-brand-700';
@endphp

<div class="overflow-hidden rounded-xl border border-slate-200 bg-white focus-within:border-brand-400" data-code-editor>
    @if($editorToolbar)
        <div class="flex flex-wrap items-center gap-1.5 border-b border-slate-200 bg-slate-50/70 px-2.5 py-2" aria-label="Formatting helpers">
            @foreach($editorTags as [$tag, $tagLabel])
                <button type="button" data-editor-insert="{{ $tag }}" data-editor-target="{{ $editorId }}" class="{{ $toolbarButtonClass }}">{{ $tagLabel }}</button>
            @endforeach
            <span class="ml-auto font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-400">HTML</span>
        </div>
    @endif
    <div class="flex max-h-[420px] overflow-auto">
        <pre class="select-none border-r border-slate-200 bg-slate-50/70 px-2.5 py-3 text-right font-mono text-[13px] leading-relaxed text-slate-400" aria-hidden="true" data-code-gutter>1</pre>
        <textarea id="{{ $editorId }}" name="{{ $inputName }}" rows="{{ $editorRows }}" wrap="off" spellcheck="false" data-code-input class="min-h-[6rem] flex-1 resize-none overflow-x-auto border-0 bg-transparent px-3.5 py-3 font-mono text-[13px] leading-relaxed text-slate-700 outline-none focus:ring-0">{{ $value }}</textarea>
    </div>
</div>
