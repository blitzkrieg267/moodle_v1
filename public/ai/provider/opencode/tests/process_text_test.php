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
 * End-to-end tests of text requests against a mocked OpenCode.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\aiactions\explain_text;
use core_ai\aiactions\generate_text;
use core_ai\aiactions\summarise_text;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/testcase_helper_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\process_generate_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\provider::class)]
final class process_text_test extends \advanced_testcase {
    use testcase_helper_trait;

    /** @var array Request/response history of the mocked client. */
    private array $history = [];

    /** @var \GuzzleHttp\Handler\MockHandler */
    private $mock;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->history = [];
        ['mock' => $this->mock] = $this->get_mocked_http_client($this->history);
    }

    /**
     * Run one generate_text request through the real manager.
     *
     * @param string $prompt
     * @return \core_ai\aiactions\responses\response_base
     */
    private function ask(string $prompt = 'Say hi'): \core_ai\aiactions\responses\response_base {
        $user = $this->getDataGenerator()->create_user();
        $action = new generate_text(\context_system::instance()->id, $user->id, $prompt);
        return \core\di::get(\core_ai\manager::class)->process_action($action);
    }

    private function success(?string $body = null): Response {
        return new Response(200, ['Content-Type' => 'application/json'],
            $body ?? file_get_contents(self::get_fixture_path('aiprovider_opencode', 'chat_success.json')));
    }

    public function test_successful_request_through_the_manager(): void {
        $this->create_provider();
        $this->mock->append($this->success());

        $response = $this->ask('Say hi');

        $this->assertTrue($response->get_success());
        $this->assertSame('Hello from OpenCode.', $response->get_response_data()['generatedcontent']);
        $this->assertSame('claude-haiku-5-5', $response->get_response_data()['model']);

        // What was sent to OpenCode.
        $this->assertCount(1, $this->history);
        $request = $this->history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame(
            'https://opencode.ai/inference/openai/v1/chat/completions',
            (string) $request->getUri()
        );
        $this->assertSame('Bearer oc_sk_test', $request->getHeaderLine('Authorization'));
        $this->assertStringStartsWith('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('moodle-aiprovider-opencode/', $request->getHeaderLine('User-Agent'));
        $this->assertMatchesRegularExpression('/^ses_[0-9a-f]{32}$/', $request->getHeaderLine('x-opencode-session'));

        $body = json_decode((string) $request->getBody());
        $this->assertSame(helper::DEFAULTMODEL, $body->model);
        $this->assertSame(helper::DEFAULTMAXTOKENS, $body->max_tokens);
        $this->assertSame('system', $body->messages[0]->role);
        $this->assertSame('user', $body->messages[1]->role);
        $this->assertSame('Say hi', $body->messages[1]->content);
        // The user is a hash, never a name, email or numeric id.
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $body->user);
    }

    public function test_go_plan_uses_the_go_address(): void {
        $this->create_provider(['plan' => helper::PLAN_GO]);
        $this->mock->append($this->success());
        $this->ask();
        $this->assertSame(
            'https://opencode.ai/inference/go/openai/v1/chat/completions',
            (string) $this->history[0]['request']->getUri()
        );
    }

    public function test_custom_model_and_no_system_instruction(): void {
        $this->create_provider([], ['model' => 'glm-5.3-flash', 'maxtokens' => 123, 'systeminstruction' => '']);
        $this->mock->append($this->success());
        $this->ask();
        $body = json_decode((string) $this->history[0]['request']->getBody());
        $this->assertSame('glm-5.3-flash', $body->model);
        $this->assertSame(123, $body->max_tokens);
        $this->assertCount(1, $body->messages);
        $this->assertSame('user', $body->messages[0]->role);
    }

    public function test_reply_given_as_parts_is_joined(): void {
        $this->create_provider();
        $this->mock->append($this->success(json_encode([
            'id' => 'x', 'model' => 'm',
            'choices' => [['message' => ['content' => [['type' => 'text', 'text' => 'One '], ['type' => 'text', 'text' => 'two']]],
                'finish_reason' => 'stop']],
        ])));
        $this->assertSame('One two', $this->ask()->get_response_data()['generatedcontent']);
    }

    public function test_summarise_and_explain_use_the_same_request(): void {
        $manager = \core\di::get(\core_ai\manager::class);
        $this->create_provider([], [], summarise_text::class);
        $this->create_provider([], [], explain_text::class);
        $user = $this->getDataGenerator()->create_user();
        foreach ([summarise_text::class, explain_text::class] as $class) {
            $this->mock->append($this->success());
            $action = new $class(\context_system::instance()->id, $user->id, 'Some text');
            $this->assertTrue($manager->process_action($action)->get_success(), $class);
        }
        $this->assertCount(2, $this->history);
    }

    /**
     * @return array[]
     */
    public static function error_provider(): array {
        return [
            'bad key' => [401, '{"error":{"message":"Invalid API key"}}', 'Invalid API key'],
            'no credit' => [402, '{"error":{"message":"Insufficient balance"}}', 'Add credits'],
            'free model' => [403, '{"error":"Forbidden"}', 'free-tier'],
            'unknown model' => [404, '{"message":"Model not found"}', 'Model not found'],
            'rate limit' => [429, '{"error":{"message":"Slow down"}}', 'Slow down'],
            'server' => [503, 'upstream broke', 'Service Unavailable'],
            'not json' => [400, 'nope', ''],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('error_provider')]
    public function test_http_errors_become_core_errors(int $status, string $body, string $expected): void {
        $this->create_provider();
        $this->mock->append(new Response($status, [], $body));
        $response = $this->ask();
        $this->assertFalse($response->get_success());
        $this->assertSame($status, $response->get_errorcode());
        $this->assertStringContainsString($expected, $response->get_errormessage());
    }

    public function test_connection_failure_is_an_error_not_an_exception(): void {
        $this->create_provider();
        $this->mock->append(new ConnectException('Could not resolve host', new Request('POST', '/')));
        $response = $this->ask();
        $this->assertFalse($response->get_success());
        $this->assertSame(500, $response->get_errorcode());
    }

    public function test_empty_or_truncated_reply_is_an_error(): void {
        $this->create_provider();
        $this->mock->append($this->success(json_encode([
            'id' => 'x', 'choices' => [['message' => ['content' => ''], 'finish_reason' => 'length']],
        ])));
        $response = $this->ask();
        $this->assertFalse($response->get_success());
        $this->assertStringContainsString('cut off', $response->get_errormessage());

        $this->mock->append($this->success('{"choices":[]}'));
        $this->assertFalse($this->ask()->get_success());

        $this->mock->append($this->success('not json'));
        $this->assertFalse($this->ask()->get_success());
    }
}
