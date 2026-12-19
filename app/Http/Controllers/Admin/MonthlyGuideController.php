<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\MonthlyGuide;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manages the extra "Also this month" highlights shown in the homepage
 * Phuket by Month section. Code-defined seasonal highlights live in
 * App\Support\MonthlyGuide; rows saved here are merged with them.
 */
class MonthlyGuideController extends Controller
{
    public function edit(): View
    {
        $rows = collect(Settings::array(MonthlyGuide::SETTING_KEY, []))
            ->filter(fn ($row): bool => is_array($row))
            ->map(fn (array $row): array => [
                'month' => (int) ($row['month'] ?? 0),
                'slug' => trim((string) ($row['slug'] ?? '')),
                'hint' => trim((string) ($row['hint'] ?? '')),
                'icon' => (string) ($row['icon'] ?? 'fa-star'),
            ])
            ->values()
            ->all();

        return view('admin.monthly-guide.index', [
            'rows' => $rows,
            'guides' => Article::query()
                ->orderBy('title')
                ->get(['id', 'title', 'slug', 'status'])
                ->mapWithKeys(fn (Article $article): array => [
                    $article->slug => trim((string) $article->title).($article->status === 'publish' ? '' : ' (draft)'),
                ])
                ->all(),
            'months' => MonthlyGuide::all(),
            'icons' => MonthlyGuide::ICONS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'highlights' => ['nullable', 'array'],
            'highlights.*.month' => ['nullable', 'integer', 'between:1,12'],
            'highlights.*.slug' => ['nullable', 'string', 'max:255'],
            'highlights.*.hint' => ['nullable', 'string', 'max:255'],
            'highlights.*.icon' => ['nullable', 'string', 'max:100'],
        ]);

        $validSlugs = Article::query()->pluck('slug')->all();

        $rows = collect($data['highlights'] ?? [])
            ->filter(fn ($row): bool => is_array($row)
                && filled($row['month'] ?? null)
                && filled($row['slug'] ?? null))
            ->map(function (array $row) use ($validSlugs): ?array {
                $slug = trim((string) $row['slug']);

                if (! in_array($slug, $validSlugs, true)) {
                    return null;
                }

                $icon = (string) ($row['icon'] ?? '');

                return [
                    'month' => (int) $row['month'],
                    'slug' => $slug,
                    'hint' => trim((string) ($row['hint'] ?? '')),
                    'icon' => array_key_exists($icon, MonthlyGuide::ICONS) ? $icon : 'fa-star',
                ];
            })
            ->filter()
            ->values()
            ->all();

        Settings::set(MonthlyGuide::SETTING_KEY, $rows);

        return redirect()
            ->route('admin.monthly-guide.edit')
            ->with('status', 'Monthly guide highlights saved.');
    }
}
