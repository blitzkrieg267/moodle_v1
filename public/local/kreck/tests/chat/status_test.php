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
 * Tests for the readiness checklist.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use core_ai\manager;
use local_kreck\tests\fake_ai_manager;

defined('MOODLE_INTERNAL') || die();

#[\PHPUnit\Framework\Attributes\CoversClass(\local_kreck\chat\status::class)]
final class status_test extends \advanced_testcase {

    /**
     * Results keyed by the check's position: enabled, provider, hook, capability, role.
     *
     * @param bool $available
     * @return bool[]
     */
    private function oks(bool $available): array {
        global $DB;
        $ai = new fake_ai_manager($DB);
        $ai->available = $available;
        \core\di::set(manager::class, $ai);
        return array_column(status::checks(), 'ok');
    }

    public function test_all_green_when_set_up(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('chatenabled', 1, 'local_kreck');
        $oks = $this->oks(true);
        $this->assertSame([true, true, true, true, true], $oks);
    }

    public function test_red_when_switched_off_or_no_provider(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        set_config('chatenabled', 0, 'local_kreck');
        $oks = $this->oks(false);
        $this->assertFalse($oks[0]);
        $this->assertFalse($oks[1]);
        // Every red item explains how to fix it.
        foreach (status::checks() as $check) {
            $this->assertSame($check['ok'], $check['hint'] === '');
        }
        $this->assertStringContainsString('text-danger', status::html());
    }

    public function test_red_when_capability_removed_from_ordinary_users(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $roleid = $DB->get_field('role', 'id', ['archetype' => 'user'], IGNORE_MULTIPLE);
        assign_capability('local/kreck:usechat', CAP_PREVENT, $roleid, \context_system::instance()->id, true);
        $this->assertFalse($this->oks(true)[3]);
    }
}
