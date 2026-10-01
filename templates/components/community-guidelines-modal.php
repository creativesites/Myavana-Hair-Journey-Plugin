<?php
/**
 * Community Guidelines Modal
 *
 * Prompts members before their first participation in the Community,
 * reminding everyone of expected professional, respectful, and supportive conduct.
 *
 * @package Myavana\Next
 */

if (!defined('ABSPATH')) {
    exit;
}

$isLoggedIn = \Myavana\Next\Core\Permissions::isAuthenticated();
$currentUserId = \Myavana\Next\Core\Permissions::getCurrentUserId();
$guidelinesAccepted = $isLoggedIn ? (bool) get_user_meta($currentUserId, 'myavana_community_guidelines_accepted', true) : false;
?>
<div class="myavana-modal myavana-guidelines-modal" id="communityGuidelinesModal" role="dialog" aria-modal="true" aria-labelledby="guidelinesModalTitle" style="display:none;" data-accepted="<?php echo $guidelinesAccepted ? 'true' : 'false'; ?>">
    <div class="myavana-modal-backdrop" id="communityGuidelinesBackdrop"></div>
    <div class="myavana-modal-content myavana-guidelines-card">
        <div class="myavana-guidelines-header">
            <span class="myavana-guidelines-badge"><?php esc_html_e('Code of Conduct', 'myavana-hair-journey-next'); ?></span>
            <h2 id="guidelinesModalTitle" class="myavana-guidelines-title"><?php esc_html_e('Welcome to the MYAVANA Community', 'myavana-hair-journey-next'); ?></h2>
            <p class="myavana-guidelines-sub"><?php esc_html_e('Our community is a safe, empowering haven dedicated to hair health, growth, and science-backed support. To ensure a positive experience for everyone, please review our standards.', 'myavana-hair-journey-next'); ?></p>
        </div>

        <div class="myavana-guidelines-body">
            <ul class="myavana-guidelines-list">
                <li class="myavana-guidelines-item">
                    <div class="guideline-icon">🌸</div>
                    <div class="guideline-text">
                        <strong><?php esc_html_e('Kindness & Mutual Respect', 'myavana-hair-journey-next'); ?></strong>
                        <p><?php esc_html_e('Every hair journey is unique. We uphold a zero-tolerance policy for harassment, negative body talk, bullying, or disrespectful comments.', 'myavana-hair-journey-next'); ?></p>
                    </div>
                </li>
                <li class="myavana-guidelines-item">
                    <div class="guideline-icon">✨</div>
                    <div class="guideline-text">
                        <strong><?php esc_html_e('Authentic Sharing & Hair Science', 'myavana-hair-journey-next'); ?></strong>
                        <p><?php esc_html_e('Share honest routine updates, authentic photos, and supportive insights grounded in genuine hair care and science.', 'myavana-hair-journey-next'); ?></p>
                    </div>
                </li>
                <li class="myavana-guidelines-item">
                    <div class="guideline-icon">🛡️</div>
                    <div class="guideline-text">
                        <strong><?php esc_html_e('Privacy & Personal Safety', 'myavana-hair-journey-next'); ?></strong>
                        <p><?php esc_html_e('Never share sensitive personal contact information or images of others without their explicit permission.', 'myavana-hair-journey-next'); ?></p>
                    </div>
                </li>
                <li class="myavana-guidelines-item">
                    <div class="guideline-icon">🚫</div>
                    <div class="guideline-text">
                        <strong><?php esc_html_e('No Solicitation or Spam', 'myavana-hair-journey-next'); ?></strong>
                        <p><?php esc_html_e('Unsolicited sales pitches, affiliate promotions, and spam are strictly prohibited to keep our space focused on member empowerment.', 'myavana-hair-journey-next'); ?></p>
                    </div>
                </li>
            </ul>

            <label class="myavana-guidelines-consent">
                <input type="checkbox" id="guidelinesAcceptCheckbox" />
                <span><?php esc_html_e('I understand and agree to uphold the MYAVANA Community Guidelines.', 'myavana-hair-journey-next'); ?></span>
            </label>
        </div>

        <div class="myavana-guidelines-footer">
            <button type="button" class="myavana-btn myavana-btn-primary myavana-guidelines-submit" id="btnAcceptGuidelines" disabled>
                <?php esc_html_e('Enter Community', 'myavana-hair-journey-next'); ?>
            </button>
        </div>
    </div>
</div>
