<div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4" data-repeater-row>
    <div class="flex items-start gap-3">
        <span class="mt-1 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-brand-50 font-ui text-[11px] font-semibold text-brand-700" aria-hidden="true">
            <i class="fa-solid fa-circle-question"></i>
        </span>
        <div class="min-w-0 flex-1 space-y-3">
            <div>
                <label class="mb-1 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500" for="faq-q-{{ $index }}">Question</label>
                <input id="faq-q-{{ $index }}" type="text" name="faqs[{{ $index }}][question]" value="{{ $question }}" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">
            </div>
            <div>
                <label class="mb-1 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500" for="faq-a-{{ $index }}">Answer (HTML allowed)</label>
                @include('admin.partials.code-editor', [
                    'inputName' => 'faqs['.$index.'][answer]',
                    'id' => 'faq-a-'.$index,
                    'value' => $answer,
                    'rows' => 3,
                    'toolbar' => true,
                ])
            </div>
        </div>
        <button type="button" class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-400 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600" data-repeater-remove aria-label="Remove FAQ">
            <i class="fa-solid fa-trash-can text-xs" aria-hidden="true"></i>
        </button>
    </div>
</div>
