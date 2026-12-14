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
 * Download one's own tutor conversation as a Markdown file (task48, feat14.AC13, AC14).
 *
 * Menu "More actions" → "Export conversation" links here with the surface
 * the chat is rendered in (contextid), the open conversation (threadid) and
 * the sesskey. The same gates as a turn: the scope must be on, the person
 * logged in where the conversation belongs and allowed to use the tutor on
 * the proven surface. No new AI request: the file is built from what is
 * stored. Counted as `export` in the usage measurement.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

use block_elediaai_tutor\chatengine\placement;
use block_elediaai_tutor\local\conversation_export;
use block_elediaai_tutor\local\turn_events;
use block_elediaai_tutor\local\usage_meter;

$contextid = required_param('contextid', PARAM_INT);
$threadid = required_param('threadid', PARAM_INT);

require_login(null, false);
require_sesskey();

// Only an own conversation of the tutor; anything else is refused the same way.
$thread = conversation_export::thread($threadid, (int) $USER->id);
$courseid = max(0, (int) $thread->instanceid);

$scope = new placement();
$scope->require_access($courseid, (int) $USER->id);
try {
    $surface = placement::use_surface($contextid, $courseid);
} finally {
    placement::forget_surface();
}

$markdown = conversation_export::markdown($threadid, (int) $USER->id);
usage_meter::record('export', $courseid, turn_events::blockinstanceid($surface), (int) $USER->id);

send_file($markdown, conversation_export::filename($thread), 0, 0, true, true, 'text/markdown; charset=utf-8');
