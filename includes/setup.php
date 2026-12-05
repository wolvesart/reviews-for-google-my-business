<?php
/**
 * Guided setup: Google API diagnosis, self-checking setup checklist and
 * AI assistant prompt
 *
 * The checklist is computed from the plugin state (credentials, token,
 * selected location, last sync) and from the last answer Google gave to an
 * API call (option wgmbr_api_health), so it ticks itself as the user progresses.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WGMBR_ACCESS_FORM_URL', 'https://support.google.com/business/contact/api_default');
define('WGMBR_PREREQS_URL', 'https://developers.google.com/my-business/content/prereqs');

// ============================================================================
// GOOGLE API DIAGNOSIS
// ============================================================================

/**
 * Human name of a Google API service, as shown in the Cloud Console library
 *
 * @param string $service e.g. "mybusinessaccountmanagement.googleapis.com"
 * @return string
 */
function wgmbr_get_api_service_label($service) {
    $labels = array(
        'mybusinessaccountmanagement.googleapis.com' => 'My Business Account Management API',
        'mybusinessbusinessinformation.googleapis.com' => 'My Business Business Information API',
        'mybusiness.googleapis.com' => 'Google My Business API',
    );

    return isset($labels[$service]) ? $labels[$service] : $service;
}

/**
 * APIs the plugin calls, with their Cloud Console library page
 *
 * @return array service => library URL
 */
function wgmbr_get_required_apis() {
    $services = array(
        'mybusinessaccountmanagement.googleapis.com',
        'mybusinessbusinessinformation.googleapis.com',
        'mybusiness.googleapis.com',
    );

    $apis = array();
    foreach ($services as $service) {
        $apis[$service] = 'https://console.cloud.google.com/apis/library/' . $service;
    }

    return $apis;
}

/**
 * Turn a Google API error response into an actionable diagnosis
 *
 * Google answers with a structured google.rpc error: the ErrorInfo detail
 * tells a disabled API (403 SERVICE_DISABLED) apart from a project that has
 * not been approved yet (429 with a quota limit of 0 requests per minute).
 *
 * @param int $status_code HTTP status
 * @param mixed $body Decoded JSON body
 * @param string $service Service that was called (fallback when Google does not say)
 * @return array {code, message, service, action_url}
 */
function wgmbr_diagnose_api_error($status_code, $body, $service = '') {
    $error = (is_array($body) && isset($body['error']) && is_array($body['error'])) ? $body['error'] : array();
    $google_message = isset($error['message']) ? (string) $error['message'] : '';
    $reason = '';
    $metadata = array();

    if (!empty($error['details']) && is_array($error['details'])) {
        foreach ($error['details'] as $detail) {
            if (is_array($detail) && !empty($detail['reason'])) {
                $reason = (string) $detail['reason'];
                $metadata = (isset($detail['metadata']) && is_array($detail['metadata'])) ? $detail['metadata'] : array();
                break;
            }
        }
    }

    if (!empty($metadata['service'])) {
        $service = (string) $metadata['service'];
    }

    $project_number = '';
    if (!empty($metadata['consumer']) && preg_match('/(\d+)/', (string) $metadata['consumer'], $matches)) {
        $project_number = $matches[1];
    }

    $diagnosis = array(
        'code' => 'unknown',
        'message' => '',
        'service' => $service,
        'action_url' => '',
    );

    // API not enabled in the Cloud project
    if ($reason === 'SERVICE_DISABLED' || ($status_code === 403 && preg_match('/has not been used|is disabled/i', $google_message))) {
        $url = $service ? 'https://console.cloud.google.com/apis/library/' . $service : 'https://console.cloud.google.com/apis/library';
        if ($project_number) {
            $url = add_query_arg('project', $project_number, $url);
        }

        $diagnosis['code'] = 'api_disabled';
        $diagnosis['action_url'] = $url;
        $diagnosis['message'] = sprintf(
            /* translators: %s: Google API name, e.g. "My Business Account Management API" */
            __('The "%s" is not enabled in your Google Cloud project. Enable it, wait two minutes, then test again.', 'reviews-for-google-my-business'),
            wgmbr_get_api_service_label($service)
        );

        return $diagnosis;
    }

    if ($status_code === 429) {
        $limit = isset($metadata['quota_limit_value']) ? (string) $metadata['quota_limit_value'] : '';

        // A quota of 0 requests per minute = access not granted yet. The plugin
        // makes a handful of requests per day, it can never hit a real quota.
        if ($limit === '' || $limit === '0') {
            $diagnosis['code'] = 'not_approved';
            $diagnosis['action_url'] = WGMBR_ACCESS_FORM_URL;
            $diagnosis['message'] = __('Google has not approved API access for this Google Cloud project yet (its quota is 0 requests per minute). Submit the access request (Documentation, step 2) and wait for Google\'s answer, which can take up to 14 days. Do not request a quota increase.', 'reviews-for-google-my-business');
        } else {
            $diagnosis['code'] = 'rate_limited';
            $diagnosis['message'] = __('Google temporarily limited the requests. Try again in a minute.', 'reviews-for-google-my-business');
        }

        return $diagnosis;
    }

    if ($status_code === 401) {
        $diagnosis['code'] = 'unauthenticated';
        $diagnosis['message'] = wgmbr_get_reconnect_message();

        return $diagnosis;
    }

    if ($status_code === 403) {
        $diagnosis['code'] = 'permission_denied';
        $diagnosis['message'] = __('The connected Google account cannot access this Business Profile. Reconnect with a Google account that is an owner or manager of the profile.', 'reviews-for-google-my-business');

        return $diagnosis;
    }

    if ($status_code === 404) {
        $diagnosis['code'] = 'not_found';
        $diagnosis['message'] = __('The selected business location no longer exists or is no longer accessible. Select your location again.', 'reviews-for-google-my-business');

        return $diagnosis;
    }

    $diagnosis['message'] = sprintf(
        /* translators: 1: HTTP status code, 2: error message returned by Google */
        __('Google returned an error (code %1$d): %2$s', 'reviews-for-google-my-business'),
        (int) $status_code,
        $google_message !== '' ? $google_message : __('no details', 'reviews-for-google-my-business')
    );

    return $diagnosis;
}

