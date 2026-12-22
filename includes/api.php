<?php
/**
 * Reviews for Google My Business - API Functions
 * OAuth 2.0 functions and API calls
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

/**
 * Downloads a profile photo from Google and stores it locally
 * This ensures compliance with WordPress.org guidelines (no remote files)
 *
 * @param string $photo_url The URL of the profile photo from Google
 * @param string $review_id The review ID to create a unique filename
 * @param bool $force Re-download even if a local copy exists (photo changed on Google)
 * @return string The local URL of the downloaded image, or empty string on failure
 */
function wgmbr_download_profile_photo($photo_url, $review_id, $force = false) {
    // Return empty if no URL provided
    if (empty($photo_url)) {
        return '';
    }

    // Check if we already downloaded this photo
    $upload_dir = wp_upload_dir();
    $gmb_dir = $upload_dir['basedir'] . '/gmb-reviews';
    $gmb_url = $upload_dir['baseurl'] . '/gmb-reviews';

    // Create directory if it doesn't exist, with an index.php to prevent listing
    if (!file_exists($gmb_dir)) {
        wp_mkdir_p($gmb_dir);
    }
    if (!file_exists($gmb_dir . '/index.php')) {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- One-time write of a directory listing guard
        file_put_contents($gmb_dir . '/index.php', "<?php\n// Silence is golden.\n");
    }

    // Generate filename based on review ID (WebP, see wgmbr_save_photo_as_webp)
    $sanitized_id = sanitize_file_name($review_id);
    $basename = 'profile-' . $sanitized_id;
    $filepath = $gmb_dir . '/' . $basename . '.webp';
    $fileurl = $gmb_url . '/' . $basename . '.webp';

    // If file already exists, return its URL
    if (!$force && file_exists($filepath)) {
        return $fileurl;
    }

    // Same file name after a refresh: version the URL so browsers and page
    // caches do not keep serving the previous photo
    if ($force) {
        $fileurl = add_query_arg('v', time(), $fileurl);
    }

    // VALIDATE: only download from Google's image hosts (the URL comes from the
    // API response, which must not be able to point the server elsewhere)
    $host = strtolower((string) wp_parse_url($photo_url, PHP_URL_HOST));
    $scheme = strtolower((string) wp_parse_url($photo_url, PHP_URL_SCHEME));
    $allowed_host = (bool) preg_match('/(^|\.)(googleusercontent\.com|ggpht\.com)$/', $host);
    if ($scheme !== 'https' || !$allowed_host) {
        wgmbr_log_error('photo_download', 'Photo URL rejected (unexpected host): ' . $host, array(), 'warning');
        return '';
    }

    // Download the image (wp_safe_remote_get also blocks private/local IPs)
    $response = wp_safe_remote_get($photo_url, array(
        'timeout' => 15,
        'sslverify' => true,
        'limit_response_size' => 2 * MB_IN_BYTES,
    ));

    // Check for errors
    if (is_wp_error($response)) {
        wgmbr_log_error('photo_download', 'Failed to download photo: ' . $response->get_error_message());
        return '';
    }

    // Check response code
    $response_code = wp_remote_retrieve_response_code($response);
    if ($response_code !== 200) {
        wgmbr_log_error('photo_download', 'Invalid response code: ' . $response_code);
        return '';
    }

    // Get image content
    $image_data = wp_remote_retrieve_body($response);
    if (empty($image_data)) {
        return '';
    }

    // VALIDATE: Ensure the downloaded content is a real image before writing
    // it to disk (never trust remote content, even from the Google API)
    $image_info = function_exists('getimagesizefromstring') ? getimagesizefromstring($image_data) : false;
    $allowed_mimes = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
    if ($image_info === false || !isset($image_info['mime']) || !in_array($image_info['mime'], $allowed_mimes, true)) {
        wgmbr_log_error('photo_download', 'Downloaded content is not a valid image, skipping');
        return '';
    }

    // Save the image locally, in a temporary file first: the image editor
    // converts it to WebP from there
    $tmp_path = $gmb_dir . '/' . $basename . '.tmp';
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Direct file operation needed for image download
    $saved = file_put_contents($tmp_path, $image_data);

    if ($saved === false) {
        wgmbr_log_error('photo_download', 'Failed to save image to: ' . $tmp_path);
        return '';
    }

    if (wgmbr_save_photo_as_webp($tmp_path, $filepath)) {
        wp_delete_file($tmp_path);
        // Copy saved by plugin versions before 1.3.0
        wp_delete_file($gmb_dir . '/' . $basename . '.jpg');
        return $fileurl;
    }

    // No WebP support on this server: keep the original format
    $extension = ($image_info['mime'] === 'image/png') ? 'png' : 'jpg';
    $fallback = $gmb_dir . '/' . $basename . '.' . $extension;
    // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Same directory, file written just above
    if (!rename($tmp_path, $fallback)) {
        wp_delete_file($tmp_path);
        wgmbr_log_error('photo_download', 'Failed to save image to: ' . $fallback);
        return '';
    }

    $fallback_url = $gmb_url . '/' . $basename . '.' . $extension;
    return $force ? add_query_arg('v', time(), $fallback_url) : $fallback_url;
}

