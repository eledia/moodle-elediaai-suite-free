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
 * One step on the path through a course.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local\course_path;

use local_elediaai_core\local\course_path;

/**
 * An activity as the path sees it: what it is called, where it leads, and how far the person is.
 *
 * Ein Wertobjekt ohne Verhalten. Gebaut wird es von
 * {@see course_path::for_course()}; Tests und die Entwicklerseite bauen es
 * mit erfundenen Werten direkt.
 */
final class step {
    /**
     * Constructor.
     *
     * @param int $cmid Course module id.
     * @param string $name Activity name as `cm_info::get_formatted_name()` returns it: formatted
     *     HTML (entities escaped). Output unescaped only on its own in element content;
     *     use plain_name() everywhere else ({@see course_path}, "Namen").
     * @param string $url Activity URL, or '' when the activity has none (a label, for example).
     * @param string $modname Module name, for example `page` or `quiz`.
     * @param string $state One of {@see course_path::OPEN}, {@see course_path::HERE}, {@see course_path::DONE}.
     * @param bool $tracked Whether completion is tracked for this activity and this person.
     * @param bool $reachable Whether the person may open the activity now.
     * @param int $chapter Section number of the chapter the step belongs to.
     * @param int $sectionid Id of the section the activity sits in (a subsection for nested steps).
     * @param bool $insubsection Whether the activity sits in a subsection of its chapter.
     */
    public function __construct(
        /** @var int Course module id. */
        public readonly int $cmid,
        /** @var string Activity name, formatted HTML ({@see course_path}, "Namen"). */
        public readonly string $name,
        /** @var string Activity URL, or '' when there is none. */
        public readonly string $url,
        /** @var string Module name. */
        public readonly string $modname,
        /** @var string open, here or done. */
        public readonly string $state,
        /** @var bool Whether completion is tracked for this step. */
        public readonly bool $tracked = false,
        /** @var bool Whether the person may open the activity now. */
        public readonly bool $reachable = true,
        /** @var int Section number of the chapter. */
        public readonly int $chapter = 0,
        /** @var int Id of the section the activity sits in. */
        public readonly int $sectionid = 0,
        /** @var bool Whether the activity sits in a subsection. */
        public readonly bool $insubsection = false,
    ) {
    }

    /**
     * The activity name as plain text, for labels, attributes and string placeholders (#298).
     *
     * @return string Plain text; escape it once on output, never print it unescaped.
     */
    public function plain_name(): string {
        return course_path::plain_text($this->name);
    }

    /**
     * Whether the person has completed this step.
     *
     * @return bool
     */
    public function is_done(): bool {
        return $this->state === course_path::DONE;
    }

    /**
     * Whether this is the step the person should continue with.
     *
     * @return bool
     */
    public function is_here(): bool {
        return $this->state === course_path::HERE;
    }
}
