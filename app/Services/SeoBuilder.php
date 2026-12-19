<?php

namespace App\Services;

use App\Models\Content;
use App\Models\Term;
use App\Support\Html;
use App\Support\Site;

/**
 * Builds SEO metadata (titles, descriptions, canonical, robots, Open Graph,
 * Twitter tags and the JSON-LD graph) for every page.
 */
class SeoBuilder
{
    public string $title = '';

    public string $description = '';

    public string $canonical = '';

    public string $robots = 'index, follow';

    public string $ogType = 'website';

    public string $ogTitle = '';

    public string $ogDescription = '';

    public ?string $ogImage = null;

    public string $twitterCard = 'summary_large_image';

    /** @var array<int, array{label: string, url: string|null}> */
    public array $breadcrumbs = [];

    /** @var array<int, array<string, mixed>> */
    public array $schema = [];

    public string $type = 'website';

    public static function home(): self
    {
        $seo = new self;
        $seo->type = 'home';

        $seo->title = $seo->template(config('site.titles.home'), [
            'title' => Site::name(),
            'sitedesc' => Site::tagline(),
        ]);

        $home = Site::homePage();
        $description = $home ? (string) $home->seo_description : '';

        $seo->description = (string) ($description ?: Site::tagline());
        $seo->canonical = Site::url('/');
        $seo->ogTitle = Site::name();
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [['label' => 'Home', 'url' => '/']];
        $seo->schema = $seo->graph([
            $seo->websiteNode(),
            $seo->organizationNode(),
            [
                '@type' => 'WebPage',
                '@id' => $seo->canonical.'#webpage',
                'url' => $seo->canonical,
                'name' => $seo->title,
                'description' => $seo->description,
                'isPartOf' => ['@id' => Site::url('/').'#website'],
                'about' => ['@id' => Site::url('/').'#organization'],
                'inLanguage' => 'en-US',
            ],
        ]);

        return $seo;
    }

    public static function content(Content $content, array $extraFaqs = []): self
    {
        $seo = new self;
        $seo->type = $content->type;
        $template = $content->seo_title ?: config('site.titles.'.$content->type, config('site.titles.page'));

        $seo->title = $seo->template($template, [
            'title' => (string) $content->title,
            'focuskw' => (string) $content->focus_keyword,
        ]);

        $description = (string) $content->seo_description;

        if ($description === '') {
            $description = Html::plainText($content->excerpt ?: $content->content, 155);
        }

        $seo->description = $description;
        $seo->canonical = $content->canonical_url ?: $content->absoluteUrl();
        $seo->robots = $seo->robotsForContent($content);
        $seo->ogType = in_array($content->type, ['post', 'activity', 'restaurant', 'club', 'hotel', 'beach', 'city'], true) ? 'article' : 'website';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $content->featuredImage ? $content->featuredImage->absoluteUrl() : $seo->defaultImage();
        $seo->breadcrumbs = $seo->breadcrumbsForContent($content);
        $seo->schema = $seo->schemaForContent($content, $extraFaqs);

        return $seo;
    }

