<?php
/**
 * Reviews for Google My Business - Saved widgets
 *
 * A widget groups the content (which reviews), the layout and the style of a
 * reviews block. Each one has its own shortcode, [wgmbr_reviews id="N"].
 * [wgmbr_reviews] without id shows the default widget, created from the
 * settings of the plugin versions before 1.3.0 (see wgmbr_get_default_widget_id).
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// STORAGE
// ============================================================================

/**
 * Widgets are private posts: never public, no admin screen of their own
 * (they are edited in the plugin's Widgets tab)
 */
function wgmbr_register_widget_post_type() {
    register_post_type('wgmbr_widget', array(
        'labels' => array(
            'name' => __('Review widgets', 'reviews-for-google-my-business'),
            'singular_name' => __('Review widget', 'reviews-for-google-my-business'),
        ),
        'public' => false,
        'show_ui' => false,
        'show_in_rest' => false,
        'rewrite' => false,
        'query_var' => false,
        'supports' => array('title'),
        // Widgets are managed in the plugin only: every capability is mapped to
        // manage_options, so editors cannot rename or delete them (e.g. through
        // XML-RPC, which does not look at show_ui)
        'capability_type' => 'post',
        'capabilities' => array(
            'edit_posts' => 'manage_options',
            'edit_others_posts' => 'manage_options',
            'edit_published_posts' => 'manage_options',
            'edit_private_posts' => 'manage_options',
            'publish_posts' => 'manage_options',
            'delete_posts' => 'manage_options',
            'delete_others_posts' => 'manage_options',
            'delete_published_posts' => 'manage_options',
            'delete_private_posts' => 'manage_options',
            'read_private_posts' => 'manage_options',
            'create_posts' => 'manage_options',
        ),
        'map_meta_cap' => true,
    ));
}
add_action('init', 'wgmbr_register_widget_post_type', 0);

/**
 * Available layouts, in the order of the layout picker
 *
 * @return string[]
 */
function wgmbr_widget_layouts() {
    return array('grid', 'masonry', 'slider', 'list', 'badge');
}

/**
 * Settings of a new widget
 *
 * @return array
 */
function wgmbr_widget_defaults() {
    $colors = WGMBR_DEFAULT_COLORS;

    return array(
        // Content
        'limit' => 12,
        'categories' => array(),
        'order' => 'recent',
        'show_summary' => true,

        // Layout
        'layout' => 'grid',
        'columns' => 3,
        'columns_mobile' => 1,
        'initial' => 6,
        'badge_click' => 'modal',
        'badge_logo' => true,
        'summary_logo' => false, // Google logo in front of the summary (grid, masonry, slider, list)
        'badge_review_button' => true,

        // Style
        'color_star' => $colors['star'],
        'color_card_bg' => $colors['card_bg'],
        'color_text_primary' => $colors['text_primary'],
        'color_text_resume' => $colors['text_resume'],
        'color_accent' => $colors['accent'],
        'color_show_more' => $colors['show_more'],
        'radius' => WGMBR_DEFAULT_CARD_RADIUS,
    );
}

/**
 * Style settings only (the "Reset style" button of the editor)
 *
 * @return string[]
 */
function wgmbr_widget_style_keys() {
    return array('color_star', 'color_card_bg', 'color_text_primary', 'color_text_resume', 'color_accent', 'color_show_more', 'radius');
}

/**
 * Validate a full set of widget settings (from the editor form or the
 * database). Unknown keys are dropped, every value is bounded or safelisted.
 *
 * @param array $raw Unslashed values
 * @return array Complete, valid settings
 */
