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
 * The chat panel behaviour every placement shares.
 *
 * Extracted from the tutor block, which was the only surface that had all of
 * it: composing and sending, streamed and buffered answers, message bubbles
 * with citations and confirmation cards, the enlarged overlay with its focus
 * trap, and the transcript's live-region handling.
 *
 * What stayed behind in the tutor are the things only the tutor has — consent,
 * privacy dialog, long-term memory, answer-style chips, starter pills. A
 * placement adds those by extending {@see ChatPanel} and implementing the two
 * hooks {@see ChatPanel#bindPlacement} and {@see ChatPanel#handlePlacementAction},
 * rather than by keeping a second copy of the parts above.
 *
 * How an answer is shown is a documented extension point as well (feat10,
 * task06; docs/contract.md): {@see ChatPanel#messageTemplate},
 * {@see ChatPanel#assistantContext}, {@see ChatPanel#assistantRendered} and
 * {@see ChatPanel#latestAssistantChanged}. A placement overrides those, not
 * appendAssistant() or appendMessage().
 *
 * Every CSS hook carries a placement-supplied prefix, so a surface keeps its
 * own styling and its own Behat selectors while sharing the behaviour.
 *
 * @module     local_elediaai_chatengine/chat_panel
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';
import Notification from 'core/notification';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import {get_strings as getStrings} from 'core/str';
import * as FocusLock from 'core/local/aria/focuslock';
import {renderInto as renderLiveMarkdown} from 'local_elediaai_chatengine/markdown_live';
import {notifyFilterContentUpdated} from 'core_filters/events';
import {typeset as typesetMaths} from 'filter_mathjaxloader/loader';

/**
 * Error codes after which sending the same message again cannot succeed.
 *
 * Decided on the code, never on the text. A backend refusal that may pass
 * (rate limit, overload) arrives as error_backend_busy and keeps its retry.
 *
 * @type {string[]}
 */
const NO_RETRY = [
    'error_backend_refused',
    'error_daily_limit',
    'error_message_empty',
    'error_message_too_long',
    'error_mode_unsupported',
    'error_quota_token_exceeded',
    'error_invalid_context',
    'error_consentrequired',
    'error_course_chat_disabled',
    'error_global_chat_disabled',
];

/** @var {number} Longest outline shown unfolded on a confirmation card. */
const OUTLINE_OPEN_MAX = 6;

/**
 * What the session pointer holds after "new conversation" (#183).
 *
 * The wish for a fresh conversation has to outlive the page: until the first
 * turn has opened it, a reload or the next page would otherwise find no
 * pointer, ask for the current conversation and show - and continue - the old
 * one.
 *
 * @type {string}
 */
const NEW_THREAD = 'new';

/**
 * How long a stopped stream is still read for its closing frame, in ms.
 *
 * The server notices the stop at the next fragment and closes the turn with a
 * `final` frame naming the conversation it was stored in (feat10). A backend
 * that sends nothing for longer is cut off after this time.
 */
const STOP_GRACE_MS = 5000;

/** @var {object} Cached localised strings. */
const strings = {};

/**
 * The answer each bubble context stands for (feat10, task06).
 *
 * Kept beside the context rather than as a second argument only, so that a
 * placement overriding appendMessage(context) and forwarding the context
 * alone still gets the answer hooks called.
 *
 * @type {WeakMap<object, object>}
 */
const TURNS = new WeakMap();

/** @var {Array} Strings to preload: [property, key]. */
const STRING_DEFS = [
    ['thinking', 'thinking'],
    ['failed', 'failed'],
    ['copy', 'copy'],
    ['copied', 'copied'],
    ['retry', 'retry'],
    ['newstarted', 'newstarted'],
    ['resumed', 'resumed'],
    ['toolong', 'toolong'],
    ['you', 'senderyou'],
    ['sources', 'sources'],
    ['clearlabel', 'clearconversation'],
    ['clearconfirm', 'clearconfirm'],
    ['cleared', 'cleared'],
    ['clearfailed', 'error_clearfailed'],
    ['stop', 'stop'],
    ['stopped', 'stopped'],
    ['jumplatest', 'jumplatest'],
];

/** @var {string} Focusable selector for the focus trap. */
const FOCUSABLE = [
    'a[href]', 'button:not([disabled])', 'textarea:not([disabled])',
    'input:not([disabled])', '[tabindex]:not([tabindex="-1"])'
].join(',');

/* eslint-disable max-len */
/** @var {object} The two inline icons the expand button swaps between. */
const EXPAND_ICONS = {
    expand: '<path d="m21 21-6-6m6 6v-4.8m0 4.8h-4.8"/><path d="M3 16.2V21m0 0h4.8M3 21l6-6"/><path d="M21 7.8V3m0 0h-4.8M21 3l-6 6"/><path d="M3 7.8V3m0 0h4.8M3 3l6 6"/>',
    compress: '<path d="m14 10 7-7"/><path d="M20 10h-6V4"/><path d="m3 21 7-7"/><path d="M4 14h6v6"/>',
};
/* eslint-enable max-len */

/** @var {string} The stop button's icon (lucide square), for markup that does not bring one. */
const STOP_ICON = '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" fill="none"'
    + ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"'
    + ' focusable="false" class="lucide"><rect width="14" height="14" x="5" y="5" rx="2"/></svg>';

/**
 * A fresh key for one turn, so the person can stop it (feat10).
 *
 * Letters and digits only, well inside the 40 characters the engine accepts.
 * It only has to tell this person's turns apart: the server files a wish to
 * stop under the person as well as under the key.
 *
 * @return {string}
 */
const newTurnKey = () => {
    let key = Date.now().toString(36);
    while (key.length < 24) {
        key += Math.random().toString(36).slice(2);
    }
    return key.slice(0, 32);
};

/**
 * One chat panel.
 */
export class ChatPanel {
    /**
     * @param {HTMLElement} root The panel root element.
     * @param {object} config Non-secret configuration from PHP.
     */
    constructor(root, config) {
        this.root = root;
        this.config = config;
        this.component = root.dataset.component || config.component || '';
        this.instanceid = parseInt(root.dataset.instanceid || config.instanceid || 0, 10);
        this.prefix = config.prefix || 'elediaai-chat';

        this.threadId = 0;
        this.pendingNewThread = false;
        // Raised by every "new conversation". A reply carries the value from
        // when its request left; one from before the reset must not bring the
        // old conversation back (#183).
        this.resetGeneration = 0;
        this.busy = false;
        this.lastUserMessage = '';
        this.previousFocus = null;
        this.expandReturnFocus = null;
        this.focusLocked = false;
        this.logMuted = false;
        this.liveRaised = false;
        this.historyLoaded = false;
        this.expanded = false;
        this.expandHome = null;
        this.expandPlaceholder = null;
        // The turn in flight, for stopping it (feat10): the key it was sent
        // with and what stopping it has to undo on this side.
        this.turnKey = '';
        this.stopHandler = null;
        // Resolves once a stopped stream has delivered its closing frame, or
        // was cut off; the next turn waits for it (feat10).
        this.stopSettling = null;
        // Whether the reader scrolled away from the newest text (feat10):
        // then arriving text no longer moves the view.
        this.holding = false;
        this.lastScrollTop = 0;
        // Which scroller lastScrollTop was read from: the page or the
        // transcript itself. Only positions of the same one compare.
        this.lastScrollPage = null;
        this.restoring = false;
        // The newest answer's bubble, for latestAssistantChanged() (feat10).
        this.latestAssistant = null;

        this.panel = root.querySelector('[data-region="panel"]');
        this.window = root.querySelector('.' + this.prefix + '-window') || this.panel;
        this.log = root.querySelector('[data-region="log"]');
        this.input = root.querySelector('[data-region="input"]');
        this.status = root.querySelector('[data-region="status"]');
        this.error = root.querySelector('[data-region="error"]');
        this.composer = root.querySelector('[data-region="composer"]');
        this.backdrop = root.querySelector('.' + this.prefix + '-backdrop');
        this.expandButton = root.querySelector('[data-action="expand"]');

        this.showNoticeOnce();
        this.prefetchBubbleTemplates();
        this.bind();
        this.bindPlacement();
        this.restoreThread();
    }

    /**
     * Load the bubble templates before the first turn needs them (1.8.1).
     *
     * The question and the bubble an answer streams into are rendered from
     * templates the page does not carry. Fetched on first use, that request
     * leaves after the stream of the same turn and waits behind it on a server
     * that answers one request at a time, or has no worker left: the first
     * answer then only appears once it is complete, and the question with it.
     * Fetched here, they are in the browser before anything is sent.
     *
     * @return {void}
     */
    prefetchBubbleTemplates() {
        const names = [
            this.messageTemplate({isuser: true}),
            this.messageTemplate({isassistant: true, islive: true})
        ].filter((name, index, all) => !!name && all.indexOf(name) === index);
        Templates.prefetchTemplates(names);
    }

    /**
     * The AI notice once at the chat, instead of under every answer (#42).
     *
     * Only when the site chose that style; each answer then carries the
     * compact mark with its link. Placed just before the transcript, so both
     * the engine's panel and a placement's own markup get it in the same spot.
     *
     * @return void
     */
    showNoticeOnce() {
        const text = this.config.ainoticeonce || '';
        if (!text || !this.log || !this.log.parentNode) {
            return;
        }
        const notice = document.createElement('div');
        notice.className = 'aitransparency-notice ' + this.prefix + '-ainotice';
        notice.setAttribute('role', 'note');
        notice.setAttribute('data-region', 'ainotice');
        notice.textContent = text;
        this.log.parentNode.insertBefore(notice, this.log);
    }

    /**
     * Bind the controls every placement has.
     *
     * Listeners live on the panel rather than the root because the overlay
     * modes portal the panel to <body> — out of the root — so root-level
     * delegation would stop firing the moment the panel moves.
     *
     * @return {void}
     */
    bind() {
        this.panel.addEventListener('click', (e) => {
            const actionEl = e.target.closest('[data-action]');
            if (!actionEl || !this.panel.contains(actionEl)) {
                return;
            }
            this.handleAction(actionEl.getAttribute('data-action'), actionEl, e);
        });

        if (this.composer) {
            this.composer.addEventListener('submit', (e) => {
                e.preventDefault();
                this.send();
            });
            // The markup ships "Send" disabled, so a click before this module
            // took over cannot submit the form natively (task10). Armed here,
            // once the submit handler is in place; a field the placement
            // rendered disabled (no consent yet, preview) keeps it disabled.
            const send = this.composer.querySelector('[data-action="send"]');
            if (send) {
                send.disabled = this.input ? this.input.disabled : false;
            }
        }

        if (this.input) {
            this.input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.send();
                }
            });
            this.input.addEventListener('input', () => this.autoGrow());
        }

        // Escape leaves the enlarged view, Tab stays inside it.
        // Bound to the document, not to the panel: while the chat is modal the
        // keyboard belongs to it wherever focus happens to be. Bound to the
        // panel, Escape did nothing once focus had slipped outside - which is
        // exactly the situation Escape is for.
        this.onModalKeydown = (e) => {
            if (!this.expanded || this.isHidden()) {
                return;
            }
            if (e.key === 'Escape') {
                this.shrink();
            } else if (e.key === 'Tab') {
                this.trapFocus(e);
            }
        };
        document.addEventListener('keydown', this.onModalKeydown);

        // Where the reader is, so arriving text can leave them there (feat10).
        if (this.log) {
            this.log.addEventListener('scroll', () => this.noteScroll(), {passive: true});
        }
        // A transcript that grows with the page instead of scrolling itself
        // (the chat activity and the scenario in the page) is read by
        // scrolling the page.
        window.addEventListener('scroll', () => this.noteScroll(), {passive: true});
    }

    /**
     * Bind the controls only this placement has.
     *
     * @return {void}
     */
    bindPlacement() {
        // Nothing by default.
    }

    /**
     * Route a delegated action.
     *
     * @param {string} action The data-action value.
     * @param {HTMLElement} el The clicked element.
     * @param {Event} e The originating event.
     * @return {void}
     */
    handleAction(action, el, e) {
        switch (action) {
            case 'send': this.send(); break;
            case 'expand': this.toggleExpanded(); break;
            case 'clear': this.clearConversation(el); break;
            case 'stop': this.stopTurn(); break;
            case 'jump-latest': this.jumpToLatest(); break;
            case 'copy': this.copyAnswer(el); break;
            case 'retry': this.retry(el); break;
            case 'confirm-resume': this.resolveConfirmation(el, 'confirm'); break;
            case 'confirm-decline': this.resolveConfirmation(el, 'decline'); break;
            default: this.handlePlacementAction(action, el, e); break;
        }
    }

    /**
     * Route an action this placement added.
     *
     * @param {string} action The data-action value.
     * @param {HTMLElement} el The clicked element.
     * @param {Event} e The originating event.
     * @return {void}
     */
    /* eslint-disable-next-line no-unused-vars */
    handlePlacementAction(action, el, e) {
        // Nothing by default; a placement overrides this for the actions it adds.
    }

    /**
     * @return {boolean} Whether the panel is currently hidden.
     */
    isHidden() {
        return this.panel.hasAttribute('hidden');
    }

    /**
     * Toggle the larger centered chat view.
     *
     * @return {void}
     */
    toggleExpanded() {
        if (this.expanded) {
            this.shrink();
        } else {
            this.expand();
        }
    }

    /**
     * Move the panel into a centered, larger viewport overlay.
     *
     * @return {void}
     */
    expand() {
        // Kept apart from previousFocus: a placement that opened the panel as
        // an overlay remembers its launcher there, and leaving the enlarged
        // view must not overwrite that with a control inside the panel.
        this.expandReturnFocus = document.activeElement;
        if (!this.expandPlaceholder && this.panel.parentNode !== document.body) {
            this.expandHome = {parent: this.panel.parentNode, next: this.panel.nextSibling};
            this.expandPlaceholder = document.createComment(this.prefix + '-expanded-home');
            this.expandHome.parent.insertBefore(this.expandPlaceholder, this.panel);
            document.body.appendChild(this.panel);
        }
        this.panel.classList.add(this.prefix + '-expanded');
        this.panel.removeAttribute('hidden');
        if (this.backdrop) {
            this.backdrop.removeAttribute('hidden');
        }
        document.body.classList.add(this.prefix + '-noscroll', this.prefix + '-expanded-open');
        this.expanded = true;
        this.makeBackgroundInert();
        this.updateExpandButton();
        this.updateDialogRole();
        this.syncFocusLock();
        window.setTimeout(() => this.input && this.input.focus(), 50);
    }

    /**
     * Restore the panel to its previous size and DOM position.
     *
     * @return {void}
     */
    shrink() {
        this.panel.classList.remove(this.prefix + '-expanded');
        if (this.backdrop) {
            this.backdrop.setAttribute('hidden', 'hidden');
        }
        document.body.classList.remove(this.prefix + '-noscroll', this.prefix + '-expanded-open');
        if (this.expandHome && this.expandHome.parent) {
            this.expandHome.parent.insertBefore(this.panel, this.expandHome.next);
        }
        if (this.expandPlaceholder && this.expandPlaceholder.parentNode) {
            this.expandPlaceholder.parentNode.removeChild(this.expandPlaceholder);
        }
        this.expandHome = null;
        this.expandPlaceholder = null;
        this.expanded = false;
        this.releaseBackgroundInert();
        this.updateExpandButton();
        this.updateDialogRole();
        // Released before focus goes back: while the lock holds, focus that
        // leaves the panel is pulled straight back into it.
        this.syncFocusLock();
        const back = this.expandReturnFocus;
        this.expandReturnFocus = null;
        if (back && typeof back.focus === 'function' && document.contains(back)) {
            back.focus();
        }
    }

    /**
     * Whether the panel is currently modal.
     *
     * The enlarged view always is. A placement with overlay display modes of
     * its own overrides this to include them.
     *
     * @return {boolean}
     */
    isModal() {
        return this.expanded;
    }

    /**
     * Hold keyboard focus in the panel for as long as it is modal.
     *
     * Moodle's own focus lock, not only the Tab handler below, because the
     * page may already hold one: on a narrow screen Boost traps focus in the
     * open block drawer, and the chat is opened from a launcher inside that
     * drawer. The panel itself lives on <body>, outside the drawer, so the
     * drawer's lock pulled every focus that landed in the chat straight back
     * - Tab only ever moved between the launcher and "Close block drawer".
     * The core lock keeps a stack: pushing the panel on top of the drawer
     * makes the chat the region that counts, and popping it hands the
     * drawer its lock back unchanged.
     *
     * @return {void}
     */
    syncFocusLock() {
        const want = this.isModal() && !this.isHidden();
        if (want && !this.focusLocked) {
            this.focusLocked = true;
            FocusLock.trapFocus(this.panel);
        } else if (!want && this.focusLocked) {
            this.focusLocked = false;
            FocusLock.untrapFocus();
        }
    }

    /**
     * Reflect the current modality in the panel's ARIA semantics.
     *
     * While the panel overlays the page it is announced as a modal dialog;
     * inline it stays a region. Announcing an inline panel as a dialog would
     * tell a screen-reader user the page behind it is inert when it is not.
     *
     * @return {void}
     */
    updateDialogRole() {
        if (this.isModal() && !this.isHidden()) {
            this.panel.setAttribute('role', 'dialog');
            this.panel.setAttribute('aria-modal', 'true');
            return;
        }
        this.panel.setAttribute('role', 'region');
        this.panel.removeAttribute('aria-modal');
    }

    /**
     * Keep the expand button icon and accessibility state in sync.
     *
     * @return {void}
     */
    /**
     * Mark everything outside the expanded panel inert.
     *
     * A backdrop hides the page from sight, not from a screen reader or from
     * the tab order, and trapping Tab only covers the keyboard. Inert is what
     * actually takes the branch out of both trees. Only the branches this
     * method set are released again, so an inert region that was already there
     * for another reason survives the chat being opened and closed.
     *
     * @returns {void}
     */
    makeBackgroundInert() {
        this.inerted = [];
        let current = this.panel;
        while (current && current !== document.body && current.parentElement) {
            const parent = current.parentElement;
            const branch = current;
            Array.prototype.forEach.call(parent.children, (sibling) => {
                if (sibling === branch || sibling === this.backdrop || sibling.hasAttribute('inert')) {
                    return;
                }
                sibling.setAttribute('inert', '');
                this.inerted.push(sibling);
            });
            current = parent;
        }
    }

    /**
     * Undo makeBackgroundInert.
     *
     * @returns {void}
     */
    releaseBackgroundInert() {
        (this.inerted || []).forEach((node) => node.removeAttribute('inert'));
        this.inerted = [];
    }

    updateExpandButton() {
        if (!this.expandButton) {
            return;
        }
        const label = this.expanded
            ? this.expandButton.dataset.labelCollapse
            : this.expandButton.dataset.labelExpand;
        this.expandButton.setAttribute('aria-pressed', this.expanded ? 'true' : 'false');
        // aria-expanded is the property that actually describes this button:
        // it opens and closes a region. aria-pressed stays because the tutor's
        // own launcher declares it and that markup is fixed.
        this.expandButton.setAttribute('aria-expanded', this.expanded ? 'true' : 'false');
        if (label) {
            this.expandButton.setAttribute('aria-label', label);
            this.expandButton.setAttribute('title', label);
        }
        const icon = this.expandButton.querySelector('svg');
        if (icon) {
            icon.innerHTML = this.expanded ? EXPAND_ICONS.compress : EXPAND_ICONS.expand;
        }
    }

    /**
     * Keep keyboard focus inside the enlarged overlay.
     *
     * @param {KeyboardEvent} e The tab event.
     * @return {void}
     */
    trapFocus(e) {
        const nodes = Array.from(this.window.querySelectorAll(FOCUSABLE))
            .filter((n) => n.offsetParent !== null);
        if (!nodes.length) {
            return;
        }
        const first = nodes[0];
        const last = nodes[nodes.length - 1];
        // Focus that is outside the window altogether gets pulled back in. A
        // trap that only wraps at the ends leaves anything that landed outside
        // - a click on the page behind, a programmatic focus - stranded there
        // while the chat still claims to be modal.
        if (!this.window.contains(document.activeElement)) {
            e.preventDefault();
            (e.shiftKey ? last : first).focus();
            return;
        }
        if (e.shiftKey && document.activeElement === first) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first.focus();
        }
    }

    /**
     * Resize the textarea to fit its content, bounded by CSS max-height.
     *
     * scrollHeight is content plus padding, without the border. Under
     * border-box (Moodle's default) the height set here includes the border,
     * so a field with a border -- the tutor gives it 1 px outside the hero --
     * came out that much too low inside and showed a scrollbar while empty.
     * The border (offsetHeight - clientHeight, measured at height auto) is
     * added; under content-box the padding is taken off instead. 160 px stays
     * the outer limit, as max-height in the stylesheet; beyond it the field
     * scrolls as intended.
     *
     * @return {void}
     */
    autoGrow() {
        if (!this.input) {
            return;
        }
        const input = this.input;
        input.style.height = 'auto';
        const style = window.getComputedStyle(input);
        let height = input.scrollHeight;
        if (style.boxSizing === 'border-box') {
            height += input.offsetHeight - input.clientHeight;
        } else {
            height -= (parseFloat(style.paddingTop) || 0) + (parseFloat(style.paddingBottom) || 0);
        }
        input.style.height = Math.min(height, 160) + 'px';
    }

    /**
     * Record that a request is or is not in flight.
     *
     * The send button says so itself rather than only looking different: a
     * request on its way is not something to read off a spinner. aria-disabled
     * rather than disabled, so the button keeps its place in the tab order.
     *
     * @param {boolean} busy Whether a request is in flight.
     * @return {void}
     */
    setBusy(busy) {
        this.busy = busy;
        this.toggleStop(busy);
        const send = this.panel.querySelector('[data-action="send"]');
        if (!send) {
            return;
        }
        if (busy) {
            send.setAttribute('aria-disabled', 'true');
        } else {
            send.removeAttribute('aria-disabled');
        }
    }

    /**
     * Whether this placement switched one of the engine's features off.
     *
     * From `disabledfeatures` in the configuration (`output\chat_panel`):
     * `stop` (no stop button) and `scrollhold` (the transcript always follows
     * the newest text, as before feat10).
     *
     * @param {string} name The feature.
     * @return {boolean}
     */
    isFeatureDisabled(name) {
        const list = (this.config && this.config.disabledfeatures) || [];
        return Array.isArray(list) && list.indexOf(name) !== -1;
    }

    /**
     * Offer the stop button while an answer is being produced (feat10).
     *
     * A control of its own next to "Send", rather than "Send" turning into
     * it: the send button keeps saying what it said before - not available
     * while a turn is in flight (aria-disabled) - and keeps the keyboard focus
     * where the person left it. Markup that brings no stop button (a placement
     * with its own composer) gets one, so every surface behaves alike.
     *
     * @param {boolean} show Whether a turn is in flight.
     * @return {void}
     */
    toggleStop(show) {
        if (!this.panel || this.isFeatureDisabled('stop')) {
            return;
        }
        let stop = this.panel.querySelector('[data-action="stop"]');
        if (!stop && show) {
            stop = this.createStopButton();
        }
        if (!stop) {
            return;
        }
        if (show) {
            stop.removeAttribute('hidden');
            return;
        }
        const hadFocus = document.activeElement === stop;
        stop.setAttribute('hidden', 'hidden');
        // A control that disappears must not take the keyboard with it.
        if (hadFocus && this.input) {
            this.input.focus();
        }
    }

    /**
     * Build the stop button for markup that brings none.
     *
     * @return {HTMLElement|null} The button, placed before "Send"; null without one.
     */
    createStopButton() {
        const send = this.panel.querySelector('[data-action="send"]');
        if (!send || !send.parentNode) {
            return null;
        }
        const stop = document.createElement('button');
        stop.type = 'button';
        stop.className = this.prefix + '-stop';
        stop.setAttribute('data-action', 'stop');
        stop.setAttribute('aria-label', strings.stop || '');
        stop.setAttribute('title', strings.stop || '');
        stop.setAttribute('hidden', 'hidden');
        stop.innerHTML = STOP_ICON;
        send.parentNode.insertBefore(stop, send);
        return stop;
    }

    /**
     * Stop the answer that is being produced (feat10).
     *
     * On this side at once: no further text is shown, what arrived stays in
     * the transcript marked as stopped, and the composer is ready. The server
     * is told as well when the turn was sent with a key, and stores the turn
     * the same way; a placement whose endpoint takes no key is only stopped
     * here, its answer is still stored complete.
     *
     * @return {void}
     */
    stopTurn() {
        const handler = this.stopHandler;
        this.stopHandler = null;
        if (!this.busy || typeof handler !== 'function') {
            return;
        }
        handler();
    }

    /**
     * What every stopped turn does after its transport has been cut.
     *
     * @param {string} turnkey The key the turn was sent with, '' when none.
     * @return {void}
     */
    afterStop(turnkey) {
        if (turnkey) {
            Ajax.call([{
                methodname: this.methods().abort || 'local_elediaai_chatengine_abort_turn',
                args: {component: this.component, instanceid: this.instanceid, turnkey: turnkey}
            }])[0].catch(() => null);
        }
        this.setStatus(strings.stopped || '');
        if (this.input) {
            this.input.focus();
        }
    }

    /**
     * The text received so far, as the live bubble showed it.
     *
     * Built by the live renderer, which turns the model's text into text
     * nodes only - so the result is safe to hand on as markup.
     *
     * @param {string} text The raw text received.
     * @return {string} HTML.
     */
    partialHtml(text) {
        const holder = document.createElement('div');
        if (text) {
            renderLiveMarkdown(holder, text);
        }
        return holder.innerHTML;
    }

    /**
     * Whether the composer may send right now.
     *
     * A placement that gates sending — behind a consent step, for instance —
     * overrides this instead of reimplementing send().
     *
     * @return {boolean}
     */
    canSend() {
        return !this.busy;
    }

    /**
     * Send the current composer message.
     *
     * @return {void}
     */
    send() {
        if (!this.canSend()) {
            return;
        }
        const message = (this.input.value || '').trim();
        if (!message) {
            return;
        }
        if (this.config.maxlength && message.length > this.config.maxlength) {
            this.setStatus(strings.toolong);
            return;
        }
        this.lastUserMessage = message;
        this.input.value = '';
        this.autoGrow();
        this.clearError();
        // A turn the person sends brings the view to it, wherever they were.
        this.holding = false;
        this.appendUser(message);
        this.dispatch(message);
    }

    /**
     * The web service functions this panel talks to.
     *
     * The shared endpoints by default. A placement whose own endpoint carries
     * something the shared one knows nothing about — a guest session, a
     * submission lifecycle — points at its own here instead of reimplementing
     * the panel around it.
     *
     * @return {object} Method names keyed by send, history, clear and abort.
     */
    methods() {
        return {
            send: 'local_elediaai_chatengine_send_message',
            history: 'local_elediaai_chatengine_load_history',
            clear: 'local_elediaai_chatengine_clear_conversation',
            abort: 'local_elediaai_chatengine_abort_turn',
        };
    }

    /**
     * The endpoint that streams a turn.
     *
     * The shared one by default, and overridden for the same reason as
     * methods(): a placement whose endpoint carries something the shared one
     * knows nothing about points at its own.
     *
     * **Whoever overrides turnArgs() has to answer this too.** The shared
     * endpoint is addressed by component and instance; a placement that sends
     * something else and leaves this alone posts arguments the endpoint cannot
     * read. That failure is invisible on a backend which reports no streaming
     * support, and appears only where one does — which is how it survived a
     * release. Return the empty string to say this surface has no streaming
     * endpoint; the buffered path is then used, as it is everywhere streaming
     * is switched off.
     *
     * @return {string} Absolute URL of the streaming endpoint, or '' for none.
     */
    streamUrl() {
        return M.cfg.wwwroot + '/local/elediaai_chatengine/stream.php';
    }

    /**
     * The arguments every turn carries, whichever transport is used.
     *
     * A placement that adds backend hints overrides this and merges its own.
     *
     * `turnkey` lets the person stop the turn on the server too (feat10). A
     * placement whose endpoint accepts it passes `this.turnKey` on; one that
     * leaves it out is stopped in the browser only.
     *
     * @param {string} message The user message.
     * @return {object} Web service arguments.
     */
    turnArgs(message) {
        return {
            component: this.component,
            instanceid: this.instanceid,
            message: message,
            threadid: this.threadId || 0,
            newthread: this.pendingNewThread ? 1 : 0,
            turnkey: this.turnKey || '',
        };
    }

    /**
     * Perform the send and render the response.
     *
     * @param {string} message The user message.
     * @param {object} [extra] Additional arguments for the turn.
     * @return {void}
     */
    dispatch(message, extra) {
        const generation = this.resetGeneration;
        this.turnKey = newTurnKey();
        this.stopHandler = null;
        this.setBusy(true);
        this.showTyping();
        this.setStatus(strings.thinking);

        // Streaming needs a browser that can read a response body
        // incrementally and a placement that has an endpoint for it; anything
        // else, and any failure before the first fragment, falls back to the
        // buffered call.
        const go = () => {
            if (this.config.streaming && this.streamUrl() && window.ReadableStream && window.fetch) {
                this.dispatchStreaming(message, extra, generation);
                return;
            }
            this.dispatchBuffered(message, extra, generation);
        };
        // A stopped stream may still be telling which conversation it was
        // stored in. The first turn after "new conversation" opens one; a turn
        // sent before that is known would open yet another (feat10).
        if (this.stopSettling) {
            this.stopSettling.then(go);
            return;
        }
        go();
    }

    /**
     * Send over the streaming endpoint, rendering fragments as they arrive.
     *
     * Falls back to the buffered call when the stream cannot be established at
     * all, so a proxy that swallows server-sent events still yields an answer.
     *
     * @param {string} message The user message.
     * @param {object} [extra] Additional arguments for the turn.
     * @param {number} [generation] resetGeneration when the turn was sent.
     * @return {void}
     */
    dispatchStreaming(message, extra, generation) {
        const args = Object.assign(this.turnArgs(message), extra || {});
        const params = new URLSearchParams(Object.assign({sesskey: M.cfg.sesskey}, args));

        this.liveBubble = null;
        this.liveOpening = null;
        this.liveFrame = null;
        this.liveTarget = null;
        this.liveTargetText = '';
        let text = '';
        let settled = false;
        // Stopping ends the turn on this side at once. A turn sent with a key
        // is stopped on the server too, which closes it with a `final` frame
        // naming the conversation: the stream is read on for that frame only,
        // nothing of it is shown. Without a key, or when that frame does not
        // come in time, stopping cuts the connection (feat10).
        let stopped = false;
        let settleStop = null;
        let graceTimer = null;
        const controller = window.AbortController ? new window.AbortController() : null;
        const sentKey = args.turnkey ? String(args.turnkey) : '';
        const endStop = () => {
            if (graceTimer) {
                window.clearTimeout(graceTimer);
                graceTimer = null;
            }
            if (settleStop) {
                const resolve = settleStop;
                settleStop = null;
                this.stopSettling = null;
                resolve();
            }
        };

        const finish = () => {
            this.hideTyping();
            this.setBusy(false);
            this.setStatus('');
        };

        // The streamed bubble is dropped only once its finished replacement is
        // in the log, so the answer never blinks out of view in between.
        // A bubble still being opened when the turn settles is waited for and
        // dropped as well: it used to appear after the finished answer and stay
        // next to it until the page was reloaded.
        const replaceLive = (render) => {
            const streamed = this.liveBubble;
            const opening = this.liveOpening;
            this.cancelLive();
            this.liveBubble = null;
            this.liveOpening = null;
            // Before the finished answer goes in, so that it is the one thing
            // the transcript announces for this turn.
            this.unmuteLog();
            return Promise.resolve(render()).then((node) => {
                if (streamed) {
                    streamed.remove();
                    // The answer was already on screen: its finished form takes
                    // the streamed bubble's place without arriving a second time
                    // (#270, it used to fade in and rise again).
                    if (node) {
                        node.classList.add(this.prefix + '-msg--settled');
                    }
                }
                if (opening && !streamed) {
                    opening.then((late) => {
                        if (late) {
                            late.remove();
                        }
                        if (this.liveBubble === late) {
                            this.liveBubble = null;
                        }
                        return null;
                    }).catch(() => null);
                }
                return node;
            });
        };

        this.stopHandler = () => {
            if (settled) {
                return;
            }
            settled = true;
            stopped = true;
            if (sentKey && controller) {
                this.stopSettling = new Promise((resolve) => {
                    settleStop = resolve;
                });
                graceTimer = window.setTimeout(() => {
                    graceTimer = null;
                    controller.abort();
                    endStop();
                }, STOP_GRACE_MS);
            } else if (controller) {
                controller.abort();
            }
            finish();
            const received = text;
            replaceLive(() => this.appendAssistant(
                this.partialHtml(received), [], false, null, '', received !== '', 0, true
            ));
            this.afterStop(sentKey);
        };

        const request = {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: params.toString(),
            credentials: 'same-origin'
        };
        if (controller) {
            request.signal = controller.signal;
        }
        fetch(this.streamUrl(), request).then((response) => {
            if (!response.ok || !response.body) {
                throw new Error('stream unavailable');
            }
            const reader = response.body.getReader();
            const decoder = new TextDecoder();
            let buffer = '';

            const pump = () => reader.read().then(({done, value}) => {
                if (stopped) {
                    // Stopped: nothing more is shown, only the conversation the
                    // server stored the turn in is taken from its closing frame.
                    return this.readStopped(done, value, decoder, buffer, generation, endStop, (rest) => {
                        buffer = rest;
                        return pump();
                    });
                }
                if (settled && !done) {
                    return null;
                }
                if (done) {
                    if (!settled) {
                        finish();
                        this.showError(strings.failed);
                        replaceLive(() => this.appendFailure(new Error('stream ended without result')));
                    }
                    return null;
                }
                buffer += decoder.decode(value, {stream: true});

                // Frames are separated by a blank line; a partial one waits in
                // the buffer until its remainder arrives.
                let split = buffer.indexOf('\n\n');
                while (split !== -1) {
                    const frame = buffer.slice(0, split);
                    buffer = buffer.slice(split + 2);
                    const parsed = this.parseFrame(frame);
                    if (parsed) {
                        if (parsed.event === 'token' && parsed.data.delta) {
                            this.hideTyping();
                            text += parsed.data.delta;
                            this.growLiveBubble(text);
                        } else if (parsed.event === 'reset') {
                            text = '';
                            this.growLiveBubble(text);
                        } else if (parsed.event === 'final') {
                            settled = true;
                            const data = parsed.data;
                            finish();
                            this.rememberThread(data.threadid, generation);
                            // The final frame is authoritative: it replaces the
                            // streamed text rather than extending it.
                            replaceLive(() => this.appendAssistant(
                                data.answerhtml,
                                data.sources || [],
                                data.iserror,
                                data.confirmation || null,
                                data.origin || '',
                                data.aigenerated,
                                data.messageid,
                                data.aborted
                            ));
                        } else if (parsed.event === 'error') {
                            settled = true;
                            finish();
                            this.showError(parsed.data.message || strings.failed);
                            replaceLive(() => this.appendFailure({
                                message: parsed.data.message || '',
                                errorcode: parsed.data.errorcode || ''
                            }));
                        }
                    }
                    split = buffer.indexOf('\n\n');
                }
                return pump();
            });

            return pump();
        }).catch(() => {
            if (stopped) {
                endStop();
                return;
            }
            if (settled) {
                return;
            }
            // Nothing was rendered yet, so the buffered path can simply retry.
            finish();
            replaceLive(() => null);
            this.dispatchBuffered(message, extra, generation);
        });
    }

    /**
     * Read a stopped stream on until its closing frame (feat10).
     *
     * Fragments are dropped. The `final` frame, which the server sends with
     * `aborted` once it noticed the stop, names the conversation the turn was
     * stored in: the first turn after "new conversation" opened it, and the
     * next turn has to continue it rather than open another one. Then the
     * connection is closed.
     *
     * @param {boolean} done Whether the stream has ended.
     * @param {Uint8Array} value The chunk read.
     * @param {TextDecoder} decoder The stream's decoder.
     * @param {string} buffer What is left of the previous chunk.
     * @param {number} generation resetGeneration when the turn was sent.
     * @param {Function} endStop Ends the wait for the closing frame.
     * @param {Function} next Reads on, given what is left of the buffer.
     * @return {Promise|null}
     */
    readStopped(done, value, decoder, buffer, generation, endStop, next) {
        if (done) {
            endStop();
            return null;
        }
        let rest = buffer + decoder.decode(value, {stream: true});
        let split = rest.indexOf('\n\n');
        while (split !== -1) {
            const parsed = this.parseFrame(rest.slice(0, split));
            rest = rest.slice(split + 2);
            if (parsed && parsed.event === 'final') {
                this.rememberThread(parsed.data.threadid, generation);
            }
            if (parsed && (parsed.event === 'final' || parsed.event === 'error' || parsed.event === 'done')) {
                endStop();
                return null;
            }
            split = rest.indexOf('\n\n');
        }
        return next(rest);
    }

    /**
     * Parse one server-sent frame into its event name and decoded payload.
     *
     * @param {string} frame Raw frame without the trailing blank line.
     * @return {object|null} {event, data}, or null when undecodable.
     */
    parseFrame(frame) {
        let event = '';
        const data = [];
        frame.split('\n').forEach((line) => {
            if (line.indexOf('event:') === 0) {
                event = line.slice(6).trim();
            } else if (line.indexOf('data:') === 0) {
                data.push(line.slice(5).replace(/^ /, ''));
            }
        });
        if (!event || !data.length) {
            return null;
        }
        try {
            return {event: event, data: JSON.parse(data.join('\n'))};
        } catch (e) {
            // The terminating frame carries [DONE], which is not JSON.
            return {event: event, data: {}};
        }
    }

    /**
     * Show the answer built so far in the live bubble.
     *
     * Plain text on purpose: the streamed fragments are raw Markdown and are
     * not sanitised yet. The final frame delivers the purified HTML.
     *
     * @param {Element|null} node The live bubble, if it is open.
     * @param {string} text The text accumulated so far.
     * @return {Element|null} The live bubble.
     */
    renderLive(node, text) {
        if (!node) {
            return null;
        }
        const target = node.querySelector('.' + this.prefix + '-markdown') || node;

        // Formatted while it arrives, not only once it is complete: reading a
        // paragraph of raw `**` and `-` is the price of waiting otherwise. Only
        // the shape is applied here and only from a fixed subset — the model's
        // text always enters as text nodes, never as markup, because that is
        // what the server's renderer is for. The final frame replaces this
        // whole bubble with the sanitised version anyway.
        this.liveTarget = target;
        this.liveTargetText = text;
        if (this.liveFrame) {
            return node;
        }
        // One repaint per frame rather than one per token: a fast backend
        // delivers dozens a second, and rebuilding the subtree for each of them
        // costs far more than it shows.
        this.liveFrame = window.requestAnimationFrame(() => {
            this.liveFrame = null;
            renderLiveMarkdown(this.liveTarget, this.liveTargetText);
            this.followLatest();
        });

        return node;
    }

    /**
     * Drop a repaint that has not run yet.
     *
     * Called before the streamed bubble is handed over: a frame scheduled for a
     * node that is about to be removed would either render into nothing or, if
     * it ran first, briefly show the streamed text on top of the finished
     * answer.
     *
     * @return {void}
     */
    cancelLive() {
        if (this.liveFrame) {
            window.cancelAnimationFrame(this.liveFrame);
            this.liveFrame = null;
        }
        this.liveTarget = null;
        this.liveTargetText = '';
    }

    /**
     * Show the answer received so far, opening the bubble on first use.
     *
     * @param {string} text The text accumulated so far.
     * @return {void}
     */
    growLiveBubble(text) {
        this.liveText = text;
        if (this.liveBubble) {
            this.renderLive(this.liveBubble, this.liveText);
            return;
        }
        if (this.liveOpening) {
            return;
        }
        this.liveOpening = this.openLiveBubble().then((node) => {
            this.liveBubble = node;
            this.renderLive(node, this.liveText);
            return node;
        });
    }

    /**
     * Open an empty assistant bubble to stream into.
     *
     * The ordinary message template is used, so the answer grows inside the
     * same bubble it will finally live in — rather than appearing as loose
     * text that only becomes a bubble once the answer is complete.
     *
     * @return {Promise} Resolves with the bubble node, or null when it failed.
     */
    openLiveBubble() {
        // The growing answer is not announced. A live region around text that
        // changes dozens of times a second makes a screen reader either read
        // fragments without end or fall silent; neither is an answer. The
        // transcript is muted until the finished answer replaces this bubble,
        // and that one is announced once, as an addition to the log.
        this.muteLog();
        return this.appendMessage({
            isassistant: true,
            html: '',
            sendername: this.config.persona || '',
            // Named like on every finished answer: the live bubble carries
            // the same copy button, and an unnamed button is an axe failure
            // for as long as the answer streams.
            copylabel: strings.copy,
            islive: true
        }).then((node) => {
            if (node) {
                node.classList.add(this.prefix + '-msg--live');
                node.setAttribute('aria-busy', 'true');
            }
            return node;
        });
    }

    /**
     * Perform the buffered send and render the complete response.
     *
     * @param {string} message The user message.
     * @param {object} [extra] Additional arguments for the turn.
     * @param {number} [generation] resetGeneration when the turn was sent.
     * @return {void}
     */
    dispatchBuffered(message, extra, generation) {
        this.setBusy(true);
        this.showTyping();
        this.setStatus(strings.thinking);

        const args = Object.assign(this.turnArgs(message), extra || {});
        const sentKey = args.turnkey ? String(args.turnkey) : '';
        // A buffered call cannot be cut: stopping drops its answer here, and
        // the server, told through abort_turn, stores it marked (feat10).
        let stopped = false;
        this.stopHandler = () => {
            stopped = true;
            this.hideTyping();
            this.setBusy(false);
            this.setStatus('');
            this.appendAssistant('', [], false, null, '', false, 0, true);
            this.afterStop(sentKey);
        };

        Ajax.call([{
            methodname: this.methods().send,
            args: args
        }])[0].then((response) => {
            if (stopped) {
                // The answer is not shown, but the conversation it was stored
                // in is the one the next turn continues.
                this.rememberThread(response.threadid, generation);
                return null;
            }
            this.hideTyping();
            this.setBusy(false);
            this.setStatus('');
            this.rememberThread(response.threadid, generation);
            return this.appendAssistant(
                response.answerhtml,
                response.sources || [],
                response.iserror,
                response.confirmation || null,
                response.origin || '',
                response.aigenerated,
                response.messageid,
                response.aborted
            );
        }).catch((error) => {
            if (stopped) {
                return null;
            }
            this.hideTyping();
            this.setBusy(false);
            this.setStatus('');
            this.showError((error && error.message) ? error.message : strings.failed);
            this.appendFailure(error);
            return null;
        });
    }

    /**
     * Start the next turn in a fresh conversation.
     *
     * Only the wish is recorded here; the conversation itself is opened by the
     * turn that follows, so pressing this and then closing the panel leaves no
     * empty thread behind. A placement calls this from whatever control it
     * offers for it.
     *
     * The wish is kept in the session pointer as well (#183). Removing the
     * pointer said "no conversation known", and the next page load answered
     * that with the most recent conversation - the very one this left. And
     * the generation is raised, so that a reply still on its way for the old
     * conversation cannot make it the active one again.
     *
     * @return {void}
     */
    startNewThread() {
        this.resetGeneration = (this.resetGeneration || 0) + 1;
        this.threadId = 0;
        this.saveThreadPointer(NEW_THREAD);
        this.historyLoaded = false;
        this.pendingNewThread = true;
    }

    /**
     * Remember which conversation the server recorded the turn in.
     *
     * The wish for a new conversation is dropped here rather than where the
     * turn is assembled: one turn can reach the server twice - a retry, or the
     * streamed attempt falling back to the buffered call - and a wish consumed
     * by the first attempt would let the second one land in the old
     * conversation after all.
     *
     * A reply to a turn sent before the last "new conversation" names the
     * old conversation; adopting it would undo the reset (#183). Its answer is
     * still shown, since it is what was asked, but the next turn opens the
     * new conversation.
     *
     * @param {number} threadid The conversation id.
     * @param {number} [generation] resetGeneration when the turn was sent.
     * @return {void}
     */
    rememberThread(threadid, generation) {
        const id = parseInt(threadid || 0, 10);
        if (id <= 0) {
            return;
        }
        if (generation !== undefined && generation !== this.resetGeneration) {
            return;
        }
        this.pendingNewThread = false;
        if (id !== this.threadId) {
            this.threadId = id;
            this.saveThreadPointer(id);
            this.historyLoaded = false;
        }
    }

    /**
     * @return {string} The sessionStorage key for the active conversation.
     */
    threadKey() {
        return 'elediaai_chatengine_' + this.component + '_' + this.instanceid;
    }

    /**
     * Remember the active conversation across page loads.
     *
     * @param {number|string} threadid The conversation id, NEW_THREAD for a
     *     new conversation not yet opened, or 0 to forget it.
     * @return {void}
     */
    saveThreadPointer(threadid) {
        try {
            if (threadid) {
                window.sessionStorage.setItem(this.threadKey(), String(threadid));
            } else {
                window.sessionStorage.removeItem(this.threadKey());
            }
        } catch (e) {
            // Storage unavailable (private mode): the pointer holds for this page only.
        }
    }

    /**
     * Restore the conversation this placement was last used with.
     *
     * @return {void}
     */
    restoreThread() {
        let raw = '';
        try {
            raw = window.sessionStorage.getItem(this.threadKey()) || '';
        } catch (e) {
            raw = '';
        }
        if (raw === NEW_THREAD) {
            // "New conversation" was asked for and no turn has opened it yet.
            // Loading the current conversation here would show the old one and
            // send the next turn into it.
            this.pendingNewThread = true;
            this.raiseLiveRegion();
            return;
        }
        const stored = parseInt(raw || '0', 10) || 0;
        if (!stored && !this.config.autoloadhistory) {
            this.raiseLiveRegion();
            return;
        }
        this.threadId = stored || 0;
        this.loadHistory();
    }

    /**
     * Load the stored turns and render them.
     *
     * @param {boolean} [retried] Set on the second attempt, after a stale pointer.
     * @return {void}
     */
    loadHistory(retried) {
        const asked = this.threadId || 0;
        const generation = this.resetGeneration;
        Ajax.call([{
            methodname: this.methods().history,
            args: {component: this.component, instanceid: this.instanceid, threadid: asked}
        }])[0].then((response) => {
            if (generation !== this.resetGeneration) {
                // "New conversation" was pressed while this was on its way.
                // Neither the old turns nor the old thread id belong in the
                // panel any more (#183).
                return null;
            }
            this.historyLoaded = true;
            this.threadId = parseInt(response.threadid || 0, 10);
            if (!this.threadId) {
                this.saveThreadPointer(0);
                // The pointer in session storage outlives the conversation it
                // points at - a cleared chat, a restored site, another browser
                // tab. Asking for a thread that is gone answers "nothing", and
                // showing that as an empty chat hides a conversation that is
                // still there. Ask once more for whatever is current.
                if (asked && !retried) {
                    return this.loadHistory(true);
                }
                return null;
            }
            this.restoring = true;
            const rendered = (response.messages || []).reduce(
                // A restored assistant turn goes through the same builder as a
                // fresh one, so the citations and the origin badge are decided
                // in exactly one place. Rendering history through a second,
                // simpler path is what silently dropped both.
                // A reset in the middle of the replay stops it there (#183).
                (chain, item) => chain.then(() => {
                    if (generation !== this.resetGeneration) {
                        return null;
                    }
                    return item.role === 'assistant'
                        ? this.appendAssistant(
                            item.html, item.sources || [], false, null, item.origin || '', item.aigenerated, item.messageid,
                            item.aborted
                        )
                        : this.appendMessage({
                            isuser: true,
                            sendername: strings.you,
                            html: item.html,
                            copylabel: strings.copy,
                            retrylabel: strings.retry
                        });
                }),
                Promise.resolve()
            );
            return rendered.then(() => {
                this.restoring = false;
                if (generation !== this.resetGeneration) {
                    return null;
                }
                this.setStatus(strings.resumed);
                // Der wiederhergestellte Verlauf wird in einem Zug aufgebaut.
                // Jede Blase meldet sich zwar einzeln, aber erst hier steht
                // sicher alles im Dokument -- eine Meldung ueber das gesamte
                // Protokoll faengt auf, was dabei zu frueh kam.
                this.notifyContentUpdated(this.log);
                return null;
            });
        }).then(() => {
            this.raiseLiveRegion();
            return null;
        }).catch((error) => {
            this.restoring = false;
            // The transcript still has to start announcing, or the panel would
            // stay silent for a screen reader after a failed restore.
            this.raiseLiveRegion();
            Notification.exception(error);
        });
    }

    /**
     * Start announcing new turns, now that any restored ones are in place.
     *
     * The transcript starts as aria-live="off" so reopening a conversation
     * does not read every past turn out one by one; it becomes polite only
     * once the restored turns have been rendered.
     *
     * @return {void}
     */
    raiseLiveRegion() {
        this.liveRaised = true;
        if (this.log && !this.logMuted) {
            this.log.setAttribute('aria-live', 'polite');
        }
    }

    /**
     * Silence the transcript while an answer is being streamed into it.
     *
     * @return {void}
     */
    muteLog() {
        this.logMuted = true;
        if (this.log) {
            this.log.setAttribute('aria-live', 'off');
            this.log.setAttribute('aria-busy', 'true');
        }
    }

    /**
     * Let the transcript announce again once streaming has ended.
     *
     * Only back to polite if it was polite before: a transcript still waiting
     * for its restored turns stays quiet until raiseLiveRegion() says so.
     *
     * @return {void}
     */
    unmuteLog() {
        if (!this.logMuted) {
            return;
        }
        this.logMuted = false;
        if (this.log) {
            this.log.removeAttribute('aria-busy');
            if (this.liveRaised) {
                this.log.setAttribute('aria-live', 'polite');
            }
        }
    }

    /**
     * Append a user bubble.
     *
     * @param {string} text The message text.
     * @return {Promise}
     */
    appendUser(text) {
        return this.appendMessage({isuser: true, text: text, sendername: strings.you});
    }

    /**
     * The template context of a confirmation's course outline.
     *
     * Short outlines are shown open; a long one starts folded, so the buttons
     * stay within reach and the card is still one glance (#79).
     *
     * @param {object|null} outline The normalised outline, or null.
     * @return {object|null}
     */
    outlineContext(outline) {
        const sections = (outline && Array.isArray(outline.sections)) ? outline.sections : [];
        if (!sections.length) {
            return null;
        }
        return {
            title: outline.title || '',
            hastitle: !!(outline.title || ''),
            count: sections.length,
            open: sections.length <= OUTLINE_OPEN_MAX,
            sections: sections.map((s, i) => ({
                num: i + 1,
                title: s.title || '',
                summary: s.summary || '',
                hassummary: !!(s.summary || '')
            }))
        };
    }

    /**
     * Append an assistant bubble.
     *
     * @param {string} html Server-sanitised HTML answer.
     * @param {Array} sources Citations.
     * @param {boolean} iserror Whether the backend reported a tool-level error.
     * @param {object|null} confirmation Optional confirmation card payload.
     * @param {string} origin Answer origin: grounded or general.
     * @param {boolean} aigenerated Whether a model wrote it (Art. 50 Abs. 2).
     * @param {number} [messageid] Stable id of the stored answer (feat10), the
     *     same for a fresh, a streamed and a restored answer; 0 or absent when
     *     none was stored. Set as data-messageid on the bubble.
     * @param {boolean} [aborted] Whether the person stopped this answer while it
     *     was produced (feat10); the bubble is then marked as stopped.
     * @return {Promise}
     */
    appendAssistant(html, sources, iserror, confirmation, origin, aigenerated, messageid, aborted) {
        const mappedSources = (sources || []).map((s, i) => ({
            num: i + 1,
            title: s.title,
            url: s.url,
            hasurl: !!s.url,
            snippet: s.snippet
        }));
        const confirm = confirmation && confirmation.required ? {
            yeslabel: confirmation.yeslabel || '',
            nolabel: confirmation.nolabel || '',
            yesmessage: confirmation.yesmessage || '',
            nomessage: confirmation.nomessage || '',
            summary: confirmation.summary || '',
            hassummary: !!(confirmation.summary || ''),
            destructive: !!confirmation.destructive,
            tooltitle: confirmation.tooltitle || '',
            hastooltitle: !!(confirmation.tooltitle || ''),
            outline: this.outlineContext(confirmation.outline)
        } : null;
        // Three origins, not two: an answer read out of Moodle through the
        // connector's tools is neither grounded in course material nor the
        // model talking to itself, and it carries its own badge.
        const ismcp = origin === 'mcp';
        const grounded = origin === 'grounded' || (!origin && mappedSources.length > 0);
        const visibleSources = grounded ? mappedSources : [];
        // A turn whose origin was never recorded — stored before the engine
        // kept it — gets no badge at all. The ungrounded badge is a claim, and
        // an old answer built from Moodle's own data would be labelled as the
        // model's own knowledge. Saying nothing is the only honest option;
        // citations still identify a grounded turn on their own.
        const originknown = !!origin || mappedSources.length > 0;

        const context = {
            isassistant: true,
            sendername: this.config.persona || '',
            html: html,
            failed: !!iserror,
            hasconfirmation: !!confirm,
            confirmation: confirm,
            aigenerated: !!aigenerated,
            messageid: parseInt(messageid || 0, 10) || 0,
            aborted: !!aborted,
            sources: visibleSources,
            hassources: visibleSources.length > 0,
            showmcpbadge: !iserror && ismcp,
            showgrounding: !iserror && !ismcp && originknown && this.config.showgrounding !== false,
            grounded: grounded,
            copylabel: strings.copy,
            retrylabel: strings.retry
        };
        // What a placement may know about the answer, the same for a fresh,
        // a streamed and a restored one (feat10, task06).
        const turn = {
            messageid: context.messageid,
            origin: origin || '',
            sources: (sources || []).slice(),
            aigenerated: !!aigenerated,
            aborted: !!aborted,
            iserror: !!iserror,
            fromhistory: !!this.restoring
        };
        const rendered = this.assistantContext(context, turn) || context;
        TURNS.set(rendered, turn);
        return this.appendMessage(rendered, turn);
    }

    /**
     * Erweiterungspunkt, stabil (feat10): the template a bubble is rendered with.
     *
     * Called for every bubble - questions, answers, the bubble an answer
     * streams into. A placement returns a template of its own that extends
     * `local_elediaai_chatengine/message` and fills its blocks
     * (`answersources`, `answeractions`, `answerfooter`); `context.isassistant`
     * tells answers from questions.
     *
     * @param {object} context The template context (read only here).
     * @return {string} The template name; the engine's own by default.
     */
    /* eslint-disable-next-line no-unused-vars */
    messageTemplate(context) {
        return 'local_elediaai_chatengine/message';
    }

    /**
     * Erweiterungspunkt, stabil (feat10): the template context of an answer.
     *
     * Called once per answer before it is rendered - fresh, streamed (the
     * finished answer) and restored alike. A placement adds the values its
     * template blocks need, or changes the engine's, and returns the context.
     *
     * @param {object} context The context the engine built.
     * @param {object} turn {messageid, origin, sources, aigenerated, aborted, iserror, fromhistory}.
     * @return {object} The context to render; the given one by default.
     */
    /* eslint-disable-next-line no-unused-vars */
    assistantContext(context, turn) {
        return context;
    }

    /**
     * Erweiterungspunkt, stabil (feat10): an answer's bubble is in the transcript.
     *
     * Called after the bubble was inserted and the filters were told, for the
     * same answers as assistantContext(). A placement binds what its blocks
     * rendered here.
     *
     * @param {HTMLElement} node The bubble (`[data-region="message"]`).
     * @param {object} turn As for assistantContext().
     * @return {void}
     */
    /* eslint-disable-next-line no-unused-vars */
    assistantRendered(node, turn) {
        // Nothing by default.
    }

    /**
     * Erweiterungspunkt, stabil (feat10): another answer became the newest one.
     *
     * Called after assistantRendered() for every answer added at the end of
     * the transcript, and with `node` null when the transcript was emptied. A
     * placement that offers actions on the newest answer only moves them here.
     *
     * @param {HTMLElement|null} node The newest answer's bubble, or null.
     * @param {HTMLElement|null} previous The one before, or null.
     * @return {void}
     */
    /* eslint-disable-next-line no-unused-vars */
    latestAssistantChanged(node, previous) {
        // Nothing by default.
    }

    /**
     * Append a failed-answer bubble with a retry control.
     *
     * @param {object} error The error.
     * @return {Promise}
     */
    appendFailure(error) {
        const message = (error && error.message) ? error.message : strings.failed;
        const errorcode = (error && error.errorcode) ? String(error.errorcode) : '';
        return this.appendMessage({
            isassistant: true,
            sendername: this.config.persona || '',
            failuretext: message,
            failed: true,
            // A retry button for a failure no retry can cure only sends the
            // learner round in circles (#39, #37).
            noretry: NO_RETRY.includes(errorcode),
            copylabel: strings.copy,
            retrylabel: strings.retry
        });
    }

    /**
     * Tell Moodle that content appeared, so the filters can act on it.
     *
     * Der MathJax-Loader haengt an diesem Ereignis und sucht in den gemeldeten
     * Knoten nach `.filter_mathjaxloader_equation`. Der Renderer setzt diese
     * Huelle um jede Formel, also findet der Loader hier etwas und setzt es.
     *
     * Der Weg ueber das Ereignis ist Moodles eigener: Wir sprechen MathJax
     * nicht selbst an, sondern melden nur, dass sich etwas geaendert hat. Ist
     * der Filter nicht aktiv, hoert schlicht niemand zu.
     *
     * @param {Element} node The bubble just added to the log.
     * @return {void}
     */
    notifyContentUpdated(node) {
        if (!node) {
            return;
        }
        notifyFilterContentUpdated([node]);

        // Und den MathJax-Loader direkt bitten. Das Ereignis allein genuegt
        // nicht: Im Browser nachgemessen blieben sieben Formeln ungesetzt,
        // bis typeset() aufgerufen wurde. Der Aufruf ist idempotent -- was
        // bereits gesetzt ist, bleibt es.
        //
        // Nur wenn window.MathJax gesetzt ist: configure() des Filters legt
        // es an. Fehlt es, ist der Filter auf dieser Website nicht aktiv, und
        // MathJax soll dann auch nicht nachgeladen werden.
        if (window.MathJax) {
            try {
                typesetMaths();
            } catch (e) {
                // Eine nicht gesetzte Formel darf den Chat nicht anhalten.
                return;
            }
        }
    }

    /**
     * Render and append a bubble.
     *
     * @param {object} context Template context.
     * @param {object} [turn] The answer this bubble shows, from appendAssistant()
     *     (feat10); with it the answer hooks are called.
     * @return {Promise}
     */
    appendMessage(context, turn) {
        turn = turn || TURNS.get(context) || null;
        context.prefix = this.prefix;
        // Art. 50 Abs. 2 (#52): a model's turn says so in the DOM, live or
        // restored. Only what the server flagged; an error, a simulated answer
        // and the typing dots are no model output.
        context.aigenerated = !!context.aigenerated && !context.failed;
        context.aisystem = this.config.aisystem || '';
        if (context.avatarurl === undefined) {
            context.avatarurl = this.config.avatarurl || '';
        }
        return Templates.render(this.messageTemplate(context), context).then((html) => {
            const fragment = document.createElement('div');
            fragment.innerHTML = html.trim();
            // Select the wrapper explicitly rather than taking the first child,
            // so a render stays correct even if stray nodes precede it.
            const node = fragment.querySelector('[data-region="message"]') || fragment.firstElementChild;
            if (!node) {
                return null;
            }
            this.prepareAssistantLinks(node);
            // Never behind the typing indicator. A bubble is rendered through
            // Templates, so it arrives a tick later than the caller that asked
            // for it - and `send()` shows the dots in the same breath. Appended
            // blindly, the learner's own question landed *below* the dots that
            // are supposed to answer it. The indicator stays last in the log
            // instead, whichever render finishes when; with no indicator
            // showing, insertBefore(node, null) appends exactly as before.
            const typing = (this.typingEl && this.typingEl.parentNode === this.log) ? this.typingEl : null;
            this.log.insertBefore(node, typing);
            // Erst jetzt melden, nicht vorher: Der MathJax-Loader sucht im
            // Dokument. Ein Knoten, der noch im losgeloesten Fragment haengt,
            // wird nicht gesetzt -- beim Neuladen fiel deshalb der ganze
            // wiederhergestellte Verlauf durch.
            this.notifyContentUpdated(node);
            this.followLatest();
            if (turn) {
                this.assistantRendered(node, turn);
                const previous = this.latestAssistant || null;
                this.latestAssistant = node;
                this.latestAssistantChanged(node, previous);
            }
            return node;
        }).catch(Notification.exception);
    }

    /**
     * Prepare links inside assistant messages.
     *
     * A Moodle page navigation destroys a floating chat panel. Links that
     * clearly point at a different course therefore open in a new tab; links
     * within the current course keep Moodle's normal same-tab behaviour.
     *
     * @param {HTMLElement} node Rendered message wrapper.
     * @return {void}
     */
    prepareAssistantLinks(node) {
        node.querySelectorAll('.' + this.prefix + '-markdown a[href]').forEach((link) => {
            const targetcourseid = this.courseIdFromLink(link);
            if (targetcourseid === null || targetcourseid === (this.config.courseid || 0)) {
                link.removeAttribute('target');
                link.removeAttribute('rel');
                return;
            }
            link.setAttribute('target', '_blank');
            link.setAttribute('rel', 'noopener noreferrer');
        });
    }

    /**
     * Extract a course id from a Moodle URL when it states one.
     *
     * @param {HTMLAnchorElement} link Link to inspect.
     * @return {number|null} Course id, or null when the URL does not say.
     */
    courseIdFromLink(link) {
        const raw = link.getAttribute('href') || '';
        if (raw === '' || raw.charAt(0) === '#') {
            return null;
        }
        let url = null;
        try {
            url = new URL(raw, window.location.href);
        } catch (e) {
            return null;
        }
        const pathname = url.pathname || '';
        if (pathname.indexOf('/course/view.php') !== -1) {
            const id = parseInt(url.searchParams.get('id') || '0', 10);
            return id > 0 ? id : null;
        }
        const courseid = parseInt(url.searchParams.get('courseid') || '0', 10);
        return courseid > 0 ? courseid : null;
    }

    /**
     * Resolve a pending write action with an explicit decision.
     *
     * The decision travels as a flag rather than as matched yes/no text, and
     * the card's buttons are disabled to prevent a double submit.
     *
     * @param {HTMLElement} el The clicked card button.
     * @param {string} decision 'confirm' or 'decline'.
     * @return {void}
     */
    resolveConfirmation(el, decision) {
        if (!this.canSend()) {
            return;
        }
        const card = el.closest('[data-region="confirmation-actions"]');
        if (card) {
            card.querySelectorAll('button').forEach((button) => {
                button.disabled = true;
            });
        }
        const label = el.getAttribute('data-message') || el.textContent.trim();
        this.holding = false;
        this.appendMessage({isuser: true, text: label, sendername: strings.you});
        this.dispatch(label, {pendingdecision: decision});
    }

    /**
     * Resend the last message after a failure.
     *
     * @param {HTMLElement} el The retry button.
     * @return {void}
     */
    retry(el) {
        if (!this.canSend() || !this.lastUserMessage) {
            return;
        }
        const bubble = el.closest('[data-region="message"]');
        if (bubble) {
            bubble.remove();
        }
        this.clearError();
        this.dispatch(this.lastUserMessage);
    }

    /**
     * Show the typing indicator.
     *
     * @return {void}
     */
    showTyping() {
        if (this.typingEl) {
            return;
        }
        this.typingEl = document.createElement('div');
        this.typingEl.className = this.prefix + '-message ' + this.prefix + '-assistant ' + this.prefix + '-typing';
        this.typingEl.setAttribute('aria-hidden', 'true');
        const bubble = document.createElement('div');
        bubble.className = this.prefix + '-bubble';
        for (let i = 0; i < 3; i++) {
            const dot = document.createElement('span');
            dot.className = this.prefix + '-dot';
            bubble.appendChild(dot);
        }
        this.typingEl.appendChild(bubble);
        this.log.appendChild(this.typingEl);
        this.followLatest();
    }

    /**
     * Remove the typing indicator.
     *
     * @return {void}
     */
    hideTyping() {
        if (this.typingEl) {
            this.typingEl.remove();
            this.typingEl = null;
        }
    }

    /**
     * Copy the answer of a bubble to the clipboard, with its AI marking.
     *
     * Only the bare text used to be copied, so the marking and the link to the
     * provenance record were lost the moment an answer was pasted elsewhere.
     * The plain text now ends with the notice and the verification link; the
     * HTML flavour keeps the machine-readable attributes as well.
     *
     * @param {HTMLElement} el The copy button.
     * @return {void}
     */
    copyAnswer(el) {
        const bubble = el.closest('[data-region="message"]');
        const md = bubble ? bubble.querySelector('.' + this.prefix + '-markdown') : null;
        if (!md || !navigator.clipboard) {
            return;
        }
        const marked = md.querySelector('[data-ai-record]');
        const notice = md.querySelector('.aitransparency-notice');
        let text = (marked || md).innerText.trim();
        if (notice) {
            const label = notice.querySelector('.aitransparency-notice__text');
            const link = notice.querySelector('a[href]');
            text += '\n\n' + (label ? label.innerText.trim() : notice.innerText.trim());
            if (link) {
                text += ' ' + link.href;
            }
        }
        if (!text) {
            return;
        }
        let write;
        if (window.ClipboardItem && navigator.clipboard.write) {
            write = navigator.clipboard.write([new window.ClipboardItem({
                'text/plain': new Blob([text], {type: 'text/plain'}),
                'text/html': new Blob([md.innerHTML], {type: 'text/html'})
            })]).catch(() => navigator.clipboard.writeText(text));
        } else {
            write = navigator.clipboard.writeText(text);
        }
        write.then(() => {
            this.setStatus(strings.copied);
            return null;
        }).catch(() => {
            // Clipboard refused (permission or insecure context): silently skip,
            // the answer is still selectable by hand.
        });
    }

    /**
     * Ask before dropping the conversation.
     *
     * Deleting a conversation cannot be undone. The activity this engine was
     * extracted from guaranteed a confirmation and the extraction lost it; a
     * destructive action one click away is not a detail to drop in a refactor.
     *
     * @param {HTMLElement} [trigger] The button that asked, to give focus back to.
     * @return {void}
     */
    clearConversation(trigger) {
        ModalSaveCancel.create({
            title: strings.clearlabel,
            body: strings.clearconfirm,
            show: true,
            removeOnClose: true
        }).then((modal) => {
            modal.setSaveButtonText(strings.clearlabel);
            modal.getRoot().on(ModalEvents.save, () => this.doClearConversation());
            // Whether they confirmed or not, the keyboard goes back where it
            // was rather than to the top of the page.
            modal.getRoot().on(ModalEvents.hidden, () => {
                if (trigger && typeof trigger.focus === 'function') {
                    trigger.focus();
                }
            });
            return modal;
        }).catch(Notification.exception);
    }

    /**
     * Drop the conversation, the confirmation having been given.
     *
     * The panel empties the conversation it is in and names none: with a
     * thread id the engine deletes that thread outright (ai_suite#256), which
     * is what a history list asks for, not this button. A surface may keep
     * rows of its own that point at the thread - the scenario activity does -
     * and the next turn is meant to carry on in it.
     *
     * @return {void}
     */
    doClearConversation() {
        Ajax.call([{
            methodname: this.methods().clear,
            args: {component: this.component, instanceid: this.instanceid, threadid: 0}
        }])[0].then(() => {
            this.resetLog();
            this.threadId = 0;
            this.saveThreadPointer(0);
            this.historyLoaded = false;
            this.clearError();
            this.setStatus(strings.cleared);
            if (this.input) {
                this.input.focus();
            }
            return null;
        }).catch(() => {
            // What is on screen still matches what is stored, so it stays put.
            // Emptying the log over a conversation that is still there would be
            // a lie about what just happened.
            this.showError(strings.clearfailed);
        });
    }

    /**
     * Remove every rendered message from the log.
     *
     * @return {void}
     */
    resetLog() {
        this.log.querySelectorAll('[data-region="message"]').forEach((m) => {
            if (!m.classList.contains(this.prefix + '-welcome')) {
                m.remove();
            }
        });
        if (this.latestAssistant) {
            const previous = this.latestAssistant;
            this.latestAssistant = null;
            this.latestAssistantChanged(null, previous);
        }
    }

    /**
     * Announce a failure in the assertive error region.
     *
     * Separate from the polite status region on purpose: a failed answer is
     * not a status change, and waiting for a pause to announce it would let a
     * user keep typing into a chat that is not working.
     *
     * @param {string} text The message.
     * @return {void}
     */
    showError(text) {
        if (!this.error) {
            this.setStatus(text);
            return;
        }
        // Emptied, not hidden: the hidden attribute takes the region out of the
        // accessibility tree, and the next error would then be written into
        // somewhere a screen reader is not listening. An :empty rule collapses
        // the box instead.
        this.error.textContent = text || '';
    }

    /**
     * Clear the error region.
     *
     * @return {void}
     */
    clearError() {
        this.showError('');
    }

    /**
     * Update the polite status region.
     *
     * @param {string} text Status text.
     * @return {void}
     */
    setStatus(text) {
        if (this.status) {
            this.status.textContent = text || '';
        }
    }

    /**
     * Bring new text into view - unless the reader scrolled away from it (feat10).
     *
     * A reader who scrolled up to read an earlier turn keeps their place while
     * an answer arrives; the "New answer" button offers the way down instead.
     * A reader at the bottom is followed as before. The announcement of the
     * finished answer does not depend on any of this: the transcript's live
     * region says it once, wherever the reader is. A placement that switched
     * `scrollhold` off is always followed.
     *
     * @return {void}
     */
    followLatest() {
        if (this.isFeatureDisabled('scrollhold')) {
            this.scrollToBottom();
            return;
        }
        if (this.holding) {
            this.showJump();
            return;
        }
        if (this.scrollsWithPage() && !this.config.pagescroll) {
            // A transcript that grows with the page was never followed by
            // moving the page. It is followed now for the turns of this
            // visit - not while a conversation is restored, which keeps the
            // page where it opened - and only when the newest text would
            // leave the view.
            if (!this.restoring) {
                this.revealLatest(true);
            }
            return;
        }
        this.scrollToBottom();
    }

    /**
     * Whether the transcript is scrolled by the page rather than by itself.
     *
     * @return {boolean}
     */
    scrollsWithPage() {
        return !!this.log && this.log.scrollHeight <= this.log.clientHeight + 1;
    }

    /**
     * The newest entry of the transcript.
     *
     * @return {Element|null}
     */
    latestEntry() {
        return this.log ? this.log.lastElementChild : null;
    }

    /**
     * Bring the newest entry into view by scrolling the page.
     *
     * @param {boolean} [onlyIfBelow] Leave the page alone while the entry ends inside the view.
     * @return {void}
     */
    revealLatest(onlyIfBelow) {
        const last = this.latestEntry();
        if (!last || !last.scrollIntoView) {
            return;
        }
        if (onlyIfBelow && last.getBoundingClientRect().bottom <= window.innerHeight) {
            return;
        }
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        last.scrollIntoView({block: 'end', behavior: reduce ? 'auto' : 'smooth'});
    }

    /**
     * Where the reader is: how far scrolled, and how far from the newest text.
     *
     * @return {{top: number, distance: number, page: boolean}} Pixels, and whether the page scrolls.
     */
    scrollPosition() {
        if (this.scrollsWithPage()) {
            const last = this.latestEntry() || this.log;
            return {
                top: window.pageYOffset || 0,
                distance: last.getBoundingClientRect().bottom - window.innerHeight,
                page: true,
            };
        }
        return {
            top: this.log.scrollTop,
            distance: this.log.scrollHeight - this.log.scrollTop - this.log.clientHeight,
            page: false,
        };
    }

    /**
     * One line of the transcript, the tolerance for "at the bottom".
     *
     * @return {number} Pixels.
     */
    lineHeight() {
        const style = window.getComputedStyle(this.log);
        const height = parseFloat(style.lineHeight);
        if (!isNaN(height)) {
            return height;
        }
        // "normal" has no pixel value; browsers use about 1.2 font sizes.
        return (parseFloat(style.fontSize) || 16) * 1.2;
    }

    /**
     * Follow the reader's scrolling.
     *
     * Holding starts only when the view moves up - the reader's doing, since
     * following new text only ever moves it down - and ends once the reader
     * is back within a line of the bottom. Content that shrinks (a streamed
     * bubble handed over to the finished one) moves the view up too, but it
     * ends at the bottom and so counts as being there.
     *
     * A transcript that outgrows a window of fixed height (the tutor's page)
     * switches from the page to its own scrollbar: its first own position
     * starts near the top and is not compared with the page's offset read
     * before - that was no move of the reader, only a new scroller.
     *
     * @return {void}
     */
    noteScroll() {
        if (!this.log) {
            return;
        }
        const position = this.scrollPosition();
        if (position.distance <= this.lineHeight()) {
            this.holding = false;
            this.hideJump();
        } else if (position.page === this.lastScrollPage && position.top < this.lastScrollTop - 1) {
            this.holding = true;
        }
        this.lastScrollTop = position.top;
        this.lastScrollPage = position.page;
    }

    /**
     * The "New answer" button, built for markup that brings none.
     *
     * @return {HTMLElement|null}
     */
    jumpButton() {
        const root = this.panel || this.root;
        let button = root ? root.querySelector('[data-action="jump-latest"]') : null;
        if (button || !this.log || !this.log.parentNode) {
            return button;
        }
        button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-sm ' + this.prefix + '-jumplatest';
        button.setAttribute('data-action', 'jump-latest');
        button.setAttribute('hidden', 'hidden');
        button.textContent = strings.jumplatest || '';
        this.log.parentNode.insertBefore(button, this.log.nextSibling);
        return button;
    }

    /**
     * Offer the way down to the newest text.
     *
     * @return {void}
     */
    showJump() {
        const button = this.jumpButton();
        if (!button) {
            return;
        }
        // Where the page scrolls, the button stays in the view rather than at
        // the end of the transcript, which is just what the reader left.
        button.classList.toggle(this.prefix + '-jumplatest--page', this.scrollsWithPage());
        button.removeAttribute('hidden');
    }

    /**
     * Withdraw the "New answer" button.
     *
     * A button that had the keyboard hands it to the transcript, which is
     * focusable, rather than to nothing; the newest message is not focused.
     *
     * @return {void}
     */
    hideJump() {
        const root = this.panel || this.root;
        const button = root ? root.querySelector('[data-action="jump-latest"]') : null;
        if (!button || button.hasAttribute('hidden')) {
            return;
        }
        const hadFocus = document.activeElement === button;
        button.setAttribute('hidden', 'hidden');
        if (hadFocus && this.log) {
            this.log.focus({preventScroll: true});
        }
    }

    /**
     * Go to the newest text and follow it again.
     *
     * @return {void}
     */
    jumpToLatest() {
        this.holding = false;
        this.hideJump();
        if (this.scrollsWithPage()) {
            this.revealLatest(false);
            return;
        }
        this.scrollToBottom();
    }

    /**
     * Scroll the log to the latest message.
     *
     * @return {void}
     */
    scrollToBottom() {
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const behavior = reduce ? 'auto' : 'smooth';
        // A page-scrolling layout has no inner scrollbar, so the newest entry
        // is brought into view through the page instead.
        if (this.config.pagescroll && this.log.scrollHeight <= this.log.clientHeight + 1) {
            const last = this.log.lastElementChild;
            if (last && last.scrollIntoView) {
                last.scrollIntoView({block: 'end', behavior: behavior});
            }
            return;
        }
        try {
            this.log.scrollTo({top: this.log.scrollHeight, behavior: behavior});
        } catch (e) {
            this.log.scrollTop = this.log.scrollHeight;
        }
    }
}

