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
 * "Die Zeile": one field to find, open and ask, on every page.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local;

use core\context\course as context_course;
use core\output\renderer_base;
use moodle_page;
use moodle_url;
use stdClass;

/**
 * What the line offers a person, and where it appears.
 *
 * Stufe 1 (Plan "Punkt fuer Punkt", E-07): finden, oeffnen, die Frage an den
 * Tutor uebergeben. Die Daten kommen einmal beim Oeffnen ueber
 * `local_elediaai_core_palette_index` ({@see self::index()}); gefiltert wird
 * im Browser, es gibt keine Anfrage je Tastendruck.
 *
 * Alles hier rechnet fuer die angemeldete Person und nur fuer sie.
 * {@see course_path} prueft keine Rechte fuer fremde Personen, deshalb nimmt
 * {@see self::index()} keinen Nutzer entgegen.
 */
final class palette {
    /** @var string Feature id of the line in the suite registry; its switch turns the line off. */
    public const FEATURE_ID = 'palette';

    /** @var int Upper bound of courses sent to the browser. */
    public const MAX_COURSES = 500;

    /**
     * @var string[] Page layouts without a navigation bar worth a line. `secure` is the window of a quiz with
     *     browser security: no way out of the attempt and no hand-over to the tutor there (since 1.8.2, #304).
     */
    private const NO_LINE_LAYOUTS = ['login', 'popup', 'embedded', 'maintenance', 'redirect', 'print', 'secure'];

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Whether the site has the line switched on.
     *
     * Die Einstellung ist der Funktionsschalter der Suite
     * (`local_elediaai_core/feature_palette_enabled`): auf der Kachel im
     * Suite-Dashboard und auf der Einstellungsseite unter "Funktionen". Ein nie
     * gespeicherter Wert gilt als an, damit ein Update nichts abschaltet.
     *
     * @return bool
     */
    public static function is_enabled(): bool {
        return \local_elediaai_core\feature\registry::is_enabled(self::FEATURE_ID);
    }

    /**
     * Whether the line appears on this page for the current person.
     *
     * @param moodle_page $page The page being rendered.
     * @return bool
     */
    public static function applies(moodle_page $page): bool {
        if (!self::is_enabled() || !isloggedin() || isguestuser()) {
            return false;
        }
        if (during_initial_install() || in_array($page->pagelayout, self::NO_LINE_LAYOUTS, true)) {
            return false;
        }
        return true;
    }

    /**
     * The course the page lies in, or 0 (front page, dashboard, no course).
     *
     * @param moodle_page $page The page being rendered.
     * @return int
     */
    public static function page_course_id(moodle_page $page): int {
        $courseid = (int) ($page->course->id ?? 0);
        return $courseid === (int) SITEID ? 0 : $courseid;
    }

    /**
     * Whether the theme of this page ships the colour mode module.
     *
     * Der Farbmodus gehoert dem Theme (Paket B, `theme_elediaai/colourmode`
     * mit `toggle()` und `current()`). Weich geprueft: nur wenn das Theme der
     * Seite theme_elediaai ist oder von ihm erbt und der Build da ist. Sonst
     * laedt das Modul der Zeile das fremde Modul gar nicht erst -- unter Boost
     * gibt es dafuer keinen Fehler in der Konsole.
     *
     * @param moodle_page $page The page being rendered.
     * @return bool
     */
    public static function colourmode_available(moodle_page $page): bool {
        $theme = $page->theme;
        $names = array_merge([$theme->name], $theme->parents ?? []);
        if (!in_array('elediaai', $names, true)) {
            return false;
        }
        $dir = \core_component::get_component_directory('theme_elediaai');
        return $dir !== null && is_readable($dir . '/amd/build/colourmode.min.js');
    }

