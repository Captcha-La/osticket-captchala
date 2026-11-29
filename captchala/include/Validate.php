<?php
/**
 * CaptchaLa — osTicket plugin request gate.
 *
 * osTicket has no "validate this form" extension point for the client
 * portal or staff login pages, so the check runs from the plugin's
 * bootstrap(), which osTicket calls before the page script handles the
 * POST. When the token is missing or invalid the submission is made
 * harmless before the page sees it:
 *
 *   open.php            the ticket.create.before signal makes Ticket::create()
 *                       fail validation, so no ticket is created and the form
 *                       is shown again with everything the visitor typed
 *   login.php           the username / email field is emptied, so no
 *                       authentication backend is asked
 *   account.php         the password is emptied, so no account is created
 *   pwreset.php         the request is not handled as "send reset email"
 *   scp/login.php       the username is emptied
 *   scp/pwreset.php     the request is not handled as "send reset email"
 *
 * The message for the visitor is then shown by CaptchalaRender. Exactly one
 * validate call is made per request.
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

final class CaptchalaGate
{
    /** @var string|null|false false = not resolved yet */
    private static $page = false;

    /** @var string|null error shown to the visitor after a failed check */
    private static $error = null;

    /** @var bool */
    private static $blockTicket = false;

    /**
     * Which protected page this request is for: open, login, register,
     * pwreset, scp-login, scp-pwreset — or null.
     */
    public static function page(): ?string
    {
        if (self::$page !== false) {
            return self::$page;
        }
        self::$page = null;
        $script = isset($_SERVER['SCRIPT_FILENAME']) ? realpath((string) $_SERVER['SCRIPT_FILENAME']) : false;
        if ($script === false || !defined('ROOT_DIR')) {
            return null;
        }
        $dir  = dirname($script);
        $name = strtolower(basename($script));
        $root = realpath(ROOT_DIR);
        $scp  = realpath(ROOT_DIR . 'scp');
        if ($dir === $root) {
            $map = [
                'open.php'    => 'open',
                'login.php'   => 'login',
                'account.php' => 'register',
                'pwreset.php' => 'pwreset',
            ];
            self::$page = $map[$name] ?? null;
        } elseif ($scp !== false && $dir === $scp) {
            $map = [
                'login.php'   => 'scp-login',
                'pwreset.php' => 'scp-pwreset',
            ];
            self::$page = $map[$name] ?? null;
        }
        return self::$page;
    }

    /** CaptchaLa action for a protected page. */
    public static function action(string $page): string
    {
        switch ($page) {
            case 'open':
                return \Captchala\Cms\Action::GENERIC_FORM;
            case 'register':
                return \Captchala\Cms\Action::REGISTER;
            case 'pwreset':
            case 'scp-pwreset':
                return \Captchala\Cms\Action::LOST_PASSWORD;
            default:
                return \Captchala\Cms\Action::LOGIN;
        }
    }

    /** Error message from this request's failed check, if any. */
    public static function error(): ?string
    {
        return self::$error;
    }

    /** Whether this request's ticket submission must be refused. */
    public static function blockTicket(): bool
    {
        return self::$blockTicket;
    }

    /**
     * Check the submitted token when this request posts a protected form.
     * Called once from CaptchalaPlugin::bootstrap().
     */
    public static function enforce(CaptchalaClient $client): void
    {
        $page = self::page();
        if ($page === null || !self::isProtectedPost($page) || !$client->isConfigured()) {
            return;
        }

        $token = isset($_POST['captchala_token']) ? trim((string) $_POST['captchala_token']) : '';
        $error = $token === ''
            ? 'Please complete the CAPTCHA verification.'
            : $client->validate($token, self::action($page));
        if ($error === null) {
            return;
        }

        self::$error = function_exists('__') ? __($error) : $error;
        self::refuse($page);
    }

    /** Whether the current request submits the protected form of $page. */
    private static function isProtectedPost(string $page): bool
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            return false;
        }
        switch ($page) {
            case 'open':
            case 'register':
                return true;
            case 'login':
                return isset($_POST['luser']) || isset($_POST['lticket']);
            case 'scp-login':
                return isset($_POST['userid']);
            case 'pwreset':
            case 'scp-pwreset':
                return isset($_POST['do']) && $_POST['do'] === 'sendmail';
        }
        return false;
    }

    /** Make the refused submission harmless for the page script. */
    private static function refuse(string $page): void
    {
        switch ($page) {
            case 'open':
                // Handled in onTicketCreateBefore(): keeps the visitor's input.
                self::$blockTicket = true;
                break;
            case 'login':
                if (isset($_POST['lticket'])) {
                    $_POST['lemail'] = '';
                } else {
                    $_POST['luser'] = '';
                }
                break;
            case 'register':
                $_POST['passwd1'] = '';
                $_POST['passwd2'] = '';
                unset($_POST['backend']);
                break;
            case 'pwreset':
                $_POST['do'] = 'captchala';
                $GLOBALS['banner'] = self::$error;
                break;
            case 'scp-pwreset':
                $_POST['do'] = 'captchala';
                break;
            case 'scp-login':
                if (!empty($_POST['ajax'])) {
                    // The staff login page posts with XHR when JavaScript
                    // submits it directly; answer in the format it expects.
                    header('Content-Type: application/json');
                    echo json_encode(['message' => self::$error, 'status' => 401]);
                    exit;
                }
                $_POST['userid'] = '';
                break;
        }
        $_REQUEST = array_merge($_GET, $_POST);
    }
}
