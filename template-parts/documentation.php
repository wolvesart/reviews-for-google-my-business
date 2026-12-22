<?php
/**
 * Documentation tab — step-by-step Google API setup guide
 *
 * Order matters: Google's review of the access request takes up to 14 days,
 * so it is requested right after the project is created (step 2) and the
 * rest is done while waiting.
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * External link opening in a new tab, announced to screen readers
 */
$wgmbr_doc_link = function ($url, $label) {
    return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label)
        . '<span class="screen-reader-text"> ' . esc_html__('(opens in a new tab)', 'reviews-for-google-my-business') . '</span></a>';
};
$wgmbr_redirect_uri = wgmbr_get_redirect_uri();

/**
 * Step title with its status pill, then what is missing (where the user is in
 * the setup)
 */
$wgmbr_doc_status = wgmbr_get_doc_steps_status();
$wgmbr_doc_title = function ($number, $title) use ($wgmbr_doc_status) {
    echo '<h3 class="gmb-doc-step-title"><span>' . esc_html($title) . '</span> ';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped in wgmbr_get_doc_step_pill_html()
    echo wgmbr_get_doc_step_pill_html($number, $wgmbr_doc_status[$number]);
    echo '</h3>';
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped in wgmbr_get_doc_step_detail_html()
    echo wgmbr_get_doc_step_detail_html($number, $wgmbr_doc_status[$number]);
};
?>
<div class="title">
    <h2><?php esc_html_e('Google API Configuration Guide', 'reviews-for-google-my-business'); ?></h2>
    <p><?php esc_html_e('About 20 minutes of work, plus Google\'s review of your access request, which takes up to 14 days. Do steps 1 and 2 right away: you can do the rest while waiting for Google\'s answer.', 'reviews-for-google-my-business'); ?></p>
</div>

