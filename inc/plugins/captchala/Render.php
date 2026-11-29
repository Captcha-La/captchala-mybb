<?php
/**
 * CaptchaLa — MyBB plugin widget renderer.
 *
 * Produces the widget markup from Captchala\Cms\Widget (widget <div>, the
 * hidden captchala_token input that carries the pass token back to PHP, the
 * loader script and the bootstrap that mounts the widget).
 * Returns a string for the hook to inject into MyBB's captcha template
 * variable (e.g. $regcaptcha, $login_captcha, $newthread_captcha).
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

final class Render
{
    /**
     * Render the CaptchaLa widget for a given action.
     *
     * Returns an empty string when:
     *  - the plugin is not yet configured, or
     *  - server_token issuance failed (network down / bad key) — caller is
     *    expected to fall back to its prior captcha template.
     */
    public static function widget(string $action, string $bindTo = ''): string
    {
        global $mybb;

        $client = Client::instance();
        if (!$client->isConfigured()) {
            return '';
        }

        $serverToken = $client->serverToken($action);
        if ($serverToken === null) {
            return '';
        }

        $opts = [];
        // Forms with more than one submit button (Preview, Save as Draft):
        // bind the challenge to the main one.
        if ($bindTo !== '') {
            $opts['bind_to'] = $bindTo;
        }
        $product = isset($mybb->settings['captchala_product']) ? trim((string) $mybb->settings['captchala_product']) : '';
        if ($product !== '') {
            $opts['product'] = $product;
        }
        $lang = isset($mybb->settings['captchala_lang']) ? trim((string) $mybb->settings['captchala_lang']) : '';
        if ($lang !== '' && $lang !== 'auto') {
            $opts['lang'] = $lang;
        }

        try {
            $html = \Captchala\Cms\Widget::renderHtml(
                $client->appKey(),
                $serverToken,
                $action,
                $opts
            );
        } catch (\Throwable $e) {
            return '';
        }

        // Wrap in a div so MyBB's surrounding form layout has a stable hook
        // for theme overrides without disturbing the SDK's data-* attributes.
        return '<div class="captchala-widget" style="max-width: 332px;" data-captchala-action="' . htmlspecialchars($action, ENT_QUOTES | ENT_HTML5, 'UTF-8') . '">' . $html . '</div>';
    }
}
