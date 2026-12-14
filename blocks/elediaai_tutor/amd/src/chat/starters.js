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
 * Suggested questions, the briefing and outside questions of the tutor chat (task31).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat.
 *
 * @module     block_elediaai_tutor/chat/starters
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export default {
    /**
     * Open the tutor and put a question to it, the way a typed one is (#275).
     *
     * Die Frage nimmt den normalen Weg: sie steht im Eingabefeld und geht ueber
     * send(), also ueber canSend() (Datenschutzbestaetigung, laufende Antwort),
     * die Laengengrenze und den Endpunkt des Tutors mit Testsperre und Limits.
     * Darf gerade nicht gesendet werden, bleibt die Frage im Feld stehen und
     * die Person sieht, was fehlt -- etwa die Bestaetigung.
     *
     * @param {string} question The question.
     * @return {boolean} Whether the tutor took the question.
     */
    ask(question) {
        const text = String(question || '').trim();
        if (!text || !this.input) {
            return false;
        }
        if (this.isOverlay()) {
            if (this.isHidden()) {
                this.open();
            }
        } else if (typeof this.panel.scrollIntoView === 'function') {
            this.panel.scrollIntoView({block: 'nearest'});
        }
        this.input.value = text;
        this.autoGrow();
        if (this.canSend()) {
            this.send();
        } else if (!this.input.disabled) {
            this.input.focus();
        }
        return true;
    },

    /**
     * Send a suggested starter question.
     *
     * @param {HTMLElement} el The clicked starter chip.
     * @return {void}
     */
    useStarter(el) {
        if (this.busy || !this.consented) {
            return;
        }
        // Pills carry the full prompt in data-prompt (the label is short);
        // legacy chips without it send their visible text. An optional
        // data-intent routes the turn server-side (action = Moodle tools only).
        this.input.value = (el.dataset.prompt || el.textContent || '').trim();
        this.pendingIntent = el.dataset.intent || '';
        this.countUsage('starter');
        this.autoGrow();
        this.send();
    },

    /**
     * Send the configured briefing prompt (dashboard hero mode).
     *
     * The prompt travels the normal composer path, so the server treats it
     * like any typed message; the chip region is hidden by send() as usual.
     *
     * @return {void}
     */
    useBriefing() {
        if (this.busy || !this.consented || !this.config.briefingprompt) {
            return;
        }
        this.input.value = this.config.briefingprompt;
        // The briefing is an action prompt: Moodle tools, no KB retrieval.
        this.pendingIntent = 'action';
        this.autoGrow();
        this.send();
    },

    /**
     * Hide the starter chips (a conversation is underway).
     *
     * @return {void}
     */
    hideStarters() {
        // Hero mode: the pills are a permanent quick-action row under the
        // composer and stay available throughout the conversation; only the
        // greeting leaves once the log owns the panel (Claude-style). The
        // classic in-log chips still hide with the first message.
        if (!this.config.dashboardmode) {
            const starters = this.panel.querySelector('[data-region="starters"]');
            if (starters) {
                starters.setAttribute('hidden', 'hidden');
            }
        }
        const hero = this.panel.querySelector('[data-region="hero"]');
        if (hero) {
            hero.setAttribute('hidden', 'hidden');
        }
        this.toggleHeroTools(true);
        this.markUnderway(true);
    },

    /**
     * Show the starter chips again (fresh conversation).
     *
     * @return {void}
     */
    showStarters() {
        const starters = this.panel.querySelector('[data-region="starters"]');
        if (starters) {
            starters.removeAttribute('hidden');
        }
        const hero = this.panel.querySelector('[data-region="hero"]');
        if (hero) {
            hero.removeAttribute('hidden');
        }
        this.toggleHeroTools(false);
        this.markUnderway(false);
    },

    /**
     * Mark the dashboard panel while a conversation is underway (task74).
     *
     * Das Gespraech hat Vorrang: solange es laeuft, legt das Stylesheet die
     * Startkarten in schmalen Fenstern zu einer Zeile zum Wischen zusammen und
     * gibt dem Verlauf den Platz. Die Klasse folgt genau dem Gruss: sie kommt,
     * wenn er geht, und geht, wenn er wiederkommt.
     *
     * Off the dashboard nothing is marked.
     *
     * @param {boolean} underway Whether a conversation is underway.
     * @return {void}
     */
    markUnderway(underway) {
        if (this.config.dashboardmode) {
            this.panel.classList.toggle('elediaai-chat-panel--underway', underway);
        }
    },

    /**
     * Show or hide the quiet corner in the dashboard footer.
     *
     * It follows the conversation, and it is the counterpart of the hero: the
     * greeting and the shield beneath it leave with the first message, this row
     * arrives with it. The bin has nothing to delete on an empty dashboard, and
     * the shield there is already under the greeting -- showing both at once
     * would put the same control on the page twice.
     *
     * Off the dashboard the template renders no such row and this does nothing.
     *
     * @param {boolean} visible Whether a conversation is underway.
     * @return {void}
     */
    toggleHeroTools(visible) {
        this.panel.querySelectorAll('[data-region="herotools"] button')
            .forEach((btn) => {
                btn.hidden = !visible;
            });
    }
};
