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
 * External function: send one message to the AI Assistant.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_kreck\chat\orchestrator;

defined('MOODLE_INTERNAL') || die();

/**
 * Session-only (no web service token) entry point for the chat drawer.
 */
class chat_send extends external_api {

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'message' => new external_value(PARAM_RAW, 'The user\'s message'),
        ]);
    }

    /**
     * Send a message.
     *
     * @param string $message
     * @return array
     */
    public static function execute(string $message): array {
        global $USER;

        ['message' => $message] = self::validate_parameters(self::execute_parameters(), ['message' => $message]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('local/kreck:usechat', $context);

        $result = (new orchestrator())->send($USER, $message);

        return [
            'success' => $result['success'],
            'reply' => $result['reply'],
            'error' => $result['error'],
            'errormessage' => $result['error'] === '' ? '' : get_string('chaterr_' . $result['error'], 'local_kreck'),
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether an answer was produced'),
            'reply' => new external_value(PARAM_RAW, 'The assistant\'s plain-text answer'),
            'error' => new external_value(PARAM_ALPHANUMEXT, 'Error code, empty on success'),
            'errormessage' => new external_value(PARAM_TEXT, 'Localised message for the error code'),
        ]);
    }
}
