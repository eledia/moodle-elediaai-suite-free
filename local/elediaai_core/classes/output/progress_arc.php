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
 * The arc: one course as the dotted arc of the brand mark, plus the number of the chapter one is in.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\output;

use coding_exception;
use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use local_elediaai_core\local\course_path;

/**
 * Chapter dots on a left-open C (250° to 110°), with the current chapter as a ring and its number beside it.
 *
 * Die Geometrie rechnet PHP ({@see self::geometry()}), die Vorlage zeichnet
 * nur. So bleibt die Zeichnung ohne JavaScript richtig und laesst sich
 * pruefen, ohne einen Browser zu starten.
 *
 * Die Punkte stehen in festem Abstand (20 Grad, die Teilung von acht
 * Kapiteln), die Gruppe mittig auf dem C (#270): Zwei oder drei Kapitel
 * stehen dicht beieinander links in der Mitte und lesen sich als ein
 * Zeichen, nicht als verirrte Punkte an den Enden. Erst ab neun Kapiteln
 * reicht das C nicht mehr, dann schrumpft der Abstand, bis die Gruppe das
 * ganze C fuellt. Ein einzelnes Kapitel bekommt keinen Bogen
 * ({@see self::is_drawn()}); die Textzeile daneben sagt alles.
 *
 * Ueber zwoelf Kapiteln wird aus den Punkten eine Linie auf demselben C:
 * dreizehn Punkte auf 73 Einheiten Bogenlaenge waeren kleiner als drei
 * Einheiten und stiessen aneinander. Das C bleibt, damit ein Kurs mit
 * zwanzig Kapiteln auf der Karte dieselbe Form und Groesse hat wie einer mit
 * drei; die Linie fuellt sich anteilig, der Ring steht auf dem Kapitel, in
 * dem man ist.
 */
final class progress_arc implements named_templatable, renderable {
    /** @var string Course card. */
    public const SIZE_SMALL = 'small';

    /** @var string Dashboard, "continue learning". */
    public const SIZE_MEDIUM = 'medium';

    /** @var string Course header. */
    public const SIZE_LARGE = 'large';

    /** @var int Above this many chapters the arc is drawn as a line. */
    public const MAX_DOTS = 12;

    /** @var float Degrees between neighbouring dots while the C has room: the spacing of eight chapters. */
    public const STEP = 20.0;

    /** @var float Dot radius while the spacing is fixed. */
    private const FIXED_R = 4.0;

    /** @var float Centre x of the circle the arc sits on. */
    private const CX = 40.0;

    /** @var float Centre y of the circle the arc sits on. */
    private const CY = 40.0;

    /** @var float Radius of the circle the arc sits on. */
    private const RADIUS = 30.0;

    /** @var float Angle of the first chapter, top right of the C. */
    private const FROM = 250.0;

    /** @var float Angle of the last chapter, bottom right of the C. */
    private const TO = 110.0;

    /** @var string The part of the 80x80 square the C occupies. */
    public const VIEWBOX = '3 3 35 74';

    /** @var string[] Chapter states in order. */
    private array $states;

    /** @var \moodle_url|null Where the arc leads when it is a link (#270). */
    private ?\moodle_url $url = null;

    /** @var string Accessible name of the link. */
    private string $linklabel = '';

    /** @var string[] One hint per chapter ("02 Kommunikation · erledigt"), empty for none. */
    private array $hints = [];

    /** @var float Longest stagger of the dots, in steps of --eai-motion-stagger (6 x 40 ms = 240 ms). */
    private const STAGGER_SPAN = 6.0;

    /**
     * @var float Longest stagger while the number counts along, in steps of the counting unit
     * (6 x --eai-motion-stagger = 240 ms): 4 x 240 ms = 960 ms to the last dot.
     */
    private const COUNT_SPAN = 4.0;

    /**
     * Constructor.
     *
     * @param string[] $states One state per chapter (`open`, `here`, `done`), in course order.
     * @param bool $tracked Whether completion is tracked; without it the arc shows no state, and the number of chapters.
     * @param string $size One of the SIZE_ constants.
     * @param bool|null $complete Whether the course is complete; null derives it from the states.
     * @param bool $started Whether the person has completed anything yet (changes only the accessible name).
     */
    public function __construct(
        array $states,
        /** @var bool Whether completion is tracked. */
        private readonly bool $tracked = true,
        /** @var string Size. */
        private readonly string $size = self::SIZE_MEDIUM,
        /** @var bool|null Whether the course is complete. */
        private readonly ?bool $complete = null,
        /** @var bool Whether the person has completed anything yet. */
        private readonly bool $started = true,
    ) {
        if (!in_array($size, [self::SIZE_SMALL, self::SIZE_MEDIUM, self::SIZE_LARGE], true)) {
            throw new coding_exception('Unknown arc size: ' . $size);
        }
        $this->states = array_values(array_map(
            fn(string $state): string => $this->tracked ? $state : course_path::OPEN,
            $states
        ));
    }

