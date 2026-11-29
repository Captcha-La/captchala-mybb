<?php
/**
 * CaptchaLa — MyBB plugin form validation helper.
 *
 * Pulls `captchala_token` out of `$mybb->input` (MyBB's normalized request
 * bag, populated from $_POST/$_GET), runs `Client::validate()` against it,
 * and returns either null (passed) or a localized error message ready for
 * MyBB's error stack ($post_errors, $errors, UserDataHandler::set_error()).
 *
 * Every protected form runs this check. Operators who want to disable a
 * single form toggle the matching `captchala_protect_*` setting, which
 * short-circuits both the render hook and the validation hook upstream of
 * this class.
 *
 * @package   CaptchaLa for MyBB
 * @author    CaptchaLa <supply@captcha.la>
 * @copyright (c) 2026 CaptchaLa
 * @license   LGPL-3.0-or-later
 * @link      https://captcha.la/
 */

declare(strict_types=1);

namespace Captchala\MyBB;

if (!defined('IN_MYBB')) {
    die('Direct initialization of this file is not allowed.');
}

final class Validate
{
    /** @var array{0:?string}|null result of the request's single validation */
    private static ?array $done = null;

    /**
     * Validate the request's pass token at most once (a pass token is
     * single-use; a second check in the same request would fail).
     *
     * @return string|null  Error string, or null on pass.
     */
    public static function once(string $action): ?string
    {
        if (self::$done === null) {
            self::$done = [self::run($action)];
        }
        return self::$done[0];
    }

    /**
     * Validate the submitted pt_ token for the given action.
     *
     * @return string|null  Localized error string, or null on pass.
     */
    public static function run(string $action): ?string
    {
        global $mybb;

        $client = Client::instance();
        if (!$client->isConfigured()) {
            // Plugin not configured — let MyBB's built-in CAPTCHA carry the
            // load. We do *not* want to lock operators out of their own forum
            // before they've had a chance to enter their App Key.
            return null;
        }

        $token = self::extractToken();
        if ($token === '') {
            return 'Please complete the CAPTCHA verification.';
        }

        return $client->validate($token);
    }

    /**
     * Pull `captchala_token` out of MyBB's input bag, falling back to $_POST
     * directly if the plugin is invoked before MyBB normalizes the request.
     */
    private static function extractToken(): string
    {
        global $mybb;

        if (isset($mybb->input['captchala_token']) && is_string($mybb->input['captchala_token'])) {
            return trim($mybb->input['captchala_token']);
        }
        if (isset($_POST['captchala_token']) && is_string($_POST['captchala_token'])) {
            return trim($_POST['captchala_token']);
        }
        return '';
    }
}
