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
 * Event: the AI Assistant answered a message (metadata only, never the content).
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\event;

defined('MOODLE_INTERNAL') || die();

/**
 * Audit trail for the AI Assistant. Records who asked, in which chat role, which lookups ran and
 * whether the answer succeeded. The question and answer text are deliberately not recorded here.
 */
class chat_answered extends \core\event\base {

    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    #[\Override]
    public static function get_name() {
        return get_string('eventchatanswered', 'local_kreck');
    }

    #[\Override]
    public function get_description() {
        $tools = $this->other['tools'] ?? [];
        return "The user with id '{$this->userid}' used the KRECK AI Assistant as '{$this->other['role']}'"
            . ($tools ? " (lookups: " . implode(', ', $tools) . ")" : '') . '.';
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['role'])) {
            throw new \coding_exception('The \'role\' value must be set in other.');
        }
    }

    #[\Override]
    public static function get_other_mapping() {
        return false;
    }
}
