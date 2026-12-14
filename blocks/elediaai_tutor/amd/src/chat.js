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
 * eLeDia.ai Tutor chat client.
 *
 * Owns all chat-panel behaviour: composing and sending messages over Moodle's authenticated AJAX channel, rendering
 * bubbles, streaming/typing state, copy, retry, clear, history, and the docked/modal/fullscreen display modes. No
 * secrets are ever handled here — the browser only ever talks to Moodle, which brokers the RAG/Tutor call server-side.
 *
 * The class carries the placement hooks the engine calls; the tutor's own features live in modules mixed into
 * TutorChat.prototype under their old method names (task31, adr11): chat/overlay, starters, style, privacy, history,
 * history_view, header, composer, answer, feedback, export, flows (task55), prefill (task59), card (task60), course_jobs.
 *
 * @module     block_elediaai_tutor/chat
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {ChatPanel, init as initPanel} from 'local_elediaai_chatengine/chat_panel';
import {strings, loadStrings} from 'block_elediaai_tutor/chat/strings';
import overlayMethods from 'block_elediaai_tutor/chat/overlay';
import starterMethods from 'block_elediaai_tutor/chat/starters';
import styleMethods from 'block_elediaai_tutor/chat/style';
import privacyMethods from 'block_elediaai_tutor/chat/privacy';
import historyMethods from 'block_elediaai_tutor/chat/history';
import historyViewMethods from 'block_elediaai_tutor/chat/history_view';
import headerMethods from 'block_elediaai_tutor/chat/header';
import composerMethods from 'block_elediaai_tutor/chat/composer';
import answerMethods from 'block_elediaai_tutor/chat/answer';
import feedbackMethods from 'block_elediaai_tutor/chat/feedback';
import exportMethods from 'block_elediaai_tutor/chat/export';
import flowMethods from 'block_elediaai_tutor/chat/flows';
import cardMethods from 'block_elediaai_tutor/chat/card';
import courseJobMethods from 'block_elediaai_tutor/chat/course_jobs';
import {takePrefill} from 'block_elediaai_tutor/chat/prefill';
import {record as recordUsage} from 'block_elediaai_tutor/usage';

/**
 * Per-instance controller for one block.
 */
class TutorChat extends ChatPanel {
    /**
     * Set up the tutor's own state and controls.
     *
     * Everything here runs from the engine's constructor, before it restores a
     * conversation — so the consent gate and the answer style are in place
     * before the first turn can be sent.
     *
     * @return {void}
     */
    bindPlacement() {
        this.consented = !!this.config.consented;
        this.ltmEnabled = !!this.config.ltmenabled;
        this.answerStyle = this.config.answerstyle || 'explain';
        this.pendingIntent = '';
        this.historyPanel = this.root.querySelector('[data-region="history"]');
        // Ein Link hat ein bestimmtes Gespraech dieses Bereichs gemeint (#297).
        // Gelesen, bevor die Engine das zuletzt benutzte wiederherstellt.
        this.resumeThread = takeResumeFragment(this.instanceid);

        this.bindTutorControls();
        this.bindHeaderMenu();
        this.bindHistoryView();
        this.bindComposerHint();
        this.restoreStyle();
        this.bindCourseJobs(); // The course author's card (ai_suite#205); nothing without config.coursejobs.
        // Embedded, the tutor is open as soon as it is shown (task33).
        if (!this.isOverlay()) {
            this.countUsage('open');
        }
    }

    /**
     * Count one action for the pseudonymous usage measurement (task33).
     *
     * @param {string} event One of open, starter, source, style.
     * @param {string} [value] Optional short value.
     * @return {void}
     */
    countUsage(event, value = '') {
        recordUsage({
            contextid: this.config.contextid,
            courseid: this.config.courseid || 0,
            blockinstanceid: this.config.blockinstanceid || 0
        }, event, value);
    }

    /**
     * Restore the conversation a link asked for, otherwise the engine's choice.
     *
     * Ohne Sprungmarke bleibt alles beim Alten: der Zeiger aus dem
     * sessionStorage, sonst das zuletzt benutzte Gespraech des Bereichs. Mit
     * Marke wird genau ihr Gespraech geladen. Gehoert es der Person nicht oder
     * gibt es es nicht mehr, antwortet der Server "keins", und die Engine
     * nimmt wie bei einem veralteten Zeiger das aktuelle.
     *
     * @return {void}
     */
    restoreThread() {
        if (!this.resumeThread) {
            super.restoreThread();
            return;
        }
        this.threadId = this.resumeThread;
        this.pendingNewThread = false;
        this.saveThreadPointer(this.threadId);
        this.loadHistory();
    }

