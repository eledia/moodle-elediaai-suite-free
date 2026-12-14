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

namespace block_elediaai_tutor\privacy;

use block_elediaai_tutor\local\deletion_service;
use block_elediaai_tutor\local\feedback;
use block_elediaai_tutor\local\nudge\nudger;
use context;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for the eLeDia.ai Tutor block.
 *
 * Local storage is limited to conversation metadata (a pointer to the
 * RAG-server-owned conversation plus a short last-message preview). Full chat
 * transcripts are NOT stored in Moodle — they live on the external RAG/Tutor
 * server, which is declared here as an external location. The user-scoped MCP
 * token's own metadata is owned and exported/erased by webservice_elediamcp.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the personal data stored or transmitted by this plugin.
     *
     * @param collection $collection The metadata collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        // Data sent to the external RAG/Tutor server, where full history lives.
        $collection->add_external_location_link('rag_server', [
            'userid' => 'privacy:metadata:rag_server:userid',
            'message' => 'privacy:metadata:rag_server:message',
            'courseid' => 'privacy:metadata:rag_server:courseid',
            'conversationid' => 'privacy:metadata:rag_server:conversationid',
            // A rating of an answer, with the answer's request id (ai_suite#192).
            'rating' => 'privacy:metadata:rag_server:rating',
            'reason' => 'privacy:metadata:rag_server:reason',
        ], 'privacy:metadata:rag_server');

        // The AI analysis for teachers goes through Moodle's AI subsystem since
        // 1.5.0, not to the tutor agent; core_ai records and erases the request
        // itself (ai_action_register, ai_action_generate_text).
        $collection->add_subsystem_link('core_ai', [], 'privacy:metadata:core_ai');

        // Short admin diagnostics for failed tutor calls; no prompts or answers.
        $collection->add_database_table('block_elediaai_tutor_diag', [
            'userid' => 'privacy:metadata:block_elediaai_tutor_diag:userid',
            'courseid' => 'privacy:metadata:block_elediaai_tutor_diag:courseid',
            'contextid' => 'privacy:metadata:block_elediaai_tutor_diag:contextid',
            'phase' => 'privacy:metadata:block_elediaai_tutor_diag:phase',
            'errorcode' => 'privacy:metadata:block_elediaai_tutor_diag:errorcode',
            'detail' => 'privacy:metadata:block_elediaai_tutor_diag:detail',
            'timecreated' => 'privacy:metadata:block_elediaai_tutor_diag:timecreated',
        ], 'privacy:metadata:block_elediaai_tutor_diag');

        // Documented first-use acknowledgement of the privacy guidelines.
        $collection->add_database_table('block_elediaai_tutor_consent', [
            'userid' => 'privacy:metadata:block_elediaai_tutor_consent:userid',
            'timecreated' => 'privacy:metadata:block_elediaai_tutor_consent:timecreated',
        ], 'privacy:metadata:block_elediaai_tutor_consent');

        // Pseudonymous usage measurement (task33, feat12.AC04): no user id, no
        // time finer than the day, the core's salted pseudonym as the only key.
        // Neither exported nor erased per person -- no row can be attributed
        // to one -- and pruned with the core's turn retention.
        $collection->add_database_table('block_elediaai_tutor_usage', [
            'courseid' => 'privacy:metadata:block_elediaai_tutor_usage:courseid',
            'blockinstanceid' => 'privacy:metadata:block_elediaai_tutor_usage:blockinstanceid',
            'eventname' => 'privacy:metadata:block_elediaai_tutor_usage:eventname',
            'eventvalue' => 'privacy:metadata:block_elediaai_tutor_usage:eventvalue',
            'askerkey' => 'privacy:metadata:block_elediaai_tutor_usage:askerkey',
            'daystart' => 'privacy:metadata:block_elediaai_tutor_usage:daystart',
        ], 'privacy:metadata:block_elediaai_tutor_usage');

        // Feedback on single answers (task45, feat14.AC09): personal, one per
        // person and answer, kept in the context of the conversation.
        $collection->add_database_table('block_elediaai_tutor_feedback', [
            'userid' => 'privacy:metadata:block_elediaai_tutor_feedback:userid',
            'courseid' => 'privacy:metadata:block_elediaai_tutor_feedback:courseid',
            'contextid' => 'privacy:metadata:block_elediaai_tutor_feedback:contextid',
            'blockinstanceid' => 'privacy:metadata:block_elediaai_tutor_feedback:blockinstanceid',
            'threadid' => 'privacy:metadata:block_elediaai_tutor_feedback:threadid',
            'messageid' => 'privacy:metadata:block_elediaai_tutor_feedback:messageid',
            'rating' => 'privacy:metadata:block_elediaai_tutor_feedback:rating',
            'reason' => 'privacy:metadata:block_elediaai_tutor_feedback:reason',
            'timecreated' => 'privacy:metadata:block_elediaai_tutor_feedback:timecreated',
            'timemodified' => 'privacy:metadata:block_elediaai_tutor_feedback:timemodified',
        ], 'privacy:metadata:block_elediaai_tutor_feedback');

        // The log of the pilot's proactive hints (task58, feat16.AC10): who got
        // which occasion when, and whether the link was followed; no text.
        $collection->add_database_table(nudger::TABLE, [
            'userid' => 'privacy:metadata:block_elediaai_tutor_nudgelog:userid',
            'courseid' => 'privacy:metadata:block_elediaai_tutor_nudgelog:courseid',
            'blockinstanceid' => 'privacy:metadata:block_elediaai_tutor_nudgelog:blockinstanceid',
            'occasion' => 'privacy:metadata:block_elediaai_tutor_nudgelog:occasion',
            'objectid' => 'privacy:metadata:block_elediaai_tutor_nudgelog:objectid',
            'timecreated' => 'privacy:metadata:block_elediaai_tutor_nudgelog:timecreated',
            'clicked' => 'privacy:metadata:block_elediaai_tutor_nudgelog:clicked',
        ], 'privacy:metadata:block_elediaai_tutor_nudgelog');
        // The hints themselves are Moodle notifications; core_message keeps,
        // exports and erases them.
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');

        // The long-term memory opt-in (a user preference; off by default).
        $collection->add_user_preference(
            \block_elediaai_tutor\local\ltm::PREF,
            'privacy:metadata:preference:ltm'
        );

        return $collection;
    }

    /**
     * Export the user's preferences for this plugin.
     *
     * @param int $userid The user id.
     * @return void
     */
    public static function export_user_preferences(int $userid): void {
        $value = get_user_preferences(\block_elediaai_tutor\local\ltm::PREF, null, $userid);
        if ($value === null) {
            return;
        }
        writer::export_user_preference(
            'block_elediaai_tutor',
            \block_elediaai_tutor\local\ltm::PREF,
            transform::yesno($value),
            get_string('privacy:metadata:preference:ltm', 'block_elediaai_tutor')
        );
    }

    /**
     * Conversation metadata lives at the system context, feedback in the context of its conversation,
     * the log of the pilot's hints in the course context.
     *
     * @param int $userid The user id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (self::user_has_data($userid)) {
            $contextlist->add_system_context();
        }
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {context} ctx
               JOIN {' . feedback::TABLE . '} f ON f.contextid = ctx.id
              WHERE f.userid = :userid',
            ['userid' => $userid]
        );
        $contextlist->add_from_sql(
            'SELECT ctx.id
               FROM {context} ctx
               JOIN {' . nudger::TABLE . '} n ON n.courseid = ctx.instanceid AND ctx.contextlevel = :level
              WHERE n.userid = :userid',
            ['userid' => $userid, 'level' => CONTEXT_COURSE]
        );
        return $contextlist;
    }

    /**
     * Find users with data in the given context.
     *
     * @param userlist $userlist The userlist.
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {' . feedback::TABLE . '} WHERE contextid = :contextid',
            ['contextid' => $userlist->get_context()->id]
        );
        if ($userlist->get_context() instanceof \core\context\course) {
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {' . nudger::TABLE . '} WHERE courseid = :courseid',
                ['courseid' => $userlist->get_context()->instanceid]
            );
        }
        if (!$userlist->get_context() instanceof \core\context\system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {block_elediaai_tutor_consent}', []);
        $userlist->add_from_sql('userid', 'SELECT userid FROM {block_elediaai_tutor_diag}', []);
        $userlist->add_from_sql(
            'userid',
            'SELECT userid FROM {user_preferences} WHERE name = :name',
            ['name' => \block_elediaai_tutor\local\ltm::PREF]
        );
    }

    /**
     * Export conversation metadata for the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::export_feedback((int) $userid, $context);
            self::export_nudges((int) $userid, $context);
        }

        if (!self::contains_system_context($contextlist->get_contexts())) {
            return;
        }

        // Die Fragen selbst liegen seit dem 19.09.2026 im Turn-Speicher von
        // local_elediaai_core und werden von dessen Privacy-Provider
        // exportiert. Hier noch einmal auszugeben hiesse, sie doppelt zu
        // melden und den Eindruck zu erwecken, der Block halte sie weiter.

        $diagnostics = $DB->get_records('block_elediaai_tutor_diag', ['userid' => $userid], 'timecreated ASC');
        if (!empty($diagnostics)) {
            $data = [];
            foreach ($diagnostics as $record) {
                $data[] = (object) [
                    'courseid' => (int) $record->courseid,
                    'contextid' => (int) $record->contextid,
                    'phase' => $record->phase,
                    'errorcode' => $record->errorcode,
                    'detail' => $record->detail,
                    'timecreated' => transform::datetime($record->timecreated),
                ];
            }
            writer::with_context(\core\context\system::instance())->export_data(
                [get_string('privacy:diagnostics', 'block_elediaai_tutor')],
                (object) ['diagnostics' => $data]
            );
        }

        $consenttime = \block_elediaai_tutor\local\consent::time_consented((int) $userid);
        if ($consenttime !== null) {
            writer::with_context(\core\context\system::instance())->export_data(
                [get_string('privacy:consent', 'block_elediaai_tutor')],
                (object) ['timeconsented' => transform::datetime($consenttime)]
            );
        }
    }

    /**
     * Delete all conversation metadata in the given context.
     *
     * @param context $context The context.
     * @return void
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;
        $DB->delete_records(feedback::TABLE, ['contextid' => $context->id]);
        if ($context instanceof \core\context\course) {
            $DB->delete_records(nudger::TABLE, ['courseid' => $context->instanceid]);
        }
        if (!$context instanceof \core\context\system) {
            return;
        }
        $userids = $DB->get_fieldset_sql(
            'SELECT userid FROM {block_elediaai_tutor_consent}
             UNION SELECT userid FROM {block_elediaai_tutor_diag}'
        );
        $prefusers = $DB->get_fieldset_select(
            'user_preferences',
            'userid',
            'name = :name',
            ['name' => \block_elediaai_tutor\local\ltm::PREF]
        );
        self::delete_data_for_userids(array_merge($userids, $prefusers));
    }

    /**
     * Delete a user's conversation metadata in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $DB->delete_records(feedback::TABLE, ['userid' => $userid, 'contextid' => $context->id]);
            if ($context instanceof \core\context\course) {
                $DB->delete_records(nudger::TABLE, ['userid' => $userid, 'courseid' => $context->instanceid]);
            }
        }
        if (!self::contains_system_context($contextlist->get_contexts())) {
            return;
        }
        self::delete_data_for_userids([$userid]);
    }

    /**
     * Delete conversation metadata for multiple users in the given context.
     *
     * @param approved_userlist $userlist Approved users.
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }
        [$in, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        $DB->delete_records_select(feedback::TABLE, "contextid = :contextid AND userid {$in}", $params);
        if ($userlist->get_context() instanceof \core\context\course) {
            unset($params['contextid']);
            $params['courseid'] = $userlist->get_context()->instanceid;
            $DB->delete_records_select(nudger::TABLE, "courseid = :courseid AND userid {$in}", $params);
        }
        if (!$userlist->get_context() instanceof \core\context\system) {
            return;
        }
        self::delete_data_for_userids($userids);
    }

    /**
     * Erase each user's complete local tutor data and request remote deletion.
     *
     * The shared deletion service keeps remote deletion best-effort while local
     * database failures remain visible to Moodle's privacy subsystem.
     *
     * @param int[] $userids User ids to erase.
     * @return void
     */
    private static function delete_data_for_userids(array $userids): void {
        $context = \core\context\system::instance();
        $userids = array_unique(array_filter(array_map('intval', $userids)));
        foreach ($userids as $userid) {
            deletion_service::delete_all_for_user($userid, $context);
        }
    }

    /**
     * Export a person's feedback on answers in one context: date, rating and reason, no answer text.
     *
     * The answers themselves belong to local_elediaai_chatengine, whose
     * provider exports them; the message id ties both exports together.
     *
     * @param int $userid The person.
     * @param context $context The context.
     * @return void
     */
    private static function export_feedback(int $userid, context $context): void {
        global $DB;

        $rows = $DB->get_records(
            feedback::TABLE,
            ['userid' => $userid, 'contextid' => $context->id],
            'timecreated ASC, id ASC'
        );
        if ($rows === []) {
            return;
        }
        $data = [];
        foreach ($rows as $row) {
            $data[] = (object) [
                'messageid' => (int) $row->messageid,
                'rating' => get_string(
                    (int) $row->rating === feedback::HELPFUL ? 'feedback_helpful' : 'feedback_unhelpful',
                    'block_elediaai_tutor'
                ),
                'reason' => $row->reason === null ? '' : get_string('feedback_reason_' . $row->reason, 'block_elediaai_tutor'),
                'timecreated' => transform::datetime($row->timecreated),
                'timemodified' => transform::datetime($row->timemodified),
            ];
        }
        writer::with_context($context)->export_data(
            [get_string('privacy:feedback', 'block_elediaai_tutor')],
            (object) ['feedback' => $data]
        );
    }

    /**
     * Export the log of the pilot's hints a person got in one course: occasion, date, link followed; no text.
     *
     * @param int $userid The person.
     * @param context $context The context; only a course context holds hints.
     * @return void
     */
    private static function export_nudges(int $userid, context $context): void {
        global $DB;

        if (!$context instanceof \core\context\course) {
            return;
        }
        $rows = $DB->get_records(
            nudger::TABLE,
            ['userid' => $userid, 'courseid' => $context->instanceid],
            'timecreated ASC, id ASC'
        );
        if ($rows === []) {
            return;
        }
        $data = [];
        foreach ($rows as $row) {
            $data[] = (object) [
                'occasion' => get_string('nudge_occasion_' . $row->occasion, 'block_elediaai_tutor'),
                'objectid' => (int) $row->objectid,
                'timecreated' => transform::datetime($row->timecreated),
                'clicked' => transform::yesno($row->clicked),
            ];
        }
        writer::with_context($context)->export_data(
            [get_string('privacy:nudges', 'block_elediaai_tutor')],
            (object) ['nudges' => $data]
        );
    }

    /**
     * Whether the block itself holds anything about this user.
     *
     * The conversation and the daily counters are deliberately not asked
     * about: they belong to local_elediaai_chatengine, whose provider reports
     * and erases them for every chat surface at once.
     *
     * @param int $userid The user id.
     * @return bool
     */
    protected static function user_has_data(int $userid): bool {
        global $DB;
        return $DB->record_exists('block_elediaai_tutor_consent', ['userid' => $userid])
            || $DB->record_exists('block_elediaai_tutor_diag', ['userid' => $userid])
            || $DB->record_exists('user_preferences', [
                'userid' => $userid,
                'name' => \block_elediaai_tutor\local\ltm::PREF,
            ]);
    }

    /**
     * Whether a context list contains the system context.
     *
     * @param context[] $contexts The contexts.
     * @return bool
     */
    protected static function contains_system_context(array $contexts): bool {
        foreach ($contexts as $context) {
            if ($context instanceof \core\context\system) {
                return true;
            }
        }
        return false;
    }
}
