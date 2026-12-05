<?php
/**
 * Reviews for Google My Business - Interface Admin
 */

if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// MENU ADMIN
// ============================================================================

/**
 * Store and retrieve the real admin page hook suffixes.
 *
 * WordPress builds the hook suffix of a submenu page from the *sanitized title*
 * of the parent menu, which is translated. Hardcoding the hooks therefore breaks
 * asset loading on translated (non-English) sites. We capture the actual return
 * values of add_menu_page()/add_submenu_page() instead.
 *
 * @param array|null $hooks Optional. Hooks to store.
 * @return array Stored hook suffixes.
 */
function wgmbr_admin_page_hooks($hooks = null)
{
    static $stored = array();

    if (is_array($hooks)) {
        $stored = $hooks;
    }

    return $stored;
}

function wgmbr_add_admin_menu()
{

    $manage_hook = add_menu_page(
        esc_html__('Google Reviews', 'reviews-for-google-my-business'),
        esc_html__('Google Reviews', 'reviews-for-google-my-business'),
        'manage_options',
        'wgmbr-manage-reviews',
        'wgmbr_manage_reviews_page',
        'dashicons-star-filled',
        30
    );

    $categories_hook = add_submenu_page(
        'wgmbr-manage-reviews',
        esc_html__('Categories', 'reviews-for-google-my-business'),
        esc_html__('Categories', 'reviews-for-google-my-business'),
        'manage_options',
        'wgmbr-categories',
        'wgmbr_categories_page'
    );

    $settings_hook = add_submenu_page(
        'wgmbr-manage-reviews',
        esc_html__('Configuration', 'reviews-for-google-my-business'),
        esc_html__('Configuration', 'reviews-for-google-my-business'),
        'manage_options',
        'wgmbr-settings',
        'wgmbr_settings_page'
    );

    wgmbr_admin_page_hooks(array(
        'manage'     => $manage_hook,
        'categories' => $categories_hook,
        'settings'   => $settings_hook,
    ));
}

add_action('admin_menu', 'wgmbr_add_admin_menu');


