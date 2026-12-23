<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Affiliate\CjClient;
use App\Support\Affiliate;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Admin tool for CJ Affiliate (Booking.com): credentials, deep-link builder
 * and live CJ product-feed search for hotels and activities.
 */
class AffiliateController extends Controller
{
    public function __construct(private readonly CjClient $cj) {}

    public function index(Request $request): View
    {
        $mode = (string) $request->query('action', '');
        $link = null;
        $linkError = null;

        if ($mode === 'link') {
            $destination = trim((string) $request->query('url', ''));
            $placement = trim((string) $request->query('sid', ''));

            if ($destination === '') {
                $linkError = 'Enter a Booking.com URL to wrap.';
            } elseif (! Affiliate::isBookingUrl($destination)) {
                $linkError = 'Only Booking.com URLs can be wrapped with the Booking.com program link.';
            } else {
                $link = Affiliate::wrap(Affiliate::withStayDates($destination), $placement);
            }
        } elseif ($mode === 'search_link') {
            $query = trim((string) $request->query('search_query', ''));

            if ($query === '') {
                $linkError = 'Enter a destination or hotel name to search for.';
            } else {
                $link = Affiliate::bookingSearchUrl($query, [
                    'checkin' => $this->dateOrNull($request->query('checkin')),
                    'checkout' => $this->dateOrNull($request->query('checkout')),
                    'adults' => $this->positiveInt($request->query('adults')),
                    'children' => $this->positiveInt($request->query('children'), true),
                    'rooms' => $this->positiveInt($request->query('rooms')),
                    'currency' => $this->currencyOrNull($request->query('currency')),
                ], trim((string) $request->query('sid', '')) ?: 'search');
            }
        }

        $catalog = null;
        $catalogError = null;
        $apiMissing = $this->missingApiConfig();
        $filters = [
            'keywords' => trim((string) $request->query('q', '')),
            'type' => in_array($request->query('type'), ['hotel', 'activity'], true) ? (string) $request->query('type') : 'all',
            'currency' => $this->currencyOrNull($request->query('currency', 'THB')) ?? 'THB',
            'joined_only' => $request->query('joined', '1') !== '0',
            'limit' => 24,
            'serviceable_areas' => ['TH'],
        ];

        if ($request->boolean('catalog') || $filters['keywords'] !== '') {
            if (! $this->cj->isConfigured()) {
                $catalogError = 'Cannot search the CJ product feed yet - missing: '.implode(', ', $apiMissing ?: ['CJ API credentials']).'.';
            } else {
                try {
                    $catalog = $this->cj->travelProducts($filters);
                } catch (Throwable $exception) {
                    Log::warning('CJ product search failed', ['message' => $exception->getMessage()]);
                    $catalogError = $exception->getMessage();
                }
            }
        }

        return view('admin.affiliate.index', [
            'enabled' => Affiliate::enabled(),
            'apiConfigured' => $this->cj->isConfigured(),
            'apiMissing' => $apiMissing,
            'hasAccessToken' => Affiliate::accessToken() !== '',
            'linkTemplate' => Affiliate::linkTemplate(),
            'settings' => [
                'enabled' => filter_var(Affiliate::config('enabled'), FILTER_VALIDATE_BOOLEAN),
                'publisher_id' => Affiliate::publisherId(),
                'booking_link_id' => Affiliate::linkId(),
                'click_domain' => Affiliate::clickDomain(),
                'company_id' => Affiliate::companyId(),
                'booking_aid' => Affiliate::bookingAid(),
                'sid_prefix' => Affiliate::sidPrefix(),
            ],
            'mode' => $mode,
            'link' => $link,
            'linkError' => $linkError,
            'linkInput' => [
                'url' => (string) $request->query('url', ''),
                'sid' => (string) $request->query('sid', ''),
                'search_query' => (string) $request->query('search_query', ''),
                'checkin' => (string) $request->query('checkin', ''),
                'checkout' => (string) $request->query('checkout', ''),
                'adults' => (string) $request->query('adults', ''),
                'children' => (string) $request->query('children', ''),
                'rooms' => (string) $request->query('rooms', ''),
                'currency' => (string) $request->query('currency', ''),
            ],
            'filters' => $filters,
            'catalog' => $catalog,
            'catalogError' => $catalogError,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'publisher_id' => ['nullable', 'string', 'max:64', 'regex:/^[0-9A-Za-z_-]*$/'],
            'booking_link_id' => ['nullable', 'string', 'max:64', 'regex:/^[0-9A-Za-z_-]*$/'],
            'click_domain' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9.-]*$/'],
            'company_id' => ['nullable', 'string', 'max:64', 'regex:/^[0-9A-Za-z_-]*$/'],
            'access_token' => ['nullable', 'string', 'max:255'],
            'booking_aid' => ['nullable', 'string', 'max:64', 'regex:/^[0-9A-Za-z_-]*$/'],
            'sid_prefix' => ['nullable', 'string', 'max:40', 'regex:/^[0-9A-Za-z._-]*$/'],
        ]);

