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
 * Tool (admin only): one named student's KRECK record including fees.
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
use local_kreck\chat\lookup;
use local_kreck\chat\tool;

defined('MOODLE_INTERNAL') || die();

/**
 * Admin view of a named student's KRECK record. The same rule as the KRECK summary page and web service applies:
 * only site admins or holders of local/kreck:viewinstitution may read another learner's record.
 */
class student_summary implements tool {

    #[\Override]
    public function name(): string {
        return 'student_summary';
    }

    #[\Override]
    public function description(): string {
        return 'One named student\'s class, attendance, streak, struggle topics and fee balance.';
    }

    #[\Override]
    public function roles(): array {
        return [access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return [
            'student' => ['type' => PARAM_TEXT, 'required' => true, 'maxlen' => 80, 'desc' => 'student name, username or student id'],
            'days' => ['type' => PARAM_INT, 'min' => 7, 'max' => 180, 'default' => 30, 'desc' => 'attendance window in days'],
        ];
    }

    #[\Override]
    public function keywords(): array {
        return [];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER;

        $system = \context_system::instance();
        if (!$access->is_admin() || $access->userid() !== (int) $USER->id
                || !(is_siteadmin() || has_capability('local/kreck:viewinstitution', $system))) {
            throw new denied_exception('institution access required');
        }

        $person = lookup::person((string) $args['student']);
        if ($person['user'] === null) {
            return $person['candidates']
                ? ['ambiguous_student' => true, 'matches' => $person['candidates']]
                : ['error' => 'student_not_found'];
        }
        $student = $person['user'];
        $days = (int) ($args['days'] ?? 30);
        $summary = api::get_learner_summary((int) $student->id, $days);

        return [
            'student' => fullname($student),
            'profile' => kreckdata::profile($summary, true),
            'attendance' => kreckdata::attendance((int) $student->id, $days),
            'streak' => kreckdata::streak($summary),
            'struggle_topics' => kreckdata::struggle($summary),
            'fees' => kreckdata::fees($summary),
        ];
    }
}