/**
 * Converts a reviewer photo to WebP (a 120 px photo goes from ~15 KB in JPG
 * to ~4 KB), with the image editor bundled with WordPress (GD or Imagick)
 *
 * @param string $source Path of the image to convert
 * @param string $destination Path of the .webp file to write
 * @return bool True when the WebP file was written
 */
function wgmbr_save_photo_as_webp($source, $destination) {
    if (!wp_image_editor_supports(array('mime_type' => 'image/webp'))) {
        return false;
    }

    $editor = wp_get_image_editor($source);
    if (is_wp_error($editor)) {
        return false;
    }

    $editor->set_quality(80);
    $result = $editor->save($destination, 'image/webp');

    // GD cannot write palette images to WebP: it leaves an empty file (and a
    // PHP warning) instead of an error, so check the file itself
    clearstatcache(true, $destination);
    if (is_wp_error($result) || !file_exists($destination) || filesize($destination) === 0) {
        wp_delete_file($destination);
        return false;
    }

    return true;
}

/**
 * One-time conversion of the photos saved before 1.3.0 (JPG) to WebP.
 * Works on the local files: nothing is downloaded from Google again.
 */
function wgmbr_maybe_convert_photos_to_webp() {
    if (get_option('wgmbr_photos_webp') || !wp_image_editor_supports(array('mime_type' => 'image/webp'))) {
        return;
    }

    $upload_dir = wp_upload_dir();
    $gmb_dir = $upload_dir['basedir'] . '/gmb-reviews';
    $gmb_url = $upload_dir['baseurl'] . '/gmb-reviews';

    $post_ids = get_posts(array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'any',
        'posts_per_page' => -1,
        'fields' => 'ids',
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One-time migration
        'meta_key' => '_wgmbr_reviewer_photo',
    ));

    foreach ($post_ids as $post_id) {
        $photo = (string) get_post_meta($post_id, '_wgmbr_reviewer_photo', true);
        $file = wp_basename((string) wp_parse_url($photo, PHP_URL_PATH));

        // Only the plugin's own JPG copies
        if (!preg_match('/^profile-[^\/]+\.jpg$/', $file) || !file_exists($gmb_dir . '/' . $file)) {
            continue;
        }

        $webp = preg_replace('/\.jpg$/', '.webp', $file);
        if (wgmbr_save_photo_as_webp($gmb_dir . '/' . $file, $gmb_dir . '/' . $webp)) {
            update_post_meta($post_id, '_wgmbr_reviewer_photo', $gmb_url . '/' . $webp);
            wp_delete_file($gmb_dir . '/' . $file);
        }
    }

    update_option('wgmbr_photos_webp', 1, false);
}
add_action('admin_init', 'wgmbr_maybe_convert_photos_to_webp');

// ============================================================================
// OAUTH 2.0 FUNCTIONS
// ============================================================================

/**
 * Encode binary data as base64url without padding (RFC 7636)
 *
 * @param string $data Raw bytes
 * @return string
 */
function wgmbr_base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Transient key holding the OAuth state + PKCE verifier of the current user
 *
 * @return string
 */
function wgmbr_oauth_state_key() {
    return 'wgmbr_oauth_state_' . get_current_user_id();
}

/**
 * URL of the "Connect with Google" button
 *
 * Points to an admin-post action (nonce protected) that generates the OAuth
 * state and PKCE verifier only when the button is clicked, instead of on
 * every settings page view.
 *
 * @return string
 */
function wgmbr_get_auth_url() {
    return wp_nonce_url(admin_url('admin-post.php?action=wgmbr_connect'), 'wgmbr_connect');
}

/**
 * Starts the OAuth flow: generates state (CSRF) + PKCE verifier, then
 * redirects to Google's consent screen
 */
function wgmbr_start_oauth() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'), '', array('response' => 403));
    }

    check_admin_referer('wgmbr_connect');

    $state = bin2hex(random_bytes(32));
    // PKCE (RFC 7636), recommended for every OAuth client by RFC 9700
    $code_verifier = wgmbr_base64url_encode(random_bytes(32));

    set_transient(wgmbr_oauth_state_key(), array(
        'state' => $state,
        'verifier' => $code_verifier,
    ), 10 * MINUTE_IN_SECONDS);

    $params = array(
        'client_id' => wgmbr_get_client_id(),
        'redirect_uri' => wgmbr_get_redirect_uri(),
        'scope' => WGMBR_SCOPES,
        'response_type' => 'code',
        'access_type' => 'offline',
        'prompt' => 'consent',
        'state' => $state,
        'code_challenge' => wgmbr_base64url_encode(hash('sha256', $code_verifier, true)),
        'code_challenge_method' => 'S256',
    );

    // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- Fixed Google OAuth endpoint
    wp_redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
    exit;
}
add_action('admin_post_wgmbr_connect', 'wgmbr_start_oauth');

