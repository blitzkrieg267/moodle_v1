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
 * Tool: the asker's own fee balance (students only, and only if the site allows it).
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat\tools;

use local_kreck\api;
use local_kreck\chat\access;
use local_kreck\chat\denied_exception;
use local_kreck\chat\kreckdata;
use local_kreck\chat\tool;

defined('MOODLE_INTERNAL') || die();

/**
 * Own fee balance. Offered to the model only when the "students may ask about fees" setting is on, and
 * checked again at run time.
 */
class my_fees implements tool {

    #[\Override]
    public function name(): string {
        return 'my_fees';
    }

    #[\Override]
    public function description(): string {
        return 'The user\'s own school fee balance and payment status.';
    }

    #[\Override]
    public function roles(): array {
        return empty(get_config('local_kreck', 'chatstudentsseefees')) ? [] : [access::STUDENT];
    }

    #[\Override]
    public function args(): array {
        return [];
    }

    #[\Override]
    public function keywords(): array {
        return ['fees', 'fee balance', 'school fees', 'how much do i owe', 'balance', 'payment'];
    }

    #[\Override]
    public function run(access $access, array $args): array {
        global $USER;

        if ($access->userid() !== (int) $USER->id || !$access->can_see_fees()) {
            throw new denied_exception('fees not available to this asker');
        }
        return kreckdata::fees(api::get_learner_summary($access->userid()));
    }
}
