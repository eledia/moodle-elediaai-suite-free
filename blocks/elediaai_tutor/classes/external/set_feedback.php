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
use block_elediaai_tutor\local\turn_events;
use block_elediaai_tutor\local\usage_meter;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Give, change or take back feedback on one tutor answer (feat14, task45).
 *
 * The answer decides the scope: it has to be an answer in the person's own
 * tutor conversation ({@see feedback::answer_scope()}), and its conversation's
 * course is where access is checked, as for a turn. The surface the panel was
 * rendered in is proven the same way and names the block instance. Rating 0
 * takes the feedback back. Every given feedback is also counted, without the
 * person, by the usage measurement (`feedback`), and every change is passed on
 * to the agent with `tutor_feedback`, best-effort ({@see feedback::forward()}, ai_suite#192).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_feedback extends external_api {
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
            'messageid' => new external_value(PARAM_INT, 'The answer: the chat engine\'s message id'),
            'rating' => new external_value(PARAM_INT, '1 helpful, -1 not helpful, 0 take the feedback back'),
            'reason' => new external_value(
                PARAM_ALPHA,
                'With not helpful optionally one of wrong, unclear, offtopic, source, other',
                VALUE_DEFAULT,
                ''
            ),
        ]);
    }

    /**
     * Store the feedback.
     *
     * @param int $contextid The context the chat is rendered in.
     * @param int $messageid The answer.
     * @param int $rating 1, -1 or 0.
     * @param string $reason Optional reason with -1.
     * @return array The feedback now stored: rating (0 for none) and reason.
     */
    public static function execute(int $contextid, int $messageid, int $rating, string $reason = ''): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'messageid' => $messageid,
            'rating' => $rating,
            'reason' => $reason,
        ]);
        $userid = (int) $USER->id;
        $messageid = (int) $params['messageid'];
        $rating = (int) $params['rating'];
        if (!in_array($rating, [feedback::HELPFUL, feedback::UNHELPFUL, 0], true)) {
            throw new \invalid_parameter_exception('rating must be 1, -1 or 0');
        }

        $courseid = (int) feedback::answer_scope($userid, $messageid)->courseid;
        $scope = new placement();
        $context = $scope->context($courseid);
        self::validate_context($context);
        $scope->require_access($courseid, $userid);
        try {
            $surface = placement::use_surface((int) $params['contextid'], $courseid);
        } finally {
            placement::forget_surface();
        }
        $blockinstanceid = turn_events::blockinstanceid($surface);

        if ($rating === 0) {
            feedback::clear($userid, $messageid);
            // Stored first; the agent hears of it afterwards, best-effort (ai_suite#192).
            feedback::forward($userid, $messageid, 0, null, $context);
            return ['rating' => 0, 'reason' => ''];
        }
        $reason = (string) $params['reason'];
        feedback::set($userid, $messageid, $rating, $reason === '' ? null : $reason, $blockinstanceid);
        feedback::forward($userid, $messageid, $rating, $reason === '' ? null : $reason, $context);
        usage_meter::record(
            'feedback',
            $courseid,
            $blockinstanceid,
            $userid,
            $rating === feedback::HELPFUL ? 'helpful' : 'unhelpful'
        );

        return ['rating' => $rating, 'reason' => $reason];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'rating' => new external_value(PARAM_INT, 'The stored rating: 1, -1, or 0 when none is stored'),
            'reason' => new external_value(PARAM_ALPHA, 'The stored reason, empty for none'),
        ]);
    }
}
