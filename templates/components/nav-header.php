<?php
/**
 * Desktop Top Bar & Mobile Header
 *
 * @package Myavana\Next
 */

if (!defined('ABSPATH')) {
    exit;
}

$currentUser = wp_get_current_user();
$is_logged_in = is_user_logged_in();
$avatarUrl = '';
$displayName = \Myavana\Next\Core\MemberName::displayFor($currentUser);
$currentUserId = get_current_user_id();
if ($is_logged_in) {
    $custom_avatar = get_user_meta($currentUserId, 'myavana_custom_avatar_url', true);
    $avatarUrl =!empty($custom_avatar) ? $custom_avatar : get_avatar_url($currentUserId, ['size' => 64]);
}
?>
<header class="myavana-next-header">
    <div class="myavana-next-container">
        <div class="myavana-next-header-inner">
            <!-- Brand Logo (Sleek, properly sized) -->
            <a href="#home" class="myavana-next-brand myavana-next-nav-link" data-tab="home" aria-label="MYAVANA Home">
                <img src="<?php echo esc_url(MYAVANA_NEXT_URL . 'assets/images/myavana-primary-logo.png'); ?>" alt="MYAVANA" class="myavana-next-logo" />
            </a>

            <!-- Public navigation shows the product's full shape; member tools are
                 guarded with a clear sign-in route instead of disappearing. -->
            <nav class="myavana-next-nav-desktop" aria-label="Primary Navigation">
                <a href="#home" class="myavana-next-nav-link" data-tab="home">
                    <?php esc_html_e('Home', 'myavana-hair-journey-next'); ?>
                </a>
                <?php if (is_user_logged_in()) : ?>
                <a href="#today" class="myavana-next-nav-link active" data-tab="today">
                    <?php esc_html_e('Today', 'myavana-hair-journey-next'); ?>
                </a>
                <a href="#journey" class="myavana-next-nav-link" data-tab="journey">
                    <?php esc_html_e('My Timeline', 'myavana-hair-journey-next'); ?>
                </a>
                <?php if (\Myavana\Next\Core\LaunchScope::ROUTINES_ENABLED) : ?>
                <a href="#routine" class="myavana-next-nav-link" data-tab="routine" data-routine-panel="routine">
                    <?php esc_html_e('Routines', 'myavana-hair-journey-next'); ?>
                </a>
                <?php endif; ?>
                <a href="#routine" class="myavana-next-nav-link" data-tab="routine" data-routine-panel="goals">
                    <?php esc_html_e('Goals', 'myavana-hair-journey-next'); ?>
                </a>
                <a href="#community" class="myavana-next-nav-link" data-tab="community">
                    <?php esc_html_e('Community', 'myavana-hair-journey-next'); ?>
                </a>
                <a href="#profile" class="myavana-next-nav-link" data-tab="profile">
                    <?php esc_html_e('Profile', 'myavana-hair-journey-next'); ?>
                </a>
                <?php else : ?>
                <a href="#community" class="myavana-next-nav-link" data-tab="community">
                    <?php esc_html_e('Community', 'myavana-hair-journey-next'); ?>
                </a>
                <a href="#auth" class="myavana-next-nav-link myavana-next-nav-locked" data-open-auth="signup" data-guard-label="Your daily care plan">
                    <?php esc_html_e('Today', 'myavana-hair-journey-next'); ?><span aria-hidden="true">⌁</span>
                </a>
                <a href="#auth" class="myavana-next-nav-link myavana-next-nav-locked" data-open-auth="signup" data-guard-label="Your private progress timeline">
                    <?php esc_html_e('My Timeline', 'myavana-hair-journey-next'); ?><span aria-hidden="true">⌁</span>
                </a>
