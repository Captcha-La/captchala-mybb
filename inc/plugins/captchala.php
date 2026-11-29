<?php
/**
 * CaptchaLa — MyBB plugin (main entry).
 *
 * Drop-in CAPTCHA + anti-spam for MyBB 1.8.x. Adds the CaptchaLa widget to
 * registration, login, lost password, new thread, new reply and quick reply.
 * Every protected form gets a single-use server token when it renders, and
 * the submitted pass token is validated server-side with the CaptchaLa PHP
 * SDK.
 *
 * Get a free App Key at https://dash.captcha.la/.
 *
 * @package   CaptchaLa for MyBB
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   LGPL-3.0-or-later
 * @link      https://captcha.la/
 */

declare(strict_types=1);

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

// -------------------------------------------------------------------------
// Codename — MyBB requires the codename to match the file basename.
// -------------------------------------------------------------------------
define('CAPTCHALA_CODENAME', 'captchala');
define('CAPTCHALA_VERSION', '1.0.1');
define('CAPTCHALA_DIR', MYBB_ROOT . 'inc/plugins/captchala');

// -------------------------------------------------------------------------
// Bootstrap the SDK autoloader. Loaded lazily inside hooks so that admin
// code paths that don't use it (deactivate, uninstall) never pay the cost.
// -------------------------------------------------------------------------
require_once CAPTCHALA_DIR . '/Bootstrap.php';

// =========================================================================
// Hook registrations.
// =========================================================================
//
// Render: put the widget into the form's captcha slot ({$regimage} on
// registration, {$captcha} on login / lost password / new thread / new
// reply / quick reply) next to MyBB's own captcha, if that is enabled.
//
// Validate: check the submitted pass token once per POST, inside MyBB's
// own validation so the error is shown on the form with the other errors.
//
//   registration          -> Action::FORUM_REGISTER
//   login                 -> Action::LOGIN
//   lost password         -> Action::LOST_PASSWORD
//   new thread / reply    -> Action::FORUM_POST
// =========================================================================

$plugins->add_hook('member_register_end',               'captchala_render_register');
$plugins->add_hook('datahandler_user_validate',         'captchala_validate_register');

$plugins->add_hook('member_login_end',                  'captchala_render_login');
$plugins->add_hook('datahandler_login_validate_start',  'captchala_validate_login');

$plugins->add_hook('member_lostpw',                     'captchala_render_lostpw');
$plugins->add_hook('member_do_lostpw_start',            'captchala_validate_lostpw');

$plugins->add_hook('newthread_end',                     'captchala_render_newthread');
$plugins->add_hook('datahandler_post_validate_thread',  'captchala_validate_newthread');

$plugins->add_hook('newreply_end',                      'captchala_render_newreply');
$plugins->add_hook('showthread_start',                  'captchala_render_quickreply');
$plugins->add_hook('datahandler_post_validate_post',    'captchala_validate_newreply');

// Settings page language strings.
$plugins->add_hook('admin_config_settings_start',       'captchala_admin_load_lang');

// =========================================================================
// Plugin metadata — required by MyBB's plugin manager.
// =========================================================================

/**
 * @return array<string,string>
 */
function captchala_info(): array
{
    return [
        'name'          => 'CaptchaLa',
        'description'   => 'Privacy-first CAPTCHA + anti-spam for MyBB. Smart CAPTCHA + anti-spam. Protects registration, login, lost password, new thread and new reply forms via the CaptchaLa challenge widget. Get a free App Key at <a href="https://dash.captcha.la/" target="_blank">dash.captcha.la</a>.',
        'website'       => 'https://captcha.la/',
        'author'        => 'CaptchaLa',
        'authorsite'    => 'https://captcha.la/',
        'version'       => CAPTCHALA_VERSION,
        'codename'      => CAPTCHALA_CODENAME,
        'compatibility' => '18*',
    ];
}

/**
 * Detect whether the plugin's settings group has been installed already.
 * MyBB calls this to decide between "Install" and "Uninstall" buttons.
 */
function captchala_is_installed(): bool
{
    global $db;

    $query = $db->simple_select(
        'settinggroups',
        'gid',
        "name = '" . $db->escape_string('captchala') . "'",
        ['limit' => 1]
    );
    return (bool) $db->fetch_field($query, 'gid');
}

