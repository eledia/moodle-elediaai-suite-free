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
 * The line: every step of a course as a dot, grouped by chapter.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\output;

use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use local_elediaai_core\local\course_path;
use local_elediaai_core\local\course_path\chapter;
use local_elediaai_core\local\course_path\step;

/**
 * Steps as linked dots, chapters joined by dotted connectors, optionally with chapter names and a "you are here" halo.
 *
 * Jeder Punkt ist ein Link mit zugaenglichem Namen ("Name, erledigt").
 * Schritte ohne Ziel (ein Textfeld) stehen als Punkt ohne Link da. Der Halo
 * markiert die Aktivitaet, deren Seite gerade offen ist -- das ist etwas
 * anderes als "hier", der Schritt, mit dem es weitergeht, und beide koennen
 * auf verschiedenen Punkten stehen.
 */
final class course_line implements named_templatable, renderable {
    /** @var int Hit area of a step, px. */
    private const STEP_PX = 24;
    /** @var int Hit area of the step whose page is open, px. */
    private const VIEWING_STEP_PX = 32;
    /** @var float Width of one character of a chapter name, px (label type, generous). */
    private const CHAR_PX = 7.6;
    /** @var int Padding and gap around a name, px. */
    private const NAME_PAD_PX = 14;
    /** @var int Narrowest connector between two chapters in the full state, px (with margins). */
    private const CONNECTOR_PX = 36;
    /** @var int Hit area of a chapter shown as one dot, px. */
    private const DOT_TARGET_PX = 44;
    /** @var int Narrowest connector between dots, px (with margins). */
    private const DOT_CONNECTOR_PX = 12;
    /** @var int Most a focus name counts with, px; longer names end in an ellipsis. */
    private const FOCUS_NAME_PX = 160;
    /** @var int Allowance for focus rings and rounding, px. */
    private const SAFETY_PX = 16;
    /** @var int Width steps of the container queries, rem. */
    public const BUCKET_REM = 4;
    /** @var int Smallest step, rem. */
    public const BUCKET_MIN_REM = 16;
    /** @var int Largest step, rem (styles.css has a rule for every step up to here). */
    public const BUCKET_MAX_REM = 128;

    /**
     * Constructor.
     *
     * @param course_path $path The path to draw.
     * @param bool $showlabels Whether chapter names stand under the dots.
     * @param int $viewingcmid The activity whose page is open (halo), 0 for none.
     * @param bool $includeintro Whether section 0 is drawn as a group of its own.
     * @param string $label Accessible name of the navigation; '' for "Path through the course".
     * @param int $viewingsectionid Section id of the chapter whose page is open, 0 for none (since 1.6.2).
     */
    public function __construct(
        /** @var course_path The path to draw. */
        private readonly course_path $path,
        /** @var bool Whether chapter names are shown. */
        private readonly bool $showlabels = true,
        /** @var int The activity whose page is open. */
        private readonly int $viewingcmid = 0,
        /** @var bool Whether section 0 is drawn. */
        private readonly bool $includeintro = false,
        /** @var string Accessible name of the navigation. */
        private readonly string $label = '',
        /** @var int Section id of the chapter whose page is open. */
        private readonly int $viewingsectionid = 0,
    ) {
    }

    /**
     * The accessible name of one step.
     *
     * @param step $step The step.
     * @param bool $tracked Whether the path carries states.
     * @return string
     */
    public static function step_label(step $step, bool $tracked): string {
        // Reiner Text: das Ergebnis steht in aria-label und wird dort einmal
        // maskiert (#298).
        if (!$tracked || !$step->tracked) {
            return $step->plain_name();
        }
        return get_string('path_step_' . $step->state, 'local_elediaai_core', $step->plain_name());
    }

