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
 * Plain-language readiness checks for the AI Assistant, shown on the settings page so an administrator can see why
 * the chat button is or is not appearing.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Readiness checks.
 */
final class status {

    /**
     * Run the checks.
     *
     * @return array[] Each: ['ok' => bool, 'label' => string, 'hint' => string].
     */
    public static function checks(): array {
        global $DB, $USER;

        $checks = [];
        $add = function (bool $ok, string $key) use (&$checks) {
            $checks[] = [
                'ok' => $ok,
                'label' => get_string('chatstatus_' . $key, 'local_kreck'),
                'hint' => $ok ? '' : get_string('chatstatus_' . $key . '_fix', 'local_kreck'),
            ];
        };

        $add(!empty(get_config('local_kreck', 'chatenabled')), 'enabled');

        try {
            $provider = (new ai_gateway())->provider_available();
        } catch (\Throwable $e) {
            $provider = false;
        }
        $add($provider, 'provider');

        $hookok = false;
        try {
            foreach (\core\di::get(\core\hook\manager::class)
                    ->get_callbacks_for_hook(\core\hook\output\before_footer_html_generation::class) as $callback) {
                if (($callback['component'] ?? '') === 'local_kreck') {
                    $hookok = true;
                    break;
                }
            }
        } catch (\Throwable $e) {
            $hookok = false;
        }
        $add($hookok, 'hook');

        // Is the capability still granted to ordinary users (students hold no system-level role)?
        $userroleid = $DB->get_field('role', 'id', ['archetype' => 'user'], IGNORE_MULTIPLE);
        $allowed = $userroleid && $DB->record_exists('role_capabilities', [
            'roleid' => $userroleid,
            'contextid' => \context_system::instance()->id,
            'capability' => 'local/kreck:usechat',
            'permission' => CAP_ALLOW,
        ]);
        $add((bool) $allowed, 'capability');

        $role = access::for_user($USER)->role();
        $checks[] = [
            'ok' => true,
            'label' => get_string('chatstatus_yourrole', 'local_kreck', $role),
            'hint' => '',
        ];

        return $checks;
    }

    /**
     * The checks as an HTML list.
     *
     * @return string
     */
    public static function html(): string {
        $items = '';
        foreach (self::checks() as $check) {
            $mark = $check['ok'] ? '&#10004;' : '&#10008;';
            $class = $check['ok'] ? 'text-success' : 'text-danger';
            $items .= \html_writer::tag('li',
                \html_writer::span($mark . ' ', $class) . s($check['label'])
                . ($check['hint'] !== '' ? \html_writer::div(s($check['hint']), 'text-muted small ms-4') : ''),
                ['class' => 'mb-1']);
        }
        return \html_writer::tag('p', get_string('chatstatus_intro', 'local_kreck'))
            . \html_writer::tag('ul', $items, ['class' => 'list-unstyled']);
    }
}