/**
 * Message shown when the Google connection is no longer valid
 *
 * @return string
 */
function wgmbr_get_reconnect_message() {
    return __('The connection with Google has expired or was revoked. Click "Re-authenticate". If this happens every week, publish your app in Google Cloud (Documentation, step 3): apps left in "Testing" mode are disconnected after 7 days.', 'reviews-for-google-my-business');
}

/**
 * Remember the last answer Google gave to an API call (drives the checklist)
 *
 * @param int $status_code HTTP status
 * @param mixed $body Decoded JSON body
 * @param string $service Service that was called
 */
function wgmbr_record_api_health($status_code, $body, $service) {
    if ((int) $status_code === 200) {
        $health = array('status' => 'ok', 'service' => $service, 'time' => time());
    } else {
        $diagnosis = wgmbr_diagnose_api_error((int) $status_code, $body, $service);
        $health = array_merge($diagnosis, array('status' => 'error', 'http_status' => (int) $status_code, 'time' => time()));
    }

    update_option('wgmbr_api_health', $health, false);
}

/**
 * Remember that the stored refresh token was refused by Google
 */
function wgmbr_record_token_failure() {
    update_option('wgmbr_api_health', array(
        'status' => 'error',
        'code' => 'token_expired',
        'message' => wgmbr_get_reconnect_message(),
        'service' => 'oauth2.googleapis.com',
        'action_url' => '',
        'time' => time(),
    ), false);
}

/**
 * Last known API health
 *
 * @return array Empty when no API call was made yet
 */
function wgmbr_get_api_health() {
    $health = get_option('wgmbr_api_health', array());

    return is_array($health) ? $health : array();
}

/**
 * Call Google now to check access (used by the "Check again" button)
 *
 * Without a selected location, accounts and locations are fetched (this also
 * fills the location list). With a location, one page of reviews is
 * requested: it tests the three APIs and the approval in a few requests.
 */
function wgmbr_check_api_access() {
    if (wgmbr_get_token('wgmbr_refresh_token') === '') {
        return;
    }

    $access_token = wgmbr_get_valid_access_token();
    if (!$access_token) {
        return; // wgmbr_refresh_access_token() recorded the failure
    }

    if (!WGMBR_ACCOUNT_ID || !WGMBR_LOCATION_ID) {
        wgmbr_auto_fetch_accounts_and_locations();
        return;
    }

    delete_transient('wgmbr_accounts_cache');
    $accounts = wgmbr_list_accounts();

    if (!isset($accounts['error'])) {
        wgmbr_fetch_reviews_page($access_token, WGMBR_ACCOUNT_ID . '/' . WGMBR_LOCATION_ID);
    }
}

