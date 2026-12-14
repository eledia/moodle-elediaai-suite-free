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
 * German language strings for the MCP web service plugin.
 *
 * @package     webservice_elediamcp
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2025 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Audit events.
$string['elediamcp:usequestiontools'] = 'Vorhandene Fragen finden und daraus Tests mit MCP-Werkzeugen anlegen';
$string['event_context_verified'] = 'MCP-Nutzerkontext geprüft';
$string['event_context_verified_desc'] = 'Nutzer/in mit der ID \'{$a->userid}\' hat den eigenen MCP-Kontext geprüft (Kursfilter: {$a->coursefilter}).';
$string['event_oauth_refresh_reuse_detected'] = 'MCP-OAuth-Refresh-Token erneut verwendet';
$string['event_oauth_refresh_reuse_detected_desc'] = 'Ein Refresh-Token von Nutzer/in mit der ID \'{$a->relateduserid}\', das schon benutzt war, wurde erneut vorgelegt (Client \'{$a->clientid}\', Token-Zeile {$a->tokenid}). Die Anmeldung wurde beendet.';
$string['event_oauth_token_refreshed'] = 'MCP-OAuth-Token erneuert';
$string['event_oauth_token_refreshed_desc'] = 'Ein Refresh-Token von Nutzer/in mit der ID \'{$a->relateduserid}\' wurde gegen ein neues Zugriffs- und Refresh-Token getauscht (Client \'{$a->clientid}\', Token-Zeile {$a->tokenid}).';
$string['event_token_created'] = 'MCP-Token erstellt';
$string['event_token_created_desc'] = 'Nutzer/in mit der ID \'{$a->userid}\' hat das MCP-Token \'{$a->label}\' für Nutzer/in mit der ID \'{$a->relateduserid}\' im Service \'{$a->service}\' erstellt (über {$a->component}).';
$string['event_token_revoked'] = 'MCP-Token widerrufen';
$string['event_token_revoked_desc'] = 'Nutzer/in mit der ID \'{$a->userid}\' hat das MCP-Token \'{$a->label}\' von Nutzer/in mit der ID \'{$a->relateduserid}\' im Service \'{$a->service}\' widerrufen.';
$string['event_tool_invoked'] = 'MCP-Tool aufgerufen';
$string['event_tool_invoked_desc'] = 'Nutzer/in mit der ID \'{$a->userid}\' hat das MCP-Tool \'{$a->toolname}\' aufgerufen (isError: {$a->iserror}, Dauer: {$a->durationms} ms).';
$string['event_write_performed'] = 'MCP-Schreibaktion ausgeführt';
$string['event_write_performed_desc'] = 'Nutzer/in mit der ID \'{$a->userid}\' hat über das MCP-Tool \'{$a->toolname}\' eine Schreibaktion ausgeführt.';

// Errors.
$string['error_expiry_in_past'] = 'Das Ablaufdatum muss in der Zukunft liegen.';
$string['error_invalid_component'] = 'Unbekannte Komponente \'{$a}\'. MCP-Tokens können nur im Auftrag einer installierten Moodle-Komponente ausgestellt werden.';
$string['error_label_required'] = 'Eine Bezeichnung für das Token ist erforderlich.';
$string['error_service_disabled'] = 'Der ausgewählte Webservice ist deaktiviert.';
$string['error_service_not_mcp'] = 'Der ausgewählte Webservice ist nicht als MCP-Service konfiguriert. Tokens können nur für konfigurierte MCP-Services erstellt werden.';
$string['error_token_not_found'] = 'Das angeforderte MCP-Token existiert nicht.';
$string['error_token_not_owned_by_component'] = 'Dieses MCP-Token wurde nicht von der aufrufenden Komponente ausgestellt und kann nicht über die interne API widerrufen werden.';
$string['err_emergency_disabled'] = 'Der MCP-Webservice ist von der Website-Administration vorübergehend deaktiviert.';
$string['err_empty_request'] = 'Der Anfragetext ist leer';
$string['err_forbidden_origin'] = 'Origin durch die Richtlinie der Website nicht erlaubt';
$string['err_insufficient_scope'] = 'Das Zugriffstoken erlaubt diese Anfrage nicht. Benötigter Scope (einer von): {$a}.';
$string['err_invalid_json'] = 'Ungültiges JSON';
$string['err_invalid_jsonrpc'] = 'Ungültige JSON-RPC-Version';
$string['err_invalid_protocol_version'] = 'Nicht unterstützte MCP-Protokollversion';
$string['err_internal_tool_error'] = 'Interner Tool-Fehler. Wenden Sie sich an die Website-Administration, wenn das Problem weiterhin besteht.';
$string['err_missing_method'] = 'Fehlende Methode';
$string['err_missing_tool_name'] = 'Fehlender Tool-Name';
$string['err_not_mcp_service'] = 'Dieses Token ist nicht für den MCP-Service berechtigt.';
$string['err_rate_limit_exceeded'] = 'Rate Limit überschritten. Versuchen Sie es in {$a} Sekunden erneut.';
$string['err_request_too_large'] = 'Der Anfragetext überschreitet die maximal zulässige Größe';
$string['err_token_in_query_disabled'] = 'Token im Query-String ist durch die Richtlinie der Website deaktiviert. Verwenden Sie stattdessen den Authorization-Header.';
$string['err_tool_premium'] = 'Das Werkzeug „{$a}“ gehört zur Premium-Edition von eLeDia.ai, die auf dieser Website nicht aktiv ist. Es kann hier nicht aufgerufen werden; bitte nicht erneut versuchen.';
$string['err_tool_unavailable'] = 'Das Werkzeug „{$a}“ ist auf dieser Website nicht verfügbar oder für dieses Token nicht freigegeben. Mit tools/list sehen Sie die Werkzeuge, die Sie nutzen dürfen; bitte nicht erneut versuchen.';

// Capabilities.
$string['elediamcp:managetokens'] = 'Eigene MCP-Tokens erstellen und widerrufen';
$string['elediamcp:use'] = 'MCP-Webservice nutzen';
$string['elediamcp:viewcaps'] = 'Eigenen Fähigkeitsbaum über MCP ansehen';

// Generic.
$string['disabled'] = 'deaktiviert';

