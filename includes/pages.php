<?php

declare(strict_types=1);

if (!defined('YOURLS_ABSPATH') && !defined('PK_TESTING')) {
    http_response_code(403);
    exit;
}

function pk_lang(): string
{
    if (function_exists('fpt_request_lang')) {
        return fpt_request_lang();
    }
    $query = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($query, ['sv', 'en'], true)) {
        return $query;
    }
    $header = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));

    return str_starts_with(trim($header), 'sv') ? 'sv' : 'en';
}

function pk_t(string $key, ?string $lang = null): string
{
    $lang ??= pk_lang();
    $strings = [
        'en' => [
            'use' => 'Use a passkey',
            'primary' => 'Sign in with passkey',
            'password_summary' => 'Sign in with a password',
            'order' => 'Login order',
            'order_passkey' => 'Passkey, then external accounts, then password',
            'order_passkey_password' => 'Passkey, then password, then external accounts',
            'order_external' => 'External accounts, then passkey, then password',
            'order_external_password' => 'External accounts, then password, then passkey',
            'order_password' => 'Password, then passkey, then external accounts',
            'order_password_external' => 'Password, then external accounts, then passkey',
            'hint' => 'A passkey signs you in without the password. Leave the username empty if this device should recognise you. This check expires after 2 minutes. If it expires, start again. You can start again as many times as you need.',
            'enroll_time' => 'This registration link expires after 15 minutes. Ask for a new link if it expires. Nothing you typed is lost, because the passkey is created in the browser.',
            'unsupported' => 'This browser cannot use passkeys.',
            'failed' => 'The passkey could not be verified.',
            'expired' => 'This sign-in expired. Try again.',
            'origin' => 'This page is not the expected site for the passkey.',
            'rate' => 'Too many attempts. Wait and try again.',
            'counter' => 'This passkey was rejected because its counter went backwards.',
            'recovery_summary' => 'Use a recovery code',
            'recovery_user' => 'Username',
            'recovery_code' => 'Recovery code',
            'recovery_submit' => 'Sign in with a recovery code',
            'recovery_bad' => 'That recovery code was not accepted.',
            'create' => 'Create a passkey',
            'name' => 'Name for this passkey',
            'saved' => 'Passkey saved.',
            'password_off' => 'Password sign-in is turned off. Use a passkey or a recovery code.',
            'title' => 'Passkeys',
            'list' => 'Passkey list',
            'intro' => 'Each person can keep more than one passkey. Password sign-in stays on until a passkey exists.',
            'none' => 'No passkeys yet.',
            'revoke' => 'Revoke',
            'rename' => 'Rename',
            'password' => 'Password sign-in',
            'password_on' => 'Password sign-in is on.',
            'password_keep' => 'Password sign-in is off.',
            'turn_off' => 'Turn password sign-in off',
            'turn_on' => 'Turn password sign-in on',
            'codes' => 'Generate new recovery codes',
            'codes_once' => 'Save these codes now. They are shown only once, and the previous codes no longer work.',
            'codes_none' => 'No recovery codes yet.',
            'vault_unsaved' => 'This set is not marked as saved in a vault.',
            'vault_saved' => 'This set is marked as saved in a vault.',
            'vault_when' => 'Saved',
            'downloads' => 'Download a vault file',
            'downloads_help' => 'The files contain the same codes. Save one in a password manager, then delete the download from this computer.',
            'dl_json' => 'Download vault JSON',
            'dl_op' => 'Download 1Password CSV',
            'dl_bw' => 'Download Bitwarden JSON',
            'link' => 'Create a one-time registration link',
            'link_help' => 'Open this link in the browser where you want the passkey. It works for 15 minutes.',
            'add' => 'Add a passkey on this device',
            'last' => 'Turn password sign-in back on before revoking the last passkey.',
            'kill' => 'Password sign-in is forced on in config.php.',
        ],
        'sv' => [
            'use' => 'Använd en lösennyckel',
            'primary' => 'Logga in med passkey',
            'password_summary' => 'Logga in med lösenord',
            'order' => 'Ordning på inloggningen',
            'order_passkey' => 'Passkey, sedan externa konton, sedan lösenord',
            'order_passkey_password' => 'Passkey, sedan lösenord, sedan externa konton',
            'order_external' => 'Externa konton, sedan passkey, sedan lösenord',
            'order_external_password' => 'Externa konton, sedan lösenord, sedan passkey',
            'order_password' => 'Lösenord, sedan passkey, sedan externa konton',
            'order_password_external' => 'Lösenord, sedan externa konton, sedan passkey',
            'hint' => 'En lösennyckel loggar in dig utan lösenordet. Lämna användarnamnet tomt om den här enheten ska känna igen dig. Kontrollen går ut efter 2 minuter. Börja om om den går ut. Du kan börja om så många gånger du behöver.',
            'enroll_time' => 'Registreringslänken går ut efter 15 minuter. Be om en ny länk om den går ut. Ingenting du skrev försvinner, eftersom lösennyckeln skapas i webbläsaren.',
            'unsupported' => 'Den här webbläsaren kan inte använda lösennycklar.',
            'failed' => 'Lösennyckeln kunde inte verifieras.',
            'expired' => 'Inloggningen gick ut. Försök igen.',
            'origin' => 'Den här sidan är inte den webbplats lösennyckeln tillhör.',
            'rate' => 'För många försök. Vänta och försök igen.',
            'counter' => 'Lösennyckeln avvisades eftersom räknaren gick bakåt.',
            'recovery_summary' => 'Använd en återställningskod',
            'recovery_user' => 'Användarnamn',
            'recovery_code' => 'Återställningskod',
            'recovery_submit' => 'Logga in med en återställningskod',
            'recovery_bad' => 'Den återställningskoden godkändes inte.',
            'create' => 'Skapa en lösennyckel',
            'name' => 'Namn på lösennyckeln',
            'saved' => 'Lösennyckeln sparades.',
            'password_off' => 'Lösenordsinloggning är avstängd. Använd en lösennyckel eller en återställningskod.',
            'title' => 'Lösennycklar',
            'list' => 'Lista över lösennycklar',
            'intro' => 'Varje person kan ha flera lösennycklar. Lösenordsinloggning är på tills en lösennyckel finns.',
            'none' => 'Inga lösennycklar ännu.',
            'revoke' => 'Återkalla',
            'rename' => 'Byt namn',
            'password' => 'Lösenordsinloggning',
            'password_on' => 'Lösenordsinloggning är på.',
            'password_keep' => 'Lösenordsinloggning är av.',
            'turn_off' => 'Stäng av lösenordsinloggning',
            'turn_on' => 'Slå på lösenordsinloggning',
            'codes' => 'Skapa nya återställningskoder',
            'codes_once' => 'Spara koderna nu. De visas bara en gång, och de tidigare koderna slutar fungera.',
            'codes_none' => 'Inga återställningskoder ännu.',
            'vault_unsaved' => 'Den här omgången är inte markerad som sparad i ett valv.',
            'vault_saved' => 'Den här omgången är markerad som sparad i ett valv.',
            'vault_when' => 'Sparad',
            'downloads' => 'Ladda ner en valvfil',
            'downloads_help' => 'Filerna innehåller samma koder. Spara en i en lösenordshanterare och radera sedan nedladdningen från den här datorn.',
            'dl_json' => 'Ladda ner valv-JSON',
            'dl_op' => 'Ladda ner 1Password CSV',
            'dl_bw' => 'Ladda ner Bitwarden JSON',
            'link' => 'Skapa en engångslänk för registrering',
            'link_help' => 'Öppna länken i webbläsaren där lösennyckeln ska sparas. Den gäller i 15 minuter.',
            'add' => 'Lägg till en lösennyckel på den här enheten',
            'last' => 'Slå på lösenordsinloggning innan du återkallar den sista lösennyckeln.',
            'kill' => 'Lösenordsinloggning är tvingad på i config.php.',
        ],
    ];

    return $strings[$lang][$key] ?? $strings['en'][$key] ?? $key;
}