    /**
     * The trigger for the navigation bar, and the dialog it opens.
     *
     * Vertrag mit dem Theme: ein `<button class="eai-palette-trigger">` in
     * `#usernavigation`, darin ein `svg`, `.eai-palette-trigger__label` und
     * ein `kbd`. Der Dialog steht daneben und zieht beim Start an das Ende von
     * `<body>`.
     *
     * @param renderer_base $output Renderer of the page.
     * @param moodle_page $page The page being rendered.
     * @return string HTML, '' when the line does not apply.
     */
    public static function render(renderer_base $output, moodle_page $page): string {
        if (!self::applies($page)) {
            return '';
        }

        $courseid = self::page_course_id($page);
        $context = [
            'courseid' => $courseid,
            'incourse' => $courseid > 0,
            'coursename' => $courseid > 0 ? format_string($page->course->fullname, true, [
                'context' => context_course::instance($courseid),
            ]) : '',
        ];
        $html = $output->render_from_template('local_elediaai_core/palette_trigger', $context)
            . $output->render_from_template('local_elediaai_core/palette', $context);

        $page->requires->strings_for_js([
            'palette_count_none', 'palette_count_one', 'palette_count_many', 'palette_loading',
            'palette_error', 'palette_nothing', 'palette_empty_hint', 'palette_group_course',
            'palette_group_courses', 'palette_group_tutor', 'palette_group_actions',
            'palette_tutor_ask', 'palette_tutor_hint_course', 'palette_tutor_hint_site',
            'palette_tutor_failed', 'palette_action_dark', 'palette_action_light', 'palette_hint_colourmode',
            'palette_shortcut_mac', 'palette_shortcut_other', 'palette_course_hint',
        ], 'local_elediaai_core');
        $page->requires->js_call_amd('local_elediaai_core/palette', 'init', [[
            'courseid' => $courseid,
            'colourmode' => self::colourmode_available($page),
        ]]);

        return $html;
    }

    /**
     * What the line can find for the current person.
     *
     * - **Kurse:** die eigenen, ueber `enrol_get_my_courses()` -- aktive
     *   Einschreibung, verborgene Kurse nur mit dem Recht, sie zu sehen.
     * - **In diesem Kurs:** die Schritte aus {@see course_path}, nur wenn die
     *   Person im Kurs eingeschrieben ist oder ihn ohne Einschreibung
     *   betrachten darf (`is_viewing`). Gastzugang zaehlt nicht. Weggelassen
     *   wird, was sie nicht oeffnen kann: verborgene und eingeschraenkte
     *   Aktivitaeten, Aktivitaeten in eingeschraenkten Abschnitten, Eintraege
     *   ohne eigene Seite (Textfelder).
     * - **Aktionen:** Dashboard, Meine Kurse, im Kurs Bewertungen und
     *   Teilnehmer/innen, beides nur mit dem Recht dazu. Hell/Dunkel und den
     *   Tutor fuegt der Browser hinzu, sie haengen an der Seite.
     *
     * @param int $courseid The course of the page, 0 for none.
     * @return array{courseid: int, coursename: string, steps: array, courses: array, actions: array}
     */
    public static function index(int $courseid): array {
        global $CFG, $USER;

        $course = $courseid > 0 && $courseid !== (int) SITEID ? self::readable_course($courseid) : null;
        $result = [
            'courseid' => $course ? (int) $course->id : 0,
            'coursename' => '',
            'steps' => [],
            'courses' => self::courses(),
            'actions' => [],
        ];

        if (!empty($CFG->enabledashboard) || !isset($CFG->enabledashboard)) {
            $result['actions'][] = self::action('dashboard', new moodle_url('/my/'), '');
        }
        $result['actions'][] = self::action('mycourses', new moodle_url('/my/courses.php'), '');

        if ($course) {
            $context = context_course::instance((int) $course->id);
            $coursename = self::plain(format_string($course->fullname, true, ['context' => $context]));
            $result['coursename'] = $coursename;
            $result['steps'] = self::steps($course, (int) $USER->id);
            if (has_any_capability(['moodle/grade:viewall', 'moodle/grade:view'], $context)) {
                $result['actions'][] = self::action(
                    'grades',
                    new moodle_url('/grade/report/index.php', ['id' => $course->id]),
                    $coursename
                );
            }
            if (has_capability('moodle/course:viewparticipants', $context)) {
                $result['actions'][] = self::action(
                    'participants',
                    new moodle_url('/user/index.php', ['id' => $course->id]),
                    $coursename
                );
            }
        }

        return $result;
    }

