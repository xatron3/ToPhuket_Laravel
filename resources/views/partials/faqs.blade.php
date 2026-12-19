@php
    $visibleFaqs = collect($faqs ?? [])->filter(fn ($faq) => trim(strip_tags((string) $faq->answer)) !== '');
@endphp

@if($visibleFaqs->isNotEmpty())
    <section class="mt-12" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="mb-5 font-display text-2xl font-bold text-brand-900">Frequently Asked Questions</h2>
        <div class="grid gap-3">
            @foreach($visibleFaqs as $faq)
                <details class="faq-item overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <summary class="relative cursor-pointer list-none px-5 py-4 pr-12 font-card text-base font-medium text-brand-900">
                        {{ $faq->question }}
                    </summary>
                    <div class="faq-answer entry-content border-t border-slate-100 px-5 pb-2 pt-4">{!! $faq->answer !!}</div>
                </details>
            @endforeach
        </div>
    </section>
@endif
