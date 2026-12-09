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
 * Tool (admin only): a short named list of students with low attendance or fee problems.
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
 * Named lists are capped (10) and sorted worst-first so the output stays small and purposeful.
 */
class students_needing_attention implements tool {

    /** @var int Maximum people listed. */
    private const LIMIT = 10;

    /** @var int Minimum sessions before an attendance rate means anything. */
    private const MINSESSIONS = 5;

    #[\Override]
    public function name(): string {
        return 'students_needing_attention';
    }

    #[\Override]
    public function description(): string {
        return 'A short list of students with the lowest attendance (under 80%) or with overdue/failed fee accounts.';
    }

    #[\Override]
    public function roles(): array {
        return [access::ADMIN];
    }

    #[\Override]
    public function args(): array {
        return [
            'kind' => ['type' => PARAM_TEXT, 'required' => true, 'enum' => ['attendance', 'fees'], 'desc' => 'which concern'],
            'days' => ['type' => PARAM_INT, 'min' => 7, 'max' => 180, 'default' => 30, 'desc' => 'attendance window in days'],
        ];
    }

    #[\Override]
    public function keywords(): array {
        return [];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $DB, $USER;

        if (!$access->is_admin() || $access->userid() !== (int) $USER->id) {
            throw new denied_exception('admin only');
        }

        // All name fields, so fullname() renders correctly whatever the site's name display format is.
        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;

        if ($args['kind'] === 'fees') {
            $rows = $DB->get_records_sql(
                "SELECT f.id, $namefields, f.balancecents, f.currency, f.status, ks.classname
                   FROM {" . feeaccount::TABLE . "} f
                   JOIN {user} u ON u.id = f.userid AND u.deleted = 0 AND u.suspended = 0
              LEFT JOIN {local_kreck_student} ks ON ks.userid = f.userid
                  WHERE f.status IN (:overdue, :failed)
               ORDER BY f.balancecents DESC",
                ['overdue' => feeaccount::STATUS_OVERDUE, 'failed' => feeaccount::STATUS_FAILED],
                0,
                self::LIMIT
            );
            $list = [];
            foreach ($rows as $row) {
                $list[] = array_filter([
                    'student' => fullname($row),
                    'class' => $row->classname,
                    'outstanding_balance' => number_format($row->balancecents / 100, 2, '.', ',') . ' ' . $row->currency,
                    'status' => kreckdata::fee_status_label((int) $row->status),
                ], fn($v) => $v !== null && $v !== '');
            }
            return ['concern' => 'fees', 'students' => $list, 'max_listed' => self::LIMIT];
        }

        $days = (int) ($args['days'] ?? 30);
        $rows = $DB->get_records_sql(
            "SELECT u.id, $namefields, ks.classname, COUNT(1) AS total,
                    SUM(CASE WHEN a.status IN (:p, :l) THEN 1 ELSE 0 END) AS present
               FROM {" . attendance::TABLE . "} a
               JOIN {user} u ON u.id = a.userid AND u.deleted = 0 AND u.suspended = 0
          LEFT JOIN {local_kreck_student} ks ON ks.userid = a.userid
              WHERE a.sessiondate >= :since
           GROUP BY u.id, $namefields, ks.classname
             HAVING COUNT(1) >= :min
           ORDER BY (SUM(CASE WHEN a.status IN (:p2, :l2) THEN 1 ELSE 0 END) * 1.0 / COUNT(1)) ASC",
            [
                'p' => attendance::STATUS_PRESENT, 'l' => attendance::STATUS_LATE, 'since' => time() - $days * DAYSECS,
                'min' => self::MINSESSIONS, 'p2' => attendance::STATUS_PRESENT, 'l2' => attendance::STATUS_LATE,
            ]
        );
        $list = [];
        foreach ($rows as $row) {
            $rate = round(100 * $row->present / $row->total, 1);
            if ($rate >= 80) {
                break;
            }
            $list[] = array_filter([
                'student' => fullname($row),
                'class' => $row->classname,
                'attendance_rate_percent' => $rate,
                'sessions' => (int) $row->total,
            ], fn($v) => $v !== null && $v !== '');
            if (count($list) >= self::LIMIT) {
                break;
            }
        }
        return ['concern' => 'attendance', 'window_days' => $days, 'students' => $list, 'max_listed' => self::LIMIT];
    }
}