    /**
     * The course, if the current person may see what is in it.
     *
     * @param int $courseid Course id.
     * @return stdClass|null
     */
    private static function readable_course(int $courseid): ?stdClass {
        global $DB, $USER;

        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$course) {
            return null;
        }
        $context = context_course::instance($courseid);
        if (!$course->visible && !has_capability('moodle/course:viewhiddencourses', $context)) {
            return null;
        }
        if (!is_enrolled($context, $USER, '', true) && !is_viewing($context, $USER)) {
            return null;
        }
        return $course;
    }

    /**
     * The person's own courses, by name.
     *
     * @return array<int, array{id: int, name: string, hint: string, url: string}>
     */
    private static function courses(): array {
        $out = [];
        $courses = enrol_get_my_courses(['id', 'fullname', 'shortname'], 'fullname ASC', self::MAX_COURSES);
        foreach ($courses as $course) {
            if ((int) $course->id === (int) SITEID) {
                continue;
            }
            $context = context_course::instance((int) $course->id);
            $out[] = [
                'id' => (int) $course->id,
                'name' => self::plain(format_string($course->fullname, true, ['context' => $context])),
                'hint' => self::plain(format_string($course->shortname, true, ['context' => $context])),
                'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            ];
        }
        return $out;
    }

    /**
     * The steps of a course the person can open now.
     *
     * @param stdClass $course The course.
     * @param int $userid The current person.
     * @return array<int, array{cmid: int, name: string, modname: string, modlabel: string, chapter: string, url: string}>
     */
    private static function steps(stdClass $course, int $userid): array {
        $path = course_path::for_course($course, $userid);
        $labels = [];
        $out = [];
        foreach ($path->get_chapters(true) as $chapter) {
            if (!$chapter->reachable) {
                continue;
            }
            $chaptername = self::plain($chapter->name);
            if (!$chapter->is_intro()) {
                $chaptername = sprintf('%02d', $chapter->position) . ' ' . $chaptername;
            }
            foreach ($chapter->steps as $step) {
                if (!$step->reachable || $step->url === '') {
                    continue;
                }
                $labels[$step->modname] ??= get_string_manager()->string_exists('modulename', 'mod_' . $step->modname)
                    ? get_string('modulename', 'mod_' . $step->modname)
                    : $step->modname;
                $out[] = [
                    'cmid' => $step->cmid,
                    'name' => self::plain($step->name),
                    'modname' => $step->modname,
                    'modlabel' => $labels[$step->modname],
                    'chapter' => $chaptername,
                    'url' => $step->url,
                ];
            }
        }
        return $out;
    }

    /**
     * One action of the "Aktionen" group.
     *
     * @param string $key Action key, also the string suffix.
     * @param moodle_url $url Where it leads.
     * @param string $hint Second line, '' for the default.
     * @return array{key: string, label: string, hint: string, url: string}
     */
    private static function action(string $key, moodle_url $url, string $hint): array {
        return [
            'key' => $key,
            'label' => get_string('palette_action_' . $key, 'local_elediaai_core'),
            'hint' => $hint !== '' ? $hint : get_string('palette_action_' . $key . '_hint', 'local_elediaai_core'),
            'url' => $url->out(false),
        ];
    }

    /**
     * Formatted text as plain text for the browser, which writes it with textContent.
     *
     * @param string $text Text from format_string().
     * @return string
     */
    private static function plain(string $text): string {
        return course_path::plain_text($text);
    }
}
