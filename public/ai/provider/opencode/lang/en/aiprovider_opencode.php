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
 * Strings for component aiprovider_opencode, language 'en'.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['apikey'] = 'OpenCode API key';
$string['apikey_help'] = 'Create a key in the <a href="https://opencode.ai/console" target="_blank">OpenCode Console</a> under Account > Personal API keys (or a service account key), after adding credits or subscribing to Go. A key that only needs to call models can be created with "Restricted" permissions and Models set to "Request". The key is stored in the site database.';
$string['cachedef_models'] = 'The list of models OpenCode offers';
$string['modelfree'] = 'free tier';
$string['modelgroup_free'] = 'Free tier (OpenCode usually only allows these inside its own app; may keep or train on requests)';
$string['modelgroup_other'] = 'Other';
$string['modelgroup_paid'] = 'Other paid models';
$string['modelgroup_recommended'] = 'Recommended';
$string['modelprice'] = '${$a->in} in / ${$a->out} out per 1M tokens';
$string['test_401'] = 'OpenCode rejected the API key. Check it was copied completely and has not been revoked.';
$string['test_402'] = 'Your OpenCode workspace has no credit left, or has reached its budget. Add credit and try again.';
$string['test_403'] = 'OpenCode refused the request (403). The key may not be allowed to call models. Create a key with "Models: Request" permission.';
$string['test_free'] = 'OpenCode would not run the free model {$a->model} from Moodle (error {$a->code}). Free models are intended for the OpenCode app only. Choose a paid model instead.';
$string['test_429'] = 'OpenCode says you are sending too many requests (429). Wait a moment and try again.';
$string['test_model'] = 'OpenCode does not know the model "{$a->model}" or rejected the request ({$a->code}). Check the model ID. {$a->detail}';
$string['test_nomodel'] = 'Choose a model first, or type a custom model ID.';
$string['test_noprovider'] = 'Save the provider instance with its API key first, then test.';
$string['test_ok'] = 'It works. {$a->model} replied: "{$a->reply}"';
$string['test_other'] = 'The test failed (error {$a->code}): {$a->detail}';
$string['testmodel'] = 'Test this model';
$string['custommodel'] = 'Custom model ID';
$string['endpoint'] = 'Custom endpoint (optional)';
$string['endpoint_help'] = 'Leave empty. Only for a gateway or if OpenCode changes its address. Must start with https:// and accept OpenAI Chat Completions requests. The default for your plan is shown in the OpenCode documentation: https://opencode.ai/inference/openai/v1/chat/completions (pay-as-you-go) or https://opencode.ai/inference/go/openai/v1/chat/completions (Go).';
$string['error_402hint'] = 'Add credits to your OpenCode workspace, or check its budget.';
$string['error_403hint'] = 'The key may lack permission to call models, or the selected model is free-tier (those only work inside the OpenCode app). Choose a paid model.';
$string['error_emptyreply'] = 'The model returned an empty reply.';
$string['error_truncated'] = 'The reply was cut off before any text was produced. Increase the maximum reply length or choose another model.';
$string['invalidmaxtokens'] = 'Enter a number between 1 and 200000.';
$string['maxtokens'] = 'Maximum reply length (tokens)';
$string['maxtokens_help'] = 'The most text, in tokens, the model may write for one request. About 750 words per 1000 tokens.';
$string['model'] = 'AI model';
$string['model_help'] = 'The model that answers. Pick one from the list, or choose Custom and type any model ID from the OpenCode model list (https://opencode.ai/inference/v1/models). OpenCode serves every paid text model through the same address, so no other setting changes. Free-tier models cannot be used from Moodle. Check the OpenCode privacy page for each model: some providers keep requests for 30 days, and some free or trial models may use requests for training, so do not use those with learner data.';
$string['plan'] = 'OpenCode plan';
$string['plan_go'] = 'Go subscription (monthly plan)';
$string['plan_help'] = 'Pay-as-you-go uses your OpenCode credit balance and suits an application like Moodle. The Go subscription is designed for coding agents and has its own usage limits; its fair-use rules apply to traffic that is not from coding agents.';
$string['plan_payg'] = 'Pay-as-you-go credit (recommended)';
$string['pluginname'] = 'OpenCode';
$string['privacy:metadata'] = 'The OpenCode provider plugin does not store any personal data.';
$string['privacy:metadata:aiprovider_opencode:externalpurpose'] = 'This information is sent to OpenCode (which passes it to the selected model\'s provider) so a response can be generated. Retention and training terms depend on the model chosen; see https://opencode.ai/docs/zen#privacy.';
$string['privacy:metadata:aiprovider_opencode:model'] = 'The model used to generate the response.';
$string['privacy:metadata:aiprovider_opencode:prompttext'] = 'The text prompt used to generate the response.';
$string['privacy:metadata:aiprovider_opencode:userid'] = 'A one-way hash of the site and user ids, so requests can be attributed without sending personal data.';
$string['systeminstruction'] = 'System instruction';
$string['systeminstruction_help'] = 'Sent to the model with every request, before the user\'s text. Editing it is not recommended unless needed.';
