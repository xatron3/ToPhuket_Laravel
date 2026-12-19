@extends('admin.layout')

@section('title', 'Hotel prompt import')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $cardClass = 'rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6';
        $hintClass = 'mt-1.5 text-xs leading-relaxed text-slate-500';
        $primaryButton = 'inline-flex items-center justify-center gap-2 rounded-full bg-accent px-6 py-2.5 font-card text-sm font-semibold text-white transition hover:bg-accent-dark';
        $outlineButton = 'inline-flex items-center justify-center gap-1.5 rounded-full border border-brand-200 px-4 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
        $copyButton = 'inline-flex shrink-0 items-center justify-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2.5 font-card text-sm font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
        $promptHotelName = $existingHotel?->title ?? $hotelName;
    @endphp

    <div class="space-y-6">
        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-3xl">
                    <h2 class="font-display text-lg font-bold text-brand-900">Hotel prompt export &amp; import</h2>
                    <p class="mt-1 text-sm leading-relaxed text-slate-500">
                        Pick a hotel, copy the generated prompt into ChatGPT (with web browsing if available), then paste the JSON answer it returns into the import box.
                        Every hotel field, room, FAQ and SEO value is included, and the booking URL is always a Booking.com link that is automatically wrapped with your CJ affiliate tracking on the live page.
                    </p>
                    @if($existingHotel)
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 font-ui text-[11px] font-semibold text-brand-700">
                            <i class="fa-solid fa-pen-to-square text-[10px]" aria-hidden="true"></i>
                            Updating existing hotel: {{ $existingHotel->title }}
                            <a href="{{ route('admin.contents.edit', ['hotel', $existingHotel->id]) }}" class="underline">Open editor</a>
                        </p>
                    @endif
                </div>
                <a href="{{ route('admin.contents.index', 'hotel') }}" class="{{ $outlineButton }}">
                    <i class="fa-solid fa-bed text-[11px]" aria-hidden="true"></i> All hotels
                </a>
            </div>
        </section>

        @if($prompt !== '')
            <section class="{{ $cardClass }}" id="hotel-prompt-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-bold text-brand-900">ChatGPT prompt for {{ $promptHotelName }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Copy the prompt, send it to ChatGPT, and paste the JSON it returns into the import box below.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" data-copy-target="#hotel-prompt" class="{{ $copyButton }}">
                            <i class="fa-solid fa-copy text-[11px]" aria-hidden="true"></i> Copy prompt
                        </button>
                        <a href="https://chatgpt.com/" target="_blank" rel="noopener" class="{{ $outlineButton }}">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[11px]" aria-hidden="true"></i> Open ChatGPT
                        </a>
                    </div>
                </div>
                <textarea id="hotel-prompt" rows="18" spellcheck="false" class="mt-4 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 font-mono text-xs leading-relaxed text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">{{ $prompt }}</textarea>
                <p class="{{ $hintClass }}">The prompt is editable if you want to add or remove instructions before copying. It includes the full JSON schema and all allowed values.</p>
            </section>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="{{ $cardClass }}">
                <h2 class="font-display text-lg font-bold text-brand-900">1. Choose a hotel &amp; build the prompt</h2>
                <p class="mt-1 text-sm text-slate-500">Enter a hotel name (or pick one from the pending list below), optionally choose its area, then generate the prompt.</p>

                <form method="GET" action="{{ route('admin.hotels.import') }}" class="mt-4 space-y-4">
                    <div>
                        <label for="hotel-name" class="{{ $labelClass }}">Hotel name</label>
                        <input id="hotel-name" name="hotel" type="text" value="{{ $hotelName }}" list="hotel-idea-names" placeholder="e.g. Amari Phuket" autocomplete="off" class="{{ $inputClass }}">
                        <datalist id="hotel-idea-names">
                            @foreach($ideas as $idea)
                                <option value="{{ $idea['name'] }}"></option>
                            @endforeach
                        </datalist>
                        <p class="{{ $hintClass }}">Leave empty when you only want to export an existing hotel.</p>
                    </div>
                    <div>
                        <label for="hotel-area" class="{{ $labelClass }}">Area / city</label>
                        <select id="hotel-area" name="area" class="{{ $inputClass }}">
                            <option value="">Let ChatGPT choose the best area</option>
                            @foreach($cities as $slug => $title)
                                <option value="{{ $slug }}" @selected($area === $slug)>{{ $title }} ({{ $slug }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="hotel-notes" class="{{ $labelClass }}">Extra notes for ChatGPT (optional)</label>
                        <textarea id="hotel-notes" name="notes" rows="2" placeholder="e.g. focus on families, mention the rooftop bar, compare with nearby resorts..." class="{{ $inputClass }}">{{ $notes }}</textarea>
                    </div>
                    <div>
                        <label for="existing-hotel" class="{{ $labelClass }}">Base on an existing hotel (optional)</label>
                        <select id="existing-hotel" name="existing" class="{{ $inputClass }}">
                            <option value="">Create a new hotel</option>
                            @foreach($existingHotels as $hotel)
                                <option value="{{ $hotel->id }}" @selected($existingHotel?->id === $hotel->id)>{{ $hotel->title }} ({{ $hotel->slug }})</option>
                            @endforeach
                        </select>
                        <p class="{{ $hintClass }}">Export an existing hotel's current JSON into the prompt to improve or update it. Keep its id and slug in the JSON when importing.</p>
                    </div>
                    <button type="submit" class="{{ $primaryButton }}">
                        <i class="fa-solid fa-wand-magic-sparkles text-xs" aria-hidden="true"></i> Generate prompt
                    </button>
                </form>
            </section>

            <section class="{{ $cardClass }}">
                <h2 class="font-display text-lg font-bold text-brand-900">2. Paste the ChatGPT JSON</h2>
                <p class="mt-1 text-sm text-slate-500">Paste the JSON object returned by ChatGPT. Markdown code fences around the JSON are fine - they are stripped automatically.</p>

                <form method="POST" action="{{ route('admin.hotels.import.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="hotel-payload" class="{{ $labelClass }}">JSON output</label>
                        <textarea id="hotel-payload" name="payload" rows="14" required spellcheck="false" placeholder='{"title": "Amari Phuket", "meta": {...}, "rooms": [...], "faqs": [...]}' class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs leading-relaxed text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15">{{ old('payload') }}</textarea>
                        @error('payload')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                    <input type="hidden" name="update_existing" value="0">
                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="update_existing" value="1" @checked(old('update_existing')) class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Update the existing hotel if the JSON matches one already on the site
                            <span class="mt-0.5 block text-xs font-normal text-slate-500">Matches by id first, then by slug when this is ticked. Leave unticked to create a new hotel.</span>
                        </span>
                    </label>
                    <button type="submit" class="{{ $primaryButton }}">
                        <i class="fa-solid fa-file-import text-xs" aria-hidden="true"></i> Import &amp; create hotel
                    </button>
                    <p class="{{ $hintClass }}">
                        All hotel details, rooms, FAQs, SEO fields and the Booking.com URL are imported. If the JSON does not contain a Booking.com URL, a Booking.com search link for the hotel and area is stored so the affiliate link still works. Attach the featured image and gallery on the hotel edit screen after importing.
                    </p>
                </form>
            </section>
        </div>

        <section class="{{ $cardClass }}">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Pending hotel ideas</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $remainingIdeas }} of {{ $ideas->count() }} hotels from the research list are not on the site yet. Pick one to prefill the prompt generator.</p>
                </div>
                <div class="w-full sm:w-72">
                    <label for="idea-filter" class="sr-only">Filter hotels</label>
                    <input id="idea-filter" type="search" placeholder="Filter by hotel, area or type..." data-list-filter="#hotel-ideas" data-list-empty="#idea-empty" class="{{ $inputClass }}">
                </div>
            </div>

            <div class="mt-4 max-h-[560px] overflow-auto rounded-xl border border-slate-200">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50 font-ui text-[11px] uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Hotel</th>
                            <th class="px-4 py-3 font-semibold">Area</th>
                            <th class="px-4 py-3 font-semibold">Stars</th>
                            <th class="hidden px-4 py-3 font-semibold sm:table-cell">Type</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody id="hotel-ideas" class="divide-y divide-slate-100">
                        @foreach($ideas as $idea)
                            <tr class="transition hover:bg-brand-50/40" data-filter-item>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-brand-900">{{ $idea['name'] }}</p>
                                    @if($idea['note'] !== '')
                                        <p class="mt-0.5 text-xs text-slate-500">{{ $idea['note'] }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $idea['area_label'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-amber-600">{{ $idea['stars'] > 0 ? str_repeat('★', $idea['stars']) : '' }}</td>
                                <td class="hidden whitespace-nowrap px-4 py-3 text-xs capitalize text-slate-600 sm:table-cell">{{ $idea['type'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    @if($idea['existing'])
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 font-ui text-[11px] font-semibold text-emerald-700">
                                            <i class="fa-solid fa-check text-[10px]" aria-hidden="true"></i> On site
                                        </span>
                                        <a href="{{ route('admin.contents.edit', ['hotel', $idea['existing']->id]) }}" class="ml-1 inline-flex items-center gap-1 rounded-full border border-slate-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-700">Edit</a>
                                    @else
                                        <a href="{{ route('admin.hotels.import', ['hotel' => $idea['name'], 'area' => $idea['area']]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-3 py-1.5 font-ui text-[11px] font-semibold text-brand-700 transition hover:border-brand-600 hover:bg-brand-50">
                                            <i class="fa-solid fa-wand-magic-sparkles text-[10px]" aria-hidden="true"></i> Create prompt
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                        <tr id="idea-empty" hidden>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">No hotels match that filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="{{ $hintClass }}">The full list is also saved in <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px]">HOTELS_TO_ADD.md</code> at the project root.</p>
        </section>
    </div>
@endsection
