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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Who may read the plugin's documentation on the suite's help page.
 *
 * @package    local_elediaai_sources
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_sources\elediaai_core;

use local_elediaai_core\local\doc_access_provider as doc_access_provider_contract;

/**
 * The rule of the former `help.php` and `help_access` of this plugin (G-05).
 *
 * The help page used to require moodle/site:config, so the teachers who
 * actually operate the activity selection could not read the help for it.
 * Opened from a course, it asks for the capability that page asks for;
 * opened without a course, it stays an administrator page.
 */
final class doc_access_provider implements doc_access_provider_contract {
    /** @var string Capability of the teacher-facing activity selection. */
    public const COURSE_CAPABILITY = 'local/elediaai_sources:selectactivities';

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
