<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Site identity
    |--------------------------------------------------------------------------
    */

    'name' => 'ToPhuket',
    'tagline' => 'Phuket Travel Guide',
    'title_separator' => '-',

    'home_page_id' => 6,
    'logo_media_id' => 3955,

    /*
    |--------------------------------------------------------------------------
    | Content types
    |--------------------------------------------------------------------------
    */

    // Content types served from the root URL (/{slug}/).
    'root_types' => ['page', 'post', 'activity', 'city', 'club', 'restaurant'],

    // Content types served below a URL base segment.
    'url_bases' => [
        'beach' => 'beaches',
        'hotel' => 'hotels-phuket',
    ],

    // Sitemap file name => content type. The legacy names are kept so
    // previously indexed sitemap URLs keep resolving.
    'sitemap_types' => [
        'page' => 'page',
        'post' => 'post',
        'beaches' => 'beach',
        'activity' => 'activity',
        'cities' => 'city',
        'clubs' => 'club',
        'hotels' => 'hotel',
        'restaurants' => 'restaurant',
    ],

    /*
    |--------------------------------------------------------------------------
    | SEO title templates
    |--------------------------------------------------------------------------
    */

    'titles' => [
        'post' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'page' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'beach' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'activity' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'city' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'club' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'hotel' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'restaurant' => '%%title%% %%page%% %%sep%% %%sitename%%',
        'category' => '%%term_title%% Archives %%page%% %%sep%% %%sitename%%',
        'post_tag' => '%%term_title%% Archives %%page%% %%sep%% %%sitename%%',
        'location-type' => '%%term_title%% Archives %%page%% %%sep%% %%sitename%%',
        'bar_type' => '%%term_title%% Archives %%page%% %%sep%% %%sitename%%',
        'home' => '%%sitename%% %%page%% %%sep%% %%sitedesc%%',
        'search' => 'You searched for %%searchphrase%% %%page%% %%sep%% %%sitename%%',
        '404' => 'Page not found %%sep%% %%sitename%%',
        'author' => '%%name%%, %%job_title%% %%sep%% %%sitename%%',
        'authors' => 'Our Writers %%sep%% %%sitename%%',
    ],

    /*
    |--------------------------------------------------------------------------
    | Display labels
    |--------------------------------------------------------------------------
    */

    // Display priority for blog card labels when a guide belongs to several
    // topics; umbrella categories (Guides, Uncategorized) are skipped.
    'blog_topic_priority' => [
        'beaches-islands',
        'where-to-stay',
        'food',
        'activities',
        'nightlife',
        'weather-guides',
        'travel-tips',
        'laws-regulations',
        'cannabis',
    ],

    // Practical groupings used by the /cities/ overview page. City slugs are
    // listed instead of IDs so the mapping stays readable if content is re-imported.
    'city_regions' => [
        'west' => [
            'label' => 'West coast',
            'cities' => ['patong', 'karon', 'kata', 'kamala', 'surin', 'bang-tao'],
        ],
        'south' => [
            'label' => 'South coast',
            'cities' => ['rawai', 'nai-harn', 'chalong'],
        ],
        'central' => [
            'label' => 'Central Phuket',
            'cities' => ['phuket-town', 'kathu'],
        ],
        'east' => [
            'label' => 'East coast',
            'cities' => ['ratsada', 'wichit'],
        ],
        'north' => [
            'label' => 'North Phuket',
            'cities' => ['thalang'],
        ],
    ],

    'location_types' => [
        'shop' => 'Shop',
        'bar' => 'Bar',
        'club' => 'Club',
        'restaurant' => 'Restaurant',
        'weed' => 'Weed Shop',
    ],

    'price_bands' => [
        'budget' => 'Budget',
        'mid' => 'Mid-range',
        'mid_range' => 'Mid-range',
        'upper' => 'Upper mid-range',
        'luxury' => 'Luxury',
    ],

    'budget_levels' => [
        1 => 'Budget friendly',
        2 => 'Mid-range',
        3 => 'Premium',
        4 => 'Luxury',
        5 => 'Fine dining',
    ],

    'hotel_best_for' => [
        'couples' => 'Couples',
        'families' => 'Families',
        'solo' => 'Solo travellers',
        'groups' => 'Groups',
        'budget' => 'Budget stays',
        'beach' => 'Beach lovers',
        'nightlife' => 'Nightlife',
        'honeymoon' => 'Honeymoon',
        'city_break' => 'City break',
        'luxury' => 'Luxury',
        'wellness' => 'Wellness',
        'adults_only' => 'Adults only',
    ],

    'hotel_settings' => [
        'city_centre' => 'City centre',
        'beachfront' => 'Beachfront',
        'beachside' => 'Beachside',
        'tropical_garden' => 'Tropical garden',
        'hillside' => 'Hillside',
    ],

    'hotel_property_types' => [
        'resort' => 'Resort',
        'hotel' => 'Hotel',
        'boutique' => 'Boutique',
        'apartment' => 'Apartment',
    ],

    'hotel_amenities' => [
        'wifi' => 'Free WiFi',
        'aircon' => 'Air conditioning',
        'breakfast' => 'Breakfast',
        'parking' => 'Parking',
        'airport_transfer' => 'Airport transfer',
        'shuttle' => 'Shuttle service',
        'laundry' => 'Laundry service',
        'elevator' => 'Elevator',
        'balcony' => 'Balcony',
        'sea_view' => 'Sea view',
        'bathtub' => 'Bathtub',
        'desk' => 'Work desk',
        'smart_tv' => 'Smart TV',
        'kitchenette' => 'Kitchenette',
        'pool' => 'Swimming pool',
        'infinity_pool' => 'Infinity pool',
        'kids_pool' => 'Kids pool',
        'pool_bar' => 'Pool bar',
        'pool_villa' => 'Private pool villa',
        'gym' => 'Fitness centre',
        'spa' => 'Spa',
        'sauna' => 'Sauna',
        'yoga' => 'Yoga',
        'watersports' => 'Water sports',
        'restaurant' => 'Restaurant',
        'cafe' => 'Cafe',
        'bar' => 'Bar',
        'room_service' => 'Room service',
        'family_rooms' => 'Family rooms',
        'kids_club' => 'Kids club',
        'babysitting' => 'Babysitting',
        'playground' => 'Playground',
        'meeting_rooms' => 'Meeting rooms',
        'business_centre' => 'Business centre',
        'wedding' => 'Wedding facilities',
        'beachfront' => 'Beachfront',
        'pet_friendly' => 'Pet friendly',
        'accessible' => 'Accessible rooms',
        'wheelchair' => 'Wheelchair access',
        'smoking_area' => 'Smoking area',
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation & footer
    |--------------------------------------------------------------------------
    */

    'social' => [
        ['name' => 'Instagram', 'icon' => 'instagram', 'url' => 'https://www.instagram.com/to.phuket/'],
        ['name' => 'Facebook', 'icon' => 'facebook-f', 'url' => 'https://www.facebook.com/profile.php?id=61582476593506'],
    ],

    'footer' => [
        'about' => 'Plan your perfect trip to Phuket with expert tips, must-visit spots, and exclusive travel guides. From stunning beaches to hidden gems, we help you explore Thailand’s paradise island like never before.',
        'guides' => [
            ['label' => 'Weather Guide', 'url' => '/weather-guide/'],
            ['label' => 'Restaurants', 'url' => '/restaurants-phuket/'],
            ['label' => 'Locations', 'url' => '/locations/'],
            ['label' => 'Beaches', 'url' => '/beaches/'],
            ['label' => 'Cities', 'url' => '/cities/'],
        ],
        'quick_links' => [
            ['label' => 'Privacy Policy', 'url' => '/privacy-policy/'],
            ['label' => 'Contact', 'url' => '/contact/'],
            ['label' => 'About', 'url' => '/about/'],
            ['label' => 'Our Writers', 'url' => '/authors/'],
            ['label' => 'Advertise', 'url' => '/advertise/'],
        ],
    ],

];
