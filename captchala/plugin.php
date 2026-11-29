<?php
/**
 * CaptchaLa — osTicket plugin manifest.
 *
 * Required by osTicket's plugin loader (`include/class.plugin.php`). osTicket
 * scans every `include/plugins/<slug>/plugin.php` and reads the array returned
 * here to populate the *Admin Panel → Manage → Plugins* table. The `plugin`
 * key points osTicket at the `Plugin`-derived class (file:class); the
 * settings form class is named by its `$config_class`. Requires PHP 8.0+.
 *
 * Get a free App Key at https://dash.captcha.la/.
 *
 * @package   CaptchaLa for osTicket
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   GPL-2.0-or-later
 * @link      https://captcha.la/
 */

return [
    'id'          => 'captchala:captcha',
    'version'     => '1.0.0',
    'name'        => /* @trans */ 'CaptchaLa CAPTCHA',
    'author'      => 'CaptchaLa',
    'description' => /* @trans */ 'CaptchaLa CAPTCHA for osTicket. Protects the open-ticket, sign-in, registration and password-reset forms of the client portal and the staff login.',
    'url'         => 'https://captcha.la',
    'ost_version' => '1.17',
    'plugin'      => 'captchala.php:CaptchalaPlugin',
];
