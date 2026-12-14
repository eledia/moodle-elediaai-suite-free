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
 * The path one person takes through one course: chapters, steps and where they stand.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local;

use cm_info;
use completion_info;
use core_courseformat\base as course_format;
use local_elediaai_core\local\course_path\chapter;
use local_elediaai_core\local\course_path\step;
use moodle_url;
use section_info;
use stdClass;

/**
 * Chapters and steps of a course for one person, with the state `open | here | done` on each.
 *
 * Eine Zaehlregel fuer die ganze Suite (Plan "Punkt fuer Punkt", E-03). Bis
 * 1.6.0 zaehlte nur der Kurs-Canvas, in
 * `format_elediaai\local\section_presentation`; Bogen, Linie und das
 * Dashboard brauchen dieselbe Antwort, und sie muessen sie auch unter jedem
 * anderen abschnittsbasierten Kursformat bekommen. Die Regel ist die des
 * Formats, Wort fuer Wort:
 *
 * - **Kapitel** sind die obersten Abschnitte, die das Kursformat der Person
 *   zeigt (`is_section_visible()`). Abschnitt 0 steht als Einstieg dabei
 *   ({@see chapter::is_intro()}), zaehlt aber weder in die Kapitel noch in die
 *   Summen.
 * - **Schritte** sind die Aktivitaeten, die die Kursseite als Zeile zeigt
 *   (`is_visible_on_course_page() && is_of_type_that_can_display()`).
 *   Ein Unterabschnitt (`mod_subsection`) ist selbst kein Schritt; was in ihm
 *   steht, gehoert zu seinem Kapitel, an seiner Stelle in der Kursreihenfolge,
 *   solange die Person den Unterabschnitt oeffnen darf.
 * - **Erledigt** ist ein verfolgter Schritt mit Abschlussstand
 *   `COMPLETION_COMPLETE`, `_PASS` oder `_FAIL`.
 * - **Hier** ist der erste verfolgte, nicht erledigte Schritt in
 *   Kursreihenfolge, den die Person erreichen kann: Schritt sichtbar und
 *   verfuegbar, Kapitel weder verborgen noch eingeschraenkt, nicht im Einstieg.
 *   Es gibt hoechstens einen.
 * - **Ohne Verfolgung** (Website, Kurs oder Person, typisch: Lehrende) gibt es
 *   kein "hier" und keinen Fortschritt; alle Schritte sind `open`, alle Zaehler
 *   null. Abfragbar ueber {@see self::is_tracked()}.
 *
 * **Namen (ai_suite#298).** `chapter::$name` und `step::$name` sind
 * **formatiertes HTML**, so wie Moodle sie liefert (`get_section_name()`,
 * `cm_info::get_formatted_name()`, beide ueber `format_string()`): Entities
 * maskiert (`A &amp; B`), Filter angewandt, Mehrsprach-Markierung aufgeloest.
 * Wer sie ausgibt, haelt sich an eine Regel:
 *
 * - **Allein im Elementinhalt** unmaskiert (`{{{name}}}`). Das ist sicher, weil
 *   der Wert aus `format_string()` stammt, und nur dann.
 * - **Ueberall sonst als reiner Text**: in zusammengesetzten Beschriftungen,
 *   in `aria-label`, `title`, `alt`, in Platzhaltern von `get_string()` und in
 *   Daten fuer JavaScript, das `textContent` schreibt. Dafuer
 *   `chapter::plain_name()`, `step::plain_name()` bzw. {@see self::plain_text()}
 *   fuer andere formatierte Werte (Kursname, Kursbereich): Tags entfernt,
 *   Entities aufgeloest. Das Ergebnis wird danach normal maskiert (`{{label}}`)
 *   und nie unmaskiert ausgegeben.
 *
 * Wer beides vermischt, maskiert doppelt (`A &amp;amp; B`) oder, schlimmer,
 * gibt aufgeloesten Text unmaskiert aus.
 *
 * Gebaut wird je Kurs und Person einmal pro Anfrage, aus `get_fast_modinfo()`
 * und `completion_info`. Fuer die angemeldete Person laedt `get_data()` den
 * Abschlussstand des ganzen Kurses mit einer Abfrage und haelt ihn im
 * Moodle-Cache; der Datenbauer selbst fragt nichts je Aktivitaet ab.
 */
final class course_path {
    /** @var string The step is not completed, or completion is not tracked. */
    public const OPEN = 'open';

