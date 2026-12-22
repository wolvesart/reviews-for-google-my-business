<?php
/**
 * Reviews for Google My Business - Widget display
 *
 * Variables (see wgmbr_render_widget):
 * - $data['settings']   resolved widget settings
 * - $data['reviews']    parsed reviews
 * - $data['summary']    average_rating, total
 * - $data['has_more']   more reviews available ("Show more")
 * - $data['is_preview'] admin preview
 */

if (!defined('ABSPATH')) {
    exit;
}

$wgmbr_settings = $data['settings'];
$wgmbr_layout = $wgmbr_settings['layout'];
$wgmbr_summary = $data['summary'];
?>

<div class="gmb-reviews-container gmb-layout-<?php echo esc_attr($wgmbr_layout); ?>"
     style="<?php echo wgmbr_widget_style_attr($wgmbr_settings); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_widget_style_attr() ?>">

    <?php if ($wgmbr_layout === 'badge'): ?>

        <?php require WGMBR_PLUGIN_DIR . 'templates/badge.php'; ?>

    <?php else: ?>

        <?php if ($wgmbr_settings['show_summary'] && $wgmbr_summary['average_rating'] > 0): ?>
            <?php if (!empty($wgmbr_settings['summary_logo'])): ?>
                <?php // With the Google logo: same look as the badge (Figma 76:4596) ?>
                <div class="gmb-reviews-summary">
                    <div class="gmb-badge-main">
                        <span class="gmb-badge-logo" aria-hidden="true"></span>
                        <div class="gmb-badge-body">
                            <p class="gmb-badge-title"><?php esc_html_e('Google rating', 'reviews-for-google-my-business'); ?></p>
                            <span class="gmb-badge-score">
                                <span class="gmb-badge-number" aria-hidden="true"><?php echo esc_html(number_format_i18n($wgmbr_summary['average_rating'], 1)); ?></span>
                                <span class="gmb-stars" role="img" aria-label="<?php echo esc_attr(wgmbr_get_rating_label($wgmbr_summary['average_rating'])); ?>">
                                    <?php echo wp_kses_post(wgmbr_render_stars($wgmbr_summary['average_rating'])); ?>
                                </span>
                            </span>
                            <span class="gmb-badge-count">
                                <?php
                                /* translators: %d: total number of reviews */
                                echo esc_html(sprintf(__('Based on %d reviews', 'reviews-for-google-my-business'), absint($wgmbr_summary['total'])));
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php else: ?>
            <div class="gmb-reviews-summary">
                <span class="gmb-rating-number" aria-hidden="true"><?php echo esc_html(number_format_i18n($wgmbr_summary['average_rating'], 1)); ?></span>
                <div class="gmb-overall-rating">
                    <div class="gmb-stars" role="img" aria-label="<?php echo esc_attr(wgmbr_get_rating_label($wgmbr_summary['average_rating'])); ?>">
                        <?php echo wp_kses_post(wgmbr_render_stars($wgmbr_summary['average_rating'])); ?>
                    </div>
                    <span class="gmb-total-reviews">
                        <?php
                        printf(
                            /* translators: %d: total number of reviews */
                            esc_html__('Based on %d reviews', 'reviews-for-google-my-business'),
                            absint($wgmbr_summary['total'])
                        );
                        ?>
                    </span>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($wgmbr_layout === 'slider'): ?>

            <div class="gmb-reviews-swiper-wrapper">
                <div class="gmb-reviews-swiper swiper"
                     data-columns="<?php echo absint($wgmbr_settings['columns']); ?>"
                     data-columns-mobile="<?php echo absint($wgmbr_settings['columns_mobile']); ?>">
                    <div class="swiper-wrapper">
                        <?php foreach ($data['reviews'] as $wgmbr_parsed): ?>
                            <div class="swiper-slide">
                                <?php
                                $wgmbr_is_modal = false;
                                $wgmbr_parsed_item = $wgmbr_parsed;
                                include WGMBR_PLUGIN_DIR . 'templates/review-card.php';
                                ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="button" class="gmb-swiper-button-prev" aria-label="<?php esc_attr_e('Previous review', 'reviews-for-google-my-business'); ?>">
                    <span class="gmb-swiper-arrow" aria-hidden="true"></span>
                </button>
                <button type="button" class="gmb-swiper-button-next" aria-label="<?php esc_attr_e('Next review', 'reviews-for-google-my-business'); ?>">
                    <span class="gmb-swiper-arrow" aria-hidden="true"></span>
                </button>
                <div class="gmb-swiper-pagination"></div>
            </div>

        <?php else: ?>

            <div class="gmb-reviews-items-wrapper">
                <div class="gmb-reviews-items gmb-reviews-<?php echo esc_attr($wgmbr_layout); ?>"
                     data-widget="<?php echo absint($wgmbr_settings['widget_id']); ?>"
                     data-atts="<?php echo esc_attr(wp_json_encode((object) $wgmbr_settings['overrides'])); ?>"
                     data-sig="<?php echo esc_attr(wgmbr_sign_widget_overrides($wgmbr_settings['widget_id'], $wgmbr_settings['overrides'])); ?>">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built from templates/review-card.php where every value is escaped
                    echo wgmbr_render_review_items($data['reviews']);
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

        <?php endif; ?>

    <?php endif; ?>

</div>
