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
 * KRECK Data & Backups: direct download of a kept snapshot file, a whole snapshot (.zip) or the Restore Kit.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_login(null, false);
require_capability('local/kreck:managebackups', context_system::instance());
\core\session\manager::write_close();

[$host, $store] = \local_kreck\backup\boot::make();
$kind = required_param('kind', PARAM_ALPHA);
$stem = optional_param('stem', '', PARAM_RAW_TRIMMED);
$file = optional_param('file', '', PARAM_RAW_TRIMMED);
while (ob_get_level()) {
    ob_end_clean();
}
if ($kind === 'kit') {
    $f = \Kreck\Backup\Controller::kitZip($host, $store);
    \Kreck\Backup\Pull::send($f, 'kreck-restore-kit.zip');
    @unlink($f);
    exit;
}
if ($kind === 'file') {
    $r = \Kreck\Backup\Controller::stagedFile($host, $stem, $file);
    if (!$r) {
        http_response_code(404);
        echo 'Not found.';
        exit;
    }
    \Kreck\Backup\Pull::send($r[0], $r[1]);
    exit;
}
if ($kind === 'zip') {
    if (!\Kreck\Backup\Controller::stagedFile($host, $stem, $stem . '-manifest.json')) {
        http_response_code(404);
        echo 'Not found.';
        exit;
    }
    $z = \Kreck\Backup\Pull::zipSnapshot(rtrim($host->stagingDir(), '/') . '/' . $stem, $stem, \Kreck\Backup\Util::ensureStaging($host));
    \Kreck\Backup\Pull::send($z, $stem . '.zip');
    @unlink($z);
    exit;
}
http_response_code(400);
echo 'Bad request.';
