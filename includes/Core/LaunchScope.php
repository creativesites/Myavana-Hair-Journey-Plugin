<?php
/**
 * What the current launch exposes. Hair data (type, porosity, regimens) is to
 * come from MYAVANA AI, so until that integration lands the app focuses on
 * the Hair Journey timeline and goals: no self-reported hair-type wizard and
 * no Routines area, and hair analysis links out to the HairAI subscription.
 *
 * @package Myavana\Next\Core
 */

namespace Myavana\Next\Core;

if (!defined('ABSPATH')) {
    exit;
}

class LaunchScope {
    public const ROUTINES_ENABLED = false;
    public const ONBOARDING_WIZARD_ENABLED = false;
    /** Members don't classify their own hair; HairID comes from MYAVANA HairAI. */
    public const SELF_REPORTED_HAIR_PROFILE = false;
    /** Points/levels card. Off until the engagement plan's gate (30+ weekly loggers). */
    public const REWARDS_ENABLED = false;

    private const MYAVANA_BASE = 'https://www.myavana.com';
    private const HAIR_AI_PATH = '/pages/consumer';

    /**
     * The restored post-signup welcome pop-up shows once, to members whose
     * signup left onboarding pending and who haven't finished or skipped it.
     */
    public static function shouldShowSignupWelcome(int $userId): bool {
        return $userId > 0
            && get_user_meta($userId, 'myavana_onboarding_status', true) === 'pending'
            && empty(get_user_meta($userId, 'myavana_onboarding_completed', true));
    }

    /**
     * Every link from this site to myavana.com goes through here so the visit
     * is attributable: utm_source=hairjourney, utm_medium=site and
     * utm_campaign=<placement>. The placement names the button, not the person:
     * never pass an email, name or any hair data.
     *
     * @param string $path      Path on myavana.com ("/pages/consumer"), or a full URL.
     * @param string $placement Where the link sits (e.g. "home_quick_action").
     */
    public static function myavanaUrl(string $path = '/', string $placement = ''): string {
        $url = preg_match('#^https?://#i', $path) ? $path : self::MYAVANA_BASE . '/' . ltrim($path, '/');
        $placement = trim(preg_replace('/[^a-z0-9_]+/', '_', strtolower($placement)) ?? '', '_');
        if ($placement === '') {
            // A missing placement is a bug at the call site; keep the link
            // working but make it visible in analytics and in dev logs.
            $placement = 'unspecified';
            if (function_exists('_doing_it_wrong')) {
                _doing_it_wrong(__METHOD__, 'Pass a placement so this link can be attributed.', '3.4.0');
            }
        }
        $utm = ['utm_source' => 'hairjourney', 'utm_medium' => 'site', 'utm_campaign' => $placement];
        // Keep any tags that are already on the URL (a configured override).
        $existing = [];
        parse_str((string) parse_url($url, PHP_URL_QUERY), $existing);
        return add_query_arg(array_diff_key($utm, $existing), $url);
    }

    /** The myavana.com store front, tagged for the placement. */
    public static function shopUrl(string $placement): string {
        return self::myavanaUrl('/', $placement);
    }

    /**
     * The HairAI subscription page, tagged for the placement. The admin
     * setting may still hold an in-app hash (e.g. "#routine") from an earlier
     * release; only a full URL overrides the default.
     */
    public static function hairAiUrl(string $placement = ''): string {
        return self::myavanaUrl(self::hairAiBaseUrl(), $placement);
    }

    /** The untagged HairAI URL, for the admin setting field. */
    public static function hairAiBaseUrl(): string {
        $configured = trim((string) get_option('myavana_next_hair_analysis_url', ''));
        return preg_match('#^https?://#i', $configured) ? $configured : self::MYAVANA_BASE . self::HAIR_AI_PATH;
    }
}