function wgmbr_sanitize_widget_settings($raw) {
    $defaults = wgmbr_widget_defaults();
    $raw = is_array($raw) ? $raw : array();
    $clean = array();

    $int = function ($key, $min, $max) use ($raw, $defaults) {
        if (!isset($raw[$key]) || $raw[$key] === '' || !is_scalar($raw[$key])) {
            return $defaults[$key];
        }
        return max($min, min($max, absint($raw[$key])));
    };

    $bool = function ($key) use ($raw, $defaults) {
        if (!isset($raw[$key])) {
            return $defaults[$key];
        }
        return filter_var($raw[$key], FILTER_VALIDATE_BOOLEAN);
    };

    $pick = function ($key, $allowed) use ($raw, $defaults) {
        $value = isset($raw[$key]) && is_scalar($raw[$key]) ? sanitize_key((string) $raw[$key]) : '';
        return in_array($value, $allowed, true) ? $value : $defaults[$key];
    };

    // Content
    $clean['limit'] = $int('limit', 1, WGMBR_DEFAULT_REVIEW_LIMIT);
    $clean['categories'] = array();
    if (isset($raw['categories']) && is_array($raw['categories'])) {
        $clean['categories'] = array_values(array_unique(array_filter(array_map(function ($slug) {
            return is_scalar($slug) ? sanitize_title((string) $slug) : '';
        }, $raw['categories']))));
    }
    $clean['order'] = $pick('order', array('recent', 'random'));
    $clean['show_summary'] = $bool('show_summary');

    // Layout
    $clean['layout'] = $pick('layout', wgmbr_widget_layouts());
    $clean['columns'] = $int('columns', 1, 4);
    $clean['columns_mobile'] = $int('columns_mobile', 1, 2);
    $clean['initial'] = $int('initial', 1, WGMBR_DEFAULT_REVIEW_LIMIT);
    $clean['badge_click'] = $pick('badge_click', array('modal', 'google'));
    $clean['badge_logo'] = $bool('badge_logo');
    $clean['summary_logo'] = $bool('summary_logo');
    $clean['badge_review_button'] = $bool('badge_review_button');

    // Style
    foreach (array('color_star', 'color_card_bg', 'color_text_primary', 'color_text_resume', 'color_accent', 'color_show_more') as $key) {
        $color = isset($raw[$key]) && is_scalar($raw[$key]) ? sanitize_hex_color((string) $raw[$key]) : null;
        $clean[$key] = $color ? strtoupper($color) : $defaults[$key];
    }
    $clean['radius'] = $int('radius', 0, 100);

    return $clean;
}

/**
 * Settings of a saved widget (complete, validated)
 *
 * @param int $widget_id
 * @return array|null Null when the post is not a widget
 */
function wgmbr_get_widget_settings($widget_id) {
    $post = get_post($widget_id);

    if (!$post || $post->post_type !== 'wgmbr_widget' || $post->post_status === 'trash') {
        return null;
    }

    return wgmbr_sanitize_widget_settings(get_post_meta($post->ID, '_wgmbr_widget_settings', true));
}

/**
 * Create or update a widget
 *
 * @param int $widget_id 0 to create one
 * @param string $name
 * @param array $settings Raw settings (validated here)
 * @return int|WP_Error Widget ID
 */
function wgmbr_save_widget($widget_id, $name, $settings) {
    $name = sanitize_text_field($name);
    if ($name === '') {
        $name = __('Untitled widget', 'reviews-for-google-my-business');
    }

    $postarr = array(
        'post_type' => 'wgmbr_widget',
        'post_status' => 'publish',
        'post_title' => $name,
    );

    if ($widget_id) {
        $postarr['ID'] = $widget_id;
        $result = wp_update_post($postarr, true);
    } else {
        $result = wp_insert_post($postarr, true);
    }

    if (is_wp_error($result)) {
        return $result;
    }

    update_post_meta($result, '_wgmbr_widget_settings', wgmbr_sanitize_widget_settings($settings));

    return (int) $result;
}

/**
 * All widgets, default widget first
 *
 * @return WP_Post[]
 */
