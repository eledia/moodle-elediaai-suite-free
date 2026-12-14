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
 * Hand one's own tutor conversation over to the self-study quizzes (task57, feat15.AC07, AC08).
 *
 * "Practise as a self-study quiz" at the closing of a quiz and in the action
 * bar links here with the surface the chat is rendered in (contextid), the
 * open conversation (threadid) and the sesskey. The same gates as a turn and
 * the export: an own tutor conversation, access to the tutor on the proven
 * surface; then the self-study quizzes must be installed, switched on in the
 * course and usable by the person. The topic is the conversation's title,
 * otherwise its last question; the page of the self-study quizzes opens with
 * it filled in, and that plugin decides everything after (approval, quota,
 * ownership). No AI request here, nothing stored.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

require_once(__DIR__ . '/../../config.php');

use block_elediaai_tutor\chatengine\placement;
use block_elediaai_tutor\local\conversation_export;
use block_elediaai_tutor\local\selfstudy_handoff;

$contextid = required_param('contextid', PARAM_INT);
$threadid = required_param('threadid', PARAM_INT);

require_login(null, false);
require_sesskey();

$thread = conversation_export::thread($threadid, (int) $USER->id);
$courseid = max(0, (int) $thread->instanceid);

$scope = new placement();
$scope->require_access($courseid, (int) $USER->id);
try {
    placement::use_surface($contextid, $courseid);
} finally {
    placement::forget_surface();
}

if (!selfstudy_handoff::available($courseid, (int) $USER->id)) {
    throw new moodle_exception('selfstudy_unavailable', 'block_elediaai_tutor');
}

redirect(selfstudy_handoff::url($courseid, selfstudy_handoff::topic($thread)));
