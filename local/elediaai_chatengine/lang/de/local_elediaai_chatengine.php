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
 * German strings for local_elediaai_chatengine.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['health_backend'] = 'Chat-Backend';
$string['health_backend_unconfigured'] = 'Es ist kein Backend gewählt, also kann kein Chat antworten.';
$string['pluginname'] = 'eLeDia.ai | KI-Chat-Engine';
$string['elediaai_chatengine:bypassquizlock'] = 'Chat während Tests nutzen';
$string['privacy:metadata:thread'] = 'Gespräche mit einer KI-Assistenz, aus welcher Chat-Oberfläche auch immer geführt.';
$string['privacy:metadata:thread:userid'] = 'Die Person, die das Gespräch geführt hat.';
$string['privacy:metadata:thread:placement'] = 'Aus welcher Chat-Oberfläche das Gespräch begonnen wurde.';
$string['privacy:metadata:thread:courseid'] = 'Der Kurs, zu dem das Gespräch gehörte, sofern es nicht kursübergreifend war.';
$string['privacy:metadata:thread:mode'] = 'Ob aus Kursmaterial oder allein aus dem Modell geantwortet wurde.';
$string['privacy:metadata:thread:lastpreview'] = 'Eine kurze Vorschau der letzten Nachricht für die Gesprächsliste.';
$string['privacy:metadata:thread:timecreated'] = 'Wann das Gespräch begonnen wurde.';
$string['privacy:metadata:thread:timemodified'] = 'Wann das Gespräch zuletzt genutzt wurde.';
$string['privacy:metadata:thread:guestkey'] = 'Ein undurchsichtiger Schlüssel für nicht angemeldete Besucherinnen und Besucher, mit dem sie ihr eigenes Gespräch fortsetzen können. Er wird nicht aus personenbezogenen Daten abgeleitet.';
$string['privacy:metadata:thread:contextid'] = 'Der Moodle-Kontext, in dem das Gespräch geführt wurde.';
$string['privacy:metadata:thread:convkey'] = 'Die Kennung, die das KI-Backend für das Gespräch vergeben hat; sie verbindet das Gespräch mit dem Verlauf, den das Backend speichert.';
$string['privacy:metadata:thread:title'] = 'Ein optionaler Titel des Gesprächs für die Gesprächsliste.';
$string['privacy:metadata:msg'] = 'Die einzelnen Beiträge eines Gesprächs.';
$string['privacy:metadata:msg:role'] = 'Ob der Beitrag von der Person stammt oder von der Assistenz erzeugt wurde.';
$string['privacy:metadata:msg:content'] = 'Der Text des Beitrags.';
$string['privacy:metadata:msg:sources'] = 'Das Kursmaterial, das eine Antwort zitiert hat.';
$string['privacy:metadata:msg:origin'] = 'Ob eine Antwort aus Kursmaterial, aus Moodle-Daten oder aus dem Allgemeinwissen des Modells stammt.';
$string['privacy:metadata:msg:aborted'] = 'Ob die Person die Antwort abgebrochen hat, während sie entstand; der Beitrag enthält dann den bis dahin erhaltenen Text.';
$string['privacy:metadata:msg:requestid'] = 'Bei einer Antwort die Kennung der Anfrage, aus der sie stammt. Sie ging mit der Anfrage an das KI-Backend und bezeichnet die Antwort, wenn die Person sie bewertet.';
$string['privacy:metadata:msg:timecreated'] = 'Wann der Beitrag festgehalten wurde.';
$string['privacy:metadata:backend'] = 'Nachrichten werden an das eingestellte KI-Backend gesendet, damit es eine Antwort erzeugen kann.';
$string['privacy:metadata:backend:usermessage'] = 'Die eingegebene Nachricht.';
$string['privacy:metadata:backend:history'] = 'Frühere Beiträge desselben Gesprächs, damit die Antwort dem Gesprächsfaden folgt.';
$string['privacy:metadata:backend:userid'] = 'Ein personenbezogenes Token, das ausweist, wer fragt, damit das Backend die Rechte dieser Person anwendet.';
$string['privacy:metadata:backend:courseid'] = 'Der Kurs, aus dessen Material geantwortet werden darf.';
$string['privacy:metadata:backend:language'] = 'Die eingestellte Sprache, damit in ihr geantwortet wird.';
$string['privacy:metadata:backend:requestid'] = 'Eine Kennung je Anfrage, die Moodle erzeugt und mit der Antwort speichert, damit eine spätere Bewertung der Antwort sie benennen kann.';
$string['privacy:metadata:usage'] = 'Tägliche Nachrichtenzähler je Person, mit denen ein Tageslimit für Nachrichten durchgesetzt wird. Zähler, die älter als 60 Tage sind, werden automatisch gelöscht.';
$string['privacy:metadata:usage:userid'] = 'Die Person, die die Nachrichten gesendet hat.';
$string['privacy:metadata:usage:daykey'] = 'Der Tag, an dem die Nachrichten gesendet wurden.';
$string['privacy:metadata:usage:messagecount'] = 'Wie viele Nachrichten die Person an diesem Tag gesendet hat.';
$string['privacy:path:usage'] = 'Tägliche Nachrichtenzahl';