function pk_login_html(): string
{
    $lang = pk_lang();
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $off = pk_password_login_enabled() ? '' : '<p class="pk-note" role="status">' . $h(pk_t('password_off', $lang)) . '</p>';

    return $off
        . '<div class="pk-box" lang="' . $h($lang) . '" data-login-slot="passkey">'
        . '<h2 id="pk-login-title">' . $h(pk_t('primary', $lang)) . '</h2>'
        . '<p id="pk-hint">' . $h(pk_t('hint', $lang)) . '</p>'
        . '<p><button type="button" class="pk-primary" id="pk-login" data-pk-root="' . $h(pk_endpoint()) . '">' . $h(pk_t('primary', $lang)) . '</button></p>'
        . '<p id="pk-error" class="pk-error" role="alert"></p>'
        . '<details><summary>' . $h(pk_t('recovery_summary', $lang)) . '</summary>'
        . '<p><label for="pk-recovery-user">' . $h(pk_t('recovery_user', $lang)) . '</label><br>'
        . '<input id="pk-recovery-user" type="text" autocomplete="username"></p>'
        . '<p><label for="pk-recovery-code">' . $h(pk_t('recovery_code', $lang)) . '</label><br>'
        . '<input id="pk-recovery-code" type="text" autocomplete="one-time-code"></p>'
        . '<p><button type="button" id="pk-recovery-submit" data-pk-action="' . $h(pk_endpoint() . '?pk=recover') . '">' . $h(pk_t('recovery_submit', $lang)) . '</button></p>'
        . '</details></div>' . pk_script('login') . pk_arrange_script();
}

