<?php
/**
 * Lists the quiz page and public community posts that have media in the
 * WordPress sitemap * (wp-sitemap.xml). Private journey entries are never listed.
 *
 * @package Myavana\Next\Application
 */

namespace Myavana\Next\Application;

if (!defined('ABSPATH')) {
    exit;
}

class ShareSitemapProvider extends \WP_Sitemaps_Provider {
    public function __construct() {
        $this->name = 'myavanashare';
        $this->object_type = 'myavanashare';
    }

    private function where(): string {
        return "privacy_level = 'public' AND ((image_url IS NOT NULL AND image_url <> '') OR (video_url IS NOT NULL AND video_url <> ''))";
    }

    public function get_url_list($page_num, $object_subtype = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'myavana_community_posts';
        $per = wp_sitemaps_get_max_urls($this->object_type);
        $offset = max(0, ((int) $page_num - 1) * $per);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, created_at FROM {$table} WHERE " . $this->where() . " ORDER BY id ASC LIMIT %d OFFSET %d",
            $per,
            $offset
        ), ARRAY_A);
        $urls = [];
        if ((int) $page_num === 1 && HairQuizService::enabled()) {
            $urls[] = ['loc' => HairQuizService::url()]; // the quiz is a public landing page
        }
        foreach ((array) $rows as $row) {
            $entry = ['loc' => ShareService::url('p' . (int) $row['id'])];
            $ts = strtotime((string) $row['created_at']);
            if ($ts) {
                $entry['lastmod'] = gmdate('c', $ts);
            }
            $urls[] = $entry;
        }
        return $urls;
    }

    public function get_max_num_pages($object_subtype = '') {
        global $wpdb;
        $table = $wpdb->prefix . 'myavana_community_posts';
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table} WHERE " . $this->where());
        return max(1, (int) ceil($count / wp_sitemaps_get_max_urls($this->object_type)));
    }
}
