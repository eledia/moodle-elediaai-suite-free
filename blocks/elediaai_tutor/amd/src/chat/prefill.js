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
 * The question a hint of the pilot put into the field (task59, feat16.AC07).
 *
 * A hint links to open.php, which keeps the question for the block instance in
 * the session and sends the person to the course page with the mark
 * `#elediaai-tutor-<blockinstanceid>-prefill`. widget::render() hands the
 * question over once (`prefill` in the configuration) and forgets it. Here it
 * goes into the field, nothing is sent: the person reads it, changes it or
 * sends it. The mark comes off the address, so reloading does not repeat it.
 *
 * @module     block_elediaai_tutor/chat/prefill
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {RegExp} The mark of a hint's link: #elediaai-tutor-<blockinstanceid>-prefill. */
const PREFILL_FRAGMENT = /^#elediaai-tutor-(\d+)-prefill$/;

/**
 * Put the prepared question into the tutor's field, without sending it.
 *
 * @param {object} chat The tutor controller (TutorChat).
 * @return {boolean} Whether a question was put into the field; the caller then opens the tutor.
 */
export const takePrefill = (chat) => {
    const match = PREFILL_FRAGMENT.exec(window.location.hash || '');
    if (match && parseInt(match[1], 10) === (parseInt(chat.config.blockinstanceid, 10) || 0)) {
        try {
            window.history.replaceState(window.history.state, '', window.location.pathname + window.location.search);
        } catch (e) {
            // Without the history API the mark stays; it does nothing on its own.
        }
    }
    const question = typeof chat.config.prefill === 'string' ? chat.config.prefill.trim() : '';
    if (!question || !chat.input) {
        return false;
    }
    chat.input.value = question;
    chat.autoGrow();
    // The counter and the send button follow the field as they do when typing.
    chat.input.dispatchEvent(new Event('input', {bubbles: true}));
    return true;
};
