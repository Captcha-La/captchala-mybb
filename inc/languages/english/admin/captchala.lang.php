<?php
/**
 * CaptchaLa — MyBB plugin admin-side language strings.
 *
 * Loaded by the ACP when an administrator opens the CaptchaLa settings page
 * under Configuration → Settings → CaptchaLa, and shown in MyBB's plugin
 * manager when listing CaptchaLa as an available plugin.
 *
 * Keep keys in sync with the settings rows created by captchala_install()
 * in inc/plugins/captchala.php — when adding a setting, add its title /
 * description / option-label keys here too.
 *
 * @package   CaptchaLa for MyBB
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   LGPL-3.0-or-later
 * @link      https://captcha.la/
 */

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

$l = $l ?? [];

// Plugin manager card.
$l['captchala_plugin_name']    = 'CaptchaLa';
$l['captchala_plugin_desc']    = 'Privacy-first CAPTCHA + anti-spam for MyBB. Protects registration, login, lost password, new thread and new reply forms.';

// Settings group.
$l['setting_group_captchala']  = 'CaptchaLa';
$l['setting_group_captchala_desc'] = 'Configure your CaptchaLa App Key and App Secret. Get a free key at <a href="https://dash.captcha.la/" target="_blank">dash.captcha.la</a>.';

// Credential settings.
$l['setting_captchala_app_key']            = 'App Key';
$l['setting_captchala_app_key_desc']       = 'Your CaptchaLa App Key (public). Find it in your dashboard at <a href="https://dash.captcha.la/" target="_blank">dash.captcha.la</a>. Required.';
$l['setting_captchala_app_secret']         = 'App Secret';
$l['setting_captchala_app_secret_desc']    = 'Your CaptchaLa App Secret. Used server-side only — never expose to the browser.';

// Widget appearance.
$l['setting_captchala_product']            = 'Widget mode';
$l['setting_captchala_product_desc']       = 'How the CAPTCHA appears: <em>bind</em> (attach to the submit button), <em>popup</em>, <em>float</em>, or <em>embed</em> (inline).';
$l['setting_captchala_lang']               = 'Widget language';
$l['setting_captchala_lang_desc']          = 'BCP-47 language tag (e.g. <code>ja</code>, <code>pt-BR</code>). Use <code>auto</code> to follow the visitor browser locale.';

// Per-form toggles.
$l['setting_captchala_protect_register']   = 'Protect: registration';
$l['setting_captchala_protect_register_desc'] = 'Require CaptchaLa on the registration form.';
$l['setting_captchala_protect_login']      = 'Protect: login';
$l['setting_captchala_protect_login_desc'] = 'Require CaptchaLa on the login form.';
$l['setting_captchala_protect_lostpw']     = 'Protect: lost password';
$l['setting_captchala_protect_lostpw_desc'] = 'Require CaptchaLa on the lost password form.';
$l['setting_captchala_protect_newthread']  = 'Protect: new thread';
$l['setting_captchala_protect_newthread_desc'] = 'Require CaptchaLa when creating a new thread.';
$l['setting_captchala_protect_newreply']   = 'Protect: new reply';
$l['setting_captchala_protect_newreply_desc'] = 'Require CaptchaLa when posting a new reply.';

// Behavior.
$l['setting_captchala_skip_logged_in']     = 'Skip for logged-in users';
$l['setting_captchala_skip_logged_in_desc'] = 'When enabled, signed-in members bypass CAPTCHA on new thread / new reply / lost password. Login &amp; register flows always run.';
