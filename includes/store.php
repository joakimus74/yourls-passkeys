<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_option(string $name, mixed $default = null): mixed
{
    if (!function_exists('yourls_get_option')) {
        return $default;
    }
    $value = yourls_get_option($name);

    return $value === false || $value === null ? $default : $value;
}

function pk_set_option(string $name, mixed $value): void
{
    if (!function_exists('yourls_get_option')) {
        return;
    }
    if (yourls_get_option($name) === false) {
        yourls_add_option($name, $value);
        return;
    }
    yourls_update_option($name, $value);
}

/**
 * @return array<string, mixed>
 */
function pk_data(): array
{
    $stored = pk_option('pk_data', []);
    if (!is_array($stored)) {
        $stored = [];
    }
    $stored['password_login'] = array_key_exists('password_login', $stored) ? (bool) $stored['password_login'] : true;
    $stored['users'] = is_array($stored['users'] ?? null) ? $stored['users'] : [];
    $stored['challenges'] = is_array($stored['challenges'] ?? null) ? $stored['challenges'] : [];
    $stored['attempts'] = is_array($stored['attempts'] ?? null) ? $stored['attempts'] : [];
    $stored['enroll'] = is_array($stored['enroll'] ?? null) ? $stored['enroll'] : [];

    return $stored;
}

/**
 * @param array<string, mixed> $data
 */
function pk_save(array $data): void
{
    pk_set_option('pk_data', $data);
}

/**
 * @return list<string>
 */
function pk_known_users(): array
{
    global $yourls_user_passwords;
    if (!is_array($yourls_user_passwords ?? null)) {
        return [];
    }
    $names = [];
    foreach (array_keys($yourls_user_passwords) as $name) {
        if (is_string($name) && pk_valid_username($name)) {
            $names[] = $name;
        }
    }

    return $names;
}

function pk_valid_username(string $name): bool
{
    return (bool) preg_match('/^[A-Za-z0-9._-]{1,60}$/', $name);
}

function pk_known_user(string $name): bool
{
    return in_array($name, pk_known_users(), true);
}

/**
 * @return array<string, mixed>
 */
function pk_user(string $name): array
{
    $data = pk_data();
    $user = is_array($data['users'][$name] ?? null) ? $data['users'][$name] : [];
    $user['handle'] = is_string($user['handle'] ?? null) ? $user['handle'] : '';
    $user['credentials'] = is_array($user['credentials'] ?? null) ? $user['credentials'] : [];
    $user['recovery'] = is_array($user['recovery'] ?? null) ? $user['recovery'] : [];
    $meta = is_array($user['recovery_meta'] ?? null) ? $user['recovery_meta'] : [];
    $user['recovery_meta'] = [
        'fingerprint' => is_string($meta['fingerprint'] ?? null) ? strtolower($meta['fingerprint']) : '',
        'created_at' => (int) ($meta['created_at'] ?? 0),
        'count' => (int) ($meta['count'] ?? 0),
        'vault_saved_at' => (int) ($meta['vault_saved_at'] ?? 0),
    ];

    return $user;
}

function pk_user_handle(string $name): string
{
    $user = pk_user($name);
    if ($user['handle'] !== '') {
        $raw = base64_decode($user['handle'], true);

        return is_string($raw) ? $raw : '';
    }
    $raw = random_bytes(32);
    $data = pk_data();
    $user['handle'] = base64_encode($raw);
    $data['users'][$name] = $user;
    pk_save($data);

    return $raw;
}

function pk_credential_count(): int
{
    $count = 0;
    foreach (pk_data()['users'] as $user) {
        if (is_array($user) && is_array($user['credentials'] ?? null)) {
            $count += count($user['credentials']);
        }
    }

    return $count;
}

function pk_password_forced_on(): bool
{
    return defined('YOURLS_PASSKEY_PASSWORD_LOGIN') && YOURLS_PASSKEY_PASSWORD_LOGIN === true;
}

/**
 * @return list<string>
 */
function pk_login_methods(): array
{
    return ['passkey', 'external', 'password'];
}

/**
 * @return list<string>
 */
function pk_login_order(): array
{
    $stored = pk_data()['login_order'] ?? null;
    $clean = [];
    if (is_array($stored)) {
        foreach ($stored as $item) {
            if (is_string($item) && in_array($item, pk_login_methods(), true) && !in_array($item, $clean, true)) {
                $clean[] = $item;
            }
        }
    }
    foreach (pk_login_methods() as $item) {
        if (!in_array($item, $clean, true)) {
            $clean[] = $item;
        }
    }

    return $clean;
}

/**
 * @param list<string> $order
 * @return array{ok: bool, error: string, order: list<string>}
 */
