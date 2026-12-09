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
 * Reads one student's grade report for one course through Moodle's own report code, then strips what the viewer may not see.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Grade reader shared by my_grades and student_grades. All access checks are Moodle's own: the user grade
 * report external function enforces gradereport/user:view, moodle/grade:view (own, if the course shows grades)
 * or moodle/grade:viewall (others), active-user and group visibility. On top of that this class drops
 * hidden grades the viewer may not see, items in activities the viewer may not see, and converts feedback to
 * short plain text.
 */
final class gradedata {

    /**
     * Grades of $userid in $course as seen by the logged-in user.
     *
     * @param \stdClass $course
     * @param int $userid
     * @return array ['course' => string, 'items' => array[], 'course_total' => array|null, 'ungraded_items' => int]
     * @throws denied_exception When Moodle does not let the viewer see this report.
     */
    public static function fetch(\stdClass $course, int $userid): array {
        global $CFG;
        require_once($CFG->dirroot . '/grade/lib.php');

        try {
            $report = \gradereport_user\external\user::get_grade_items($course->id, $userid);
        } catch (\moodle_exception $e) {
            throw new denied_exception('grade report refused: ' . $e->errorcode);
        }

        $context = \context_course::instance($course->id);
        $canviewhidden = has_capability('moodle/grade:viewhidden', $context);
        $modinfo = get_fast_modinfo($course);

        $items = [];
        $total = null;
        $ungraded = 0;
        foreach ($report['usergrades'][0]['gradeitems'] ?? [] as $item) {
            if ((!empty($item['gradeishidden']) || !empty($item['gradehiddenbydate'])) && !$canviewhidden) {
                continue;
            }
            if (!empty($item['cmid'])) {
                $cm = $modinfo->cms[$item['cmid']] ?? null;
                if (!$cm || !$cm->uservisible) {
                    continue;
                }
            }
            $grade = util::strip((string) ($item['gradeformatted'] ?? ''));
            if ($grade === '' || $grade === '-') {
                if (($item['itemtype'] ?? '') === 'mod') {
                    $ungraded++;
                }
                continue;
            }
            $row = ['grade' => $grade];
            foreach (['rangeformatted' => 'range', 'percentageformatted' => 'percentage', 'lettergradeformatted' => 'letter'] as $from => $to) {
                $v = util::strip((string) ($item[$from] ?? ''));
                if ($v !== '' && $v !== '-') {
                    $row[$to] = $v;
                }
            }
            if (!empty($item['feedback'])) {
                $feedback = util::plain($item['feedback'], (int) ($item['feedbackformat'] ?? FORMAT_HTML), $context, 250);
                if ($feedback !== '') {
                    $row['feedback'] = $feedback;
                }
            }
            $type = $item['itemtype'] ?? '';
            if ($type === 'course') {
                $total = $row;
                continue;
            }
            $name = util::strip((string) ($item['itemname'] ?? ''));
            $row = ['item' => $type === 'category' ? ($name . ' (category total)') : $name] + $row;
            $items[] = $row;
            if (count($items) >= 40) {
                break;
            }
        }

        return [
            'course' => util::course_name($course),
            'items' => $items,
            'course_total' => $total,
            'ungraded_items' => $ungraded,
        ];
    }
}
