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
 * AI analysis section on the tutor's evaluation page.
 *
 * Wires the "generate analysis" button to the external function and renders
 * the returned (server-sanitised) HTML into the result region. While the
 * request runs the region is busy and a sentence says what is happening; once
 * it is done the region is read as a whole, the button offers to generate the
 * analysis again and a line says when this one was generated. The text comes
 * from Moodle's AI subsystem; when the person has not accepted the site's AI
 * usage policy yet, the server says so and the page shows Moodle's own policy
 * dialogue, then tries again.
 *
 * @module     block_elediaai_tutor/copilot_report
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import ModalEvents from 'core/modal_events';
import PolicyModal from 'core_ai/policymodal';
import {getStrings} from 'core/str';

/** @var {string} Error code of the server when the AI usage policy is not accepted yet. */
const POLICY_REQUIRED = 'copilot_policyrequired';

/** @var {number} How often the analysis is asked again while the acceptance is being saved. */
const POLICY_RETRIES = 5;

/** @var {number} Pause between those attempts in milliseconds. */
const POLICY_PAUSE = 400;

/**
 * Wait a moment.
 *
 * @param {number} ms Milliseconds.
 * @return {Promise}
 */
const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export default {
    /**
     * Initialise the analysis section.
     *
     * @param {number} courseid The course being analysed.
     */
    init: function(courseid) {
        const region = document.querySelector('[data-region="copilot"]');
        if (!region || region.dataset.initialised) {
            return;
        }
        region.dataset.initialised = '1';

        const button = region.querySelector('[data-action="copilot-generate"]');
        const label = region.querySelector('[data-region="copilot-label"]');
        const meta = region.querySelector('[data-region="copilot-meta"]');
        const status = region.querySelector('[data-region="copilot-status"]');
        const output = region.querySelector('[data-region="copilot-output"]');
        const result = region.querySelector('[data-region="copilot-result"]');
        if (!button || !status || !output || !result) {
            return;
        }

        // Fetched once, up front: the waiting sentence has to stand there the
        // moment the button is pressed, not after a string request.
        const strings = getStrings([
            {key: 'copilot_working', component: 'block_elediaai_tutor'},
            {key: 'copilot_regenerate', component: 'block_elediaai_tutor'},
            {key: 'copilot_failed', component: 'block_elediaai_tutor'},
            {key: 'copilot_policydeclined', component: 'block_elediaai_tutor'},
        ]).then(([working, regenerate, failed, declined]) => ({working, regenerate, failed, declined}));

        const setBusy = (busy) => {
            output.setAttribute('aria-busy', busy ? 'true' : 'false');
            region.classList.toggle('eat-copilot--busy', busy);
            button.disabled = busy;
        };

        const working = async() => {
            setBusy(true);
            status.textContent = (await strings).working;
        };

        const request = () => Ajax.call([{
            methodname: 'block_elediaai_tutor_generate_copilot_analysis',
            args: {courseid: courseid},
        }])[0];

        const showError = async(error) => {
            status.textContent = (error && error.message) || (await strings).failed;
            setBusy(false);
        };

        const show = async(response) => {
            const text = await strings;
            // The result region announces itself when it stops being busy; the
            // status line stays empty so nothing is read twice.
            status.textContent = '';
            result.innerHTML = response.analysishtml;
            result.hidden = false;
            if (meta && response.generatedlabel) {
                meta.textContent = response.generatedlabel;
                meta.hidden = false;
            }
            if (label) {
                label.textContent = text.regenerate;
            }
            setBusy(false);
        };

        // The acceptance is saved by Moodle's dialogue in a request of its own;
        // until it has arrived the server still answers "policy required".
        const retryAfterAcceptance = async() => {
            await working();
            for (let attempt = 1; attempt <= POLICY_RETRIES; attempt++) {
                try {
                    await show(await request());
                    return;
                } catch (error) {
                    if (!error || error.errorcode !== POLICY_REQUIRED || attempt === POLICY_RETRIES) {
                        await showError(error);
                        return;
                    }
                    await pause(POLICY_PAUSE);
                }
            }
        };

        const askForPolicy = async() => {
            const modal = await PolicyModal.create();
            let accepted = false;
            // The save event comes before the dialogue closes, so "hidden"
            // already knows whether the policy was accepted.
            modal.getRoot().on(ModalEvents.save, () => {
                accepted = true;
                retryAfterAcceptance();
            });
            modal.getRoot().on(ModalEvents.hidden, async() => {
                if (!accepted) {
                    status.textContent = (await strings).declined;
                    setBusy(false);
                }
            });
        };

        button.addEventListener('click', async() => {
            result.hidden = true;
            await working();

            try {
                await show(await request());
            } catch (error) {
                if (error && error.errorcode === POLICY_REQUIRED) {
                    status.textContent = '';
                    // Nothing runs while the dialogue is open; only the button
                    // stays off until the person has decided.
                    setBusy(false);
                    button.disabled = true;
                    await askForPolicy();
                    return;
                }
                await showError(error);
            }
        });
    },
};
