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
 * Text generation through OpenCode.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core\http_client;
use core_ai\process_base;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Sends the prompt to OpenCode's OpenAI-style Chat Completions endpoint. Summarise and explain reuse it.
 */
class process_generate_text extends process_base {
    /**
     * Action settings for this action.
     *
     * @return array
     */
    protected function get_settings(): array {
        return $this->provider->actionconfig[$this->action::class]['settings'] ?? [];
    }

    /**
     * The model to use.
     *
     * @return string
     */
    protected function get_model(): string {
        $model = trim((string) ($this->get_settings()['model'] ?? ''));
        return $model !== '' ? $model : helper::DEFAULTMODEL;
    }

    /**
     * Build the HTTP request.
     *
     * @param string $userid Pseudonymous user id (a hash; no personal data).
     * @return RequestInterface
     */
    protected function create_request_object(string $userid): RequestInterface {
        $settings = $this->get_settings();

        $messages = [];
        $system = trim((string) ($settings['systeminstruction'] ?? ''));
        if ($system !== '') {
            $messages[] = ['role' => 'system', 'content' => $system];
        }
        $messages[] = ['role' => 'user', 'content' => (string) $this->action->get_configuration('prompttext')];

        $body = [
            'model' => $this->get_model(),
            'messages' => $messages,
            'user' => $userid,
        ];
        $maxtokens = (int) ($settings['maxtokens'] ?? 0);
        $body['max_tokens'] = $maxtokens > 0 ? $maxtokens : helper::DEFAULTMAXTOKENS;

        return new Request(
            method: 'POST',
            uri: '',
            headers: [
                'Content-Type' => 'application/json',
                'User-Agent' => 'moodle-aiprovider-opencode/0.1',
                // A stable per-user id lets OpenCode route consistently and reuse its prompt cache.
                'x-opencode-session' => 'ses_' . substr($userid, 0, 32),
            ],
            body: json_encode($body),
        );
    }

    #[\Override]
    protected function query_ai_api(): array {
        $request = $this->create_request_object(
            userid: $this->provider->generate_userid($this->action->get_configuration('userid')),
        );
        $request = $this->provider->add_authentication_headers($request);

        $client = \core\di::get(http_client::class);
        try {
            $response = $client->send($request, [
                'base_uri' => new Uri($this->provider->get_endpoint()),
                RequestOptions::HTTP_ERRORS => false,
            ]);
        } catch (GuzzleException $e) {
            // Includes connection failures, which have no HTTP status.
            return \core_ai\error\factory::create($e->getCode() ?: 500, $e->getMessage())->get_error_details();
        }

        $status = $response->getStatusCode();
        if ($status === 200) {
            return $this->handle_api_success($response);
        }
        return $this->handle_api_error($response);
    }

    /**
     * Read a successful chat completion.
     *
     * @param ResponseInterface $response
     * @return array
     */
    protected function handle_api_success(ResponseInterface $response): array {
        $body = json_decode($response->getBody()->getContents());
        $choice = (is_object($body) && !empty($body->choices) && is_array($body->choices)) ? $body->choices[0] : null;
        $text = $choice && is_object($choice) ? helper::content_to_text($choice->message->content ?? null) : '';

        if (trim($text) === '') {
            $reason = ($choice->finish_reason ?? '') === 'length'
                ? get_string('error_truncated', 'aiprovider_opencode')
                : get_string('error_emptyreply', 'aiprovider_opencode');
            return \core_ai\error\factory::create(502, $reason)->get_error_details();
        }

        return [
            'success' => true,
            'id' => $body->id ?? '',
            'fingerprint' => $body->system_fingerprint ?? null,
            'generatedcontent' => $text,
            'finishreason' => $choice->finish_reason ?? '',
            'prompttokens' => (int) ($body->usage->prompt_tokens ?? 0),
            'completiontokens' => (int) ($body->usage->completion_tokens ?? 0),
            'model' => $body->model ?? $this->get_model(),
        ];
    }

    /**
     * Turn an error response into core's error format.
     *
     * @param ResponseInterface $response
     * @return array
     */
    protected function handle_api_error(ResponseInterface $response): array {
        $status = $response->getStatusCode();
        $message = $response->getReasonPhrase();
        if ($status < 500 || $status >= 600) {
            $decoded = json_decode($response->getBody()->getContents());
            if (is_object($decoded)) {
                if (isset($decoded->error) && is_object($decoded->error) && !empty($decoded->error->message)) {
                    $message = (string) $decoded->error->message;
                } else if (isset($decoded->error) && is_string($decoded->error)) {
                    $message = $decoded->error;
                } else if (!empty($decoded->message) && is_string($decoded->message)) {
                    $message = $decoded->message;
                }
            }
        }
        if ($status === 403) {
            $message .= ' ' . get_string('error_403hint', 'aiprovider_opencode');
        } else if ($status === 402) {
            $message .= ' ' . get_string('error_402hint', 'aiprovider_opencode');
        }
        return \core_ai\error\factory::create($status, $message)->get_error_details();
    }
}