// Backends.
$string['backend_ingestionapi'] = 'RAG-Agent';
$string['backend_ingestionapi_public'] = 'eLeDia.ai RAG-Agent';
$string['backend_literag'] = 'LiteRAG (in dieser Instanz)';
$string['backend_simulator'] = 'Simulator (ohne Sprachmodell)';
$string['setting_simulator'] = 'Simulierter Backend (ohne Sprachmodell)';
$string['setting_simulator_desc'] = 'Beantwortet jeden Chat-Zug nach festem Drehbuch, statt ein Sprachmodell zu fragen. Gedacht für die Arbeit an den Chat-Oberflächen: Layout, Streaming, Quellenkarten, Fehlerzustände, Bestätigungskarte.

<strong>Solange das an ist, erreicht kein Chat dieser Website ein echtes Backend.</strong> Jede Antwort ist als simuliert gekennzeichnet und der Health-Bericht zeigt eine Warnung — für den Unterricht oder zur Beurteilung von Antwortqualität taugt hier nichts.

Schlüsselwörter steuern, was zurückkommt — schicke <code>/hilfe</code> in einem beliebigen Chat.';
$string['status_simulator_active'] = 'Simulator aktiv — die Antworten sind erfunden, es ist kein Sprachmodell beteiligt.';
$string['simulator_memory_background'] = 'Simulierte Erinnerung: studiert etwas Erfundenes im dritten Semester.';
$string['simulator_memory_preference'] = 'Simulierte Erinnerung: versteht Dinge am besten, wenn die Erklärung mit einem Beispiel beginnt.';
$string['simulator_marker'] = '**Simulierte Antwort.** Es war kein Sprachmodell beteiligt.';
$string['simulator_topic'] = 'Simulation';
$string['simulator_default'] = 'Sie haben geschrieben: *{$a->message}*

Das ist das simulierte Backend. Es antwortet nach Drehbuch, damit an der Chat-Oberfläche gearbeitet werden kann — ohne Schlüssel, ohne Netz, ohne Rechnung.

**Was dieser Zug mitgebracht hat**

| Feld | Wert |
|---|---|
| Antwortmodus | `{$a->mode}` |
| Grundanweisung | `{$a->prompt}` |
| Moodle-Werkzeuge erlaubt | {$a->tools} |

`/hilfe` zeigt die übrigen Varianten.';
$string['simulator_help'] = 'Diese Schlüsselwörter ändern, was zurückkommt. Eines davon irgendwo in die Nachricht schreiben.

- `/hilfe` — diese Liste
- `/quellen` — eine Antwort mit drei Quellenkarten, gemeldet als belegt
- `/fehler` — der Backend meldet ein Scheitern, damit der Fehlerzustand sichtbar wird
- `/langsam` — gestreamt mit Pause zwischen den Fragmenten, für das Tippverhalten
- `/lang` — eine lange Antwort, für Scrollen und Layout
- `/bestaetigen` — eine Antwort mit Bestätigungskarte (es wird nie etwas ausgeführt)
- `/gliederung` — dieselbe Karte mit einer Kursgliederung, wie der Kursautor sie vorlegt
- `/tokens` — eine Antwort, die Token-Verbrauch meldet, für das Kontingent
- `/mcp` — eine Antwort, die über die Werkzeuge des Konnektors aus Moodle gelesen wurde, ohne Quellenkarten
- `/quellenmix` — zwei Quellenkarten, eine mit Adresse und Auszug, eine nur mit Titel
- `/hinweise` — die Antwort nennt die Hinweise, die dieser Durchgang an das Backend mitgab

