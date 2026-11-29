# CaptchaLa for osTicket

Drop-in CAPTCHA + anti-spam plugin for osTicket. Replaces reCAPTCHA /
hCaptcha / Turnstile on the open-ticket, login, and password-reset forms
with the privacy-first CaptchaLa challenge widget.

- Site: <https://captcha.la/>
- Dashboard: <https://dash.captcha.la/>
- Support: <supply@captcha.la>
- License: GPL-2.0-or-later

## Compatibility

- osTicket **1.18.x** and newer.
- PHP **8.0** or newer.

## Install

1. Download the latest `osticket-<version>.zip` from the
   [releases page](https://github.com/Captcha-La/osticket-captchala/releases).
2. Extract the archive into your osTicket installation so the plugin
   lands at `include/plugins/captchala/`. The directory tree should look
   like:

   ```
   include/plugins/captchala/
     ├── plugin.php
     ├── captchala.php
     ├── config.php
     ├── include/
     │   ├── Bootstrap.php
     │   ├── Render.php
     │   ├── Validate.php
     │   └── i18n/en_US/lang.php
     └── vendor/
   ```

   Alternatively, if your release ships an `osticket-<version>.phar`,
   drop the single file directly into `include/plugins/`. osTicket
   loads PHAR plugins identically to directory drops.

3. Sign in to osTicket as an admin and visit
   **Admin Panel → Manage → Plugins → Add New Plugin**. The CaptchaLa
   entry is listed — click **Install** next to it.

4. Open the plugin, go to **Instances → Add New Instance**, give it a
   name, set the status to **Enabled** and, on the **Config** tab, enter
   the **App Key** and **App Secret** from your CaptchaLa dashboard.
   Adjust the widget mode and language if you like, then save.

5. Back on the plugin page, set its status to **Active** and save.

The forms below now require a CaptchaLa challenge before submission, and
each submission is checked on the server.

## Protected forms

| Form                                         | Page              | CaptchaLa action |
|----------------------------------------------|-------------------|------------------|
| Open a New Ticket                            | `open.php`        | `generic_form`   |
| Client sign in / ticket access link          | `login.php`       | `login`          |
| Client registration                          | `account.php`     | `register`       |
| Client lost password                         | `pwreset.php`     | `lost_password`  |
| Staff log in                                 | `scp/login.php`   | `login`          |
| Staff lost password                          | `scp/pwreset.php` | `lost_password`  |

A refused submission shows the CAPTCHA message in the page's usual message
area; the open-ticket form keeps everything the visitor typed.

The plugin adds the widget's script hosts (`https://cdn.captcha-cdn.net`,
`https://cdn.captchala.com`) and `blob:` workers to the Content Security
Policy osTicket sends on these pages.

## Configuration

| Setting                      | Default | Notes |
|------------------------------|---------|-------|
| App Key                      | (none)  | Required. Get one at <https://dash.captcha.la/>. |
| App Secret                   | (none)  | Required. Server-side only; stored encrypted. Leave empty to keep the saved value. |
| Widget mode                  | `bind`  | `bind`, `popup`, `float`, or `embed`. |
| Widget language              | `auto`  | BCP-47 tag (`ja`, `pt-BR`) or `auto` to match the visitor browser. |

Every widget uses a server token issued for its form.

## Privacy

CaptchaLa is GDPR / CCPA / PIPL compliant. The plugin stores no visitor
data; it validates the pass token on your server with the CaptchaLa
service. Full data-processing disclosure:
<https://captcha.la/privacy/>.

## Building from source

```bash
plugins/osticket/build.sh
```

Produces `plugins/osticket/release/osticket-<version>.zip` and (when
`phar.readonly=Off`) a sibling `.phar`.

## Reporting issues

GitHub: <https://github.com/Captcha-La/osticket-captchala/issues>
Email:  <supply@captcha.la>