// ============================================================================
// SETUP CHECKLIST
// ============================================================================

/**
 * Setup steps with their current status
 *
 * @return array[] Each step: id, label, status (done|todo|error), hint, link_url, link_label,
 *                 guide_step (number of the Documentation step that explains it)
 */
function wgmbr_get_setup_steps() {
    $has_credentials = wgmbr_get_client_id() !== '' && wgmbr_has_client_secret();
    $has_token = wgmbr_get_token('wgmbr_refresh_token') !== '';
    $has_location = WGMBR_ACCOUNT_ID && WGMBR_LOCATION_ID;
    $health = wgmbr_get_api_health();
    $health_code = ($health && $health['status'] === 'error') ? (string) $health['code'] : '';
    $api_ok = $health && $health['status'] === 'ok';
    $last_sync = get_option('wgmbr_last_sync', array());
    $token_broken = in_array($health_code, array('token_expired', 'unauthenticated'), true);

    $steps = array();

    $steps[] = array(
        'id' => 'credentials',
        'label' => __('Google Cloud project and OAuth client created, credentials saved', 'reviews-for-google-my-business'),
        'status' => $has_credentials ? 'done' : 'todo',
        'hint' => __('Follow steps 1 to 4 of the Documentation, then paste the Client ID and Client Secret in the plugin.', 'reviews-for-google-my-business'),
        'link_url' => '#wgmbr-card-credentials',
        'link_label' => __('Enter the credentials', 'reviews-for-google-my-business'),
        'guide_step' => 1,
    );

    $steps[] = array(
        'id' => 'connected',
        'label' => __('Google account connected', 'reviews-for-google-my-business'),
        'status' => ($has_token && $token_broken) ? 'error' : ($has_token ? 'done' : 'todo'),
        'hint' => ($has_token && $token_broken)
            ? $health['message']
            : __('Click "Connect with Google" and choose the Google account that owns or manages your Business Profile.', 'reviews-for-google-my-business'),
        'link_url' => '#wgmbr-card-oauth',
        'link_label' => __('Connect', 'reviews-for-google-my-business'),
        // A connection that keeps expiring comes from the consent screen (step 3)
        'guide_step' => ($has_token && $token_broken) ? 3 : 6,
    );

    // Approval and enabled APIs can only be checked by calling Google
    if ($api_ok) {
        $approved = array('done', '');
        $apis = array('done', '');
    } elseif ($health_code === 'not_approved') {
        $approved = array('error', $health['message']);
        $apis = array('todo', __('Possible only once Google has approved the access.', 'reviews-for-google-my-business'));
    } elseif ($health_code === 'api_disabled') {
        $approved = array('todo', __('Will be checked once the APIs are enabled.', 'reviews-for-google-my-business'));
        $apis = array('error', $health['message']);
    } else {
        $pending = __('Checked automatically once your Google account is connected.', 'reviews-for-google-my-business');
        $approved = array('todo', $pending . ' ' . __('Google answers within 14 days.', 'reviews-for-google-my-business'));
        $apis = array('todo', $pending);
    }

    $steps[] = array(
        'id' => 'approved',
        'label' => __('API access approved by Google', 'reviews-for-google-my-business'),
        'status' => $approved[0],
        'hint' => $approved[1],
        'link_url' => WGMBR_ACCESS_FORM_URL,
        'link_label' => __('Access request form', 'reviews-for-google-my-business'),
        'guide_step' => 2,
    );

    $steps[] = array(
        'id' => 'apis',
        'label' => __('Google Business Profile APIs enabled', 'reviews-for-google-my-business'),
        'status' => $apis[0],
        'hint' => $apis[1],
        'link_url' => ($health_code === 'api_disabled' && !empty($health['action_url'])) ? $health['action_url'] : '#wgmbr-doc-step-5',
        'link_label' => __('Enable the API', 'reviews-for-google-my-business'),
        'guide_step' => 5,
    );

    $steps[] = array(
        'id' => 'location',
        'label' => __('Business location selected', 'reviews-for-google-my-business'),
        'status' => $has_location ? 'done' : 'todo',
        'hint' => __('Choose the Business Profile whose reviews you want to display.', 'reviews-for-google-my-business'),
        'link_url' => '#wgmbr-card-location',
        'link_label' => __('Select the location', 'reviews-for-google-my-business'),
        'guide_step' => 6,
    );

    $sync_failed = !empty($last_sync) && !empty($last_sync['error']);
    $sync_done = !empty($last_sync) && empty($last_sync['error']);
    $steps[] = array(
        'id' => 'imported',
        'label' => __('Reviews imported', 'reviews-for-google-my-business'),
        'status' => $sync_done ? 'done' : ($sync_failed ? 'error' : 'todo'),
        'hint' => $sync_failed
            ? (string) $last_sync['message']
            : __('Click "Test reviews retrieval" to import your reviews.', 'reviews-for-google-my-business'),
        'link_url' => '#wgmbr-card-test',
        'link_label' => __('Import the reviews', 'reviews-for-google-my-business'),
        'guide_step' => 6,
    );

    $steps[] = array(
        'id' => 'auto_sync',
        'label' => __('Automatic synchronization enabled', 'reviews-for-google-my-business'),
        'status' => wgmbr_get_sync_frequency() !== 'off' ? 'done' : 'todo',
        'hint' => __('New reviews then appear on your site without any action.', 'reviews-for-google-my-business'),
        'link_url' => '#wgmbr-auto-sync',
        'link_label' => __('Choose a frequency', 'reviews-for-google-my-business'),
        'guide_step' => 6,
    );

    return $steps;
}

