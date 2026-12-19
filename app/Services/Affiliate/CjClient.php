<?php

namespace App\Services\Affiliate;

use App\Support\Affiliate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Small client for CJ Affiliate's public publisher GraphQL APIs.
 *
 * Docs: https://developers.cj.com (Product Feed, Program Terms, Commission Detail).
 * Every query uses a CJ Personal Access Token and the publisher's company ID.
 */
class CjClient
{
    /**
     * Travel product search: hotels, activities, car rental, flights...
     * Includes `linkCode(pid)` which returns a ready tracked click URL.
     */
    public const TRAVEL_PRODUCTS_QUERY = <<<'GRAPHQL'
query TravelProducts(
  $companyId: ID!,
  $keywords: [String!],
  $adIds: [ID!],
  $partnerIds: [ID!],
  $partnerStatus: PartnerStatus,
  $serviceableAreas: [String!],
  $currency: String,
  $limit: Int,
  $offset: Int,
  $pid: ID!
) {
  travelExperienceProducts(
    companyId: $companyId,
    keywords: $keywords,
    adIds: $adIds,
    partnerIds: $partnerIds,
    partnerStatus: $partnerStatus,
    serviceableAreas: $serviceableAreas,
    currency: $currency,
    limit: $limit,
    offset: $offset
  ) {
    totalCount
    count
    limit
    resultList {
      id
      adId
      advertiserId
      advertiserName
      title
      description
      link
      imageLink
      price { amount currency }
      salePrice { amount currency }
      travelType
      destinationCity
      destinationCountry
      starRating
      freeCancellation
      freeBreakfast
      duration
      categoryName
      lastUpdated
      linkCode(pid: $pid) { clickUrl imageUrl }
    }
  }
}
GRAPHQL;

    /**
     * Summary of the advertiser product feeds available to the publisher.
     */
    public const PRODUCT_FEEDS_QUERY = <<<'GRAPHQL'
query ProductFeeds($companyId: ID!, $feedType: FeedType, $partnerIds: [ID!]) {
  productFeeds(companyId: $companyId, feedType: $feedType, partnerIds: $partnerIds) {
    totalCount
    count
    limit
    resultList {
      adId
      advertiserId
      advertiserName
      advertiserCountry
      sourceFeedType
      currency
      language
      feedName
      lastUpdated
      productCount
    }
  }
}
GRAPHQL;

    /**
     * Whether the API credentials and publisher ID needed for a product
     * search (which always requests a linkCode for the PID) are present.
     */
    public function isConfigured(): bool
    {
        return $this->hasApiCredentials() && Affiliate::publisherId() !== '';
    }

    /**
     * Whether a personal access token and company ID are stored.
     */
    public function hasApiCredentials(): bool
    {
        return Affiliate::accessToken() !== '' && Affiliate::companyId() !== '';
    }

    /**
     * Search travel products (hotels, activities, ...) in the CJ product feeds.
     *
     * @param  array{keywords?: string, type?: string, currency?: string, limit?: int, offset?: int, serviceable_areas?: array<int, string>, ad_ids?: array<int, string>, partner_ids?: array<int, string>, joined_only?: bool}  $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, returned: int}
     *
     * @throws RuntimeException
     */
    public function travelProducts(array $filters = []): array
    {
        $this->ensureConfigured();

        $keywords = trim((string) ($filters['keywords'] ?? ''));
        $type = strtolower(trim((string) ($filters['type'] ?? 'all')));
        $currency = strtoupper(trim((string) ($filters['currency'] ?? '')));

        $variables = array_filter([
            'companyId' => Affiliate::companyId(),
            'keywords' => $keywords !== '' ? [$keywords] : null,
            'adIds' => array_values(array_filter(array_map('strval', (array) ($filters['ad_ids'] ?? [])))),
            'partnerIds' => array_values(array_filter(array_map('strval', (array) ($filters['partner_ids'] ?? [])))),
            'partnerStatus' => ($filters['joined_only'] ?? true) ? 'JOINED' : null,
            'serviceableAreas' => array_values(array_filter(array_map('strval', (array) ($filters['serviceable_areas'] ?? [])))),
            'currency' => $currency !== '' ? $currency : null,
            'limit' => max(1, min(100, (int) ($filters['limit'] ?? 25))),
            'offset' => max(0, (int) ($filters['offset'] ?? 0)),
            'pid' => Affiliate::publisherId(),
        ], static fn ($value) => $value !== null && $value !== '' && $value !== []);

        $endpoint = (string) config('affiliate.endpoints.products');
        $cacheKey = 'affiliate.cj.travel-products.'.md5((string) json_encode([$variables, $type]));

        $data = Cache::remember(
            $cacheKey,
            (int) config('affiliate.cache_ttl', 600),
            fn (): array => $this->request($endpoint, self::TRAVEL_PRODUCTS_QUERY, $variables)
        );

        $result = is_array($data['travelExperienceProducts'] ?? null) ? $data['travelExperienceProducts'] : [];

        $items = collect($result['resultList'] ?? [])
            ->filter(fn ($item) => is_array($item))
            ->map(fn (array $item): array => $this->normalizeTravelProduct($item))
            ->when(
                in_array($type, ['hotel', 'activity'], true),
                fn ($collection) => $collection->filter(fn (array $item): bool => $this->matchesType($item['type'], $type))
            )
            ->values()
            ->all();

        return [
            'items' => $items,
            'total' => (int) ($result['totalCount'] ?? 0),
            'returned' => count($items),
        ];
    }

