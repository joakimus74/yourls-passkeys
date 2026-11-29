<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

/**
 * Vault export for the codes that were just created. Nothing here is stored.
 *
 * @param list<string> $codes
 * @return array{record: array<string, mixed>, vault_json: string, onepassword_csv: string, bitwarden_json: string}
 */
function pk_vault_export(string $user, array $codes, int $createdAt, string $siteUrl): array
{
    $created = gmdate('Y-m-d\TH:i:s\Z', $createdAt);
    $fingerprint = pk_recovery_fingerprint($codes);
    $notes = 'One-time YOURLS recovery codes. Each code works once. Generating a new set replaces these codes. Fingerprint: ' . $fingerprint;
    $record = [
        'title' => 'YOURLS recovery codes',
        'site_url' => $siteUrl,
        'username' => $user,
        'notes' => $notes,
        'codes' => array_values($codes),
        'created_at' => $created,
        'fingerprint' => $fingerprint,
    ];
    $vaultJson = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    $bitwarden = [
        'encrypted' => false,
        'folders' => [],
        'items' => [[
            'id' => pk_fingerprint_uuid($fingerprint),
            'organizationId' => null,
            'folderId' => null,
            'type' => 1,
            'name' => $record['title'],
            'notes' => $notes,
            'favorite' => false,
            'login' => [
                'username' => $user,
                'password' => null,
                'totp' => null,
                'uris' => [['match' => null, 'uri' => $siteUrl]],
            ],
            'secureNote' => null,
            'card' => null,
            'identity' => null,
            'fields' => pk_bitwarden_fields($codes),
            'reprompt' => 0,
        ]],
    ];

    return [
        'record' => $record,
        'vault_json' => $vaultJson,
        'onepassword_csv' => pk_onepassword_csv($record),
        'bitwarden_json' => json_encode($bitwarden, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
    ];
}

/**
 * @param array<string, mixed> $record
 */
function pk_onepassword_csv(array $record): string
{
    $header = ['Title', 'Url', 'Username', 'Password', 'OTPAuth', 'Favorite', 'Archived', 'Tags', 'Notes'];
    $notes = (string) ($record['notes'] ?? '');
    $codes = is_array($record['codes'] ?? null) ? $record['codes'] : [];
    foreach ($codes as $code) {
        $notes .= "\n" . (string) $code;
    }
    $row = [
        (string) ($record['title'] ?? ''),
        (string) ($record['site_url'] ?? ''),
        (string) ($record['username'] ?? ''),
        '',
        '',
        '',
        '',
        'yourls,recovery',
        $notes,
    ];
    $lines = [implode(',', array_map('pk_csv_field', $header)), implode(',', array_map('pk_csv_field', $row))];

    return implode("\n", $lines) . "\n";
}

/**
 * @param list<string> $codes
 * @return list<array{name: string, value: string, type: int, linkedId: null}>
 */
function pk_bitwarden_fields(array $codes): array
{
    $fields = [];
    $index = 1;
    foreach ($codes as $code) {
        $fields[] = [
            'name' => 'Recovery code ' . $index,
            'value' => (string) $code,
            'type' => 1,
            'linkedId' => null,
        ];
        $index++;
    }

    return $fields;
}

function pk_fingerprint_uuid(string $fingerprint): string
{
    $hex = substr(str_pad(preg_replace('/[^a-f0-9]/', '', strtolower($fingerprint)) ?? '', 32, '0'), 0, 32);

    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
}

function pk_csv_field(string $value): string
{
    return '"' . str_replace('"', '""', $value) . '"';
}