// Save styles and admin scripts
function wgmbr_enqueue_admin_assets($hook)
{
    $hooks = wgmbr_admin_page_hooks();
    $manage_hook     = isset($hooks['manage']) ? $hooks['manage'] : '';
    $settings_hook   = isset($hooks['settings']) ? $hooks['settings'] : '';
    $categories_hook = isset($hooks['categories']) ? $hooks['categories'] : '';

    if (!in_array($hook, array($manage_hook, $settings_hook, $categories_hook), true)) {
        return;
    }

    wp_enqueue_style(
        'wgmbr-admin-styles',
        WGMBR_PLUGIN_URL . 'assets/css/admin.css',
        array(),
        wgmbr_asset_version('assets/css/admin.css')
    );

    // ESCAPE LATE: Properly escape URL for CSS output
    $pattern_url = esc_url(WGMBR_PLUGIN_URL . 'assets/images/gmb-pattern.png');
    $custom_css = '.gmb-header { background-image: url("' . $pattern_url . '") !important; }';
    wp_add_inline_style('wgmbr-admin-styles', $custom_css);

    // Frontend card styles for the live preview on the Customization tab
    if ($hook === $settings_hook) {
        wp_enqueue_style(
            'wgmbr-frontend-styles',
            WGMBR_PLUGIN_URL . 'assets/css/frontend.css',
            array(),
            wgmbr_asset_version('assets/css/frontend.css')
        );
    }

    wp_enqueue_script(
        'wgmbr-admin-scripts',
        WGMBR_PLUGIN_URL . 'assets/js/admin.js',
        array(),
        wgmbr_asset_version('assets/js/admin.js'),
        true
    );

    wp_localize_script('wgmbr-admin-scripts', 'wgmbrAdmin', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'settingsUrl' => admin_url('admin.php?page=wgmbr-settings'),
        'nonce' => wp_create_nonce('wgmbr_admin_actions'),
        'i18n' => array(
            'loading' => esc_html__('Loading...', 'reviews-for-google-my-business'),
            'errorFetchingLocations' => esc_html__('Error fetching locations:', 'reviews-for-google-my-business'),
            'unknownError' => esc_html__('Unknown error', 'reviews-for-google-my-business'),
            'networkError' => esc_html__('Network error:', 'reviews-for-google-my-business'),
            'resetting' => esc_html__('Resetting...', 'reviews-for-google-my-business'),
            'resetSuccess' => esc_html__('Reset successful!', 'reviews-for-google-my-business'),
            'errorResettingReviews' => esc_html__('Error resetting reviews', 'reviews-for-google-my-business'),
            'connectionSuccessful' => esc_html__('Connection successful!', 'reviews-for-google-my-business'),
            'reviewsFetched' => esc_html__('reviews fetched.', 'reviews-for-google-my-business'),
            'error' => esc_html__('Error:', 'reviews-for-google-my-business'),
            'confirmReset' => esc_html__('Are you sure you want to reset customization to default values?', 'reviews-for-google-my-business'),
            'errorResetting' => esc_html__('Error resetting customization:', 'reviews-for-google-my-business'),
            'copied' => esc_html__('Copied!', 'reviews-for-google-my-business'),
            'copyFailed' => esc_html__('Copy failed: select the text and press Ctrl+C (Cmd+C on Mac).', 'reviews-for-google-my-business'),
            'checking' => esc_html__('Checking with Google...', 'reviews-for-google-my-business'),
            'technicalDetails' => esc_html__('Technical details (Google response)', 'reviews-for-google-my-business'),
        )
    ));

    // Script for testimonials and categories management
    if (in_array($hook, array($manage_hook, $categories_hook), true)) {
        wp_enqueue_script(
            'wgmbr-manage-reviews-scripts',
            WGMBR_PLUGIN_URL . 'assets/js/manage-reviews.js',
            array(),
            wgmbr_asset_version('assets/js/manage-reviews.js'),
            true
        );

        wp_localize_script('wgmbr-manage-reviews-scripts', 'wgmbrManage', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wgmbr_categories'),
            'syncNonce' => wp_create_nonce('wgmbr_admin_actions'),
            'saveReviewNonce' => wp_create_nonce('wgmbr_save_review_job'),
            'i18n' => array(
                'enterCategoryName' => esc_html__('Please enter a category name', 'reviews-for-google-my-business'),
                'creating' => esc_html__('Creating...', 'reviews-for-google-my-business'),
                'error' => esc_html__('Error:', 'reviews-for-google-my-business'),
                'unknownError' => esc_html__('Unknown error', 'reviews-for-google-my-business'),
                'networkError' => esc_html__('Network error:', 'reviews-for-google-my-business'),
                'createCategory' => esc_html__('Create category', 'reviews-for-google-my-business'),
                'confirmDeleteCategory' => esc_html__('Are you sure you want to delete this category? It will be removed from all reviews that use it.', 'reviews-for-google-my-business'),
                'deleting' => esc_html__('Deleting...', 'reviews-for-google-my-business'),
                'delete' => esc_html__('Delete', 'reviews-for-google-my-business'),
                'syncing' => esc_html__('Syncing...', 'reviews-for-google-my-business'),
                'syncComplete' => esc_html__('✓ Synchronization complete', 'reviews-for-google-my-business'),
                'errorSyncing' => esc_html__('Error syncing reviews', 'reviews-for-google-my-business'),
                'updated' => esc_html__('Updated', 'reviews-for-google-my-business'),
            )
        ));
    }
}

add_action('admin_enqueue_scripts', 'wgmbr_enqueue_admin_assets');

// ============================================================================
// CONFIGURATION PAGE
// ============================================================================

function wgmbr_settings_page()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'reviews-for-google-my-business'));
    }

    // Usable connection = a refresh token that can be decrypted
    $has_token = wgmbr_get_token('wgmbr_refresh_token') !== '';
    $available_locations = get_option('wgmbr_available_locations', array());
    $current_account_id = get_option('wgmbr_account_id');
    $current_location_id = get_option('wgmbr_location_id');
    $has_credentials = wgmbr_get_client_id() && wgmbr_has_client_secret();

    require_once WGMBR_PLUGIN_DIR . 'templates/admin-page.php';
}