/**
 * Checklist markup (also returned by AJAX to refresh it in place)
 *
 * @return string HTML, every value escaped
 */
function wgmbr_get_setup_checklist_html() {
    $steps = wgmbr_get_setup_steps();
    $done = count(array_filter($steps, function ($step) {
        return $step['status'] === 'done';
    }));
    $total = count($steps);

    // Each step is drawn as a box (.gmb-setup-check): empty, checked or warning
    $status_labels = array(
        'done' => __('Done', 'reviews-for-google-my-business'),
        'todo' => __('To do', 'reviews-for-google-my-business'),
        'error' => __('Action needed', 'reviews-for-google-my-business'),
    );

    $health = wgmbr_get_api_health();

    ob_start();
    ?>
    <div class="gmb-setup-checklist<?php echo $done === $total ? ' is-complete' : ''; ?>">
        <p class="gmb-setup-progress">
            <strong>
                <?php
                printf(
                    /* translators: 1: completed steps, 2: total steps */
                    esc_html__('Setup: %1$d of %2$d steps completed', 'reviews-for-google-my-business'),
                    (int) $done,
                    (int) $total
                );
                ?>
            </strong>
            <progress max="<?php echo (int) $total; ?>" value="<?php echo (int) $done; ?>" aria-hidden="true"></progress>
        </p>

        <ol class="gmb-setup-steps">
            <?php foreach ($steps as $step):
                $is_external = strpos($step['link_url'], 'http') === 0;
                $guide_url = '#wgmbr-doc-step-' . (int) $step['guide_step'];
                ?>
                <li class="gmb-setup-step is-<?php echo esc_attr($step['status']); ?>">
                    <span class="gmb-setup-check is-<?php echo esc_attr($step['status']); ?>" aria-hidden="true"></span>
                    <div class="gmb-setup-step-body">
                        <span class="gmb-setup-step-label">
                            <?php echo esc_html($step['label']); ?>
                            <span class="screen-reader-text">(<?php echo esc_html($status_labels[$step['status']]); ?>)</span>
                        </span>
                        <?php if ($step['status'] !== 'done'): ?>
                            <?php if ($step['hint'] !== ''): ?>
                                <span class="gmb-setup-step-hint"><?php echo esc_html($step['hint']); ?></span>
                            <?php endif; ?>
                            <span class="gmb-setup-step-links">
                                <?php if ($step['link_url'] !== $guide_url): ?>
                                    <a class="gmb-setup-step-link gmb-setup-step-guide" href="<?php echo esc_url($guide_url); ?>">
                                        <?php
                                        printf(
                                            /* translators: %d: step number in the Documentation tab */
                                            esc_html__('Guide: step %d', 'reviews-for-google-my-business'),
                                            (int) $step['guide_step']
                                        );
                                        ?>
                                    </a>
                                    <span class="gmb-setup-step-links-sep" aria-hidden="true"></span>
                                <?php endif; ?>
                                <a class="gmb-setup-step-link" href="<?php echo esc_url($step['link_url']); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                                    <?php echo esc_html($step['link_label']); ?><?php if ($is_external): ?><span class="dashicons dashicons-external" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'reviews-for-google-my-business'); ?></span><?php endif; ?>
                                </a>
                            </span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <?php if (wgmbr_get_token('wgmbr_refresh_token') !== ''): ?>
            <p class="gmb-setup-actions">
                <button type="button" class="button button-secondary gmb-setup-recheck">
                    <?php esc_html_e('Check again with Google', 'reviews-for-google-my-business'); ?>
                </button>
                <?php if (!empty($health['time'])): ?>
                    <span class="description">
                        <?php
                        printf(
                            /* translators: %s: human readable time difference, e.g. "5 minutes" */
                            esc_html__('Last answer from Google: %s ago', 'reviews-for-google-my-business'),
                            esc_html(human_time_diff((int) $health['time']))
                        );
                        ?>
                    </span>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}

