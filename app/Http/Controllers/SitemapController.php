<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Term;
use App\Models\User;
use App\Support\Site;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class SitemapController extends Controller
{
    /**
     * Sitemap index (sitemap_index.xml).
     */
    public function index(): Response
    {
        $sections = [];

        // Sitemap file names keep the legacy URL shapes so previously
        // indexed sitemap URLs keep resolving.
        foreach (config('site.sitemap_types') as $name => $type) {
            $latest = Content::query()->published()->where('type', $type)->max('modified_at');

            $sections[] = [
                'loc' => Site::url("/{$name}-sitemap.xml"),
                'lastmod' => $latest ? date('c', strtotime($latest)) : null,
            ];
        }

        $latestAuthor = User::query()->authors()->max('updated_at');

        $sections[] = [
            'loc' => Site::url('/authors-sitemap.xml'),
            'lastmod' => $latestAuthor ? date('c', strtotime($latestAuthor)) : null,
        ];

        foreach ($this->taxonomies() as $taxonomy) {
            $latest = DB::table('terms')->where('taxonomy', $taxonomy)->max('updated_at');

            $sections[] = [
                'loc' => Site::url("/{$taxonomy}-sitemap.xml"),
                'lastmod' => $latest ? date('c', strtotime($latest)) : null,
            ];
        }

        return response()
            ->view('sitemaps.index', ['sections' => $sections])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Individual sitemap ({name}-sitemap.xml): page, post, beaches, activity,
     * cities, clubs, hotels, restaurants, category, post_tag, location-type
     * and bar_type.
     */
    public function sitemap(string $name): Response
    {
        $urls = [];
        $sitemapTypes = config('site.sitemap_types', []);
        $type = $sitemapTypes[$name] ?? (in_array($name, $sitemapTypes, true) ? $name : null);

        if ($type !== null) {
            $items = Content::query()
                ->published()
                ->where('type', $type)
                ->where('robots_noindex', false)
                ->orderByDesc('modified_at')
                ->get();

            foreach ($items as $item) {
                $urls[] = [
                    'loc' => $item->absoluteUrl(),
                    'lastmod' => ($item->modified_at ?? $item->published_at)?->toAtomString(),
                ];
            }
        } elseif ($name === 'authors') {
            $authors = User::query()
                ->authors()
                ->whereNotNull('slug')
                ->where('slug', '!=', '')
                ->orderBy('name')
                ->get();

            $latestAuthorUpdated = $authors->max('updated_at');

            $urls[] = [
                'loc' => Site::url('/authors/'),
                'lastmod' => $latestAuthorUpdated ? Carbon::parse($latestAuthorUpdated)->toAtomString() : null,
            ];

            foreach ($authors as $author) {
                $latest = $author->publishedContents()->max('modified_at') ?? $author->publishedContents()->max('published_at');

                $urls[] = [
                    'loc' => $author->profileUrl(),
                    'lastmod' => $latest ? Carbon::parse($latest)->toAtomString() : $author->updated_at?->toAtomString(),
                ];
            }
        } elseif (in_array($name, $this->taxonomies(), true)) {
            foreach (Term::query()->where('taxonomy', $name)->orderBy('name')->get() as $termModel) {
                $urls[] = [
                    'loc' => $termModel->absoluteUrl(),
                    'lastmod' => $termModel->updated_at?->toAtomString(),
                ];
            }
        } else {
            abort(404);
        }

        if ($type === 'page' && Site::homePage()) {
            array_unshift($urls, [
                'loc' => Site::url('/'),
                'lastmod' => Site::homePage()->modified_at?->toAtomString(),
            ]);
        }

        if ($type === 'page') {
            $urls[] = ['loc' => Site::url('/trip-planner/'), 'lastmod' => null];
        }

        return response()
            ->view('sitemaps.urlset', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /search',
            'Disallow: /?s=',
            'Allow: /',
            '',
            'Sitemap: '.Site::url('/sitemap_index.xml'),
            '',
        ]);

        return response($content, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    /**
     * @return array<int, string>
     */
    protected function taxonomies(): array
    {
        return ['category', 'post_tag', 'location-type', 'bar_type'];
    }
}
