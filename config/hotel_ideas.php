<?php

/*
|--------------------------------------------------------------------------
| Phuket hotel ideas
|--------------------------------------------------------------------------
| Candidate hotels that are not yet published on the site. The admin hotel
| prompt builder reads this list so an editor can pick a hotel, generate the
| ChatGPT prompt and import the JSON response one hotel at a time.
|
| Each entry: name, area (city slug used by the `city` relation), stars,
| type (resort|hotel|boutique|apartment) and a short research note. Star
| ratings and details must always be verified by the prompt research before
| publishing.
*/

return [
    /* ------------------------------------------------------------------
     | Patong, Kalim, Tri Trang and Emerald Bay
     | ------------------------------------------------------------------ */
    ['name' => 'Four Points by Sheraton Phuket Patong Beach Resort', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Marriott beachfront resort on Patong Beach.'],
    ['name' => 'Grand Mercure Phuket Patong', 'area' => 'patong', 'stars' => 4, 'type' => 'hotel', 'note' => 'Central Patong hotel with a rooftop pool.'],
    ['name' => 'Impiana Resort Patong', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort with pool, spa and direct sand access.'],
    ['name' => 'Millennium Resort Patong Phuket', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Central Patong resort beside Jungceylon shopping centre.'],
    ['name' => 'Movenpick Myth Hotel Patong', 'area' => 'patong', 'stars' => 5, 'type' => 'hotel', 'note' => 'Newer upscale hotel near Patong Beach with rooftop pool.'],
    ['name' => 'Novotel Phuket Vintage Park Resort', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort near Jungceylon and Patong Beach.'],
    ['name' => 'Phuket Graceland Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Large resort a short walk from Patong Beach.'],
    ['name' => 'Phuket Marriott Resort & Spa, Merlin Beach', 'area' => 'patong', 'stars' => 5, 'type' => 'resort', 'note' => 'Private Merlin Beach cove south of Patong.'],
    ['name' => 'Radisson RED Phuket Patong Beach', 'area' => 'patong', 'stars' => 4, 'type' => 'hotel', 'note' => 'Stylish design-led hotel near Patong Beach.'],
    ['name' => 'Rosewood Phuket', 'area' => 'patong', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury pool villas at Emerald Bay between Patong and Kamala.'],
    ['name' => 'Seaview Patong Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Sea-facing hotel at the quieter south end of Patong.'],
    ['name' => 'SLEEP WITH ME HOTEL design hotel @ patong', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Design hotel a short walk from Patong Beach.'],
    ['name' => 'Sunset Beach Resort', 'area' => 'patong', 'stars' => 3, 'type' => 'resort', 'note' => 'Sunset-facing resort on the headland south of Patong.'],
    ['name' => 'The Bliss South Beach Patong', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Adults-focused hotel near the south end of Patong Beach.'],
    ['name' => 'The Kee Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool-centric resort in central Patong with rooftop bar.'],
    ['name' => 'The Lantern Resorts Patong', 'area' => 'patong', 'stars' => 3, 'type' => 'resort', 'note' => 'Boutique-style resort in the heart of Patong.'],
    ['name' => 'The Royal Palm Beachfront', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Beachfront hotel opposite Patong Beach.'],
    ['name' => 'The Senses Resort Patong Beach', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Hillside resort with sea views and shuttle to Patong.'],
    ['name' => 'TIRAS Patong Beach Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Modern hotel near Patong Beach and Bangla Road.'],
    ['name' => 'Zenseana Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool resort near Patong Beach.'],
    ['name' => 'Andaman Beach Suites Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Sea-view suites near the north end of Patong Beach.'],
    ['name' => 'Patong Paragon Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort with pool and spa in Patong.'],
    ['name' => 'Amata Patong', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Central Patong hotel near Bangla Road and the beach.'],
    ['name' => 'Deevana Plaza Phuket Patong', 'area' => 'patong', 'stars' => 4, 'type' => 'hotel', 'note' => 'Modern hotel a short walk from Patong Beach.'],
    ['name' => 'Deevana Patong Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Garden resort near Patong Beach with two pools.'],
    ['name' => 'Citrus Patong Hotel by Compass Hospitality', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Modern value hotel near Patong Beach.'],
    ['name' => 'Royal Crown Hotel & Palm Spa Resort', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool resort near Patong Beach and Bangla Road.'],
    ['name' => 'Salathai Resort', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Boutique Thai resort in Patong.'],
    ['name' => 'Baan Yin Dee Boutique Resort', 'area' => 'patong', 'stars' => 4, 'type' => 'boutique', 'note' => 'Boutique resort on the hillside above Patong.'],
    ['name' => 'Club Wyndham Sea Pearl Resort Phuket', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool resort in Patong with apartment-style rooms.'],
    ['name' => 'Patong Bay Garden Resort', 'area' => 'patong', 'stars' => 3, 'type' => 'resort', 'note' => 'Beachfront resort on Patong Beach.'],
    ['name' => 'Sawaddi Patong Resort & Spa', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Garden resort with pool near Patong Beach.'],
    ['name' => 'U Zenmaya Phuket', 'area' => 'patong', 'stars' => 4, 'type' => 'resort', 'note' => 'Cliffside resort at Kalim with sea-view pool.'],
    ['name' => 'The Gig Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Value hotel near Bangla Road in Patong.'],
    ['name' => 'Patong Resort Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Central Patong hotel a short walk from the beach.'],
    ['name' => 'Patong Heritage Hotel', 'area' => 'patong', 'stars' => 3, 'type' => 'hotel', 'note' => 'Central Patong hotel near the beach and nightlife.'],

    /* ------------------------------------------------------------------
     | Karon, Kata and Kata Noi
     | ------------------------------------------------------------------ */
    ['name' => 'Centara Grand Beach Resort Phuket', 'area' => 'karon', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort at the north end of Karon Beach.'],
    ['name' => 'Hilton Phuket Arcadia Resort & Spa', 'area' => 'karon', 'stars' => 5, 'type' => 'resort', 'note' => 'Large beachfront resort with extensive gardens and pools.'],
    ['name' => 'Horizon Karon Beach Resort & Spa', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Resort directly across the road from Karon Beach.'],
    ['name' => 'Le Meridien Phuket Beach Resort', 'area' => 'karon', 'stars' => 5, 'type' => 'resort', 'note' => 'Private beach cove between Karon and Patong.'],
    ['name' => 'Thavorn Palm Beach Resort', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort with tropical gardens on Karon Beach.'],
    ['name' => 'Phuket Emerald Beach Resort', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Modern resort near Karon Beach.'],
    ['name' => 'Phuket Orchid Resort and Spa', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort opposite Karon Beach.'],
    ['name' => 'Karon Sea Sands Resort', 'area' => 'karon', 'stars' => 3, 'type' => 'resort', 'note' => 'Value resort a short walk from Karon Beach.'],
    ['name' => 'Best Western Phuket Ocean Resort', 'area' => 'karon', 'stars' => 3, 'type' => 'resort', 'note' => 'Resort on the Karon hillside with sea views.'],
    ['name' => 'Andaman Seaview Hotel', 'area' => 'karon', 'stars' => 4, 'type' => 'hotel', 'note' => 'Sea-view hotel near Karon Beach.'],
    ['name' => 'Baan Karonburi Resort', 'area' => 'karon', 'stars' => 3, 'type' => 'resort', 'note' => 'Beachside resort in Karon.'],
    ['name' => 'Centara Villas Phuket', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Hillside villas between Karon and Kata.'],
    ['name' => 'Marina Phuket Resort', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Garden resort near Karon Beach.'],
    ['name' => 'Peach Blossom Resort', 'area' => 'karon', 'stars' => 4, 'type' => 'resort', 'note' => 'Garden resort near Karon Beach.'],
    ['name' => 'Kata Rocks', 'area' => 'kata', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury pool villas overlooking Kata Beach.'],
    ['name' => 'The Shore at Katathani', 'area' => 'kata', 'stars' => 5, 'type' => 'resort', 'note' => 'Adults-only pool villas at Kata Noi.'],
    ['name' => "Mom Tri's Villa Royale", 'area' => 'kata', 'stars' => 5, 'type' => 'boutique', 'note' => 'Boutique resort on the headland at Kata Noi.'],
    ['name' => 'Malisa Villa Suites', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Private pool villas in central Kata.'],
    ['name' => 'Sawasdee Village', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Thai-style resort with ornate gardens and pool in Kata.'],
    ['name' => 'The Baray Villa', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool-villa section of Sawasdee Village in Kata.'],
    ['name' => 'Sugar Marina Resort - Surf', 'area' => 'kata', 'stars' => 3, 'type' => 'resort', 'note' => 'Surf-themed resort a short walk from Kata Beach.'],
    ['name' => 'Sugar Marina Resort - Nautical', 'area' => 'kata', 'stars' => 3, 'type' => 'resort', 'note' => 'Nautical-themed resort in Kata.'],
    ['name' => 'Sugar Marina Hotel - FASHION', 'area' => 'kata', 'stars' => 3, 'type' => 'hotel', 'note' => 'Fashion-themed hotel in Kata.'],
    ['name' => 'Sugar Marina Resort - ART', 'area' => 'karon', 'stars' => 3, 'type' => 'resort', 'note' => 'Art-themed resort in Karon.'],
    ['name' => 'OZO Phuket', 'area' => 'kata', 'stars' => 3, 'type' => 'hotel', 'note' => 'Modern hotel a short walk from Kata Beach.'],
    ['name' => 'Metadee Concept Hotel', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Modern resort with pool in Kata.'],
    ['name' => 'The Yama Hotel Phuket', 'area' => 'kata', 'stars' => 3, 'type' => 'hotel', 'note' => 'Value hotel in Kata.'],
    ['name' => 'Chanalai Garden Resort', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Garden resort near Kata Beach.'],
    ['name' => 'Chanalai Flora Resort', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Resort a short walk from Kata Beach.'],
    ['name' => 'Chanalai Hillside Resort', 'area' => 'kata', 'stars' => 3, 'type' => 'resort', 'note' => 'Hillside resort in Kata with sea views.'],
    ['name' => 'Villa Tantawan Resort & Spa', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool villa resort in Kata.'],
    ['name' => 'Kata Palm Resort & Spa', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Resort in central Kata near the beach.'],
    ['name' => 'Kata Lucky Villa & Pool Access', 'area' => 'kata', 'stars' => 3, 'type' => 'resort', 'note' => 'Pool-access villa resort in Kata.'],
    ['name' => 'Pamookkoo Resort', 'area' => 'kata', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort in Kata with a large pool complex and slide.'],
    ['name' => 'Simplitel', 'area' => 'kata', 'stars' => 3, 'type' => 'hotel', 'note' => 'Simple modern hotel in Kata.'],
    ['name' => 'Kata Beach Resort', 'area' => 'kata', 'stars' => 3, 'type' => 'resort', 'note' => 'Beachside resort in Kata.'],

    /* ------------------------------------------------------------------
     | Kamala, Surin, Bang Tao, Layan and Naithon
     | ------------------------------------------------------------------ */
    ['name' => 'InterContinental Phuket Resort', 'area' => 'kamala', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury beachfront resort in Kamala.'],
    ['name' => 'Hyatt Regency Phuket Resort', 'area' => 'kamala', 'stars' => 5, 'type' => 'resort', 'note' => 'Hillside resort overlooking Kamala Bay.'],
    ['name' => 'Sunwing Kamala Beach', 'area' => 'kamala', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort on Kamala Beach.'],
    ['name' => 'Novotel Phuket Kamala Beach', 'area' => 'kamala', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort in Kamala.'],
    ['name' => 'Ayara Kamala Resort & Spa', 'area' => 'kamala', 'stars' => 5, 'type' => 'resort', 'note' => 'Hillside pool villa resort in Kamala.'],
    ['name' => 'Cape Sienna Phuket Gourmet Hotel & Villas', 'area' => 'kamala', 'stars' => 4, 'type' => 'resort', 'note' => 'Sea-view hotel and villas in Kamala.'],
    ['name' => 'The Bell Pool Villa Resort Phuket', 'area' => 'kamala', 'stars' => 4, 'type' => 'resort', 'note' => 'Private pool villas in Kamala.'],
    ['name' => 'Layalina Hotel', 'area' => 'kamala', 'stars' => 3, 'type' => 'hotel', 'note' => 'Boutique hotel in Kamala.'],
    ['name' => 'Andara Resort & Villas', 'area' => 'kamala', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury pool villas in Kamala.'],
    ['name' => 'Thavorn Beach Village Resort & Spa', 'area' => 'kamala', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort at Nakalay Bay between Patong and Kamala.'],
    ['name' => 'Amanpuri', 'area' => 'surin', 'stars' => 5, 'type' => 'resort', 'note' => 'Iconic luxury resort on the headland at Surin Beach.'],
    ['name' => 'Twinpalms Phuket', 'area' => 'surin', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront design resort on Surin Beach.'],
    ['name' => 'The Chava Resort', 'area' => 'surin', 'stars' => 4, 'type' => 'resort', 'note' => 'Modern resort a short walk from Surin Beach.'],
    ['name' => 'Manathai Surin Phuket', 'area' => 'surin', 'stars' => 4, 'type' => 'resort', 'note' => 'Boutique resort near Surin Beach.'],
    ['name' => 'Novotel Phuket Surin Beach Resort', 'area' => 'surin', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort near Surin Beach.'],
    ['name' => 'The Quarter Phuket Resort', 'area' => 'surin', 'stars' => 4, 'type' => 'resort', 'note' => 'Modern resort near Surin Beach.'],
    ['name' => 'Dusit Thani Laguna Phuket', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort in the Laguna Bang Tao complex.'],
    ['name' => 'Angsana Laguna Phuket', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort in Laguna Bang Tao.'],
    ['name' => 'SAii Laguna Phuket', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort in Laguna Bang Tao.'],
    ['name' => 'The Pavilions Phuket', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Private pool villas on the hillside between Bang Tao and Layan.'],
    ['name' => 'Anantara Layan Phuket Resort', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury resort at Layan Beach.'],
    ['name' => 'Sunwing Bangtao Beach', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort on Bang Tao Beach.'],
    ['name' => 'Cassia Phuket', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'hotel', 'note' => 'Modern apartment-style hotel in Laguna Bang Tao.'],
    ['name' => 'Homm Suites Laguna', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'hotel', 'note' => 'All-suite hotel in Laguna Bang Tao.'],
    ['name' => 'Laguna Holiday Club Phuket Resort', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort in Laguna Bang Tao.'],
    ['name' => 'Diamond Resort Phuket', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Modern resort near Bang Tao Beach.'],
    ['name' => 'Arinara Beach Resort Phuket', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort on Bang Tao Beach.'],
    ['name' => 'Best Western Premier Bangtao Beach Resort & Spa', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort on Bang Tao Beach.'],
    ['name' => 'Movenpick Resort Bangtao Beach Phuket', 'area' => 'bang-tao', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury beach resort on Bang Tao Beach.'],
    ['name' => 'Amora Beach Resort Phuket', 'area' => 'bang-tao', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort on Bang Tao Beach.'],

    /* ------------------------------------------------------------------
     | Mai Khao, Nai Yang, Phuket Airport and Thalang
     | ------------------------------------------------------------------ */
    ['name' => 'JW Marriott Phuket Resort & Spa', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort on Mai Khao Beach.'],
    ['name' => "Marriott's Mai Khao Resort - Phuket", 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront villa resort on Mai Khao Beach.'],
    ['name' => 'Anantara Mai Khao Phuket Villas', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury pool villas on Mai Khao Beach.'],
    ['name' => 'Renaissance Phuket Resort & Spa', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort on Mai Khao Beach.'],
    ['name' => 'SALA Phuket Mai Khao Beach Resort', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Boutique beachfront resort on Mai Khao Beach.'],
    ['name' => 'Holiday Inn Resort Phuket Mai Khao Beach Resort', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort on Mai Khao Beach.'],
    ['name' => 'The Slate, Phuket', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Design resort near Nai Yang Beach.'],
    ['name' => 'D Varee Mai Khao Beach Phuket Resort', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort on Mai Khao Beach.'],
    ['name' => 'Splash Beach Resort, Mai Khao', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Family resort near Mai Khao with a water park.'],
    ['name' => 'Maikhao Palm Beach Resort', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachside resort on Mai Khao Beach.'],
    ['name' => 'The Bell Airport Phuket Hotel', 'area' => 'thalang', 'stars' => 3, 'type' => 'hotel', 'note' => 'Value hotel near Phuket Airport.'],
    ['name' => 'Nai Yang Beach Resort & Spa', 'area' => 'thalang', 'stars' => 3, 'type' => 'resort', 'note' => 'Beachside resort at Nai Yang Beach.'],
    ['name' => 'Mission Hills Phuket Golf Resort', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Golf resort near Nai Yang Beach.'],
    ['name' => 'Thanyapura Phuket', 'area' => 'thalang', 'stars' => 4, 'type' => 'resort', 'note' => 'Sports and wellness resort in Thalang.'],
    ['name' => 'Proud Phuket Hotel', 'area' => 'thalang', 'stars' => 4, 'type' => 'hotel', 'note' => 'Modern hotel near Nai Yang Beach and the airport.'],
    ['name' => 'Panphuree Residence', 'area' => 'thalang', 'stars' => 3, 'type' => 'hotel', 'note' => 'Convenient hotel near Phuket Airport.'],
    ['name' => 'Trisara', 'area' => 'thalang', 'stars' => 5, 'type' => 'resort', 'note' => 'Private pool villas at Naithon Beach.'],

    /* ------------------------------------------------------------------
     | Phuket Town, Kathu, Koh Kaew, Siray, Cape Panwa and Ao Yon
     | ------------------------------------------------------------------ */
    ['name' => 'Courtyard by Marriott Phuket Town', 'area' => 'phuket-town', 'stars' => 4, 'type' => 'hotel', 'note' => 'Modern hotel in Phuket Town.'],
    ['name' => 'Ramada Plaza by Wyndham Chao Fah Phuket', 'area' => 'phuket-town', 'stars' => 4, 'type' => 'hotel', 'note' => 'Business hotel in Phuket Town.'],
    ['name' => 'Blu Monkey Hub & Hotel Phuket', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Stylish budget hotel in Phuket Town.'],
    ['name' => 'Royal Phuket City Hotel', 'area' => 'phuket-town', 'stars' => 4, 'type' => 'hotel', 'note' => 'City hotel in central Phuket Town.'],
    ['name' => 'Phuket Merlin Hotel', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Classic hotel in Phuket Town.'],
    ['name' => 'Pearl Hotel Phuket', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'City hotel in Phuket Town.'],
    ['name' => 'Little Nyonya Hotel', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Peranakan-style hotel in Phuket Town.'],
    ['name' => 'Snoozz Hotel', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Budget hotel in Phuket Town.'],
    ['name' => 'Bhukitta Hotel & Spa', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Hotel and spa in Phuket Town.'],
    ['name' => 'Sino House Phuket Hotel', 'area' => 'phuket-town', 'stars' => 4, 'type' => 'hotel', 'note' => 'Chinese-style hotel in Phuket Town.'],
    ['name' => 'The Blanket Hotel Phuket Town', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'boutique', 'note' => 'Boutique hotel in Phuket Town.'],
    ['name' => 'The Metropole Hotel Phuket', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Classic hotel in Phuket Town.'],
    ['name' => 'Tinidee Hotel Phuket', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Convenient hotel in Phuket Town.'],
    ['name' => 'Dara Hotel', 'area' => 'phuket-town', 'stars' => 4, 'type' => 'hotel', 'note' => 'Modern hotel near Central Phuket.'],
    ['name' => 'The Pago Design Hotel Phuket', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Design hotel in Phuket Town.'],
    ['name' => 'Arch39 Minimal Art & Craft Hotel', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Design hotel in Phuket Town.'],
    ['name' => 'Chillva Hotel', 'area' => 'phuket-town', 'stars' => 3, 'type' => 'hotel', 'note' => 'Modern hotel near Phuket Town.'],
    ['name' => 'Hotel Tide Phuket', 'area' => 'ratsada', 'stars' => 3, 'type' => 'hotel', 'note' => 'Modern hotel in Ratsada, north of Phuket Town.'],
    ['name' => 'The Westin Siray Bay Resort & Spa', 'area' => 'ratsada', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort on Siray Island.'],
    ['name' => 'Tinidee Golf Resort Phuket', 'area' => 'kathu', 'stars' => 4, 'type' => 'resort', 'note' => 'Golf resort in Kathu near Loch Palm.'],
    ['name' => 'Boat Lagoon Resort', 'area' => 'kathu', 'stars' => 4, 'type' => 'resort', 'note' => 'Marina resort in Koh Kaew.'],
    ['name' => 'NH Boat Lagoon Phuket Resort', 'area' => 'kathu', 'stars' => 4, 'type' => 'hotel', 'note' => 'Marina-side hotel in Koh Kaew.'],
    ['name' => 'Amatara Welleisure Resort', 'area' => 'wichit', 'stars' => 5, 'type' => 'resort', 'note' => 'Wellness resort at Cape Panwa.'],
    ['name' => 'Pullman Phuket Panwa Beach Resort', 'area' => 'wichit', 'stars' => 5, 'type' => 'resort', 'note' => 'Beachfront resort at Cape Panwa.'],
    ['name' => 'Cape Panwa Hotel', 'area' => 'wichit', 'stars' => 4, 'type' => 'resort', 'note' => 'Classic beachfront hotel at Cape Panwa.'],
    ['name' => 'Kantary Bay Hotel Phuket', 'area' => 'wichit', 'stars' => 4, 'type' => 'hotel', 'note' => 'Bay-view hotel at Cape Panwa.'],
    ['name' => 'Bandara Villas Phuket', 'area' => 'wichit', 'stars' => 4, 'type' => 'resort', 'note' => 'Pool villas at Cape Panwa.'],
    ['name' => 'The Mangrove Panwa Phuket Resort', 'area' => 'wichit', 'stars' => 4, 'type' => 'resort', 'note' => 'Mangrove-side resort at Cape Panwa.'],
    ['name' => 'My Beach Resort Phuket', 'area' => 'wichit', 'stars' => 4, 'type' => 'resort', 'note' => 'Beachfront resort at Ao Yon.'],
    ['name' => 'V Villas Phuket', 'area' => 'wichit', 'stars' => 5, 'type' => 'resort', 'note' => 'Luxury pool villas at Ao Yon.'],
    ['name' => 'The Cove Phuket', 'area' => 'wichit', 'stars' => 4, 'type' => 'boutique', 'note' => 'Boutique beachfront hotel at Ao Yon.'],

    /* ------------------------------------------------------------------
     | Rawai, Nai Harn and Chalong
     | ------------------------------------------------------------------ */
    ['name' => 'The Vijitt Resort Phuket', 'area' => 'rawai', 'stars' => 5, 'type' => 'resort', 'note' => 'Private pool villas facing Chalong Bay in Rawai.'],
    ['name' => 'Serenity Resort & Residences Phuket', 'area' => 'rawai', 'stars' => 4, 'type' => 'resort', 'note' => 'Waterfront resort in Rawai.'],
    ['name' => 'Rawai Palm Beach Resort', 'area' => 'rawai', 'stars' => 4, 'type' => 'resort', 'note' => 'Resort a short walk from Rawai Beach.'],
    ['name' => 'Navatara Phuket Resort', 'area' => 'rawai', 'stars' => 4, 'type' => 'resort', 'note' => 'Boutique resort in Rawai.'],
    ['name' => 'Le Viman Resort & Spa', 'area' => 'rawai', 'stars' => 4, 'type' => 'resort', 'note' => 'Hillside pool villas in Rawai.'],
    ['name' => 'Wyndham Grand Nai Harn Beach Phuket', 'area' => 'nai-harn', 'stars' => 5, 'type' => 'resort', 'note' => 'Upscale resort near Nai Harn Beach.'],
    ['name' => 'The Title V', 'area' => 'nai-harn', 'stars' => 4, 'type' => 'apartment', 'note' => 'Pool apartments near Nai Harn Beach.'],
];
