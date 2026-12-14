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

namespace block_elediaai_tutor\local\nudge;

/**
 * An occasion for a proactive hint of the pilot (task58, feat16).
 *
 * One class per occasion; {@see nudger::occasions()} lists them, so a new
 * occasion is a new class and no change to the task (former nudging concept,
 * section 5.3, now task66 in docs/04-tasks.md). An occasion only finds candidates: limits, preferences, the text and
 * the sending belong to {@see nudger}.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface occasion {
    /**
     * The id of the occasion, stored in the log and part of the language string keys.
     *
     * @return string At most 32 characters.
     */
    public function id(): string;

    /**
     * Who has this occasion in a course now.
     *
     * The current time comes from \core\clock, so tests can set it.
     *
     * @param int $courseid The course.
     * @param int $since Objects that arose before this time are left out (look-back).
     * @return candidate[]
     */
    public function detect(int $courseid, int $since): array;

    /**
     * The question the link of the hint puts into the tutor's field, in the current language (task59).
     *
     * Rebuilt when the link is followed, so the log holds no text.
     *
     * @param int $courseid The course.
     * @param int $objectid The object of the occasion.
     * @return string '' when the object no longer exists.
     */
    public function question(int $courseid, int $objectid): string;
}