    /** @var string The step the person should continue with. */
    public const HERE = 'here';

    /** @var string The step is completed. */
    public const DONE = 'done';

    /** @var array<string, self> Paths built during this request, by "courseid-userid". */
    private static array $cache = [];

    /**
     * Constructor.
     *
     * @param int $courseid Course id (0 for a path built from data).
     * @param int $userid The person (0 for a path built from data).
     * @param bool $tracked Whether completion is tracked for the person.
     * @param chapter[] $chapters All chapters in course order, intro first when present.
     */
    private function __construct(
        /** @var int Course id. */
        public readonly int $courseid,
        /** @var int The person. */
        public readonly int $userid,
        /** @var bool Whether completion is tracked for the person. */
        private readonly bool $tracked,
        /** @var chapter[] All chapters, intro included. */
        private readonly array $chapters,
    ) {
    }

    /**
     * The path of a course for a person, built once per request.
     *
     * @param stdClass|int $courseorid Course record or id.
     * @param int $userid The person; 0 for the current user.
     * @return self
     */
    public static function for_course(stdClass|int $courseorid, int $userid = 0): self {
        global $USER;

        $courseid = is_object($courseorid) ? (int) $courseorid->id : (int) $courseorid;
        $userid = $userid ?: (int) $USER->id;
        $key = $courseid . '-' . $userid;
        if (!isset(self::$cache[$key])) {
            self::$cache[$key] = self::build($courseorid, $userid);
        }
        return self::$cache[$key];
    }

    /**
     * A path from given chapters, without asking Moodle.
     *
     * Fuer Tests und fuer die Entwicklerseite, die die Bausteine mit erfundenen
     * Kursen zeigt.
     *
     * @param chapter[] $chapters Chapters in course order; a chapter with number 0 is the intro.
     * @param bool $tracked Whether the steps carry completion states.
     * @return self
     */
    public static function from_chapters(array $chapters, bool $tracked): self {
        return new self(0, 0, $tracked, array_values($chapters));
    }

    /**
     * Forget the paths built in this request.
     *
     * Noetig, wenn sich der Abschlussstand innerhalb einer Anfrage aendert --
     * in Tests nach jedem `set_module_viewed()` oder `update_state()`.
     *
     * @return void
     */
    public static function reset_caches(): void {
        self::$cache = [];
    }

    /**
     * Build the path from course structure and completion.
     *
     * @param stdClass|int $courseorid Course record or id.
     * @param int $userid The person.
     * @return self
     */
    private static function build(stdClass|int $courseorid, int $userid): self {
        $modinfo = get_fast_modinfo($courseorid, $userid);
        $course = $modinfo->get_course();
        $format = course_get_format($course);
        if (!$format->uses_sections()) {
            return new self((int) $course->id, $userid, false, []);
        }

        $completion = new completion_info($course);
        $tracked = completion_info::is_enabled_for_site()
            && $completion->is_enabled()
            && $completion->is_tracked_user($userid);

        // Erst die Rohdaten, dann die Objekte: welcher Schritt "hier" ist,
        // steht erst fest, wenn alle Kapitel gelesen sind, und Schritte sind
        // unveraenderlich.
        $raw = [];
        $herecmid = 0;
        foreach ($modinfo->get_listed_section_info_all() as $section) {
            if (!$format->is_section_visible($section)) {
                continue;
            }
            $isintro = (int) $section->section === 0;
            $eligible = !$isintro && $section->visible && $section->available && $section->uservisible;
            $steps = [];
            foreach (self::collect($modinfo, $section, true) as [$cm, $parent]) {
                $steptracked = $tracked && $completion->is_enabled($cm) != COMPLETION_TRACKING_NONE;
                $done = $steptracked && self::is_completed($completion, $cm, $userid);
                $reachable = (bool) $cm->uservisible;
                if (!$herecmid && $eligible && $steptracked && !$done && $reachable && $cm->visible) {
                    $herecmid = (int) $cm->id;
                }
                $steps[] = [$cm, $parent, $steptracked, $done, $reachable];
            }
            $raw[] = [$section, $steps];
        }

        $chapters = [];
        $position = 0;
        foreach ($raw as [$section, $steps]) {
            $number = (int) $section->section;
            $objects = [];
            foreach ($steps as [$cm, $parent, $steptracked, $done, $reachable]) {
                $state = self::OPEN;
                if ($done) {
                    $state = self::DONE;
                } else if ((int) $cm->id === $herecmid) {
                    $state = self::HERE;
                }
                $objects[] = new step(
                    cmid: (int) $cm->id,
                    name: $cm->get_formatted_name(),
                    url: $cm->url ? $cm->url->out(false) : '',
                    modname: (string) $cm->modname,
                    state: $state,
                    tracked: $steptracked,
                    reachable: $reachable,
                    chapter: $number,
                    sectionid: (int) $parent->id,
                    insubsection: $parent->id != $section->id,
                );
            }
            $chapters[] = new chapter(
                number: $number,
                position: $number === 0 ? 0 : ++$position,
                sectionid: (int) $section->id,
                name: $format->get_section_name($section),
                url: self::chapter_url($format, $section),
                steps: $objects,
                hidden: !$section->visible,
                restricted: !$section->available,
                reachable: (bool) $section->uservisible,
            );
        }

        return new self((int) $course->id, $userid, $tracked, $chapters);
    }

