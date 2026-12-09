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
 * Tool (admin only): one named student's grades, authorised per course by Moodle.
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
 * Admin lookup of another person's grades. The model supplies a name; PHP resolves it and Moodle's grade report
 * decides, course by course, whether the asker may view that student (moodle/grade:viewall, groups, active user).
 */
class student_grades implements tool {

    /** @var int Courses covered when none is named. */
    private const MAXCOURSES = 8;

    #[\Override]
    public function name(): string {
        return 'student_grades';
    }

    #[\Override]
    public function description(): string {
        return 'Grades and feedback of one named student (name, username or student id) in one course, or all their courses.';
    }

    #[\Override]
    public function roles(): array {
        return [access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return [
            'student' => ['type' => PARAM_TEXT, 'required' => true, 'maxlen' => 80, 'desc' => 'student name, username or student id'],
            'course' => ['type' => PARAM_TEXT, 'maxlen' => 100, 'desc' => 'course name; omit for all'],
        ];
    }

    #[\Override]
    public function keywords(): array {
        return [];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER, $CFG;
        require_once($CFG->dirroot . '/lib/enrollib.php');

        // Defence in depth: the registry already filters by role.
        if (!$access->is_admin() || $access->userid() !== (int) $USER->id) {
            throw new denied_exception('admin only');
        }

        $person = lookup::person((string) $args['student']);
        if ($person['user'] === null) {
            return $person['candidates']
                ? ['ambiguous_student' => true, 'matches' => $person['candidates']]
                : ['error' => 'student_not_found'];
        }
        $student = $person['user'];

        $name = trim((string) ($args['course'] ?? ''));
        if ($name !== '') {
            $match = lookup::course($name);
            if ($match['course'] === null) {
                return $match['candidates']
                    ? ['ambiguous_course' => true, 'matches' => $match['candidates']]
                    : ['error' => 'course_not_found'];
            }
            $courses = [$match['course']];
            $strict = true;
        } else {
            $courses = array_slice(enrol_get_users_courses($student->id, true, 'id, fullname, shortname, showgrades', 'fullname ASC'),
                0, self::MAXCOURSES, true);
            $strict = false;
        }

        $out = [];
        $skipped = 0;
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            if (!is_enrolled($context, $student, '', false)) {
                if ($strict) {
                    return ['student' => fullname($student), 'error' => 'student_not_enrolled_in_that_course'];
                }
                continue;
            }
            try {
                $out[] = gradedata::fetch($course, (int) $student->id);
            } catch (denied_exception $e) {
                if ($strict) {
                    throw $e;
                }
                $skipped++;
            }
        }
        $result = ['student' => fullname($student), 'courses' => $out];
        if ($skipped) {
            $result['courses_not_viewable'] = $skipped;
        }
        return $result;
    }
}
