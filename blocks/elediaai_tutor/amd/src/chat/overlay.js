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
 * Overlay display modes of the tutor chat: open, close, reveal (task31);
 * the docked display as a sidebar at the edge (task38) that changes between
 * beside the content and over it with the window, and gives way to Boost's
 * block drawer (task39).
 *
 * Mixed into TutorChat.prototype by block_elediaai_tutor/chat. The method
 * names are the ones the engine base class and the tutor call, so the
 * overrides of local_elediaai_chatengine/chat_panel keep applying.
 *
 * @module     block_elediaai_tutor/chat/overlay
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from 'core/pending';
import Drawers from 'theme_boost/drawers';
import {isSmall} from 'core/pagehelpers';
import {ChatPanel} from 'local_elediaai_chatengine/chat_panel';

/** @var {string} From this width the docked tutor stands beside the content (task38). */
const SIDEBAR_BESIDE = '(min-width: 1200px)';

/**
 * @var {string} Boost's block drawer at the end edge. Found by its page state
 * rather than its id, so a Boost child theme with its own ids (theme_elediaai)
 * is covered too; the course index (show-drawer-left) is never touched.
 */
const BLOCK_DRAWER = '[data-region="fixed-drawer"][data-state="show-drawer-right"]';

/** @var {number} Boost's drawers move in 0.3 s; focus waits for that (theme_boost/drawers). */
const DRAWER_MOTION = 350;

/**
 * @var {string} Fixed bars at the top the sidebar starts below (#324): Boost's
 * navigation bar, in Boost Union also the smart menu bar above it. Measured:
 * Boost's --navbar-height is a SCSS constant and knows no second bar.
 */
const TOP_BARS = '.navbar.fixed-top';

/** @var {string[]} Themes that place the sidebar themselves (theme_elediaai: below its status bar, task71). */
const OWN_TOP_THEMES = ['elediaai'];

