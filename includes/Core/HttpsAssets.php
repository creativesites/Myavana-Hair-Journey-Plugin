<?php
/**
 * HTTPS Asset Rewriting
 *
 * Upgrades plaintext http:// Google Fonts requests that other enqueued
 * assets (theme, WPBakery) emit, so the page never loads fonts over HTTP.
 *
 * @package Myavana\Next\Core
 */

namespace Myavana\Next\Core;

if (!defined('ABSPATH')) {
    exit;
}

final class HttpsAssets {
    /**
     * Register the style and script source filters.
     */
    public static function init(): void {
        add_filter('style_loader_src', [self::class, 'secure'], 10, 2);
        add_filter('script_loader_src', [self::class, 'secure'], 10, 2);
        // The theme prints some font <link> tags itself, bypassing the filters above.
        add_action('template_redirect', [self::class, 'startBuffer'], 1);
    }

    public static function startBuffer(): void {
        if (is_admin() || is_feed() || (function_exists('wp_doing_ajax') && wp_doing_ajax()) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        ob_start([self::class, 'secureHtml']);
    }

    /** Upgrade plaintext Google Fonts hosts anywhere in the rendered page. */
    public static function secureHtml($html) {
        if (!is_string($html) || stripos($html, 'http://fonts.g') === false) {
            return $html;
        }
        return preg_replace('~http://(fonts\.googleapis\.com|fonts\.gstatic\.com)(?=[/?#\'"]|$)~i', 'https://$1', $html) ?? $html;
    }

    /**
     * Rewrite plaintext Google Fonts hosts (googleapis, gstatic) to https.
     * Every other URL is returned unchanged.
     */
    public static function secure($src, $handle = '') {
        if (!is_string($src)) {
            return $src;
        }

        $secured = preg_replace(
            '~^http://(fonts\.googleapis\.com|fonts\.gstatic\.com)(?=[/?#]|$)~i',
            'https://$1',
            $src
        );

        return $secured === null ? $src : $secured;
    }
}
