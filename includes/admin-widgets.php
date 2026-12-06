<?php
/**
 * Reviews for Google My Business - Widgets page (admin)
 * List, editor, save and live preview of the saved widgets
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// HELPERS
// ============================================================================

/**
 * Translated layout names
 *
 * @return array layout => label
 */
function wgmbr_widget_layout_labels() {
    return array(
        'grid' => __('Grid', 'reviews-for-google-my-business'),
        'masonry' => __('Masonry', 'reviews-for-google-my-business'),
        'slider' => __('Slider', 'reviews-for-google-my-business'),
        'list' => __('List', 'reviews-for-google-my-business'),
        'badge' => __('Badge', 'reviews-for-google-my-business'),
    );
}

/**
 * Icon from assets/images/icons (Figma "Widgets — maquette" components)
 *
 * @param string $name File name without extension
 * @return string <img> tag, decorative
 */
function wgmbr_admin_icon($name) {
    return sprintf(
        '<img class="gmb-icon-img" src="%s" alt="" width="16" height="16">',
        esc_url(WGMBR_PLUGIN_URL . 'assets/images/icons/' . sanitize_file_name($name) . '.svg')
    );
}

/**
 * Layout thumbnail (Figma "thumb/*"), drawn in CSS
 *
 * @param string $layout
 * @return string
 */
function wgmbr_widget_thumb($layout) {
    $counts = array('grid' => 6, 'masonry' => 6, 'slider' => 3, 'list' => 3, 'badge' => 0);
    $layout = isset($counts[$layout]) ? $layout : 'grid';

    $html = '<span class="gmb-thumb gmb-thumb-' . esc_attr($layout) . '" aria-hidden="true">';

    if ($layout === 'badge') {
        $html .= '<span class="gmb-thumb-badge-card"><span class="gmb-thumb-g"></span><span class="gmb-thumb-stars"></span><span class="gmb-thumb-line"></span></span>';
    } else {
        $html .= str_repeat('<span class="gmb-thumb-block"></span>', $counts[$layout]);
    }

    if ($layout === 'slider') {
        $html .= '<span class="gmb-thumb-dots"></span>';
    }

    return $html . '</span>';
}

/**
 * Summary line of a widget card: "Masonry · 12 reviews · All categories"
 *
 * @param array $settings
 * @return string Plain text
 */
function wgmbr_widget_summary($settings) {
    $labels = wgmbr_widget_layout_labels();
    $parts = array($labels[$settings['layout']]);

    if ($settings['layout'] === 'badge') {
        $parts[] = ($settings['badge_click'] === 'google')
            ? __('opens the Google profile', 'reviews-for-google-my-business')
            : __('opens the reviews in a window', 'reviews-for-google-my-business');
    } else {
        /* translators: %d: number of reviews */
        $parts[] = sprintf(_n('%d review', '%d reviews', $settings['limit'], 'reviews-for-google-my-business'), $settings['limit']);
    }

    if (empty($settings['categories'])) {
        $parts[] = __('All categories', 'reviews-for-google-my-business');
    } else {
        $names = array();
        foreach ($settings['categories'] as $slug) {
            $term = get_term_by('slug', $slug, 'wgmbr_category');
            $names[] = $term ? $term->name : $slug;
        }
        $parts[] = implode(', ', $names);
    }

    return implode(' · ', $parts);
}

/**
 * Shortcode of a widget ([wgmbr_reviews] for the default one)
 *
 * @param int $widget_id
 * @return string
 */
function wgmbr_widget_shortcode($widget_id) {
    return ((int) $widget_id === wgmbr_get_default_widget_id())
        ? '[wgmbr_reviews]'
        : sprintf('[wgmbr_reviews id="%d"]', (int) $widget_id);
}

/**
 * URL of the Widgets page, or of a widget's editor
 *
 * @param int $widget_id
 * @return string
 */
function wgmbr_widgets_url($widget_id = 0) {
    $args = array('page' => WGMBR_WIDGETS_PAGE_SLUG);
    if ($widget_id) {
        $args['widget'] = (int) $widget_id;
    }

    return add_query_arg($args, admin_url('admin.php'));
}

