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
 * The two lines beside the arc, and what a screen reader says for arc and lines together.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\output;

use local_elediaai_core\local\course_path;

/**
 * The words beside the arc: one rule for the course head, the course cards and "Today" (#270).
 *
 * Der Bogen zeigt gross eine Zahl. Zeile 1 setzt sie fuers Auge fort und
 * wiederholt nichts („2“ + „von 3 Kapiteln“); weil der Bogen das als Bild
 * mit Namen schon ansagt, ist sie vor Screenreadern zu verbergen
 * ({@see self::$line1hidden}). Zeile 2 nennt die Schritte. Vorgelesen wird
 * {@see self::$spoken}: der Name des Bogens und Zeile 2.
 *
 * - Ohne Fortschritt: Zahl 4, Zeile 1 „Kapitel“, Zeile 2 „8 Schritte“;
 *   vorgelesen „4 Kapitel, 8 Schritte“.
 * - Noch nicht begonnen: 1, „von 3 Kapiteln“, „0 von 12 Schritten“;
 *   „Noch nicht begonnen, 3 Kapitel, 0 von 12 Schritten“.
 * - Mittendrin: 2, „von 3 Kapiteln“, „4 von 12 Schritten“;
 *   „Kapitel 2 von 3, 4 von 12 Schritten“.
 * - Ohne markiertes Kapitel: 3, „Kapitel“, „9 von 12 Schritten“;
 *   „2 von 3 Kapiteln abgeschlossen, 9 von 12 Schritten“.
 * - Fertig: Haken, „Alle 3 Kapitel erledigt“, „12 von 12 Schritten“;
 *   „Kurs abgeschlossen, 3 Kapitel, 12 von 12 Schritten“.
 *
 * Ein Kapitel zeichnet keinen Bogen ({@see progress_arc::is_drawn()}): dann
 * steht Zeile 1 allein fuer sich („1 Kapitel“, fertig „1 Kapitel erledigt“),
 * wird gelesen, und vorgelesen wird „1 Kapitel, 1 von 3 Schritten“.
 *
 * Alles reiner Text, in der Vorlage einmal maskiert.
 */
final class progress_lines {
    /**
     * Constructor.
     *
     * @param string $line1 First line: continues the number of the arc, or stands alone without one.
     * @param string $line2 Second line: the steps; '' when the course has none.
     * @param bool $line1hidden Whether line 1 only repeats what the arc already says to a screen reader.
     * @param string $spoken What a screen reader should hear for arc and both lines.
     * @param bool $drawn Whether the arc is drawn at all.
     */
    public function __construct(
        /** @var string First line. */
        public readonly string $line1,
        /** @var string Second line. */
        public readonly string $line2,
        /** @var bool Whether line 1 is for the eye only. */
        public readonly bool $line1hidden,
        /** @var string Text for screen readers. */
        public readonly string $spoken,
        /** @var bool Whether the arc is drawn. */
        public readonly bool $drawn,
    ) {
    }

    /**
     * The lines of a course path.
     *
     * @param course_path $path The path.
     * @return self Empty lines for a path without chapters.
     */
    public static function from_path(course_path $path): self {
        $total = $path->count_chapters();
        if ($total === 0) {
            return new self('', '', false, '', false);
        }
        $drawn = progress_arc::is_drawn($total);

        if (!$path->has_progress()) {
            $line2 = self::steps(null, $path->count_steps());
            $line1 = $drawn
                ? get_string('path_lines_chapters', 'local_elediaai_core')
                : get_string('path_chapters_one', 'local_elediaai_core');
        } else {
            $line2 = self::steps($path->count_done(), $path->count_tracked());
            if ($path->is_complete()) {
                $line1 = $drawn
                    ? get_string('path_lines_alldone', 'local_elediaai_core', $total)
                    : get_string('path_lines_alldone_one', 'local_elediaai_core');
            } else if (!$drawn) {
                $line1 = get_string('path_chapters_one', 'local_elediaai_core');
            } else if (!$path->current_chapter()) {
                // Kein Kapitel markiert: der Bogen zeigt die Zahl der Kapitel.
                $line1 = get_string('path_lines_chapters', 'local_elediaai_core');
            } else {
                $line1 = get_string('path_lines_ofchapters', 'local_elediaai_core', $total);
            }
        }

        $first = $drawn ? progress_arc::from_path($path)->label() : $line1;
        $spoken = $line2 === '' ? $first
            : get_string('path_lines_spoken', 'local_elediaai_core', (object) ['first' => $first, 'second' => $line2]);

        return new self($line1, $line2, $drawn, $spoken, $drawn);
    }

    /**
     * "8 steps" without progress, "4 of 12 steps" with it; the singular handled.
     *
     * @param int|null $done Completed steps, null without progress.
     * @param int $total Steps (with progress: the tracked ones).
     * @return string '' without steps.
     */
    public static function steps(?int $done, int $total): string {
        if ($total === 0) {
            return '';
        }
        if ($done === null) {
            return $total === 1
                ? get_string('path_steps_one', 'local_elediaai_core')
                : get_string('path_steps', 'local_elediaai_core', $total);
        }
        return $total === 1
            ? get_string('path_lines_stepsdone_one', 'local_elediaai_core', $done)
            : get_string('path_lines_stepsdone', 'local_elediaai_core', (object) ['done' => $done, 'total' => $total]);
    }

    /**
     * Template context.
     *
     * @return array{haslines: bool, line1: string, line2: string, hasline2: bool, line1hidden: bool, spoken: string,
     *     isdrawn: bool}
     */
    public function export(): array {
        return [
            'haslines' => $this->line1 !== '',
            'line1' => $this->line1,
            'line2' => $this->line2,
            'hasline2' => $this->line2 !== '',
            'line1hidden' => $this->line1hidden,
            'spoken' => $this->spoken,
            'isdrawn' => $this->drawn,
        ];
    }
}
