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
use core_external\external_single_structure;
use core_external\external_value;
use local_elediaai_core\local\feature_switch;

/**
 * Switch a suite feature on or off from its dashboard tile.
 *
 * The JavaScript door to {@see feature_switch::set()}; the form post in
 * `index.php` is the other one. Both write the same config the settings page
 * writes, and both refuse the same things: anyone without
 * `moodle/site:config`, an id the registry does not know, and a feature that
 * has no switch (the AI marking, placeholders).
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_feature_enabled extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'featureid' => new external_value(PARAM_ALPHANUMEXT, 'Feature id as the registry knows it'),
            'enabled' => new external_value(PARAM_BOOL, 'Whether the feature should be switched on'),
        ]);
    }

    /**
     * Switch the feature.
     *
     * @param string $featureid Feature id.
     * @param bool $enabled The state asked for.
     * @return array The feature id and the state now stored.
     */
    public static function execute(string $featureid, bool $enabled): array {
        $params = self::validate_parameters(self::execute_parameters(), [
            'featureid' => $featureid,
            'enabled' => $enabled,
        ]);

        $context = \core\context\system::instance();
        self::validate_context($context);
        require_capability(feature_switch::CAPABILITY, $context);

        $now = feature_switch::set((string) $params['featureid'], (bool) $params['enabled']);

        return [
            'featureid' => (string) $params['featureid'],
            'enabled' => $now,
        ];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'featureid' => new external_value(PARAM_ALPHANUMEXT, 'Feature id'),
            'enabled' => new external_value(PARAM_BOOL, 'Whether the feature is now switched on'),
        ]);
    }
}
