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
 * Learning flows of the tutor chat: the guided quiz (feat15, task55), the
 * hints in steps (task56) and the handover to the self-study quizzes (task57).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. A UI frame
 * around the sticky answer style (03-dev-doc.md, "Backend-Fähigkeiten"): in
 * the style `quiz` the backend asks the practice questions, checks the
 * answer, gives feedback and adapts the difficulty. The block only counts
 * the progress ("Question x of n"), offers "End" and the closing, and sends
 * every step as a visible message in the person's name (fixed strings) with
 * the hint `flow`. No answer is judged here: there is no score (non-goal).
 *
 * In the style `hint` the backend gives guiding hints and never the solution.
 * The block shows the step ("Hint 1 of 2"), offers "Next hint" and then "Show
 * solution" and sends them as visible messages; it writes no hint, picks no
 * part of an answer and holds back nothing. The solution turn asks for the
 * style `explain`, and only where the instance does not lock the style on
 * "Hints only" (the server drops `flow=solution` there as well).
 *
 * One flow per conversation, kept in sessionStorage under the conversation
 * id, so a reload resumes it. Leaving the conversation ends a running flow.
 * The controls live in the flow bar over the composer
 * (templates/flow_bar.mustache); its status line is a live region. The
 * storage lives in chat/flow_store, the steps of the hints in chat/flow_hints;
 * both come along with this module's methods.
 *
 * @module     block_elediaai_tutor/chat/flows
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {storeMethods, QUIZ_SIZES, QUIZ_DEFAULT, HINT_STEPS, text} from 'block_elediaai_tutor/chat/flow_store';
import hintMethods from 'block_elediaai_tutor/chat/flow_hints';

