<?php

namespace App\Services\Admin;

use App\Models\Content;

/**
 * Builds the "page checklist" shown on the content edit form: which core
 * fields and type-specific details are still missing.
 *
 * Every item carries a `rule` array that is evaluated in the browser
 * (resources/js/admin.js) so the checklist updates live while editing.
 */
class ContentChecklist
{
    /**
     * @return array{items: array<int, array<string, mixed>>, passed: int, total: int, missing: int}
     */
    public function for(Content $content): array
    {
        $fields = ContentSchema::fieldsFor($content);
        $items = array_merge(
            $this->commonChecks($content),
            $this->typeChecks($content, $fields)
        );

        $passed = count(array_filter($items, static fn (array $item): bool => (bool) $item['passed']));

        return [
            'items' => $items,
            'passed' => $passed,
            'total' => count($items),
            'missing' => count($items) - $passed,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function commonChecks(Content $content): array
    {
        $faqs = $content->exists ? $content->faqs()->get() : collect();
        $hasFaq = $faqs->contains(static fn ($faq): bool => trim((string) $faq->question) !== ''
            && trim(strip_tags((string) $faq->answer)) !== '');
        $html = (string) ($content->content ?? '');
        $hasContent = trim((string) preg_replace('/\s+/u', ' ', strip_tags($html))) !== ''
            || preg_match('/<(?:img|hr|iframe)\b/i', $html) === 1;

        return [
            $this->item('title', 'Title', trim((string) $content->title) !== '', '#title', ['type' => 'text', 'field' => 'title'], 'Add a title.'),
            $this->item('slug', 'URL slug', trim((string) $content->slug) !== '' || trim((string) $content->title) !== '', '#slug', ['type' => 'slug'], 'The slug is generated from the title when left empty.'),
            $this->item('excerpt', 'Excerpt', trim((string) $content->excerpt) !== '', '#excerpt', ['type' => 'text', 'field' => 'excerpt'], 'Add a short summary for cards and search results.'),
            $this->item('content', 'Main content', $hasContent, '#content-field', ['type' => 'content'], 'Write or build the page content.'),
            $this->item('featured_image', 'Featured image', (int) ($content->featured_image_id ?? 0) > 0, '#featured-image', ['type' => 'media', 'field' => 'featured_image_id'], 'Choose a featured image.'),
            $this->item('seo_title', 'SEO title', trim((string) $content->seo_title) !== '', '#seo_title', ['type' => 'text', 'field' => 'seo_title'], 'Add an SEO title.'),
            $this->item('seo_description', 'Meta description', trim((string) $content->seo_description) !== '', '#seo_description', ['type' => 'text', 'field' => 'seo_description'], 'Add a meta description for search results.'),
            $this->item('faqs', 'FAQs', $hasFaq, '#faqs', ['type' => 'faq'], 'Add at least one question and answer.'),
            $this->item('status', 'Published', (string) $content->status === 'publish', '#status', ['type' => 'status'], 'This item is a draft and not visible on the site.'),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function typeChecks(Content $content, array $fields): array
    {
        return match ((string) $content->type) {
            'post' => [
                $this->termsCheck($content, 'category', 'Category assigned', 'Assign at least one category.'),
            ],
            'beach' => [
                $this->metaCheck($content, $fields, 'coast', 'Coast', 'Select a coast.'),
                $this->metaCheck($content, $fields, 'beach_best_for', 'Best for', 'Add what the beach is best for.'),
                $this->metaCheck($content, $fields, 'location_text', 'Location description', 'Describe where the beach is.'),
                $this->metaCheck($content, $fields, 'activities', 'Nearby activities', 'Link at least one nearby activity.'),
                $this->coordinatesCheck($content),
            ],
            'activity' => [
                $this->metaCheck($content, $fields, 'activity_type', 'Activity type', 'Add one or more activity types.'),
                $this->metaCheck($content, $fields, 'activity_price', 'Price', 'Add the price from.'),
                $this->metaCheck($content, $fields, 'activity_duration', 'Duration', 'Add the duration.'),
                $this->metaAnyCheck($content, $fields, ['booking_link', 'website_url'], 'Booking or website link', 'Add a booking or website link.'),
                $this->metaCheck($content, $fields, 'city', 'Cities & areas', 'Link the cities or areas it is in.'),
                $this->coordinatesCheck($content),
            ],
            'city' => [
                $this->metaCheck($content, $fields, 'city_overview', 'Area overview', 'Write the area overview.'),
                $this->metaCheck($content, $fields, 'city_atmosphere', 'Atmosphere', 'Describe the atmosphere.'),
                $this->metaCheck($content, $fields, 'city_best_for', 'Best for', 'Add what the area is best for.'),
                $this->metaCheck($content, $fields, 'city_airport_distance', 'Airport distance', 'Add the airport transfer time.'),
                $this->coordinatesCheck($content),
            ],
            'club' => [
                $this->metaCheck($content, $fields, 'club_opening_hours', 'Opening hours', 'Add opening hours.'),
                $this->metaCheck($content, $fields, 'club_vibe', 'Vibe', 'Add the venue vibe.'),
                $this->metaCheck($content, $fields, 'city', 'Cities & areas', 'Link the city or area it is in.'),
                $this->coordinatesCheck($content),
            ],
            'hotel' => [
                $this->metaCheck($content, $fields, 'hotel_tagline', 'Tagline', 'Add a short hotel tagline.'),
                $this->metaCheck($content, $fields, 'hotel_star_rating', 'Star rating', 'Select the star rating.'),
                $this->metaCheck($content, $fields, 'hotel_price_band', 'Price band', 'Select the price band.'),
                $this->metaCheck($content, $fields, 'hotel_amenities', 'Amenities', 'Select the hotel amenities.'),
                $this->metaCheck($content, $fields, 'hotel_why_we_like', 'Why we like it', 'Add the "Why we like it" copy.'),
                $this->metaCheck($content, $fields, 'hotel_gallery', 'Gallery images', 'Add at least one gallery image.'),
                $this->metaCheck($content, $fields, 'city', 'Cities & areas', 'Link the city or area the hotel is in.'),
                $this->metaAnyCheck($content, $fields, ['hotel_booking_url', 'hotel_website_url'], 'Booking or website link', 'Add a booking or website link.'),
                $this->coordinatesCheck($content),
            ],
            'restaurant' => [
                $this->metaCheck($content, $fields, 'address', 'Address', 'Add the restaurant address.'),
                $this->metaCheck($content, $fields, 'budget', 'Budget level', 'Select the budget level.'),
                $this->metaCheck($content, $fields, 'cuisine', 'Cuisines', 'Add one or more cuisines.'),
                $this->metaCheck($content, $fields, 'opening_hours', 'Opening hours', 'Add opening hours.'),
                $this->metaCheck($content, $fields, 'city', 'Cities & areas', 'Link the city or area it is in.'),
                $this->coordinatesCheck($content),
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<string, mixed>
     */
    private function metaCheck(Content $content, array $fields, string $name, string $label, string $hint = ''): array
    {
        return $this->item(
            'meta_'.$name,
            $label,
            $this->metaFilled($content, $fields, $name),
            $this->metaTarget($name),
            ['type' => 'meta', 'field' => $name],
            $hint
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<int, string>  $names
     * @return array<string, mixed>
     */
    private function metaAnyCheck(Content $content, array $fields, array $names, string $label, string $hint = ''): array
    {
        $passed = false;

        foreach ($names as $name) {
            if ($this->metaFilled($content, $fields, $name)) {
                $passed = true;

                break;
            }
        }

        return $this->item(
            'meta_'.implode('_or_', $names),
            $label,
            $passed,
            $this->metaTarget($names[0]),
            ['type' => 'meta-any', 'fields' => array_values($names)],
            $hint
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function coordinatesCheck(Content $content): array
    {
        return $this->item(
            'coordinates',
            'Map location (latitude & longitude)',
            $content->exists && $content->hasCoordinates(),
            $this->metaTarget('latitude'),
            ['type' => 'coords'],
            'Add latitude and longitude to show the map.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function termsCheck(Content $content, string $taxonomy, string $label, string $hint = ''): array
    {
        $passed = $content->exists
            && $content->terms()->where('terms.taxonomy', $taxonomy)->exists();

        return $this->item(
            'terms_'.$taxonomy,
            $label,
            $passed,
            '#categories-tags',
            ['type' => 'terms', 'taxonomy' => $taxonomy],
            $hint
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     */
    private function metaFilled(Content $content, array $fields, string $name): bool
    {
        if (! $content->exists || ! isset($fields[$name])) {
            return false;
        }

        $value = ContentSchema::formValue($content, $fields[$name]);

        if (is_array($value)) {
            foreach ($value as $item) {
                if (trim((string) $item) !== '') {
                    return true;
                }
            }

            return false;
        }

        return trim((string) $value) !== '';
    }

    private function metaTarget(string $name): string
    {
        return '#field-meta-'.str_replace('_', '-', $name).'-field';
    }

    /**
     * @param  array<string, mixed>  $rule
     * @return array<string, mixed>
     */
    private function item(string $key, string $label, bool $passed, string $target, array $rule, string $hint = ''): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'passed' => $passed,
            'target' => $target,
            'rule' => $rule,
            'hint' => $hint,
        ];
    }
}
