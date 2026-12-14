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
 * Learning flows of the tutor chat: the state kept per conversation (task55, task56).
 *
 * Mixed into TutorChat.prototype through block_elediaai_tutor/chat/flows. The
 * state of a flow lives in sessionStorage under the context and the
 * conversation id, so a reload resumes it; a stored state is checked before
 * it is believed. The constants of the flows are shared from here.
 *
 * @module     block_elediaai_tutor/chat/flow_store
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {number[]} How many questions a quiz may have (q18). */
export const QUIZ_SIZES = [3, 5, 10];

/** @var {number} The number chosen unless the person picks another (q18). */
export const QUIZ_DEFAULT = 5;

/** @var {number} Hints before the solution may be asked for (q18). */
export const HINT_STEPS = 2;

/** @var {string} Prefix of the sessionStorage key; context and conversation follow. */
const STORE = 'elediaai_tutor_flow_';

/**
 * A plugin string, with a value where it has a placeholder.
 *
 * @param {string} key The string key.
 * @param {*} [value] The value for {$a}.
 * @return {string}
 */
export const text = (key, value) => M.util.get_string(key, 'block_elediaai_tutor', value);

/** @var {object} The storage methods, mixed in with chat/flows. */
export const storeMethods = {
    /**
     * @return {string} The sessionStorage key of the open conversation's flow, '' without one.
     */
    flowKey() {
        return this.threadId ? STORE + this.config.contextid + '_' + this.threadId : '';
    },

    /**
     * Keep the flow of the open conversation for this visit.
     *
     * @return {void}
     */
    saveFlow() {
        const key = this.flowKey();
        if (!key || !this.flow) {
            return;
        }
        try {
            window.sessionStorage.setItem(key, JSON.stringify(this.flow));
        } catch (e) {
            // Storage unavailable: the flow holds for this page.
        }
    },

    /**
     * Forget the flow of the open conversation.
     *
     * @return {void}
     */
    removeFlow() {
        const key = this.flowKey();
        try {
            if (key) {
                window.sessionStorage.removeItem(key);
            }
        } catch (e) {
            // Nothing stored.
        }
    },

    /**
     * The stored flow of the open conversation, checked, or null.
     *
     * @return {object|null}
     */
    loadFlow() {
        const key = this.flowKey();
        let flow = null;
        try {
            flow = key ? JSON.parse(window.sessionStorage.getItem(key) || 'null') : null;
        } catch (e) {
            return null;
        }
        if (flow && flow.kind === 'hints' && (flow.stage === 1 || flow.stage === HINT_STEPS)) {
            return flow;
        }
        if (!flow || flow.kind !== 'quiz' || QUIZ_SIZES.indexOf(flow.n) === -1) {
            return null;
        }
        flow.answered = Math.max(0, Math.min(parseInt(flow.answered, 10) || 0, flow.n));
        return flow;
    }
};
