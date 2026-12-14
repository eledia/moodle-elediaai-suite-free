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
use block_elediaai_tutor\event\conversation_cleared;
use block_elediaai_tutor\local\turn_events;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_elediaai_chatengine\external\clear_conversation;
use local_elediaai_chatengine\local\thread_store;

/**
 * Delete one of the caller's tutor conversations and log it (task32).
 *
 * A thin wrapper around the chat engine's
 * {@see \local_elediaai_chatengine\external\clear_conversation}: the engine
 * keeps every rule about whose conversation may go and erases the backend's
 * transcript; the tutor adds the surface check and the log entry "Gespräch
 * gelöscht", which the engine cannot write because it does not know the
 * tutor's events.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_conversation extends external_api {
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
            'courseid' => new external_value(
                PARAM_INT,
                'Course the conversation belongs to, 0 for the global chat',
                VALUE_DEFAULT,
                0
            ),
            'threadid' => new external_value(
                PARAM_INT,
                'Conversation to delete, 0 to empty the current one',
                VALUE_DEFAULT,
                0
            ),
        ]);
    }

    /**
     * Delete the conversation and log it.
     *
     * @param int $contextid The context the chat is rendered in.
     * @param int $courseid The course, or 0 for the global chat.
     * @param int $threadid Conversation to delete, 0 to empty the current one.
     * @return array Whether a conversation was deleted or emptied.
     */
    public static function execute(int $contextid, int $courseid = 0, int $threadid = 0): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'contextid' => $contextid,
            'courseid' => $courseid,
            'threadid' => $threadid,
        ]);
        $courseid = max(0, (int) $params['courseid']);
        self::validate_context((new placement())->context($courseid));

        try {
            $surface = placement::use_surface((int) $params['contextid'], $courseid);
        } finally {
            placement::forget_surface();
        }

        // Named before it goes: emptying the current conversation names none.
        $threadid = (int) $params['threadid'];
        if ($threadid <= 0) {
            $current = thread_store::current(placement::component(), $courseid, (int) $USER->id);
            $objectid = $current !== null ? (int) $current->id : 0;
        } else {
            $objectid = $threadid;
        }

        $result = clear_conversation::execute(placement::component(), $courseid, $threadid);
        $cleared = !empty($result['cleared']);

        if ($cleared && $objectid > 0) {
            // The answers are gone, and the feedback on them with them (task45).
            \block_elediaai_tutor\local\feedback::delete_for_thread((int) $USER->id, $objectid);
            $blockinstanceid = turn_events::blockinstanceid($surface);
            conversation_cleared::create([
                'context' => turn_events::log_context($surface, $courseid),
                'objectid' => $objectid,
                'relateduserid' => (int) $USER->id,
                'other' => ['blockinstanceid' => $blockinstanceid],
            ])->trigger();
        }

        return ['cleared' => $cleared];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'cleared' => new external_value(PARAM_BOOL, 'Whether a conversation was deleted or emptied'),
        ]);
    }
}
