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
 * Tests for the OpenCode provider class and helper.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\aiactions\explain_text;
use core_ai\aiactions\generate_text;
use core_ai\aiactions\summarise_text;
use GuzzleHttp\Psr7\Request;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/testcase_helper_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\helper::class)]
final class provider_test extends \advanced_testcase {
    use testcase_helper_trait;

    public function test_supported_actions(): void {
        $this->assertSame([generate_text::class, summarise_text::class, explain_text::class], provider::get_action_list());
    }

    public function test_defaults_need_nothing_but_a_key(): void {
        foreach (provider::get_action_list() as $action) {
            $defaults = provider::get_action_setting_defaults($action);
            $this->assertSame(helper::DEFAULTMODEL, $defaults['model']);
            $this->assertSame(helper::DEFAULTMAXTOKENS, $defaults['maxtokens']);
            $this->assertNotEmpty($defaults['systeminstruction']);
        }
        $this->assertSame([], provider::get_action_setting_defaults(\core_ai\aiactions\generate_image::class));
    }

    public function test_default_model_is_offered_in_the_list(): void {
        $this->assertArrayHasKey(helper::DEFAULTMODEL, helper::get_models());
    }

    public function test_configured_only_with_a_key(): void {
        $this->resetAfterTest();
        $this->assertTrue($this->create_provider()->is_provider_configured());
        $this->assertFalse($this->create_provider(['apikey' => ''])->is_provider_configured());
    }

    public function test_sends_the_key_as_a_bearer_token(): void {
        $this->resetAfterTest();
        $request = $this->create_provider()->add_authentication_headers(new Request('POST', ''));
        $this->assertSame('Bearer oc_sk_test', $request->getHeaderLine('Authorization'));
    }

    public function test_endpoint_follows_the_plan(): void {
        $this->resetAfterTest();
        $this->assertSame(
            'https://opencode.ai/inference/openai/v1/chat/completions',
            $this->create_provider()->get_endpoint()
        );
        $this->assertSame(
            'https://opencode.ai/inference/openai/v1/chat/completions',
            $this->create_provider(['plan' => helper::PLAN_PAYG])->get_endpoint()
        );
        $this->assertSame(
            'https://opencode.ai/inference/go/openai/v1/chat/completions',
            $this->create_provider(['plan' => helper::PLAN_GO])->get_endpoint()
        );
    }

    public function test_custom_endpoint_must_be_https(): void {
        $this->resetAfterTest();
        $this->assertSame(
            'https://gateway.example.org/v1/chat/completions',
            $this->create_provider(['endpoint' => ' https://gateway.example.org/v1/chat/completions '])->get_endpoint()
        );
        // The key is sent as a bearer token, so plain http is ignored.
        $this->assertSame(
            'https://opencode.ai/inference/openai/v1/chat/completions',
            $this->create_provider(['endpoint' => 'http://gateway.example.org/v1/chat/completions'])->get_endpoint()
        );
    }

    public function test_content_to_text(): void {
        $this->assertSame('plain', helper::content_to_text('plain'));
        $this->assertSame('ab', helper::content_to_text([(object) ['type' => 'text', 'text' => 'a'], 'b']));
        $this->assertSame('', helper::content_to_text(null));
        $this->assertSame('', helper::content_to_text((object) ['x' => 1]));
    }

    public function test_settings_form_is_offered_for_text_actions_only(): void {
        $this->resetAfterTest();
        // No network in tests: the model list falls back to the built-in one.
        $this->get_mocked_http_client()['mock']->append(new \GuzzleHttp\Psr7\Response(500));
        \cache::make('aiprovider_opencode', 'models')->purge();
        foreach (provider::get_action_list() as $action) {
            $this->assertInstanceOf(
                form\action_text_form::class,
                provider::get_action_settings($action, ['actionconfig' => ['settings' => []]])
            );
        }
        $this->assertFalse(provider::get_action_settings(\core_ai\aiactions\generate_image::class));
    }

    public function test_language_strings_exist(): void {
        $sm = get_string_manager();
        foreach (['pluginname', 'apikey', 'apikey_help', 'plan', 'plan_help', 'plan_payg', 'plan_go', 'endpoint', 'endpoint_help',
                'model', 'model_help', 'custommodel', 'maxtokens', 'maxtokens_help', 'systeminstruction',
                'systeminstruction_help', 'invalidmaxtokens', 'testmodel', 'test_ok', 'test_401', 'test_402', 'test_403', 'test_free',
                'test_429', 'test_model', 'test_nomodel', 'test_noprovider', 'test_other', 'modelfree', 'modelprice',
                'modelgroup_recommended', 'modelgroup_paid', 'modelgroup_free', 'modelgroup_other', 'cachedef_models', 'error_402hint', 'error_403hint', 'error_emptyreply',
                'error_truncated', 'privacy:metadata',
                'privacy:metadata:aiprovider_opencode:externalpurpose', 'privacy:metadata:aiprovider_opencode:model',
                'privacy:metadata:aiprovider_opencode:prompttext', 'privacy:metadata:aiprovider_opencode:userid'] as $id) {
            $this->assertTrue($sm->string_exists($id, 'aiprovider_opencode'), $id);
        }
    }
}