<div class="card-list">

    <!-- AI assistant -->
    <div class="card gmb-ai-card" id="wgmbr-doc-ai">
        <div class="gmb-ai-card-header">
            <div class="gmb-ai-card-intro">
                <h3><?php esc_html_e('Let an AI assistant guide you', 'reviews-for-google-my-business'); ?></h3>
                <p><?php esc_html_e('Copy this prompt into an AI assistant that can act in your browser. It is pre-filled with your website address and redirect URI.', 'reviews-for-google-my-business'); ?></p>
            </div>
            <p class="gmb-ai-card-actions">
                <button type="button" class="button button-primary" data-gmb-copy="wgmbr-ai-prompt">
                    <span class="gmb-btn-icon is-copy" aria-hidden="true"></span>
                    <span class="gmb-btn-label"><?php esc_html_e('Copy the prompt', 'reviews-for-google-my-business'); ?></span>
                </button>
                <span class="gmb-copy-status screen-reader-text" role="status"></span>
            </p>
        </div>

        <p class="gmb-inline-notice">
            <span class="gmb-icon is-warning" aria-hidden="true"></span>
            <span><?php esc_html_e('Stay in front of the screen: the assistant acts with your Google account. It never needs your password, and the Client Secret should never be pasted in the conversation.', 'reviews-for-google-my-business'); ?></span>
        </p>

        <details class="gmb-ai-card-preview">
            <summary><?php esc_html_e('Preview the prompt', 'reviews-for-google-my-business'); ?></summary>
            <label for="wgmbr-ai-prompt" class="screen-reader-text"><?php esc_html_e('Prompt for an AI assistant', 'reviews-for-google-my-business'); ?></label>
            <textarea id="wgmbr-ai-prompt" class="gmb-ai-prompt large-text code" rows="14" readonly><?php echo esc_textarea(wgmbr_get_ai_setup_prompt()); ?></textarea>
        </details>
    </div>

    <!-- Prerequisites -->
    <div class="card" id="wgmbr-doc-prerequisites">
        <h3><?php esc_html_e('Before you start', 'reviews-for-google-my-business'); ?></h3>
        <p><?php esc_html_e('Google only grants access to the Business Profile APIs when these conditions are met:', 'reviews-for-google-my-business'); ?></p>
        <ul class="gmb-check-list">
            <li><?php echo wp_kses_post(__('Your Business Profile is <strong>verified and has been active for more than 60 days</strong>.', 'reviews-for-google-my-business')); ?></li>
            <li><?php echo wp_kses_post(__('The profile shows <strong>a website representing the business</strong>.', 'reviews-for-google-my-business')); ?></li>
            <li><?php echo wp_kses_post(__('You use the <strong>Google account that owns or manages the profile</strong>. Agencies: your client must make the access request with their own account and project.', 'reviews-for-google-my-business')); ?></li>
            <li><?php echo wp_kses_post(__('Your WordPress site uses <strong>HTTPS</strong> (required to save the credentials).', 'reviews-for-google-my-business')); ?></li>
        </ul>
        <p>
            <?php
            printf(
                /* translators: %s: link to Google's prerequisites page */
                esc_html__('Official reference: %s.', 'reviews-for-google-my-business'),
                wp_kses_post($wgmbr_doc_link(WGMBR_PREREQS_URL, __('Google Business Profile API prerequisites', 'reviews-for-google-my-business')))
            );
            ?>
        </p>
    </div>

    <!-- STEP 1 -->
    <div class="card" id="wgmbr-doc-step-1">
        <?php $wgmbr_doc_title(1, __('1. Create a Google Cloud project', 'reviews-for-google-my-business')); ?>
        <ol>
            <li>
                <?php
                printf(
                    /* translators: %s: link to Google Cloud Console */
                    esc_html__('Open %s and sign in with the Google account that manages your Business Profile.', 'reviews-for-google-my-business'),
                    wp_kses_post($wgmbr_doc_link('https://console.cloud.google.com/projectcreate', __('Google Cloud Console → New project', 'reviews-for-google-my-business')))
                );
                ?>
            </li>
            <li><?php esc_html_e('Enter a project name (e.g. "My website reviews"). Leave the organization empty if you do not have one.', 'reviews-for-google-my-business'); ?></li>
            <li><?php echo wp_kses_post(__('Click <strong>"Create"</strong>, wait a few seconds, then select the project in the top bar.', 'reviews-for-google-my-business')); ?></li>
            <li>
                <?php
                printf(
                    /* translators: %s: link to the Google Cloud dashboard */
                    wp_kses_post(__('On the %s, write down the <strong>Project number</strong> (12 digits, "Project info" card). You need it for step 2.', 'reviews-for-google-my-business')),
                    wp_kses_post($wgmbr_doc_link('https://console.cloud.google.com/home/dashboard', __('project dashboard', 'reviews-for-google-my-business')))
                );
                ?>
            </li>
        </ol>

        <div class="gmb-notice warning">
            <p>
                <strong><?php esc_html_e('Note:', 'reviews-for-google-my-business'); ?></strong> <?php esc_html_e('Make sure you have the correct project selected in the top navigation bar before proceeding to the next steps.', 'reviews-for-google-my-business'); ?>
            </p>
        </div>
    </div>

    <!-- STEP 2 -->
    <div class="card" id="wgmbr-doc-step-2">
        <?php $wgmbr_doc_title(2, __('2. Request access to the Business Profile API (do it now)', 'reviews-for-google-my-business')); ?>
        <p><?php esc_html_e('The Business Profile APIs are restricted: without Google\'s approval, every request is refused, even with a correct configuration. Approval is granted per Google Cloud project.', 'reviews-for-google-my-business'); ?></p>
        <ol>
            <li>
                <?php
                printf(
                    /* translators: %s: link to the access request form */
                    esc_html__('Open the %s.', 'reviews-for-google-my-business'),
                    wp_kses_post($wgmbr_doc_link(WGMBR_ACCESS_FORM_URL, __('Business Profile API contact form', 'reviews-for-google-my-business')))
                );
                ?>
            </li>
            <li><?php echo wp_kses_post(__('In the drop-down menu, choose <strong>"Application for Basic API Access"</strong>.', 'reviews-for-google-my-business')); ?></li>
            <li><?php echo wp_kses_post(__('Fill in the form: the email of the profile owner or manager, the business name, the website shown on the profile and the <strong>Project number</strong> from step 1.', 'reviews-for-google-my-business')); ?></li>
            <li><?php echo wp_kses_post(__('Click <strong>"Send"</strong>. Google answers by email, within 14 days.', 'reviews-for-google-my-business')); ?></li>
        </ol>
        <div class="gmb-notice info">
            <p><?php esc_html_e('How to know whether you are approved: in Google Cloud, open the "Quotas" page of the "My Business Account Management API" (step 5). 0 requests per minute = not approved yet; 300 = approved. Never ask for a quota increase: it is not the same procedure.', 'reviews-for-google-my-business'); ?></p>
        </div>
    </div>

    <!-- STEP 3 -->
    <div class="card" id="wgmbr-doc-step-3">
        <?php $wgmbr_doc_title(3, __('3. Configure the consent screen and publish the app', 'reviews-for-google-my-business')); ?>
        <p><?php esc_html_e('This is the screen Google shows when you connect the plugin to your account.', 'reviews-for-google-my-business'); ?></p>
        <ol>
            <li>
                <?php
                printf(
                    /* translators: %s: link to Google Auth Platform */
                    wp_kses_post(__('Open %s and click <strong>"Get started"</strong>.', 'reviews-for-google-my-business')),
                    wp_kses_post($wgmbr_doc_link('https://console.cloud.google.com/auth/overview', __('Google Auth Platform', 'reviews-for-google-my-business')))
                );
                ?>
            </li>
            <li>
                <?php echo wp_kses_post(__('Fill in the configuration and click <strong>"Create"</strong>:', 'reviews-for-google-my-business')); ?>
                <div class="config-table">
                    <table>
                        <tr>
                            <th><?php esc_html_e('App information', 'reviews-for-google-my-business'); ?></th>
                            <td><p><?php esc_html_e('App name: the name of your website. Support email: your email address.', 'reviews-for-google-my-business'); ?></p></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('Audience', 'reviews-for-google-my-business'); ?></th>
                            <td><p><?php esc_html_e('Choose : "External" (if you have a Google Workspace account choose "Internal")', 'reviews-for-google-my-business'); ?></p></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('Contact information', 'reviews-for-google-my-business'); ?></th>
                            <td><p><?php esc_html_e('Your email address, then accept the Google API Services User Data Policy.', 'reviews-for-google-my-business'); ?></p></td>
                        </tr>
                    </table>
                </div>
            </li>
            <li><?php echo wp_kses_post(__('"External" audience only: in <strong>"Audience"</strong>, click <strong>"Publish app"</strong> and confirm.', 'reviews-for-google-my-business')); ?></li>
        </ol>

        <div class="gmb-notice warning">
            <p><?php esc_html_e('Why publish? An app left in "Testing" mode is disconnected by Google after 7 days: the automatic synchronization would stop every week. Publishing does not make anything public: only Google accounts that manage your profile can use the connection.', 'reviews-for-google-my-business'); ?></p>
        </div>
        <p><?php esc_html_e('When you connect, Google may display "Google hasn\'t verified this app": it is your own app. Click "Advanced", then "Go to … (unsafe)" to continue.', 'reviews-for-google-my-business'); ?></p>
    </div>

    <!-- STEP 4 -->
    <div class="card" id="wgmbr-doc-step-4">
        <?php $wgmbr_doc_title(4, __('4. Create the OAuth client and save the credentials', 'reviews-for-google-my-business')); ?>
        <ol>
            <li>
                <?php
                printf(
                    /* translators: %s: link to the OAuth client creation page */
                    esc_html__('Open %s.', 'reviews-for-google-my-business'),
                    wp_kses_post($wgmbr_doc_link('https://console.cloud.google.com/auth/clients/create', __('Google Auth Platform → Clients → Create client', 'reviews-for-google-my-business')))
                );
                ?>
            </li>
            <li>
                <?php echo wp_kses_post(__('Fill the OAuth client ID configuration and click on <strong>"Create"</strong>', 'reviews-for-google-my-business')); ?>
                <div class="config-table">
                    <table>
                        <tr>
                            <th><?php esc_html_e('Application type', 'reviews-for-google-my-business'); ?></th>
                            <td><p><?php echo wp_kses_post(__('Select <strong>"Web application"</strong>', 'reviews-for-google-my-business')); ?></p></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('Name', 'reviews-for-google-my-business'); ?></th>
                            <td><p><?php esc_html_e('Give it a descriptive name ("WordPress GMB Reviews Plugin")', 'reviews-for-google-my-business'); ?></p></td>
                        </tr>
                        <tr>
                            <th><?php esc_html_e('Authorized redirect URIs', 'reviews-for-google-my-business'); ?></th>
                            <td>
                                <p><?php echo wp_kses_post(__('Click <strong>"+ ADD URI"</strong> and paste exactly:', 'reviews-for-google-my-business')); ?></p>
                                <p class="gmb-copy-field">
                                    <label for="wgmbr-doc-redirect-uri" class="screen-reader-text"><?php esc_html_e('Authorized redirect URIs', 'reviews-for-google-my-business'); ?></label>
                                    <input type="text" id="wgmbr-doc-redirect-uri" class="large-text code" value="<?php echo esc_attr($wgmbr_redirect_uri); ?>" readonly>
                                    <button type="button" class="button button-primary" data-gmb-copy="wgmbr-doc-redirect-uri"><span class="gmb-btn-icon is-copy" aria-hidden="true"></span><span class="gmb-btn-label"><?php esc_html_e('Copy', 'reviews-for-google-my-business'); ?></span></button>
                                    <span class="gmb-copy-status screen-reader-text" role="status"></span>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>
            </li>
            <li><?php echo wp_kses_post(__('Google displays your <strong>Client ID</strong> and <strong>Client Secret</strong>. Copy them now: the secret is shown only once.', 'reviews-for-google-my-business')); ?></li>
            <li>
                <?php
                printf(
                    /* translators: %s: link to the credentials card of the Configuration tab */
                    esc_html__('Paste them in %s and save.', 'reviews-for-google-my-business'),
                    '<a href="#wgmbr-card-credentials">' . esc_html__('Configuration → 1. Google API Configuration', 'reviews-for-google-my-business') . '</a>'
                );
                ?>
            </li>
        </ol>

        <div class="gmb-notice warning">
            <p><?php esc_html_e('Lost the Client Secret? Open the client in Google Cloud, click "Add secret", paste the new secret in the plugin, then delete the old one.', 'reviews-for-google-my-business'); ?></p>
        </div>
    </div>

    <!-- STEP 5 -->
    <div class="card" id="wgmbr-doc-step-5">
        <?php $wgmbr_doc_title(5, __('5. Once approved: enable the APIs', 'reviews-for-google-my-business')); ?>
        <p><?php esc_html_e('When Google has approved your request, open each API below (with your project selected) and click "Enable":', 'reviews-for-google-my-business'); ?></p>
        <ul class="gmb-check-list">
            <?php foreach (wgmbr_get_required_apis() as $wgmbr_service => $wgmbr_api_url): ?>
                <li><?php echo wp_kses_post($wgmbr_doc_link($wgmbr_api_url, wgmbr_get_api_service_label($wgmbr_service))); ?></li>
            <?php endforeach; ?>
        </ul>
        <p><?php esc_html_e('The "Google My Business API" (reviews) may only appear once the access is approved. Enabling takes effect within a few minutes.', 'reviews-for-google-my-business'); ?></p>
    </div>

    <!-- STEP 6 -->
    <div class="card" id="wgmbr-doc-step-6">
        <?php $wgmbr_doc_title(6, __('6. Connect and import your reviews', 'reviews-for-google-my-business')); ?>
        <ol>
            <li><?php echo wp_kses_post(__('In the Configuration tab, click <strong>"Connect with Google"</strong> and choose the account that manages your profile.', 'reviews-for-google-my-business')); ?></li>
            <li><?php esc_html_e('Select your business location.', 'reviews-for-google-my-business'); ?></li>
            <li><?php echo wp_kses_post(__('Click <strong>"Test reviews retrieval"</strong>: your reviews are imported.', 'reviews-for-google-my-business')); ?></li>
            <li><?php esc_html_e('Keep the automatic synchronization enabled (once a day by default) and add the [wgmbr_reviews] shortcode to a page.', 'reviews-for-google-my-business'); ?></li>
        </ol>
        <div class="gmb-notice success">
            <p>
                <?php
                printf(
                    /* translators: %s: link to the setup checklist of the Configuration tab */
                    esc_html__('If a step fails, the status next to each step title and the %s tell you exactly what is missing.', 'reviews-for-google-my-business'),
                    '<a href="#wgmbr-setup-card">' . esc_html__('setup checklist of the Configuration tab', 'reviews-for-google-my-business') . '</a>'
                );
                ?>
            </p>
        </div>
    </div>

    <!-- Quota -->
    <div class="card">
        <h3><?php esc_html_e('How the plugin uses Google\'s quotas', 'reviews-for-google-my-business'); ?></h3>
        <p><?php echo wp_kses_post(__('Your visitors <strong>never</strong> trigger a request to Google: reviews are stored in your WordPress database and displayed from there.', 'reviews-for-google-my-business')); ?></p>
        <p><?php esc_html_e('Google is called only during a synchronization (automatic, once a day by default, or when you click "Test reviews retrieval"), with a few requests each time. Approved projects are allowed 300 requests per minute: the plugin stays far below this limit, even if several sites share the same project.', 'reviews-for-google-my-business'); ?></p>
    </div>

    <!-- Troubleshooting -->
    <div class="card">
        <h3><?php esc_html_e('Troubleshooting', 'reviews-for-google-my-business'); ?></h3>

        <details class="accordion-details">
            <summary><?php esc_html_e('Error 429 "Quota exceeded" or quota at 0', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('Your project is not approved yet. Check that the access request (step 2) was sent with the right project number and wait for Google\'s answer. Do not request a quota increase.', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('Error 403 "API has not been used in project … or it is disabled"', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('One of the three APIs is not enabled (step 5). The status of step 5 links directly to the missing one.', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('Error: "redirect_uri_mismatch" or "Invalid OAuth Redirect URI"', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('The redirect URI saved in Google Cloud must be exactly the one shown in step 4 (same http/https, same www, no extra space). Also check that the client type is "Web application".', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('Error 406 "Not Acceptable" or 403 when returning from Google', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('The firewall of your hosting (often ModSecurity) probably blocked the return to your site. Copy the full address of the error page, then paste it in the Configuration tab, under "Error 406 or 403 when returning from Google?", within 10 minutes. Never share this address: it contains a temporary access code.', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('The connection stops working after 7 days', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('Your app is still in "Testing" mode. Publish it (step 3), then click "Re-authenticate" in the Configuration tab.', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('Error: "Access blocked" or "This app is blocked"', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('The app is in "Testing" mode and your account is not a test user, or the consent screen is incomplete. Publish the app (step 3), or add your account in "Audience → Test users".', 'reviews-for-google-my-business'); ?></p>
        </details>

        <details class="accordion-details">
            <summary><?php esc_html_e('Connected, but no location found', 'reviews-for-google-my-business'); ?></summary>
            <p><?php esc_html_e('The Google account you connected does not manage the Business Profile. Click "Revoke access", then connect with the owner or manager account.', 'reviews-for-google-my-business'); ?></p>
        </details>

        <hr>

        <p>
            <?php esc_html_e('Need more help?', 'reviews-for-google-my-business'); ?>
            <?php echo wp_kses_post($wgmbr_doc_link('https://developers.google.com/my-business/content/basic-setup', __('Visit Google\'s Official Documentation', 'reviews-for-google-my-business'))); ?>
        </p>
    </div>
</div>