export default Object.assign({
    /**
     * The flow bar of this panel, or null where the surface has none.
     *
     * @return {HTMLElement|null}
     */
    flowBar() {
        return this.panel.querySelector('[data-region="flow"]');
    },

    /**
     * Whether this tutor may run a quiz: the style can be chosen, or it is quiz.
     *
     * @return {boolean}
     */
    quizAllowed() {
        return !!this.flowBar() && (!!this.config.allowstylechange || this.config.answerstyle === 'quiz');
    },


    /**
     * Whether a flow is running, that is started and neither ended nor finished.
     *
     * @return {boolean}
     */
    flowRunning() {
        return !!(this.flow && !this.flow.done);
    },

    /**
     * Route the actions of the flow bar.
     *
     * @param {string} action The data-action value.
     * @return {void}
     */
    handleFlowAction(action) {
        switch (action) {
            case 'flow-quiz-start': this.startQuiz(this.chosenQuizSize()); break;
            case 'flow-quiz-end': this.endQuiz(); break;
            case 'flow-quiz-again': this.startQuiz(this.flow ? this.flow.n : QUIZ_DEFAULT); break;
            case 'flow-hint-next': this.nextHint(); break;
            case 'flow-solution': this.showSolution(); break;
            case 'flow-dismiss':
            case 'flow-close': this.closeFlow(); break;
            default: break;
        }
    },

    /**
     * Offer a quiz: the number of questions as a radio group, then "Start quiz".
     *
     * @param {string} origin What asked for it: mode (the style switch) or quizme (the answer action).
     * @return {boolean} Whether the offer is shown.
     */
    offerQuiz(origin) {
        const bar = this.flowBar();
        if (!bar || !this.quizAllowed() || this.flowRunning()) {
            return false;
        }
        this.flow = null;
        this.flowOrigin = origin;
        this.renderFlow();
        const setup = bar.querySelector('[data-region="flow-setup"]');
        setup.hidden = false;
        bar.classList.add('elediaai-chat-flow--active');
        const chosen = setup.querySelector('input[value="' + QUIZ_DEFAULT + '"]');
        if (chosen) {
            chosen.checked = true;
            // Asked for under an answer: the choice is the next step.
            if (origin === 'quizme') {
                chosen.focus();
            }
        }
        return true;
    },

    /**
     * The number of questions picked in the offer.
     *
     * @return {number}
     */
    chosenQuizSize() {
        const bar = this.flowBar();
        const picked = bar ? bar.querySelector('[data-region="flow-setup"] input:checked') : null;
        const n = picked ? parseInt(picked.value, 10) : QUIZ_DEFAULT;
        return QUIZ_SIZES.indexOf(n) === -1 ? QUIZ_DEFAULT : n;
    },

    /**
     * Start a quiz of n questions: the style becomes quiz, the request is sent.
     *
     * @param {number} n Number of questions.
     * @return {void}
     */
    startQuiz(n) {
        if (!this.quizAllowed() || !this.input || !this.canSend()) {
            return;
        }
        if (this.config.allowstylechange && this.answerStyle !== 'quiz') {
            this.answerStyle = 'quiz';
            this.markStyle('quiz');
            try {
                window.sessionStorage.setItem('elediaai_tutor_style_' + this.config.contextid, 'quiz');
            } catch (e) {
                // Storage unavailable: the style still holds for this page.
            }
        }
        const topic = this.flowOrigin === 'quizme';
        this.flowOrigin = '';
        this.flow = {kind: 'quiz', n: n, answered: 0, asked: false, done: false, aborted: false};
        this.countUsage('flowstart', 'quiz');
        this.sendFlowStep(text(topic ? 'flow_quiz_start_topic' : 'flow_quiz_start', n), 'quizstart');
        this.input.focus();
    },

    /**
     * Send one step of a flow as a visible message in the person's name.
     *
     * @param {string} message The fixed message.
     * @param {string} step The value of the hint `flow`.
     * @return {void}
     */
    sendFlowStep(message, step) {
        this.input.value = message;
        this.autoGrow();
        this.pendingFlow = step;
        this.saveFlow();
        this.send();
        this.renderFlow();
    },

    /**
     * End the running quiz now: no further question, the closing is asked for.
     *
     * The answers so far count as answered. While an answer is still on its
     * way, the request for the closing waits for it.
     *
     * @return {void}
     */
    endQuiz() {
        const flow = this.flow;
        if (!flow || flow.kind !== 'quiz' || flow.done) {
            return;
        }
        flow.done = true;
        flow.aborted = true;
        this.countUsage('flowabort', 'quiz');
        if (this.canSend()) {
            this.sendFlowStep(text('flow_quiz_stop'), 'quizend');
        } else {
            this.pendingQuizEnd = true;
            this.saveFlow();
            this.renderFlow();
        }
        this.focusFlow();
    },



    /**
     * Put the closing away; the conversation goes on as usual.
     *
     * @return {void}
     */
    closeFlow() {
        this.flow = null;
        this.flowOrigin = '';
        this.removeFlow();
        this.renderFlow();
        this.refreshFollowups();
        this.input.focus();
    },

    /**
     * Before a turn leaves: a typed message in a running quiz is an answer.
     *
     * The answer goes as typed, followed by the fixed request for feedback and
     * the next question, or, after the last one, for feedback and the
     * summary. Steps the flow sends itself and follow-up actions are left as
     * they are. In "Hints only" a message outside running hints starts them:
     * it goes as typed, with `flow=hint1` (task56).
     *
     * @return {void}
     */
    prepareFlowTurn() {
        const answer = (this.input && this.input.value || '').trim();
        if (this.pendingFlow || this.pendingFollowup || !answer || !this.canSend()) {
            return;
        }
        let flow = this.flow;
        if (flow && flow.done) {
            // A new message after the closing: the flow is over.
            this.flow = flow = null;
            this.removeFlow();
            this.renderFlow();
        }
        if (!flow && this.answerStyle === 'hint') {
            this.flow = {kind: 'hints', stage: 1, asked: false, done: false};
            this.pendingFlow = 'hint1';
            this.countUsage('flowstart', 'hints');
            this.saveFlow();
            this.renderFlow();
            return;
        }
        if (flow && flow.kind === 'hints') {
            // An attempt or a question in between: the step stays, the offers wait for the answer.
            flow.asked = false;
            this.saveFlow();
            this.renderFlow();
            return;
        }
        if (!flow || flow.kind !== 'quiz' || !flow.asked) {
            return;
        }
        flow.answered++;
        flow.asked = false;
        let message;
        if (flow.answered < flow.n) {
            message = answer + '\n\n' + text('flow_quiz_answer', {next: flow.answered + 1, total: flow.n});
            this.pendingFlow = 'quizanswer';
        } else {
            message = answer + '\n\n' + text('flow_quiz_last');
            this.pendingFlow = 'quizend';
            flow.done = true;
            this.countUsage('flowend', 'quiz');
        }
        // Over the limit the answer goes alone; the flow hint still travels.
        if (!this.config.maxlength || message.length <= this.config.maxlength) {
            this.input.value = message;
        }
        this.saveFlow();
        this.renderFlow();
    },

    /**
     * The flow step of the turn being sent, once.
     *
     * @return {string} A value of the engine's `flow` vocabulary, or ''.
     */
    takeFlow() {
        const step = this.pendingFlow || '';
        this.pendingFlow = '';
        return step;
    },

    /**
     * The answer style the turn being sent asks for.
     *
     * The solution is asked for in the style `explain`: in `hint` the backend
     * never gives it. The server keeps a locked style whatever is asked.
     *
     * @return {string}
     */
    turnStyle() {
        return this.pendingFlow === 'solution' ? 'explain' : (this.answerStyle || '');
    },

    /**
     * A fresh answer is in: the question the person answers next, or the closing.
     *
     * @return {void}
     */
    flowAnswered() {
        const flow = this.flow;
        if (!flow) {
            return;
        }
        if (!flow.done) {
            flow.asked = true;
        }
        // Locked on "Hints only", the hints end with the last one (q18).
        if (flow.kind === 'hints' && !flow.done && flow.stage >= HINT_STEPS && this.hintLocked()) {
            flow.done = true;
            this.countUsage('flowend', 'hints');
        }
        this.saveFlow();
        this.renderFlow();
        if (this.pendingQuizEnd) {
            this.pendingQuizEnd = false;
            if (flow.kind === 'quiz' && this.canSend()) {
                this.sendFlowStep(text('flow_quiz_stop'), 'quizend');
            }
        }
    },

    /**
     * The newest answer changed: resume a stored flow, or leave the conversation's.
     *
     * @param {HTMLElement|null} node The newest answer, null when the transcript was emptied.
     * @return {void}
     */
    flowLatestChanged(node) {
        if (!node) {
            // Another conversation, or a new one: a running flow ends here.
            if (this.flowRunning()) {
                this.countUsage('flowabort', this.flow.kind);
                this.removeFlow();
            }
            this.flow = null;
            this.pendingQuizEnd = false;
            this.renderFlow();
            return;
        }
        if (!this.flow && this.threadId) {
            this.flow = this.loadFlow();
            if (this.flow) {
                this.renderFlow();
            }
        }
    },

    /**
     * The answer style was changed in the switch: offer a quiz, or leave the running one.
     *
     * The offer appears beside the field; the focus stays in the field, as after
     * every style change, so typing goes on in the new style.
     *
     * @param {string} style The style chosen.
     * @return {void}
     */
    flowStyleChanged(style) {
        const kind = this.flowRunning() ? this.flow.kind : '';
        if ((kind === 'quiz' && style !== 'quiz') || (kind === 'hints' && style !== 'hint')) {
            this.countUsage('flowabort', kind);
            this.flow = null;
            this.removeFlow();
        } else if (this.flow && this.flow.done && this.flow.kind === 'hints' && style !== 'hint') {
            this.flow = null;
            this.removeFlow();
        }
        if (style !== 'quiz' || !this.offerQuiz('mode')) {
            this.renderFlow();
        }
    },

    /**
     * Show the flow bar as the state says.
     *
     * @return {void}
     */
    renderFlow() {
        const bar = this.flowBar();
        if (!bar) {
            return;
        }
        const flow = this.flow;
        const region = (name) => bar.querySelector('[data-region="' + name + '"]');
        const status = region('flow-status');
        const progress = region('flow-progress');
        const show = (action, visible) => {
            const button = bar.querySelector('[data-action="' + action + '"]');
            if (button) {
                button.hidden = !visible;
            }
        };
        region('flow-setup').hidden = true;
        let line = '';
        let current = 0;
        let total = 0;
        if (flow && flow.kind === 'quiz') {
            if (flow.done) {
                line = text('flow_quiz_done', {answered: flow.answered, total: flow.n});
            } else {
                current = Math.min(flow.answered + 1, flow.n);
                total = flow.n;
                line = text('flow_quiz_progress', {current: current, total: total});
            }
        } else if (flow && flow.kind === 'hints' && !flow.solution) {
            current = flow.stage;
            total = HINT_STEPS;
            line = text('flow_hint_progress', {current: current, total: total});
        }
        progress.hidden = current === 0;
        if (current) {
            progress.max = total;
            progress.value = current;
        }
        const quizRunning = !!(flow && flow.kind === 'quiz' && !flow.done);
        const quizDone = !!(flow && flow.kind === 'quiz' && flow.done);
        const hintsOpen = !!(flow && flow.kind === 'hints' && !flow.done && flow.asked && !this.busy && !this.pendingFlow);
        show('flow-hint-next', hintsOpen && flow.stage < HINT_STEPS);
        show('flow-solution', hintsOpen && flow.stage >= HINT_STEPS && !this.hintLocked());
        show('flow-quiz-end', quizRunning);
        show('flow-quiz-again', quizDone && !this.busy && !this.pendingFlow);
        show('flow-close', quizDone);
        this.showSelfstudy(region('flow-selfstudy'), quizDone && !this.busy && !this.pendingFlow);
        region('flow-actions').hidden = !quizRunning && !quizDone && !hintsOpen;
        // Only with something to show is the bar shown (styles.css §1). A bar
        // that just appeared gets its line a frame later: the live region is
        // rendered by then, so the first "Question 1 of 5" is announced too.
        const wasActive = bar.classList.contains('elediaai-chat-flow--active');
        const active = line !== '' || !region('flow-actions').hidden;
        bar.classList.toggle('elediaai-chat-flow--active', active);
        this.flowLine = line;
        if (active && !wasActive && line !== '') {
            status.textContent = '';
            window.requestAnimationFrame(() => {
                status.textContent = this.flowLine;
            });
        } else if (status.textContent !== line) {
            status.textContent = line;
        }
    },

    /**
     * Show the link "Practise as a self-study quiz" for the open conversation (task57).
     *
     * Only where the self-study quizzes are available (config.selfstudy, from
     * selfstudy_handoff::available()) and once the conversation has an id:
     * selfstudy.php takes the topic from it and opens their creation page.
     *
     * @param {HTMLElement|null} link The link, in the flow bar or the action bar.
     * @param {boolean} show Whether it is wanted where it stands.
     * @return {void}
     */
    showSelfstudy(link, show) {
        if (!link) {
            return;
        }
        link.hidden = !show || !this.config.selfstudy || !this.threadId;
        if (!link.hidden) {
            link.href = M.cfg.wwwroot + '/blocks/elediaai_tutor/selfstudy.php?' + new URLSearchParams({
                contextid: this.config.contextid,
                threadid: this.threadId,
                sesskey: M.cfg.sesskey
            }).toString();
        }
    },

    /**
     * Focus the first offer of the bar after a step the person took there.
     *
     * @return {void}
     */
    focusFlow() {
        const bar = this.flowBar();
        const first = bar ? bar.querySelector('[data-region="flow-actions"] button:not([hidden])') : null;
        if (first) {
            first.focus();
        } else if (this.input) {
            this.input.focus();
        }
    }
}, storeMethods, hintMethods);