/**
 * Widgets page: list of the widgets, or the editor of one (?widget=N)
 */
function wgmbr_widgets_page() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'reviews-for-google-my-business'));
    }

    // Usable connection = a refresh token that can be decrypted
    $has_token = wgmbr_get_token('wgmbr_refresh_token') !== '';

    // The badge links (Google profile, "Leave a review") are fetched by the
    // synchronization: on a site not synchronized since 1.3.0, fetch them here
    // (at most once an hour if Google does not answer)
    if ($has_token && !get_option('wgmbr_location_links') && !get_transient('wgmbr_location_links_retry')) {
        set_transient('wgmbr_location_links_retry', 1, HOUR_IN_SECONDS);
        $access_token = wgmbr_get_valid_access_token();
        if ($access_token) {
            wgmbr_maybe_refresh_location_links($access_token);
        }
    }

    require_once WGMBR_PLUGIN_DIR . 'templates/widgets-page.php';
}

/**
 * Widget being edited (?widget=N), validated
 *
 * @return int 0 when the list is displayed
 */
function wgmbr_get_edited_widget_id() {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameter, validated below
    $widget_id = isset($_GET['widget']) ? absint(wp_unslash($_GET['widget'])) : 0;

    return ($widget_id && wgmbr_get_widget_settings($widget_id) !== null) ? $widget_id : 0;
}

/**
 * Raw settings posted by the editor form (validated by wgmbr_save_widget /
 * wgmbr_sanitize_widget_settings). Unchecked checkboxes are not posted: the
 * form sends a hidden "0" before each one.
 *
 * @return array
 */
function wgmbr_get_posted_widget_settings() {
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by the calling AJAX handler
    $raw = isset($_POST['settings']) && is_array($_POST['settings']) ? wp_unslash($_POST['settings']) : array();

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by the calling AJAX handler
    if (!isset($_POST['settings']['categories'])) {
        $raw['categories'] = array();
    }

    // Validated value by value in wgmbr_sanitize_widget_settings()
    return $raw;
}

// ============================================================================
// ACTIONS
// ============================================================================

/**
 * "Create a widget": new widget with the default settings, then its editor
 */
function wgmbr_create_widget_action() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    check_admin_referer('wgmbr_create_widget');

    $count = count(wgmbr_get_widgets());
    /* translators: %d: widget number */
    $widget_id = wgmbr_save_widget(0, sprintf(__('Widget %d', 'reviews-for-google-my-business'), $count + 1), wgmbr_widget_defaults());

    if (is_wp_error($widget_id)) {
        wp_die(esc_html($widget_id->get_error_message()));
    }

    wp_safe_redirect(wgmbr_widgets_url($widget_id));
    exit;
}
add_action('admin_post_wgmbr_create_widget', 'wgmbr_create_widget_action');

/**
 * Delete a widget (never the default one, used by [wgmbr_reviews])
 */
function wgmbr_delete_widget_action() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified just below with the widget ID in the action
    $widget_id = isset($_GET['widget']) ? absint(wp_unslash($_GET['widget'])) : 0;
    check_admin_referer('wgmbr_delete_widget_' . $widget_id);

    if ($widget_id && $widget_id !== wgmbr_get_default_widget_id() && get_post_type($widget_id) === 'wgmbr_widget') {
        wp_delete_post($widget_id, true);
    }

    wp_safe_redirect(add_query_arg('status', 'widget_deleted', wgmbr_widgets_url()));
    exit;
}
add_action('admin_post_wgmbr_delete_widget', 'wgmbr_delete_widget_action');

/**
 * Save the editor form (AJAX)
 */
function wgmbr_save_widget_ajax() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')), 403);
    }

    check_ajax_referer('wgmbr_save_widget', 'nonce');

    $widget_id = isset($_POST['widget_id']) ? absint(wp_unslash($_POST['widget_id'])) : 0;
    if (!$widget_id || get_post_type($widget_id) !== 'wgmbr_widget') {
        wp_send_json_error(array('message' => esc_html__('This widget does not exist anymore.', 'reviews-for-google-my-business')), 404);
    }

    $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $result = wgmbr_save_widget($widget_id, $name, wgmbr_get_posted_widget_settings());

    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => esc_html($result->get_error_message())));
    }

    wp_send_json_success(array('message' => esc_html__('Widget saved', 'reviews-for-google-my-business')));
}
add_action('wp_ajax_wgmbr_save_widget', 'wgmbr_save_widget_ajax');

