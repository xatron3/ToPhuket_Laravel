<?php

namespace App\Support;

/**
 * Small HTML helpers for plain-text fields and stored content.
 */
class Html
{
    /**
     * Wrap plain text in paragraphs without touching block-level markup.
     */
    public static function paragraphs(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        // Content that already contains block markup: only balance stray newlines.
        if (preg_match('/<(p|div|h[1-6]|table|ul|ol|section|figure|article|blockquote)[\s>]/i', $text)) {
            return self::cleanupNewlines($text);
        }

        $paragraphs = preg_split('/\n\s*\n/', $text);

        $out = '';

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if (preg_match('/^<(ul|ol|li|blockquote|table|h[1-6]|figure|div|section|iframe|pre)/i', $paragraph)) {
                $out .= $paragraph."\n";
            } else {
                $out .= '<p>'.str_replace("\n", "<br />\n", $paragraph).'</p>'."\n";
            }
        }

        return trim($out);
    }

    private static function cleanupNewlines(string $html): string
    {
        // Strip empty paragraphs around block elements.
        $html = preg_replace('/<p>\s*<\/p>/i', '', $html);
        $html = preg_replace('/<p>\s*(<(?:div|section|table|ul|ol|h[1-6]|figure)[\s>])/i', '$1', $html);
        $html = preg_replace('/(<\/(?:div|section|table|ul|ol|h[1-6]|figure)>)\s*<\/p>/i', '$1', $html);

        return trim((string) $html);
    }

    /**
     * Strip tags / entities to build plain-text excerpts.
     */
    public static function plainText(?string $html, int $limit = 160): string
    {
        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));

        if ($limit > 0 && mb_strlen($text) > $limit) {
            $text = rtrim(mb_substr($text, 0, $limit)).'…';
        }

        return $text;
    }

    /**
     * Convert a URL on this site to a relative path and leave external URLs
     * untouched. Returns '#' when no URL is available.
     */
    public static function relativeUrl(?string $url): string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return '';
        }

        $url = (string) preg_replace('#https?://(?:www\.)?tophuket\.com(?=[/"\'\#\?]|$)#i', '', $url);
        $url = (string) preg_replace('#https?://[a-z0-9\-\.]*hostingersite\.com(?=[/"\'\#\?]|$)#i', '', $url);

        return $url !== '' ? $url : '#';
    }
}
