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
 * Keeps question and answer text out of the tutor's log entries (feat12.AC01).
 *
 * The standard log keeps `other` for as long as the site keeps its logs and
 * shows it to everyone who may read them. The tutor's turn events describe
 * that something was asked and answered, never what: a key that would carry
 * the text is refused before the event is written, so a later change cannot
 * slip it in unnoticed.
 *
 * Lives outside `classes/event` because the event list of the site treats
 * every class there as an event.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait event_without_text {
    /**
     * Refuse `other` keys that would carry a question or an answer.
     *
     * @return void
     * @throws \coding_exception When `other` names a text key.
     */
    protected function refuse_text_in_other(): void {
        foreach (['message', 'answer', 'prompt'] as $key) {
            if (is_array($this->other) && array_key_exists($key, $this->other)) {
                throw new \coding_exception("The tutor's log entries carry no text: other['{$key}'] is not allowed");
            }
        }
    }
}