// ============================================================================
// DOCUMENTATION STEP STATUS
// ============================================================================

/**
 * Status of each step of the Documentation guide, derived from the checklist
 *
 * Some Google-side actions cannot be seen by the plugin (project created,
 * access request sent, app published): they are deduced from what follows
 * them, so a step can stay "to do" while it is actually done.
 *
 * @param array[]|null $steps Result of wgmbr_get_setup_steps(), computed when null
 * @return array[] Keyed by guide step number (1 to 6). Each: status
 *                 (done|todo|pending|error), hint, link_url, link_label
 */
function wgmbr_get_doc_steps_status($steps = null) {
    if ($steps === null) {
        $steps = wgmbr_get_setup_steps();
    }

    $by_id = array();
    foreach ($steps as $step) {
        $by_id[$step['id']] = $step;
    }

    $status = function ($state, $hint = '', $link_url = '', $link_label = '') {
        return array(
            'status' => $state,
            'hint' => $hint,
            'link_url' => $link_url,
            'link_label' => $link_label,
        );
    };

    $credentials = $by_id['credentials'];
    $connected = $by_id['connected'];
    $approved = $by_id['approved'];
    $apis = $by_id['apis'];
    $config_card = '#wgmbr-setup-card';

    $doc = array();

    // 1. Cloud project: it exists once an OAuth client was created in it
    $doc[1] = $status($credentials['status'] === 'done' ? 'done' : 'todo');

    // 2. Access request: only Google's answer is visible
    if ($approved['status'] === 'done') {
        $doc[2] = $status('done');
    } elseif ($approved['status'] === 'error') {
        $doc[2] = $status(
            'pending',
            __('Google has not approved this Google Cloud project yet.', 'reviews-for-google-my-business'),
            $config_card,
            __('Check again from the Configuration tab', 'reviews-for-google-my-business')
        );
    } else {
        $doc[2] = $status('todo');
    }

    // 3. Consent screen: a working connection proves it is configured
    if ($connected['status'] === 'error') {
        $doc[3] = $status('error', $connected['hint'], $connected['link_url'], __('Re-authenticate', 'reviews-for-google-my-business'));
    } else {
        $doc[3] = $status($connected['status']);
    }

    // 4. OAuth client and credentials saved in the plugin
    $doc[4] = $credentials['status'] === 'done'
        ? $status('done')
        : $status('todo', '', $credentials['link_url'], $credentials['link_label']);

    // 5. APIs enabled (known once Google answered a call)
    if ($apis['status'] === 'error') {
        $doc[5] = $status('error', $apis['hint'], $apis['link_url'], $apis['link_label']);
    } else {
        $doc[5] = $status($apis['status']);
    }

    // 6. Connect and import: four checklist steps
    $last_steps = array($connected, $by_id['location'], $by_id['imported'], $by_id['auto_sync']);
    $done = 0;
    $next = null;
    $has_error = false;
    foreach ($last_steps as $step) {
        if ($step['status'] === 'done') {
            $done++;
        } elseif ($step['status'] === 'error' && !$has_error) {
            // The link goes to the failing action first
            $has_error = true;
            $next = $step;
        } elseif ($next === null) {
            $next = $step;
        }
    }

    if ($next === null) {
        $doc[6] = $status('done');
    } else {
        $doc[6] = $status(
            $has_error ? 'error' : 'todo',
            sprintf(
                /* translators: 1: completed actions, 2: total actions */
                __('%1$d of %2$d done.', 'reviews-for-google-my-business'),
                $done,
                count($last_steps)
            ),
            $next['link_url'],
            $next['link_label']
        );
    }

    return $doc;
}

