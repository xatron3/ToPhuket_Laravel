# ToPhuket — Phuket Travel Guide (Laravel)

Laravel application for **tophuket.com**, a Phuket travel guide covering pages,
articles, beaches, activities, cities, clubs, hotels and restaurants.

- All content is stored as clean HTML in the `contents` table (headings,
  paragraphs, images, links, lists, tables, maps and FAQ accordions — no page
  builder format).
- Custom fields are stored in `content_meta`; taxonomies, FAQs, menus, media,
  redirects and contact form submissions have their own tables.
- Public URLs keep the original structure and all legacy redirects are served
  from the `redirects` table. Old `/wp-content/uploads/...` media URLs
  permanently redirect to `/storage/uploads/...`.
- SEO metadata (titles, descriptions, canonical URLs, robots, Open Graph,
  JSON-LD schema and sitemap endpoints) is generated from the stored data.

## Stack

- PHP 8.4 / Laravel 13
- MySQL / MariaDB (utf8mb4)
- Vite + Tailwind CSS v4 (`resources/css/app.css`) and vanilla JS (`resources/js/app.js`)

## Quick start

```bash
# 1. Install dependencies
composer install
npm install

# 2. Configure .env (database connection, APP_URL, ADMIN_PASSWORD), then create the database:
mysql -u root -e "CREATE DATABASE tophuket_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Import the application data (schema + content + admin account)
#    Or run `php artisan migrate --force` on an empty database.
mysql -u root --default-character-set=utf8mb4 tophuket_laravel < database/tophuket.sql

# 4. Create/update the admin account from ADMIN_EMAIL / ADMIN_PASSWORD in .env.
#    Set ADMIN_PASSWORD in the deployment environment, or a random one is generated.
php artisan db:seed --force

# 5. Serve media from /storage/uploads/...
php artisan storage:link
# (Windows without symlink privileges: New-Item -ItemType Junction -Path public\storage -Target storage\app\public)

# 6. Build assets and run
npm run build
php artisan serve
```

## Database tables

| Table | Purpose |
|---|---|
| `contents` | All pages, articles, beaches, activities, cities, clubs, hotels and restaurants. `content` holds clean HTML, `view` points to a custom Blade view when needed. |
| `content_meta` | Custom fields (hotel details, city guides, page section copy, relationship IDs). Array values are stored as JSON. |
| `terms` / `content_term` | Categories, tags, `location-type` and `bar_type` taxonomies and their links to content. |
| `media` | Uploaded media with dimensions and generated image sizes. Files live in `storage/app/public/uploads`. |
| `faqs` | FAQ entries attached to content (also used for FAQ JSON-LD). |
| `redirects` | 301 redirects for legacy URL shapes and old slugs. |
| `menus` / `menu_items` | Legacy navigation tables. Header and top bar navigation are code-defined in `app/Support/Navigation.php`. |
| `form_submissions` | Contact form submissions. |
| `users` | Admin accounts and public author profiles (role, bio, expertise, languages, social links, avatar, `is_admin`, `is_author`). |
| `ad_products` / `ad_product_variants` | Advertising catalogue (promoted listings, sponsored post, backlink, banner ads) and banner placement prices. Editable in Admin -> Advertise -> Products & pricing. |
| `ad_orders` | Advertising orders with pricing, Stripe IDs, run dates and fulfilment status. |
| `ad_banners` | Uploaded banner creatives, placements, live dates and click/impression counters. |

## Useful commands

| Command | Description |
|---|---|
| `php artisan test` | Read-only feature smoke tests |
| `npm run build` | Compile CSS/JS assets |
| `php artisan storage:link` | Link `public/storage` to `storage/app/public` |
| `php artisan advertise:expire` | Expire banners and complete promoted orders whose paid run has ended (scheduled every 15 minutes) |

## Main directories

```
app/
  Models/                 Content, Page, Article, Beach, Activity, City, Club, Hotel, Restaurant + supporting models
  Services/
    SeoBuilder.php         SEO meta tags, JSON-LD graph and breadcrumbs
    Affiliate/CjClient.php CJ Affiliate GraphQL client (product feed search)
  Support/
    Html.php               Paragraph formatting, plain-text excerpts and URL helpers
    Affiliate.php          CJ/Booking.com tracked link builder
    Site.php               Site identity, logo and social links
    Navigation.php         Code-defined header mega menu and curated guide picks
  Http/
    Controllers/           Home, Content, Archive, Search, Contact, Sitemap
    Middleware/            RedirectLegacy (301s + legacy media URLs), NormalizeTrailingSlash
config/site.php            Site identity, URL bases, SEO title templates, labels and footer defaults
database/migrations/       Laravel schema
database/tophuket.sql      Clean deployment dump (schema + content + admin account)
resources/views/           Blade layout, partials, home, custom pages, content single views, archives, search, sitemaps, 404
resources/css/app.css      Tailwind v4 theme tokens + rich CMS content styles
resources/js/app.js        Mobile menu, mega navigation, table of contents and filter behaviour
.cline/skills/tophuket-design/SKILL.md  Design system skill for creating and improving designs
routes/web.php             URL structure + SEO endpoints
```

