<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_api_list($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $rows = [];
    foreach (pk_user($user)['credentials'] as $credential) {
        if (!is_array($credential)) {
            continue;
        }
        $rows[] = [
            'id' => (string) ($credential['id'] ?? ''),
            'name' => (string) ($credential['name'] ?? ''),
            'created' => (int) ($credential['created'] ?? 0),
            'used' => (int) ($credential['used'] ?? 0),
            'counter' => (int) ($credential['counter'] ?? 0),
        ];
    }

    return pk_ok('Passkeys.', [
        'user' => $user,
        'passkeys' => $rows,
        'password_login' => pk_password_login_enabled(),
        'password_forced' => pk_password_forced_on(),
        'recovery_left' => pk_recovery_left($user),
        'recovery' => pk_recovery_meta($user),
    ]);
}

function pk_api_revoke($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $result = pk_revoke_credential($user, pk_request_text('id', 200));
    if (!$result['ok']) {
        return pk_error(400, $result['error']);
    }

    return pk_ok('Passkey revoked.', ['id' => pk_request_text('id', 200)]);
}

function pk_api_rename($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    if (!pk_rename_credential($user, pk_request_text('id', 200), pk_request_text('name', 80))) {
        return pk_error(400, 'That passkey was not found, or the name is empty.');
    }

    return pk_ok('Passkey renamed.', []);
}

function pk_api_password($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (pk_api_user() === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $enabled = pk_request_text('enabled', 1) !== '0';
    $result = pk_set_password_login($enabled);
    if (!$result['ok']) {
        return pk_error(400, $result['error']);
    }

    return pk_ok($enabled ? 'Password sign-in is on.' : 'Password sign-in is off.', ['password_login' => pk_password_login_enabled()]);
}

function pk_api_codes($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $codes = pk_generate_recovery($user);
    $meta = pk_recovery_meta($user);

    return pk_ok('Recovery codes. They are shown only this once. Store them in a vault and do not repeat them.', [
        'codes' => $codes,
        'count' => count($codes),
        'fingerprint' => $meta['fingerprint'],
        'created_at' => $meta['created_at'],
        'user' => $user,
    ]);
}

function pk_api_confirm_saved($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $result = pk_mark_recovery_saved($user, pk_request_text('fingerprint', 80));
    if (!$result['ok']) {
        return pk_error(400, $result['error']);
    }

    return pk_ok('Recovery codes are marked as saved in a vault.', [
        'fingerprint' => pk_recovery_meta($user)['fingerprint'],
        'vault_saved_at' => $result['vault_saved_at'],
    ]);
}

function pk_api_order_get($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (pk_api_user() === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }

    return pk_ok('Login order. Passkey is first unless an admin changes it.', ['order' => pk_login_order()]);
}

function pk_api_order_set($return)
{
    if (is_array($return)) {
        return $return;
    }
    if (pk_api_user() === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $parts = array_values(array_filter(array_map('trim', explode(',', pk_request_text('order', 80))), static fn (string $part): bool => $part !== ''));
    $result = pk_set_login_order($parts);
    if (!$result['ok']) {
        return pk_error(400, $result['error']);
    }

    return pk_ok('Login order saved.', ['order' => $result['order']]);
}

function pk_api_link($return)
{
    if (is_array($return)) {
        return $return;
    }
    $user = pk_api_user();
    if ($user === null) {
        return pk_error(403, 'Sign in before managing passkeys.');
    }
    $issued = pk_create_enroll_token($user);
    $url = pk_endpoint() . '?pk=enroll&token=' . rawurlencode($issued['token']);

    return pk_ok('Open this registration link in a browser. It is shown only this once.', [
        'url' => $url,
        'expires' => $issued['exp'],
    ]);
}

/**
 * @param array<string, mixed> $actions
 * @return array<string, mixed>
 */
function pk_filter_actions($actions)
{
    if (!is_array($actions)) {
        $actions = [];
    }
    $catalog = [
        'list-passkeys' => ['List passkeys', 'List passkeys for the signed-in account. Recovery codes are not included.', false, false, true],
        'revoke-passkey' => ['Revoke passkey', 'Revoke one passkey. Refused when it is the last passkey and password sign-in is off.', true, true, true],
        'rename-passkey' => ['Rename passkey', 'Rename one passkey.', true, false, true],
        'set-password-login' => ['Set password login', 'Turn password sign-in on or off. It cannot be turned off until a passkey exists, and a config.php constant can force it on.', true, false, true],
        'create-recovery-codes' => ['Create recovery codes', 'Replace recovery codes. The connector writes them to a vault file and does not leave them in the chat. Previous codes stop working.', true, true, false],
        'confirm-recovery-saved' => ['Confirm recovery codes saved', 'Mark the current recovery codes as saved in a vault after the temporary file has been stored. Does not return the codes.', true, false, true],
        'create-passkey-link' => ['Create passkey link', 'Return a one-time browser link for registering a passkey. The link is shown only once.', true, false, false],
        'get-login-order' => ['Get login order', 'Read the login page order. Passkey is first unless an admin changed it.', false, false, true],
        'set-login-order' => ['Set login order', 'Set the login page order. Use passkey, external, and password once each. Passkey first is the default.', true, false, true],
    ];
    foreach ($catalog as $name => [$title, $description, $mutating, $destructive, $idempotent]) {
        $actions[$name] = [
            'title' => $title,
            'description' => $description,
            'mutating' => $mutating,
            'destructive' => $destructive,
            'idempotent' => $idempotent,
            'confirmation' => false,
            'source' => 'passkeys',
            'params' => [],
        ];
    }

    return $actions;
}

function pk_api_user(): ?string
{
    $user = pk_current_user();

    return $user !== '' ? $user : null;
}

function pk_request_text(string $key, int $limit): string
{
    $value = $_REQUEST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);

    return strlen($value) > $limit ? substr($value, 0, $limit) : $value;
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function pk_ok(string $message, array $extra): array
{
    return array_merge(['statusCode' => 200, 'message' => 'success', 'simple' => $message], $extra);
}

/**
 * @return array<string, mixed>
 */
function pk_error(int $code, string $message): array
{
    return ['statusCode' => $code, 'errorCode' => (string) $code, 'message' => $message, 'simple' => $message];
}
