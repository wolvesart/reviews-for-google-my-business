<?php
/**
 * Reviews for Google My Business - Helper Functions
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Parse review CPT data and return a standardized object
 *
 * @param WP_Post|int $post Post object or post ID
 * @return object|null Object containing parsed review data or null
 */
function wgmbr_parse_review_from_post($post)
{
    if (is_numeric($post)) {
        $post = get_post($post);
    }

    if (!$post || $post->post_type !== 'wgmbr_review') {
        return null;
    }

    $parsed = new stdClass();

    // Reviewer data
    $parsed->name = get_post_meta($post->ID, '_wgmbr_reviewer_name', true);
    if (empty($parsed->name)) {
        $parsed->name = esc_html__('Anonymous', 'reviews-for-google-my-business');
    }

    $parsed->photo = get_post_meta($post->ID, '_wgmbr_reviewer_photo', true);

    // Rating
    $parsed->rating = (float)get_post_meta($post->ID, '_wgmbr_rating', true);

    // Comment
    $parsed->comment = $post->post_content;

    // Date
    $parsed->date = strtotime($post->post_date);

    // Google review ID
    $parsed->review_id = get_post_meta($post->ID, '_wgmbr_review_id', true);

    // Custom data (job)
    $parsed->job = get_post_meta($post->ID, '_wgmbr_job', true);

    // Categories (taxonomy) — get_the_terms() reads the term cache primed by
    // WP_Query, unlike wp_get_post_terms() which runs one SQL query per review
    $terms = get_the_terms($post->ID, 'wgmbr_category');
    $parsed->categories = is_array($terms) ? $terms : array();
    $parsed->category_ids = array_map(function ($term) {
        return $term->term_id;
    }, $parsed->categories);
    $parsed->category_names = array_map(function ($term) {
        return $term->name;
    }, $parsed->categories);
    $parsed->category_slugs = array_map(function ($term) {
        return $term->slug;
    }, $parsed->categories);

    // WordPress post ID
    $parsed->post_id = $post->ID;

    return $parsed;
}

/**
 * Get all reviews with optional filtering
 *
 * @param array $args Custom arguments
 * @return array Array of parsed objects
 */
function wgmbr_get_all_reviews($args = array())
{
    $defaults = array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'publish',
        'posts_per_page' => WGMBR_DEFAULT_REVIEW_LIMIT,
        'orderby' => 'date',
        'order' => 'DESC',
    );

    $args = wp_parse_args($args, $defaults);

    $query = new WP_Query($args);
    $parsed_reviews = array();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $parsed = wgmbr_parse_review_from_post(get_post());
            if ($parsed) {
                $parsed_reviews[] = $parsed;
            }
        }
        wp_reset_postdata();
    }

    return $parsed_reviews;
}

/**
 * Get all reviews with optional filtering and return WP_Query object
 * Used for pagination in admin
 *
 * @param array $args Custom arguments
 * @return array ['query' => WP_Query, 'reviews' => array]
 */
function wgmbr_get_all_reviews_with_query($args = array())
{
    $defaults = array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'publish',
        'posts_per_page' => 20,
        'orderby' => 'date',
        'order' => 'DESC',
        'paged' => 1,
    );

    $args = wp_parse_args($args, $defaults);

    $query = new WP_Query($args);
    $parsed_reviews = array();

    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $parsed = wgmbr_parse_review_from_post(get_post());
            if ($parsed) {
                $parsed_reviews[] = $parsed;
            }
        }
        wp_reset_postdata();
    }

    return array(
        'query' => $query,
        'reviews' => $parsed_reviews,
    );
}

/**
 * Get the active display layout, validated against the safelist
 *
 * @return string 'slider' or 'masonry'
 */
function wgmbr_get_layout()
{
    $layout = get_option('wgmbr_layout', WGMBR_DEFAULT_LAYOUT);

    return in_array($layout, WGMBR_ALLOWED_LAYOUTS, true) ? $layout : WGMBR_DEFAULT_LAYOUT;
}

/**
 * Parse the shortcode category attribute into a WP_Query-friendly value
 *
 * @param string $raw Raw category attribute ('' = reviews without category, comma-separated = multiple)
 * @return string|array Single slug string or array of slugs
 */
function wgmbr_parse_category_param($raw)
{
    if ($raw === '') {
        return '';
    }

    $categories = array_map('trim', explode(',', $raw));

    return (count($categories) === 1) ? $categories[0] : $categories;
}

