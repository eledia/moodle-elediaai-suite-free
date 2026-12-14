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

declare(strict_types=1);

namespace block_elediaai_tutor\form;

use block_elediaai_tutor\local\branding;
use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\security;
use block_elediaai_tutor\local\setup_form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * The setup of one tutor instance (edit_instance.php, task49).
 *
 * The page a teacher reaches from "Configure": the standard block form
 * redirects here (see hook_callbacks). The fields come from
 * {@see setup_form}, shared with the block's own form.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class instance_setup_form extends \moodleform {
    /** @var int Block instance id. */
    private int $blockid;

    /** @var \core\context\block Block context. */
    private \core\context\block $blockcontext;

    /** @var \stdClass Stored configuration of the instance. */
    private \stdClass $config;

    /** @var int Parent course id, or 0. */
    private int $courseid;

    /**
     * Constructor.
     *
     * @param \moodle_url|string|null $action Form action.
     * @param array<string,mixed>|null $customdata blockid, blockcontext, config, courseid.
     */
    public function __construct($action = null, $customdata = null) {
        $this->blockid = (int) ($customdata['blockid'] ?? 0);
        $this->blockcontext = $customdata['blockcontext'];
        $this->config = $customdata['config'];
        $this->courseid = (int) ($customdata['courseid'] ?? 0);
        parent::__construct($action, $customdata);
    }

    /**
     * Define the fields.
     *
     * @return void
     */
    protected function definition(): void {
        $toolslink = \html_writer::link(
            new \moodle_url('/blocks/elediaai_tutor/instance_tutor.php', ['blockid' => $this->blockid]),
            get_string('instancetutor_link', 'block_elediaai_tutor'),
            ['class' => 'btn btn-secondary']
        );
        setup_form::define($this->_form, $this->config, $this->effective_courseid(), $toolslink);
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * A knowledge base may only be narrowed, never widened, and only as far as a turn can carry it.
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
            return $errors;
        }

        // Only the individually named courses are countable here -- a category
        // is intersected with each person's enrolments before anything is
        // counted, so its size says nothing about what a request will carry.
        $toomany = \local_elediaai_chatengine\local\knowledge_scope::too_many_courses($wish);
        if ($toomany !== null) {
            $errors['config_coursescope'] = get_string(
                'scope_toomanycourses',
                'local_elediaai_chatengine',
                (object) [
                    'chosen' => $toomany,
                    'limit' => \local_elediaai_chatengine\local\course_scope::limit(),
                ]
            );
        }

        return $errors + setup_form::validate_starters($data);
    }

    /**
     * The submitted data, with the suggested questions joined into their lines (task50).
     *
     * @return \stdClass|null
     */
    public function get_data() {
        $data = parent::get_data();
        if ($data !== null) {
            setup_form::collect_starters($data, $this->config);
        }
        return $data;
    }

    /**
     * The submitted data without validation, joined like {@see self::get_data()} – for the preview (task51).
     *
     * @return \stdClass|null
     */
    public function get_submitted_data() {
        $data = parent::get_submitted_data();
        if ($data !== null) {
            setup_form::collect_starters($data, $this->config);
        }
        return $data;
    }

    /**
     * Prepare defaults and file-manager drafts.
     *
     * @param array|\stdClass $defaults Defaults.
     * @return void
     */
    public function set_data($defaults): void {
        $defaults = (object) $defaults;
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
                $this->blockcontext->id,
                'block_elediaai_tutor',
                $filearea,
                0,
                ['maxfiles' => 1, 'subdirs' => 0]
            );
            $defaults->$field = $draftid;
        }

        // One field per suggested question instead of the lines (task50).
        if (registry::is_exposed('promptstarters')) {
            setup_form::starter_defaults($defaults, $this->config);
        }

        // The knowledge base is stored as one string and shown as a list of
        // option keys. Without this the field renders empty although a
        // selection is saved -- which reads as "the setting did not stick".
        foreach (registry::all() as $key => $entry) {
            if (($entry['type'] ?? '') !== 'coursescope') {
                continue;
            }
            $field = 'config_' . $key;
            $stored = (string) ($defaults->$field ?? '');
            $defaults->$field = $stored === ''
                ? []
                : explode(',', \local_elediaai_chatengine\local\knowledge_scope::parse($stored)->as_string());
        }

        parent::set_data($defaults);
    }

    /**
     * The course used for the answer-source check, as the block resolves it.
     *
     * @return int Course id, or 0 for global chat.
     */
    private function effective_courseid(): int {
        $passcontext = !isset($this->config->passcoursecontext) || (int) $this->config->passcoursecontext === 1;
        if ($passcontext && security::course_chat_enabled() && $this->courseid > 0) {
            return $this->courseid;
        }
        return 0;
    }
}
