<?php
/**
 * CaptchaLa — osTicket plugin settings page.
 *
 * Extends `PluginConfig` (defined in `include/class.plugin.php`). The platform
 * auto-renders the form by reading the `Form` returned from `getOptions()`,
 * persists submitted values into the `ost_plugin` table's serialized blob,
 * and exposes them at runtime through `$this->get('field_name')`.
 *
 * Settings:
 *
 *   - app_key / app_secret              (credentials)
 *   - product (popup / float / embed / bind)   (widget mode)
 *   - lang   (BCP-47 tag, or 'auto')          (widget locale)
 *
 * The widget always uses a server token issued for the form.
 *
 * @package   CaptchaLa for osTicket
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   GPL-2.0-or-later
 * @link      https://captcha.la/
 */

if (!defined('INCLUDE_DIR')) {
    die('Invalid path');
}

require_once INCLUDE_DIR . 'class.plugin.php';
require_once INCLUDE_DIR . 'class.forms.php';

class CaptchalaPluginConfig extends PluginConfig
{
    /**
     * osTicket calls this to scope the i18n domain when translating field
     * labels through `_S(...)`. Maps to the directory name under
     * `include/i18n/<locale>/` for our language files.
     */
    public function getOptions()
    {
        $product_choices = [
            'bind'  => /* @trans */ 'Bind to action button (recommended)',
            'popup' => /* @trans */ 'Popup',
            'float' => /* @trans */ 'Floating button',
            'embed' => /* @trans */ 'Embedded inline',
        ];

        return [
            'creds_section' => new SectionBreakField([
                'label' => /* @trans */ 'CaptchaLa credentials',
                'hint'  => /* @trans */ 'Get a free App Key at https://dash.captcha.la/.',
            ]),
            'app_key' => new TextboxField([
                'label'         => /* @trans */ 'App Key',
                'hint'          => /* @trans */ 'Public CaptchaLa App Key (from your dashboard). Required.',
                'required'      => true,
                'configuration' => [
                    'size'   => 60,
                    'length' => 128,
                ],
            ]),
            'app_secret' => new PasswordField([
                'label'         => /* @trans */ 'App Secret',
                'hint'          => /* @trans */ 'Server-side App Secret. Never expose to the browser. Required. Leave empty to keep the saved secret.',
                'required'      => false,
                'validator'     => 'noop',
                'configuration' => [
                    'size'   => 60,
                    'length' => 128,
                    'key'    => 'captchala',
                ],
            ]),

            'widget_section' => new SectionBreakField([
                'label' => /* @trans */ 'Widget appearance',
            ]),
            'product' => new ChoiceField([
                'label'         => /* @trans */ 'Widget mode',
                'hint'          => /* @trans */ 'How the CAPTCHA appears to the visitor.',
                'default'       => 'bind',
                'choices'       => $product_choices,
            ]),
            'lang' => new TextboxField([
                'label'         => /* @trans */ 'Widget language',
                'hint'          => /* @trans */ 'BCP-47 tag (ja, pt-BR, ...) or "auto" to match the visitor browser locale.',
                'default'       => 'auto',
                'configuration' => [
                    'size'   => 16,
                    'length' => 32,
                ],
            ]),

        ];
    }

    /**
     * osTicket invokes this immediately after a form save. We use it to
     * normalize the language tag and
     * to clear any cached SDK client so the new credentials take effect on
     * the very next request.
     */
    public function pre_save(&$config, &$errors)
    {
        if (isset($config['app_key'])) {
            $config['app_key'] = trim((string) $config['app_key']);
        }
        if (isset($config['lang'])) {
            $config['lang'] = trim((string) $config['lang']);
            if ($config['lang'] === '') {
                $config['lang'] = 'auto';
            }
        }
        // The secret field is a password box: an empty value keeps the saved one.
        $hasSecret = !empty($config['app_secret']) || (string) $this->get('app_secret') !== '';
        if (empty($config['app_key']) || !$hasSecret) {
            $errors['err'] = __('App Key and App Secret are required. Get a free key at https://dash.captcha.la/.');
            return false;
        }

        // Drop the cached client singleton so subsequent requests pick up
        // the new credentials without a process restart.
        if (class_exists('CaptchalaClient')) {
            CaptchalaClient::reset();
        }

        return true;
    }
}
