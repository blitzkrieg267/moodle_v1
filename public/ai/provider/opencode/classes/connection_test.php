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
 * One small request to check a key and model.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\aiactions\generate_text;

/**
 * Powers the "Test this model" button: sends a tiny prompt and explains the outcome in plain words.
 */
class connection_test {
    /**
     * Run the test.
     *
     * @param provider $provider The saved provider instance (its key and plan are used).
     * @param string $model Model id to try.
     * @param int $userid User running the test.
     * @return array ['ok' => bool, 'message' => string]
     */
    public static function run(provider $provider, string $model, int $userid): array {
        $model = trim($model);
        if ($model === '') {
            return ['ok' => false, 'message' => get_string('test_nomodel', 'aiprovider_opencode')];
        }

        // A throwaway copy without rate limits, so testing does not use up the site's quota.
        $config = $provider->config;
        unset($config['enableuserratelimit'], $config['userratelimit'], $config['enableglobalratelimit'],
            $config['globalratelimit']);
        $actionclass = generate_text::class;
        $copy = new provider(true, 'test', json_encode($config), json_encode([
            $actionclass => ['enabled' => true, 'settings' => ['model' => $model, 'maxtokens' => 64, 'systeminstruction' => '']],
        ]));
        $action = new generate_text(\context_system::instance()->id, $userid, 'Reply with the single word OK.');
        $response = (new process_generate_text($copy, $action))->process();

        if ($response->get_success()) {
            $text = trim((string) ($response->get_response_data()['generatedcontent'] ?? ''));
            return ['ok' => true, 'message' => get_string('test_ok', 'aiprovider_opencode', (object) [
                'model' => $model,
                'reply' => \core_text::substr($text, 0, 60),
            ])];
        }

        $code = $response->get_errorcode();
        $free = helper::is_free($model);
        $detail = $response->get_errormessage();
        $stringid = match (true) {
            $code === 401 => 'test_401',
            $code === 402 => 'test_402',
            $code === 403 => $free ? 'test_free' : 'test_403',
            $code === 404 || $code === 400 => 'test_model',
            $code === 429 => $free ? 'test_free' : 'test_429',
            default => 'test_other',
        };
        return ['ok' => false, 'message' => get_string($stringid, 'aiprovider_opencode', (object) [
            'model' => $model,
            'code' => $code,
            'detail' => $detail,
        ])];
    }
}
