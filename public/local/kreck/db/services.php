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
 * KRECK MicroLearn external (web service) functions.
 *
 * These are the Layer-1 <-> app bridge: the KRECK school system pushes the
 * daily register and fee updates in, and the mobile app reads the learner
 * summary out, all against the one shared student record.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_kreck_get_learner_summary' => [
        'classname'   => 'local_kreck\\external\\get_learner_summary',
        'methodname'  => 'execute',
        'description' => 'Return a learner\'s KRECK summary: student ID, attendance, fee balance, streak and struggle topics.',
        'type'        => 'read',
        'ajax'        => true,
        'capabilities' => 'local/kreck:view',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_ingest_attendance' => [
        'classname'   => 'local_kreck\\external\\ingest_attendance',
        'methodname'  => 'execute',
        'description' => 'Record (or update) an attendance mark for a learner on a given day. Used by the KRECK register sync.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_ingest_fees' => [
        'classname'   => 'local_kreck\\external\\ingest_fees',
        'methodname'  => 'execute',
        'description' => 'Record (or update) a learner\'s fee balance and debit-order status. Used by the KRECK fees sync.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_ingest_streak' => [
        'classname'   => 'local_kreck\\external\\ingest_streak',
        'methodname'  => 'execute',
        'description' => 'Record (or update) a learner\'s app-engagement streak. Used by the KRECK app attendance feed.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_ingest_topicstat' => [
        'classname'   => 'local_kreck\\external\\ingest_topicstat',
        'methodname'  => 'execute',
        'description' => 'Record (or update) per-topic attempt/wrong counts for a learner (struggle analytics).',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_sync_events' => [
        'classname'   => 'local_kreck\\external\\sync_events',
        'methodname'  => 'execute',
        'description' => 'Apply a batch of SMS calendar events (upsert/delete) to equivalent LMS calendar events, idempotently, keeping audience and labels.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_sync_manifest' => [
        'classname'   => 'local_kreck\\external\\sync_manifest',
        'methodname'  => 'execute',
        'description' => 'Preflight or provision a versioned SMS institution manifest idempotently.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_ping' => [
        'classname'   => 'local_kreck\\external\\ping',
        'methodname'  => 'execute',
        'description' => 'Check authenticated connectivity from SMS to LMS.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_set_webhook_secret' => [
        'classname'   => 'local_kreck\\external\\set_webhook_secret',
        'methodname'  => 'execute',
        'description' => 'Store the shared webhook signing secret (and optionally the SMS webhook URL) pushed by the paired KRECK SMS.',
        'type'        => 'write',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],
    'local_kreck_get_student_marks' => [
        'classname'   => 'local_kreck\\external\\get_student_marks',
        'methodname'  => 'execute',
        'description' => 'Return a student\'s complete gradebook (all courses and grade items) so the KRECK SMS can pull marks live instead of importing an export.',
        'type'        => 'read',
        'ajax'        => false,
        'capabilities' => 'local/kreck:manage',
        'services'    => ['local_kreck_service'],
    ],

    // AI Assistant: session-only chat. 'services' is empty on purpose so it can be called only
    // from a logged-in browser session (core ajax + sesskey), never with a web service token.
    'local_kreck_chat_send' => [
        'classname'   => 'local_kreck\\external\\chat_send',
        'methodname'  => 'execute',
        'description' => 'Send a message to the KRECK AI Assistant and get its role-scoped answer.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
        'capabilities' => 'local/kreck:usechat',
        'services'    => [],
    ],
    'local_kreck_chat_clear' => [
        'classname'   => 'local_kreck\\external\\chat_clear',
        'methodname'  => 'execute',
        'description' => 'Clear the current KRECK AI Assistant conversation.',
        'type'        => 'write',
        'ajax'        => true,
        'loginrequired' => true,
        'capabilities' => 'local/kreck:usechat',
        'services'    => [],
    ],
];

$services = [
    'KRECK MicroLearn data service' => [
        'shortname'      => 'local_kreck_service',
        'functions'      => [
            'local_kreck_get_learner_summary',
            'local_kreck_ingest_attendance',
            'local_kreck_ingest_fees',
            'local_kreck_ingest_streak',
            'local_kreck_ingest_topicstat',
            'local_kreck_sync_manifest',
            'local_kreck_ping',
            'local_kreck_set_webhook_secret',
            'local_kreck_get_student_marks',
            'local_kreck_sync_events',
        ],
        'restrictedusers' => 1,
        'enabled'         => 0,
        'downloadfiles'   => 0,
        'uploadfiles'     => 0,
    ],
];
