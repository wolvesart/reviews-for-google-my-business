<?php
/**
 * Reviews for Google My Business - Synchronization
 *
 * One entry point (wgmbr_run_sync) shared by the manual "Sync" button, the
 * connection test and the automatic WP-Cron synchronization. Reviewer photos
 * are downloaded in small batches; the remainder is handled by a follow-up
 * cron event so a sync never exceeds the PHP time limit.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WGMBR_CRON_HOOK', 'wgmbr_cron_sync');
define('WGMBR_CRON_PHOTOS_HOOK', 'wgmbr_cron_photos');
define('WGMBR_PHOTO_BATCH', 20);
define('WGMBR_PHOTO_MAX_ATTEMPTS', 3);
define('WGMBR_DEFAULT_SYNC_FREQUENCY', 'daily');
define('WGMBR_SYNC_FREQUENCIES', array('off', 'twicedaily', 'daily', 'weekly'));

// ============================================================================
// SCHEDULING
// ============================================================================

/**
 * Get the automatic sync frequency, validated against the safelist
 *
 * @return string One of WGMBR_SYNC_FREQUENCIES
 */
function wgmbr_get_sync_frequency() {
    $frequency = get_option('wgmbr_sync_frequency', WGMBR_DEFAULT_SYNC_FREQUENCY);

    return in_array($frequency, WGMBR_SYNC_FREQUENCIES, true) ? $frequency : WGMBR_DEFAULT_SYNC_FREQUENCY;
}

/**
 * (Re)schedule the automatic sync according to the saved frequency
 */
function wgmbr_schedule_sync() {
    wp_clear_scheduled_hook(WGMBR_CRON_HOOK);

    $frequency = wgmbr_get_sync_frequency();
    if ($frequency === 'off') {
        return;
    }

    // First run shortly after, not during the request that saved the setting
    wp_schedule_event(time() + 10 * MINUTE_IN_SECONDS, $frequency, WGMBR_CRON_HOOK);
}

/**
 * Keep the schedule in line with the setting
 * Covers plugin updates (the activation hook does not run on update)
 */
function wgmbr_ensure_sync_scheduled() {
    $frequency = wgmbr_get_sync_frequency();
    $current = wp_get_schedule(WGMBR_CRON_HOOK);

    if ($frequency === 'off') {
        if ($current !== false) {
            wp_clear_scheduled_hook(WGMBR_CRON_HOOK);
        }
        return;
    }

    if ($current !== $frequency) {
        wgmbr_schedule_sync();
    }
}
add_action('admin_init', 'wgmbr_ensure_sync_scheduled');

/**
 * Remove every scheduled event of the plugin (deactivation)
 */
function wgmbr_unschedule_all() {
    wp_clear_scheduled_hook(WGMBR_CRON_HOOK);
    wp_clear_scheduled_hook(WGMBR_CRON_PHOTOS_HOOK);
}

/**
 * Automatic sync (WP-Cron callback)
 */
function wgmbr_cron_sync_callback() {
    wgmbr_run_sync('auto');
}
add_action(WGMBR_CRON_HOOK, 'wgmbr_cron_sync_callback');

// ============================================================================
// SYNCHRONIZATION
// ============================================================================

/**
 * Whether the plugin is connected to Google and a location is selected
 *
 * @return bool
 */
function wgmbr_is_sync_ready() {
    return WGMBR_ACCOUNT_ID && WGMBR_LOCATION_ID
        && (get_option('wgmbr_refresh_token') || get_option('wgmbr_access_token'));
}

/**
 * Fetch all reviews from Google and mirror them into the review CPT
 *
 * @param string $source 'manual' (admin button/test) or 'auto' (WP-Cron)
 * @return array {
 *     @type bool   $error         Whether the sync failed
 *     @type string $message       Error message (on failure)
 *     @type array  $api_response  Google error payload (on API failure)
 *     @type int    $reviews_count Number of reviews returned by Google
 *     @type array  $stats         created/updated/unchanged/deleted/errors/photos_pending
 * }
 */
function wgmbr_run_sync($source = 'manual') {
    if (!wgmbr_is_sync_ready()) {
        return array(
            'error' => true,
            'message' => esc_html__('Google My Business API is not authenticated. Please configure OAuth from the GMB Reviews page in the admin.', 'reviews-for-google-my-business'),
        );
    }

    // Lock: a manual sync and the cron must never run at the same time
    if (get_transient('wgmbr_sync_lock')) {
        return array(
            'error' => true,
            'message' => esc_html__('A synchronization is already running. Please try again in a few minutes.', 'reviews-for-google-my-business'),
        );
    }
    set_transient('wgmbr_sync_lock', time(), 15 * MINUTE_IN_SECONDS);

    try {
        if (function_exists('set_time_limit')) {
            // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Large syncs need more than the default 30s
            @set_time_limit(300);
        }

        $result = wgmbr_do_sync();
    } finally {
        delete_transient('wgmbr_sync_lock');
    }

    wgmbr_record_sync($source, $result);

    if ($result['error'] && $source === 'auto') {
        // 'api_error' context sends a (throttled) email to the site admin
        wgmbr_log_error('api_error', 'Automatic synchronization failed: ' . $result['message']);
    }

    return $result;
}