    /**
     * The arc of a course path.
     *
     * @param course_path $path The path.
     * @param string $size One of the SIZE_ constants.
     * @return self
     */
    public static function from_path(course_path $path, string $size = self::SIZE_MEDIUM): self {
        $states = array_map(static fn($chapter): string => $chapter->state, $path->get_chapters());
        return new self($states, $path->is_tracked(), $size, $path->is_complete(), $path->count_done() > 0);
    }

    /**
     * The same arc as one link, optionally with a hint per dot (#270).
     *
     * Bogen und Zahl werden zusammen ein Ziel (die Kursuebersicht), keine
     * Links je Punkt. Die Hinweise nennen Kapitel und Stand; sie stehen beim
     * Ueberfahren am Punkt und bei Tastaturfokus als Liste, und dieselbe
     * Liste beschreibt den Link fuer Screenreader. Ist der Bogen eine Linie
     * (ueber {@see self::MAX_DOTS} Kapiteln), entfallen die Hinweise.
     *
     * @param \moodle_url $url Target of the link.
     * @param string $label Accessible name of the link, plain text.
     * @param string[] $hints One plain-text hint per chapter, in course order; empty for none.
     * @return self A copy.
     */
    public function with_link(\moodle_url $url, string $label, array $hints = []): self {
        $copy = clone $this;
        $copy->url = $url;
        $copy->linklabel = $label;
        $copy->hints = count($hints) === count($this->states) ? array_values($hints) : [];
        return $copy;
    }

    /**
     * The hint of every chapter of a path: position, name and state.
     *
     * @param course_path $path The path.
     * @return string[] Plain text, one per chapter, e.g. "02 Kommunikation · erledigt".
     */
    public static function chapter_hints(course_path $path): array {
        $hints = [];
        foreach ($path->get_chapters() as $chapter) {
            $parts = [trim(sprintf('%02d', $chapter->position) . ' ' . $chapter->plain_name())];
            if ($path->is_tracked()) {
                $parts[] = get_string('path_chapter_' . $chapter->state, 'local_elediaai_core');
            }
            if ($chapter->restricted) {
                $parts[] = get_string('path_chapter_restricted', 'local_elediaai_core');
            }
            $hints[] = implode(' · ', $parts);
        }
        return $hints;
    }

    /**
     * The stagger step of each dot when the arc appears.
     *
     * Die Punkte fuellen sich nacheinander, die ganze Staffel bleibt unter
     * {@see self::STAGGER_SPAN} Schritten (240 ms bei 40 ms je Schritt): bis
     * sieben Kapitel ein Schritt je Punkt, darueber enger.
     *
     * Zaehlt die Zahl mit (seit 1.13.1), ist der Takt langsamer: ein Schritt
     * ist dann 240 ms (`.eai-arc--counting`, sechs Staffelschritte; seit
     * 1.13.2, vorher 120 ms -- das Zaehlen war zu schnell vorbei), und bis
     * zum letzten Punkt vergehen hoechstens {@see self::COUNT_SPAN} Schritte
     * (960 ms) -- ab sechs Kapiteln wird der Schritt kuerzer.
     *
     * @param int $count Number of chapters.
     * @param bool $counting Whether the number counts along (slower unit, shorter span).
     * @return float[] One step per dot, from 0.
     */
    public static function stagger(int $count, bool $counting = false): array {
        if ($count < 2) {
            return array_fill(0, max(0, $count), 0.0);
        }
        $step = min(1.0, ($counting ? self::COUNT_SPAN : self::STAGGER_SPAN) / ($count - 1));
        $steps = [];
        for ($i = 0; $i < $count; $i++) {
            $steps[] = round($i * $step, 2);
        }
        return $steps;
    }

    /**
     * Whether a course with this many chapters gets an arc at all.
     *
     * Ein Kapitel ist kein Weg: ein einzelner Punkt auf einem leeren C liest
     * sich als Fleck. Dann steht nur die Textzeile, kein Bogen.
     *
     * @param int $count Number of chapters.
     * @return bool
     */
    public static function is_drawn(int $count): bool {
        return $count > 1;
    }

