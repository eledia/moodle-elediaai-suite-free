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
 * KI-Auswertung: what the tutor achieves in a course, in one place (feat18, task53).
 *
 * Metrics (task34), feedback on answers (task45), the topics of the
 * questions and the AI analysis (formerly the Copilot) on one page per
 * course, for holders of block/elediaai_tutor:viewreports or the core's
 * local/elediaai_core:viewcourseinsights. The tutor's menu, the course
 * navigation and the core's course insights lead here; the questions word
 * for word stay in the course insights, linked from here.
 *
 * The AI analysis lives in the block, not in the core: it uses the tutor's
 * consent and the engine's rate limit, and the core does not know its
 * plugins. Since 1.5.0 the text comes from Moodle's AI subsystem.
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_elediaai_tutor\local\evaluation;
use block_elediaai_tutor\local\metrics;
use block_elediaai_tutor\output\evaluation_page;
use block_elediaai_tutor\output\shell;

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$days = evaluation::window(optional_param('days', evaluation::DEFAULT_DAYS, PARAM_INT));

$course = get_course($courseid);
require_login($course, false);
$context = \core\context\course::instance($course->id);

// Without either capability no data at all (feat18.AC06).
evaluation::require_view($context);
\block_elediaai_tutor\local\suite_switch::require_on();

$PAGE->set_url(evaluation::url((int) $course->id, $days));
$PAGE->set_context($context);
// The same page type as the core's course insights, so moving between the
// two does not make the heading jump (#230).
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('evaluation_title', 'block_elediaai_tutor'));
$PAGE->set_heading(shell::is_available() ? '' : format_string($course->fullname));
shell::require_css();

$windows = [];
foreach (metrics::WINDOWS as $window) {
    $windows[$window] = get_string('metrics_window', 'block_elediaai_tutor', $window);
}
$windowselect = new single_select(
    new moodle_url(evaluation::PATH, ['courseid' => $course->id]),
    'days',
    $windows,
    $days,
    null
);
$windowselect->set_label(get_string('metrics_window_label', 'block_elediaai_tutor'));

// The questions word for word stay in the core's course insights: linked
// while that surface is switched on.
$registry = '\\local_elediaai_core\\feature\\registry';
$insightsurl = (!class_exists($registry) || $registry::is_enabled('audit'))
    ? (new moodle_url('/local/elediaai_core/course_insights.php', ['courseid' => $course->id]))->out(false)
    : '';

$page = new evaluation_page((int) $course->id, $days, $OUTPUT->render($windowselect), $insightsurl);

echo $OUTPUT->header();
shell::open_course((int) $course->id, get_string('evaluation_title', 'block_elediaai_tutor'));
if (!shell::is_available()) {
    echo $OUTPUT->heading(get_string('evaluation_title', 'block_elediaai_tutor'));
}
echo $OUTPUT->render_from_template('block_elediaai_tutor/evaluation_page', $page->export_for_template($OUTPUT));
$PAGE->requires->js_call_amd('block_elediaai_tutor/copilot_report', 'init', [(int) $course->id]);
shell::close();
echo $OUTPUT->footer();
