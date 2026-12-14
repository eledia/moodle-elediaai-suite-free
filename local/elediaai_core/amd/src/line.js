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
 * Die Linie antwortet, wenn ein Schritt erledigt wird (#270).
 *
 * Moodle meldet das Abhaken eines Schritts (Knopf „Als erledigt markieren“)
 * als Ereignis `core_course:manualcompletiontoggled` am Dokument. Bis zum
 * naechsten Seitenaufruf blieb der Punkt in der Linie offen. Jetzt fuellt er
 * sich sofort, ein kurzer Puls in der Markenfarbe laeuft einmal nach aussen
 * (styles.css, `.eai-line__step--justdone`), und der Ring („hier geht es
 * weiter“) rueckt auf den naechsten offenen Schritt. Das ist eine Vorschau
 * der Regel von course_path; beim naechsten Seitenaufruf rechnet der Server.
 * Der zugaengliche Name des Punkts aendert sich mit.
 *
 * @module     local_elediaai_core/line
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import Pending from 'core/pending';

/** @var {string} Moodle's event, core_course/events manualCompletionToggled. */
const TOGGLED = 'core_course:manualcompletiontoggled';

const STATES = ['open', 'here', 'done'];

let started = false;

/**
 * The state of a step element.
 *
 * @param {HTMLElement} step The step.
 * @returns {string}
 */
const stateOf = (step) => STATES.find((state) => step.classList.contains(`eai-line__step--${state}`)) || 'open';

/**
 * Gives a step a new state, with its accessible name.
 *
 * @param {HTMLElement} step The step.
 * @param {string} state open | here | done.
 * @returns {Promise}
 */
const setState = (step, state) => {
    STATES.forEach((s) => step.classList.toggle(`eai-line__step--${s}`, s === state));
    const name = step.dataset.stepname;
    if (!name) {
        return Promise.resolve();
    }
    return getString(`path_step_${state}`, 'local_elediaai_core', name).then((label) => {
        step.setAttribute('aria-label', label);
        return label;
    });
};

/**
 * Applies a toggled completion to one line.
 *
 * @param {HTMLElement} line The line (`nav.eai-line`).
 * @param {string} cmid The course module.
 * @param {boolean} completed Whether it is now complete.
 * @returns {Promise[]}
 */
const apply = (line, cmid, completed) => {
    const steps = [...line.querySelectorAll('.eai-line__step[data-cmid]')];
    const step = steps.find((s) => s.dataset.cmid === String(cmid));
    if (!step || line.classList.contains('eai-line--untracked')) {
        return [];
    }
    const was = stateOf(step);
    const changes = [];
    if (completed && was !== 'done') {
        changes.push(setState(step, 'done'));
        step.classList.remove('eai-line__step--justdone');
        // Neu ansetzen, damit der Puls auch beim zweiten Mal laeuft.
        void step.offsetWidth;
        step.classList.add('eai-line__step--justdone');
        if (was === 'here') {
            const next = steps.slice(steps.indexOf(step) + 1).find((s) => stateOf(s) === 'open');
            if (next) {
                changes.push(setState(next, 'here'));
            }
        }
    } else if (!completed && was === 'done') {
        step.classList.remove('eai-line__step--justdone');
        const here = steps.find((s) => stateOf(s) === 'here');
        if (!here || steps.indexOf(here) > steps.indexOf(step)) {
            if (here) {
                changes.push(setState(here, 'open'));
            }
            changes.push(setState(step, 'here'));
        } else {
            changes.push(setState(step, 'open'));
        }
    }
    return changes;
};

/**
 * Listens for completed steps, once per page.
 */
export const init = () => {
    if (started) {
        return;
    }
    started = true;
    document.addEventListener(TOGGLED, (event) => {
        const detail = event.detail || {};
        if (!detail.cmid) {
            return;
        }
        const pending = new Pending('local_elediaai_core/line:toggled');
        const changes = [...document.querySelectorAll('.eai-line')]
            .flatMap((line) => apply(line, detail.cmid, !!detail.completed));
        Promise.all(changes).catch(() => null).finally(() => pending.resolve());
    });
};