    /**
     * Template context.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $tracked = $this->path->is_tracked();
        $chapters = [];
        foreach ($this->path->get_chapters($this->includeintro) as $chapter) {
            $steps = [];
            foreach ($chapter->steps as $step) {
                $steps[] = [
                    'cmid' => $step->cmid,
                    // Formatiertes HTML, nur fuer den Elementinhalt (#298).
                    'name' => $step->name,
                    'label' => self::step_label($step, $tracked),
                    // Plain text for line.js, which renames a step it completes (#270).
                    'plainname' => $step->tracked ? $step->plain_name() : '',
                    'url' => $step->url,
                    'haslink' => $step->url !== '' && $step->reachable,
                    'state' => $step->state,
                    'isviewing' => $this->viewingcmid > 0 && $step->cmid === $this->viewingcmid,
                ];
            }
            $positionlabel = $chapter->is_intro() ? '' : sprintf('%02d', $chapter->position);
            $plainname = trim($positionlabel . ' ' . $chapter->plain_name());
            $chapters[] = [
                'number' => $chapter->number,
                'position' => $chapter->position,
                // Zweistellig wie im Kursatlas: "01 Grundlagen".
                'positionlabel' => $positionlabel,
                'name' => $chapter->name,
                // Name und Zustand als reiner Text, fuer aria-label und title:
                // Steht das Kapitel als Punkt da, ist das sein Name (1.8.4).
                'chapterlabel' => self::chapter_label($plainname, $chapter, $tracked),
                'namelength' => \core_text::strlen($plainname),
                'url' => $chapter->url,
                'haslink' => $chapter->reachable,
                'state' => $chapter->state,
                'iscurrent' => $chapter->state === course_path::HERE,
                // Die Kapitelseite ist offen (#275): eigene Markierung, getrennt von
                // "hier geht es weiter". Ihr Name traegt dann aria-current="page".
                'isviewing' => $this->viewingsectionid > 0 && $chapter->sectionid === $this->viewingsectionid,
                'isfocus' => false,
                'at' => '',
                'align' => '',
                'isintro' => $chapter->is_intro(),
                'hidden' => $chapter->hidden,
                'restricted' => $chapter->restricted,
                'hassteps' => $steps !== [],
                'steps' => $steps,
            ];
        }
        // Stagger of the filled dots when the line appears (#270): one step
        // per dot, the whole line within the span of the arc.
        $count = array_sum(array_map(static fn(array $c): int => count($c['steps']), $chapters));
        $stagger = progress_arc::stagger($count);
        $k = 0;
        foreach ($chapters as &$item) {
            foreach ($item['steps'] as &$stepitem) {
                $stepitem['i'] = $stagger[$k++];
            }
            unset($stepitem);
        }
        unset($item);
        $focus = self::focus_index($chapters);
        if ($focus !== null) {
            $chapters[$focus]['isfocus'] = true;
            $at = self::place($focus, count($chapters));
            // Die Stelle in der Linie als Zahl fuer CSS, immer mit Punkt.
            $chapters[$focus]['at'] = rtrim(rtrim(sprintf('%.3F', $at), '0'), '.');
            $chapters[$focus]['align'] = self::alignment($at);
        }
        return [
            'label' => $this->label ?: get_string('path_line_label', 'local_elediaai_core'),
            'showlabels' => $this->showlabels,
            'istracked' => $tracked,
            'haschapters' => $chapters !== [],
            'modeclasses' => $this->showlabels && $chapters !== [] ? self::mode_classes($chapters, (int) $focus) : '',
            'chapters' => $chapters,
        ];
    }

    /**
     * The accessible name of a chapter: position, name and, where it applies, state.
     *
     * @param string $plainname Position and name as plain text ("01 Grundlagen").
     * @param chapter $chapter The chapter.
     * @param bool $tracked Whether the path carries states.
     * @return string Plain text, escaped once by the template.
     */
    private static function chapter_label(string $plainname, chapter $chapter, bool $tracked): string {
        $parts = [$plainname];
        if ($tracked) {
            $parts[] = get_string('path_chapter_' . $chapter->state, 'local_elediaai_core');
        }
        if ($chapter->restricted) {
            $parts[] = get_string('path_chapter_restricted', 'local_elediaai_core');
        } else if ($chapter->hidden) {
            $parts[] = get_string('hiddenfromstudents');
        }
        return implode(', ', $parts);
    }

    /**
     * The place of a chapter in the line, from 0 (first) to 1 (last).
     *
     * @param int $index Index of the chapter.
     * @param int $count Number of chapters.
     * @return float
     */
    public static function place(int $index, int $count): float {
        return $count > 1 ? $index / ($count - 1) : 0.0;
    }