    /**
     * Bind the controls only the tutor has.
     *
     * The composer, the delegated panel clicks and the enlarged view's key
     * handling belong to the engine and are bound there. What is left is the
     * launcher, which lives outside the panel, the consent checkbox, and
     * Escape for the overlay display modes the tutor alone has.
     *
     * @return {void}
     */
    bindTutorControls() {
        // The launch button is the only control outside the panel. In the floating style it is portalled to
        // <body> so it stays visible in a collapsed drawer; its inline brand variables keep it themed there.
        const launch = this.root.querySelector('[data-action="launch"]');
        if (launch) {
            if (this.config.launchfab && launch.parentNode !== document.body) {
                document.body.appendChild(launch);
                this.hideFabBlockShell();
            }
            // Keep a handle: once portalled the button leaves the root, so
            // this.root.querySelector can no longer find it and open/close
            // need it to toggle aria-expanded.
            this.launch = launch;
            launch.addEventListener('click', () => this.open());
        }
        this.bindCard(); // In a block region the card stands in place of the button (chat/card, task60).

        // The first-use consent checkbox arms the accept button.
        const consentCheck = this.panel.querySelector('[data-region="consent-checkbox"]');
        if (consentCheck) {
            consentCheck.addEventListener('change', () => {
                const accept = this.panel.querySelector('[data-action="consent-accept"]');
                if (accept) {
                    accept.disabled = !consentCheck.checked;
                }
            });
        }

        // A source followed out of an answer is counted (task33); the link
        // itself stays the engine's.
        this.panel.addEventListener('click', (e) => {
            if (e.target.closest && e.target.closest('.' + this.config.prefix + '-source a')) {
                this.countUsage('source');
            }
        });

        // Escape leaves an overlay (the engine handles the enlarged view). An open menu keeps
        // the key: Bootstrap 4 (Moodle 4.5) closes menus only at the document, after this.
        this.panel.addEventListener('keydown', (e) => {
            const menuopen = this.panel.querySelector('.dropdown-menu.show');
            if (e.key === 'Escape' && !this.expanded && this.isOverlay() && !this.isHidden() && !menuopen) {
                e.preventDefault(); // Taken: a theme's drawer key handler leaves its drawer open (task39).
                this.close();
            } else if (e.key === 'Tab' && this.isModal() && !this.expanded) {
                this.trapFocus(e);
            }
        });
    }

    /**
     * Route the actions the tutor adds to the shared ones.
     *
     * @param {string} action The data-action value.
     * @param {HTMLElement} el The clicked element.
     * @return {void}
     */
    handlePlacementAction(action, el) {
        switch (action) {
            case 'launch': this.open(); break;
            case 'close':
                if (this.expanded) {
                    this.shrink();
                } else {
                    this.close();
                }
                break;
            case 'newconversation': this.newConversation(); break;
            case 'style': this.setStyle(el); break;
            case 'starter': this.useStarter(el); break;
            case 'briefing': this.useBriefing(); break;
            case 'consent-accept': this.giveConsent(el); break;
            case 'privacy': this.openPrivacy(); break;
            case 'memory': this.openMemory(); break;
            case 'history': this.toggleHistory(); break;
            case 'history-back': this.hideHistory({focus: 'menu'}); break;
            case 'history-reset': this.resetHistorySearch(); break;
            case 'rename-conversation': this.startRename(el); break;
            case 'confirm-reply': this.confirmReply(el); break;
            case 'open-conversation': this.openConversation(el); break;
            case 'delete-conversation': this.deleteConversation(el); break;
            case 'delete-current': this.deleteCurrentConversation(); break;
            default: this.handleAnswerAction(action, el); break;
        }
    }

    /**
     * Send, and put the starter suggestions away once a conversation begins.
     *
     * @return {void}
     */
    send() {
        this.hideStarters();
        this.prepareFlowTurn();
        super.send();
    }

    /**
     * Send through the tutor's own endpoint.
     *
     * Only the send: the transcript, the conversation list and deleting one are
     * the same question for every placement and stay with the engine.
     *
     * @return {object} Method names keyed by send, history and clear.
     */
    methods() {
        return Object.assign(super.methods(), {
            send: 'block_elediaai_tutor_send_message',
        });
    }

    /**
     * Stream through the tutor's own endpoint.
     *
     * Both transports have to move together — a tutor that streamed through the
     * shared endpoint would be configured by the site defaults whenever
     * streaming is switched on, and by its own instance when it is off.
     *
     * @return {string} Absolute URL of the tutor's streaming endpoint.
     */
    streamUrl() {
        return M.cfg.wwwroot + '/blocks/elediaai_tutor/stream.php';
    }

