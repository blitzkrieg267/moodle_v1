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
 * KRECK Data & Backups command line entry.
 *
 * Normally Moodle cron (scheduled task "Run due KRECK backups") does this. Run it by hand with:
 *   php local/kreck/cli/backup.php --due | --list | --job=ID | --run=ID
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');

[$host, $store] = \local_kreck\backup\boot::make();
$opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('~^--([a-z]+)(?:=(.*))?$~', $a, $m)) {
        $opt[$m[1]] = $m[2] ?? true;
    }
}
if (isset($opt['list'])) {
    foreach ($store->jobs() as $j) {
        echo $j['id'] . ' ' . $j['name'] . ' next=' . (!empty($j['next_run']) ? gmdate('c', $j['next_run']) : '-') . ' last=' . ($j['last_status'] ?? '-') . "\n";
    }
} else if (isset($opt['run'])) {
    $r = $store->run((int) $opt['run']);
    if ($r && !empty($r['job_id'])) {
        $x = \Kreck\Backup\Service::execute($host, $store, (int) $r['job_id'], $r['trigger'], (int) $r['id']);
        echo 'run ' . $r['id'] . ': ' . $x['status'] . "\n";
    } else {
        echo "unknown run\n";
    }
} else if (isset($opt['job'])) {
    $x = \Kreck\Backup\Service::execute($host, $store, (int) $opt['job'], 'cli');
    echo 'job ' . $opt['job'] . ': ' . $x['status'] . ' ' . ($x['error'] ?? '') . "\n";
} else {
    $n = 0;
    foreach (\Kreck\Backup\Service::runDue($host, $store) as $x) {
        echo 'job ' . $x['job'] . ' (' . $x['trigger'] . '): ' . $x['status'] . "\n";
        $n++;
    }
    if (!$n) {
        echo "nothing due\n";
    }
}