/**
 * Build the tax_query array for a category filter
 *
 * @param string|array $category_param '' = reviews without category, otherwise slug(s)
 * @return array tax_query array
 */
function wgmbr_build_category_tax_query($category_param)
{
    // If category is empty string, find reviews without category
    if ($category_param === '') {
        return array(
            array(
                'taxonomy' => 'wgmbr_category',
                'operator' => 'NOT EXISTS',
            ),
        );
    }

    // Filter by category slug (supports string or array)
    return array(
        array(
            'taxonomy' => 'wgmbr_category',
            'field' => 'slug',
            'terms' => $category_param, // WordPress accepts string or array
            'operator' => 'IN', // IN = at least one of the categories
        ),
    );
}

/**
 * Get reviews filtered by category
 *
 * @param string|array $category_slug Category slug (empty = reviews without category, array = multiple categories)
 * @param int $limit Number of reviews to retrieve
 * @param string $orderby WP_Query orderby ('date' or 'rand')
 * @return array Array of parsed objects
 */
function wgmbr_get_reviews_by_category($category_slug, $limit = 50, $orderby = 'date')
{
    $args = array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'publish',
        'posts_per_page' => $limit,
        'orderby' => $orderby,
        'order' => 'DESC',
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Necessary to filter reviews by taxonomy, standard WordPress method
        'tax_query' => wgmbr_build_category_tax_query($category_slug),
    );

    return wgmbr_get_all_reviews($args);
}

/**
 * Calculate average rating of all reviews
 * Optimized version with caching and single query
 *
 * @return float Average rating
 */
function wgmbr_get_average_rating()
{
    // Check cache first
    $cache_key = 'wgmbr_avg_rating_cache';
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    global $wpdb;

    // Single SQL query to calculate average directly
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Optimized aggregate query, result is cached with transients
    $average = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT AVG(CAST(pm.meta_value AS DECIMAL(3,2)))
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
            WHERE pm.meta_key = %s
            AND p.post_type = %s
            AND p.post_status = %s
            AND pm.meta_value != ''
            AND CAST(pm.meta_value AS DECIMAL(3,2)) > 0",
            '_wgmbr_rating',
            'wgmbr_review',
            'publish'
        )
    );

    $result = $average ? (float) $average : 0;

    // Cache for 1 hour
    set_transient($cache_key, $result, HOUR_IN_SECONDS);

    return $result;
}

/**
 * Count total number of reviews
 *
 * @return int Total number of reviews
 */
function wgmbr_get_total_reviews_count()
{
    $count = wp_count_posts('wgmbr_review');
    return isset($count->publish) ? (int)$count->publish : 0;
}

/**
 * First letter of a reviewer name, multibyte-safe ("Élodie" → "É", not a
 * broken byte), used when the reviewer has no photo
 *
 * @param string $name Reviewer name
 * @return string
 */
function wgmbr_get_initial($name)
{
    $name = trim((string) $name);

    if ($name === '') {
        return '';
    }

    // mb_substr() is always available (WordPress polyfills it)
    $initial = mb_substr($name, 0, 1, 'UTF-8');

    return function_exists('mb_strtoupper') ? mb_strtoupper($initial, 'UTF-8') : $initial;
}

/**
 * Average rating and review count shown in the summary
 *
 * Uses Google's own figures (stored at each synchronization), which match
 * the Business Profile and include ratings left without a comment. Falls
 * back to the local reviews before the first synchronization.
 *
 * @return array { @type float $average_rating, @type int $total }
 */
function wgmbr_get_rating_summary()
{
    $stats = get_option('wgmbr_google_stats');

    if (is_array($stats) && !empty($stats['total']) && !empty($stats['average_rating'])) {
        return array(
            'average_rating' => (float) $stats['average_rating'],
            'total' => (int) $stats['total'],
        );
    }

    return array(
        'average_rating' => wgmbr_get_average_rating(),
        'total' => wgmbr_get_total_reviews_count(),
    );
}

/**
 * Update review job field
 *
 * @param int $post_id Post ID
 * @param string $job Person's job title
 * @return bool True on success
 */
function wgmbr_update_review_job($post_id, $job)
{
    return update_post_meta($post_id, '_wgmbr_job', sanitize_text_field($job));
}

