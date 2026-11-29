<?php
/**
 * CaptchaLa — osTicket plugin main class.
 *
 * osTicket plugins extend the abstract `Plugin` base class declared in
 * `include/class.plugin.php`. The class owns the runtime lifecycle:
 *
 *   bootstrap() — invoked once per request after osTicket's container is up.
 *                 Responsible for wiring `Signal::connect(...)` listeners and
 *                 registering any output filters for the protected forms.
 *   uninstall() — invoked when the operator clicks *Uninstall*. We have no
 *                 schema migrations or persistent state of our own (osTicket
 *                 stores plugin config rows; those are cleaned by the platform
 *                 itself), so this method is a no-op aside from removing
 *                 any cached server tokens that may still be in memory.
 *
 * Protected forms (CaptchaLa action):
 *
 *   open.php           Open a New Ticket        generic_form
 *   login.php          client sign in / ticket access link   login
 *   account.php        client registration      register
 *   pwreset.php        client lost password     lost_password
 *   scp/login.php      staff log in             login
 *   scp/pwreset.php    staff lost password      lost_password
 *
 * The widget is added to each form when the page renders and the token is
 * checked on the server when the form is posted (see CaptchalaGate).
 *
 * Get a free App Key at https://dash.captcha.la/.
 *
 * @package   CaptchaLa for osTicket
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   GPL-2.0-or-later
 * @link      https://captcha.la/
 */

// osTicket guard — direct browser hits to plugin source must die.
if (!defined('INCLUDE_DIR')) {
    die('Invalid path');
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/include/Bootstrap.php';
require_once __DIR__ . '/include/Render.php';
require_once __DIR__ . '/include/Validate.php';

class CaptchalaPlugin extends Plugin
{
    /** @var string Matches the `plugin` key in plugin.php. */
    public $config_class = 'CaptchalaPluginConfig';

    /**
     * Called by osTicket on every request for each active instance, before
     * the page script runs.
     */
    public function bootstrap()
    {
        $client = CaptchalaClient::init($this->getConfig());
        if (!$client->isConfigured()) {
            return;
        }
        Signal::connect('ticket.create.before', [$this, 'onTicketCreateBefore']);
        CaptchalaGate::enforce($client);
        CaptchalaRender::start();
    }

    /**
     * `ticket.create.before`: when the open-ticket check failed, give the
     * ticket an invalid due date so Ticket::create() stops with a validation
     * error. open.php then shows the form again with the visitor's input and
     * CaptchalaRender shows the CAPTCHA message.
     *
     * @param mixed $object Unused (null).
     * @param array $vars   The ticket data, by reference.
     */
    public function onTicketCreateBefore($object, &$vars)
    {
        if (CaptchalaGate::blockTicket() && is_array($vars)) {
            $vars['duedate'] = 'captcha-not-verified';
        }
    }

    /** Called when the operator removes the plugin. */
    public function uninstall(&$errors)
    {
        CaptchalaClient::reset();
        return parent::uninstall($errors);
    }

    /** One configuration per helpdesk. */
    public function isMultiInstance()
    {
        return false;
    }
}
