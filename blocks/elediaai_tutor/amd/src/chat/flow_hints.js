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
 * Learning flows of the tutor chat: the steps of "Hints only" (feat15, task56).
 *
 * Mixed into TutorChat.prototype through block_elediaai_tutor/chat/flows. The
 * backend gives the hints in the sticky style `hint` and never the solution
 * there (03-dev-doc.md, "Backend-Fähigkeiten"); the block only asks for the
 * next hint and, after the last one, for the solution, each as a visible
 * message. Where the instance locks the style on "Hints only" the solution is
 * not offered, and the server drops the step as well.
 *
 * @module     block_elediaai_tutor/chat/flow_hints
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {HINT_STEPS, text} from 'block_elediaai_tutor/chat/flow_store';

export default {
    /**
     * Whether the instance locks the style on "Hints only": then no solution is offered (q18).
     *
     * @return {boolean}
     */
    hintLocked() {
        return !this.config.allowstylechange && this.config.answerstyle === 'hint';
    },

    /**
     * Ask for the second hint, still without the solution (task56).
     *
     * @return {void}
     */
    nextHint() {
        const flow = this.flow;
        if (!flow || flow.kind !== 'hints' || flow.done || flow.stage >= HINT_STEPS || !flow.asked || !this.canSend()) {
            return;
        }
        flow.stage++;
        flow.asked = false;
        this.sendFlowStep(text('flow_hint_next_message'), 'hint' + flow.stage);
        this.focusFlow();
    },

    /**
     * Ask for the solution after the last hint; never where the style is locked (task56).
     *
     * @return {void}
     */
    showSolution() {
        const flow = this.flow;
        if (!flow || flow.kind !== 'hints' || flow.done || flow.stage < HINT_STEPS || !flow.asked
                || this.hintLocked() || !this.canSend()) {
            return;
        }
        flow.done = true;
        flow.solution = true;
        this.countUsage('flowend', 'hints');
        this.sendFlowStep(text('flow_hint_solution_message'), 'solution');
        this.input.focus();
    }
};
