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

declare(strict_types=1);

namespace local_elediaai_chatengine\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_elediaai_chatengine\local\turn_abort;
use local_elediaai_chatengine\placement\registry;

/**
 * Stop an answer that is still being produced (feat10, task02).
 *
 * The panel sends every turn with a key of its own choosing; this files the
 * caller's wish to stop the turn with that key. The request producing the
 * answer looks at the wish while fragments arrive and before it stores the
 * turn, ends the connection to the backend and keeps what had arrived, marked
 * as aborted. The turn counts for the daily limit and the quota like any other.
 *
 * Only the caller's own turn: the wish is filed under the caller, so a key
 * somebody else learnt stops nothing of theirs. Access to the placement is
 * checked as for sending.
 *
 * `aborted` says that the wish was filed, not that the answer has already
 * stopped -- the panel does not wait for that, it stops listening at once.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class abort_turn extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Frankenstyle component of the placement'),
            'instanceid' => new external_value(PARAM_INT, 'Placement instance id, 0 for site-wide', VALUE_DEFAULT, 0),
            'turnkey' => new external_value(
                PARAM_ALPHANUMEXT,
                'The key the turn was sent with, at most ' . turn_abort::MAX_LENGTH . ' characters'
            ),
        ]);
    }

    /**
     * File the wish to stop the turn.
     *
     * @param string $component Frankenstyle component of the placement.
     * @param int $instanceid Placement instance id.
     * @param string $turnkey The key the turn was sent with.
     * @return array Whether the wish was filed.
     */
    public static function execute(string $component, int $instanceid, string $turnkey): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'instanceid' => $instanceid,
            'turnkey' => $turnkey,
        ]);

        $placement = registry::require_placement((string) $params['component']);
        $context = $placement->context((int) $params['instanceid']);
        self::validate_context($context);
        $placement->require_access((int) $params['instanceid'], (int) $USER->id);

        $key = turn_abort::normalise((string) $params['turnkey']);
        if ($key === '') {
            return ['aborted' => false];
        }
        turn_abort::request((int) $USER->id, $key);

        return ['aborted' => true];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'aborted' => new external_value(PARAM_BOOL, 'Whether the wish to stop the turn was filed'),
        ]);
    }
}