/**
 * Store the access token expiry from a Google token response
 *
 * @param array $body Decoded token response
 */
function wgmbr_store_token_expiry($body) {
    $expires_in = isset($body['expires_in']) ? absint($body['expires_in']) : 0;
    update_option('wgmbr_token_expires', time() + ($expires_in > 0 ? $expires_in : HOUR_IN_SECONDS), false);
}

/**
 * Exchanges authorization code for access token
 *
 * @param string $code Authorization code
 * @param string $code_verifier PKCE verifier generated by wgmbr_start_oauth()
 * @return bool
 */
function wgmbr_exchange_code_for_token($code, $code_verifier) {
    $token_url = 'https://oauth2.googleapis.com/token';

    $params = array(
        'code' => $code,
        'client_id' => wgmbr_get_client_id(),
        'client_secret' => wgmbr_get_client_secret(),
        'redirect_uri' => wgmbr_get_redirect_uri(),
        'grant_type' => 'authorization_code',
        'code_verifier' => $code_verifier,
    );

    $response = wp_remote_post($token_url, array(
        'body' => $params,
        'timeout' => WGMBR_API_TIMEOUT,
    ));

    if (is_wp_error($response)) {
        wgmbr_log_error('oauth', 'Token exchange connection failed: ' . $response->get_error_message());
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (is_array($body) && !empty($body['access_token'])) {
        // Save tokens (encrypted at rest)
        wgmbr_store_token('wgmbr_access_token', $body['access_token']);
        if (!empty($body['refresh_token'])) {
            wgmbr_store_token('wgmbr_refresh_token', $body['refresh_token']);
        }
        wgmbr_store_token_expiry($body);

        return true;
    }

    $error = is_array($body) && isset($body['error']) ? $body['error'] : 'unknown_error';
    wgmbr_log_error('oauth', 'Token exchange failed: ' . $error);

    return false;
}

/**
 * Revokes the OAuth grant at Google (best effort)
 * Revoking the refresh token also invalidates its access tokens
 */
function wgmbr_revoke_token_at_google() {
    $token = wgmbr_get_token('wgmbr_refresh_token');
    if ($token === '') {
        $token = wgmbr_get_token('wgmbr_access_token');
    }

    if ($token === '') {
        return;
    }

    $response = wp_remote_post('https://oauth2.googleapis.com/revoke', array(
        'body' => array('token' => $token),
        'timeout' => WGMBR_API_TIMEOUT,
    ));

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        wgmbr_log_error('oauth_revoke', 'Google did not confirm the revocation; local tokens are deleted anyway', array(), 'warning');
    }
}

/**
 * Refreshes access token using refresh token
 */
function wgmbr_refresh_access_token() {
    $refresh_token = wgmbr_get_token('wgmbr_refresh_token');

    if (!$refresh_token) {
        wgmbr_log_error('token_refresh', 'No refresh token available');
        return false;
    }

    $token_url = 'https://oauth2.googleapis.com/token';

    $params = array(
        'client_id' => wgmbr_get_client_id(),
        'client_secret' => wgmbr_get_client_secret(),
        'refresh_token' => $refresh_token,
        'grant_type' => 'refresh_token'
    );

    $response = wp_remote_post($token_url, array(
        'body' => $params,
        'timeout' => WGMBR_API_TIMEOUT,
    ));

    if (is_wp_error($response)) {
        $error_msg = $response->get_error_message();
        wgmbr_log_error('token_refresh', 'Connection failed: ' . $error_msg);
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    if (is_array($body) && !empty($body['access_token'])) {
        wgmbr_store_token('wgmbr_access_token', $body['access_token']);
        wgmbr_store_token_expiry($body);
        return true;
    }

    // Log error details for debugging
    $error = isset($body['error']) ? $body['error'] : 'unknown_error';
    $error_desc = isset($body['error_description']) ? $body['error_description'] : '';
    $full_error = $error . ': ' . $error_desc;

    wgmbr_log_error('token_refresh', 'Failed: ' . $full_error, $body);

    // invalid_grant: refresh token refused (revoked, or expired after 7 days in "Testing" mode)
    // invalid_client, deleted_client: Client ID or Client Secret refused
    if (in_array($error, array('invalid_grant', 'invalid_client', 'deleted_client'), true)) {
        wgmbr_record_token_failure($error);
    }

    return false;
}

/**
 * Gets a valid access token (refreshes if necessary)
 */
function wgmbr_get_valid_access_token() {
    $access_token = wgmbr_get_token('wgmbr_access_token');
    $expires = get_option('wgmbr_token_expires', 0);

    // If token expires in less than 5 minutes, refresh it
    if (time() >= ($expires - 300)) {
        if (!wgmbr_refresh_access_token()) {
            return false;
        }
        $access_token = wgmbr_get_token('wgmbr_access_token');
    }

    return $access_token;
}

// ============================================================================
// ACCOUNTS AND LOCATIONS RETRIEVAL
// ============================================================================

/**
 * Lists all accessible GMB accounts
 * Documentation: https://developers.google.com/my-business/reference/accountmanagement/rest/v1/accounts/list
 */
function wgmbr_list_accounts() {
    // Check cache first
    $cache_key = 'wgmbr_accounts_cache';
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    $access_token = wgmbr_get_valid_access_token();

    if (!$access_token) {
        return array('error' => true, 'message' => 'Token not available');
    }

    $api_url = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';

    $response = wp_remote_get($api_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Content-Type' => 'application/json'
        ),
        'timeout' => WGMBR_API_TIMEOUT
    ));

    if (is_wp_error($response)) {
        return array('error' => true, 'message' => $response->get_error_message());
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);

    // Remember Google's answer for the setup checklist (approval, enabled API)
    wgmbr_record_api_health(wp_remote_retrieve_response_code($response), $body, 'mybusinessaccountmanagement.googleapis.com');

    // Cache for 1 hour if successful
    if (!isset($body['error'])) {
        set_transient($cache_key, $body, WGMBR_CACHE_DURATION);
    }

    return $body;
}

