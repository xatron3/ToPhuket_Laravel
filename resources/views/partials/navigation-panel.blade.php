@php
    $groups = $item['groups'] ?? [];
    $featured = $item['featured'] ?? [];
    $chips = $item['chips'] ?? [];
@endphp

<div class="lg:mx-auto lg:w-full lg:max-w-7xl lg:px-8">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-lift lg:rounded-3xl">
        <div class="grid lg:grid-cols-[220px_minmax(0,1fr)_300px] xl:grid-cols-[260px_minmax(0,1fr)_360px]">
            {{-- Intro panel --}}
            <div class="relative isolate overflow-hidden bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 p-5 text-white lg:p-6">
                <div class="pointer-events-none absolute -right-10 -top-10 -z-10 h-32 w-32 rounded-full bg-sun/25 blur-2xl"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-10 -z-10 h-28 w-28 rounded-full bg-cyan-400/15 blur-2xl"></div>
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sand ring-1 ring-white/20">
                    <i class="fa-solid {{ $item['icon'] }} text-base" aria-hidden="true"></i>
                </span>
                @if(! empty($item['eyebrow']))
                    <p class="mt-4 font-ui text-[10px] font-semibold uppercase tracking-[0.18em] text-sand">{{ $item['eyebrow'] }}</p>
                @endif
                <p class="mt-1 font-display text-xl font-bold leading-tight text-white">{{ $item['title'] }}</p>
                @if(! empty($item['description']))
                    <p class="mt-2 text-[13px] leading-relaxed text-brand-50/85">{{ $item['description'] }}</p>
                @endif
                <a href="{{ $item['url'] }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 font-card text-xs font-semibold text-brand-800 transition hover:-translate-y-0.5 hover:bg-sand hover:text-brand-900">
                    {{ $item['cta_label'] ?? 'View all' }}
                    <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                </a>
            </div>

            {{-- Link groups --}}
            <div class="p-5 lg:p-6">
                <div class="grid gap-x-6 gap-y-6 sm:grid-cols-2">
                    @foreach($groups as $group)
                        <div>
                            <p class="flex items-center gap-2 font-ui text-[11px] font-semibold uppercase tracking-[0.14em] text-brand-600">
                                <span class="h-1.5 w-1.5 rounded-full bg-accent" aria-hidden="true"></span>
                                {{ $group['title'] }}
                            </p>
                            <ul class="mt-2.5 space-y-0.5">
                                @foreach($group['links'] as $link)
                                    <li>
                                        <a href="{{ $link['url'] }}" class="group/link -mx-2 flex items-start gap-2.5 rounded-xl px-2 py-1.5 transition hover:bg-brand-50">
                                            <i class="fa-solid {{ $link['icon'] ?? 'fa-angle-right' }} mt-1 w-3.5 shrink-0 text-center text-[10px] text-brand-400 transition group-hover/link:text-accent" aria-hidden="true"></i>
                                            <span class="min-w-0">
                                                <span class="block font-card text-[13px] font-medium leading-snug text-brand-900 transition group-hover/link:text-brand-600">{{ $link['label'] }}</span>
                                                @if(! empty($link['hint']))
                                                    <span class="mt-0.5 block text-xs leading-snug text-slate-500">{{ $link['hint'] }}</span>
                                                @endif
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>

                @if($chips !== [])
                    <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                        @foreach($chips as $chip)
                            <a href="{{ $chip['url'] }}" class="inline-flex items-center rounded-full bg-brand-50 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:bg-brand-600 hover:text-white">
                                {{ $chip['label'] }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Featured guides --}}
            @if($featured !== [])
                <div class="border-t border-slate-100 bg-brand-50/70 p-5 lg:border-l lg:border-t-0 lg:p-6">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-6 w-6 items-center justify-center rounded-lg bg-accent/10 text-accent">
                            <i class="fa-solid fa-star text-[10px]" aria-hidden="true"></i>
                        </span>
                        <p class="font-ui text-[11px] font-semibold uppercase tracking-[0.14em] text-brand-700">Editor&rsquo;s picks</p>
                    </div>
                    <div class="mt-3 space-y-3">
                        @foreach($featured as $article)
                            @php
                                $category = $article->categoryList()->first();
                                $image = $article->featuredImage;
                            @endphp
                            <a href="{{ $article->urlPath() }}" class="group/card flex gap-3 rounded-2xl border border-white bg-white p-2.5 shadow-card transition duration-200 hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-lift">
                                <div class="relative h-20 w-24 shrink-0 overflow-hidden rounded-xl bg-brand-100">
                                    @if($image)
                                        <img src="{{ $image->url('medium') }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover/card:scale-105">
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    @if($category)
                                        <p class="font-ui text-[10px] font-semibold uppercase tracking-wider text-accent">{{ $category->name }}</p>
                                    @endif
                                    <p class="mt-0.5 font-card text-[13px] font-semibold leading-snug text-brand-900 transition group-hover/card:text-brand-600 line-clamp-3">{{ $article->title }}</p>
                                    <p class="mt-1 font-ui text-[10px] font-medium text-slate-500">{{ $article->readingTime() }} min read</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                    <a href="/blog/" class="mt-4 inline-flex items-center gap-1.5 font-ui text-xs font-semibold text-brand-700 transition hover:text-accent">
                        More travel guides
                        <i class="fa-solid fa-arrow-right text-[9px]" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
