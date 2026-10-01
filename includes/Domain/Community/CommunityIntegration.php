<?php
/**
 * Community integration helpers, ported from the original Hair Journey
 * plugin (includes/community-integration.php). SocialFeatures and
 * CommunitySharingHandlers call these statically; without the original
 * plugin active the class was missing, so creating a post, liking,
 * commenting and sharing an entry all ended in a fatal error.
 *
 * Only the methods this plugin calls are kept.
 *
 * @package Myavana\Next
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('Myavana_Community_Integration')) {
    class Myavana_Community_Integration {

        private static $tableExists = [];

        private static function tableExists(string $suffix): bool {
            global $wpdb;
            if (!isset(self::$tableExists[$suffix])) {
                $table = $wpdb->prefix . $suffix;
                self::$tableExists[$suffix] = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
            }
            return self::$tableExists[$suffix];
        }

        public static function is_entry_shareable($entry_id) {
            global $wpdb;
            $entry = get_post($entry_id);
            if (!$entry || $entry->post_type !== 'hair_journey_entry') {
                return false;
            }
            $already_shared = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}myavana_shared_entries WHERE entry_id = %d",
                $entry_id
            ));
            return !$already_shared;
        }

        public static function share_entry($entry_id, $privacy = 'public') {
            global $wpdb;
            $user_id = get_current_user_id();
            $entry = get_post($entry_id);

            if (!$entry || $entry->post_type !== 'hair_journey_entry') {
                return new WP_Error('not_found', __('Entry not found.', 'myavana-hair-journey-next'));
            }
            if ((int) $entry->post_author !== (int) $user_id) {
                return new WP_Error('unauthorized', __('You can only share your own entries.', 'myavana-hair-journey-next'));
            }

            $image_url = '';
            $thumbnail_id = get_post_thumbnail_id($entry_id);
            if ($thumbnail_id) {
                $image_url = (string) wp_get_attachment_url($thumbnail_id);
            }
            if ($image_url === '') {
                // Current app entries store photo URLs; older ones a gallery of attachment IDs.
                $photos = get_post_meta($entry_id, 'entry_photos', true);
                if (is_array($photos) && !empty($photos[0])) {
                    $image_url = (string) $photos[0];
                } else {
                    $gallery = get_post_meta($entry_id, '_entry_gallery', true);
                    if (is_array($gallery) && !empty($gallery[0])) {
                        $image_url = (string) wp_get_attachment_url($gallery[0]);
                    }
                }
            }

            // A video entry shares its first clip; the poster is the picture.
            $video_url = '';
            $videos = get_post_meta($entry_id, 'entry_videos', true);
            if (is_array($videos) && !empty($videos[0]['url'])) {
                $video_url = (string) $videos[0]['url'];
                if ($image_url === '' && !empty($videos[0]['poster'])) {
                    $image_url = (string) $videos[0]['poster'];
                }
            }

            // The story alone: ratings and moods are private journal data.
            $content = wp_specialchars_decode((string) $entry->post_content, ENT_QUOTES);

            $inserted = $wpdb->insert(
                $wpdb->prefix . 'myavana_community_posts',
                [
                    'user_id' => $user_id,
                    'title' => sanitize_text_field($entry->post_title),
                    'content' => sanitize_textarea_field($content),
                    'image_url' => esc_url_raw($image_url),
                    'video_url' => esc_url_raw($video_url),
                    'post_type' => $video_url !== '' ? 'video' : 'progress',
                    'privacy_level' => in_array($privacy, ['public', 'followers', 'private'], true) ? $privacy : 'public',
                    'source_entry_id' => $entry_id,
                    'created_at' => current_time('mysql'),
                ],
                ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s']
            );
            if (!$inserted) {
                return new WP_Error('db_error', __('Could not create the community post.', 'myavana-hair-journey-next'));
            }
            $new_post_id = (int) $wpdb->insert_id;

            $wpdb->insert(
                $wpdb->prefix . 'myavana_shared_entries',
                [
                    'entry_id' => $entry_id,
                    'community_post_id' => $new_post_id,
                    'user_id' => $user_id,
                    'shared_at' => current_time('mysql'),
                ],
                ['%d', '%d', '%d', '%s']
            );

            self::award_community_points($user_id, 'share_entry');
            return $new_post_id;
        }

        public static function extract_hashtags($content) {
            if (empty($content)) {
                return '';
            }
            preg_match_all('/#(\w+)/', (string) $content, $matches);
            return empty($matches[0]) ? '' : implode(',', array_unique($matches[0]));
        }

        public static function award_community_points($user_id, $action) {
            $point_values = [
                'share_entry' => 15,
                'first_like' => 5,
                'first_comment' => 10,
                'complete_challenge' => 100,
                'help_someone' => 3,
                'weekly_top_contributor' => 200,
                'create_post' => 10,
            ];
            $points = $point_values[$action] ?? 0;

            if ($points > 0 && function_exists('myavana_award_points')) {
                myavana_award_points(
                    $user_id,
                    $points,
                    'Community action: ' . $action,
                    'community_action',
                    0,
                    'community_action:' . $action . ':' . $user_id . ':' . gmdate('YmdHis')
                );
            }
            if ($points > 0) {
                self::check_badge_eligibility((int) $user_id);
            }
            return $points;
        }

        private static function check_badge_eligibility(int $user_id): void {
            global $wpdb;
            if (!self::tableExists('myavana_badges') || !self::tableExists('myavana_user_badges')) {
                return;
            }
            $posts_count = (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}myavana_community_posts WHERE user_id = %d",
                $user_id
            ));
            if ($posts_count >= 1) {
                self::award_badge($user_id, 'community_starter');
            }
            if ($posts_count >= 50) {
                self::award_badge($user_id, 'community_champion');
            }
        }

        private static function award_badge(int $user_id, string $badge_key) {
            global $wpdb;
            $badge = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}myavana_badges WHERE badge_key = %s",
                $badge_key
            ));
            if (!$badge) {
                return false;
            }
            $has_badge = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}myavana_user_badges WHERE user_id = %d AND badge_id = %d",
                $user_id,
                $badge->id
            ));
            if ($has_badge) {
                return false;
            }
            $result = $wpdb->insert(
                $wpdb->prefix . 'myavana_user_badges',
                ['user_id' => $user_id, 'badge_id' => $badge->id, 'earned_at' => current_time('mysql'), 'notified' => 0],
                ['%d', '%d', '%s', '%d']
            );
            if ($result) {
                self::create_notification($user_id, 'badge_earned', [
                    'badge_name' => $badge->name,
                    'badge_description' => $badge->description,
                ]);
            }
            return $result;
        }

        public static function create_notification($user_id, $type, $data = []) {
            global $wpdb;
            if (!self::tableExists('myavana_notifications')) {
                return false;
            }
            $templates = [
                'new_like' => ['title' => 'New Like', 'message' => '{user} liked your post'],
                'new_comment' => ['title' => 'New Comment', 'message' => '{user} commented on your post'],
                'new_follower' => ['title' => 'New Follower', 'message' => '{user} started following you'],
                'badge_earned' => ['title' => 'Badge Earned!', 'message' => 'You earned the {badge_name} badge!'],
                'challenge_milestone' => ['title' => 'Challenge Progress', 'message' => 'You reached {milestone}% in {challenge_name}'],
                'new_post' => ['title' => 'New Post', 'message' => '{user} shared a new post'],
            ];
            if (!isset($templates[$type])) {
                return false;
            }
            $message = $templates[$type]['message'];
            foreach ($data as $key => $value) {
                if (is_scalar($value)) {
                    $message = str_replace('{' . $key . '}', (string) $value, $message);
                }
            }
            $inserted = $wpdb->insert(
                $wpdb->prefix . 'myavana_notifications',
                [
                    'user_id' => $user_id,
                    'type' => $type,
                    'title' => $templates[$type]['title'],
                    'message' => $message,
                    'action_url' => $data['action_url'] ?? '',
                    'related_user_id' => $data['related_user_id'] ?? null,
                    'related_post_id' => $data['related_post_id'] ?? null,
                    'is_read' => 0,
                    'created_at' => current_time('mysql'),
                ],
                ['%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%s']
            );

            // Send email notification for comments if notifications are enabled
            if ($type === 'new_comment' && $inserted) {
                self::send_comment_email_notification($user_id, $data);
            }

            return $inserted;
        }

        public static function send_comment_email_notification($user_id, $data = []) {
            if (get_user_meta($user_id, 'myavana_community_notifications', true) === '0') {
                return false;
            }

            $user = get_userdata($user_id);
            if (!$user || !is_email($user->user_email)) {
                return false;
            }

            $recipient_name = \Myavana\Next\Core\MemberName::displayFor($user_id) ?: ($user->display_name ?: 'there');
            $commenter_name = !empty($data['user']) ? sanitize_text_field($data['user']) : __('A member', 'myavana-hair-journey-next');

            global $wpdb;
            $post_title = '';
            if (!empty($data['related_post_id'])) {
                $post = $wpdb->get_row($wpdb->prepare(
                    "SELECT title, content FROM {$wpdb->prefix}myavana_community_posts WHERE id = %d",
                    $data['related_post_id']
                ));
                if ($post) {
                    $post_title = !empty($post->title) ? $post->title : wp_trim_words($post->content, 8, '...');
                }
            }

            $comment_snippet = !empty($data['comment_content']) ? wp_strip_all_tags((string) $data['comment_content']) : '';
            if (mb_strlen($comment_snippet) > 200) {
                $comment_snippet = mb_substr($comment_snippet, 0, 197) . '...';
            }

            $subject = sprintf(__('%s commented on your MYAVANA post', 'myavana-hair-journey-next'), $commenter_name);
            $app_url = home_url('/#community');
            $logo = defined('MYAVANA_NEXT_URL') ? MYAVANA_NEXT_URL . 'assets/images/myavana-primary-logo.png' : '';

            ob_start();
            ?>
<!doctype html>
<html>
<body style="margin:0;padding:0;background:#fdf8f5;font-family:Archivo,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fdf8f5;padding:32px 16px;color:#222323;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:24px;overflow:hidden;border:1px solid #eadfd8;box-shadow:0 4px 20px rgba(0,0,0,0.04);">
<?php if ($logo) : ?>
<tr><td style="padding:28px 28px 8px;text-align:center;"><img src="<?php echo esc_url($logo); ?>" alt="MYAVANA" width="120" style="display:inline-block;border:0;"></td></tr>
<?php endif; ?>
<tr><td style="padding:24px 28px 12px;">
<p style="margin:0 0 6px;font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:#9b5a49;font-weight:700;"><?php esc_html_e('Community Activity', 'myavana-hair-journey-next'); ?></p>
<h1 style="margin:0 0 14px;font-size:20px;line-height:1.3;color:#222323;"><?php echo esc_html(sprintf(__('Hi %s,', 'myavana-hair-journey-next'), $recipient_name)); ?></h1>
<p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4d4747;">
    <strong><?php echo esc_html($commenter_name); ?></strong> <?php esc_html_e('left a comment on your post', 'myavana-hair-journey-next'); ?><?php echo $post_title ? ' &ldquo;' . esc_html($post_title) . '&rdquo;' : ''; ?>:
</p>
<?php if ($comment_snippet) : ?>
<div style="margin:0 0 20px;padding:14px 18px;background:#faf6f2;border-left:3px solid #ff7043;border-radius:8px;font-size:14px;line-height:1.6;color:#333;font-style:italic;">
    &ldquo;<?php echo esc_html($comment_snippet); ?>&rdquo;
</div>
<?php endif; ?>
</td></tr>
<tr><td style="padding:8px 28px 28px;text-align:left;">
<a href="<?php echo esc_url($app_url); ?>" style="display:inline-block;padding:13px 26px;border-radius:999px;background:#222323;color:#ffffff;text-decoration:none;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;"><?php esc_html_e('View in Community', 'myavana-hair-journey-next'); ?></a>
</td></tr>
</table>
<p style="max-width:520px;margin:16px auto 0;font-size:12px;line-height:1.5;color:#8a807d;text-align:center;">
<?php esc_html_e('You received this because community notifications are enabled in your profile.', 'myavana-hair-journey-next'); ?>
</p>
</td></tr>
</table>
</body>
</html>
            <?php
            $html = (string) ob_get_clean();

            return wp_mail(
                $user->user_email,
                $subject,
                $html,
                ['Content-Type: text/html; charset=UTF-8']
            );
        }
    }
}