## URL structure

- `/` homepage
- `/{slug}/` pages, articles, activities, cities, clubs, restaurants
- `/beaches/{slug}/` beaches
- `/hotels-phuket/{slug}/` hotels
- `/category/{slug}/`, `/tag/{slug}/`, `/location-type/{slug}/`, `/bar_type/{slug}/` archives
- `/authors/` writer directory and `/author/{slug}/` author profiles (ProfilePage + Person schema)
- `/sitemap_index.xml` + `page-sitemap.xml`, `post-sitemap.xml`, `beaches-sitemap.xml`, `authors-sitemap.xml`, …
- `/robots.txt`, `/search?s=…`

## Affiliate links (CJ / Booking.com)

Hotels and activities can link out to Booking.com with CJ Affiliate tracking.
The setup lives in **Admin &rarr; Affiliate links** (`/admin/affiliate`) and is
stored in `site_settings` under `affiliate.*` (env fallbacks in
`config/affiliate.php`).

1. In CJ open the deep link builder, select the **Booking.com** advertiser and
   your **ToPhuket.com** property, enter any Booking.com URL, leave SID empty
   and copy the generated Tracking Link.
2. Paste that link into **Quick connect: paste a CJ tracking link** under
   Admin &rarr; Affiliate links. The publisher ID (PID), link ID, click domain
   and exact link template are extracted automatically and wrapping is enabled.
   (You can also enter PID / link ID / domain manually under Affiliate settings.)
3. For the CJ product feed search, also add your CJ **company ID (cid)** and a
   **Personal Access Token** (`developers.cj.com` &rarr; Personal Access Tokens).
   `CJ_PERSONAL_ACCESS_TOKEN` in `.env` is preferred for production. Note: the
   product feed only returns products for advertisers that publish a feed. The
   Booking.com APAC programme currently has no CJ product feed, so the catalog
   search can be empty while link wrapping and the link builder work normally.

What gets tracked automatically:

- `hotel_booking_url` (hotel field) and `booking_link` (activity field) are
  wrapped in the CJ click URL when the host is Booking.com, with a per-content
  sub-ID (`tophuket-hotel-{slug}`, `tophuket-activity-{slug}`).
- Booking.com hotel and search links automatically get default stay dates
  (check-in 30 days ahead, 7-night stay, Phuket time) unless the URL already
  contains its own dates, so live availability and prices load immediately.
- Hotels whose booking/website URL is not Booking.com fall back to a tracked
  Booking.com search for the hotel name and area (only while wrapping is
  enabled); their own website stays linked separately.
- The hotels overview page gets a tracked "Search stays on Booking.com" link.
- Tracked links are rendered with `rel="sponsored nofollow noopener"` and a
  short affiliate disclosure. Links to other providers are left untouched.

Admin tools on `/admin/affiliate`:

- **Link builder** — wrap any Booking.com URL or build a pre-filled
  `searchresults.html` link (dates, guests, rooms, currency) with a sub-ID.
- **CJ travel product search** — queries the CJ GraphQL Product Feed API
  (`travelExperienceProducts`, `https://ads.api.cj.com/query`) for hotels and
  activities in Thailand and returns each product with a ready tracked
  `linkCode.clickUrl`.
- Each hotel/activity edit screen also shows the live affiliate link to copy.

Key code: `app/Support/Affiliate.php` (link builder), `app/Services/Affiliate/CjClient.php`
(GraphQL client), `app/Http/Controllers/Admin/AffiliateController.php`.

## Google AdSense

AdSense ads are controlled from **Admin &rarr; Site settings** (`/admin/settings`,
section **AdSense**) and stored in `site_settings` under `adsense.*` (env
fallbacks in `config/adsense.php`). Nothing is rendered on the site until a
valid publisher ID is saved, so the code can ship before the account is
approved.

1. In AdSense copy your **publisher ID** (`ca-pub-…`, under Account &rarr;
   Settings &rarr; Account information) and paste it into **Publisher ID**.
