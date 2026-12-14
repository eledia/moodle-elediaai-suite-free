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
 * What the developer page knows.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\output;

use core_component;
use core\output\renderer_base;
use html_writer;
use local_elediaai_core\local\course_path;
use local_elediaai_core\local\course_path\chapter;
use local_elediaai_core\local\course_path\step;

/**
 * The facts behind `developer.php`, without any rendering.
 *
 * Two of them are read from files at request time rather than written down
 * here, and that is the point of the page: a list of tokens kept by hand
 * drifts away from `styles.css` within a release, and a contract retyped into
 * lang strings drifts away from the document people actually edit. The page
 * is a view of the source, not a second copy of it.
 */
final class developer_page {
    /** @var string The setting that switches the page on. */
    public const SETTING = 'developerdocs';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Whether the page is switched on for this site.
     *
     * The capability is checked separately, in the page itself: this answers
     * "does the site offer it", not "may this person see it".
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return !empty(get_config('local_elediaai_core', self::SETTING));
    }

    /**
     * The token groups declared in the suite's design layer.
     *
     * Parsed out of `styles.css` rather than listed here: the `:root` block is
     * the single source, and a token added there should appear on this page
     * without anyone remembering to add it twice. The group titles come from
     * the section comments in that same block, so the page is grouped the way
     * the stylesheet is written.
     *
     * @return array<int, array{title: string, tokens: string[]}>
     */
    public static function token_groups(): array {
        $css = self::design_layer_css();
        if ($css === '') {
            return [];
        }

        $gruppen = [];
        $aktuell = ['title' => '', 'tokens' => []];

        foreach (explode("\n", $css) as $zeile) {
            // Eine Abschnittsueberschrift ist ein Kommentar mit Strichen wie
            // /* --- Flaechen. ---------------- */ und beginnt eine neue Gruppe.
            if (preg_match('~/\*\s*-{2,}\s*(.+?)\s*-{2,}\s*\*/~', $zeile, $treffer)) {
                if ($aktuell['tokens'] !== []) {
                    $gruppen[] = $aktuell;
                }
                $aktuell = ['title' => rtrim(trim($treffer[1]), '.'), 'tokens' => []];
                continue;
            }
            if (preg_match('~^\s*(--[a-z0-9-]+)\s*:~i', $zeile, $treffer)) {
                $aktuell['tokens'][] = $treffer[1];
            }
        }
        if ($aktuell['tokens'] !== []) {
            $gruppen[] = $aktuell;
        }

        return $gruppen;
    }

    /**
     * The eight steps of the type scale, in order.
     *
     * @return string[] Token names.
     */
    public static function type_scale(): array {
        foreach (self::token_groups() as $gruppe) {
            $stufen = array_values(array_filter(
                $gruppe['tokens'],
                static fn(string $name): bool => str_starts_with($name, '--font-size-')
            ));
            if ($stufen !== []) {
                return $stufen;
            }
        }
        return [];
    }

    /**
     * What this installation is, for the top of the page.
     *
     * @return array<string, string> Label => value.
     */
    public static function environment(): array {
        global $CFG, $PAGE;

        // Die Plugins der Suite standen hier bis 1.4.6 als eine Zeile. Seit
        // 1.5.0 hat die Seite dafuer einen eigenen Abschnitt mit Release,
        // Version und Status ({@see components()}); zweimal dieselbe Auskunft
        // waere eine zu viel.
        return [
            'Moodle' => $CFG->release,
            'PHP' => PHP_VERSION,
            'Theme' => $PAGE->theme->name,
        ];
    }

    /**
     * The installed suite components, as a section of this page.
     *
     * Until 1.4.6 this table stood under the dashboard grid. Since the release
     * and version sit on each tile there, the full inventory -- including the
     * plugins that have no tile, such as the chat engine -- lives here, next to
     * the other facts about this installation.
     *
     * @return string HTML.
     */
    public static function components(): string {
        return component_overview::render();
    }

    /**
     * Arc, line and dots, drawn with invented courses.
     *
     * Erfundene Kurse statt eines echten: die Seite soll jeden Zustand
     * zeigen -- unterwegs, nicht begonnen, abgeschlossen, ohne Verfolgung,
     * mehr als zwoelf Kapitel --, und keine Installation hat alle davon.
     *
     * @param renderer_base $output Renderer.
     * @return string HTML.
     */
    public static function path_samples(renderer_base $output): string {
        $kurs = self::sample_path([
            'Grundlagen' => [course_path::DONE, course_path::DONE],
            'Folgen des Klimawandels' => [course_path::HERE, course_path::OPEN, course_path::OPEN, course_path::OPEN],
            'Wissen prüfen' => [course_path::OPEN, course_path::OPEN],
        ]);
        $neun = self::sample_path(array_combine(
            array_map(fn(int $i): string => 'Kapitel ' . $i, range(1, 9)),
            array_merge(array_fill(0, 7, [course_path::DONE]), [[course_path::HERE], [course_path::OPEN]])
        ));
        $neu = self::sample_path(array_combine(
            array_map(fn(int $i): string => 'Kapitel ' . $i, range(1, 8)),
            array_merge([[course_path::HERE]], array_fill(0, 7, [course_path::OPEN]))
        ));
        $fertig = self::sample_path(array_fill_keys(['Eins', 'Zwei', 'Drei'], [course_path::DONE, course_path::DONE]));
        $sechs = ['Eins', 'Zwei', 'Drei', 'Vier', 'Fünf', 'Sechs'];
        $lehrend = self::sample_path(array_fill_keys($sechs, [course_path::OPEN]), false);
        $lang = self::sample_path(array_combine(
            array_map(fn(int $i): string => 'Kapitel ' . $i, range(1, 16)),
            array_merge(array_fill(0, 10, [course_path::DONE]), [[course_path::HERE]], array_fill(0, 5, [course_path::OPEN]))
        ));

        $zeile = fn(string $titel, string $inhalt): string => html_writer::div(
            html_writer::div(s($titel), 'lh-dev__samplemeta') . html_writer::div($inhalt, 'lh-dev__pathsample'),
            'lh-dev__sample'
        );

        $boegen = '';
        foreach ([progress_arc::SIZE_SMALL, progress_arc::SIZE_MEDIUM, progress_arc::SIZE_LARGE] as $groesse) {
            $boegen .= $output->render(progress_arc::from_path($kurs, $groesse));
        }
        $zustaende = $output->render(progress_arc::from_path($neu, progress_arc::SIZE_SMALL))
            . $output->render(progress_arc::from_path($neun, progress_arc::SIZE_SMALL))
            . $output->render(progress_arc::from_path($fertig, progress_arc::SIZE_SMALL))
            . $output->render(progress_arc::from_path($lehrend, progress_arc::SIZE_SMALL))
            . $output->render(progress_arc::from_path($lang, progress_arc::SIZE_SMALL));

        $punkte = '';
        foreach ($kurs->get_chapters() as $kapitel) {
            $punkte .= $output->render(dots::from_chapter($kapitel, true));
        }
        $punkte .= $output->render(dots::from_chapter($kurs->get_chapter(2), true, dots::SIZE_MEDIUM));

        return $zeile('progress_arc — small, medium, large', $boegen)
            . $zeile('progress_arc — nicht begonnen, 9 Kapitel, abgeschlossen, ohne Verfolgung, 16 Kapitel', $zustaende)
            . $zeile('course_line — mit Kapitelnamen', $output->render(new course_line($kurs)))
            . $zeile('course_line — ohne Namen, Hof auf Schritt 1', $output->render(new course_line($kurs, false, 1)))
            . $zeile('dots — small je Kapitel, medium', $punkte);
    }

    /**
     * An invented path: chapter name => list of step states.
     *
     * @param array<string, string[]> $kapitel Chapters.
     * @param bool $tracked Whether the path is tracked.
     * @return course_path
     */
    private static function sample_path(array $kapitel, bool $tracked = true): course_path {
        $chapters = [];
        $cmid = 0;
        $nummer = 0;
        foreach ($kapitel as $name => $zustaende) {
            $nummer++;
            $steps = [];
            foreach ($zustaende as $zustand) {
                $cmid++;
                $steps[] = new step($cmid, 'Schritt ' . $cmid, '#schritt-' . $cmid, 'page', $zustand, $tracked);
            }
            $chapters[] = new chapter($nummer, $nummer, $nummer, (string) $name, '#kapitel-' . $nummer, $steps);
        }
        return course_path::from_chapters($chapters, $tracked);
    }

    /**
     * The "Design-System" section of the developer documentation, as Markdown.
     *
     * Read from the file so that the page and the document cannot disagree.
     * The document is written in German; so is what this returns.
     *
     * @return string Markdown, or the empty string when the section is gone.
     */
    public static function contract(): string {
        $pfad = self::plugin_dir() . '/docs/03-dev-doc.md';
        if (!is_readable($pfad)) {
            return '';
        }
        $text = file_get_contents($pfad);
        if ($text === false) {
            return '';
        }
        // Vom Abschnitt bis zur naechsten Ueberschrift derselben Ebene.
        if (!preg_match('~^## Design-System\s*$(.*?)(?=^## )~ms', $text, $treffer)) {
            return '';
        }
        return trim($treffer[1]);
    }

    /**
     * The `:root` block of the design layer.
     *
     * @return string CSS, or the empty string when the file or block is gone.
     */
    private static function design_layer_css(): string {
        $pfad = self::plugin_dir() . '/styles.css';
        if (!is_readable($pfad)) {
            return '';
        }
        $css = file_get_contents($pfad);
        if ($css === false) {
            return '';
        }
        // Der erste :root-Block ist die Design-Schicht. Die schliessende
        // Klammer am Zeilenanfang beendet ihn -- verschachtelte Selektoren
        // kommen in diesem Block nicht vor.
        if (!preg_match('~^:root\s*\{(.*?)^\}~ms', $css, $treffer)) {
            return '';
        }
        return $treffer[1];
    }

    /**
     * Where this plugin lives.
     *
     * @return string Absolute path.
     */
    private static function plugin_dir(): string {
        return (string) core_component::get_component_directory('local_elediaai_core');
    }
}