/**
 * Sync worker (no lock, no status recording): use wgmbr_run_sync()
 *
 * @return array See wgmbr_run_sync()
 */
function wgmbr_do_sync() {
    $access_token = wgmbr_get_valid_access_token();

    if (!$access_token) {
        return array(
            'error' => true,
            // Raw text: every screen escapes it, or inserts it as text
            'message' => wgmbr_get_token_failure_message(),
        );
    }

    // Profile links used by the badge ("Write a review", Google Maps page)
    wgmbr_maybe_refresh_location_links($access_token);

    $parent = WGMBR_ACCOUNT_ID . '/' . WGMBR_LOCATION_ID;
    $fetched = wgmbr_fetch_all_reviews_pages($access_token, $parent, WGMBR_API_MAX_PAGES);

    if (!empty($fetched['error'])) {
        return $fetched;
    }

    $stats = wgmbr_sync_reviews_to_cpt($fetched['reviews'], $fetched['complete']);

    // Google's own figures include ratings without a comment
    update_option('wgmbr_google_stats', array(
        'average_rating' => (float) $fetched['average_rating'],
        'total' => (int) $fetched['total'],
        'time' => time(),
    ), false);

    delete_transient('wgmbr_avg_rating_cache');

    if ($stats['photos_pending'] > 0) {
        wgmbr_schedule_photo_batch();
    }

    return array(
        'error' => false,
        'reviews_count' => count($fetched['reviews']),
        'complete' => $fetched['complete'],
        'stats' => $stats,
    );
}

/**
 * Store the outcome of the last sync (displayed in the admin)
 *
 * @param string $source 'manual' or 'auto'
 * @param array $result wgmbr_run_sync() result
 */
function wgmbr_record_sync($source, $result) {
    update_option('wgmbr_last_sync', array(
        'time' => time(),
        'source' => ($source === 'auto') ? 'auto' : 'manual',
        'error' => !empty($result['error']),
        'message' => !empty($result['error']) ? (string) $result['message'] : '',
        'reviews_count' => isset($result['reviews_count']) ? (int) $result['reviews_count'] : 0,
        'stats' => isset($result['stats']) ? $result['stats'] : array(),
    ), false);
}

// ============================================================================
// REVIEWER PHOTOS (BATCHED)
// ============================================================================

/**
 * Schedule a follow-up photo batch if none is pending
 */
function wgmbr_schedule_photo_batch() {
    if (!wp_next_scheduled(WGMBR_CRON_PHOTOS_HOOK)) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, WGMBR_CRON_PHOTOS_HOOK);
    }
}

/**
 * Download a batch of pending reviewer photos
 *
 * @param int $limit Maximum number of downloads
 * @return int Number of photos still pending
 */
function wgmbr_download_pending_photos($limit = WGMBR_PHOTO_BATCH) {
    $query = new WP_Query(array(
        'post_type' => 'wgmbr_review',
        'post_status' => 'any',
        'posts_per_page' => $limit,
        'fields' => 'ids',
        'no_found_rows' => false,
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Small flag lookup, limited batch
        'meta_key' => '_wgmbr_photo_pending',
    ));

    $done = 0;

    foreach ($query->posts as $post_id) {
        $url = get_post_meta($post_id, '_wgmbr_photo_url', true);
        $review_id = get_post_meta($post_id, '_wgmbr_review_id', true);
        $local = ($url && $review_id) ? wgmbr_download_profile_photo($url, $review_id, true) : '';

        if ($local !== '') {
            update_post_meta($post_id, '_wgmbr_reviewer_photo', $local);
            delete_post_meta($post_id, '_wgmbr_photo_pending');
            delete_post_meta($post_id, '_wgmbr_photo_attempts');
            $done++;
            continue;
        }

        // Give up after a few failures: the card shows the initial instead
        $attempts = (int) get_post_meta($post_id, '_wgmbr_photo_attempts', true) + 1;
        if ($attempts >= WGMBR_PHOTO_MAX_ATTEMPTS || !$url) {
            delete_post_meta($post_id, '_wgmbr_photo_pending');
            delete_post_meta($post_id, '_wgmbr_photo_attempts');
            $done++;
        } else {
            update_post_meta($post_id, '_wgmbr_photo_attempts', $attempts);
        }
    }

    return max(0, (int) $query->found_posts - $done);
}

