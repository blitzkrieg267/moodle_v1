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
 * Ad-hoc task behind the "Run now" button when no command line is available to the web server.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\task;

defined('MOODLE_INTERNAL') || die();

/**
 * Executes one queued run row.
 */
class run_backup_now extends \core\task\adhoc_task {

    /**
     * Task name.
     *
     * @return string
     */
    public function get_name(): string {
        return get_string('taskrunbackupnow', 'local_kreck');
    }

    /**
     * Execute the queued run.
     */
    public function execute(): void {
        $data = $this->get_custom_data();
        [$host, $store] = \local_kreck\backup\boot::make();
        $run = $store->run((int) ($data->runid ?? 0));
        if ($run && !empty($run['job_id']) && $run['status'] === 'queued') {
            \Kreck\Backup\Service::execute($host, $store, (int) $run['job_id'], $run['trigger'], (int) $run['id']);
        }
    }
}