/**
 * Live preview of the editor (AJAX): the real widget markup, rendered with
 * the settings of the form (not saved yet)
 */
function wgmbr_preview_widget_ajax() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')), 403);
    }

    check_ajax_referer('wgmbr_save_widget', 'nonce');

    $settings = wgmbr_sanitize_widget_settings(wgmbr_get_posted_widget_settings());
    $settings['widget_id'] = isset($_POST['widget_id']) ? absint(wp_unslash($_POST['widget_id'])) : 0;
    $settings['category_raw'] = null;
    $settings['overrides'] = array();

    if (wgmbr_get_total_reviews_count() === 0) {
        wp_send_json_success(array(
            'html' => '<p class="gmb-preview-empty">' . esc_html__('No reviews yet: synchronize your reviews in the Configuration tab to see the preview.', 'reviews-for-google-my-business') . '</p>',
        ));
    }

    wp_send_json_success(array('html' => wgmbr_render_widget($settings, true)));
}
add_action('wp_ajax_wgmbr_preview_widget', 'wgmbr_preview_widget_ajax');

// ============================================================================
// ASSETS
// ============================================================================

/**
 * Files of the widget editor: the site files for the preview (cards, modal,
 * slider; "Show more" is not wired in the preview) and the editor script
 */
function wgmbr_enqueue_widget_editor_assets() {
    wp_enqueue_style('wgmbr-frontend-styles', WGMBR_PLUGIN_URL . 'assets/css/frontend.css', array(), wgmbr_asset_version('assets/css/frontend.css'));
    wp_enqueue_style('wgmbr-slider-styles', WGMBR_PLUGIN_URL . 'assets/css/slider.css', array('wgmbr-frontend-styles'), wgmbr_asset_version('assets/css/slider.css'));

    wp_enqueue_script('wgmbr-frontend-app', WGMBR_PLUGIN_URL . 'assets/js/app.js', array(), wgmbr_asset_version('assets/js/app.js'), true);
    wp_enqueue_script('wgmbr-frontend-slider', WGMBR_PLUGIN_URL . 'assets/js/slider.js', array('wgmbr-frontend-app'), wgmbr_asset_version('assets/js/slider.js'), true);
    wp_localize_script('wgmbr-frontend-slider', 'wgmbrSlider', wgmbr_slider_i18n());

    wp_enqueue_script('wgmbr-widget-editor', WGMBR_PLUGIN_URL . 'assets/js/widget-editor.js', array('wgmbr-frontend-slider'), wgmbr_asset_version('assets/js/widget-editor.js'), true);
    wp_localize_script('wgmbr-widget-editor', 'wgmbrEditor', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('wgmbr_save_widget'),
        'i18n' => array(
            'saving' => __('Saving…', 'reviews-for-google-my-business'),
            'saved' => __('Saved', 'reviews-for-google-my-business'),
            'notSaved' => __('Not saved', 'reviews-for-google-my-business'),
            'error' => __('The widget could not be saved. Please try again.', 'reviews-for-google-my-business'),
            'previewError' => __('The preview could not be updated.', 'reviews-for-google-my-business'),
        ),
    ));
}

/**
 * "Your current shortcodes keep working": closed for good by the user
 * (stored per user, the notice only concerns the update to 1.3.0)
 */
function wgmbr_ajax_dismiss_shortcodes_notice() {
    check_ajax_referer('wgmbr_dismiss_notice', 'nonce');

    if (!current_user_can('manage_options')) {
        wp_send_json_error(null, 403);
    }

    update_user_meta(get_current_user_id(), 'wgmbr_dismissed_shortcodes_notice', 1);
    wp_send_json_success();
}
add_action('wp_ajax_wgmbr_dismiss_shortcodes_notice', 'wgmbr_ajax_dismiss_shortcodes_notice');
