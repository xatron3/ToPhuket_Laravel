# Reusable prompt: add 10 new restaurants to ToPhuket

Copy the prompt below into a new chat whenever you want another batch of restaurants added.

---

## Prompt

Go through my content and add 10 new restaurants to the ToPhuket Laravel site. Follow the existing project conventions and this exact workflow.

### Context you must load first
- Model: `App\Models\Restaurant` (type `restaurant`, table `contents`), plus `App\Models\Content`, `App\Models\Media`, `App\Models\ContentMeta`, `App\Models\Faq`, `App\Models\Term`.
- Persist content with `App\Services\Admin\ContentWriter::save($content, $attributes, $meta, $faqs, $termIds)` — never raw inserts.
- Field schema: `App\Services\Admin\ContentSchema::fieldsFor()` / `restaurantSections()`. Only meta keys defined there are saved.
- Templates: `resources/views/content/restaurant.blade.php`, card partial `resources/views/partials/cards/restaurant.blade.php`.
- Uploaded images live on the `public` disk at `uploads/YYYY/MM/...` and are served from `/storage/uploads/...`.
- The one-off import/verify scripts from earlier batches (`_import_new_restaurants_batch2.php`, `_verify_new_restaurants.php`, `_final_check_new_restaurants.php`) were removed after the batches were imported — rebuild them when needed. The pattern is draft PHP arrays in `storage/app/private/new_restaurants/*.php` (or a `_new_restaurants/*.php` scratch folder), a one-off import script using `ContentWriter::save()`, then verification.

### Step 1 — Audit what already exists
1. List all current restaurants (id, slug, title, city, budget, published status) to avoid duplicates.
2. List all published content (posts, pages, beaches, activities, cities) with slugs and URLs — this is your internal-link pool.
3. List cities and their IDs, and the `location-type` terms (term IDs: `21` = restaurant, `22` = patong-resturants, `25` = phuket-city-resturants) plus every city alias.

### Step 2 — Pick 10 real restaurants
- Must be real, currently operating Phuket restaurants not already on the site.
- Mix cuisines, price bands (budget 1–5) and areas (Patong, Phuket Town, Chalong, Rawai, Nai Harn, Kata/Karon, Kamala, Surin, Bang Tao/Cherngtalay, Thalang, etc.).
- Prefer places with verifiable official websites, MICHELIN Guide listings, or well-documented public info.
- Research each one from primary sources (official site, MICHELIN Guide, hotel dining page). Record every source URL.

### Step 3 — Collect every stat the template and schema can use
For each restaurant collect and store ALL of these when available (leave unused ones empty and report them as missing — never invent):
- `address`, `budget` (1 budget → 5 fine dining), `base_fields_location_type` = `restaurant`
- `opening_hours` (exact days/times), `phone`, `price_from` (lowest main/entry price in THB), `website_url`, `reservation_url`, `booking_link`
- `vegetarian`, `halal` (use `1`/`0` only when confirmed in a source; flag unconfirmed ones for me)
- `cuisine`, `dietary`, `features`, `good_for`, `meals`, `setting` (comma-separated snake_case lists)
- `last_verified` (YYYY-MM-DD), `sources` (one URL per line)
- `city` (look up city content IDs — may be multiple), `latitude`, `longitude`, `location_text` (HTML, 2 short paragraphs)
- Content: `title`, `slug`, `excerpt` (1–2 sentences), `seo_title` (with `%%sep%% %%sitename%%`), `seo_description`
- 6 FAQs per restaurant as `['question' => ..., 'answer' => '<p>...</p>']`
- `terms` (restaurant + matching area term when it exists)

### Step 4 — Write user-focused content
- 550–750 words of clean HTML: intro → what makes it special → what to order/menu highlights → hours, bookings & practical details → who it's best for → getting there & nearby → practical tips + disclaimer that hours/prices change.
- Include 2–3 contextual internal links per restaurant, only to published content that actually exists and is topically relevant (city pages, beaches, food guides, activities). Never link to drafts or missing pages.
- Tone: useful, factual, no hype, no invented claims or prices. Cite facts that can be verified.
- Add a `location_text` HTML block too.

### Step 5 — Hero images
- For each restaurant find a usable hero image (official site/press/MICHELIN/hotel page) and store the full-size file + generated sizes in `storage/app/public/uploads/YYYY/MM/`:
  - `{slug}.jpg`, `{slug}-150x150.jpg`, `{slug}-300xW.jpg`, `{slug}-768xW.jpg`, `{slug}-1024xW.jpg` (keep aspect ratio).
- Record `featured_image`: file, title, alt text, caption with photo credit, source URL.
- Create a `media` row with `file_path` (`YYYY/MM/file.jpg`), width/height/filesize, `sizes` JSON (thumbnail/medium/medium_large/large), alt, caption, description containing the source. Attach via `featured_image_id`.

### Step 6 — Stage drafts, verify, import
1. Write one draft array per restaurant to `_new_restaurants/{slug}.php` (keys: title, slug, excerpt, seo_title, seo_description, featured_image, content, meta, faqs, terms).
2. Validate before importing: every internal link resolves to a published content item, city IDs exist, term IDs are valid `location-type` terms, all meta keys exist in `ContentSchema`, all image files exist, no missing/made-up stats.
3. Import with a script using `ContentWriter::save()` (idempotent by slug; media reused by `file_path`). Publish immediately (`status = publish`, `published_at = now()` if new).
4. Post-import checks: restaurant count increased by 10, each has 3 links, 6 FAQs, featured image with sizes, and `/restaurants-phuket/` + `/restaurants-sitemap.xml` include all 10.
5. Start a temporary `php artisan serve` and confirm HTTP 200 for every new `/{slug}/` URL (do NOT verify page rendering through the CLI HTTP kernel — it throws Collision errors).
6. Seeded-count tests snapshot the database: update the exact counts in `tests/Feature/SiteTest.php` (content, content_meta, media, FAQ, published restaurant) and `tests/Feature/ContentBridgeTest.php` (totals.items / totals.matched) to match the new totals.
7. Run `php artisan test --compact` and make sure all tests pass. Run `vendor/bin/pint --format agent` on any PHP files you touched.

### Step 7 — Report back
Output:
- A table of the 10 added restaurants (ID, slug, area, budget, price_from, hero image status, link count).
- An explicit list of missing/unconfirmed data per restaurant (e.g. no website, no price_from, unconfirmed vegetarian/halal, missing area `location-type` term), so I can fill it in later.
- Notes on anything that changed in staging/scratch files.

### Rules
- Never invent facts, prices, hours or awards; if unsure, omit and report it as missing.
- Follow existing project conventions and keep user-facing content genuinely useful and accurate.
- Do not change app code, dependencies, or schema unless asked; this task is content + media only.