// =========================================================================
// Install / uninstall lifecycle.
// =========================================================================

/**
 * Install — create the settings group and its rows. Settings are written via
 * MyBB's settings API (not raw SQL on `mybb_settings`) so that the schema
 * stays compatible with future MyBB releases.
 */
function captchala_install(): void
{
    global $db;

    // Drop any leftovers from a previous failed install.
    captchala_remove_settings();

    $group_gid = $db->insert_query('settinggroups', [
        'name'         => 'captchala',
        'title'        => 'CaptchaLa',
        'description'  => 'Configure your CaptchaLa App Key and App Secret. Get a free key at https://dash.captcha.la/.',
        'disporder'    => 50,
        'isdefault'    => 0,
    ]);

    $settings = [
        [
            'name'         => 'captchala_app_key',
            'title'        => 'App Key',
            'description'  => 'Your CaptchaLa App Key (public). Find it at https://dash.captcha.la/. Required.',
            'optionscode'  => 'text',
            'value'        => '',
            'disporder'    => 1,
        ],
        [
            'name'         => 'captchala_app_secret',
            'title'        => 'App Secret',
            'description'  => 'Your CaptchaLa App Secret. Server-side only. Never expose to the browser.',
            'optionscode'  => 'passwordbox',
            'value'        => '',
            'disporder'    => 2,
        ],
        [
            'name'         => 'captchala_product',
            'title'        => 'Widget mode',
            'description'  => 'Choose how the CAPTCHA appears: bind (action button), popup, float, or embed.',
            'optionscode'  => "select\nbind=Bind to action button\npopup=Popup\nfloat=Floating button\nembed=Embedded inline",
            'value'        => 'bind',
            'disporder'    => 3,
        ],
        [
            'name'         => 'captchala_lang',
            'title'        => 'Widget language',
            'description'  => 'BCP-47 tag (e.g. ja, pt-BR). Use "auto" to match the visitor browser locale.',
            'optionscode'  => 'text',
            'value'        => 'auto',
            'disporder'    => 4,
        ],
        [
            'name'         => 'captchala_protect_register',
            'title'        => 'Protect: registration',
            'description'  => 'Require CaptchaLa on the registration form.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 10,
        ],
        [
            'name'         => 'captchala_protect_login',
            'title'        => 'Protect: login',
            'description'  => 'Require CaptchaLa on the login form.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 11,
        ],
        [
            'name'         => 'captchala_protect_lostpw',
            'title'        => 'Protect: lost password',
            'description'  => 'Require CaptchaLa on the lost password form.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 12,
        ],
        [
            'name'         => 'captchala_protect_newthread',
            'title'        => 'Protect: new thread',
            'description'  => 'Require CaptchaLa when creating a new thread.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 13,
        ],
        [
            'name'         => 'captchala_protect_newreply',
            'title'        => 'Protect: new reply',
            'description'  => 'Require CaptchaLa when posting a new reply.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 14,
        ],
        [
            'name'         => 'captchala_skip_logged_in',
            'title'        => 'Skip for logged-in users',
            'description'  => 'When enabled, signed-in members bypass the CAPTCHA on new thread / new reply / lost password. Login & register flows always run regardless.',
            'optionscode'  => 'yesno',
            'value'        => '1',
            'disporder'    => 20,
        ],
    ];

    foreach ($settings as $row) {
        $row['gid'] = (int) $group_gid;
        $db->insert_query('settings', $row);
    }

    rebuild_settings();
}

/**
 * Activate — re-run rebuild_settings() so the new options are visible
 * immediately in `$mybb->settings`.
 */
function captchala_activate(): void
{
    rebuild_settings();
}

/**
 * Deactivate — no destructive work; settings remain so re-activation keeps
 * the operator's App Key / App Secret. (MyBB convention.)
 */
function captchala_deactivate(): void
{
    // Intentionally empty.
}

/**
 * Uninstall — remove every captchala_* setting and the settings group.
 * Mirrors the settings created in captchala_install() exactly so the
 * database is left in the state it was in before the plugin existed.
 */
function captchala_uninstall(): void
{
    captchala_remove_settings();
    rebuild_settings();
}

