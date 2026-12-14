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
 * "Explain this to me": hand text marked on the page to the tutor (task47, feat14.AC11, AC12).
 *
 * Wer auf einer Seite mit Tutor Text im Inhalt markiert, bekommt dicht unter
 * der Markierung eine kleine Schaltflaeche „Erklär mir das“. Sie steht im
 * Quelltext direkt hinter dem markierten Text, und das erste Tab nach der
 * Markierung fuehrt zu ihr – auch wenn der Browser die Tab-Reihe nicht an der
 * Markierung fortsetzt; danach geht es dort weiter. Esc blendet sie aus.
 * Ein Klick gibt „Erklär mir das: „<Text>““ ueber ask() an den Tutor – also
 * den Weg einer getippten Frage mit Datenschutzbestaetigung und Grenzen: fehlt
 * die Bestaetigung, steht die Frage im Feld und wird nicht gesendet. Zu langer
 * Text wird auf die Hoechstlaenge der Nachricht gekuerzt, die Person erfaehrt
 * es als Hinweis.
 *
 * Kein Angebot im Tutor selbst, in Eingabefeldern und bearbeitbaren Bereichen,
 * ausserhalb des Seiteninhalts und dort, wo der Server es abschaltet (Seiten
 * eines laufenden Tests, Flag `explain` der Konfiguration, exam_guard).
 *
 * @module     block_elediaai_tutor/explain
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {add as addToast} from 'core/toast';
import {ask} from 'block_elediaai_tutor/chat';
import {record as recordUsage} from 'block_elediaai_tutor/usage';

/** @var {string} Class of the floating action (styles.css §3). */
const BUTTON_CLASS = 'elediaai-tutor-explain';

/** @var {number} Shortest selection that is offered, in characters. */
const MIN_LENGTH = 3;

/** @var {number} Gap between the selection and the action, in pixels. */
const GAP = 6;

/** @var {string} Where nothing is offered: the tutor, fields and editable areas. */
const EXCLUDED = '[data-region="elediaai_tutor"], .elediaai-chat-panel, .elediaai-chat-launch, input, textarea, select, '
    + '[contenteditable]:not([contenteditable="false"]), .' + BUTTON_CLASS;

/** @var {string} The page content; outside it nothing is offered. */
const CONTENT = '#region-main, [role="main"]';

/** @var {string} Containers the action may sit inside, at their end. */
const INSIDE = 'li, td, th, dd, dt';

/** @var {string} Blocks the action sits behind. */
const BEHIND = 'p, h1, h2, h3, h4, h5, h6, blockquote, pre, figcaption';

/** @var {object|null} State of the one offer on this page. */
let state = null;

/**
 * The text of a plugin string, loaded at init.
 *
 * @param {string} key The string key.
 * @param {*} [value] The value for {$a}.
 * @return {string}
 */
const text = (key, value) => M.util.get_string(key, 'block_elediaai_tutor', value);

/**
 * The element a DOM position belongs to.
 *
 * @param {Node} node A node.
 * @return {Element|null}
 */
const elementOf = (node) => (node && node.nodeType === Node.ELEMENT_NODE ? node : (node ? node.parentElement : null));

/**
 * Whether a marked range may be handed to the tutor.
 *
 * @param {Range} range The range.
 * @return {boolean}
 */
const allowed = (range) => {
    const active = document.activeElement;
    if (active && active !== document.body && active.closest && active.closest(EXCLUDED) && !state.button.contains(active)) {
        return false;
    }
    const ends = [elementOf(range.startContainer), elementOf(range.endContainer), elementOf(range.commonAncestorContainer)];
    if (ends.some((el) => !el || el.closest(EXCLUDED) || !el.closest(CONTENT))) {
        return false;
    }
    // A selection across the page into a tutor in the content.
    return !Array.from(document.querySelectorAll('[data-region="elediaai_tutor"], .elediaai-chat-panel'))
        .some((tutor) => range.intersectsNode(tutor));
};

/**
 * Put the action in the source right behind the marked text.
 *
 * @param {Range} range The marked range.
 * @return {void}
 */
const place = (range) => {
    const end = elementOf(range.endContainer);
    const inside = end.closest(INSIDE);
    if (inside) {
        inside.appendChild(state.button);
        return;
    }
    const behind = end.closest(BEHIND) || end;
    behind.insertAdjacentElement('afterend', state.button);
};

/**
 * Float the action under the marked text, inside the window.
 *
 * @return {void}
 */
