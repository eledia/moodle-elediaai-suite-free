<?php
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
 * Uninstall steps for the AI chat engine.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove what the engine created outside its own tables.
 *
 * Core removes the tables, settings and caches. The technical guest account
 * (ai_suite#366) lives in the user table and goes with the engine, as the
 * tutor's maintenance account goes with the tutor.
 *
 * @return bool Always true.
 */
function xmldb_local_elediaai_chatengine_uninstall(): bool {
    global $CFG, $DB;

    $account = $DB->get_record('user', [
        'username' => \local_elediaai_chatengine\local\guest_account::USERNAME,
        'mnethostid' => $CFG->mnet_localhost_id,
        'deleted' => 0,
    ]);
    if ($account) {
        require_once($CFG->dirroot . '/user/lib.php');
        delete_user($account);
    }

    return true;
}