/**
 * Read the configuration island a placement rendered.
 *
 * The configuration travels in the DOM rather than through js_call_amd, whose
 * argument string Moodle truncates past 1024 characters — a limit a persona
 * plus a set of labels reaches easily.
 *
 * @param {HTMLElement} root The panel root.
 * @return {object} The configuration, or an empty object.
 */
export const readConfig = (root) => {
    const island = root.querySelector('[data-region="chatengine-config"]');
    if (!island) {
        return {};
    }
    try {
        return JSON.parse(island.textContent || '{}');
    } catch (e) {
        return {};
    }
};

/**
 * Load the shared strings, then build a panel.
 *
 * @param {string} uniqid The panel root element id.
 * @param {Function} [factory] Builds the controller; defaults to ChatPanel.
 * @return {void}
 */
export const init = (uniqid, factory) => {
    const root = document.getElementById(uniqid);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';

    const config = readConfig(root);
    config.uniqid = uniqid;

    // Nothing here may throw out of init(): Moodle marks the AMD call pending
    // and only clears it once this returns. An exception escaping would leave
    // the page permanently "not ready" - which is a puzzling way to report a
    // typo in a string key.
    try {
        const requests = STRING_DEFS.map(([, key]) => ({key: key, component: 'local_elediaai_chatengine'}));
        getStrings(requests).then((loaded) => {
            STRING_DEFS.forEach(([prop], index) => {
                strings[prop] = loaded[index];
            });
            const build = factory || ((element, cfg) => new ChatPanel(element, cfg));
            build(root, config);
            return null;
        }).catch(Notification.exception);
    } catch (error) {
        Notification.exception(error);
    }
};

export {strings};