function wgmbr_manage_reviews_page()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'reviews-for-google-my-business'));
    }

    $posts_per_page = WGMBR_ADMIN_REVIEWS_PER_PAGE;

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination parameter, nonce not required
    $paged = isset($_GET['paged']) ? absint($_GET['paged']) : 1;

    $result = wgmbr_get_all_reviews_with_query(array(
        'posts_per_page' => $posts_per_page,
        'paged' => $paged,
    ));

    $reviews = $result['reviews'];
    $query = $result['query'];

    $categories = get_terms(array(
        'taxonomy' => 'wgmbr_category',
        'hide_empty' => false,
    ));

    $data = array(
        'error' => false,
        'reviews' => $reviews,
        'total' => $query->found_posts,
        'query' => $query,
        'paged' => $paged,
        'posts_per_page' => $posts_per_page,
    );

    if (empty($reviews)) {
        $has_token = get_option('wgmbr_access_token');
        if (!$has_token) {
            $data['error'] = true;
            $data['message'] = esc_html__('API not authenticated. Please configure OAuth from the Configuration page.', 'reviews-for-google-my-business');
        }
    }

    require_once WGMBR_PLUGIN_DIR . 'templates/manage-reviews-page.php';
}

// Categories page
function wgmbr_categories_page()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'reviews-for-google-my-business'));
    }

    require_once WGMBR_PLUGIN_DIR . 'templates/categories-page.php';
}

// ============================================================================
// ACTIONS AJAX
// ============================================================================

// Refresh locations
function wgmbr_refresh_locations_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_admin_actions')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    wgmbr_auto_fetch_accounts_and_locations();
    wp_send_json_success();
}

add_action('wp_ajax_wgmbr_refresh_locations', 'wgmbr_refresh_locations_ajax');


// Reset: Clear cache and delete all review CPTs
function wgmbr_clear_cache_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_admin_actions')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    delete_transient('wgmbr_avg_rating_cache');
    delete_option('wgmbr_last_sync');

    // Delete all review CPTs
    $args = array(
        'post_type' => 'wgmbr_review',
        'posts_per_page' => -1,
        'post_status' => 'any',
        'fields' => 'ids'
    );

    $review_ids = get_posts($args);

    foreach ($review_ids as $review_id) {
        wp_delete_post($review_id, true); // true = force delete (skip trash)
    }

    wp_send_json_success(array(
        'message' => sprintf(
            /* translators: %d: number of reviews deleted */
            esc_html__('%d reviews deleted', 'reviews-for-google-my-business'),
            count($review_ids)
        ),
        'deleted_count' => count($review_ids)
    ));
}

add_action('wp_ajax_wgmbr_clear_cache', 'wgmbr_clear_cache_ajax');


// Test connection
function wgmbr_test_connection_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_admin_actions')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    $data = wgmbr_run_sync('manual');

    if (!empty($data['error'])) {
        $error_data = array(
            'message' => $data['message']
        );

        if (isset($data['api_response'])) {
            $error_data['response'] = $data['api_response'];
        }

        // Refreshed checklist: the error usually tells which setup step is missing
        $error_data['checklist'] = wgmbr_get_setup_checklist_html();
        $error_data['doc'] = wgmbr_get_doc_steps_status_html();

        wp_send_json_error($error_data);
    } else {
        wp_send_json_success(array(
            'count' => $data['reviews_count'],
            'checklist' => wgmbr_get_setup_checklist_html(),
            'doc' => wgmbr_get_doc_steps_status_html(),
        ));
    }
}

add_action('wp_ajax_wgmbr_test_connection', 'wgmbr_test_connection_ajax');

// ============================================================================
// ACTIONS POST
// ============================================================================


