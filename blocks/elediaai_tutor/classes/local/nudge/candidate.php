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
 * One person with one occasion for a hint (task58).
 *
 * The placeholders are facts of the occasion only -- the name of the
 * activity or discussion, a date, a link --, never anything from a
 * conversation with the tutor.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class candidate {
    /**
     * Constructor.
     *
     * @param int $userid The person.
     * @param int $objectid The object of the occasion (course module, discussion).
     * @param array{name: string, url: string, time?: int} $params Placeholders of the text.
     */
    public function __construct(
        /** @var int The person. */
        public readonly int $userid,
        /** @var int The object of the occasion. */
        public readonly int $objectid,
        /** @var array Placeholders of the text. */
        public readonly array $params
    ) {
    }
}
