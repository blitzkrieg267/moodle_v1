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
 * Tests for when the assistant launcher is added to a page.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use core_ai\manager;
use local_kreck\tests\fake_ai_manager;

defined('MOODLE_INTERNAL') || die();

#[\PHPUnit\Framework\Attributes\CoversClass(\local_kreck\chat\ui::class)]
final class ui_test extends \advanced_testcase {

    /** @var fake_ai_manager */
    private fake_ai_manager $ai;

    /**
     * Enable chat with a fake provider and a plain page.
     */
    private function setup_chat(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        set_config('chatenabled', 1, 'local_kreck');
        $this->ai = new fake_ai_manager($DB);
        \core\di::set(manager::class, $this->ai);
        $PAGE->set_url('/my/');
        $PAGE->set_context(\context_system::instance());
        $PAGE->set_pagelayout('standard');
    }

    /**
     * Create a student enrolled in a course and log them in.
     *
     * @return \stdClass
     */
    private function student(): \stdClass {
        $student = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        return $student;
    }

    public function test_shown_to_a_student_on_a_normal_page(): void {
        $this->setup_chat();
        $this->student();
        $this->assertTrue(ui::is_eligible());
    }

    public function test_shown_to_an_admin(): void {
        $this->setup_chat();
        $this->setAdminUser();
        $this->assertTrue(ui::is_eligible());
    }

    public function test_hidden_when_switched_off(): void {
        $this->setup_chat();
        $this->student();
        set_config('chatenabled', 0, 'local_kreck');
        $this->assertFalse(ui::is_eligible());
    }

    public function test_hidden_without_an_ai_provider(): void {
        $this->setup_chat();
        $this->student();
        $this->ai->available = false;
        $this->assertFalse(ui::is_eligible());
    }

    public function test_hidden_for_guests_and_logged_out(): void {
        $this->setup_chat();
        $this->setGuestUser();
        $this->assertFalse(ui::is_eligible());
        $this->setUser(0);
        $this->assertFalse(ui::is_eligible());
    }

    public function test_hidden_for_roles_not_served_yet(): void {
        $this->setup_chat();
        $teacher = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');
        $this->setUser($teacher);
        $this->assertFalse(ui::is_eligible());
    }

    public function test_hidden_without_the_capability(): void {
        $this->setup_chat();
        $this->student();
        $userrole = \get_archetype_roles('user');
        foreach ($userrole as $role) {
            assign_capability('local/kreck:usechat', CAP_PROHIBIT, $role->id, \context_system::instance()->id, true);
        }
        $this->assertFalse(ui::is_eligible());
    }

    public function test_hidden_on_login_print_and_embedded_layouts(): void {
        global $PAGE;
        $this->setup_chat();
        $this->student();
        foreach (['login', 'print', 'embedded', 'popup', 'maintenance', 'redirect', 'secure'] as $layout) {
            $PAGE->set_pagelayout($layout);
            $this->assertFalse(ui::is_eligible(), $layout);
        }
        $PAGE->set_pagelayout('standard');
        $this->assertTrue(ui::is_eligible());
    }

    public function test_never_added_to_cli_requests(): void {
        $this->setup_chat();
        $this->student();
        // PHPUnit runs as a CLI script, so the full check is false even though the page is eligible.
        $this->assertTrue(ui::is_eligible());
        $this->assertFalse(ui::should_show());
    }
}