// Save credentials
function wgmbr_save_credentials()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    // Verify HTTPS for security (allow localhost without HTTPS)
    $is_localhost = (
        isset($_SERVER['REMOTE_ADDR']) &&
        in_array(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])), array('127.0.0.1', '::1'), true)
    ) || (
        isset($_SERVER['HTTP_HOST']) &&
        (strpos(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])), 'localhost') !== false || strpos(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])), '127.0.0.1') !== false)
    );

    if (!is_ssl() && !$is_localhost && !(defined('WP_DEBUG') && WP_DEBUG)) {
        wp_die(
            esc_html__('HTTPS is required to save API credentials. Please enable SSL/TLS on your site.', 'reviews-for-google-my-business'),
            esc_html__('Security Error', 'reviews-for-google-my-business'),
            array('response' => 403)
        );
    }

    check_admin_referer('wgmbr_save_credentials', 'wgmbr_credentials_nonce');

    if (!isset($_POST['wgmbr_client_id']) || !isset($_POST['wgmbr_client_secret']) || !isset($_POST['wgmbr_redirect_uri'])) {
        wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=error'));
        exit;
    }

    $client_id = sanitize_text_field(wp_unslash($_POST['wgmbr_client_id']));
    $client_secret = sanitize_text_field(wp_unslash($_POST['wgmbr_client_secret']));
    $redirect_uri = esc_url_raw(wp_unslash($_POST['wgmbr_redirect_uri']));

    update_option('wgmbr_client_id', $client_id);

    // Only update secret if a new one is provided
    if (!empty($client_secret)) {
        // Encrypt the client secret before storing
        $encrypted_secret = wgmbr_encrypt($client_secret);
        update_option('wgmbr_client_secret', $encrypted_secret);
    }

    update_option('wgmbr_redirect_uri', $redirect_uri);

    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=credentials_saved'));
    exit;
}

add_action('admin_post_wgmbr_save_credentials', 'wgmbr_save_credentials');


// Save location
function wgmbr_save_location()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    check_admin_referer('wgmbr_save_location', 'wgmbr_location_nonce');

    if (!isset($_POST['wgmbr_location']) || empty($_POST['wgmbr_location'])) {
        wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=error'));
        exit;
    }

    // SANITIZE: Remove slashes and sanitize the location data
    $location_data = sanitize_text_field(wp_unslash($_POST['wgmbr_location']));

    // VALIDATE: Parse the location data (format: account_id|location_id)
    $parts = explode('|', $location_data);

    if (count($parts) !== 2) {
        wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=error'));
        exit;
    }

    // SANITIZE: Sanitize each part separately for extra safety
    $account_id = sanitize_text_field($parts[0]);
    $location_id = sanitize_text_field($parts[1]);

    // VALIDATE: Ensure neither is empty
    if (empty($account_id) || empty($location_id)) {
        wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=error'));
        exit;
    }

    update_option('wgmbr_account_id', $account_id);
    update_option('wgmbr_location_id', $location_id);

    delete_transient('wgmbr_avg_rating_cache');

    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=location_saved'));
    exit;
}

add_action('admin_post_wgmbr_save_location', 'wgmbr_save_location');


// Revoke OAuth access
function wgmbr_revoke_access()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    check_admin_referer('wgmbr_revoke_action');

    // Revoke the grant at Google too, not only locally
    wgmbr_revoke_token_at_google();

    delete_option('wgmbr_access_token');
    delete_option('wgmbr_refresh_token');
    delete_option('wgmbr_token_expires');
    delete_transient('wgmbr_avg_rating_cache');

    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=revoked'));
    exit;
}

add_action('admin_post_wgmbr_revoke', 'wgmbr_revoke_access');

/**
 * Process customization options save (helper function)
 * Used by both POST and AJAX handlers to avoid code duplication
 *
 * Note: Nonce verification is performed by the calling functions:
 * - wgmbr_save_customization() uses check_admin_referer()
 * - wgmbr_save_customization_ajax() uses check_ajax_referer()
 *
 * Security: Implements "Sanitize Early, Escape Late, Always Validate" principle
 */
function wgmbr_process_customization_save()
{
    // Define color options with their keys
    $color_options = array(
        'wgmbr_color_card_bg',
        'wgmbr_color_star',
        'wgmbr_color_text_primary',
        'wgmbr_color_accent',
        'wgmbr_color_text_resume',
        'wgmbr_color_show_more',
    );

    // Process color options
    foreach ($color_options as $key) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
        if (isset($_POST[$key])) {
            // Step 1: SANITIZE - Unslash and sanitize as text field
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
            $sanitized_value = sanitize_text_field(wp_unslash($_POST[$key]));

            // Step 2: VALIDATE - Ensure it's a valid hex color
            $validated_color = sanitize_hex_color($sanitized_value);

            // Step 3: VALIDATE - Only save if it's a valid hex color
            if ($validated_color !== null) {
                update_option($key, $validated_color);
            }
        }
    }

    // Process layout option
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
    if (isset($_POST['wgmbr_layout'])) {
        // Step 1: SANITIZE - Unslash and sanitize as key
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
        $layout = sanitize_key(wp_unslash($_POST['wgmbr_layout']));

        // Step 2: VALIDATE - Safelist against allowed layouts (strict comparison)
        if (in_array($layout, WGMBR_ALLOWED_LAYOUTS, true)) {
            update_option('wgmbr_layout', $layout);
        }
    }

    // Process border radius option
    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
    if (isset($_POST['wgmbr_radius_card'])) {
        // Step 1: SANITIZE - Unslash and sanitize as text field
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by calling function
        $sanitized_value = sanitize_text_field(wp_unslash($_POST['wgmbr_radius_card']));

        // Step 2: SANITIZE - Convert to absolute integer (removes any non-numeric chars)
        $int_value = absint($sanitized_value);

        // Step 3: VALIDATE - Ensure radius is within reasonable bounds (0-100 pixels)
        if ($int_value >= 0 && $int_value <= 100) {
            update_option('wgmbr_radius_card', $int_value);
        }
    }
}