// Plugin metadata.
$string['health_configure'] = 'Konfiguration';
$string['health_services'] = 'Freigegebene Dienste';
$string['health_services_none'] = 'Es ist kein Dienst freigegeben, ein Assistent erreicht also nichts.';
$string['health_services_ok'] = '{$a} Dienst(e) über MCP freigegeben.';
$string['health_webservices'] = 'Moodles Webservices';
$string['health_webservices_off'] = 'Webservices sind website-weit abgeschaltet. Nichts, was MCP anbietet, ist erreichbar, solange das so ist.';
$string['learningobjectives_heading'] = 'Lernziele';
$string['oauth_err_invalid_refresh'] = 'Das Refresh-Token ist ungültig, abgelaufen oder schon benutzt.';
$string['oauth_err_missing_refresh_params'] = 'In der Token-Anfrage fehlen client_id oder refresh_token.';
$string['oauth_err_refresh_busy'] = 'Das Refresh-Token wird gerade von einer anderen Anfrage verwendet. Bitte erneut versuchen.';
$string['oauth_privacy_refresh_heading'] = 'MCP-OAuth-Refresh-Tokens';
$string['pluginname'] = 'Model Context Protocol';
$string['cardsummary_create_activity'] = '{$a->type} „{$a->name}“ wird im Kurs „{$a->course}“ in Abschnitt „{$a->section}“ angelegt.';
$string['cardsummary_quiz_create'] = 'Der Test „{$a->name}“ mit {$a->count} vorhandenen Frage(n) wird im Kurs „{$a->course}“, Abschnitt „{$a->section}“, angelegt.';
$string['cardsummary_create_course'] = 'Der Kurs „{$a->name}“ wird im Kursbereich „{$a->category}“ angelegt.';
$string['cardsummary_create_user'] = 'Das Konto „{$a->username}“ für {$a->fullname} wird angelegt.';
$string['cardsummary_enrol_user'] = '{$a->user} wird als {$a->role} in den Kurs „{$a->course}“ eingeschrieben.';
$string['cardsummary_generate_h5p'] = 'Ein H5P-Entwurf ({$a->type}, {$a->count} Aufgabe(n)) ist erzeugt und noch nicht veröffentlicht. Mit der Bestätigung wird er im Kurs „{$a->course}“ veröffentlicht.';
$string['cardsummary_generate_questions'] = '{$a->count} Frage(n) werden in der Fragensammlung „{$a->bank}“ erzeugt. Das kann bis zu einer Minute dauern.';
$string['cardsummary_generate_questions_newbank'] = '{$a->count} Frage(n) werden in einer neuen Fragensammlung des Kurses „{$a->course}“ erzeugt. Das kann bis zu einer Minute dauern.';
$string['cardsummary_grade_review'] = '{$a->student} erhält {$a->grade} von {$a->max} Punkten für „{$a->assignment}“. Die Bewertung wird zur Prüfung gespeichert und erst nach der Freigabe sichtbar.';
$string['cardsummary_grade_visible'] = '{$a->student} erhält {$a->grade} von {$a->max} Punkten für „{$a->assignment}“. Die Bewertung ist sofort sichtbar.';
$string['cardsummary_learningobjectives_remove'] = 'Die Lernziele von „{$a->target}“ werden entfernt.';
$string['cardsummary_learningobjectives_set'] = '„{$a->target}“ bekommt {$a->count} Lernziel(e).';
$string['cardsummary_link_competencies'] = 'Im Kurs „{$a->course}“ werden {$a->count} Kompetenz(en) verknüpft.';
$string['cardsummary_link_competencies_activity'] = 'Im Kurs „{$a->course}“ werden {$a->count} Kompetenz(en) verknüpft, auch mit der Aktivität „{$a->activity}“.';
$string['cardsummary_message_students'] = 'Eine Nachricht geht an {$a->count} Teilnehmende im Kurs „{$a->course}“.';
$string['cardsummary_quiz_finish'] = 'Der Testversuch im Test „{$a->quiz}“ wird abgegeben. {$a->answered} von {$a->total} Fragen sind beantwortet. Danach lassen sich die Antworten nicht mehr ändern.';
$string['cardsummary_quiz_finish_unchecked'] = 'Der Testversuch im Test „{$a->quiz}“ wird abgegeben. {$a->answered} von {$a->total} Fragen sind beantwortet, davon {$a->saved_unchecked} gespeichert, aber noch nicht geprüft; beim Abgeben werden sie geprüft. Danach lassen sich die Antworten nicht mehr ändern.';
$string['cardsummary_quiz_start'] = 'Testversuch {$a->number} im Test „{$a->quiz}“ wird gestartet.';
$string['cardsummary_quiz_start_limited'] = 'Testversuch {$a->number} von {$a->allowed} im Test „{$a->quiz}“ wird gestartet.';
$string['cardsummary_quiz_timelimit'] = 'Das Zeitlimit von {$a->minutes} Minuten beginnt sofort.';
$string['cardsummary_quiz_timelimit_one'] = 'Das Zeitlimit von 1 Minute beginnt sofort.';
$string['cardsummary_section_create'] = 'Im Kurs „{$a->course}“ wird ein neuer Abschnitt angelegt.';
$string['cardsummary_section_hide'] = 'Im Kurs „{$a->course}“ wird der Abschnitt „{$a->section}“ ausgeblendet.';
$string['cardsummary_section_rename'] = 'Im Kurs „{$a->course}“ wird der Abschnitt „{$a->old}“ in „{$a->new}“ umbenannt.';
$string['cardsummary_section_show'] = 'Im Kurs „{$a->course}“ wird der Abschnitt „{$a->section}“ eingeblendet.';
$string['cardsummary_section_summary'] = 'Im Kurs „{$a->course}“ wird die Beschreibung des Abschnitts „{$a->section}“ ersetzt.';
$string['cardsummary_selfstudy_quiz'] = 'Ein persönlicher Übungstest mit {$a->count} Frage(n) zum Thema „{$a->topic}“ wird erstellt. Heute sind noch {$a->remaining} Erstellung(en) möglich.';
$string['cardsummary_send_message'] = 'Eine Nachricht geht an {$a->recipient}.';
$string['cardsummary_update_activity'] = 'An der Aktivität „{$a->name}“ werden {$a->count} Angabe(n) geändert.';
$string['cardsummary_update_course'] = 'Im Kurs „{$a->course}“ werden {$a->count} Angabe(n) geändert.';
$string['cardtitle_moodle_create_activity'] = 'Aktivität anlegen';
$string['cardtitle_moodle_quiz_create'] = 'Test aus vorhandenen Fragen anlegen';
$string['cardtitle_moodle_create_course'] = 'Kurs anlegen';
$string['cardtitle_moodle_create_user'] = 'Nutzerkonto anlegen';
$string['cardtitle_moodle_enrol_user'] = 'In einen Kurs einschreiben';
$string['cardtitle_moodle_generate_course'] = 'Kurs entwerfen';
$string['cardtitle_moodle_generate_h5p'] = 'H5P-Inhalt erzeugen';
$string['cardtitle_moodle_generate_questions'] = 'Fragen erzeugen';
$string['cardtitle_moodle_grade_submission'] = 'Abgabe bewerten';
$string['cardtitle_moodle_link_competencies'] = 'Kompetenzen verknüpfen';
$string['cardtitle_moodle_manage_sections'] = 'Kursabschnitte bearbeiten';
$string['cardtitle_moodle_message_course_students'] = 'Nachricht an alle Teilnehmenden senden';
$string['cardtitle_moodle_quiz_finish'] = 'Testversuch abgeben';
$string['cardtitle_moodle_quiz_start_attempt'] = 'Testversuch starten';
$string['cardtitle_moodle_selfstudy_create_quiz'] = 'Übungstest anlegen';
$string['cardtitle_moodle_send_message'] = 'Persönliche Nachricht senden';
$string['cardtitle_moodle_set_learning_objectives'] = 'Lernziele festlegen';
$string['cardtitle_moodle_update_activity'] = 'Aktivität ändern';
$string['cardtitle_moodle_update_course'] = 'Kurs ändern';
$string['cachedef_confirmations'] = 'Vorschauen von Schreibwerkzeugen und die Zustimmungen dazu';
$string['cachedef_rate_limit'] = 'MCP-Zähler für Anfragegrenzen (je Token oder IP-Adresse)';
$string['cachedef_responses'] = 'Kurzlebige Antworten der KI-Werkzeuge';
$string['cachedef_verify_context'] = 'Kurzlebige Antworten der Nutzerkontext-Prüfung';
$string['privacy:metadata:webservice_elediamcp_refresh'] = 'OAuth-Refresh-Tokens einer Anmeldung. Gespeichert wird nur ein Hash des Werts; die Zeilen werden gelöscht, wenn die Anmeldung beendet ist.';
$string['privacy:metadata:webservice_elediamcp_refresh:clientid'] = 'Der OAuth-Client, an den das Refresh-Token gebunden ist.';
$string['privacy:metadata:webservice_elediamcp_refresh:familyexpires'] = 'Zeitpunkt, zu dem die Anmeldung spätestens endet.';
$string['privacy:metadata:webservice_elediamcp_refresh:familyid'] = 'Die Anmeldung (Familie der Refresh-Tokens), zu der das Refresh-Token gehört.';
$string['privacy:metadata:webservice_elediamcp_refresh:revoked'] = 'Ob die Anmeldung beendet wurde.';
$string['privacy:metadata:webservice_elediamcp_refresh:scope'] = 'Die Berechtigungsbereiche des Zugriffstokens.';
$string['privacy:metadata:webservice_elediamcp_refresh:timecreated'] = 'Zeitpunkt der Ausgabe des Refresh-Tokens.';
$string['privacy:metadata:webservice_elediamcp_refresh:timeused'] = 'Zeitpunkt, zu dem das Refresh-Token gegen ein neues getauscht wurde.';
$string['privacy:metadata:webservice_elediamcp_refresh:tokenhash'] = 'Ein SHA-256-Hash des Refresh-Tokens. Der Wert selbst wird nicht gespeichert.';
$string['privacy:metadata:webservice_elediamcp_refresh:userid'] = 'Die Person, zu der das Refresh-Token gehört.';
$string['setting_help_language_fallback'] = 'Dokumentation in anderen Sprachen';
$string['setting_help_language_fallback_desc'] = 'Gilt für das MCP-Werkzeug moodle_plugin_docs, das die Nutzerdokumentation installierter Plugins liest. Hat ein Plugin keine Dokumentation in der Sprache der Person, liefert das Werkzeug die Basisdatei und kennzeichnet das; der KI-Client darf sie übersetzen. Ausschalten, damit nur Dokumentation in genau der Sprache der Person geliefert wird.';
$string['setting_help_language_fallback_help'] = $string['setting_help_language_fallback_desc'];
$string['setting_help_language_fallback_label'] = 'Basisdatei verwenden, wenn es keine in der Sprache der Person gibt';
$string['setting_oauth_refresh_enabled'] = 'Refresh-Tokens für OAuth-Anmeldungen';
$string['setting_oauth_refresh_enabled_desc'] = 'Standardmäßig aus. Eingeschaltet nimmt der Token-Endpunkt grant_type=refresh_token an und gibt zu jedem ablaufenden Zugriffstoken (Laufzeit des OAuth-Zugriffstokens größer 0) ein Refresh-Token aus. Jede Verwendung liefert ein neues Paar; ein benutztes Refresh-Token, das noch einmal vorgelegt wird, beendet die Anmeldung. Eine Einstellung für die ganze Website.';
$string['setting_oauth_refresh_enabled_help'] = $string['setting_oauth_refresh_enabled_desc'];
$string['setting_oauth_refresh_grace'] = 'Toleranzfenster für eine verlorene Antwort (Sekunden)';
$string['setting_oauth_refresh_grace_desc'] = '0 (Standard): Ein Refresh-Token, das ein zweites Mal verwendet wird, beendet die Anmeldung sofort. Ein Wert über 0 (höchstens 300) lässt einen Client innerhalb dieser Zeit mit demselben Token noch einmal anfragen, wenn die Antwort mit dem neuen Paar verloren ging; er erhält dann ein neues Paar, das verlorene wird verworfen.';
$string['setting_oauth_refresh_grace_help'] = $string['setting_oauth_refresh_grace_desc'];
$string['setting_oauth_refresh_ttl'] = 'Höchstdauer einer Anmeldung mit Refresh-Tokens (Sekunden)';
$string['setting_oauth_refresh_ttl_desc'] = 'Danach muss sich die Person neu anmelden, egal wie oft der Client erneuert. Zwischen 3600 und 31536000; Standard 2592000 (30 Tage).';
$string['setting_oauth_refresh_ttl_help'] = $string['setting_oauth_refresh_ttl_desc'];
$string['setting_questions_scope'] = 'Wo die Fragen-Werkzeuge nach Fragen suchen';
$string['setting_questions_scope_all_accessible'] = 'Jede Fragensammlung, die die Person ansehen darf';
$string['setting_questions_scope_course_shared'] = 'Fragensammlungen des Zielkurses und freigegebene Fragensammlungen (Standard)';
$string['setting_questions_scope_desc'] = 'Gilt für das MCP-Werkzeug moodle_questions_search und für die Fragen, die moodle_quiz_create verwenden darf. Eine Person sieht und verwendet Fragen weiterhin nur in Fragensammlungen, in denen sie die Moodle-Rechte für Fragen hat.';
$string['setting_questions_scope_help'] = $string['setting_questions_scope_desc'];
$string['shell_help_label'] = 'Hilfe zu Model Context Protocol';
$string['shell_settings_label'] = 'Einstellungen für Model Context Protocol';
$string['privacy:metadata:webservice_elediamcp_token'] = 'Metadaten zu MCP-Webservice-Tokens, die für Nutzer/innen oder in deren Auftrag ausgestellt wurden. Der geheime Token-Wert selbst wird hier nie gespeichert.';
$string['privacy:metadata:webservice_elediamcp_token:clientid'] = 'Der OAuth-Client, für den das Token ausgestellt wurde, bei über OAuth ausgestellten Tokens.';
$string['privacy:metadata:webservice_elediamcp_token:component'] = 'Die suite-eigene Komponente, die das Token ausgestellt hat, sofern vorhanden.';
$string['privacy:metadata:webservice_elediamcp_token:creatorid'] = 'Nutzer/in, die das Token erstellt hat.';
$string['privacy:metadata:webservice_elediamcp_token:externalserviceid'] = 'Der externe Service, auf den das Token beschränkt ist.';
$string['privacy:metadata:webservice_elediamcp_token:externaltokenid'] = 'Das Moodle-Kern-Token (external_tokens), das dieses MCP-Token trägt; es wird zusammen mit dieser Zeile gelöscht.';
$string['privacy:metadata:webservice_elediamcp_token:familyid'] = 'Die Anmeldung (Familie der Refresh-Tokens), zu der das Token gehört, bei über OAuth ausgestellten Tokens.';
$string['privacy:metadata:webservice_elediamcp_token:lastaccess'] = 'Der Zeitpunkt, zu dem das Token zuletzt verwendet wurde.';
$string['privacy:metadata:webservice_elediamcp_token:name'] = 'Die Bezeichnung des Tokens.';
$string['privacy:metadata:webservice_elediamcp_token:revoked'] = 'Ob das Token widerrufen wurde.';
$string['privacy:metadata:webservice_elediamcp_token:revokedby'] = 'Nutzer/in, die das Token widerrufen hat.';
$string['privacy:metadata:webservice_elediamcp_token:scope'] = 'Die Scopes, auf die das Token beschränkt ist (OAuth-Tokens).';
$string['privacy:metadata:webservice_elediamcp_token:timecreated'] = 'Der Zeitpunkt, zu dem das Token erstellt wurde.';
$string['privacy:metadata:webservice_elediamcp_token:timerevoked'] = 'Der Zeitpunkt, zu dem das Token widerrufen wurde.';
$string['privacy:metadata:webservice_elediamcp_token:tokenhash'] = 'Ein SHA-256-Hash des Tokenwerts, mit dem das Token gefunden wird. Der Wert selbst wird hier nicht gespeichert.';
$string['privacy:metadata:webservice_elediamcp_token:userid'] = 'Nutzer/in, als die sich das Token authentifiziert.';
$string['privacy:metadata:webservice_elediamcp_token:validuntil'] = 'Der Ablaufzeitpunkt des Tokens.';
$string['privacy:metadata:webservice_elediamcp_oauth_code'] = 'Kurzlebige OAuth-Autorisierungscodes, die während des Authorization-Code-+-PKCE-Flows ausgestellt werden. Es wird nur ein Hash des Codes gespeichert; die Zeilen werden beim Token-Tausch oder Ablauf gelöscht.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:clientid'] = 'Der OAuth-Client, für den der Autorisierungscode ausgestellt wurde.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:codechallenge'] = 'Die PKCE-Code-Challenge, die mit der Autorisierungsanfrage übermittelt wurde.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:codechallengemethod'] = 'Die PKCE-Methode der Code-Challenge (S256).';
$string['privacy:metadata:webservice_elediamcp_oauth_code:codehash'] = 'Ein SHA-256-Hash des Autorisierungscodes. Der Code selbst wird nicht gespeichert.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:expires'] = 'Der Zeitpunkt, zu dem der Autorisierungscode abläuft.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:redirecturi'] = 'Die Weiterleitungsadresse, die der Client in der Autorisierungsanfrage angegeben hat.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:scope'] = 'Die für den Autorisierungscode freigegebenen Scopes.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:timecreated'] = 'Der Zeitpunkt, zu dem der Autorisierungscode ausgestellt wurde.';
$string['privacy:metadata:webservice_elediamcp_oauth_code:userid'] = 'Die Nutzer/in, die die Anfrage autorisiert hat.';

