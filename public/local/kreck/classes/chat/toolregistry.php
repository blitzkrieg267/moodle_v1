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
 * The set of tools the AI Assistant may use, per role.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Registry of chat tools. Tools are offered to the model only if their roles() include the asker's role.
 */
class toolregistry {

    /** @var tool[]|null Test override. */
    private static ?array $override = null;

    /**
     * Tool classes shipped with the plugin.
     *
     * @return string[]
     */
    protected static function classes(): array {
        return [
            tools\my_courses::class,
            tools\find_courses::class,
            tools\course_outline::class,
            tools\my_grades::class,
            tools\student_grades::class,
            tools\due_soon::class,
            tools\upcoming_events::class,
            tools\my_school_record::class,
            tools\my_fees::class,
            tools\student_summary::class,
            tools\school_overview::class,
            tools\students_needing_attention::class,
        ];
    }

    /**
     * Replace the registry contents (tests only). Pass null to restore.
     *
     * @param tool[]|null $tools
     */
    public static function override(?array $tools): void {
        self::$override = $tools;
    }

    /**
     * All tools.
     *
     * @return tool[] keyed by name
     */
    public static function all(): array {
        $out = [];
        $list = self::$override;
        if ($list === null) {
            $list = array_map(fn($class) => new $class(), self::classes());
        }
        foreach ($list as $tool) {
            $out[$tool->name()] = $tool;
        }
        return $out;
    }

    /**
     * Tools a role may use.
     *
     * @param string $role access::STUDENT or access::ADMIN
     * @return tool[] keyed by name
     */
    public static function for_role(string $role): array {
        return array_filter(self::all(), fn(tool $tool) => in_array($role, $tool->roles(), true));
    }
}
