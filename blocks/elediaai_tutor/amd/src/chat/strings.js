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

/**
 * Localised strings of the tutor chat: the list and the loader (task31).
 *
 * One shared object: every chat module reads the same strings once
 * loadStrings() has filled it.
 *
 * @module     block_elediaai_tutor/chat/strings
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {get_strings as getStrings} from 'core/str';

/** @var {object} Cached localised strings. */
export const strings = {};

/** @var {Array} Strings to preload: [property, key, component (default block)]. */
const STRING_DEFS = [
    ['thinking', 'thinking'],
    ['failed', 'failed'],
    ['copy', 'copy'],
    ['copied', 'copied'],
    ['retry', 'retry'],
    ['newstarted', 'newstarted'],
    ['delete', 'delete', 'core'],
    // The history view (chat/history_view, task41).
    ['rename', 'rename', 'core'],
    ['historygrouptoday', 'history_group_today'],
    ['historygroupyesterday', 'history_group_yesterday'],
    ['historygroupweek', 'history_group_week'],
    ['historygroupolder', 'history_group_older'],
    ['historytitle', 'history_titlelabel'],
    ['historyrenamed', 'history_renamed'],
    // Read with its number through M.util.get_string.
    ['historyfound', 'history_found'],
    ['toolong', 'toolong'],
    // Read with their number through M.util.get_string (chat/composer, task40).
    ['charsleft', 'composer_charsleft'],
    ['toomany', 'composer_toolong'],
    ['nohistorytool', 'nohistorytool'],
    ['you', 'senderyou'],
    ['privacytitle', 'privacyguidelines'],
    ['ltmsaved', 'ltm_saved'],
    ['ltmofftitle', 'ltm_off_confirm_title'],
    ['ltmoffconfirm', 'ltm_off_confirm'],
    ['ltmoffbutton', 'ltm_off_confirmbutton'],
    ['ltmofflook', 'ltm_off_lookfirst'],
    ['memorytitle', 'memory_view_title'],
    ['deletetitle', 'deleteall_confirm_title'],
    ['deleteconfirm', 'deleteall_confirm'],
    ['deletebutton', 'deleteall_confirmbutton'],
    ['extdone', 'deleteall_external_done'],
    ['extunsupported', 'deleteall_external_unsupported'],
    ['deleteonetitle', 'deletecurrent_confirm_title'],
    ['deleteoneconfirm', 'deletecurrent_confirm'],
    ['deleteonebutton', 'deletecurrent_confirmbutton'],
    ['deleteonedone', 'deletecurrent_done'],
    // The origin line of an answer (chat/answer, task43); read through M.util.get_string.
    ['origingeneral', 'origin_general'],
    ['origingrounded', 'origin_grounded'],
    ['origingroundednone', 'origin_grounded_none'],
    ['origingroundedone', 'origin_grounded_one'],
    ['originmcp', 'origin_mcp'],
    ['originkindcourse', 'origin_kind_course'],
    ['originkindmoodle', 'origin_kind_moodle'],
    ['originmoodletitle', 'origin_moodle_title'],
    ['originmoodledesc', 'origin_moodle_desc'],
    ['originrecord', 'origin_record'],
    // Follow-up messages (chat/answer, task44); read through M.util.get_string. The
    // follow-up questions come with the configuration, built-in or own (task76).
    ['followupsimpler', 'followup_simpler'],
    ['followupdetail', 'followup_detail'],
    ['followupexample', 'followup_example'],
    ['followupquizme', 'followup_quizme'],
    ['followupregenerate', 'followup_regenerate'],
    // Feedback on an answer (chat/feedback, task45); read through M.util.get_string.
    ['feedbackcleared', 'feedback_cleared'],
    ['feedbacksaved', 'feedback_saved'],
    ['feedbacksavedreason', 'feedback_saved_reason'],
    ['feedbackreasonofftopic', 'feedback_reason_offtopic'],
    ['feedbackreasonother', 'feedback_reason_other'],
    ['feedbackreasonsource', 'feedback_reason_source'],
    ['feedbackreasonunclear', 'feedback_reason_unclear'],
    ['feedbackreasonwrong', 'feedback_reason_wrong'],
    // The learning flows (chat/flows, task55, task56); read through M.util.get_string.
    ['flowhintnextmessage', 'flow_hint_next_message'],
    ['flowhintprogress', 'flow_hint_progress'],
    ['flowhintsolutionmessage', 'flow_hint_solution_message'],
    ['flowquizanswer', 'flow_quiz_answer'],
    ['flowquizdone', 'flow_quiz_done'],
    ['flowquizlast', 'flow_quiz_last'],
    ['flowquizprogress', 'flow_quiz_progress'],
    ['flowquizstart', 'flow_quiz_start'],
    ['flowquizstarttopic', 'flow_quiz_start_topic'],
    ['flowquizstop', 'flow_quiz_stop'],
];

/**
 * Load every string of STRING_DEFS into strings.
 *
 * @return {Promise} Resolves with strings once it is filled.
 */
export const loadStrings = () => {
    const requests = STRING_DEFS.map(([, key, component]) => ({
        key: key,
        component: component || 'block_elediaai_tutor'
    }));
    return getStrings(requests).then((loaded) => {
        STRING_DEFS.forEach(([prop], index) => {
            strings[prop] = loaded[index];
        });
        return strings;
    });
};
