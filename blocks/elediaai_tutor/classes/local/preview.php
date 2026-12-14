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

namespace block_elediaai_tutor\local;

/**
 * The binding preview of one tutor instance (task51, feat17.AC07, AC08).
 *
 * The preview is the tutor of this instance, rendered by the same
 * {@see widget::render()} the course page uses, with the same course, the
 * same activity and the same resolution site values → chat design → instance
 * values ({@see branding::resolve()}, {@see registry::effective()}). What
 * differs is only what a preview has to differ in: it sits in the page
 * (embedded), it is inert (nothing is sent) and it may carry values of the
 * form that are not saved yet.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class preview {
    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The block a preview is asked for, once the person may set it up.
     *
     * @param int $blockid Block instance id.
     * @return \core\context\block The block's context.
     * @throws \dml_missing_record_exception When there is no such tutor block.
     * @throws \required_capability_exception Without `block/elediaai_tutor:manage` on the block.
     */
    public static function block(int $blockid): \core\context\block {
        global $DB;
        $DB->get_record('block_instances', ['id' => $blockid, 'blockname' => 'elediaai_tutor'], 'id', MUST_EXIST);
        $context = \core\context\block::instance($blockid);
        require_capability('block/elediaai_tutor:manage', $context);
        return $context;
    }

    /**
     * The stored configuration of a block.
     *
     * @param int $blockid Block instance id.
     * @return \stdClass
     */
    public static function stored_config(int $blockid): \stdClass {
        global $DB;
        $data = (string) $DB->get_field('block_instances', 'configdata', ['id' => $blockid]);
        $config = $data !== '' ? unserialize_object(base64_decode($data)) : null;
        return $config instanceof \stdClass ? $config : new \stdClass();
    }

    /**
     * The course the instance chats in, as the block resolves it on the page.
     *
     * The same rule as `block_elediaai_tutor::resolve_course_id()`: the course
     * of the block's own context when the instance passes the course context
     * and course chat is on, else 0.
     *
     * @param \context $blockcontext The block's context.
     * @param \stdClass $config The configuration to preview.
     * @return int
     */
    public static function courseid(\context $blockcontext, \stdClass $config): int {
        $pass = !isset($config->passcoursecontext) || $config->passcoursecontext === ''
            || (int) $config->passcoursecontext === 1;
        if (!$pass || !security::course_chat_enabled()) {
            return 0;
        }
        return placement::courseid($blockcontext);
    }

    /**
     * The URL of the first file in a draft area of the current person, '' when it is empty.
     *
     * @param int $draftitemid Draft item id from a file manager.
     * @return string
     */
    public static function draft_file_url(int $draftitemid): string {
        global $USER;
        if ($draftitemid <= 0) {
            return '';
        }
        $files = get_file_storage()->get_area_files(
            \core\context\user::instance((int) $USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'itemid, filepath, filename',
            false
        );
        if ($files === []) {
            return '';
        }
        $file = reset($files);
        return \moodle_url::make_draftfile_url($draftitemid, $file->get_filepath(), $file->get_filename())->out(false);
    }

    /**
     * Render the preview.
     *
     * @param \core\context\block $blockcontext The block's context.
     * @param \stdClass $config The configuration to preview: stored, or with the form's values laid over it.
     * @param array<string,string> $files Unsaved images: 'logo'/'avatar' => URL, '' for removed.
     * @return string HTML.
     */
    public static function render(\core\context\block $blockcontext, \stdClass $config, array $files = []): string {
        global $OUTPUT;

        $courseid = self::courseid($blockcontext, $config);
        $instance = (array) $config;
        $instance['instanceid'] = (int) $blockcontext->instanceid;
        // A block on the dashboard shows the hero there (block_elediaai_tutor::get_content()).
        $parent = $blockcontext->get_parent_context();
        $instance['dashboard'] = $parent && (int) $parent->contextlevel === CONTEXT_USER;

        // What the block shows those who can fix it, instead of a chat that cannot run.
        $problem = widget::config_error($courseid, $instance);
        if ($problem !== null) {
            return $OUTPUT->render_from_template('block_elediaai_tutor/unavailable', [
                'isadmin' => true,
                'message' => $problem,
            ]);
        }

        $instance['displaymode'] = 'embedded';
        $instance['preview'] = true;
        $instance['previewfiles'] = $files;
        return widget::render($blockcontext, $courseid, $instance);
    }
}