Die englischen Wörter funktionieren ebenso: `/help`, `/sources`, `/error`, `/slow`, `/long`, `/confirm`, `/outline`, `/sourcemix`, `/echohints`.';
$string['simulator_outline_body'] = 'Diese Antwort trägt eine Bestätigungskarte mit einer Kursgliederung, wie sie der Kursautor vorlegt. Bestätigen legt nichts an.';
$string['simulator_outline_summary'] = 'Kurs „Simulierter Kurs“ mit 8 Abschnitten anlegen (simuliert — es wird nichts angelegt).';
$string['simulator_outline_title'] = 'Simulierter Kurs';
$string['simulator_outline_section'] = 'Abschnitt {$a}: ein erfundener Titel';
$string['simulator_outline_section_summary'] = 'Eine erfundene Kurzbeschreibung, lang genug, um den Umbruch zu sehen.';
$string['simulator_error_body'] = 'Das simulierte Backend wurde gebeten zu scheitern, und hat es getan. So sieht das Panel aus, wenn ein Backend nicht antworten kann.';
$string['simulator_sources_body'] = 'Diese Antwort beruft sich auf Kursmaterial [S1] und auf zwei weitere Dokumente [S2] [S3]. Die Karten unten sind erfunden — sie existieren, damit die Belegmarker irgendwohin zeigen.';
$string['simulator_source_one'] = 'Simuliertes Dokument: Einführung';
$string['simulator_source_two'] = 'Simuliertes Dokument: Übungsblatt';
$string['simulator_source_three'] = 'Simuliertes Dokument: Zusammenfassung';
$string['simulator_source_bare'] = 'Simuliertes Dokument ohne Adresse';
$string['simulator_sourcemix_body'] = 'Diese Antwort stützt sich auf zwei erfundene Quellen [S1] [S2]: eine mit Adresse und Auszug, eine nur mit ihrem Titel, wie Backends beides senden.';
$string['simulator_mcp_body'] = 'Diese Antwort gibt vor, über die Werkzeuge des Konnektors aus Moodle gelesen zu sein. Gelesen wurde nichts: Hinter dem Simulator stehen keine Moodle-Werkzeuge.';
$string['simulator_echohints_body'] = 'Dieser Durchgang gab dem Backend diese Hinweise mit:';
$string['simulator_echohints_none'] = 'Dieser Durchgang gab dem Backend keine Hinweise mit.';
$string['simulator_source_snippet'] = 'Eine erfundene Textstelle, lang genug um zu sehen, wie eine Quellenkarte umbricht, wenn der Text nicht nach vier Wörtern aufhört.';
$string['simulator_confirm_body'] = 'Diese Antwort trägt eine Bestätigungskarte. Das Bestätigen bewirkt nichts: hinter dem Simulator stehen keine Moodle-Werkzeuge, und eine Bestätigung, die handelte, machte dieses Backend gefährlich statt bloß unecht.';
$string['simulator_confirm_summary'] = 'Nachricht an Erika Mustermann senden (simuliert — es wird nichts gesendet).';
$string['simulator_tokens_body'] = 'Diese Antwort meldet einen Verbrauch von 1234 Prompt- und 567 Completion-Token, damit das Kontingent etwas zu verbuchen hat.';
$string['simulator_slow_body'] = 'Diese Antwort kommt Fragment für Fragment mit Pause dazwischen, damit das Tippverhalten des Panels in einem Tempo zu sehen ist, dem das Auge folgen kann.';
$string['simulator_long'] = '## Eine lange Antwort

Die Absätze unten wiederholen sich. Es geht um die Länge, nicht um den Inhalt: Scrollen, die Lage des Eingabefelds, und ob etwas springt, während sie wächst.';
$string['simulator_long_line'] = 'Zeile {$a} der langen simulierten Antwort.';
$string['simulator_long_para'] = 'Ein erfundener Absatz des simulierten Backends. Er sagt nichts, dafür etwas länger, damit die Oberfläche etwas zu rendern hat und man Zeilenabstand, Satzbreite und Textrhythmus beurteilen kann.';

