<?php
/**
 * Reviews for Google My Business - Shortcode and HTML display
 * Shortcode [wgmbr_reviews id="N"] and rendering functions
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// FRONTEND ASSETS
// ============================================================================

/**
 * Load the frontend files a widget needs. Called by each shortcode of the
 * page: common files load once, layout files only for the layouts in use
 * (Swiper for the slider, the "Show more" script for grid, masonry and list).
 *
 * @param array $settings Resolved widget settings
 */
function wgmbr_enqueue_frontend_assets($settings) {
    $layout = $settings['layout'];

    wp_enqueue_style(
        'wgmbr-frontend-styles',
        WGMBR_PLUGIN_URL . 'assets/css/frontend.css',
        array(),
        wgmbr_asset_version('assets/css/frontend.css')
    );

    // app.js: review modal (cards and badge) + "Read more" detection
    wp_enqueue_script(
        'wgmbr-frontend-app',
        WGMBR_PLUGIN_URL . 'assets/js/app.js',
        array(),
        wgmbr_asset_version('assets/js/app.js'),
        // Footer + defer: never blocks the page rendering
        array('in_footer' => true, 'strategy' => 'defer')
    );

    if ($layout === 'slider') {
        wp_enqueue_style(
            'wgmbr-slider-styles',
            WGMBR_PLUGIN_URL . 'assets/css/slider.css',
            array('wgmbr-frontend-styles'),
            wgmbr_asset_version('assets/css/slider.css')
        );

        if (!wp_script_is('wgmbr-frontend-slider', 'enqueued')) {
            wp_enqueue_script(
                'wgmbr-frontend-slider',
                WGMBR_PLUGIN_URL . 'assets/js/slider.js',
                array('wgmbr-frontend-app'),
                wgmbr_asset_version('assets/js/slider.js'),
                array('in_footer' => true, 'strategy' => 'defer')
            );

            // Screen reader messages of the carousel ({{index}} and {{slidesLength}}
            // are replaced by Swiper and must be kept as-is in translations)
            wp_localize_script('wgmbr-frontend-slider', 'wgmbrSlider', wgmbr_slider_i18n());
        }
    }

    // "Show more": grid, masonry, list, and the window of the badge
    $has_show_more = in_array($layout, array('grid', 'masonry', 'list'), true)
        || ($layout === 'badge' && !wgmbr_badge_opens_google($settings));

    if ($has_show_more && !wp_script_is('wgmbr-frontend-show-more', 'enqueued')) {
        wp_enqueue_script(
            'wgmbr-frontend-show-more',
            WGMBR_PLUGIN_URL . 'assets/js/show-more.js',
            array('wgmbr-frontend-app'),
            wgmbr_asset_version('assets/js/show-more.js'),
            array('in_footer' => true, 'strategy' => 'defer')
        );

        wp_localize_script('wgmbr-frontend-show-more', 'wgmbrFront', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'i18n' => array(
                'loading' => esc_html__('Loading...', 'reviews-for-google-my-business'),
                'error' => esc_html__('Unable to load more reviews. Please try again.', 'reviews-for-google-my-business'),
            ),
        ));
    }

    // The review modal is shared by every widget of the page: printed once
    if (!has_action('wp_footer', 'wgmbr_print_review_modal')) {
        add_action('wp_footer', 'wgmbr_print_review_modal');
    }
}

/**
 * Screen reader messages of the slider (wp_localize_script → wgmbrSlider)
 *
 * @return array
 */
function wgmbr_slider_i18n() {
    return array(
        'i18n' => array(
            'carousel' => __('carousel', 'reviews-for-google-my-business'),
            'slide' => __('review', 'reviews-for-google-my-business'),
            /* translators: keep {{index}} and {{slidesLength}} unchanged */
            'slideLabel' => __('Review {{index}} of {{slidesLength}}', 'reviews-for-google-my-business'),
            /* translators: keep {{index}} unchanged */
            'bullet' => __('Go to review {{index}}', 'reviews-for-google-my-business'),
            'prev' => __('Previous review', 'reviews-for-google-my-business'),
            'next' => __('Next review', 'reviews-for-google-my-business'),
            'first' => __('This is the first review', 'reviews-for-google-my-business'),
            'last' => __('This is the last review', 'reviews-for-google-my-business'),
        ),
    );
}

/**
 * Review modal (one per page, filled by app.js when it opens)
 */
function wgmbr_print_review_modal() {
    ?>
    <div class="gmb-review-modal" id="gmb-review-modal">
        <div class="gmb-modal-overlay"></div>
        <div class="gmb-modal-content" role="dialog" aria-modal="true" tabindex="-1"
             aria-label="<?php esc_attr_e('Review', 'reviews-for-google-my-business'); ?>">
            <button type="button" class="gmb-modal-close" aria-label="<?php esc_attr_e('Close', 'reviews-for-google-my-business'); ?>">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                </svg>
            </button>

            <div class="gmb-modal-body"></div>
        </div>
    </div>
    <?php
}

