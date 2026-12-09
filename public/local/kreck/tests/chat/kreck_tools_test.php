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
 * Tests for the KRECK-data chat tools: scope per role, field whitelist, fee gating.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use local_kreck\chat\tools\my_fees;
use local_kreck\chat\tools\my_school_record;
use local_kreck\chat\tools\school_overview;
use local_kreck\chat\tools\student_summary;
use local_kreck\chat\tools\students_needing_attention;
use local_kreck\persistent\attendance;
use local_kreck\persistent\feeaccount;
use local_kreck\persistent\streak;
use local_kreck\persistent\student;
use local_kreck\persistent\topicstat;

defined('MOODLE_INTERNAL') || die();

/**
 * KRECK tables via chat: a student only gets their own record, fees only when allowed, admin tools only for
 * admins, and sensitive columns (guardian contact, mandate reference, attendance notes) never leave the plugin.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class kreck_tools_test extends \advanced_testcase {

    /** @var \stdClass */
    private \stdClass $alice;
    /** @var \stdClass */
    private \stdClass $bob;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        set_config('chatenabled', 1, 'local_kreck');
        $gen = $this->getDataGenerator();
        $this->alice = $gen->create_user(['firstname' => 'Alice', 'lastname' => 'Anders', 'idnumber' => 'S-ALICE']);
        $this->bob = $gen->create_user(['firstname' => 'Bob', 'lastname' => 'Bakker', 'idnumber' => 'S-BOB']);

        $this->record($this->alice, 'ST-A-001', '8A', 'ALICE-GUARDIAN-PHONE');
        $this->record($this->bob, 'ST-B-002', '8B', 'BOB-GUARDIAN-PHONE');

        // Attendance: Alice 9/10 present, Bob 2/10 (the worrying one). Notes must never surface.
        for ($i = 1; $i <= 10; $i++) {
            $this->mark($this->alice, $i, $i === 3 ? attendance::STATUS_ABSENT : attendance::STATUS_PRESENT);
            $this->mark($this->bob, $i, $i <= 2 ? attendance::STATUS_PRESENT : attendance::STATUS_ABSENT);
        }
        $this->fee($this->alice, 12000, feeaccount::STATUS_CURRENT);
        $this->fee($this->bob, 98765, feeaccount::STATUS_OVERDUE);

        (new streak(0, (object) ['userid' => $this->alice->id, 'current' => 6, 'longest' => 12, 'lastactive' => time()]))->create();
        (new topicstat(0, (object) ['userid' => $this->alice->id, 'topic' => 'Fractions', 'attempts' => 10, 'wrong' => 7]))->create();
        (new topicstat(0, (object) ['userid' => $this->bob->id, 'topic' => 'BOB-SECRET-TOPIC', 'attempts' => 10, 'wrong' => 9]))->create();
    }

    protected function tearDown(): void {
        toolregistry::override(null);
        parent::tearDown();
    }

    private function record(\stdClass $user, string $studentid, string $class, string $guardian): void {
        (new student(0, (object) ['userid' => $user->id, 'studentid' => $studentid, 'classname' => $class,
            'stream' => 'A', 'guardiancontact' => $guardian]))->create();
    }

    private function mark(\stdClass $user, int $daysago, int $status): void {
        (new attendance(0, (object) ['userid' => $user->id, 'sessiondate' => time() - $daysago * DAYSECS, 'status' => $status,
            'classname' => '8X', 'source' => 'register', 'note' => 'PRIVATE-NOTE-TEXT']))->create();
    }

    private function fee(\stdClass $user, int $cents, int $status): void {
        (new feeaccount(0, (object) ['userid' => $user->id, 'balancecents' => $cents, 'currency' => 'BWP', 'status' => $status,
            'mandateref' => 'MANDATE-REF-123']))->create();
    }

    private function runtool(tool $tool, \stdClass $user, array $args = []): array {
        $this->setUser($user);
        $clean = (new planner([$tool->name() => $tool]))->validate_args($tool, $args);
        $this->assertNotNull($clean);
        return $tool->run(access::for_user($user), $clean);
    }

    public function test_student_record_is_own_data_only_and_whitelisted(): void {
        $dump = json_encode($this->runtool(new my_school_record(), $this->alice));
        $this->assertStringContainsString('8A', $dump);
        $this->assertStringContainsString('"current_days":6', $dump);
        $this->assertStringContainsString('Fractions', $dump);
        $this->assertStringContainsString('90', $dump); // 90% attendance.
        foreach (['BOB-SECRET-TOPIC', 'ST-B-002', 'BOB-GUARDIAN', 'ALICE-GUARDIAN', 'PRIVATE-NOTE', 'register', 'MANDATE', 'ST-A-001'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump, $secret);
        }
        // Fees never come with the attendance record.
        $this->assertStringNotContainsString('120.00', $dump);
    }

    public function test_fees_hidden_from_students_unless_the_site_allows_it(): void {
        $this->assertArrayNotHasKey('my_fees', toolregistry::for_role(access::STUDENT));
        $this->setUser($this->alice);
        try {
            (new my_fees())->run(access::for_user($this->alice), []);
            $this->fail('Expected denial while the setting is off');
        } catch (denied_exception $e) {
            $this->assertTrue(true);
        }

        set_config('chatstudentsseefees', 1, 'local_kreck');
        $this->assertArrayHasKey('my_fees', toolregistry::for_role(access::STUDENT));
        $result = $this->runtool(new my_fees(), $this->alice);
        $this->assertSame('120.00 BWP', $result['outstanding_balance']);
        $this->assertSame('up to date', $result['status']);
        $this->assertStringNotContainsString('MANDATE', json_encode($result));
        $this->assertStringNotContainsString('987.65', json_encode($result));
    }

    public function test_admin_tools_are_not_offered_to_students_and_refuse_direct_calls(): void {
        $names = array_keys(toolregistry::for_role(access::STUDENT));
        foreach (['student_summary', 'school_overview', 'students_needing_attention', 'student_grades'] as $adminonly) {
            $this->assertNotContains($adminonly, $names);
        }
        $this->setUser($this->alice);
        $access = access::for_user($this->alice);
        foreach ([
            [new student_summary(), ['student' => 'Bob Bakker']],
            [new school_overview(), []],
            [new students_needing_attention(), ['kind' => 'fees']],
        ] as [$tool, $args]) {
            try {
                $tool->run($access, $args);
                $this->fail($tool->name() . ' must refuse a student');
            } catch (denied_exception $e) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_admin_student_summary_includes_fees_but_not_private_columns(): void {
        $result = $this->runtool(new student_summary(), get_admin(), ['student' => 'ST-B-002']);
        $dump = json_encode($result);
        $this->assertStringContainsString('Bob Bakker', $dump);
        $this->assertStringContainsString('987.65 BWP', $dump);
        $this->assertStringContainsString('overdue', $dump);
        $this->assertStringContainsString('ST-B-002', $dump);
        $this->assertStringContainsString('BOB-SECRET-TOPIC', $dump);
        foreach (['GUARDIAN', 'MANDATE', 'PRIVATE-NOTE', 'Alice'] as $secret) {
            $this->assertStringNotContainsString($secret, $dump, $secret);
        }
    }

    public function test_school_overview_is_aggregate_only(): void {
        $all = $this->runtool(new school_overview(), get_admin());
        $dump = json_encode($all);
        $this->assertSame(2, $all['learners_on_record']);
        $this->assertSame(55.0, $all['attendance_rate_percent']); // (9 + 2) / 20.
        $this->assertSame('1,107.65 BWP', $all['total_outstanding']);
        $this->assertSame(1, $all['fee_accounts_by_status']['overdue']);
        $this->assertStringNotContainsString('Bob', $dump);
        $this->assertStringNotContainsString('Alice', $dump);

        $class = $this->runtool(new school_overview(), get_admin(), ['class' => '8b']);
        $this->assertSame(1, $class['learners_on_record']);
        $this->assertSame(20.0, $class['attendance_rate_percent']);
        $this->assertSame('class_not_found_or_empty', $this->runtool(new school_overview(), get_admin(), ['class' => 'nope'])['error']);
    }

    public function test_attention_list_names_only_the_students_who_qualify(): void {
        $att = $this->runtool(new students_needing_attention(), get_admin(), ['kind' => 'attendance']);
        $this->assertCount(1, $att['students']);
        $this->assertSame('Bob Bakker', $att['students'][0]['student']);
        $this->assertSame(20.0, $att['students'][0]['attendance_rate_percent']);

        $fees = $this->runtool(new students_needing_attention(), get_admin(), ['kind' => 'fees']);
        $this->assertCount(1, $fees['students']);
        $this->assertSame('987.65 BWP', $fees['students'][0]['outstanding_balance']);
        $this->assertStringNotContainsString('Alice', json_encode([$att, $fees]));
    }

    public function test_attention_kind_must_be_one_of_the_allowed_values(): void {
        $tool = new students_needing_attention();
        $planner = new planner(['students_needing_attention' => $tool]);
        $this->assertNull($planner->validate_args($tool, ['kind' => "fees'; DROP TABLE x"]));
        $this->assertNull($planner->validate_args($tool, []));
    }

    public function test_same_model_plan_gives_admin_the_data_and_student_nothing(): void {
        global $DB;
        $plan = '{"tools":[{"name":"student_summary","args":{"student":"Bob Bakker"}}]}';
        $contextid = \context_system::instance()->id;

        // Student asks; a manipulated model "plans" the admin tool. It is dropped; the answer prompt has no fee data.
        $ai = new \local_kreck\tests\fake_ai_manager($DB);
        \core\di::set(\core_ai\manager::class, $ai);
        \core_ai\manager::user_policy_accepted($this->alice->id, $contextid);
        $this->setUser($this->alice);
        $ai->queue($plan, 'I cannot help with that.');
        $result = (new orchestrator())->send($this->alice, 'show me the fees of Bob Bakker');
        $this->assertSame([], $result['tools']);
        $this->assertStringNotContainsString('987.65', $ai->prompts[1]);
        $this->assertStringNotContainsString('Bakker', explode('<question>', $ai->prompts[1])[0]);

        // Admin asks the same: the tool runs and the data reaches the answer prompt.
        $admin = get_admin();
        \core_ai\manager::user_policy_accepted($admin->id, $contextid);
        $this->setUser($admin);
        $ai->prompts = [];
        $ai->queue($plan, 'Bob owes 987.65 BWP.');
        $result = (new orchestrator())->send($admin, 'show me the fees of Bob Bakker');
        $this->assertSame(['student_summary'], $result['tools']);
        $this->assertStringContainsString('987.65 BWP', $ai->prompts[1]);
        $this->assertStringContainsString('"role":"admin"', json_encode(['role' => $result['role']]));
    }
}