// Antwortmodi.
$string['mode_grounded'] = 'Geerdet (antwortet aus der Wissensbasis)';
$string['mode_ungrounded'] = 'Nur Modell (ohne Wissensbasis)';

// Cache-Definitionen.
$string['cachedef_usertoken'] = 'Personenbezogene Rückruf-Token für das Backend';
$string['cachedef_ratelimit'] = 'Zähler für Chat-Anfragen je Person';
$string['cachedef_coursescope'] = 'Kursumfang konfigurierter Wissensbasen';

// Geplante Aufgaben.
$string['task_purge_threads'] = 'Abgelaufene KI-Gespräche löschen';

// Einstellungen.
$string['settings_documentation'] = 'Dokumentation';
$string['settings_documentation_desc'] = 'Wie die Engine eingerichtet wird und was Lernende, Lehrende und Administration im Chat sehen, beschreibt die <a href="{$a}">Dokumentation der KI-Chat-Engine</a>.';
$string['settings_head_backend'] = 'Backend';
$string['settings_head_backend_desc'] = 'Welches Backend antwortet, wird hier nicht eingestellt. Es folgt dem Ziel, in das Kursmaterial geschrieben wird — festgelegt in KI-Quellen. So wird eine Frage nie an einen Dienst gerichtet, in den das Material nie gesendet wurde. Hier wird eingestellt, wie dieses Backend erreicht wird, und welche Grenzen gelten, gleich welches antwortet.';
$string['settings_head_ingestionapi'] = 'RAG-Agent (Ingestion-Pipeline)';
$string['settings_head_ingestionapi_desc'] = 'Der Agent ist ein eigener Dienst neben der Ingestion-Pipeline: die Pipeline nimmt Dokumente entgegen, der Agent beantwortet Fragen. Seine Adresse wird deshalb getrennt eingestellt und lässt sich nicht aus der Basis-URL der Pipeline ableiten.';
$string['settings_head_literag'] = 'LiteRAG';
$string['settings_head_literag_desc'] = 'LiteRAG läuft in dieser Instanz und wird im selben Prozess aufgerufen. Es gibt hier weder eine Adresse noch eine Zugangskennung einzustellen; Modell und Suche werden im Plugin LiteRAG selbst konfiguriert.';
$string['settings_head_limits'] = 'Grenzen';
$string['setting_backend_ingestionapi_url'] = 'MCP-Endpunkt des Agenten';
$string['setting_backend_ingestionapi_url_desc'] = 'Vollständige URL des MCP-Endpunkts, zum Beispiel https://agent.example.com/mcp.';
$string['setting_backend_ingestionapi_authmethod'] = 'Authentifizierungsverfahren';
$string['setting_backend_ingestionapi_authmethod_desc'] = 'Wie sich diese Instanz gegenüber dem Agenten ausweist.';
$string['setting_authmethod_none'] = 'Keines';
$string['setting_authmethod_bearer'] = 'Bearer-Token';
$string['setting_authmethod_header'] = 'Eigene Header-Zeilen';
$string['setting_backend_ingestionapi_authtoken'] = 'Authentifizierungs-Token';
$string['setting_backend_ingestionapi_authtoken_desc'] = 'Das Bearer-Token, oder bei eigenen Headern je Zeile ein vollständiges „Name: Wert“. Wird verschlüsselt gespeichert.';
$string['setting_backend_ingestionapi_allowinsecure'] = 'Einfaches HTTP erlauben';
$string['setting_backend_ingestionapi_allowinsecure_desc'] = 'Erlaubt einen http://-Endpunkt. Nur für die Entwicklung gedacht; ein über einfaches HTTP gesendetes Token ist unterwegs mitlesbar.';
$string['setting_backend_ingestionapi_allowprivate'] = 'Adressen im privaten Netz erlauben';
$string['setting_backend_ingestionapi_allowprivate_desc'] = 'Umgeht die Sperrliste der Instanz für den Host des Agenten. Nur nötig, wenn der Agent im internen Netz oder auf einem Entwicklungsrechner läuft.';
$string['setting_backend_ingestionapi_modelname'] = 'Modell (Ersatzwert)';
$string['setting_backend_ingestionapi_modelname_desc'] = 'Das Sprachmodell, mit dem der Agent antwortet, zum Beispiel gpt-oss-120b. Es wird im Herkunftsnachweis jeder neuen Antwort festgehalten und auf deren Prüfseite angezeigt, solange der Agent sein Modell nicht selbst meldet. Ein vom Agenten gemeldetes Modell hat Vorrang. Lassen Sie das Feld leer, wenn Sie es nicht kennen; bestehende Nachweise werden nicht geändert.';
$string['setting_backend_ingestionapi_modelprovider'] = 'Anbieter des Modells (Ersatzwert)';
$string['setting_backend_ingestionapi_modelprovider_desc'] = 'Wer dieses Modell betreibt, zum Beispiel IONOS. Erscheint in Klammern hinter dem Modell. Wird zusammen mit dem Modell oben verwendet und nur, wenn der Agent nichts meldet.';
$string['setting_enabletool_history'] = 'Verlauf vom Agenten laden';
$string['setting_enabletool_history_desc'] = 'Fragt den Agenten nach dem Verlauf eines Gesprächs (Werkzeug <code>{$a}</code>).';
$string['setting_enabletool_delete'] = 'Gespräche auch beim Agenten löschen';
$string['setting_enabletool_delete_desc'] = 'Löscht ein Gespräch, das in Moodle gelöscht wird, auch beim Agenten (Werkzeug <code>{$a}</code>). Ausgeschaltet wird nur der Verweis in Moodle entfernt.';
$string['setting_enabletool_deleteuser'] = 'Alle Daten einer Person auch beim Agenten löschen';
$string['setting_enabletool_deleteuser_desc'] = 'Empfohlen. Entfernt bei einer Datenschutz-Löschung alle Transkripte und das Gedächtnis der Person auch beim Agenten (Werkzeug <code>{$a}</code>). Ausgeschaltet werden die Daten nur in dieser Instanz gelöscht.';
$string['setting_enabletool_memoryoptin'] = 'Langzeitgedächtnis anbieten';
$string['setting_enabletool_memoryoptin_desc'] = 'Lernende können dem Langzeitgedächtnis des Agenten zustimmen; die Einwilligung wird ihm übermittelt (Werkzeug <code>{$a}</code>). Nur einschalten, wenn der Agent ein Gedächtnis hat. Lernende können dann auch einsehen, was gespeichert ist (Werkzeug <code>tutor_get_memory</code>).';
$string['setting_enabletool_recluster'] = 'Fragen nachts neu gruppieren';
$string['setting_enabletool_recluster_desc'] = 'Die nächtliche Fragenauswertung des Tutors lässt die Themen der Fragen vom Agenten neu ordnen (Werkzeug <code>{$a}</code>).';
$string['setting_enabletool_feedback'] = 'Bewertungen von Antworten an den Agenten geben';
$string['setting_enabletool_feedback_desc'] = 'Bewertet eine lernende Person eine Antwort als hilfreich oder nicht hilfreich oder nimmt die Bewertung zurück, gehen die Bewertung und der gewählte Grund an den Agenten (Werkzeug <code>{$a}</code>), damit er die Antworten findet, mit denen Lernende unzufrieden waren. In Moodle wird die Bewertung in jedem Fall gespeichert.';
$string['setting_requesttimeout'] = 'Zeitgrenze je Anfrage';
$string['setting_requesttimeout_desc'] = 'Sekunden, die auf eine Antwort gewartet wird.';
$string['setting_maxmessagelength'] = 'Maximale Nachrichtenlänge';
$string['setting_maxmessagelength_desc'] = 'Zeichen, die eine einzelne Nachricht haben darf.';
$string['setting_historylimit'] = 'Grenze des Gesprächsverlaufs';
$string['setting_historylimit_desc'] = 'Wie viele frühere Beiträge mit einer Anfrage mitgehen. Begrenzt die Anfragegröße langer Gespräche.';
$string['setting_ratelimitperminute'] = 'Anfragen je Minute';
$string['setting_ratelimitperminute_desc'] = 'Chat-Anfragen, die eine Person je Minute senden darf. 0 schaltet die Grenze ab.';
$string['setting_dailymessagelimit'] = 'Nachrichten je Tag';
$string['setting_dailymessagelimit_desc'] = 'Nachrichten, die eine Person je Tag senden darf. 0 bedeutet unbegrenzt.';
$string['setting_streamingenabled'] = 'Antworten fortlaufend anzeigen';
$string['setting_streamingenabled_desc'] = 'Zeigt eine Antwort, während sie entsteht, sofern das Backend das unterstützt. LiteRAG antwortet in einem Stück; mit LiteRAG wirkt diese Einstellung nicht.';
$string['setting_quizlock'] = 'Chat während Tests sperren';
$string['setting_quizlock_desc'] = 'Solange eine Person einen Testversuch offen hat, egal in welchem Kurs, lehnt jeder Chat ihre Nachrichten ab und nennt den Test. Vorschauversuche und Tests, die die Person nicht mehr erreichen kann, zählen nicht. Wer im Kurs des Tests die Berechtigung „Chat während Tests nutzen“ hat (standardmäßig Lehrende), ist ausgenommen. Eine Oberfläche kann das je Instanz überschreiben; der Tutor-Block bietet das in seinen Blockeinstellungen an.';
$string['setting_retentiondays'] = 'Aufbewahrung von Gesprächen';
$string['setting_retentiondays_desc'] = 'Tage, die ein Gespräch nach seinem letzten Beitrag aufbewahrt wird. 0 bewahrt es auf, bis eine Person oder die Administration sie löscht.';
$string['setting_mcpserviceid'] = 'Webservice für Rückrufe';
$string['setting_mcpserviceid_desc'] = 'Der externe Dienst, über den das Backend im Namen der fragenden Person nach Moodle zurückruft.';
$string['setting_tokenlifetime'] = 'Gültigkeit des Rückruf-Tokens';
$string['setting_tokenlifetime_desc'] = 'Sekunden, die ein Rückruf-Token gültig bleibt. 0 vergibt Token ohne Ablauf.';

