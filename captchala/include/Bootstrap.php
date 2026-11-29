<?php
/**
 * CaptchaLa — osTicket plugin SDK loader and client wrapper.
 *
 * Loads the bundled `captchala/captchala-php` SDK from vendor/ and defines
 * CaptchalaClient, the single point of contact between the plugin and
 * `\Captchala\Client`. The classes are namespace-free, like the rest of
 * osTicket's plugin code.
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

if (!class_exists('\\Captchala\\Client') && is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

/**
 * Holds the plugin settings for the request (osTicket only exposes an
 * instance's config while bootstrap() runs) and wraps the SDK calls.
 */
final class CaptchalaClient
{
    /** @var self|null */
    private static $singleton = null;

    /** @var string */
    private $appKey = '';
    /** @var string */
    private $appSecret = '';
    /** @var string */
    private $product = 'bind';
    /** @var string */
    private $lang = 'auto';

    /** @var array<string,string> action => sct_ server token */
    private $serverTokenCache = [];

    /** @var \Captchala\Client|null */
    private $sdk = null;

    /** Build the request's client from the plugin config (called in bootstrap()). */
    public static function init($config): self
    {
        self::$singleton = new self($config);
        return self::$singleton;
    }

    public static function instance(): self
    {
        if (self::$singleton === null) {
            self::$singleton = new self(null);
        }
        return self::$singleton;
    }

    public static function reset(): void
    {
        self::$singleton = null;
    }

    private function __construct($config)
    {
        if (is_object($config) && method_exists($config, 'get')) {
            $this->appKey    = trim((string) $config->get('app_key'));
            $this->appSecret = trim((string) $config->get('app_secret'));
            // A choice field is stored as {"value":"label"}.
            $product         = $config->get('product');
            if (is_string($product) && $product !== '' && $product[0] === '{') {
                $product = json_decode($product, true);
            }
            if (is_array($product)) {
                $product = (string) key($product);
            }
            $product         = trim((string) $product);
            $this->product   = in_array($product, ['bind', 'popup', 'float', 'embed'], true) ? $product : 'bind';
            $lang            = trim((string) $config->get('lang'));
            $this->lang      = $lang === '' ? 'auto' : $lang;
        }
    }

    public function isConfigured(): bool
    {
        return $this->appKey !== '' && $this->appSecret !== '' && class_exists('\\Captchala\\Client');
    }

    public function appKey(): string  { return $this->appKey; }
    public function product(): string { return $this->product; }
    public function lang(): string    { return $this->lang; }

    private function sdk(): ?\Captchala\Client
    {
        if (!$this->isConfigured()) {
            return null;
        }
        if ($this->sdk === null) {
            $this->sdk = new \Captchala\Client($this->appKey, $this->appSecret);
        }
        return $this->sdk;
    }

    /**
     * Issue (or re-use within this request) a server token for one action.
     * Returns null when the plugin is not configured or the issue call failed.
     */
    public function serverToken(string $action): ?string
    {
        if (isset($this->serverTokenCache[$action])) {
            return $this->serverTokenCache[$action];
        }
        $sdk = $this->sdk();
        if ($sdk === null) {
            return null;
        }
        try {
            $result = $sdk->issueServerToken($action, null, 900);
        } catch (\Throwable $e) {
            return null;
        }
        if (!$result->isOk() || (string) $result->getToken() === '') {
            return null;
        }
        $this->serverTokenCache[$action] = (string) $result->getToken();
        return $this->serverTokenCache[$action];
    }

    /**
     * Validate a pass token for the expected action.
     *
     * @return string|null Error message for the visitor, or null when the token is valid.
     */
    public function validate(string $token, string $action): ?string
    {
        $sdk = $this->sdk();
        if ($sdk === null) {
            return null;
        }
        try {
            // The visitor IP is not sent: behind a proxy or CDN the address
            // seen here can differ from the one the browser used.
            $result = $sdk->validate($token, false, null);
        } catch (\Throwable $e) {
            return \Captchala\Cms\Errors::standardize('request_failed');
        }
        if (!$result->isValid()) {
            return \Captchala\Cms\Errors::standardize($result->getError());
        }
        // The token must have been solved for this form. The public test
        // keys answer with the action "test" for their pt_test_ tokens.
        $solvedFor = (string) $result->getAction();
        $isTestToken = $solvedFor === 'test' && strncmp($token, 'pt_test_', 8) === 0;
        if ($solvedFor !== '' && $solvedFor !== $action && !$isTestToken) {
            return \Captchala\Cms\Errors::standardize('token_action_mismatch');
        }
        return null;
    }
}
