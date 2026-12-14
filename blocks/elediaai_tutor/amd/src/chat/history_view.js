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
 * The history as a view of its own: groups, search, rename (task41).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat, beside
 * chat/history, which loads, opens and deletes conversations. This module
 * decides what the view looks like: the window shows only the head and the
 * view while it is open, the conversations are grouped by the day they were
 * last used in the user's time zone, a search filters them by title and
 * preview, and a conversation can be renamed in place
 * (local_elediaai_chatengine_set_conversation_title).
 *
 * @module     block_elediaai_tutor/chat/history_view
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {strings} from 'block_elediaai_tutor/chat/strings';

/** @var {string[]} The groups of the view, in the order they are shown (feat13.AC12). */
export const GROUPS = ['today', 'yesterday', 'week', 'older'];

/** @var {number} One day in milliseconds. */
const DAY = 86400000;

/**
 * The calendar day of a moment in a time zone, as days since 1970-01-01.
 *
 * Intl gives the date as the zone sees it; read back as UTC midnight, two
 * days compare by subtraction, also across a change to or from summer time.
 * An unknown zone falls back to the browser's.
 *
 * @param {number} ms The moment in milliseconds.
 * @param {string} timezone IANA name of the user's time zone, '' for the browser's.
 * @return {number} The day number.
 */
export const dayNumber = (ms, timezone) => {
    let parts;
    try {
        parts = new Intl.DateTimeFormat('en-CA', {
            timeZone: timezone || undefined, year: 'numeric', month: '2-digit', day: '2-digit'
        }).formatToParts(new Date(ms));
    } catch (e) {
        parts = new Intl.DateTimeFormat('en-CA', {year: 'numeric', month: '2-digit', day: '2-digit'})
            .formatToParts(new Date(ms));
    }
    const get = (type) => parseInt(parts.find((p) => p.type === type).value, 10);
    return Math.round(Date.UTC(get('year'), get('month') - 1, get('day')) / DAY);
};

/**
 * The group a conversation belongs to.
 *
 * @param {number} timemodified Last use, Unix seconds.
 * @param {number} now The present, milliseconds.
 * @param {string} timezone IANA name of the user's time zone.
 * @return {string} One of GROUPS.
 */
export const groupOf = (timemodified, now, timezone) => {
    const age = dayNumber(now, timezone) - dayNumber(timemodified * 1000, timezone);
    if (age <= 0) {
        return 'today';
    }
    if (age === 1) {
        return 'yesterday';
    }
    return age < 7 ? 'week' : 'older';
};

/**
 * Format the date of a conversation for the user.
 *
 * @param {number} timemodified Last use, Unix seconds.
 * @param {string} timezone IANA name of the user's time zone.
 * @return {string}
 */
const formatDate = (timemodified, timezone) => {
    const lang = (document.documentElement.lang || 'en').replace('_', '-');
    const options = {dateStyle: 'medium', timeStyle: 'short'};
    try {
        return new Intl.DateTimeFormat(lang, Object.assign({timeZone: timezone || undefined}, options))
            .format(new Date(timemodified * 1000));
    } catch (e) {
        return new Date(timemodified * 1000).toLocaleString();
    }
};

