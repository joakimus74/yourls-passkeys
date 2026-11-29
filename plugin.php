<?php
/*
Plugin Name: Passkeys
Plugin URI: https://yourls.org/
Description: Passkey sign-in for YOURLS, with password login kept as a fallback until a passkey exists.
Version: 1.0.0
Author: YOURLS AI Connector contributors
Author URI: https://yourls.org/
License: MIT
*/

if (!defined('YOURLS_ABSPATH')) {
    http_response_code(403);
    exit;
}

define('PK_VERSION', '1.0.0');

require_once __DIR__ . '/includes/store.php';
require_once __DIR__ . '/includes/vault.php';
require_once __DIR__ . '/includes/ceremony.php';
require_once __DIR__ . '/includes/pages.php';
require_once __DIR__ . '/includes/http.php';
require_once __DIR__ . '/includes/api.php';
require_once __DIR__ . '/includes/admin.php';

$pkAutoload = __DIR__ . '/vendor/autoload.php';
if (is_file($pkAutoload)) {
    require_once $pkAutoload;
}

foreach ([
    'list-passkeys' => 'pk_api_list',
    'revoke-passkey' => 'pk_api_revoke',
    'rename-passkey' => 'pk_api_rename',
    'set-password-login' => 'pk_api_password',
    'create-recovery-codes' => 'pk_api_codes',
    'confirm-recovery-saved' => 'pk_api_confirm_saved',
    'create-passkey-link' => 'pk_api_link',
    'get-login-order' => 'pk_api_order_get',
    'set-login-order' => 'pk_api_order_set',
] as $pkAction => $pkCallback) {
    yourls_add_filter('api_action_' . $pkAction, $pkCallback);
}

yourls_add_filter('ai_connector_actions', 'pk_filter_actions');
yourls_add_filter('fpt_auth_modules', 'pk_auth_module');
yourls_add_filter('is_valid_user', 'pk_filter_valid');
yourls_add_filter('bodyclass', 'pk_body_class');
yourls_add_action('plugins_loaded', 'pk_dispatch');
yourls_add_action('plugins_loaded', 'pk_register_admin_page');
yourls_add_action('pre_html_head', 'pk_login_headers');
yourls_add_filter('shunt_no_frame_header', 'pk_shunt_frame_header');
yourls_add_action('html_head', 'pk_login_head');
yourls_add_filter('setcookie_httponly', 'pk_cookie_httponly');
yourls_add_filter('setcookie_samesite', 'pk_cookie_samesite');
yourls_add_action('login_form_bottom', 'pk_login_fallback');