/**
 * Lists all locations for a given account
 * Documentation: https://developers.google.com/my-business/reference/businessinformation/rest/v1/accounts.locations/list
 */
function wgmbr_list_locations($account_id) {
    // Check cache first (key includes account_id and a version number bumped to
    // invalidate every location cache at once, see wgmbr_auto_fetch_accounts_and_locations)
    $cache_key = 'wgmbr_locations_cache_' . (int) get_option('wgmbr_locations_cache_version', 1) . '_' . md5($account_id);
    $cached = get_transient($cache_key);

    if ($cached !== false) {
        return $cached;
    }

    $access_token = wgmbr_get_valid_access_token();

    if (!$access_token) {
        return array('error' => true, 'message' => 'Token not available');
    }

    // readMask is required - use only top-level fields
    // Documentation: https://developers.google.com/my-business/reference/businessinformation/rest/v1/accounts.locations#Location
    // We only request name and title, the essential fields
    $read_mask = 'name,title';

    // Google returns at most 100 locations per page: follow the next pages
    // (accounts with many locations), within a safety limit
    $locations = array();
    $page_token = '';
    $page_count = 0;

    do {
        $page_count++;

        $params = array(
            'readMask' => $read_mask,
            'pageSize' => WGMBR_API_PAGE_SIZE,
        );
        if ($page_token !== '') {
            $params['pageToken'] = rawurlencode($page_token);
        }

        $api_url = add_query_arg($params, 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $account_id . '/locations');

        $response = wp_remote_get($api_url, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $access_token,
                'Content-Type' => 'application/json'
            ),
            'timeout' => WGMBR_API_TIMEOUT
        ));

        if (is_wp_error($response)) {
            return array('error' => true, 'message' => $response->get_error_message());
        }

        $status_code = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        $body = is_array($body) ? $body : array();

        wgmbr_record_api_health($status_code, $body, 'mybusinessbusinessinformation.googleapis.com');

        if ($status_code !== 200 || isset($body['error'])) {
            // Add status code for debugging
            $body['http_status'] = $status_code;
            return $body;
        }

        if (isset($body['locations']) && is_array($body['locations'])) {
            $locations = array_merge($locations, $body['locations']);
        }

        $page_token = isset($body['nextPageToken']) ? (string) $body['nextPageToken'] : '';
    } while ($page_token !== '' && $page_count < WGMBR_API_MAX_PAGES);

    $result = array('locations' => $locations);

    // Cache for 1 hour
    set_transient($cache_key, $result, WGMBR_CACHE_DURATION);

    return $result;
}

// ============================================================================
// REVIEWS RETRIEVAL
// ============================================================================

/**
 * Retry wrapper for API calls with exponential backoff
 *
 * @param callable $callback Function to call
 * @param array $args Arguments to pass to the function
 * @param int $max_retries Maximum number of retries
 * @return array Result from callback
 */
