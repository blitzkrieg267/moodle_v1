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
 * Test double for core_ai\manager: scripted replies, records every prompt.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\tests;

use core_ai\aiactions\base;
use core_ai\aiactions\responses\response_base;
use core_ai\aiactions\responses\response_generate_text;

defined('MOODLE_INTERNAL') || die();

/**
 * Replaces core_ai\manager in tests (via \core\di::set). Replies are consumed in order.
 */
class fake_ai_manager extends \core_ai\manager {

    /** @var string[] Prompts received, in order. */
    public array $prompts = [];

    /** @var array Queue of replies: string text, or false for a provider failure. */
    public array $replies = [];

    /** @var bool Whether a provider offers generate_text. */
    public bool $available = true;

    /**
     * Queue replies.
     *
     * @param string|false ...$replies
     * @return self
     */
    public function queue(...$replies): self {
        foreach ($replies as $reply) {
            $this->replies[] = $reply;
        }
        return $this;
    }

    #[\Override]
    public function is_action_available(string $actionclass): bool {
        return $this->available;
    }

    #[\Override]
    public function process_action(base $action): response_base {
        $this->prompts[] = $action->get_configuration('prompttext');
        $reply = array_shift($this->replies);
        if ($reply === null || $reply === false) {
            return new response_generate_text(false, 500, 'fake_error', 'Provider failed');
        }
        $response = new response_generate_text(true);
        $response->set_response_data(['generatedcontent' => $reply, 'id' => 'x', 'finishreason' => 'stop']);
        return $response;
    }
}