function pk_set_login_order(array $order): array
{
    $clean = [];
    foreach ($order as $item) {
        if (!is_string($item) || !in_array($item, pk_login_methods(), true) || in_array($item, $clean, true)) {
            return ['ok' => false, 'error' => 'The login order must list passkey, external, and password once each.', 'order' => pk_login_order()];
        }
        $clean[] = $item;
    }
    if (count($clean) !== 3) {
        return ['ok' => false, 'error' => 'The login order must list passkey, external, and password once each.', 'order' => pk_login_order()];
    }
    $data = pk_data();
    $data['login_order'] = $clean;
    pk_save($data);

    return ['ok' => true, 'error' => '', 'order' => $clean];
}

function pk_password_login_enabled(): bool
{
    if (pk_password_forced_on()) {
        return true;
    }

    return pk_data()['password_login'] !== false;
}

/**
 * @return array{ok: bool, error: string}
 */
function pk_linked_identity_count(): int
{
    if (function_exists('oidc_usable_link_count')) {
        return oidc_usable_link_count();
    }
    if (!function_exists('yourls_apply_filter')) {
        return 0;
    }
    $count = yourls_apply_filter('pk_linked_identities', 0);

    return is_numeric($count) ? (int) $count : 0;
}

function pk_set_password_login(bool $enabled): array
{
    if (!$enabled && pk_credential_count() < 1 && pk_linked_identity_count() < 1) {
        return ['ok' => false, 'error' => 'Password sign-in stays on until a passkey or a linked external identity exists.'];
    }
    if (!$enabled && pk_password_forced_on()) {
        return ['ok' => false, 'error' => 'Password sign-in is forced on in config.php.'];
    }
    $data = pk_data();
    $data['password_login'] = $enabled;
    pk_save($data);

    return ['ok' => true, 'error' => ''];
}

function pk_b64url_encode(string $binary): string
{
    return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
}

function pk_b64url_decode(string $value): string
{
    $value = strtr($value, '-_', '+/');
    $pad = strlen($value) % 4;
    if ($pad > 0) {
        $value .= str_repeat('=', 4 - $pad);
    }
    $binary = base64_decode($value, true);

    return is_string($binary) ? $binary : '';
}

/**
 * @return array{id: string, challenge: string}
 */
function pk_issue_challenge(string $kind, string $user = ''): array
{
    $data = pk_data();
    $now = time();
    foreach ($data['challenges'] as $id => $row) {
        if (!is_array($row) || (int) ($row['exp'] ?? 0) < $now) {
            unset($data['challenges'][$id]);
        }
    }
    $id = pk_b64url_encode(random_bytes(16));
    $challenge = random_bytes(32);
    $data['challenges'][$id] = [
        'challenge' => base64_encode($challenge),
        'exp' => $now + 120,
        'kind' => $kind,
        'user' => $user,
    ];
    pk_save($data);

    return ['id' => $id, 'challenge' => $challenge];
}

/**
 * @return array<string, mixed>|null
 */
function pk_consume_challenge(string $id, string $kind): ?array
{
    $data = pk_data();
    $row = $data['challenges'][$id] ?? null;
    unset($data['challenges'][$id]);
    pk_save($data);
    if (!is_array($row) || (string) ($row['kind'] ?? '') !== $kind || (int) ($row['exp'] ?? 0) < time()) {
        return null;
    }
    $raw = base64_decode((string) ($row['challenge'] ?? ''), true);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $row['binary'] = $raw;

    return $row;
}

function pk_rate_allowed(string $ip): bool
{
    $data = pk_data();
    $key = hash('sha256', $ip . '|' . pk_rp_id());
    $row = is_array($data['attempts'][$key] ?? null) ? $data['attempts'][$key] : ['count' => 0, 'start' => time()];
    if (time() - (int) $row['start'] > 600) {
        $row = ['count' => 0, 'start' => time()];
    }

    return (int) $row['count'] < 8;
}

function pk_rate_fail(string $ip): void
{
    $data = pk_data();
    $key = hash('sha256', $ip . '|' . pk_rp_id());
    $row = is_array($data['attempts'][$key] ?? null) ? $data['attempts'][$key] : ['count' => 0, 'start' => time()];
    if (time() - (int) $row['start'] > 600) {
        $row = ['count' => 0, 'start' => time()];
    }
    $row['count'] = (int) $row['count'] + 1;
    $data['attempts'][$key] = $row;
    pk_save($data);
}

function pk_rate_clear(string $ip): void
{
    $data = pk_data();
    unset($data['attempts'][hash('sha256', $ip . '|' . pk_rp_id())]);
    pk_save($data);
}

