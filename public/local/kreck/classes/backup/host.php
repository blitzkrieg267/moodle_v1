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
 * Data & Backups: Moodle host adapter for the shared Kreck\Backup library.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\backup;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../kreckbackup/autoload.php');

/**
 * Describes this Moodle site to the backup library.
 */
class host implements \Kreck\Backup\Host {
    /** @var array Folders inside moodledata that are never worth copying. */
    private const EXCLUDE = ['cache', 'localcache', 'temp', 'sessions', 'trashdir', 'lock', 'muc'];

    /**
     * Host id.
     *
     * @return string
     */
    public function id(): string {
        return 'lms';
    }

    /**
     * Site name used in file names.
     *
     * @return string
     */
    public function siteName(): string {
        global $SITE;
        return !empty($SITE->shortname) ? (string) $SITE->shortname : 'lms';
    }

    /**
     * Staging folder outside the web root (and outside moodledata, so it is never archived).
     *
     * @return string
     */
    public function stagingDir(): string {
        global $CFG;
        if (!empty($CFG->local_kreck_backup_staging)) {
            return rtrim((string) $CFG->local_kreck_backup_staging, '/');
        }
        $sib = dirname($CFG->dataroot) . '/kreck-backups-' . substr(md5($CFG->dataroot), 0, 8);
        if (is_dir($sib) ? is_writable($sib) : is_writable(dirname($CFG->dataroot))) {
            return $sib;
        }
        return sys_get_temp_dir() . '/kreck-backups-' . substr(md5($CFG->dataroot), 0, 8);
    }

    /**
     * Directories served by the web server.
     *
     * @return array
     */
    public function webRoots(): array {
        global $CFG;
        $roots = [$CFG->dirroot];
        if (is_dir($CFG->dirroot . '/public')) {
            $roots[] = $CFG->dirroot . '/public';
        }
        return $roots;
    }

    /**
     * Database connection details (never logged).
     *
     * @return array
     */
    public function dbInfo(): array {
        global $CFG;
        $opts = (array) ($CFG->dboptions ?? []);
        $type = in_array($CFG->dbtype, ['pgsql'], true) ? 'pgsql' : (in_array($CFG->dbtype, ['mysqli', 'mariadb', 'auroramysql'], true) ? 'mysql' : (string) $CFG->dbtype);
        return ['type' => $type, 'host' => (string) $CFG->dbhost, 'port' => (int) ($opts['dbport'] ?? 0) ?: ($type === 'pgsql' ? 5432 : 3306),
            'socket' => (string) ($opts['dbsocket'] ?? ''), 'name' => (string) $CFG->dbname, 'user' => (string) $CFG->dbuser, 'pass' => (string) $CFG->dbpass];
    }

    /**
     * A new unbuffered PDO connection (MySQL family).
     *
     * @return \PDO
     */
    public function dbPdo(): \PDO {
        $d = $this->dbInfo();
        $dsn = 'mysql:' . ($d['socket'] !== '' ? 'unix_socket=' . $d['socket'] : 'host=' . $d['host'] . ';port=' . $d['port']) . ';dbname=' . $d['name'] . ';charset=utf8mb4';
        return new \PDO($dsn, $d['user'], $d['pass'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false]);
    }

    /**
     * Folders to archive.
     *
     * @return array
     */
    public function fileRoots(): array {
        global $CFG;
        return [['label' => 'moodledata', 'path' => $CFG->dataroot, 'exclude' => self::EXCLUDE]];
    }

    /**
     * Versions shown on the page and written to the manifest.
     *
     * @return array
     */
    public function versions(): array {
        global $CFG;
        $plugin = \core_plugin_manager::instance()->get_plugin_info('local_kreck');
        return ['Moodle' => (string) ($CFG->release ?? $CFG->version), 'local_kreck' => $plugin ? (string) $plugin->versiondb : '?', 'PHP' => PHP_VERSION];
    }

    /**
     * Site time zone.
     *
     * @return string
     */
    public function timezone(): string {
        return \core_date::get_server_timezone();
    }

    /**
     * Log a message.
     *
     * @param string $level
     * @param string $message
     * @param array $context
     */
    public function log(string $level, string $message, array $context = []): void {
        error_log('[kreck-backup] ' . $level . ': ' . $message);
    }

    /**
     * Send a plain-text message.
     *
     * @param array $to
     * @param string $subject
     * @param string $body
     */
    public function mail(array $to, string $subject, string $body): void {
        $from = \core_user::get_noreply_user();
        foreach ($to as $address) {
            $user = new \stdClass();
            $user->id = -99;
            $user->email = $address;
            $user->firstname = $address;
            $user->lastname = '';
            $user->mailformat = 0;
            $user->deleted = 0;
            $user->suspended = 0;
            $user->auth = 'manual';
            if (!email_to_user($user, $from, $subject, $body)) {
                throw new \RuntimeException('Mail could not be sent.');
            }
        }
    }

    /**
     * Command hooks are only ever read from config.php.
     *
     * @return array
     */
    public function commandHooks(): array {
        global $CFG;
        return is_array($CFG->local_kreck_backup_hooks ?? null) ? $CFG->local_kreck_backup_hooks : [];
    }

    /**
     * Encrypt a secret with Moodle's site key.
     *
     * @param string $plain
     * @return string
     */
    public function secretEncrypt(string $plain): string {
        return 'm:' . \core\encryption::encrypt($plain);
    }

    /**
     * Decrypt a stored secret.
     *
     * @param string $stored
     * @return string
     */
    public function secretDecrypt(string $stored): string {
        if (strpos($stored, 'm:') !== 0) {
            return $stored;
        }
        try {
            return \core\encryption::decrypt(substr($stored, 2));
        } catch (\Throwable $e) {
            return '';
        }
    }
}