    public static function term(Term $term, int $page = 1): self
    {
        $seo = new self;
        $seo->type = 'term';

        $seo->title = $seo->template(config('site.titles.'.$term->taxonomy, config('site.titles.category')), [
            'term_title' => $term->name,
            'page' => $page > 1 ? 'Page '.$page : '',
        ]);
        $seo->description = Html::plainText($term->description, 155) ?: $term->name.' — '.Site::name();
        $seo->canonical = $term->absoluteUrl();
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => $term->name, 'url' => null],
        ];

        $seo->robots = 'index, follow';

        $seo->schema = $seo->graph([
            $seo->websiteNode(),
            $seo->organizationNode(),
            [
                '@type' => 'CollectionPage',
                '@id' => $seo->canonical.'#webpage',
                'url' => $seo->canonical,
                'name' => $seo->title,
                'description' => $seo->description,
                'isPartOf' => ['@id' => Site::url('/').'#website'],
                'inLanguage' => 'en-US',
            ],
            $seo->breadcrumbNode(),
        ]);

        return $seo;
    }

    public static function search(string $query): self
    {
        $seo = new self;
        $seo->type = 'search';
        $seo->title = $seo->template((string) config('site.titles.search'), ['searchphrase' => $query]);
        $seo->description = 'Search results for "'.$query.'" on '.Site::name().'.';
        $seo->robots = 'noindex, follow';
        $seo->canonical = Site::url('/?s='.urlencode($query));
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Search results', 'url' => null],
        ];

        return $seo;
    }

    public static function notFound(): self
    {
        $seo = new self;
        $seo->type = '404';
        $seo->title = $seo->template((string) config('site.titles.404'));
        $seo->description = 'The page you were looking for could not be found.';
        $seo->robots = 'noindex, follow';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Page not found', 'url' => null],
        ];

        return $seo;
    }

    /* ---------------------------------------------------------------------
     | Helpers
     | ------------------------------------------------------------------ */

    protected function template(string $template, array $vars = []): string
    {
        $sep = (string) config('site.title_separator', '-');
        $replace = [
            '%%title%%' => (string) ($vars['title'] ?? ''),
            '%%sitename%%' => Site::name(),
            '%%sitedesc%%' => Site::tagline(),
            '%%sep%%' => $sep,
            '%%page%%' => (string) ($vars['page'] ?? ''),
            '%%term_title%%' => (string) ($vars['term_title'] ?? ''),
            '%%searchphrase%%' => (string) ($vars['searchphrase'] ?? ''),
            '%%focuskw%%' => (string) ($vars['focuskw'] ?? ''),
            '%%name%%' => (string) ($vars['name'] ?? ''),
        ];

        $title = strtr($template, $replace);
        $title = (string) preg_replace('/\s+/', ' ', $title);
        $quoted = preg_quote($sep, '/');
        $title = (string) preg_replace('/\s*'.$quoted.'\s*'.$quoted.'\s*/', ' '.$sep.' ', $title);
        $title = (string) preg_replace('/^\s*'.$quoted.'\s*|\s*'.$quoted.'\s*$/', '', $title);

        return trim($title);
    }

    protected function robotsForContent(Content $content): string
    {
        $noindex = $content->robots_noindex || $content->status !== 'publish';
        $nofollow = $content->robots_nofollow;

        return ($noindex ? 'noindex' : 'index').', '.($nofollow ? 'nofollow' : 'follow');
    }

    /**
     * @return array<int, array{label: string, url: string|null}>
     */
    public function breadcrumbsForContent(Content $content): array
    {
        if ($content->type === 'page') {
            if ($content->id === Site::homePageId()) {
                return [['label' => 'Home', 'url' => '/']];
            }

            return [
                ['label' => 'Home', 'url' => '/'],
                ['label' => (string) $content->title, 'url' => null],
            ];
        }

        $crumbs = [['label' => 'Home', 'url' => '/']];
        $hub = null;

        if ($content->type === 'post') {
            $category = $content->categoryList()->first();
            $hub = $category
                ? ['label' => $category->name, 'url' => $category->urlPath()]
                : ['label' => 'Blog', 'url' => '/blog/'];
        } else {
            $hub = match ($content->type) {
                'beach' => ['label' => 'Beaches', 'url' => '/beaches/'],
                'activity' => ['label' => 'Things to Do', 'url' => '/activities/'],
                'city' => ['label' => 'Cities', 'url' => '/cities/'],
                'club' => ['label' => 'Clubs & Bars', 'url' => '/phuket-clubs-bars/'],
                'restaurant' => ['label' => 'Restaurants', 'url' => '/restaurants-phuket/'],
                'hotel' => ['label' => 'Hotels', 'url' => '/hotels-phuket/'],
                default => null,
            };
        }

        if ($hub) {
            $crumbs[] = $hub;
        }

        $crumbs[] = ['label' => (string) $content->title, 'url' => null];

        return $crumbs;
    }

    /* ---------------------------------------------------------------------
     | JSON-LD graph
     | ------------------------------------------------------------------ */

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function schemaForContent(Content $content, array $extraFaqs = []): array
    {
        $url = $this->canonical;
        $nodes = [$this->websiteNode(), $this->organizationNode()];
        $published = $content->published_at?->toIso8601String();
        $modified = ($content->modified_at ?? $content->published_at)?->toIso8601String();

        $webpage = [
            '@type' => $content->schema_type ?: 'WebPage',
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $this->title,
            'description' => $this->description,
            'isPartOf' => ['@id' => Site::url('/').'#website'],
            'inLanguage' => 'en-US',
            'datePublished' => $published,
            'dateModified' => $modified,
        ];

        if ($this->ogImage) {
            $webpage['primaryImageOfPage'] = ['@type' => 'ImageObject', 'url' => $this->ogImage];
        }

        if (count($this->breadcrumbs) > 1) {
            $webpage['breadcrumb'] = ['@id' => $url.'#breadcrumb'];
        }

        $nodes[] = array_filter($webpage, fn ($value) => $value !== null);

        if ($content->type === 'post') {
            $article = [
                '@type' => 'Article',
                '@id' => $url.'#article',
                'isPartOf' => ['@id' => $url.'#webpage'],
                'author' => ['@type' => 'Person', 'name' => $content->author->name ?? Site::name()],
                'publisher' => ['@id' => Site::url('/').'#organization'],
                'headline' => (string) $content->title,
                'datePublished' => $published,
                'dateModified' => $modified,
                'mainEntityOfPage' => ['@id' => $url.'#webpage'],
                'wordCount' => str_word_count(strip_tags((string) $content->content)),
                'articleSection' => $content->categoryList()->pluck('name')->all(),
                'inLanguage' => 'en-US',
                'image' => $this->ogImage,
            ];

            $nodes[] = array_filter($article, fn ($value) => $value !== null && $value !== '');
        }

        if (count($this->breadcrumbs) > 1) {
            $nodes[] = $this->breadcrumbNode();
        }

        $faqs = [];

        foreach ($content->faqs as $faq) {
            $answer = trim(strip_tags((string) $faq->answer));

            if ($answer !== '') {
                $faqs[] = ['question' => $faq->question, 'answer' => Html::plainText($faq->answer, 0)];
            }
        }

        foreach ($extraFaqs as $faq) {
            if (! empty($faq['question']) && ! empty($faq['answer'])) {
                $faqs[] = ['question' => (string) $faq['question'], 'answer' => (string) $faq['answer']];
            }
        }

        if ($faqs !== []) {
            $nodes[] = [
                '@type' => 'FAQPage',
                '@id' => $url.'#faq',
                'mainEntity' => array_map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['answer']],
                ], $faqs),
            ];
        }

        return $this->graph($nodes);
    }

    /** @return array<string, mixed> */
    protected function websiteNode(): array
    {
        $url = Site::url('/');

        return [
            '@type' => 'WebSite',
            '@id' => $url.'#website',
            'url' => $url,
            'name' => Site::name(),
            'description' => Site::tagline(),
            'publisher' => ['@id' => $url.'#organization'],
            'inLanguage' => 'en-US',
        ];
    }

    /** @return array<string, mixed> */
    protected function organizationNode(): array
    {
        $url = Site::url('/');
        $logo = Site::logo();

        $node = [
            '@type' => 'Organization',
            '@id' => $url.'#organization',
            'name' => Site::name(),
            'url' => $url,
        ];

        if ($logo['url']) {
            $node['logo'] = ['@type' => 'ImageObject', 'url' => Site::url($logo['url'])];
        }

        return $node;
    }

    /** @return array<string, mixed> */
    protected function breadcrumbNode(): array
    {
        $items = [];

        foreach ($this->breadcrumbs as $index => $crumb) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['label'],
            ];

            if (! empty($crumb['url'])) {
                $item['item'] = Site::url($crumb['url']);
            }

            $items[] = $item;
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => ($this->canonical ?: Site::url('/')).'#breadcrumb',
            'itemListElement' => $items,
        ];
    }

    protected function defaultImage(): ?string
    {
        $logo = Site::logo();

        return $logo['url'] ? Site::url($logo['url']) : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    protected function graph(array $nodes): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => array_values($nodes),
        ];
    }

    public function jsonLd(): string
    {
        $json = (string) json_encode($this->schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return str_replace('</', '<\/', $json);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'ogType' => $this->ogType,
            'ogTitle' => $this->ogTitle,
            'ogDescription' => $this->ogDescription,
            'ogImage' => $this->ogImage,
            'twitterCard' => $this->twitterCard,
            'breadcrumbs' => $this->breadcrumbs,
            'schema' => $this->schema,
            'jsonLd' => $this->jsonLd(),
        ];
    }
}
