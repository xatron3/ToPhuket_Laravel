<?php

namespace App\Services;

use App\Models\AdOrder;
use App\Models\AdProduct;
use App\Models\Content;
use App\Models\Term;
use App\Models\User;
use App\Support\Advertise;
use App\Support\Html;
use App\Support\Site;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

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

    /**
     * Public author profile page (ProfilePage structured data with a Person
     * mainEntity, as recommended by Google Search Central).
     */
    public static function author(User $author, ?CarbonInterface $lastModified = null): self
    {
        $seo = new self;
        $seo->type = 'author';

        $seo->title = $seo->template((string) config('site.titles.author', '%%name%% %%sep%% %%sitename%%'), [
            'name' => $author->name,
            'job_title' => $author->jobTitle() ?: 'Phuket Travel Writer',
        ]);

        $bio = Html::plainText($author->bio, 155);
        $seo->description = $bio !== ''
            ? $bio
            : 'Phuket travel guides, local tips and destination advice by '.$author->name.' on '.Site::name().'.';

        $seo->canonical = $author->profileUrl() ?? Site::url('/authors/');
        $seo->robots = 'index, follow';
        $seo->ogType = 'profile';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $author->avatarAbsoluteUrl('large') ?? $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Our Writers', 'url' => '/authors/'],
            ['label' => $author->name, 'url' => null],
        ];

        $modified = $lastModified ?? $author->updated_at;

        $seo->schema = $seo->graph([
            $seo->websiteNode(),
            $seo->organizationNode(),
            array_filter([
                '@type' => 'ProfilePage',
                '@id' => $seo->canonical.'#webpage',
                'url' => $seo->canonical,
                'name' => $seo->title,
                'description' => $seo->description,
                'isPartOf' => ['@id' => Site::url('/').'#website'],
                'inLanguage' => 'en-US',
                'dateCreated' => $author->created_at?->toIso8601String(),
                'dateModified' => $modified?->toIso8601String(),
                'mainEntity' => $seo->personNode($author),
                'breadcrumb' => ['@id' => $seo->canonical.'#breadcrumb'],
                'primaryImageOfPage' => $seo->ogImage
                    ? ['@type' => 'ImageObject', 'url' => $seo->ogImage]
                    : null,
            ], static fn ($value) => $value !== null && $value !== []),
            $seo->breadcrumbNode(),
        ]);

        return $seo;
    }

    /**
     * Directory of public authors.
     *
     * @param  Collection<int, User>  $authors
     */
    public static function authors(Collection $authors): self
    {
        $seo = new self;
        $seo->type = 'authors';
        $seo->title = $seo->template((string) config('site.titles.authors', 'Our Writers %%sep%% %%sitename%%'));
        $seo->description = 'Meet the writers, editors and local experts behind '.Site::name().' and read their Phuket travel guides.';
        $seo->canonical = Site::url('/authors/');
        $seo->robots = 'index, follow';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Our Writers', 'url' => null],
        ];

        $items = [];

        foreach ($authors->values() as $index => $author) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'url' => $author->profileUrl(),
                'item' => $seo->personNode($author),
            ];
        }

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
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $items,
                ],
                'breadcrumb' => ['@id' => $seo->canonical.'#breadcrumb'],
            ],
            $seo->breadcrumbNode(),
        ]);

        return $seo;
    }

    /**
     * Simple utility page in the member area (sign in, account, favorites).
     * These pages are never indexed.
     */
    public static function simple(string $title, string $description = '', string $path = '/', string $robots = 'noindex, follow'): self
    {
        $seo = new self;
        $seo->type = 'account';
        $seo->title = $title.' '.config('site.title_separator', '-').' '.Site::name();
        $seo->description = $description !== '' ? $description : Site::tagline();
        $seo->canonical = Site::url($path);
        $seo->robots = $robots;
        $seo->ogType = 'website';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => $title, 'url' => null],
        ];

        return $seo;
    }

    /**
     * Public trip planner page with WebApplication and FAQ structured data.
     */
    public static function planner(): self
    {
        $seo = new self;
        $seo->type = 'planner';
        $seo->title = $seo->template('Phuket Trip Planner — Free Day-by-Day Trip Plan Builder %%sep%% %%sitename%%');
        $seo->description = 'Plan your perfect Phuket trip in minutes. Tell us who is travelling, your travel style and interests, and get a free day-by-day trip plan with beaches, activities, restaurants, nightlife, hotels and local guides.';
        $seo->canonical = Site::url('/trip-planner/');
        $seo->robots = 'index, follow';
        $seo->ogType = 'website';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Trip planner', 'url' => null],
        ];

        $faqs = (array) config('trips.faqs', []);
        $nodes = [
            $seo->websiteNode(),
            $seo->organizationNode(),
            [
                '@type' => 'WebPage',
                '@id' => $seo->canonical.'#webpage',
                'url' => $seo->canonical,
                'name' => $seo->title,
                'description' => $seo->description,
                'isPartOf' => ['@id' => Site::url('/').'#website'],
                'inLanguage' => 'en-US',
                'breadcrumb' => ['@id' => $seo->canonical.'#breadcrumb'],
            ],
            [
                '@type' => 'WebApplication',
                '@id' => $seo->canonical.'#planner',
                'name' => 'ToPhuket Trip Planner',
                'url' => $seo->canonical,
                'applicationCategory' => 'TravelApplication',
                'operatingSystem' => 'All',
                'description' => $seo->description,
                'isPartOf' => ['@id' => $seo->canonical.'#webpage'],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => '0',
                    'priceCurrency' => 'USD',
                ],
                'publisher' => ['@id' => Site::url('/').'#organization'],
            ],
            $seo->breadcrumbNode(),
        ];

        if ($faqs !== []) {
            $nodes[] = [
                '@type' => 'FAQPage',
                '@id' => $seo->canonical.'#faq',
                'mainEntity' => array_map(static fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => (string) $faq['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => (string) $faq['answer'],
                    ],
                ], $faqs),
            ];
        }

        $seo->schema = $seo->graph($nodes);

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

    /**
     * Public /advertise/ landing page with the active product catalogue.
     *
     * @param  Collection<int, AdProduct>  $products
     */
    public static function advertiseIndex(Collection $products): self
    {
        $seo = new self;
        $seo->type = 'advertise';
        $seo->title = $seo->template('Advertise on %%sitename%% %%sep%% Reach Phuket Travellers');
        $seo->description = 'Promote your hotel, restaurant, activity or business to travellers planning Phuket. Sponsored listings, guides, editorial backlinks and self-serve banner ads with secure Stripe checkout.';
        $seo->canonical = Site::url('/advertise/');
        $seo->robots = 'index, follow';
        $seo->ogType = 'website';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Advertise', 'url' => '/advertise/'],
        ];

        $items = $products->values()->map(fn (AdProduct $product, int $index): array => [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $product->name,
            'url' => Site::url('/advertise/'.$product->slug.'/'),
        ])->all();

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
                'breadcrumb' => ['@id' => $seo->canonical.'#breadcrumb'],
            ],
            array_filter([
                '@type' => 'ItemList',
                '@id' => $seo->canonical.'#products',
                'name' => 'Advertising products',
                'itemListElement' => $items,
            ]),
            $seo->breadcrumbNode(),
        ]);

        return $seo;
    }

    /**
     * Public product sub-page (/advertise/{slug}/) with Service offer and
     * FAQ structured data.
     *
     * @param  array<int, array{question: string, answer: string}>  $faqs
     */
    public static function advertiseProduct(AdProduct $product, array $faqs = []): self
    {
        $copy = Advertise::productCopy($product->key);
        $seo = new self;
        $seo->type = 'advertise_product';
        $seo->title = (string) ($copy['meta_title'] ?: $product->name.' — Advertise on '.Site::name());
        $description = (string) ($copy['meta_description'] ?: ($product->tagline ?: $product->description));
        $seo->description = $description;
        $seo->canonical = Site::url('/advertise/'.$product->slug.'/');
        $seo->robots = 'index, follow';
        $seo->ogType = 'website';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->ogImage = $seo->defaultImage();
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Advertise', 'url' => '/advertise/'],
            ['label' => $product->name, 'url' => null],
        ];

        $nodes = [
            $seo->websiteNode(),
            $seo->organizationNode(),
            [
                '@type' => 'WebPage',
                '@id' => $seo->canonical.'#webpage',
                'url' => $seo->canonical,
                'name' => $seo->title,
                'description' => $seo->description,
                'isPartOf' => ['@id' => Site::url('/').'#website'],
                'inLanguage' => 'en-US',
                'breadcrumb' => ['@id' => $seo->canonical.'#breadcrumb'],
            ],
            [
                '@type' => 'Service',
                '@id' => $seo->canonical.'#service',
                'name' => $product->name,
                'description' => $product->description ?: $seo->description,
                'serviceType' => 'Advertising',
                'areaServed' => ['@type' => 'Place', 'name' => 'Phuket, Thailand'],
                'provider' => ['@id' => Site::url('/').'#organization'],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => $seo->canonical,
                    'priceCurrency' => strtoupper(Advertise::currency()),
                    'price' => number_format($product->price_cents / 100, 2, '.', ''),
                    'availability' => 'https://schema.org/InStock',
                ],
            ],
            $seo->breadcrumbNode(),
        ];

        if ($faqs !== []) {
            $nodes[] = [
                '@type' => 'FAQPage',
                '@id' => $seo->canonical.'#faq',
                'mainEntity' => array_map(fn (array $faq): array => [
                    '@type' => 'Question',
                    'name' => (string) $faq['question'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => (string) $faq['answer'],
                    ],
                ], $faqs),
            ];
        }

        $seo->schema = $seo->graph($nodes);

        return $seo;
    }

    /**
     * Private order status page (noindex).
     */
    public static function advertiseOrder(AdOrder $order): self
    {
        $seo = new self;
        $seo->type = 'advertise_order';
        $seo->title = 'Order '.$order->reference.' — Advertise on '.Site::name();
        $seo->description = 'Status and details for advertising order '.$order->reference.'.';
        $seo->canonical = Site::url('/advertise/order/'.$order->reference.'/');
        $seo->robots = 'noindex, nofollow';
        $seo->ogTitle = $seo->title;
        $seo->ogDescription = $seo->description;
        $seo->breadcrumbs = [
            ['label' => 'Home', 'url' => '/'],
            ['label' => 'Advertise', 'url' => '/advertise/'],
            ['label' => 'Order '.$order->reference, 'url' => null],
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
            '%%job_title%%' => (string) ($vars['job_title'] ?? ''),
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

        if ($content->author && $content->type !== 'post') {
            $webpage['author'] = $this->personNode($content->author);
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
                'author' => $content->author
                    ? $this->personNode($content->author)
                    : ['@type' => 'Person', 'name' => Site::name()],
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

        $sameAs = array_values(array_filter(array_map(
            static fn (array $social): string => trim((string) ($social['url'] ?? '')),
            Site::social()
        )));

        if ($sameAs !== []) {
            $node['sameAs'] = $sameAs;
        }

        return $node;
    }

    /**
     * schema.org Person node for an author. Public authors point at their
     * profile page so search engines can connect articles to one person entity.
     *
     * @return array<string, mixed>
     */
    protected function personNode(User $author): array
    {
        $node = [
            '@type' => 'Person',
            'name' => $author->name,
        ];

        if ($author->hasPublicProfile()) {
            $node['@id'] = $author->profileUrl().'#person';
            $node['url'] = $author->profileUrl();
        }

        $image = $author->avatarAbsoluteUrl('large');

        if ($image) {
            $node['image'] = ['@type' => 'ImageObject', 'url' => $image];
        }

        $jobTitle = $author->jobTitle();

        if ($jobTitle !== '') {
            $node['jobTitle'] = $jobTitle;
        }

        $description = Html::plainText($author->bio, 300);

        if ($description !== '') {
            $node['description'] = $description;
        }

        if ($author->location) {
            $node['homeLocation'] = ['@type' => 'Place', 'name' => $author->location];
        }

        $sameAs = $author->sameAs();

        if ($sameAs !== []) {
            $node['sameAs'] = $sameAs;
        }

        $expertise = $author->expertiseList();

        if ($expertise !== []) {
            $node['knowsAbout'] = $expertise;
        }

        $node['worksFor'] = ['@id' => Site::url('/').'#organization'];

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
