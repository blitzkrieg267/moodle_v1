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
 * Tool (admin only): school-wide attendance and fee figures, optionally for one class.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\kreckdata;
use local_kreck\chat\tool;
use local_kreck\persistent\attendance;
use local_kreck\persistent\feeaccount;

defined('MOODLE_INTERNAL') || die();

/**
 * Aggregates only: counts, rates and totals. No names, so the model cannot be coaxed into listing people from
 * this tool; named lists come from students_needing_attention, which has its own limits.
 */
class school_overview implements tool {

    #[\Override]
    public function name(): string {
        return 'school_overview';
    }

    #[\Override]
    public function description(): string {
        return 'School-wide (or one class) numbers: learners on record, attendance rate, absences today, '
            . 'classes with lowest attendance, fee accounts by status and total outstanding.';
    }

    #[\Override]
    public function roles(): array {
        return [access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return [
            'days' => ['type' => PARAM_INT, 'min' => 7, 'max' => 180, 'default' => 30, 'desc' => 'attendance window in days'],
            'class' => ['type' => PARAM_TEXT, 'maxlen' => 60, 'desc' => 'class name, to limit to one class'],
        ];
    }

    #[\Override]
    public function keywords(): array {
        return ['school overview', 'overall attendance', 'school attendance', 'how many students', 'how many learners',
            'outstanding fees', 'total fees', 'across the school', 'whole school'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $DB, $USER;

        if (!$access->is_admin() || $access->userid() !== (int) $USER->id) {
            throw new denied_exception('admin only');
        }

        $days = (int) ($args['days'] ?? 30);
        $class = trim((string) ($args['class'] ?? ''));
        $since = time() - $days * DAYSECS;
        $startoftoday = usergetmidnight(time());

        // Active, non-deleted learners on record, optionally in one class.
        $classsql = '';
        $params = [];
        if ($class !== '') {
            $classsql = ' AND ' . $DB->sql_equal('ks.classname', ':class', false);
            $params['class'] = $class;
        }
        $base = "FROM {local_kreck_student} ks JOIN {user} u ON u.id = ks.userid AND u.deleted = 0 AND u.suspended = 0
                  WHERE 1 = 1" . $classsql;

        $learners = (int) $DB->count_records_sql("SELECT COUNT(1) $base", $params);
        if ($class !== '' && $learners === 0) {
            return ['error' => 'class_not_found_or_empty'];
        }

        $att = $DB->get_record_sql(
            "SELECT COUNT(1) AS total,
                    SUM(CASE WHEN a.status IN (:p, :l) THEN 1 ELSE 0 END) AS present
               FROM {" . attendance::TABLE . "} a
               JOIN {local_kreck_student} ks ON ks.userid = a.userid
               JOIN {user} u ON u.id = a.userid AND u.deleted = 0 AND u.suspended = 0
              WHERE a.sessiondate >= :since" . $classsql,
            $params + ['p' => attendance::STATUS_PRESENT, 'l' => attendance::STATUS_LATE, 'since' => $since]
        );
        $absenttoday = (int) $DB->count_records_sql(
            "SELECT COUNT(DISTINCT a.userid)
               FROM {" . attendance::TABLE . "} a
               JOIN {local_kreck_student} ks ON ks.userid = a.userid
               JOIN {user} u ON u.id = a.userid AND u.deleted = 0 AND u.suspended = 0
              WHERE a.sessiondate >= :today AND a.status = :absent" . $classsql,
            $params + ['today' => $startoftoday, 'absent' => attendance::STATUS_ABSENT]
        );

        $out = [
            'scope' => $class !== '' ? 'class ' . $class : 'whole school',
            'learners_on_record' => $learners,
            'window_days' => $days,
            'sessions_recorded' => (int) ($att->total ?? 0),
            'attendance_rate_percent' => !empty($att->total) ? round(100 * $att->present / $att->total, 1) : null,
            'learners_absent_today' => $absenttoday,
        ];

        if ($class === '') {
            $lowest = $DB->get_records_sql(
                "SELECT ks.classname, COUNT(1) AS total,
                        SUM(CASE WHEN a.status IN (:p, :l) THEN 1 ELSE 0 END) AS present
                   FROM {" . attendance::TABLE . "} a
                   JOIN {local_kreck_student} ks ON ks.userid = a.userid
                   JOIN {user} u ON u.id = a.userid AND u.deleted = 0 AND u.suspended = 0
                  WHERE a.sessiondate >= :since AND ks.classname IS NOT NULL AND ks.classname <> ''
               GROUP BY ks.classname
                 HAVING COUNT(1) >= 10",
                ['p' => attendance::STATUS_PRESENT, 'l' => attendance::STATUS_LATE, 'since' => $since]
            );
            $rows = [];
            foreach ($lowest as $row) {
                $rows[] = ['class' => $row->classname, 'attendance_rate_percent' => round(100 * $row->present / $row->total, 1)];
            }
            usort($rows, fn($a, $b) => $a['attendance_rate_percent'] <=> $b['attendance_rate_percent']);
            $out['classes_with_lowest_attendance'] = array_slice($rows, 0, 5);
        }

        // Fees: by status, and total outstanding for accounts that still owe.
        $fees = $DB->get_records_sql(
            "SELECT f.status, COUNT(1) AS accounts, SUM(f.balancecents) AS cents, MAX(f.currency) AS currency
               FROM {" . feeaccount::TABLE . "} f
               JOIN {local_kreck_student} ks ON ks.userid = f.userid
               JOIN {user} u ON u.id = f.userid AND u.deleted = 0 AND u.suspended = 0
              WHERE 1 = 1" . $classsql . "
           GROUP BY f.status",
            $params
        );
        $bystatus = [];
        $owed = 0;
        $currency = (string) get_config('local_kreck', 'defaultcurrency') ?: 'BWP';
        foreach ($fees as $row) {
            $label = kreckdata::fee_status_label((int) $row->status);
            $bystatus[$label] = (int) $row->accounts;
            if ((int) $row->status !== feeaccount::STATUS_PAID) {
                $owed += (int) $row->cents;
            }
            $currency = $row->currency ?: $currency;
        }
        $out['fee_accounts_by_status'] = $bystatus;
        $out['total_outstanding'] = number_format($owed / 100, 2, '.', ',') . ' ' . $currency;
        return $out;
    }
}
