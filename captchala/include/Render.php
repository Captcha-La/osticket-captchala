<?php
/**
 * CaptchaLa — osTicket plugin widget renderer.
 *
 * osTicket templates have no CAPTCHA slot, so the widget is added with an
 * output-buffer callback started in bootstrap() on the protected pages. The
 * callback finds the protected form, inserts the widget (markup from
 * `Captchala\Cms\Widget::renderHtml()`, which mounts it with
 * `Captchala.init`) before its submit button, and shows the message of a
 * failed check.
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

final class CaptchalaRender
{
    /**
     * Per page: [regex matching the form's opening tag, text the form body
     * must contain (or ''), CSS selector of the submit button to bind to].
     */
    private const FORMS = [
        'open'        => ['/<form\b[^>]*\bid="ticketForm"[^>]*>/i', '', '#ticketForm input[type=submit]'],
        'login'       => ['/<form\b[^>]*\baction="login\.php"[^>]*>/i', '', 'form[action="login.php"] input[type=submit]'],
        'register'    => ['/<form\b[^>]*\baction="account\.php"[^>]*>/i', '', 'form[action="account.php"] input[type=submit]'],
        'pwreset'     => ['/<form\b[^>]*\baction="pwreset\.php"[^>]*>/i', 'value="sendmail"', 'form[action="pwreset.php"] input[type=submit]'],
        'scp-login'   => ['/<form\b[^>]*\bid="login"[^>]*>/i', 'name="userid"', '#login button[type=submit]'],
        'scp-pwreset' => ['/<form\b[^>]*\baction="pwreset\.php"[^>]*>/i', 'value="sendmail"', 'form[action="pwreset.php"] input[type=submit]'],
    ];

    /** Start the output buffer for the current protected page. */
    public static function start(): void
    {
        if (CaptchalaGate::page() === null || headers_sent()) {
            return;
        }
        ob_start([self::class, 'filter']);
        header_register_callback([self::class, 'allowWidgetScript']);
    }

    /** Script hosts of the CaptchaLa widget (primary CDN and its fallback). */
    private const SCRIPT_HOSTS = 'https://cdn.captcha-cdn.net https://cdn.captchala.com';

    /**
     * osTicket pages send a Content-Security-Policy whose script-src only
     * allows the helpdesk itself. Add the widget's script hosts to it, just
     * before the headers go out, on the pages that show the widget.
     */
    public static function allowWidgetScript(): void
    {
        foreach (headers_list() as $line) {
            if (stripos($line, 'Content-Security-Policy:') !== 0) {
                continue;
            }
            $policy = trim(substr($line, strlen('Content-Security-Policy:')));
            if (stripos($policy, 'cdn.captcha-cdn.net') !== false) {
                return;
            }
            $count = 0;
            $policy = preg_replace('/(^|;)\s*script-src\b/i', '$1 script-src ' . self::SCRIPT_HOSTS, $policy, 1, $count);
            if ($count === 0) {
                return;
            }
            // The widget starts a Web Worker from a blob: URL.
            if (!preg_match('/(^|;)\s*worker-src\b/i', $policy)) {
                $policy = rtrim($policy, '; ') . "; worker-src 'self' blob:";
            }
            header('Content-Security-Policy: ' . trim($policy));
            return;
        }
    }

    /** Output-buffer callback. */
    public static function filter(string $buffer): string
    {
        $page = CaptchalaGate::page();
        if ($page === null || !isset(self::FORMS[$page]) || stripos($buffer, '<form') === false) {
            return $buffer;
        }
        try {
            [$tagRe, $mustContain, $bindTo] = self::FORMS[$page];
            $buffer = self::inject($buffer, $tagRe, $mustContain, $bindTo, CaptchalaGate::action($page));
            $error = CaptchalaGate::error();
            if ($error !== null) {
                $buffer = self::showError($buffer, $page, $tagRe, $error);
            }
        } catch (\Throwable $e) {
            // Never break the page because of the widget.
        }
        return $buffer;
    }

    /** Widget markup for one action, or '' when it cannot be rendered. */
    private static function widget(string $action, string $bindTo): string
    {
        $client = CaptchalaClient::instance();
        if (!$client->isConfigured()) {
            return '';
        }
        $serverToken = $client->serverToken($action);
        if ($serverToken === null) {
            return '';
        }
        $opts = ['product' => $client->product()];
        if ($client->product() === 'bind' || $client->product() === 'popup') {
            $opts['bind_to'] = $bindTo;
        }
        if ($client->lang() !== 'auto') {
            $opts['lang'] = $client->lang();
        }
        return \Captchala\Cms\Widget::renderHtml($client->appKey(), $serverToken, $action, $opts);
    }

    /** Insert the widget into the first matching form, before its submit button. */
    private static function inject(string $buffer, string $tagRe, string $mustContain, string $bindTo, string $action): string
    {
        $offset = 0;
        while (preg_match($tagRe, $buffer, $m, PREG_OFFSET_CAPTURE, $offset)) {
            $open  = $m[0][1];
            $body  = $open + strlen($m[0][0]);
            $close = stripos($buffer, '</form>', $body);
            if ($close === false) {
                return $buffer;
            }
            $inner = substr($buffer, $body, $close - $body);
            $offset = $close;
            if ($mustContain !== '' && strpos($inner, $mustContain) === false) {
                continue;
            }
            if (strpos($inner, 'data-captchala') !== false) {
                return $buffer;
            }
            $widget = self::widget($action, $bindTo);
            if ($widget === '') {
                return $buffer;
            }
            $at = $close;
            if (preg_match('/<(input|button)\b[^>]*\btype=["\']submit["\']/i', $inner, $s, PREG_OFFSET_CAPTURE)) {
                $at = $body + $s[0][1];
            }
            return substr($buffer, 0, $at) . $widget . substr($buffer, $at);
        }
        return $buffer;
    }

    /** Show the message of a failed check in the page's usual message spot. */
    private static function showError(string $buffer, string $page, string $tagRe, string $error): string
    {
        $msg = htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
        switch ($page) {
            case 'pwreset':
                // Already shown through the page's own $banner.
                return $buffer;
            case 'scp-pwreset':
                // The message heading right above the form.
                if (preg_match($tagRe, $buffer, $m, PREG_OFFSET_CAPTURE)) {
                    $head = substr($buffer, 0, $m[0][1]);
                    $h3 = strrpos($head, '<h3>');
                    $end = $h3 === false ? false : strpos($head, '</h3>', $h3);
                    if ($end !== false) {
                        return substr($buffer, 0, $h3 + 4) . $msg . substr($buffer, $end);
                    }
                }
                return $buffer;
            case 'scp-login':
                return preg_replace('/(<h3 id="login-message">).*?(<\/h3>)/s', '${1}' . $msg . '${2}', $buffer, 1);
            case 'register':
                // The password was emptied to stop the registration; drop the
                // resulting "password is required" note.
                if (function_exists('__')) {
                    $buffer = str_replace(__('New password is required'), '', $buffer);
                }
                break;
        }
        // Client portal: replace the page's error box, or add one above the form.
        $box = '<div id="msg_error">' . $msg . '</div>';
        $count = 0;
        $buffer = preg_replace('/<div id="msg_error">.*?<\/div>/s', $box, $buffer, 1, $count);
        if ($count === 0 && preg_match($tagRe, $buffer, $m, PREG_OFFSET_CAPTURE)) {
            $buffer = substr($buffer, 0, $m[0][1]) . $box . substr($buffer, $m[0][1]);
        }
        return $buffer;
    }
}