    /**
     * Where the dots sit for a number of chapters, in the 80x80 square of the brand mark.
     *
     * Bis acht Kapitel stehen die Punkte 20 Grad auseinander (Radius 4), die
     * Gruppe mittig um 180 Grad, die linke Mitte des C. Ab neun Kapiteln
     * fuellt die Gruppe das ganze C von 250 bis 110 Grad, der Abstand
     * schrumpft, der Punktradius ist 3,6 -- und nie mehr, als zwischen zwei
     * Nachbarn Platz ist (eine Einheit Luft). Bei 11 und 12 Kapiteln greift
     * diese Grenze. Ein Kapitel oder keins: keine Punkte.
     *
     * @param int $count Number of chapters.
     * @return array{mode: string, dots: array, track: string, ring: array{r: float, stroke: float}}
     *     mode `none` (fewer than two chapters), `dots` or `line` (above {@see self::MAX_DOTS});
     *     dots: list of [cx, cy, r, angle];
     *     track: SVG path of the whole C (line mode only); ring: radius and stroke of the "here" ring.
     */
    public static function geometry(int $count): array {
        if ($count > self::MAX_DOTS) {
            return [
                'mode' => 'line',
                'dots' => [],
                'track' => self::arc_path(self::FROM, self::TO),
                'ring' => ['r' => 4.2, 'stroke' => 2.6],
            ];
        }
        if (!self::is_drawn($count)) {
            return ['mode' => 'none', 'dots' => [], 'track' => '', 'ring' => ['r' => 0.0, 'stroke' => 0.0]];
        }

        $span = self::FROM - self::TO;
        if (($count - 1) * self::STEP <= $span) {
            // Fester Abstand, Gruppe mittig um die linke Mitte des C.
            $step = self::STEP;
            $r = self::FIXED_R;
        } else {
            $step = $span / ($count - 1);
            $r = 3.6;
        }
        $chord = 2 * self::RADIUS * sin(deg2rad($step / 2));
        $r = min($r, round(($chord - 1) / 2, 1));
        $first = 180.0 + $step * ($count - 1) / 2;

        $dots = [];
        for ($i = 0; $i < $count; $i++) {
            $angle = $first - $i * $step;
            [$x, $y] = self::point($angle);
            $dots[] = ['cx' => $x, 'cy' => $y, 'r' => $r, 'angle' => round($angle, 2)];
        }

        // Ring und Strich wie im Mockup: 4 -> 4,2/2,6, 3,6 -> 3,8/2,6.
        $ring = ['r' => round($r + 0.2, 1), 'stroke' => round(min(2.6, 0.72 * $r), 1)];

        return ['mode' => 'dots', 'dots' => $dots, 'track' => '', 'ring' => $ring];
    }

    /**
     * A point on the circle of the mark.
     *
     * @param float $angle Degrees, screen coordinates (y down), 0 = right.
     * @return float[] [x, y], rounded to one decimal.
     */
    private static function point(float $angle): array {
        $rad = deg2rad($angle);
        return [
            round(self::CX + self::RADIUS * cos($rad), 1),
            round(self::CY + self::RADIUS * sin($rad), 1),
        ];
    }

    /**
     * An SVG path along the C from one angle to a smaller one.
     *
     * @param float $from Start angle.
     * @param float $to End angle, smaller than $from.
     * @return string
     */
    private static function arc_path(float $from, float $to): string {
        [$x1, $y1] = self::point($from);
        [$x2, $y2] = self::point($to);
        $large = ($from - $to) > 180 ? 1 : 0;
        // Gegen den Uhrzeigersinn (sweep 0): von oben ueber links nach unten.
        return sprintf('M %s %s A %s %s 0 %d 0 %s %s', $x1, $y1, self::RADIUS, self::RADIUS, $large, $x2, $y2);
    }

    /**
     * Whether the course counts as complete.
     *
     * @return bool
     */
    private function is_complete(): bool {
        if ($this->complete !== null) {
            return $this->tracked && $this->complete;
        }
        return $this->tracked && $this->states !== []
            && !array_diff($this->states, [course_path::DONE]);
    }

    /**
     * 1-based position of the chapter marked "here", or 0.
     *
     * @return int
     */
    private function current(): int {
        $index = array_search(course_path::HERE, $this->states, true);
        return $index === false ? 0 : $index + 1;
    }