const position = () => {
    if (!state.range || state.button.hidden) {
        return;
    }
    const rects = state.range.getClientRects();
    const rect = rects.length ? rects[rects.length - 1] : state.range.getBoundingClientRect();
    const box = state.button.getBoundingClientRect();
    let top = rect.bottom + GAP;
    if (top + box.height > window.innerHeight - GAP) {
        top = Math.max(GAP, rect.top - box.height - GAP);
    }
    const left = Math.min(Math.max(GAP, rect.left), Math.max(GAP, window.innerWidth - box.width - GAP));
    state.button.style.top = Math.round(top) + 'px';
    state.button.style.left = Math.round(left) + 'px';
};

/**
 * Hide the action.
 *
 * @return {void}
 */
const hide = () => {
    if (!state.button.hidden) {
        state.button.hidden = true;
    }
    state.range = null;
};

/**
 * Offer the action for the current selection, or take it away.
 *
 * @return {void}
 */
const update = () => {
    if (document.activeElement === state.button) {
        return;
    }
    const selection = window.getSelection();
    if (!selection || selection.isCollapsed || !selection.rangeCount) {
        state.dismissed = '';
        hide();
        return;
    }
    const marked = selection.toString().replace(/\s+/g, ' ').trim();
    const range = selection.getRangeAt(0);
    if (marked.length < MIN_LENGTH || marked === state.dismissed || !allowed(range)) {
        hide();
        return;
    }
    state.text = marked;
    state.range = range.cloneRange();
    // The next Tab from where the focus is now goes to the offer.
    state.focus = document.activeElement;
    place(range);
    state.button.hidden = false;
    position();
};

/**
 * The question for the marked text, cut to the message limit.
 *
 * @param {string} marked The marked text.
 * @return {{question: string, cut: boolean}}
 */
const question = (marked) => {
    const max = parseInt(state.config.maxlength || 0, 10);
    const frame = text('explain_prompt', '').length;
    let body = marked;
    let cut = false;
    if (max > 0 && frame + body.length > max) {
        body = body.slice(0, Math.max(0, max - frame - 1)).trimEnd() + '…';
        cut = true;
    }
    return {question: text('explain_prompt', body), cut: cut};
};

/**
 * Hand the marked text to the tutor.
 *
 * @return {void}
 */
const explain = () => {
    if (!state.text) {
        return;
    }
    const {question: q, cut} = question(state.text);
    state.dismissed = state.text;
    hide();
    if (!ask(q)) {
        return;
    }
    recordUsage({
        contextid: state.config.contextid,
        courseid: state.config.courseid || 0,
        blockinstanceid: state.config.blockinstanceid || 0
    }, 'explain', cut ? 'cut' : '');
    if (cut) {
        addToast(text('explain_cut'), {type: 'info'});
    }
};

/**
 * Build the action once.
 *
 * @return {HTMLButtonElement}
 */
const build = () => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'btn btn-secondary ' + BUTTON_CLASS;
    button.setAttribute('data-action', 'explain');
    button.textContent = text('explain_action');
    button.hidden = true;
    // A click must not take the marked text away before it is read.
    button.addEventListener('mousedown', (e) => e.preventDefault());
    button.addEventListener('click', explain);
    button.addEventListener('blur', () => window.setTimeout(update, 0));
    return button;
};

/**
 * Start the offer for the tutor rendered at uniqid, once per page.
 *
 * Called by widget::render() only where the server allows it (flag `explain`).
 *
 * @param {string} uniqid The widget root element id.
 * @return {void}
 */
export const init = (uniqid) => {
    if (state) {
        return;
    }
    const root = document.getElementById(uniqid);
    const island = root ? root.querySelector('[data-region="chatengine-config"]') : null;
    if (!island) {
        return;
    }
    state = {config: JSON.parse(island.textContent || '{}'), button: null, range: null, text: '', dismissed: '', focus: null};
    getStrings([
        {key: 'explain_action', component: 'block_elediaai_tutor'},
        {key: 'explain_prompt', component: 'block_elediaai_tutor', param: ''},
        {key: 'explain_cut', component: 'block_elediaai_tutor'},
    ]).then(() => {
        state.button = build();
        let timer = 0;
        document.addEventListener('selectionchange', () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(update, 120);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Tab' && !e.shiftKey && !state.button.hidden && document.activeElement === state.focus) {
                e.preventDefault();
                state.focus = null;
                state.button.focus();
            } else if (e.key === 'Escape' && !state.button.hidden) {
                state.dismissed = state.text;
                const focused = document.activeElement === state.button;
                hide();
                if (focused) {
                    state.button.blur();
                }
            }
        });
        window.addEventListener('scroll', position, {passive: true, capture: true});
        window.addEventListener('resize', position);
        return null;
    }).catch(() => null);
};
