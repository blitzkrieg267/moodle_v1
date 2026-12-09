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
 * Hook listener for the OpenCode provider.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

use core_ai\hook\after_ai_provider_form_hook;

/**
 * Adds the OpenCode fields to the provider instance form.
 */
class hook_listener {
    /**
     * Fields on the provider instance form: the API key, the plan and an optional endpoint override.
     *
     * @param after_ai_provider_form_hook $hook
     */
    public static function set_form_definition_for_aiprovider_opencode(after_ai_provider_form_hook $hook): void {
        if ($hook->plugin !== 'aiprovider_opencode') {
            return;
        }
        $mform = $hook->mform;

        $mform->addElement('passwordunmask', 'apikey', get_string('apikey', 'aiprovider_opencode'), ['size' => 75]);
        $mform->addHelpButton('apikey', 'apikey', 'aiprovider_opencode');
        $mform->addRule('apikey', get_string('required'), 'required', null, 'client');

        $mform->addElement('select', 'plan', get_string('plan', 'aiprovider_opencode'), helper::get_plans());
        $mform->setDefault('plan', helper::PLAN_PAYG);
        $mform->addHelpButton('plan', 'plan', 'aiprovider_opencode');

        $mform->addElement('text', 'endpoint', get_string('endpoint', 'aiprovider_opencode'), 'maxlength="255" size="60"');
        $mform->setType('endpoint', PARAM_URL);
        $mform->addHelpButton('endpoint', 'endpoint', 'aiprovider_opencode');
        $mform->setAdvanced('endpoint');
    }
}
