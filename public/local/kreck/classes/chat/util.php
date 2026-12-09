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
 * Small helpers shared by chat tools: plain-text conversion, dates, name formatting.
 *
 * @package   local_kreck
 * @copyright 2026 KRECK MicroLearn
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kreck\chat;

defined('MOODLE_INTERNAL') || die();

/**
 * Helpers. Everything that leaves a tool as text passes through plain() so the model never receives
 * HTML, scripts or markup that could carry hidden instructions.
 */
final class util {

    /**
     * Convert stored rich text to short plain text: clean/format it with Moodle, strip tags, collapse space.
     *
     * @param string|null $text
     * @param int $format FORMAT_* constant
     * @param \context $context Context used for filters/cleaning.
     * @param int $max Maximum characters.
     * @return string
     */
    public static function plain(?string $text, int $format, \context $context, int $max = 300): string {
        if ($text === null || trim($text) === '') {
            return '';
        }
        $html = format_text($text, $format, ['context' => $context, 'noclean' => false, 'para' => false]);
        return shorten_text(self::strip($html), $max, true);
    }

    /**
     * Strip markup from already-cleaned HTML without changing the wording (html_to_text() would
     * upper-case bold text), decode entities and collapse whitespace.
     *
     * @param string $html
     * @return string
     */
    public static function strip(string $html): string {
        $html = preg_replace('~<(br|/p|/div|/li|/tr|/h[1-6])\b[^>]*>~i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * A date/time for people.
     *
     * @param int $timestamp
     * @return string
     */
    public static function when(int $timestamp): string {
        return userdate($timestamp, get_string('strftimedatetimeshort', 'langconfig'));
    }

    /**
     * A date only.
     *
     * @param int $timestamp
     * @return string
     */
    public static function day(int $timestamp): string {
        return userdate($timestamp, get_string('strftimedaydate', 'langconfig'));
    }

    /**
     * Formatted course display name.
     *
     * @param \stdClass|\core_course_list_element $course
     * @return string
     */
    public static function course_name($course): string {
        return format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]);
    }
}
