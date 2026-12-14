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
 * Tutor metrics for the administration: site-wide and per course (task34).
 *
 * Counts without names (feat12.AC03, AC05); only for holders of
 * block/elediaai_tutor:viewmetrics (feat12.AC06). Site administrators reach it
 * through the admin tree (Reports); a manager without site configuration
 * rights does not get the block's admin settings loaded and is checked here
 * directly.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_elediaai_tutor\local\metrics;
use block_elediaai_tutor\output\metrics_page;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

$courseid = max(0, optional_param('courseid', 0, PARAM_INT));
if ($courseid === SITEID) {
    // The front page is no course of its own here: the whole site covers it.
    $courseid = 0;
}
$days = optional_param('days', 30, PARAM_INT);
if (!in_array($days, metrics::WINDOWS, true)) {
    $days = 30;
}

$params = ['courseid' => $courseid, 'days' => $days];
$url = new moodle_url('/blocks/elediaai_tutor/metrics.php', $params);
$system = \core\context\system::instance();

require_login();
if (has_capability('moodle/site:config', $system)) {
    admin_externalpage_setup('block_elediaai_tutor_metrics', '', $params, $url);
} else {
    require_capability('block/elediaai_tutor:viewmetrics', $system);
    $PAGE->set_context($system);
    $PAGE->set_url($url);
    $PAGE->set_pagelayout('admin');
}
$PAGE->set_title(get_string('metrics_title', 'block_elediaai_tutor'));
$PAGE->set_heading(get_string('metrics_title', 'block_elediaai_tutor'));

// Courses that have a tutor (a block anywhere inside the course); the
// selected one stays selectable even without.
$courseids = [];
foreach ($DB->get_fieldset_select('block_instances', 'parentcontextid', 'blockname = ?', ['elediaai_tutor']) as $parentid) {
    $parent = \core\context::instance_by_id((int) $parentid, IGNORE_MISSING);
    $coursecontext = $parent ? $parent->get_course_context(false) : false;
    if ($coursecontext && (int) $coursecontext->instanceid !== SITEID) {
        $courseids[(int) $coursecontext->instanceid] = true;
    }
}
if ($courseid > 0) {
    $courseids[$courseid] = true;
}
$courses = $courseids ? $DB->get_records_list('course', 'id', array_keys($courseids), 'fullname', 'id, fullname') : [];
if ($courseid > 0 && !isset($courses[$courseid])) {
    throw new moodle_exception('invalidcourseid');
}
$scopes = [0 => get_string('metrics_scope_site', 'block_elediaai_tutor')];
foreach ($courses as $course) {
    $scopes[(int) $course->id] = format_string($course->fullname, true, ['context' => \core\context\course::instance($course->id)]);
}
$windows = [];
foreach (metrics::WINDOWS as $window) {
    $windows[$window] = get_string('metrics_window', 'block_elediaai_tutor', $window);
}

$scopeselect = new single_select(
    new moodle_url('/blocks/elediaai_tutor/metrics.php', ['days' => $days]),
    'courseid',
    $scopes,
    $courseid,
    null
);
$scopeselect->set_label(get_string('metrics_scope_label', 'block_elediaai_tutor'));
$windowselect = new single_select(
    new moodle_url('/blocks/elediaai_tutor/metrics.php', ['courseid' => $courseid]),
    'days',
    $windows,
    $days,
    null
);
$windowselect->set_label(get_string('metrics_window_label', 'block_elediaai_tutor'));

$data = $courseid > 0 ? metrics::for_course($courseid, $days) : metrics::for_site($days);
$page = new metrics_page(
    $data,
    $scopes[$courseid],
    $OUTPUT->render($scopeselect) . $OUTPUT->render($windowselect)
);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('metrics_title', 'block_elediaai_tutor'));
echo $OUTPUT->render_from_template('block_elediaai_tutor/metrics', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