/**
 * Assign categories to a review
 *
 * @param int $post_id Post ID
 * @param array $category_ids Array of category IDs (term_ids)
 * @return array|WP_Error Array of term taxonomy IDs or WP_Error
 */
function wgmbr_set_review_categories($post_id, $category_ids = array())
{
    if (empty($category_ids)) {
        // Remove all categories
        return wp_set_post_terms($post_id, array(), 'wgmbr_category');
    }

    // Assign categories
    return wp_set_post_terms($post_id, $category_ids, 'wgmbr_category');
}

/**
 * Get parsed review by Google review_id
 * Note: uses wgmbr_get_review_post_by_review_id() from post-types.php
 *
 * @param string $review_id Google review ID
 * @return object|null Parsed review object or null
 */
function wgmbr_get_parsed_review_by_review_id($review_id)
{
    // Use post-types.php function that returns WP_Post
    $args = array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'any',
        'posts_per_page' => 1,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary to find existing review by unique Google review ID to prevent duplicates
        'meta_query' => array(
            array(
                'key' => '_wgmbr_review_id',
                'value' => $review_id,
                'compare' => '='
            )
        ),
    );

    $posts = get_posts($args);

    if (empty($posts)) {
        return null;
    }

    return wgmbr_parse_review_from_post($posts[0]);
}

// Create PHP component
function wgmbr_get_template_parts($path, $params = [])
{
    // Reject absolute paths and directory traversal (defense in depth:
    // all current callers use literal paths)
    if (validate_file($path) !== 0) {
        return;
    }

    $file = WGMBR_PLUGIN_DIR . $path . '.php';

    if (file_exists($file)) {
        include $file;
    }
}

/**
 * Extract the original text from Google's translation wrapper formats:
 * 1. "Translation\n\n(Original)\nOriginal text"
 * 2. "Original text\n\n(Translated by Google)\nTranslation"
 *
 * @param string $comment Raw review comment from the API
 * @return string Cleaned comment
 */
function wgmbr_clean_review_comment($comment)
{
    if (strpos($comment, '(Original)') !== false) {
        // Format 1: extract text after "(Original)"
        if (preg_match('/\(Original\)\s*(.+)$/s', $comment, $matches)) {
            $comment = trim($matches[1]);
        }
    } elseif (strpos($comment, '(Translated by Google)') !== false) {
        // Format 2: extract text before "(Translated by Google)"
        if (preg_match('/^(.+?)\s*\(Translated by Google\)/s', $comment, $matches)) {
            $comment = trim($matches[1]);
        }
    }

    return $comment;
}

// ============================================================================
// ENCRYPTION / DECRYPTION FOR SENSITIVE DATA
// ============================================================================

// Marker of values encrypted with libsodium (authenticated encryption, 1.1.3+)
define('WGMBR_ENC_PREFIX', 'wgmbr_enc2:');
// Marker of values encrypted with AES-256-CBC by versions 1.0.8 to 1.1.2 (read-only)
define('WGMBR_LEGACY_ENC_PREFIX', 'wgmbr_enc:');

/**
 * Derive the 256-bit encryption key from the WordPress salts
 *
 * @return string Raw binary key, or empty string when the salts are missing
 */
function wgmbr_crypto_key() {
    static $key = null;

    if ($key !== null) {
        return $key;
    }

    if (!defined('AUTH_KEY') || !defined('SECURE_AUTH_KEY') || !defined('LOGGED_IN_KEY') || !defined('NONCE_KEY')) {
        $key = '';
        return $key;
    }

    // Domain-separated from the legacy AES key
    $key = hash('sha256', 'wgmbr-secretbox|' . AUTH_KEY . SECURE_AUTH_KEY . LOGGED_IN_KEY . NONCE_KEY, true);

    return $key;
}

/**
 * Encrypt sensitive data (OAuth client secret, tokens) with libsodium
 *
 * sodium_crypto_secretbox (XSalsa20-Poly1305) authenticates the ciphertext:
 * a value tampered with in the database fails to decrypt instead of returning
 * garbage. libsodium ships with PHP 7.2+ and WordPress bundles sodium_compat.
 *
 * @param string $data Data to encrypt
 * @return string Encrypted data, prefixed with WGMBR_ENC_PREFIX
 */
