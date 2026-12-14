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
 * The compact suggestion zone under the newest answer (task73).
 *
 * Mixed into TutorChat.prototype through chat/answer, which decides what is
 * offered; this module decides how much of it is in view, so the answer stays
 * the hero:
 *
 * - The follow-up actions (words) stay on exactly one line. The ones that do
 *   not fit move, in their order, behind "More suggestions"; a word that is
 *   cut keeps every word after it behind the disclosure too, so the priority
 *   of the offers does not change. Narrow (below 576 px) the line becomes a
 *   band to swipe instead and nothing moves (styles.css §1).
 * - Of the follow-up questions (sentences) two stay in view, as slim rows
 *   with an arrow; the others lie behind the same disclosure.
 *
 * The disclosure follows the visible offers, and what it reveals follows the
 * button - in the document, on screen and in the tab order. Each answer has
 * its own; its state survives a change of the answer style.
 *
 * @module     block_elediaai_tutor/chat/suggestions
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Icons from 'block_elediaai_tutor/icons';

/** @var {number} Follow-up questions in view; the others are behind the disclosure (chat/answer has the same). */
const VISIBLE_QUESTIONS = 2;

/** @var {string} Below this width the line of words becomes a band to swipe (styles.css §1). */
const NARROW = '(max-width: 575.98px)';

/** @var {string} Class of the line of words while it is a band to swipe. */
const SWIPE_CLASS = 'elediaai-chat-followupactions--swipe';

/** @var {WeakMap<HTMLElement, object>} Per answer: {order, observer, width, media, onMedia}. */
const layouts = new WeakMap();

/**
 * The parts of the suggestion zone of one answer.
 *
 * @param {HTMLElement} node The answer.
 * @return {object}
 */
const partsOf = (node) => ({
    row: node.querySelector('[data-region="followup-actions"]'),
    questions: node.querySelector('[data-region="followups"]'),
    zone: node.querySelector('[data-region="followups-more"]'),
    toggle: node.querySelector('[data-action="followups-more"]'),
    panel: node.querySelector('[data-region="followups-more-panel"]'),
    words: node.querySelector('[data-region="followup-actions-more"]'),
    extra: node.querySelector('[data-region="followups-extra"]')
});

/**
 * Whether a container holds something that is shown.
 *
 * @param {HTMLElement|null} container The container.
 * @return {boolean}
 */
const holdsShown = (container) => !!container && Array.prototype.some.call(container.children, (el) => !el.hidden);

/**
 * One follow-up question: a slim row with an arrow.
 *
 * The text alone names the button (askFollowup() sends its textContent), the
 * arrow is decoration.
 *
 * @param {string} label The question.
 * @return {HTMLElement} The list item.
 */
const questionItem = (label) => {
    const item = document.createElement('li');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-sm elediaai-chat-followupbtn';
    button.setAttribute('data-action', 'followup-question');
    button.appendChild(Icons.create('arrow-right', 'elediaai-chat-followupicon'));
    const name = document.createElement('span');
    name.textContent = label;
    button.appendChild(name);
    item.appendChild(button);
    return item;
};

