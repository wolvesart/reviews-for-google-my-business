<?php
/**
 * Widgets page: list of the saved widgets (Figma "1 · Widgets — liste")
 */

if (!defined('ABSPATH')) {
    exit;
}

$wgmbr_widgets = wgmbr_get_widgets();
$wgmbr_default_id = wgmbr_get_default_widget_id();
?>

<div class="section row">
    <div class="card-list gmb-widgets">
        <div class="gmb-widgets-head">
            <div>
                <h2><?php esc_html_e('Widgets', 'reviews-for-google-my-business'); ?></h2>
                <p><?php esc_html_e('A widget groups the content, the layout and the style. Paste its shortcode in any page.', 'reviews-for-google-my-business'); ?></p>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('wgmbr_create_widget'); ?>
                <input type="hidden" name="action" value="wgmbr_create_widget">
                <button type="submit" class="button button-primary">
                    <?php echo wgmbr_admin_icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                    <?php esc_html_e('Create a widget', 'reviews-for-google-my-business'); ?>
                </button>
            </form>
        </div>

        <?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only status flag ?>
        <?php if (isset($_GET['status']) && $_GET['status'] === 'widget_deleted'): ?>
            <div class="gmb-notice success" role="status" data-gmb-autohide>
                <p><?php esc_html_e('Widget deleted', 'reviews-for-google-my-business'); ?></p>
            </div>
        <?php endif; ?>

        <ul class="gmb-widget-list">
            <?php foreach ($wgmbr_widgets as $wgmbr_widget):
                $wgmbr_settings = wgmbr_get_widget_settings($wgmbr_widget->ID);
                $wgmbr_shortcode = wgmbr_widget_shortcode($wgmbr_widget->ID);
                $wgmbr_name = $wgmbr_widget->post_title !== '' ? $wgmbr_widget->post_title : __('(no name)', 'reviews-for-google-my-business');
                $wgmbr_is_default = ($wgmbr_widget->ID === $wgmbr_default_id);
                ?>
                <li class="gmb-widget-card">
                    <span class="gmb-thumb-wrap"><?php echo wgmbr_widget_thumb($wgmbr_settings['layout']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup, layout escaped ?></span>

                    <div class="gmb-widget-info">
                        <h3>
                            <a href="<?php echo esc_url(wgmbr_widgets_url($wgmbr_widget->ID)); ?>"><?php echo esc_html($wgmbr_name); ?></a>
                            <?php if ($wgmbr_is_default): ?>
                                <span class="gmb-widget-default"><?php esc_html_e('Default', 'reviews-for-google-my-business'); ?></span>
                            <?php endif; ?>
                        </h3>
                        <p><?php echo esc_html(wgmbr_widget_summary($wgmbr_settings)); ?></p>
                    </div>

                    <div class="gmb-widget-tools">
                    <div class="gmb-widget-shortcode">
                        <code><?php echo esc_html($wgmbr_shortcode); ?></code>
                        <button type="button" class="button button-primary" data-gmb-copy-text="<?php echo esc_attr($wgmbr_shortcode); ?>">
                            <span class="gmb-btn-icon is-copy" aria-hidden="true"></span>
                            <span class="gmb-btn-label"><?php esc_html_e('Copy', 'reviews-for-google-my-business'); ?></span>
                            <span class="screen-reader-text">
                                <?php
                                /* translators: %s: widget name */
                                echo esc_html(sprintf(__('the shortcode of %s', 'reviews-for-google-my-business'), $wgmbr_name));
                                ?>
                            </span>
                        </button>
                        <span class="gmb-copy-status screen-reader-text" role="status"></span>
                    </div>

                    <div class="gmb-widget-actions">
                        <a class="gmb-icon-btn" href="<?php echo esc_url(wgmbr_widgets_url($wgmbr_widget->ID)); ?>">
                            <?php echo wgmbr_admin_icon('pencil'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                            <span class="screen-reader-text">
                                <?php
                                /* translators: %s: widget name */
                                echo esc_html(sprintf(__('Edit %s', 'reviews-for-google-my-business'), $wgmbr_name));
                                ?>
                            </span>
                        </a>
                        <?php if (!$wgmbr_is_default): ?>
                            <a class="gmb-icon-btn"
                               data-gmb-confirm="<?php esc_attr_e('Delete this widget? The pages that use its shortcode will no longer display it.', 'reviews-for-google-my-business'); ?>"
                               href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=wgmbr_delete_widget&widget=' . $wgmbr_widget->ID), 'wgmbr_delete_widget_' . $wgmbr_widget->ID)); ?>">
                                <?php echo wgmbr_admin_icon('trash'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                                <span class="screen-reader-text">
                                    <?php
                                    /* translators: %s: widget name */
                                    echo esc_html(sprintf(__('Delete %s', 'reviews-for-google-my-business'), $wgmbr_name));
                                    ?>
                                </span>
                            </a>
                        <?php endif; ?>
                    </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (!get_user_meta(get_current_user_id(), 'wgmbr_dismissed_shortcodes_notice', true)): ?>
            <div class="gmb-notice info is-dismissible">
                <strong><?php esc_html_e('Your current shortcodes keep working', 'reviews-for-google-my-business'); ?></strong>
                <p><?php esc_html_e('[wgmbr_reviews] without id displays the default widget, which takes over your current settings.', 'reviews-for-google-my-business'); ?></p>
                <button type="button" class="gmb-notice-close" data-gmb-dismiss-notice="<?php echo esc_attr(wp_create_nonce('wgmbr_dismiss_notice')); ?>">
                    <?php echo wgmbr_admin_icon('x'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                    <span class="screen-reader-text"><?php esc_html_e('Dismiss this notice', 'reviews-for-google-my-business'); ?></span>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php require WGMBR_PLUGIN_DIR . 'template-parts/notice-utilisation.php'; ?>
</div>
