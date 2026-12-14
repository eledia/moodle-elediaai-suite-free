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
 * Who may read the tutor's documentation on the suite's help page.
 *
 * @package    block_elediaai_tutor
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_elediaai_tutor\elediaai_core;

use local_elediaai_core\local\doc_access_provider as doc_access_provider_contract;

/**
 * The rule of the former `help.php` of this block (G-05).
 *
 * In a course: whoever sets the tutor up there (`block/elediaai_tutor:manage`),
 * so the teacher reads the help where she uses it. Without a course: the
 * administration (`moodle/site:config`).
 */
final class doc_access_provider implements doc_access_provider_contract {
    /** @var string Capability of the teacher who sets the tutor up in a course. */
    public const COURSE_CAPABILITY = 'block/elediaai_tutor:manage';

    /**
     * The context the current user may read the documentation in, or null.
     *
     * @param \stdClass|null $course The course the page was opened from, or null.
     * @return \core\context|null
     */
    public static function context(?\stdClass $course): ?\core\context {
        if ($course !== null && (int) $course->id !== (int) SITEID) {
            $context = \core\context\course::instance((int) $course->id);
            return has_capability(self::COURSE_CAPABILITY, $context) ? $context : null;
        }
        $context = \core\context\system::instance();
        return has_capability('moodle/site:config', $context) ? $context : null;
    }
}