    /**
     * Where the name of the focus chapter is aligned below its dots (since 1.8.5).
     *
     * Mittig unter der Gruppe; nahe am Anfang oder Ende der Linie buendig mit
     * ihr, damit der Name nicht ueber die Linie hinausragt. Die Breite, die er
     * dabei hat, rechnet styles.css aus der Stelle (--eai-line-at).
     *
     * @param float $at Place in the line, 0 to 1.
     * @return string start, center or end
     */
    public static function alignment(float $at): string {
        if ($at <= 0.2) {
            return 'start';
        }
        return $at >= 0.8 ? 'end' : 'center';
    }

    /**
     * The chapter shown in full when not every chapter fits: the open one, else "here", else the first.
     *
     * @param array $chapters Exported chapters.
     * @return int|null Index into $chapters, null when there is none.
     */
    public static function focus_index(array $chapters): ?int {
        foreach (['isviewing', 'iscurrent'] as $key) {
            foreach ($chapters as $index => $chapter) {
                if (!empty($chapter[$key])) {
                    return $index;
                }
            }
        }
        return $chapters ? array_key_first($chapters) : null;
    }

    /**
     * Estimated widths in px of the full and the focus state of the labelled line.
     *
     * Die Schaetzung ist bewusst grosszuegig: Lieber eine Stufe frueher in den
     * engeren Zustand als ein Name, der ueber den Rand laeuft. Ein Schritt
     * braucht seine Trefferflaeche (24 px, der gerade offene 32 px), ein Name
     * rund 7,6 px je Zeichen in der Schrift der Etiketten, ein Verbinder
     * mindestens 36 px. Im Fokuszustand ist jedes andere Kapitel ein Punkt
     * mit 44 px Ziel und 12 px Verbinder; der Name des Fokuskapitels endet bei
     * Bedarf mit Auslassung (12em) und zaehlt hoechstens mit 160 px.
     *
     * @param array $chapters Exported chapters (steps, namelength, hassteps).
     * @param int $focus Index of the focus chapter.
     * @return array{focus: int, full: int}
     */
    public static function mode_widths(array $chapters, int $focus): array {
        $full = 0;
        $count = 0;
        $focuswidth = 0;
        foreach ($chapters as $index => $chapter) {
            $count++;
            $steps = 0;
            foreach ($chapter['steps'] as $step) {
                $steps += !empty($step['isviewing']) ? self::VIEWING_STEP_PX : self::STEP_PX;
            }
            $steps = max($steps, self::STEP_PX);
            $name = (int) ceil($chapter['namelength'] * self::CHAR_PX) + self::NAME_PAD_PX;
            $full += max($steps, $name);
            if ($index === $focus) {
                $focuswidth = max($steps, min($name, self::FOCUS_NAME_PX));
            }
        }
        $gaps = max(0, $count - 1);
        return [
            'focus' => $focuswidth + $gaps * (self::DOT_TARGET_PX + self::DOT_CONNECTOR_PX) + self::SAFETY_PX,
            'full' => $full + $gaps * self::CONNECTOR_PX + self::SAFETY_PX,
        ];
    }

    /**
     * The width classes of the labelled line: from which container width the focus and the full state apply.
     *
     * Die Schwellen stehen als Stufen zu 4rem in styles.css (Container-Abfragen
     * `eai-line`); hier wird auf die naechste Stufe aufgerundet. Ueber der
     * hoechsten Stufe gibt es den Zustand nicht. Unter der Fokusschwelle steht
     * jedes Kapitel als Punkt da.
     *
     * @param array $chapters Exported chapters.
     * @param int $focus Index of the focus chapter.
     * @return string Classes, e.g. "eai-line--focus-24 eai-line--full-56".
     */
    public static function mode_classes(array $chapters, int $focus): string {
        $classes = [];
        foreach (self::mode_widths($chapters, $focus) as $mode => $px) {
            $step = self::bucket_rem($px);
            if ($step !== null) {
                $classes[] = 'eai-line--' . $mode . '-' . $step;
            }
        }
        return implode(' ', $classes);
    }

    /**
     * The container width step (rem) at which a width in px fits, or null above the last step.
     *
     * @param int $px Width in px.
     * @return int|null
     */
    public static function bucket_rem(int $px): ?int {
        $rem = (int) (ceil($px / 16 / self::BUCKET_REM) * self::BUCKET_REM);
        $rem = max($rem, self::BUCKET_MIN_REM);
        return $rem > self::BUCKET_MAX_REM ? null : $rem;
    }

    /**
     * Template name.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'local_elediaai_core/course_line';
    }
}
