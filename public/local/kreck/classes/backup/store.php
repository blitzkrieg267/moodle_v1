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
 * Data & Backups: JSON persistence in four plugin tables.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\backup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../kreckbackup/autoload.php');

/**
 * Store implementation backed by $DB.
 */
class store implements \Kreck\Backup\Store {
    /** @var host */
    private $host;

    /**
     * Constructor.
     *
     * @param host $host
     */
    public function __construct(host $host) {
        $this->host = $host;
    }

    /**
     * Encode JSON.
     *
     * @param array $a
     * @return string
     */
    private function enc(array $a): string {
        return json_encode($a, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /**
     * Decode a row into an array carrying its id.
     *
     * @param \stdClass|false $r
     * @return array|null
     */
    private function row($r): ?array {
        if (!$r) {
            return null;
        }
        $d = json_decode($r->data, true);
        if (!is_array($d)) {
            return null;
        }
        $d['id'] = (int) $r->id;
        return $d;
    }

    /**
     * All rows of a table.
     *
     * @param string $table
     * @return array
     */
    private function all(string $table): array {
        global $DB;
        $o = [];
        foreach ($DB->get_records($table, null, 'id ASC') as $r) {
            if ($d = $this->row($r)) {
                $o[] = $d;
            }
        }
        return $o;
    }

    /**
     * Insert or merge-update.
     *
     * @param string $table
     * @param array $x
     * @param array $extra additional columns
     * @return int
     */
    private function save(string $table, array $x, array $extra = []): int {
        global $DB;
        $id = (int) ($x['id'] ?? 0);
        $cur = $id ? $this->row($DB->get_record($table, ['id' => $id])) : null;
        $d = array_merge($cur ?? [], $x);
        unset($d['id']);
        $rec = (object) ($extra + ['data' => $this->enc($d)]);
        if ($cur) {
            $rec->id = $id;
            $DB->update_record($table, $rec);
            return $id;
        }
        return (int) $DB->insert_record($table, $rec);
    }

    /**
     * Jobs.
     *
     * @return array
     */
    public function jobs(): array {
        return $this->all('local_kreck_bkjob');
    }

    /**
     * One job.
     *
     * @param int $id
     * @return array|null
     */
    public function job(int $id): ?array {
        global $DB;
        return $this->row($DB->get_record('local_kreck_bkjob', ['id' => $id]));
    }

    /**
     * Save a job.
     *
     * @param array $job
     * @return int
     */
    public function saveJob(array $job): int {
        return $this->save('local_kreck_bkjob', $job);
    }

    /**
     * Delete a job.
     *
     * @param int $id
     */
    public function deleteJob(int $id): void {
        global $DB;
        $DB->delete_records('local_kreck_bkjob', ['id' => $id]);
    }

    /**
     * Decrypt secrets in a destination.
     *
     * @param array|null $d
     * @return array|null
     */
    private function open(?array $d): ?array {
        if (!$d) {
            return $d;
        }
        foreach (\Kreck\Backup\Registry::secretFields($d['type'] ?? '') as $f) {
            if (!empty($d['config'][$f])) {
                $d['config'][$f] = $this->host->secretDecrypt($d['config'][$f]);
            }
        }
        return $d;
    }

    /**
     * Encrypt secrets in a destination.
     *
     * @param array $d
     * @return array
     */
    private function seal(array $d): array {
        foreach (\Kreck\Backup\Registry::secretFields($d['type'] ?? '') as $f) {
            if (!empty($d['config'][$f]) && strpos($d['config'][$f], 'm:') !== 0) {
                $d['config'][$f] = $this->host->secretEncrypt($d['config'][$f]);
            }
        }
        return $d;
    }

    /**
     * Destinations (secrets decrypted).
     *
     * @return array
     */
    public function dests(): array {
        return array_map([$this, 'open'], $this->all('local_kreck_bkdest'));
    }

    /**
     * One destination.
     *
     * @param int $id
     * @return array|null
     */
    public function dest(int $id): ?array {
        global $DB;
        return $this->open($this->row($DB->get_record('local_kreck_bkdest', ['id' => $id])));
    }

    /**
     * Save a destination (secrets stored encrypted).
     *
     * @param array $d
     * @return int
     */
    public function saveDest(array $d): int {
        $id = (int) ($d['id'] ?? 0);
        if ($id && ($cur = $this->dest($id))) {
            $d = array_merge($cur, $d);
            $d['id'] = $id;
        }
        return $this->save('local_kreck_bkdest', $this->seal($d));
    }

    /**
     * Delete a destination.
     *
     * @param int $id
     */
    public function deleteDest(int $id): void {
        global $DB;
        $DB->delete_records('local_kreck_bkdest', ['id' => $id]);
    }

    /**
     * Recent runs, newest first.
     *
     * @param int $limit
     * @param int|null $jobid
     * @return array
     */
    public function runs(int $limit = 40, ?int $jobid = null): array {
        global $DB;
        $o = [];
        foreach ($DB->get_records('local_kreck_bkrun', $jobid ? ['jobid' => $jobid] : null, 'id DESC', '*', 0, max(1, $limit)) as $r) {
            if ($d = $this->row($r)) {
                $o[] = $d;
            }
        }
        return $o;
    }

    /**
     * One run.
     *
     * @param int $id
     * @return array|null
     */
    public function run(int $id): ?array {
        global $DB;
        return $this->row($DB->get_record('local_kreck_bkrun', ['id' => $id]));
    }

    /**
     * Create a run row and trim old history.
     *
     * @param array $run
     * @return int
     */
    public function createRun(array $run): int {
        global $DB;
        $id = $this->save('local_kreck_bkrun', $run, ['jobid' => (int) ($run['job_id'] ?? 0)]);
        $max = (int) $DB->get_field_sql('SELECT MAX(id) FROM {local_kreck_bkrun}');
        if ($max > 400) {
            $DB->delete_records_select('local_kreck_bkrun', 'id < ?', [$max - 400]);
        }
        return $id;
    }

    /**
     * Update fields of a run.
     *
     * @param int $id
     * @param array $fields
     */
    public function updateRun(int $id, array $fields): void {
        if ($this->run($id)) {
            $this->save('local_kreck_bkrun', ['id' => $id] + $fields);
        }
    }

    /**
     * Read a setting.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public function setting(string $key, $default = null) {
        global $DB;
        $v = $DB->get_field('local_kreck_bkset', 'value', ['name' => $key]);
        if ($v === false) {
            return $default;
        }
        $d = json_decode((string) $v, true);
        return json_last_error() === JSON_ERROR_NONE ? $d : $default;
    }

    /**
     * Write a setting.
     *
     * @param string $key
     * @param mixed $value
     */
    public function setSetting(string $key, $value): void {
        global $DB;
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($id = $DB->get_field('local_kreck_bkset', 'id', ['name' => $key])) {
            $DB->update_record('local_kreck_bkset', (object) ['id' => $id, 'value' => $json]);
        } else {
            $DB->insert_record('local_kreck_bkset', (object) ['name' => $key, 'value' => $json]);
        }
    }
}
