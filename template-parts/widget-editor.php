<?php
/**
 * Widgets page: widget editor (Figma "2 · Éditeur — Contenu" to "5 · Style")
 *
 * Variables: $wgmbr_widget_id (validated by wgmbr_get_edited_widget_id)
 *
 * Every field is named settings[key] and validated on save by
 * wgmbr_sanitize_widget_settings(). Unchecked checkboxes are not posted:
 * each one is preceded by a hidden "0".
 */

if (!defined('ABSPATH')) {
    exit;
}

$wgmbr_post = get_post($wgmbr_widget_id);
$wgmbr_s = wgmbr_get_widget_settings($wgmbr_widget_id);
$wgmbr_defaults = wgmbr_widget_defaults();
$wgmbr_labels = wgmbr_widget_layout_labels();
$wgmbr_categories = get_terms(array('taxonomy' => 'wgmbr_category', 'hide_empty' => false));

// Initial preview, rendered like the AJAX one (wgmbr_preview_widget_ajax)
$wgmbr_preview_settings = $wgmbr_s + array('widget_id' => $wgmbr_widget_id, 'category_raw' => null, 'overrides' => array());

/**
 * Checkbox row, label on the left and box on the right (Figma "toggle: …")
 */
$wgmbr_toggle = function ($key, $label, $hint = '') use ($wgmbr_s) {
    $id = 'gmb-w-' . str_replace('_', '-', $key);
    ?>
    <div class="gmb-field-toggle">
        <label for="<?php echo esc_attr($id); ?>">
            <span class="gmb-field-label"><?php echo esc_html($label); ?></span>
            <?php if ($hint !== ''): ?>
                <span class="gmb-field-hint" id="<?php echo esc_attr($id); ?>-hint"><?php echo esc_html($hint); ?></span>
            <?php endif; ?>
        </label>
        <input type="hidden" name="settings[<?php echo esc_attr($key); ?>]" value="0">
        <input type="checkbox" id="<?php echo esc_attr($id); ?>" name="settings[<?php echo esc_attr($key); ?>]" value="1"
            <?php checked($wgmbr_s[$key]); ?>
            <?php echo $hint !== '' ? 'aria-describedby="' . esc_attr($id) . '-hint"' : ''; ?>>
    </div>
    <?php
};

/**
 * Segmented control (Figma "segmented"): radio buttons styled as a group
 */
$wgmbr_segmented = function ($key, $label, $values) use ($wgmbr_s) {
    ?>
    <fieldset class="gmb-field">
        <legend class="gmb-field-label"><?php echo esc_html($label); ?></legend>
        <div class="gmb-segmented">
            <?php foreach ($values as $value): ?>
                <label>
                    <input type="radio" name="settings[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value); ?>" <?php checked((int) $wgmbr_s[$key], $value); ?>>
                    <span><?php echo esc_html(number_format_i18n($value)); ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php
};
?>

