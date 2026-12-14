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
 * One chapter on the path through a course.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local\course_path;

use local_elediaai_core\local\course_path;

/**
 * A top-level section with its steps, counts and state.
 *
 * Zaehler und Zustand werden hier aus den Schritten abgeleitet und nicht
 * uebergeben. So kann ein Kapitel nicht "abgeschlossen" melden, waehrend
 * einer seiner Schritte noch offen ist -- auch nicht in einem Test oder auf
 * der Entwicklerseite, wo die Schritte erfunden sind.
 */
final class chapter {
    /** @var int Completed tracked steps. */
    public readonly int $done;

    /** @var int Tracked steps (the "of" in "2 of 4"). */
    public readonly int $tracked;

    /** @var int All steps, tracked or not. */
    public readonly int $total;

    /** @var string open, here or done. */
    public readonly string $state;

    /**
     * Constructor.
     *
     * @param int $number Section number (0 for the intro).
     * @param int $position 1-based place among the chapters the person sees, 0 for the intro.
     * @param int $sectionid Section id.
     * @param string $name Section name as `get_section_name()` returns it: formatted HTML
     *     (entities escaped). Output unescaped only on its own in element content;
     *     use plain_name() everywhere else ({@see course_path}, "Namen").
     * @param string $url URL of the chapter.
     * @param step[] $steps The steps in course order, subsection content included.
     * @param bool $hidden Whether the section is hidden from students (only teachers see it then).
     * @param bool $restricted Whether access restrictions currently apply to the person.
     * @param bool $reachable Whether the person may open the chapter.
     */
    public function __construct(
        /** @var int Section number, 0 for the intro. */
        public readonly int $number,
        /** @var int 1-based place among visible chapters, 0 for the intro. */
        public readonly int $position,
        /** @var int Section id. */
        public readonly int $sectionid,
        /** @var string Section name, formatted HTML ({@see course_path}, "Namen"). */
        public readonly string $name,
        /** @var string Chapter URL. */
        public readonly string $url,
        /** @var step[] Steps in course order. */
        public readonly array $steps = [],
        /** @var bool Whether the section is hidden from students. */
        public readonly bool $hidden = false,
        /** @var bool Whether access restrictions apply. */
        public readonly bool $restricted = false,
        /** @var bool Whether the person may open the chapter. */
        public readonly bool $reachable = true,
    ) {
        $done = 0;
        $tracked = 0;
        $here = false;
        foreach ($steps as $step) {
            if ($step->tracked) {
                $tracked++;
                $done += $step->is_done() ? 1 : 0;
            }
            $here = $here || $step->is_here();
        }
        $this->done = $done;
        $this->tracked = $tracked;
        $this->total = count($steps);
        if ($here) {
            $this->state = course_path::HERE;
        } else if ($tracked > 0 && $done >= $tracked) {
            $this->state = course_path::DONE;
        } else {
            $this->state = course_path::OPEN;
        }
    }

    /**
     * The section name as plain text, for labels, attributes and string placeholders (#298).
     *
     * @return string Plain text; escape it once on output, never print it unescaped.
     */
    public function plain_name(): string {
        return course_path::plain_text($this->name);
    }

    /**
     * Whether this is section 0, the course intro.
     *
     * @return bool
     */
    public function is_intro(): bool {
        return $this->number === 0;
    }

    /**
     * Whether every tracked step of this chapter is complete.
     *
     * Dieselbe Regel wie `sectioncomplete` im Kurs-Canvas: ohne verfolgte
     * Schritte ist ein Kapitel nie abgeschlossen.
     *
     * @return bool
     */
    public function is_complete(): bool {
        return $this->state === course_path::DONE;
    }

    /**
     * Completed and tracked steps, in the order the Course Canvas returns them.
     *
     * @return int[] [completed, tracked], the shape of `section_presentation::completion_counts()`.
     */
    public function counts(): array {
        return [$this->done, $this->tracked];
    }
}