export default {
    /**
     * Hide the empty Moodle block shell when the launcher is a floating button.
     *
     * @return {void}
     */
    hideFabBlockShell() {
        if (this.config.editing) {
            return;
        }
        const shell = this.root.closest('.block_elediaai_tutor, [data-block="elediaai_tutor"]');
        if (shell) {
            shell.classList.add('elediaai-chat-fab-shell-hidden');
            shell.setAttribute('aria-hidden', 'true');
        }
    },

    /**
     * @return {boolean} Whether the panel uses an overlay display mode.
     */
    isOverlay() {
        return this.config.displaymode !== 'embedded';
    },

    /**
     * Whether the docked tutor stands beside the content as a sidebar (task38).
     *
     * From 1200 px the docked display is a sidebar at the edge and the page
     * content moves aside, as with Moodle's drawers; narrower it lies over the
     * content like a drawer.
     *
     * @return {boolean}
     */
    isSidebarBeside() {
        return this.config.displaymode === 'docked' && !!window.matchMedia
            && window.matchMedia(SIDEBAR_BESIDE).matches;
    },

    /**
     * An open overlay is modal just as the enlarged view is.
     *
     * The overlay already kept Tab inside itself; saying so here is what lets
     * the engine announce it as a dialog and hold Moodle's focus lock for it.
     * The sidebar beside the content is not modal: the page next to it stays
     * usable, like a page beside an open Moodle drawer (task38).
     *
     * @return {boolean}
     */
    isModal() {
        return this.expanded || (this.isOverlay() && !this.isHidden() && !this.isSidebarBeside());
    },

    /**
     * Make room for the sidebar beside the content, or give it back (task38).
     *
     * The body class moves the page aside in the stylesheet (§2); the width
     * travels as --eat-sidebar-width, measured from the open panel, because
     * the width setting is a token on the panel the page cannot read.
     *
     * Moodle's modals stack above every visible [role=dialog] and
     * .moodle-has-zindex element. As a region the sidebar is no dialog, so it
     * carries the class: dialogs opened from it (privacy, memory, delete)
     * then lie above the sidebar, not beneath it.
     *
     * @param {boolean} open Whether the sidebar is open.
     * @return {void}
     */
    syncSidebar(open) {
        const beside = open && this.isSidebarBeside();
        this.panel.classList.toggle('moodle-has-zindex', beside);
        document.body.classList.toggle('eat-sidebar-open', beside);
        if (beside) {
            document.body.style.setProperty('--eat-sidebar-width',
                Math.round(this.panel.getBoundingClientRect().width) + 'px');
        } else {
            document.body.style.removeProperty('--eat-sidebar-width');
        }
        this.syncSidebarTop(open);
    },

    /**
     * The lower edge of the fixed bars at the top of the window, in px (#324).
     *
     * Counts every visible `.navbar.fixed-top` that sits in the upper half of
     * the window, so stacked bars (Boost Union's smart menu bar above the
     * navigation bar) add up and a bar moved to the bottom does not. 0 when
     * there is none, or under a theme that places the sidebar itself.
     *
     * @return {number}
     */
    measureTopBars() {
        const cfg = window.M && window.M.cfg;
        if (cfg && OWN_TOP_THEMES.includes(cfg.theme)) {
            return 0;
        }
        const limit = window.innerHeight / 2;
        let bottom = 0;
        document.querySelectorAll(TOP_BARS).forEach((bar) => {
            if (this.panel.contains(bar) || !bar.getClientRects().length) {
                return;
            }
            // Absolute counts too: Moodle sets .fixed-top absolute on Behat
            // sites (theme_boost debug.scss), the bar still stands at the top.
            const style = window.getComputedStyle(bar);
            if ((style.position !== 'fixed' && style.position !== 'absolute') || style.visibility === 'hidden') {
                return;
            }
            const rect = bar.getBoundingClientRect();
            if (rect.height > 0 && rect.bottom > bottom && rect.bottom <= limit) {
                bottom = rect.bottom;
            }
        });
        return Math.ceil(bottom);
    },

    /**
     * Let the docked tutor start below the fixed navigation bar (#324).
     *
     * The sidebar runs from the lower edge of the bar to the bottom of the
     * window instead of lying over the user menu, the search and the other
     * controls in the bar. The value travels as --eat-sidebar-top on the
     * panel (§2); the body class tells the stylesheet that the bar stays
     * full width above the sidebar from 1200 px, like above Boost's drawers.
     *
     * @param {boolean} open Whether the docked tutor is open.
     * @return {void}
     */
    syncSidebarTop(open) {
        const top = open && this.config.displaymode === 'docked' ? this.measureTopBars() : 0;
        if (top > 0) {
            this.panel.style.setProperty('--eat-sidebar-top', top + 'px');
        } else {
            this.panel.style.removeProperty('--eat-sidebar-top');
        }
        document.body.classList.toggle('eat-sidebar-below-navbar', top > 0);
    },

    /**
     * Hold the page behind the docked drawer, or let it go (task39).
     *
     * Below 1200 px the docked tutor is a drawer over the content: the page
     * behind it is inert and does not scroll, as behind Boost's own drawers
     * on a narrow screen. Only the nodes set here are released again; the
     * enlarged view keeps its own list in the engine.
     *
     * @return {void}
     */
    syncDrawerInert() {
        const want = this.config.displaymode === 'docked' && !this.expanded
            && !this.isHidden() && !this.isSidebarBeside();
        if (want && !this.drawerInert) {
            this.drawerInert = Array.from(document.body.children).filter((node) => node !== this.panel
                && node !== this.backdrop && node.tagName !== 'SCRIPT' && !node.hasAttribute('inert'));
            this.drawerInert.forEach((node) => node.setAttribute('inert', ''));
        } else if (!want && this.drawerInert) {
            this.drawerInert.forEach((node) => node.removeAttribute('inert'));
            this.drawerInert = null;
        }
        if (this.config.displaymode === 'docked') {
            document.body.classList.toggle('elediaai-chat-noscroll', want);
        }
    },

    /**
     * Follow the window across 1200 px while the tutor is open (task39).
     *
     * Beside and over the content are two looks of the same panel: the
     * conversation, the text being typed and the scroll position stay; only
     * the modality, the room for the page and the block drawer follow. A
     * focus inside the panel stays where it was, even though Moodle's focus
     * lock moves to the first control when it takes hold.
     *
     * @return {void}
     */
    relayout() {
        if (this.isHidden() || this.expanded) {
            return;
        }
        const focus = document.activeElement;
        this.syncSidebar(true);
        this.setBlockDrawerAside();
        this.syncDrawerInert();
        this.updateDialogRole();
        this.syncFocusLock();
        if (focus && this.panel.contains(focus) && document.activeElement !== focus) {
            focus.focus();
        }
    },

    /**
     * Watch the breakpoint and Boost's block drawer, once per tutor (task39).
     *
     * @return {void}
     */
    watchSidebar() {
        if (this.sidebarWatched || this.config.displaymode !== 'docked') {
            return;
        }
        this.sidebarWatched = true;
        if (window.matchMedia) {
            window.matchMedia(SIDEBAR_BESIDE).addEventListener('change', () => this.relayout());
        }
        // The bars at the top can change their height with the window (Boost
        // Union shows its smart menu bar from a breakpoint on): measured
        // again, at most once a frame (#324).
        let frame = 0;
        window.addEventListener('resize', () => {
            if (frame || this.isHidden()) {
                return;
            }
            const pending = new Pending('block_elediaai_tutor/sidebartop');
            frame = window.requestAnimationFrame(() => {
                frame = 0;
                if (!this.isHidden()) {
                    this.syncSidebarTop(true);
                }
                pending.resolve();
            });
        });
        // Somebody opens the block drawer beside the open sidebar: it would lie
        // under the sidebar, so the sidebar makes way, as Boost's drawers do
        // for each other. The drawer keeps the focus Boost gives it.
        document.addEventListener(Drawers.eventTypes.drawerShown, (e) => {
            if (!this.isHidden() && this.isSidebarBeside() && e.target.matches && e.target.matches(BLOCK_DRAWER)) {
                this.asideDrawer = null;
                this.close({keepFocus: true});
            }
        });
    },

    /**
     * Close Boost's open block drawer while the sidebar stands beside the content (task39).
     *
     * Through the drawer API, so Boost keeps its own state; the stored
     * preference is left alone, because the person did not close the drawer.
     *
     * @return {void}
     */
    setBlockDrawerAside() {
        const drawer = document.querySelector(BLOCK_DRAWER + '.show');
        if (this.asideDrawer || !drawer || !this.isSidebarBeside()) {
            return;
        }
        this.asideDrawer = drawer;
        Drawers.getDrawerInstanceForNode(drawer).closeDrawer({focusOnOpenButton: false, updatePreferences: false});
    },

    /**
     * Give the block drawer back and say where the focus goes (task39).
     *
     * The drawer the sidebar closed opens again, unless the window has become
     * so narrow that Boost would lay it over the page. A launcher inside that
     * drawer is not where the focus can go back to while the drawer moves, so
     * the focus goes to the drawer's own toggle: its close button when it is
     * open again, the button that opens it when not.
     *
     * @param {HTMLElement|null} back The element focus would return to.
     * @return {HTMLElement|null} The element focus returns to.
     */
    restoreBlockDrawer(back) {
        const drawer = this.asideDrawer;
        this.asideDrawer = null;
        if (!drawer || !document.contains(drawer)) {
            return back;
        }
        const reopen = !isSmall();
        if (reopen) {
            Drawers.getDrawerInstanceForNode(drawer).openDrawer({focusOnCloseButton: false, setUserPref: false});
        }
        if (!back || !drawer.contains(back)) {
            return back;
        }
        const toggle = reopen
            ? drawer.querySelector('[data-toggler="drawers"][data-action="closedrawer"]')
            : document.querySelector('[data-toggler="drawers"][data-action="toggle"][data-target="' + drawer.id + '"]');
        return toggle || back;
    },

    /**
     * Open the panel (overlay modes). Portals it to document.body so it cannot
     * be clipped by block-container overflow or z-index, then traps focus.
     *
     * @return {void}
     */
    open() {
        if (!this.isOverlay()) {
            return;
        }
        if (this.isHidden()) {
            this.countUsage('open');
        }
        this.watchSidebar();
        this.previousFocus = document.activeElement;
        if (this.panel.parentNode !== document.body) {
            document.body.appendChild(this.panel);
        }
        this.panel.classList.add('elediaai-chat-' + this.config.displaymode);
        this.panel.removeAttribute('hidden');
        if (this.backdrop && this.config.displaymode === 'modal') {
            this.backdrop.removeAttribute('hidden');
        }
        document.body.classList.toggle('elediaai-chat-noscroll',
            this.config.displaymode === 'fullscreen' || this.config.displaymode === 'modal');
        this.setBlockDrawerAside();
        this.syncSidebar(true);
        this.syncDrawerInert();
        if (this.launch) {
            this.launch.setAttribute('aria-expanded', 'true');
        }
        this.updateDialogRole();
        // Takes the focus lock over from a Boost drawer the launcher may sit
        // in; without it the panel could not be reached by keyboard on a
        // narrow screen (see ChatPanel#syncFocusLock).
        this.syncFocusLock();
        window.setTimeout(() => this.input && this.input.focus(), 50);
    },

    /**
     * Close the panel (overlay modes) and restore focus.
     *
     * @param {object} [options]
     * @param {boolean} [options.keepFocus] Leave the focus where it is (another drawer took it).
     * @return {void}
     */
    close({keepFocus = false} = {}) {
        if (!this.isOverlay()) {
            return;
        }
        if (this.expanded) {
            this.shrink();
        }
        // The window opens again on the conversation, with the focus in the
        // composer; a history view left open would hide the field the focus
        // goes to (task41).
        this.hideHistory();
        this.panel.setAttribute('hidden', 'hidden');
        if (this.backdrop) {
            this.backdrop.setAttribute('hidden', 'hidden');
        }
        document.body.classList.remove('elediaai-chat-noscroll');
        this.syncSidebar(false);
        this.syncDrawerInert();
        this.updateDialogRole();
        // Released before focus returns to the launcher, which the lock would
        // otherwise pull straight back into the panel.
        this.syncFocusLock();
        const launch = this.launch;
        if (launch) {
            launch.setAttribute('aria-expanded', 'false');
        }
        const back = this.restoreBlockDrawer(this.previousFocus);
        if (keepFocus || !back || typeof back.focus !== 'function') {
            return;
        }
        if (back === this.previousFocus) {
            back.focus();
            return;
        }
        // The drawer's toggle becomes focusable once the drawer has moved.
        const pending = new Pending('block_elediaai_tutor/close');
        window.setTimeout(() => {
            back.focus();
            pending.resolve();
        }, DRAWER_MOTION);
    },

    /**
     * Leave the enlarged view; a docked drawer below 1200 px holds the page again.
     *
     * @return {void}
     */
    shrink() {
        ChatPanel.prototype.shrink.call(this);
        if (this.isOverlay() && !this.isHidden()) {
            this.syncSidebar(true);
            this.syncDrawerInert();
        }
    },

    /**
     * Bring the tutor into view, open, with the focus in the composer (#297).
     *
     * Was "oeffnen" heisst, haengt an der Darstellung: in den ueberlagernden
     * Modi das Fenster; eingebettet die Blockschublade, wenn der Block in
     * einer geschlossenen sitzt (ueber ihren eigenen Schalter, damit Boost
     * Zustand und Fokus selbst verwaltet), dann in den Blick holen. Fehlt die
     * Datenschutzbestaetigung, geht der Fokus auf sie statt ins gesperrte Feld.
     *
     * @return {boolean} Whether there was a panel to reveal.
     */
    reveal() {
        if (!this.panel || !this.input) {
            return false;
        }
        if (this.isOverlay()) {
            if (this.isHidden()) {
                this.open();
            }
        } else {
            const drawer = this.root.closest('[data-region="fixed-drawer"]');
            if (drawer && drawer.id && !drawer.classList.contains('show')) {
                const toggle = document.querySelector(
                    '[data-toggler="drawers"][data-action="toggle"][data-target="' + drawer.id + '"]');
                if (toggle) {
                    toggle.click();
                }
            }
            if (typeof this.panel.scrollIntoView === 'function') {
                this.panel.scrollIntoView({block: 'nearest'});
            }
        }
        // Nach der Schubladen-Bewegung: Boost setzt den Fokus beim Oeffnen auf
        // seinen Schliessen-Knopf. Als laufend gemeldet, damit Behat und andere
        // Warter erst danach pruefen.
        const pending = new Pending('block_elediaai_tutor/reveal');
        window.setTimeout(() => {
            this.focusComposer();
            pending.resolve();
        }, 350);
        return true;
    },

    /**
     * Focus the composer, or the consent checkbox while sending is locked.
     *
     * @return {void}
     */
    focusComposer() {
        if (this.input && !this.input.disabled) {
            this.input.focus();
            return;
        }
        const consent = this.panel.querySelector('[data-region="consent-checkbox"]');
        if (consent) {
            consent.focus();
        }
    }
};
