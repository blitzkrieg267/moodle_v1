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
 * Whitelisted, human-readable views of the KRECK tables (attendance, streak, fees, struggle topics) for chat tools.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use local_kreck\api;
use local_kreck\persistent\attendance;
use local_kreck\persistent\feeaccount;

defined('MOODLE_INTERNAL') || die();

/**
 * Builds the pieces of a learner's KRECK record that chat tools may return. Only named fields leave this
 * class. Never exposed: guardian contact details, debit-order mandate reference, attendance notes/sources.
 * Callers must already have authorised access to the learner.
 */
final class kreckdata {

    /**
     * Human label for a fee status.
     *
     * @param int $status feeaccount::STATUS_*
     * @return string
     */
    public static function fee_status_label(int $status): string {
        return match ($status) {
            feeaccount::STATUS_OVERDUE => 'overdue',
            feeaccount::STATUS_PAID => 'paid in full',
            feeaccount::STATUS_FAILED => 'debit order failed',
            default => 'up to date',
        };
    }

    /**
     * Class, stream and (optionally) student number.
     *
     * @param array $summary From api::get_learner_summary().
     * @param bool $withstudentid
     * @return array
     */
    public static function profile(array $summary, bool $withstudentid): array {
        $student = $summary['student'];
        $out = array_filter([
            'class' => $student['classname'] ?? null,
            'stream' => $student['stream'] ?? null,
        ], fn($v) => $v !== null && $v !== '');
        if ($withstudentid && !empty($student['studentid'])) {
            $out['student_id'] = $student['studentid'];
        }
        return $out;
    }

    /**
     * Attendance over a window, with the most recent absences.
     *
     * @param int $userid
     * @param int $days
     * @return array
     */
    public static function attendance(int $userid, int $days): array {
        global $DB;

        $summary = api::get_learner_summary($userid, $days);
        $block = $summary['attendance'];

        $since = time() - $days * DAYSECS;
        $rows = $DB->get_records_select(
            attendance::TABLE,
            'userid = :u AND sessiondate >= :s',
            ['u' => $userid, 's' => $since],
            'sessiondate DESC',
            'id, sessiondate, status'
        );
        $counts = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
        $absences = [];
        foreach ($rows as $row) {
            switch ((int) $row->status) {
                case attendance::STATUS_PRESENT:
                    $counts['present']++;
                    break;
                case attendance::STATUS_LATE:
                    $counts['late']++;
                    break;
                case attendance::STATUS_EXCUSED:
                    $counts['excused']++;
                    break;
                default:
                    $counts['absent']++;
                    if (count($absences) < 5) {
                        $absences[] = util::day((int) $row->sessiondate);
                    }
            }
        }
        $out = [
            'window_days' => $days,
            'sessions_recorded' => (int) $block['sessions'],
            'attendance_rate_percent' => $block['rate'] === null ? null : round($block['rate'] * 100, 1),
        ] + $counts;
        if ($absences) {
            $out['most_recent_absences'] = $absences;
        }
        return $out;
    }

    /**
     * Engagement streak.
     *
     * @param array $summary From api::get_learner_summary().
     * @return array
     */
    public static function streak(array $summary): array {
        $streak = $summary['streak'];
        $out = ['current_days' => (int) $streak['current'], 'longest_days' => (int) $streak['longest']];
        if (!empty($streak['lastactive'])) {
            $out['last_active'] = util::day((int) $streak['lastactive']);
        }
        return $out;
    }

    /**
     * Topics the learner struggles with most.
     *
     * @param array $summary From api::get_learner_summary().
     * @return array
     */
    public static function struggle(array $summary): array {
        return array_map(fn($t) => [
            'topic' => util::strip((string) $t['topic']),
            'error_rate_percent' => round($t['rate'] * 100, 1),
            'attempts' => (int) $t['attempts'],
        ], $summary['struggletopics']);
    }

    /**
     * Fee position. Includes balance, currency and status only.
     *
     * @param array $summary From api::get_learner_summary().
     * @return array
     */
    public static function fees(array $summary): array {
        $fees = $summary['fees'];
        if (empty($fees['hasaccount'])) {
            return ['has_fee_account' => false];
        }
        return [
            'has_fee_account' => true,
            'outstanding_balance' => number_format((float) $fees['balance'], 2, '.', ',') . ' ' . $fees['currency'],
            'status' => self::fee_status_label((int) $fees['status']),
        ];
    }
}
