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
 * End-to-end tests for one chat turn with a scripted AI provider.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use core_ai\manager;
use local_kreck\tests\fake_ai_manager;

defined('MOODLE_INTERNAL') || die();

#[\PHPUnit\Framework\Attributes\CoversClass(\local_kreck\chat\orchestrator::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\local_kreck\chat\access::class)]
final class orchestrator_test extends \advanced_testcase {

    /** @var fake_ai_manager */
    private fake_ai_manager $ai;

    /**
     * Enable chat, install the fake provider and accept the AI policy for a user.
     *
     * @param \stdClass|null $accept User who accepts the policy.
     */
    private function setup_chat(?\stdClass $accept = null): void {
        global $DB;
        $this->resetAfterTest();
        set_config('chatenabled', 1, 'local_kreck');
        $this->ai = new fake_ai_manager($DB);
        \core\di::set(manager::class, $this->ai);
        toolregistry::override(null);
        if ($accept) {
            manager::user_policy_accepted($accept->id, \context_system::instance()->id);
        }
    }

    protected function tearDown(): void {
        toolregistry::override(null);
        parent::tearDown();
    }

    /**
     * Create a student user enrolled in one course, logged in.
     *
     * @param string $course shortname
     * @return \stdClass
     */
    private function student(string $shortname = 'MATH1'): \stdClass {
        $student = $this->getDataGenerator()->create_user(['firstname' => 'Thabo']);
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Mathematics 1', 'shortname' => $shortname]);
        $this->getDataGenerator()->enrol_user($student->id, $course->id, 'student');
        $this->setUser($student);
        return $student;
    }

    public function test_disabled_site_refuses_before_any_ai_call(): void {
        $student = $this->student();
        $this->setup_chat($student);
        set_config('chatenabled', 0, 'local_kreck');
        $result = (new orchestrator())->send($student, 'hello there');
        $this->assertSame('disabled', $result['error']);
        $this->assertSame([], $this->ai->prompts);
    }

    /**
     * Let every logged-in user see the assistant (an admin granting usechat to "Authenticated user").
     */
    private function grant_usechat_to_everyone(): void {
        global $DB;
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        assign_capability('local/kreck:usechat', CAP_ALLOW, $roleid, \context_system::instance()->id, true);
    }

    public function test_teachers_and_parents_are_not_served_yet(): void {
        $this->setup_chat();
        $this->grant_usechat_to_everyone();

        $teacher = $this->getDataGenerator()->create_user();
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, 'editingteacher');

        $parent = $this->getDataGenerator()->create_user();
        $child = $this->getDataGenerator()->create_user();
        $parentroleid = \local_kreck\parentrole::ensure();
        role_assign($parentroleid, $parent->id, \context_user::instance($child->id)->id);