function pk_counter_ok(int $previous, int $next): bool
{
    if ($previous === 0 && $next === 0) {
        return true;
    }

    return $next > $previous;
}

/**
 * @param array<string, mixed> $credential
 */
function pk_add_credential(string $user, array $credential): void
{
    $data = pk_data();
    $row = pk_user($user);
    $id = (string) $credential['id'];
    $row['credentials'][$id] = $credential;
    $data['users'][$user] = $row;
    pk_save($data);
}

/**
 * @return array<string, mixed>|null
 */
function pk_find_credential(string $id): ?array
{
    foreach (pk_data()['users'] as $user => $row) {
        if (!is_string($user) || !is_array($row)) {
            continue;
        }
        $credentials = is_array($row['credentials'] ?? null) ? $row['credentials'] : [];
        if (isset($credentials[$id]) && is_array($credentials[$id])) {
            $credentials[$id]['user'] = $user;

            return $credentials[$id];
        }
    }

    return null;
}

function pk_rename_credential(string $user, string $id, string $name): bool
{
    $name = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?? '');
    if ($name === '' || strlen($name) > 80) {
        return false;
    }
    $data = pk_data();
    if (!isset($data['users'][$user]['credentials'][$id])) {
        return false;
    }
    $data['users'][$user]['credentials'][$id]['name'] = $name;
    pk_save($data);

    return true;
}

/**
 * @return array{ok: bool, error: string}
 */
function pk_revoke_credential(string $user, string $id): array
{
    $data = pk_data();
    if (!isset($data['users'][$user]['credentials'][$id])) {
        return ['ok' => false, 'error' => 'That passkey was not found.'];
    }
    $remaining = count($data['users'][$user]['credentials']) - 1;
    if ($remaining < 1 && !pk_password_login_enabled()) {
        return ['ok' => false, 'error' => 'Turn password sign-in back on before revoking the last passkey.'];
    }
    unset($data['users'][$user]['credentials'][$id]);
    pk_save($data);

    return ['ok' => true, 'error' => ''];
}

function pk_touch_credential(string $user, string $id, int $counter): void
{
    $data = pk_data();
    if (!isset($data['users'][$user]['credentials'][$id])) {
        return;
    }
    $data['users'][$user]['credentials'][$id]['counter'] = $counter;
    $data['users'][$user]['credentials'][$id]['used'] = time();
    pk_save($data);
}

/**
 * @return list<string>
 */
