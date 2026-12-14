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

namespace block_elediaai_tutor\external;

use block_elediaai_tutor\chatengine\placement;
use block_elediaai_tutor\local\turn_events;
use block_elediaai_tutor\local\usage_meter;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Count one tutor action for the pseudonymous usage measurement (task33).
 *
 * Access is checked like a send: the placement's gates for the course scope
 * and the surface the panel was rendered in. The block instance is taken from
 * that proven surface; the client's value only has to agree with it. An
 * action the meter does not know is discarded without an error, so an older
 * panel cannot break on a newer server or the other way round.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class record_usage extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(
                PARAM_INT,
                'Where the chat is rendered: the block instance, or the course or system context of a standalone page'
            ),
            'courseid' => new external_value(PARAM_INT, 'Course the tutor is used in, 0 for the global chat', VALUE_DEFAULT, 0),
            'blockinstanceid' => new external_value(PARAM_INT, 'Block instance of the surface, 0 without one', VALUE_DEFAULT, 0),
            'event' => new external_value(
                PARAM_ALPHANUMEXT,
                'What happened: one of usage_meter::EVENTS, e.g. open, style, feedback or flowstart'
            ),
            'value' => new external_value(PARAM_ALPHANUMEXT, 'Optional short value, e.g. the answer style', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Count the action.
     *
     * @param int $contextid The context the chat is rendered in.
     * @param int $courseid The course, or 0 for the global chat.
     * @param int $blockinstanceid The block instance the client names.
     * @param string $event The action.
     * @param string $value Optional short value.
     * @return array Whether it was counted.
     */
    public static function execute(int $contextid, int $courseid, int $blockinstanceid, string $event, string $value = ''): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'blockinstanceid' => $blockinstanceid,
            'event' => $event,
            'value' => $value,
        ]);
        $courseid = max(0, (int) $params['courseid']);
        $scope = new placement();
        self::validate_context($scope->context($courseid));
        $scope->require_access($courseid, (int) $USER->id);
        try {
            $surface = placement::use_surface((int) $params['contextid'], $courseid);
        } finally {
            placement::forget_surface();
        }

        $proven = turn_events::blockinstanceid($surface);
        if ((int) $params['blockinstanceid'] !== $proven) {
            return ['recorded' => false];
        }

        $recorded = usage_meter::record(
            (string) $params['event'],
            $courseid,
            $proven,
            (int) $USER->id,
            (string) $params['value']
        );

        return ['recorded' => $recorded];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'recorded' => new external_value(PARAM_BOOL, 'Whether the action was counted'),
        ]);
    }
}
