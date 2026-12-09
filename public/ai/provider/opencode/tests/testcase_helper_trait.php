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
 * Helper for the OpenCode provider tests.
 *
 * @package    aiprovider_opencode
 * @copyright  2026 KRECK MicroLearn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace aiprovider_opencode;

/**
 * Creates a configured provider instance.
 */
trait testcase_helper_trait {
    /**
     * Create and store a provider instance.
     *
     * @param array $config Extra instance config.
     * @param array $settings Extra action settings.
     * @param string $actionclass The action to configure.
     * @return \core_ai\provider
     */
    protected function create_provider(
        array $config = [],
        array $settings = [],
        string $actionclass = \core_ai\aiactions\generate_text::class,
    ): \core_ai\provider {
        $manager = \core\di::get(\core_ai\manager::class);
        $actionconfig = [
            $actionclass => [
                'enabled' => true,
                'settings' => $settings + provider::get_action_setting_defaults($actionclass),
            ],
        ];
        return $manager->create_provider_instance(
            classname: '\\aiprovider_opencode\\provider',
            name: 'dummy',
            enabled: true,
            config: $config + ['apikey' => 'oc_sk_test'],
            actionconfig: $actionconfig,
        );
    }
}