// Zustände in den Oberflächen.
$string['cachedef_backendhealth'] = 'Letzte Rückmeldung des aktiven Chat-Backends zu seinem Zustand';
$string['cachedef_abortedturns'] = 'Wünsche, eine noch entstehende Antwort abzubrechen';
$string['status_health_notprobed'] = 'Eingerichtet. Dieses Backend bietet keinen Health-Endpunkt; die Erreichbarkeit meldet stattdessen die Quellen-Indizierung.';
$string['status_llm_missing_key'] = 'Für das Sprachmodell ist kein API-Schlüssel eingetragen.';
$string['status_nobackend'] = 'Es ist kein KI-Backend verfügbar';
$string['status_nobackend_help'] = 'Der Chat steht erst zur Verfügung, wenn die Administration ein Ziel in KI-Quellen und die passende Backend-Verbindung eingerichtet hat.';
$string['status_nobackend_admin'] = 'Richten Sie ein Ziel in KI-Quellen ein und konfigurieren Sie anschließend die Verbindung zum passenden Backend in den Einstellungen der KI-Chat-Engine.';

// Fehler.
$string['error_no_backend'] = 'Es ist kein KI-Backend eingerichtet. Der Chat steht nicht zur Verfügung.';
$string['aigenerated_sr'] = 'KI-generierte Antwort.';
$string['confirmation_eyebrow'] = 'Ihre Bestätigung ist nötig';
$string['confirmation_hint'] = 'Erst nach Ihrem Klick wird etwas in Moodle geändert.';
$string['confirmation_outline'] = 'Gliederung ({$a} Abschnitte)';
$string['error_backend_refused'] = '{$a}';
$string['error_backend_busy'] = '{$a}';
$string['error_backend_timeout'] = 'Die Antwort hat länger als {$a} Sekunden gedauert und wurde abgebrochen. Bitte stellen Sie die Frage kürzer oder versuchen Sie es erneut. Die Zeitgrenze lässt sich in der Administration der Chat-Engine erhöhen.';
$string['error_backend_unavailable'] = 'Das KI-Backend war nicht erreichbar. Bitte später erneut versuchen.';
$string['error_backend_bad_response'] = 'Das KI-Backend hat eine Antwort geliefert, die nicht gelesen werden konnte.';
$string['error_tool_error'] = 'Die Assistenz konnte diese Anfrage nicht ausführen.';
$string['error_agent_url_missing'] = 'Es ist kein Endpunkt für den Agenten eingetragen.';
$string['error_agent_url_invalid'] = 'Der eingetragene Endpunkt des Agenten ist keine gültige URL.';
$string['error_agent_url_insecure'] = 'Der eingetragene Endpunkt des Agenten nutzt einfaches HTTP, was nicht erlaubt ist.';
$string['error_connector_missing'] = 'Der Moodle-MCP-Konnektor ist nicht installiert, das Backend kann daher nicht zurückrufen.';
$string['error_service_not_configured'] = 'Es wurde kein Webservice für Rückrufe ausgewählt.';
$string['error_service_unavailable'] = 'Der Webservice für Rückrufe steht nicht zur Verfügung.';
$string['error_token_provision_failed'] = 'Für diese Person konnte kein Rückruf-Token ausgestellt werden.';
$string['error_message_empty'] = 'Bitte eine Nachricht eingeben.';
$string['error_message_too_long'] = 'Diese Nachricht ist zu lang. Erlaubt sind {$a} Zeichen.';
$string['error_rate_limited'] = 'Gerade zu viele Nachrichten. Bitte {$a} Sekunden warten.';
$string['error_daily_limit'] = 'Das Tageslimit an Nachrichten ist erreicht.';
$string['error_mode_unsupported'] = 'Das eingerichtete Backend kann in diesem Modus nicht antworten.';
$string['error_thread_not_found'] = 'Dieses Gespräch wurde nicht gefunden.';
$string['error_quiz_in_progress'] = 'Solange Sie den Test „{$a->quiz}“ im Kurs „{$a->course}“ bearbeiten, steht der Chat nicht zur Verfügung. Nach der Abgabe können Sie ihn wieder nutzen.';

