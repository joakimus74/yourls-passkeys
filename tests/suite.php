<?php

declare(strict_types=1);

define('PK_TESTING', true);
if (!defined('YOURLS_SITE')) {
    define('YOURLS_SITE', 'https://links.example');
}

$pkRoot = dirname(__DIR__);
foreach (['store.php', 'vault.php', 'ceremony.php', 'pages.php', 'http.php', 'api.php', 'admin.php', 'plugin.php'] as $file) {
    $path = $file === 'plugin.php' ? $pkRoot . '/plugin.php' : $pkRoot . '/includes/' . $file;
    if ($file !== 'plugin.php') {
        require $path;
    }
    $lint = shell_exec('php -l ' . escapeshellarg($path) . ' 2>&1');
    check(is_string($lint) && str_contains($lint, 'No syntax errors'), 'passkey syntax ' . $file);
}

$GLOBALS['yourls_user_passwords'] = ['admin' => 'secret'];
$_SERVER['REMOTE_ADDR'] = '203.0.113.8';

check(pk_origin_allowed('https://links.example') === true, 'the site origin is accepted');
check(pk_origin_allowed('https://evil.example') === false, 'a different origin is rejected');
check(pk_origin_allowed('http://links.example') === false, 'plain http is rejected for a public host');
check(pk_counter_ok(5, 4) === false && pk_counter_ok(5, 5) === false && pk_counter_ok(5, 6) === true && pk_counter_ok(0, 0) === true, 'a counter may stay at zero or move forward, not backwards');

$issued = pk_issue_challenge('login', 'admin');
$first = pk_consume_challenge($issued['id'], 'login');
$second = pk_consume_challenge($issued['id'], 'login');
check(is_array($first) && $second === null, 'a challenge cannot be replayed');

$badOrigin = json_encode([
    'type' => 'webauthn.get',
    'challenge' => pk_b64url_encode($issued['challenge']),
    'origin' => 'https://evil.example',
]);
check(pk_client_data_problem((string) $badOrigin, $issued['challenge'], 'webauthn.get') !== null, 'client data from the wrong origin is rejected');

check(pk_set_password_login(false)['ok'] === false, 'password sign-in cannot be turned off before a passkey exists');
$key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
$details = openssl_pkey_get_details($key);
$public = (string) ($details['key'] ?? '');
pk_add_credential('admin', [
    'id' => 'cred',
    'public_key' => $public,
    'counter' => 1,
    'name' => 'Laptop',
    'created' => time(),
    'used' => 0,
]);
check(pk_set_password_login(false)['ok'] === true && pk_password_login_enabled() === false, 'password sign-in can be turned off after a passkey exists');
check(pk_revoke_credential('admin', 'cred')['ok'] === false, 'the last passkey cannot be revoked while password sign-in is off');
check(pk_set_password_login(true)['ok'] === true, 'password sign-in can be turned back on');

