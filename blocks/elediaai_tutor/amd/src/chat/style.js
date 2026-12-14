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
 * Answer style of the tutor chat: the mode switch in the composer (task37).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. The switch is
 * a Bootstrap dropdown (templates/mode_switch.mustache) with one
 * menuitemradio per style; the chosen one carries aria-checked="true" and its
 * label stands on the switch. The choice holds for this block for the visit
 * (sessionStorage) and travels with every turn as the hint `answerstyle`;
 * the server still enforces an instance lock.
 *
 * @module     block_elediaai_tutor/chat/style
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export default {
    /**
     * Restore the user's last answer-style choice for this block (kept in
     * sessionStorage; the server still enforces the instance lock).
     *
     * @return {void}
     */
    restoreStyle() {
        if (!this.config.allowstylechange) {
            return;
        }
        let stored = null;
        try {
            stored = window.sessionStorage.getItem('elediaai_tutor_style_' + this.config.contextid);
        } catch (e) {
            return;
        }
        if (!stored || ['explain', 'hint', 'quiz'].indexOf(stored) === -1) {
            return;
        }
        this.answerStyle = stored;
        this.markStyle(stored);
    },

    /**
     * Choose an answer style from the switch.
     *
     * @param {HTMLElement} el The chosen menu item.
     * @return {void}
     */
    setStyle(el) {
        const style = el.dataset.style;
        if (!style || !this.config.allowstylechange) {
            return;
        }
        if (style !== this.answerStyle) {
            this.countUsage('style', style);
        }
        this.answerStyle = style;
        this.markStyle(style);
        // "Quiz me" offers the guided quiz; leaving it ends a running one (chat/flows, task55).
        this.flowStyleChanged(style);
        this.refreshFollowups();
        try {
            window.sessionStorage.setItem('elediaai_tutor_style_' + this.config.contextid, style);
        } catch (e) {
            // Storage unavailable (private mode): the choice still applies for this page.
        }
        this.input.focus();
    },

    /**
     * Show a style as chosen: aria-checked on its item, its label on the switch.
     *
     * @param {string} style The style key.
     * @return {void}
     */
    markStyle(style) {
        let label = '';
        this.panel.querySelectorAll('[data-action="style"]').forEach((item) => {
            const active = item.dataset.style === style;
            item.setAttribute('aria-checked', active ? 'true' : 'false');
            if (active) {
                const text = item.querySelector('[data-region="mode-item-label"]');
                label = text ? text.textContent.trim() : '';
            }
        });
        const current = this.panel.querySelector('[data-region="mode-switch"] [data-region="mode-label"]');
        if (current && label) {
            current.textContent = label;
        }
    }
};