    /**
     * The listed activities of a section, subsection content in place.
     *
     * Dieselbe Regel wie `section_presentation::collect()` im Kurs-Canvas:
     * hinein in einen Unterabschnitt nur eine Ebene tief und nur, wenn die
     * Person ihn oeffnen darf -- ein eingeschraenkter zeigt nur seinen Kopf.
     *
     * @param \course_modinfo $modinfo Course structure for the person.
     * @param section_info $section The section to walk.
     * @param bool $descend Whether delegated sections are walked into.
     * @return array<int, array{0: cm_info, 1: section_info}> Activity and the section it sits in.
     */
    private static function collect(\course_modinfo $modinfo, section_info $section, bool $descend): array {
        $result = [];
        foreach ($modinfo->get_sections()[$section->section] ?? [] as $cmid) {
            $cm = $modinfo->cms[$cmid] ?? null;
            if (!$cm || !self::is_listed($cm)) {
                continue;
            }
            $delegated = $cm->get_delegated_section_info();
            if ($delegated) {
                if ($descend && $delegated->uservisible) {
                    $result = array_merge($result, self::collect($modinfo, $delegated, false));
                }
                continue;
            }
            $result[] = [$cm, $section];
        }
        return $result;
    }

    /**
     * A value from `format_string()` as plain text (ai_suite#298).
     *
     * Tags entfernt, dann Entities aufgeloest -- in dieser Reihenfolge, damit
     * ein maskiertes `&lt;b&gt;` Text bleibt und nicht zum Tag wird. Das
     * Ergebnis ist **kein** HTML: Mustache maskiert es mit `{{…}}` genau
     * einmal, `textContent` schreibt es wie es ist. Nie mit `{{{…}}}` ausgeben.
     *
     * @param string $formatted Formatted text, e.g. a chapter, step or course name.
     * @return string Plain text.
     */
    public static function plain_text(string $formatted): string {
        return trim(html_entity_decode(strip_tags($formatted), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Whether an activity appears as a row on the course page for the person.
     *
     * @param cm_info $cm The activity.
     * @return bool
     */
    public static function is_listed(cm_info $cm): bool {
        if (!$cm->is_visible_on_course_page()) {
            return false;
        }
        // cm_info::is_of_type_that_can_display() und FEATURE_CAN_DISPLAY gibt es
        // erst ab Moodle 5.0 (Typen wie mod_qbank, die nie auf der Kursseite
        // stehen). Auf 4.5 erscheint jeder Aktivitaetstyp auf der Kursseite.
        if (method_exists($cm, 'is_of_type_that_can_display')) {
            return $cm->is_of_type_that_can_display();
        }
        return true;
    }

    /**
     * Whether the person has completed a tracked activity.
     *
     * Der Wert kommt als Zeichenkette aus der Datenbank; ohne die Umwandlung
     * traefe der strenge Vergleich nie (dieselbe Falle wie im Kurs-Canvas bis
     * 1.0.x).
     *
     * @param completion_info $completion Completion of the course.
     * @param cm_info $cm The activity.
     * @param int $userid The person.
     * @return bool
     */
    private static function is_completed(completion_info $completion, cm_info $cm, int $userid): bool {
        $state = (int) $completion->get_data($cm, true, $userid)->completionstate;
        return in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS, COMPLETION_COMPLETE_FAIL], true);
    }

    /**
     * Where a chapter opens.
     *
     * @param course_format $format The course format.
     * @param section_info $section The chapter.
     * @return string
     */
    private static function chapter_url(course_format $format, section_info $section): string {
        $url = $format->get_view_url($section, ['navigation' => true]);
        if (!$url) {
            $url = new moodle_url('/course/view.php', ['id' => $format->get_courseid()]);
        }
        return $url->out(false);
    }

    /**
     * Whether completion is tracked for the person.
     *
     * Ohne Verfolgung gibt es kein "hier", keinen Fortschritt und keinen Haken;
     * Bausteine zeigen dann nur die Form.
     *
     * @return bool
     */
    public function is_tracked(): bool {
        return $this->tracked;
    }

    /**
     * Whether there is progress to show: tracked, and at least one tracked step in a chapter.
     *
     * @return bool
     */
    public function has_progress(): bool {
        return $this->tracked && $this->count_tracked() > 0;
    }

    /**
     * Whether every tracked step of every chapter is complete.
     *
     * @return bool
     */
    public function is_complete(): bool {
        return $this->has_progress() && $this->count_done() >= $this->count_tracked();
    }

    /**
     * Section 0, when the person sees it.
     *
     * @return chapter|null
     */
    public function get_intro(): ?chapter {
        foreach ($this->chapters as $chapter) {
            if ($chapter->is_intro()) {
                return $chapter;
            }
        }
        return null;
    }

    /**
     * The chapters in course order.
     *
     * @param bool $includeintro Whether section 0 is included.
     * @return chapter[]
     */
    public function get_chapters(bool $includeintro = false): array {
        if ($includeintro) {
            return $this->chapters;
        }
        return array_values(array_filter($this->chapters, static fn(chapter $c): bool => !$c->is_intro()));
    }

    /**
     * A chapter by its section number.
     *
     * @param int $number Section number.
     * @return chapter|null
     */
    public function get_chapter(int $number): ?chapter {
        foreach ($this->chapters as $chapter) {
            if ($chapter->number === $number) {
                return $chapter;
            }
        }
        return null;
    }

    /**
     * All steps in course order, as one list.
     *
     * @param bool $includeintro Whether the steps of section 0 are included.
     * @return step[]
     */
    public function get_steps(bool $includeintro = false): array {
        $steps = [];
        foreach ($this->get_chapters($includeintro) as $chapter) {
            array_push($steps, ...$chapter->steps);
        }
        return $steps;
    }

    /**
     * A step by its course module id, section 0 included.
     *
     * @param int $cmid Course module id.
     * @return step|null
     */
    public function find_step(int $cmid): ?step {
        foreach ($this->get_steps(true) as $step) {
            if ($step->cmid === $cmid) {
                return $step;
            }
        }
        return null;
    }

    /**
     * The step to continue with, or null (not tracked, complete, or nothing reachable).
     *
     * @return step|null
     */
    public function next_step(): ?step {
        foreach ($this->get_steps() as $step) {
            if ($step->is_here()) {
                return $step;
            }
        }
        return null;
    }

    /**
     * The chapter that holds the next step, or null when there is none.
     *
     * @return chapter|null
     */
    public function current_chapter(): ?chapter {
        foreach ($this->get_chapters() as $chapter) {
            if ($chapter->state === self::HERE) {
                return $chapter;
            }
        }
        return null;
    }

    /**
     * Number of chapters, without the intro.
     *
     * @return int
     */
    public function count_chapters(): int {
        return count($this->get_chapters());
    }

    /**
     * Number of completed chapters, without the intro.
     *
     * @return int
     */
    public function count_chapters_done(): int {
        return count(array_filter($this->get_chapters(), static fn(chapter $c): bool => $c->is_complete()));
    }

    /**
     * Number of steps in the chapters, tracked or not, without the intro.
     *
     * @return int
     */
    public function count_steps(): int {
        return array_sum(array_map(static fn(chapter $c): int => $c->total, $this->get_chapters()));
    }

    /**
     * Number of tracked steps in the chapters, without the intro.
     *
     * @return int
     */
    public function count_tracked(): int {
        return array_sum(array_map(static fn(chapter $c): int => $c->tracked, $this->get_chapters()));
    }

    /**
     * Number of completed tracked steps in the chapters, without the intro.
     *
     * @return int
     */
    public function count_done(): int {
        return array_sum(array_map(static fn(chapter $c): int => $c->done, $this->get_chapters()));
    }
}
