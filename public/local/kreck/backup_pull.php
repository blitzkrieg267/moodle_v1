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
 * KRECK Data & Backups: pull endpoint for a NAS or backup tool. No login: authenticated by a revocable bearer token
 * (stored only as a hash) and an optional IP allow-list.
 *   GET ?get=list          JSON list of snapshots held on this server
 *   GET ?get=FILENAME      a file from the latest snapshot (Range / resume supported)
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
require(__DIR__ . '/../../config.php');

[$host, $store] = \local_kreck\backup\boot::make();
$auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
$token = preg_match('~^Bearer\s+(\S+)$~i', $auth, $m) ? $m[1] : '';
$r = \Kreck\Backup\Controller::pull($host, $store, $token, getremoteaddr(''), optional_param('get', 'list', PARAM_RAW_TRIMMED));
header('Cache-Control: no-store');
while (ob_get_level()) {
    ob_end_clean();
}
if (isset($r['file'])) {
    \Kreck\Backup\Pull::send($r['file'][0], $r['file'][1], ($_SERVER['REQUEST_METHOD'] ?? '') === 'HEAD');
    exit;
}
http_response_code($r['status']);
header('Content-Type: application/json');
echo json_encode($r['json']);
