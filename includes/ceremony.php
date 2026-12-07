<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_library(): lbuchs\WebAuthn\WebAuthn
{
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }

    return new lbuchs\WebAuthn\WebAuthn('YOURLS', pk_rp_id(), ['none', 'packed', 'apple', 'android-key', 'fido-u2f', 'tpm'], true);
}

/**
 * @return array{ok: bool, error: string, publicKey?: array<string, mixed>, challengeId?: string}
 */
function pk_begin_register(string $user): array
{
    if (!pk_known_user($user)) {
        return ['ok' => false, 'error' => 'That account was not found.'];
    }
    $exclude = [];
    foreach (pk_user($user)['credentials'] as $credential) {
        if (is_array($credential) && is_string($credential['id'] ?? null)) {
            $raw = pk_b64url_decode($credential['id']);
            if ($raw !== '') {
                $exclude[] = $raw;
            }
        }
    }
    $web = pk_library();
    $args = $web->getCreateArgs(pk_user_handle($user), $user, $user, 60, true, true, null, $exclude);
    $issued = pk_issue_challenge('register', $user);
    $args->publicKey->challenge = pk_b64url_encode($issued['challenge']);
    $publicKey = json_decode(json_encode($args->publicKey), true);
    if (!is_array($publicKey)) {
        return ['ok' => false, 'error' => 'The passkey request could not be prepared.'];
    }

    return ['ok' => true, 'error' => '', 'publicKey' => $publicKey, 'challengeId' => $issued['id']];
}

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, error: string}
 */
function pk_finish_register(string $user, array $payload): array
{
    $challenge = pk_consume_challenge((string) ($payload['challengeId'] ?? ''), 'register');
    if ($challenge === null || (string) ($challenge['user'] ?? '') !== $user) {
        return ['ok' => false, 'error' => 'This registration expired. Start again.'];
    }
    $clientData = pk_b64url_decode((string) ($payload['clientDataJSON'] ?? ''));
    $attestation = pk_b64url_decode((string) ($payload['attestationObject'] ?? ''));
    $problem = pk_client_data_problem($clientData, $challenge['binary'], 'webauthn.create');
    if ($problem !== null) {
        return ['ok' => false, 'error' => $problem];
    }
    try {
        $data = pk_library()->processCreate($clientData, $attestation, $challenge['binary'], true, true, false, false);
    } catch (Throwable $e) {
        $error = 'The passkey could not be verified.';
        if (defined('PK_TESTING') && PK_TESTING === true) {
            $error .= ' ' . $e->getMessage();
        }

        return ['ok' => false, 'error' => $error];
    }
    $id = pk_b64url_encode((string) $data->credentialId);
    if ($id === '' || !is_string($data->credentialPublicKey ?? null)) {
        return ['ok' => false, 'error' => 'The passkey could not be verified.'];
    }
    pk_add_credential($user, [
        'id' => $id,
        'public_key' => (string) $data->credentialPublicKey,
        'counter' => (int) ($data->signatureCounter ?? 0),
        'name' => pk_credential_name((string) ($payload['name'] ?? '')),
        'created' => time(),
        'used' => 0,
    ]);

    return ['ok' => true, 'error' => ''];
}

function pk_credential_name(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        $name = 'Passkey';
    }
    $name = substr(preg_replace('/[\x00-\x1F\x7F]/', '', $name) ?? 'Passkey', 0, 80);

    return $name !== '' ? $name : 'Passkey';
}

/**
 * @return array{ok: bool, error: string, publicKey?: array<string, mixed>, challengeId?: string}
 */
function pk_begin_login(string $user = ''): array
{
    if (!pk_rate_allowed(pk_client_ip())) {
        return ['ok' => false, 'error' => 'Too many attempts. Wait and try again.'];
    }
    $ids = [];
    if ($user !== '') {
        if (!pk_known_user($user)) {
            pk_rate_fail(pk_client_ip());

            return ['ok' => false, 'error' => 'The passkey could not be verified.'];
        }
        foreach (pk_user($user)['credentials'] as $credential) {
            if (is_array($credential) && is_string($credential['id'] ?? null)) {
                $raw = pk_b64url_decode($credential['id']);
                if ($raw !== '') {
                    $ids[] = $raw;
                }
            }
        }
        if ($ids === []) {
            pk_rate_fail(pk_client_ip());

            return ['ok' => false, 'error' => 'The passkey could not be verified.'];
        }
    }
    $web = pk_library();
    $args = $web->getGetArgs($ids, 60, true, true, true, true, true, true);
    $issued = pk_issue_challenge('login', $user);
    $args->publicKey->challenge = pk_b64url_encode($issued['challenge']);
    $publicKey = json_decode(json_encode($args->publicKey), true);
    if (!is_array($publicKey)) {
        return ['ok' => false, 'error' => 'The passkey request could not be prepared.'];
    }

    return ['ok' => true, 'error' => '', 'publicKey' => $publicKey, 'challengeId' => $issued['id']];
}

