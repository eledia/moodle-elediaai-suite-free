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
 * Admin setting for the upper bound of one text answer.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\admin;

use local_elediaai_core\local\quota_manager;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/adminlib.php');

/**
 * A whole number that is not below the lowest value the suite accepts for the answer bound (#224).
 */
class setting_max_completion_tokens extends \admin_setting_configtext {
    /**
     * Create the setting.
     *
     * @param string $name Unique setting name, `plugin/name`.
     * @param string $visiblename Label.
     * @param string $description Description.
     * @param int $defaultsetting Default value.
     */
    public function __construct(string $name, string $visiblename, string $description, int $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_INT);
    }

    #[\Override]
    public function validate($data) {
        $result = parent::validate($data);
        if ($result !== true) {
            return $result;
        }
        $minimum = quota_manager::MIN_MAX_COMPLETION_TOKENS;
        if ((int) $data < $minimum) {
            return get_string('quota_max_completion_tokens_min', 'local_elediaai_core', $minimum);
        }
        return true;
    }
}