/**
 * Internal: drop all captchala_* settings + the settings group + any
 * runtime cache rows. Called by both install() (idempotent guard) and
 * uninstall() (full cleanup).
 */
function captchala_remove_settings(): void
{
    global $db;

    $db->delete_query('settings',      "name LIKE 'captchala\\_%'");
    $db->delete_query('settinggroups', "name = 'captchala'");
    // Datacache namespace (kept clean even though we don't write to it today).
    $db->delete_query('datacache',     "title = 'captchala'");
}

// =========================================================================
// Render hooks.
// =========================================================================

/**
 * Registration form: {$regimage} in member_register.
 */
function captchala_render_register(): void
{
    global $regimage, $mybb;
    if (empty($mybb->settings['captchala_protect_register'])) {
        return;
    }
    $regimage = (string) ($regimage ?? '') . \Captchala\MyBB\Render::widget(\Captchala\Cms\Action::FORUM_REGISTER, 'input[name="regsubmit"]');
}

/**
 * Login form: {$captcha} in member_login.
 */
function captchala_render_login(): void
{
    global $captcha, $mybb;
    if (empty($mybb->settings['captchala_protect_login'])) {
        return;
    }
    $captcha = (string) ($captcha ?? '') . \Captchala\MyBB\Render::widget(\Captchala\Cms\Action::LOGIN);
}

/**
 * Lost password form. MyBB resets $captcha after this hook, so the widget
 * goes into its own template variable next to {$captcha}.
 */
function captchala_render_lostpw(): void
{
    global $mybb, $templates, $captchala_widget;
    if (empty($mybb->settings['captchala_protect_lostpw']) || captchala_should_skip_for_user()) {
        return;
    }
    $captchala_widget = \Captchala\MyBB\Render::widget(\Captchala\Cms\Action::LOST_PASSWORD);
    if ($captchala_widget !== '') {
        captchala_patch_template($templates, 'member_lostpw', '{$captchala_widget}');
    }
}

/**
 * New thread form: {$captcha} in newthread. Bound to the "Post Thread"
 * button (the form also has Preview / Save as Draft).
 */
function captchala_render_newthread(): void
{
    global $captcha, $mybb;
    if (empty($mybb->settings['captchala_protect_newthread']) || captchala_should_skip_for_user()) {
        return;
    }
    $captcha = (string) ($captcha ?? '') . \Captchala\MyBB\Render::widget(\Captchala\Cms\Action::FORUM_POST, 'form[name="input"] input[type="submit"][name="submit"]');
}

/**
 * New reply form: {$captcha} in newreply.
 */
function captchala_render_newreply(): void
{
    global $captcha, $mybb;
    if (empty($mybb->settings['captchala_protect_newreply']) || captchala_should_skip_for_user()) {
        return;
    }
    $captcha = (string) ($captcha ?? '') . \Captchala\MyBB\Render::widget(\Captchala\Cms\Action::FORUM_POST, 'form[name="input"] input[type="submit"][name="submit"]');
}

/**
 * Quick reply box on the thread page. The widget is only built when MyBB
 * actually renders the quick reply template (the template calls
 * $captchala_quickreply->html()), so plain thread views cost nothing.
 */
function captchala_render_quickreply(): void
{
    global $mybb, $templates, $captchala_quickreply;
    if (empty($mybb->settings['captchala_protect_newreply']) || captchala_should_skip_for_user()) {
        return;
    }
    $captchala_quickreply = new \Captchala\MyBB\QuickReply();
    captchala_patch_template($templates, 'showthread_quickreply', '{$captchala_quickreply->html()}');
}

/**
 * Add $placeholder after {$captcha} in a cached template (or before the
 * closing </form> when the theme's template has no {$captcha}).
 */
function captchala_patch_template($templates, string $name, string $placeholder): void
{
    if (!is_object($templates) || !method_exists($templates, 'get')) {
        return;
    }
    // get() loads the raw template into $templates->cache.
    $templates->get($name, 0, 0);
    $tpl = $templates->cache[$name] ?? '';
    if (!is_string($tpl) || $tpl === '' || strpos($tpl, $placeholder) !== false) {
        return;
    }
    if (strpos($tpl, '{$captcha}') !== false) {
        $tpl = str_replace('{$captcha}', '{$captcha}' . $placeholder, $tpl);
    } elseif (stripos($tpl, '</form>') !== false) {
        $tpl = preg_replace('~</form>~i', $placeholder . '</form>', $tpl, 1);
    } else {
        return;
    }
    $templates->cache[$name] = $tpl;
}

