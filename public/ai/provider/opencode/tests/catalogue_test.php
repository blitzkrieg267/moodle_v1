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
 * Tests for the model catalogue and the picker groups.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

defined('MOODLE_INTERNAL') || die();
require_once(__DIR__ . '/testcase_helper_trait.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\aiprovider_opencode\helper::class)]
final class catalogue_test extends \advanced_testcase {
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

    private function models(): Response {
        return new Response(200, ['Content-Type' => 'application/json'],
            file_get_contents(self::get_fixture_path('aiprovider_opencode', 'models.json')));
    }

    public function test_only_chat_models_are_kept_and_free_ones_flagged(): void {
        $list = helper::parse_catalogue(file_get_contents(self::get_fixture_path('aiprovider_opencode', 'models.json')));
        $byid = array_column($list, null, 'id');
        $this->assertArrayHasKey('claude-haiku-5-5', $byid);
        $this->assertArrayNotHasKey('qwen3-embedding-8b', $byid);
        $this->assertArrayNotHasKey('gpt-image-2.5-sunburst', $byid);
        $this->assertArrayNotHasKey('jev-1.14', $byid);
        $this->assertFalse($byid['claude-haiku-5-5']['free']);
        $this->assertTrue($byid['big-pickle']['free']);
        $this->assertTrue($byid['deepseek-v4.1-flash-free']['free']);
        $this->assertGreaterThan(0, $byid['glm-5.3-flash']['in']);
        $names = array_column($list, 'name');
        $sorted = $names;
        usort($sorted, 'strcasecmp');
        $this->assertSame($sorted, $names);
    }

    public function test_bad_json_gives_an_empty_list(): void {
        $this->assertSame([], helper::parse_catalogue('not json'));
        $this->assertSame([], helper::parse_catalogue('{"data":"x"}'));
    }

    public function test_the_list_is_fetched_once_then_cached(): void {
        $this->mock->append($this->models());
        $first = helper::get_catalogue();
        $second = helper::get_catalogue();
        $this->assertNotEmpty($first);
        $this->assertSame($first, $second);
        $this->assertCount(1, $this->history);
        $this->assertSame(helper::MODELSURL, (string) $this->history[0]['request']->getUri());
        // The public list is read without sending the API key.
        $this->assertSame('', $this->history[0]['request']->getHeaderLine('Authorization'));
    }

    public function test_unreachable_opencode_falls_back_to_the_short_list(): void {
        $this->mock->append(new ConnectException('down', new Request('GET', '/')));
        $groups = helper::get_model_groups();
        $labels = array_keys($groups);
        $this->assertSame(get_string('modelgroup_recommended', 'aiprovider_opencode'), $labels[0]);
        $this->assertArrayHasKey(helper::DEFAULTMODEL, $groups[$labels[0]]);
        $this->assertArrayHasKey('custom', end($groups));
        // A failure is not cached: the next call asks again.
        $this->mock->append($this->models());
        $this->assertNotEmpty(helper::get_catalogue());

        $this->mock->append(new Response(500, [], 'oops'));
        \cache::make('aiprovider_opencode', 'models')->purge();
        $this->assertSame([], helper::get_catalogue());
    }

    public function test_groups_separate_recommended_paid_and_free(): void {
        $this->mock->append($this->models());
        $groups = helper::get_model_groups();
        $rec = $groups[get_string('modelgroup_recommended', 'aiprovider_opencode')];
        $free = $groups[get_string('modelgroup_free', 'aiprovider_opencode')];

        $this->assertArrayHasKey('claude-haiku-5-5', $rec);
        $this->assertStringContainsString('per 1M tokens', $rec['claude-haiku-5-5']);
        $this->assertArrayHasKey('big-pickle', $free);
        $this->assertArrayHasKey('deepseek-v4.1-flash-free', $free);
        $this->assertStringContainsString('free tier', $free['big-pickle']);
        // A model appears in one group only, and free ones are never "recommended".
        $this->assertArrayNotHasKey('big-pickle', $rec);
        $all = [];
        foreach ($groups as $options) {
            foreach (array_keys($options) as $id) {
                $this->assertNotContains($id, $all, "$id listed twice");
                $all[] = $id;
            }
        }
        $this->assertContains('custom', $all);
        $this->assertTrue(helper::is_listed('glm-5.3-flash'));
        $this->assertFalse(helper::is_listed('some-new-model'));
        $this->assertTrue(helper::is_free('big-pickle'));
        $this->assertFalse(helper::is_free('claude-haiku-5-5'));
        $this->assertFalse(helper::is_free('unknown'));
    }

    public function test_default_model_is_not_free(): void {
        $this->mock->append($this->models());
        $this->assertFalse(helper::is_free(helper::DEFAULTMODEL));
    }

    public function test_price_label(): void {
        $this->assertSame('$0.15 in / $0.5 out per 1M tokens',
            helper::price_label(['free' => false, 'in' => 0.15, 'out' => 0.5]));
        $this->assertSame('free tier', helper::price_label(['free' => true, 'in' => 0.0, 'out' => 0.0]));
    }

    public function test_picker_form_builds_with_the_live_list(): void {
        $this->mock->append($this->models());
        $form = provider::get_action_settings(\core_ai\aiactions\generate_text::class, [
            'actionconfig' => ['settings' => ['model' => 'big-pickle']],
        ]);
        $html = $form->render();
        $this->assertStringContainsString('<optgroup', $html);
        $this->assertStringContainsString('Test this model', $html);
        $this->assertStringContainsString('big-pickle', $html);
    }
}
