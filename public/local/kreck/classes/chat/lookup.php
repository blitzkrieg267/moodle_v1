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
 * Resolves a name typed by the user or model to a course or a person, always through visibility-filtered APIs.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Name resolution. The model supplies text only, never an id. PHP turns the text into a record
 * using APIs that already apply the asking user's visibility, and reports ambiguity instead of guessing.
 */
final class lookup {

    /**
     * Find one course the asker is allowed to know about (catalogue visibility for $USER).
     *
     * @param string $text Name, short name or id number.
     * @return array ['course' => \stdClass|null, 'candidates' => string[]] Candidates are filled when ambiguous.
     */
    public static function course(string $text): array {
        global $DB;

        $text = trim($text);
        if ($text === '') {
            return ['course' => null, 'candidates' => []];
        }
        $found = \core_course_category::search_courses(['search' => $text], ['limit' => 8, 'sort' => ['fullname' => 1]]);
        if (!$found) {
            return ['course' => null, 'candidates' => []];
        }

        $lower = \core_text::strtolower($text);
        $exact = [];
        foreach ($found as $course) {
            foreach ([$course->fullname, $course->shortname, $course->idnumber] as $label) {
                if ($label !== '' && $label !== null && \core_text::strtolower($label) === $lower) {
                    $exact[] = $course;
                    break;
                }
            }
        }
        $pick = null;
        if (count($exact) === 1) {
            $pick = reset($exact);
        } else if (count($found) === 1) {
            $pick = reset($found);
        }
        if ($pick === null) {
            $names = array_map(fn($c) => util::course_name($c), array_values($found));
            return ['course' => null, 'candidates' => $names];
        }
        return ['course' => $DB->get_record('course', ['id' => $pick->id], '*', MUST_EXIST), 'candidates' => []];
    }

    /**
     * Find one active user by name, username, id number or KRECK student id. For admin tools only:
     * callers must have already established that the asker is an admin and still authorise per course.
     *
     * @param string $text
     * @return array ['user' => \stdClass|null, 'candidates' => string[]]
     */
    public static function person(string $text): array {
        global $DB;

        $text = trim($text);
        if (\core_text::strlen($text) < 2) {
            return ['user' => null, 'candidates' => []];
        }
        $like = '%' . $DB->sql_like_escape($text) . '%';
        $fullname = $DB->sql_concat('u.firstname', "' '", 'u.lastname');
        $sql = "SELECT u.*
                  FROM {user} u
             LEFT JOIN {local_kreck_student} ks ON ks.userid = u.id
                 WHERE u.deleted = 0 AND u.suspended = 0 AND u.id <> :guest
                   AND (" . $DB->sql_like($fullname, ':n1', false) . "
                        OR " . $DB->sql_like('u.username', ':n2', false) . "
                        OR " . $DB->sql_like('u.idnumber', ':n3', false) . "
                        OR " . $DB->sql_like('ks.studentid', ':n4', false) . ")
              ORDER BY u.lastname, u.firstname, u.id";
        $params = ['guest' => guest_user()->id, 'n1' => $like, 'n2' => $like, 'n3' => $like, 'n4' => $like];
        $users = $DB->get_records_sql($sql, $params, 0, 6);
        if (!$users) {
            return ['user' => null, 'candidates' => []];
        }

        $lower = \core_text::strtolower($text);
        $exact = array_filter($users, fn($u) => \core_text::strtolower(fullname($u)) === $lower
            || \core_text::strtolower($u->username) === $lower
            || ($u->idnumber !== '' && \core_text::strtolower($u->idnumber) === $lower));
        if (count($exact) === 1) {
            return ['user' => reset($exact), 'candidates' => []];
        }
        if (count($users) === 1) {
            return ['user' => reset($users), 'candidates' => []];
        }
        $names = array_map(fn($u) => fullname($u) . ' (' . ($u->idnumber !== '' ? $u->idnumber : $u->username) . ')',
            array_values($users));
        return ['user' => null, 'candidates' => $names];
    }
}
