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
 * Pseudonymous usage measurement of the tutor (task33, feat12.AC03).
 *
 * Fire and forget: nothing waits for the answer, and a failure is swallowed --
 * a count that does not arrive must never disturb the chat. Where the page may
 * be left right after the action (a source link), the browser's beacon
 * carries the request past the navigation; it goes to the same AJAX endpoint
 * with the session's sesskey as every other call.
 *
 * @module     block_elediaai_tutor/usage
 * @copyright  2026 eLeDia GmbH, Berlin
 * @author     Christopher Reimann <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Config from 'core/config';

/** @type {string} The external function. */
const METHOD = 'block_elediaai_tutor_record_usage';

/**
 * Send through the beacon, which survives leaving the page.
 *
 * @param {object} args The web service arguments.
 * @return {boolean} Whether the browser queued it.
 */
const beacon = (args) => {
    if (!navigator.sendBeacon) {
        return false;
    }
    const url = Config.wwwroot + '/lib/ajax/service.php?sesskey=' + encodeURIComponent(Config.sesskey)
        + '&info=' + METHOD;
    const body = JSON.stringify([{index: 0, methodname: METHOD, args: args}]);
    try {
        return navigator.sendBeacon(url, new Blob([body], {type: 'application/json'}));
    } catch (e) {
        return false;
    }
};

/**
 * Count one action.
 *
 * @param {object} scope Where the panel is: contextid, courseid, blockinstanceid.
 * @param {string} event One of open, starter, source, style.
 * @param {string} [value] Optional short value, e.g. the answer style.
 * @return {void}
 */
export const record = (scope, event, value = '') => {
    const args = {
        contextid: scope.contextid || 0,
        courseid: scope.courseid || 0,
        blockinstanceid: scope.blockinstanceid || 0,
        event: event,
        value: value || ''
    };
    if (beacon(args)) {
        return;
    }
    try {
        Ajax.call([{methodname: METHOD, args: args}])[0].catch(() => null);
    } catch (e) {
        // Counting is never allowed to break the chat.
    }
};
