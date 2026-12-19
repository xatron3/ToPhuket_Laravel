@php
    $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
@endphp

@isset($checklist)
    @include('admin.partials.content-checklist', ['checklist' => $checklist])
@endisset

<section id="publish" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
    <h2 class="font-display text-lg font-bold text-brand-900">Publish</h2>
    <div class="mt-4 space-y-4">
        <div>
            <label for="status" class="{{ $labelClass }}">Status</label>
            <select id="status" name="status" class="{{ $inputClass }}">
                <option value="publish" @selected(old('status', $content->status) === 'publish')>Published</option>
                <option value="draft" @selected(old('status', $content->status) === 'draft')>Draft</option>
            </select>
        </div>
        @if($type === 'page')
            <div>
                <label for="view" class="{{ $labelClass }}">Page template / view</label>
                <select id="view" name="view" class="{{ $inputClass }}">
                    @foreach($pageViews as $viewValue => $viewLabel)
                        <option value="{{ $viewValue }}" @selected((string) old('view', $content->view ?? '') === (string) $viewValue)>{{ $viewLabel }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="published_at" class="{{ $labelClass }}">Publish date</label>
            <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', $content->published_at?->format('Y-m-d\TH:i')) }}" class="{{ $inputClass }}">
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="menu_order" class="{{ $labelClass }}">Order</label>
                <input id="menu_order" type="number" name="menu_order" min="0" value="{{ old('menu_order', $content->menu_order ?? 0) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label for="author_id" class="{{ $labelClass }}">Author</label>
                <select id="author_id" name="author_id" class="{{ $inputClass }}">
                    @foreach($authors as $author)
                        <option value="{{ $author->id }}" @selected((string) old('author_id', $content->author_id) === (string) $author->id)>{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</section>

<section id="featured-image" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
    <h2 class="font-display text-lg font-bold text-brand-900">Featured image</h2>
    <div class="mt-4">
        @include('admin.partials.media-field', ['inputName' => 'featured_image_id', 'value' => old('featured_image_id', $content->featured_image_id)])
    </div>
</section>

@if($taxonomyTerms->isNotEmpty())
    <section id="categories-tags" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
        <h2 class="font-display text-lg font-bold text-brand-900">Categories &amp; tags</h2>
        @php $selected = array_map('strval', old('terms', $selectedTermIds)); @endphp
        <div class="mt-4 space-y-4">
            @foreach($taxonomyTerms as $taxonomy => $terms)
                <div>
                    <p class="mb-1.5 font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ ucfirst(str_replace(['_', '-'], ' ', $taxonomy)) }}</p>
                    <div class="max-h-48 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2">
                        @foreach($terms as $term)
                            <label class="flex items-center gap-2 rounded-lg px-1.5 py-1 text-sm text-slate-700 transition hover:bg-brand-50">
                                <input type="checkbox" name="terms[]" value="{{ $term->id }}" data-term-taxonomy="{{ $taxonomy }}" @checked(in_array((string) $term->id, $selected, true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                {{ $term->name }}
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <a href="{{ route('admin.terms.index') }}" class="inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent"><i class="fa-solid fa-tags text-[10px]" aria-hidden="true"></i> Manage terms</a>
        </div>
    </section>
@endif

<section id="seo" class="scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
    <h2 class="font-display text-lg font-bold text-brand-900">SEO</h2>
    <div class="mt-4 space-y-4">
        <div>
            <label for="seo_title" class="{{ $labelClass }}">SEO title</label>
            <input id="seo_title" name="seo_title" type="text" value="{{ old('seo_title', $content->seo_title) }}" class="{{ $inputClass }}">
        </div>
        <div>
            <label for="seo_description" class="{{ $labelClass }}">Meta description</label>
            <textarea id="seo_description" name="seo_description" rows="3" class="{{ $inputClass }}">{{ old('seo_description', $content->seo_description) }}</textarea>
        </div>
        <div>
            <label for="canonical_url" class="{{ $labelClass }}">Canonical URL</label>
            <input id="canonical_url" name="canonical_url" type="url" value="{{ old('canonical_url', $content->canonical_url) }}" class="{{ $inputClass }}">
        </div>
        <input type="hidden" name="robots_noindex" value="0">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="robots_noindex" value="1" @checked((string) old('robots_noindex', (int) $content->robots_noindex) === '1') class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Hide from search engines (noindex)
        </label>
        <input type="hidden" name="robots_nofollow" value="0">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input type="checkbox" name="robots_nofollow" value="1" @checked((string) old('robots_nofollow', (int) $content->robots_nofollow) === '1') class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            Do not follow links (nofollow)
        </label>
    </div>
</section>

@if($content->exists)
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
        <h2 class="font-display text-lg font-bold text-brand-900">Live site</h2>
        @if(\App\Support\ContentPush::configured())
            <p class="mt-1 text-sm text-slate-500">Push this {{ strtolower($typeLabel) }} to {{ \App\Support\ContentPush::targetUrl() }}. The content body, custom fields, FAQs, terms, SEO fields and images are included.</p>
            <button type="submit" form="push-content-form" class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-accent px-4 py-2 font-card text-xs font-semibold text-white transition hover:bg-accent-dark">
                <i class="fa-solid fa-cloud-arrow-up text-[11px]" aria-hidden="true"></i> Push to live
            </button>
        @else
            <p class="mt-1 text-sm text-slate-500">Connect the live site to push content from this site.</p>
            <a href="{{ route('admin.push.index') }}" class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                <i class="fa-solid fa-cloud-arrow-up text-[11px]" aria-hidden="true"></i> Set up push
            </a>
        @endif
    </section>
@endif

@if($type === 'hotel')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
        <h2 class="font-display text-lg font-bold text-brand-900">AI prompt export &amp; import</h2>
        <p class="mt-1 text-sm text-slate-500">Export this hotel's data as a ChatGPT prompt, or import an updated JSON answer to refresh the review.</p>
        <a href="{{ route('admin.hotels.import', ['existing' => $content->id]) }}" class="mt-3 inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
            <i class="fa-solid fa-wand-magic-sparkles text-[11px]" aria-hidden="true"></i> Open prompt builder
        </a>
    </section>
@endif

@if(in_array($type, ['hotel', 'activity'], true) && $content->exists)
    @php
        $affiliateLink = $content->bookingUrl();
        $affiliateLinkIsTracked = \App\Support\Affiliate::isAffiliateUrl($affiliateLink);
    @endphp
    @if($affiliateLink !== '')
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card">
            <h2 class="font-display text-lg font-bold text-brand-900">Affiliate link</h2>
            <p class="mt-1 text-sm text-slate-500">
                @if($affiliateLinkIsTracked)
                    This outbound booking link is live and tracked with your CJ sub-ID.
                @else
                    This is the outbound booking link visitors will use. Add your CJ IDs under Affiliate links to start tracking it.
                @endif
            </p>
            <input type="text" readonly value="{{ $affiliateLink }}" class="mt-3 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 font-mono text-xs text-slate-600 outline-none">
            <div class="mt-3 flex flex-wrap gap-2">
                <button type="button" data-copy="{{ $affiliateLink }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-copy text-[11px]" aria-hidden="true"></i> Copy link</button>
                <a href="{{ $affiliateLink }}" target="_blank" rel="noopener nofollow" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i> Test link</a>
                <a href="{{ route('admin.affiliate.index') }}" class="inline-flex items-center gap-1.5 px-2 py-2 font-ui text-xs font-semibold text-brand-600 transition hover:text-accent">Affiliate settings</a>
            </div>
        </section>
    @endif
@endif