function wgmbr_encrypt($data) {
    if ($data === '' || $data === null) {
        return '';
    }

    $key = wgmbr_crypto_key();

    if ($key === '' || !function_exists('sodium_crypto_secretbox')) {
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional error logging for security debugging
        error_log('[GMB Reviews] Encryption unavailable (WordPress salts or libsodium missing), value stored in plain text');
        return $data;
    }

    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = sodium_crypto_secretbox($data, $nonce, $key);

    return WGMBR_ENC_PREFIX . base64_encode($nonce . $cipher);
}

/**
 * Decrypt data encrypted by wgmbr_encrypt() or by older plugin versions
 *
 * @param string $encrypted_data Encrypted data
 * @return string Decrypted data, or empty string when it cannot be decrypted
 */
function wgmbr_decrypt($encrypted_data) {
    if (empty($encrypted_data)) {
        return '';
    }

    if (strpos($encrypted_data, WGMBR_ENC_PREFIX) !== 0) {
        return wgmbr_decrypt_legacy($encrypted_data);
    }

    $key = wgmbr_crypto_key();
    if ($key === '' || !function_exists('sodium_crypto_secretbox_open')) {
        return '';
    }

    $raw = base64_decode(substr($encrypted_data, strlen(WGMBR_ENC_PREFIX)), true);
    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        return '';
    }

    $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $cipher = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    $plain = sodium_crypto_secretbox_open($cipher, $nonce, $key);

    if ($plain === false) {
        // Tampered value or WordPress salts changed since encryption
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional error logging for security debugging
        error_log('[GMB Reviews] Failed to decrypt data (tampered value or changed salts)');
        return '';
    }

    return $plain;
}

/**
 * Decrypt values encrypted with AES-256-CBC by versions 1.0.8 to 1.1.2
 * Kept read-only so existing installs can be migrated to libsodium
 *
 * @param string $encrypted_data Legacy encrypted data (with or without the legacy marker)
 * @return string Decrypted data, or empty string
 */
function wgmbr_decrypt_legacy($encrypted_data) {
    if (!function_exists('openssl_decrypt') || !defined('AUTH_KEY') || !defined('SECURE_AUTH_KEY')) {
        return '';
    }

    $salt_combo = AUTH_KEY . SECURE_AUTH_KEY . LOGGED_IN_KEY . NONCE_KEY;
    $key = substr(hash('sha256', $salt_combo, true), 0, 32);

    if (strpos($encrypted_data, WGMBR_LEGACY_ENC_PREFIX) === 0) {
        $encrypted_data = substr($encrypted_data, strlen(WGMBR_LEGACY_ENC_PREFIX));
    }

    $data = base64_decode($encrypted_data, true);
    $iv_length = openssl_cipher_iv_length('aes-256-cbc');

    if ($data === false || strlen($data) <= $iv_length) {
        return '';
    }

    $decrypted = openssl_decrypt(substr($data, $iv_length), 'aes-256-cbc', $key, OPENSSL_RAW_DATA, substr($data, 0, $iv_length));

    return ($decrypted === false) ? '' : $decrypted;
}

/**
 * Check if a stored value is encrypted (current or legacy format)
 *
 * @param string $value Value to check
 * @return bool True if encrypted, false if plain text
 */
function wgmbr_is_encrypted($value) {
    if (empty($value)) {
        return false;
    }

    if (strpos($value, WGMBR_ENC_PREFIX) === 0 || strpos($value, WGMBR_LEGACY_ENC_PREFIX) === 0) {
        return true;
    }

    // Legacy heuristic (client secrets encrypted before any marker existed):
    // base64 encoded with room for an IV + data
    $decoded = base64_decode($value, true);

    return ($decoded !== false && function_exists('openssl_cipher_iv_length') && strlen($decoded) > openssl_cipher_iv_length('aes-256-cbc'));
}

/**
 * Get the OAuth client ID
 *
 * @return string
 */
function wgmbr_get_client_id() {
    return (string) get_option('wgmbr_client_id', '');
}

/**
 * Whether a usable client secret is stored
 * A secret that cannot be decrypted (e.g. database copied from a site with
 * other WordPress salts) counts as missing, so the admin asks for it again.
 * Admin screens only: the front end never calls this.
 *
 * @return bool
 */
function wgmbr_has_client_secret() {
    return wgmbr_get_client_secret() !== '';
}

/**
 * Get the decrypted OAuth client secret
 * Decrypted on demand only (token exchange/refresh), never at plugin load
 *
 * @return string
 */
