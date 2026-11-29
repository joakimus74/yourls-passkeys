<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_register_admin_page(): void
{
    yourls_register_plugin_page('passkeys', 'Passkeys', 'pk_admin_page');
}

function pk_admin_page(): void
{
    $result = ['errors' => [], 'status' => '', 'codes' => [], 'enroll_url' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (function_exists('yourls_verify_nonce')) {
            yourls_verify_nonce('passkeys', $_POST['nonce'] ?? false);
        }
        $result = pk_admin_handle($_POST);
    }
    $user = pk_current_user();
    echo pk_render_admin([
        'lang' => pk_lang(),
        'user' => $user,
        'credentials' => $user !== '' ? array_values(pk_user($user)['credentials']) : [],
        'password_login' => pk_password_login_enabled(),
        'errors' => $result['errors'],
        'codes' => $result['codes'],
        'enroll_url' => $result['enroll_url'],
        'nonce' => function_exists('yourls_create_nonce') ? yourls_create_nonce('passkeys') : '',
        'action' => 'plugins.php?page=passkeys',
        'recovery' => $user !== '' ? pk_recovery_meta($user) : [],
        'site' => defined('YOURLS_SITE') ? (string) YOURLS_SITE : '',
    ]);
}

/**
 * @param array<string, mixed> $post
 * @return array{errors: list<array{field: string, message: string}>, status: string, codes: list<string>, enroll_url: string}
 */
function pk_admin_handle(array $post): array
{
    $empty = ['errors' => [], 'status' => '', 'codes' => [], 'enroll_url' => ''];
    $user = pk_current_user();
    if ($user === '') {
        return ['errors' => [['field' => 'pk-title', 'message' => 'Sign in before managing passkeys.']], 'status' => '', 'codes' => [], 'enroll_url' => ''];
    }
    $form = (string) ($post['pk_form'] ?? '');
    if ($form === 'rename') {
        if (!pk_rename_credential($user, (string) ($post['id'] ?? ''), (string) ($post['name'] ?? ''))) {
            return ['errors' => [['field' => 'pk-title', 'message' => 'That passkey was not found, or the name is empty.']], 'status' => '', 'codes' => [], 'enroll_url' => ''];
        }

        return $empty;
    }
    if ($form === 'revoke') {
        $result = pk_revoke_credential($user, (string) ($post['id'] ?? ''));
        if (!$result['ok']) {
            return ['errors' => [['field' => 'pk-title', 'message' => $result['error']]], 'status' => '', 'codes' => [], 'enroll_url' => ''];
        }

        return $empty;
    }
    if ($form === 'password') {
        $result = pk_set_password_login((string) ($post['enabled'] ?? '1') !== '0');
        if (!$result['ok']) {
            return ['errors' => [['field' => 'pk-title', 'message' => $result['error']]], 'status' => '', 'codes' => [], 'enroll_url' => ''];
        }

        return $empty;
    }
    if ($form === 'codes') {
        $empty['codes'] = pk_generate_recovery($user);

        return $empty;
    }
    if ($form === 'order') {
        $result = pk_set_login_order(array_map('trim', explode(',', (string) ($post['order'] ?? ''))));
        if (!$result['ok']) {
            return ['errors' => [['field' => 'pk-order', 'message' => $result['error']]], 'status' => '', 'codes' => [], 'enroll_url' => ''];
        }

        return $empty;
    }
    if ($form === 'link') {
        $issued = pk_create_enroll_token($user);
        $empty['enroll_url'] = pk_endpoint() . '?pk=enroll&token=' . rawurlencode($issued['token']);

        return $empty;
    }

    return $empty;
}
