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
        $models = ['custom' => get_string('custom', 'core_form')] + helper::get_models();
        $current = $actionconfig['model'] ?? helper::DEFAULTMODEL;
        $default = array_key_exists($current, $models) ? $current : 'custom';
        $mform->addElement('select', 'modeltemplate', get_string('model', 'aiprovider_opencode'), $models);
        $mform->setType('modeltemplate', PARAM_TEXT);
        $mform->setDefault('modeltemplate', $default);
        $mform->addHelpButton('modeltemplate', 'model', 'aiprovider_opencode');

        $mform->addElement('text', 'custommodel', get_string('custommodel', 'aiprovider_opencode'), 'maxlength="100" size="30"');
        $mform->setType('custommodel', PARAM_TEXT);
        $mform->setDefault('custommodel', $default === 'custom' ? $current : '');
        $mform->hideIf('custommodel', 'modeltemplate', 'neq', 'custom');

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
