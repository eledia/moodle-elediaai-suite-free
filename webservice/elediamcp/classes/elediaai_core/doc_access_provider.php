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
 * Who may read the MCP help on the suite's help page.
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace webservice_elediamcp\elediaai_core;

use local_elediaai_core\local\doc_access_provider as doc_access_provider_contract;
use webservice_elediamcp\output\shell;

/**
 * The rule of the former `help.php`: no guest, and {@see shell::can_view_help()}.
 *
 * The help explains tokens, clients and OAuth consent, so everyone who issues
 * tokens reads it, not only administrators (G-05). The MCP has no course
 * pages, so a course changes nothing.
 */
final class doc_access_provider implements doc_access_provider_contract {
    /**
     * The context the current user may read the help in, or null.
     *
     * @param \stdClass|null $course Ignored; the help is a site page.
     * @return \core\context|null
     */
    public static function context(?\stdClass $course): ?\core\context {
        if (!isloggedin() || isguestuser() || !shell::can_view_help()) {
            return null;
        }
        return \core\context\system::instance();
    }
}