/**
 * Photo batch (WP-Cron callback): chains itself until no photo is pending
 */
function wgmbr_cron_photos_callback() {
    if (wgmbr_download_pending_photos(WGMBR_PHOTO_BATCH) > 0) {
        wgmbr_schedule_photo_batch();
    }
}
add_action(WGMBR_CRON_PHOTOS_HOOK, 'wgmbr_cron_photos_callback');

// ============================================================================
// ADMIN DISPLAY
// ============================================================================

/**
 * Human-readable status of the last and next synchronizations
 *
 * @return string HTML (escaped)
 */
function wgmbr_get_sync_status_html() {
    $last = get_option('wgmbr_last_sync');
    $status = ''; // Last result, as a small notice (a block: shown above the lines)
    $lines = array();

    if (is_array($last) && !empty($last['time'])) {
        $ago = human_time_diff((int) $last['time'], time());
        $source = ($last['source'] === 'auto')
            ? esc_html__('automatic', 'reviews-for-google-my-business')
            : esc_html__('manual', 'reviews-for-google-my-business');

        if (!empty($last['error'])) {
            $status = '<span class="gmb-notice is-small error gmb-sync-status is-error">' . sprintf(
                /* translators: 1: time ago (e.g. "2 hours"), 2: "automatic" or "manual", 3: error message */
                esc_html__('Last synchronization %1$s ago (%2$s) failed: %3$s', 'reviews-for-google-my-business'),
                esc_html($ago),
                $source,
                esc_html($last['message'])
            ) . '</span>';
        } else {
            $stats = wp_parse_args(is_array($last['stats']) ? $last['stats'] : array(), array('created' => 0, 'updated' => 0, 'deleted' => 0));
            $status = '<span class="gmb-notice is-small success gmb-sync-status is-success">' . sprintf(
                /* translators: 1: time ago (e.g. "2 hours"), 2: "automatic" or "manual", 3: new reviews, 4: updated reviews, 5: removed reviews */
                esc_html__('Last synchronization %1$s ago (%2$s): %3$d new, %4$d updated, %5$d removed', 'reviews-for-google-my-business'),
                esc_html($ago),
                $source,
                absint($stats['created']),
                absint($stats['updated']),
                absint($stats['deleted'])
            ) . '</span>';
        }
    } else {
        $lines[] = esc_html__('No synchronization yet.', 'reviews-for-google-my-business');
    }

    $next = wp_next_scheduled(WGMBR_CRON_HOOK);
    if ($next) {
        $lines[] = sprintf(
            /* translators: %s: date and time of the next automatic synchronization */
            esc_html__('Next automatic synchronization: %s', 'reviews-for-google-my-business'),
            esc_html(wp_date(get_option('date_format') . ' ' . get_option('time_format'), $next))
        );
    } else {
        $lines[] = esc_html__('Automatic synchronization is disabled.', 'reviews-for-google-my-business');
    }

    return $status . implode('<br>', $lines);
}

/**
 * Short line next to the sync button of the reviews page:
 * "Last synchronization 2 hours ago" (details stay in the Configuration tab)
 *
 * @return string Plain text, empty before the first synchronization
 */
function wgmbr_get_last_sync_label() {
    $last = get_option('wgmbr_last_sync');
    if (!is_array($last) || empty($last['time'])) {
        return '';
    }

    return sprintf(
        /* translators: %s: time ago, e.g. "2 hours" */
        !empty($last['error'])
            ? __('Last synchronization %s ago failed', 'reviews-for-google-my-business')
            : __('Last synchronization %s ago', 'reviews-for-google-my-business'),
        human_time_diff((int) $last['time'], time())
    );
}

/**
 * Save the automatic sync frequency (admin-post)
 */
function wgmbr_save_sync_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have sufficient permissions.', 'reviews-for-google-my-business'), '', array('response' => 403));
    }

    check_admin_referer('wgmbr_save_sync_settings', 'wgmbr_sync_nonce');

    $frequency = isset($_POST['wgmbr_sync_frequency']) ? sanitize_key(wp_unslash($_POST['wgmbr_sync_frequency'])) : '';

    if (in_array($frequency, WGMBR_SYNC_FREQUENCIES, true)) {
        update_option('wgmbr_sync_frequency', $frequency);
        wgmbr_schedule_sync();
    }

    wp_safe_redirect(admin_url('admin.php?page=wgmbr-settings&status=sync_saved') . '#wgmbr-auto-sync');
    exit;
}
add_action('admin_post_wgmbr_save_sync_settings', 'wgmbr_save_sync_settings');
