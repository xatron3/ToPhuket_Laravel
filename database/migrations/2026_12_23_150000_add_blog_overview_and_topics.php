<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * New topic categories for the blog hub and the posts filed under them.
     * Posts keep their existing categories; these are added alongside.
     *
     * @var array<string, array{name: string, posts: array<int, string>}>
     */
    private array $topics = [
        'beaches-islands' => [
            'name' => 'Beaches & Islands',
            'posts' => [
                'best-phuket-beaches-hidden-gems',
                'quiet-beaches-phuket-families',
                'best-island-hopping-tours-phuket',
                'things-to-do-in-phi-phi-islands',
                'phi-phi-viewpoints-guide',
                'top-7-sunset-spots-in-phuket-you-shouldnt-miss',
            ],
        ],
        'nightlife' => [
            'name' => 'Nightlife',
            'posts' => [
                'best-clubs-on-bangla-road-patong',
                'bangla-road-patong-beach',
                'rooftop-bars-patong',
                'best-rooftop-bars-phuket',
                'best-beach-clubs-in-patong',
                'best-shisha-bars-patong',
                'phuket-activities-for-adults',
                'surf-house-patong-phuket',
            ],
        ],
        'where-to-stay' => [
            'name' => 'Where to Stay',
            'posts' => [
                'where-to-stay-in-phuket',
                'best-hotels-in-phuket',
                'best-budget-hotels-in-phuket',
            ],
        ],
    ];

    /**
     * Existing categories that a post should also be filed under.
     *
     * @var array<string, array<int, string>>
     */
    private array $additions = [
        'best-time-to-visit-phuket' => ['weather-guides'],
        'phuket-rainy-season-guide-what-to-expect-things-to-do' => ['weather-guides'],
        'money-in-phuket' => ['travel-tips'],
        'phuket-jet-ski-scam-advice' => ['travel-tips'],
        'grab-phuket-guide' => ['travel-tips'],
        'things-to-do-in-phuket-city-old-town' => ['activities'],
        'family-friendly-things-to-do-in-karon-beach-phuket' => ['activities'],
        'surf-house-patong-phuket' => ['activities'],
        'did-thailand-ban-cannabis-in-2025' => ['cannabis'],
    ];

    /**
     * Point the /blog/ page at the new overview view and give it a clearer
     * title, add the topic categories and file the matching posts.
     */
    public function up(): void
    {
        $now = now();

        DB::table('contents')
            ->where('type', 'page')
            ->where('slug', 'blog')
            ->update([
                'title' => 'Phuket Travel Guides & Blog',
                'view' => 'pages.blog',
                'updated_at' => $now,
            ]);

        $categoryIds = DB::table('terms')->where('taxonomy', 'category')->pluck('id', 'slug')->all();

        foreach ($this->topics as $slug => $topic) {
            if (! isset($categoryIds[$slug])) {
                $categoryIds[$slug] = DB::table('terms')->insertGetId([
                    'taxonomy' => 'category',
                    'name' => $topic['name'],
                    'slug' => $slug,
                    'description' => null,
                    'parent_id' => null,
                    'count' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $links = [];

        foreach ($this->topics as $slug => $topic) {
            foreach ($topic['posts'] as $postSlug) {
                $links[$postSlug][] = $slug;
            }
        }

        foreach ($this->additions as $postSlug => $slugs) {
            foreach ($slugs as $slug) {
                $links[$postSlug][] = $slug;
            }
        }

        foreach ($links as $postSlug => $termSlugs) {
            $contentId = DB::table('contents')
                ->where('type', 'post')
                ->where('slug', $postSlug)
                ->value('id');

            if (! $contentId) {
                continue;
            }

            foreach (array_unique($termSlugs) as $termSlug) {
                $termId = $categoryIds[$termSlug] ?? null;

                if (! $termId) {
                    continue;
                }

                $exists = DB::table('content_term')
                    ->where('content_id', $contentId)
                    ->where('term_id', $termId)
                    ->exists();

                if (! $exists) {
                    DB::table('content_term')->insert([
                        'content_id' => $contentId,
                        'term_id' => $termId,
                    ]);
                }
            }
        }
    }

    /**
     * Remove the topic categories and the category links added above.
     */
    public function down(): void
    {
        $now = now();

        $topicIds = DB::table('terms')
            ->where('taxonomy', 'category')
            ->whereIn('slug', array_keys($this->topics))
            ->pluck('id')
            ->all();

        if ($topicIds !== []) {
            DB::table('content_term')->whereIn('term_id', $topicIds)->delete();
            DB::table('terms')->whereIn('id', $topicIds)->delete();
        }

        foreach ($this->additions as $postSlug => $termSlugs) {
            $contentId = DB::table('contents')
                ->where('type', 'post')
                ->where('slug', $postSlug)
                ->value('id');

            if (! $contentId) {
                continue;
            }

            $termIds = DB::table('terms')
                ->where('taxonomy', 'category')
                ->whereIn('slug', $termSlugs)
                ->pluck('id')
                ->all();

            if ($termIds !== []) {
                DB::table('content_term')
                    ->where('content_id', $contentId)
                    ->whereIn('term_id', $termIds)
                    ->delete();
            }
        }

        DB::table('contents')
            ->where('type', 'page')
            ->where('slug', 'blog')
            ->where('view', 'pages.blog')
            ->update([
                'title' => 'Blog',
                'view' => null,
                'updated_at' => $now,
            ]);
    }
};