// Token management UI.
$string['claude_config_file'] = 'Speicherort der Konfigurationsdatei';
$string['claude_config_file_help'] = 'Unter macOS: <code>~/Library/Application Support/Claude/claude_desktop_config.json</code>. Unter Windows: <code>%APPDATA%\\Claude\\claude_desktop_config.json</code>. Legen Sie die Datei an, falls sie noch nicht existiert.';
$string['claude_connect_heading'] = 'MCP-Client verbinden (Claude Desktop)';
$string['claude_connect_intro'] = 'Claude Desktop und andere MCP-Clients, die nur stdio unterstützen, verbinden sich mit diesem Remote-Server über die Bridge <a href="https://www.npmjs.com/package/mcp-remote" target="_blank" rel="noopener">mcp-remote</a>, die auf dem Client-Rechner <a href="https://nodejs.org/" target="_blank" rel="noopener">Node.js</a> (für <code>npx</code>) voraussetzt. Fügen Sie den folgenden Ausschnitt in Ihre <code>claude_desktop_config.json</code> ein, ersetzen Sie das Token und starten Sie Claude Desktop anschließend vollständig neu.';
$string['claude_connect_serverurl'] = 'MCP-Server-URL';
$string['claude_connect_snippet'] = 'Claude-Desktop-Konfiguration';
$string['claude_connect_snippet_withtoken'] = 'Sofort nutzbare Claude-Desktop-Konfiguration (Ihr neues Token ist bereits eingetragen — kopieren Sie es jetzt)';
$string['claude_connect_tokenhint'] = 'Ersetzen Sie <code>{$a}</code> durch ein Token, das Sie oben erstellt haben.';
$string['suite_feature_desc'] = 'Lässt einen externen KI-Assistenten mit diesem Moodle arbeiten — unter Moodles Rollen und Rechten.';
$string['suite_feature_detail'] = 'MCP ist das offene Protokoll, über das KI-Assistenten fremde Werkzeuge erreichen. Dieses Plugin macht Moodle zu einem davon: Ein Assistent kann Kurse nachschlagen, Inhalte lesen und Material vorbereiten — immer als angemeldete Person und nie über deren Rechte hinaus. Administrierende legen fest, welche Werkzeuge offenstehen, und vergeben die Token.';
$string['suite_feature_key_1'] = 'Stellt ausgewählte Moodle-Fähigkeiten als MCP-Werkzeuge bereit.';
$string['suite_feature_key_2'] = 'Jeder Aufruf läuft als angemeldete Person, mit deren Rechten.';
$string['suite_feature_key_3'] = 'Administrierende wählen die Werkzeuge aus und vergeben Token.';
$string['suite_feature_name'] = 'Model Context Protocol';
$string['token_actions'] = 'Aktionen';
$string['token_create'] = 'Token erstellen';
$string['token_created'] = 'Erstellt';
$string['token_created_once'] = 'Ihr neues Token wurde erstellt. Kopieren Sie es jetzt — aus Sicherheitsgründen wird es nicht erneut angezeigt.';
$string['token_label'] = 'Bezeichnung';
$string['token_label_help'] = 'Ein Name, an dem Sie dieses Token später wiedererkennen, zum Beispiel das Gerät oder die Anwendung, die es verwendet.';
$string['token_lastused'] = 'Zuletzt verwendet';
$string['token_never'] = 'Nie';
$string['token_revoke'] = 'Widerrufen';
$string['token_revoke_confirm'] = 'Möchten Sie das Token „{$a}“ wirklich widerrufen? Jede Anwendung, die es verwendet, verliert sofort den Zugriff. Dieser Vorgang kann nicht rückgängig gemacht werden.';
$string['token_revoked_notice'] = 'Das Token wurde widerrufen.';
$string['token_service'] = 'Service';
$string['token_service_help'] = 'Der MCP-Service, auf den dieses Token Zugriff gewährt. Aufgelistet werden nur Services, die Ihre Administration für MCP aktiviert hat und die Sie verwenden dürfen.';
$string['token_status'] = 'Status';
$string['token_status_active'] = 'Aktiv';
$string['token_status_expired'] = 'Abgelaufen';
$string['token_status_revoked'] = 'Widerrufen';
$string['token_validuntil'] = 'Gültig bis';
$string['token_validuntil_help'] = 'Das Datum, ab dem das Token nicht mehr funktioniert. Ein neues Token läuft nach 90 Tagen ab, wenn Sie kein anderes Datum wählen. Entfernen Sie das Häkchen nur, wenn das Token wirklich nie ablaufen soll.';
$string['tokens_heading'] = 'MCP-Tokens';
$string['tokens_existing_heading'] = 'Vorhandene Tokens';
$string['tokens_intro'] = 'Mit Tokens können MCP-Clients und KI-Agenten in Ihrem Namen auf Moodle zugreifen. Behandeln Sie jedes Token wie ein Passwort.';
$string['tokens_navlabel'] = 'MCP-Tokens';
$string['tokens_activate_service_button'] = 'MCP-Service aktivieren';
$string['tokens_activate_service_success'] = 'Der MCP-Service wurde aktiviert. Sie können jetzt Tokens erstellen.';
$string['tokens_no_services_configured'] = 'Auf dieser Website ist noch kein MCP-Service konfiguriert. Aktivieren Sie den Standard-MCP-Service, um Tokens erstellen zu können.';
$string['tokens_no_services_permitted'] = 'Auf dieser Website sind MCP-Services konfiguriert, Sie dürfen derzeit aber keinen davon verwenden. Meist ist der Service auf berechtigte Nutzer/innen beschränkt; wenden Sie sich an Ihre Administration, um Zugriff zu erhalten.';
$string['tokens_none'] = 'Sie haben noch keine MCP-Tokens erstellt.';

