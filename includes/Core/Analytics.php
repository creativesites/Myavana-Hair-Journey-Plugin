<?php
/**
 * Privacy-friendly analytics (self-hosted Plausible CE).
 *
 * Cookieless: no consent banner is needed for the counting itself. Nothing
 * personal ever goes in: events carry a fixed name and at most a placement or
 * service handle (see assets/js/modules/track.js, which enforces that).
 *
 * Configure with constants in wp-config.php or the options:
 *   MYAVANA_PLAUSIBLE_HOST   / myavana_next_plausible_host    e.g. https://stats.example.com
 *   MYAVANA_PLAUSIBLE_DOMAIN / myavana_next_plausible_domain  e.g. myhairjourney.ai
 * With either missing, no script loads and the client logs that loudly in dev.
 *
 * @package Myavana\Next\Core
 */

namespace Myavana\Next\Core;

if (!defined('ABSPATH')) {
    exit;
}

final class Analytics {
    public static function init(): void {
        add_action('wp_head', [self::class, 'renderScript'], 2);
    }

    /** @return array{enabled: bool, host: string, domain: string, debug: bool} */
    public static function config(): array {
        $host = defined('MYAVANA_PLAUSIBLE_HOST') ? (string) MYAVANA_PLAUSIBLE_HOST : (string) get_option('myavana_next_plausible_host', '');
        $domain = defined('MYAVANA_PLAUSIBLE_DOMAIN') ? (string) MYAVANA_PLAUSIBLE_DOMAIN : (string) get_option('myavana_next_plausible_domain', '');
        $host = untrailingslashit(esc_url_raw(trim($host)));
        $domain = trim($domain);
        return [
            'enabled' => $host !== '' && $domain !== '',
            'host' => $host,
            'domain' => $domain,
            'debug' => defined('WP_DEBUG') && WP_DEBUG,
        ];
    }

    /** Only what the browser needs: whether tracking is on, and whether to shout when it isn't. */
    public static function clientConfig(): array {
        $c = self::config();
        return ['enabled' => $c['enabled'], 'debug' => $c['debug']];
    }

    public static function renderScript(): void {
        $c = self::config();
        if (!$c['enabled'] || is_admin() || current_user_can('manage_options') && !apply_filters('myavana_next_track_admins', false)) {
            return;
        }
        // The hash variant records the SPA's #today / #community views as pageviews.
        printf(
            "<script defer data-domain=\"%s\" src=\"%s\"></script>\n<script>window.plausible=window.plausible||function(){(window.plausible.q=window.plausible.q||[]).push(arguments)}</script>\n",
            esc_attr($c['domain']),
            esc_url($c['host'] . '/js/script.hash.js')
        );
    }
}