function wgmbr_api_call_with_retry($callback, $args = array(), $max_retries = 2) {
    $retry_count = 0;

    while ($retry_count <= $max_retries) {
        $result = call_user_func_array($callback, $args);

        // Check if we should retry
        $should_retry = false;
        $status_code = null;

        if (isset($result['error']) && $result['error']) {
            // Check for retryable status codes
            if (isset($result['status_code'])) {
                $status_code = $result['status_code'];
                // 429 = Rate limit, 503 = Service unavailable, 500 = Server error
                if (in_array($status_code, array(429, 500, 503), true)) {
                    $should_retry = true;
                }

                // A 429 with a quota of 0 means "not approved yet": retrying is pointless
                if (isset($result['diagnosis']) && $result['diagnosis'] === 'not_approved') {
                    $should_retry = false;
                }
            }

            // Check for connection errors (WP_Error would be caught inside the callback)
            if (isset($result['message']) && strpos($result['message'], 'connection') !== false) {
                $should_retry = true;
            }
        }

        // Success or non-retryable error
        if (!$should_retry || $retry_count >= $max_retries) {
            if ($retry_count > 0) {
                wgmbr_log_error('api_retry', 'API call completed after ' . $retry_count . ' retries', array(
                    'callback' => is_array($callback) ? $callback[1] : (string) $callback,
                    // Never the result itself: on success it holds a page of reviews
                    'success' => empty($result['error']),
                ), 'info');
            }
            return $result;
        }

        // Calculate delay with exponential backoff
        $delay = pow(2, $retry_count); // 1, 2, 4 seconds

        // Check for Retry-After header (429 responses)
        if ($status_code === 429 && isset($result['retry_after'])) {
            $delay = max($delay, (int) $result['retry_after']);
        }

        // Cap the delay: sleep() blocks the PHP worker (admin AJAX context)
        $delay = min($delay, 10);

        wgmbr_log_error('api_retry', 'Retrying API call (attempt ' . ($retry_count + 1) . '/' . $max_retries . ') after ' . $delay . ' seconds', array(
            'callback' => is_array($callback) ? $callback[1] : (string) $callback,
            'status_code' => $status_code
        ), 'warning');

        sleep($delay);
        $retry_count++;
    }

    return $result;
}

/**
 * Fetches a single page of reviews from Google My Business API
 *
 * @param string $access_token Access token
 * @param string $parent Parent location path
 * @param string|null $page_token Page token for pagination
 * @return array API response with reviews and nextPageToken
 */
function wgmbr_fetch_reviews_page($access_token, $parent, $page_token = null) {
    $params = array(
        'pageSize' => WGMBR_API_PAGE_SIZE,
        'orderBy' => WGMBR_API_SORT_ORDER
    );

    if ($page_token) {
        $params['pageToken'] = $page_token;
    }

    $api_url = add_query_arg($params, 'https://mybusiness.googleapis.com/v4/' . $parent . '/reviews');

    $response = wp_remote_get($api_url, array(
        'headers' => array(
            'Authorization' => 'Bearer ' . $access_token,
            'Content-Type' => 'application/json'
        ),
        'timeout' => WGMBR_API_TIMEOUT
    ));

    if (is_wp_error($response)) {
        return array(
            'error' => true,
            'message' => 'API connection error: ' . $response->get_error_message()
        );
    }

    $status_code = wp_remote_retrieve_response_code($response);
    $body = json_decode(wp_remote_retrieve_body($response), true);

    wgmbr_record_api_health($status_code, $body, 'mybusiness.googleapis.com');

    if ($status_code !== 200) {
        $diagnosis = wgmbr_diagnose_api_error($status_code, $body, 'mybusiness.googleapis.com');

        return array(
            'error' => true,
            // Actionable explanation (API disabled, access not approved yet…)
            'message' => $diagnosis['message'],
            'diagnosis' => $diagnosis['code'],
            'api_response' => $body,
            'status_code' => $status_code
        );
    }

    return array(
        'error' => false,
        'reviews' => isset($body['reviews']) ? $body['reviews'] : array(),
        'nextPageToken' => isset($body['nextPageToken']) ? $body['nextPageToken'] : null,
        'totalReviewCount' => isset($body['totalReviewCount']) ? $body['totalReviewCount'] : 0,
        'averageRating' => isset($body['averageRating']) ? $body['averageRating'] : 0
    );
}

/**
 * Fetches all reviews from Google My Business API with pagination
 *
 * @param string $access_token Access token
 * @param string $parent Parent location path
 * @param int $max_pages Maximum number of pages to fetch (safety limit)
 * @return array All reviews fetched; 'complete' is true only when every page
 *               was retrieved (required before deleting reviews removed on Google)
 */
function wgmbr_fetch_all_reviews_pages($access_token, $parent, $max_pages = 10) {
    $all_reviews = array();
    $next_page_token = null;
    $page_count = 0;
    $total_review_count = 0;
    $average_rating = 0;
    $partial = false;

    do {
        $page_count++;

        // Use retry wrapper for resilience
        $result = wgmbr_api_call_with_retry(
            'wgmbr_fetch_reviews_page',
            array($access_token, $parent, $next_page_token),
            2 // Max 2 retries
        );

        if (isset($result['error']) && $result['error']) {
            // Return error on first page, otherwise return what we have so far
            if ($page_count === 1) {
                wgmbr_log_error('api_fetch', 'Failed to fetch first page of reviews', $result);
                return $result;
            }

            wgmbr_log_error('api_fetch', 'Failed to fetch page ' . $page_count . ', returning partial results', $result, 'warning');
            $partial = true;
            break;
        }

        if (!empty($result['reviews'])) {
            $all_reviews = array_merge($all_reviews, $result['reviews']);
        }

        // Store metadata from first page
        if ($page_count === 1) {
            $total_review_count = $result['totalReviewCount'];
            $average_rating = $result['averageRating'];
        }

        $next_page_token = $result['nextPageToken'];

    } while ($next_page_token && $page_count < $max_pages);

    return array(
        'error' => false,
        'reviews' => $all_reviews,
        'total' => $total_review_count,
        'average_rating' => $average_rating,
        'pages_fetched' => $page_count,
        'complete' => !$partial && empty($next_page_token),
    );
}