// Gemeinsame Oberflächentexte.
$string['source'] = 'Quelle';
$string['sources'] = 'Quellen';
$string['tokenlabel'] = 'Rückruf-Token der KI-Chat-Engine';
$string['send'] = 'Senden';
$string['stop'] = 'Stopp';
$string['stopped'] = 'Die Antwort wurde gestoppt.';
$string['answeraborted'] = 'Abgebrochen';
$string['jumplatest'] = 'Neue Antwort';
$string['answeraborted_sr'] = 'Diese Antwort wurde abgebrochen und ist unvollständig.';
$string['messageplaceholder'] = 'Frage stellen …';
$string['clearconversation'] = 'Gespräch löschen';
$string['clearconfirm'] = 'Das Löschen entfernt das gesamte Gespräch dauerhaft. Das lässt sich nicht rückgängig machen.';
$string['cleared'] = 'Das Gespräch wurde gelöscht.';
$string['error_clearfailed'] = 'Das Gespräch konnte nicht gelöscht werden. Das Angezeigte hat sich nicht verändert. Bitte erneut versuchen.';
$string['error_clearnotallowed'] = 'Dieses Gespräch wurde eingereicht und kann nicht mehr geleert werden.';
$string['online'] = 'Online';
$string['assistantname'] = 'KI-Assistent';
$string['thinking'] = 'Denkt nach …';
$string['event_token_provisioned'] = 'Rückruf-Token für den KI-Chat ausgestellt';

