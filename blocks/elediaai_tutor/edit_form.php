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
 * Per-instance configuration form for the eLeDia.ai Tutor block.
 *
 * The fields come from {@see \block_elediaai_tutor\local\setup_form}: the setup
 * on one page plus the collapsed expert mode, only the keys the admin has
 * exposed (expose_<key>) — empty always means "follow site". Teachers normally
 * reach edit_instance.php, which builds the same fields.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use block_elediaai_tutor\local\branding;
use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\setup_form;

/**
 * Block instance settings form.
 */
class block_elediaai_tutor_edit_form extends block_edit_form {
    /**
     * Define the instance-specific form fields.
     *
     * @param MoodleQuickForm $mform The form.
     * @return void
     */
    protected function specific_definition($mform): void {
        $mform->addElement('header', 'configheader', get_string('blocksettings', 'block'));

        // Import / export this instance's tutor (settings + images), or apply a
        // site preset — available once the block exists. The shell reflects this
        // specific instance; admins reach the site-wide settings via a link in it.
        if (!empty($this->block->instance->id)) {
            $shelllink = new \moodle_url(
                '/blocks/elediaai_tutor/edit_instance.php',
                ['blockid' => (int) $this->block->instance->id]
            );
            $toolslink = new \moodle_url(
                '/blocks/elediaai_tutor/instance_tutor.php',
                ['blockid' => (int) $this->block->instance->id]
            );
            $actions = \html_writer::link(
                $shelllink,
                get_string('instance_shell_edit_link', 'block_elediaai_tutor'),
                ['class' => 'btn btn-primary', 'target' => '_top']
            ) . ' ' .
                \html_writer::link(
                    $toolslink,
                    get_string('instancetutor_link', 'block_elediaai_tutor'),
                    ['class' => 'btn btn-secondary', 'target' => '_top']
                );
            $mform->addElement('static', 'tutorio', '', $actions);
        }

        // The setup on one page plus the expert mode, the same fields as the
        // instance page (task49): only what the administration exposes,
        // empty always means "follow the site".
        setup_form::define($mform, (object) (array) ($this->block->config ?? []), $this->effective_courseid());
    }

    /**
     * Prepare the per-instance logo/avatar file-manager draft areas from the
     * stored block-context files (only for areas the admin has exposed).
     *
     * @param array|\stdClass $defaults The instance config defaults.
     * @return void
     */
    public function set_data($defaults) {
        if (!empty($this->block->instance->id)) {
            $context = $this->block->context;
            $filemap = [
                'config_logo' => [branding::INSTANCE_LOGO_FILEAREA, 'logo'],
                'config_avatar' => [branding::INSTANCE_AVATAR_FILEAREA, 'avatar'],
            ];
            foreach ($filemap as $field => [$filearea, $key]) {
                if (!registry::is_exposed($key)) {
                    continue;
                }
                $draftid = file_get_submitted_draft_itemid($field);
                file_prepare_draft_area(
                    $draftid,
                    $context->id,
                    'block_elediaai_tutor',
                    $filearea,
                    0,
                    ['maxfiles' => 1, 'subdirs' => 0]
                );
                $defaults->{$field} = $draftid;
            }
        }
        // One field per suggested question instead of the lines (task50).
        if (registry::is_exposed('promptstarters')) {
            setup_form::starter_defaults($defaults, (object) (array) ($this->block->config ?? []));
        }
        parent::set_data($defaults);
    }

    /**
     * The submitted data, with the suggested questions joined into their lines (task50).
     *
     * @return \stdClass|null
     */
    public function get_data() {
        $data = parent::get_data();
        if ($data !== null) {
            setup_form::collect_starters($data, (object) (array) ($this->block->config ?? []));
        }
        return $data;
    }

    /**
     * The course this instance will chat in, mirroring the block's own
     * resolution: a configured fixed course id wins, otherwise the page course
     * when course context is passed, else 0 (global chat).
     *
     * @return int Course id, or 0 for global chat.
     */
    private function effective_courseid(): int {
        $config = $this->block->config ?? new \stdClass();

        $passcontext = !isset($config->passcoursecontext) || (int) $config->passcoursecontext === 1;
        $pagecourseid = (int) ($this->block->page->course->id ?? 0);
        if (
            $passcontext && \block_elediaai_tutor\local\security::course_chat_enabled()
                && $pagecourseid > 0
        ) {
            return $pagecourseid;
        }
        return 0;
    }

    /**
     * A knowledge base may only be narrowed, never widened.
     *
     * The block's own form is where a teacher touches this -- the site
     * settings and the profile editor are administration, and somebody who
     * administers the site passes the check anyway.
     *
     * @param array $data Submitted values.
     * @param array $files Submitted files.
     * @return array Errors keyed by field name.
     */
    public function validation($data, $files) {
        global $USER;
        $errors = parent::validation($data, $files);

        $wish = \local_elediaai_chatengine\local\knowledge_scope::from_selection(
            (array) ($data['config_coursescope'] ?? [])
        );
        $rejected = \local_elediaai_chatengine\local\knowledge_scope::rejected_for($wish, (int) $USER->id);
        if ($rejected !== []) {
            $errors['config_coursescope'] = get_string(
                'scope_notallowed',
                'local_elediaai_chatengine',
                \local_elediaai_chatengine\local\knowledge_scope::label_rejected($rejected)
            );
        }

        return $errors + setup_form::validate_starters($data);
    }
}