// ============================================================================
// SHORTCODE
// ============================================================================

/**
 * [wgmbr_reviews id="N"]: displays a saved widget (the default widget
 * without id). The 1.x attributes limit, category, order and show_summary
 * still work and take precedence over the widget settings.
 *
 * @param array $atts Shortcode attributes
 * @return string Reviews HTML
 */
function wgmbr_reviews_shortcode($atts) {
    $atts = shortcode_atts(array(
        'id' => null,
        'limit' => null,
        'category' => null,  // Category slug(s), comma separated; "" = reviews without category
        'show_summary' => null,
        'order' => null,  // 'recent' or 'random'
    ), $atts, 'wgmbr_reviews');

    $settings = wgmbr_resolve_widget_settings($atts);

    // Unknown widget id: a hint for administrators, nothing for visitors
    if ($settings === null) {
        if (!current_user_can('manage_options')) {
            return '';
        }

        return sprintf(
            '<div class="gmb-notice warning"><p>%s</p></div>',
            /* translators: %d: widget ID */
            esc_html(sprintf(__('Google reviews: widget #%d does not exist (anymore). Check the shortcode in the plugin\'s Widgets tab.', 'reviews-for-google-my-business'), absint($atts['id'])))
        );
    }

    // If not authenticated and no reviews exist: setup hint for administrators
    // only, nothing for visitors (an admin message must never show publicly)
    // (review count first: it is cached, the token option is not autoloaded)
    if (wgmbr_get_total_reviews_count() === 0 && !get_option('wgmbr_access_token')) {
        if (!current_user_can('manage_options')) {
            return '';
        }

        $admin_url = admin_url('admin.php?page=wgmbr-settings');
        return sprintf(
            '<div class="gmb-notice warning">
                <p>
                    <strong>%s</strong><br>
                    %s <a href="%s" style="text-decoration: underline;">%s</a>
                </p>
            </div>',
            esc_html__('Google My Business API is not authenticated.', 'reviews-for-google-my-business'),
            esc_html__('Please configure OAuth from the', 'reviews-for-google-my-business'),
            esc_url($admin_url),
            esc_html__('GMB Reviews page in the admin', 'reviews-for-google-my-business')
        );
    }

    wgmbr_enqueue_frontend_assets($settings);

    return wgmbr_render_widget($settings);
}
add_shortcode('wgmbr_reviews', 'wgmbr_reviews_shortcode');

/**
 * HTML of a widget (shortcode and admin preview)
 *
 * @param array $settings Resolved settings (see wgmbr_resolve_widget_settings)
 * @param bool $is_preview Admin preview: "Show more" is not wired
 * @return string
 */
function wgmbr_render_widget($settings, $is_preview = false) {
    $layout = $settings['layout'];
    $limit = (int) $settings['limit'];
    $has_more = false;

    if (in_array($layout, array('grid', 'masonry', 'list'), true)) {
        // First batch only, the next ones load on demand: the "Show more"
        // button shows as long as reviews remain within the widget limit
        $result = wgmbr_query_widget_reviews($settings, min((int) $settings['initial'], $limit));
        $has_more = count($result['reviews']) < $limit && $result['found'] > count($result['reviews']);
    } elseif ($layout === 'badge' && wgmbr_badge_opens_google($settings)) {
        // Badge that opens the Google profile: no review on the page at all
        $result = array('reviews' => array(), 'found' => 0);
    } elseif ($layout === 'badge') {
        // Badge window: its reviews are written in the page even if the
        // window never opens, so only the first batch; "Show more" loads the rest
        $result = wgmbr_query_widget_reviews($settings, min(WGMBR_BADGE_BATCH, $limit));
        $has_more = count($result['reviews']) < $limit && $result['found'] > count($result['reviews']);
    } else {
        // Slider: no "Show more", no total needed
        $result = wgmbr_query_widget_reviews($settings, $limit, array(), false);
    }

    $data = array(
        'settings' => $settings,
        'reviews' => $result['reviews'],
        'summary' => wgmbr_get_rating_summary(),
        'has_more' => $has_more,
        'is_preview' => $is_preview,
    );

    ob_start();
    require WGMBR_PLUGIN_DIR . 'templates/reviews-display.php';
    return ob_get_clean();
}

// ============================================================================
// FONCTIONS UTILITAIRES
// ============================================================================

/**
 * Accessible text for a star rating ("Rated 4.5 out of 5")
 * Used as aria-label of the .gmb-stars container (role="img"): the star
 * spans themselves are purely visual
 *
 * @param float $rating Rating (0-5)
 * @return string Plain text (escape on output)
 */
function wgmbr_get_rating_label($rating) {
    $rating = (float) $rating;
    $decimals = (floor($rating) == $rating) ? 0 : 1;

    /* translators: %s: rating, e.g. "4" or "4.8" */
    return sprintf(__('Rated %s out of 5', 'reviews-for-google-my-business'), number_format_i18n($rating, $decimals));
}