function pk_generate_recovery(string $user): array
{
    $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789';
    $codes = [];
    $hashes = [];
    for ($i = 0; $i < 8; $i++) {
        $parts = [];
        for ($g = 0; $g < 4; $g++) {
            $chunk = '';
            for ($c = 0; $c < 4; $c++) {
                $chunk .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $parts[] = $chunk;
        }
        $code = implode('-', $parts);
        $codes[] = $code;
        $hashes[] = password_hash(pk_normalize_recovery($code), PASSWORD_DEFAULT);
    }
    $data = pk_data();
    $row = pk_user($user);
    $row['recovery'] = $hashes;
    $row['recovery_meta'] = [
        'fingerprint' => pk_recovery_fingerprint($codes),
        'created_at' => time(),
        'count' => count($codes),
        'vault_saved_at' => 0,
    ];
    $data['users'][$user] = $row;
    pk_save($data);

    return $codes;
}

/**
 * SHA-256 of the normalised codes, one per line, with no extra blank line.
 *
 * @param list<string> $codes
 */
function pk_recovery_fingerprint(array $codes): string
{
    $lines = [];
    foreach ($codes as $code) {
        $lines[] = pk_normalize_recovery((string) $code);
    }

    return hash('sha256', implode("\n", $lines));
}

/**
 * @return array{fingerprint: string, created_at: int, count: int, vault_saved_at: int, remaining: int}
 */
function pk_recovery_meta(string $user): array
{
    $row = pk_user($user);
    $meta = $row['recovery_meta'];

    return [
        'fingerprint' => (string) $meta['fingerprint'],
        'created_at' => (int) $meta['created_at'],
        'count' => (int) $meta['count'],
        'vault_saved_at' => (int) $meta['vault_saved_at'],
        'remaining' => count($row['recovery']),
    ];
}

/**
 * @return array{ok: bool, error: string, vault_saved_at: int}
 */
function pk_mark_recovery_saved(string $user, string $fingerprint): array
{
    $fingerprint = strtolower(trim($fingerprint));
    if (!preg_match('/^[a-f0-9]{64}$/', $fingerprint)) {
        return ['ok' => false, 'error' => 'The fingerprint is not valid.', 'vault_saved_at' => 0];
    }
    $data = pk_data();
    $row = pk_user($user);
    $current = (string) $row['recovery_meta']['fingerprint'];
    if ($current === '' || !hash_equals($current, $fingerprint)) {
        return ['ok' => false, 'error' => 'That fingerprint does not match the current recovery codes.', 'vault_saved_at' => 0];
    }
    $saved = (int) $row['recovery_meta']['vault_saved_at'];
    if ($saved < 1) {
        $saved = time();
        $row['recovery_meta']['vault_saved_at'] = $saved;
        $data['users'][$user] = $row;
        pk_save($data);
    }

    return ['ok' => true, 'error' => '', 'vault_saved_at' => $saved];
}

function pk_normalize_recovery(string $code): string
{
    return strtolower((string) preg_replace('/[^a-z0-9]/i', '', $code));
}

function pk_consume_recovery(string $user, string $code): bool
{
    $needle = pk_normalize_recovery($code);
    if (strlen($needle) < 8) {
        return false;
    }
    $data = pk_data();
    $hashes = $data['users'][$user]['recovery'] ?? [];
    if (!is_array($hashes)) {
        return false;
    }
    $found = null;
    foreach ($hashes as $index => $hash) {
        if (is_string($hash) && password_verify($needle, $hash)) {
            $found = $index;
        }
    }
    if ($found === null) {
        return false;
    }
    unset($hashes[$found]);
    $data['users'][$user]['recovery'] = array_values($hashes);
    pk_save($data);

    return true;
}

function pk_recovery_left(string $user): int
{
    return count(pk_user($user)['recovery']);
}

/**
 * @return array{token: string, exp: int}
 */
function pk_create_enroll_token(string $user): array
{
    $token = pk_b64url_encode(random_bytes(32));
    $data = pk_data();
    $now = time();
    foreach ($data['enroll'] as $hash => $row) {
        if (!is_array($row) || (int) ($row['exp'] ?? 0) < $now) {
            unset($data['enroll'][$hash]);
        }
    }
    $data['enroll'][hash('sha256', $token)] = ['user' => $user, 'exp' => $now + 900];
    pk_save($data);

    return ['token' => $token, 'exp' => $now + 900];
}

function pk_enroll_user(string $token, bool $consume = false): ?string
{
    if (strlen($token) < 20) {
        return null;
    }
    $data = pk_data();
    $hash = hash('sha256', $token);
    $row = $data['enroll'][$hash] ?? null;
    if (!is_array($row) || (int) ($row['exp'] ?? 0) < time() || !is_string($row['user'] ?? null)) {
        return null;
    }
    if ($consume) {
        unset($data['enroll'][$hash]);
        pk_save($data);
    }

    return $row['user'];
}

function pk_rp_id(): string
{
    if (defined('YOURLS_PASSKEY_RP_ID') && is_string(YOURLS_PASSKEY_RP_ID) && YOURLS_PASSKEY_RP_ID !== '') {
        return strtolower(YOURLS_PASSKEY_RP_ID);
    }
    $host = '';
    if (defined('YOURLS_SITE')) {
        $host = (string) parse_url((string) YOURLS_SITE, PHP_URL_HOST);
    }
    if ($host === '') {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $host = (string) preg_replace('/:\d+$/', '', $host);
    }

    return strtolower($host);
}

/**
 * @return list<string>
 */
function pk_allowed_origins(): array
{
    $origins = [];
    if (defined('YOURLS_PASSKEY_ORIGINS') && is_string(YOURLS_PASSKEY_ORIGINS)) {
        foreach (explode(',', YOURLS_PASSKEY_ORIGINS) as $origin) {
            $origin = trim($origin);
            if ($origin !== '') {
                $origins[] = $origin;
            }
        }
    }
    if (defined('YOURLS_SITE')) {
        $parts = parse_url((string) YOURLS_SITE);
        if (is_array($parts) && isset($parts['scheme'], $parts['host'])) {
            $origin = $parts['scheme'] . '://' . $parts['host'];
            $port = $parts['port'] ?? null;
            if (is_int($port) && !(($parts['scheme'] === 'https' && $port === 443) || ($parts['scheme'] === 'http' && $port === 80))) {
                $origin .= ':' . $port;
            }
            $origins[] = $origin;
        }
    }
    $origins = array_values(array_unique($origins));

    return $origins;
}

function pk_origin_allowed(string $origin): bool
{
    if (!in_array($origin, pk_allowed_origins(), true)) {
        return false;
    }
    $host = (string) parse_url($origin, PHP_URL_HOST);
    $rp = pk_rp_id();

    return $host !== '' && ($host === $rp || str_ends_with(strtolower($host), '.' . $rp));
}

function pk_client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

    return $ip !== '' ? $ip : '0.0.0.0';
}
