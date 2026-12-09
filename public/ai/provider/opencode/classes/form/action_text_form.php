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
 * Action settings form for text actions.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode\form;

use aiprovider_opencode\helper;
use core_ai\form\action_settings_form;

/**
 * Model, reply length and system instruction for generate, summarise and explain text.
 */
class action_text_form extends action_settings_form {
    #[\Override]
    protected function definition(): void {
        $mform = $this->_form;
        $actionconfig = $this->_customdata['actionconfig']['settings'] ?? [];
        $actionname = $this->_customdata['actionname'];
        $action = $this->_customdata['action'];
        $returnurl = $this->_customdata['returnurl'] ?? null;

        $mform->addElement('header', 'generalsettingsheader', get_string('general', 'core'));

        // Model: a short list, or any model id typed in.
        $current = $actionconfig['model'] ?? helper::DEFAULTMODEL;
        $default = helper::is_listed($current) ? $current : 'custom';
        $mform->addElement(
            'selectgroups',
            'modeltemplate',
            get_string('model', 'aiprovider_opencode'),
            helper::get_model_groups()
        );
        $mform->setType('modeltemplate', PARAM_TEXT);
        $mform->setDefault('modeltemplate', $default);
        $mform->addHelpButton('modeltemplate', 'model', 'aiprovider_opencode');

        $mform->addElement('text', 'custommodel', get_string('custommodel', 'aiprovider_opencode'), 'maxlength="100" size="30"');
        $mform->setType('custommodel', PARAM_TEXT);
        $mform->setDefault('custommodel', $default === 'custom' ? $current : '');
        $mform->hideIf('custommodel', 'modeltemplate', 'neq', 'custom');

        // "Test this model": a button that does not save, plus a place for the result.
        $mform->registerNoSubmitButton('testmodel');
        $mform->addElement('submit', 'testmodel', get_string('testmodel', 'aiprovider_opencode'), [], false);
        $mform->addElement('static', 'testresult', '', '');

        $mform->addElement('text', 'maxtokens', get_string('maxtokens', 'aiprovider_opencode'), 'maxlength="6" size="6"');
        $mform->setType('maxtokens', PARAM_INT);
        $mform->setDefault('maxtokens', $actionconfig['maxtokens'] ?? helper::DEFAULTMAXTOKENS);
        $mform->addHelpButton('maxtokens', 'maxtokens', 'aiprovider_opencode');

        $mform->addElement(
            'textarea',
            'systeminstruction',
            get_string('systeminstruction', 'aiprovider_opencode'),
            'wrap="virtual" rows="5" cols="20"'
        );
        $mform->setType('systeminstruction', PARAM_TEXT);
        $mform->setDefault('systeminstruction', $actionconfig['systeminstruction'] ?? $action::get_system_instruction());
        $mform->addHelpButton('systeminstruction', 'systeminstruction', 'aiprovider_opencode');

        if ($returnurl) {
            $mform->addElement('hidden', 'returnurl', $returnurl);
            $mform->setType('returnurl', PARAM_LOCALURL);
        }
        $mform->addElement('hidden', 'action', $action);
        $mform->setType('action', PARAM_TEXT);
        $mform->addElement('hidden', 'provider', $this->_customdata['providername'] ?? 'aiprovider_opencode');
        $mform->setType('provider', PARAM_TEXT);
        $mform->addElement('hidden', 'providerid', $this->_customdata['providerid'] ?? 0);
        $mform->setType('providerid', PARAM_INT);
    }

    #[\Override]
    public function definition_after_data() {
        $mform = $this->_form;
        if ($this->no_submit_button_pressed() && $mform->elementExists('testresult')) {
            $mform->getElement('testresult')->setText($this->run_test());
        }
        parent::definition_after_data();
    }

    /**
     * Run the connection test with the model currently chosen in the form.
     *
     * @return string HTML for the result.
     */
    private function run_test(): string {
        global $USER;
        $providerid = (int) ($this->_customdata['providerid'] ?? 0);
        $providers = $providerid ? \core\di::get(\core_ai\manager::class)->get_provider_instances(['id' => $providerid]) : [];
        $provider = reset($providers);
        if (!$provider instanceof \aiprovider_opencode\provider || !$provider->is_provider_configured()) {
            return \html_writer::div(get_string('test_noprovider', 'aiprovider_opencode'), 'alert alert-warning');
        }
        $template = optional_param('modeltemplate', '', PARAM_TEXT);
        $model = $template === 'custom' ? optional_param('custommodel', '', PARAM_TEXT) : $template;
        $result = \aiprovider_opencode\connection_test::run($provider, $model, (int) $USER->id);
        return \html_writer::div(s($result['message']), 'alert ' . ($result['ok'] ? 'alert-success' : 'alert-danger'));
    }

    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (($data['modeltemplate'] ?? '') === 'custom' && trim($data['custommodel'] ?? '') === '') {
            $errors['custommodel'] = get_string('required');
        }
        if (isset($data['maxtokens']) && ((int) $data['maxtokens'] < 1 || (int) $data['maxtokens'] > 200000)) {
            $errors['maxtokens'] = get_string('invalidmaxtokens', 'aiprovider_opencode');
        }
        return $errors;
    }

    #[\Override]
    public function get_data(): ?\stdClass {
        // The parent turns modeltemplate/custommodel into 'model'.
        $data = parent::get_data();
        if ($data) {
            if (isset($data->model)) {
                $data->model = trim($data->model);
            }
            unset($data->custommodel, $data->modeltemplate);
        }
        return $data;
    }

    #[\Override]
    public function get_defaults(): array {
        $data = parent::get_defaults();
        unset($data['modeltemplate'], $data['custommodel']);
        return $data;
    }
}