2. Create responsive units under **Ads &rarr; By ad unit &rarr; Display ads**
   (one per placement) and paste each numeric **slot ID**:
   - **In-article** — inserted automatically between paragraphs of the content
     body (first after 3 paragraphs, then every 6, up to 2 per article).
   - **End of article** — below the content body on posts, hotels, restaurants,
     activities, clubs, beaches and default pages.
   - **Sidebar** — sticky sidebar card on content pages and overview hubs.
   - **In-feed** — between listing cards on the homepage, overview hubs and
     archives.
   - **Footer banner** — above the site footer on every page.
3. Leave a slot empty to disable that placement, or untick **Enable AdSense
   ads** to hide every unit without deleting the IDs.
4. `/ads.txt` is generated from the publisher ID (`google.com, pub-…, DIRECT,
   f08c47fec0942fa0`). Make sure AdSense shows the site as verified.
5. In AdSense enable a **consent message** (Privacy &amp; messaging) so EEA/UK
   visitors give consent before ads load.

Ad units are requested lazily as they approach the viewport (IntersectionObserver
in `resources/js/ads.js`), slots Google reports as unfilled are hidden, and
every unit is labelled "Advertisement".

Key code: `app/Support/Ads.php` (settings, slots, in-article injection),
`resources/views/components/ad.blade.php` (`<x-ad placement="…" />`),
`app/Http/Controllers/AdsenseController.php` (`/ads.txt`).

## Advertising (paid placements, banners & Stripe)

The public advertising section lives at `/advertise/` with a landing page and a
product page per placement (`/advertise/promoted-hotels/`,
`/advertise/promoted-restaurants/`, `/advertise/promoted-activities/`,
`/advertise/promoted-posts/`, `/advertise/backlinks/`, `/advertise/banner-ads/`).
Prices are in USD and are stored in `ad_products` / `ad_product_variants`, seeded
from `config/advertise.php` and editable in **Admin -> Advertise -> Products &
pricing** (`/admin/advertise/products`) together with the auto-activation switch.
A **site-wide discount** (30% by default, stored in `site_settings` as
`advertise.discount_percent`) is applied to every product and banner placement;
change it to any percentage from 0 to 100 in the same admin screen. Volume
discounts for longer campaigns stack on top of the site-wide discount and the
sale price is shown with the original struck through on the public `/advertise/`
pages and at Stripe checkout. The advertise section is linked from the footer,
the header top bar, the contact form, content sidebars and the homepage.

Payments use Stripe Checkout (no extra Composer package needed):

1. Copy your keys from https://dashboard.stripe.com/apikeys and add them to
   `.env`: `STRIPE_SECRET` (required for Checkout — `sk_test_...` or
   `sk_live_...`), `STRIPE_KEY` (`pk_test_...` / `pk_live_...`) and
   `STRIPE_WEBHOOK_SECRET` (step 2). Run `php artisan config:clear` after editing.
   While the keys are empty the order form still creates pending orders as
   requests so nothing is lost. The status of both keys is shown in
   **Admin -> Advertise -> Products & pricing**.
2. In Stripe → Developers → Webhooks create a webhook pointing at
   `https://your-domain/advertise/stripe/webhook` and subscribe to
   `checkout.session.completed` and `checkout.session.async_payment_succeeded`.
   Copy its signing secret to `STRIPE_WEBHOOK_SECRET`. The return URL
   (`?session_id=...`) also settles the order if the buyer comes back before the
   webhook arrives.
3. Paid banner orders go live automatically for the number of weeks purchased
   (unless auto-activation is turned off for manual review) and are served in
   the header, sidebar, in-feed and footer slots, taking priority over AdSense
   in those slots. Click and impression tracking is built in.
4. Promoted hotels, restaurants, activities and posts are fulfilled in
   **Admin -> Advertise -> Ad orders**: open the paid order, link the content
   item to promote (or create it), set the run dates and save as **Active**.
   Promoted content is pulled to the top of its hub/homepage section with a
   Sponsored badge while `starts_at`/`ends_at` are in range.
5. Keep the scheduler running (`php artisan schedule:work` locally, or cron on
   the server) so `advertise:expire` completes campaigns when their run ends.