/**
 * Fetches reviews from Google and synchronizes them (manual source)
 *
 * @deprecated 1.2.0 Use wgmbr_run_sync() (includes/sync.php)
 * @return array See wgmbr_run_sync()
 */
function wgmbr_fetch_reviews() {
    return wgmbr_run_sync('manual');
}

// ============================================================================
// OAUTH CALLBACK
// ============================================================================

/**
 * Completes the OAuth flow: checks the state (single use), then exchanges the
 * authorization code for tokens. Capability checks are up to the caller.
 *
 * @param string $received_state State sent back by Google
 * @param string $code Authorization code sent back by Google
 * @return string 'success', 'invalid_state', 'no_code' or 'token_exchange_failed'
 */
function wgmbr_complete_oauth($received_state, $code) {
    $stored = get_transient(wgmbr_oauth_state_key());
    $stored_state = (is_array($stored) && isset($stored['state'])) ? (string) $stored['state'] : '';
    $code_verifier = (is_array($stored) && isset($stored['verifier'])) ? (string) $stored['verifier'] : '';

    // Single-use: deleted whether it matches or not
    delete_transient(wgmbr_oauth_state_key());

    if (empty($received_state) || empty($stored_state) || empty($code_verifier) || !hash_equals($stored_state, $received_state)) {
        wgmbr_log_error('oauth_callback', 'Invalid state parameter - possible CSRF attack attempt');
        return 'invalid_state';
    }

    if (empty($code)) {
        return 'no_code';
    }

    if (!wgmbr_exchange_code_for_token($code, $code_verifier)) {
        return 'token_exchange_failed';
    }

    // Automatically fetch accounts and locations after authentication
    wgmbr_auto_fetch_accounts_and_locations();

    return 'success';
}

/**
 * Redirects to the settings page with the result of wgmbr_complete_oauth()
 *
 * @param string $result
 */
function wgmbr_redirect_after_oauth($result) {
    $query = $result === 'success' ? '&status=success&auto_fetch=1' : '&status=error&debug=' . rawurlencode($result) . '#wgmbr-card-oauth';
    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings' . $query));
    exit;
}

/**
 * Message of a failed connection, from the "debug" code in the settings URL
 *
 * @param string $code Result of wgmbr_complete_oauth()
 * @return string Empty for an unknown code
 */
function wgmbr_get_oauth_error_message($code) {
    $messages = array(
        'invalid_state' => __('This connection attempt has expired or was already used. Click the connection button again, then paste the new address within 10 minutes.', 'reviews-for-google-my-business'),
        'no_code' => __('Google did not send an authorization code. Start the connection again and approve the access.', 'reviews-for-google-my-business'),
        'token_exchange_failed' => __('Google refused the authorization code, or could not be reached. Start the connection again; if it still fails, check the Client ID, the Client Secret and the redirect URI.', 'reviews-for-google-my-business'),
    );

    return isset($messages[$code]) ? $messages[$code] : '';
}

/**
 * Manual end of the OAuth flow, when the server blocks the return from Google
 *
 * Some firewalls (ModSecurity) refuse the callback because its "scope"
 * parameter contains a URL. The admin pastes the blocked address in the
 * settings page: admin.js extracts the code and the state, the only values
 * sent here. Same state and PKCE checks as the regular callback.
 */
function wgmbr_manual_oauth_callback() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'), '', array('response' => 403));
    }

    check_admin_referer('wgmbr_manual_oauth', 'wgmbr_manual_oauth_nonce');

    $state = isset($_POST['wgmbr_oauth_state']) ? sanitize_text_field(wp_unslash($_POST['wgmbr_oauth_state'])) : '';
    $code = isset($_POST['wgmbr_oauth_code']) ? sanitize_text_field(wp_unslash($_POST['wgmbr_oauth_code'])) : '';

    wgmbr_redirect_after_oauth(wgmbr_complete_oauth($state, $code));
}
add_action('admin_post_wgmbr_manual_oauth', 'wgmbr_manual_oauth_callback');

