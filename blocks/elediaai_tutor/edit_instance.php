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
 * Setup of a single eLeDia.ai Tutor block instance: one page plus the expert mode (task49).
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/formslib.php');
require_once(__DIR__ . '/classes/output/shell.php');

use block_elediaai_tutor\form\instance_setup_form;
use block_elediaai_tutor\local\branding;
use block_elediaai_tutor\local\chat_mode;
use block_elediaai_tutor\local\setup_form;
use block_elediaai_tutor\output\shell;

$blockid = required_param('blockid', PARAM_INT);

require_login();

global $DB, $OUTPUT, $PAGE;

$record = $DB->get_record('block_instances', ['id' => $blockid, 'blockname' => 'elediaai_tutor'], '*', MUST_EXIST);
$blockcontext = \core\context\block::instance($blockid);
require_capability('block/elediaai_tutor:manage', $blockcontext);

$returnurl = new moodle_url('/blocks/elediaai_tutor/manage_tutors.php');
// Resolves course and activity for every placement, including blocks inside an
// activity. Must run before any output, since the settings navigation needs a
// page whose course matches the module.
$courseid = \block_elediaai_tutor\local\placement::prepare_page($PAGE, $blockcontext);
if ($courseid > 0) {
    $returnurl = new moodle_url('/course/view.php', ['id' => $courseid]);
}

$pageurl = new moodle_url('/blocks/elediaai_tutor/edit_instance.php', ['blockid' => $blockid]);
$PAGE->set_url($pageurl);
$PAGE->set_context($blockcontext);
$PAGE->set_title(get_string('instance_shell_title', 'block_elediaai_tutor'));
// Empty: the instance shell renders its own header ("eLeDia.ai Tutor | Settings (course)"),
// so a separate course-name page heading above it would be redundant.
$PAGE->set_heading('');
shell::require_css();

$config = !empty($record->configdata) ? unserialize_object(base64_decode($record->configdata)) : new stdClass();
if (!is_object($config)) {
    $config = new stdClass();
}

$defaults = new stdClass();
foreach ((array) $config as $key => $value) {
    $defaults->{'config_' . $key} = $value;
}
$defaults->config_title = $config->title ?? get_string('pluginname', 'block_elediaai_tutor');
$defaults->config_passcoursecontext = (int) ($config->passcoursecontext ?? 1);
$defaults->config_dailylimit = (int) ($config->dailylimit ?? -1);
$defaults->config_ragmode = $config->ragmode ?? chat_mode::MODE_GROUNDED;

$form = new instance_setup_form($pageurl, [
    'blockid' => $blockid,
    'blockcontext' => $blockcontext,
    'config' => $config,
    'courseid' => $courseid,
]);
$form->set_data($defaults);

if ($form->is_cancelled()) {
    redirect($returnurl);
}

if ($data = $form->get_data()) {
    $config = setup_form::apply($config, $data);

    foreach (
        [
        'config_logo' => branding::INSTANCE_LOGO_FILEAREA,
        'config_avatar' => branding::INSTANCE_AVATAR_FILEAREA,
        ] as $field => $filearea
    ) {
        if (property_exists($data, $field)) {
            file_save_draft_area_files(
                (int) $data->$field,
                $blockcontext->id,
                'block_elediaai_tutor',
                $filearea,
                0,
                ['maxfiles' => 1, 'subdirs' => 0]
            );
        }
    }

    $DB->set_field('block_instances', 'configdata', base64_encode(serialize($config)), ['id' => $blockid]);
    if ($courseid > 0) {
        rebuild_course_cache($courseid, true);
    }
    redirect($pageurl, get_string('changessaved'));
}

echo $OUTPUT->header();
shell::open_instance($blockid, shell::ACTIVE_INSTANCE_SETTINGS);

if (!shell::is_available()) {
    echo $OUTPUT->heading(get_string('instance_shell_title', 'block_elediaai_tutor'), 2);
}

echo html_writer::start_div('path-block-elediaai_tutor eat-instance-shell');
echo html_writer::tag(
    'h2',
    get_string('instance_shell_title', 'block_elediaai_tutor'),
    ['class' => 'eat-section-heading']
);
echo html_writer::tag(
    'p',
    get_string('instance_shell_intro', 'block_elediaai_tutor'),
    ['class' => 'text-muted']
);
// Die Hilfe liest die Lehrkraft im Kurs mit demselben Recht wie diese Seite (G-05).
if ($courseid > 0 && $courseid != SITEID) {
    echo html_writer::tag('p', html_writer::link(
        \local_elediaai_core\local\feature_docs::help_url('block_elediaai_tutor', $courseid),
        get_string('shell_help_label', 'block_elediaai_tutor')
    ));
}
// Site admins keep one-click access to the site-wide settings hub (the per-instance
// shell otherwise only exposes this block's own settings).
if (has_capability('moodle/site:config', \core\context\system::instance())) {
    echo html_writer::div(
        html_writer::link(
            new moodle_url('/admin/settings.php', ['section' => 'blocksettingelediaai_tutor']),
            get_string('instance_shell_siteadmin_link', 'block_elediaai_tutor'),
            ['class' => 'btn btn-outline-secondary btn-sm']
        ),
        'eat-instance-siteadmin mb-3'
    );
}

$form->display();

// The binding preview (task51): this instance's tutor, rendered by preview.php
// exactly as on the course page, in a frame of a floating, draggable panel that
// overlays the page (so it never affects the form layout). The frame first shows
// the saved tutor; instance_preview.js posts the form to it whenever a value
// changes, so it shows unsaved values too. Drag it by its title bar; the
// chevron minimises it.
$previewurl = new moodle_url('/blocks/elediaai_tutor/preview.php', ['blockid' => $blockid, 'sesskey' => sesskey()]);
echo html_writer::start_div('eat-preview-float', ['data-region' => 'eat-preview-float']);
echo html_writer::start_div('eat-preview-float__bar', ['data-region' => 'eat-preview-drag']);
echo html_writer::tag(
    'span',
    get_string('instance_preview_heading', 'block_elediaai_tutor'),
    ['class' => 'eat-preview-float__title']
);
echo html_writer::tag(
    'button',
    \block_elediaai_tutor\local\icon::render('window-minimize'),
    [
        'type' => 'button',
        'class' => 'eat-preview-float__toggle',
        'data-action' => 'eat-preview-toggle',
        'aria-label' => get_string('instance_preview_toggle', 'block_elediaai_tutor'),
        'aria-expanded' => 'true',
    ]
);
echo html_writer::end_div();
echo html_writer::start_div('eat-preview-float__body');
echo html_writer::tag('iframe', '', [
    'id' => 'eat-preview-frame',
    'name' => 'eat-preview-frame',
    'class' => 'eat-preview-float__frame',
    'src' => $previewurl->out(false),
    'title' => get_string('instance_preview_frame', 'block_elediaai_tutor'),
    'data-region' => 'eat-preview-frame',
]);
echo html_writer::end_div();
echo html_writer::end_div();

$PAGE->requires->js_call_amd('block_elediaai_tutor/instance_preview', 'init', [[
    'url' => (new moodle_url('/blocks/elediaai_tutor/preview.php', ['blockid' => $blockid]))->out(false),
]]);

echo html_writer::end_div();

shell::close();
echo $OUTPUT->footer();
