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
 * One chat turn: gates, plan, retrieve, answer. All authorisation decisions happen here and in tools.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Runs one message through the pipeline. Returns an array, never throws to the caller:
 * ['success' => bool, 'reply' => string, 'error' => code, 'role' => string, 'tools' => string[]].
 */
class orchestrator {

    /** @var int Longest message accepted. */
    public const MAXMESSAGE = 1000;

    /** @var int Longest reply returned. */
    private const MAXREPLY = 4000;

    /** @var ai_gateway */
    private ai_gateway $ai;

    /**
     * Constructor.
     *
     * @param ai_gateway|null $ai Gateway (tests may pass a double).
     */
    public function __construct(?ai_gateway $ai = null) {
        $this->ai = $ai ?? new ai_gateway();
    }

    /**
     * Handle one message from a user.
     *
     * @param \stdClass $user The asking user (must be the logged-in user).
     * @param string $message
     * @return array
     */
    public function send(\stdClass $user, string $message): array {
        $message = trim(preg_replace('/\s+/u', ' ', $message));
        $access = access::for_user($user);
        $fail = fn(string $code) => $this->result(false, '', $code, $access->role(), []);

        if (empty(get_config('local_kreck', 'chatenabled'))) {
            return $fail('disabled');
        }
        if ($access->role() === access::NONE) {
            return $fail('nocapability');
        }
        if (!$access->is_served()) {
            return $fail('role');
        }
        if ($message === '') {
            return $fail('empty');
        }
        if (\core_text::strlen($message) > self::MAXMESSAGE) {
            return $fail('toolong');
        }
        $reason = $this->ai->unavailable_reason($access->userid());
        if ($reason !== null) {
            return $fail($reason);
        }
        if (!$this->throttle($access->userid())) {
            return $fail('throttled');
        }

        $history = self::history();
        $tools = toolregistry::for_role($access->role());

        // Step 1: plan. Greetings and thanks skip the planner call entirely.
        $planmode = 'skipped';
        $plan = [];
        if (!$this->is_smalltalk($message) && $tools) {
            $planner = new planner($tools);
            $planreply = $this->ai->complete($planner->prompt($message, $history), $access->userid());
            $parsed = $planreply['ok'] ? $planner->parse($planreply['text']) : null;
            if ($parsed === null) {
                $planmode = 'fallback';
                $plan = $planner->fallback($message);
            } else {
                $planmode = 'llm';
                $plan = $parsed;
            }
        }

        // Step 2: retrieve, in PHP, with the asker's own permissions.
        $results = [];
        $names = [];
        foreach ($plan as $step) {
            /** @var tool $tool */
            $tool = $step['tool'];
            $names[] = $tool->name();
            try {
                $results[] = ['tool' => $tool->name(), 'args' => $step['args'], 'result' => $tool->run($access, $step['args'])];
            } catch (denied_exception $e) {
                $results[] = ['tool' => $tool->name(), 'args' => $step['args'], 'result' => ['error' => 'not_permitted']];
            } catch (\Throwable $e) {
                debugging('local_kreck chat: tool ' . $tool->name() . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
                $results[] = ['tool' => $tool->name(), 'args' => $step['args'], 'result' => ['error' => 'unavailable']];
            }
        }

        // Step 3: answer.
        $maxdata = max(2000, (int) get_config('local_kreck', 'chatmaxdata') ?: 12000);
        $prompt = promptbuilder::answer(
            $access,
            $user,
            $message,
            $history,
            $results,
            $maxdata,
            (string) get_config('local_kreck', 'chatextrainstructions')
        );
        $reply = $this->ai->complete($prompt, $access->userid());

        $this->log($access, $names, $planmode, $reply['ok']);

        if (!$reply['ok']) {
            return $this->result(false, '', 'aifail', $access->role(), $names);
        }

        $text = \core_text::substr(trim($reply['text']), 0, self::MAXREPLY);
        self::remember($message, $text);
        return $this->result(true, $text, '', $access->role(), $names);
    }

    /**
     * Conversation so far (session only).
     *
     * @return array [['q' => string, 'a' => string], ...]
     */
    public static function history(): array {
        global $SESSION;
        $turns = $SESSION->local_kreck_chat ?? [];
        return is_array($turns) ? array_values($turns) : [];
    }

    /**
     * Forget the conversation.
     */
    public static function clear(): void {
        global $SESSION;
        unset($SESSION->local_kreck_chat);
    }

    /**
     * Append a turn, keeping only the most recent ones.
     *
     * @param string $question
     * @param string $answer
     */
    private static function remember(string $question, string $answer): void {
        global $SESSION;
        $max = (int) get_config('local_kreck', 'chatmaxturns');
        $max = $max > 0 ? min($max, 20) : 6;
        $turns = self::history();
        $turns[] = ['q' => $question, 'a' => $answer];
        $SESSION->local_kreck_chat = array_slice($turns, -$max);
    }

    /**
     * Hourly per-user message limit. Each message costs up to two provider calls.
     *
     * @param int $userid
     * @return bool True if the message may proceed.
     */
    private function throttle(int $userid): bool {
        $limit = (int) get_config('local_kreck', 'chatratelimit');
        if ($limit <= 0) {
            return true;
        }
        $cache = \cache::make('local_kreck', 'chatthrottle');
        $now = time();
        $recent = $cache->get('u' . $userid);
        $recent = is_array($recent) ? array_values(array_filter($recent, fn($t) => $t > $now - HOURSECS)) : [];
        if (count($recent) >= $limit) {
            return false;
        }
        $recent[] = $now;
        $cache->set('u' . $userid, $recent);
        return true;
    }

    /**
     * Cheap check for messages that need no lookup.
     *
     * @param string $message
     * @return bool
     */
    private function is_smalltalk(string $message): bool {
        return (bool) preg_match('/^(hi|hello|hey|thanks|thank you|ok|okay|cool|great|bye|good (morning|afternoon|evening))[\s!.?]*$/i', $message);
    }

    /**
     * Audit event: who, which role, which tools. Never the content.
     *
     * @param access $access
     * @param string[] $tools
     * @param string $planmode
     * @param bool $ok
     */
    private function log(access $access, array $tools, string $planmode, bool $ok): void {
        \local_kreck\event\chat_answered::create([
            'context' => \context_system::instance(),
            'userid' => $access->userid(),
            'other' => ['role' => $access->role(), 'tools' => $tools, 'planner' => $planmode, 'success' => $ok],
        ])->trigger();
    }

    /**
     * Result shape.
     *
     * @param bool $success
     * @param string $reply
     * @param string $error
     * @param string $role
     * @param string[] $tools
     * @return array
     */
    private function result(bool $success, string $reply, string $error, string $role, array $tools): array {
        return ['success' => $success, 'reply' => $reply, 'error' => $error, 'role' => $role, 'tools' => $tools];
    }
}