/**
 * @param array<string, mixed> $payload
 * @return array{ok: bool, error: string, user?: string}
 */
function pk_finish_login(array $payload): array
{
    $ip = pk_client_ip();
    if (!pk_rate_allowed($ip)) {
        return ['ok' => false, 'error' => 'Too many attempts. Wait and try again.'];
    }
    $challenge = pk_consume_challenge((string) ($payload['challengeId'] ?? ''), 'login');
    if ($challenge === null) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => 'This sign-in expired. Try again.'];
    }
    $credentialId = (string) ($payload['id'] ?? '');
    $stored = pk_find_credential($credentialId);
    if ($stored === null) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => 'The passkey could not be verified.'];
    }
    if ((string) ($challenge['user'] ?? '') !== '' && (string) $challenge['user'] !== (string) $stored['user']) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => 'The passkey could not be verified.'];
    }
    $clientData = pk_b64url_decode((string) ($payload['clientDataJSON'] ?? ''));
    $authData = pk_b64url_decode((string) ($payload['authenticatorData'] ?? ''));
    $signature = pk_b64url_decode((string) ($payload['signature'] ?? ''));
    $problem = pk_client_data_problem($clientData, $challenge['binary'], 'webauthn.get');
    if ($problem !== null) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => $problem];
    }
    $previous = (int) ($stored['counter'] ?? 0);
    try {
        pk_library()->processGet(
            $clientData,
            $authData,
            $signature,
            (string) ($stored['public_key'] ?? ''),
            $challenge['binary'],
            $previous,
            true,
            true
        );
    } catch (Throwable $e) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => pk_library_error($e)];
    }
    $next = pk_sign_count($authData);
    if (!pk_counter_ok($previous, $next)) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => 'This passkey was rejected because its counter went backwards.'];
    }
    pk_touch_credential((string) $stored['user'], $credentialId, $next);
    pk_rate_clear($ip);

    return ['ok' => true, 'error' => '', 'user' => (string) $stored['user']];
}

function pk_client_data_problem(string $clientData, string $challenge, string $type): ?string
{
    $decoded = json_decode($clientData, true);
    if (!is_array($decoded)) {
        return 'The passkey could not be verified.';
    }
    if ((string) ($decoded['type'] ?? '') !== $type) {
        return 'The passkey could not be verified.';
    }
    $got = pk_b64url_decode((string) ($decoded['challenge'] ?? ''));
    if ($got === '' || !hash_equals($challenge, $got)) {
        return 'The passkey could not be verified.';
    }
    $origin = (string) ($decoded['origin'] ?? '');
    if (!pk_origin_allowed($origin)) {
        return 'This page is not the expected site for the passkey.';
    }

    return null;
}

function pk_sign_count(string $authData): int
{
    if (strlen($authData) < 37) {
        return 0;
    }
    $unpacked = unpack('N', substr($authData, 33, 4));

    return is_array($unpacked) ? (int) ($unpacked[1] ?? 0) : 0;
}

function pk_library_error(Throwable $e): string
{
    $message = $e->getMessage();
    if (str_contains($message, 'signature counter')) {
        return 'This passkey was rejected because its counter went backwards.';
    }
    if (str_contains($message, 'origin')) {
        return 'This page is not the expected site for the passkey.';
    }
    if (str_contains($message, 'challenge')) {
        return 'This sign-in expired. Try again.';
    }

    return 'The passkey could not be verified.';
}

/**
 * @return array{ok: bool, error: string, user?: string}
 */
function pk_finish_recovery(string $user, string $code): array
{
    $ip = pk_client_ip();
    if (!pk_rate_allowed($ip)) {
        return ['ok' => false, 'error' => 'Too many attempts. Wait and try again.'];
    }
    if (!pk_known_user($user) || !pk_consume_recovery($user, $code)) {
        pk_rate_fail($ip);

        return ['ok' => false, 'error' => 'That recovery code was not accepted.'];
    }
    pk_rate_clear($ip);

    return ['ok' => true, 'error' => '', 'user' => $user];
}
