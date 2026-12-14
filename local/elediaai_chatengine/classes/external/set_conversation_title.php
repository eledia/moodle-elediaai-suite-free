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
use local_elediaai_chatengine\local\thread_store;
use local_elediaai_chatengine\placement\conversation_titles;
use local_elediaai_chatengine\placement\registry;

/**
 * Set or clear the title of one of the caller's own conversations (feat10).
 *
 * The title is plain text, at most 255 characters; a longer one is cut. An
 * empty title removes it -- or, for a placement that names conversations
 * ({@see conversation_titles}), returns the conversation to the default its
 * first question gives it.
 *
 * Only for the owner, and only for a conversation of the placement and
 * instance named: a thread of another surface counts as not there, as in
 * {@see clear_conversation}.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class set_conversation_title extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'component' => new external_value(PARAM_COMPONENT, 'Frankenstyle component of the placement'),
            'instanceid' => new external_value(PARAM_INT, 'Placement instance id, 0 for site-wide'),
            'threadid' => new external_value(PARAM_INT, 'The conversation to name'),
            // Raw on the way in: a title with markup is not refused, it is
            // stored as text (tags removed) by thread_store::set_title().
            'title' => new external_value(PARAM_RAW, 'The title as plain text, markup is removed; empty removes it'),
        ]);
    }

    /**
     * Set the title.
     *
     * @param string $component Frankenstyle component of the placement.
     * @param int $instanceid Placement instance id.
     * @param int $threadid The conversation.
     * @param string $title The title, '' to remove it.
     * @return array The title as stored.
     * @throws \moodle_exception When the conversation is not the caller's, or not here.
     */
    public static function execute(string $component, int $instanceid, int $threadid, string $title): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'component' => $component,
            'instanceid' => $instanceid,
            'threadid' => $threadid,
            'title' => $title,
        ]);

        $placement = registry::require_placement((string) $params['component']);
        $context = $placement->context((int) $params['instanceid']);
        self::validate_context($context);
        $placement->require_access((int) $params['instanceid'], (int) $USER->id);

        $thread = thread_store::owned((int) $params['threadid'], (int) $USER->id);
        $here = $thread !== null && (string) $thread->placement === (string) $params['component']
            && (int) $thread->instanceid === (int) $params['instanceid'];
        if (!$here) {
            throw new \moodle_exception('error_thread_not_found', 'local_elediaai_chatengine');
        }

        $wanted = trim(clean_param((string) $params['title'], PARAM_TEXT));
        if ($wanted === '' && $placement instanceof conversation_titles) {
            $first = thread_store::first_question((int) $thread->id);
            $wanted = $first === '' ? '' : (string) $placement->default_title((int) $params['instanceid'], $first);
        }
        thread_store::set_title((int) $thread->id, $wanted);

        $stored = thread_store::owned((int) $thread->id, (int) $USER->id);

        return ['title' => (string) ($stored->title ?? '')];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'title' => new external_value(PARAM_TEXT, 'The title as stored, empty when the conversation has none'),
        ]);
    }
}
