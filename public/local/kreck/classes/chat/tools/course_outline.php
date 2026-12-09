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
 * Tool: sections and activities of one course the asker can access, with due dates.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\lookup;
use local_kreck\chat\tool;
use local_kreck\chat\util;

defined('MOODLE_INTERNAL') || die();

/**
 * Course outline. Course lookup is visibility-filtered, entry requires can_access_course() for the current user,
 * and each activity is listed only if cm_info::uservisible is true. Restricted-but-shown activities appear by
 * name with their lock reason removed. Dates come from the module tables for visible activities only.
 */
class course_outline implements tool {

    /** @var int Maximum activities listed. */
    private const LIMIT = 60;

    #[\Override]
    public function name(): string {
        return 'course_outline';
    }

    #[\Override]
    public function description(): string {
        return 'Sections and activities (assignments, quizzes, pages...) of one course the user is in, with due dates.';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return ['course' => ['type' => PARAM_TEXT, 'required' => true, 'maxlen' => 100, 'desc' => 'course name or short name']];
    }

    #[\Override]
    public function keywords(): array {
        return [];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');

        if ($access->userid() !== (int) $USER->id) {
            throw new denied_exception('not the current user');
        }

        $match = lookup::course((string) $args['course']);
        if ($match['course'] === null) {
            return $match['candidates']
                ? ['ambiguous_course' => true, 'matches' => $match['candidates']]
                : ['error' => 'course_not_found'];
        }
        $course = $match['course'];

        if (!can_access_course($course)) {
            // Visible in the catalogue but the asker is not in it: say so, show nothing from inside.
            return ['course' => util::course_name($course), 'user_is_enrolled' => false, 'outline' => 'not_available'];
        }

        $modinfo = get_fast_modinfo($course);
        $sections = [];
        $count = 0;
        $instances = ['assign' => [], 'quiz' => []];
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible) {
                continue;
            }
            $items = [];
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->cms[$cmid];
                if ($cm->modname === 'label') {
                    continue;
                }
                if (!$cm->uservisible) {
                    // Shown-but-restricted activities appear by name only; the restriction text is not passed on.
                    if (!empty($cm->availableinfo)) {
                        $items[] = ['name' => $cm->get_formatted_name(), 'type' => $cm->modname, 'locked' => true];
                    }
                    continue;
                }
                if ($count >= self::LIMIT) {
                    break 2;
                }
                $count++;
                $items[] = ['name' => $cm->get_formatted_name(), 'type' => $cm->modname,
                    '_mod' => $cm->modname, '_inst' => (int) $cm->instance];
                if (isset($instances[$cm->modname])) {
                    $instances[$cm->modname][] = (int) $cm->instance;
                }
            }
            $sections[] = ['section' => get_section_name($course, $section), 'activities' => $items];
        }

        // Due and open/close dates, only for activities that survived the visibility checks above.
        $assigns = $instances['assign'] ? $DB->get_records_list('assign', 'id', $instances['assign'], '', 'id, duedate') : [];
        $quizzes = $instances['quiz'] ? $DB->get_records_list('quiz', 'id', $instances['quiz'], '', 'id, timeopen, timeclose') : [];
        foreach ($sections as &$section) {
            foreach ($section['activities'] as &$activity) {
                $mod = $activity['_mod'] ?? '';
                $inst = $activity['_inst'] ?? 0;
                if ($mod === 'assign' && !empty($assigns[$inst]->duedate)) {
                    $activity['due'] = util::when((int) $assigns[$inst]->duedate);
                } else if ($mod === 'quiz' && isset($quizzes[$inst])) {
                    if ((int) $quizzes[$inst]->timeopen > 0) {
                        $activity['opens'] = util::when((int) $quizzes[$inst]->timeopen);
                    }
                    if ((int) $quizzes[$inst]->timeclose > 0) {
                        $activity['closes'] = util::when((int) $quizzes[$inst]->timeclose);
                    }
                }
                unset($activity['_mod'], $activity['_inst']);
            }
            unset($activity);
        }
        unset($section);

        return [
            'course' => util::course_name($course),
            'sections' => array_values(array_filter($sections, fn($s) => !empty($s['activities']))),
            'truncated' => $count >= self::LIMIT,
        ];
    }
}
