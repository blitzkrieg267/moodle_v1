<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Decides who gets the AI Assistant launcher and renders it (footer hook).
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use core\hook\output\before_footer_html_generation;

defined('MOODLE_INTERNAL') || die();

/**
 * The launcher and drawer are only added to pages where the assistant can actually answer this user:
 * enabled on the site, a served role (student/admin), an AI provider offering text generation, and a
 * normal interactive page. Everything is re-checked on the server for every message regardless.
 */
final class ui {

    /** @var string[] Page layouts that never get the assistant. */
    private const SKIPLAYOUTS = ['login', 'maintenance', 'embedded', 'popup', 'print', 'redirect', 'secure', 'frametop'];

    /**
     * Footer hook callback.
     *
     * @param before_footer_html_generation $hook
     */
    public static function before_footer(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (!self::should_show()) {
            return;
        }

        $access = access::for_user($USER);
        $strings = [];
        foreach (['title', 'open', 'close', 'newchat', 'placeholder', 'send', 'thinking', 'welcome', 'welcomeadmin',
                'you', 'assistant', 'error', 'aidisclaimer', 'neterror'] as $key) {
            $strings[$key] = get_string('chatui_' . $key, 'local_kreck');
        }

        $context = [
            'title' => $strings['title'],
            'open' => $strings['open'],
            'close' => $strings['close'],
            'newchat' => $strings['newchat'],
            'placeholder' => $strings['placeholder'],
            'send' => $strings['send'],
            'disclaimer' => $strings['aidisclaimer'],
            'maxlength' => orchestrator::MAXMESSAGE,
        ];
        $hook->add_html(self::renderer()->render_from_template('local_kreck/chat_drawer', $context));

        $PAGE->requires->js_call_amd('local_kreck/chat', 'init', [[
            'userid' => (int) $USER->id,
            'role' => $access->role(),
            'policyaccepted' => \core_ai\manager::get_user_policy_status((int) $USER->id),
            'maxlength' => orchestrator::MAXMESSAGE,
            'strings' => $strings,
        ]]);
    }

    /**
     * Should this request get the assistant?
     *
     * @return bool
     */
    public static function should_show(): bool {
        if ((defined('CLI_SCRIPT') && CLI_SCRIPT) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT)) {
            return false;
        }
        return self::is_eligible();
    }

    /**
     * Everything about the current user and page except the CLI/AJAX check.
     *
     * @return bool
     */
    public static function is_eligible(): bool {
        global $PAGE, $USER;

        if (empty(get_config('local_kreck', 'chatenabled')) || !isloggedin() || isguestuser()) {
            return false;
        }
        if (in_array($PAGE->pagelayout, self::SKIPLAYOUTS, true)) {
            return false;
        }
        if (!has_capability('local/kreck:usechat', \context_system::instance())) {
            return false;
        }
        if (!access::for_user($USER)->is_served()) {
            return false;
        }
        return (new ai_gateway())->provider_available();
    }

    /**
     * Output renderer.
     *
     * @return \core_renderer
     */
    private static function renderer(): \renderer_base {
        global $OUTPUT;
        return $OUTPUT;
    }
}
