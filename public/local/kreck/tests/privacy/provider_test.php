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
 * Privacy metadata tests.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\privacy;

use core_privacy\local\metadata\collection;

defined('MOODLE_INTERNAL') || die();

#[\PHPUnit\Framework\Attributes\CoversClass(\local_kreck\privacy\provider::class)]
final class provider_test extends \advanced_testcase {

    public function test_ai_assistant_data_flows_are_declared(): void {
        $items = [];
        foreach (provider::get_metadata(new collection('local_kreck'))->get_collection() as $item) {
            $items[$item->get_name()] = $item;
        }

        $this->assertArrayHasKey('kreck_ai_provider', $items);
        $this->assertSame(['question', 'history', 'data'], array_keys($items['kreck_ai_provider']->get_privacy_fields()));
        // Moodle's own AI log keeps prompts and replies in plain text; that must be disclosed.
        $this->assertArrayHasKey('core_ai', $items);
    }

    public function test_every_declared_string_exists(): void {
        $sm = get_string_manager();
        foreach (provider::get_metadata(new collection('local_kreck'))->get_collection() as $item) {
            $this->assertTrue($sm->string_exists($item->get_summary(), 'local_kreck') || $sm->string_exists($item->get_summary(), 'core_ai'),
                $item->get_summary());
            foreach ($item->get_privacy_fields() as $stringid) {
                $this->assertTrue($sm->string_exists($stringid, 'local_kreck'), $stringid);
            }
        }
    }
}