$codes = pk_generate_recovery('admin');
check(count($codes) === 8, 'eight recovery codes are created');
$stored = json_encode(pk_user('admin'));
check(!str_contains((string) $stored, $codes[0]), 'recovery codes are stored only as hashes');
check(pk_consume_recovery('admin', $codes[0]) === true, 'a recovery code works once');
check(pk_consume_recovery('admin', $codes[0]) === false, 'a recovery code cannot be reused');
$meta = pk_recovery_meta('admin');
check($meta['fingerprint'] === hash('sha256', implode("\n", array_map('pk_normalize_recovery', $codes))), 'the fingerprint is the hash of the normalised codes');
check($meta['vault_saved_at'] === 0 && $meta['count'] === 8, 'a new set is not marked as saved');
check(pk_mark_recovery_saved('admin', 'abcd')['ok'] === false, 'a short fingerprint is rejected');
check(pk_mark_recovery_saved('admin', str_repeat('a', 64))['ok'] === false, 'a fingerprint for another set is rejected');
$marked = pk_mark_recovery_saved('admin', $meta['fingerprint']);
check($marked['ok'] === true && $marked['vault_saved_at'] > 0, 'the current fingerprint can be marked as saved');
$data = pk_data();
$data['users']['admin']['recovery_meta']['vault_saved_at'] = 100;
pk_save($data);
$again = pk_mark_recovery_saved('admin', $meta['fingerprint']);
check($again['ok'] === true && $again['vault_saved_at'] === 100, 'marking the same set again keeps the first time');
$export = pk_vault_export('admin', ['abcd-efgh-ijkl-mnop'], 1700000000, 'https://links.example');
check($export['record']['fingerprint'] === 'f39dac6cbaba535e2c207cd0cd8f154974223c848f727f98b3564cea569b41cf', 'one code has the shared fingerprint');
check(str_contains($export['onepassword_csv'], 'abcd-efgh-ijkl-mnop') && str_contains($export['onepassword_csv'], 'https://links.example'), 'the 1Password CSV contains the code and the site');
check(str_contains($export['bitwarden_json'], '"type": 1') && str_contains($export['bitwarden_json'], 'abcd-efgh-ijkl-mnop'), 'the Bitwarden JSON hides the code in a field');
check(!str_contains((string) json_encode(pk_user('admin')), 'abcd-efgh-ijkl-mnop'), 'the export is not written into the stored account');

$login = pk_issue_challenge('login', '');
$authData = hash('sha256', pk_rp_id(), true) . chr(0x05) . pack('N', 2);
$client = json_encode([
    'type' => 'webauthn.get',
    'challenge' => pk_b64url_encode($login['challenge']),
    'origin' => 'https://links.example',
]);
openssl_sign($authData . hash('sha256', (string) $client, true), $signature, $key, OPENSSL_ALGO_SHA256);
$ok = pk_finish_login([
    'challengeId' => $login['id'],
    'id' => 'cred',
    'clientDataJSON' => pk_b64url_encode((string) $client),
    'authenticatorData' => pk_b64url_encode($authData),
    'signature' => pk_b64url_encode($signature),
]);
check($ok['ok'] === true && ($ok['user'] ?? '') === 'admin', 'a signed assertion with a higher counter is accepted');
$replay = pk_finish_login([
    'challengeId' => $login['id'],
    'id' => 'cred',
    'clientDataJSON' => pk_b64url_encode((string) $client),
    'authenticatorData' => pk_b64url_encode($authData),
    'signature' => pk_b64url_encode($signature),
]);
check($replay['ok'] === false, 'the same challenge cannot sign in twice');

$back = pk_issue_challenge('login', '');
$oldData = hash('sha256', pk_rp_id(), true) . chr(0x05) . pack('N', 2);
$oldClient = json_encode([
    'type' => 'webauthn.get',
    'challenge' => pk_b64url_encode($back['challenge']),
    'origin' => 'https://links.example',
]);
openssl_sign($oldData . hash('sha256', (string) $oldClient, true), $oldSignature, $key, OPENSSL_ALGO_SHA256);
$regressed = pk_finish_login([
    'challengeId' => $back['id'],
    'id' => 'cred',
    'clientDataJSON' => pk_b64url_encode((string) $oldClient),
    'authenticatorData' => pk_b64url_encode($oldData),
    'signature' => pk_b64url_encode($oldSignature),
]);
check($regressed['ok'] === false && str_contains($regressed['error'], 'counter'), 'a counter that does not advance is rejected');

$foreign = pk_issue_challenge('login', '');
$foreignClient = json_encode([
    'type' => 'webauthn.get',
    'challenge' => pk_b64url_encode($foreign['challenge']),
    'origin' => 'https://evil.example',
]);
$foreignData = hash('sha256', pk_rp_id(), true) . chr(0x05) . pack('N', 3);
openssl_sign($foreignData . hash('sha256', (string) $foreignClient, true), $foreignSignature, $key, OPENSSL_ALGO_SHA256);
$wrong = pk_finish_login([
    'challengeId' => $foreign['id'],
    'id' => 'cred',
    'clientDataJSON' => pk_b64url_encode((string) $foreignClient),
    'authenticatorData' => pk_b64url_encode($foreignData),
    'signature' => pk_b64url_encode($foreignSignature),
]);
check($wrong['ok'] === false && str_contains($wrong['error'], 'expected site'), 'an assertion from another origin is rejected');

