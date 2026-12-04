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
 * Run backup jobs that are due (and any queued "Run now" requests).
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Scheduled task: every five minutes, run what is due.
 */
class run_scheduled_backups extends \core\task\scheduled_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskrunscheduledbackups', 'local_kreck');
    }

    /**
     * Run due jobs.
     */
    public function execute(): void {
        [$host, $store] = \local_kreck\backup\boot::make();
        foreach (\Kreck\Backup\Service::runDue($host, $store) as $r) {
            mtrace('KRECK backup job ' . $r['job'] . ' (' . $r['trigger'] . '): ' . $r['status']);
        }
    }
}