// =========================================================================
// Validation hooks. Each one only acts on its own front-end form, and a
// request validates at most one pass token.
// =========================================================================

/**
 * Registration (member.php?action=do_register).
 */
function captchala_validate_register($handler): void
{
    global $mybb;
    if (empty($mybb->settings['captchala_protect_register']) || !captchala_is_post('member.php', 'do_register')) {
        return;
    }
    $err = \Captchala\MyBB\Validate::once(\Captchala\Cms\Action::FORUM_REGISTER);
    if ($err !== null && is_object($handler) && method_exists($handler, 'set_error')) {
        $handler->set_error($err);
    }
}

/**
 * Login (member.php?action=do_login, also the header quick-login box,
 * which then lands on the full login form with the error and the widget).
 */
function captchala_validate_login($handler): void
{
    global $mybb;
    if (empty($mybb->settings['captchala_protect_login']) || !captchala_is_post('member.php', 'do_login')) {
        return;
    }
    $err = \Captchala\MyBB\Validate::once(\Captchala\Cms\Action::LOGIN);
    if ($err !== null && is_object($handler) && method_exists($handler, 'set_error')) {
        $handler->set_error($err);
    }
}

/**
 * Lost password (member.php?action=do_lostpw). MyBB has no error hook for
 * this form, so a failure shows MyBB's error page.
 */
function captchala_validate_lostpw(): void
{
    global $mybb;
    if (empty($mybb->settings['captchala_protect_lostpw']) || captchala_should_skip_for_user()) {
        return;
    }
    $err = \Captchala\MyBB\Validate::once(\Captchala\Cms\Action::LOST_PASSWORD);
    if ($err !== null) {
        error(htmlspecialchars_uni($err));
    }
}

/**
 * New thread (newthread.php?action=do_newthread). Preview never gets here.
 */
function captchala_validate_newthread($handler): void
{
    global $mybb;
    if (empty($mybb->settings['captchala_protect_newthread']) || captchala_should_skip_for_user()
        || !captchala_is_post('newthread.php', 'do_newthread') || $mybb->get_input('savedraft')) {
        return;
    }
    $err = \Captchala\MyBB\Validate::once(\Captchala\Cms\Action::FORUM_POST);
    if ($err !== null && is_object($handler) && method_exists($handler, 'set_error')) {
        $handler->set_error($err);
    }
}

/**
 * New reply and quick reply (newreply.php?action=do_newreply).
 */
function captchala_validate_newreply($handler): void
{
    global $mybb;
    if (empty($mybb->settings['captchala_protect_newreply']) || captchala_should_skip_for_user()
        || !captchala_is_post('newreply.php', 'do_newreply') || $mybb->get_input('savedraft')) {
        return;
    }
    $err = \Captchala\MyBB\Validate::once(\Captchala\Cms\Action::FORUM_POST);
    if ($err !== null && is_object($handler) && method_exists($handler, 'set_error')) {
        $handler->set_error($err);
    }
}

/**
 * True for a front-end POST to $script with input action $action.
 */
function captchala_is_post(string $script, string $action): bool
{
    global $mybb;
    if (defined('IN_ADMINCP') || !defined('THIS_SCRIPT') || THIS_SCRIPT !== $script) {
        return false;
    }
    return ($mybb->request_method ?? '') === 'post' && $mybb->get_input('action') === $action;
}

/**
 * Signed-in members skip the challenge on posting / lost password when the
 * "Skip for logged-in users" setting is on.
 */
function captchala_should_skip_for_user(): bool
{
    global $mybb;
    if (empty($mybb->settings['captchala_skip_logged_in'])) {
        return false;
    }
    return !empty($mybb->user['uid']);
}

/**
 * Loads the admin-facing language file when the ACP renders our settings.
 */
function captchala_admin_load_lang(): void
{
    global $lang;
    if (isset($lang) && method_exists($lang, 'load')) {
        $lang->load('captchala', false, true);
    }
}