$html = pk_login_html();
check(str_contains($html, 'id="pk-login"') && str_contains($html, 'for="pk-recovery-code"') && str_contains($html, 'role="alert"'), 'the login fragment has a passkey button and a recovery form');
check(pk_login_order() === ['passkey', 'external', 'password'], 'passkey is the default first login method');
check(pk_endpoint() === 'https://links.example/yourls-loader.php', 'passkey requests go through yourls-loader.php');
check(pk_credential_name('') === 'Passkey' && pk_credential_name('   ') === 'Passkey' && pk_credential_name("Lap\ntop") === 'Laptop', 'an empty passkey name falls back to Passkey');
check(pk_set_login_order(['nope'])['ok'] === false && pk_set_login_order(['password', 'password', 'passkey'])['ok'] === false, 'a login order must list each method once');
check(pk_set_login_order(['external', 'password', 'passkey'])['ok'] === true && pk_login_order()[0] === 'external', 'an admin can put external accounts first');
pk_set_login_order(['passkey', 'external', 'password']);
check(str_contains($html, 'data-login-slot="passkey"') && (str_contains($html, 'Sign in with passkey') || str_contains($html, 'Logga in med passkey')) && str_contains($html, 'id="pk-login-config"') && str_contains($html, 'conditional'), 'the login fragment is labelled, ordered, and offers conditional mediation');
$admin = pk_render_admin([
    'lang' => 'sv',
    'user' => 'admin',
    'credentials' => [['id' => 'cred', 'name' => 'Laptop', 'created' => time(), 'counter' => 2]],
    'password_login' => true,
    'errors' => [],
    'codes' => ['abcd-efgh-ijkl-mnop'],
    'recovery' => ['fingerprint' => str_repeat('b', 64), 'created_at' => 1700000000, 'count' => 8, 'vault_saved_at' => 1700000100],
    'site' => 'https://links.example',
    'enroll_url' => '',
    'nonce' => 'nonce',
    'action' => 'plugins.php?page=passkeys',
]);
check(str_contains($admin, 'lang="sv"') && str_contains($admin, 'Laptop') && str_contains($admin, 'abcd-efgh-ijkl-mnop') && str_contains($admin, '<h1'), 'the Swedish admin page lists a passkey and shows recovery codes');
check(str_contains($admin, 'for="pk-order"') && str_contains($admin, 'Passkey, sedan externa konton'), 'the admin page can change the login order');
check(str_contains($admin, 'id="pk-dl-json"') && str_contains($admin, 'id="pk-dl-op"') && str_contains($admin, 'id="pk-dl-bw"'), 'the show-once screen has vault download buttons');
check(str_contains($admin, 'inte markerad som sparad'), 'codes on screen are not described as already saved');
$savedPage = pk_render_admin([
    'lang' => 'en',
    'user' => 'admin',
    'credentials' => [],
    'password_login' => true,
    'errors' => [],
    'codes' => [],
    'recovery' => ['fingerprint' => str_repeat('b', 64), 'created_at' => 1700000000, 'count' => 8, 'vault_saved_at' => 1700000100],
    'site' => 'https://links.example',
    'enroll_url' => '',
    'nonce' => 'nonce',
    'action' => 'plugins.php?page=passkeys',
]);
check(str_contains($savedPage, 'marked as saved in a vault') && str_contains($savedPage, 'datetime="2023-11-14T22:15:00Z"'), 'the admin page shows when the set was marked as saved');
preg_match_all('/<input\b(?![^>]*type="hidden")[^>]*>/', $admin, $inputs);
foreach ($inputs[0] as $tag) {
    if (!preg_match('/\bid="([^"]+)"/', $tag, $id)) {
        check(false, 'input has an id: ' . $tag);
        continue;
    }
    check(str_contains($admin, 'for="' . $id[1] . '"'), 'label for ' . $id[1]);
}
