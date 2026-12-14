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

namespace block_elediaai_tutor\event;

use core\event\base;

/**
 * A proactive hint of the pilot was sent (task58, feat16.AC11).
 *
 * The object is the entry in the hint log; `other` names the occasion and the
 * tutor instance, never the text of the message.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class nudge_sent extends base {
    use \block_elediaai_tutor\local\event_without_text;

    /**
     * Initialise event data.
     *
     * @return void
     */
    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'block_elediaai_tutor_nudgelog';
    }

    /**
     * Return the localised event name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_nudge_sent', 'block_elediaai_tutor');
    }

    /**
     * Return a human-readable description of the event.
     *
     * @return string
     */
    public function get_description(): string {
        $occasion = (string) ($this->other['occasion'] ?? '');
        return "A proactive tutor hint ('{$occasion}', log id {$this->objectid}) was sent to the user with id "
            . "'{$this->relateduserid}'.";
    }

    /**
     * Validate the event data before dispatch: an occasion, a recipient, no text.
     *
     * @return void
     */
    protected function validate_data(): void {
        parent::validate_data();
        $this->refuse_text_in_other();
        foreach (['subject', 'body', 'fullmessage'] as $key) {
            if (is_array($this->other) && array_key_exists($key, $this->other)) {
                throw new \coding_exception("nudge_sent carries no message text: other['{$key}'] is not allowed");
            }
        }
        if (empty($this->relateduserid)) {
            throw new \coding_exception('nudge_sent event requires relateduserid');
        }
        if (empty($this->other['occasion'])) {
            throw new \coding_exception('nudge_sent event requires other[occasion]');
        }
    }

    /**
     * Mapping of `objectid` for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping(): array {
        return ['db' => 'block_elediaai_tutor_nudgelog', 'restore' => base::NOT_MAPPED];
    }

    /**
     * Mapping of `other` for backup and restore.
     *
     * @return array
     */
    public static function get_other_mapping(): array {
        return ['occasion' => base::NOT_MAPPED, 'blockinstanceid' => base::NOT_MAPPED];
    }
}