Key code: `config/advertise.php`, `app/Support/Advertise.php`,
`app/Support/Promotions.php`, `app/Services/Advertise/AdvertiseService.php`,
`app/Services/Advertise/StripeClient.php`, `app/Http/Controllers/AdvertiseController.php`,
`app/Http/Controllers/Admin/AdOrderController.php`,
`app/Http/Controllers/Admin/AdBannerController.php`,
`app/Http/Controllers/Admin/AdProductController.php`,
`resources/views/advertise/`, `resources/views/admin/advertise/`,
`resources/views/components/banner.blade.php`.

## Push content to the live site

Content created on the dev site (for example with Cline) is pushed to the live
site from **Admin &rarr; Push to live** (`/admin/push`). Each push sends the
content body, SEO fields, custom fields, FAQs, categories/tags and the images
it uses. Pushing an existing entry updates it on the live site (matched by
content type and slug).

1. Put the same secret in `CONTENT_PUSH_TOKEN` on both sites. On the live site
   the token enables the receive endpoints (`/api/push/*`); on the dev site it
   is sent as the bearer token. Generate one with
   `php -r "echo bin2hex(random_bytes(32));"`.
2. On the dev site set `CONTENT_PUSH_URL` to the live site URL
   (e.g. `https://tophuket.com`) — or save the URL and token in
   **Admin &rarr; Push to live**. Use **Test connection** to check it.
3. Pick one or more entries on `/admin/push` and click **Push** (or **Push
   selected**). The content edit screen and the content list also have a
   **Push to live** button. The list on `/admin/push` only shows entries that
   can be pushed: **New** (not on the live site yet) or **Changed** (differs
   from the live copy). Changed entries have an accordion overview: expand
   **View what changed** to see each content form section that differs (for
   example *Restaurant details*, *Cuisine & features*, *Location*, *SEO*) with
   the new local value of every changed field. Entries that are already up to
   date are hidden, the type tabs count the pushable entries, and up-to-date
   entries are skipped server-side.
4. Images (featured image, galleries and media fields) are uploaded once; the
   live site reuses them by `file_path`. Content relations (areas, featured
   guides, hotels, ...) are matched by slug, so push the referenced content
   first — selected items are pushed in dependency order (cities first, then
   guides, locations and pages). Anything that cannot be resolved is reported
   in the push results.

The same push is available from the command line:
`php artisan content:push [--dry-run] [--type=*] [--json]`. `--dry-run` only asks the live
site which entries are missing or outdated (nothing is pushed), `--type=restaurant`
(repeatable) limits it to some content types, and `--json` prints one machine-readable
result object (`ok`, `synced`, `dry_run`, `target`, `summary`, `sections`, `items`,
`warnings`) — used by Spacestation's Content Sync plugin as its read-only check and
one-click sync.

Change detection compares a fingerprint of each entry's full payload (built
the same way on both sites) through `POST /api/push/status`, so nothing is
stored locally and edits made directly on the live site also show up as
**Changed**. The pushing site also sends per-field fingerprints, so the live
site reports which fields differ (title, body content, specific custom fields,
FAQs, terms, ...). Relation order is preserved on the live site, so a freshly
pushed entry immediately reports as up to date. The author is synced by email:
a missing author user is created on the live site and an entry without an
author clears the live author. After pushing, the dev site re-checks the live
copies and warns in the push results when something still differs, so a push
that did not stick is never reported as a plain success.

### Troubleshooting: entries stay listed after pushing

The live site must run the same push receiver code as the dev site. The
**Test connection** status and the **Push to live** page report when the live
site runs an older receiver (`sync_version` is missing from `/api/push/ping`
and `/api/push/status` does not return per-field `changes`). An older receiver
reorders multi-value relation fields by database ID, cannot create a missing
author user and cannot clear a removed author, so those entries look changed
again right after every push. Deploy the current app code to the live site and
push again; the accordion overview and the pushed entries then clear as
expected. Pushing also re-uploads an image when the live media row exists but
its file is missing from `storage/uploads`.

Pushing never deletes entries on the live site: content is created or updated
only, and the live site's own settings (`site_settings`) stay untouched. The
API is token-protected (`EnsureContentPushToken`) and mirrors the read-only
content bridge.

Key code: `app/Http/Controllers/Admin/PushController.php`,
`app/Http/Controllers/ContentPushController.php`, `app/Services/Push/*`,
`app/Support/ContentPush.php`, `config/push.php`.

## Custom Blade page views

The `contents.view` column selects a dedicated Blade view for bespoke pages:

- `pages.home` — homepage
- `pages.restaurant-guide` — area restaurant guides
- `pages.restaurants-overview`
- `pages.activities-overview`
- `pages.hotels-overview`
- `pages.beaches-overview`
- `pages.clubs-overview`
- `pages.cities-overview`
