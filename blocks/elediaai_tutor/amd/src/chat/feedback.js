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
 * Feedback on one answer of the tutor (feat14, task45).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat; called from
 * the answer hooks of chat/answer. "Helpful" and "Not helpful" are toggle
 * buttons (aria-pressed); "Not helpful" opens the fixed reasons as a radio
 * group. Pressing the chosen button again takes the feedback back. Each change
 * is stored at once (block_elediaai_tutor_set_feedback), confirmed under the
 * answer and spoken through the status region. The answer is addressed by the
 * engine's message id, so answers restored from the history keep and show the
 * feedback given earlier (block_elediaai_tutor_get_feedback, feat20.AC04);
 * without a message id the template offers nothing.
 *
 * @module     block_elediaai_tutor/chat/feedback
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

/** @var {string[]} The reasons for "not helpful", in display order (local\feedback::REASONS). */
export const REASONS = ['wrong', 'unclear', 'offtopic', 'source', 'other'];

/**
 * A plugin string, with a value where it has a placeholder.
 *
 * @param {string} key The string key.
 * @param {*} [value] The value for {$a}.
 * @return {string}
 */
const text = (key, value) => M.util.get_string(key, 'block_elediaai_tutor', value);

export default {
    /**
     * The reasons for the template, labelled.
     *
     * @return {Array} [{value, label}].
     */
    feedbackReasons() {
        return REASONS.map((reason) => ({value: reason, label: text('feedback_reason_' + reason)}));
    },

    /**
     * Bind the feedback of an answer that is now in the transcript.
     *
     * The reasons are radios: a change, by mouse or arrow keys, stores the
     * reason. A restored answer asks for its stored feedback; the requests of
     * one restored conversation go out together.
     *
     * @param {HTMLElement} node The answer.
     * @param {object} turn The engine's turn (messageid, fromhistory).
     * @return {void}
     */
    bindFeedback(node, turn) {
        const reasons = node.querySelector('[data-region="feedback-reasons"]');
        if (!reasons) {
            return;
        }
        reasons.addEventListener('change', (e) => {
            if (e.target && e.target.type === 'radio' && e.target.checked) {
                this.saveFeedback(node, -1, e.target.value);
            }
        });
        if (turn.fromhistory && turn.messageid) {
            this.queueFeedbackLoad(turn.messageid);
        }
    },

    /**
     * Collect a restored answer for one request after the history is in.
     *
     * @param {number} messageid The answer.
     * @return {void}
     */
    queueFeedbackLoad(messageid) {
        if (!this.feedbackQueue) {
            this.feedbackQueue = [];
            window.setTimeout(() => this.loadFeedback(), 0);
        }
        this.feedbackQueue.push(messageid);
    },

    /**
     * Ask for the person's feedback on the collected answers and show it.
     *
     * A failure leaves the buttons unpressed: reading feedback must never
     * disturb the conversation.
     *
     * @return {void}
     */
    loadFeedback() {
        const ids = this.feedbackQueue || [];
        this.feedbackQueue = null;
        if (!ids.length) {
            return;
        }
        Ajax.call([{
            methodname: 'block_elediaai_tutor_get_feedback',
            args: {contextid: this.config.contextid, courseid: this.config.courseid || 0, messageids: ids}
        }])[0].then((result) => {
            (result.feedback || []).forEach((item) => {
                const node = this.log.querySelector('[data-region="message"][data-messageid="' + item.messageid + '"]');
                if (node) {
                    this.showFeedback(node, item.rating, item.reason || '', false);
                }
            });
            return null;
        }).catch(() => null);
    },

    /**
     * "Helpful" or "Not helpful" was pressed.
     *
     * @param {HTMLElement} button The pressed button.
     * @return {void}
     */
    rateAnswer(button) {
        const node = button.closest('[data-region="message"]');
        if (!node) {
            return;
        }
        const pressed = button.getAttribute('aria-pressed') === 'true';
        this.saveFeedback(node, pressed ? 0 : parseInt(button.dataset.rating, 10), '');
    },

    /**
     * Store the feedback of an answer and show what was stored.
     *
     * @param {HTMLElement} node The answer.
     * @param {number} rating 1, -1, or 0 to take it back.
     * @param {string} reason A reason with -1, or ''.
     * @return {void}
     */
    saveFeedback(node, rating, reason) {
        const messageid = parseInt(node.dataset.messageid || '0', 10);
        if (!messageid) {
            return;
        }
        Ajax.call([{
            methodname: 'block_elediaai_tutor_set_feedback',
            args: {contextid: this.config.contextid, messageid: messageid, rating: rating, reason: reason}
        }])[0].then((result) => {
            this.showFeedback(node, result.rating, result.reason || '', true);
            return null;
        }).catch(Notification.exception);
    },

    /**
     * Show the stored feedback of an answer.
     *
     * @param {HTMLElement} node The answer.
     * @param {number} rating 1, -1, or 0 for none.
     * @param {string} reason The reason, or ''.
     * @param {boolean} confirm Whether to confirm it, visibly and to screen readers.
     * @return {void}
     */
    showFeedback(node, rating, reason, confirm) {
        node.querySelectorAll('[data-action="feedback"]').forEach((button) => {
            button.setAttribute('aria-pressed', parseInt(button.dataset.rating, 10) === rating ? 'true' : 'false');
        });
        const reasons = node.querySelector('[data-region="feedback-reasons"]');
        if (reasons) {
            reasons.hidden = rating !== -1;
            reasons.querySelectorAll('input[type="radio"]').forEach((radio) => {
                radio.checked = rating === -1 && radio.value === reason;
            });
        }
        const done = node.querySelector('[data-region="feedback-confirm"]');
        if (!confirm || !done) {
            return;
        }
        let message = text('feedback_saved');
        if (rating === 0) {
            message = text('feedback_cleared');
        } else if (reason) {
            message = text('feedback_saved_reason', text('feedback_reason_' + reason));
        }
        done.textContent = message;
        done.hidden = false;
        this.setStatus(message);
    }
};
