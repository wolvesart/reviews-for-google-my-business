<?php
/**
 * Reviews for Google My Business - Widgets page: list of the widgets, or the
 * editor of one (?widget=N)
 *
 * Available variables:
 * - $has_token
 */

if (!defined('ABSPATH')) {
    exit;
}

$wgmbr_widget_id = wgmbr_get_edited_widget_id();
?>

<div class="wrap gmb-wrap">
    <?php include_once(WGMBR_PLUGIN_DIR . 'template-parts/header.php'); ?>

    <div class="gmb-container">
        <?php if (!$has_token): ?>
            <div class="gmb-notice warning gmb-widgets-notice">
                <p>
                    <strong><?php esc_html_e('You must first authenticate yourself', 'reviews-for-google-my-business'); ?></strong>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=' . WGMBR_SETTINGS_PAGE_SLUG)); ?>"><?php esc_html_e('Configuration', 'reviews-for-google-my-business'); ?></a>
                </p>
            </div>
        <?php endif; ?>

        <?php
        if ($wgmbr_widget_id) {
            require WGMBR_PLUGIN_DIR . 'template-parts/widget-editor.php';
        } else {
            require WGMBR_PLUGIN_DIR . 'template-parts/widgets-list.php';
        }
        ?>
    </div>
</div>
