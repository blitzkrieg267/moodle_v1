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
 * A lookup the AI Assistant may request. Implementations do all authorisation themselves.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * A chat tool.
 *
 * Contract every implementation must keep:
 *  - read data only for the asking user ($access->userid()) unless the role is explicitly allowed to look
 *    others up, and in that case authorise with Moodle capabilities before reading;
 *  - never take a user id from $args as authority;
 *  - throw denied_exception rather than returning data the asker may not see;
 *  - return small plain-text arrays (no HTML, no secrets, no unnecessary personal fields).
 */
interface tool {

    /**
     * Short unique name, [a-z_]+.
     *
     * @return string
     */
    public function name(): string;

    /**
     * One line for the planner prompt: what this tool returns.
     *
     * @return string
     */
    public function description(): string;

    /**
     * Chat roles (access::STUDENT, access::ADMIN) allowed to use this tool.
     *
     * @return string[]
     */
    public function roles(): array;

    /**
     * Argument schema. Each key maps to an array with:
     *  type (PARAM_INT|PARAM_TEXT|PARAM_BOOL), required (bool), default, min, max, maxlen, enum (list), desc.
     *
     * @return array
     */
    public function args(): array;

    /**
     * Lower-case phrases that make the keyword router pick this tool when the planner is unavailable.
     *
     * @return string[]
     */
    public function keywords(): array;

    /**
     * Run the lookup.
     *
     * @param access $access The resolved asker.
     * @param array $args Arguments already validated against args().
     * @return array Plain data for the prompt.
     * @throws denied_exception When the asker may not see the data.
     */
    public function run(access $access, array $args): array;
}
