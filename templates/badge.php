<?php
/**
 * Reviews for Google My Business - Badge layout
 *
 * The global rating; on click, the reviews open in the modal (app.js clones
 * the <template> below) or the Google Business Profile opens. The template
 * holds the first batch only (WGMBR_BADGE_BATCH): "Show more" loads the rest.
 *
 * Variables: $data, $wgmbr_settings, $wgmbr_summary (see reviews-display.php)
 */

if (!defined('ABSPATH')) {
    exit;
}

$wgmbr_links = wgmbr_get_location_links();
$wgmbr_rating = (float) $wgmbr_summary['average_rating'];
$wgmbr_total = absint($wgmbr_summary['total']);
$wgmbr_rating_text = number_format_i18n($wgmbr_rating, 1);

$wgmbr_opens_google = wgmbr_badge_opens_google($wgmbr_settings);
$wgmbr_tag = $wgmbr_opens_google ? 'a' : 'button';
?>

<div class="gmb-badge-wrapper">
    <<?php echo $wgmbr_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'a' or 'button' ?>
        class="gmb-badge"
        <?php if ($wgmbr_opens_google): ?>
            href="<?php echo esc_url($wgmbr_links['maps']); ?>" target="_blank" rel="noopener"
        <?php else: ?>
            type="button" aria-haspopup="dialog" data-gmb-badge
            data-modal-label="<?php esc_attr_e('Google reviews', 'reviews-for-google-my-business'); ?>"
        <?php endif; ?>>

        <span class="gmb-badge-main">
            <?php if ($wgmbr_settings['badge_logo']): ?>
                <span class="gmb-badge-logo" aria-hidden="true"></span>
            <?php endif; ?>

            <span class="gmb-badge-body">
                <span class="gmb-badge-title"><?php esc_html_e('Google rating', 'reviews-for-google-my-business'); ?></span>
                <span class="gmb-badge-score">
                    <span class="gmb-badge-number" aria-hidden="true"><?php echo esc_html($wgmbr_rating_text); ?></span>
                    <span class="gmb-stars" role="img" aria-label="<?php echo esc_attr(wgmbr_get_rating_label($wgmbr_rating)); ?>">
                        <?php echo wp_kses_post(wgmbr_render_stars($wgmbr_rating)); ?>
                    </span>
                </span>
                <span class="gmb-badge-count">
                    <?php
                    /* translators: %d: total number of reviews */
                    echo esc_html(sprintf(__('Based on %d reviews', 'reviews-for-google-my-business'), $wgmbr_total));
                    ?>
                </span>
            </span>
        </span>

        <span class="gmb-badge-cta">
            <?php if ($wgmbr_opens_google): ?>
                <?php esc_html_e('See on Google', 'reviews-for-google-my-business'); ?>
                <span class="gmb-sr-only"><?php esc_html_e('(opens in a new tab)', 'reviews-for-google-my-business'); ?></span>
            <?php else: ?>
                <?php esc_html_e('See the reviews', 'reviews-for-google-my-business'); ?>
            <?php endif; ?>
        </span>
    </<?php echo $wgmbr_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'a' or 'button' ?>>

    <?php if (!$wgmbr_opens_google): ?>
        <template class="gmb-badge-template">
            <div class="gmb-badge-modal">
                <div class="gmb-badge-modal-header">
                    <div class="gmb-badge-main">
                        <?php if ($wgmbr_settings['badge_logo']): ?>
                            <span class="gmb-badge-logo" aria-hidden="true"></span>
                        <?php endif; ?>
                        <div class="gmb-badge-body">
                            <p class="gmb-badge-title"><?php esc_html_e('Google rating', 'reviews-for-google-my-business'); ?></p>
                            <span class="gmb-badge-score">
                                <span class="gmb-badge-number" aria-hidden="true"><?php echo esc_html($wgmbr_rating_text); ?></span>
                                <span class="gmb-stars" role="img" aria-label="<?php echo esc_attr(wgmbr_get_rating_label($wgmbr_rating)); ?>">
                                    <?php echo wp_kses_post(wgmbr_render_stars($wgmbr_rating)); ?>
                                </span>
                                <span class="gmb-badge-count">
                                    <?php
                                    /* translators: %d: total number of reviews */
                                    echo esc_html(sprintf(_n('%d review', '%d reviews', $wgmbr_total, 'reviews-for-google-my-business'), $wgmbr_total));
                                    ?>
                                </span>
                            </span>
                        </div>
                    </div>

                    <?php if ($wgmbr_settings['badge_review_button'] && $wgmbr_links['review'] !== ''): ?>
                        <a class="gmb-badge-review-link" href="<?php echo esc_url($wgmbr_links['review']); ?>" target="_blank" rel="noopener">
                            <?php esc_html_e('Leave a review', 'reviews-for-google-my-business'); ?>
                            <span class="gmb-sr-only"><?php esc_html_e('(opens in a new tab)', 'reviews-for-google-my-business'); ?></span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="gmb-badge-modal-list"
                     data-widget="<?php echo absint($wgmbr_settings['widget_id']); ?>"
                     data-atts="<?php echo esc_attr(wp_json_encode((object) $wgmbr_settings['overrides'])); ?>"
                     data-sig="<?php echo esc_attr(wgmbr_sign_widget_overrides($wgmbr_settings['widget_id'], $wgmbr_settings['overrides'])); ?>">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built from templates/review-card.php where every value is escaped
                    echo wgmbr_render_review_items($data['reviews'], true);
                    ?>
                </div>

                <?php if (!empty($data['has_more'])): ?>
                    <div class="gmb-show-more-wrapper">
                        <button type="button" class="gmb-show-more-btn">
                            <?php esc_html_e('Show more', 'reviews-for-google-my-business'); ?>
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </template>
    <?php endif; ?>
</div>