// Settings.
$string['configuration_error_invalid_origin'] = 'Jede CORS-Origin muss eine absolute http(s)-Origin sein, zum Beispiel https://app.example.com.';
$string['configuration_error_nonnegative'] = 'Geben Sie einen Wert von null oder höher ein.';
$string['configuration_error_range'] = 'Geben Sie einen Wert zwischen {$a->min} und {$a->max} ein.';
$string['configuration_error_wildcard_origin'] = 'Eine Wildcard-CORS-Origin (*) ist hier nicht erlaubt. Tragen Sie stattdessen einzelne vertrauenswürdige Origins ein.';
$string['configuration_heading'] = 'MCP-Konfiguration';
$string['configuration_hint'] = 'Konfigurieren Sie externe Services, Token-Richtlinien, Sicherheitsgrenzen und den MCP-Tool-Katalog.';
$string['configuration_saved'] = 'MCP-Konfiguration gespeichert.';
$string['configuration_security_heading'] = 'Sicherheit und Grenzwerte';
$string['configuration_services_heading'] = 'Services und Tokens';
$string['configuration_shell_link'] = 'MCP-Plugin-Shell öffnen';
$string['configuration_shell_link_desc'] = 'Die plugin-eigene MCP-Konfigurationsseite öffnen.';
$string['configuration_tag_mcp'] = 'MCP';
$string['configuration_tag_security'] = 'Sicherheit';
$string['configuration_oauth_heading'] = 'OAuth-2.1-Autorisierungsserver';
$string['configuration_tagline'] = 'Konfiguration';
$string['configuration_tools_heading'] = 'Tool-Katalog';
$string['setting_oauth_allow_dynamic_registration'] = 'Dynamische Client-Registrierung erlauben';
$string['setting_oauth_allow_dynamic_registration_desc'] = 'Wenn aktiviert, können sich MCP-Clients selbst als öffentliche PKCE-Clients registrieren (RFC 7591) und automatisch eine client_id erhalten. Für Zero-Configuration-Clients wie Claude Desktop erforderlich. Standardmäßig aus, weil sich sonst jede Person ohne Anmeldung als Client registrieren kann; nur einschalten, wenn Sie solche Clients nutzen.';
$string['setting_oauth_allow_dynamic_registration_help'] = $string['setting_oauth_allow_dynamic_registration_desc'];
$string['setting_oauth_client_retention_days'] = 'Unbenutzte OAuth-Clients löschen nach (Tage)';
$string['setting_oauth_client_retention_days_desc'] = 'Ein dynamisch registrierter Client, für den nie jemand den Zugriff erlaubt hat, wird nach dieser Zahl von Tagen vom geplanten Aufräum-Task gelöscht. Ein Client, der einmal benutzt wurde, wird nie gelöscht. Mit 0 bleiben alle Clients erhalten.';
$string['setting_oauth_client_retention_days_help'] = $string['setting_oauth_client_retention_days_desc'];
$string['setting_oauth_code_ttl'] = 'Lebensdauer des Autorisierungscodes (Sekunden)';
$string['setting_oauth_code_ttl_desc'] = 'Wie lange ein ausgestellter Autorisierungscode gültig bleibt, bevor er gegen ein Token getauscht werden muss. Begrenzt auf 30–600 Sekunden. Standard 300.';
$string['setting_oauth_code_ttl_help'] = $string['setting_oauth_code_ttl_desc'];
$string['setting_oauth_enabled'] = 'OAuth 2.1 aktivieren (Authorization Code + PKCE)';
$string['setting_oauth_enabled_desc'] = 'Wenn aktiviert, veröffentlicht das Plugin einen OAuth-2.1-Autorisierungsserver, sodass konforme MCP-Clients einen Authorization-Code-+-PKCE-Flow abschließen und ein MCP-Token erhalten können, ohne ein manuell erstelltes Token. Bestehende Bearer-Tokens funktionieren unabhängig von dieser Einstellung weiter. Standardmäßig deaktiviert.';
$string['setting_oauth_enabled_help'] = $string['setting_oauth_enabled_desc'];
$string['setting_oauth_token_ttl'] = 'Lebensdauer des OAuth-Access-Tokens (Sekunden)';
$string['setting_oauth_token_ttl_desc'] = 'Ablauf, der auf über den OAuth-Flow ausgestellte Tokens angewendet wird. 0 für Tokens ohne Ablauf (Standard, wie manuell erstellte Tokens).';
$string['setting_oauth_token_ttl_help'] = $string['setting_oauth_token_ttl_desc'];
$string['setting_oauth_warning'] = 'Der OAuth-Flow erlaubt es jeder Person, die sich anmelden kann und die MCP-Capability besitzt, ein Token für einen Client zu erzeugen, der den Flow abschließt. Halten Sie die erlaubten CORS-Origins und die MCP-Service-Liste eng, und aktivieren Sie die dynamische Client-Registrierung nur, wenn Sie verstehen, dass sich Clients selbst registrieren können.';
$string['premium_status_active'] = 'Premium aktiv';
$string['premium_status_active_notice'] = 'Das Premium-Add-on schaltet den vollständigen kuratierten MCP-Tool-Katalog frei. Rohe Moodle-Webservice-Funktionen erfordern weiterhin die separate Einstellung unten.';
$string['premium_status_free'] = 'Free-Version';
$string['premium_status_free_notice'] = 'Die Free-Version stellt nur die MCP-Basis-Tools bereit. Installieren und aktivieren Sie das Add-on „KI-Suite Premium“ (Plugin eLeDia.ai | Premium) mit dem Feature mcp_tools, um den vollständigen Katalog freizuschalten.';
$string['premium_status_free_tools'] = '{$a} Free-Tools';
$string['premium_status_heading'] = 'Edition und Tool-Zugriff';
$string['premium_status_intro'] = '{$a->edition}: {$a->freecount} Free-Tools sind verfügbar. Premium ergänzt {$a->premiumcount} weitere kuratierte Tools.';
$string['premium_status_premium_tool_list'] = 'Premium-Tools';
$string['premium_status_premium_tools'] = '{$a} Premium-Tools';
$string['setting_allow_token_in_query'] = 'Token im Query-String erlauben';
$string['setting_allow_token_in_query_desc'] = 'Wenn aktiviert, akzeptiert der MCP-Endpunkt das Token über den Query-Parameter <code>?wstoken=</code>. Standardmäßig deaktiviert, weil Tokens in URLs in Webserver-Logs, im Browserverlauf und in HTTP-Referer-Headern landen. Clients sollten den Header <code>Authorization: Bearer</code> verwenden.';
$string['setting_allow_token_in_query_help'] = $string['setting_allow_token_in_query_desc'];
$string['setting_allowed_origins'] = 'Erlaubte CORS-Origins';
$string['setting_allowed_origins_desc'] = 'Eine Origin pro Zeile (z. B. <code>https://app.example.com</code>). Mit <code>*</code> wird jede Origin erlaubt (nicht empfohlen). Bleibt das Feld leer, werden nur Anfragen von derselben Origin akzeptiert. Der MCP-Server prüft bei jeder Anfrage den <code>Origin</code>-Header und antwortet mit HTTP 403 für jede Origin, die nicht in dieser Liste steht.';
$string['setting_allowed_origins_help'] = $string['setting_allowed_origins_desc'];
$string['setting_enforce_mcp_service'] = 'Endpunkt auf MCP-Services beschränken';
$string['setting_enforce_mcp_service_desc'] = 'Wenn aktiviert (Standard), akzeptiert der MCP-Endpunkt nur Tokens, die zu einem konfigurierten externen MCP-Service gehören. Damit ist die Liste der MCP-Services die Zugriffsgrenze für den Endpunkt und nicht nur für die Ausstellung von Tokens. Deaktivieren Sie die Einstellung nur, wenn Sie Tokens verwenden müssen, die für andere Webservices ausgestellt wurden.';
$string['setting_enforce_mcp_service_help'] = $string['setting_enforce_mcp_service_desc'];
$string['setting_emergency_disable'] = 'Notabschaltung';
$string['setting_emergency_disable_desc'] = 'Wenn aktiviert, beantwortet der MCP-Endpunkt jede Anfrage mit HTTP 503 Service Unavailable. Nutzen Sie dies als vorübergehenden Notschalter bei einem Sicherheitsvorfall.';
$string['setting_emergency_disable_help'] = $string['setting_emergency_disable_desc'];
$string['setting_expose_raw_functions'] = 'Rohe Moodle-Webservice-Funktionen bereitstellen';
$string['setting_expose_raw_functions_desc'] = 'Wenn aktiviert, wird zusätzlich zu den kuratierten KI-nativen Tools jede externe Funktion des authentifizierten Service als MCP-Tool bereitgestellt. Ist die Einstellung deaktiviert, beschränkt sich der Umfang auf die KI-nativen Tools, was für produktive KI-Agenten empfohlen wird.';
$string['setting_expose_raw_functions_help'] = $string['setting_expose_raw_functions_desc'];
$string['setting_expose_raw_functions_warning'] = 'Sicherheitshinweis: Das Aktivieren der rohen Webservice-Funktionen erweitert den KI-Clients bereitgestellten Tool-Umfang erheblich. Verwenden Sie dies nur für kontrollierte Tests durch die Administration, nicht als Standard für produktive Agenten. Die für rohe Funktionen abgeleiteten Kennzeichnungen „nur lesend“ bzw. „verändernd“ sind lediglich Näherungswerte und dürfen nicht als Sicherheitsgrenze behandelt werden.';
$string['setting_max_request_size'] = 'Maximale Größe des Anfragetexts (Bytes)';
$string['setting_max_request_size_desc'] = 'Anfragen mit einem größeren Anfragetext als diesem Wert werden mit HTTP 413 abgelehnt. Standard: 1 MiB.';
$string['setting_max_request_size_help'] = $string['setting_max_request_size_desc'];
$string['setting_rate_limit_ip_with_token'] = 'Anfragen mit Token zusätzlich je Client-Adresse zählen';
$string['setting_rate_limit_ip_with_token_desc'] = 'Standardmäßig aus: Eine Anfrage mit Token zählt nur je Token; der Zähler je Adresse gilt für Anfragen ohne Token. Eingeschaltet zählt jede Anfrage zusätzlich je Adresse des aufrufenden Clients (die Adresse, die Moodle als Remote-Adresse liest), mit denselben Grenzen je Minute und Stunde. Folge: Ein Server, der den Endpunkt für viele Personen aufruft, etwa die Chat-Engine, hat eine gemeinsame Grenze für alle diese Personen; auch Personen hinter einem Proxy oder Gateway teilen sich eine. Nur einschalten, wenn Clients den Endpunkt direkt aufrufen und eine zweite Grenze gegen Missbrauch gewünscht ist.';
$string['setting_rate_limit_ip_with_token_help'] = $string['setting_rate_limit_ip_with_token_desc'];
$string['setting_rate_limit_per_hour'] = 'Rate Limit pro Stunde (je Token)';
$string['setting_rate_limit_per_hour_desc'] = 'Maximale Anzahl von Anfragen pro Stunde für ein einzelnes Token. Standard: 600.';
$string['setting_rate_limit_per_hour_help'] = $string['setting_rate_limit_per_hour_desc'];
$string['setting_rate_limit_per_minute'] = 'Rate Limit pro Minute (je Token)';
$string['setting_rate_limit_per_minute_desc'] = 'Maximale Anzahl von Anfragen pro Minute für ein einzelnes Token. Standard: 60.';
$string['setting_rate_limit_per_minute_help'] = $string['setting_rate_limit_per_minute_desc'];
$string['setting_response_max_chars'] = 'Maximale Zeichenzahl je Tool-Antwort';
$string['setting_response_max_chars_desc'] = 'Obergrenze für die Länge einer Antwort der seitenweise arbeitenden Listen-Tools (meine Aufgaben, Tests, meine Kurse, Ankündigungen), gezählt in Zeichen des eingerückten JSON-Texts, den KI-Clients an das Sprachmodell weitergeben. Die Tools liefern je Seite so viele Einträge, dass die Antwort unter dieser Grenze bleibt, und geben mit has_more und next_offset die nächste Seite an. Stellen Sie den Wert passend zur Zeichengrenze des Clients ein, zum Beispiel des KI-Agenten, der längere Antworten abschneidet. Zulässig: 2000 bis 100000. Standard: 12000.';
$string['setting_response_max_chars_help'] = $string['setting_response_max_chars_desc'];
$string['setting_token_retention_days'] = 'Aufbewahrung widerrufener Tokens (Tage)';
$string['setting_token_retention_days_desc'] = 'Wie viele Tage der Auditeintrag eines widerrufenen MCP-Tokens aufbewahrt wird, bevor der geplante Aufräum-Task ihn löscht. Von Connectoren ausgestellte Tokens werden regelmäßig neu ausgestellt, sodass sich deren widerrufene Einträge ansammeln können. Setzen Sie den Wert auf 0, um jeden Eintrag eines widerrufenen Tokens dauerhaft zu behalten.';
$string['setting_token_retention_days_help'] = $string['setting_token_retention_days_desc'];
$string['setting_services'] = 'Externe MCP-Services';
$string['setting_services_desc'] = 'Die externen Services, die MCP-Tokens ausstellen dürfen. Nur hier ausgewählte Services können in der Token-Oberfläche für Nutzer/innen gewählt oder über die interne Token-API angesprochen werden. Legen Sie die Services zuerst unter <em>Website-Administration → Server → Webservices → Externe Services</em> an und aktivieren Sie sie anschließend hier.';
$string['setting_services_help'] = $string['setting_services_desc'];
$string['setting_tools_page_size'] = 'Standard-Seitengröße für tools/list';
$string['setting_tools_page_size_desc'] = 'Maximale Anzahl von Tools pro <code>tools/list</code>-Antwort. Größere Mengen werden über das Feld <code>nextCursor</code> paginiert.';
$string['setting_tools_page_size_help'] = $string['setting_tools_page_size_desc'];