export default {
    /**
     * Put the follow-up questions of one answer in place: two in view, the rest behind the disclosure.
     *
     * @param {HTMLElement} node The answer.
     * @param {string[]} labels The questions, in their order; empty hides them.
     * @return {void}
     */
    fillQuestions(node, labels) {
        const parts = partsOf(node);
        if (!parts.questions) {
            return;
        }
        parts.questions.textContent = '';
        if (parts.extra) {
            parts.extra.textContent = '';
        }
        labels.forEach((label, i) => {
            const list = i < VISIBLE_QUESTIONS || !parts.extra ? parts.questions : parts.extra;
            list.appendChild(questionItem(label));
        });
        parts.questions.hidden = labels.length === 0;
        if (parts.extra) {
            parts.extra.hidden = parts.extra.children.length === 0;
        }
    },

    /**
     * Fit the suggestion zone of one answer, or put it away.
     *
     * Shown: the words go back into their line in their order, the ones that
     * do not fit move behind the disclosure, and a change of the width
     * (panel resized, window turned, sidebar docked) fits them again. Put
     * away: the words go back and nothing is watched any more.
     *
     * @param {HTMLElement} node The answer.
     * @param {boolean} show Whether the zone is shown.
     * @return {void}
     */
    fitSuggestions(node, show) {
        const parts = partsOf(node);
        if (!parts.zone) {
            return;
        }
        if (!parts.row) {
            // No answer actions here (task76): only questions can lie behind the disclosure.
            if (show) {
                this.updateMoreSuggestions(node);
            } else {
                parts.zone.hidden = true;
            }
            return;
        }
        let layout = layouts.get(node);
        if (!layout) {
            layout = {order: Array.prototype.slice.call(parts.row.children), observer: null, width: -1,
                media: window.matchMedia(NARROW), onMedia: null};
            layouts.set(node, layout);
        }
        if (!show) {
            if (layout.observer) {
                layout.observer.disconnect();
                layout.observer = null;
            }
            if (layout.onMedia) {
                layout.media.removeEventListener('change', layout.onMedia);
                layout.onMedia = null;
            }
            this.placeWords(node, layout, false);
            parts.zone.hidden = true;
            return;
        }
        this.placeWords(node, layout, true);
        if (!layout.observer && typeof window.ResizeObserver === 'function') {
            layout.observer = new window.ResizeObserver(() => {
                // Only a new width can change what fits; moving words does not.
                if (parts.row.clientWidth !== layout.width) {
                    this.placeWords(node, layout, true);
                }
            });
            layout.observer.observe(parts.row);
        }
        if (!layout.onMedia) {
            // Crossing the narrow width switches between the band and the disclosure.
            layout.onMedia = () => this.placeWords(node, layout, true);
            layout.media.addEventListener('change', layout.onMedia);
        }
        if (document.fonts && document.fonts.ready) {
            // The typeface can arrive after the first fit and widen the words.
            document.fonts.ready.then(() => this.placeWords(node, layout, true)).catch(() => null);
        }
    },

    /**
     * Put the words of one answer into their line, and the ones that do not fit behind the disclosure.
     *
     * @param {HTMLElement} node The answer.
     * @param {object} layout The answer's entry in layouts.
     * @param {boolean} fit Whether to move what does not fit (false: all back into the line).
     * @return {void}
     */
    placeWords(node, layout, fit) {
        const parts = partsOf(node);
        const active = document.activeElement;
        layout.order.forEach((el) => parts.row.appendChild(el));
        const narrow = fit && layout.media.matches;
        parts.row.classList.toggle(SWIPE_CLASS, narrow);
        layout.width = parts.row.clientWidth;
        if (fit && !narrow && !parts.row.hidden && parts.words && layout.width > 0) {
            const end = parts.row.getBoundingClientRect().right + 0.5;
            const rtl = window.getComputedStyle(parts.row).direction === 'rtl';
            const start = parts.row.getBoundingClientRect().left - 0.5;
            const cut = layout.order.findIndex((el) => {
                if (el.hidden) {
                    return false;
                }
                const box = el.getBoundingClientRect();
                return rtl ? box.left < start : box.right > end;
            });
            if (cut !== -1) {
                layout.order.slice(cut).forEach((el) => parts.words.appendChild(el));
            }
        }
        if (parts.words) {
            parts.words.hidden = !holdsShown(parts.words);
        }
        // A moved button loses the focus; it keeps it where it now stands.
        if (active && layout.order.indexOf(active) !== -1 && document.activeElement !== active) {
            active.focus({preventScroll: true});
        }
        this.updateMoreSuggestions(node);
    },

    /**
     * Show "More suggestions" only with something behind it; its state stays as the person left it.
     *
     * @param {HTMLElement} node The answer.
     * @return {void}
     */
    updateMoreSuggestions(node) {
        const parts = partsOf(node);
        if (!parts.zone || !parts.toggle || !parts.panel) {
            return;
        }
        const rowShown = parts.row && !parts.row.hidden;
        const extraShown = parts.questions && !parts.questions.hidden && parts.extra && !parts.extra.hidden;
        parts.zone.hidden = !((rowShown && parts.words && !parts.words.hidden) || extraShown);
        if (!parts.toggle.querySelector('.elediaai-chat-moreicon')) {
            parts.toggle.appendChild(Icons.create('chevron-down', 'elediaai-chat-moreicon'));
        }
        parts.panel.hidden = parts.toggle.getAttribute('aria-expanded') !== 'true';
    },

    /**
     * Open or close "More suggestions" of one answer; the focus stays on the button.
     *
     * @param {HTMLElement} button The disclosure button.
     * @return {void}
     */
    toggleMoreSuggestions(button) {
        const node = button.closest('[data-region="message"]');
        const open = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (node) {
            this.updateMoreSuggestions(node);
        }
    }
};
