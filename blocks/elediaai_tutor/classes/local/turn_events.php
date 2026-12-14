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

namespace block_elediaai_tutor\local;

use block_elediaai_tutor\event\conversation_created;
use block_elediaai_tutor\event\message_sent;
use block_elediaai_tutor\event\response_received;
use local_elediaai_chatengine\local\message;
use local_elediaai_chatengine\local\thread_store;

/**
 * The log entries of one tutor turn (task32, feat12.AC01, AC02).
 *
 * Both front doors -- the buffered external function and `stream.php` --
 * report a turn the same way: "Nachricht gesendet" as soon as the send was
 * accepted at the door, then "Gespräch begonnen" and "Antwort erhalten" once
 * the turn has run. The buffered path knows its result; the stream path does
 * not (the engine's stream runner turns every failure into an error frame), so
 * there the result is read back from the conversation store: the answer is the
 * stored assistant turn whose id lies above the mark taken before the turn --
 * the same id the `final` frame reports as `messageid` (feat10, task35) -- and
 * the engine stores none for a failed or refused turn. Ids instead of
 * timestamps: two turns within one second used to be told apart by time only.
 *
 * No entry carries the question or the answer (see {@see event_without_text}).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class turn_events {
    /** @var string[] Origins the engine reports for an answer. */
    private const ORIGINS = ['grounded', 'general', 'mcp'];

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The block instance behind a surface context, 0 when there is none.
     *
     * @param \context $context The proven surface.
     * @return int
     */
    public static function blockinstanceid(\context $context): int {
        return $context->contextlevel === CONTEXT_BLOCK ? (int) $context->instanceid : 0;
    }

    /**
     * Log that a send was accepted at the door.
     *
     * Called after login, sesskey and the surface check and before the engine
     * runs the turn -- so a turn the engine refuses afterwards (quiz lock,
     * daily limit, length) or the backend fails still counts as sent.
     *
     * @param \context $context The surface the turn was sent from.
     * @param int $courseid The conversation's course, 0 site-wide.
     * @param int $blockinstanceid The block instance, 0 without one.
     * @return void
     */
    public static function message_sent(\context $context, int $courseid, int $blockinstanceid): void {
        message_sent::create([
            'context' => self::log_context($context, $courseid),
            'other' => ['blockinstanceid' => $blockinstanceid],
        ])->trigger();
    }

    /**
     * The highest stored message id, taken before a streamed turn runs.
     *
     * Message ids are the table's sequence, so every turn stored after this
     * call has a higher id -- the answer of this turn included, whose id is the
     * `messageid` of the `final` frame. The stream path reads the answer back
     * by that rule instead of by second-resolution timestamps (task35).
     *
     * @return int The mark, 0 when nothing is stored yet.
     */
    public static function message_mark(): int {
        global $DB;

        return (int) $DB->get_field_sql('SELECT MAX(id) FROM {local_elediaai_chateng_msg}');
    }

    /**
     * Log what a turn produced: a new conversation and an answer.
     *
     * @param \context $context The surface the turn was sent from.
     * @param int $courseid The conversation's course, 0 site-wide.
     * @param int $blockinstanceid The block instance, 0 without one.
     * @param int $userid Who sent the turn.
     * @param int $startedat When the turn was handed to the engine.
     * @param array|null $result The engine's result on the buffered path; null
     *        on the stream path, which reads it back from the conversation store.
     * @param int $messagemark On the stream path: {@see self::message_mark()} from
     *        before the turn; the answer is the assistant turn stored above it.
     * @return void
     */
    public static function after_turn(
        \context $context,
        int $courseid,
        int $blockinstanceid,
        int $userid,
        int $startedat,
        ?array $result,
        int $messagemark = 0
    ): void {
        if ($result !== null) {
            $thread = thread_store::owned((int) ($result['threadid'] ?? 0), $userid);
            $answer = empty($result['iserror'])
                ? ['origin' => (string) ($result['origin'] ?? ''), 'sources' => count((array) ($result['sources'] ?? []))]
                : null;
        } else {
            $thread = thread_store::current(\block_elediaai_tutor\chatengine\placement::component(), $courseid, $userid);
            $answer = $thread !== null ? self::stored_answer((int) $thread->id, $messagemark) : null;
        }

        if ($thread === null) {
            return;
        }
        $context = self::log_context($context, $courseid);

        if (self::is_new($thread, $startedat, $result === null ? $messagemark : null)) {
            conversation_created::create([
                'context' => $context,
                'objectid' => (int) $thread->id,
                'relateduserid' => $userid,
                'other' => ['blockinstanceid' => $blockinstanceid],
            ])->trigger();
        }

        if ($answer !== null && in_array($answer['origin'], self::ORIGINS, true)) {
            response_received::create([
                'context' => $context,
                'other' => [
                    'origin' => $answer['origin'],
                    'sources' => $answer['sources'],
                    'blockinstanceid' => $blockinstanceid,
                ],
            ])->trigger();
        }
    }

    /**
     * Whether this turn began the conversation.
     *
     * Holding exactly the one question of this turn: two turns within the same
     * second would otherwise both claim a conversation the first one began.
     * On the stream path that question has to lie above the message mark; on
     * the buffered path the conversation has to be created since the turn
     * started.
     *
     * @param \stdClass $thread The conversation.
     * @param int $startedat When the turn started.
     * @param int|null $messagemark The message mark on the stream path, null on the buffered one.
     * @return bool
     */
    private static function is_new(\stdClass $thread, int $startedat, ?int $messagemark): bool {
        if ($messagemark === null && (int) $thread->timecreated < $startedat) {
            return false;
        }
        $questions = array_values(array_filter(
            thread_store::messages((int) $thread->id),
            static fn(message $turn): bool => $turn->role === message::ROLE_USER
        ));
        if (count($questions) !== 1) {
            return false;
        }

        return $messagemark === null || $questions[0]->id > $messagemark;
    }

    /**
     * The answer this turn stored, read back on the stream path.
     *
     * The last stored turn has to be an assistant turn stored after the mark,
     * directly after this turn's question: the engine stores no assistant turn
     * for a failed or refused turn, and an answer at or below the mark is an
     * older one -- even when it was stored within the same second.
     *
     * @param int $threadid The conversation.
     * @param int $messagemark The highest message id before the turn.
     * @return array{origin: string, sources: int}|null
     */
    private static function stored_answer(int $threadid, int $messagemark): ?array {
        $turns = thread_store::messages($threadid);
        $last = array_pop($turns);
        $before = array_pop($turns);
        if ($last === null || $last->role !== message::ROLE_ASSISTANT || $last->id <= $messagemark) {
            return null;
        }
        if ($before === null || $before->role !== message::ROLE_USER || $before->id <= $messagemark) {
            return null;
        }

        return ['origin' => $last->origin !== '' ? $last->origin : 'general', 'sources' => count($last->sources)];
    }

    /**
     * The context an entry is logged in.
     *
     * The surface, when it belongs to the conversation's course -- the block
     * on the course page, the tutor page of the course. A surface elsewhere (a
     * block fixed to another course, the Dashboard) logs in the conversation's
     * own context instead, so the entry lands in the course log it belongs to
     * and the event's course always matches its context.
     *
     * @param \context $surface The surface the turn was sent from.
     * @param int $courseid The conversation's course, 0 site-wide.
     * @return \context
     */
    public static function log_context(\context $surface, int $courseid): \context {
        $coursecontext = $surface->get_course_context(false);
        $surfacecourse = $coursecontext ? (int) $coursecontext->instanceid : 0;
        if ($courseid > 0) {
            return $surfacecourse === $courseid ? $surface : \core\context\course::instance($courseid);
        }

        return $surfacecourse === 0 || $surfacecourse === SITEID ? $surface : \core\context\system::instance();
    }
}