// OAuth 2.1 authorization server.
$string['oauth_consent_allow'] = 'Verbinden';
$string['oauth_consent_deny'] = 'Abbrechen';
$string['oauth_consent_intro'] = '<strong>{$a->client}</strong> möchte sich mit Ihrem Konto bei {$a->site} verbinden ({$a->user}).';
$string['oauth_consent_note'] = 'Ihr Passwort bleibt bei der Plattform; die Anwendung erhält nur einen Zugang für Ihr Konto. Sie können die Verbindung jederzeit in Ihren Einstellungen trennen.';
$string['oauth_consent_scopes'] = 'Wenn Sie zustimmen, kann die Anwendung:';
$string['oauth_consent_title'] = 'Zugriff erlauben';
$string['oauth_scope_mcp_prompts_read'] = 'vorbereitete Vorlagen für Anfragen nutzen';
$string['oauth_scope_mcp_resources_read'] = 'Inhalte Ihrer Kurse lesen';
$string['oauth_scope_mcp_tools_call'] = 'in Ihrem Namen handeln – nur mit Ihren Berechtigungen, zum Beispiel Quiz-Antworten speichern oder Lernschritte abhaken';
$string['oauth_scope_mcp_tools_read'] = 'Ihre Kurse, Lernschritte und Ergebnisse sehen';
$string['oauth_default_client_name'] = 'MCP-Client';
$string['oauth_err_access_denied'] = 'Sie haben die Autorisierungsanfrage abgelehnt.';
$string['oauth_err_client_id_required'] = 'Eine client_id ist erforderlich.';
$string['oauth_err_code_challenge'] = 'Eine gültige PKCE-code_challenge ist erforderlich (43–128 base64url-Zeichen).';
$string['oauth_err_code_client_mismatch'] = 'Der Autorisierungscode wurde nicht für diesen Client ausgestellt.';
$string['oauth_err_disabled'] = 'Der OAuth-Autorisierungsserver ist auf dieser Website nicht aktiviert.';
$string['oauth_err_expired_code'] = 'Der Autorisierungscode ist abgelaufen.';
$string['oauth_err_grant_type'] = 'Nicht unterstützter grant_type. Unterstützt werden authorization_code und, wenn eingeschaltet, refresh_token.';
$string['oauth_err_guest'] = 'Sie müssen sich mit einem vollständigen Moodle-Konto anmelden, um einen MCP-Client zu autorisieren. Gastzugang ist nicht zulässig.';
$string['oauth_err_invalid_code'] = 'Der Autorisierungscode ist ungültig.';
$string['oauth_err_invalid_registration_body'] = 'Der Registrierungs-Anfragetext muss ein JSON-Objekt sein.';
$string['oauth_err_invalid_scope'] = 'Keiner der angeforderten Scopes wird unterstützt.';
$string['oauth_err_missing_token_params'] = 'In der Token-Anfrage fehlen ein oder mehrere erforderliche Parameter.';
$string['oauth_err_no_service'] = 'Es ist kein MCP-Service konfiguriert, gegen den Tokens ausgestellt werden könnten.';
$string['oauth_err_pkce_failed'] = 'PKCE-Prüfung fehlgeschlagen.';
$string['oauth_err_pkce_method'] = 'code_challenge_method muss S256 sein.';
$string['oauth_err_public_client_only'] = 'Nur öffentliche Clients (token_endpoint_auth_method "none") werden unterstützt.';
$string['oauth_err_redirect_uri_invalid'] = 'Eine oder mehrere Redirect-URIs sind ungültig. Verwenden Sie eine absolute https-URI, eine http-URI auf einem Loopback-Host oder ein privates URI-Schema.';
$string['oauth_err_redirect_uri_mismatch'] = 'Die redirect_uri stimmt nicht mit einer registrierten Redirect-URI dieses Clients überein.';
$string['oauth_err_redirect_uri_required'] = 'Eine redirect_uri ist erforderlich, da der Client mehr als eine registrierte Redirect-URI hat.';
$string['oauth_err_redirect_uris_required'] = 'Mindestens eine redirect_uri ist erforderlich.';
$string['oauth_err_registration_disabled'] = 'Die dynamische Client-Registrierung ist auf dieser Website deaktiviert.';
$string['oauth_err_response_type'] = 'Nicht unterstützter response_type. Nur "code" wird unterstützt.';
$string['oauth_err_token_issue'] = 'Die Autorisierung konnte für Ihr Konto nicht abgeschlossen werden.';
$string['oauth_err_unknown_client'] = 'Unbekannter OAuth-Client.';
$string['oauth_err_unsupported_grant_registration'] = 'Der Grant-Typ authorization_code ist erforderlich, weitere Grant-Typen werden nicht unterstützt.';
$string['oauth_privacy_codes_heading'] = 'MCP-OAuth-Autorisierungscodes';
$string['oauth_token_label'] = 'OAuth · {$a}';