    /**
     * Name the surface, and add the tutor's own hints.
     *
     * Not the shared shape: the tutor's endpoint is addressed by the context
     * this panel was rendered in rather than by a placement instance id,
     * because the conversation belongs to the course while the configuration
     * belongs to the block instance. The server proves the pairing.
     *
     * The answer style travels with every turn; the routing intent only when a
     * starter pill set one, and it is consumed by the turn it belongs to. The
     * activity the page shows goes along as a hint the placement proves, and
     * the turn key lets "Stop" end the turn on the server too (feat10, task35).
     *
     * @param {string} message The user message.
     * @return {object} Web service arguments.
     */
    turnArgs(message) {
        const intent = this.pendingIntent || '';
        this.pendingIntent = '';

        return {
            contextid: this.config.contextid,
            courseid: this.config.courseid || 0,
            message: message,
            threadid: this.threadId || 0,
            newthread: this.pendingNewThread ? 1 : 0,
            answerstyle: this.turnStyle(),
            intent: intent,
            activity: parseInt(this.config.cmid || 0, 10) || 0,
            // Set by an action of the newest answer (chat/answer, task44) and a learning flow (chat/flows, task55).
            followup: this.takeFollowup(),
            flow: this.takeFlow(),
            turnkey: this.turnKey || ''
        };
    }

    /**
     * Send a structured confirmation reply from a rendered assistant button.
     *
     * @param {HTMLElement} el The clicked confirmation button.
     * @return {void}
     */
    confirmReply(el) {
        const message = el.getAttribute('data-message') || '';
        if (!message || this.busy || !this.consented) {
            return;
        }
        this.input.value = message;
        this.autoGrow();
        this.send();
    }

    /**
     * Start a new conversation.
     *
     * The previous conversation is kept: nothing is deleted here, the next turn
     * simply opens a fresh thread beside it and the old one stays in the
     * history list.
     *
     * Dropping the pointer is not enough to say that. A turn that names no
     * conversation means "carry on where I left off" -- which is what a
     * reopened panel wants and the opposite of what this button asks for -- so
     * the wish travels with the turn and the engine opens the new thread.
     *
     * @return {void}
     */
    newConversation() {
        // From the history view as well: the new conversation is where the
        // window goes (task41).
        this.hideHistory();
        if (!this.threadId && this.log.querySelectorAll('[data-region="message"]').length === 0) {
            // An empty panel is not proof of an empty conversation: with the
            // history switched off it shows nothing of one that still goes on
            // on the server. The wish is recorded all the same (#183).
            this.startNewThread();
            this.input.focus();
            return;
        }
        this.resetLog();
        this.startNewThread();
        this.showStarters();
        this.setStatus(strings.newstarted);
        this.input.focus();
    }
}

// Die Teilmodule bringen ihre Methoden mit; die Klasse bleibt eine Unterklasse der Engine (adr11, task31).
Object.assign(TutorChat.prototype, overlayMethods, starterMethods, styleMethods, privacyMethods, historyMethods, historyViewMethods,
    headerMethods, composerMethods, answerMethods, feedbackMethods, exportMethods, flowMethods, cardMethods, courseJobMethods);

/** @var {TutorChat[]} The tutors started on this page, in the order they started. */
const tutors = [];

/** @var {string} The document event other plugins send a question with (#275). */
export const ASK_EVENT = 'block_elediaai_tutor:ask';

/** @var {string} The document event other plugins open the tutor with (#297). */
export const OPEN_EVENT = 'block_elediaai_tutor:open';

/** @var {RegExp} The fragment that names a conversation: #elediaai-tutor-<scope>-<thread> (#297). */
const RESUME_FRAGMENT = /^#elediaai-tutor-(\d+)-(\d+)$/;

/**
 * Read the conversation a link named for this scope, and take the mark off the URL.
 *
 * Die Marke kommt aus `block_elediaai_tutor\local\resume::fragment()`. Nur
 * ein Tutor desselben Bereichs nimmt sie an; danach verschwindet sie aus der
 * Adresse, damit ein Neuladen nach "Neues Gespraech" nicht wieder das alte
 * oeffnet.
 *
 * @param {number} scope The tutor's scope (course id, 0 site-wide).
 * @return {number} The conversation id, 0 when the URL names none for this scope.
 */
const takeResumeFragment = (scope) => {
    const match = RESUME_FRAGMENT.exec(window.location.hash || '');
    if (!match || parseInt(match[1], 10) !== (parseInt(scope, 10) || 0)) {
        return 0;
    }
    try {
        window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
    } catch (e) {
        // Without the history API the mark stays; reloading then reopens the same conversation.
    }
    return parseInt(match[2], 10) || 0;
};

