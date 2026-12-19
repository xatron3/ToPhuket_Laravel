---
name: tophuket-design
description: Use when creating, redesigning or reviewing any ToPhuket page, Blade view, card, overview hub or UI component. Covers the Tailwind-only rules, brand palette and typography sampled from tophuket.com, container/layout rules, component patterns, overview-page requirements, accessibility and validation.
---

# ToPhuket Design System

## Ground rules

1. **Tailwind utilities only in Blade.** No bespoke CSS classes for layout or visual styling. Reuse the Blade components in `resources/views/components/` (`x-container`, `x-section-heading`, `x-stat`).
2. **One content width.** Wrap every page region (header, footer, hubs, single pages) in `<x-container>`. It is `mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8`, matching the header.
3. **Mobile first.** Check 375, 768, 1024 and 1440 px. No horizontal scroll.
4. **The only CSS allowed** is in `resources/css/app.css` under `@layer components`, used for rich HTML stored in the database (`.entry-content`, embedded legacy cards, FAQs, TOC, maps). Style those with `@apply`.
5. Never add new hex colours to Blade. Use the theme tokens below or stock Tailwind colours (`slate`, `emerald`, `amber`, `sky`).

## Brand palette (sampled from tophuket.com)

| Token | Hex | Use |
|---|---|---|
| `brand-50` | `#eef8fb` | Light section background (`bg-brand-50/60`), chips |
| `brand-200` | `#b3dfea` | Outline button borders on light |
| `brand-600` | `#0b7285` | Primary brand teal, links, icons, focus |
| `brand-700` | `#0a5c6c` | Gradient midpoint |
| `brand-800` | `#04384a` | Hero gradient, dark band |
| `brand-900` | `#083344` | Heroes, top bar, dark headings |
| `accent` | `#ec8b02` | Primary CTA, eyebrow on light, hover accents |
| `accent-dark` | `#d97706` | CTA hover |
| `sun` / `sand` | `#f6b800` / `#ffd166` | Highlights on dark backgrounds |
| `shadow-card` / `shadow-lift` | — | Resting card / hover + hero |

Body copy uses Tailwind `slate-600`/`slate-700`; headings use `brand-900`.

## Typography

- **Body:** `font-sans` (Roboto), base `17px` / `leading-relaxed`.
- **Headings:** `font-display` (Roboto Slab) — h1 `text-3xl sm:text-4xl lg:text-5xl font-bold`, section h2 `text-2xl sm:text-3xl font-bold`, card h3 `font-card text-lg font-semibold`.
- **UI labels/eyebrows:** `font-ui` (Montserrat) `text-[11px]`/`text-xs font-semibold uppercase tracking-wider`; eyebrow colour `text-accent` on light, `text-sand` on dark.
- **Card titles/buttons:** `font-card` (Poppins).
- **Script accent:** `font-script` only for the home hero eyebrow and 404 (“Discover”, “Oops”).
- One `h1` per page and keep heading order meaningful. Rich text inside `.entry-content` is already styled.

## Layout & spacing

- **Hero:** dark teal gradient (`bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700`) with one or two blurred `bg-sun/20` / `bg-cyan-400/15` circles, breadcrumbs in `tone="dark"`, eyebrow, h1, intro, stats. Add the page featured image as a background with a dark overlay when available.
- **Sections:** `py-14 sm:py-16`; alternate white and `bg-brand-50/60`.
- **Single content page:** hero → `<x-container class="py-10 lg:py-12">` → `grid gap-10 lg:grid-cols-[minmax(0,1fr)_340px]` → main `min-w-0 space-y-10` + `aside` with `lg:sticky lg:top-36 lg:self-start`.
- **Radii:** cards `rounded-2xl`, inputs `rounded-xl`, buttons/chips `rounded-full`.
- **Motion:** `transition duration-200`; cards lift `hover:-translate-y-1 hover:shadow-lift`; images `group-hover:scale-105`.
- **Hero image LCP:** `fetchpriority="high"`; everything below the fold `loading="lazy"`.

## Component patterns

- **Buttons:** accent (`bg-accent text-white hover:bg-accent-dark`), outline (`border-2 border-brand-600 text-brand-700 hover:bg-brand-600 hover:text-white`), white-on-dark (`bg-white text-brand-800 hover:bg-sand`). Always pill-shaped, `font-card text-sm font-medium`.
- **Cards:** `group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift`; whole card is one link; image wrapper `aspect-[16/10] overflow-hidden bg-brand-50`.
- **Topic cards:** use the dedicated partials — `partials.cards.hotel` (stars, price band, setting, best-for, nearest beach), `restaurant` (฿ level, type, city, veg/halal, address), `activity` (price, duration, family, rainy day, pickup, bookable), `beach`, `blog`, `chip`.
- **Chips/badges:** `rounded-full bg-brand-50 px-2.5 py-1 font-ui text-[11px] font-medium text-brand-700`; overlays use `bg-white/95` or `bg-brand-900/85 text-white backdrop-blur`.
- **Filter forms:** GET form with `data-auto-submit`, labelled inputs/selects, submit pill, reset link, “Showing X of Y” count, friendly empty state.
- **Sidebar card:** `rounded-2xl border border-slate-200 bg-white p-6 shadow-card`, definition list rows `grid grid-cols-[105px_1fr] gap-3 py-2.5` divided by `divide-y divide-slate-100`.

## Overview hub checklist

Each hub must feel specific to its topic, not generic:

1. Topic hero with eyebrow, title, intro and 3–4 stats computed from real data (counts, areas, budget, dietary, family, beachfront, bookable…).
2. Area cards/chips with real counts linking to the filter anchor.
3. Server-side filters (`q`, area, topic-specific facets) handled in `ContentController` data methods — no queries in Blade.
4. Featured/editor picks shown only when no filter is active.
5. Topic-specific card partials.
6. Two-column rich editorial sections from page meta (about + tips) inside cards.
7. Guides grid, SEO closing + FAQ with an aside CTA card.

## CMS content rules

- Stored HTML renders inside `.entry-content`; style rich elements in `resources/css/app.css` using `@apply`.
- Keep the legacy embedded markup rules (`loop-grid`, `card-*`, `btn*`, `badge*`, `faq-item`, `toc`, `content-map`, `content-image`) — seeded pages embed them.
- The TOC builder uses `[data-toc]` + `.toc-list`; mark the main article wrapper with `data-entry-body`.
- Wrap meta text fields with `\App\Support\Html::paragraphs()` before outputting.

## Accessibility & quality

- Semantic landmarks (`header`, `nav`, `main`, `article`, `aside`, `footer`), labelled forms, `aria-label` on icon-only links, `aria-hidden="true"` on decorative icons.
- Visible focus states (`focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15` inputs; hover/focus colour changes on links).
- Descriptive `alt` text; decorative hero backgrounds may use `alt=""`.
- Don’t rely on colour alone for status — pair with text.

## Workflow & validation

1. Check existing tokens/components and reuse them; extend controller/model helpers instead of querying in views.
2. Write Tailwind classes directly on Blade elements.
3. Validate before finishing:
   - `npm run build`
   - `php artisan view:cache`
   - `php artisan test`
   - Spot-check `/`, `/hotels-phuket/`, `/restaurants-phuket/`, `/activities/`, a hotel/restaurant/city/post page and `/search`.

