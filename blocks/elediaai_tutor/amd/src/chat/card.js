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
 * The block as a card (task60, feat19.AC01, AC02).
 *
 * In a block region widget::render() puts a card where the start button
 * stood (templates/block_card.mustache). "Ask a question" opens the tutor
 * empty, like the button did, and is the control the open state is told on
 * and the focus returns to. A suggested question opens the tutor in its
 * display and sends it through ask(), the way a typed question goes: where
 * the privacy confirmation is still missing it stays in the field. Each
 * question chosen is counted as "cardquestion".
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat.
 *
 * @module     block_elediaai_tutor/chat/card
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export default {
    /**
     * Bind the card, when the block renders one.
     *
     * @return {void}
     */
    bindCard() {
        const card = this.root.querySelector('[data-region="card"]');
        if (!card) {
            return;
        }
        const open = card.querySelector('[data-action="card-open"]');
        if (open) {
            // Open and close tell their state on it, as on the start button.
            this.launch = open;
        }
        card.addEventListener('click', (e) => {
            const el = e.target.closest ? e.target.closest('[data-action]') : null;
            if (!el || !card.contains(el)) {
                return;
            }
            if (el.dataset.action === 'card-open') {
                this.reveal();
            } else if (el.dataset.action === 'card-ask') {
                this.askFromCard(el);
            }
        });
    },

    /**
     * Open the tutor and put the card's question to it.
     *
     * @param {HTMLElement} el The question's button.
     * @return {void}
     */
    askFromCard(el) {
        const question = (el.dataset.prompt || el.textContent || '').trim();
        if (!question) {
            return;
        }
        this.countUsage('cardquestion');
        // The routing intent travels only with a turn that is sent now.
        this.pendingIntent = this.canSend() ? (el.dataset.intent || '') : '';
        this.ask(question);
    }
};
