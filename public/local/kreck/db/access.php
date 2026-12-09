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
 * KRECK MicroLearn capabilities.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // View KRECK data for learners you are allowed to see (learner self, teacher's
    // class, parent's child, institution's school). Access scoping is enforced in code.
    'local/kreck:view' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'student' => CAP_ALLOW,
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
    ],

    // Create or update KRECK records (attendance, fees, streaks). Used by the
    // sync web service and by institution staff.
    'local/kreck:manage' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'riskbitmask' => RISK_DATALOSS,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],

    // View the whole-school roll-up (institution analytics).
    'local/kreck:viewinstitution' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],

    // View a specific learner's KRECK summary + fees. Checked in the CHILD's
    // user context, so a parent/guardian granted this (via the kreckparent role
    // assigned in their child's user context) sees only their own children.
    // No stock archetype has it; it is granted on the kreckparent role created
    // by the plugin's install/upgrade (see classes/parentrole.php).
    'local/kreck:viewchild' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_USER,
        'archetypes' => [],
    ],

    // Data & Backups: configure schedules and destinations, run, and download database/file copies.
    // Granted to nobody by archetype: site administrators have it implicitly; a role must be given it deliberately.
    'local/kreck:managebackups' => [
        'captype' => 'write',
        'riskbitmask' => RISK_PERSONAL | RISK_CONFIG | RISK_XSS,
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Use the KRECK AI Assistant (chat). Which data it may reveal is decided in code per role,
    // not by this capability: it only controls who sees the assistant at all.
    'local/kreck:usechat' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        // Held at system level by every logged-in user (students hold their role in course contexts,
        // so a 'student' default would never reach them here). The chat role gate in
        // classes/chat/access.php decides what each person actually gets.
        'archetypes' => [
            'user' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
    ],
];
