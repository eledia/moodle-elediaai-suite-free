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
 * eLeDia.ai Tutor block version information.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version = 2026121401;
// Moodle 4.5 bis 5.2 wie das ganze Tutor-Paket (adr12, loest adr09 ab).
// Die Menues waehlen die Bootstrap-Schreibweise nach der Moodle-Version.
$plugin->requires = 2024100700;
$plugin->supported = [405, 502];
$plugin->component = 'block_elediaai_tutor';
$plugin->maturity = MATURITY_STABLE;
$plugin->release = '1.5.2';
$plugin->dependencies = [
    // The block always talks to the backend through a user-scoped Moodle MCP
    // token, on grounded and model-only turns alike, so the connector is
    // required rather than optional.
    'webservice_elediamcp' => 2026080600,
    // The block is a placement on the shared chat engine: it owns where the
    // chat appears, who may use it and the tutor's voice; the engine owns the
    // conversation, the backend and the safety framing.
    // 2026101403: chat_service::record_rejection() (#37).
    // 2026112401: Werkzeug 'memory' (tutor_get_memory) fuer die Einsicht (#238).
    // 2026112403: Schnittstelle quiz_lock_policy, die placement umsetzt (#237).
    // 2026112600: Loeschen aus dem Verlauf loescht den Thread samt Agenten-
    // Transkript, die Liste blendet leere Threads aus (ai_suite#256).
    // 2026113000 – feat10: messageid, abort_turn, Titel, Hinweise
    // activity/followup/flow, Erweiterungspunkt (task35, feat20.AC06).
    // 2026113004 – 1.7.4: kein Fehlalarm 'Neue Antwort', wenn der Verlauf der
    // Tutor-Seite waehrend einer Antwort die eigene Bildlaufleiste bekommt
    // (task63, Engine task12).
    // 2026120101 – 1.8.0: Zusammenfuehrung mit 1.6.10-1.6.12 aus 52 (Merge
    // origin/52); der Block verlangt den Stand, der beide Linien traegt.
    // 2026120901 – 1.9.0: Request-ID je Antwort (requestid) und Werkzeug
    // 'feedback' (tutor_feedback); set_feedback gibt Bewertungen weiter (#192).
    'local_elediaai_chatengine' => 2026120901,
    // Die Einstiege pruefen den Feature-Schalter der Suite
    // (registry::require_enabled, K2), ohne Rueckfall fuer einen fehlenden
    // Kern. Bisher fehlte die Angabe, und Moodle nannte bei der Installation
    // nur MCP und Chat-Engine (N-02).
    // 2026112401: insights::labels_with_examples(), TOPIC_NONE und die
    // Variante-B-Abfrage von fetch_for_recluster() (ai_suite#210).
    // 2026112501: help_document loest relative Bildpfade der Hilfeseite auf.
    // 2026112902: Kurs-Einblicke fuehren zur KI-Auswertung des Tutors
    // (insights_page::tutor_evaluation_url(), task53, feat18.AC01); beim
    // Merge von origin/52 auf Kern 1.14.0 neu angewendet als 1.14.1.
    // 2026120100: Kern 1.14.1, der Stand mit dem Link auf Basis von 52.
    // 2026120103: Kern 1.14.2, derselbe Link auf Basis von 52s 1.14.1
    // (2026120102, DevFlow-Dokumentnamen).
    // 2026120901: Kern 1.14.7, die Hilfe liegt auf doc.php des Kerns
    // (feature_docs::help_url(), doc_access_provider), help.php ist weg.
    'local_elediaai_core' => 2026120901,
];
