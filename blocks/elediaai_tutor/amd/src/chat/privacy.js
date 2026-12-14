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
 * Consent gate, privacy dialog, long-term memory and deleting all data (task31).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat.
 *
 * @module     block_elediaai_tutor/chat/privacy
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Templates from 'core/templates';
import Notification from 'core/notification';
import Modal from 'core/modal';
import ModalSaveCancel from 'core/modal_save_cancel';
import ModalEvents from 'core/modal_events';
import {get_string as getString} from 'core/str';
import {strings} from 'block_elediaai_tutor/chat/strings';

export default {
    /**
     * Record the user's privacy-guidelines acknowledgement and unlock the chat.
     *
     * The server stores the documented consent (timestamped row + audit event)
     * and enforces the gate independently of this UI.
     *
     * @param {HTMLElement} el The accept button.
     * @return {void}
     */
    giveConsent(el) {
        if (this.consented) {
            return;
        }
        el.disabled = true;
        Ajax.call([{
            methodname: 'block_elediaai_tutor_give_consent',
            args: {contextid: this.config.contextid}
        }])[0].then((response) => {
            if (!response.consented) {
                el.disabled = false;
                return null;
            }
            this.consented = true;
            const region = this.panel.querySelector('[data-region="consent"]');
            if (region) {
                region.setAttribute('hidden', 'hidden');
            }
            if (this.input) {
                this.input.removeAttribute('disabled');
            }
            const sendBtn = this.panel.querySelector('[data-action="send"]');
            if (sendBtn) {
                sendBtn.removeAttribute('disabled');
            }
            this.input.focus();
            return null;
        }).catch((error) => {
            el.disabled = false;
            Notification.exception(error);
        });
    },

    /**
     * Open the privacy guidelines modal (accuracy warning, data flows,
     * long-term memory opt-in and the delete-my-data control).
     *
     * @return {void}
     */
    openPrivacy() {
        Templates.render('block_elediaai_tutor/privacy_info', {
            uniqid: this.config.uniqid,
            ltmenabled: this.ltmEnabled,
            memoryview: !!this.config.memoryview,
            candelete: !!this.config.candelete,
            // Institution-specific guidelines, already formatted/sanitised
            // server-side; replaces the built-in informational sections.
            hascustom: !!this.config.privacyhtml,
            customtext: this.config.privacyhtml || ''
        }).then((html) => Modal.create({
            title: strings.privacytitle,
            body: html,
            large: true,
            show: true,
            removeOnClose: true
        })).then((modal) => {
            this.applyBrand(modal);
            this.bindPrivacyModal(modal);
            return modal;
        }).catch(Notification.exception);
    },

    /**
     * Theme a portalled modal with the widget's brand variables.
     *
     * Core modals are appended to <body>, outside the widget root/panel, so
     * they don't inherit the --eac-* tokens. We set them inline on the modal
     * root and tag it so the themed-modal CSS applies.
     *
     * @param {Object} modal The created modal instance.
     * @return {void}
     */
    applyBrand(modal) {
        const root = modal.getRoot()[0];
        if (!root) {
            return;
        }
        root.classList.add('elediaai-chat-modal');
        // Ein Tutor ohne eingestellte Farben folgt der Seite, auch in seinen
        // Dialogen (#275).
        if (this.config.followsuite) {
            root.classList.add('elediaai-tutor-follow');
        }
        if (this.config.brandvars) {
            root.setAttribute('style',
                (root.getAttribute('style') || '') + this.config.brandvars);
        }
    },

    /**
     * Wire up the controls inside the privacy modal.
     *
     * The modal lives outside the chat panel, so it gets its own listeners.
     *
     * @param {Object} modal The created modal instance.
     * @return {void}
     */
    bindPrivacyModal(modal) {
        const root = modal.getRoot()[0];
        const toggle = root.querySelector('[data-region="ltm-toggle"]');
        if (toggle) {
            toggle.addEventListener('change', () => this.changeLtm(toggle, root));
        }
        const viewbtn = root.querySelector('[data-action="memory-view"]');
        if (viewbtn) {
            viewbtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.openMemory();
            });
        }
        const deletebtn = root.querySelector('[data-action="delete-all"]');
        if (deletebtn) {
            deletebtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.confirmDeleteAll(root);
            });
        }
    },

    /**
     * React to the long-term memory checkbox.
     *
     * Switching on is saved at once. Switching off erases everything the
     * tutor has remembered, irrevocably, so it is confirmed first (#238).
     *
     * @param {HTMLInputElement} toggle The checkbox.
     * @param {HTMLElement} root The privacy modal root element.
     * @return {void}
     */
    changeLtm(toggle, root) {
        if (toggle.checked || !this.ltmEnabled) {
            this.saveLtm(toggle, root);
            return;
        }
        this.confirmLtmOff(toggle, root);
    },

    /**
     * Ask before switching long-term memory off, with a way to look first.
     *
     * Nothing is saved until the learner confirms. Closing or cancelling the
     * dialog ticks the checkbox again and leaves memory on.
     *
     * @param {HTMLInputElement} toggle The checkbox.
     * @param {HTMLElement} root The privacy modal root element.
     * @return {void}
     */
    confirmLtmOff(toggle, root) {
        let confirmed = false;
        const body = document.createElement('div');
        const text = document.createElement('p');
        text.textContent = strings.ltmoffconfirm;
        body.appendChild(text);
        if (this.config.memoryview) {
            const look = document.createElement('button');
            look.type = 'button';
            look.className = 'btn btn-link p-0';
            look.setAttribute('data-action', 'memory-view');
            look.setAttribute('aria-haspopup', 'dialog');
            look.textContent = strings.ltmofflook;
            const para = document.createElement('p');
            para.appendChild(look);
            body.appendChild(para);
        }

        ModalSaveCancel.create({
            title: strings.ltmofftitle,
            body: body.innerHTML,
            show: true,
            removeOnClose: true
        }).then((modal) => {
            this.applyBrand(modal);
            modal.setSaveButtonText(strings.ltmoffbutton);
            const modalroot = modal.getRoot();
            modalroot.on(ModalEvents.save, () => {
                confirmed = true;
                this.saveLtm(toggle, root);
            });
            modalroot.on(ModalEvents.hidden, () => {
                if (!confirmed) {
                    toggle.checked = this.ltmEnabled;
                }
            });
            const lookbtn = modalroot[0].querySelector('[data-action="memory-view"]');
            if (lookbtn) {
                lookbtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    this.openMemory();
                });
            }
            return modal;
        }).catch((error) => {
            toggle.checked = this.ltmEnabled;
            Notification.exception(error);
        });
    },

    /**
     * Show what the tutor has remembered about the learner (#238).
     *
     * Read-only: the backend answers for the learner's own token. Opens on top
     * of the privacy panel or of the switch-off confirmation, which both stay
     * where they were.
     *
     * @return {void}
     */
    openMemory() {
        const body = Ajax.call([{
            methodname: 'block_elediaai_tutor_get_memory',
            args: {contextid: this.config.contextid}
        }])[0].then((view) => Templates.render('block_elediaai_tutor/memory_view', Object.assign({}, view, {
            ok: view.status === 'ok',
            unavailable: view.status === 'unavailable',
            error: view.status === 'error'
        })));

        Modal.create({
            title: strings.memorytitle,
            body: body,
            large: true,
            show: true,
            removeOnClose: true
        }).then((modal) => {
            this.applyBrand(modal);
            // Delegated: the body arrives after the modal is shown.
            modal.getRoot()[0].addEventListener('click', (e) => {
                const more = e.target.closest('[data-action="memory-more"]');
                if (more) {
                    e.preventDefault();
                    this.revealSessions(modal.getRoot()[0], more);
                }
            });
            return modal;
        }).catch(Notification.exception);
    },

    /**
     * Reveal the next page of session notes in the memory view.
     *
     * All notes arrived with the first answer (at most 200, variant A of
     * #238); this only takes the hidden attribute off the next ones. Focus
     * moves to the first revealed note, so it does not drop to the page when
     * the button goes away.
     *
     * @param {HTMLElement} root The memory modal root element.
     * @param {HTMLElement} more The "Show more" button.
     * @return {void}
     */
    revealSessions(root, more) {
        const page = parseInt(more.getAttribute('data-page'), 10) || 10;
        const hidden = Array.from(root.querySelectorAll('[data-region="memory-session"][hidden]'));
        const next = hidden.slice(0, page);
        next.forEach((item) => item.removeAttribute('hidden'));
        if (hidden.length <= page) {
            more.remove();
        }
        if (next.length) {
            next[0].setAttribute('tabindex', '-1');
            next[0].focus();
        }
    },

    /**
     * Persist the long-term memory opt-in via AJAX.
     *
     * @param {HTMLInputElement} toggle The checkbox.
     * @param {HTMLElement} root The modal root element.
     * @return {void}
     */
    saveLtm(toggle, root) {
        Ajax.call([{
            methodname: 'block_elediaai_tutor_set_ltm',
            args: {contextid: this.config.contextid, enabled: toggle.checked}
        }])[0].then((response) => {
            this.ltmEnabled = !!response.enabled;
            const status = root.querySelector('[data-region="ltm-status"]');
            if (status) {
                status.textContent = strings.ltmsaved;
            }
            return null;
        }).catch((error) => {
            // Revert the checkbox so the UI never lies about the stored state.
            toggle.checked = this.ltmEnabled;
            Notification.exception(error);
        });
    },

    /**
     * Ask for confirmation before erasing all tutor data.
     *
     * @param {HTMLElement} privacyroot The privacy modal root element.
     * @return {void}
     */
    confirmDeleteAll(privacyroot) {
        ModalSaveCancel.create({
            title: strings.deletetitle,
            body: strings.deleteconfirm,
            show: true,
            removeOnClose: true
        }).then((modal) => {
            this.applyBrand(modal);
            modal.setSaveButtonText(strings.deletebutton);
            modal.getRoot().on(ModalEvents.save, () => this.performDeleteAll(privacyroot));
            return modal;
        }).catch(Notification.exception);
    },

    /**
     * Delete all of the user's tutor data and reset the chat UI.
     *
     * @param {HTMLElement} privacyroot The privacy modal root element.
     * @return {void}
     */
    performDeleteAll(privacyroot) {
        Ajax.call([{
            methodname: 'block_elediaai_tutor_delete_my_data',
            args: {contextid: this.config.contextid}
        }])[0].then(async(response) => {
            this.resetLog();
            this.startNewThread();
            this.showStarters();
            if (this.historyPanel) {
                const list = this.historyPanel.querySelector('[data-region="history-list"]');
                const empty = this.historyPanel.querySelector('[data-region="history-empty"]');
                if (list) {
                    list.innerHTML = '';
                }
                if (empty) {
                    empty.hidden = false;
                }
            }
            const status = privacyroot.querySelector('[data-region="delete-status"]');
            if (status) {
                const done = await getString('deleteall_done', 'block_elediaai_tutor', response.localdeleted);
                let externalstatus = strings.extunsupported;
                if (response.externalsupported) {
                    externalstatus = response.externalfailed > 0
                        ? await getString(
                            'deleteall_external_failed',
                            'block_elediaai_tutor',
                            response.externalfailed
                        )
                        : strings.extdone;
                }
                status.textContent = done + ' ' + externalstatus;
            }
            this.ltmEnabled = false;
            const toggle = privacyroot.querySelector('[data-region="ltm-toggle"]');
            if (toggle) {
                toggle.checked = false;
            }
            if (this.config.acknowledgement) {
                this.requireConsent();
            }
            return null;
        }).catch(Notification.exception);
    },

    /**
     * Re-arm the documented first-use consent gate after complete deletion.
     *
     * @return {void}
     */
    requireConsent() {
        this.consented = false;
        const region = this.panel.querySelector('[data-region="consent"]');
        if (region) {
            region.removeAttribute('hidden');
            const checkbox = region.querySelector('[data-region="consent-checkbox"]');
            const accept = region.querySelector('[data-action="consent-accept"]');
            if (checkbox) {
                checkbox.checked = false;
            }
            if (accept) {
                accept.disabled = true;
            }
        }
        if (this.input) {
            this.input.disabled = true;
        }
        const sendbtn = this.panel.querySelector('[data-action="send"]');
        if (sendbtn) {
            sendbtn.disabled = true;
        }
    }
};
