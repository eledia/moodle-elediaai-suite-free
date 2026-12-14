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
 * The head of the tutor window: menu "More actions" (task36, feat13.AC01).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. The menu is a
 * Bootstrap dropdown (templates/panel_header.mustache); Moodle's Bootstrap
 * opens it, moves through it with the arrow keys and closes it with Escape,
 * returning the focus to the menu button. What is left here:
 *
 * Escape that closes the menu does not also close the window: Bootstrap
 * handles the key in the capture phase on document/body and stops it when
 * the menu was open, so the window's own Escape handlers never see it.
 *
 * - A chosen item first hands the focus to the menu button: the item
 *   disappears with the menu, and a dialog it opens gives the focus back to
 *   whatever had it.
 * - "Enlarge" is a menu item with visible text, so it changes its text
 *   instead of an icon and carries no aria-pressed (not allowed on
 *   role="menuitem").
 * - "Export conversation" is a link to the open conversation's file
 *   (chat/export).
 *
 * @module     block_elediaai_tutor/chat/header
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** @var {string[]} The actions that live in the menu. */
const MENU_ACTIONS = ['history', 'privacy', 'memory', 'export', 'expand'];

export default {
    /**
     * Wire the menu "More actions", if this window has one.
     *
     * @return {void}
     */
    bindHeaderMenu() {
        this.headerMenu = this.panel.querySelector('[data-region="actions-menu"]');
        if (!this.headerMenu) {
            return;
        }
        this.menuButton = this.headerMenu.querySelector('[data-bs-toggle="dropdown"], [data-toggle="dropdown"]');
        // Before the panel's own click handler runs the action: the item
        // disappears with the menu, so the focus moves to the menu button,
        // and a dialog or the enlarged view returns it there.
        this.headerMenu.addEventListener('click', (e) => {
            const item = e.target.closest('[data-action]');
            this.leaveMenu(item);
        });
        // "Export conversation" (chat/export, task48).
        this.bindExport();
    },

    /**
     * Whether an action was chosen from the menu.
     *
     * @param {HTMLElement} el The clicked element.
     * @return {boolean}
     */
    isMenuItem(el) {
        return !!(el && this.headerMenu && this.headerMenu.contains(el)
            && MENU_ACTIONS.indexOf(el.getAttribute('data-action')) !== -1);
    },

    /**
     * Give the focus to the menu button before a chosen item disappears.
     *
     * @param {HTMLElement} el The chosen item.
     * @return {void}
     */
    leaveMenu(el) {
        if (this.isMenuItem(el) && this.menuButton) {
            this.menuButton.focus();
        }
    },

    /**
     * Keep the "Enlarge" item's text in step with the view.
     *
     * Replaces the engine's version for this placement: the engine's sets
     * aria-pressed and swaps an icon, which fit an icon button in the head
     * but not a menu item with visible text (feat13.AC07).
     *
     * @return {void}
     */
    updateExpandButton() {
        const button = this.expandButton;
        if (!button) {
            return;
        }
        const label = this.expanded ? button.dataset.labelCollapse : button.dataset.labelExpand;
        const text = button.querySelector('[data-region="expand-label"]');
        if (text && label) {
            text.textContent = label;
        }
    }
};
