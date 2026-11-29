<?php
/**
 * CaptchaLa — MyBB plugin quick reply widget.
 *
 * The thread page's quick reply template calls html() through the
 * {$captchala_quickreply->html()} placeholder, so the server token is only
 * issued when MyBB actually shows the quick reply box.
 *
 * MyBB posts quick replies over AJAX from the submit button's click
 * handler. With the widget bound to that button the reply is posted as a
 * normal form submit once the challenge passes, so the AJAX handler is
 * removed.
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

final class QuickReply
{
    private ?string $html = null;

    public function html(): string
    {
        if ($this->html === null) {
            $widget = Render::widget(\Captchala\Cms\Action::FORUM_POST, '#quick_reply_submit');
            $this->html = $widget === ''
                ? ''
                : $widget . '<script>if(window.jQuery){jQuery(function($){setTimeout(function(){$("#quick_reply_submit").off("click");},0);});}</script>';
        }
        return $this->html;
    }
}
