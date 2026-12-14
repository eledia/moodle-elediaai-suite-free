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

namespace local_elediaai_core\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_elediaai_core\local\palette;

/**
 * Everything the line can find, loaded once when it opens.
 *
 * Read-only and only for the person asking: there is no user parameter, so
 * nothing can be asked about anybody else. Guests get nothing, and a course
 * the person may not look into returns no steps rather than an error -- the
 * line opens on every page, and the course id comes from the page.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class palette_index extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course of the page, 0 for none', VALUE_DEFAULT, 0),
        ]);
    }

    /**
     * Build the index.
     *
     * @param int $courseid Course of the page.
     * @return array
     */
    public static function execute(int $courseid = 0): array {
        $params = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);

        self::validate_context(\core\context\system::instance());
        if (isguestuser()) {
            throw new \core\exception\moodle_exception('noguest');
        }
        if (!palette::is_enabled()) {
            throw new \core\exception\moodle_exception('palette_disabled', 'local_elediaai_core');
        }

        return palette::index((int) $params['courseid']);
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'courseid' => new external_value(PARAM_INT, 'The course whose steps are included, 0 for none'),
            'coursename' => new external_value(PARAM_TEXT, 'Name of that course, plain text'),
            'steps' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'name' => new external_value(PARAM_TEXT, 'Activity name, plain text'),
                'modname' => new external_value(PARAM_PLUGIN, 'Module name'),
                'modlabel' => new external_value(PARAM_TEXT, 'Module type, in the person\'s language'),
                'chapter' => new external_value(PARAM_TEXT, 'Chapter, numbered as the path counts it'),
                'url' => new external_value(PARAM_URL, 'Activity URL'),
            ])),
            'courses' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Course id'),
                'name' => new external_value(PARAM_TEXT, 'Course name, plain text'),
                'hint' => new external_value(PARAM_TEXT, 'Short name, plain text'),
                'url' => new external_value(PARAM_URL, 'Course URL'),
            ])),
            'actions' => new external_multiple_structure(new external_single_structure([
                'key' => new external_value(PARAM_ALPHANUMEXT, 'Action key'),
                'label' => new external_value(PARAM_TEXT, 'Label'),
                'hint' => new external_value(PARAM_TEXT, 'Second line'),
                'url' => new external_value(PARAM_URL, 'Where it leads'),
            ])),
        ]);
    }
}
