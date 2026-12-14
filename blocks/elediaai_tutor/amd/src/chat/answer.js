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
 * How the tutor shows an answer and what follows it (feat14, task43-task45).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. Uses only the
 * documented answer hooks of the chat engine (local_elediaai_chatengine
 * docs/contract.md §7: messageTemplate, assistantContext, assistantRendered,
 * latestAssistantChanged) and the template blocks of its message template;
 * tests/engine_hooks_test.php keeps it that way.
 *
 * One origin signal per answer: a quiet line "AI · from 2 course sources ·
 * Check origin" instead of the engine's badge, the AI box and the source list.
 * An answer the backend read out of Moodle through the connector's tools
 * (origin mcp) says "AI · with Moodle data" and carries a source card of the
 * kind "Moodle data" (task69).
 * Behind "Check origin" the sources are cards with the verified verbatim quote
 * the backend sends as snippet (03-dev-doc.md, "Backend-Fähigkeiten"), and the
 * site's AI transparency notice. The notice in the answer text stays in the
 * DOM, hidden by CSS, so "Copy" takes the marking along as before.
 *
 * The newest answer alone offers the follow-up actions ("Simpler", "More
 * detail", "Example", "Quiz me on this", "Answer again") and the follow-up
 * questions of the answer style; chat/suggestions keeps them compact
 * (task73). Which actions and questions are offered the server decides
 * (config.followupactions, config.followupquestions, task76): what is switched
 * off is not rendered. Both are sent as a visible message
 * in the person's name, the actions with the hint `followup`; neither costs a
 * call of its own (task44). Feedback on an answer lives in chat/feedback
 * (task45). "Quiz me on this" opens the guided quiz of chat/flows (task55).
 *
 * @module     block_elediaai_tutor/chat/answer
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {ChatPanel} from 'local_elediaai_chatengine/chat_panel';
import suggestionMethods from 'block_elediaai_tutor/chat/suggestions';

/** @var {string} The tutor's answer template, an extension of the engine's. */
const TEMPLATE = 'block_elediaai_tutor/answer';

/** @var {string} Class of an answer shown with TEMPLATE (styles.css §1 hides its in-text notice). */
const ANSWER_CLASS = 'elediaai-chat-answer';

/** @var {number} Running number for the ids of the origin panels on this page. */
let panelSequence = 0;

/** @var {string[]} The follow-up actions, as the engine's hint vocabulary names them (`followup`). */
const FOLLOWUPS = ['simpler', 'detail', 'example', 'quizme', 'regenerate'];

/** @var {string[]} The answer styles with follow-up questions of their own. */
const STYLES = ['explain', 'hint', 'quiz'];

/**
 * @var {number} Follow-up questions in view, as in chat/suggestions; more need "More suggestions".
 *
 * Not imported: Moodle's AMD build makes a module with a default export
 * return only that, so a named export beside it does not arrive.
 */
const VISIBLE_QUESTIONS = 2;

/**
 * What the newest answer may offer here, as the server configured it (task76).
 *
 * The answer actions in their order and the follow-up questions per answer
 * style; both empty when switched off (followups::actions(), ::questions()).
 *
 * @param {object} config The panel's configuration.
 * @return {object} {actions: string[], questions: object}
 */
const offers = (config) => ({
    actions: (config.followupactions || []).filter((kind) => FOLLOWUPS.indexOf(kind) !== -1),
    questions: config.followupquestions || {}
});

/**
 * The template context of the offers: only what is offered is rendered (task76).
 *
 * @param {object} config The panel's configuration.
 * @return {object} See templates/answer.mustache, `followups`.
 */
const offersContext = (config) => {
    const offered = offers(config);
    const actions = {};
    offered.actions.forEach((kind) => {
        actions[kind] = true;
    });
    const hasquestions = STYLES.some((style) => (offered.questions[style] || []).length > 0);
    const hasmorequestions = STYLES.some((style) => (offered.questions[style] || []).length > VISIBLE_QUESTIONS);
    const hasactions = offered.actions.length > 0 || !!config.selfstudy;
    return {
        hasactions: hasactions,
        actions: actions,
        hasquestions: hasquestions,
        hasmorequestions: hasmorequestions,
        hasmore: hasactions || hasmorequestions
    };
};

/**
 * A plugin string, with a value where it has a placeholder.
 *
 * Loaded by chat/strings before the first answer can arrive.
 *
 * @param {string} key The string key.
 * @param {*} [value] The value for {$a}.
 * @return {string}
 */
const text = (key, value) => M.util.get_string(key, 'block_elediaai_tutor', value);

/**
 * The AI transparency notice the server appended to an answer, as HTML.
 *
 * The same server-sanitised markup the answer carries, shown a second time
 * behind "Check origin"; empty when the site does not mark answers. Its link
 * to the provenance record is named after its target there ("View provenance
 * record"): the notice calls it "Check the origin" ("Herkunft prüfen"), the
 * name of the button that opened the panel - two controls, one name, two
 * targets (task70). The notice in the answer text keeps its wording for "Copy".
 *
 * @param {string} html The answer HTML.
 * @return {string}
 */
const noticeHtml = (html) => {
    if (!html || html.indexOf('aitransparency-notice') === -1) {
        return '';
    }
    const holder = document.createElement('template');
    holder.innerHTML = html;
    const notice = holder.content.querySelector('.aitransparency-notice');
    if (!notice) {
        return '';
    }
    const link = notice.querySelector('a.aitransparency-notice__link');
    if (link) {
        // The compact notice shows a mark and names the link for screen readers only.
        const name = link.querySelector('.visually-hidden') || link;
        name.textContent = text('origin_record');
    }
    return notice.outerHTML;
};

/**
 * The origin line of an answer: what it rests on, in words.
 *
 * @param {string} origin grounded, general, mcp or '' (unknown, older turns).
 * @param {number} count Number of course sources.
 * @return {string} The text after "AI", empty when the origin is unknown.
 */
const originLabel = (origin, count) => {
    if (origin === 'mcp') {
        return text('origin_mcp');
    }
    if (origin === 'general') {
        return text('origin_general');
    }
    if (origin === 'grounded' || count > 0) {
        if (count === 0) {
            return text('origin_grounded_none');
        }
        return count === 1 ? text('origin_grounded_one') : text('origin_grounded', count);
    }
    return '';
};

export default Object.assign({
    /**
     * Erweiterungspunkt der Engine: the tutor's template for its answers.
     *
     * @param {object} context The template context.
     * @return {string}
     */
    messageTemplate(context) {
        return context.tutoranswer ? TEMPLATE : ChatPanel.prototype.messageTemplate.call(this, context);
    },

    /**
     * Erweiterungspunkt der Engine: one origin signal instead of three.
     *
     * Switches the engine's badges off and prepares the footer; the engine's
     * aigenerated flag and its sentence for screen readers stay. An answer
     * that failed keeps the engine's bubble.
     *
     * @param {object} context The context the engine built.
     * @param {object} turn {messageid, origin, sources, aigenerated, aborted, iserror, fromhistory}.
     * @return {object}
     */
    assistantContext(context, turn) {
        if (turn.iserror || context.failed) {
            return context;
        }
        const sources = (context.sources || []).map((source) => ({
            kind: text('origin_kind_course'),
            title: source.title || '',
            url: source.url || '',
            hasurl: !!source.url,
            snippet: source.snippet || ''
        }));
        // Read out of Moodle through the connector's tools (origin mcp): no
        // passage to quote, but a source of its own kind behind "Check
        // origin", as the engine's badge said before the tutor replaced it.
        if (turn.origin === 'mcp') {
            sources.push({
                kind: text('origin_kind_moodle'),
                title: text('origin_moodle_title'),
                description: text('origin_moodle_desc'),
                url: '',
                hasurl: false,
                snippet: '',
                moodle: true
            });
        }
        const notice = noticeHtml(context.html);
        panelSequence++;
        context.tutoranswer = true;
        context.showgrounding = false;
        context.showmcpbadge = false;
        context.feedbackreasons = this.feedbackReasons();
        context.selfstudy = !!this.config.selfstudy;
        context.followups = offersContext(this.config);
        context.origin = {
            label: originLabel(turn.origin || '', turn.origin === 'mcp' ? 0 : sources.length),
            panelid: 'elediaai-tutor-origin-' + panelSequence,
            hassources: sources.length > 0,
            sources: sources,
            noticehtml: notice,
            canexpand: sources.length > 0 || notice !== ''
        };
        return context;
    },

    /**
     * Erweiterungspunkt der Engine: the answer is in the transcript.
     *
     * @param {HTMLElement} node The bubble.
     * @param {object} turn As for assistantContext().
     * @return {void}
     */
    assistantRendered(node, turn) {
        // A conversation restored on opening the page is underway like one
        // just begun: on the dashboard the greeting and the large starter
        // cards give way to it, and the quiet corner arrives (task74). Before,
        // only sending did this, and a restored conversation got the space
        // the greeting and the cards left over -- 0 px in a small window.
        if (turn.fromhistory && this.config.dashboardmode) {
            this.hideStarters();
        }
        // The agent may just have started a course; the block asks the course
        // author itself (chat/course_jobs, ai_suite#205).
        if (!turn.fromhistory) {
            this.courseJobsAfterTurn(node);
        }
        if (!node.querySelector('[data-region="answer-footer"]')) {
            return;
        }
        node.classList.add(ANSWER_CLASS);
        // "Copy" stays the engine's action; the tutor only counts it (task44).
        const copy = node.querySelector('[data-region="answer-actions"] [data-action="copy"]');
        if (copy) {
            copy.addEventListener('click', () => this.countUsage('action', 'copy'));
        }
        // Feedback, also on an answer from the history (chat/feedback, task45).
        this.bindFeedback(node, turn);
        // A fresh answer moves a learning flow on (chat/flows, task55).
        if (!turn.fromhistory) {
            this.flowAnswered();
        }
    },

    /**
     * Erweiterungspunkt der Engine: the follow-ups move to the newest answer.
     *
     * @param {HTMLElement|null} node The newest answer, or null when the transcript was emptied.
     * @param {HTMLElement|null} previous The answer before it.
     * @return {void}
     */
    latestAssistantChanged(node, previous) {
        if (previous) {
            this.showFollowups(previous, false);
        }
        this.latestAnswer = node;
        // Resume the stored flow of this conversation, or end it (chat/flows, task55).
        this.flowLatestChanged(node);
        if (node) {
            this.showFollowups(node, true);
        }
    },

    /**
     * Show or hide the follow-up actions and questions of one answer.
     *
     * The questions follow the answer style in force when they are shown, so
     * they are built here rather than in the template. How much of both is
     * in view decides chat/suggestions (task73): the words on one line, two
     * questions, the rest behind "More suggestions".
     *
     * @param {HTMLElement} node The answer.
     * @param {boolean} show Whether to show them.
     * @return {void}
     */
    showFollowups(node, show) {
        const actions = node.querySelector('[data-region="followup-actions"]');
        const questions = node.querySelector('[data-region="followups"]');
        // All words back in their line before anything is shown or hidden.
        this.fitSuggestions(node, false);
        if (actions) {
            // The handover needs the conversation (chat/flows, task57).
            this.showSelfstudy(actions.querySelector('[data-region="selfstudy-action"]'), show);
            // A line that holds only the self-study offer stays hidden while
            // that is: no empty group (task76).
            actions.hidden = !show || !Array.prototype.some.call(actions.children, (el) => !el.hidden);
        }
        if (questions) {
            // During a quiz its own offers lead on (chat/flows, task55); in the hints they stay (task56).
            const hidden = !show || (this.flowRunning() && this.flow.kind === 'quiz');
            const style = STYLES.indexOf(this.answerStyle) !== -1 ? this.answerStyle : 'explain';
            // The site's or the instance's own questions, else the built-in ones (task76).
            this.fillQuestions(node, hidden ? [] : (offers(this.config).questions[style] || []));
        }
        this.fitSuggestions(node, show);
    },

    /**
     * The answer style changed: the questions under the newest answer follow it.
     *
     * @return {void}
     */
    refreshFollowups() {
        if (this.latestAnswer && this.latestAnswer.isConnected) {
            this.showFollowups(this.latestAnswer, true);
        }
    },

    /**
     * Send a follow-up action as a visible message in the person's name.
     *
     * The message is a fixed string ("Please explain that more simply."); the
     * kind travels with the turn as the hint `followup` (turnArgs()). The
     * earlier answer stays in the transcript.
     *
     * @param {HTMLElement} el The action button.
     * @return {void}
     */
    sendFollowup(el) {
        const kind = el.dataset.followup || '';
        // Only an action offered here (task76); the placement checks it again.
        if (offers(this.config).actions.indexOf(kind) === -1 || !this.input || !this.canSend()) {
            return;
        }
        // "Quiz me on this" starts the guided quiz where the style allows it (task55).
        if (kind === 'quizme' && this.offerQuiz('quizme')) {
            this.countUsage('action', kind);
            return;
        }
        this.input.value = text('followup_' + kind);
        this.autoGrow();
        if (!this.canSend()) {
            return;
        }
        this.pendingFollowup = kind;
        this.countUsage('action', kind);
        this.send();
    },

    /**
     * Send a fixed follow-up question the way a suggested question is sent.
     *
     * @param {HTMLElement} el The question button.
     * @return {void}
     */
    askFollowup(el) {
        if (!this.input || !this.canSend()) {
            return;
        }
        this.input.value = (el.textContent || '').trim();
        this.autoGrow();
        this.countUsage('followup', this.answerStyle || '');
        this.send();
    },

    /**
     * The follow-up kind of the turn being sent, once.
     *
     * @return {string} One of FOLLOWUPS, or ''.
     */
    takeFollowup() {
        const kind = this.pendingFollowup || '';
        this.pendingFollowup = '';
        return kind;
    },

    /**
     * Route the actions of an answer; anything else is not the answer's.
     *
     * @param {string} action The data-action value.
     * @param {HTMLElement} el The clicked element.
     * @return {void}
     */
    handleAnswerAction(action, el) {
        switch (action) {
            case 'origin-toggle': this.toggleOrigin(el); break;
            case 'followup': this.sendFollowup(el); break;
            case 'followup-question': this.askFollowup(el); break;
            case 'followups-more': this.toggleMoreSuggestions(el); break;
            case 'feedback': this.rateAnswer(el); break;
            default: this.handleFlowAction(action, el); break;
        }
    },

    /**
     * Open or close "Check origin" of one answer.
     *
     * @param {HTMLElement} button The disclosure button.
     * @return {void}
     */
    toggleOrigin(button) {
        const panel = document.getElementById(button.getAttribute('aria-controls') || '');
        if (!panel) {
            return;
        }
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.hidden = !open;
    }
}, suggestionMethods);