    /**
     * Product feeds available to the publisher (TRAVEL, SHOPPING, FINANCE, ALL).
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    public function productFeeds(string $feedType = 'TRAVEL'): array
    {
        $this->ensureApiCredentials();

        $data = $this->request(
            (string) config('affiliate.endpoints.products'),
            self::PRODUCT_FEEDS_QUERY,
            [
                'companyId' => Affiliate::companyId(),
                'feedType' => strtoupper($feedType),
            ]
        );

        return is_array($data['productFeeds'] ?? null) ? $data['productFeeds'] : [];
    }

    /**
     * @throws RuntimeException
     */
    protected function ensureConfigured(): void
    {
        $this->ensureApiCredentials();

        if (Affiliate::publisherId() === '') {
            throw new RuntimeException('Add your CJ publisher ID (PID) to build tracked product links.');
        }
    }

    /**
     * @throws RuntimeException
     */
    protected function ensureApiCredentials(): void
    {
        if (! $this->hasApiCredentials()) {
            throw new RuntimeException('Add your CJ personal access token and company ID to query the CJ API.');
        }
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     *
     * @throws RuntimeException
     */
    protected function request(string $endpoint, string $query, array $variables): array
    {
        $response = Http::withToken(Affiliate::accessToken())
            ->acceptJson()
            ->asJson()
            ->connectTimeout(5)
            ->timeout(max(1, (int) config('affiliate.timeout', 15)))
            ->post($endpoint, [
                'query' => $query,
                'variables' => (object) $variables,
            ]);

        if ($response->failed()) {
            throw new RuntimeException('CJ API request failed with HTTP '.$response->status().'.');
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new RuntimeException('CJ API returned an unexpected response.');
        }

        if (! empty($json['errors']) && is_array($json['errors'])) {
            $message = (string) ($json['errors'][0]['message'] ?? 'Unknown GraphQL error');

            throw new RuntimeException('CJ API error: '.$message);
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    protected function normalizeTravelProduct(array $item): array
    {
        $price = is_array($item['price'] ?? null) ? $item['price'] : [];
        $salePrice = is_array($item['salePrice'] ?? null) ? $item['salePrice'] : [];

        return [
            'id' => (string) ($item['id'] ?? ''),
            'ad_id' => (string) ($item['adId'] ?? ''),
            'advertiser' => (string) ($item['advertiserName'] ?? ''),
            'title' => (string) ($item['title'] ?? ''),
            'description' => (string) ($item['description'] ?? ''),
            'link' => (string) ($item['link'] ?? ''),
            'click_url' => (string) data_get($item, 'linkCode.clickUrl', ''),
            'image' => (string) ($item['imageLink'] ?? ''),
            'price' => (string) ($price['amount'] ?? ''),
            'price_currency' => (string) ($price['currency'] ?? ''),
            'sale_price' => (string) ($salePrice['amount'] ?? ''),
            'type' => strtolower((string) ($item['travelType'] ?? '')),
            'city' => (string) ($item['destinationCity'] ?? ''),
            'country' => (string) ($item['destinationCountry'] ?? ''),
            'stars' => (string) ($item['starRating'] ?? ''),
            'free_cancellation' => $this->truthy($item['freeCancellation'] ?? null),
            'free_breakfast' => $this->truthy($item['freeBreakfast'] ?? null),
            'duration' => (string) ($item['duration'] ?? ''),
            'category' => (string) ($item['categoryName'] ?? ''),
            'updated' => (string) ($item['lastUpdated'] ?? ''),
        ];
    }

    protected function matchesType(string $type, string $wanted): bool
    {
        $type = strtolower($type);

        if ($wanted === 'hotel') {
            return str_contains($type, 'hotel')
                || str_contains($type, 'accommodation')
                || str_contains($type, 'lodging')
                || str_contains($type, 'rental');
        }

        if ($wanted === 'activity') {
            return str_contains($type, 'activity')
                || str_contains($type, 'tour')
                || str_contains($type, 'attraction')
                || str_contains($type, 'experience')
                || str_contains($type, 'event');
        }

        return true;
    }

    protected function truthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'y', 'included'], true);
    }
}