// Server metadata.
$string['server_instructions'] = 'Moodle-MCP-Server mit kuratierten KI-nativen Tools.

Identität und Kontext: Rufen Sie zuerst moodle_me auf, um die Identität zu bestätigen, danach moodle_verify_user_context für die vollständige Prüfung von Rollen, Gruppen und Fähigkeiten.

Personensuche: moodle_find_user löst ein freies Namensfragment (z. B. "erika") in eine Liste von Moodle-Nutzer/innen mit konkreten IDs auf, die per Mitteilung erreichbar sind. Verwenden Sie moodle_find_user VOR moodle_send_message, wenn Sie die genaue Nutzer-ID des Empfängers nicht bereits kennen.

Kurssuche: moodle_my_courses listet eingeschriebene Kurse; moodle_search_courses durchsucht den öffentlichen Katalog; moodle_list_course_categories listet die Kursbereiche, in denen die Person Kurse anlegen darf (damit wird ein genannter Bereich zur category_id für moodle_create_course); moodle_course_contents listet Abschnitte und Aktivitäten eines Kurses auf; moodle_get_resource liefert den Inhalt einer Textseite, eines Buchkapitels, eines Textfelds, eines Links oder einer Datei anhand der cmid.

Feeds und Fortschritt: moodle_get_announcements für die neuesten Beiträge im Ankündigungsforum; moodle_calendar_upcoming für Termine; moodle_my_assignments für den Abgabestatus; moodle_my_grades für die Kursgesamtbewertung (oder je Element mit include_items + course_id).

