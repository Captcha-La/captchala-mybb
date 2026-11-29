<?php
/**
 * CaptchaLa — MyBB plugin SDK bootstrap / autoloader.
 *
 * Loads the `captchala/captchala-php` Composer package at runtime. The
 * production ZIP shipped to the MyBB Mods directory bundles `vendor/` so
 * PSR-4 autoload is wired up by composer's autoload.php. In the dev tree
 * (the monorepo at `/plugins/mybb/`) we fall back to the SDK source under
 * `<repo>/sdk/php/src/` so contributors don't need to run composer install
 * to test the plugin.
 *
 * This file is included at the top of `inc/plugins/captchala.php` exactly
 * once per request. All subsequent SDK access goes through `Client.php`.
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

(static function (): void {
    // Already loaded by another caller (rare — defensive).
    if (class_exists('\\Captchala\\Client') && class_exists('\\Captchala\\Cms\\Widget')) {
        return;
    }

    $base = __DIR__;

    // 1) Production layout: vendor/ shipped inside the plugin directory.
    $vendorAutoload = $base . '/vendor/autoload.php';
    if (is_file($vendorAutoload)) {
        require_once $vendorAutoload;
        // Always also pull in our local helpers (autoloaded below) and return.
        captchala_mybb_register_local_autoload();
        return;
    }

    // 2) Dev layout: monorepo SDK source at <repo>/sdk/php/src/.
    //    plugins/mybb/inc/plugins/captchala/  →  ../../../../sdk/php/src
    $devSdkSrc = realpath($base . '/../../../../sdk/php/src');
    if ($devSdkSrc !== false && is_dir($devSdkSrc)) {
        spl_autoload_register(static function (string $class) use ($devSdkSrc): void {
            $prefix = 'Captchala\\';
            if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
            $file = $devSdkSrc . DIRECTORY_SEPARATOR . $relative . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
        captchala_mybb_register_local_autoload();
        return;
    }

    // 3) Last resort — register the local autoloader anyway so the plugin's
    //    activation does not crash. Hooks will degrade gracefully when
    //    Client::isConfigured() returns false because the SDK class is missing.
    captchala_mybb_register_local_autoload();
})();

/**
 * Registers an autoloader for the plugin's own helper classes
 * (Captchala\MyBB\Client, Captchala\MyBB\Render, Captchala\MyBB\Validate).
 * Kept as a global function so we can invoke it from the bootstrap closure.
 */
function captchala_mybb_register_local_autoload(): void
{
    static $registered = false;
    if ($registered) {
        return;
    }
    $registered = true;

    $localBase = __DIR__;
    spl_autoload_register(static function (string $class) use ($localBase): void {
        $prefix = 'Captchala\\MyBB\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $relative = substr($class, strlen($prefix));
        $relative = str_replace('\\', DIRECTORY_SEPARATOR, $relative);
        $file = $localBase . DIRECTORY_SEPARATOR . $relative . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}