/**
 * The tutor a request from outside goes to: the first one still on the page.
 *
 * @param {number} [scope] Only a tutor of this scope (course id, 0 site-wide).
 * @return {TutorChat|null}
 */
const pickTutor = (scope) => tutors.find((chat) => chat.root.isConnected
    && (scope === undefined || scope === null || chat.instanceid === (parseInt(scope, 10) || 0))) || null;

/**
 * Whether a tutor on this page can take a question.
 *
 * @param {number} [scope] Only a tutor of this scope.
 * @return {boolean}
 */
export const isAvailable = (scope) => pickTutor(scope) !== null;

/**
 * Open the tutor on this page without asking anything (#297).
 *
 * Browser-Schnittstelle fuer andere Plugins, wie ask(). Gleichwertig ist das
 * Ereignis OPEN_EVENT auf `document` mit `detail: {scope, threadid}`; der
 * Aufrufer muss dieses Modul dann nicht laden -- so oeffnet das Dashboard
 * „Heute“ des Themes den Tutor, ohne vom Tutor abzuhaengen. Der Tutor laedt
 * das genannte Gespraech (nur ein eigenes; sonst bleibt das offene), oeffnet
 * sich und setzt den Fokus ins Eingabefeld.
 *
 * @param {object} [options]
 * @param {number} [options.scope] Only a tutor of this scope (course id, 0 site-wide).
 * @param {number} [options.threadid] The conversation to continue, 0 for the open one.
 * @return {boolean} Whether a tutor took it.
 */
export const open = ({scope, threadid} = {}) => {
    const chat = pickTutor(scope);
    return chat ? chat.resume(threadid || 0) : false;
};

/**
 * Open the tutor on this page and ask it a question.
 *
 * Browser-Schnittstelle fuer andere Plugins (#275). Gleichwertig ist das
 * Ereignis ASK_EVENT auf `document`, mit dem der Aufrufer dieses Modul nicht
 * laden muss -- so fragt die Zeile des Kerns, ohne vom Tutor abzuhaengen.
 *
 * @param {string} question The question, as typed.
 * @return {boolean} Whether a tutor took it.
 */
export const ask = (question) => {
    const chat = pickTutor();
    return chat ? chat.ask(question) : false;
};

/**
 * Register a started tutor and, once per page, the event listener.
 *
 * @param {TutorChat} chat The controller.
 * @return {TutorChat}
 */
const register = (chat) => {
    if (!tutors.length) {
        document.addEventListener(ASK_EVENT, (e) => {
            const question = e.detail && typeof e.detail.question === 'string' ? e.detail.question : '';
            if (!question.trim() || e.defaultPrevented) {
                return;
            }
            const target = pickTutor();
            if (target && target.ask(question)) {
                e.preventDefault();
            }
        });
        document.addEventListener(OPEN_EVENT, (e) => {
            if (e.defaultPrevented) {
                return;
            }
            const detail = e.detail || {};
            if (open({scope: detail.scope, threadid: detail.threadid})) {
                e.preventDefault();
            }
        });
        // Ein Link auf dieselbe Seite (#elediaai-tutor-...) laedt sie nicht neu.
        window.addEventListener('hashchange', () => {
            const match = RESUME_FRAGMENT.exec(window.location.hash || '');
            const target = match ? pickTutor(parseInt(match[1], 10)) : null;
            if (target) {
                target.resume(takeResumeFragment(target.instanceid));
            }
        });
    }
    tutors.push(chat);
    // Das Zeichen fuer andere: hier sitzt ein Tutor, der Fragen annimmt, und
    // fuer welchen Bereich (Kurs-ID, 0 kurslos).
    chat.root.dataset.tutorScope = String(chat.instanceid || 0);
    chat.root.dataset.tutorReady = '1';
    if (chat.resumeThread || takePrefill(chat)) {
        chat.reveal();
    }
    return chat;
};

/**
 * Initialise a block instance.
 *
 * The engine loads the shared strings and reads the configuration island, then
 * hands both to the controller it is given. Only the element id travels through
 * js_call_amd, whose argument string Moodle truncates past 1024 characters.
 *
 * This must stay a named export: widget::render() invokes it through
 * $PAGE->requires->js_call_amd(..., 'init').
 *
 * @param {string} uniqid The widget root element id.
 * @return {void}
 */
export const init = (uniqid) => {
    initPanel(uniqid, (root, config) => loadStrings()
        .then(() => register(new TutorChat(root, config)))
        .catch(Notification.exception));
};
