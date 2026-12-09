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
 * Tool: the asker's own upcoming calendar events (school events, course events, deadlines).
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
 * Upcoming calendar events built the same way Moodle's own calendar builds them for the logged-in user:
 * calendar_information picks the user's sources (own events, their groups, their courses, site events) and the
 * event vault applies each event's visibility rules for the requesting user.
 */
class upcoming_events implements tool {

    /** @var int Maximum events returned. */
    private const LIMIT = 25;

    #[\Override]
    public function name(): string {
        return 'upcoming_events';
    }

    #[\Override]
    public function description(): string {
        return 'The user\'s upcoming calendar events in the next N days: school events, term dates, course events.';
    }

    #[\Override]
    public function roles(): array {
        return [access::STUDENT, access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return ['days' => ['type' => PARAM_INT, 'min' => 1, 'max' => 90, 'default' => 14, 'desc' => 'how many days ahead']];
    }

    #[\Override]
    public function keywords(): array {
        return ['event', 'calendar', 'what is on', "what's on", 'schedule', 'term dates', 'holiday', 'sports day', 'exam timetable'];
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
        $calendar = \calendar_information::create($now, SITEID);
        $events = calendar_get_legacy_events(
            $now,
            $now + $days * DAYSECS,
            $calendar->users,
            $calendar->groups,
            $calendar->courses,
            true,
            true,
            $calendar->categories
        );

        $system = \context_system::instance();
        $rows = [];
        foreach ($events as $event) {
            // Activity deadlines are covered by due_soon (with submitted items already removed).
            if (!empty($event->modulename)) {
                continue;
            }
            $rows[] = [
                '_ts' => (int) $event->timestart,
                'title' => util::plain((string) $event->name, FORMAT_PLAIN, $system, 150),
                'when' => util::when((int) $event->timestart),
                'details' => util::plain((string) ($event->description ?? ''), (int) ($event->format ?? FORMAT_HTML), $system, 200),
            ];
        }
        usort($rows, fn($a, $b) => $a['_ts'] <=> $b['_ts']);
        $rows = array_map(function ($row) {
            unset($row['_ts']);
            return $row;
        }, array_slice($rows, 0, self::LIMIT));
        return ['looking_ahead_days' => $days, 'events' => $rows];
    }
}
