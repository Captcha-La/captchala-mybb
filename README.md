# CaptchaLa for MyBB

Privacy-first CAPTCHA + anti-spam for [MyBB](https://mybb.com) 1.8.x.
Smart CAPTCHA + anti-spam. Protects
**registration**, **login**, **lost password**, **new thread** and
**new reply** forms via the [CaptchaLa](https://captcha.la) challenge
widget.

- License: **LGPL-3.0-or-later** (MyBB Mods convention)
- Compatibility: MyBB **1.8.x**, PHP **8.0+**
- Get a free App Key: <https://dash.captcha.la>
- Support: <supply@captcha.la>

---

## How it works

1. When a protected form renders, the plugin issues a single-use server
   token (bound to the member's uid when signed in) with the
   `captchala/captchala-php` SDK and adds the widget to MyBB's captcha
   slot (`{$regimage}` on registration, `{$captcha}` on login, lost
   password, new thread, new reply and quick reply), next to MyBB's own
   captcha if that is also enabled.
2. The widget binds to the form's main submit button (Post Thread / Post
   Reply, not Preview). The visitor passes the challenge, the widget writes
   the pass token into the hidden `captchala_token` field and submits.
   Quick replies are then posted as a normal form submit.
3. On submit the plugin checks the token once with the CaptchaLa API inside
   MyBB's own validation, so a failure shows up with MyBB's other form
   errors (lost password: MyBB's error page).

The settings hold the keys, widget mode, language and per-form switches.

## Install

### Option A · upload the release ZIP

1. Download `release/mybb-<version>.zip` from the
   [releases page](https://github.com/Captcha-La/captchala-mybb/releases).
2. Unzip into the **root of your MyBB installation** — the archive's
   `inc/...` tree mirrors MyBB's directory layout, so files land in:
   - `inc/plugins/captchala.php`
   - `inc/plugins/captchala/...`
   - `inc/languages/english/captchala.lang.php`
   - `inc/languages/english/admin/captchala.lang.php`
3. In the ACP, navigate to **Configuration → Plugins**, find
   **CaptchaLa**, click **Install and Activate**.
4. Open **Configuration → Settings → CaptchaLa** and enter your
   **App Key** and **App Secret** from <https://dash.captcha.la>.

### Option B · install via Composer (developers)

```bash
cd /var/www/mybb/
composer require captchala/mybb
```

Then activate the plugin in the ACP as in step 3 above.

## Settings

| Setting                     | Default | Description |
|-----------------------------|---------|-------------|
| **App Key**                 | *empty* | Public key, taken from your CaptchaLa dashboard. Required. |
| **App Secret**              | *empty* | Server-side secret. Never expose to the browser. Required. |
| **Widget mode**             | `bind`  | `bind` (action button), `popup`, `float`, `embed`. |
| **Widget language**         | `auto`  | BCP-47 tag (`ja`, `pt-BR`, …) or `auto`. |
| **Protect: registration**   | on      | Run CAPTCHA on the registration form. |
| **Protect: login**          | on      | Run CAPTCHA on the login form. |
| **Protect: lost password**  | on      | Run CAPTCHA on the lost password form. |
| **Protect: new thread**     | on      | Run CAPTCHA when creating a new thread. |
| **Protect: new reply**      | on      | Run CAPTCHA when posting a new reply. |
| **Skip for logged-in users**| on      | Members bypass CAPTCHA on new thread / new reply / lost password. Login & register flows always run. |

## Hooks

| MyBB hook                            | Direction | CaptchaLa action  |
|--------------------------------------|-----------|-------------------|
| `member_register_end`                | render    | `forum_register`  |
| `datahandler_user_validate`          | validate  | `forum_register`  |
| `member_login_end`                   | render    | `login`           |
| `datahandler_login_validate_start`   | validate  | `login`           |
| `member_lostpw`                      | render    | `lost_password`   |
| `member_do_lostpw_start`             | validate  | `lost_password`   |
| `newthread_end`                      | render    | `forum_post`      |
| `datahandler_post_validate_thread`   | validate  | `forum_post`      |
| `newreply_end`, `showthread_start`   | render    | `forum_post`      |
| `datahandler_post_validate_post`     | validate  | `forum_post`      |
| `admin_config_settings_start`        | admin     | (loads admin lang)|

Validation hooks only act on front-end POSTs of their own form
(`member.php` / `newthread.php` / `newreply.php`), and a request validates
at most one pass token.

## Uninstall

In **Configuration → Plugins**, click **Uninstall** next to CaptchaLa.
The plugin removes every `captchala_*` row from `mybb_settings`, drops
its `mybb_settinggroups` row, and clears any `mybb_datacache` entries
under the `captchala` namespace. Re-installing later starts from a
clean slate.

## Build

```bash
plugins/mybb/build.sh
```

Produces `plugins/mybb/release/mybb-<version>.zip` ready to upload to
the MyBB Mods directory or to attach to a GitHub release.

## License

LGPL-3.0-or-later. See `LICENSE` (or the GNU Lesser General Public
License v3 text) for the full terms.
