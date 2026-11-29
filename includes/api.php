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

    return pk_ok('Recovery codes. They are shown only this once.', ['codes' => $codes]);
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
        'create-recovery-codes' => ['Create recovery codes', 'Replace recovery codes and return the new ones once. Previous codes stop working.', true, true, false],
        'create-passkey-link' => ['Create passkey link', 'Return a one-time browser link for registering a passkey. The link is shown only once.', true, false, false],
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
