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
 * Thin wrapper around Moodle's core AI manager (generate_text) so the chat can be tested without a provider.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

use core_ai\aiactions\generate_text;
use core_ai\manager;

defined('MOODLE_INTERNAL') || die();

/**
 * Calls the site's configured AI provider through core_ai. Core takes a single prompt string
 * (no per-call system prompt, history or tools), so callers pack everything into the prompt.
 */
class ai_gateway {

    /** @var string Reason code: no provider offers text generation. */
    public const NOAI = 'noai';

    /** @var string Reason code: the user has not accepted the AI usage policy. */
    public const POLICY = 'policy';

    /**
     * The core AI manager (resolved through DI so tests can replace it).
     *
     * @return manager
     */
    protected function manager(): manager {
        return \core\di::get(manager::class);
    }

    /**
     * Whether any enabled provider offers text generation (the policy is checked separately).
     *
     * @return bool
     */
    public function provider_available(): bool {
        return $this->manager()->is_action_available(generate_text::class);
    }

    /**
     * Why chat can't call the AI for this user, or null when it can.
     * Core does not enforce policy acceptance on the server, so we do.
     *
     * @param int $userid
     * @return string|null
     */
    public function unavailable_reason(int $userid): ?string {
        if (!$this->manager()->is_action_available(generate_text::class)) {
            return self::NOAI;
        }
        if (!manager::get_user_policy_status($userid)) {
            return self::POLICY;
        }
        return null;
    }

    /**
     * Send one prompt to the provider.
     *
     * @param string $prompt The full prompt.
     * @param int $userid The asking user (recorded by core's usage log).
     * @return array ['ok' => bool, 'text' => string, 'error' => string]
     */
    public function complete(string $prompt, int $userid): array {
        try {
            $action = new generate_text(
                contextid: \context_system::instance()->id,
                userid: $userid,
                prompttext: $prompt,
            );
            $response = $this->manager()->process_action($action);
        } catch (\Throwable $e) {
            debugging('local_kreck chat: AI call failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return ['ok' => false, 'text' => '', 'error' => 'exception'];
        }

        if (!$response->get_success()) {
            return ['ok' => false, 'text' => '', 'error' => (string) $response->get_error()];
        }
        $data = $response->get_response_data();
        $text = trim((string) ($data['generatedcontent'] ?? ''));
        if ($text === '') {
            return ['ok' => false, 'text' => '', 'error' => 'empty'];
        }
        return ['ok' => true, 'text' => $text, 'error' => ''];
    }
}
