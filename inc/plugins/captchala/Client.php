<?php
/**
 * CaptchaLa — MyBB plugin SDK wrapper.
 *
 * Single point of contact between the plugin's hook functions and
 * `Captchala\Client` (the official SDK). Reads the App Key / App Secret out of `$mybb->settings`,
 * exposes `isConfigured()` for hooks to short-circuit when the operator has
 * not yet entered their credentials, and caches per-request server tokens
 * keyed by action so we don't issue two `sct_` tokens for the same form on
 * a single page render.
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

final class Client
{
    private static ?self $singleton = null;

    private string $appKey = '';
    private string $appSecret = '';

    /** @var array<string,string> action => sct_ server token */
    private array $serverTokenCache = [];

    /** @var \Captchala\Client|null */
    private $sdk = null;

    public static function instance(): self
    {
        if (self::$singleton === null) {
            self::$singleton = new self();
        }
        return self::$singleton;
    }

    private function __construct()
    {
        global $mybb;
        $this->appKey    = isset($mybb->settings['captchala_app_key'])    ? trim((string) $mybb->settings['captchala_app_key'])    : '';
        $this->appSecret = isset($mybb->settings['captchala_app_secret']) ? trim((string) $mybb->settings['captchala_app_secret']) : '';
    }

    public function isConfigured(): bool
    {
        if ($this->appKey === '' || $this->appSecret === '') {
            return false;
        }
        return class_exists('\\Captchala\\Client');
    }

    public function appKey(): string
    {
        return $this->appKey;
    }

    /**
     * Lazily build the underlying SDK Client. Returns null when the plugin
     * is not yet configured or the SDK could not be autoloaded.
     */
    public function sdk(): ?\Captchala\Client
    {
        if (!$this->isConfigured()) {
            return null;
        }
        if ($this->sdk === null) {
            $this->sdk = new \Captchala\Client($this->appKey, $this->appSecret);
        }
        return $this->sdk;
    }

    /**
     * Issue (or re-use) a server_token for the given action. Signed-in
     * members' tokens are bound to their uid.
     *
     * Returns null on failure (network down, bad key, disabled app, etc.)
     * so the render layer can fall back to MyBB's built-in CAPTCHA without
     * blowing up the page.
     */
    public function serverToken(string $action): ?string
    {
        if (isset($this->serverTokenCache[$action])) {
            return $this->serverTokenCache[$action];
        }
        $sdk = $this->sdk();
        if ($sdk === null) {
            return null;
        }

        $uid = $this->bindUid();

        try {
            $result = $sdk->issueServerToken($action, null, 900, null, $uid);
        } catch (\Throwable $e) {
            return null;
        }

        if (!$result->isOk() || $result->getToken() === null || $result->getToken() === '') {
            return null;
        }

        $this->serverTokenCache[$action] = (string) $result->getToken();
        return $this->serverTokenCache[$action];
    }

    /**
     * Validate the pt_ token submitted in $_POST['captchala_token'].
     * Returns the standardized error message when invalid, null on success.
     */
    public function validate(string $token): ?string
    {
        $sdk = $this->sdk();
        if ($sdk === null) {
            // Plugin not configured — treat as "skip" rather than reject.
            return null;
        }

        try {
            $result = $sdk->validate($token, false, null);
        } catch (\Throwable $e) {
            return \Captchala\Cms\Errors::standardize('request_failed');
        }

        if ($result->isValid()) {
            return null;
        }
        return \Captchala\Cms\Errors::standardize($result->getError());
    }

    /**
     * Bind the server_token to the current uid when one is available.
     * Login / register flows have no uid yet — we pass null in those cases.
     */
    private function bindUid(): ?string
    {
        global $mybb;
        $uid = (int) ($mybb->user['uid'] ?? 0);
        return $uid > 0 ? (string) $uid : null;
    }
}
