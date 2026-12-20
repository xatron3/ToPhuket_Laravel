@extends('admin.layout')

@section('title', 'Site settings')
@section('breadcrumb', 'Administration / Site settings')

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
        $jumpLinks = [
            ['#site-identity', 'Site identity', 'fa-globe'],
            ['#footer', 'Footer', 'fa-shoe-prints'],
            ['#social', 'Social profiles', 'fa-share-nodes'],
            ['#guides', 'Popular guides', 'fa-book'],
            ['#quick-links', 'Company links', 'fa-link'],
            ['#adsense', 'AdSense', 'fa-rectangle-ad'],
        ];
        $repeaterButton = 'inline-flex items-center gap-1.5 rounded-full border border-brand-200 bg-white px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
    @endphp

    <x-admin.page-header title="Site settings" eyebrow="Administration" description="Identity, footer content and advertising settings for the public site." />

    <nav class="sticky top-16 z-20 -mx-4 flex gap-1.5 overflow-x-auto border-y border-slate-200/70 bg-slate-50/95 px-4 py-2 backdrop-blur sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8" aria-label="Settings sections">
        @foreach($jumpLinks as [$href, $label, $icon])
            <a href="{{ $href }}" class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 font-ui text-[11px] font-semibold text-slate-600 transition hover:border-brand-300 hover:text-brand-700">
                <i class="fa-solid {{ $icon }} text-[10px] text-brand-500" aria-hidden="true"></i> {{ $label }}
            </a>
        @endforeach
    </nav>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6" data-dirty-guard>
        @csrf
        @method('PUT')

        <div class="grid gap-6 xl:grid-cols-2">
            <x-admin.card id="site-identity" title="Site identity" description="Overrides the defaults in config/site.php." icon="fa-globe" class="scroll-mt-36">
                <div class="grid gap-5 sm:grid-cols-2">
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
            </x-admin.card>

            <x-admin.card id="footer" title="Footer" description="Shown in the footer about column." icon="fa-shoe-prints" class="scroll-mt-36">
                <div>
                    <label for="footer_about" class="{{ $labelClass }}">About text</label>
                    <textarea id="footer_about" name="footer_about" rows="7" class="{{ $inputClass }}">{{ old('footer_about', $footerAbout) }}</textarea>
                </div>
            </x-admin.card>
        </div>

        <x-admin.card id="social" title="Social profiles" description="Shown in the header bar and footer. Icon names use Font Awesome brand names (e.g. instagram, facebook-f)." icon="fa-share-nodes" class="scroll-mt-36" data-repeater>
            <x-slot name="actions">
                <button type="button" data-repeater-add class="{{ $repeaterButton }}"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add profile</button>
            </x-slot>
            <div class="space-y-3" data-repeater-rows>
                @foreach($socialRows as $index => $row)
                    @include('admin.settings._social-row', ['index' => $index, 'name' => $row['name'] ?? '', 'icon' => $row['icon'] ?? '', 'url' => $row['url'] ?? ''])
                @endforeach
            </div>
            <template data-repeater-template>
                @include('admin.settings._social-row', ['index' => '__INDEX__', 'name' => '', 'icon' => '', 'url' => ''])
            </template>
        </x-admin.card>

        <div class="grid gap-6 xl:grid-cols-2">
            <x-admin.card id="guides" title="Footer: popular guides" description="Links listed in the footer guides column." icon="fa-book" class="scroll-mt-36" data-repeater>
                <x-slot name="actions">
                    <button type="button" data-repeater-add class="{{ $repeaterButton }}"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add link</button>
                </x-slot>
                <div class="space-y-3" data-repeater-rows>
                    @foreach($guideRows as $index => $row)
                        @include('admin.settings._link-row', ['index' => $index, 'prefix' => 'guides', 'label' => $row['label'] ?? '', 'url' => $row['url'] ?? ''])
                    @endforeach
                </div>
                <template data-repeater-template>
                    @include('admin.settings._link-row', ['index' => '__INDEX__', 'prefix' => 'guides', 'label' => '', 'url' => ''])
                </template>
            </x-admin.card>

            <x-admin.card id="quick-links" title="Footer: company links" description="Links listed in the footer company column." icon="fa-link" class="scroll-mt-36" data-repeater>
                <x-slot name="actions">
                    <button type="button" data-repeater-add class="{{ $repeaterButton }}"><i class="fa-solid fa-plus text-[10px]" aria-hidden="true"></i> Add link</button>
                </x-slot>
                <div class="space-y-3" data-repeater-rows>
                    @foreach($quickLinkRows as $index => $row)
                        @include('admin.settings._link-row', ['index' => $index, 'prefix' => 'quick_links', 'label' => $row['label'] ?? '', 'url' => $row['url'] ?? ''])
                    @endforeach
                </div>
                <template data-repeater-template>
                    @include('admin.settings._link-row', ['index' => '__INDEX__', 'prefix' => 'quick_links', 'label' => '', 'url' => ''])
                </template>
            </x-admin.card>
        </div>

        <x-admin.card id="adsense" title="AdSense" description="Google AdSense publisher ID and ad unit slot IDs. Ads only render once a valid publisher ID is saved. Find the publisher ID in AdSense → Account → Settings, and create responsive Display ad units under Ads → By ad unit." icon="fa-rectangle-ad" class="scroll-mt-36">
            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <input type="hidden" name="adsense_enabled" value="0">
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-brand-300">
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
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">Leave a slot empty to disable that placement. The <a href="/ads.txt" target="_blank" class="font-medium text-brand-700 underline hover:text-accent">ads.txt</a> file is generated automatically from the publisher ID. Remember to enable a consent message (Privacy &amp; messaging) in AdSense for EEA/UK visitors.</p>
        </x-admin.card>

        @include('admin.partials.save-bar', [
            'saveLabel' => 'Save settings',
            'viewUrl' => url('/'),
            'viewLabel' => 'View site',
        ])
    </form>
@endsection