// Save customization
function wgmbr_save_customization()
{
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'));
    }

    check_admin_referer('wgmbr_save_customization', 'wgmbr_customization_nonce');

    wgmbr_process_customization_save();

    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=customization_saved') . '#customization');
    exit;
}

add_action('admin_post_wgmbr_save_customization', 'wgmbr_save_customization');


// Save customization (AJAX version)
function wgmbr_save_customization_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    check_ajax_referer('wgmbr_save_customization', 'wgmbr_customization_nonce');

    wgmbr_process_customization_save();

    wp_send_json_success(array('message' => esc_html__('Customization saved successfully', 'reviews-for-google-my-business')));
}

add_action('wp_ajax_wgmbr_save_customization', 'wgmbr_save_customization_ajax');


// Reset customisation
function wgmbr_reset_customization_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_admin_actions')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    delete_option('wgmbr_color_card_bg');
    delete_option('wgmbr_radius_card');
    delete_option('wgmbr_color_star');
    delete_option('wgmbr_color_text_primary');
    delete_option('wgmbr_color_text_resume');
    delete_option('wgmbr_color_accent');
    delete_option('wgmbr_color_show_more');
    delete_option('wgmbr_layout');

    wp_send_json_success();
}

add_action('wp_ajax_wgmbr_reset_customization', 'wgmbr_reset_customization_ajax');


// Synchronized reviews from API to CPT

function wgmbr_sync_reviews_ajax()
{
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_admin_actions')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    // Rate limiting: Check if synced recently (prevents API abuse)
    $last_sync = get_transient('wgmbr_last_sync_time');
    if ($last_sync !== false) {
        $time_since_sync = time() - $last_sync;
        $cooldown = 60; // 60 seconds cooldown

        if ($time_since_sync < $cooldown) {
            $retry_after = $cooldown - $time_since_sync;
            wp_send_json_error(array(
                /* translators: %d: number of seconds to wait */
                'message' => sprintf(esc_html__('Please wait %d seconds before syncing again', 'reviews-for-google-my-business'), $retry_after),
                'retry_after' => $retry_after
            ));
            return;
        }
    }

    // Set rate limit timestamp
    set_transient('wgmbr_last_sync_time', time(), 120); // 2 minutes expiry

    // Retrieve reviews from the API and mirror them locally
    $data = wgmbr_run_sync('manual');

    if (!empty($data['error'])) {
        wp_send_json_error(array(
            'message' => $data['message'],
            'details' => isset($data['api_response']) ? $data['api_response'] : null
        ));
        return;
    }

    $stats = $data['stats'];

    wp_send_json_success(array(
        'message' => sprintf(
            /* translators: 1: reviews returned by Google, 2: new reviews, 3: updated reviews, 4: removed reviews */
            esc_html__('%1$d reviews synchronized: %2$d new, %3$d updated, %4$d removed', 'reviews-for-google-my-business'),
            $data['reviews_count'],
            $stats['created'],
            $stats['updated'],
            $stats['deleted']
        ),
        'count' => $data['reviews_count'],
        'stats' => $stats,
    ));
}

add_action('wp_ajax_wgmbr_sync_reviews', 'wgmbr_sync_reviews_ajax');


