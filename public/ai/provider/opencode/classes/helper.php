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
 * Helper for the OpenCode provider.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

/**
 * Endpoints, plans and the list of models offered in the settings form.
 */
class helper {
    /** @var string Plan: pay-as-you-go credit (OpenCode Zen / Console). */
    public const PLAN_PAYG = 'payg';

    /** @var string Plan: OpenCode Go subscription. */
    public const PLAN_GO = 'go';

    /** @var string Base URL for pay-as-you-go. */
    public const BASEURL_PAYG = 'https://opencode.ai/inference';

    /** @var string Base URL for the Go subscription. */
    public const BASEURL_GO = 'https://opencode.ai/inference/go';

    /** @var string OpenAI Chat Completions path. OpenCode serves every paid text model on it, translating when needed. */
    public const CHATPATH = '/openai/v1/chat/completions';

    /** @var string Model used until an administrator picks another. */
    public const DEFAULTMODEL = 'claude-haiku-5-5';

    /** @var int Default cap on the reply length, in tokens. */
    public const DEFAULTMAXTOKENS = 4096;

    /**
     * The chat endpoint for a plan.
     *
     * @param string $plan One of the PLAN_* constants.
     * @return string
     */
    public static function endpoint_for_plan(string $plan): string {
        $base = $plan === self::PLAN_GO ? self::BASEURL_GO : self::BASEURL_PAYG;
        return $base . self::CHATPATH;
    }

    /**
     * The plans an administrator can choose.
     *
     * @return string[] Plan => label.
     */
    public static function get_plans(): array {
        return [
            self::PLAN_PAYG => get_string('plan_payg', 'aiprovider_opencode'),
            self::PLAN_GO => get_string('plan_go', 'aiprovider_opencode'),
        ];
    }

    /**
     * Models offered in the drop-down (model id => label). Anything else can be typed in as a custom model.
     * Only paid models are listed: OpenCode's free-tier models answer HTTP 403 outside the OpenCode app.
     *
     * @return string[]
     */
    public static function get_models(): array {
        return [
            'claude-haiku-5-5' => 'Claude Haiku 5.5 (fast, low cost)',
            'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (higher quality)',
            'glm-5.3-flash' => 'GLM 5.3 Flash (very low cost)',
            'minimax-m3' => 'MiniMax M3',
            'kimi-k3.1-pro' => 'Kimi K3.1 Pro',
            'mistral-large-4' => 'Mistral Large 4',
            'qwen3.8-max' => 'Qwen3.8 Max',
        ];
    }

    /**
     * Turn the content of a chat completion message into plain text. Most models return a string; some return a list of
     * parts.
     *
     * @param mixed $content The decoded message->content value.
     * @return string
     */
    public static function content_to_text(mixed $content): string {
        if (is_string($content)) {
            return $content;
        }
        if (is_array($content)) {
            $text = '';
            foreach ($content as $part) {
                if (is_string($part)) {
                    $text .= $part;
                } else if (is_object($part) && isset($part->text) && is_string($part->text)) {
                    $text .= $part->text;
                }
            }
            return $text;
        }
        return '';
    }
}