<form class="gmb-editor" id="gmb-widget-form" data-widget-id="<?php echo absint($wgmbr_widget_id); ?>" novalidate>

    <div class="gmb-editor-bar">
        <div class="gmb-editor-title">
            <a class="gmb-icon-btn" href="<?php echo esc_url(wgmbr_widgets_url()); ?>">
                <?php echo wgmbr_admin_icon('arrow-left'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                <span class="screen-reader-text"><?php esc_html_e('Back to the widgets', 'reviews-for-google-my-business'); ?></span>
            </a>
            <span class="gmb-editor-crumb" aria-hidden="true"><?php esc_html_e('Widgets', 'reviews-for-google-my-business'); ?> /</span>
            <label class="screen-reader-text" for="gmb-w-name"><?php esc_html_e('Widget name', 'reviews-for-google-my-business'); ?></label>
            <input type="text" id="gmb-w-name" name="name" maxlength="100" value="<?php echo esc_attr($wgmbr_post->post_title); ?>">
        </div>

        <div class="gmb-editor-save">
            <button type="submit" class="button button-primary gmb-save-btn" disabled>
                <span class="gmb-btn-icon is-save" aria-hidden="true"></span>
                <span class="gmb-btn-label"><?php esc_html_e('Save', 'reviews-for-google-my-business'); ?></span>
            </button>
            <span class="gmb-save-status screen-reader-text" role="status"></span>
        </div>
    </div>

    <div class="gmb-editor-body">

        <div class="gmb-editor-panel">
            <div class="gmb-editor-tabs" role="tablist" aria-label="<?php esc_attr_e('Widget settings', 'reviews-for-google-my-business'); ?>">
                <button type="button" role="tab" id="gmb-etab-content" aria-controls="gmb-epanel-content" aria-selected="true"><?php esc_html_e('Content', 'reviews-for-google-my-business'); ?></button>
                <button type="button" role="tab" id="gmb-etab-layout" aria-controls="gmb-epanel-layout" aria-selected="false" tabindex="-1"><?php esc_html_e('Layout', 'reviews-for-google-my-business'); ?></button>
                <button type="button" role="tab" id="gmb-etab-style" aria-controls="gmb-epanel-style" aria-selected="false" tabindex="-1"><?php esc_html_e('Style', 'reviews-for-google-my-business'); ?></button>
            </div>

            <!-- Content -->
            <div class="gmb-editor-section" role="tabpanel" id="gmb-epanel-content" aria-labelledby="gmb-etab-content">
                <h3 class="gmb-editor-heading"><?php esc_html_e('Reviews to display', 'reviews-for-google-my-business'); ?></h3>

                <div class="gmb-field">
                    <label class="gmb-field-label" for="gmb-w-limit"><?php esc_html_e('Number of reviews', 'reviews-for-google-my-business'); ?></label>
                    <input type="number" id="gmb-w-limit" name="settings[limit]" min="1" max="<?php echo absint(WGMBR_DEFAULT_REVIEW_LIMIT); ?>" value="<?php echo absint($wgmbr_s['limit']); ?>">
                </div>

                <fieldset class="gmb-field gmb-field-categories">
                    <legend class="gmb-field-label"><?php esc_html_e('Categories', 'reviews-for-google-my-business'); ?></legend>
                    <label class="gmb-check">
                        <input type="checkbox" data-gmb-all-categories <?php checked(empty($wgmbr_s['categories'])); ?>>
                        <span><?php esc_html_e('All categories', 'reviews-for-google-my-business'); ?></span>
                    </label>
                    <?php if (!empty($wgmbr_categories) && !is_wp_error($wgmbr_categories)): ?>
                        <?php foreach ($wgmbr_categories as $wgmbr_cat): ?>
                            <label class="gmb-check">
                                <input type="checkbox" name="settings[categories][]" value="<?php echo esc_attr($wgmbr_cat->slug); ?>"
                                    <?php checked(in_array($wgmbr_cat->slug, $wgmbr_s['categories'], true)); ?>>
                                <span><?php echo esc_html($wgmbr_cat->name); ?></span>
                            </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="gmb-field-hint">
                            <?php esc_html_e('No categories yet.', 'reviews-for-google-my-business'); ?>
                        </p>
                    <?php endif; ?>
                    <a class="button button-secondary gmb-add-category" href="<?php echo esc_url(admin_url('admin.php?page=wgmbr-categories')); ?>">
                        <?php echo wgmbr_admin_icon('plus'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                        <?php esc_html_e('Create a category', 'reviews-for-google-my-business'); ?>
                    </a>
                </fieldset>

                <div class="gmb-field">
                    <label class="gmb-field-label" for="gmb-w-order"><?php esc_html_e('Order', 'reviews-for-google-my-business'); ?></label>
                    <select id="gmb-w-order" name="settings[order]">
                        <option value="recent" <?php selected($wgmbr_s['order'], 'recent'); ?>><?php esc_html_e('Newest first', 'reviews-for-google-my-business'); ?></option>
                        <option value="random" <?php selected($wgmbr_s['order'], 'random'); ?>><?php esc_html_e('Random', 'reviews-for-google-my-business'); ?></option>
                    </select>
                </div>

                <?php // The badge is already a summary: no summary option for it ?>
                <div data-gmb-layouts="grid masonry slider list">
                    <hr>
                    <h3 class="gmb-editor-heading"><?php esc_html_e('Options', 'reviews-for-google-my-business'); ?></h3>

                    <?php
                    $wgmbr_toggle('show_summary', __('Show the summary', 'reviews-for-google-my-business'), __('Overall rating and number of reviews above the reviews', 'reviews-for-google-my-business'));
                    ?>
                </div>
            </div>

            <!-- Layout -->
            <div class="gmb-editor-section" role="tabpanel" id="gmb-epanel-layout" aria-labelledby="gmb-etab-layout" hidden>
                <fieldset class="gmb-field">
                    <legend class="gmb-field-label"><?php esc_html_e('Layout', 'reviews-for-google-my-business'); ?></legend>
                    <div class="gmb-layout-options">
                        <?php foreach ($wgmbr_labels as $wgmbr_layout => $wgmbr_label): ?>
                            <label class="gmb-layout-option">
                                <input type="radio" name="settings[layout]" value="<?php echo esc_attr($wgmbr_layout); ?>" <?php checked($wgmbr_s['layout'], $wgmbr_layout); ?>>
                                <span class="gmb-layout-card">
                                    <span class="gmb-thumb-wrap"><?php echo wgmbr_widget_thumb($wgmbr_layout); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup ?></span>
                                    <span class="gmb-layout-name"><?php echo esc_html($wgmbr_label); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <hr>

                <?php foreach ($wgmbr_labels as $wgmbr_layout => $wgmbr_label): ?>
                    <h3 class="gmb-editor-heading" data-gmb-layouts="<?php echo esc_attr($wgmbr_layout); ?>">
                        <?php
                        /* translators: %s: layout name (Grid, Masonry, Slider, List, Badge) */
                        echo esc_html(sprintf(__('%s options', 'reviews-for-google-my-business'), $wgmbr_label));
                        ?>
                    </h3>
                <?php endforeach; ?>

                <div data-gmb-layouts="grid masonry slider">
                    <?php
                    $wgmbr_segmented('columns', __('Columns', 'reviews-for-google-my-business'), array(1, 2, 3, 4));
                    $wgmbr_segmented('columns_mobile', __('Columns on mobile', 'reviews-for-google-my-business'), array(1, 2));
                    ?>
                </div>

                <div data-gmb-layouts="grid masonry list">
                    <div class="gmb-field">
                        <label class="gmb-field-label" for="gmb-w-initial"><?php esc_html_e('Reviews visible at first', 'reviews-for-google-my-business'); ?></label>
                        <input type="number" id="gmb-w-initial" name="settings[initial]" min="1" max="<?php echo absint(WGMBR_DEFAULT_REVIEW_LIMIT); ?>"
                               value="<?php echo absint($wgmbr_s['initial']); ?>" aria-describedby="gmb-w-initial-hint">
                        <span class="gmb-field-hint" id="gmb-w-initial-hint"><?php esc_html_e('A "Show more" button displays the next ones, up to the number of reviews of the widget.', 'reviews-for-google-my-business'); ?></span>
                    </div>
                </div>

                <?php // Logo of the summary: only when the summary is shown (Content tab) ?>
                <div data-gmb-rule="summary-logo">
                    <?php $wgmbr_toggle('summary_logo', __('Show the Google logo', 'reviews-for-google-my-business'), __('In front of the overall rating, above the reviews', 'reviews-for-google-my-business')); ?>
                </div>

                <div data-gmb-layouts="badge">
                    <div class="gmb-field">
                        <label class="gmb-field-label" for="gmb-w-badge-click"><?php esc_html_e('On click', 'reviews-for-google-my-business'); ?></label>
                        <select id="gmb-w-badge-click" name="settings[badge_click]" aria-describedby="gmb-w-badge-click-hint">
                            <option value="modal" <?php selected($wgmbr_s['badge_click'], 'modal'); ?>><?php esc_html_e('Open the reviews in a window', 'reviews-for-google-my-business'); ?></option>
                            <option value="google" <?php selected($wgmbr_s['badge_click'], 'google'); ?>><?php esc_html_e('Open the Google profile', 'reviews-for-google-my-business'); ?></option>
                        </select>
                        <span class="gmb-field-hint" id="gmb-w-badge-click-hint"><?php esc_html_e('The window displays the reviews chosen in the Content tab.', 'reviews-for-google-my-business'); ?></span>
                    </div>
                    <?php
                    $wgmbr_toggle('badge_logo', __('Show the Google logo', 'reviews-for-google-my-business'));
                    // Without the link (fetched by the synchronization), the button is not shown
                    $wgmbr_review_link_known = wgmbr_get_location_links()['review'] !== '';
                    $wgmbr_toggle('badge_review_button', __('"Leave a review" button', 'reviews-for-google-my-business'), $wgmbr_review_link_known
                        ? __('In the window, link to your Google profile', 'reviews-for-google-my-business')
                        : __('Hidden until the link of your Google profile is known: run a synchronization.', 'reviews-for-google-my-business'));
                    ?>
                </div>
            </div>

            <!-- Style -->
            <div class="gmb-editor-section" role="tabpanel" id="gmb-epanel-style" aria-labelledby="gmb-etab-style" hidden>
                <h3 class="gmb-editor-heading"><?php esc_html_e('Colors', 'reviews-for-google-my-business'); ?></h3>

                <div class="gmb-colors">
                    <?php
                    // label, hints (layouts => text: the one of the current layout
                    // shows), rule (widget-editor.js: field shown only when it applies)
                    $wgmbr_initials = __('initials of the reviews without a photo', 'reviews-for-google-my-business');
                    $wgmbr_colors = array(
                        'color_star' => array(__('Stars', 'reviews-for-google-my-business'), array(), ''),
                        'color_card_bg' => array(__('Card background', 'reviews-for-google-my-business'), array(), ''),
                        'color_text_primary' => array(__('Review text', 'reviews-for-google-my-business'), array(), ''),
                        // Grid, masonry, slider, list: only with the summary
                        'color_text_resume' => array(__('Overall rating text', 'reviews-for-google-my-business'), array(), 'summary-text'),
                        'color_accent' => array(__('Accent color', 'reviews-for-google-my-business'), array(
                            /* translators: %s: "initials of the reviews without a photo" */
                            'slider' => sprintf(__('Arrows, dots and %s', 'reviews-for-google-my-business'), $wgmbr_initials),
                            /* translators: %s: "initials of the reviews without a photo" */
                            'badge' => sprintf(__('Buttons of the badge and of the window, %s', 'reviews-for-google-my-business'), $wgmbr_initials),
                            'grid masonry list' => __('Initials of the reviews without a photo', 'reviews-for-google-my-business'),
                        ), ''),
                        // No button in the slider, nor on a badge that opens Google
                        'color_show_more' => array(__('"Show more" button', 'reviews-for-google-my-business'), array(), 'show-more'),
                    );
                    foreach ($wgmbr_colors as $wgmbr_key => $wgmbr_color):
                        $wgmbr_id = 'gmb-w-' . str_replace('_', '-', $wgmbr_key);
                        ?>
                        <div class="gmb-field"<?php echo $wgmbr_color[2] !== '' ? ' data-gmb-rule="' . esc_attr($wgmbr_color[2]) . '"' : ''; ?>>
                            <label class="gmb-field-label" for="<?php echo esc_attr($wgmbr_id); ?>"><?php echo esc_html($wgmbr_color[0]); ?></label>
                            <div class="gmb-color" data-gmb-color data-default="<?php echo esc_attr($wgmbr_defaults[$wgmbr_key]); ?>">
                                <input type="color" value="<?php echo esc_attr(strtolower($wgmbr_s[$wgmbr_key])); ?>" tabindex="-1" aria-hidden="true">
                                <input type="text" id="<?php echo esc_attr($wgmbr_id); ?>" name="settings[<?php echo esc_attr($wgmbr_key); ?>]"
                                       value="<?php echo esc_attr($wgmbr_s[$wgmbr_key]); ?>" maxlength="7" spellcheck="false" autocomplete="off"
                                       pattern="^#[0-9A-Fa-f]{6}$"
                                    <?php echo $wgmbr_color[1] ? 'aria-describedby="' . esc_attr($wgmbr_id) . '-hint"' : ''; ?>>
                            </div>
                            <?php if ($wgmbr_color[1]): ?>
                                <span class="gmb-field-hint" id="<?php echo esc_attr($wgmbr_id); ?>-hint">
                                    <?php foreach ($wgmbr_color[1] as $wgmbr_layouts => $wgmbr_hint): ?>
                                        <span data-gmb-layouts="<?php echo esc_attr($wgmbr_layouts); ?>"><?php echo esc_html($wgmbr_hint); ?></span>
                                    <?php endforeach; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr>
                <h3 class="gmb-editor-heading"><?php esc_html_e('Shape', 'reviews-for-google-my-business'); ?></h3>

                <div class="gmb-field">
                    <label class="gmb-field-label" for="gmb-w-radius"><?php esc_html_e('Corner radius (px)', 'reviews-for-google-my-business'); ?></label>
                    <input type="number" id="gmb-w-radius" name="settings[radius]" min="0" max="100" value="<?php echo absint($wgmbr_s['radius']); ?>"
                           data-default="<?php echo absint($wgmbr_defaults['radius']); ?>" aria-describedby="gmb-w-radius-hint">
                    <span class="gmb-field-hint" id="gmb-w-radius-hint"><?php esc_html_e('Cards, windows and buttons. The reviews window follows the curve of its cards; 0 squares everything.', 'reviews-for-google-my-business'); ?></span>
                </div>

                <div>
                    <button type="button" class="button button-secondary" data-gmb-reset-style><?php esc_html_e('Reset the style', 'reviews-for-google-my-business'); ?></button>
                </div>
            </div>
        </div>

        <div class="gmb-editor-preview">
            <div class="gmb-editor-preview-head">
                <h3><?php esc_html_e('Preview', 'reviews-for-google-my-business'); ?></h3>
                <div class="gmb-segmented is-icons" role="radiogroup" aria-label="<?php esc_attr_e('Preview size', 'reviews-for-google-my-business'); ?>">
                    <label>
                        <input type="radio" name="gmb_preview_device" value="desktop" checked>
                        <span>
                            <?php echo wgmbr_admin_icon('monitor'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                            <span class="screen-reader-text"><?php esc_html_e('Desktop', 'reviews-for-google-my-business'); ?></span>
                        </span>
                    </label>
                    <label>
                        <input type="radio" name="gmb_preview_device" value="mobile">
                        <span>
                            <?php echo wgmbr_admin_icon('smartphone'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in wgmbr_admin_icon() ?>
                            <span class="screen-reader-text"><?php esc_html_e('Mobile', 'reviews-for-google-my-business'); ?></span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="gmb-editor-canvas">
                <div class="gmb-editor-frame" data-gmb-preview aria-live="polite" aria-busy="false">
                    <?php
                    if (wgmbr_get_total_reviews_count() === 0) {
                        echo '<p class="gmb-preview-empty">' . esc_html__('No reviews yet: synchronize your reviews in the Configuration tab to see the preview.', 'reviews-for-google-my-business') . '</p>';
                    } else {
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the widget templates
                        echo wgmbr_render_widget($wgmbr_preview_settings, true);
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</form>

<?php
// The review modal of the cards and of the badge, as on the site
wgmbr_print_review_modal();
