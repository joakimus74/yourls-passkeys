# Security

A passkey is checked for challenge, origin, relying-party id, and signature counter. The cookie YOURLS sets afterwards is an HMAC of the username, `HttpOnly`, and `SameSite=Lax`. Recovery codes are stored only as hashes and shown once. Password sign-in stays on until a passkey or a linked identity exists. `define('YOURLS_PASSKEY_PASSWORD_LOGIN', true);` in `user/config.php` forces the password form on. Ceremonies post to `yourls-loader.php`.

## Reporting

Describe a problem privately to the maintainer of the install. Do not open a public issue that includes a working exploit, a live token, or a recovery code.
