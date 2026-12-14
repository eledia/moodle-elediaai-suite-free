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
 * Die Zeile, Stufe 1: ein Feld fuer alles -- finden, oeffnen, den Tutor fragen.
 *
 * Oeffnet mit dem Ausloeser in der Leiste oder mit Cmd+K / Strg+K. Beim ersten
 * Oeffnen kommt einmal, was die Person finden kann
 * (local_elediaai_core_palette_index); danach filtert nur noch der Browser.
 *
 * Das Tastenkuerzel greift nicht, solange der Fokus in einem Formularfeld oder
 * einem Editor steht: dort gehoert Cmd+K dem Feld (in TinyMCE ist es "Link
 * einfuegen").
 *
 * Der Tutor ist keine Abhaengigkeit. Die Zeile fragt das Dokument, ob ein
 * Tutor bereit ist (`.elediaai-chat-root[data-tutor-ready]`), und reicht die
 * Frage als Ereignis `block_elediaai_tutor:ask` weiter. Der Tutor nimmt es an,
 * indem er preventDefault() ruft; dann laeuft die Frage dort den normalen Weg,
 * mit Datenschutzbestaetigung, Testsperre und Limits.
 *
 * @module     local_elediaai_core/palette
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';

/** @var {string} The event the tutor listens to. */
export const TUTOR_EVENT = 'block_elediaai_tutor:ask';

/** @var {string} A tutor on this page that has started and can take a question. */
const TUTOR_SELECTOR = '.elediaai-chat-root[data-region="elediaai_tutor"][data-tutor-ready]';

/** @var {string} Where a typed shortcut belongs to the field and not to the line. */
const EDITABLE = 'input, textarea, select, [contenteditable]:not([contenteditable="false"])';

/** @var {object} How many rows each group shows: [without query, with query]. */
const LIMITS = {steps: [5, 8], courses: [5, 6], actions: [8, 8]};

/** @var {object|null} The one running line. */
let line = null;

/**
 * A string of this plugin, preloaded with strings_for_js.
 *
 * @param {string} key String key.
 * @param {*} [a] Placeholder value.
 * @return {string}
 */
const str = (key, a) => M.util.get_string(key, 'local_elediaai_core', a);

/**
 * Lower case without accents, so "uber" finds "Ueber" and "Über".
 *
 * @param {string} text
 * @return {string}
 */
const fold = (text) => (text || '').toLocaleLowerCase()
    .normalize('NFD').replace(/[̀-ͯ]/g, '')
    .replace(/ß/g, 'ss');

/**
 * Whether a key press belongs to the element it happens in.
 *
 * @param {EventTarget} target
 * @return {boolean}
 */
const isEditable = (target) => {
    if (!(target instanceof Element)) {
        return false;
    }
    return target.isContentEditable || !!target.closest(EDITABLE);
};

/**
 * Where focus goes back to when the line closes.
 *
 * Meist der Ausloeser selbst. Oeffnet ein anderer Baustein die Zeile, indem
 * er den Ausloeser anklickt (`trigger.click()`, so das Feld auf "Heute"),
 * ist der Klick nicht echt und der Fokus steht noch auf diesem Baustein --
 * dorthin geht er zurueck. Bis 1.8.1 landete er in der Leiste.
 *
 * @param {Event} event The click.
 * @param {HTMLElement} trigger The trigger that received it.
 * @return {HTMLElement}
 */
const originOf = (event, trigger) => {
    const focused = document.activeElement;
    if (event.isTrusted || !(focused instanceof HTMLElement) || focused === document.body || trigger.contains(focused)) {
        return trigger;
    }
    return focused;
};

/**
 * The tutor that would take a question, or null.
 *
 * @return {HTMLElement|null}
 */
const findTutor = () => document.querySelector(TUTOR_SELECTOR);

/**
 * Rank entries against the query; every word must occur.
 *
 * @param {Array} entries Entries with a `haystack` and a `name`.
 * @param {string[]} words Folded query words.
 * @return {Array} Matching entries, best first, otherwise in their order.
 */
const rank = (entries, words) => {
    if (!words.length) {
        return entries.slice();
    }
    const scored = [];
    entries.forEach((entry, index) => {
        if (!words.every((word) => entry.haystack.includes(word))) {
            return;
        }
        const name = fold(entry.name);
        let score = 2;
        if (name.startsWith(words[0])) {
            score = 0;
        } else if (name.includes(' ' + words[0])) {
            score = 1;
        }
        scored.push({entry, score, index});
    });
    scored.sort((a, b) => a.score - b.score || a.index - b.index);
    return scored.map((item) => item.entry);
};

/**
 * The line on one page.
 */
class Line {
    /**
     * @param {HTMLDialogElement} dialog The dialog from local_elediaai_core/palette.
     * @param {object} config {courseid, colourmode}.
     */
    constructor(dialog, config) {
        this.dialog = dialog;
        this.config = config;
        this.input = dialog.querySelector('[data-region="eai-palette-input"]');
        this.list = dialog.querySelector('[data-region="eai-palette-list"]');
        this.message = dialog.querySelector('[data-region="eai-palette-message"]');
        this.status = dialog.querySelector('[data-region="eai-palette-status"]');
        this.tabhint = dialog.querySelector('[data-region="eai-palette-tabhint"]');
        this.data = null;
        this.loading = null;
        this.failed = false;
        this.options = [];
        this.active = -1;
        this.returnFocus = null;
        this.colourmode = null;
        this.announceTimer = 0;

        // Ans Ende von <body>: in der Leiste erbte der Dialog sonst deren
        // Regeln (Flex, Reihenfolge, Farben der Leiste).
        document.body.appendChild(dialog);

        this.bind();
        this.markShortcut();
        this.loadColourMode();
    }

    /**
     * Wire the trigger, the shortcut and the dialog.
     */
    bind() {
        document.addEventListener('click', (e) => {
            const trigger = e.target.closest('[data-action="eai-palette-open"]');
            if (trigger) {
                e.preventDefault();
                this.open(originOf(e, trigger));
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.defaultPrevented || e.altKey || e.shiftKey || !(e.metaKey || e.ctrlKey)) {
                return;
            }
            if (e.key !== 'k' && e.key !== 'K') {
                return;
            }
            if (this.dialog.open || isEditable(e.target)) {
                return;
            }
            e.preventDefault();
            this.open(null);
        });

        // Der Schliessen-Knopf der Touchgeraete (seit 1.8.2).
        this.dialog.addEventListener('click', (e) => {
            if (e.target.closest('[data-action="eai-palette-close"]')) {
                e.preventDefault();
                this.close();
            }
        });

        this.input.addEventListener('input', () => this.render());
        this.input.addEventListener('keydown', (e) => this.onKey(e));

        // Ein Klick neben den Kasten, auf den abgedunkelten Grund, schliesst.
        this.dialog.addEventListener('click', (e) => {
            if (e.target !== this.dialog) {
                return;
            }
            const box = this.dialog.getBoundingClientRect();
            const inside = e.clientX >= box.left && e.clientX <= box.right
                && e.clientY >= box.top && e.clientY <= box.bottom;
            if (!inside) {
                this.close();
            }
        });

        this.dialog.addEventListener('close', () => {
            const target = this.returnFocus;
            this.returnFocus = null;
            if (target && target.isConnected && typeof target.focus === 'function') {
                target.focus();
            }
        });

        this.list.addEventListener('mousedown', (e) => {
            // Der Fokus bleibt im Feld; sonst verliert die Listbox ihr Gegenueber.
            e.preventDefault();
        });
        this.list.addEventListener('click', (e) => {
            const option = e.target.closest('[role="option"]');
            if (option) {
                this.activate(Number(option.dataset.index));
            }
        });
        this.list.addEventListener('mousemove', (e) => {
            const option = e.target.closest('[role="option"]');
            if (option && Number(option.dataset.index) !== this.active) {
                this.select(Number(option.dataset.index), false);
            }
        });
    }

    /**
     * Show the platform's shortcut on the trigger.
     */
    markShortcut() {
        const platform = (navigator.userAgentData && navigator.userAgentData.platform) || navigator.platform || '';
        const mac = /mac|iphone|ipad/i.test(platform);
        document.querySelectorAll('[data-region="eai-palette-shortcut"]').forEach((kbd) => {
            kbd.textContent = str(mac ? 'palette_shortcut_mac' : 'palette_shortcut_other');
        });
    }

    /**
     * Load the theme's colour mode module, if the page has it.
     *
     * Weich: die Seite sagt, ob es das Modul gibt (palette::colourmode_available());
     * kommt es nicht oder fehlt ihm toggle(), gibt es die Aktion nicht.
     */
    loadColourMode() {
        if (!this.config.colourmode || typeof window.require !== 'function') {
            return;
        }
        window.require(['theme_elediaai/colourmode'], (module) => {
            if (module && typeof module.toggle === 'function') {
                this.colourmode = module;
            }
        }, () => {
            this.colourmode = null;
        });
    }

    /**
     * Whether the document is dark now.
     *
     * @return {boolean}
     */
    isDark() {
        if (this.colourmode && typeof this.colourmode.current === 'function') {
            const mode = this.colourmode.current();
            if (mode === 'dark' || mode === 'light') {
                return mode === 'dark';
            }
        }
        return document.documentElement.getAttribute('data-bs-theme') === 'dark';
    }

    /**
     * Open the line.
     *
     * @param {HTMLElement|null} trigger The button that opened it, if any.
     */
    open(trigger) {
        if (this.dialog.open) {
            return;
        }
        this.returnFocus = trigger || document.activeElement;
        this.input.value = '';
        this.dialog.showModal();
        this.input.focus();
        this.render();
        this.load();
    }

    /**
     * Close the line; focus goes back where it came from.
     */
    close() {
        if (this.dialog.open) {
            this.dialog.close();
        }
    }

    /**
     * Fetch the index once.
     */
    load() {
        if (this.data || this.loading) {
            return;
        }
        const pending = new Pending('local_elediaai_core/palette:load');
        this.failed = false;
        // Ajax.call() liefert ein jQuery-Promise; ohne die Huelle fehlte
        // finally(), der Aufruf warf, und die Zeile blieb leer.
        this.loading = Promise.resolve(Ajax.call([{
            methodname: 'local_elediaai_core_palette_index',
            args: {courseid: this.config.courseid || 0},
        }])[0]).then((data) => {
            this.data = this.prepare(data);
            return data;
        }).catch(() => {
            this.failed = true;
        }).finally(() => {
            this.loading = null;
            if (this.dialog.open) {
                this.render();
            }
            pending.resolve();
        });
    }

    /**
     * Give every entry what the filter needs.
     *
     * @param {object} data Result of the external function.
     * @return {object}
     */
    prepare(data) {
        const steps = data.steps.map((step) => ({
            kind: 'step', icon: 'step', name: step.name,
            hint: [step.modlabel, step.chapter].filter(Boolean).join(' · '),
            url: step.url,
            haystack: fold([step.name, step.modlabel, step.chapter].join(' ')),
        }));
        const courses = data.courses.map((course) => ({
            kind: 'course', icon: 'course', name: course.name,
            hint: course.hint && course.hint !== course.name ? course.hint : str('palette_course_hint'),
            url: course.url,
            haystack: fold([course.name, course.hint].join(' ')),
        }));
        const actions = data.actions.map((action) => ({
            kind: 'action', icon: action.key, name: action.label, hint: action.hint, url: action.url,
            haystack: fold([action.label, action.hint].join(' ')),
        }));
        return {coursename: data.coursename, steps, courses, actions};
    }

    /**
     * The actions, with the colour mode when the theme offers it.
     *
     * @return {Array}
     */
    actions() {
        const actions = this.data ? this.data.actions.slice() : [];
        if (this.colourmode) {
            const dark = this.isDark();
            const name = str(dark ? 'palette_action_light' : 'palette_action_dark');
            const hint = str('palette_hint_colourmode');
            actions.push({
                kind: 'colourmode', icon: dark ? 'light' : 'dark', name, hint,
                haystack: fold(name + ' ' + hint + ' dark light dunkel hell modus mode'),
            });
        }
        return actions;
    }

    /**
     * Build the groups for the current query and draw them.
     */
    render() {
        const query = this.input.value.trim();
        const words = fold(query).split(/\s+/).filter(Boolean);
        const pick = query === '' ? 0 : 1;
        const groups = [];

        if (this.data) {
            const steps = rank(this.data.steps, words).slice(0, LIMITS.steps[pick]);
            if (steps.length) {
                groups.push({label: str('palette_group_course'), entries: steps});
            }
            const courses = rank(this.data.courses, words).slice(0, LIMITS.courses[pick]);
            if (courses.length) {
                groups.push({label: str('palette_group_courses'), entries: courses});
            }
        }

        const tutor = query !== '' ? findTutor() : null;
        if (tutor) {
            groups.push({
                label: tutor.dataset.tutorName || str('palette_group_tutor'),
                tutor: true,
                entries: [{
                    kind: 'tutor', icon: 'tutor', question: query,
                    name: str('palette_tutor_ask', query),
                    hint: str(tutor.dataset.tutorGrounded === '1' ? 'palette_tutor_hint_course' : 'palette_tutor_hint_site'),
                    logo: tutor.dataset.tutorLogo || '',
                }],
            });
        }
        this.tabhint.hidden = !tutor;

        const actions = rank(this.actions(), words).slice(0, LIMITS.actions[pick]);
        if (actions.length) {
            groups.push({label: str('palette_group_actions'), entries: actions});
        }

        this.draw(groups, query);
    }

    /**
     * Draw groups into the listbox.
     *
     * @param {Array} groups Groups with label and entries.
     * @param {string} query The query as typed.
     */
    draw(groups, query) {
        this.list.replaceChildren();
        this.options = [];
        let firsttutor = -1;
        let firstfind = -1;

        groups.forEach((group, g) => {
            const node = document.createElement('div');
            node.setAttribute('role', 'group');
            node.setAttribute('aria-labelledby', 'eai-palette-group-' + g);
            node.className = 'eai-palette__group' + (group.tutor ? ' eai-palette__group--tutor' : '');
            const label = document.createElement('div');
            label.className = 'eai-palette__label';
            label.id = 'eai-palette-group-' + g;
            label.setAttribute('role', 'presentation');
            label.textContent = group.label;
            node.appendChild(label);

            group.entries.forEach((entry) => {
                const index = this.options.length;
                if (entry.kind === 'tutor' && firsttutor < 0) {
                    firsttutor = index;
                } else if (entry.kind !== 'tutor' && entry.kind !== 'action' && entry.kind !== 'colourmode' && firstfind < 0) {
                    firstfind = index;
                }
                this.options.push(entry);
                node.appendChild(this.option(entry, index));
            });
            this.list.appendChild(node);
        });

        this.drawMessage(query);
        // Getippt: der erste Fund, sonst der Tutor, sonst die erste Aktion.
        let start = 0;
        if (query !== '') {
            start = firstfind >= 0 ? firstfind : (firsttutor >= 0 ? firsttutor : 0);
        }
        this.select(this.options.length ? start : -1, true);
        this.announce(query);
    }

    /**
     * One option row.
     *
     * @param {object} entry The entry.
     * @param {number} index Its place among all options.
     * @return {HTMLElement}
     */
    option(entry, index) {
        const row = document.createElement('div');
        row.setAttribute('role', 'option');
        row.setAttribute('aria-selected', 'false');
        row.id = 'eai-palette-option-' + index;
        row.dataset.index = String(index);
        row.className = 'eai-palette__option eai-palette__option--' + entry.kind;

        const icon = document.createElement('span');
        icon.className = 'eai-palette__icon';
        icon.setAttribute('aria-hidden', 'true');
        if (entry.logo) {
            const img = document.createElement('img');
            img.src = entry.logo;
            img.alt = '';
            img.width = 28;
            img.height = 28;
            icon.appendChild(img);
        } else {
            const template = this.dialog.querySelector('template[data-icon="' + entry.icon + '"]')
                || this.dialog.querySelector('template[data-icon="step"]');
            icon.appendChild(template.content.cloneNode(true));
        }
        row.appendChild(icon);

        const text = document.createElement('span');
        text.className = 'eai-palette__text';
        const name = document.createElement('span');
        name.className = 'eai-palette__name';
        name.textContent = entry.name;
        text.appendChild(name);
        if (entry.hint) {
            const hint = document.createElement('span');
            hint.className = 'eai-palette__hint';
            hint.textContent = entry.hint;
            text.appendChild(hint);
        }
        row.appendChild(text);

        const kbd = document.createElement('kbd');
        kbd.className = 'eai-palette__enter';
        kbd.setAttribute('aria-hidden', 'true');
        kbd.textContent = entry.kind === 'tutor' ? '⇥' : '↵';
        row.appendChild(kbd);

        return row;
    }

    /**
     * Loading, failure, the empty field and "nothing found".
     *
     * @param {string} query The query as typed.
     */
    drawMessage(query) {
        let text = '';
        if (this.loading && !this.data) {
            text = str('palette_loading');
        } else if (this.failed) {
            text = str('palette_error');
        } else if (query !== '' && !this.options.some((entry) => entry.kind !== 'tutor')) {
            text = str('palette_nothing', query);
        } else if (query === '') {
            text = str('palette_empty_hint');
        }
        this.message.textContent = text;
        this.message.hidden = text === '';
        this.message.classList.toggle('eai-palette__message--nothing', query !== '' && text !== '');
    }

    /**
     * Mark an option as the active one.
     *
     * @param {number} index Option index, -1 for none.
     * @param {boolean} scroll Whether to bring it into view.
     */
    select(index, scroll) {
        this.active = index;
        this.list.querySelectorAll('[role="option"]').forEach((row) => {
            const on = Number(row.dataset.index) === index;
            row.setAttribute('aria-selected', on ? 'true' : 'false');
            if (on && scroll && typeof row.scrollIntoView === 'function') {
                row.scrollIntoView({block: 'nearest'});
            }
        });
        if (index >= 0) {
            this.input.setAttribute('aria-activedescendant', 'eai-palette-option-' + index);
        } else {
            this.input.removeAttribute('aria-activedescendant');
        }
    }

    /**
     * Say how many results there are, once typing pauses.
     *
     * @param {string} query The query as typed.
     */
    announce(query) {
        window.clearTimeout(this.announceTimer);
        if (query === '' || (this.loading && !this.data)) {
            this.status.textContent = '';
            return;
        }
        const count = this.options.filter((entry) => entry.kind !== 'tutor').length;
        this.announceTimer = window.setTimeout(() => {
            let key = 'palette_count_many';
            if (count === 0) {
                key = 'palette_count_none';
            } else if (count === 1) {
                key = 'palette_count_one';
            }
            this.status.textContent = str(key, count);
        }, 450);
    }

    /**
     * Keys in the field.
     *
     * @param {KeyboardEvent} e
     */
    onKey(e) {
        const count = this.options.length;
        switch (e.key) {
            case 'ArrowDown':
                e.preventDefault();
                if (count) {
                    this.select((this.active + 1) % count, true);
                }
                break;
            case 'ArrowUp':
                e.preventDefault();
                if (count) {
                    this.select((this.active - 1 + count) % count, true);
                }
                break;
            case 'Enter':
                if (e.isComposing) {
                    return;
                }
                e.preventDefault();
                if (this.active >= 0) {
                    this.activate(this.active);
                }
                break;
            case 'Tab': {
                // Der Dialog hat nur dieses eine Feld: Tab verliesse ihn. Mit
                // einer Frage im Feld und einem Tutor auf der Seite fragt Tab
                // den Tutor (wie im Mockup), sonst bleibt der Fokus hier.
                e.preventDefault();
                const tutor = this.options.findIndex((entry) => entry.kind === 'tutor');
                if (!e.shiftKey && tutor >= 0) {
                    this.activate(tutor);
                }
                break;
            }
            default:
                break;
        }
    }

    /**
     * Do what an option says.
     *
     * @param {number} index Option index.
     */
    activate(index) {
        const entry = this.options[index];
        if (!entry) {
            return;
        }
        if (entry.kind === 'tutor') {
            this.askTutor(entry.question);
            return;
        }
        if (entry.kind === 'colourmode') {
            this.close();
            try {
                Promise.resolve(this.colourmode.toggle()).catch(Notification.exception);
            } catch (error) {
                Notification.exception(error);
            }
            return;
        }
        if (entry.url) {
            // Nicht zurueck zum Ausloeser: die Seite wechselt.
            this.returnFocus = null;
            this.close();
            window.location.assign(entry.url);
        }
    }

    /**
     * Hand the question to the tutor on this page.
     *
     * @param {string} question What the person typed.
     */
    askTutor(question) {
        this.close();
        const event = new CustomEvent(TUTOR_EVENT, {detail: {question}, cancelable: true});
        document.dispatchEvent(event);
        if (!event.defaultPrevented) {
            Notification.addNotification({message: str('palette_tutor_failed'), type: 'warning'});
        }
    }
}

/**
 * Start the line on this page.
 *
 * @param {object} config {courseid: number, colourmode: boolean}
 */
export const init = (config) => {
    if (line) {
        return;
    }
    const dialog = document.querySelector('[data-region="eai-palette"]');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }
    line = new Line(dialog, config || {});
};
