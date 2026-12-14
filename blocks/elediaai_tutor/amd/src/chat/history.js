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
 * Conversation list of the tutor chat: load, open, continue, delete (task31).
 *
 * What the history view looks like -- groups, search, rename -- is
 * chat/history_view (task41).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat.
 *
 * @module     block_elediaai_tutor/chat/history
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';
import Notification from 'core/notification';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import Pending from 'core/pending';
import {strings} from 'block_elediaai_tutor/chat/strings';

export default {
    /**
     * Continue one conversation: load it if it is not the open one, then reveal (#297).
     *
     * @param {number} threadid The conversation, 0 for the one already open.
     * @return {boolean} Whether the tutor took the request.
     */
    resume(threadid) {
        const id = parseInt(threadid || 0, 10) || 0;
        if (!this.panel || !this.input) {
            return false;
        }
        if (id && id !== this.threadId) {
            this.loadConversation(id).then(() => {
                this.hideHistory();
                this.reveal();
                return null;
            }).catch(Notification.exception);
            return true;
        }
        return this.reveal();
    },

    /**
     * Open the history view, or close it when it is open (menu item "history").
     *
     * The list is fetched on every opening rather than once. A flag for
     * "already loaded" was shared with the engine, which sets it when it
     * replays the turns of the open conversation: with a conversation
     * restored on page load the list was never fetched and the browser said
     * there were no conversations (ai_suite#256). One small call per opening
     * also keeps the list true to what other tabs deleted or started.
     *
     * @return {void}
     */
    toggleHistory() {
        if (!this.historyPanel) {
            return;
        }
        if (this.historyOpen()) {
            this.hideHistory({focus: 'menu'});
        } else {
            this.showHistory();
        }
    },

    /**
     * Load the conversation list and render it into the view, grouped.
     *
     * Named apart from the engine's loadHistory(), which replays the turns of
     * one conversation. Two different questions, and calling both "history"
     * was how the old module ended up with one method answering neither.
     * A search term typed before the list arrived applies to it at once.
     *
     * @return {void}
     */
    loadConversationList() {
        const list = this.historyPanel.querySelector('[data-region="history-list"]');
        const pending = new Pending('block_elediaai_tutor/conversation-list');
        Ajax.call([{
            methodname: 'local_elediaai_chatengine_list_conversations',
            args: {component: this.component, instanceid: this.instanceid}
        }])[0].then((response) => {
            const conversations = response.conversations || [];
            this.markHistoryEmpty(conversations.length === 0);
            if (!conversations.length) {
                list.innerHTML = '';
                return null;
            }
            return Templates.render('block_elediaai_tutor/conversation_list', this.historyContext(conversations));
        }).then((html) => {
            if (html) {
                list.innerHTML = html;
                this.filterHistory();
            }
            pending.resolve();
            return null;
        }).catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
    },

    /**
     * Say whether there are conversations at all; without any there is nothing to search.
     *
     * @param {boolean} empty Whether the list is empty.
     * @return {void}
     */
    markHistoryEmpty(empty) {
        const box = this.historyPanel.querySelector('[data-region="history-empty"]');
        const search = this.historyPanel.querySelector('[data-region="history-searchbox"]');
        const nomatch = this.historyPanel.querySelector('[data-region="history-nomatch"]');
        if (box) {
            box.hidden = !empty;
        }
        if (search) {
            search.hidden = empty;
        }
        if (nomatch && empty) {
            nomatch.hidden = true;
        }
    },

    /**
     * Open a stored conversation and load its messages.
     *
     * @param {HTMLElement} el The clicked item button.
     * @return {void}
     */
    openConversation(el) {
        const item = el.closest('[data-region="conversation"]');
        if (!item) {
            return;
        }
        // Reported as running until the list is gone, so Behat and other
        // waiters check the opened conversation, not the replay half-way.
        const pending = new Pending('block_elediaai_tutor/open-conversation');
        this.loadConversation(parseInt(item.getAttribute('data-id'), 10)).then(() => {
            this.hideHistory({focus: 'composer'});
            pending.resolve();
            return null;
        }).catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
    },

    /**
     * Make a conversation the active one and replay its turns.
     *
     * The turns come from this site's own store through the engine, not from
     * the backend: a learner reopening a conversation must not depend on an
     * external service being reachable.
     *
     * An answer goes through the engine's appendAssistant() with its stored id
     * and its stop mark, like a restored answer in the engine's own replay:
     * the answer hooks run for it (`fromhistory`), the source list and the
     * origin badge are decided in one place, and a stopped answer stays marked
     * (feat10, task35). The turns are added one after another, so the order
     * in the log is the stored order.
     *
     * @param {number} threadid The conversation id.
     * @return {Promise}
     */
    loadConversation(threadid) {
        return Ajax.call([{
            methodname: 'local_elediaai_chatengine_load_history',
            args: {component: this.component, instanceid: this.instanceid, threadid: threadid}
        }])[0].then((response) => {
            this.threadId = parseInt(response.threadid || 0, 10);
            this.saveThreadPointer(this.threadId);
            this.pendingNewThread = false;
            this.resetLog();
            this.hideStarters();
            // Native promises from here on: Ajax hands back a jQuery promise,
            // which has no finally().
            this.restoring = true;
            const restored = () => {
                this.restoring = false;
            };
            return (response.messages || []).reduce((chain, m) => chain.then(() => (m.role === 'user'
                ? this.appendMessage({
                    isuser: true,
                    sendername: strings.you,
                    html: m.html,
                    copylabel: strings.copy,
                    retrylabel: strings.retry
                })
                : this.appendAssistant(
                    m.html, m.sources || [], false, null, m.origin || '', m.aigenerated, m.messageid, m.aborted
                ))), Promise.resolve()).then((value) => {
                restored();
                return value;
            }, (error) => {
                restored();
                throw error;
            });
        });
    },

    /**
     * Delete a stored conversation.
     *
     * @param {HTMLElement} el The delete button.
     * @return {void}
     */
    deleteConversation(el) {
        const item = el.closest('[data-region="conversation"]');
        if (!item) {
            return;
        }
        const id = parseInt(item.getAttribute('data-id'), 10);
        const pending = new Pending('block_elediaai_tutor/delete-conversation');
        Ajax.call([{
            methodname: 'block_elediaai_tutor_delete_conversation',
            args: {contextid: this.config.contextid, courseid: this.config.courseid || 0, threadid: id}
        }])[0].then(() => {
            if (id === this.threadId) {
                // The conversation the panel was in is gone. Without the wish
                // the next turn would land in whatever conversation is now the
                // most recent - an older one the learner did not reopen. Its
                // turns leave the log as well: they no longer exist anywhere,
                // and the panel would otherwise go on showing them under the
                // history it just closed over (ai_suite#256).
                this.resetLog();
                this.startNewThread();
                this.showStarters();
            }
            // The bin goes with its entry; the focus moves on in the list
            // instead of falling back to the page.
            const next = this.dropHistoryItem(id);
            if (next && this.historyOpen()) {
                next.focus();
            }
            pending.resolve();
            return null;
        }).catch((error) => {
            pending.resolve();
            Notification.exception(error);
        });
    },

    /**
     * Take one conversation out of the history list, if it is rendered.
     *
     * Shared with the bin in the header, so the empty state is decided in one
     * place: a list that has lost its last entry has to say so, and one that
     * still holds an entry must not. A group that has lost its last entry
     * goes with its heading. The list may not be rendered at all -- nobody
     * has opened the history yet -- and then there is nothing here to do.
     *
     * @param {number} threadid The conversation that is gone.
     * @return {HTMLElement|null} The control the focus can go to now: the next
     *     entry, else the one before, else the search field.
     */
    dropHistoryItem(threadid) {
        if (!this.historyPanel) {
            return null;
        }
        const item = this.historyPanel.querySelector(
            '[data-region="conversation"][data-id="' + threadid + '"]');
        const entries = Array.from(this.historyPanel.querySelectorAll('[data-region="conversation"]:not([hidden])'));
        const at = entries.indexOf(item);
        const neighbour = at === -1 ? null : (entries[at + 1] || entries[at - 1] || null);
        if (item) {
            const group = item.closest('[data-region="history-group"]');
            item.remove();
            if (group && !group.querySelector('[data-region="conversation"]')) {
                group.remove();
            }
        }
        const list = this.historyPanel.querySelector('[data-region="history-list"]');
        const remaining = list ? list.querySelectorAll('[data-region="conversation"]').length : 0;
        if (list && !remaining) {
            list.innerHTML = '';
            this.markHistoryEmpty(true);
        } else if (list) {
            this.filterHistory();
        }
        if (neighbour) {
            return neighbour.querySelector('[data-action="open-conversation"]');
        }
        return remaining ? this.historySearch : this.historyPanel.querySelector('[data-region="history-heading"]');
    },

    /**
     * Delete the conversation that is open, and only that one.
     *
     * The dashboard offers no way to begin a second conversation on purpose --
     * there is one and it is the page -- so what it needs is the way to end
     * this one. The other conversations are not touched; for those there is the
     * history browser, and for all of them at once the privacy dialog.
     *
     * Irreversible, so it asks first, in the same shape as the question behind
     * "delete all my data" and one step down in scope. The id is read before
     * the dialog opens: the pointer can move while it stands open, and the
     * conversation that gets deleted has to be the one that was asked about.
     *
     * @return {void}
     */
    deleteCurrentConversation() {
        if (!this.threadId) {
            // Nothing stored under a conversation yet. There can still be a log
            // to clear -- a first turn may be in flight -- but nothing to ask
            // about: what only this page holds is not worth a dialog.
            this.resetLog();
            this.startNewThread();
            this.showStarters();
            this.input.focus();
            return;
        }
        const threadid = this.threadId;
        ModalSaveCancel.create({
            title: strings.deleteonetitle,
            body: strings.deleteoneconfirm,
            show: true,
            removeOnClose: true
        }).then((modal) => {
            this.applyBrand(modal);
            modal.setSaveButtonText(strings.deleteonebutton);
            modal.getRoot().on(ModalEvents.save, () => this.performDeleteCurrent(threadid));
            return modal;
        }).catch(Notification.exception);
    },

    /**
     * Erase one conversation and put the panel back to its opening state.
     *
     * @param {number} threadid The conversation to erase.
     * @return {void}
     */
    performDeleteCurrent(threadid) {
        Ajax.call([{
            methodname: 'block_elediaai_tutor_delete_conversation',
            args: {contextid: this.config.contextid, courseid: this.config.courseid || 0, threadid: threadid}
        }])[0].then(() => {
            this.dropHistoryItem(threadid);
            this.resetLog();
            // Dropping the pointer is not enough: a turn that names no
            // conversation carries on in the most recent one, and that is now
            // an older conversation nobody asked to reopen.
            this.startNewThread();
            this.showStarters();
            this.setStatus(strings.deleteonedone);
            this.input.focus();
            return null;
        }).catch(Notification.exception);
    }
};
