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
 * Switches a feature on or off from its dashboard tile, without a reload.
 *
 * The page works without this module: every switch is a small form that posts
 * to index.php, which writes the value and comes back to the same filtered
 * view. What the module adds is that the tile changes where it stands. It
 * catches the submit, calls local_elediaai_core_set_feature_enabled, and on
 * success redraws the tile (dimmed or active, aria-checked, whether its title
 * is a link) and says so in a toast. On failure the tile goes back to the state it
 * had and the error is shown.
 *
 * It does not touch what feature_filter decides: that module hides and shows
 * whole tiles, this one only changes what is inside them.
 *
 * @module     local_elediaai_core/feature_switch
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';
import {add as addToast} from 'core/toast';
import {getString} from 'core/str';

const SELECTORS = {
    form: '[data-region="feature-switch-form"]',
    button: '[data-region="feature-switch"]',
    target: '[data-region="feature-switch-target"]',
    card: '[data-feature-id]',
    offKicker: '[data-region="feature-off"]',
    link: '.lh-ai-suite-card__link',
};

/** @var {string} Modifier of a switched-off card, as feature_grid::CARD_OFF. */
const CARD_OFF = 'lh-ai-suite-card--off';

/** @var {string} Modifier of a card that opens a tool, as feature_grid::CARD_OPENS. */
const CARD_OPENS = 'lh-ai-suite-card--opens';

/**
 * Draw a tile in the given state.
 *
 * @param {HTMLElement} card The tile.
 * @param {HTMLFormElement} form Its switch form.
 * @param {boolean} enabled Whether the feature is on.
 */
const applyState = (card, form, enabled) => {
    card.classList.toggle(CARD_OFF, !enabled);

    const button = form.querySelector(SELECTORS.button);
    button.setAttribute('aria-checked', enabled ? 'true' : 'false');

    // The form posts the state it would switch to, so a later submit without
    // the module -- or after an error -- still means the right thing.
    form.querySelector(SELECTORS.target).value = enabled ? '0' : '1';

    const kicker = card.querySelector(SELECTORS.offKicker);
    if (kicker) {
        kicker.hidden = enabled;
    }

    // A switched-off feature's pages refuse the visitor, so its title must
    // not lead there -- and must not look as if it did. Without href the <a>
    // is no link any more; the card loses its "opens" look with the modifier.
    // feature_grid::render_title() draws the same two states on a reload.
    // A card without a destination has no data-href-on and stays as it is.
    const link = card.querySelector(SELECTORS.link);
    if (link && link.dataset.hrefOn) {
        if (enabled) {
            link.setAttribute('href', link.dataset.hrefOn);
        } else {
            link.removeAttribute('href');
        }
        card.classList.toggle(CARD_OPENS, enabled);
    }
};

/**
 * Send one switch to the server and redraw its tile.
 *
 * @param {HTMLFormElement} form The submitted switch form.
 * @returns {Promise}
 */
const toggle = async(form) => {
    const card = form.closest(SELECTORS.card);
    const button = form.querySelector(SELECTORS.button);
    if (!card || !button || button.getAttribute('aria-busy') === 'true') {
        return;
    }

    const was = button.getAttribute('aria-checked') === 'true';
    const wanted = form.querySelector(SELECTORS.target).value === '1';

    button.setAttribute('aria-busy', 'true');
    // Drawn at once, so the control answers the press; taken back below if
    // the server says no.
    applyState(card, form, wanted);

    try {
        const result = await Ajax.call([{
            methodname: 'local_elediaai_core_set_feature_enabled',
            args: {featureid: card.dataset.featureId, enabled: wanted},
        }])[0];
        applyState(card, form, result.enabled);
        const message = await getString(
            result.enabled ? 'feature_switched_on' : 'feature_switched_off',
            'local_elediaai_core',
            card.dataset.featureName || card.dataset.featureId
        );
        await addToast(message, {type: 'success'});
    } catch (error) {
        applyState(card, form, was);
        Notification.exception(error);
    } finally {
        button.removeAttribute('aria-busy');
    }
};

/**
 * Take over the switch forms on the dashboard.
 *
 * One listener on the document rather than one per form: the page has two
 * dozen tiles, and the filter module may hide or show any of them.
 */
export const init = () => {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest(SELECTORS.form);
        if (!form) {
            return;
        }
        event.preventDefault();
        toggle(form);
    });
};
