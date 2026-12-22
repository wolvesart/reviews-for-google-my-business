<?php
/**
 * Reviews for Google My Business - Admin page template
 *
 * Available variables:
 * - $has_token
 * - $available_locations
 * - $current_account_id
 * - $current_location_id
 * - $has_credentials
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap gmb-wrap">
    <?php include_once(WGMBR_PLUGIN_DIR . 'template-parts/header.php'); ?>

    <div class="gmb-container">
        <!-- Sidebar with tabs -->
        <div class="gmb-sidebar">
            <nav class="gmb-tabs-nav">

                <button class="gmb-tab-button active" data-tab="configuration">
                    <span class="dashicons dashicons-admin-generic"></span>
                    <?php esc_html_e('Configuration', 'reviews-for-google-my-business'); ?>
                </button>
                <button class="gmb-tab-button" data-tab="help">
                    <span class="dashicons dashicons-admin-page"></span>
                    <?php esc_html_e('Documentation', 'reviews-for-google-my-business'); ?>
                </button>
            </nav>
        </div>

        <!-- Main content -->
        <div class="gmb-content">

            <!-- Tab: Configuration -->
            <div class="gmb-tab-content active" data-tab-content="configuration">
                <div class="section row">
                    <div class="card-list">
                        <?php
                        // Result of the last action (the admin-post handlers redirect here with ?status=…)
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, matched against a fixed list of messages
                        $wgmbr_status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : '';
                        $wgmbr_status_messages = array(
                            'credentials_saved' => __('Credentials saved.', 'reviews-for-google-my-business'),
                            'success' => __('Google account connected.', 'reviews-for-google-my-business'),
                            'revoked' => __('Access revoked.', 'reviews-for-google-my-business'),
                            'location_saved' => __('Location saved.', 'reviews-for-google-my-business'),
                            'locations_refreshed' => __('Location list refreshed.', 'reviews-for-google-my-business'),
                            'sync_saved' => __('Synchronization settings saved.', 'reviews-for-google-my-business'),
                        );
                        // Shown in the card the action belongs to, then hidden (admin.js)
                        $wgmbr_status_notice = function ($statuses) use ($wgmbr_status, $wgmbr_status_messages) {
                            if (in_array($wgmbr_status, $statuses, true) && isset($wgmbr_status_messages[$wgmbr_status])) {
                                echo '<div class="gmb-notice success" role="status" data-gmb-autohide><p>' . esc_html($wgmbr_status_messages[$wgmbr_status]) . '</p></div>';
                            }
                        };
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only
                        $wgmbr_has_oauth_error = isset($_GET['debug']) && wgmbr_get_oauth_error_message(sanitize_key(wp_unslash($_GET['debug']))) !== '';
                        ?>
                        <?php if ($wgmbr_status === 'error' && !$wgmbr_has_oauth_error): ?>
                            <div class="gmb-notice error" role="alert">
                                <p><?php esc_html_e('The settings could not be saved. Please try again.', 'reviews-for-google-my-business'); ?></p>
                            </div>
                        <?php endif; ?>

                        <div class="card" id="wgmbr-card-credentials">
                            <h2><?php esc_html_e('1. Google API Configuration', 'reviews-for-google-my-business'); ?></h2>
                            <?php $wgmbr_status_notice(array('credentials_saved')); ?>

                            <?php if (!is_ssl() && !(defined('WP_DEBUG') && WP_DEBUG) && (!isset($_SERVER['REMOTE_ADDR']) || !in_array(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])), array('127.0.0.1', '::1'), true))): ?>
                                <div class="gmb-notice error">
                                    <p>
                                        <strong><?php esc_html_e('HTTPS Required', 'reviews-for-google-my-business'); ?></strong><br>
                                        <?php esc_html_e('For security reasons, HTTPS is required to save API credentials. Please enable SSL/TLS on your site.', 'reviews-for-google-my-business'); ?>
                                    </p>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_credentials): ?>
                                <div class="gmb-notice success">
                                    <p>
                                        <?php esc_html_e('API credentials configured', 'reviews-for-google-my-business'); ?>
                                        <br>
                                        <small><?php esc_html_e('Client secret is encrypted and secured', 'reviews-for-google-my-business'); ?></small>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="gmb-notice warning">
                                    <strong><?php esc_html_e('API credentials not configured', 'reviews-for-google-my-business'); ?></strong>
                                    <?php esc_html_e('You must first configure your Google Cloud credentials to use this feature.', 'reviews-for-google-my-business'); ?>
                                </div>
                            <?php endif; ?>

                            <details class="accordion-details" <?php echo esc_attr(!$has_credentials ? 'open' : ''); ?>>
                                <summary>
                                    <?php echo $has_credentials ? esc_html__('Edit API credentials', 'reviews-for-google-my-business') : esc_html__('Add API credentials', 'reviews-for-google-my-business'); ?>
                                </summary>

                                <form method="post" class="wgmbr_form"
                                      action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('wgmbr_save_credentials', 'wgmbr_credentials_nonce'); ?>
                                    <input type="hidden" name="action" value="wgmbr_save_credentials">

                                    <table class="form-table">
                                        <tr>
                                            <th scope="row">
                                                <label for="wgmbr_client_id">Client ID</label>
                                            </th>
                                            <td>
                                                <input type="text"
                                                       name="wgmbr_client_id"
                                                       id="wgmbr_client_id"
                                                       class="regular-text"
                                                       value="<?php echo esc_attr(wgmbr_get_client_id()); ?>"
                                                       placeholder="123456789.apps.googleusercontent.com"
                                                       required>
                                                <p class="description">
                                                    <?php esc_html_e('Your Google Cloud Client ID must end with', 'reviews-for-google-my-business'); ?>
                                                    <code>.apps.googleusercontent.com</code>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="wgmbr_client_secret">Client Secret</label>
                                            </th>
                                            <td>
                                                <input type="password"
                                                       name="wgmbr_client_secret"
                                                       id="wgmbr_client_secret"
                                                       autocomplete="new-password"
                                                       class="regular-text"
                                                       value=""
                                                       placeholder="<?php echo wgmbr_has_client_secret() ? esc_attr__('••••••••••••••••', 'reviews-for-google-my-business') : esc_attr__('GOCSPX-xxxxxxxxxxxx', 'reviews-for-google-my-business'); ?>"
                                                       <?php echo wgmbr_has_client_secret() ? '' : 'required'; ?>>
                                                <p class="description">
                                                    <?php
                                                    if (wgmbr_has_client_secret()) {
                                                        esc_html_e('Leave blank to keep current secret, or enter new secret to update', 'reviews-for-google-my-business');
                                                    } else {
                                                        esc_html_e('Your Google Cloud Client Secret', 'reviews-for-google-my-business');
                                                    }
                                                    ?>
                                                </p>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th scope="row">
                                                <label for="wgmbr_redirect_uri">Redirect URI</label>
                                            </th>
                                            <td>
                                                <input type="text"
                                                       name="wgmbr_redirect_uri"
                                                       id="wgmbr_redirect_uri"
                                                       class="regular-text"
                                                       value="<?php echo esc_attr(wgmbr_get_redirect_uri()); ?>"
                                                       placeholder="<?php echo esc_attr(admin_url('admin.php?page=wgmbr-settings&wgmbr_auth=1')); ?>"
                                                       required>
                                                <p class="description">
                                                    <?php esc_html_e('Default:', 'reviews-for-google-my-business'); ?>
                                                    <code><?php echo esc_html(admin_url('admin.php?page=wgmbr-settings&wgmbr_auth=1')); ?></code><br>
                                                    <span class="gmb-icon is-danger" aria-hidden="true"></span><?php esc_html_e('This URI must match the one configured in Google Cloud', 'reviews-for-google-my-business'); ?>
                                                </p>
                                            </td>
                                        </tr>
                                    </table>

                                    <button type="submit" class="button button-primary">
                                        <?php esc_html_e('Save credentials', 'reviews-for-google-my-business'); ?>
                                    </button>

                                </form>
                            </details>
                        </div>

                        <div class="card" id="wgmbr-card-oauth">
                            <h2><?php esc_html_e('2. Google My Business OAuth Authentication', 'reviews-for-google-my-business'); ?></h2>
                            <?php $wgmbr_status_notice(array('success', 'revoked')); ?>

                            <?php if (!$has_credentials): ?>
                                <div class="gmb-notice warning">
                                    <strong><?php esc_html_e('Please configure your API credentials above before authenticating.', 'reviews-for-google-my-business'); ?></strong>
                                </div>
                            <?php elseif ($has_token): ?>
                                <div class="gmb-notice success">
                                    <p><?php esc_html_e('Authenticated', 'reviews-for-google-my-business'); ?></p></div>
                                <div class="button-wrapper">
                                    <a href="<?php echo esc_url(wgmbr_get_auth_url()); ?>"
                                       class="button button-primary">
                                        <?php esc_html_e('Re-authenticate', 'reviews-for-google-my-business'); ?>
                                    </a>
                                    <button type="button" class="button button-secondary"
                                            onclick="if(confirm('<?php echo esc_js(__('Delete tokens?', 'reviews-for-google-my-business')); ?>')) location.href='<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=wgmbr_revoke'), 'wgmbr_revoke_action')); ?>'">
                                        ⨉ <?php esc_html_e('Revoke access', 'reviews-for-google-my-business'); ?>
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="gmb-notice warning">
                                    <p><?php esc_html_e('Not authenticated', 'reviews-for-google-my-business'); ?></p>
                                </div>
                                <div class="button-wrapper">
                                    <a href="<?php echo esc_url(wgmbr_get_auth_url()); ?>"
                                       class="button button-primary">
                                        <?php esc_html_e('Connect with Google', 'reviews-for-google-my-business'); ?>
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if ($has_credentials): ?>
                                <?php
                                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only, matched against a fixed list of messages
                                $wgmbr_oauth_error = isset($_GET['debug']) ? wgmbr_get_oauth_error_message(sanitize_key(wp_unslash($_GET['debug']))) : '';
                                ?>
                                <?php if ($wgmbr_oauth_error !== ''): ?>
                                    <div class="gmb-notice error" role="alert">
                                        <p><?php echo esc_html($wgmbr_oauth_error); ?></p>
                                    </div>
                                <?php endif; ?>

                                <!-- Fallback when a server firewall blocks the return from Google -->
                                <details class="accordion-details" id="wgmbr-manual-oauth">
                                    <summary><?php esc_html_e('Error 406 or 403 when returning from Google?', 'reviews-for-google-my-business'); ?></summary>
                                    <p><?php esc_html_e('The firewall of your hosting probably blocked the return to your site. Copy the full address of the error page from the address bar of your browser, come back here and paste it below within 10 minutes.', 'reviews-for-google-my-business'); ?></p>
                                    <form method="post" data-gmb-manual-oauth
                                          action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <?php wp_nonce_field('wgmbr_manual_oauth', 'wgmbr_manual_oauth_nonce'); ?>
                                        <input type="hidden" name="action" value="wgmbr_manual_oauth">
                                        <input type="hidden" name="wgmbr_oauth_state" value="">
                                        <input type="hidden" name="wgmbr_oauth_code" value="">
                                        <div class="inline-field">
                                            <label for="wgmbr-callback-url"><?php esc_html_e('Address of the error page', 'reviews-for-google-my-business'); ?></label>
                                            <?php // No name attribute: the address itself must not be sent, the firewall would block it again ?>
                                            <input type="text" id="wgmbr-callback-url" class="regular-text code"
                                                   autocomplete="off" spellcheck="false" required
                                                   aria-describedby="wgmbr-callback-url-error">
                                            <button type="submit" class="button button-primary">
                                                <?php esc_html_e('Complete the connection', 'reviews-for-google-my-business'); ?>
                                            </button>
                                        </div>
                                        <p id="wgmbr-callback-url-error" role="alert"></p>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>

                        <div class="card" id="wgmbr-card-location">
                            <h2><?php esc_html_e('3. Select your location', 'reviews-for-google-my-business'); ?></h2>
                            <?php $wgmbr_status_notice(array('location_saved', 'locations_refreshed')); ?>
                            <?php if ($has_token && !empty($available_locations)): ?>
                                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <?php wp_nonce_field('wgmbr_save_location', 'wgmbr_location_nonce'); ?>
                                    <input type="hidden" name="action" value="wgmbr_save_location">

                                    <table class="form-table">
                                        <tr>
                                            <th scope="row">
                                                <label for="wgmbr_location_select"><?php esc_html_e('Location Google My Business', 'reviews-for-google-my-business'); ?></label>
                                            </th>
                                            <td>
                                                <select name="wgmbr_location" id="wgmbr_location_select"
                                                        class="regular-text"
                                                        required>
                                                    <option value=""><?php esc_html_e('-- Select a location --', 'reviews-for-google-my-business'); ?></option>
                                                    <?php foreach ($available_locations as $wgmbr_location): ?>
                                                        <?php
                                                        $wgmbr_value = $wgmbr_location['account_id'] . '|' . $wgmbr_location['location_id'];
                                                        $wgmbr_current_value = $current_account_id . '|' . $current_location_id;
                                                        ?>
                                                        <option value="<?php echo esc_attr($wgmbr_value); ?>" <?php selected($wgmbr_value, $wgmbr_current_value); ?>>
                                                            <?php echo esc_html($wgmbr_location['location_title']); ?>
                                                            (<?php echo esc_html($wgmbr_location['account_name']); ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="description">
                                                    <?php esc_html_e('Select the Google My Business location whose reviews you want to display.', 'reviews-for-google-my-business'); ?>
                                                </p>
                                            </td>
                                        </tr>
                                    </table>

                                    <div class="button-wrapper">
                                        <button type="submit" class="button button-primary">
                                            <?php esc_html_e('Save location', 'reviews-for-google-my-business'); ?>
                                        </button>
                                        <button type="button" class="button button-secondary"
                                                onclick="refreshLocations()">
                                            <?php esc_html_e('Refresh list', 'reviews-for-google-my-business'); ?>
                                        </button>
                                    </div>
                                </form>
                            <?php elseif ($has_token && empty($available_locations)): ?>
                                <p><?php esc_html_e('No locations were found. Click the button below to search for your Google My Business locations.', 'reviews-for-google-my-business'); ?></p>
                                <p>
                                    <button type="button" class="button button-primary" onclick="refreshLocations()">
                                        <?php esc_html_e('Search my locations', 'reviews-for-google-my-business'); ?>
                                    </button>
                                </p>
                            <?php else: ?>
                                <p class="gmb-notice warning">
                                    <strong><?php esc_html_e('You must first authenticate yourself', 'reviews-for-google-my-business'); ?></strong>
                                    <?php esc_html_e('Go back to the second step to connect your Google account.', 'reviews-for-google-my-business'); ?>
                                </p>
                            <?php endif; ?>
                        </div>


                        <div class="card" id="wgmbr-card-test">
                            <h2><?php esc_html_e('4. Test connection', 'reviews-for-google-my-business'); ?></h2>
                            <div class="button-wrapper">
                                <button type="button" class="button button-primary" onclick="testGMBConnection()">
                                    <?php esc_html_e('Test reviews retrieval', 'reviews-for-google-my-business'); ?>
                                </button>
                                <button type="button" class="button button-secondary" onclick="if(confirm('<?php echo esc_js(__('This will delete the cache and ALL reviews. Are you sure?', 'reviews-for-google-my-business')); ?>')) clearGMBCache()">
                                    <?php esc_html_e('Reset', 'reviews-for-google-my-business'); ?>
                                </button>
                            </div>
                            <div id="gmb-test-result"></div>
                        </div>

                        <div class="card" id="wgmbr-auto-sync">
                            <h2><?php esc_html_e('5. Automatic synchronization', 'reviews-for-google-my-business'); ?></h2>
                            <?php $wgmbr_status_notice(array('sync_saved')); ?>
                            <p><?php esc_html_e('New, edited and deleted Google reviews are mirrored on your site automatically. Job titles and categories you assigned are kept.', 'reviews-for-google-my-business'); ?></p>

                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                <?php wp_nonce_field('wgmbr_save_sync_settings', 'wgmbr_sync_nonce'); ?>
                                <input type="hidden" name="action" value="wgmbr_save_sync_settings">

                                <table class="form-table">
                                    <tr>
                                        <th scope="row">
                                            <label for="wgmbr_sync_frequency"><?php esc_html_e('Frequency', 'reviews-for-google-my-business'); ?></label>
                                        </th>
                                        <td>
                                            <?php
                                            $wgmbr_frequency_labels = array(
                                                'twicedaily' => __('Twice a day', 'reviews-for-google-my-business'),
                                                'daily' => __('Once a day (recommended)', 'reviews-for-google-my-business'),
                                                'weekly' => __('Once a week', 'reviews-for-google-my-business'),
                                                'off' => __('Disabled (manual sync only)', 'reviews-for-google-my-business'),
                                            );
                                            ?>
                                            <select name="wgmbr_sync_frequency" id="wgmbr_sync_frequency">
                                                <?php foreach ($wgmbr_frequency_labels as $wgmbr_value => $wgmbr_label): ?>
                                                    <option value="<?php echo esc_attr($wgmbr_value); ?>" <?php selected(wgmbr_get_sync_frequency(), $wgmbr_value); ?>>
                                                        <?php echo esc_html($wgmbr_label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <p class="description"><?php echo wp_kses_post(wgmbr_get_sync_status_html()); ?></p>
                                        </td>
                                    </tr>
                                </table>

                                <button type="submit" class="button button-primary">
                                    <?php esc_html_e('Save', 'reviews-for-google-my-business'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    <?php require WGMBR_PLUGIN_DIR . 'template-parts/notice-configuration.php'; ?>
                </div>
            </div>
        </div>

        <!-- Tab: Documentation -->
        <div class="gmb-tab-content" data-tab-content="help">
            <?php require WGMBR_PLUGIN_DIR . 'template-parts/documentation.php'; ?>
        </div>

    </div>
</div>
