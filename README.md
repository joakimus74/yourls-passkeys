# Passkeys for YOURLS

Sign in with a passkey. The normal password form keeps working until you turn it off, and it cannot be turned off until at least one passkey exists.

This plugin is separate from Front Page & Themes. If that plugin is active, the passkey controls use its `fpt_auth_modules` hook and its colours. If it is not active, the controls are added at the bottom of the YOURLS login form.

License: MIT. WebAuthn verification uses [lbuchs/WebAuthn](https://github.com/lbuchs/WebAuthn) 2.2.0, also MIT, in `vendor/`.

## Install

Copy `plugin/passkeys` to `user/plugins/passkeys` and activate **Passkeys**. Open **Passkeys** in the admin menu.

The relying party id is the host of `YOURLS_SITE`. If the shortener lives in a subdirectory, the id is still the host, not the path. Set this in `user/config.php` when the host should be chosen explicitly:

```php
define('YOURLS_PASSKEY_RP_ID', 'example.com');
```

Optional exact origins, if the site is reached on more than one:

```php
define('YOURLS_PASSKEY_ORIGINS', 'https://example.com');
```

Passkeys need HTTPS, except on `localhost`.

## Sign-in

**Use a passkey** works without a username when the passkey was saved on this site (a discoverable credential). Filling in the username limits the check to that account.

Each account can keep several passkeys. You can rename or revoke them. Revoking the last passkey is refused while password sign-in is off.

## Fallback

Password sign-in stays on unless an admin turns it off. Turning it off requires at least one passkey. Generate recovery codes first. They are shown once, stored only as hashes, and each code works once. Generating new codes replaces the old ones.

If every passkey and recovery code is lost, put this in `user/config.php` and the password form works again:

```php
define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);
```

Remove that line after you have a new passkey, if you still want password sign-in off.

Failed passkey and recovery attempts are limited to 8 per ten minutes for an address.

## Registration link

**Create a one-time registration link** gives a browser address that lasts 15 minutes. Open it yourself and create the passkey there. The address is a secret. It is not shown again.

## With AI Connector

`list_passkeys` is read-only and does not return recovery codes. `rename_passkey` and `set_password_login` change settings and are not destructive. `set_password_login` still refuses to turn the password off when no passkey exists. `revoke_passkey` and `create_recovery_codes` are destructive. `create_passkey_link` returns a registration URL once. Creating the passkey itself happens in the browser.

## Svenska

Passkeys lägger till inloggning med lösennyckel. Det vanliga lösenordet fungerar tills du stänger av det, och det kan inte stängas av förrän minst en lösennyckel finns.

Flera lösennycklar per konto. De kan byta namn och återkallas. Den sista går inte att återkalla medan lösenordsinloggning är av.

Återställningskoder visas en gång och sparas bara som hash. Varje kod fungerar en gång. Nya koder ersätter de gamla.

Om alla lösennycklar och koder är borta, lägg detta i `user/config.php` så fungerar lösenordet igen:

```php
define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);
```

Relying party-id är värdnamnet i `YOURLS_SITE`. Sätt `YOURLS_PASSKEY_RP_ID` om det ska vara ett annat värdnamn. Lösennycklar kräver HTTPS, utom på `localhost`.

Misslyckade försök är högst 8 per tio minuter och adress. Ingen adress hämtas när en lösennyckel kontrolleras.