export default {
    /**
     * Whether the history view is open.
     *
     * @return {boolean}
     */
    historyOpen() {
        return !!this.historyPanel && !this.historyPanel.hasAttribute('hidden');
    },

    /**
     * Wire the search field and the rename fields of the view.
     *
     * Delegated on the view, so the fields of a list rendered later are
     * covered. Escape in a rename field cancels the rename and goes no
     * further: the panel would otherwise close on it.
     *
     * @return {void}
     */
    bindHistoryView() {
        if (!this.historyPanel) {
            return;
        }
        this.historySearch = this.historyPanel.querySelector('[data-region="history-search"]');
        if (this.historySearch) {
            this.historySearch.addEventListener('input', () => this.filterHistory());
        }
        this.historyPanel.addEventListener('keydown', (e) => {
            const field = e.target.closest && e.target.closest('[data-region="rename-input"]');
            if (!field) {
                return;
            }
            if (e.key === 'Enter') {
                e.preventDefault();
                this.saveRename(field);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();
                this.endRename(field.closest('[data-region="conversation"]'), true);
            }
        });
        this.historyPanel.addEventListener('focusout', (e) => {
            const field = e.target.closest && e.target.closest('[data-region="rename-input"]');
            if (field && field.dataset.saving !== '1') {
                // Leaving the field is not a decision to save.
                this.endRename(field.closest('[data-region="conversation"]'), false);
            }
        });
    },

    /**
     * Open the view: it fills the window, the heading takes the focus.
     *
     * @return {void}
     */
    showHistory() {
        this.historyPanel.removeAttribute('hidden');
        this.panel.classList.add('elediaai-chat-panel--history');
        const heading = this.historyPanel.querySelector('[data-region="history-heading"]');
        if (heading) {
            heading.focus();
        }
        this.loadConversationList();
    },

    /**
     * Close the view and give the window back to the conversation.
     *
     * @param {object} [options]
     * @param {string} [options.focus] Where the focus goes: 'menu' (the button
     *     the view was opened from), 'composer', or '' to leave it.
     * @return {void}
     */
    hideHistory({focus = ''} = {}) {
        if (!this.historyPanel) {
            return;
        }
        this.historyPanel.setAttribute('hidden', 'hidden');
        this.panel.classList.remove('elediaai-chat-panel--history');
        if (focus === 'menu' && this.menuButton) {
            this.menuButton.focus();
        } else if (focus) {
            this.focusComposer();
        }
    },

    /**
     * The template context of the view: the conversations, grouped.
     *
     * @param {object[]} conversations As list_conversations returns them, newest first.
     * @return {object} Template context of block_elediaai_tutor/conversation_list.
     */
    historyContext(conversations) {
        const now = Date.now();
        const timezone = this.config.timezone || '';
        const groups = GROUPS.map((key) => ({key: key, label: strings['historygroup' + key], conversations: []}));
        conversations.forEach((c) => {
            const time = parseInt(c.timemodified || 0, 10);
            groups[GROUPS.indexOf(groupOf(time, now, timezone))].conversations.push({
                id: c.id,
                title: c.title,
                preview: c.preview,
                // A one-question conversation would show the same line twice.
                showpreview: c.preview !== '' && c.preview !== c.title,
                date: formatDate(time, timezone),
                datetime: new Date(time * 1000).toISOString(),
                current: parseInt(c.id, 10) === this.threadId
            });
        });
        return {
            idprefix: this.config.uniqid,
            deletelabel: strings.delete,
            renamelabel: strings.rename,
            titlelabel: strings.historytitle,
            groups: groups.filter((g) => g.conversations.length > 0)
        };
    },

    /**
     * Show only the conversations whose title or preview hold the search term.
     *
     * Client-side over what the list shows: the list is the person's own and
     * loaded whole. A group without a match goes with its heading; without
     * any match the view says so and offers to reset the search (AC13).
     *
     * @return {void}
     */
    filterHistory() {
        const term = (this.historySearch ? this.historySearch.value : '').trim().toLocaleLowerCase();
        const items = this.historyPanel.querySelectorAll('[data-region="conversation"]');
        let shown = 0;
        items.forEach((item) => {
            const text = ['conversation-title', 'conversation-preview'].map((region) => {
                const el = item.querySelector('[data-region="' + region + '"]');
                return el ? el.textContent : '';
            }).join(' ').toLocaleLowerCase();
            const match = term === '' || text.indexOf(term) !== -1;
            item.hidden = !match;
            shown += match ? 1 : 0;
        });
        this.historyPanel.querySelectorAll('[data-region="history-group"]').forEach((group) => {
            group.hidden = !group.querySelector('[data-region="conversation"]:not([hidden])');
        });
        const nomatch = this.historyPanel.querySelector('[data-region="history-nomatch"]');
        if (nomatch) {
            nomatch.hidden = !(items.length > 0 && shown === 0);
        }
        const announce = this.historyPanel.querySelector('[data-region="history-announce"]');
        if (announce) {
            announce.textContent = term === '' ? '' : M.util.get_string('history_found', 'block_elediaai_tutor', shown);
        }
    },

    /**
     * Empty the search field and show every conversation again.
     *
     * @return {void}
     */
    resetHistorySearch() {
        if (!this.historySearch) {
            return;
        }
        this.historySearch.value = '';
        this.filterHistory();
        this.historySearch.focus();
    },

    /**
     * Turn a conversation's title into a field.
     *
     * @param {HTMLElement} el The rename button.
     * @return {void}
     */
    startRename(el) {
        const item = el.closest('[data-region="conversation"]');
        if (!item) {
            return;
        }
        const field = item.querySelector('[data-region="rename-input"]');
        const title = item.querySelector('[data-region="conversation-title"]');
        field.value = title ? title.textContent : '';
        item.querySelector('[data-region="rename"]').hidden = false;
        item.querySelector('[data-action="open-conversation"]').hidden = true;
        field.focus();
        field.select();
    },

    /**
     * Leave the field without saving.
     *
     * @param {HTMLElement|null} item The conversation.
     * @param {boolean} focus Whether the focus goes back to "Rename".
     * @return {void}
     */
    endRename(item, focus) {
        if (!item) {
            return;
        }
        item.querySelector('[data-region="rename"]').hidden = true;
        item.querySelector('[data-action="open-conversation"]').hidden = false;
        if (focus) {
            item.querySelector('[data-action="rename-conversation"]').focus();
        }
    },

    /**
     * Store the title from the field; empty restores the cut first question.
     *
     * The engine answers with the title as stored, which is what the entry
     * then shows: the cut first question for an empty field (feat20.AC03).
     *
     * @param {HTMLElement} field The rename field.
     * @return {void}
     */
    saveRename(field) {
        const item = field.closest('[data-region="conversation"]');
        if (!item || field.dataset.saving === '1') {
            return;
        }
        field.dataset.saving = '1';
        const pending = new Pending('block_elediaai_tutor/rename-conversation');
        Ajax.call([{
            methodname: 'local_elediaai_chatengine_set_conversation_title',
            args: {
                component: this.component,
                instanceid: this.instanceid,
                threadid: parseInt(item.getAttribute('data-id'), 10),
                title: field.value
            }
        }])[0].then((response) => {
            const title = item.querySelector('[data-region="conversation-title"]');
            if (title && response.title) {
                title.textContent = response.title;
            }
            const preview = item.querySelector('[data-region="conversation-preview"]');
            if (preview && title) {
                preview.hidden = preview.textContent === '' || preview.textContent === title.textContent;
            }
            delete field.dataset.saving;
            this.endRename(item, true);
            const announce = this.historyPanel.querySelector('[data-region="history-announce"]');
            if (announce) {
                announce.textContent = strings.historyrenamed;
            }
            pending.resolve();
            return null;
        }).catch((error) => {
            delete field.dataset.saving;
            pending.resolve();
            Notification.exception(error);
        });
    }
};
