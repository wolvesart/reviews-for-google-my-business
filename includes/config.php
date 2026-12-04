<?php
/**
 * Reviews for Google My Business - Configuration
 */

if (!defined('ABSPATH')) {
    exit;
}

// API credentials are read on demand through helpers (see helpers.php):
// wgmbr_get_client_id(), wgmbr_get_client_secret(), wgmbr_get_redirect_uri().
// The client secret is never decrypted at plugin load time.

// Migration of plain-text or legacy-encrypted credentials (secret + OAuth tokens),
// run in admin context only so no write ever happens during a front-end request
add_action('admin_init', 'wgmbr_maybe_migrate_credentials');

define('WGMBR_ACCOUNT_ID', get_option('wgmbr_account_id', ''));
define('WGMBR_LOCATION_ID', get_option('wgmbr_location_id', ''));

// OAuth scope required by the Business Profile APIs
// Documentation: https://developers.google.com/my-business/content/basic-setup
define('WGMBR_SCOPES', 'https://www.googleapis.com/auth/business.manage');
