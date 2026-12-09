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
 * Tool: the courses the asking user is enrolled in.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\tool;

defined('MOODLE_INTERNAL') || die();

/**
 * Lists the asker's own course enrolments. Uses Moodle's user-bound enrolment API, which already
 * drops hidden courses and inactive enrolments for the current user.
 */
class my_courses implements tool {

    /** @var int Maximum courses returned. */
    private const LIMIT = 30;

    #[\Override]
    public function name(): string {
        return 'my_courses';
    }

    #[\Override]
    public function description(): string {
        return 'The courses the user is enrolled in (name and short name).';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return [];
    }

    #[\Override]
    public function keywords(): array {
        return ['my courses', 'my classes', 'my subjects', 'enrolled', 'what courses', 'which courses', 'my modules'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER, $CFG;
        require_once($CFG->dirroot . '/lib/enrollib.php');

        // enrol_get_my_courses() is bound to $USER; refuse anything else.
        if ($access->userid() !== (int) $USER->id) {
            throw new denied_exception('not the current user');
        }

        $courses = enrol_get_my_courses('id, fullname, shortname', 'fullname ASC', self::LIMIT + 1);
        $rows = [];
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $rows[] = [
                'name' => format_string($course->fullname, true, ['context' => $context]),
                'shortname' => format_string($course->shortname, true, ['context' => $context]),
            ];
        }
        $more = count($rows) > self::LIMIT;
        return ['courses' => array_slice($rows, 0, self::LIMIT), 'more_not_shown' => $more];
    }
}