/**
 * Handles OAuth callback from Google
 *
 * SECURITY NOTE: This function uses OAuth 2.0 state parameter for CSRF protection
 * instead of WordPress nonces. This is the industry-standard security mechanism
 * for OAuth flows as defined in RFC 6749.
 *
 * The state parameter serves the same purpose as a nonce:
 * - Generated randomly before redirecting to OAuth provider
 * - Stored server-side in a transient (10 min expiry)
 * - Validated on callback to prevent CSRF attacks
 * - Single-use (deleted after validation)
 *
 * This is more secure than a traditional nonce because:
 * 1. It's cryptographically random (64 hex characters)
 * 2. It's stored server-side, not in the URL
 * 3. It has a short expiry time
 * 4. It's validated before any OAuth token exchange
 *
 * Additional security measures:
 * - User must be logged in and have 'manage_options' capability
 * - All inputs are sanitized
 * - HTTPS is required for token exchange
 */
function wgmbr_handle_oauth_callback() {
    // Early return for performance - only process if this is an OAuth callback
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Early performance check, full security validation below
    if (!isset($_GET['wgmbr_auth'])) {
        return;
    }

    // SECURITY CHECK 1: User must be logged in with admin capabilities
    // This prevents unauthorized users from attempting OAuth callbacks
    if (!is_user_logged_in() || !current_user_can('manage_options')) {
        wp_die(
            esc_html__('Unauthorized access. You must be logged in as an administrator to complete OAuth authentication.', 'reviews-for-google-my-business'),
            esc_html__('Security Error', 'reviews-for-google-my-business'),
            array('response' => 403)
        );
    }

    // SECURITY CHECK 2: Validate OAuth state parameter (CSRF protection)
    // The state parameter is OAuth's equivalent of a nonce
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth state parameter validated below per RFC 6749
    $received_state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- OAuth code validated via state parameter and HTTPS token exchange
    $code = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';

    $result = wgmbr_complete_oauth($received_state, $code);

    if ($result === 'invalid_state') {
        wp_die(
            esc_html__('Security validation failed. The OAuth state parameter is invalid. This may indicate a CSRF attack or an expired authorization attempt.', 'reviews-for-google-my-business'),
            esc_html__('OAuth Security Error', 'reviews-for-google-my-business'),
            array('response' => 403)
        );
    }

    wgmbr_redirect_after_oauth($result);
}
// admin_init only: the redirect URI targets admin.php, so the callback never
// fires on front-end requests (the default init hook ran on every request)
add_action('admin_init', 'wgmbr_handle_oauth_callback', 5);

/**
 * Automatically fetches accounts and locations after OAuth
 */
function wgmbr_auto_fetch_accounts_and_locations() {
    // Clear caches to force fresh data
    delete_transient('wgmbr_accounts_cache');
    // Invalidate every location cache (account IDs are not known yet) by bumping
    // the version in their key: works with a persistent object cache too, where
    // transients are not stored in the options table. Old entries simply expire.
    update_option('wgmbr_locations_cache_version', (int) get_option('wgmbr_locations_cache_version', 1) + 1, false);

    $accounts_response = wgmbr_list_accounts();

    if (isset($accounts_response['error'])) {
        return;
    }

    $locations_data = array();

    if (isset($accounts_response['accounts']) && is_array($accounts_response['accounts'])) {
        foreach ($accounts_response['accounts'] as $account) {
            $account_id = $account['name'];
            $account_name = isset($account['accountName']) ? $account['accountName'] : $account['name'];

            // Fetch locations for this account
            $locations_response = wgmbr_list_locations($account_id);

            if (isset($locations_response['locations']) && is_array($locations_response['locations'])) {
                foreach ($locations_response['locations'] as $location) {
                    $locations_data[] = array(
                        'account_id' => $account_id,
                        'account_name' => $account_name,
                        'location_id' => $location['name'],
                        'location_title' => isset($location['title']) ? $location['title'] : 'Unnamed'
                    );
                }
            }
        }
    }

    // Save available locations
    update_option('wgmbr_available_locations', $locations_data, false);
}

// ============================================================================
// REVIEWS SYNCHRONIZATION TO CPT
// ============================================================================

/**
 * Mirrors the reviews returned by Google into the review CPT
 *
 * - New reviews are created, modified ones updated (compared on Google's
 *   updateTime), unchanged ones skipped without any DB write
 * - Reviewer photos: at most WGMBR_PHOTO_BATCH downloads per call, the rest is
 *   flagged pending and handled by the photo cron (see sync.php)
 * - When $complete is true (every page fetched), local reviews that no longer
 *   exist on Google are deleted. Job titles and categories of kept reviews are
 *   never touched.
 *
 * @param array $reviews Reviews from the Google API
 * @param bool $complete Whether $reviews is the full list of the location
 * @return array Counters: created, updated, unchanged, deleted, errors, photos_pending
 */