function pk_enroll_html(string $user, string $token = ''): string
{
    $lang = pk_lang();
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<h1>' . $h(pk_t('create', $lang)) . '</h1><p>' . $h(pk_t('enroll_time', $lang)) . '</p>'
        . '<p><label for="pk-name">' . $h(pk_t('name', $lang)) . '</label></p>'
        . '<input id="pk-name" type="text" value="" autocomplete="off">'
        . '<p><button type="button" id="pk-create" data-pk-user="' . $h($user) . '" data-pk-token="' . $h($token) . '" data-pk-root="' . $h(pk_endpoint()) . '">' . $h(pk_t('create', $lang)) . '</button></p>'
        . '<p id="pk-error" class="pk-error" role="alert"></p>' . pk_script('register');
}

function pk_arrange_script(): string
{
    $config = json_encode([
        'order' => pk_login_order(),
        'openPassword' => pk_password_forced_on(),
        'passwordEnabled' => pk_password_login_enabled(),
        'passwordLabel' => pk_t('password_summary'),
    ], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    return '<script type="application/json" id="pk-login-config">' . $config . '</script><script>'
        . 'document.addEventListener("DOMContentLoaded",function(){'
        . 'var node=document.getElementById("pk-login-config");if(!node)return;'
        . 'var cfg=JSON.parse(node.textContent||"{}");'
        . 'var username=document.getElementById("username");'
        . 'var form=username?username.closest("form"):document.querySelector("#login form");'
        . 'if(!form)return;'
        . 'function slot(name){var el=form.querySelector("[data-login-slot=\\""+name+"\\"]");if(!el)return null;return el.closest("section[id^=\\"fpt-auth-\\"]")||el;}'
        . 'var password=document.getElementById("password");var submit=document.getElementById("submit");'
        . 'var details=document.createElement("details");details.id="pk-password-fallback";'
        . 'var summary=document.createElement("summary");summary.id="pk-password-summary";summary.textContent=cfg.passwordLabel||"";details.appendChild(summary);'
        . '[username,password,submit].forEach(function(el){var p=el&&el.closest("p");if(p)details.appendChild(p);});'
        . 'var passkey=slot("passkey");var external=slot("external");'
        . 'var open=cfg.openPassword===true||(!passkey&&!external)||!window.PublicKeyCredential;'
        . 'if(cfg.passwordEnabled===false){details.hidden=true;}else if(open){details.open=true;}'
        . 'var slots={passkey:passkey,external:external,password:details};'
        . 'var frag=document.createDocumentFragment();'
        . '(cfg.order||["passkey","external","password"]).forEach(function(key){if(slots[key])frag.appendChild(slots[key]);});'
        . 'var heading=form.querySelector("h1");if(heading){heading.after(frag);}else{form.insertBefore(frag,form.firstChild);}'
        . 'var holder=document.getElementById("fpt-auth-modules");if(holder&&!holder.querySelector("[data-login-slot]"))holder.remove();'
        . 'var skip=document.querySelector("a.fpt-skip");var first=(cfg.order||["passkey"])[0];'
        . 'if(skip){skip.setAttribute("href",first==="passkey"&&document.getElementById("pk-login")?"#pk-login":(first==="external"&&external?"#oidc-login-title":"#pk-password-summary"));}'
        . 'var button=document.getElementById("pk-login");'
        . 'if(first==="passkey"&&button&&window.PublicKeyCredential){button.focus();}else if(details.open&&username&&cfg.passwordEnabled!==false){username.focus();}'
        . '});</script>';
}

function pk_script(string $mode): string
{
    $modeJson = json_encode($mode, JSON_THROW_ON_ERROR);

    return '<script>document.addEventListener("DOMContentLoaded",function(){'
        . 'var mode=' . $modeJson . ';'
        . 'function b64(s){s=s.replace(/-/g,"+").replace(/_/g,"/");while(s.length%4)s+="=";var b=atob(s),a=new Uint8Array(b.length);for(var i=0;i<b.length;i++)a[i]=b.charCodeAt(i);return a.buffer;}'
        . 'function unb(buf){var a=new Uint8Array(buf),s="";for(var i=0;i<a.length;i++)s+=String.fromCharCode(a[i]);return btoa(s).replace(/\\+/g,"-").replace(/\\//g,"_").replace(/=+$/,"");}'
        . 'function fix(o){if(!o||typeof o!=="object")return;["challenge","id"].forEach(function(k){if(typeof o[k]==="string")o[k]=b64(o[k]);});if(o.user&&typeof o.user.id==="string")o.user.id=b64(o.user.id);["excludeCredentials","allowCredentials"].forEach(function(list){if(Array.isArray(o[list]))o[list].forEach(function(item){if(item&&typeof item.id==="string")item.id=b64(item.id);});});}'
        . 'function say(text){var el=document.getElementById("pk-error");if(el)el.textContent=text||"";}'
        . 'async function run(button){if(window.pkConditionalAbort){try{window.pkConditionalAbort.abort();}catch(err){}window.pkConditionalAbort=null;}'
        . 'if(!window.PublicKeyCredential){say(' . json_encode(pk_t('unsupported')) . ');return;}'
        . 'var root=button.getAttribute("data-pk-root");var userEl=document.getElementById("username");var user=userEl?userEl.value.trim():"";'
        . 'var action=mode==="register"?"register-options":"login-options";'
        . 'var body=mode==="register"?{user:button.getAttribute("data-pk-user")||"",token:button.getAttribute("data-pk-token")||"",name:(document.getElementById("pk-name")||{}).value||""}:{username:user};'
        . 'var start=await fetch(root+"?pk="+action,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(body)});'
        . 'var options=await start.json();if(!options.ok){say(options.error||"");return;}fix(options.publicKey);'
        . 'var cred=mode==="register"?await navigator.credentials.create({publicKey:options.publicKey}):await navigator.credentials.get({publicKey:options.publicKey});'
        . 'var out={challengeId:options.challengeId,id:cred.id,rawId:unb(cred.rawId),clientDataJSON:unb(cred.response.clientDataJSON)};'
        . 'if(mode==="register"){out.attestationObject=unb(cred.response.attestationObject);out.user=button.getAttribute("data-pk-user")||"";out.token=button.getAttribute("data-pk-token")||"";out.name=(document.getElementById("pk-name")||{}).value||"";}else{out.authenticatorData=unb(cred.response.authenticatorData);out.signature=unb(cred.response.signature);}'
        . 'var done=await fetch(root+"?pk="+(mode==="register"?"register-finish":"login-finish"),{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(out)});'
        . 'var result=await done.json();if(!result.ok){say(result.error||"");return;}say(result.message||"ok");if(result.redirect&&same(result.redirect)){window.setTimeout(function(){window.location.assign(result.redirect);},300);}}'
        . 'function same(url){try{return new URL(url,window.location.href).origin===window.location.origin;}catch(err){return false;}}'
        . 'var button=document.getElementById(mode==="register"?"pk-create":"pk-login");if(!button)return;'
        . 'button.addEventListener("click",function(){run(button).catch(function(e){say((e&&e.message)?e.message:' . json_encode(pk_t('failed')) . ');});});'
        . 'var recover=document.getElementById("pk-recovery-submit");if(recover){recover.addEventListener("click",function(){'
        . 'var f=document.createElement("form");f.method="post";f.action=recover.getAttribute("data-pk-action")||"";f.hidden=true;'
        . '[["pk-recovery-user","pk_user"],["pk-recovery-code","pk_code"]].forEach(function(pair){var src=document.getElementById(pair[0]);if(!src)return;var input=document.createElement("input");input.type="hidden";input.name=pair[1];input.value=src.value;f.appendChild(input);});'
        . 'document.body.appendChild(f);f.submit();});}'
        . 'if(mode==="login"&&!navigator.webdriver&&window.PublicKeyCredential&&PublicKeyCredential.isConditionalMediationAvailable){'
        . 'PublicKeyCredential.isConditionalMediationAvailable().then(function(yes){if(!yes)return;'
        . 'var userEl=document.getElementById("username");if(userEl){var ac=userEl.getAttribute("autocomplete")||"username";if(ac.indexOf("webauthn")<0)userEl.setAttribute("autocomplete",(ac+" webauthn").trim());}'
        . 'window.pkConditionalAbort=new AbortController();'
        . 'var root=button.getAttribute("data-pk-root");'
        . 'fetch(root+"?pk=login-options",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({username:""})})'
        . '.then(function(r){return r.json();}).then(function(options){if(!options.ok)return null;fix(options.publicKey);'
        . 'return navigator.credentials.get({mediation:"conditional",publicKey:options.publicKey,signal:window.pkConditionalAbort.signal}).then(function(cred){'
        . 'if(!cred)return null;var out={challengeId:options.challengeId,id:cred.id,rawId:unb(cred.rawId),clientDataJSON:unb(cred.response.clientDataJSON),authenticatorData:unb(cred.response.authenticatorData),signature:unb(cred.response.signature)};'
        . 'return fetch(root+"?pk=login-finish",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(out)}).then(function(done){return done.json();});});})'
        . '.then(function(result){if(!result||!result.ok){if(result&&result.error)say(result.error);return;}say(result.message||"ok");if(result.redirect){try{if(new URL(result.redirect,window.location.href).origin===window.location.origin)window.location.assign(result.redirect);}catch(err){}}})'
        . '.catch(function(){});});}'
        . '});</script>';
}

function pk_endpoint(): string
{
    $site = defined('YOURLS_SITE') ? rtrim((string) YOURLS_SITE, '/') . '/' : '';

    // Point at the loader directly: many hosts have no index file at the YOURLS root, so POSTs to the root 404.
    return ($site === '' ? '/' : $site) . 'yourls-loader.php';
}

/**
 * @param array<string, mixed> $model
 */
function pk_render_admin(array $model): string
{
    $lang = (string) ($model['lang'] ?? 'en');
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $colors = pk_colors();
    $rows = '';
    foreach ((array) ($model['credentials'] ?? []) as $credential) {
        if (!is_array($credential)) {
            continue;
        }
        $id = (string) ($credential['id'] ?? '');
        $rows .= '<tr><th scope="row">' . $h((string) ($credential['name'] ?? '')) . '</th>'
            . '<td>' . $h(gmdate('Y-m-d', (int) ($credential['created'] ?? 0))) . '</td>'
            . '<td>' . $h((string) ($credential['counter'] ?? 0)) . '</td><td>'
            . '<form method="post" action="' . $h((string) ($model['action'] ?? '')) . '"><input type="hidden" name="nonce" value="' . $h((string) ($model['nonce'] ?? '')) . '">'
            . '<input type="hidden" name="pk_form" value="rename"><input type="hidden" name="id" value="' . $h($id) . '">'
            . '<label for="pk-name-' . $h($id) . '">' . $h(pk_t('name', $lang)) . '</label>'
            . '<input id="pk-name-' . $h($id) . '" name="name" type="text" value="' . $h((string) ($credential['name'] ?? '')) . '">'
            . '<button type="submit">' . $h(pk_t('rename', $lang)) . '</button></form>'
            . '<form method="post" action="' . $h((string) ($model['action'] ?? '')) . '"><input type="hidden" name="nonce" value="' . $h((string) ($model['nonce'] ?? '')) . '">'
            . '<input type="hidden" name="pk_form" value="revoke"><input type="hidden" name="id" value="' . $h($id) . '">'
            . '<button type="submit">' . $h(pk_t('revoke', $lang)) . ' ' . $h((string) ($credential['name'] ?? '')) . '</button></form>'
            . '</td></tr>';
    }
    if ($rows === '') {
        $rows = '<tr><td colspan="4">' . $h(pk_t('none', $lang)) . '</td></tr>';
    }
    $codeList = [];
    foreach ((array) ($model['codes'] ?? []) as $code) {
        if (is_string($code) && $code !== '') {
            $codeList[] = $code;
        }
    }
    $recovery = is_array($model['recovery'] ?? null) ? $model['recovery'] : [];
    $createdAt = (int) ($recovery['created_at'] ?? 0);
    $codeBlock = pk_codes_block($lang, $codeList, (string) ($model['user'] ?? ''), (string) ($model['site'] ?? ''), $createdAt > 0 ? $createdAt : time());
    $vaultStatus = pk_vault_status($lang, $recovery, $codeList !== []);
    $link = (string) ($model['enroll_url'] ?? '');
    $linkBlock = $link !== '' ? '<p class="pk-codes" role="status">' . $h(pk_t('link_help', $lang)) . ' <a href="' . $h($link) . '">' . $h($link) . '</a></p>' : '';
    $passwordOn = !empty($model['password_login']);
    $alert = '';
    foreach ((array) ($model['errors'] ?? []) as $error) {
        if (is_array($error)) {
            $alert .= '<p class="pk-error" role="alert">' . $h((string) ($error['message'] ?? '')) . '</p>';
        }
    }

    return '<section class="pk" lang="' . $h($lang) . '"><style>' . pk_admin_css($colors) . '</style>'
        . '<h1 id="pk-title">' . $h(pk_t('title', $lang)) . '</h1><p>' . $h(pk_t('intro', $lang)) . '</p>' . $alert
        . '<p><label for="pk-name">' . $h(pk_t('name', $lang)) . '</label></p><input id="pk-name" type="text" value="" autocomplete="off">'
        . '<p><button type="button" id="pk-create" data-pk-root="' . $h(pk_endpoint()) . '" data-pk-user="' . $h((string) ($model['user'] ?? '')) . '">' . $h(pk_t('add', $lang)) . '</button></p>'
        . '<p id="pk-error" class="pk-error" role="alert"></p>'
        . '<div class="pk-scroll" tabindex="0" role="region" aria-label="' . $h(pk_t('list', $lang)) . '"><table><caption>' . $h(pk_t('list', $lang)) . '</caption><thead><tr>'
        . '<th scope="col">' . $h(pk_t('name', $lang)) . '</th><th scope="col">UTC</th><th scope="col">#</th><th scope="col">' . $h(pk_t('rename', $lang)) . '</th>'
        . '</tr></thead><tbody>' . $rows . '</tbody></table></div>'
        . pk_order_form($lang, (string) ($model['action'] ?? ''), (string) ($model['nonce'] ?? ''))
        . '<form method="post" action="' . $h((string) ($model['action'] ?? '')) . '"><fieldset><legend>' . $h(pk_t('password', $lang)) . '</legend>'
        . '<p>' . $h($passwordOn ? pk_t('password_on', $lang) : pk_t('password_keep', $lang)) . (pk_password_forced_on() ? ' ' . $h(pk_t('kill', $lang)) : '') . '</p>'
        . '<input type="hidden" name="nonce" value="' . $h((string) ($model['nonce'] ?? '')) . '"><input type="hidden" name="pk_form" value="password">'
        . '<input type="hidden" name="enabled" value="' . ($passwordOn ? '0' : '1') . '">'
        . '<button type="submit">' . $h($passwordOn ? pk_t('turn_off', $lang) : pk_t('turn_on', $lang)) . '</button></fieldset></form>'
        . '<form method="post" action="' . $h((string) ($model['action'] ?? '')) . '"><input type="hidden" name="nonce" value="' . $h((string) ($model['nonce'] ?? '')) . '">'
        . '<input type="hidden" name="pk_form" value="codes"><button type="submit">' . $h(pk_t('codes', $lang)) . '</button></form>' . $vaultStatus . $codeBlock
        . '<form method="post" action="' . $h((string) ($model['action'] ?? '')) . '"><input type="hidden" name="nonce" value="' . $h((string) ($model['nonce'] ?? '')) . '">'
        . '<input type="hidden" name="pk_form" value="link"><button type="submit">' . $h(pk_t('link', $lang)) . '</button></form>' . $linkBlock
        . pk_script('register') . '</section>';
}

/**
 * @param list<string> $codes
 */
function pk_codes_block(string $lang, array $codes, string $user, string $site, int $createdAt): string
{
    if ($codes === []) {
        return '';
    }
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $items = '';
    foreach ($codes as $code) {
        $items .= '<li><code>' . $h($code) . '</code></li>';
    }
    $export = pk_vault_export($user !== '' ? $user : 'user', $codes, $createdAt, $site);
    $pack = json_encode([
        'vault_json' => $export['vault_json'],
        'onepassword_csv' => $export['onepassword_csv'],
        'bitwarden_json' => $export['bitwarden_json'],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $script = '<script>(function(){var node=document.getElementById("pk-vault-export");if(!node)return;'
        . 'var pack=JSON.parse(node.textContent||"{}");'
        . 'function save(name,mime,body){var blob=new Blob([body],{type:mime});var url=URL.createObjectURL(blob);var a=document.createElement("a");a.href=url;a.download=name;document.body.appendChild(a);a.click();a.remove();URL.revokeObjectURL(url);}'
        . 'function bind(id,name,mime,key){var button=document.getElementById(id);if(button)button.addEventListener("click",function(){save(name,mime,pack[key]||"");});}'
        . 'bind("pk-dl-json","yourls-recovery.json","application/json","vault_json");'
        . 'bind("pk-dl-op","yourls-recovery-1password.csv","text/csv","onepassword_csv");'
        . 'bind("pk-dl-bw","yourls-recovery-bitwarden.json","application/json","bitwarden_json");'
        . '})();</script>';

    return '<div class="pk-codes"><h2 id="pk-codes-title">' . $h(pk_t('codes_once', $lang)) . '</h2>'
        . '<ul>' . $items . '</ul>'
        . '<div role="group" aria-labelledby="pk-downloads-label"><p id="pk-downloads-label">' . $h(pk_t('downloads', $lang)) . '</p>'
        . '<p id="pk-downloads-help">' . $h(pk_t('downloads_help', $lang)) . '</p>'
        . '<button type="button" id="pk-dl-json" aria-describedby="pk-downloads-help">' . $h(pk_t('dl_json', $lang)) . '</button>'
        . '<button type="button" id="pk-dl-op" aria-describedby="pk-downloads-help">' . $h(pk_t('dl_op', $lang)) . '</button>'
        . '<button type="button" id="pk-dl-bw" aria-describedby="pk-downloads-help">' . $h(pk_t('dl_bw', $lang)) . '</button></div>'
        . '<script type="application/json" id="pk-vault-export">' . $pack . '</script>' . $script . '</div>';
}

/**
 * @param array<string, mixed> $recovery
 */
function pk_vault_status(string $lang, array $recovery, bool $showingCodes): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $saved = $showingCodes ? 0 : (int) ($recovery['vault_saved_at'] ?? 0);
    $count = (int) ($recovery['count'] ?? 0);
    if ($saved > 0) {
        $iso = gmdate('Y-m-d\TH:i:s\Z', $saved);
        $label = gmdate('Y-m-d H:i', $saved) . ' UTC';

        return '<p id="pk-vault-status">' . $h(pk_t('vault_saved', $lang)) . ' <span>' . $h(pk_t('vault_when', $lang)) . ' <time datetime="' . $h($iso) . '">' . $h($label) . '</time></span></p>';
    }
    if ($count < 1 && !$showingCodes) {
        return '<p id="pk-vault-status">' . $h(pk_t('codes_none', $lang)) . '</p>';
    }

    return '<p id="pk-vault-status">' . $h(pk_t('vault_unsaved', $lang)) . '</p>';
}

function pk_order_form(string $lang, string $action, string $nonce): string
{
    $h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $current = implode(',', pk_login_order());
    $presets = [
        'passkey,external,password' => 'order_passkey',
        'passkey,password,external' => 'order_passkey_password',
        'external,passkey,password' => 'order_external',
        'external,password,passkey' => 'order_external_password',
        'password,passkey,external' => 'order_password',
        'password,external,passkey' => 'order_password_external',
    ];
    $options = '';
    foreach ($presets as $value => $key) {
        $options .= '<option value="' . $h($value) . '"' . ($value === $current ? ' selected' : '') . '>' . $h(pk_t($key, $lang)) . '</option>';
    }

    return '<form method="post" action="' . $h($action) . '"><fieldset><legend>' . $h(pk_t('order', $lang)) . '</legend>'
        . '<input type="hidden" name="nonce" value="' . $h($nonce) . '"><input type="hidden" name="pk_form" value="order">'
        . '<p><label for="pk-order">' . $h(pk_t('order', $lang)) . '</label></p>'
        . '<select id="pk-order" name="order">' . $options . '</select>'
        . '<button type="submit">' . $h(pk_t('order', $lang)) . '</button></fieldset></form>';
}

function pk_colors(): array
{
    if (function_exists('fpt_active_theme')) {
        $theme = fpt_active_theme();
        if (is_array($theme) && is_array($theme['colors'] ?? null)) {
            return $theme['colors'];
        }
    }

    return [
        'background' => '#ffffff',
        'surface' => '#f3f1ea',
        'text' => '#1a1a1a',
        'accent' => '#0a2f66',
        'accent_text' => '#ffffff',
        'border' => '#1a1a1a',
        'focus' => '#0a2f66',
    ];
}

/**
 * @param array<string, string> $colors
 */
function pk_admin_css(array $colors): string
{
    $bg = (string) ($colors['background'] ?? '#ffffff');
    $surface = (string) ($colors['surface'] ?? '#f3f1ea');
    $text = (string) ($colors['text'] ?? '#1a1a1a');
    $accent = (string) ($colors['accent'] ?? '#0a2f66');
    $accentText = (string) ($colors['accent_text'] ?? '#ffffff');
    $border = (string) ($colors['border'] ?? '#1a1a1a');
    $focus = (string) ($colors['focus'] ?? $accent);

    return '.pk,.pk-box{color:' . $text . ';background:' . $bg . ';font:1.125rem/1.5 Georgia,serif}'
        . '.pk{max-width:72rem}.pk h2,.pk h3{color:' . $text . ';line-height:1.3}'
        . '.pk a:any-link,.pk-box a:any-link{color:' . $accent . '}'
        . '.pk button,.pk-box button,.pk input,.pk-box input{font:inherit;color:' . $text . ';background:' . $bg . '}'
        . '.pk input[type="text"],.pk-box input[type="text"]{display:block;width:min(100%,28rem);min-height:44px;border:2px solid ' . $border . ';border-radius:4px;padding:.4rem .6rem;margin:.25rem 0 .75rem}'
        . '.pk button,.pk-box button{min-height:44px;min-width:44px;margin:.4rem .4rem .4rem 0;padding:.5rem 1rem;border:3px solid ' . $border . ';border-radius:4px;background:' . $accent . ';color:' . $accentText . ';cursor:pointer}'
        . '.pk table{border-collapse:collapse;width:100%;background:' . $bg . '}'
        . '.pk th,.pk td{border:2px solid ' . $border . ';padding:.5rem;text-align:left;vertical-align:top}'
        . '.pk *,.pk-box *{box-sizing:border-box}'
        . '.pk h1{float:none;height:auto;max-width:none;margin:0 0 .5rem}'
        . '.pk fieldset{border:2px solid ' . $border . ';border-radius:4px;padding:.5rem 1rem .75rem;margin:1rem 0;background:' . $bg . '}'
        . '.pk legend{padding:0 .4rem;font-weight:700;background:' . $bg . '}'
        . '.pk caption{caption-side:top;text-align:left;padding:0 0 .4rem;font-weight:700}'
        . '.pk table{margin-top:.25rem}'
        . '.pk section,.pk .pk-codes{background:' . $surface . ';border:2px solid ' . $border . ';padding:.75rem 1rem;margin:1rem 0}'
        . '.pk :focus,.pk-box :focus{outline:none}.pk :focus-visible,.pk-box :focus-visible{outline:3px solid ' . $focus . ';outline-offset:3px}'
        . '.pk-skip{position:absolute;left:-999px;background:' . $bg . ';color:' . $text . ';padding:.5rem 1rem}'
        . '.pk-skip:focus{left:1rem;top:1rem;z-index:1}'
        . '.pk-error{color:' . $text . ';font-weight:700}'
        . '.pk code{color:' . $text . ';font:1rem/1.4 ui-monospace,monospace;background:' . $bg . ';padding:.1rem .25rem}'
        . '.pk time{color:' . $text . '}'
        . 'body.pk-password-off #login form > p,body.pk-password-off #pk-password-fallback{display:none}'
        . '.pk-box h2#pk-login-title{font-size:1.75rem;line-height:1.3;margin:0 0 .75rem}'
        . '.pk p,.pk-box p,.lc p{overflow-wrap:anywhere}'
        . 'button.pk-primary{display:flex;width:100%;max-width:28rem;min-height:56px;font-size:1.35rem;font-weight:700;justify-content:center}'
        . '#pk-password-fallback{margin-top:1.25rem;border:2px solid ' . $border . ';background:' . $bg . ';color:' . $text . ';max-width:28rem}'
        . '#pk-password-fallback summary{min-height:44px;padding:.7rem 1rem;cursor:pointer;font-weight:700;color:' . $text . '}'
        . '#pk-password-fallback p{padding:0 1rem}'
        . 'a.pk-ext{display:flex;align-items:center;justify-content:center;min-height:44px;max-width:28rem;margin:.4rem 0;padding:.5rem 1rem;border:3px solid ' . $border . ';border-radius:4px;background:#fff;color:#1a1a1a;text-decoration:none;font-weight:700}'
        . 'a.pk-ext-google{background:#0d47a1;color:#fff}'
        . 'a.pk-ext-dark{background:#000;color:#fff}'
        . 'a.pk-ext:focus-visible{outline:3px solid ' . $focus . ';outline-offset:3px}'
        . 'a.pk-ext-google:focus-visible,a.pk-ext-dark:focus-visible{outline-color:#fff}'
        . '.pk select{display:block;width:min(100%,32rem);min-height:44px;margin:.25rem 0 .75rem;padding:.4rem .6rem;color:' . $text . ';background:' . $bg . ';border:2px solid ' . $border . ';border-radius:4px;font:inherit}'
        . 'ul.pk-ext-list{list-style:none;padding:0;margin:.5rem 0}'
        . '#pk-password-fallback,#pk-password-fallback *{box-sizing:border-box}'
        . '#pk-password-fallback input{display:block;width:100%;min-height:44px;margin:.25rem 0 .75rem;padding:.4rem .6rem;color:' . $text . ';background:' . $bg . ';border:2px solid ' . $border . ';border-radius:4px;font:inherit}'
        . '#pk-password-fallback button,#pk-password-fallback input[type="submit"],#submit{min-height:44px;padding:.5rem 1rem;border:3px solid ' . $border . ';border-radius:4px;background:' . $accent . ';color:' . $accentText . ';font:inherit}'
        . '@media (prefers-reduced-motion: reduce){.pk *,.pk-box *{animation:none !important;transition:none !important}}';
}

function pk_current_user(): string
{
    if (defined('YOURLS_USER') && is_string(YOURLS_USER) && pk_known_user(YOURLS_USER)) {
        return YOURLS_USER;
    }

    return '';
}

function pk_logged_in(): bool
{
    return function_exists('yourls_is_valid_user') && yourls_is_valid_user() === true && pk_current_user() !== '';
}
