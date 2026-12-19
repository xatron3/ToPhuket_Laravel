@extends('admin.layout')

@section('title', 'Site settings')

@section('content')
    @php
        $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
        $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
        $socialRows = old('social', $social);
        $guideRows = old('guides', $guides);
        $quickLinkRows = old('quick_links', $quickLinks);
        $adsenseEnabledValue = (string) old('adsense_enabled', $adsenseEnabled ? '1' : '0');
        $adsenseClientValue = old('adsense_client', $adsenseClient);
        $adsenseSlotRows = old('adsense_slots', $adsenseSlots);
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid gap-6 xl:grid-cols-2">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-display text-lg font-bold text-brand-900">Site identity</h2>
                <p class="mt-1 text-sm text-slate-500">Overrides the defaults in config/site.php.</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="name" class="{{ $labelClass }}">Site name</label>
                        <input id="name" name="name" type="text" required value="{{ old('name', $name) }}" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <label for="tagline" class="{{ $labelClass }}">Tagline</label>
                        <input id="tagline" name="tagline" type="text" value="{{ old('tagline', $tagline) }}" class="{{ $inputClass }}">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $labelClass }}">Logo</label>
                        @include('admin.partials.media-field', ['inputName' => 'logo_media_id', 'value' => old('logo_media_id', $logoId)])
                    </div>
                    <div class="sm:col-span-2">
                        <label for="home_page_id" class="{{ $labelClass }}">Homepage</label>
                        <select id="home_page_id" name="home_page_id" class="{{ $inputClass }}">
                            <option value="">Use config default</option>
                            @foreach($pages as $pageOption)
                                <option value="{{ $pageOption->id }}" @selected((string) old('home_page_id', $homePageId) === (string) $pageOption->id)>{{ $pageOption->title }} ({{ $pageOption->slug }}){{ $pageOption->status === 'publish' ? '' : ' - draft' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
                <h2 class="font-display text-lg font-bold text-brand-900">Footer</h2>
                <div class="mt-4">
                    <label for="footer_about" class="{{ $labelClass }}">About text</label>
                    <textarea id="footer_about" name="footer_about" rows="6" class="{{ $inputClass }}">{{ old('footer_about', $footerAbout) }}</textarea>
                </div>
            </section>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" data-repeater>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Social profiles</h2>
                    <p class="mt-1 text-sm text-slate-500">Shown in the header bar and footer. Icon names use Font Awesome brand names (e.g. instagram, facebook-f).</p>
                </div>
                <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add profile</button>
            </div>
            <div class="mt-4 space-y-3" data-repeater-rows>
                @foreach($socialRows as $index => $row)
                    @include('admin.settings._social-row', ['index' => $index, 'name' => $row['name'] ?? '', 'icon' => $row['icon'] ?? '', 'url' => $row['url'] ?? ''])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('admin.settings._social-row', ['index' => '__INDEX__', 'name' => '', 'icon' => '', 'url' => ''])
            </template>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" data-repeater>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Footer: popular guides</h2>
                </div>
                <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add link</button>
            </div>
            <div class="mt-4 space-y-3" data-repeater-rows>
                @foreach($guideRows as $index => $row)
                    @include('admin.settings._link-row', ['index' => $index, 'prefix' => 'guides', 'label' => $row['label'] ?? '', 'url' => $row['url'] ?? ''])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('admin.settings._link-row', ['index' => '__INDEX__', 'prefix' => 'guides', 'label' => '', 'url' => ''])
            </template>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6" data-repeater>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-900">Footer: company links</h2>
                </div>
                <button type="button" data-repeater-add class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add link</button>
            </div>
            <div class="mt-4 space-y-3" data-repeater-rows>
                @foreach($quickLinkRows as $index => $row)
                    @include('admin.settings._link-row', ['index' => $index, 'prefix' => 'quick_links', 'label' => $row['label'] ?? '', 'url' => $row['url'] ?? ''])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('admin.settings._link-row', ['index' => '__INDEX__', 'prefix' => 'quick_links', 'label' => '', 'url' => ''])
            </template>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-card sm:p-6">
            <h2 class="font-display text-lg font-bold text-brand-900">AdSense</h2>
            <p class="mt-1 text-sm text-slate-500">Google AdSense publisher ID and ad unit slot IDs. Ads only render once a valid publisher ID is saved. Find the publisher ID in AdSense &rarr; Account &rarr; Settings, and create responsive Display ad units under Ads &rarr; By ad unit.</p>
            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <input type="hidden" name="adsense_enabled" value="0">
                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-3 text-sm font-medium text-slate-700">
                        <input type="checkbox" name="adsense_enabled" value="1" @checked($adsenseEnabledValue === '1') class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>Enable AdSense ads
                            <span class="mt-0.5 block text-xs font-normal text-slate-500">Turn off to hide every ad slot without removing the IDs.</span>
                        </span>
                    </label>
                </div>
                <div class="sm:col-span-2">
                    <label for="adsense_client" class="{{ $labelClass }}">Publisher ID</label>
                    <input id="adsense_client" name="adsense_client" type="text" value="{{ $adsenseClientValue }}" placeholder="ca-pub-1234567890123456" class="{{ $inputClass }} font-mono text-xs">
                    <p class="mt-1.5 text-xs text-slate-500">Accepts ca-pub-… or pub-…. When empty, no AdSense script or ads are output.</p>
                    @error('adsense_client')<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                </div>
                @foreach($adsensePlacements as $placement => $description)
                    <div>
                        <label for="adsense_slot_{{ $placement }}" class="{{ $labelClass }}">{{ $description }}</label>
                        <input id="adsense_slot_{{ $placement }}" name="adsense_slots[{{ $placement }}]" type="text" inputmode="numeric" value="{{ $adsenseSlotRows[$placement] ?? '' }}" placeholder="Ad unit slot ID" class="{{ $inputClass }} font-mono text-xs">
                        @error('adsense_slots.'.$placement)<p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
            <p class="mt-4 text-xs leading-relaxed text-slate-500">Leave a slot empty to disable that placement. The <a href="/ads.txt" target="_blank" class="font-medium text-brand-700 underline hover:text-accent">ads.txt</a> file is generated automatically from the publisher ID. Remember to enable a consent message (Privacy &amp; messaging) in AdSense for EEA/UK visitors.</p>
        </section>

        @include('admin.partials.save-bar', [
            'saveLabel' => 'Save settings',
            'viewUrl' => url('/'),
            'viewLabel' => 'View site',
        ])
    </form>
@endsection