function wgmbr_get_client_secret() {
    $stored = (string) get_option('wgmbr_client_secret', '');

    if ($stored === '') {
        return '';
    }

    // Plain text values (very old versions) are usable as-is until migrated
    return wgmbr_is_encrypted($stored) ? wgmbr_decrypt($stored) : $stored;
}

/**
 * Get the OAuth redirect URI
 *
 * @return string
 */
function wgmbr_get_redirect_uri() {
    return (string) get_option('wgmbr_redirect_uri', admin_url('admin.php?page=wgmbr-settings&wgmbr_auth=1'));
}

/**
 * Store an OAuth token encrypted at rest
 *
 * @param string $option_name Option name (e.g. 'wgmbr_access_token')
 * @param string $token Plain token value
 */
function wgmbr_store_token($option_name, $token) {
    if (empty($token)) {
        delete_option($option_name);
        return;
    }

    update_option($option_name, wgmbr_encrypt($token));
}

/**
 * Retrieve an OAuth token, decrypting it when stored encrypted
 * Tokens written by versions <= 1.0.7 may still be stored in plain text;
 * they are returned as-is and migrated by wgmbr_maybe_migrate_credentials()
 *
 * @param string $option_name Option name (e.g. 'wgmbr_refresh_token')
 * @return string Plain token value, or empty string
 */
function wgmbr_get_token($option_name) {
    $stored = (string) get_option($option_name, '');

    if ($stored === '') {
        return '';
    }

    // Only an explicit marker identifies an encrypted token: a plain Google
    // token could pass the base64 heuristic and be corrupted by decryption
    if (strpos($stored, WGMBR_ENC_PREFIX) === 0 || strpos($stored, WGMBR_LEGACY_ENC_PREFIX) === 0) {
        return wgmbr_decrypt($stored);
    }

    return $stored;
}

/**
 * Migration: re-encrypt credentials stored in plain text or with the legacy
 * AES-CBC format using libsodium
 * Hooked on admin_init (see config.php) so no DB write happens on the front end
 */
function wgmbr_maybe_migrate_credentials() {
    if (!current_user_can('manage_options')) {
        return;
    }

    // Client secret: plain text, unmarked legacy, or legacy-marked AES-CBC
    $secret = (string) get_option('wgmbr_client_secret', '');
    if ($secret !== '' && strpos($secret, WGMBR_ENC_PREFIX) !== 0) {
        $plain = wgmbr_is_encrypted($secret) ? wgmbr_decrypt($secret) : $secret;
        if ($plain !== '') {
            $encrypted = wgmbr_encrypt($plain);
            if (strpos($encrypted, WGMBR_ENC_PREFIX) === 0) {
                update_option('wgmbr_client_secret', $encrypted);
            }
        }
    }

    // OAuth tokens: plain text (<= 1.0.7) or legacy-marked AES-CBC (1.0.8 to 1.1.2)
    foreach (array('wgmbr_access_token', 'wgmbr_refresh_token') as $option_name) {
        $token = (string) get_option($option_name, '');
        if ($token === '' || strpos($token, WGMBR_ENC_PREFIX) === 0) {
            continue;
        }

        $plain = wgmbr_get_token($option_name);
        if ($plain !== '') {
            $encrypted = wgmbr_encrypt($plain);
            if (strpos($encrypted, WGMBR_ENC_PREFIX) === 0) {
                update_option($option_name, $encrypted);
            }
        }
    }
}

// ============================================================================
// CENTRALIZED ERROR LOGGING SYSTEM
// ============================================================================

/**
 * Centralized error logging function
 * Logs to WordPress error log and stores in database for admin display
 *
 * @param string $context Context of the error (e.g., 'oauth', 'api', 'sync')
 * @param string $message Error message
 * @param array $data Additional data for debugging
 * @param string $level Error level: 'error', 'warning', 'info'
 */
