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
 * KRECK Data & Backups hub.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('local_kreck_backups');
require_capability('local/kreck:managebackups', context_system::instance());

[$host, $store] = \local_kreck\backup\boot::make();

$tab = optional_param('tab', 'overview', PARAM_ALPHA);
$flash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kbk_action'])) {
    $flash = \Kreck\Backup\Controller::handle($host, $store, $_POST, [
        'csrfOk' => function ($p) {
            return !empty($p['kbk_csrf']) && confirm_sesskey((string) $p['kbk_csrf']);
        },
        'cli' => __DIR__ . '/cli/backup.php',
        'onQueued' => function (int $runid) {
            $task = new \local_kreck\task\run_backup_now();
            $task->set_custom_data(['runid' => $runid]);
            \core\task\manager::queue_adhoc_task($task);
        },
    ]);
    if (!empty($flash['tab'])) {
        $tab = $flash['tab'];
    }
}

$base = new moodle_url('/local/kreck/backups.php');
$PAGE->set_url($base);
$PAGE->set_title(get_string('backupstitle', 'local_kreck'));
$PAGE->set_heading(get_string('backupspage', 'local_kreck'));

echo $OUTPUT->header();
echo \Kreck\Backup\Page::render($host, $store, [
    'tab' => $tab,
    'flash' => $flash,
    'edit' => optional_param('edit', 0, PARAM_INT),
    'new' => optional_param('new', 0, PARAM_INT),
    'newtype' => optional_param('newtype', '', PARAM_ALPHANUM),
    'csrf' => '<input type="hidden" name="kbk_csrf" value="' . s(sesskey()) . '">',
    'url' => function (array $p) use ($base) {
        return (new moodle_url($base, $p))->out(false);
    },
    'dl' => function (array $p) {
        return (new moodle_url('/local/kreck/backup_download.php', $p))->out(false);
    },
    'ajax' => (new moodle_url('/local/kreck/backup_ajax.php'))->out(false),
    'pull' => (new moodle_url('/local/kreck/backup_pull.php'))->out(false),
    'cli' => __DIR__ . '/cli/backup.php',
    'hidecron' => true,
    'note' => 'Moodle\'s own cron runs the due-backup check every five minutes (Site administration > Server > Scheduled tasks > "Run due KRECK backups"). Make sure Moodle cron is running.',
]);
echo $OUTPUT->footer();