/**
 * Status pill of one Documentation step, shown in the step title
 * (also returned by AJAX)
 *
 * @param int $number Guide step number
 * @param array $status One entry of wgmbr_get_doc_steps_status()
 * @return string HTML, every value escaped
 */
function wgmbr_get_doc_step_pill_html($number, $status) {
    $labels = array(
        'done' => __('Done', 'reviews-for-google-my-business'),
        'todo' => __('To do', 'reviews-for-google-my-business'),
        'pending' => __('Waiting for Google', 'reviews-for-google-my-business'),
        'error' => __('Action needed', 'reviews-for-google-my-business'),
    );
    $state = isset($labels[$status['status']]) ? $status['status'] : 'todo';

    return '<span class="gmb-pill is-' . esc_attr($state) . '" data-gmb-doc-pill="' . (int) $number . '">'
        . esc_html($labels[$state]) . '</span>';
}

/**
 * What is missing for one Documentation step and where to do it, under its
 * title (also returned by AJAX). Rendered hidden when there is nothing to
 * say, so that AJAX can fill it later.
 *
 * @param int $number Guide step number
 * @param array $status One entry of wgmbr_get_doc_steps_status()
 * @return string HTML, every value escaped
 */
function wgmbr_get_doc_step_detail_html($number, $status) {
    $is_external = strpos($status['link_url'], 'http') === 0;
    $is_empty = $status['hint'] === '' && $status['link_url'] === '';

    ob_start();
    ?>
    <p class="gmb-doc-status-detail" data-gmb-doc-detail="<?php echo (int) $number; ?>"<?php echo $is_empty ? ' hidden' : ''; ?>>
        <?php if ($status['hint'] !== ''): ?>
            <span class="gmb-doc-status-hint"><?php echo esc_html($status['hint']); ?></span>
        <?php endif; ?>
        <?php if ($status['link_url'] !== ''): ?>
            <a class="gmb-doc-status-link" href="<?php echo esc_url($status['link_url']); ?>"<?php echo $is_external ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                <?php echo esc_html($status['link_label']); ?><?php if ($is_external): ?><span class="dashicons dashicons-external" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'reviews-for-google-my-business'); ?></span><?php else: ?> <span aria-hidden="true">→</span><?php endif; ?>
            </a>
        <?php endif; ?>
    </p>
    <?php
    return ob_get_clean();
}

/**
 * Every Documentation step status, keyed by step number (for AJAX refresh)
 *
 * @return array[] Each: pill, detail (HTML)
 */
function wgmbr_get_doc_steps_status_html() {
    $html = array();
    foreach (wgmbr_get_doc_steps_status() as $number => $status) {
        $html[$number] = array(
            'pill' => wgmbr_get_doc_step_pill_html($number, $status),
            'detail' => wgmbr_get_doc_step_detail_html($number, $status),
        );
    }

    return $html;
}

/**
 * AJAX: call Google now, then return the refreshed checklist
 */
function wgmbr_check_setup_ajax() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => esc_html__('Insufficient permissions', 'reviews-for-google-my-business')));
    }

    check_ajax_referer('wgmbr_admin_actions', 'nonce');

    // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above
    if (!empty($_POST['check'])) {
        wgmbr_check_api_access();
    }

    wp_send_json_success(array(
        'html' => wgmbr_get_setup_checklist_html(),
        'doc' => wgmbr_get_doc_steps_status_html(),
    ));
}
add_action('wp_ajax_wgmbr_check_setup', 'wgmbr_check_setup_ajax');

// ============================================================================
// AI ASSISTANT PROMPT
// ============================================================================

/**
 * Ready-to-paste prompt for an AI assistant that can act in the browser
 *
 * Filled with this site's values (website, redirect URI) so the assistant
 * makes no copy mistake. Each paragraph is translatable.
 *
 * @return string Plain text
 */