    /**
     * The accessible name of the arc.
     *
     * @return string
     */
    public function label(): string {
        $total = count($this->states);
        $chapters = $total === 1
            ? get_string('path_chapters_one', 'local_elediaai_core')
            : get_string('path_chapters', 'local_elediaai_core', $total);
        if (!$this->tracked) {
            return $chapters;
        }
        if ($this->is_complete()) {
            return get_string('path_arc_complete', 'local_elediaai_core', $chapters);
        }
        $current = $this->current();
        if ($current && !$this->started) {
            return get_string('path_arc_notstarted', 'local_elediaai_core', $chapters);
        }
        if ($current) {
            return get_string('path_arc_current', 'local_elediaai_core', (object) ['current' => $current, 'total' => $total]);
        }
        $done = count(array_keys($this->states, course_path::DONE, true));
        return get_string('path_arc_progress', 'local_elediaai_core', (object) ['done' => $done, 'total' => $total]);
    }

    /**
     * Template context.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $count = count($this->states);
        $geometry = self::geometry($count);
        $complete = $this->is_complete();
        $current = $this->tracked && !$complete ? $this->current() : 0;
        // In der Mitte steht immer etwas (#270): mit eigenem Fortschritt das
        // Kapitel, in dem man ist; ohne (Lehrende, Gaeste) und wo keins
        // markiert ist, die Zahl der Kapitel; ein fertiger Kurs den Haken.
        $number = $complete ? 0 : ($current ?: $count);

        $hashints = $this->url !== null && $this->hints !== [] && $geometry['mode'] === 'dots';
        // Die Zahl zaehlt mit, wenn sie die Stelle des Rings ist (#270): dann
        // sind es genau so viele Punkte bis zum Ring, wie die Zahl sagt. Die
        // Zahl der Kapitel (ohne Fortschritt), der Haken und die Linie ueber
        // zwoelf Kapiteln stehen.
        $counting = $geometry['mode'] === 'dots' && $current > 0;
        $stagger = self::stagger($count, $counting);
        [$vx, $vy, $vw, $vh] = array_map('floatval', explode(' ', self::VIEWBOX));
        $dots = [];
        foreach ($geometry['dots'] as $i => $dot) {
            $state = $this->states[$i];
            $dots[] = $dot + [
                'state' => $state,
                'ishere' => $state === course_path::HERE,
                'isdone' => $state === course_path::DONE,
                'ringr' => $geometry['ring']['r'],
                'stroke' => $geometry['ring']['stroke'],
                'i' => $stagger[$i],
                'hint' => $hashints ? $this->hints[$i] : '',
                // Where the dot sits in the drawing, in percent, for its hint.
                'x' => round(($dot['cx'] - $vx) / $vw * 100, 1),
                'y' => round(($dot['cy'] - $vy) / $vh * 100, 1),
            ];
        }

        $line = null;
        if ($geometry['mode'] === 'line') {
            $done = count(array_keys($this->states, course_path::DONE, true));
            $span = self::FROM - self::TO;
            $line = [
                'track' => $geometry['track'],
                'progress' => $done > 0 ? self::arc_path(self::FROM, self::FROM - $span * $done / $count) : '',
                'hasmarker' => $current > 0,
            ];
            if ($current > 0) {
                [$mx, $my] = self::point(self::FROM - $span * ($current - 0.5) / $count);
                $line += ['mx' => $mx, 'my' => $my, 'mr' => $geometry['ring']['r'], 'mstroke' => $geometry['ring']['stroke']];
            }
        }

        return [
            'isdrawn' => self::is_drawn($count),
            'size' => $this->size,
            'label' => $this->label(),
            'viewbox' => self::VIEWBOX,
            'istracked' => $this->tracked,
            'isline' => $line !== null,
            'dots' => $dots,
            'line' => $line,
            'hasnumber' => $number > 0,
            'number' => $number,
            'iscount' => $number > 0 && $current === 0,
            'counts' => $counting,
            // Abstand zweier Zaehlschritte in Einheiten des Zaehltakts (= Abstand der Punkte).
            'countstep' => $counting && $count > 1 ? round(min(1.0, self::COUNT_SPAN / ($count - 1)), 2) : 1,
            'iscomplete' => $complete,
            'haslink' => $this->url !== null,
            'url' => $this->url ? $this->url->out(false) : '',
            'linklabel' => $this->linklabel,
            'hashints' => $hashints,
            'hintsid' => $hashints ? \html_writer::random_id('eai-arc-hints-') : '',
        ];
    }

    /**
     * Template name.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'local_elediaai_core/progress_arc';
    }
}
