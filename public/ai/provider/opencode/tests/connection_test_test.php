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
 * Tests for the "Test this model" check.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\aiactions\generate_text;
use GuzzleHttp\Psr7\Response;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/testcase_helper_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\connection_test::class)]
final class connection_test_test extends \advanced_testcase {
    use testcase_helper_trait;

    /** @var array Request history. */
    private array $history = [];

    /** @var \GuzzleHttp\Handler\MockHandler */
    private $mock;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->history = [];
        ['mock' => $this->mock] = $this->get_mocked_http_client($this->history);
        \cache::make('aiprovider_opencode', 'models')->purge();
    }

    private function run_test(string $model, Response $reply, array $config = []): array {
        $provider = $this->create_provider($config);
        $user = $this->getDataGenerator()->create_user();
        // The chat call comes first; after a failure the model list is read (once, then cached) to see if the model is free.
        $this->mock->append($reply);
        $this->mock->append(new Response(200, [], file_get_contents(self::get_fixture_path('aiprovider_opencode', 'models.json'))));
        return connection_test::run($provider, $model, $user->id);
    }

    private function ok(): Response {
        return new Response(200, [], file_get_contents(self::get_fixture_path('aiprovider_opencode', 'chat_success.json')));
    }

    public function test_success_names_the_model_and_the_reply(): void {
        $result = $this->run_test('glm-5.3-flash', $this->ok());
        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('glm-5.3-flash', $result['message']);
        $this->assertStringContainsString('Hello from OpenCode.', $result['message']);

        $request = $this->history[0]['request'];
        $body = json_decode((string) $request->getBody());
        $this->assertSame('glm-5.3-flash', $body->model);
        $this->assertSame(64, $body->max_tokens);
        $this->assertCount(1, $body->messages);
    }

    public function test_the_test_ignores_the_instance_rate_limits(): void {
        $result = $this->run_test('glm-5.3-flash', $this->ok(), [
            'enableuserratelimit' => true, 'userratelimit' => 1, 'enableglobalratelimit' => true, 'globalratelimit' => 1,
        ]);
        $this->assertTrue($result['ok']);
    }

    public function test_bad_key(): void {
        $result = $this->run_test('glm-5.3-flash', new Response(401, [], '{"error":{"message":"Invalid credential"}}'));
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('rejected the API key', $result['message']);
    }

    public function test_no_credit(): void {
        $result = $this->run_test('glm-5.3-flash', new Response(402, [], '{"error":{"message":"balance"}}'));
        $this->assertStringContainsString('no credit', $result['message']);
    }

    public function test_free_model_refusal_is_explained(): void {
        $result = $this->run_test('big-pickle', new Response(403, [], '{"error":"Forbidden"}'));
        $this->assertFalse($result['ok']);
        $this->assertStringContainsString('free model big-pickle', $result['message']);
        $this->assertStringContainsString('Choose a paid model', $result['message']);
    }

    public function test_free_model_usage_limit_is_explained(): void {
        $result = $this->run_test('big-pickle', new Response(429, [], '{"error":{"message":"Free usage limit reached"}}'));
        $this->assertStringContainsString('free model', $result['message']);
    }

    public function test_paid_model_forbidden_and_rate_limited(): void {
        $result = $this->run_test('claude-haiku-5-5', new Response(403, [], '{"error":"no"}'));
        $this->assertStringContainsString('Models: Request', $result['message']);
        $result = $this->run_test('claude-haiku-5-5', new Response(429, [], '{"error":{"message":"slow"}}'));
        $this->assertStringContainsString('too many requests', $result['message']);
    }

    public function test_unknown_model(): void {
        $result = $this->run_test('no-such-model', new Response(400, [], '{"error":{"message":"Unknown model"}}'));
        $this->assertStringContainsString('no-such-model', $result['message']);
        $this->assertStringContainsString('Check the model ID', $result['message']);
    }

    public function test_empty_model_is_refused_without_a_request(): void {
        $provider = $this->create_provider();
        $result = connection_test::run($provider, '  ', 2);
        $this->assertFalse($result['ok']);
        $this->assertSame([], $this->history);
    }
}
