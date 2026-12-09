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
 * Who is asking the AI Assistant, and which data scope does that role get.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Resolves the asking user's chat role. The role is computed here, in PHP, from the
 * user's real Moodle permissions. It is never read from the browser or from the model.
 *
 * v1 serves students and admins. Teachers and parents are recognised so they get a
 * clear "not available yet" answer instead of silently getting student-level scope.
 */
final class access {

    /** @var string A learner: sees their own data only. */
    public const STUDENT = 'student';

    /** @var string Site admin or institution manager: school-wide, still capability-checked. */
    public const ADMIN = 'admin';

    /** @var string Recognised but not served in this release (teachers, parents). */
    public const UNSERVED = 'unserved';

    /** @var string No access (guest, not logged in, deleted, or no capability). */
    public const NONE = 'none';

    /** @var int */
    private int $userid;

    /** @var string */
    private string $role;

    /**
     * Constructor (use for_user()).
     *
     * @param int $userid
     * @param string $role
     */
    private function __construct(int $userid, string $role) {
        $this->userid = $userid;
        $this->role = $role;
    }

    /**
     * Resolve the chat role for a user.
     *
     * @param \stdClass $user A full user record (id, deleted, suspended).
     * @return self
     */
    public static function for_user(\stdClass $user): self {
        global $DB;

        $userid = (int) ($user->id ?? 0);
        if ($userid <= 0 || isguestuser($user) || !empty($user->deleted) || !empty($user->suspended)) {
            return new self($userid, self::NONE);
        }

        $system = \context_system::instance();
        if (!has_capability('local/kreck:usechat', $system, $user)) {
            return new self($userid, self::NONE);
        }

        if (is_siteadmin($user) || has_capability('local/kreck:viewinstitution', $system, $user)) {
            return new self($userid, self::ADMIN);
        }

        // Teachers (course-level teacher roles) are not served in v1.
        $teacher = $DB->record_exists_sql(
            "SELECT 1
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid
               JOIN {context} ctx ON ctx.id = ra.contextid
              WHERE ra.userid = :userid
                AND r.archetype IN ('editingteacher', 'teacher')
                AND ctx.contextlevel IN (:course, :module, :cat)",
            ['userid' => $userid, 'course' => CONTEXT_COURSE, 'module' => CONTEXT_MODULE, 'cat' => CONTEXT_COURSECAT]
        );
        if ($teacher) {
            return new self($userid, self::UNSERVED);
        }

        // Parents/guardians (KRECK Parent role in a child's user context, or a synced link) are not
        // served in v1. Without this they would fall through to the student scope.
        if (self::is_parent($userid)) {
            return new self($userid, self::UNSERVED);
        }

        return new self($userid, self::STUDENT);
    }

    /**
     * Is this user a parent/guardian of anyone?
     *
     * @param int $userid
     * @return bool
     */
    private static function is_parent(int $userid): bool {
        global $DB;

        if ($DB->get_manager()->table_exists('local_kreck_parentlink')
                && $DB->record_exists('local_kreck_parentlink', ['parentuserid' => $userid])) {
            return true;
        }
        $parentroleid = (int) get_config('local_kreck', 'parentroleid');
        if ($parentroleid > 0) {
            return $DB->record_exists_sql(
                "SELECT 1
                   FROM {role_assignments} ra
                   JOIN {context} ctx ON ctx.id = ra.contextid
                  WHERE ra.userid = :userid AND ra.roleid = :roleid AND ctx.contextlevel = :level",
                ['userid' => $userid, 'roleid' => $parentroleid, 'level' => CONTEXT_USER]
            );
        }
        return false;
    }

    /**
     * The resolved role.
     *
     * @return string
     */
    public function role(): string {
        return $this->role;
    }

    /**
     * The asking user's id. Tools read data for this user, never for a model-supplied id.
     *
     * @return int
     */
    public function userid(): int {
        return $this->userid;
    }

    /**
     * Whether this role gets answers in this release.
     *
     * @return bool
     */
    public function is_served(): bool {
        return $this->role === self::STUDENT || $this->role === self::ADMIN;
    }

    /**
     * Whether this is an institution/admin asker.
     *
     * @return bool
     */
    public function is_admin(): bool {
        return $this->role === self::ADMIN;
    }

    /**
     * May this asker see fee information? Admins yes; students only if the site allows it.
     *
     * @return bool
     */
    public function can_see_fees(): bool {
        if ($this->role === self::ADMIN) {
            return true;
        }
        return $this->role === self::STUDENT && !empty(get_config('local_kreck', 'chatstudentsseefees'));
    }
}