// Nachrichtenblase.
$string['groundedbadge'] = 'Quellenbasiert';
$string['groundedbadge_title'] = 'Diese Antwort zitiert Quellen aus der Wissensbasis.';
$string['ungroundedbadge'] = 'Allgemeine Antwort';
$string['ungroundedbadge_title'] = 'Diese Antwort basiert nicht auf der Wissensbasis — prüfen Sie wichtige Fakten nach.';
$string['mcpbadge'] = 'eLeDiaMCP';
$string['mcpbadge_title'] = 'Diese Antwort hat Moodle-Werkzeuge genutzt.';
$string['senderyou'] = 'Sie';
$string['copy'] = 'Antwort kopieren';
$string['copied'] = 'Kopiert';
$string['retry'] = 'Erneut versuchen';
$string['failed'] = 'Die Antwort konnte nicht zugestellt werden.';
$string['toolong'] = 'Diese Nachricht ist zu lang.';
$string['newstarted'] = 'Neues Gespräch begonnen.';
$string['resumed'] = 'Gespräch fortgesetzt.';
$string['transcriptlabel'] = 'Gesprächsverlauf';
$string['expandlabel'] = 'Chat vergrößern';
$string['collapselabel'] = 'Chat verkleinern';
$string['error_backend_tool_missing'] = 'Das eingerichtete Backend bietet dieses Werkzeug nicht an.';