        Settings::set('affiliate.enabled', $request->boolean('enabled') ? '1' : '0');
        Settings::set('affiliate.publisher_id', $data['publisher_id'] ?? null);
        Settings::set('affiliate.booking_link_id', $data['booking_link_id'] ?? null);
        Settings::set('affiliate.click_domain', $data['click_domain'] ?? null);
        Settings::set('affiliate.company_id', $data['company_id'] ?? null);
        Settings::set('affiliate.booking_aid', $data['booking_aid'] ?? null);
        Settings::set('affiliate.sid_prefix', $data['sid_prefix'] ?? null);
        // Saving the fields manually rebuilds the link from PID / link ID / domain.
        Settings::set('affiliate.link_template', null);

        if ($request->boolean('clear_access_token')) {
            Settings::set('affiliate.access_token', null);
        } elseif (filled($data['access_token'] ?? null)) {
            Settings::set('affiliate.access_token', trim((string) $data['access_token']));
        }

        return redirect()->route('admin.affiliate.index')->with('status', 'Affiliate settings saved.');
    }

    /**
     * Import the publisher ID, link ID, click domain and exact link template
     * from a real tracking link copied out of CJ's deep link builder.
     */
    public function importTrackingLink(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tracking_link' => ['required', 'string', 'max:2048'],
        ]);

        $parsed = Affiliate::parseTrackingLink($data['tracking_link']);

        if ($parsed === null) {
            return redirect()->route('admin.affiliate.index')
                ->withInput()
                ->with('error', 'That does not look like a CJ tracking link. Paste a link copied from CJ\'s deep link builder (it contains /click- or /links/).');
        }

        Settings::set('affiliate.enabled', '1');
        Settings::set('affiliate.publisher_id', $parsed['publisher_id']);
        Settings::set('affiliate.booking_link_id', $parsed['link_id']);
        Settings::set('affiliate.click_domain', $parsed['click_domain']);
        Settings::set('affiliate.link_template', $parsed['link_template']);

        $status = 'CJ link imported: PID '.$parsed['publisher_id']
            .($parsed['link_id'] ? ', link ID '.$parsed['link_id'] : '')
            .', domain '.$parsed['click_domain'].'. Affiliate wrapping is enabled.';

        return redirect()->route('admin.affiliate.index')->with('status', $status);
    }

    public function testConnection(): RedirectResponse
    {
        if (! $this->cj->hasApiCredentials()) {
            return redirect()->route('admin.affiliate.index')
                ->with('error', 'Add your CJ personal access token and company ID first.');
        }

        try {
            $feeds = $this->cj->productFeeds('TRAVEL');
            $count = (int) ($feeds['totalCount'] ?? count((array) ($feeds['resultList'] ?? [])));

            return redirect()->route('admin.affiliate.index')
                ->with('status', 'CJ connection OK - '.$count.' travel feed(s) found.');
        } catch (Throwable $exception) {
            Log::warning('CJ connection test failed', ['message' => $exception->getMessage()]);

            return redirect()->route('admin.affiliate.index')
                ->with('error', 'CJ connection failed: '.$exception->getMessage());
        }
    }

    /**
     * What is still missing before the CJ Product Feed API can be queried.
     *
     * @return array<int, string>
     */
    protected function missingApiConfig(): array
    {
        $missing = [];

        if (Affiliate::accessToken() === '') {
            $missing[] = 'Personal Access Token';
        }

        if (Affiliate::companyId() === '') {
            $missing[] = 'company ID (cid)';
        }

        if (Affiliate::publisherId() === '') {
            $missing[] = 'publisher ID (PID)';
        }

        return $missing;
    }

    protected function dateOrNull(mixed $value): ?string
    {
        $value = trim((string) $value);

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        [$year, $month, $day] = array_map('intval', explode('-', $value));

        return checkdate($month, $day, $year) ? $value : null;
    }

    protected function positiveInt(mixed $value, bool $allowZero = false): ?int
    {
        $value = trim((string) $value);

        if ($value === '' || ! ctype_digit($value)) {
            return null;
        }

        $number = (int) $value;

        return $allowZero ? ($number >= 0 ? $number : null) : ($number > 0 ? $number : null);
    }

    protected function currencyOrNull(mixed $value): ?string
    {
        $value = strtoupper(trim((string) $value));

        return preg_match('/^[A-Z]{3}$/', $value) ? $value : null;
    }
}
