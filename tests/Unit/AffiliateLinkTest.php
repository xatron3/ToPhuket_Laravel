<?php

namespace Tests\Unit;

use App\Support\Affiliate;
use App\Support\Settings;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AffiliateLinkTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Settings::set('affiliate.enabled', '1');
        Settings::set('affiliate.publisher_id', '101899632');
        Settings::set('affiliate.booking_link_id', '11891539');
        Settings::set('affiliate.click_domain', 'www.anrdoezrs.net');
        Settings::set('affiliate.booking_aid', null);
        Settings::set('affiliate.sid_prefix', 'tophuket');
        Settings::set('affiliate.link_template', null);
    }

    public function test_booking_url_is_wrapped_with_the_cj_click_url_and_sub_id(): void
    {
        $destination = 'https://www.booking.com/hotel/th/kata-beach-resort.html?checkin=2026-01-10';
        $expected = 'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-hotel-kata-beach-resort&url='.rawurlencode($destination);

        $this->assertSame($expected, Affiliate::wrap($destination, 'hotel-kata-beach-resort'));
    }

    public function test_non_booking_urls_are_not_wrapped(): void
    {
        $url = 'https://www.getyourguide.com/phuket-l32589/phi-phi-island-tour-t123/';

        $this->assertSame($url, Affiliate::wrap($url, 'activity-phi-phi'));
    }

    public function test_existing_cj_links_are_not_wrapped_twice(): void
    {
        $wrapped = Affiliate::wrap('https://www.booking.com/hotel/th/foo.html', 'hotel-foo');

        $this->assertSame($wrapped, Affiliate::wrap($wrapped, 'hotel-foo'));
        $this->assertTrue(Affiliate::isAffiliateUrl($wrapped));
    }

    public function test_disabled_affiliate_returns_the_plain_url(): void
    {
        Settings::set('affiliate.enabled', '0');

        $url = 'https://www.booking.com/hotel/th/foo.html';

        $this->assertFalse(Affiliate::enabled());
        $this->assertSame($url, Affiliate::wrap($url, 'hotel-foo'));
    }

    public function test_booking_hosts_are_matched_safely(): void
    {
        $this->assertTrue(Affiliate::isBookingUrl('https://booking.com/hotel/th/foo.html'));
        $this->assertTrue(Affiliate::isBookingUrl('https://www.booking.com/hotel/th/foo.html'));
        $this->assertTrue(Affiliate::isBookingUrl('https://m.booking.com/searchresults.html'));
        $this->assertFalse(Affiliate::isBookingUrl('https://booking.com.evil.example/hotel'));
        $this->assertFalse(Affiliate::isBookingUrl('https://notbooking.com/hotel'));
        $this->assertFalse(Affiliate::isBookingUrl(''));
    }

    public function test_search_urls_include_stay_details_and_are_tracked(): void
    {
        $link = Affiliate::bookingSearchUrl('Kata Beach', [
            'checkin' => '2026-01-10',
            'checkout' => '2026-01-17',
            'adults' => 2,
            'children' => 1,
            'rooms' => 1,
            'currency' => 'THB',
        ], 'hotels-overview');

        $this->assertStringStartsWith(
            'https://www.anrdoezrs.net/click-101899632-11891539?sid=tophuket-hotels-overview&url=',
            $link
        );

        $destination = rawurldecode(substr($link, strpos($link, '&url=') + 5));

        $this->assertStringStartsWith('https://www.booking.com/searchresults.html?', $destination);
        $this->assertStringContainsString('ss=Kata+Beach', $destination);
        $this->assertStringContainsString('checkin=2026-01-10', $destination);
        $this->assertStringContainsString('checkout=2026-01-17', $destination);
        $this->assertStringContainsString('group_adults=2', $destination);
        $this->assertStringContainsString('group_children=1', $destination);
        $this->assertStringContainsString('no_rooms=1', $destination);
        $this->assertStringContainsString('selected_currency=THB', $destination);
    }

    public function test_hotel_urls_get_default_stay_dates_30_days_ahead_for_7_nights(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-22 18:00:00', 'UTC'));

        try {
            $url = Affiliate::withStayDates('https://www.booking.com/hotel/th/foo.html');

            $this->assertStringContainsString('checkin=2027-01-22', $url);
            $this->assertStringContainsString('checkout=2027-01-29', $url);

            $search = rawurldecode(substr(
                Affiliate::bookingSearchUrl('Kata Beach', [], 'hotels-overview'),
                strpos(Affiliate::bookingSearchUrl('Kata Beach', [], 'hotels-overview'), '&url=') + 5
            ));

            $this->assertStringContainsString('checkin=2027-01-22', $search);
            $this->assertStringContainsString('checkout=2027-01-29', $search);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_stay_dates_keep_existing_dates_and_leave_other_booking_pages_untouched(): void
    {
        $dated = 'https://www.booking.com/hotel/th/foo.html?checkin=2027-02-01&checkout=2027-02-08';

        $this->assertSame($dated, Affiliate::withStayDates($dated));

        $attraction = 'https://www.booking.com/attractions/th/foo.html';

        $this->assertSame($attraction, Affiliate::withStayDates($attraction));
        $this->assertSame($attraction, Affiliate::wrap($attraction, 'activity-foo'));
    }

    public function test_sid_is_normalised_prefixed_and_limited(): void
    {
        $this->assertSame('tophuket-hotel-kata-beach', Affiliate::sid('Hotel Kata Beach'));
        $this->assertSame('tophuket', Affiliate::sid(''));
        $this->assertLessThanOrEqual(100, strlen(Affiliate::sid(str_repeat('long placement ', 20))));
    }

    public function test_booking_aid_is_appended_once(): void
    {
        Settings::set('affiliate.booking_aid', '304142');

        $link = Affiliate::wrap('https://www.booking.com/hotel/th/foo.html?checkin=2026-01-10', 'hotel-foo');
        $destination = rawurldecode(substr($link, strpos($link, '&url=') + 5));

        $this->assertStringContainsString('checkin=2026-01-10&aid=304142', $destination);
        $this->assertSame(1, substr_count($destination, 'aid='));

        $existing = Affiliate::wrap('https://www.booking.com/hotel/th/foo.html?aid=999', 'hotel-foo');
        $existingDestination = rawurldecode(substr($existing, strpos($existing, '&url=') + 5));

        $this->assertStringContainsString('aid=999', $existingDestination);
        $this->assertSame(1, substr_count($existingDestination, 'aid='));
    }

    public function test_rel_marks_tracked_links_as_sponsored(): void
    {
        $wrapped = Affiliate::wrap('https://www.booking.com/hotel/th/foo.html', 'hotel-foo');

        $this->assertSame('sponsored nofollow noopener', Affiliate::rel($wrapped));
        $this->assertSame('noopener nofollow', Affiliate::rel('https://www.example.com/'));
        $this->assertSame('', Affiliate::rel('/local-page/'));
    }

    public function test_parse_tracking_link_extracts_click_style_ids(): void
    {
        $parsed = Affiliate::parseTrackingLink('https://www.jdoqocy.com/click-101942057-11891539?url=https%3A%2F%2Fwww.booking.com%2Fhotel%2Fth%2Fkata.html&sid=abc');

        $this->assertSame('click', $parsed['style']);
        $this->assertSame('101942057', $parsed['publisher_id']);
        $this->assertSame('11891539', $parsed['link_id']);
        $this->assertSame('www.jdoqocy.com', $parsed['click_domain']);
        $this->assertSame('https://www.jdoqocy.com/click-101942057-11891539?sid={sid}&url={url_encoded}', $parsed['link_template']);
        $this->assertSame('abc', $parsed['sid']);
    }

    public function test_parse_tracking_link_extracts_path_style_links_and_wraps_with_them(): void
    {
        $parsed = Affiliate::parseTrackingLink('https://www.anrdoezrs.net/links/101942057/type/dlg/sid/welcome/https://www.booking.com/hotel/th/kata.html');

        $this->assertSame('path', $parsed['style']);
        $this->assertSame('101942057', $parsed['publisher_id']);
        $this->assertNull($parsed['link_id']);
        $this->assertSame('https://www.anrdoezrs.net/links/101942057/type/dlg/sid/{sid}/{url}', $parsed['link_template']);

        Settings::set('affiliate.publisher_id', $parsed['publisher_id']);
        Settings::set('affiliate.booking_link_id', null);
        Settings::set('affiliate.link_template', $parsed['link_template']);

        $this->assertTrue(Affiliate::enabled());
        $this->assertSame(
            'https://www.anrdoezrs.net/links/101942057/type/dlg/sid/tophuket-hotel-kata/https://www.booking.com/hotel/th/kata.html',
            Affiliate::wrap('https://www.booking.com/hotel/th/kata.html', 'hotel-kata')
        );
    }

    public function test_parse_tracking_link_rejects_links_that_are_not_cj_links(): void
    {
        $this->assertNull(Affiliate::parseTrackingLink('https://www.booking.com/hotel/th/kata.html'));
        $this->assertNull(Affiliate::parseTrackingLink(''));
    }
}