function wgmbr_get_widgets() {
    $default_id = wgmbr_get_default_widget_id();

    $widgets = get_posts(array(
        'post_type' => 'wgmbr_widget',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
    ));

    usort($widgets, function ($a, $b) use ($default_id) {
        return (int) ($b->ID === $default_id) - (int) ($a->ID === $default_id);
    });

    return $widgets;
}

// ============================================================================
// DEFAULT WIDGET (MIGRATION FROM 1.2)
// ============================================================================

/**
 * ID of the widget shown by [wgmbr_reviews] without id. Created once from the
 * settings of the previous versions (layout, colors, radius), so existing
 * shortcodes keep their look: by the 1.3.0 migration, or on first use if it
 * is missing.
 *
 * @return int 0 while another request is creating it
 */
function wgmbr_get_default_widget_id() {
    $widget_id = (int) get_option('wgmbr_default_widget_id');

    if ($widget_id && get_post_type($widget_id) === 'wgmbr_widget' && get_post_status($widget_id) === 'publish') {
        return $widget_id;
    }

    // Lock: two first requests at the same time must not create two default
    // widgets. add_option() fails when the option exists (atomic unique key);
    // a lock older than 30 seconds is a crashed request and is taken over.
    if (!add_option('wgmbr_default_widget_lock', time(), '', false)) {
        if ((int) get_option('wgmbr_default_widget_lock') > time() - 30) {
            return 0;
        }
        update_option('wgmbr_default_widget_lock', time(), false);
    }

    $colors = WGMBR_DEFAULT_COLORS;
    $legacy_layout = get_option('wgmbr_layout', WGMBR_DEFAULT_LAYOUT);

    $settings = array(
        // Same output as the 1.2 shortcode without attributes
        'limit' => WGMBR_DEFAULT_REVIEW_LIMIT,
        'layout' => in_array($legacy_layout, array('slider', 'masonry'), true) ? $legacy_layout : WGMBR_DEFAULT_LAYOUT,
        'initial' => WGMBR_MASONRY_INITIAL,
        'columns' => 3,
        'columns_mobile' => 1,
        'color_star' => get_option('wgmbr_color_star', $colors['star']),
        'color_card_bg' => get_option('wgmbr_color_card_bg', $colors['card_bg']),
        'color_text_primary' => get_option('wgmbr_color_text_primary', $colors['text_primary']),
        'color_text_resume' => get_option('wgmbr_color_text_resume', $colors['text_resume']),
        'color_accent' => get_option('wgmbr_color_accent', $colors['accent']),
        'color_show_more' => get_option('wgmbr_color_show_more', $colors['show_more']),
        'radius' => get_option('wgmbr_radius_card', WGMBR_DEFAULT_CARD_RADIUS),
    );

    $widget_id = wgmbr_save_widget(0, __('Default widget', 'reviews-for-google-my-business'), $settings);
    $widget_id = is_wp_error($widget_id) ? 0 : $widget_id;

    if ($widget_id) {
        update_option('wgmbr_default_widget_id', $widget_id);
    }
    delete_option('wgmbr_default_widget_lock');

    return $widget_id;
}

/**
 * 1.3.0 migration: create the default widget once, in the admin. The
 * autoloaded flag makes the check free on every other admin request
 * (admin-ajax and Heartbeat included).
 */
function wgmbr_maybe_migrate_widgets() {
    if (get_option('wgmbr_widgets_migrated')) {
        return;
    }

    if (wgmbr_get_default_widget_id()) {
        update_option('wgmbr_widgets_migrated', 1);
    }
}
add_action('admin_init', 'wgmbr_maybe_migrate_widgets');

// ============================================================================
// SHORTCODE SETTINGS
// ============================================================================

/**
 * Settings used to render a shortcode: the widget's, with the attributes of
 * the 1.x shortcode (limit, category, order, show_summary) taking precedence
 *
 * @param array $atts Shortcode attributes (null = not given)
 * @return array|null Settings, with 'widget_id', 'category_raw' and 'overrides' added; null for an unknown id
 */