Schreibtools: moodle_send_message akzeptiert to_user_id (bevorzugt), to_username (exakte Übereinstimmung) oder to_query (unscharf, nur bei genau einem Treffer). Zweistufiger Ablauf — rufen Sie das Tool zuerst ohne confirm auf, um eine Vorschau zu erhalten, und danach erneut mit confirm=true und der ausdrücklichen Freigabe der Nutzerin bzw. des Nutzers, um tatsächlich zu senden. Hartes Limit: 4000 Zeichen.

Nur lesende Tools können bedenkenlos automatisch aufgerufen werden; Schreibtools erfordern ein ausdrückliches Argument "confirm".';
$string['servername'] = 'Moodle MCP Server';

// Scheduled tasks.
$string['err_prompt_not_found'] = 'Der Prompt „{$a}“ wurde nicht gefunden oder ist für dieses Token nicht verfügbar.';
$string['err_prompt_missing_argument'] = 'Das Prompt-Argument „{$a}“ ist erforderlich.';
$string['err_prompt_unknown_argument'] = 'Das Prompt-Argument „{$a}“ wird nicht unterstützt.';
$string['err_prompt_invalid_argument'] = 'Das Prompt-Argument „{$a}“ hat einen ungültigen Typ.';
$string['err_prompt_arguments_object'] = 'Prompt-Argumente müssen ein Objekt sein.';
$string['err_internal_prompt_error'] = 'Der Prompt konnte wegen eines internen Fehlers nicht gerendert werden.';
$string['prompt_arg_titel'] = 'Optionaler Kurstitel.';
$string['prompt_arg_kurs_id'] = 'Moodle-Kurs-ID.';
$string['prompt_arg_anzahl_sektionen'] = 'Optionale Anzahl der Kursabschnitte.';
$string['prompt_arg_aktivitaet'] = 'Optionaler Aktivitätsname oder -ID, auf den fokussiert werden soll.';
$string['prompt_kurs_aus_dokument_title'] = 'Kurs aus Dokument erstellen';
$string['prompt_kurs_aus_dokument_description'] = 'Aus dem vom Nutzer angehängten Dokument eine Kursgliederung ableiten und sie nach ausdrücklicher Bestätigung anlegen.';
$string['prompt_kurs_aus_dokument_text'] = 'Verwende das vom Nutzer angehängte Dokument als Grundlage für eine Moodle-Kursgliederung. ' .
    'Schlage zuerst Titel, Abschnitte und Aktivitäten vor und bitte um Bestätigung des vollständigen Plans. ' .
    'Verwende danach moodle_create_course, moodle_manage_sections und moodle_create_activity mit ihrem zweistufigen Vorschau-/Bestätigungsablauf; umgehe die Bestätigung niemals.' .
    '{$a}';
