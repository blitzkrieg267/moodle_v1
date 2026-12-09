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
 * Tool: the asker's own pending work (assignments, quizzes, other actions) due soon or overdue.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\tool;
use local_kreck\chat\util;

defined('MOODLE_INTERNAL') || die();

/**
 * Pending work from Moodle's calendar action events. These are computed per user by each activity module, so
 * submitted/finished items drop out and hidden or restricted activities are not included.
 */
class due_soon implements tool {

    /** @var int Maximum items returned. */
    private const LIMIT = 30;

    /** @var int Days back that still count as overdue. */
    private const OVERDUEDAYS = 14;

    #[\Override]
    public function name(): string {
        return 'due_soon';
    }

    #[\Override]
    public function description(): string {
        return 'The user\'s own pending work due in the next N days, plus recently overdue items '
            . '(assignments to submit, quizzes to attempt).';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return ['days' => ['type' => PARAM_INT, 'min' => 1, 'max' => 60, 'default' => 14, 'desc' => 'how many days ahead']];
    }

    #[\Override]
    public function keywords(): array {
        return ['due', 'deadline', 'homework', 'to hand in', 'hand in', 'submit', 'what do i need to do', 'overdue', 'assignments'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/calendar/lib.php');

        if ($access->userid() !== (int) $USER->id) {
            throw new denied_exception('not the current user');
        }

        $days = (int) ($args['days'] ?? 14);
        $now = time();
        $events = \core_calendar\local\api::get_action_events_by_timesort(
            $now - self::OVERDUEDAYS * DAYSECS,
            $now + $days * DAYSECS,
            null,
            self::LIMIT,
            true,
            $USER
        );

        $rows = [];
        foreach ($events as $event) {
            $due = $event->get_times()->get_sort_time()->getTimestamp();
            $course = $event->get_course();
            $action = $event->get_action();
            $rows[] = [
                'title' => util::plain($event->get_name(), FORMAT_PLAIN, \context_system::instance(), 150),
                'course' => $course ? format_string($course->get('fullname'), true, ['context' => \context_system::instance()]) : '',
                'when' => util::when($due),
                'overdue' => $due < $now,
                'action' => $action ? $action->get_name() : '',
            ];
        }
        return ['looking_ahead_days' => $days, 'items' => $rows];
    }
}
