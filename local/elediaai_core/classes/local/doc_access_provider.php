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
 * Who may read a plugin's documentation on the suite's help page.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\local;

/**
 * A plugin's own reading rule for `doc.php`.
 *
 * A plugin implements it as `<component>\elediaai_core\doc_access_provider`.
 * Without one, its documentation is readable for whoever sees one of its
 * tiles on the dashboard ({@see feature_docs::context()}). With one, the
 * plugin decides in addition, and only it can open the page from a course.
 *
 * The provider only answers; it does not call require_login() and does not
 * throw. `doc.php` has logged the reader in, with the course when there is
 * one.
 */
interface doc_access_provider {
    /**
     * The context the current user may read the documentation in, or null.
     *
     * @param \stdClass|null $course The course the page was opened from, or null.
     * @return \core\context|null The course or system context; null when the user may not read it.
     */
    public static function context(?\stdClass $course): ?\core\context;
}
