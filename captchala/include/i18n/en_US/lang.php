<?php
/**
 * CaptchaLa — osTicket plugin English (en_US) language strings.
 *
 * osTicket loads these via its translation phrase loader at runtime;
 * `_S('Some string')` and `__('Some string')` resolve through this map.
 * The keys are the canonical English source strings — translators ship
 * sibling files at `include/i18n/<locale>/lang.php` with the same keys
 * mapped to the localized text.
 *
 * @package   CaptchaLa for osTicket
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   GPL-2.0-or-later
 * @link      https://captcha.la/
 */

return [
    // Plugin metadata.
    'CaptchaLa CAPTCHA'
        => 'CaptchaLa CAPTCHA',
    'CaptchaLa CAPTCHA for osTicket. Protects the open-ticket, sign-in, registration and password-reset forms of the client portal and the staff login.'
        => 'CaptchaLa CAPTCHA for osTicket. Protects the open-ticket, sign-in, registration and password-reset forms of the client portal and the staff login.',

    // Settings page sections + fields.
    'CaptchaLa credentials'
        => 'CaptchaLa credentials',
    'Get a free App Key at https://dash.captcha.la/.'
        => 'Get a free App Key at https://dash.captcha.la/.',
    'App Key'
        => 'App Key',
    'Public CaptchaLa App Key (from your dashboard). Required.'
        => 'Public CaptchaLa App Key (from your dashboard). Required.',
    'App Secret'
        => 'App Secret',
    'Server-side App Secret. Never expose to the browser. Required. Leave empty to keep the saved secret.'
        => 'Server-side App Secret. Never expose to the browser. Required. Leave empty to keep the saved secret.',
    'Widget appearance'
        => 'Widget appearance',
    'Widget mode'
        => 'Widget mode',
    'How the CAPTCHA appears to the visitor.'
        => 'How the CAPTCHA appears to the visitor.',
    'Bind to action button (recommended)'
        => 'Bind to action button (recommended)',
    'Popup'
        => 'Popup',
    'Floating button'
        => 'Floating button',
    'Embedded inline'
        => 'Embedded inline',
    'Widget language'
        => 'Widget language',
    'BCP-47 tag (ja, pt-BR, ...) or "auto" to match the visitor browser locale.'
        => 'BCP-47 tag (ja, pt-BR, ...) or "auto" to match the visitor browser locale.',
    'App Key and App Secret are required. Get a free key at https://dash.captcha.la/.'
        => 'App Key and App Secret are required. Get a free key at https://dash.captcha.la/.',

    // Standardized validation errors (mirrored from sdk/php/src/Cms/Errors.php).
    'Please complete the CAPTCHA verification.'
        => 'Please complete the CAPTCHA verification.',
    'CAPTCHA verification did not pass. Please try again.'
        => 'CAPTCHA verification did not pass. Please try again.',
    'CAPTCHA token already used. Please refresh and try again.'
        => 'CAPTCHA token already used. Please refresh and try again.',
    'CAPTCHA token expired. Please refresh and try again.'
        => 'CAPTCHA token expired. Please refresh and try again.',
    'CAPTCHA was solved for a different action. Please refresh.'
        => 'CAPTCHA was solved for a different action. Please refresh.',
    'CAPTCHA was solved from a different network. Please refresh.'
        => 'CAPTCHA was solved from a different network. Please refresh.',
    'CAPTCHA was not solved by the expected user.'
        => 'CAPTCHA was not solved by the expected user.',
    'CAPTCHA service is temporarily unavailable. Please try again shortly.'
        => 'CAPTCHA service is temporarily unavailable. Please try again shortly.',
    'Too many CAPTCHA attempts. Please wait a moment.'
        => 'Too many CAPTCHA attempts. Please wait a moment.',
    'CAPTCHA configuration error — please contact the site owner.'
        => 'CAPTCHA configuration error — please contact the site owner.',
    'CAPTCHA is currently disabled for this site.'
        => 'CAPTCHA is currently disabled for this site.',
];
