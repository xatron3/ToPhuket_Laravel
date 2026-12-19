<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Support\Ads;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $footer = config('site.footer', []);

        $adsenseSlots = [];

        foreach (array_keys(Ads::PLACEMENTS) as $placement) {
            $adsenseSlots[$placement] = (string) Settings::get(
                'adsense.slots.'.$placement,
                (string) config('adsense.slots.'.$placement, '')
            );
        }

        return view('admin.settings.index', [
            'name' => (string) Settings::get('site.name', config('site.name')),
            'tagline' => (string) Settings::get('site.tagline', config('site.tagline')),
            'logoId' => (string) Settings::get('site.logo_media_id', (string) config('site.logo_media_id')),
            'homePageId' => (string) Settings::get('site.home_page_id', (string) config('site.home_page_id')),
            'footerAbout' => (string) Settings::get('site.footer.about', $footer['about'] ?? ''),
            'social' => Settings::array('site.social', config('site.social', [])),
            'guides' => Settings::array('site.footer.guides', $footer['guides'] ?? []),
            'quickLinks' => Settings::array('site.footer.quick_links', $footer['quick_links'] ?? []),
            'pages' => Content::query()->where('type', 'page')->orderBy('title')->get(['id', 'title', 'slug', 'status']),
            'adsenseEnabled' => filter_var(Ads::config('enabled', true), FILTER_VALIDATE_BOOLEAN),
            'adsenseClient' => (string) Settings::get('adsense.client', (string) config('adsense.client', '')),
            'adsenseSlots' => $adsenseSlots,
            'adsensePlacements' => Ads::PLACEMENTS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'home_page_id' => ['nullable', 'integer', 'exists:contents,id'],
            'footer_about' => ['nullable', 'string', 'max:1000'],
            'social' => ['nullable', 'array'],
            'social.*.name' => ['nullable', 'string', 'max:100'],
            'social.*.icon' => ['nullable', 'string', 'max:100'],
            'social.*.url' => ['nullable', 'string', 'max:2048'],
            'guides' => ['nullable', 'array'],
            'guides.*.label' => ['nullable', 'string', 'max:255'],
            'guides.*.url' => ['nullable', 'string', 'max:2048'],
            'quick_links' => ['nullable', 'array'],
            'quick_links.*.label' => ['nullable', 'string', 'max:255'],
            'quick_links.*.url' => ['nullable', 'string', 'max:2048'],
            'adsense_enabled' => ['nullable', 'boolean'],
            'adsense_client' => ['nullable', 'string', 'max:40', 'regex:/^(?:ca-)?pub-\d{16}$/'],
            'adsense_slots' => ['nullable', 'array'],
            'adsense_slots.*' => ['nullable', 'string', 'max:20', 'regex:/^\d+$/'],
        ]);

        Settings::set('site.name', $data['name']);
        Settings::set('site.tagline', $data['tagline'] ?? null);
        Settings::set('site.logo_media_id', $data['logo_media_id'] ?? null);
        Settings::set('site.home_page_id', $data['home_page_id'] ?? null);
        Settings::set('site.footer.about', $data['footer_about'] ?? null);

        $social = collect($data['social'] ?? [])
            ->filter(fn (array $row) => filled($row['name'] ?? null) && filled($row['url'] ?? null))
            ->map(fn (array $row) => [
                'name' => (string) $row['name'],
                'icon' => (string) ($row['icon'] ?? ''),
                'url' => (string) $row['url'],
            ])
            ->values()
            ->all();
        Settings::set('site.social', $social);

        $links = static fn (array $rows): array => collect($rows)
            ->filter(fn (array $row) => filled($row['label'] ?? null) && filled($row['url'] ?? null))
            ->map(fn (array $row) => ['label' => (string) $row['label'], 'url' => (string) $row['url']])
            ->values()
            ->all();

        Settings::set('site.footer.guides', $links($data['guides'] ?? []));
        Settings::set('site.footer.quick_links', $links($data['quick_links'] ?? []));

        Settings::set('adsense.enabled', $request->boolean('adsense_enabled') ? '1' : '0');
        Settings::set('adsense.client', filled($data['adsense_client'] ?? null) ? trim((string) $data['adsense_client']) : null);

        foreach (array_keys(Ads::PLACEMENTS) as $placement) {
            $slot = trim((string) ($data['adsense_slots'][$placement] ?? ''));
            Settings::set('adsense.slots.'.$placement, $slot !== '' ? $slot : null);
        }

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }
}
