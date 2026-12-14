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
 * Menu item "Export conversation" (task48, feat14.AC13).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat and bound from
 * chat/header. The item is a link to export.php that the server renders
 * without a conversation (templates/panel_header.mustache, disabled); here it
 * gets the open conversation whenever the menu opens, and stays disabled
 * while there is none. The download is the browser's: export.php builds the
 * file from what is stored (no new AI request) and counts `export`.
 *
 * @module     block_elediaai_tutor/chat/export
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

export default {
    /**
     * Wire the export item of the menu, if the window has one.
     *
     * @return {void}
     */
    bindExport() {
        this.exportItem = this.headerMenu ? this.headerMenu.querySelector('[data-action="export"]') : null;
        if (!this.exportItem) {
            return;
        }
        this.exportBase = this.exportItem.getAttribute('href') || '';
        // Bootstrap announces the menu on the toggle, by mouse and by keyboard.
        if (this.menuButton) {
            this.menuButton.addEventListener('show.bs.dropdown', () => this.refreshExport());
            this.menuButton.addEventListener('click', () => this.refreshExport());
        }
        this.exportItem.addEventListener('click', (e) => {
            if (!this.refreshExport()) {
                e.preventDefault();
            }
        });
        this.refreshExport();
    },

    /**
     * Point the item at the open conversation, or disable it.
     *
     * @return {boolean} Whether there is a conversation to export.
     */
    refreshExport() {
        const item = this.exportItem;
        const threadid = parseInt(this.threadId || 0, 10) || 0;
        const ready = threadid > 0 && this.exportBase !== '';
        if (ready) {
            item.setAttribute('href', this.exportBase + '&threadid=' + threadid);
            item.classList.remove('disabled');
            item.removeAttribute('aria-disabled');
        } else {
            item.setAttribute('href', this.exportBase);
            item.classList.add('disabled');
            item.setAttribute('aria-disabled', 'true');
        }
        return ready;
    }
};