function wgmbr_log_error($context, $message, $data = array(), $level = 'error') {
    $timestamp = current_time('mysql');

    $log_entry = array(
        'timestamp' => $timestamp,
        'context' => $context,
        'message' => $message,
        'level' => $level,
        'user_id' => get_current_user_id(),
        'data' => $data
    );

    // Log to WordPress error log
    $log_message = sprintf(
        '[GMB Reviews] [%s] %s: %s',
        strtoupper($level),
        $context,
        $message
    );

    if (!empty($data)) {
        $log_message .= ' | Data: ' . wp_json_encode($data);
    }

    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Intentional centralized error logging system
    error_log($log_message);

    // Save to database for admin dashboard (keep last 100 entries)
    $logs = get_option('wgmbr_error_logs', array());
    array_unshift($logs, $log_entry); // Add to beginning
    $logs = array_slice($logs, 0, 100); // Keep last 100
    update_option('wgmbr_error_logs', $logs, false); // false = don't autoload

    // Send email notification for critical errors
    if ($level === 'error' && in_array($context, array('oauth', 'token_refresh', 'api_error'), true)) {
        wgmbr_send_error_notification($context, $message, $data);
    }
}

/**
 * Send email notification for critical errors
 *
 * @param string $context Error context
 * @param string $message Error message
 * @param array $data Additional data
 */
function wgmbr_send_error_notification($context, $message, $data = array()) {
    // Check if we've sent an email recently (throttle to 1 per hour per context)
    $throttle_key = 'wgmbr_email_sent_' . $context;
    if (get_transient($throttle_key)) {
        return; // Already sent recently
    }

    set_transient($throttle_key, true, HOUR_IN_SECONDS);

    $admin_email = get_option('admin_email');
    $site_name = get_bloginfo('name');

    /* translators: 1: Site name, 2: Error context */
    $subject = sprintf(__('[%1$s] GMB Reviews Error: %2$s', 'reviews-for-google-my-business'), $site_name, $context);

    $body = sprintf(
        /* translators: 1: Error context, 2: Error message, 3: Additional data */
        __("An error occurred in the Google My Business Reviews plugin.\n\nContext: %1\$s\nMessage: %2\$s\n\nAdditional data:\n%3\$s\n\nPlease check the plugin settings.", 'reviews-for-google-my-business'),
        $context,
        $message,
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Used for email body formatting, not debug output
        !empty($data) ? print_r($data, true) : 'None'
    );

    wp_mail($admin_email, $subject, $body);
}

/**
 * Get recent error logs for admin display
 *
 * @param int $limit Number of logs to retrieve
 * @param string $level Filter by error level (optional)
 * @return array Error logs
 */
function wgmbr_get_error_logs($limit = 50, $level = null) {
    $logs = get_option('wgmbr_error_logs', array());

    if ($level) {
        $logs = array_filter($logs, function($log) use ($level) {
            return isset($log['level']) && $log['level'] === $level;
        });
    }

    return array_slice($logs, 0, $limit);
}

/**
 * Clear all error logs
 */
function wgmbr_clear_error_logs() {
    delete_option('wgmbr_error_logs');
}

// ============================================================================
// API RESPONSE FORMAT STANDARDIZATION
// ============================================================================

/**
 * Format success API response with standard structure
 *
 * @param array $data Response data
 * @param string $message Optional success message
 * @return array Standardized success response
 */
function wgmbr_api_success_response($data = array(), $message = '') {
    return array(
        'error' => false,
        'success' => true,
        'message' => $message,
        'data' => $data,
        'timestamp' => current_time('mysql')
    );
}

/**
 * Format error API response with standard structure
 *
 * @param string $message Error message
 * @param int|null $status_code HTTP status code
 * @param array $details Additional error details
 * @param string $error_code Optional error code for programmatic handling
 * @return array Standardized error response
 */
function wgmbr_api_error_response($message, $status_code = null, $details = array(), $error_code = null) {
    $response = array(
        'error' => true,
        'success' => false,
        'message' => $message,
        'timestamp' => current_time('mysql')
    );

    if ($status_code !== null) {
        $response['status_code'] = $status_code;
    }

    if (!empty($details)) {
        $response['details'] = $details;
    }

    if ($error_code !== null) {
        $response['error_code'] = $error_code;
    }

    return $response;
}

/**
 * Version string of a plugin asset, for cache busting
 *
 * The file modification time changes at every build, so browsers and page
 * caches never keep a stale script or stylesheet within the same release.
 *
 * @param string $relative_path Path from the plugin root, e.g. "assets/js/admin.js"
 * @return string
 */
function wgmbr_asset_version($relative_path) {
    $file = WGMBR_PLUGIN_DIR . ltrim($relative_path, '/');
    $mtime = file_exists($file) ? filemtime($file) : false;

    return $mtime ? WGMBR_VERSION . '.' . $mtime : WGMBR_VERSION;
}
