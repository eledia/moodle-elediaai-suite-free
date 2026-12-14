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
use block_elediaai_tutor\local\feedback;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * The person's own feedback on answers restored from the history (feat14, task45, feat20.AC04).
 *
 * Access as for a turn in the scope (placement gates, proven surface). Only
 * the calling person's rows are read; ids of other persons' answers simply
 * have none.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_feedback extends external_api {
    /** @var int Most answers asked about at once (a restored conversation). */
    private const MAX_IDS = 200;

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
            'messageids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'An answer: the chat engine\'s message id'),
                'The answers'
            ),
        ]);
    }

    /**
     * Read the feedback.
     *
     * @param int $contextid The context the chat is rendered in.
     * @param int $courseid The course, or 0 for the global chat.
     * @param int[] $messageids The answers.
     * @return array {feedback: [{messageid, rating, reason}]}
     */
    public static function execute(int $contextid, int $courseid, array $messageids): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'messageids' => $messageids,
        ]);
        $courseid = max(0, (int) $params['courseid']);
        $scope = new placement();
        self::validate_context($scope->context($courseid));
        $scope->require_access($courseid, (int) $USER->id);
        try {
            placement::use_surface((int) $params['contextid'], $courseid);
        } finally {
            placement::forget_surface();
        }

        $ids = array_slice(array_map('intval', $params['messageids']), 0, self::MAX_IDS);
        $out = [];
        foreach (feedback::for_messages((int) $USER->id, $ids) as $row) {
            $out[] = ['messageid' => $row->messageid, 'rating' => $row->rating, 'reason' => (string) $row->reason];
        }

        return ['feedback' => $out];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'feedback' => new external_multiple_structure(new external_single_structure([
                'messageid' => new external_value(PARAM_INT, 'The answer'),
                'rating' => new external_value(PARAM_INT, '1 helpful, -1 not helpful'),
                'reason' => new external_value(PARAM_ALPHA, 'The reason, empty for none'),
            ])),
        ]);
    }
}