// Create new category
function wgmbr_create_category_ajax()
{
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    // Check nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_categories')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    // VALIDATE: Check category name exists
    if (!isset($_POST['category_name'])) {
        wp_send_json_error(array('message' => esc_html__('Category name is required', 'reviews-for-google-my-business')));
        return;
    }

    // SANITIZE: Clean the category name
    $category_name = sanitize_text_field(wp_unslash($_POST['category_name']));

    // VALIDATE: Ensure category name is not empty after sanitization
    if (empty(trim($category_name))) {
        wp_send_json_error(array('message' => esc_html__('Category name cannot be empty', 'reviews-for-google-my-business')));
        return;
    }

    // Create category with wp_insert_term
    $result = wp_insert_term(
        $category_name,
        'wgmbr_category',
        array(
            'slug' => sanitize_title($category_name)
        )
    );

    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
        return;
    }

    wp_send_json_success(array(
        'message' => sprintf(
            /* translators: %s: Category name */
            esc_html__('Category "%s" created successfully', 'reviews-for-google-my-business'),
            esc_html($category_name) // ESCAPE: Escape the category name for output
        ),
        'term_id' => $result['term_id']
    ));
}

add_action('wp_ajax_wgmbr_create_category', 'wgmbr_create_category_ajax');


// Delete category
function wgmbr_delete_category_ajax()
{
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    // Check nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_categories')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    // VALIDATE: Check category ID exists
    if (!isset($_POST['category_id'])) {
        wp_send_json_error(array('message' => esc_html__('Category ID is required', 'reviews-for-google-my-business')));
        return;
    }

    // SANITIZE: Clean category ID and ensure it's a positive integer
    $category_id = absint(wp_unslash($_POST['category_id']));

    // VALIDATE: Ensure category ID is valid (greater than 0)
    if ($category_id <= 0) {
        wp_send_json_error(array('message' => esc_html__('Invalid category ID', 'reviews-for-google-my-business')));
        return;
    }

    // Delete category with wp_delete_term
    $result = wp_delete_term($category_id, 'wgmbr_category');

    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
        return;
    }

    if ($result === false) {
        wp_send_json_error(array('message' =>esc_html__('Category not found', 'reviews-for-google-my-business')));
        return;
    }

    wp_send_json_success(array(
        'message' => esc_html__('Category deleted successfully', 'reviews-for-google-my-business')
    ));
}

add_action('wp_ajax_wgmbr_delete_category', 'wgmbr_delete_category_ajax');


// Save review
function wgmbr_save_review_ajax()
{
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
        return;
    }

    // Check nonce
    if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'wgmbr_save_review_job')) {
        wp_send_json_error(array('message' => esc_html__('Security check failed', 'reviews-for-google-my-business')));
        return;
    }

    // VALIDATE: Check the required data
    if (!isset($_POST['post_id'])) {
        wp_send_json_error(array('message' => esc_html__('Post ID is required', 'reviews-for-google-my-business')));
        return;
    }

    // SANITIZE: Clean post ID and ensure it's a positive integer
    $post_id = absint(wp_unslash($_POST['post_id']));

    // VALIDATE: Ensure post ID is valid and is a review (never another post type)
    if ($post_id <= 0 || get_post_type($post_id) !== 'wgmbr_review') {
        wp_send_json_error(array('message' => esc_html__('Invalid post ID', 'reviews-for-google-my-business')));
        return;
    }

    // SANITIZE: Clean job title (optional field)
    $job = isset($_POST['job']) ? sanitize_text_field(wp_unslash($_POST['job'])) : '';

    // SANITIZE: Clean category IDs array
    $category_ids = array();
    if (isset($_POST['category_ids']) && is_array($_POST['category_ids'])) {
        // Remove slashes and convert each to absolute integer
        $category_ids = array_map('absint', wp_unslash($_POST['category_ids']));
        // Remove any zeros (invalid IDs)
        $category_ids = array_filter($category_ids);
    }

    // Update job
    $job_updated = wgmbr_update_review_job($post_id, $job);

    // Update categories
    $cats_updated = wgmbr_set_review_categories($post_id, $category_ids);

    // Check if the updates were successful
    if (is_wp_error($cats_updated)) {
        wp_send_json_error(array('message' => $cats_updated->get_error_message()));
        return;
    }

    wp_send_json_success(array(
        'message' => esc_html__('Review updated successfully', 'reviews-for-google-my-business')
    ));
}

add_action('wp_ajax_wgmbr_save_review', 'wgmbr_save_review_ajax');