<?php if (\Myavana\Next\Core\LaunchScope::ROUTINES_ENABLED) : ?>
                <a href="#auth" class="myavana-next-nav-link myavana-next-nav-locked" data-open-auth="signup" data-guard-label="Your personalized routines and goals">
                    <?php esc_html_e('Routines', 'myavana-hair-journey-next'); ?><span aria-hidden="true">⌁</span>
                </a>
                <?php else : ?>
                <a href="#auth" class="myavana-next-nav-link myavana-next-nav-locked" data-open-auth="signup" data-guard-label="Your hair goals">
                    <?php esc_html_e('Goals', 'myavana-hair-journey-next'); ?><span aria-hidden="true">⌁</span>
                </a>
                <?php endif; ?>
                <?php endif; ?>
                <a href="<?php echo esc_url(\Myavana\Next\Core\LaunchScope::shopUrl('shop_header')); ?>" class="myavana-next-nav-link myavana-next-nav-external" target="_blank" rel="noopener" data-shop-placement="shop_header">
                    <?php esc_html_e('Shop', 'myavana-hair-journey-next'); ?><span aria-hidden="true"> ↗</span>
                </a>
            </nav>

            <!-- Header Utilities -->
            <div class="myavana-next-header-actions">
                <!-- Chat Support Trigger (Launches Mya AI) -->
                <button type="button" class="myavana-next-concierge-btn btn-open-mya" data-action="open-mya-chat" aria-label="<?php esc_attr_e('Open Hair Care Chat with Mya', 'myavana-hair-journey-next'); ?>">
                    <span class="myavana-next-concierge-badge"></span>
                    <span><?php esc_html_e('Chat with Mya', 'myavana-hair-journey-next'); ?></span>
                </button>

                <?php if (is_user_logged_in()) : ?>
                    <!-- Quick Check-in Button (Desktop) — only meaningful once there's a journey to add to. -->
                    <button type="button" class="myavana-btn myavana-btn-dark myavana-btn-sm btn-open-smart-entry" id="desktop-quick-entry-btn">
                        <span>+</span> <?php esc_html_e('New entry', 'myavana-hair-journey-next'); ?>
                    </button>
                <?php endif; ?>

                <?php if (is_user_logged_in()) : ?>
                    <div class="myavana-next-account-menu">
                        <button type="button" class="myavana-next-avatar-btn" id="myavana-account-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="myavana-account-dropdown" title="<?php echo esc_attr($displayName); ?>">
                            <img src="<?php echo esc_url($avatarUrl); ?>" alt="<?php echo esc_attr($displayName); ?>" class="myavana-next-avatar-img"<?php echo \Myavana\Next\Core\MemberName::avatarFallbackAttr($displayName); // phpcs:ignore ?> />
                            <span class="myavana-next-avatar-name"><?php echo esc_html($displayName); ?></span>
                        </button>

                        <div class="myavana-account-dropdown" id="myavana-account-dropdown" role="menu" hidden>
                            <div class="myavana-account-dropdown-header">
                                <img src="<?php echo esc_url($avatarUrl); ?>" alt="<?php echo esc_attr($displayName); ?>" class="myavana-account-dropdown-avatar"<?php echo \Myavana\Next\Core\MemberName::avatarFallbackAttr($displayName); // phpcs:ignore ?> />
                                <div class="myavana-account-dropdown-identity">
                                    <strong><?php echo esc_html($displayName); ?></strong>
                                    <span><?php echo esc_html($currentUser->user_email); ?></span>
                                </div>
                            </div>
                            <a href="#profile" class="myavana-account-dropdown-item" data-tab="profile" role="menuitem">
                                <?php esc_html_e('View Profile', 'myavana-hair-journey-next'); ?>
                            </a>
                            <a href="<?php echo esc_url(\Myavana\Next\Core\LaunchScope::shopUrl('shop_account_menu')); ?>" class="myavana-account-dropdown-item" role="menuitem" target="_blank" rel="noopener" data-shop-placement="shop_account_menu">
                                <?php esc_html_e('Shop', 'myavana-hair-journey-next'); ?> <span aria-hidden="true">↗</span>
                            </a>
                            <a href="<?php echo esc_url(wp_logout_url(home_url('/'))); ?>" class="myavana-account-dropdown-item myavana-account-dropdown-item-danger" role="menuitem">
                                <?php esc_html_e('Log Out', 'myavana-hair-journey-next'); ?>
                            </a>
                        </div>
                    </div>
                <?php else : ?>
                    <a href="#auth" data-open-auth="signup" class="myavana-btn myavana-btn-primary myavana-btn-sm myavana-next-get-started">
                        <?php esc_html_e('Get started', 'myavana-hair-journey-next'); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>
