<?php

/*
|--------------------------------------------------------------------------
| Advertise (promoted listings, sponsored posts, backlinks & banners)
|--------------------------------------------------------------------------
|
| Product catalogue, default prices and marketing copy for the public
| /advertise/ section. Products are stored in the `ad_products` table (and
| banner placements in `ad_product_variants`) so prices, names and active
| state can be changed in Admin -> Advertise -> Products & pricing without
| touching files. This config supplies the defaults used by the seed
| migration and the long-form copy keyed by product key.
|
| All prices are in US cents. Payments are processed by Stripe Checkout;
| add STRIPE_KEY, STRIPE_SECRET and STRIPE_WEBHOOK_SECRET to the .env file.
|
*/

return [

    'currency' => 'usd',
    'currency_symbol' => '$',

    // Site-wide discount applied to every advertising product and banner
    // placement (percentage off). Editable in Admin -> Advertise -> Products &
    // pricing, stored in `site_settings` as `advertise.discount_percent`. Set
    // to 0 to switch the discount off.
    'discount_percent' => 30,

    // Automatic volume discounts: quantity => percentage off the subtotal.
    // These stack on top of the site-wide discount for longer campaigns.
    'discounts' => [
        'month' => [3 => 10, 6 => 15, 12 => 20],
        'week' => [4 => 10, 12 => 20],
    ],

    // Banner creative limits and the placements banners can be sold for.
    'banners' => [
        'max_upload_kb' => 5120,
        'placements' => [
            'header' => [
                'label' => 'Header leaderboard',
                'size' => '970 × 90 px',
                'description' => 'Top of every page, just below the main navigation.',
            ],
            'sidebar' => [
                'label' => 'Sidebar rectangle',
                'size' => '300 × 250 px',
                'description' => 'Sticky sidebar on guides, hotel, restaurant and activity hubs.',
            ],
            'in_feed' => [
                'label' => 'In-feed banner',
                'size' => '728 × 90 px',
                'description' => 'Between listing cards on the homepage and hub pages.',
            ],
            'footer' => [
                'label' => 'Footer leaderboard',
                'size' => '970 × 90 px',
                'description' => 'Above the footer on every page of the site.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default product catalogue
    |--------------------------------------------------------------------------
    |
    | `unit` drives the quantity selector and automatic discounts:
    |   month / week  -> duration-based quantity
    |   one_time      -> fixed quantity of 1
    |
    */
    'products' => [
        'promoted_hotel' => [
            'name' => 'Promoted Hotel Listing',
            'slug' => 'promoted-hotels',
            'tagline' => "Put your hotel at the top of Phuket's most-searched stay pages.",
            'description' => 'Travellers compare Phuket hotels long before they book. A promoted hotel listing places your property above the standard results on the Phuket Hotels hub and highlights it with a clearly labelled Sponsored badge, so you stay visible while people shortlist where to stay.',
            'unit' => 'month',
            'price_cents' => 14900,
            'min_quantity' => 1,
            'max_quantity' => 12,
            'sort_order' => 1,
            'features' => [
                'Featured placement at the top of the Phuket Hotels hub',
                'Sponsored badge on your hotel card and listing page',
                'Priority ordering ahead of standard hotel results',
                'Direct link to your booking page or website',
                'Flexible listing copy, photos and offers updated by our team',
                'Monthly performance summary in your confirmation emails',
            ],
            'faqs' => [
                ['question' => 'What does a promoted hotel listing include?', 'answer' => 'Your hotel is placed at the top of the Phuket Hotels hub with a Sponsored badge. We refresh your listing copy, gallery and booking link so it converts, and you can cancel or extend at any time.'],
                ['question' => 'How quickly will my listing go live?', 'answer' => 'Once payment is received our team reviews your details and publishes the promoted placement, usually within one business day. You will receive an order reference you can use to follow progress.'],
                ['question' => 'Can I choose which areas my hotel appears in?', 'answer' => 'Yes. Promoted hotels also receive priority within the area and traveller-type filters that match your property, so you reach people already searching for your part of the island.'],
                ['question' => 'Is the Sponsored label visible to visitors?', 'answer' => 'Yes. Every promoted placement is clearly labelled Sponsored. Transparent labelling keeps trust high and complies with advertising and search guidelines.'],
            ],
            'meta_title' => 'Promote Your Hotel in Phuket — Sponsored Listings | ToPhuket',
            'meta_description' => 'Reach travellers planning a Phuket stay with a promoted hotel listing on ToPhuket. Featured placement, Sponsored badge and a direct booking link from $149/month.',
        ],

        'promoted_restaurant' => [
            'name' => 'Promoted Restaurant Listing',
            'slug' => 'promoted-restaurants',
            'tagline' => 'Get your tables in front of hungry travellers browsing Phuket restaurants.',
            'description' => 'Whether you run a beachfront seafood spot, a family Thai kitchen or a rooftop bar, a promoted restaurant listing puts your venue at the top of the Phuket Restaurants hub and keeps it visible while visitors decide where to eat.',
            'unit' => 'month',
            'price_cents' => 7900,
            'min_quantity' => 1,
            'max_quantity' => 12,
            'sort_order' => 2,
            'features' => [
                'Featured placement at the top of the Phuket Restaurants hub',
                'Sponsored badge on your restaurant card and detail page',
                'Priority ordering ahead of standard restaurant results',
                'Menu highlights, reservation link and opening hours promoted',
                'Listing kept fresh by our editorial team',
                'Monthly performance summary in your confirmation emails',
            ],
            'faqs' => [
                ['question' => 'What does a promoted restaurant listing include?', 'answer' => 'Your restaurant is featured at the top of the Phuket Restaurants hub with a Sponsored badge, plus priority placement in relevant area and cuisine filters. We make sure your menu, photos and booking link are up to date.'],
                ['question' => 'Can I link to my own reservation system?', 'answer' => 'Yes. Include your booking or reservation URL when you order and we will wire it into the promoted card and detail page.'],
                ['question' => 'Do I need to send photos?', 'answer' => 'Not necessarily. If you already have photos on your website we can use them, or you can email additional images after checkout and we will add them to your listing.'],
                ['question' => 'Is the Sponsored label visible to visitors?', 'answer' => 'Yes. Promoted placements are always clearly labelled Sponsored so readers know they are seeing a paid partner.'],
            ],
            'meta_title' => 'Promote Your Restaurant in Phuket — Sponsored Listings | ToPhuket',
            'meta_description' => 'Show your restaurant to travellers browsing Phuket dining guides. Featured placement at the top of the Phuket Restaurants hub with a Sponsored badge from $79/month.',
        ],

        'promoted_activity' => [
            'name' => 'Promoted Activity Listing',
            'slug' => 'promoted-activities',
            'tagline' => 'Fill more seats on tours, trips and experiences across Phuket.',
            'description' => 'From island-hopping boat trips and diving courses to cooking classes and ATV adventures, a promoted activity listing places your experience at the top of the Things to Do hub where travellers are actively planning what to book.',
            'unit' => 'month',
            'price_cents' => 7900,
            'min_quantity' => 1,
            'max_quantity' => 12,
            'sort_order' => 3,
            'features' => [
                'Featured placement at the top of the Phuket Activities hub',
                'Sponsored badge on your activity card and detail page',
                'Priority ordering ahead of standard activity results',
                'Booking link, prices and duration highlighted',
                'Family-friendly and bookable-online filters supported',
                'Monthly performance summary in your confirmation emails',
            ],
            'faqs' => [
                ['question' => 'What does a promoted activity listing include?', 'answer' => 'Your tour or experience is featured at the top of the Phuket Activities hub with a Sponsored badge and priority in area and filter views. We showcase your booking link, price and duration.'],
                ['question' => 'Can you list multiple tours?', 'answer' => 'Each promoted listing promotes one activity. If you offer several tours, order one listing per activity or contact us first and we will help you pick the best ones to feature.'],
                ['question' => 'How do travellers book?', 'answer' => 'Travellers click through to your own booking page or booking partner using the link you provide. You keep full control of availability, pricing and fulfilment.'],
                ['question' => 'Is the Sponsored label visible to visitors?', 'answer' => 'Yes. Promoted activity placements are clearly labelled Sponsored for transparency.'],
            ],
            'meta_title' => 'Promote Your Phuket Activity or Tour — Sponsored Listings | ToPhuket',
            'meta_description' => 'Reach travellers deciding what to book in Phuket. Promoted activity listings feature your tour at the top of the Things to Do hub with a Sponsored badge from $79/month.',
        ],

        'promoted_post' => [
            'name' => 'Promoted Post (Sponsored Guide)',
            'slug' => 'promoted-posts',
            'tagline' => 'A polished sponsored article written and published by our Phuket editorial team.',
            'description' => 'Tell your story in a full editorial feature. Our team writes and publishes a genuinely useful guide built around your hotel, restaurant, tour or brand, then features it on the homepage and guide listings for 30 days. The article stays live in the archive afterwards.',
            'unit' => 'one_time',
            'price_cents' => 24900,
            'min_quantity' => 1,
            'max_quantity' => 1,
            'sort_order' => 4,
            'features' => [
                'Custom 800–1,200 word guide written by our Phuket editors',
                'Featured on the homepage and guide listings for 30 days',
                'Clearly disclosed as a Sponsored post',
                'Your links, photos and brand included naturally',
                'Published on your site with clean SEO markup',
                'Permanent archive placement after the featured window',
            ],
            'faqs' => [
                ['question' => 'How does the writing process work?', 'answer' => 'After checkout we send a short brief questionnaire. Our editors draft the article, share it for approval and publish once you are happy. You provide facts, photos and any links you want included.'],
                ['question' => 'When does the 30-day feature start?', 'answer' => 'The featured window starts on the day the article is published. After that, the article remains live in the archive as evergreen content.'],
                ['question' => 'Is the article marked as sponsored?', 'answer' => 'Yes. Sponsored posts are clearly disclosed to readers and use sponsored link attributes where appropriate.'],
                ['question' => 'Can I write the article myself?', 'answer' => 'We prefer to write it to keep quality and SEO consistent, but we are happy to work from your draft or interview you for the piece.'],
            ],
            'meta_title' => 'Sponsored Post on ToPhuket — Reach Phuket Travellers | ToPhuket',
            'meta_description' => 'Publish a sponsored guide on ToPhuket, written by our Phuket editors and featured on the homepage for 30 days. Transparent disclosure, lasting evergreen value — $249 one-time.',
        ],

        'backlink' => [
            'name' => 'Editorial Backlink',
            'slug' => 'backlinks',
            'tagline' => 'A natural, contextually placed link from a relevant Phuket guide.',
            'description' => 'Earn authority with a contextual link from an established, relevant page on ToPhuket. We place your link naturally inside genuinely useful content, using your preferred anchor text, with a proper sponsored/nofollow attribute so your SEO stays clean and compliant.',
            'unit' => 'one_time',
            'price_cents' => 19900,
            'min_quantity' => 1,
            'max_quantity' => 1,
            'sort_order' => 5,
            'features' => [
                'One contextual link inside a relevant existing or new guide',
                'Anchor text of your choice (subject to editorial review)',
                'Natural placement with proper sponsored/nofollow attributes',
                'Google-compliant disclosure — no shady PBN tactics',
                'Live URL reported back to you after publication',
                'Permanent placement — the page stays live',
            ],
            'faqs' => [
                ['question' => 'Where will my link be placed?', 'answer' => 'We match your target page to the most relevant Phuket guide we have — for example a hotel booking page in a where-to-stay guide or a tour operator in an island-hopping guide. If nothing fits we can publish a short new piece.'],
                ['question' => 'Do you follow SEO guidelines?', 'answer' => 'Yes. Every paid link is marked sponsored/nofollow and clearly disclosed. We do not sell links that violate Google guidelines or place links in hidden text.'],
                ['question' => 'Which URL and anchor text can I use?', 'answer' => 'Give us the destination URL and your preferred anchor text when you order. We review it for relevance and quality, and we will suggest a close alternative if needed.'],
                ['question' => 'How long does placement take?', 'answer' => 'Most backlinks are placed within 2–3 business days after payment. We send you the live URL as soon as it is published.'],
            ],
            'meta_title' => 'Buy an Editorial Backlink on ToPhuket — Phuket Travel Guide',
            'meta_description' => 'Get a contextual, sponsored backlink from a relevant Phuket travel guide. Natural placement, your anchor text and clear disclosure — $199 one-time.',
        ],

        'banner_ads' => [
            'name' => 'Banner Advertising',
            'slug' => 'banner-ads',
            'tagline' => 'Upload your banner, pick a placement and duration, and go live automatically.',
            'description' => 'Run a display campaign on ToPhuket without waiting for sales calls. Choose a placement, upload your creative, pick how many weeks you want to run and pay securely by card. Your banner goes live automatically for the duration you chose and you can track clicks and impressions from your order page.',
            'unit' => 'week',
            'price_cents' => 4500,
            'min_quantity' => 1,
            'max_quantity' => 52,
            'sort_order' => 6,
            'features' => [
                'Choose from four high-visibility placements across the site',
                'Upload your own banner creative — we host and serve it',
                'Automatic go-live the moment your payment clears',
                'Runs for the exact number of weeks you select',
                'Built-in click and impression tracking',
                'Pause, swap links or extend from your order page',
            ],
            'faqs' => [
                ['question' => 'How quickly does my banner appear?', 'answer' => 'Immediately after Stripe confirms your payment. Our system activates the banner for your chosen placement and dates automatically.'],
                ['question' => 'What size should my banner be?', 'answer' => 'Each placement lists its recommended size: header and footer leaderboards are 970 × 90 px, the sidebar rectangle is 300 × 250 px and the in-feed banner is 728 × 90 px. Keep text large and the file under 5 MB.'],
                ['question' => 'Can I change the banner or link later?', 'answer' => 'You can message us with a replacement creative or updated link at any time during your campaign and we will swap it in quickly.'],
                ['question' => 'Do you offer refunds for banners?', 'answer' => 'Because banners go live automatically, refunds are considered case by case. If something is wrong with your campaign, contact us and we will make it right.'],
            ],
            'meta_title' => 'Banner Advertising on ToPhuket — Self-Serve Display Ads',
            'meta_description' => 'Advertise your Phuket business with self-serve banner ads on ToPhuket. Pick a placement, upload your creative, choose your weeks and go live automatically from $35/week.',
            'variants' => [
                'header' => [
                    'label' => 'Header leaderboard',
                    'description' => 'Top of every page, just below the main navigation. 970 × 90 px.',
                    'price_cents' => 7500,
                    'sort_order' => 1,
                ],
                'sidebar' => [
                    'label' => 'Sidebar rectangle',
                    'description' => 'Sticky sidebar on guides and hubs. 300 × 250 px.',
                    'price_cents' => 4500,
                    'sort_order' => 2,
                ],
                'in_feed' => [
                    'label' => 'In-feed banner',
                    'description' => 'Between listing cards on the homepage and hubs. 728 × 90 px.',
                    'price_cents' => 5500,
                    'sort_order' => 3,
                ],
                'footer' => [
                    'label' => 'Footer leaderboard',
                    'description' => 'Above the footer on every page. 970 × 90 px.',
                    'price_cents' => 3500,
                    'sort_order' => 4,
                ],
            ],
        ],
    ],

];