function wgmbr_sync_reviews_to_cpt($reviews, $complete = false) {
    global $wpdb;

    $stats = array(
        'created' => 0,
        'updated' => 0,
        'unchanged' => 0,
        'deleted' => 0,
        'errors' => 0,
        'photos_pending' => 0,
    );

    $reviews = is_array($reviews) ? $reviews : array();

    // All local reviews in ONE query (needed for updates and deletions)
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk lookup during sync, caching not appropriate
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT p.ID AS post_id, rid.meta_value AS review_id, ut.meta_value AS update_time
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} rid ON rid.post_id = p.ID AND rid.meta_key = %s
            LEFT JOIN {$wpdb->postmeta} ut ON ut.post_id = p.ID AND ut.meta_key = %s
            WHERE p.post_type = %s",
            '_wgmbr_review_id',
            '_wgmbr_update_time',
            'wgmbr_review'
        )
    );

    $existing = array();
    foreach ($rows as $row) {
        $existing[$row->review_id] = $row;
    }

    $seen = array();
    $photo_budget = WGMBR_PHOTO_BATCH;

    foreach ($reviews as $review) {
        $review_id = isset($review['reviewId']) ? (string) $review['reviewId'] :
                     (isset($review['name']) ? (string) $review['name'] : '');

        if ($review_id === '') {
            $stats['errors']++;
            continue;
        }

        $seen[$review_id] = true;
        $row = isset($existing[$review_id]) ? $existing[$review_id] : null;
        $update_time = isset($review['updateTime']) ? (string) $review['updateTime'] : '';

        // Unchanged on Google since the last sync: nothing to write
        if ($row && $update_time !== '' && $row->update_time === $update_time) {
            $stats['unchanged']++;
            continue;
        }

        $reviewer = isset($review['reviewer']) ? $review['reviewer'] : array();
        $reviewer_name = isset($reviewer['displayName']) ? (string) $reviewer['displayName'] : esc_html__('Anonymous', 'reviews-for-google-my-business');
        $photo_url = isset($reviewer['profilePhotoUrl']) ? (string) $reviewer['profilePhotoUrl'] : '';

        $star_rating = isset($review['starRating']) ? $review['starRating'] : 'STAR_RATING_UNSPECIFIED';
        $comment = wgmbr_clean_review_comment(isset($review['comment']) ? (string) $review['comment'] : '');
        $review_date = isset($review['createTime']) ? $review['createTime'] : current_time('mysql');

        $post_data = array(
            /* translators: %s: Reviewer name */
            'post_title'    => sprintf(esc_html__('Review by %s', 'reviews-for-google-my-business'), $reviewer_name),
            'post_content'  => $comment,
            'post_status'   => 'publish',
            'post_type'     => 'wgmbr_review',
            'post_date'     => wp_date('Y-m-d H:i:s', strtotime($review_date)),
        );

        if ($row) {
            $post_data['ID'] = (int) $row->post_id;
            $post_id = wp_update_post($post_data, true);
        } else {
            $post_id = wp_insert_post($post_data, true);
        }

        if (is_wp_error($post_id) || !$post_id) {
            $stats['errors']++;
            continue;
        }

        $row ? $stats['updated']++ : $stats['created']++;

        update_post_meta($post_id, '_wgmbr_review_id', $review_id);
        update_post_meta($post_id, '_wgmbr_reviewer_name', $reviewer_name);
        update_post_meta($post_id, '_wgmbr_rating', wgmbr_convert_star_rating($star_rating));
        update_post_meta($post_id, '_wgmbr_update_time', $update_time);

        // Job title is filled manually in the admin: initialize it, never reset it
        if (!$row) {
            update_post_meta($post_id, '_wgmbr_job', '');
        }

        // Reviewer photo
        if ($photo_url === '') {
            update_post_meta($post_id, '_wgmbr_reviewer_photo', '');
            delete_post_meta($post_id, '_wgmbr_photo_url');
            delete_post_meta($post_id, '_wgmbr_photo_pending');
            continue;
        }

        $previous_url = $row ? (string) get_post_meta($post_id, '_wgmbr_photo_url', true) : '';
        $has_local = $row && get_post_meta($post_id, '_wgmbr_reviewer_photo', true) !== '';

        if ($has_local && $previous_url === $photo_url) {
            continue;
        }

        update_post_meta($post_id, '_wgmbr_photo_url', $photo_url);
        // Re-download only when Google changed the photo (not after an upgrade
        // from a version that did not store the photo URL)
        $force = ($previous_url !== '' && $previous_url !== $photo_url);

        $local = '';
        if ($photo_budget > 0) {
            $photo_budget--;
            $local = wgmbr_download_profile_photo($photo_url, $review_id, $force);
        }

        if ($local !== '') {
            update_post_meta($post_id, '_wgmbr_reviewer_photo', $local);
            delete_post_meta($post_id, '_wgmbr_photo_pending');
        } else {
            update_post_meta($post_id, '_wgmbr_photo_pending', '1');
            $stats['photos_pending']++;
        }
    }

    // Mirror deletions, only from a complete, non-empty list (a partial fetch
    // or an unexpected empty response must never wipe the local reviews)
    if ($complete && !empty($seen)) {
        foreach ($existing as $review_id => $row) {
            if (!isset($seen[$review_id])) {
                // Photo file removed by the before_delete_post hook
                wp_delete_post((int) $row->post_id, true);
                $stats['deleted']++;
            }
        }
    }

    return $stats;
}
