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
 * OpenCode AI provider.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\form\action_settings_form;
use Psr\Http\Message\RequestInterface;

/**
 * Provider for OpenCode (Zen / Console pay-as-you-go and the Go subscription). It needs only an API key.
 */
class provider extends \core_ai\provider {
    #[\Override]
    public static function get_action_list(): array {
        return [
            \core_ai\aiactions\generate_text::class,
            \core_ai\aiactions\summarise_text::class,
            \core_ai\aiactions\explain_text::class,
        ];
    }

    #[\Override]
    public static function get_action_settings(
        string $action,
        array $customdata = [],
    ): action_settings_form|bool {
        if (!in_array($action, self::get_action_list(), true)) {
            return false;
        }
        $customdata['actionname'] = substr($action, (strrpos($action, '\\') + 1));
        $customdata['action'] = $action;
        $customdata['providername'] = 'aiprovider_opencode';
        return new form\action_text_form(customdata: $customdata);
    }

    #[\Override]
    public static function get_action_setting_defaults(string $action): array {
        if (!in_array($action, self::get_action_list(), true)) {
            return [];
        }
        return [
            'model' => helper::DEFAULTMODEL,
            'maxtokens' => helper::DEFAULTMAXTOKENS,
            'systeminstruction' => $action::get_system_instruction(),
        ];
    }

    #[\Override]
    public function add_authentication_headers(RequestInterface $request): RequestInterface {
        return $request->withAddedHeader('Authorization', 'Bearer ' . ($this->config['apikey'] ?? ''));
    }

    #[\Override]
    public function is_provider_configured(): bool {
        return !empty($this->config['apikey']);
    }

    /**
     * The URL requests are sent to: the plan's standard chat endpoint, unless an administrator entered an https address.
     *
     * @return string
     */
    public function get_endpoint(): string {
        $custom = trim((string) ($this->config['endpoint'] ?? ''));
        if ($custom !== '' && preg_match('~^https://~i', $custom)) {
            return $custom;
        }
        return helper::endpoint_for_plan((string) ($this->config['plan'] ?? helper::PLAN_PAYG));
    }
}
