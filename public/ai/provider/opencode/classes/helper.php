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

    /** @var string Public list of models (no key needed). */
    public const MODELSURL = 'https://opencode.ai/inference/v1/models';

    /**
     * The chat models OpenCode currently offers, with prices. Cached for an hour; falls back to the built-in short list
     * when OpenCode cannot be reached.
     *
     * @param bool $refresh Ignore the cache.
     * @return array[] Each: ['id' => string, 'name' => string, 'free' => bool, 'in' => float, 'out' => float].
     */
    public static function get_catalogue(bool $refresh = false): array {
        $cache = \cache::make('aiprovider_opencode', 'models');
        if (!$refresh) {
            $cached = $cache->get('catalogue');
            if (is_array($cached)) {
                return $cached;
            }
        }
        try {
            $response = \core\di::get(\core\http_client::class)->get(self::MODELSURL, [
                \GuzzleHttp\RequestOptions::TIMEOUT => 5,
                \GuzzleHttp\RequestOptions::CONNECT_TIMEOUT => 3,
                \GuzzleHttp\RequestOptions::HTTP_ERRORS => false,
            ]);
            $catalogue = $response->getStatusCode() === 200
                ? self::parse_catalogue((string) $response->getBody()) : [];
        } catch (\Throwable $e) {
            $catalogue = [];
        }
        if (!$catalogue) {
            // Do not cache a failure for long: try again soon.
            return [];
        }
        $cache->set('catalogue', $catalogue);
        return $catalogue;
    }

    /**
     * Read OpenCode's model list JSON, keeping only chat models.
     *
     * @param string $json
     * @return array[]
     */
    public static function parse_catalogue(string $json): array {
        $decoded = json_decode($json);
        $list = [];
        $items = is_object($decoded) && isset($decoded->data) && is_array($decoded->data) ? $decoded->data : [];
        foreach ($items as $model) {
            if (!is_object($model) || ($model->type ?? '') !== 'chat' || empty($model->id)) {
                continue;
            }
            $in = (float) ($model->cost->text->input->price ?? 0);
            $out = (float) ($model->cost->text->output->price ?? 0);
            $list[] = [
                'id' => (string) $model->id,
                'name' => (string) ($model->name ?? $model->id),
                'free' => $in == 0 && $out == 0,
                'in' => $in,
                'out' => $out,
            ];
        }
        usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        return $list;
    }

    /**
     * Models grouped for the settings drop-down: recommended, other paid, free tier, and "custom".
     *
     * @return array[] Group label => [model id => label].
     */
    public static function get_model_groups(): array {
        $catalogue = self::get_catalogue();
        $recommended = self::get_models();
        $groups = [];

        if (!$catalogue) {
            $groups[get_string('modelgroup_recommended', 'aiprovider_opencode')] = $recommended;
        } else {
            $byid = array_column($catalogue, null, 'id');
            $rec = $paid = $free = [];
            foreach ($recommended as $id => $label) {
                if (isset($byid[$id])) {
                    $rec[$id] = $label . ' - ' . self::price_label($byid[$id]);
                }
            }
            foreach ($catalogue as $model) {
                if (isset($rec[$model['id']])) {
                    continue;
                }
                if ($model['free']) {
                    $free[$model['id']] = $model['name'] . ' - ' . get_string('modelfree', 'aiprovider_opencode');
                } else {
                    $paid[$model['id']] = $model['name'] . ' - ' . self::price_label($model);
                }
            }
            if ($rec) {
                $groups[get_string('modelgroup_recommended', 'aiprovider_opencode')] = $rec;
            }
            if ($paid) {
                $groups[get_string('modelgroup_paid', 'aiprovider_opencode')] = $paid;
            }
            if ($free) {
                $groups[get_string('modelgroup_free', 'aiprovider_opencode')] = $free;
            }
        }
        $groups[get_string('modelgroup_other', 'aiprovider_opencode')] = ['custom' => get_string('custom', 'core_form')];
        return $groups;
    }

    /**
     * Whether a model id appears in the drop-down.
     *
     * @param string $id
     * @return bool
     */
    public static function is_listed(string $id): bool {
        foreach (self::get_model_groups() as $options) {
            if (array_key_exists($id, $options)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the catalogue marks a model as free tier.
     *
     * @param string $id
     * @return bool
     */
    public static function is_free(string $id): bool {
        foreach (self::get_catalogue() as $model) {
            if ($model['id'] === $id) {
                return $model['free'];
            }
        }
        return false;
    }

    /**
     * "$0.15 in / $0.50 out per 1M tokens".
     *
     * @param array $model A catalogue entry.
     * @return string
     */
    public static function price_label(array $model): string {
        if ($model['free']) {
            return get_string('modelfree', 'aiprovider_opencode');
        }
        return get_string('modelprice', 'aiprovider_opencode', (object) [
            'in' => rtrim(rtrim(number_format($model['in'], 3, '.', ''), '0'), '.'),
            'out' => rtrim(rtrim(number_format($model['out'], 3, '.', ''), '0'), '.'),
        ]);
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