function wgmbr_resolve_widget_settings($atts) {
    $widget_id = !empty($atts['id']) ? absint($atts['id']) : wgmbr_get_default_widget_id();
    $settings = $widget_id ? wgmbr_get_widget_settings($widget_id) : null;

    if ($settings === null) {
        if (!empty($atts['id'])) {
            return null;
        }
        $settings = wgmbr_widget_defaults();
    }

    $settings['widget_id'] = $widget_id;
    $settings['category_raw'] = null;

    // Attributes given in the shortcode, sent back by the "Show more" button
    $settings['overrides'] = array();
    foreach (array('limit', 'order', 'category', 'show_summary') as $key) {
        if (isset($atts[$key]) && $atts[$key] !== null) {
            $settings['overrides'][$key] = (string) $atts[$key];
        }
    }

    if (isset($atts['limit']) && $atts['limit'] !== '') {
        // VALIDATE: bounded to the plugin maximum (the attribute is author-controlled)
        $settings['limit'] = max(1, min((int) $atts['limit'], WGMBR_DEFAULT_REVIEW_LIMIT));
    }

    if (isset($atts['order']) && in_array($atts['order'], array('recent', 'random'), true)) {
        $settings['order'] = $atts['order'];
    }

    if (isset($atts['show_summary'])) {
        $settings['show_summary'] = filter_var($atts['show_summary'], FILTER_VALIDATE_BOOLEAN);
    }

    // category="" keeps its 1.x meaning: reviews without category
    if (isset($atts['category'])) {
        $settings['category_raw'] = sanitize_text_field((string) $atts['category']);
    }

    return $settings;
}

/**
 * Signature of the shortcode attributes of a widget, printed next to them in
 * the page and sent back by the "Show more" button. Based on the WordPress
 * salts, not on time: it stays valid in pages kept in a page cache.
 *
 * @param int $widget_id
 * @param array $overrides 'overrides' of wgmbr_resolve_widget_settings()
 * @return string
 */
function wgmbr_sign_widget_overrides($widget_id, $overrides) {
    $values = array();
    foreach (array('limit', 'order', 'category', 'show_summary') as $key) {
        if (isset($overrides[$key])) {
            // Same cleaning as the AJAX handler applies to what it receives
            $values[$key] = sanitize_text_field((string) $overrides[$key]);
        }
    }

    return wp_hash('wgmbr_widget|' . (int) $widget_id . '|' . wp_json_encode($values), 'nonce');
}

// ============================================================================
// REVIEWS QUERY
// ============================================================================

/**
 * Reviews of a widget
 *
 * @param array $settings Resolved settings
 * @param int $count Number of reviews to fetch
 * @param int[] $exclude Post IDs already displayed ("Show more")
 * @param bool $count_total Count all the matching reviews ("Show more" needs
 *                          it; skipping it saves a second SQL query)
 * @return array { @type array $reviews, @type int $found } $found is 0 without $count_total
 */
function wgmbr_query_widget_reviews($settings, $count, $exclude = array(), $count_total = true) {
    $args = array(
        'posts_per_page' => max(1, (int) $count),
        'orderby' => ($settings['order'] === 'random') ? 'rand' : 'date',
        'order' => 'DESC',
        'paged' => 1,
        'no_found_rows' => !$count_total,
    );

    if (!empty($exclude)) {
        $args['post__not_in'] = array_map('absint', $exclude);
    }

    if ($settings['category_raw'] !== null) {
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Necessary to filter reviews by category, standard WordPress method
        $args['tax_query'] = wgmbr_build_category_tax_query(wgmbr_parse_category_param($settings['category_raw']));
    } elseif (!empty($settings['categories'])) {
        // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Necessary to filter reviews by category, standard WordPress method
        $args['tax_query'] = wgmbr_build_category_tax_query($settings['categories']);
    }

    $result = wgmbr_get_all_reviews_with_query($args);

    return array(
        'reviews' => $result['reviews'],
        'found' => (int) $result['query']->found_posts,
    );
}

