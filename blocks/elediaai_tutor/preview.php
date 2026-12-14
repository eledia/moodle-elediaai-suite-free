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
 * The binding preview of one tutor instance, shown in a frame of its setup page (task51).
 *
 * GET shows the saved tutor; POST – the setup form, posted by
 * amd/src/instance_preview.js whenever a value changes – lays the unsaved
 * values over it. Nothing is saved here, and nothing can be sent.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use block_elediaai_tutor\form\instance_setup_form;
use block_elediaai_tutor\local\preview;
use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\setup_form;

$blockid = required_param('blockid', PARAM_INT);

require_login();
require_sesskey();
$blockcontext = preview::block($blockid);

// The course and activity of the block, as on the course page: the line
// "Refers to" names what a turn would carry there.
$courseid = \block_elediaai_tutor\local\placement::prepare_page($PAGE, $blockcontext);
$PAGE->set_url(new moodle_url('/blocks/elediaai_tutor/preview.php', ['blockid' => $blockid]));
$PAGE->set_context($blockcontext);
$PAGE->set_pagelayout('embedded');
$PAGE->set_title(get_string('instance_preview_heading', 'block_elediaai_tutor'));

$config = preview::stored_config($blockid);
$files = [];
if (data_submitted()) {
    $form = new instance_setup_form(null, [
        'blockid' => $blockid,
        'blockcontext' => $blockcontext,
        'config' => clone $config,
        'courseid' => $courseid,
    ]);
    // Unvalidated on purpose: the preview shows what is in the form, the
    // saving form still refuses what may not be saved.
    $data = $form->get_submitted_data();
    if ($data !== null) {
        $config = setup_form::apply(clone $config, $data);
        foreach (['logo', 'avatar'] as $key) {
            if (registry::is_exposed($key) && isset($data->{'config_' . $key})) {
                $files[$key] = preview::draft_file_url((int) $data->{'config_' . $key});
            }
        }
    }
}

echo $OUTPUT->header();
echo html_writer::div(preview::render($blockcontext, $config, $files), 'elediaai-chat-page eat-preview-page');
echo $OUTPUT->footer();
