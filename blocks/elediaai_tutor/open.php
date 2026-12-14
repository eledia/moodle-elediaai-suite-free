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
 * The link of a proactive hint: into the tutor with a prepared question (task59, feat16.AC07).
 *
 * Login required; only the recipient of the hint may follow it (anybody else
 * lands on the dashboard with a notice, nothing changes). Marks the
 * hint as clicked (once, counted as `nudgeclick`), keeps the question once in
 * the session for the hint's tutor instance and sends the person to the course
 * page with the mark `#elediaai-tutor-<blockinstanceid>-prefill`. The tutor
 * there puts the question into its field and opens, without sending it
 * (amd/src/chat/prefill.js). Nothing is asked of the AI here.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use block_elediaai_tutor\local\nudge\nudger;
use block_elediaai_tutor\local\widget;

require_once(__DIR__ . '/../../config.php');

$nudgeid = required_param('nudge', PARAM_INT);

require_login(null, false);

$log = nudger::follow($nudgeid, (int) $USER->id);
if ($log === null) {
    // Not theirs or gone: no error page, a notice on the dashboard.
    redirect(
        new moodle_url('/my/'),
        get_string('nudge_notfound', 'block_elediaai_tutor'),
        null,
        \core\output\notification::NOTIFY_WARNING
    );
}
$course = get_course((int) $log->courseid);
require_login($course, false);

$blockinstanceid = (int) $log->blockinstanceid;
if ($log->question !== '' && $blockinstanceid > 0) {
    widget::keep_prefill($blockinstanceid, (string) $log->question);
}
redirect(new moodle_url('/course/view.php', ['id' => $course->id], widget::prefill_fragment($blockinstanceid)));
