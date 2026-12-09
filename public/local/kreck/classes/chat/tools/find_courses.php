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
 * Tool: search the course catalogue (what courses exist, who teaches them).
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\tool;
use local_kreck\chat\util;

defined('MOODLE_INTERNAL') || die();

/**
 * Catalogue search. Uses core_course_category, which already hides courses (and categories) the current
 * user may not see. Returns descriptive information only: no content, no participants.
 */
class find_courses implements tool {

    /** @var int Maximum courses returned. */
    private const LIMIT = 10;

    #[\Override]
    public function name(): string {
        return 'find_courses';
    }

    #[\Override]
    public function description(): string {
        return 'Search the course catalogue by name or topic; returns course name, summary and teachers. '
            . 'Use for questions about what courses exist or who teaches something.';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return ['query' => ['type' => PARAM_TEXT, 'maxlen' => 80, 'desc' => 'name or topic; leave empty to list some courses']];
    }

    #[\Override]
    public function keywords(): array {
        return ['available courses', 'course catalogue', 'course catalog', 'what courses', 'who teaches', 'which teacher'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $DB, $USER;

        $options = ['limit' => self::LIMIT + 1, 'sort' => ['fullname' => 1], 'coursecontacts' => true];
        $query = trim((string) ($args['query'] ?? ''));
        if ($query !== '') {
            $found = \core_course_category::search_courses(['search' => $query], $options);
        } else {
            $found = \core_course_category::top()->get_courses($options + ['recursive' => true]);
        }

        $more = count($found) > self::LIMIT;
        $found = array_slice($found, 0, self::LIMIT, true);
        $summaries = $found ? $DB->get_records_list('course', 'id', array_keys($found), '', 'id, summary, summaryformat') : [];

        $rows = [];
        foreach ($found as $course) {
            $context = \context_course::instance($course->id);
            $teachers = [];
            foreach ($course->get_course_contacts() as $contact) {
                $teachers[] = $contact['username'] . ' (' . $contact['rolename'] . ')';
            }
            $summary = $summaries[$course->id] ?? null;
            $rows[] = [
                'name' => util::course_name($course),
                'shortname' => format_string($course->shortname, true, ['context' => $context]),
                'summary' => $summary ? util::plain($summary->summary, (int) $summary->summaryformat, $context, 300) : '',
                'teachers' => $teachers,
                'user_is_enrolled' => is_enrolled($context, $USER, '', true),
            ];
        }
        return ['courses' => $rows, 'more_not_shown' => $more, 'query' => $query];
    }
}
