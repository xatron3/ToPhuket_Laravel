<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trip planner settings
    |--------------------------------------------------------------------------
    | Controls the options offered by the Phuket trip planner and how the
    | trip planner scores places from the content library.
    */

    'days' => [
        'default' => 4,
        'min' => 1,
        'max' => 14,
    ],

    'party' => [
        'solo' => ['label' => 'Solo', 'icon' => 'fa-user', 'hint' => 'Flexible days at your own pace'],
        'couple' => ['label' => 'Couple', 'icon' => 'fa-heart', 'hint' => 'Romantic dinners and sunset spots'],
        'friends' => ['label' => 'Friends', 'icon' => 'fa-users', 'hint' => 'Beach days, nightlife and adventures'],
        'family' => ['label' => 'Family', 'icon' => 'fa-children', 'hint' => 'Easy days and kid-friendly picks'],
    ],

    'pace' => [
        'relaxed' => [
            'label' => 'Relaxed',
            'hint' => '2 stops a day — beach time and long dinners',
            'slots' => ['morning', 'evening'],
        ],
        'balanced' => [
            'label' => 'Balanced',
            'hint' => '3 stops a day — a bit of everything',
            'slots' => ['morning', 'afternoon', 'evening'],
        ],
        'packed' => [
            'label' => 'Packed',
            'hint' => '4 stops a day — see as much as possible',
            'slots' => ['morning', 'afternoon', 'evening', 'night'],
        ],
    ],

    'budget' => [
        'budget' => ['label' => 'Budget', 'icon' => 'fa-wallet', 'hint' => 'Street food, markets and smart stays'],
        'mid' => ['label' => 'Mid-range', 'icon' => 'fa-utensils', 'hint' => 'Comfortable hotels and a mix of dining'],
        'luxury' => ['label' => 'Luxury', 'icon' => 'fa-crown', 'hint' => 'Fine dining, resorts and special experiences'],
    ],

    'slots' => [
        'morning' => ['label' => 'Morning', 'icon' => 'fa-sun', 'time' => '08:30 – 12:30'],
        'afternoon' => ['label' => 'Afternoon', 'icon' => 'fa-cloud-sun', 'time' => '13:00 – 17:00'],
        'evening' => ['label' => 'Evening', 'icon' => 'fa-moon', 'time' => '18:30 – 21:00'],
        'night' => ['label' => 'Night', 'icon' => 'fa-martini-glass-citrus', 'time' => '21:30 onwards'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Interests
    |--------------------------------------------------------------------------
    | `types` is the score added to a content type and `keywords` match against
    | the place title, excerpt and key meta fields.
    */

    'interests' => [
        'beaches' => [
            'label' => 'Beaches',
            'icon' => 'fa-umbrella-beach',
            'types' => ['beach' => 4.5],
            'keywords' => ['beach', 'bay', 'lagoon', 'snorkel', 'sunset', 'island'],
        ],
        'food' => [
            'label' => 'Food & dining',
            'icon' => 'fa-utensils',
            'types' => ['restaurant' => 4.0, 'club' => 1.0],
            'keywords' => ['restaurant', 'food', 'seafood', 'thai', 'street food', 'cooking class', 'night market', 'market'],
        ],
        'nightlife' => [
            'label' => 'Nightlife',
            'icon' => 'fa-martini-glass-citrus',
            'types' => ['club' => 4.5],
            'keywords' => ['club', 'nightlife', 'bar', 'rooftop', 'beach club', 'live music', 'bangla'],
        ],
        'culture' => [
            'label' => 'Culture & sights',
            'icon' => 'fa-landmark',
            'types' => ['activity' => 1.8],
            'keywords' => ['temple', 'wat', 'big buddha', 'old town', 'museum', 'shrine', 'muay thai', 'culture', 'cooking class', 'market'],
        ],
        'adventure' => [
            'label' => 'Adventure',
            'icon' => 'fa-compass',
            'types' => ['activity' => 3.5],
            'keywords' => ['atv', 'zipline', 'flying', 'diving', 'snorkel', 'kayak', 'surf', 'elephant', 'waterfall', 'adventure', 'safari', 'speedway', 'parasail'],
        ],
        'family' => [
            'label' => 'Family time',
            'icon' => 'fa-children',
            'types' => ['activity' => 2.2, 'beach' => 1.2, 'hotel' => 1.5],
            'keywords' => ['family', 'kids', 'aquarium', 'mini golf', 'carnival', 'water park', 'elephant', 'farm'],
        ],
        'wellness' => [
            'label' => 'Wellness & relax',
            'icon' => 'fa-spa',
            'types' => ['activity' => 1.6, 'hotel' => 1.5],
            'keywords' => ['spa', 'yoga', 'massage', 'wellness', 'sanctuary', 'cooking class', 'cruise'],
        ],
        'nature' => [
            'label' => 'Nature & views',
            'icon' => 'fa-leaf',
            'types' => ['beach' => 2.2, 'activity' => 2.0],
            'keywords' => ['waterfall', 'viewpoint', 'island', 'snorkel', 'national park', 'bay', 'garden', 'cape', 'sunset'],
        ],
        'shopping' => [
            'label' => 'Shopping & markets',
            'icon' => 'fa-bag-shopping',
            'types' => [],
            'keywords' => ['market', 'mall', 'shopping', 'night market', 'bazaar', 'junc', 'outlet'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Map helper
    |--------------------------------------------------------------------------
    */

    'city_coasts' => [
        'patong' => 'western',
        'karon' => 'western',
        'kata' => 'western',
        'kamala' => 'western',
        'surin' => 'western',
        'bang-tao' => 'western',
        'rawai' => 'southern',
        'nai-harn' => 'southern',
        'chalong' => 'southern',
        'phuket-town' => 'eastern',
        'kathu' => 'eastern',
        'ratsada' => 'eastern',
        'wichit' => 'eastern',
        'thalang' => 'northern',
    ],

    'city_best_for_map' => [
        'beaches' => 'beaches',
        'nightlife' => 'nightlife',
        'food' => 'food',
        'shopping' => 'shopping',
        'culture' => 'culture',
        'families' => 'family',
        'adventure' => 'adventure',
        'diving' => 'nature',
        'relaxation' => 'wellness',
    ],

    /*
    |--------------------------------------------------------------------------
    | Budget scoring
    |--------------------------------------------------------------------------
    | Restaurant budget levels: 1 = budget friendly … 5 = fine dining.
    | Hotel price bands: budget, mid, upper, luxury.
    */

    'restaurant_budget_scores' => [
        'budget' => [1 => 3.0, 2 => 2.2, 3 => 0.0, 4 => -1.5, 5 => -2.5],
        'mid' => [1 => 0.4, 2 => 1.8, 3 => 2.6, 4 => 1.0, 5 => -1.0],
        'luxury' => [1 => -1.6, 2 => -0.6, 3 => 0.4, 4 => 2.4, 5 => 3.2],
    ],

    'hotel_band_scores' => [
        'budget' => ['budget' => 5.0, 'mid' => 1.5, 'mid_range' => 1.5, 'upper' => -0.5, 'luxury' => -3.0],
        'mid' => ['budget' => 0.2, 'mid' => 3.2, 'mid_range' => 3.2, 'upper' => 2.4, 'luxury' => 0.4],
        'luxury' => ['budget' => -2.0, 'mid' => -0.5, 'mid_range' => -0.5, 'upper' => 1.2, 'luxury' => 4.0],
    ],

    /*
    |--------------------------------------------------------------------------
    | FAQ shown on the planner page (also used for FAQPage structured data)
    |--------------------------------------------------------------------------
    */

    'faqs' => [
        [
            'question' => 'How does the Phuket trip planner work?',
            'answer' => 'Tell us how long you are staying, who is travelling and what you enjoy. We match our locally researched beaches, activities, restaurants, nightlife and hotels to your answers and build a day-by-day trip plan with morning, afternoon, evening and night suggestions. You can try it without signing up, then create a free account to save, edit and share your plan.',
        ],
        [
            'question' => 'Is the trip planner free?',
            'answer' => 'Yes. Building a trip plan and saving one trip after another is free. You only need a free ToPhuket account to save, edit and share your plans.',
        ],
        [
            'question' => 'Can I change the suggested trip plan?',
            'answer' => 'Absolutely. After saving your trip you can remove stops, add more places from our recommendations, plan around your own favourites and rename the trip. Every suggested stop links to the full guide for that beach, restaurant, activity or hotel.',
        ],
        [
            'question' => 'Does the planner suggest where to stay?',
            'answer' => 'Yes. If you have not booked a hotel yet, the planner adds a hotel idea to every day of your plan based on your budget, who is travelling and your base area. Already booked? Tell us which hotel in the planner (or add it to your saved trip) and we will plan around it instead of suggesting another.',
        ],
        [
            'question' => 'Does the planner work without dates?',
            'answer' => 'Yes. Add your travel dates if you have them and your trip plan will show a calendar day by day. If your dates are still flexible, simply choose the number of days and we will plan around that.',
        ],
        [
            'question' => 'Can I share my Phuket trip plan with friends or family?',
            'answer' => 'Yes. Every saved trip gets a private share link that anyone can open in their browser, even without an account. They can view the whole day-by-day plan, print it or use it as inspiration for their own trip.',
        ],
    ],
];