/**
 * Generate stars HTML
 */
function wgmbr_render_stars($rating) {
    $full_stars = floor($rating);
    $half_star = ($rating - $full_stars) >= 0.5;
    $empty_stars = 5 - $full_stars - ($half_star ? 1 : 0);

    $html = '';

    for ($i = 0; $i < $full_stars; $i++) {
        $html .= '<span class="gmb-star gmb-star-full"></span>';
    }

    if ($half_star) {
        $html .= '<span class="gmb-star gmb-star-half"></span>';
    }

    for ($i = 0; $i < $empty_stars; $i++) {
        $html .= '<span class="gmb-star gmb-star-empty"></span>';
    }

    return $html;
}

/**
 * Review cards of the grid, masonry and list layouts (card wrapped with its
 * post ID). Shared between the shortcode and the "Show more" AJAX endpoint.
 *
 * @param array $reviews Parsed review objects
 * @param bool $is_modal Full text, no "Read more" (badge modal)
 * @return string HTML (escaped in templates/review-card.php)
 */
function wgmbr_render_review_items($reviews, $is_modal = false) {
    ob_start();

    foreach ($reviews as $wgmbr_review) {
        $wgmbr_is_modal = $is_modal;
        $wgmbr_parsed_item = $wgmbr_review;
        ?>
        <div class="gmb-review-item" data-post-id="<?php echo absint($wgmbr_review->post_id); ?>">
            <?php include WGMBR_PLUGIN_DIR . 'templates/review-card.php'; ?>
        </div>
        <?php
    }

    return ob_get_clean();
}

// ============================================================================
// AJAX: "SHOW MORE" (GRID, MASONRY, LIST, BADGE WINDOW)
// ============================================================================

/**
 * AJAX handler for the "Show more" button
 *
 * Public read-only endpoint: it only returns already-public review content
 * (same data as the shortcode output), performs no state change and requires
 * no capability. No nonce on purpose: pages embedding the shortcode are
 * typically served from page cache longer than a nonce lifetime, which would
 * break the button. The filters come from the saved widget; the only inputs
 * are the widget ID, the shortcode attributes and the IDs already shown.
 * The attributes are signed when the page is rendered (no expiry, see
 * wgmbr_sign_widget_overrides): a visitor cannot send other ones to read
 * reviews the widget does not display.
 */
function wgmbr_load_more_reviews_ajax() {
    // phpcs:disable WordPress.Security.NonceVerification.Missing -- Read-only public endpoint, see docblock
    $atts = array('id' => isset($_POST['widget']) ? absint(wp_unslash($_POST['widget'])) : 0);

    foreach (array('limit', 'order', 'category', 'show_summary') as $key) {
        if (isset($_POST['atts'][$key]) && is_scalar($_POST['atts'][$key])) {
            $atts[$key] = sanitize_text_field(wp_unslash($_POST['atts'][$key]));
        }
    }

    // SANITIZE: IDs of reviews already displayed (positive integers only)
    $exclude = array();
    if (isset($_POST['exclude']) && is_array($_POST['exclude'])) {
        $exclude = array_values(array_filter(array_map('absint', wp_unslash($_POST['exclude']))));
    }

    $signature = isset($_POST['sig']) && is_scalar($_POST['sig']) ? sanitize_text_field(wp_unslash($_POST['sig'])) : '';
    // phpcs:enable WordPress.Security.NonceVerification.Missing

    $settings = wgmbr_resolve_widget_settings($atts);
    if ($settings === null) {
        wp_send_json_error(array('message' => 'Unknown widget'), 404);
    }

    // VALIDATE: the attributes must be the ones written in the shortcode
    if (!empty($settings['overrides'])
        && !hash_equals(wgmbr_sign_widget_overrides($settings['widget_id'], $settings['overrides']), $signature)) {
        wp_send_json_error(array('message' => 'Invalid attributes'), 403);
    }

    $limit = (int) $settings['limit'];
    $shown = count($exclude);

    // VALIDATE: never serve more than the widget limit
    if ($shown >= $limit) {
        wp_send_json_success(array('html' => '', 'has_more' => false));
    }

    // The badge window loads fixed batches of full reviews (no "Read more")
    $is_badge = ($settings['layout'] === 'badge');
    $batch = $is_badge ? WGMBR_BADGE_BATCH : (int) $settings['initial'];

    $result = wgmbr_query_widget_reviews($settings, min($batch, $limit - $shown), $exclude);
    $fetched = count($result['reviews']);

    wp_send_json_success(array(
        'html' => wgmbr_render_review_items($result['reviews'], $is_badge),
        'has_more' => ($shown + $fetched) < $limit && $result['found'] > $fetched,
    ));
}

add_action('wp_ajax_wgmbr_load_more_reviews', 'wgmbr_load_more_reviews_ajax');
add_action('wp_ajax_nopriv_wgmbr_load_more_reviews', 'wgmbr_load_more_reviews_ajax');
