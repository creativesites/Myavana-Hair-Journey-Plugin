<?php
/**
 * Homepage SEO meta: description, Open Graph, Twitter Card and
 * Organization / WebSite JSON-LD.
 *
 * WordPress core already prints the canonical link, so it is not repeated here.
 * Only the site front page gets this. Share pages (?mhj_share=…) already print
 * their own og/twitter tags via ShareService, so they are skipped here. If a
 * dedicated SEO plugin is active, it owns these tags and nothing is printed.
 *
 * Copy lives in one place (COPY below). Override it with the
 * `myavana_next_seo_home` filter, which receives and returns the same array.
 *
 * @package Myavana\Next\Core
 */

namespace Myavana\Next\Core;

if (!defined('ABSPATH')) {
    exit;
}

final class SeoMeta {
    /**
     * Homepage copy. Only use wording that already appears on the site.
     * Do not add user counts, ratings, awards or "AI-powered" claims.
     */
    private const COPY = [
        'title' => 'Myavana Hair Journey',
        'description' => 'Build a hair-care plan around your real goals, capture the changes you see, and learn what helps your hair thrive.',
    ];

    /** Plugin-relative paths to try, in order, for og:image. The first existing file wins. */
    private const OG_IMAGE_CANDIDATES = [
        'assets/images/mya-welcome-banner.webp',
    ];

    private const DESCRIPTION_MAX = 160;
    private const ORG_NAME = 'MYAVANA';
    private const ORG_URL = 'https://www.myavana.com';
    private const SITE_NAME = 'Myavana Hair Journey';

    /** Same query parameter ShareService::PARAM uses. Kept literal to avoid a cross-class dependency. */
    private const SHARE_PARAM = 'mhj_share';

    public static function init(): void {
        add_action('wp_head', [__CLASS__, 'render'], 1);
    }

    public static function render(): void {
        if (!is_front_page() || isset($_GET[self::SHARE_PARAM]) || self::otherSeoPluginActive()) {
            return;
        }

        $copy = self::copy();
        $title = $copy['title'];
        $description = self::clampDescription($copy['description']);
        $url = home_url('/');
        $image = self::ogImageUrl();

        echo "\n<!-- MYAVANA SEO -->\n";
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";

        echo '<meta property="og:type" content="website">' . "\n";
        echo '<meta property="og:site_name" content="' . esc_attr(self::SITE_NAME) . '">' . "\n";
        echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
        echo '<meta property="og:description" content="' . esc_attr($description) . '">' . "\n";
        echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
        if ($image !== '') {
            echo '<meta property="og:image" content="' . esc_url($image) . '">' . "\n";
        }

        echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($title) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($description) . '">' . "\n";
        if ($image !== '') {
            echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "\n";
        }

        $graph = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    'name' => self::ORG_NAME,
                    'url' => self::ORG_URL,
                ],
                [
                    '@type' => 'WebSite',
                    'name' => self::SITE_NAME,
                    'url' => $url,
                ],
            ],
        ];
        $json = wp_json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        if (is_string($json) && $json !== '') {
            echo '<script type="application/ld+json">' . $json . "</script>\n";
        }
        echo "<!-- /MYAVANA SEO -->\n";
    }

    /**
     * Homepage copy after the myavana_next_seo_home filter. Falls back to
     * COPY if a filter returns something unusable.
     *
     * @return array{title: string, description: string}
     */
    private static function copy(): array {
        $filtered = apply_filters('myavana_next_seo_home', self::COPY);
        if (!is_array($filtered)) {
            $filtered = self::COPY;
        }
        return [
            'title' => isset($filtered['title']) && is_string($filtered['title']) && trim($filtered['title']) !== ''
                ? trim(wp_strip_all_tags($filtered['title']))
                : self::COPY['title'],
            'description' => isset($filtered['description']) && is_string($filtered['description'])
                ? $filtered['description']
                : self::COPY['description'],
        ];
    }

    private static function clampDescription(string $text): string {
        $text = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags($text)) ?? '');
        if (mb_strlen($text) <= self::DESCRIPTION_MAX) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, self::DESCRIPTION_MAX - 3)) . '...';
    }

    /** Public URL of the first candidate image that exists on disk, or '' to omit the tag. */
    private static function ogImageUrl(): string {
        if (!defined('MYAVANA_NEXT_PATH') || !defined('MYAVANA_NEXT_URL')) {
            return '';
        }
        foreach (self::OG_IMAGE_CANDIDATES as $relative) {
            if (is_file(MYAVANA_NEXT_PATH . $relative)) {
                return MYAVANA_NEXT_URL . $relative;
            }
        }
        return '';
    }

    private static function otherSeoPluginActive(): bool {
        return defined('WPSEO_VERSION')
            || defined('RANK_MATH_VERSION')
            || class_exists('All_in_One_SEO_Pack');
    }
}
