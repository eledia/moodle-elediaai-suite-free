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
 * The composer's hint and character counter (task40, feat13.AC10).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. The hint
 * "Shift+Enter for a new line" and the counter are rendered by
 * templates/composer_hint.mustache and tied to the field with
 * aria-describedby; this module keeps the counter current and gates sending
 * above the chat engine's limit (connection::max_message_length()).
 *
 * @module     block_elediaai_tutor/chat/composer
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {ChatPanel} from 'local_elediaai_chatengine/chat_panel';

/** @var {number[]} Shares of the limit, in percent, from which the counter shows and speaks. */
const STEPS = [100, 90, 80];

/** @var {number} The step for a message over the limit. */
const OVER = 101;

/**
 * A string of this block with its parameter, from the strings chat/strings preloaded.
 *
 * @param {string} key The string key.
 * @param {number} value The parameter.
 * @return {string}
 */
const text = (key, value) => M.util.get_string(key, 'block_elediaai_tutor', value);

export default {
    /**
     * Find the counter and its live region; start counting (task40).
     *
     * @return {void}
     */
    bindComposerHint() {
        this.counter = this.panel.querySelector('[data-region="counter"]');
        this.counterLive = this.panel.querySelector('[data-region="counter-live"]');
        this.counterStep = 0;
        if (!this.counter || !this.input) {
            return;
        }
        // Enter or "Send" above the limit: the engine sends nothing, so say why.
        const explain = () => {
            if (this.isTooLong()) {
                this.announceCount(this.counter.textContent);
            }
        };
        if (this.composer) {
            this.composer.addEventListener('submit', explain);
        }
        this.input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                explain();
            }
        });
        this.updateCounter();
    },

    /**
     * Whether the field holds more than the chat engine accepts.
     *
     * @return {boolean}
     */
    isTooLong() {
        const max = parseInt(this.config.maxlength || 0, 10);
        return max > 0 && !!this.input && this.input.value.length > max;
    },

    /**
     * The tutor also requires a documented consent before anything is sent,
     * and no more text than the engine accepts (task40).
     *
     * The server enforces both independently; the gate here only keeps the
     * interface from offering something it knows will be refused.
     *
     * @return {boolean} Whether a turn may be sent right now.
     */
    canSend() {
        return !this.busy && this.consented && !this.isTooLong();
    },

    /**
     * Resize the field, and count with it.
     *
     * The engine calls this on every input and whenever it fills or empties
     * the field itself (sending, a question from outside), so the counter
     * never shows a stale number.
     *
     * @return {void}
     */
    autoGrow() {
        ChatPanel.prototype.autoGrow.call(this);
        this.updateCounter();
    },

    /**
     * A finished request clears "busy"; above the limit "Send" stays unavailable.
     *
     * @param {boolean} busy Whether a request is in flight.
     * @return {void}
     */
    setBusy(busy) {
        ChatPanel.prototype.setBusy.call(this, busy);
        this.syncSendLimit();
    },

    /**
     * Show the counter from 80 % of the limit; speak only at 80, 90, 100 % and above.
     *
     * The visible counter changes with every character and is no live region:
     * it is read with the field (aria-describedby). The separate live region
     * speaks only when the text climbs into the next step, so a screen reader
     * is not interrupted at every keystroke (feat13.AC10).
     *
     * @return {void}
     */
    updateCounter() {
        const max = parseInt(this.config.maxlength || 0, 10);
        if (!this.counter || !this.input || max <= 0) {
            return;
        }
        const length = this.input.value.length;
        const over = length - max;
        const share = length / max * 100;
        const step = over > 0 ? OVER : (STEPS.find((limit) => share >= limit) || 0);
        const label = over > 0 ? text('composer_toolong', over) : text('composer_charsleft', max - length);
        this.counter.hidden = step === 0;
        this.counter.textContent = step === 0 ? '' : label;
        this.counter.classList.toggle('elediaai-chat-counter--over', over > 0);
        if (step > this.counterStep) {
            this.announceCount(label);
        }
        this.counterStep = step;
        this.syncSendLimit();
    },

    /**
     * Put a count into the live region, emptied first so a repeat is spoken again.
     *
     * @param {string} message The text to speak.
     * @return {void}
     */
    announceCount(message) {
        if (!this.counterLive) {
            return;
        }
        this.counterLive.textContent = '';
        window.setTimeout(() => {
            this.counterLive.textContent = message;
        }, 50);
    },

    /**
     * Mark "Send" unavailable above the limit and point it at the reason.
     *
     * aria-disabled, as the engine does while busy: the button keeps its
     * place in the tab order and says why it does nothing.
     *
     * @return {void}
     */
    syncSendLimit() {
        const send = this.panel.querySelector('[data-action="send"]');
        if (!send || !this.counter) {
            return;
        }
        const over = this.isTooLong();
        if (over) {
            send.setAttribute('aria-disabled', 'true');
            send.setAttribute('aria-describedby', this.counter.id);
        } else {
            send.removeAttribute('aria-describedby');
            if (!this.busy) {
                send.removeAttribute('aria-disabled');
            }
        }
    }
};
