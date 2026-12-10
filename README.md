# Passkeys for YOURLS

Sign in with a passkey. The normal password form keeps working until you turn it off, and it cannot be turned off until at least one passkey or one linked external identity exists.

This plugin is separate from Front Page & Themes. If that plugin is active, the passkey controls use its `fpt_auth_modules` hook and its colours. If it is not active, the controls are added at the bottom of the YOURLS login form.

License: MIT. WebAuthn verification uses [lbuchs/WebAuthn](https://github.com/lbuchs/WebAuthn) 2.2.0, also MIT, in `vendor/`.

## Install

Clone this repository into `user/plugins/yourls-passkeys` and activate **Passkeys**. Open **Passkeys** in the admin menu.

The relying party id is the host of `YOURLS_SITE`. If the shortener lives in a subdirectory, the id is still the host, not the path. Set this in `user/config.php` when the host should be chosen explicitly:

```php
define('YOURLS_PASSKEY_RP_ID', 'example.com');
```

Optional exact origins, if the site is reached on more than one:

```php
define('YOURLS_PASSKEY_ORIGINS', 'https://example.com');
```

Passkeys need HTTPS, except on `localhost`.

Registration and sign-in post to `YOURLS_SITE/yourls-loader.php`, not to the site root. A front page that redirects `/` would otherwise drop the request.

## Sign-in

On the login page the passkey button is first and receives the initial focus. External accounts come next. **Sign in with a password** / **Logga in med lösenord** is a collapsed section after them. It opens when the password is the only method, when `YOURLS_PASSKEY_PASSWORD_LOGIN` forces the password form on, or when the browser cannot use passkeys. Where the browser supports it, the username field also offers a passkey through WebAuthn conditional mediation.

The order is **Passkey, then external accounts, then password** unless an admin changes it on the Passkeys page. `get_login_order` and `set_login_order` do the same through AI Connector. The value lists `passkey`, `external`, and `password` once each.

**Sign in with passkey** works without a username when the passkey was saved on this site (a discoverable credential). Filling in the username limits the check to that account.

Each account can keep several passkeys. You can rename or revoke them. Revoking the last passkey is refused while password sign-in is off.

## Fallback

Password sign-in stays on unless an admin turns it off. Turning it off requires at least one passkey or one linked external identity. Generate recovery codes first. They are shown once, stored only as hashes, and each code works once. Generating new codes replaces the old ones.

If every passkey and recovery code is lost, put this in `user/config.php` and the password form works again:

```php
define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);
```

Remove that line after you have a new passkey, if you still want password sign-in off.

Failed passkey and recovery attempts are limited to 8 per ten minutes for an address.

## Registration link

**Create a one-time registration link** gives a browser address that lasts 15 minutes. Open it yourself and create the passkey there. The address is a secret. It is not shown again.

## With AI Connector

`list_passkeys` is read-only. It reports whether the current recovery set is marked as saved, and it does not return the codes. `rename_passkey` and `set_password_login` change settings and are not destructive. `set_password_login` still refuses to turn the password off when no passkey exists. `revoke_passkey` and `create_recovery_codes` are destructive. `confirm_recovery_codes_saved` marks a set as saved and is not destructive. `create_passkey_link` returns a registration URL once. Creating the passkey itself happens in the browser.

`create_recovery_codes` takes `output`:

- `file` is the default. The connector writes one JSON file, mode `0600`, and the tool result contains the path, the count, and a fingerprint. The codes are not in the result.
- `vault` writes that JSON file plus a 1Password CSV and a Bitwarden JSON file. The result contains the paths, the count, and the fingerprint.
- `inline` returns the codes in the tool result. That copies them into the chat transcript. Do not use it.

The tool description tells the agent to import the file into a vault and not to read or repeat the codes. After the file is stored, the agent calls `confirm_recovery_codes_saved` with the fingerprint. That deletes the temporary file and the admin page then shows the set as saved, with the time.

The directory is `YOURLS_RECOVERY_DIR` on the machine that runs the connector, not on the web server. It must be an absolute path. When it is unset, the connector uses a directory under the system temporary directory and still creates the file as mode `0600`.

An optional importer is off unless `YOURLS_RECOVERY_IMPORT_ARGV` is set. The value is a JSON array of strings, not a shell command. The first item is an absolute path to a program. A shell is refused. The program receives the vault JSON on standard input. The codes are not placed in the command. Example: `["/usr/local/bin/save-yourls-recovery"]`.

The fingerprint is the SHA-256 of the codes after removing spaces and hyphens, one code per line. It is not a recovery code. The admin page can download the same three formats while the codes are on screen. They are not stored in the database.

Requires YOURLS 1.10.5 or newer and PHP 8.1 or newer. To upgrade, replace this folder. Settings stay in the database. Deactivating does not delete them. 


## Upgrade and uninstall

Replace this directory, or pull the latest commit, to upgrade. When this plugin needs a library, `vendor/` is already included. Settings stay in the YOURLS database. Deactivating or deleting the plugin does not delete those settings. If password sign-in was turned off, put `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` before removing [Passkeys](https://github.com/joakimus74/yourls-passkeys), or deactivate that plugin and the password form returns.

## Security

A passkey is checked for challenge, origin, relying-party id, and signature counter. The cookie YOURLS sets afterwards is an HMAC of the username, `HttpOnly`, and `SameSite=Lax`. Recovery codes are stored only as hashes and shown once. Password sign-in stays on until a passkey or a linked identity exists. `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` forces the password form on. Ceremonies post to `yourls-loader.php`.

Report a vulnerability privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code. See [SECURITY.md](SECURITY.md).

## Accessibility

Pages this plugin renders aim at WCAG 2.2 AAA for contrast, target size, and keyboard use, and at least AA elsewhere. Text, buttons, and links it colours are at least 7:1. Focus is a 3px outline. Action controls are at least 44px on the short side. Errors are exposed as alerts. This is not a certificate for unmodified YOURLS admin screens.

## Other plugins

- [AI Connector](https://github.com/joakimus74/yourls-ai-connector)
- [QR Styles](https://github.com/joakimus74/yourls-qr-styles)
- [Affiliate Switch](https://github.com/joakimus74/yourls-affiliate-switch)
- [Front Page & Themes](https://github.com/joakimus74/yourls-front-themes)
- [External sign-in](https://github.com/joakimus74/yourls-oidc-login)
- [Link check](https://github.com/joakimus74/yourls-link-checker)
- [Hide Version](https://github.com/joakimus74/yourls-hide-version)

## Svenska

Passkeys lägger till inloggning med lösennyckel. Det vanliga lösenordet fungerar tills du stänger av det, och det kan inte stängas av förrän minst en lösennyckel finns.

Flera lösennycklar per konto. De kan byta namn och återkallas. Den sista går inte att återkalla medan lösenordsinloggning är av.

Återställningskoder visas en gång och sparas bara som hash. Varje kod fungerar en gång. Nya koder ersätter de gamla.

Om alla lösennycklar och koder är borta, lägg detta i `user/config.php` så fungerar lösenordet igen:

```php
define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);
```

Relying party-id är värdnamnet i `YOURLS_SITE`. Sätt `YOURLS_PASSKEY_RP_ID` om det ska vara ett annat värdnamn. Lösennycklar kräver HTTPS, utom på `localhost`. Registrering och inloggning anropar `YOURLS_SITE/yourls-loader.php`, inte sajtens rot, så en omdirigerande startsida inte tar bort anropet.

Misslyckade försök är högst 8 per tio minuter och adress. Ingen adress hämtas när en lösennyckel kontrolleras.

Återställningskoder kan laddas ner från adminsidan som JSON, 1Password CSV eller Bitwarden JSON. De visas bara den gången. En agent ska använda `create_recovery_codes` utan `inline`, spara filen i ett valv, och sedan anropa `confirm_recovery_codes_saved`. Koderna ska inte skrivas i chatten. Katalogen sätts med `YOURLS_RECOVERY_DIR` på datorn där anslutningen körs.

## How AI was used

This plugin was built with heavy AI assistance, using Cursor cloud agents between November and December 2026. The exact model version for each change was not recorded. I (Joakim Uppsäll-Sjögren) decided what it should do, wrote the requirements, including the accessibility goals, and tested it on my own live YOURLS install. Most of the code, tests and documentation were written by the AI agents, which is why the commits are by `Cursor Agent`. Every change was checked against the automated tests before it was published.

If you find a bug or a security issue, please open an issue.
