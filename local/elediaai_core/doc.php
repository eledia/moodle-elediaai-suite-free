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
 * The user documentation of a suite plugin, behind the book on its tile.
 *
 * The one help page of the suite: `doc.php?component=<frankenstyle>[&id=<course>]`.
 * Who may read what is decided in `\local_elediaai_core\local\feature_docs`,
 * the same class that decides whether a tile carries the book at all; a
 * plugin adds its own rule through a `doc_access_provider`.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_elediaai_core\local\feature_docs;
use local_elediaai_core\local\launcher_access;
use local_elediaai_core\output\help_document;
use local_elediaai_core\output\lucide_icon;
use local_elediaai_core\output\plugin_page;
use local_elediaai_core\output\plugin_shell;
use local_elediaai_core\output\section_nav;

$component = required_param('component', PARAM_COMPONENT);
// Aus einem Kurs geoeffnet (Tutor-Block, KI-Quellen): die Lehrkraft liest mit
// dem Recht, mit dem sie das Plugin dort bedient, und bleibt im Kurs.
$courseid = optional_param('id', 0, PARAM_INT);
$course = ($courseid && $courseid != SITEID) ? get_course($courseid) : null;
require_login($course, false);
if (!$course) {
    // Fuer die Fehlerseite, falls die Pruefung unten ablehnt.
    $PAGE->set_context(\core\context\system::instance());
}

$url = feature_docs::help_url($component, $course ? (int) $course->id : null);
$indexurl = new moodle_url('/local/elediaai_core/index.php');

// Unbekannt, nicht installiert, ohne Datei oder ohne Leserecht: dieselbe
// Ausnahme. Der Pfad entsteht in feature_docs nur aus dem Plugin-Verzeichnis
// und einem festen Dateinamen, nie aus dem, was hier ankommt.
$context = feature_docs::context($component, $course);
$file = feature_docs::resolve($component, $course);
$title = feature_docs::title($component);
$incourse = $context instanceof \core\context\course;

$PAGE->set_url($url);
$PAGE->set_context($context);
if ($incourse) {
    $PAGE->set_pagelayout('incourse');
} else {
    $PAGE->set_pagelayout('report');
}
$PAGE->set_title($title);
$PAGE->set_heading($incourse ? format_string($course->fullname) : '');
$PAGE->blocks->show_only_fake_blocks(true);
$PAGE->requires->css('/local/elediaai_core/styles.css');

// Das Dokument ist fuer das Team geschrieben und wird hier Lesenden gezeigt:
// help_document nimmt den Meta-Block und die Verweise auf Nachbardokumente
// heraus, loest Bilder auf und stuft die Ueberschriften um eine Ebene herunter
// -- die eine h1 der Seite setzt die Huelle.
$markdown = help_document::read($file);
$html = $markdown !== ''
    ? format_text($markdown, FORMAT_MARKDOWN, ['context' => $context])
    : html_writer::tag('p', s(get_string('feature_docs_unavailable', 'local_elediaai_core')));

// Die Sprache der Fassung, wenn ihr Name sie traegt; die Datei ohne Kuerzel
// sagt sie nicht (docsBase), dann gilt die der Seite.
$doclang = feature_docs::language_of($file);
$attributes = [
    'class' => 'lh-ai-suite-doc',
    'data-region' => 'feature-doc',
    'data-component' => $component,
];
if ($doclang !== '') {
    $attributes['lang'] = explode('_', $doclang, 2)[0];
}

// Der Rueckweg zur Uebersicht nur fuer wen es sie gibt: wer die Doku ueber die
// eigene Regel eines Plugins liest (MCP-Token, Uebersetzung), sieht sie evtl. nicht.
$suite = launcher_access::can_use();

echo $OUTPUT->header();
if ($incourse) {
    // Im Kurs keine Huelle der Suite, wie bisher auf den Hilfeseiten der Plugins.
    echo $OUTPUT->heading($title);
    echo html_writer::tag('article', $html, $attributes);
} else {
    $shell = [
        'name' => get_string('shell_name', 'local_elediaai_core'),
        'tagline' => $title,
        'homeurl' => $suite ? $indexurl->out(false) : '',
        'homelabel' => get_string('feature_backtosuite', 'local_elediaai_core'),
        // Kein Reiter ist aktiv: die Doku ist keine Abteilung der Suite, sondern
        // gehoert zu einer Kachel der Uebersicht. Die Leiste der Suite nur fuer
        // wen die Uebersicht offen ist.
        'sectionnav' => $suite ? section_nav::render('') : '',
    ] + plugin_shell::action_slots('local_elediaai_core', false, null);

    plugin_page::open($shell, plugin_page::MODIFIER_READING);
    plugin_shell::content_open();

    echo html_writer::tag('article', $html, $attributes);

    if ($suite) {
        echo html_writer::div(
            html_writer::link(
                $indexurl,
                lucide_icon::render('arrow-left')
                    . html_writer::span(s(get_string('feature_backtosuite', 'local_elediaai_core'))),
                ['class' => 'btn btn-secondary lh-ai-suite-doc__back']
            ),
            'lh-ai-suite-doc__footer'
        );
    }

    plugin_shell::content_close();
    plugin_page::close();
}
echo $OUTPUT->footer();
