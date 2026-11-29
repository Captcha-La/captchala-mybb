<?php
/**
 * CaptchaLa — MyBB plugin frontend language strings.
 *
 * These mirror the standardized error messages produced by
 * `Captchala\Cms\Errors::standardize()`. MyBB's $lang object loads this file
 * on demand; templates and hook code can reference $lang->captchala_* for
 * translated copy without depending on the SDK class autoload graph.
 *
 * The strings are kept in sync with sdk/php/src/Cms/Errors.php — when the
 * SDK adds a new error code, mirror it here so theme authors can override
 * the rendering without poking at the SDK source.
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

$l['captchala_label']                    = 'Security check';
$l['captchala_loading']                  = 'Loading security check…';

// Generic / fallback.
$l['captchala_error_generic']            = 'CAPTCHA verification did not pass. Please try again.';

// Token lifecycle errors.
$l['captchala_error_invalid_token']      = 'CAPTCHA verification did not pass. Please try again.';
$l['captchala_error_empty_token']        = 'CAPTCHA verification did not pass. Please try again.';
$l['captchala_error_token_consumed']     = 'CAPTCHA token already used. Please refresh and try again.';
$l['captchala_error_token_expired']      = 'CAPTCHA token expired. Please refresh and try again.';
$l['captchala_error_token_action_mismatch'] = 'CAPTCHA was solved for a different action. Please refresh.';
$l['captchala_error_token_ip_mismatch']  = 'CAPTCHA was solved from a different network. Please refresh.';
$l['captchala_error_token_uid_mismatch'] = 'CAPTCHA was not solved by the expected user.';

// Service / configuration errors.
$l['captchala_error_request_failed']     = 'CAPTCHA service is temporarily unavailable. Please try again shortly.';
$l['captchala_error_rate_limit_exceeded'] = 'Too many CAPTCHA attempts. Please wait a moment.';
$l['captchala_error_invalid_action']     = 'CAPTCHA verification did not pass. Please try again.';
$l['captchala_error_invalid_app_key']    = 'CAPTCHA configuration error — please contact the site owner.';
$l['captchala_error_invalid_app_secret'] = 'CAPTCHA configuration error — please contact the site owner.';
$l['captchala_error_app_disabled']       = 'CAPTCHA is currently disabled for this site.';
$l['captchala_error_unknown_error']      = 'CAPTCHA verification did not pass. Please try again.';