// Chat designs.
$string['settings_head_design'] = 'Design';
$string['settings_head_design_desc'] = 'Wie der Chat aussieht. Ein Design ist ein benanntes Wertebündel, auf das jede Chat-Oberfläche zeigen kann — so lesen sich Tutor-Block, Chat-Aktivität und Lernszenario als ein Produkt. Eine Oberfläche ohne gewähltes Design nutzt das eingebaute Aussehen.';
$string['setting_sitedesign'] = 'Design der Website';
$string['setting_sitedesign_desc'] = 'Das Design, das überall dort gilt, wo eine Instanz keines eigenes wählt.';
$string['design_none'] = 'Eingebautes Aussehen';
$string['design_inherit'] = 'Design der Website';
$string['design'] = 'Chat-Design';
$string['design_help'] = 'Das Aussehen, in dem dieser Chat dargestellt wird. „Design der Website" folgt der Einstellung der Website, sodass eine spätere Änderung auch hier ankommt.';
$string['contract_language_note_en'] = 'Dieser Vertragstext wird auf Englisch gepflegt und steht hier, wie er geschrieben ist.';
$string['topic_contract_ragserver_summary'] = 'Das Protokoll, das ein Retrieval-Backend sprechen muss, um fuer diese Engine zu '
    . 'antworten: Werkzeuge, Transport, Authentifizierung und der Lebenszyklus eines '
    . 'Gespraechs.';
$string['topic_contract_ragserver_title'] = 'RAG-Server: die Integrationsspezifikation';

// Wissensbasis -- aus welchen Kursen eine Flaeche antworten darf.
$string['scope_category'] = 'Bereich: {$a}';
$string['scope_course'] = '{$a->name} ({$a->shortname})';
$string['scope_notallowed'] = 'Sie können nur Kurse wählen, in denen Sie selbst unterrichten. Nicht erlaubt: {$a}';
$string['scope_summary'] = 'Von den hier gewählten Kursen sind {$a->indexed} von {$a->total} indexiert und damit durchsuchbar.';
$string['scope_summary_plain'] = 'Diese Auswahl umfasst {$a} Kurse.';
$string['scope_summary_none'] = 'Diese Auswahl umfasst derzeit keine Kurse.';
$string['scope_summary_capped'] = 'Pro Anfrage werden höchstens {$a} Kurse durchsucht — was darüber liegt, wird nicht erreicht.';
$string['scope_toomanycourses'] = 'Sie haben {$a->chosen} einzelne Kurse gewählt; pro Anfrage werden höchstens {$a->limit} durchsucht. Wählen Sie weniger Kurse — oder einen Kursbereich, der pro Person ohnehin auf die eingeschriebenen Kurse zusammenschrumpft.';
$string['setting_maxscopecourses'] = 'Kurs-IDs pro Anfrage';
$string['setting_maxscopecourses_desc'] = 'Wie viele Kurse eine Anfrage an das Backend nennen darf. <b>Das ist die Zahl des Backends.</b> Dessen Suchwerkzeug weist eine zu lange Liste ab; erhöhen Sie den Wert also erst, wenn das Backend seine eigene Grenze erhöht hat — ein zu hoher Wert weitet keine Suche, er lässt Anfragen scheitern. Löst eine Wissensbasis mehr Kurse auf als hier erlaubt, fällt eine Kursfläche auf den Kurs zurück, in dem sie steht, und eine Fläche ohne Kurs überlässt dem Backend die Auflösung der Einschreibungen.';
