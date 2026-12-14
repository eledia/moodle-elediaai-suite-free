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

use local_elediaai_chatengine\adapter\adapter;
use local_elediaai_chatengine\backend_resolver;
use local_elediaai_chatengine\local\connection;
use local_elediaai_chatengine\local\message;
use local_elediaai_chatengine\local\thread_store;
use local_elediaai_core\local\insights;

/**
 * Feedback on single answers of the tutor (feat14, task45; q11, q16, adr08).
 *
 * One row per person and answer: "helpful" (1) or "not helpful" (-1), for the
 * latter optionally one reason from a fixed list, never free text. The answer
 * is addressed by the engine's message id (feat10), so feedback works for a
 * fresh answer and for one restored from the history alike. An answer may
 * only be rated by the person whose conversation it is, and only when the
 * conversation is the tutor's.
 *
 * Stored with the person (one per answer, export, deletion); teachers see it
 * only aggregated and without names ({@see self::aggregate()}, feat18). Kept
 * as long as the core's turn log, like the usage measurement (q16).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback {
    /** @var string The table. */
    public const TABLE = 'block_elediaai_tutor_feedback';

    /** @var int "Helpful". */
    public const HELPFUL = 1;

    /** @var int "Not helpful". */
    public const UNHELPFUL = -1;

    /** @var string[] Reasons a person may give for "not helpful", in display order (q17). */
    public const REASONS = ['wrong', 'unclear', 'offtopic', 'source', 'other'];

    /** @var int Questions rated "not helpful" listed at most (task54). */
    public const QUESTION_LIMIT = 50;

    /** @var int Characters of such a question shown at most. */
    public const QUESTION_LENGTH = 300;

    /**
     * Record or change a person's feedback on an answer.
     *
     * @param int $userid The person.
     * @param int $messageid The answer (engine message id).
     * @param int $rating {@see self::HELPFUL} or {@see self::UNHELPFUL}.
     * @param string|null $reason One of {@see self::REASONS} with "not helpful", otherwise null.
     * @param int $blockinstanceid The block instance the person gave it in, 0 for a surface without one.
     * @return void
     * @throws \invalid_parameter_exception For a rating or reason outside the lists.
     * @throws \moodle_exception When the answer is not the person's tutor answer.
     */
    public static function set(int $userid, int $messageid, int $rating, ?string $reason, int $blockinstanceid = 0): void {
        global $DB;

        if ($rating !== self::HELPFUL && $rating !== self::UNHELPFUL) {
            throw new \invalid_parameter_exception('rating must be 1 or -1');
        }
        $reason = ($reason === null || $reason === '') ? null : $reason;
        if ($reason !== null && ($rating !== self::UNHELPFUL || !in_array($reason, self::REASONS, true))) {
            throw new \invalid_parameter_exception('reason must be one of ' . implode(', ', self::REASONS)
                . ' and only with "not helpful"');
        }
        $answer = self::answer_scope($userid, $messageid);

        $now = time();
        $existing = $DB->get_record(self::TABLE, ['userid' => $userid, 'messageid' => $messageid]);
        if ($existing) {
            $existing->rating = $rating;
            $existing->reason = $reason;
            $existing->timemodified = $now;
            $DB->update_record(self::TABLE, $existing);
            return;
        }
        $DB->insert_record(self::TABLE, (object) [
            'userid' => $userid,
            'courseid' => (int) $answer->courseid,
            'contextid' => (int) $answer->contextid,
            'blockinstanceid' => max(0, $blockinstanceid),
            'threadid' => (int) $answer->threadid,
            'messageid' => $messageid,
            'rating' => $rating,
            'reason' => $reason,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
    }

    /**
     * Pass a rating, as it is now stored, on to the agent (ai_suite#192, rag_server_spec A.8).
     *
     * Called after the rating was stored here, which stays the record: the
     * agent attaches it to the turn the answer came from, so its owners find
     * the answers learners were unhappy with. Each call carries the whole
     * state, so a changed or withdrawn rating is simply sent again.
     *
     * Not called for an answer without a request id (stored before the engine
     * kept one, or from a backend not asked over HTTP), for a conversation the
     * agent never named, or with the switch `enabletool_feedback` off.
     * Best-effort: a failure is logged ({@see \block_elediaai_tutor\event\rag_request_failed},
     * reason `feedback`) and never shown; the local rating stays.
     *
     * @param int $userid The person.
     * @param int $messageid The answer (engine message id).
     * @param int $rating 1, -1, or 0 for a rating taken back.
     * @param string|null $reason The stored reason; sent only with -1.
     * @param \context|null $context Where the person rated, for the failure event.
     * @param adapter|null $adapter Optional injected backend (tests).
     * @return bool True when the agent accepted the call; false when it was not made or failed.
     * @throws \moodle_exception When the answer is not the person's tutor answer.
     */
    public static function forward(
        int $userid,
        int $messageid,
        int $rating,
        ?string $reason,
        ?\context $context = null,
        ?adapter $adapter = null
    ): bool {
        $answer = self::answer_scope($userid, $messageid);
        $requestid = (string) ($answer->requestid ?? '');
        $convkey = (string) ($answer->convkey ?? '');
        if ($requestid === '' || $convkey === '' || connection::tool_name('feedback') === '') {
            return false;
        }

        $arguments = [
            'conversation_id' => $convkey,
            'message_id' => $requestid,
            'rating' => $rating,
        ];
        if ($rating === self::UNHELPFUL && $reason !== null && $reason !== '') {
            $arguments['reason'] = $reason;
        }

        try {
            $adapter ??= backend_resolver::active();
            if ($adapter === null) {
                return false;
            }
            $result = $adapter->call_tool('feedback', $arguments, $userid);
            if (!empty($result['iserror'])) {
                throw new \moodle_exception('error_tool_error', 'local_elediaai_chatengine');
            }
            return true;
        } catch (\Throwable $e) {
            \block_elediaai_tutor\event\rag_request_failed::create([
                'context' => $context ?? \context_system::instance(),
                'userid' => $userid,
                'other' => ['reason' => 'feedback'],
            ])->trigger();
            debugging('block_elediaai_tutor: feedback could not be passed on: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return false;
        }
    }

    /**
     * Take a person's feedback on an answer back.
     *
     * @param int $userid The person.
     * @param int $messageid The answer.
     * @return void
     * @throws \moodle_exception When the answer is not the person's tutor answer.
     */
    public static function clear(int $userid, int $messageid): void {
        global $DB;

        self::answer_scope($userid, $messageid);
        $DB->delete_records(self::TABLE, ['userid' => $userid, 'messageid' => $messageid]);
    }

    /**
     * A person's feedback on some answers.
     *
     * @param int $userid The person.
     * @param int[] $messageids The answers.
     * @return array<int, \stdClass> Message id => {messageid, rating, reason}; answers without feedback are left out.
     */
    public static function for_messages(int $userid, array $messageids): array {
        global $DB;

        $messageids = array_values(array_unique(array_filter(array_map('intval', $messageids), fn($id) => $id > 0)));
        if ($messageids === []) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($messageids, SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $rows = $DB->get_records_select(
            self::TABLE,
            "userid = :userid AND messageid {$in}",
            $params,
            '',
            'messageid, rating, reason'
        );
        $out = [];
        foreach ($rows as $row) {
            $out[(int) $row->messageid] = (object) [
                'messageid' => (int) $row->messageid,
                'rating' => (int) $row->rating,
                'reason' => $row->reason === null ? null : (string) $row->reason,
            ];
        }
        return $out;
    }

    /**
     * Delete all feedback of a person (self-deletion, account deletion, privacy).
     *
     * @param int $userid The person.
     * @return int Rows deleted.
     */
    public static function delete_for_user(int $userid): int {
        global $DB;

        $count = $DB->count_records(self::TABLE, ['userid' => $userid]);
        if ($count > 0) {
            $DB->delete_records(self::TABLE, ['userid' => $userid]);
        }
        return $count;
    }

    /**
     * Delete a person's feedback on the answers of one conversation (the conversation was deleted).
     *
     * @param int $userid The person.
     * @param int $threadid The conversation.
     * @return int Rows deleted.
     */
    public static function delete_for_thread(int $userid, int $threadid): int {
        global $DB;

        $conditions = ['userid' => $userid, 'threadid' => $threadid];
        $count = $DB->count_records(self::TABLE, $conditions);
        if ($count > 0) {
            $DB->delete_records(self::TABLE, $conditions);
        }
        return $count;
    }

    /**
     * Feedback of a course since a point in time, without persons (for the metrics and feat18).
     *
     * With $details also what the teachers' page "KI-Auswertung" shows
     * (task54, feat18.AC02): the course of the feedback per day and the
     * questions whose answer was rated "not helpful" -- the text of the
     * person's question before the rated answer in the engine's store, never
     * who asked it.
     *
     * @param int $courseid The course; 0 counts every course and the global chat.
     * @param int $since Timestamp; feedback last changed before it is left out.
     * @param bool $details Also perday and questions.
     * @return \stdClass total, helpful, unhelpful, persons (distinct), reasons (reason => count, every reason),
     *         helpfulpct (int, null without feedback), withoutreason (unhelpful without a reason); with $details
     *         perday (midnight => {helpful, unhelpful}, oldest first, server time zone) and questions (list of
     *         {question, reason|null}, newest first, at most {@see self::QUESTION_LIMIT}).
     */
    public static function aggregate(int $courseid, int $since, bool $details = false): \stdClass {
        global $DB;

        $where = 'timemodified >= :since';
        $params = ['since' => $since];
        if ($courseid > 0) {
            $where .= ' AND courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        $out = (object) [
            'total' => 0,
            'helpful' => 0,
            'unhelpful' => 0,
            'persons' => (int) $DB->get_field_sql(
                "SELECT COUNT(DISTINCT userid) FROM {" . self::TABLE . "} WHERE {$where}",
                $params
            ),
            'reasons' => array_fill_keys(self::REASONS, 0),
        ];
        $rows = $DB->get_recordset_sql(
            "SELECT rating, reason, COUNT(1) AS total
               FROM {" . self::TABLE . "}
              WHERE {$where}
           GROUP BY rating, reason",
            $params
        );
        foreach ($rows as $row) {
            $total = (int) $row->total;
            $out->total += $total;
            if ((int) $row->rating === self::HELPFUL) {
                $out->helpful += $total;
            } else {
                $out->unhelpful += $total;
                if ($row->reason !== null && array_key_exists($row->reason, $out->reasons)) {
                    $out->reasons[$row->reason] += $total;
                }
            }
        }
        $rows->close();
        $out->helpfulpct = $out->total > 0 ? (int) round($out->helpful * 100 / $out->total) : null;
        $out->withoutreason = $out->unhelpful - array_sum($out->reasons);
        if ($details) {
            $out->perday = self::per_day($where, $params);
            $out->questions = self::unhelpful_questions($where, $params);
        }
        return $out;
    }

    /**
     * Feedback per day, oldest first; only days with feedback.
     *
     * @param string $where Scope of {@see self::aggregate()}.
     * @param array $params Its parameters.
     * @return array<int, \stdClass> Midnight (server time zone) => {helpful, unhelpful}.
     */
    private static function per_day(string $where, array $params): array {
        global $DB;

        $timezone = \core_date::get_server_timezone();
        $days = [];
        $rows = $DB->get_recordset_select(self::TABLE, $where, $params, 'timemodified ASC', 'id, rating, timemodified');
        foreach ($rows as $row) {
            $day = usergetmidnight((int) $row->timemodified, $timezone);
            $days[$day] ??= (object) ['helpful' => 0, 'unhelpful' => 0];
            if ((int) $row->rating === self::HELPFUL) {
                $days[$day]->helpful++;
            } else {
                $days[$day]->unhelpful++;
            }
        }
        $rows->close();
        ksort($days);
        return $days;
    }

    /**
     * The questions whose answer was rated "not helpful", newest first, without persons.
     *
     * The question is the person's last message before the rated answer in
     * the same conversation of the engine's store.
     *
     * @param string $where Scope of {@see self::aggregate()}.
     * @param array $params Its parameters.
     * @return array<int, \stdClass> {question, reason|null}
     */
    private static function unhelpful_questions(string $where, array $params): array {
        global $DB;

        $rows = $DB->get_records_select(
            self::TABLE,
            "{$where} AND rating = :unhelpful",
            $params + ['unhelpful' => self::UNHELPFUL],
            'timemodified DESC, id DESC',
            'id, threadid, messageid, reason',
            0,
            self::QUESTION_LIMIT
        );
        $out = [];
        foreach ($rows as $row) {
            $messages = $DB->get_records_select(
                thread_store::MESSAGE_TABLE,
                'threadid = :threadid AND role = :role AND id < :answer',
                ['threadid' => (int) $row->threadid, 'role' => message::ROLE_USER, 'answer' => (int) $row->messageid],
                'id DESC',
                'id, content',
                0,
                1
            );
            $question = $messages ? trim((string) reset($messages)->content) : '';
            if ($question === '') {
                continue;
            }
            $out[] = (object) [
                'question' => \core_text::substr($question, 0, self::QUESTION_LENGTH),
                'reason' => $row->reason === null ? null : (string) $row->reason,
            ];
        }
        return $out;
    }

    /**
     * Delete feedback older than the core's turn retention (q16).
     *
     * @return int Rows removed.
     */
    public static function prune(): int {
        global $DB;

        $days = insights::retention_days();
        if ($days <= 0) {
            return 0;
        }
        $cutoff = time() - $days * DAYSECS;
        $count = $DB->count_records_select(self::TABLE, 'timemodified < :cutoff', ['cutoff' => $cutoff]);
        if ($count > 0) {
            $DB->delete_records_select(self::TABLE, 'timemodified < :cutoff', ['cutoff' => $cutoff]);
        }
        return $count;
    }

    /**
     * The answer a person may give feedback on: an answer in their own tutor conversation.
     *
     * The same refusal for an answer that does not exist, one of somebody
     * else and one of another placement, so the reply tells nothing about
     * conversations that are not the person's.
     *
     * @param int $userid The person.
     * @param int $messageid The engine message id.
     * @return \stdClass threadid, courseid, contextid and convkey of the answer's conversation,
     *         requestid of the answer (null for answers without one).
     * @throws \moodle_exception When it is none.
     */
    public static function answer_scope(int $userid, int $messageid): \stdClass {
        global $DB;

        $answer = $messageid > 0 ? $DB->get_record_sql(
            "SELECT m.id, m.role, m.requestid, t.id AS threadid, t.userid, t.placement, t.courseid, t.contextid, t.convkey
               FROM {" . thread_store::MESSAGE_TABLE . "} m
               JOIN {" . thread_store::THREAD_TABLE . "} t ON t.id = m.threadid
              WHERE m.id = :id",
            ['id' => $messageid]
        ) : false;
        if (
            !$answer
            || $answer->role !== message::ROLE_ASSISTANT
            || (int) $answer->userid !== $userid
            || $userid <= 0
            || $answer->placement !== \block_elediaai_tutor\chatengine\placement::component()
        ) {
            throw new \moodle_exception('feedback_notyours', 'block_elediaai_tutor');
        }
        return $answer;
    }
}