function wgmbr_get_ai_setup_prompt() {
    $site_name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
    $project_name = trim(mb_substr(preg_replace('/[^A-Za-z0-9 \-]/', '', remove_accents($site_name)), 0, 20)) . ' reviews';
    if ($project_name === ' reviews' || $project_name === 'reviews') {
        $project_name = 'Website reviews';
    }
    $project_name = trim($project_name);

    $apis = array();
    foreach (wgmbr_get_required_apis() as $service => $url) {
        $apis[] = '   - ' . wgmbr_get_api_service_label($service) . ' : ' . $url;
    }

    $lines = array(
        __('You are helping me connect my WordPress website to the Google Business Profile API, so that the plugin "Reviews for Google My Business" can display my Google reviews. Use the browser to carry out the steps below with me, one at a time.', 'reviews-for-google-my-business'),
        '',
        __('Rules:', 'reviews-for-google-my-business'),
        __('- I sign in to Google myself: never type, ask for or store a password.', 'reviews-for-google-my-business'),
        __('- Ask for my confirmation before submitting a form, accepting terms or publishing anything.', 'reviews-for-google-my-business'),
        __('- Never write the Client Secret in our conversation: I will copy it myself.', 'reviews-for-google-my-business'),
        __('- Google screens change often: if what you see differs from these instructions, describe it to me and ask before continuing.', 'reviews-for-google-my-business'),
        '',
        __('My information:', 'reviews-for-google-my-business'),
        /* translators: %s: website URL */
        sprintf(__('- Website: %s', 'reviews-for-google-my-business'), home_url('/')),
        /* translators: %s: OAuth redirect URI */
        sprintf(__('- Authorized redirect URI (copy it exactly): %s', 'reviews-for-google-my-business'), wgmbr_get_redirect_uri()),
        __('- Google account that owns or manages my Business Profile: [ask me]', 'reviews-for-google-my-business'),
        __('- Business name, as shown on Google: [ask me]', 'reviews-for-google-my-business'),
        '',
        __('Steps:', 'reviews-for-google-my-business'),
        /* translators: 1: Google Cloud URL, 2: suggested project name */
        sprintf(__('1. Open %1$s and create a project named "%2$s" (no organization needed). Make sure it is selected in the top bar.', 'reviews-for-google-my-business'), 'https://console.cloud.google.com/projectcreate', $project_name),
        /* translators: %s: Google Cloud URL */
        sprintf(__('2. Open %s and give me the Project number (12 digits, "Project info" card). It is required for the access request.', 'reviews-for-google-my-business'), 'https://console.cloud.google.com/home/dashboard'),
        /* translators: %s: Google access request form URL */
        sprintf(__('3. Open %s, choose "Application for Basic API Access" and fill in the form with my information and the project number. Show me a summary and wait for my approval before sending. Remind me that Google answers within 14 days and that my Business Profile must have been verified for more than 60 days.', 'reviews-for-google-my-business'), WGMBR_ACCESS_FORM_URL),
        /* translators: %s: Google Cloud URL */
        sprintf(__('4. Open %s and click "Get started": app name = the name of my website, support email and contact email = my email, audience = "External" ("Internal" only if I use Google Workspace). Then, in "Audience", click "Publish app" and confirm, after asking me: otherwise the connection expires every 7 days.', 'reviews-for-google-my-business'), 'https://console.cloud.google.com/auth/overview'),
        /* translators: %s: Google Cloud URL */
        sprintf(__('5. Open %s: application type "Web application", name "WordPress reviews", then add the authorized redirect URI given above, exactly, and create the client. Tell me when the window with the Client ID and Client Secret is displayed: I will copy them myself into WordPress (Google Reviews > Configuration).', 'reviews-for-google-my-business'), 'https://console.cloud.google.com/auth/clients/create'),
        __('6. Only once Google has approved the access, enable these three APIs (button "Enable"):', 'reviews-for-google-my-business'),
        implode("\n", $apis),
        __('   If a page says the quota is 0 requests per minute, the access is not approved yet: stop and tell me. 300 means it is approved.', 'reviews-for-google-my-business'),
        '',
        __('At the end, give me a short summary: what is done, what I still have to do (copy the credentials, wait for Google\'s answer, click "Connect with Google" in WordPress).', 'reviews-for-google-my-business'),
    );

    return implode("\n", $lines);
}
