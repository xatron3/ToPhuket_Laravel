<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Replace legacy non-Booking.com booking URLs with the hotels' exact
     * Booking.com property pages so the Check availability button no longer
     * falls back to a Booking.com search results page.
     *
     * Only rows still holding the old value are updated, so existing manual
     * edits in production are preserved.
     *
     * @var array<string, array{old: string, new: string}>
     */
    private array $fixes = [
        'royal-palace' => [
            'old' => 'https://www.royalparadise.com/',
            'new' => 'https://www.booking.com/hotel/th/royal-paradise-spa.html',
        ],
        'm-social-hotel-phuket' => [
            'old' => 'https://www.msocial.com/en/phuket/m-social-phuket/',
            'new' => 'https://www.booking.com/hotel/th/m-social-hotel-phuket.html',
        ],
        'baan-laimai' => [
            'old' => 'https://www.baanlaimai.com/',
            'new' => 'https://www.booking.com/hotel/th/baan-laimai-beach-resort.html',
        ],
        'bandalo-boutique-hotel' => [
            'old' => 'https://reservation.travelanium.net/propertyibe2/?onlineId=4&propertyId=1032',
            'new' => 'https://www.booking.com/hotel/th/bandalo-boutique.html',
        ],
        'ramada-by-wyndham-phuket-southsea' => [
            'old' => 'https://www.wyndhamhotels.com/ramada/phuket-thailand/ramada-phuket-southsea',
            'new' => 'https://www.booking.com/hotel/th/south-sea-karon-phuket.html',
        ],
        'the-nap-patong' => [
            'old' => 'https://www.thenappatong.com/accommodation/',
            'new' => 'https://www.booking.com/hotel/th/the-nap-patong.html',
        ],
        'ibis-phuket-patong' => [
            'old' => 'https://all.accor.com/hotel/6538/index.en.shtml',
            'new' => 'https://www.booking.com/hotel/th/ibis-patong-phuket.html',
        ],
        'the-charm-resort' => [
            'old' => 'https://www.thecharmresortphuket.com/',
            'new' => 'https://www.booking.com/hotel/th/the-charm-resort-phuket.html',
        ],
        'baumanburi-hotel' => [
            'old' => 'https://www.baumanburi.co.th/accommodations',
            'new' => 'https://www.booking.com/hotel/th/baumanburi.html',
        ],
        'centara-kata-resort-phuket' => [
            'old' => 'https://www.centarahotelsresorts.com/centara/ckt',
            'new' => 'https://www.booking.com/hotel/th/centara-kata-resort-phuket.html',
        ],
        'chatrium-phuket-rawai' => [
            'old' => 'https://www.chatrium.com/chatriumphuketrawai',
            'new' => 'https://www.booking.com/hotel/th/chatrium-resort-rawai-phuket.html',
        ],
        'the-nai-harn-phuket' => [
            'old' => 'https://www.thenaiharn.com/',
            'new' => 'https://www.booking.com/hotel/th/the-nai-harn.html',
        ],
        'sunsuri-phuket' => [
            'old' => 'https://sunsuriphuket.bookengine.com/',
            'new' => 'https://www.booking.com/hotel/th/sunsuri-phuket.html',
        ],
    ];

    public function up(): void
    {
        $now = now();

        foreach ($this->fixes as $slug => $urls) {
            $contentId = DB::table('contents')
                ->where('type', 'hotel')
                ->where('slug', $slug)
                ->value('id');

            if (! $contentId) {
                continue;
            }

            $metaId = DB::table('content_meta')
                ->where('content_id', $contentId)
                ->where('name', 'hotel_booking_url')
                ->value('id');

            if ($metaId) {
                DB::table('content_meta')
                    ->where('id', $metaId)
                    ->where('value', $urls['old'])
                    ->update(['value' => $urls['new'], 'updated_at' => $now]);
            } else {
                DB::table('content_meta')->insert([
                    'content_id' => $contentId,
                    'name' => 'hotel_booking_url',
                    'value' => $urls['new'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $now = now();

        foreach ($this->fixes as $slug => $urls) {
            $contentId = DB::table('contents')
                ->where('type', 'hotel')
                ->where('slug', $slug)
                ->value('id');

            if (! $contentId) {
                continue;
            }

            DB::table('content_meta')
                ->where('content_id', $contentId)
                ->where('name', 'hotel_booking_url')
                ->where('value', $urls['new'])
                ->update(['value' => $urls['old'], 'updated_at' => $now]);
        }
    }
};
