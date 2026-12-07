<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_dispatch(): void
{
    $action = (string) ($_GET['pk'] ?? '');
    if ($action === '') {
        return;
    }
    if ($action === 'enroll') {
        $user = pk_enroll_user((string) ($_GET['token'] ?? ''));
        if ($user === null || !pk_known_user($user)) {
            pk_send_page(pk_public_document(pk_t('expired'), '<p role="alert">' . htmlspecialchars(pk_t('expired'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'), 400);
        }
        pk_send_page(pk_public_document(pk_t('create'), pk_enroll_html($user, (string) $_GET['token'])));
    }
    $payload = pk_request_json();
    if ($action === 'login-options') {
        pk_send_json(pk_begin_login(trim((string) ($payload['username'] ?? ''))));
    }
    if ($action === 'login-finish') {
        $result = pk_finish_login($payload);
        if ($result['ok'] && isset($result['user'])) {
            pk_establish_session($result['user']);
            $result['redirect'] = pk_admin_url();
        }
        pk_send_json($result);
    }
    if ($action === 'register-options' || $action === 'register-finish') {
        $user = pk_registration_user($payload);
        if ($user === null) {
            pk_send_json(['ok' => false, 'error' => pk_t('expired')]);
        }
        if ($action === 'register-options') {
            pk_send_json(pk_begin_register($user));
        }
        $result = pk_finish_register($user, $payload);
        if ($result['ok'] && (string) ($payload['token'] ?? '') !== '') {
            pk_enroll_user((string) $payload['token'], true);
        }
        if ($result['ok']) {
            $result['message'] = pk_t('saved');
            $result['redirect'] = pk_admin_url();
        }
        pk_send_json($result);
    }
    if ($action === 'recover' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $result = pk_finish_recovery(trim((string) ($_POST['pk_user'] ?? '')), (string) ($_POST['pk_code'] ?? ''));
        if ($result['ok'] && isset($result['user'])) {
            pk_establish_session($result['user']);
            if (!headers_sent()) {
                header('Location: ' . pk_admin_url(), true, 302);
                header('Cache-Control: no-store');
            }
            exit;
        }
        pk_send_page(pk_public_document(pk_t('recovery_summary'), '<p role="alert">' . htmlspecialchars($result['error'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' . pk_login_html()), 400);
    }
}

function pk_registration_user(array $payload): ?string
{
    $session = pk_logged_in() ? pk_current_user() : '';
    if ($session !== '') {
        return $session;
    }
    $token = (string) ($payload['token'] ?? $_GET['token'] ?? '');
    $user = pk_enroll_user($token);
    if ($user !== null && pk_known_user($user)) {
        return $user;
    }

    return null;
}

/**
 * @return array<string, mixed>
 */
function pk_request_json(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

/**
 * @param array<string, mixed> $payload
 */
function pk_send_json(array $payload): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: no-referrer');
    }
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

function pk_login_headers(mixed $context = ''): void
{
    if (is_array($context)) {
        $context = (string) ($context[0] ?? '');
    }
    if ($context !== 'login' || headers_sent()) {
        return;
    }
    $GLOBALS['yourls_login_frame_deny'] = true;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: frame-ancestors 'none'");
}

function pk_shunt_frame_header(mixed $shunt): mixed
{
    return !empty($GLOBALS['yourls_login_frame_deny']) ? true : $shunt;
}

function pk_cookie_httponly(mixed $value): bool
{
    return true;
}

function pk_cookie_samesite(mixed $value): string
{
    return 'Lax';
}

function pk_send_page(string $html, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'unsafe-inline'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    }
    echo $html;
    exit;
}

function pk_public_document(string $title, string $body): string
{
    $colors = pk_colors();
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<!DOCTYPE html><html lang="' . $h(pk_lang()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>' . $h($title) . '</title><style>body{margin:0;background:' . $h((string) ($colors['background'] ?? '#ffffff'))
        . ';color:' . $h((string) ($colors['text'] ?? '#1a1a1a')) . '}' . pk_admin_css($colors) . '</style></head><body><a class="pk-skip" href="#pk-main">'
        . $h(pk_lang() === 'sv' ? 'Hoppa till innehållet' : 'Skip to content') . '</a><main id="pk-main">' . $body . '</main></body></html>';
}

function pk_establish_session(string $user): void
{
    if (!pk_known_user($user)) {
        return;
    }
    if (function_exists('yourls_set_user')) {
        yourls_set_user($user);
    }
    if (!defined('YOURLS_USER')) {
        define('YOURLS_USER', $user);
    }
    if (function_exists('yourls_store_cookie')) {
        yourls_store_cookie($user);
    }
}

function pk_admin_url(): string
{
    if (function_exists('yourls_admin_url')) {
        $url = yourls_admin_url('index.php');
        if (is_string($url) && $url !== '') {
            return $url;
        }
    }

    return '/admin/';
}

function pk_filter_valid(mixed $valid): mixed
{
    if ($valid !== true || pk_password_login_enabled()) {
        return $valid;
    }
    $username = (string) ($_REQUEST['username'] ?? '');
    $password = (string) ($_REQUEST['password'] ?? '');
    if ($username !== '' && $password !== '') {
        return false;
    }

    return $valid;
}

function pk_body_class(mixed $class): string
{
    $class = is_string($class) ? $class : '';
    if (!pk_password_login_enabled()) {
        $class .= ' pk-password-off';
    }

    return trim($class);
}

function pk_login_head(mixed $context = ''): void
{
    if (is_array($context)) {
        $context = (string) ($context[0] ?? '');
    }
    if ($context !== 'login') {
        return;
    }
    echo '<style id="pk-login-style">' . pk_admin_css(pk_colors()) . '</style>';
}

function pk_auth_module(mixed $modules): array
{
    if (!is_array($modules)) {
        $modules = [];
    }
    $modules[] = [
        'id' => 'passkey',
        'label' => pk_t('use'),
        'html' => pk_login_html(),
    ];

    return $modules;
}

function pk_login_fallback(): void
{
    if (function_exists('fpt_auth_modules')) {
        return;
    }
    echo pk_login_html();
}