        foreach ([$teacher, $parent] as $user) {
            manager::user_policy_accepted($user->id, \context_system::instance()->id);
            $this->setUser($user);
            $this->assertSame(access::UNSERVED, access::for_user($user)->role());
            $result = (new orchestrator())->send($user, 'show me my classes');
            $this->assertSame('role', $result['error']);
        }
        $this->assertSame([], $this->ai->prompts);
        // The child, as a plain student, is served.
        $this->assertSame(access::STUDENT, access::for_user($child)->role());
    }

    public function test_no_provider_and_policy_not_accepted(): void {
        $student = $this->student();
        $this->setup_chat(null);
        $this->ai->available = false;
        $this->assertSame('noai', (new orchestrator())->send($student, 'my courses?')['error']);

        $this->ai->available = true;
        $this->assertSame('policy', (new orchestrator())->send($student, 'my courses?')['error']);
        $this->assertSame([], $this->ai->prompts);
    }

    public function test_happy_path_runs_tool_in_php_and_keeps_session_history(): void {
        $student = $this->student();
        $this->setup_chat($student);
        $this->ai->queue('{"tools":[{"name":"my_courses","args":{}}]}', 'You are in Mathematics 1.');

        $sink = $this->redirectEvents();
        $result = (new orchestrator())->send($student, 'What courses am I in?');
        $events = $sink->get_events();

        $this->assertTrue($result['success']);
        $this->assertSame('You are in Mathematics 1.', $result['reply']);
        $this->assertSame(['my_courses'], $result['tools']);
        $this->assertCount(2, $this->ai->prompts);
        // Step 2 prompt carries the looked-up data and the rules, and the user's first name.
        $this->assertStringContainsString('Mathematics 1', $this->ai->prompts[1]);
        $this->assertStringContainsString('<rules>', $this->ai->prompts[1]);
        $this->assertStringContainsString('Thabo', $this->ai->prompts[1]);

        $this->assertCount(1, orchestrator::history());

        $answered = array_values(array_filter($events, fn($e) => $e instanceof \local_kreck\event\chat_answered));
        $this->assertCount(1, $answered);
        $this->assertSame('student', $answered[0]->other['role']);
        // The event records metadata only, never the question or the answer.
        $this->assertStringNotContainsString('What courses', json_encode($answered[0]->other));
        $this->assertStringNotContainsString('Mathematics', json_encode($answered[0]->other));

        orchestrator::clear();
        $this->assertSame([], orchestrator::history());
    }

    public function test_smalltalk_skips_planner_and_data(): void {
        $student = $this->student();
        $this->setup_chat($student);
        $this->ai->queue('Hello Thabo!');
        $result = (new orchestrator())->send($student, 'hi!');
        $this->assertTrue($result['success']);
        $this->assertCount(1, $this->ai->prompts);
        $this->assertStringContainsString('no data was looked up', $this->ai->prompts[0]);
    }

    public function test_unusable_planner_output_falls_back_to_keywords(): void {
        $student = $this->student();
        $this->setup_chat($student);
        $this->ai->queue('lol no json', 'ok');
        $result = (new orchestrator())->send($student, 'which courses do I have?');
        $this->assertSame(['my_courses'], $result['tools']);
        $this->assertStringContainsString('Mathematics 1', $this->ai->prompts[1]);
    }

    public function test_model_cannot_use_tools_outside_the_role_or_other_users(): void {
        $student = $this->student();
        $other = $this->getDataGenerator()->create_user();
        $secret = $this->getDataGenerator()->create_course(['fullname' => 'SecretCourseXYZ']);
        $this->getDataGenerator()->enrol_user($other->id, $secret->id, 'student');
        $this->setUser($student);
        $this->setup_chat($student);

        toolregistry::override([
            new tools\my_courses(),
            new class implements tool {
                public function name(): string {
                    return 'admin_only';
                }
                public function description(): string {
                    return 'x';
                }
                public function roles(): array {
                    return [access::ADMIN];
                }
                public function args(): array {
                    return [];
                }
                public function keywords(): array {
                    return ['admin only'];
                }
                public function run(access $access, array $args): array {
                    return ['leak' => 'SHOULD-NOT-APPEAR'];
                }
            },
        ]);
        $this->ai->queue(
            '{"tools":[{"name":"admin_only"},{"name":"my_courses","args":{"userid":' . $other->id . '}}]}',
            'done'
        );
        $result = (new orchestrator())->send($student, 'show everything about ' . $other->id);
        $this->assertSame(['my_courses'], $result['tools']);
        $this->assertStringNotContainsString('SHOULD-NOT-APPEAR', $this->ai->prompts[1]);
        $this->assertStringNotContainsString('SecretCourseXYZ', $this->ai->prompts[1]);
    }

    public function test_tool_denial_and_failure_become_neutral_results(): void {
        $student = $this->student();
        $this->setup_chat($student);
        toolregistry::override([
            new class implements tool {
                public function name(): string {
                    return 'deny_me';
                }
                public function description(): string {
                    return 'x';
                }
                public function roles(): array {
                    return [access::STUDENT];
                }
                public function args(): array {
                    return [];
                }
                public function keywords(): array {
                    return [];
                }
                public function run(access $access, array $args): array {
                    throw new denied_exception('private reason: grade of user 99 is 12%');
                }
            },
        ]);
        $this->ai->queue('{"tools":[{"name":"deny_me"}]}', 'Sorry, I cannot share that.');
        $result = (new orchestrator())->send($student, 'grades of someone');
        $this->assertTrue($result['success']);
        $this->assertStringContainsString('not_permitted', $this->ai->prompts[1]);
        // The reason inside the exception never reaches the model.
        $this->assertStringNotContainsString('12%', $this->ai->prompts[1]);
    }

    public function test_provider_failure_returns_aifail_without_leaking_provider_text(): void {
        $student = $this->student();
        $this->setup_chat($student);
        $this->ai->queue(false, false);
        $result = (new orchestrator())->send($student, 'which courses do I have?');
        $this->assertFalse($result['success']);
        $this->assertSame('aifail', $result['error']);
        $this->assertSame('', $result['reply']);
        $this->assertSame([], orchestrator::history());
    }

    public function test_hourly_limit(): void {
        $student = $this->student();
        $this->setup_chat($student);
        set_config('chatratelimit', 2, 'local_kreck');
        $this->ai->queue('a', 'b', 'c');
        $this->assertTrue((new orchestrator())->send($student, 'hi')['success']);
        $this->assertTrue((new orchestrator())->send($student, 'hello')['success']);
        $this->assertSame('throttled', (new orchestrator())->send($student, 'hey')['error']);
    }

    public function test_message_length_and_empty(): void {
        $student = $this->student();
        $this->setup_chat($student);
        $this->assertSame('empty', (new orchestrator())->send($student, "   \n ")['error']);
        $this->assertSame('toolong', (new orchestrator())->send($student, str_repeat('a', 1001))['error']);
    }

    public function test_history_is_capped(): void {
        $student = $this->student();
        $this->setup_chat($student);
        set_config('chatmaxturns', 2, 'local_kreck');
        $this->ai->queue('1', '2', '3');
        foreach (['hi', 'hello', 'hey'] as $m) {
            (new orchestrator())->send($student, $m);
        }
        $history = orchestrator::history();
        $this->assertCount(2, $history);
        $this->assertSame('hello', $history[0]['q']);
    }

    public function test_admin_role_resolution(): void {
        $this->resetAfterTest();
        $admin = get_admin();
        $this->assertSame(access::ADMIN, access::for_user($admin)->role());
        $this->assertTrue(access::for_user($admin)->can_see_fees());

        $student = $this->student();
        $this->assertSame(access::STUDENT, access::for_user($student)->role());
        $this->assertFalse(access::for_user($student)->can_see_fees());
        set_config('chatstudentsseefees', 1, 'local_kreck');
        $this->assertTrue(access::for_user($student)->can_see_fees());

        $this->assertSame(access::NONE, access::for_user(guest_user())->role());
    }
}