// ============================================================================
// STYLE
// ============================================================================

/**
 * Inline CSS custom properties of a widget, set on its container: each
 * widget of a page keeps its own colors (see :root defaults in frontend.css)
 *
 * @param array $settings
 * @return string Escaped style attribute value
 */
function wgmbr_widget_style_attr($settings) {
    $columns = (int) $settings['columns'];
    $columns_mobile = (int) $settings['columns_mobile'];

    $vars = array(
        '--gmb-color-star' => $settings['color_star'],
        '--gmb-color-card-bg' => $settings['color_card_bg'],
        '--gmb-color-text-primary' => $settings['color_text_primary'],
        '--gmb-color-text-resume' => $settings['color_text_resume'],
        '--gmb-color-accent' => $settings['color_accent'],
        '--gmb-color-show-more' => $settings['color_show_more'],
        '--gmb-radius-card' => absint($settings['radius']) . 'px',
        '--gmb-columns' => $columns,
        // Medium containers: at most 2 columns, never fewer than on mobile
        '--gmb-columns-tablet' => max($columns_mobile, min(2, $columns)),
        '--gmb-columns-mobile' => $columns_mobile,
    );

    $style = '';
    foreach ($vars as $name => $value) {
        $style .= $name . ':' . $value . ';';
    }

    return esc_attr($style);
}

// ============================================================================
// GOOGLE BUSINESS PROFILE LINKS (badge)
// ============================================================================

/**
 * Links of the Business Profile: Google Maps page and "Write a review" form
 *
 * @return array { @type string $maps, @type string $review } Empty strings when unknown
 */
function wgmbr_get_location_links() {
    $links = get_option('wgmbr_location_links');

    return array(
        'maps' => (is_array($links) && !empty($links['maps'])) ? $links['maps'] : '',
        'review' => (is_array($links) && !empty($links['review'])) ? $links['review'] : '',
    );
}

/**
 * Does the badge open the Google profile? Only with the profile link (fetched
 * by the synchronization): without it, the badge opens the reviews window.
 *
 * @param array $settings Widget settings
 * @return bool
 */
function wgmbr_badge_opens_google($settings) {
    $links = wgmbr_get_location_links();

    return $settings['badge_click'] === 'google' && $links['maps'] !== '';
}

/**
 * Fetch the profile links from the Business Information API (once, then
 * after each change of location). Called by the synchronization.
 *
 * @param string $access_token
 */
function wgmbr_maybe_refresh_location_links($access_token) {
    $location = WGMBR_LOCATION_ID;
    $links = get_option('wgmbr_location_links');

    if (!$location || (is_array($links) && isset($links['location']) && $links['location'] === $location)) {
        return;
    }

    $response = wp_remote_get(add_query_arg('readMask', 'metadata', 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $location), array(
        'headers' => array('Authorization' => 'Bearer ' . $access_token),
        'timeout' => WGMBR_API_TIMEOUT,
    ));

    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        return;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    $metadata = (is_array($body) && isset($body['metadata']) && is_array($body['metadata'])) ? $body['metadata'] : array();

    // VALIDATE: only Google URLs (they are printed as links on the site)
    $google_url = function ($url) {
        $url = esc_url_raw((string) $url, array('https'));
        $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
        return preg_match('/(^|\.)(google\.[a-z.]+|g\.page)$/', $host) ? $url : '';
    };

    update_option('wgmbr_location_links', array(
        'location' => $location,
        'maps' => $google_url(isset($metadata['mapsUri']) ? $metadata['mapsUri'] : ''),
        'review' => $google_url(isset($metadata['newReviewUri']) ? $metadata['newReviewUri'] : ''),
    ), false);
}
