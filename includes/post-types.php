<?php
/**
 * Reviews for Google My Business - Custom Post Types & Taxonomies
 * Registration of CPT for reviews and taxonomy for categories
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ============================================================================
// CUSTOM POST TYPE : WGMBR_REVIEW
// ============================================================================

/**
 * Enregistre le Custom Post Type pour les avis Google
 */
function wgmbr_register_review_post_type() {
    $labels = array(
        'name'                  => esc_html__('Google Reviews', 'reviews-for-google-my-business'),
        'singular_name'         => esc_html__('Google Review', 'reviews-for-google-my-business'),
        'menu_name'             => esc_html__('Google Reviews', 'reviews-for-google-my-business'),
        'name_admin_bar'        => esc_html__('Google Review', 'reviews-for-google-my-business'),
        'add_new'               => esc_html__('Add New', 'reviews-for-google-my-business'),
        'add_new_item'          => esc_html__('Add New Review', 'reviews-for-google-my-business'),
        'new_item'              => esc_html__('New Review', 'reviews-for-google-my-business'),
        'edit_item'             => esc_html__('Edit Review', 'reviews-for-google-my-business'),
        'view_item'             => esc_html__('View Review', 'reviews-for-google-my-business'),
        'all_items'             => esc_html__('All Reviews', 'reviews-for-google-my-business'),
        'search_items'          => esc_html__('Search Reviews', 'reviews-for-google-my-business'),
        'not_found'             => esc_html__('No reviews found', 'reviews-for-google-my-business'),
        'not_found_in_trash'    => esc_html__('No reviews found in Trash', 'reviews-for-google-my-business'),
    );

    $args = array(
        'labels'                => $labels,
        'public'                => false,  // Pas accessible en frontend directement
        'publicly_queryable'    => false,
        'show_ui'               => false,  // Ne pas afficher l'interface native WordPress
        'show_in_menu'          => false,  // Ne pas créer de menu automatique
        'query_var'             => false,
        'rewrite'               => false,  // Pas de réécriture d'URL
        // Reviews are managed by the plugin only: every capability is mapped to
        // manage_options so authors/editors cannot create or edit reviews
        'capability_type'       => 'post',
        'capabilities'          => array(
            'edit_posts'             => 'manage_options',
            'edit_others_posts'      => 'manage_options',
            'edit_published_posts'   => 'manage_options',
            'edit_private_posts'     => 'manage_options',
            'publish_posts'          => 'manage_options',
            'delete_posts'           => 'manage_options',
            'delete_others_posts'    => 'manage_options',
            'delete_published_posts' => 'manage_options',
            'delete_private_posts'   => 'manage_options',
            'read_private_posts'     => 'manage_options',
            'create_posts'           => 'manage_options',
        ),
        'map_meta_cap'          => true,
        'has_archive'           => false,
        'hierarchical'          => false,
        'menu_position'         => null,
        'menu_icon'             => 'dashicons-star-filled',
        'supports'              => array('title', 'editor', 'custom-fields'),
        // Not exposed in the REST API: the native UI is hidden and the plugin
        // reads/writes reviews server-side only
        'show_in_rest'          => false,
    );

    register_post_type('wgmbr_review', $args);
}
add_action('init', 'wgmbr_register_review_post_type', 0); // Priority 0: Register CPT very early

// ============================================================================
// TAXONOMIE : WGMBR_CATEGORY
// ============================================================================

/**
 * Enregistre la taxonomie pour les catégories d'avis
 */
function wgmbr_register_category_taxonomy() {
    $labels = array(
        'name'                       => esc_html__('Review Categories', 'reviews-for-google-my-business'),
        'singular_name'              => esc_html__('Review Category', 'reviews-for-google-my-business'),
        'search_items'               => esc_html__('Search Categories', 'reviews-for-google-my-business'),
        'popular_items'              => esc_html__('Popular Categories', 'reviews-for-google-my-business'),
        'all_items'                  => esc_html__('All Categories', 'reviews-for-google-my-business'),
        'edit_item'                  => esc_html__('Edit Category', 'reviews-for-google-my-business'),
        'update_item'                => esc_html__('Update Category', 'reviews-for-google-my-business'),
        'add_new_item'               => esc_html__('Add New Category', 'reviews-for-google-my-business'),
        'new_item_name'              => esc_html__('New Category Name', 'reviews-for-google-my-business'),
        'separate_items_with_commas' => esc_html__('Separate categories with commas', 'reviews-for-google-my-business'),
        'add_or_remove_items'        => esc_html__('Add or remove categories', 'reviews-for-google-my-business'),
        'choose_from_most_used'      => esc_html__('Choose from most used categories', 'reviews-for-google-my-business'),
        'not_found'                  => esc_html__('No categories found', 'reviews-for-google-my-business'),
        'menu_name'                  => esc_html__('Categories', 'reviews-for-google-my-business'),
    );

    $args = array(
        'labels'                => $labels,
        'hierarchical'          => false,  // Comme les tags (pas de hiérarchie)
        'public'                => false,
        'show_ui'               => false,  // Ne pas afficher l'interface native
        'show_admin_column'     => false,  // Ne pas afficher dans la liste des posts
        'show_in_nav_menus'     => false,
        'show_tagcloud'         => false,
        'show_in_rest'          => false,  // Managed server-side only
        'rewrite'               => false,
        'capabilities'          => array(
            'manage_terms' => 'manage_options',
            'edit_terms'   => 'manage_options',
            'delete_terms' => 'manage_options',
            'assign_terms' => 'manage_options',
        ),
    );

    register_taxonomy('wgmbr_category', array('wgmbr_review'), $args);
}
add_action('init', 'wgmbr_register_category_taxonomy', 1); // Priority 1: Register taxonomy after CPT

// ============================================================================
// FONCTIONS HELPER POUR LE CPT
// ============================================================================

/**
 * Récupère tous les avis avec filtrage optionnel par catégorie
 *
 * @param array $args Arguments de WP_Query
 * @return WP_Query
 */
function wgmbr_get_reviews($args = array()) {
    $defaults = array(
        'post_type'      => 'wgmbr_review',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
    );

    $args = wp_parse_args($args, $defaults);

    return new WP_Query($args);
}

/**
 * Convertit le format de notation GMB en numérique
 *
 * @param string $star_rating Format API Google (ONE, TWO, THREE, FOUR, FIVE)
 * @return int Note de 0 à 5
 */
function wgmbr_convert_star_rating($star_rating) {
    $ratings = array(
        'STAR_RATING_UNSPECIFIED' => 0,
        'ONE' => 1,
        'TWO' => 2,
        'THREE' => 3,
        'FOUR' => 4,
        'FIVE' => 5
    );

    return isset($ratings[$star_rating]) ? $ratings[$star_rating] : 0;
}
