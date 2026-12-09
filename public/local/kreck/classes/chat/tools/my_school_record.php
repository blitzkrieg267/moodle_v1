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
 * Tool: the asker's own KRECK school record: attendance, streak, struggle topics.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\api;
use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\kreckdata;
use local_kreck\chat\tool;

defined('MOODLE_INTERNAL') || die();

/**
 * Own attendance, learning streak and weak topics from the SMS-synced KRECK tables. Reads only the asker's id.
 */
class my_school_record implements tool {

    #[\Override]
    public function name(): string {
        return 'my_school_record';
    }

    #[\Override]
    public function description(): string {
        return 'The user\'s own class, attendance (present/late/absent), learning streak and the topics they find hardest.';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT];
    }

    #[\Override]
    public function args(): array {
        return ['days' => ['type' => PARAM_INT, 'min' => 7, 'max' => 180, 'default' => 30, 'desc' => 'attendance window in days']];
    }

    #[\Override]
    public function keywords(): array {
        return ['attendance', 'absent', 'absences', 'late', 'streak', 'struggling', 'weak topics', 'hardest topics', 'my class'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER;

        if ($access->userid() !== (int) $USER->id) {
            throw new denied_exception('not the current user');
        }
        $days = (int) ($args['days'] ?? 30);
        $summary = api::get_learner_summary($access->userid(), $days);

        return [
            'profile' => kreckdata::profile($summary, false),
            'attendance' => kreckdata::attendance($access->userid(), $days),
            'streak' => kreckdata::streak($summary),
            'struggle_topics' => kreckdata::struggle($summary),
        ];
    }
}
