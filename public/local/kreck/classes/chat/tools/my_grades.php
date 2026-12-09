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
 * Tool: the asker's own grades and teacher feedback.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\gradedata;
use local_kreck\chat\lookup;
use local_kreck\chat\tool;

defined('MOODLE_INTERNAL') || die();

/**
 * Own grades. Delegates every access decision to Moodle's user grade report (see gradedata).
 */
class my_grades implements tool {

    /** @var int Courses covered when none is named. */
    private const MAXCOURSES = 8;

    #[\Override]
    public function name(): string {
        return 'my_grades';
    }

    #[\Override]
    public function description(): string {
        return 'The user\'s own grades, totals and teacher feedback for one course, or all their courses if none is named.';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return ['course' => ['type' => PARAM_TEXT, 'maxlen' => 100, 'desc' => 'course name; omit for all courses']];
    }

    #[\Override]
    public function keywords(): array {
        return ['my grade', 'my marks', 'my mark', 'my results', 'my score', 'how am i doing', 'my feedback', 'my report'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER, $CFG;
        require_once($CFG->dirroot . '/lib/enrollib.php');

        if ($access->userid() !== (int) $USER->id) {
            throw new denied_exception('not the current user');
        }

        $name = trim((string) ($args['course'] ?? ''));
        if ($name !== '') {
            $match = lookup::course($name);
            if ($match['course'] === null) {
                return $match['candidates']
                    ? ['ambiguous_course' => true, 'matches' => $match['candidates']]
                    : ['error' => 'course_not_found'];
            }
            return ['courses' => [gradedata::fetch($match['course'], (int) $USER->id)]];
        }

        $out = [];
        $skipped = 0;
        $courses = enrol_get_my_courses('id, fullname, shortname, showgrades', 'fullname ASC', self::MAXCOURSES);
        foreach ($courses as $course) {
            try {
                $out[] = gradedata::fetch($course, (int) $USER->id);
            } catch (denied_exception $e) {
                $skipped++; // Course does not show grades to students, or access refused.
            }
        }
        $result = ['courses' => $out];
        if ($skipped) {
            $result['courses_without_visible_grades'] = $skipped;
        }
        return $result;
    }
}