$string['prompt_wochenueberblick_title'] = 'Wochenüberblick';
$string['prompt_wochenueberblick_description'] = 'Fasst anstehende Aufgaben, Bewertungen und Kalendertermine der authentifizierten lernenden Person zusammen.';
$string['prompt_wochenueberblick_text'] = 'Erstelle einen knappen Wochenüberblick für die authentifizierte Person. Rufe moodle_due_work, moodle_my_grades und moodle_calendar_upcoming auf, gruppiere nach Dringlichkeit und Kurs und unterscheide fehlende Daten klar von keinen Ergebnissen.';
$string['prompt_kurs_health_check_title'] = 'Kurs-Health-Check';
$string['prompt_kurs_health_check_description'] = 'Prüft einen Kurs auf Beteiligung, unbeantwortete Forenbeiträge und Bewertungsrückstände.';
$string['prompt_kurs_health_check_text'] = 'Prüfe den Moodle-Kurs {$a} mit moodle_course_health, moodle_unanswered_forum_posts und moodle_grading_queue. Fasse konkrete Risiken zusammen und schlage nächste Schritte vor, ohne Daten zu ändern.';
$string['prompt_bewertungs_session_title'] = 'Bewertungssitzung';
$string['prompt_bewertungs_session_description'] = 'Führt Lehrende durch eine fokussierte Bewertungssitzung mit ausdrücklicher Bestätigung vor jeder Bewertungsänderung.';
$string['prompt_bewertungs_session_text'] = 'Starte eine Bewertungssitzung für Kurs {$a->courseid}. Verwende moodle_grading_queue und moodle_read_submission, um Arbeiten auszuwählen und zu prüfen{$a->activity}. Präsentiere Feedback und vorgeschlagene Bewertungen, bitte um ausdrückliche Bestätigung und rufe erst danach moodle_grade_submission mit confirm=true auf.';
$string['prompt_kursmaterial_zusammenfassen_title'] = 'Kursmaterial zusammenfassen';
$string['prompt_kursmaterial_zusammenfassen_description'] = 'Fasst sichtbare Materialien eines Moodle-Kurses zusammen.';
$string['prompt_kursmaterial_zusammenfassen_text'] = 'Verwende moodle_course_contents und moodle_get_resource, um sichtbare Materialien für Kurs {$a} zu sammeln. Erstelle eine strukturierte Zusammenfassung mit Links oder Aktivitätsnamen und erfinde keine Inhalte, die die Tools nicht geliefert haben.';
$string['task_prune_revoked_tokens'] = 'Alte widerrufene MCP-Tokens aufräumen';
$string['usermessage_attempt_not_finished'] = 'Dieser Testversuch ist noch nicht abgegeben und kann deshalb noch nicht eingesehen werden. Geben Sie den Testversuch zuerst ab.';
$string['usermessage_not_checkable'] = 'Frage {$a->slot} kann während des Testversuchs nicht geprüft werden. Die Antwort wird bei der Abgabe des Testversuchs bewertet.';
$string['usermessage_question_finished'] = 'Frage {$a->slot} dieses Testversuchs wurde bereits geprüft. Die Antwort kann nicht mehr geändert werden.';
