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
 * German language strings for the eLeDia.ai Tutor block.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action_detail'] = 'Ausführlicher';
$string['action_detail_aria'] = 'Ausführlicher: um eine ausführlichere Erklärung bitten';
$string['action_example'] = 'Beispiel';
$string['action_example_aria'] = 'Beispiel: um ein Beispiel bitten';
$string['action_quizme'] = 'Frag mich dazu ab';
$string['action_quizme_aria'] = 'Frag mich dazu ab: um Übungsfragen zu dieser Antwort bitten';
$string['action_regenerate'] = 'Neu antworten';
$string['action_regenerate_aria'] = 'Neu antworten: um eine neue Antwort auf die letzte Frage bitten';
$string['action_simpler'] = 'Einfacher';
$string['action_simpler_aria'] = 'Einfacher: um eine einfachere Erklärung bitten';
$string['answerstyle'] = 'Antwortstil';
$string['answerstyle_explain'] = 'Erklären';
$string['answerstyle_explain_desc'] = 'Knappe, fachlich korrekte Erklärungen zu Ihrer Frage.';
$string['answerstyle_hint'] = 'Nur Hinweise';
$string['answerstyle_hint_desc'] = 'Leitfragen oder ein erster Schritt statt der Lösung; die Hinweise werden konkreter, wenn Sie nicht weiterkommen.';
$string['answerstyle_locked'] = 'Von den Trainer/innen festgelegt';
$string['answerstyle_quiz'] = 'Abfragen';
$string['answerstyle_quiz_desc'] = 'Übungsfragen zum Thema: Ihre Antwort wird geprüft, und die Schwierigkeit passt sich an.';
$string['authmethod_bearer'] = 'Bearer-Token';
$string['authmethod_header'] = 'Eigener Header';
$string['authmethod_none'] = 'Keine';
$string['briefing_button'] = 'Tagesbriefing';
$string['briefing_button_sub'] = 'Was heute ansteht';
$string['cachedef_audience'] = 'Grobe Nutzergruppe (Lernende/Trainer/Manager) für Dashboard-Vorschlagsfragen';
$string['cachedef_configerrorseen'] = 'Heute bereits protokollierte Konfigurationsfehler je Person und Kurs';
$string['card_intro_default'] = 'Ich beantworte Ihre Fragen zu diesem Kurs und helfe Ihnen beim Lernen.';
$string['card_open'] = 'Frage stellen';
$string['clearconversation'] = 'Gespräch leeren';
$string['cleared'] = 'Gespräch geleert.';
$string['close'] = 'Schließen';
$string['collapsechat'] = 'Chat verkleinern';
$string['composer_charsleft'] = 'Verbleibende Zeichen: {$a}';
$string['composer_newline'] = 'Umschalt+Enter für eine neue Zeile';
$string['composer_toolong'] = 'Zeichen über der Grenze: {$a}. Kürzen Sie Ihre Nachricht, um sie zu senden.';
$string['config_allowstylechange'] = 'Lernende dürfen den Antwortstil ändern';
$string['config_answerstyle'] = 'Standard-Antwortstil';
$string['config_answerstyle_help'] = 'Wie der Tutor standardmäßig antwortet: vollständige Erklärungen, leitende Hinweise ohne fertige Lösungen oder Übungsfragen. Lernende können den Stil wechseln, sofern Sie die Auswahl unten nicht sperren.';
$string['config_avatar'] = 'Gesprächs-Avatar (dieser Block)';
$string['config_avatar_help'] = 'Der Avatar neben den Nachrichten des Tutors nur in diesem Block. Leer lassen, um den Website-Gesprächs-Avatar zu verwenden.';
$string['config_brandaccent'] = 'Akzentfarbe';
$string['config_brandaccent_help'] = 'Eine Hex-Farbe (z. B. #1e3f59), die die Akzentfarbe nur für diesen Block überschreibt. Leer lassen, um das Website-Branding zu verwenden.';
$string['config_brandbotbubble'] = 'Farbe der Tutor-Sprechblase';
$string['config_brandbotbubble_help'] = 'Eine Hex-Farbe (z. B. #ffffff) für die Nachrichten-Sprechblasen des Tutors nur in diesem Block. Leer lassen, um das Website-Branding zu verwenden.';
$string['config_brandbubble'] = 'Farbe der Nutzer-Sprechblase';
$string['config_brandbubble_help'] = 'Eine Hex-Farbe (z. B. #fce9db) für die Nachrichten-Sprechblasen der lernenden Person nur in diesem Block. Leer lassen, um das Website-Branding zu verwenden.';
$string['config_dailylimit'] = 'Tägliches Nachrichtenlimit';
$string['config_dailylimit_help'] = '-1 = Website-Voreinstellung verwenden, 0 = unbegrenzt, jede andere Zahl = maximale Nachrichten pro Person und Tag in Gesprächen über diesen Block. Der Zähler gilt für die gesamte Website.';
$string['config_displaymode'] = 'Anzeigemodus';
$string['config_displaymode_help'] = 'Wie der Chat dargestellt wird: eingebettet im Block, als angedocktes Panel, das über der Seite schwebt, als zentrierter modaler Dialog oder als Vollbild-Erlebnis.';
$string['config_historyenabled'] = 'Gesprächsverlauf aktivieren';
$string['config_launcherstyle'] = 'Stil der Start-Schaltfläche';
$string['config_launcherstyle_help'] = 'Aussehen der Schaltfläche „Tutor öffnen“ in den Modi angedockt/modal/Vollbild für diesen Block. „Website-Standard verwenden“ folgt der Website-Einstellung.';
$string['config_launcherstyle_site'] = 'Website-Standard verwenden';
$string['config_launchlabel'] = 'Beschriftung der Startschaltfläche';
$string['config_launchlabel_help'] = 'Überschreibt den Text der Startschaltfläche nur für diesen Block. Leer lassen, um die Website-Voreinstellung zu verwenden. Beim Stil „Schwebende Schaltfläche mit Beschriftung“ steht dann der Name des Tutors auf der Schaltfläche. Auch mehrsprachig möglich, mit der Schreibweise des Filters „Mehrsprachiger Inhalt“: `<span lang="de" class="multilang">…</span><span lang="en" class="multilang">…</span>`; die Hilfe bei der Begrüßung erklärt das genauer.';
$string['config_logo'] = 'Tutor-Logo (dieser Block)';
$string['config_logo_help'] = 'Ein Logo für die Startschaltfläche und die Chat-Kopfzeile nur dieses Blocks. Leer lassen, um das Website-Logo zu verwenden.';
$string['config_passcoursecontext'] = 'Kurskontext übergeben';
$string['config_passcoursecontext_help'] = 'Wenn aktiviert und der Block sich auf einer Kursseite befindet, wird die aktuelle Kurs-ID an den Tutor übergeben, damit er kursspezifische Fragen beantworten kann. Der Tutor funktioniert weiterhin für allgemeine Fragen.';
$string['config_persona'] = 'Bezeichnung der Assistenten-Persona';
$string['config_promptstarters'] = 'Vorgeschlagene Fragen';
$string['config_promptstarters_help'] = 'Vorgeschlagene Prompts als antippbare Chips, einer pro Zeile (höchstens 6 werden angezeigt). Zeilenformate: „fa-icon | Label | Prompt" oder „Label | Prompt" — das kurze Label ist die Beschriftung, der Prompt wird gesendet. Eine Zeile ohne „|" verwendet den ganzen Text für beides. Leer lassen, um die Website-Voreinstellung zu verwenden. Auch mehrsprachig möglich, mit der Schreibweise des Filters „Mehrsprachiger Inhalt“: `<span lang="de" class="multilang">…</span><span lang="en" class="multilang">…</span>`; die Hilfe bei der Begrüßung erklärt das genauer. Bei den Einstiegsfragen steht jede Frage in einer eigenen Zeile mit eigenen Sprachblöcken.';
$string['config_promptstarters_manager'] = 'Vorschlagsfragen (Manager/innen)';
$string['config_promptstarters_manager_help'] = 'Dashboard-Pills für kursverwaltende Personen, eine pro Zeile: „fa-icon | Label | Prompt" oder „Label | Prompt". Das kurze Label ist die Beschriftung, der Prompt wird gesendet. Auch mehrsprachig möglich: jede Zeile mit eigenen Sprachblöcken, z. B. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; die Hilfe bei der Begrüßung erklärt das genauer.';
$string['config_promptstarters_student'] = 'Vorschlagsfragen (Lernende)';
$string['config_promptstarters_student_help'] = 'Dashboard-Pills für Lernende, eine pro Zeile: „fa-icon | Label | Prompt" oder „Label | Prompt". Das kurze Label ist die Beschriftung, der Prompt wird gesendet. Leer: Es gelten die eingebauten Pills für Lernende. Auch mehrsprachig möglich: jede Zeile mit eigenen Sprachblöcken, z. B. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; die Hilfe bei der Begrüßung erklärt das genauer.';
$string['config_promptstarters_teacher'] = 'Vorschlagsfragen (Trainer/innen)';
$string['config_promptstarters_teacher_help'] = 'Dashboard-Pills für Trainer/innen, eine pro Zeile: „fa-icon | Label | Prompt" oder „Label | Prompt". Das kurze Label ist die Beschriftung, der Prompt wird gesendet. Auch mehrsprachig möglich: jede Zeile mit eigenen Sprachblöcken, z. B. `<span lang="de" class="multilang">Ideen | Gib mir drei Ideen</span><span lang="en" class="multilang">Ideas | Give me three ideas</span>`; die Hilfe bei der Begrüßung erklärt das genauer.';
$string['config_ragmode'] = 'Antwortquelle';
$string['config_ragmode_help'] = 'Verankert: Der Tutor antwortet aus den eingelesenen Materialien dieses Kurses (mit Quellenangaben). Nur LLM: Der Tutor antwortet aus dem Allgemeinwissen des Sprachmodells, ohne die Wissensbasis des Kurses zu durchsuchen. Hat der Kurs keine eingelesenen Inhalte, verwendet der Tutor automatisch den Nur-LLM-Modus.';
$string['config_ragmode_nokb'] = 'Allgemeinwissen (nur LLM) — dieser Kurs hat keine eingelesene Wissensbasis, daher sind verankerte Antworten nicht verfügbar. Markieren Sie den Kurs für die Ingestion, um sie zu aktivieren.';
$string['config_theme'] = 'Design-Thema';
$string['config_theme_help'] = 'Visuelles Thema nur für diesen Block. „Website-Thema verwenden“ folgt der website-weiten Einstellung.';
$string['config_theme_site'] = 'Website-Thema verwenden';
$string['config_title'] = 'Blocktitel';
$string['config_usesite'] = 'Website-Standard verwenden';
$string['config_welcomemessage'] = 'Begrüßungsnachricht';
$string['configerror'] = 'Konfigurationsproblem des eLeDia.ai Tutors';
$string['configuration'] = 'eLeDia.ai | KI-Tutor: Systemstatus';
$string['configuration_admin_settings_title'] = 'Einstellungen';
$string['consent_accept'] = 'Bestätigen und starten';
$string['consent_checkbox'] = 'Ich habe die Datenschutzhinweise gelesen.';
$string['consent_intro'] = 'Bevor Sie den Tutor zum ersten Mal nutzen, lesen Sie bitte die Datenschutzhinweise und bestätigen Sie, dass Sie sie gelesen haben.';
$string['contextline'] = 'Bezieht sich auf: {$a}';
$string['contextline_activity'] = '{$a->activity} in {$a->course}';
$string['contextline_general'] = 'Allgemeinwissen';
$string['contextline_more'] = '{$a->names} und {$a->count} weitere';
$string['contextline_mycourses'] = 'Ihre Kurse';
$string['conversation'] = 'Gespräch';
$string['copied'] = 'Antwort in die Zwischenablage kopiert.';
$string['copilot_aigenerated'] = 'KI-generiert. Bitte prüfen Sie die Aussagen, bevor Sie danach handeln.';
$string['copilot_aitoolsoff'] = 'In diesem Kurs sind KI-Werkzeuge nicht erlaubt. Die Analyse lässt sich erst erstellen, wenn die Kurseinstellung „KI-Werkzeuge für diesen Kurs erlauben“ eingeschaltet ist.';
$string['copilot_done'] = 'Die Analyse ist fertig.';
$string['copilot_failed'] = 'Die Analyse konnte nicht erstellt werden. Bitte versuchen Sie es erneut.';
$string['copilot_generate'] = 'Analyse erstellen';
$string['copilot_generatedat'] = 'Erstellt am {$a}';
$string['copilot_intro'] = 'Lassen Sie die KI zusammenfassen, womit Lernende Schwierigkeiten haben, und konkrete Maßnahmen vorschlagen. Die Analyse nutzt die anonymisierten Fragen der letzten 30 Tage.';
$string['copilot_nodata'] = 'Es liegen noch nicht genügend protokollierte Fragen für eine Analyse vor.';
$string['copilot_noprovider'] = 'Die KI-Analyse ist nicht verfügbar, weil auf dieser Website kein KI-Anbieter für die Textgenerierung eingerichtet und aktiviert ist. Bitte wenden Sie sich an die Administration.';
$string['copilot_noprovider_admin'] = 'Die KI-Analyse ist nicht verfügbar, weil auf dieser Website kein KI-Anbieter für die Textgenerierung eingerichtet und aktiviert ist. Richten Sie unter Website-Administration > KI > KI-Anbieter einen ein und aktivieren Sie dort die Aktion „Text generieren“: {$a}';
$string['copilot_policydeclined'] = 'Die Analyse wird erst erstellt, wenn Sie die KI-Nutzungsrichtlinie akzeptiert haben.';
$string['copilot_policyrequired'] = 'Bitte akzeptieren Sie zuerst die KI-Nutzungsrichtlinie dieser Website. Danach wird die Analyse erstellt.';
$string['copilot_prompt'] = 'Du bist ein didaktischer Analyse-Assistent für Lehrende. Unten stehen die Themen und eine Stichprobe der anonymisierten Fragen, die Lernende dem KI-Tutor in diesem Kurs in den letzten {$a->days} Tagen gestellt haben, dazu die Inhalte des Kurses.

Schreibe auf Deutsch und sprich die Lehrkraft mit „Sie“ an. Halte genau diese Markdown-Form ein:

<Ein Satz mit der wichtigsten Erkenntnis, ohne Überschrift.>

### Was Lernende beschäftigt

- **<Thema>:** <Muster oder Missverständnis, ein Gedanke>

### Betroffene Kursinhalte

- **<Name des Kursinhalts>:** <was dort fehlt oder unklar ist>

### Empfohlene Maßnahmen

- **<Maßnahme in wenigen Wörtern>:** <was die Lehrkraft konkret tut>

Regeln:
- Unter jeder Überschrift 2 bis 4 Punkte, unter „Empfohlene Maßnahmen“ genau 3. Ein Gedanke je Punkt, höchstens 25 Wörter.
- Jeder Punkt beginnt mit dem Thema, dem Kursinhalt oder der Maßnahme in Fettschrift.
- Eine Leerzeile vor jeder Überschrift und vor jeder Liste. Keine nummerierten Listen, keine weiteren Überschriften, keine Tabellen, kein Absatz mit mehr als zwei Sätzen.
- Nenne Kursinhalte mit ihrem Namen aus den Kursinhalten unten. Fehlt ein Thema im Kurs, sag das ausdrücklich, statt einen Inhalt zu erfinden.
- Gib nur die Analyse aus, ohne Codeblock, ohne Einleitung und ohne Schlusswort.
- Nenne oder errate niemals einzelne Lernende; die Daten sind anonym.';
$string['copilot_prompt_topic'] = '{$a->label}: {$a->total} Fragen ({$a->ungroundedpct} % nicht aus dem Kursmaterial beantwortet)';
$string['copilot_providerfailed'] = 'Der KI-Anbieter konnte die Analyse nicht erstellen. Bitte versuchen Sie es später erneut.{$a}';
$string['copilot_providermessage'] = 'Meldung des Anbieters: {$a}';
$string['copilot_regenerate'] = 'Neu erstellen';
$string['copilot_title'] = 'KI-Analyse';
$string['copilot_toofew'] = 'Die Analyse wird erst erstellt, wenn in den letzten 30 Tagen mindestens {$a} verschiedene Personen Fragen gestellt haben, damit sich nicht auf Einzelne schließen lässt.';
$string['copilot_working'] = 'Die Analyse wird erstellt. Das dauert meist 10 bis 30 Sekunden …';
$string['copy'] = 'Antwort kopieren';
$string['course_not_indexed_admin'] = 'Kurs ist für KI-Quellen freigegeben, aber noch nicht indexiert. Starten Sie die Indexierung über die KI-Quellen-Reindex-Seite oder den Einrichtungswizard.';
$string['coursejob_ai_account'] = 'Die eigene Darstellung der KI zu den Änderungen (sie muss nicht zur Liste darunter passen)';
$string['coursejob_announce'] = '{$a->title}: {$a->state}';
$string['coursejob_changes'] = 'Was sich tatsächlich geändert hat';
$string['coursejob_checkfailed'] = 'Der Stand konnte nicht abgerufen werden.';
$string['coursejob_comment_counter'] = 'Noch {$a} Zeichen';
$string['coursejob_comment_hint'] = 'Beschreiben Sie in eigenen Worten, was sich ändern soll. Vor Ihrer Bestätigung wird nichts angelegt.';
$string['coursejob_comment_label'] = 'Kommentar zur Gliederung';
$string['coursejob_confirm'] = 'Ja, Kurs erzeugen';
$string['coursejob_confirming'] = 'Der Kurs wird gestartet …';
$string['coursejob_decisionfailed'] = 'Die Entscheidung konnte nicht gesendet werden. Bitte versuchen Sie es erneut.';
$string['coursejob_details'] = 'Gliederung und Lernziele anzeigen';
$string['coursejob_discard'] = 'Verwerfen';
$string['coursejob_discarding'] = 'Die Gliederung wird verworfen …';
$string['coursejob_dismiss'] = 'Hinweis schließen';
$string['coursejob_ended'] = 'Der Stand wird nicht mehr automatisch aktualisiert.';
$string['coursejob_eyebrow'] = 'KI-Kursautor';
$string['coursejob_hint'] = 'Vor Ihrer Bestätigung wird nichts angelegt.';
$string['coursejob_level'] = 'Stufe: {$a}';
$string['coursejob_objectives'] = 'Lernziele';
$string['coursejob_opencourse'] = 'Kurs öffnen';
$string['coursejob_outline'] = 'Gliederung (Abschnitte: {$a})';
$string['coursejob_progress'] = 'Fortschritt: {$a} %';
$string['coursejob_reason'] = 'Grund: {$a}';
$string['coursejob_recheck'] = 'Erneut prüfen';
$string['coursejob_restoring'] = 'Die frühere Fassung wird übernommen …';
$string['coursejob_revise'] = 'Überarbeiten lassen';
$string['coursejob_revise_empty'] = 'Bitte schreiben Sie zuerst einen Kommentar.';
$string['coursejob_revising'] = 'Ihr Kommentar wird gesendet …';
$string['coursejob_revising_hint'] = 'Die KI überarbeitet die Gliederung nach Ihrem Kommentar. Diese Karte aktualisiert sich selbst.';
$string['coursejob_revision_failed'] = 'Die letzte Überarbeitung hat nicht funktioniert: {$a} Die Gliederung ist unverändert. Formulieren Sie den Kommentar bitte anders oder versuchen Sie es erneut.';
$string['coursejob_revisions_limit'] = 'Die Gliederung wurde {$a}-mal überarbeitet, das ist die Grenze. Sie können sie bestätigen, verwerfen oder eine frühere Fassung wählen.';
$string['coursejob_revisions_used'] = 'Überarbeitet: {$a->number} von {$a->limit}.';
$string['coursejob_settled'] = 'Diese Gliederung wird auf der Karte des KI-Kursautors am Ende des Gesprächs bearbeitet.';
$string['coursejob_stalled'] = 'Seit 30 Minuten hat sich nichts verändert. Der Auftrag ist möglicherweise stehen geblieben.';
$string['coursejob_state_discarded'] = 'Die Gliederung wurde verworfen. Es wurde kein Kurs angelegt.';
$string['coursejob_state_done'] = 'Der Kurs ist fertig';
$string['coursejob_state_failed'] = 'Der Kurs konnte nicht erzeugt werden';
$string['coursejob_state_gone'] = 'Dieser Auftrag ist nicht mehr offen.';
$string['coursejob_state_outlining'] = 'Die Gliederung wird erstellt …';
$string['coursejob_state_review'] = 'Die Gliederung wartet auf Ihre Bestätigung';
$string['coursejob_state_revising'] = 'Die Gliederung wird überarbeitet …';
$string['coursejob_state_writing'] = 'Der Kurs wird geschrieben …';
$string['coursejob_target'] = 'Ziel: {$a}';
$string['coursejob_untitled'] = 'Neuer Kurs';
$string['coursejob_version_comment'] = 'Kommentar: {$a}';
$string['coursejob_version_current'] = 'aktuell';
$string['coursejob_version_first'] = 'Erste Gliederung';
$string['coursejob_version_n'] = 'Fassung {$a}';
$string['coursejob_version_restore'] = 'Diese Fassung wählen: {$a}';
$string['coursejob_version_sections'] = '{$a} Abschnitte';
$string['coursejob_versions'] = 'Frühere Fassungen';
$string['default_briefingprompt'] = 'Gib mir ein kurzes Tagesbriefing: Welche Abgaben und Termine stehen für mich an? Gibt es neue Forenbeiträge oder Ankündigungen? Was sollte ich heute zuerst erledigen?';
$string['default_dashboardgreeting'] = 'Heute schon gemoodlet, {firstname}?';
$string['default_persona'] = 'eLeDia.ai Tutor';
$string['default_promptstarters_manager'] = 'action | fa-plus | Kurs anlegen::Einen neuen Kurs erstellen | Lege einen neuen Kurs in Moodle an. Frag mich zuerst nach vollständigem Namen, Kurznamen und Kategorie und lege den Kurs anschließend direkt an.
action | fa-users | Nutzer finden::Suchen und verwalten | Finde eine Nutzerin oder einen Nutzer. Frag mich nach dem Namen und zeige mir dann Profil und Einschreibungen.
action | fa-bar-chart | Plattform-Report::Nutzung und Aktivität | Erstelle mir einen kurzen Plattform-Überblick: Welche Kurse sind aktiv, welche verwaist?';
$string['default_promptstarters_manager_free'] = 'action | fa-search | Kurs finden::Im Katalog suchen | Finde einen Kurs für mich. Frag mich zuerst nach Stichworten und liste dann die passenden Kurse mit ihren Kategorien auf.
action | fa-folder-open | Kursbereiche::Wo Kurse liegen | Zeig mir die Kursbereiche dieser Website, in denen ich Kurse anlegen kann.
action | fa-user-plus | Nutzerkonto anlegen::Eine neue Person | Lege ein neues Nutzerkonto an. Frag mich zuerst nach Vorname, Nachname und E-Mail-Adresse.';
$string['default_promptstarters_student'] = 'action | fa-calendar-check-o | Was steht an?::Abgaben und Termine | Welche Abgaben, Tests und Termine stehen für mich diese Woche an? Sortiere nach Dringlichkeit.
action | fa-line-chart | Mein Fortschritt::Bisher Erreichtes | Zeig mir meinen aktuellen Lernfortschritt in meinen Kursen. Wo hänge ich hinterher?
action | fa-graduation-cap | Lernen starten::Da weitermachen, wo Sie aufgehört haben | Schlage mir vor, was ich heute am sinnvollsten lernen oder wiederholen sollte. Prüfe dazu meine Kurse und Termine.';
$string['default_promptstarters_teacher'] = 'action | fa-magic | Kurs entwerfen::Mit dem Kursautor | Entwirf mit mir einen neuen Moodle-Kurs. Frag mich Schritt für Schritt nach Titel und Zielgruppe, dann nach den Lernzielen, dann woran man sieht, dass sie erreicht sind, dann nach dem Aufbau der Abschnitte, und erst danach erzeuge die Gliederung. Erfinde nichts davon selbst.
action | fa-tasks | Anstehende Abgaben::Warten auf Korrektur | Welche Abgaben warten auf meine Korrektur? Liste sie pro Kurs mit der Anzahl wartender Einreichungen.
action | fa-comments-o | Offene Forenfragen::Unbeantwortete Beiträge | Zeig mir unbeantwortete Forenbeiträge in meinen Kursen, sortiert nach Alter.
action | fa-bar-chart | Kursaktivität::Wer ist gerade aktiv | Wie aktiv waren meine Kurse diese Woche? Gibt es Kurse mit auffällig wenig Aktivität?';
$string['default_promptstarters_teacher_free'] = 'action | fa-book | Meine Kurse::Aufbau und Inhalt | Gib mir einen Überblick über meine Kurse: Abschnitte und Aktivitäten, und was unvollständig wirkt.
action | fa-question-circle | Was Lernende fragen::Fragen an den Tutor | Was haben Lernende den KI-Tutor in meinen Kursen zuletzt gefragt? Welche Themen kommen am häufigsten vor?
action | fa-calendar | Anstehende Termine::Fristen in meinen Kursen | Welche Abgaben und Termine stehen in meinen Kursen in den nächsten zwei Wochen an?
action | fa-search | Material finden::In meinen Kursen suchen | Hilf mir, Material in meinen Kursen zu finden. Frag mich zuerst, wonach ich suche.';
$string['default_welcome'] = 'Hallo! Ich bin Ihr eLeDia.ai Tutor. Fragen Sie mich zu Ihren Kursen, Aufgaben oder allem, was Sie gerade lernen.';
$string['deleteall_confirm'] = 'Damit werden alle Ihre gespeicherten Tutor-Gespräche entfernt. Dies kann nicht rückgängig gemacht werden. Möchten Sie fortfahren?';
$string['deleteall_confirm_title'] = 'Alle Tutor-Daten löschen?';
$string['deleteall_confirmbutton'] = 'Ja, alles löschen';
$string['deleteall_done'] = 'Lokale Tutor-Daten gelöscht: {$a} gespeicherte Einträge. Der Nachweis über KI-Antworten und die Verbrauchsabrechnung bleiben bis zum Ende der Aufbewahrungsfrist erhalten.';
$string['deleteall_external_done'] = 'Der externe Tutor-Dienst hat die Löschanfrage ebenfalls abgeschlossen.';
$string['deleteall_external_failed'] = 'Der externe Tutor-Dienst konnte {$a} Löschanfrage(n) nicht abschließen. Die lokalen Moodle-Daten wurden dennoch gelöscht.';
$string['deleteall_external_unsupported'] = 'Der externe Tutor-Dienst unterstützt keine Fernlöschung; dort gespeicherte Transkripte unterliegen weiterhin seiner Aufbewahrungsrichtlinie.';
$string['deletealldata'] = 'Alle meine Tutor-Daten löschen';
$string['deletecurrent'] = 'Dieses Gespräch löschen';
$string['deletecurrent_confirm'] = 'Dieses Gespräch wird mit allen Nachrichten entfernt. Das kann nicht rückgängig gemacht werden. Ihre übrigen Gespräche bleiben erhalten.';
$string['deletecurrent_confirm_title'] = 'Dieses Gespräch löschen?';
$string['deletecurrent_confirmbutton'] = 'Ja, löschen';
$string['deletecurrent_done'] = 'Gespräch gelöscht.';
$string['disabled'] = 'Deaktiviert';
$string['displaymode_docked'] = 'Angedocktes schwebendes Panel';
$string['displaymode_embedded'] = 'Im Block eingebettet';
$string['displaymode_fullscreen'] = 'Vollbild';
$string['displaymode_modal'] = 'Modaler Dialog';
$string['elediaai_tutor:addinstance'] = 'Neuen eLeDia.ai | KI-Tutor-Block hinzufügen';
$string['elediaai_tutor:deleteownhistory'] = 'Eigene eLeDia.ai Tutor-Gespräche löschen';
$string['elediaai_tutor:manage'] = 'eLeDia.ai Tutor-Konfiguration verwalten';
$string['elediaai_tutor:myaddinstance'] = 'Neuen eLeDia.ai | KI-Tutor-Block zum Dashboard hinzufügen';
$string['elediaai_tutor:use'] = 'eLeDia.ai Tutor-Chat verwenden';
$string['elediaai_tutor:viewhistory'] = 'eLeDia.ai Tutor-Gesprächsverlauf ansehen';
$string['elediaai_tutor:viewmetrics'] = 'Kennzahlen des Tutors ansehen';
$string['elediaai_tutor:viewreports'] = 'eLeDia.ai Tutor-Kursberichte ansehen';
$string['eledialink'] = 'eledia.ai besuchen (öffnet in neuem Tab)';
$string['error_config_detail'] = 'Der Tutor ist hier nicht korrekt konfiguriert: {$a}. Prüfen Sie die RAG-Server-URL und den MCP-Dienst in den Block-Einstellungen.';
$string['error_config_learner'] = 'Der Tutor ist für diese Seite nicht korrekt eingerichtet. Bitte informieren Sie Ihre Administration.';
$string['error_connector_missing'] = 'Das erforderliche MCP-Connector-Plugin (webservice_elediamcp) ist nicht installiert oder deaktiviert.';
$string['error_consentrequired'] = 'Bitte bestätigen Sie zuerst die Datenschutzhinweise, bevor Sie den Tutor nutzen.';
$string['error_course_chat_disabled'] = 'Der Kurs-Chat ist auf dieser Website deaktiviert.';
$string['error_export_failed'] = 'Das Export-Paket konnte nicht erstellt werden.';
$string['error_generic_detail'] = 'Der Tutor konnte nicht antworten: {$a}.';
$string['error_generic_learner'] = 'Der Tutor konnte gerade nicht antworten. Bitte versuchen Sie es erneut.';
$string['error_global_chat_disabled'] = 'Der globale Chat ist auf dieser Website deaktiviert.';
$string['error_import_invalid'] = 'Diese Datei ist kein gültiges Tutor-Paket.';
$string['error_invalid_context'] = 'Ungültiger Kontext.';
$string['error_mcp_detail'] = 'Der Tutor konnte nicht auf Moodle-Daten zugreifen: {$a}. Prüfen Sie den MCP-External-Service und die Token-Einstellungen.';
$string['error_mcp_learner'] = 'Der Tutor konnte gerade nicht auf Ihre Moodle-Daten zugreifen. Bitte versuchen Sie es erneut.';
$string['error_message_empty'] = 'Ihre Nachricht ist leer.';
$string['error_message_too_long'] = 'Ihre Nachricht überschreitet die maximale Länge von {$a} Zeichen.';
$string['error_quota_exceeded'] = 'Sie haben Ihr Tageslimit von {$a} Tutor-Nachrichten erreicht. Bitte versuchen Sie es morgen erneut.';
$string['error_rag_detail'] = 'Der Tutor-/RAG-Server hat nicht geantwortet: {$a}. Prüfen Sie die Erreichbarkeit des Servers und die RAG-Einstellungen (Server-URL, privates Netzwerk/unsicherer Transport, Timeout).';
$string['error_rag_learner'] = 'Der Wissens-Dienst des Tutors antwortet gerade nicht. Bitte versuchen Sie es gleich noch einmal.';
$string['error_rag_unavailable'] = 'Der Tutor-Dienst ist vorübergehend nicht verfügbar. Bitte versuchen Sie es erneut.';
$string['error_rag_url_insecure'] = 'Die URL des RAG-/Tutor-Servers muss HTTPS verwenden.';
$string['error_rag_url_invalid'] = 'Die konfigurierte URL des RAG-/Tutor-Servers ist keine gültige URL.';
$string['error_rag_url_missing'] = 'Die URL des RAG-/Tutor-Servers wurde nicht konfiguriert.';
$string['error_rate_limited'] = 'Sie senden Nachrichten zu schnell. Bitte warten Sie {$a} Sekunden.';
$string['error_service_not_configured'] = 'In den Einstellungen des eLeDia.ai Tutors wurde kein MCP-externer Dienst ausgewählt.';
$string['error_starter_icon'] = 'Geben Sie einen Symbolnamen wie fa-lightbulb-o ein oder lassen Sie das Feld leer.';
$string['error_starter_nolabel'] = 'Geben Sie eine Beschriftung für diese Frage ein.';
$string['error_starter_pipe'] = 'Eine Beschriftung darf kein „|“ enthalten.';
$string['evaluation_feedback'] = 'Rückmeldungen';
$string['evaluation_feedback_count'] = 'Anzahl';
$string['evaluation_feedback_day'] = 'Tag';
$string['evaluation_feedback_helpful'] = 'Als hilfreich bewertet';
$string['evaluation_feedback_none'] = 'In diesem Zeitraum hat noch niemand eine Antwort bewertet.';
$string['evaluation_feedback_perday'] = 'Rückmeldungen je Tag';
$string['evaluation_feedback_questions'] = 'Fragen, deren Antwort als nicht hilfreich bewertet wurde';
$string['evaluation_feedback_reason'] = 'Grund';
$string['evaluation_feedback_reason_none'] = 'Ohne Angabe';
$string['evaluation_feedback_reasons'] = 'Gründe für „Nicht hilfreich“';
$string['evaluation_feedback_unhelpful_none'] = 'In diesem Zeitraum wurde keine Antwort als nicht hilfreich bewertet.';
$string['evaluation_gap'] = 'Zu Thema „{$a}“ fehlen Quellen.';
$string['evaluation_gap_action'] = 'Quellen zu „{$a}“ ergänzen';
$string['evaluation_gap_rule'] = 'Als Lücke gilt ein Thema ab 5 Fragen in 30 Tagen, von denen weniger als die Hälfte aus dem Kursmaterial beantwortet wurde.';
$string['evaluation_gaps_none'] = 'Zu keinem Thema fehlen Quellen.';
$string['evaluation_intro'] = 'Was der Tutor in diesem Kurs bewirkt und wo Material fehlt, gezählt ohne Namen.';
$string['evaluation_metrics'] = 'Kennzahlen';
$string['evaluation_nodata'] = 'In diesem Zeitraum hat noch niemand den Tutor in diesem Kurs genutzt.';
$string['evaluation_nudges'] = 'Hinweise (Pilot)';
$string['evaluation_nudges_clicked'] = 'Link gefolgt';
$string['evaluation_nudges_none'] = 'In diesem Zeitraum wurden keine Hinweise verschickt.';
$string['evaluation_nudges_occasion'] = 'Anlass';
$string['evaluation_nudges_sent'] = 'Hinweise verschickt';
$string['evaluation_open_insights'] = 'Fragen im Wortlaut in den Kurs-Einblicken';
$string['evaluation_smallnumber_feedback'] = 'Weniger als {$a} verschiedene Personen haben in diesem Zeitraum Rückmeldungen gegeben. Zu ihrem Schutz werden keine Werte angezeigt.';
$string['evaluation_smallnumber_nudges'] = 'Weniger als {$a} verschiedene Personen haben in diesem Zeitraum Hinweise erhalten. Zu ihrem Schutz werden keine Werte angezeigt.';
$string['evaluation_smallnumber_topics'] = 'Weniger als {$a} verschiedene Personen haben in den letzten 30 Tagen Fragen gestellt. Zu ihrem Schutz werden keine Werte angezeigt.';
$string['evaluation_title'] = 'KI-Auswertung';
$string['evaluation_topic'] = 'Thema';
$string['evaluation_topic_grounded'] = 'Aus dem Kursmaterial beantwortet';
$string['evaluation_topic_questions'] = 'Fragen';
$string['evaluation_topics'] = 'Themen';
$string['evaluation_topics_nodata'] = 'In den letzten 30 Tagen hat in diesem Kurs noch niemand eine Frage gestellt.';
$string['evaluation_topics_none'] = 'In den letzten 30 Tagen wurde noch kein Thema oft genug gefragt.';
$string['evaluation_topics_scope'] = 'Letzte 30 Tage';
$string['event_configuration_error'] = 'Tutor-Konfigurationsfehler erkannt';
$string['event_consent_given'] = 'Datenschutzhinweise des Tutors bestätigt';
$string['event_conversation_cleared'] = 'Tutor-Gespräch gelöscht';
$string['event_conversation_created'] = 'Tutor-Gespräch erstellt';
$string['event_data_deletion_requested'] = 'Löschung der Tutor-Daten angefordert';
$string['event_ltm_preference_changed'] = 'Einstellung zum Langzeitgedächtnis des Tutors geändert';
$string['event_message_sent'] = 'Tutor-Nachricht gesendet';
$string['event_nudge_sent'] = 'Proaktiver Tutor-Hinweis verschickt';
$string['event_rag_request_failed'] = 'Tutor-Anfrage fehlgeschlagen';
$string['event_response_received'] = 'Tutor-Antwort empfangen';
$string['event_token_provisioned'] = 'Tutor-MCP-Token bereitgestellt';
$string['expandchat'] = 'Chat vergrößern';
$string['expertmode'] = 'Expertenmodus';
$string['expertmode_block'] = 'Blockeinstellungen';
$string['expertmode_warning'] = 'Diese Werte können Darstellung und Verhalten des Tutors stark verändern. Leere Felder folgen den Website-Einstellungen. Ändern Sie sie nur, wenn Sie wissen, was sie bewirken.';
$string['explain_action'] = 'Erklär mir das';
$string['explain_cut'] = 'Der markierte Text war zu lang und wurde gekürzt.';
$string['explain_prompt'] = 'Erklär mir das: „{$a}“';
$string['export_aborted'] = 'Abgebrochen, bevor die Antwort vollständig war.';
$string['export_ainotice'] = 'Die Antworten in diesem Gespräch wurden von einer KI erzeugt ({$a}). Prüfen Sie wichtige Angaben an Ihrem Kursmaterial.';
$string['export_answer'] = 'Antwort';
$string['export_filename'] = 'Tutor-Gespräch {$a->title} {$a->date}';
$string['export_heading'] = 'Tutor-Gespräch: {$a}';
$string['export_heading_plain'] = 'Tutor-Gespräch';
$string['export_menu'] = 'Gespräch exportieren';
$string['export_meta'] = 'Exportiert am {$a->exported}; Gespräch begonnen am {$a->started}.';
$string['export_notyours'] = 'Dieses Gespräch lässt sich nicht exportieren.';
$string['export_question'] = 'Frage';
$string['export_source_untitled'] = 'Quelle ohne Titel';
$string['export_sources'] = 'Quellen';
$string['expose_desc'] = 'Wenn aktiviert, kann eine Blockinstanz diese Einstellung überschreiben; andernfalls folgt sie stets dem Website-Wert oben.';
$string['expose_label'] = 'Überschreibung pro Instanz erlauben: {$a}';
$string['failed'] = 'Entschuldigung, der Tutor konnte nicht antworten. Bitte versuchen Sie es erneut.';
$string['feedback_cleared'] = 'Ihre Rückmeldung wurde zurückgenommen.';
$string['feedback_helpful'] = 'Hilfreich';
$string['feedback_label'] = 'War diese Antwort hilfreich?';
$string['feedback_notyours'] = 'Rückmeldungen sind nur zu Antworten in Ihren eigenen Tutor-Gesprächen möglich.';
$string['feedback_reason_legend'] = 'Was hat nicht gepasst? (optional)';
$string['feedback_reason_offtopic'] = 'Passt nicht zur Frage';
$string['feedback_reason_other'] = 'Sonstiges';
$string['feedback_reason_source'] = 'Quelle fehlt oder falsch';
$string['feedback_reason_unclear'] = 'Unverständlich';
$string['feedback_reason_wrong'] = 'Falsch';
$string['feedback_saved'] = 'Danke für Ihre Rückmeldung.';
$string['feedback_saved_reason'] = 'Danke für Ihre Rückmeldung: {$a}.';
$string['feedback_unhelpful'] = 'Nicht hilfreich';
$string['flow_hint_next'] = 'Nächster Hinweis';
$string['flow_hint_next_message'] = 'Bitte geben Sie mir den nächsten Hinweis, noch ohne die Lösung.';
$string['flow_hint_progress'] = 'Hinweis {$a->current} von {$a->total}';
$string['flow_hint_solution'] = 'Lösung zeigen';
$string['flow_hint_solution_message'] = 'Bitte zeigen Sie mir jetzt die Lösung.';
$string['flow_label'] = 'Lernablauf';
$string['flow_notnow'] = 'Nicht jetzt';
$string['flow_quiz_again'] = 'Weiter üben';
$string['flow_quiz_answer'] = '(Bitte geben Sie mir eine Rückmeldung zu meiner Antwort und stellen Sie dann Frage {$a->next} von {$a->total}.)';
$string['flow_quiz_done'] = '{$a->answered} von {$a->total} Fragen beantwortet';
$string['flow_quiz_end'] = 'Beenden';
$string['flow_quiz_last'] = '(Das war die letzte Frage. Bitte geben Sie mir eine Rückmeldung zu meiner Antwort und fassen Sie dann zusammen, bei welchen Themen ich sicher und bei welchen ich unsicher wirkte.)';
$string['flow_quiz_progress'] = 'Frage {$a->current} von {$a->total}';
$string['flow_quiz_size'] = 'Wie viele Fragen?';
$string['flow_quiz_size_option'] = '{$a} Fragen';
$string['flow_quiz_start'] = 'Bitte stellen Sie mir {$a} Fragen, eine nach der anderen. Frage 1 von {$a}.';
$string['flow_quiz_start_topic'] = 'Bitte stellen Sie mir {$a} Fragen dazu, eine nach der anderen. Frage 1 von {$a}.';
$string['flow_quiz_startbutton'] = 'Abfrage starten';
$string['flow_quiz_stop'] = 'Bitte beenden Sie die Abfrage hier ohne weitere Frage und fassen Sie zusammen, bei welchen Themen ich sicher und bei welchen ich unsicher wirkte.';
$string['followup_actions'] = 'Mit dieser Antwort weiter';
$string['followup_detail'] = 'Bitte erklären Sie das ausführlicher.';
$string['followup_example'] = 'Bitte geben Sie mir ein Beispiel dazu.';
$string['followup_quizme'] = 'Bitte fragen Sie mich dazu ab.';
$string['followup_regenerate'] = 'Bitte beantworten Sie meine letzte Frage noch einmal.';
$string['followup_simpler'] = 'Bitte erklären Sie das einfacher.';
$string['followups_explain_1'] = 'Können Sie mir ein Beispiel aus dem Alltag nennen?';
$string['followups_explain_2'] = 'Was ist daran der wichtigste Punkt?';
$string['followups_explain_3'] = 'Wie hängt das mit dem Kursthema zusammen?';
$string['followups_hint_1'] = 'Können Sie mir noch einen Hinweis geben?';
$string['followups_hint_2'] = 'Was ist der nächste Schritt?';
$string['followups_hint_3'] = 'Woran erkenne ich, ob ich richtig liege?';
$string['followups_label'] = 'Vorgeschlagene Folgefragen';
$string['followups_more'] = 'Mehr Vorschläge';
$string['followups_quiz_1'] = 'Stellen Sie mir noch eine Frage dazu.';
$string['followups_quiz_2'] = 'Bitte machen Sie die nächste Frage etwas schwerer.';
$string['followups_quiz_3'] = 'Bitte machen Sie die nächste Frage etwas leichter.';
$string['footermode_custom'] = 'Eigenen Text anzeigen';
$string['footermode_default'] = '„Bereitgestellt von eLeDia.ai“ anzeigen';
$string['footermode_none'] = 'Fußzeile ausblenden (White-Label)';
$string['groundedbadge'] = 'Quellenbasiert';
$string['groundedbadge_title'] = 'Diese Antwort zitiert Quellen aus der Wissensbasis.';
$string['health_configure'] = 'Einstellungen';
$string['health_lastfailure'] = 'Letzte Störung';
$string['health_lastfailure_detail'] = '{$a->when}, in Phase {$a->phase}: {$a->detail}';
$string['health_privacytext'] = 'Datenschutzhinweis';
$string['health_privacytext_missing'] = 'Es ist kein Hinweis hinterlegt. Der Chat läuft trotzdem, aber die Website sagt Lernenden nicht, wohin ihr Text geht.';
$string['health_surfaces'] = 'Wo der Tutor antwortet';
$string['health_surfaces_off'] = 'Kurs-Chat und globaler Chat sind beide aus, der Tutor antwortet also nirgends.';
$string['health_surfaces_on'] = 'Mindestens eines von Kurs-Chat und globalem Chat ist an.';
$string['history'] = 'Gesprächsverlauf';
$string['history_found'] = 'Gefundene Gespräche: {$a}';
$string['history_group_older'] = 'Älter';
$string['history_group_today'] = 'Heute';
$string['history_group_week'] = 'Letzte 7 Tage';
$string['history_group_yesterday'] = 'Gestern';
$string['history_nomatch'] = 'Kein Gespräch passt zu Ihrer Suche.';
$string['history_renamed'] = 'Titel gespeichert.';
$string['history_renamehint'] = 'Enter speichert, Esc bricht ab. Ein leerer Titel stellt die erste Frage wieder her.';
$string['history_resetsearch'] = 'Suche zurücksetzen';
$string['history_search'] = 'Gespräche durchsuchen';
$string['history_titlelabel'] = 'Titel des Gesprächs';
$string['inputplaceholder'] = 'Stellen Sie eine Frage…';
$string['instance_preview_frame'] = 'Vorschau dieses Tutors, wie Lernende ihn im Kurs sehen; senden ist nicht möglich';
$string['instance_preview_heading'] = 'Live-Vorschau';
$string['instance_preview_toggle'] = 'Vorschau ein- oder ausklappen';
$string['instance_shell_edit_link'] = 'In Plugin Shell bearbeiten';
$string['instance_shell_intro'] = 'Richten Sie den Tutor dieses Blocks ein: Name und Bild, Begrüßung, vorgeschlagene Fragen, Antwortquelle und Antwortstil. Leere Felder folgen den Website-Einstellungen. Alles Weitere, was die Administration Ihnen freigibt, finden Sie unten im Expertenmodus.';
$string['instance_shell_siteadmin_link'] = 'Globale Tutor-Einstellungen';
$string['instance_shell_tagline'] = '{$a->section} ({$a->course})';
$string['instance_shell_title'] = 'Blockinstanz bearbeiten';
$string['instancetutor_applyheading'] = 'Vorgefertigten Tutor anwenden';
$string['instancetutor_applyhelp'] = 'Ersetzen Sie das Erscheinungsbild und die Persona dieses Blocks durch einen der vorgefertigten Tutoren der Website. Es werden nur die von Ihrer Administration freigegebenen Einstellungen geändert.';
$string['instancetutor_exportbtn'] = 'Diesen Tutor exportieren';
$string['instancetutor_exporthelp'] = 'Laden Sie den aktuellen Tutor dieses Blocks (Design, Persona und Bilder) als Datei herunter, die Sie anderswo importieren können.';
$string['instancetutor_intro'] = 'Exportieren Sie das Design und die Persona dieses Tutors als Datei zur Wiederverwendung, importieren Sie eine Tutor-Datei in diesen Block oder wenden Sie einen der vorgefertigten Tutoren der Website an. Es werden nur die Einstellungen geändert, die Ihre Administration freigegeben hat.';
$string['instancetutor_link'] = 'Diesen Tutor importieren / exportieren …';
$string['instancetutor_title'] = 'Tutor-Design – Import / Export';
$string['launch'] = 'eLeDia.ai | KI-Tutor öffnen';
$string['launcherstyle_compact'] = 'Kompakte Zeile';
$string['launcherstyle_fab'] = 'Schwebende Schaltfläche (untere Ecke)';
$string['launcherstyle_fablabel'] = 'Schwebende Schaltfläche mit Beschriftung (untere Ecke)';
$string['launcherstyle_pill'] = 'Pille (Umriss)';
$string['launcherstyle_solid'] = 'Gefüllt (Akzentfarbe)';
$string['llmonly_banner'] = 'Allgemeinwissen-Modus — Antworten basieren nicht auf Ihren Kursmaterialien.';
$string['llmonly_unavailable'] = 'Der eLeDia.ai Tutor ist in diesem Kurs noch nicht verfügbar: Es gibt keine Wissensbasis, und Antworten aus dem Allgemeinwissen sind auf dieser Website deaktiviert.';
$string['loglevel_errors'] = 'Nur Fehler';
$string['loglevel_normal'] = 'Normal';
$string['loglevel_verbose'] = 'Ausführlich';
$string['ltm_off_confirm'] = 'Alles, was der Tutor sich über Sie gemerkt hat, wird endgültig gelöscht. Das lässt sich nicht rückgängig machen, und erneutes Einschalten bringt nichts zurück. Ihre Gespräche bleiben erhalten. Trotzdem abschalten?';
$string['ltm_off_confirm_title'] = 'Langzeitgedächtnis abschalten?';
$string['ltm_off_confirmbutton'] = 'Abschalten und löschen';
$string['ltm_off_lookfirst'] = 'Vorher ansehen';
$string['ltm_optin'] = 'Dem Tutor erlauben, sich Informationen über Gespräche hinweg zu merken (Langzeitgedächtnis)';
$string['ltm_saved'] = 'Einstellung gespeichert.';
$string['managetutors'] = 'Tutoren';
$string['managetutors_admin'] = 'eLeDia.ai | KI-Tutor: Tutoren verwalten';
$string['managetutors_intro'] = 'Verwalten Sie Tutoren: Wenden Sie eine Vorlage oder einen gespeicherten Tutor auf die gesamte Website an, erstellen und bearbeiten Sie eigene Tutor-Designs, und importieren oder exportieren Sie Tutoren (Einstellungen + Bilder) als Paket. Jede Blockinstanz kann unten ebenfalls einen eigenen Tutor erhalten.';
$string['memory_category_background'] = 'Über Sie';
$string['memory_category_knowledge'] = 'Ihr Vorwissen';
$string['memory_category_other'] = 'Ausdrücklich zum Merken gegeben';
$string['memory_category_preference'] = 'Ihre Wünsche an die Antworten';
$string['memory_menu'] = 'Gedächtnis';
$string['memory_note_moodle'] = 'In Moodle geändert';
$string['memory_note_open'] = 'Offen geblieben';
$string['memory_note_workedon'] = 'Woran gearbeitet';
$string['memory_session_coursegone'] = 'Ein Kurs, den es nicht mehr gibt';
$string['memory_session_nocourse'] = 'Ohne Kurs';
$string['memory_view_empty'] = 'Es ist nichts gespeichert.';
$string['memory_view_error'] = 'Was der Tutor sich gemerkt hat, konnte nicht geladen werden. Bitte versuchen Sie es später noch einmal.';
$string['memory_view_intro'] = 'Das hält der Tutor-Dienst als Langzeitgedächtnis über Sie fest. Es wird jetzt für Sie abgerufen und nicht in Moodle gespeichert.';
$string['memory_view_memories'] = 'Über Sie gemerkt';
$string['memory_view_more'] = 'Mehr anzeigen';
$string['memory_view_open'] = 'Ansehen, was der Tutor sich über mich gemerkt hat';
$string['memory_view_readonly'] = 'Stimmt etwas nicht? Sagen Sie es dem Tutor im Gespräch, dann korrigiert er die Erinnerung. Eine Gesprächsnotiz verschwindet, wenn Sie das Gespräch löschen. Das Abschalten des Langzeitgedächtnisses oder „Alle meine Tutor-Daten löschen“ entfernt alles.';
$string['memory_view_sessions'] = 'Notizen zu Ihren Gesprächen';
$string['memory_view_sessions_note'] = 'Diese Notizen schreibt der Tutor für sich selbst, auf Englisch; Namen und Begriffe bleiben so, wie sie im Gespräch vorkamen.';
$string['memory_view_title'] = 'Was der Tutor sich über mich gemerkt hat';
$string['memory_view_unavailable'] = 'Der hier angebundene Tutor-Dienst kann sein Langzeitgedächtnis nicht anzeigen.';
$string['messagelabel'] = 'Ihre Nachricht an den Tutor';
$string['messageprovider:nudge'] = 'Hinweise des Tutors (Pilot)';
$string['metrics_abandonpct'] = 'Abbruch nach der ersten Antwort';
$string['metrics_askerspermonth'] = 'Aktive Fragende je Monat';
$string['metrics_col_metric'] = 'Kennzahl';
$string['metrics_col_value'] = 'Wert';
$string['metrics_errorpct'] = 'Fehler- und Ablehnungsquote';
$string['metrics_feedbackcount'] = 'Rückmeldungen zu Antworten';
$string['metrics_feedbackhelpfulpct'] = 'Rückmeldungen: hilfreich';
$string['metrics_followuppct'] = 'Nachfrage innerhalb von 30 Minuten';
$string['metrics_groundedpct'] = 'Anteil quellenbasierter Antworten';
$string['metrics_heading_turns'] = 'Fragen und Antworten';
$string['metrics_heading_usage'] = 'Nutzung der Angebote';
$string['metrics_insights_note'] = 'Anteil quellenbasierter Antworten und Nachfragen stammen aus den Kurs-Einblicken der KI-Suite und umfassen alle Gespräche der Suite in diesem Bereich.';
$string['metrics_intro'] = 'Wie der Tutor genutzt wird, gezählt ohne Namen. Die Ansicht legt keine Zielwerte fest.';
$string['metrics_latencymedian'] = 'Antwortzeit (Median)';
$string['metrics_latencyp95'] = 'Antwortzeit (95. Perzentil)';
$string['metrics_ms'] = '{$a} ms';
$string['metrics_nodata'] = 'Keine Daten';
$string['metrics_percent'] = '{$a} %';
$string['metrics_questionsperconversation'] = 'Fragen je Gespräch';
$string['metrics_retention'] = 'Daten, die älter als {$a} Tage sind, werden nach der Aufbewahrungsfrist des Kerns der KI-Suite gelöscht und fehlen hier.';
$string['metrics_retention_none'] = 'Der Kern der KI-Suite bewahrt die Daten ohne Frist auf.';
$string['metrics_scope_label'] = 'Bereich';
$string['metrics_scope_site'] = 'Gesamte Website';
$string['metrics_smallnumber'] = 'Im Zeitraum haben weniger als {$a} verschiedene Personen den Tutor genutzt. Zu ihrem Schutz werden keine Werte angezeigt.';
$string['metrics_title'] = 'Kennzahlen des Tutors';
$string['metrics_usage_action'] = 'Aktion an einer Antwort genutzt';
$string['metrics_usage_cardquestion'] = 'Frage der Blockkarte gewählt';
$string['metrics_usage_explain'] = '„Erklär mir das“ genutzt';
$string['metrics_usage_export'] = 'Gespräch exportiert';
$string['metrics_usage_feedback'] = 'Rückmeldung gegeben';
$string['metrics_usage_flowabort_hints'] = 'Hinweis-Stufen abgebrochen';
$string['metrics_usage_flowabort_quiz'] = 'Abfrage abgebrochen';
$string['metrics_usage_flowend_hints'] = 'Hinweis-Stufen abgeschlossen';
$string['metrics_usage_flowend_quiz'] = 'Abfrage abgeschlossen';
$string['metrics_usage_flowstart_hints'] = 'Hinweis-Stufen gestartet';
$string['metrics_usage_flowstart_quiz'] = 'Abfrage gestartet';
$string['metrics_usage_followup'] = 'Vorgeschlagene Folgefrage gewählt';
$string['metrics_usage_nudgeclick'] = 'Link eines proaktiven Hinweises gefolgt';
$string['metrics_usage_open'] = 'Tutor geöffnet';
$string['metrics_usage_source'] = 'Quelle geöffnet';
$string['metrics_usage_starter'] = 'Vorgeschlagene Frage gewählt';
$string['metrics_usage_style'] = 'Antwortstil gewechselt';
$string['metrics_window'] = 'Letzte {$a} Tage';
$string['metrics_window_label'] = 'Zeitraum';
$string['multilang_desc'] = 'Mehrsprachig möglich: jede Sprache in einen eigenen Block, z. B. <code>&lt;span lang="de" class="multilang"&gt;Hallo!&lt;/span&gt;&lt;span lang="en" class="multilang"&gt;Hello!&lt;/span&gt;</code> oder mit „Multi-Language Content (v2)“ <code>&#123;mlang de&#125;Hallo!&#123;mlang&#125;&#123;mlang en&#125;Hello!&#123;mlang&#125;</code>. Jede Person sieht den Text in ihrer Moodle-Sprache, auch das KI-Modell erhält nur diese. Bei Einstiegsfragen steht jede Frage in einer eigenen Zeile mit eigenen Sprachblöcken.';
$string['multilang_filteroff'] = '<strong>Auf dieser Website ist derzeit kein Sprachfilter eingeschaltet</strong>, die Blöcke würden alle angezeigt. Schalten Sie den Filter „Mehrsprachiger Inhalt“ unter <a href="{$a}">Filter verwalten</a> ein.';
$string['multilang_filteron'] = 'Ein Sprachfilter ist auf dieser Website eingeschaltet.';
$string['multilanghint'] = 'Mehrsprachige Texte';
$string['multilanghint_help'] = 'Dieser Text kann in mehreren Sprachen hinterlegt werden. Jede Person sieht ihn dann in der Sprache, die sie in Moodle eingestellt hat. Auch das KI-Modell erhält nur diese Sprache.

Schreiben Sie dazu jede Sprache in einen eigenen Block, direkt hintereinander:

`<span lang="de" class="multilang">Hallo! Wie kann ich helfen?</span><span lang="en" class="multilang">Hello! How can I help?</span>`

Bei den Einstiegsfragen steht jede Frage in einer eigenen Zeile mit eigenen Sprachblöcken.

Ist das Zusatzplugin „Multi-Language Content (v2)“ installiert, geht auch die kürzere Schreibweise &#123;mlang de&#125;Hallo!&#123;mlang&#125;&#123;mlang en&#125;Hello!&#123;mlang&#125;.

Voraussetzung: Der Filter „Mehrsprachiger Inhalt“ bzw. „Multi-Language Content (v2)“ ist unter Website-Administration > Plugins > Filter > Filter verwalten eingeschaltet. „Alle Zeichenketten filtern“ muss dafür nicht aktiviert sein. Fehlt der Block für eine Sprache, zeigt Moodle den Block der Standardsprache bzw. den ersten Block.';
$string['nav_aisources'] = 'KI-Quellen';
$string['nav_back_to_course'] = 'Zurück zum Kurs';
$string['nav_configuration'] = 'Dashboard';
$string['nav_elediamcp'] = 'MCP';
$string['nav_instance_mcp'] = 'MCP-Tokens';
$string['nav_instance_tutor'] = 'Tutor';
$string['nav_label'] = 'Bereiche von eLeDia.ai | KI-Tutor';
$string['nav_literag'] = 'LiteRAG';
$string['nav_preview'] = 'Vorschau';
$string['nav_settings'] = 'Einstellungen';
$string['nav_tutors'] = 'Tutoren';
$string['newconversation'] = 'Neues Gespräch';
$string['newstarted'] = 'Neues Gespräch gestartet.';
$string['nohistory'] = 'Sie haben noch keine gespeicherten Gespräche.';
$string['nohistorytool'] = 'Das Laden früherer Nachrichten ist für diesen Tutor nicht verfügbar.';
$string['notenabledincourse'] = 'Der Tutor ist in diesem Kurs nicht aktiviert. Lehrende aktivieren ihn, indem sie den eLeDia.ai | KI-Tutor-Block zum Kurs hinzufügen.';
$string['nudge_ask'] = 'Den Tutor dazu fragen';
$string['nudge_deadline_approaching_body'] = '„{$a->name}“ im Kurs {$a->course} ist am {$a->date} fällig, und Sie haben noch nichts abgegeben. Ein guter nächster Schritt: Öffnen Sie die Aktivität heute und beginnen Sie mit dem ersten Teil. Der Tutor hilft Ihnen beim Einstieg.';
$string['nudge_deadline_approaching_question'] = 'Wie fange ich mit „{$a}“ am besten an?';
$string['nudge_deadline_approaching_subject'] = 'Bald fällig: {$a->name}';
$string['nudge_footer'] = 'Sie erhalten diesen Hinweis, weil Ihr Kurs an einem Pilot mit proaktiven Hinweisen des Tutors teilnimmt. Um sie abzustellen, schalten Sie „{$a}“ in Ihren Mitteilungseinstellungen aus.';
$string['nudge_notfound'] = 'Diesen Hinweis gibt es nicht, oder er wurde nicht an Sie verschickt.';
$string['nudge_occasion_deadline_approaching'] = 'Abgabe naht';
$string['nudge_occasion_unanswered_forum'] = 'Forenfrage unbeantwortet';
$string['nudge_open_deadline_approaching'] = 'Aktivität öffnen';
$string['nudge_open_unanswered_forum'] = 'Diskussion öffnen';
$string['nudge_preferences'] = 'Mitteilungseinstellungen';
$string['nudge_unanswered_forum_body'] = 'Auf Ihre Frage „{$a->name}“ im Kurs {$a->course} hat seit zwei Tagen niemand geantwortet. Ein guter nächster Schritt: Fragen Sie den Tutor; vielleicht kann er schon helfen, und was Sie herausfinden, können Sie in der Diskussion ergänzen.';
$string['nudge_unanswered_forum_question'] = 'Können Sie mir bei meiner Forenfrage „{$a}“ helfen?';
$string['nudge_unanswered_forum_subject'] = 'Ihre Forenfrage ist noch offen: {$a->name}';
$string['origin_ai'] = 'KI';
$string['origin_check'] = 'Herkunft prüfen';
$string['origin_general'] = 'Allgemeinwissen des Sprachmodells';
$string['origin_grounded'] = 'aus {$a} Kursquellen';
$string['origin_grounded_none'] = 'aus dem Kursmaterial';
$string['origin_grounded_one'] = 'aus 1 Kursquelle';
$string['origin_kind_course'] = 'Kursquelle';
$string['origin_kind_moodle'] = 'Moodle-Daten';
$string['origin_mcp'] = 'mit Moodle-Daten';
$string['origin_moodle_desc'] = 'Der Tutor hat für Sie Angaben in Moodle nachgeschlagen, zum Beispiel Termine, Aktivitäten oder Bewertungen. Für solche Daten gibt es keine Textstelle zum Zitieren.';
$string['origin_moodle_title'] = 'In Moodle nachgeschlagen';
$string['origin_open'] = 'Öffnen';
$string['origin_quote'] = 'Zitat aus der Quelle';
$string['origin_record'] = 'Herkunftsnachweis ansehen';
$string['origin_sources'] = 'Quellen dieser Antwort';
$string['pluginname'] = 'eLeDia.ai | KI-Tutor';
$string['poweredby'] = 'Bereitgestellt von eLeDia.ai';
$string['preset_contrast'] = 'Hoher Kontrast';
$string['preset_default'] = 'eLeDia (Standard)';
$string['preset_forest'] = 'Wald (grün)';
$string['preset_hal'] = 'HAL 9000';
$string['preset_midnight'] = 'Mitternacht (dunkel)';
$string['preview_bot_msg'] = 'Im APA-Stil zitieren Sie Quellen im Text wie <code>(Smith, 2024)</code> und führen die vollständige Angabe unter <strong>Literatur</strong> auf.';
$string['preview_error_msg'] = 'Der Tutor konnte die Wissensdatenbank gerade nicht erreichen. Bitte versuchen Sie es erneut.';
$string['preview_learner_msg'] = 'Wie soll ich meine Quellen in diesem Aufsatz zitieren?';
$string['preview_source_snippet'] = 'Quellenangaben im Text nennen Nachname und Erscheinungsjahr.';
$string['preview_source_title'] = 'Woche 3 — Leitfaden zum Zitieren';
$string['privacy:consent'] = 'eLeDia.ai Tutor Bestätigung der Datenschutzhinweise';
$string['privacy:diagnostics'] = 'eLeDia.ai Tutor-Diagnose';
$string['privacy:feedback'] = 'Rückmeldungen zu Antworten';
$string['privacy:metadata:block_elediaai_tutor_consent'] = 'Ihre dokumentierte Bestätigung der Datenschutzhinweise des Tutors (Bestätigung bei der ersten Nutzung, falls eingeschaltet). Wird beim Löschen Ihres Kontos automatisch entfernt.';
$string['privacy:metadata:block_elediaai_tutor_consent:timecreated'] = 'Wann die Datenschutzhinweise bestätigt wurden.';
$string['privacy:metadata:block_elediaai_tutor_consent:userid'] = 'Die Person, die die Datenschutzhinweise bestätigt hat.';
$string['privacy:metadata:block_elediaai_tutor_diag'] = 'Kurze Diagnoseeinträge fehlgeschlagener Tutor-Aufrufe für Administrator/innen; Nachrichteninhalte, Antworten, API-Keys und Tokens werden nicht gespeichert.';
$string['privacy:metadata:block_elediaai_tutor_diag:contextid'] = 'Der Kontext, in dem der Fehler aufgetreten ist.';
$string['privacy:metadata:block_elediaai_tutor_diag:courseid'] = 'Der Kurs, in dem der Fehler aufgetreten ist, sofern vorhanden.';
$string['privacy:metadata:block_elediaai_tutor_diag:detail'] = 'Bereinigte technische Kurzmeldung zum Fehler.';
$string['privacy:metadata:block_elediaai_tutor_diag:errorcode'] = 'Der Moodle-Fehlercode oder die Exception-Klasse.';
$string['privacy:metadata:block_elediaai_tutor_diag:phase'] = 'Der betroffene Verarbeitungsschritt.';
$string['privacy:metadata:block_elediaai_tutor_diag:timecreated'] = 'Wann der Fehler protokolliert wurde.';
$string['privacy:metadata:block_elediaai_tutor_diag:userid'] = 'Die Person, deren Tutor-Aufruf fehlgeschlagen ist.';
$string['privacy:metadata:block_elediaai_tutor_feedback'] = 'Rückmeldungen einer Person zu einzelnen Antworten des Tutors: hilfreich oder nicht hilfreich und optional ein Grund aus einer festen Liste, nie Freitext. Trainer/innen sehen sie nur zusammengefasst und ohne Namen.';
$string['privacy:metadata:block_elediaai_tutor_feedback:blockinstanceid'] = 'Die Blockinstanz, in der die Rückmeldung gegeben wurde.';
$string['privacy:metadata:block_elediaai_tutor_feedback:contextid'] = 'Der Kontext des Gesprächs.';
$string['privacy:metadata:block_elediaai_tutor_feedback:courseid'] = 'Der Kurs des Gesprächs.';
$string['privacy:metadata:block_elediaai_tutor_feedback:messageid'] = 'Die Antwort, zu der die Rückmeldung gehört.';
$string['privacy:metadata:block_elediaai_tutor_feedback:rating'] = 'Hilfreich oder nicht hilfreich.';
$string['privacy:metadata:block_elediaai_tutor_feedback:reason'] = 'Der bei „Nicht hilfreich“ gewählte Grund, falls einer gewählt wurde.';
$string['privacy:metadata:block_elediaai_tutor_feedback:threadid'] = 'Das Gespräch.';
$string['privacy:metadata:block_elediaai_tutor_feedback:timecreated'] = 'Wann die Rückmeldung gegeben wurde.';
$string['privacy:metadata:block_elediaai_tutor_feedback:timemodified'] = 'Wann die Rückmeldung zuletzt geändert wurde.';
$string['privacy:metadata:block_elediaai_tutor_feedback:userid'] = 'Die Person, die die Rückmeldung gegeben hat.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog'] = 'Das Protokoll der proaktiven Hinweise des Pilots: welcher Hinweis wann an wen ging, damit kein Hinweis doppelt kommt und die Wochen-Grenzen gelten. Es enthält keinen Mitteilungstext.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:blockinstanceid'] = 'Die Tutor-Instanz, die den Hinweis verschickt hat.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:clicked'] = 'Ob die Person dem Link des Hinweises gefolgt ist.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:courseid'] = 'Der Kurs des Hinweises.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:objectid'] = 'Die Aktivität oder Forendiskussion, um die es im Hinweis ging.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:occasion'] = 'Der Anlass des Hinweises: Abgabe naht oder Forenfrage unbeantwortet.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:timecreated'] = 'Wann der Hinweis verschickt wurde.';
$string['privacy:metadata:block_elediaai_tutor_nudgelog:userid'] = 'Die Person, an die der Hinweis ging.';
$string['privacy:metadata:block_elediaai_tutor_usage'] = 'Pseudonyme Zählung von Tutor-Aktionen (Tutor öffnen, vorgeschlagene Frage, Quelle, Antwortstil) für die Kennzahlen des Tutors. Gespeichert ohne Nutzer-ID und Namen und ohne Uhrzeit genauer als den Tag; der Schlüssel ist ein gesalzenes Pseudonym, das keine Oberfläche auflöst. Aufbewahrt wie das Turn-Protokoll der Suite (standardmäßig 90 Tage). Kein Export und keine Löschung je Person, weil keine Zeile einer Person zugeordnet werden kann.';
$string['privacy:metadata:block_elediaai_tutor_usage:askerkey'] = 'Gesalzenes Pseudonym der Person, nie angezeigt; dient nur dazu, verschiedene Personen zu zählen.';
$string['privacy:metadata:block_elediaai_tutor_usage:blockinstanceid'] = 'Der Tutor-Block, in dem die Aktion stattfand, falls vorhanden.';
$string['privacy:metadata:block_elediaai_tutor_usage:courseid'] = 'Der Kurs, in dem die Aktion stattfand, falls vorhanden.';
$string['privacy:metadata:block_elediaai_tutor_usage:daystart'] = 'Der Tag der Aktion, ohne Uhrzeit.';
$string['privacy:metadata:block_elediaai_tutor_usage:eventname'] = 'Was gezählt wurde (Öffnen, vorgeschlagene Frage, Quelle, Antwortstil).';
$string['privacy:metadata:block_elediaai_tutor_usage:eventvalue'] = 'Ein optionaler kurzer Wert wie der gewählte Antwortstil; nie freier Text.';
$string['privacy:metadata:core_ai'] = 'Die KI-Analyse der Kursfragen wird über das KI-Subsystem von Moodle vom KI-Anbieter erstellt, den die Website für die Textgenerierung eingerichtet hat. Gesendet werden die Themen des Kurses und eine Stichprobe anonymisierter Fragen von Lernenden, nie Namen; Moodle protokolliert die Anfrage mit der Nutzer-ID der Lehrkraft, dem Prompt und dem erzeugten Text in seinem Protokoll der KI-Aktionen.';
$string['privacy:metadata:core_message'] = 'Die proaktiven Hinweise des Pilots werden als Moodle-Mitteilungen verschickt.';
$string['privacy:metadata:preference:ltm'] = 'Ob die Person dem Langzeitgedächtnis des Tutors zugestimmt hat.';
$string['privacy:metadata:rag_server'] = 'Um Ihre Fragen zu beantworten, werden Nachrichten an den externen RAG-/Tutor-Server gesendet, der das vollständige Gespräch gemäß seiner eigenen Richtlinie speichert.';
$string['privacy:metadata:rag_server:conversationid'] = 'Die Gesprächskennung, um den Kontext über mehrere Beiträge hinweg zu erhalten.';
$string['privacy:metadata:rag_server:courseid'] = 'Der Kurskontext, sofern angegeben.';
$string['privacy:metadata:rag_server:message'] = 'Der Nachrichtentext, den Sie an den Tutor senden.';
$string['privacy:metadata:rag_server:rating'] = 'Ihre Bewertung einer Antwort (hilfreich, nicht hilfreich oder zurückgenommen) mit der Kennung der Antwort, auf die sie sich bezieht.';
$string['privacy:metadata:rag_server:reason'] = 'Der Grund, den Sie bei „nicht hilfreich“ gewählt haben, falls einer gewählt wurde.';
$string['privacy:metadata:rag_server:userid'] = 'Ihre Moodle-Nutzeridentität (über einen nutzerbezogenen Token), damit der Tutor in Ihrem Namen handeln kann.';
$string['privacy:nudges'] = 'Proaktive Hinweise';
$string['privacy:questions'] = 'eLeDia.ai Tutor-Fragen';
$string['privacy_accuracy_body'] = 'Der Tutor erzeugt Antworten mit künstlicher Intelligenz. Antworten können unvollständig oder falsch sein — prüfen Sie wichtige Informationen immer anhand Ihrer Kursmaterialien oder fragen Sie Ihre Lehrkraft.';
$string['privacy_accuracy_title'] = 'KI-Antworten können falsch sein';
$string['privacy_deletion_body'] = 'Sie können Ihre Tutor-Gespräche jederzeit über die Schaltfläche unten löschen. Entfernt werden Ihre Gespräche, die pseudonymisierten Fragen, Ihre Bestätigung, der Nachrichtenzähler und der Zugangsschlüssel des Tutors für Sie. Unterstützt der Tutor-Dienst die Fernlöschung, werden Ihre Transkripte auch dort gelöscht; andernfalls unterliegen sie weiterhin der Aufbewahrungsrichtlinie des Dienstes – wenden Sie sich an Ihre Administration, wenn sie entfernt werden sollen. Der Nachweis, dass Ihnen KI-Antworten gegeben wurden, und die Verbrauchsabrechnung der Website bleiben erhalten; sie werden nach der von Ihrer Administration festgelegten Frist anonymisiert oder entfernt.';
$string['privacy_deletion_title'] = 'Ihre Daten löschen';
$string['privacy_intro'] = 'So geht der eLeDia.ai Tutor mit Ihren Daten um.';
$string['privacy_ltm_body'] = 'Wenn Sie unten zustimmen, kann sich ein Tutor-Dienst, der das unterstützt, hilfreiche Fakten über Gespräche hinweg merken, um Sie persönlicher zu unterstützen. Das ist standardmäßig ausgeschaltet und wird erst nach Ihrer Zustimmung genutzt. Wenn Sie unten Ihre Daten löschen, wird auch das Gemerkte entfernt.';
$string['privacy_ltm_title'] = 'Langzeitgedächtnis (optional)';
$string['privacy_more'] = 'Mehr erfahren';
$string['privacy_sent_body'] = 'Ihre Nachricht, der Kurskontext (falls vorhanden) und Ihre Moodle-Identität (über einen kurzlebigen, nutzerbezogenen Token) werden an den externen Tutor-Dienst gesendet, damit er in Ihrem Namen antworten kann. Der Tutor kann nur auf das zugreifen, was Sie selbst in Moodle sehen dürfen.';
$string['privacy_sent_title'] = 'Was beim Chatten gesendet wird';
$string['privacy_short'] = 'Der Tutor antwortet mit künstlicher Intelligenz, und seine Antworten können falsch sein. Ihre Nachricht und der Kurskontext gehen an den Tutor-Dienst, und Moodle speichert Ihre Gespräche, damit Sie sie fortsetzen können. Das Langzeitgedächtnis und das Löschen Ihrer Daten finden Sie unten.';
$string['privacy_storage_body'] = 'Moodle speichert Ihre Gespräche vollständig – Ihre Nachrichten und die Antworten des Tutors –, damit Sie sie später fortsetzen können, dazu den Zeitpunkt Ihrer Bestätigung dieser Hinweise und einen täglichen Nachrichtenzähler. Antwortet der Tutor über LiteRAG auf dieser Website, hält LiteRAG eine eigene Kopie des Gesprächs und ein Suchprotokoll. Außerdem erfasst die KI-Suite jede Frage und Antwort ohne Ihren Namen unter einem Pseudonym für Kursauswertungen und hält fest, dass Ihnen eine KI-Antwort gegeben wurde, wie es die KI-Verordnung verlangt. Antwortet ein externer Tutor-Dienst, speichert er das Gespräch nach seiner eigenen Aufbewahrungsrichtlinie. Wie lange all das aufbewahrt wird, legt Ihre Administration fest.';
$string['privacy_storage_title'] = 'Was gespeichert wird';
$string['privacyguidelines'] = 'Datenschutzhinweise';
$string['quizlock_inherit'] = 'Wie in der Chat-Engine eingestellt';
$string['quizlock_off'] = 'Nicht sperren';
$string['quizlock_on'] = 'Sperren';
$string['ragmode_grounded'] = 'In Kursmaterialien verankert';
$string['ragmode_llmonly'] = 'Allgemeinwissen (nur LLM)';
$string['reg_allowstylechange'] = 'Stilwechsel erlauben';
$string['reg_allowstylechange_desc'] = 'Ob Lernende den Antwortstil wechseln dürfen.';
$string['reg_answerstyle'] = 'Standard-Antwortstil';
$string['reg_answerstyle_desc'] = 'Der pädagogische Stil, mit dem der Tutor beginnt.';
$string['reg_avatar'] = 'Gesprächs-Avatar';
$string['reg_avatar_desc'] = 'Avatar neben den Nachrichten des Tutors. Fällt auf das Logo zurück.';
$string['reg_brandaccent'] = 'Akzentfarbe';
$string['reg_brandaccent_desc'] = 'Hauptfarbe für Schaltflächen, Links und die Kopfzeile.';
$string['reg_brandbotbubble'] = 'Farbe der Tutor-Sprechblase';
$string['reg_brandbotbubble_desc'] = 'Hintergrund der Nachrichtenblasen des Tutors.';
$string['reg_brandbubble'] = 'Farbe der Lernenden-Blase';
$string['reg_brandbubble_desc'] = 'Hintergrund der Nachrichtenblasen der Lernenden.';
$string['reg_brandfont'] = 'Schriftart';
$string['reg_brandfont_desc'] = 'Die im gesamten Tutor verwendete Schriftart. Wählen Sie eine vorgefertigte Schrift; „System“ passt sich dem Gerät der Besucherin/des Besuchers an.';
$string['reg_brandiconhover'] = 'Hover-Färbung der Symbole';
$string['reg_brandiconhover_desc'] = 'Die Schattierung hinter einer Symbolschaltfläche in der Kopfzeile beim Überfahren. Beispiel: ein zartes Grau auf hellen Designs, ein zartes Weiß auf dunklen.';
$string['reg_brandsurface'] = 'Gesprächshintergrund';
$string['reg_brandsurface_desc'] = 'Hintergrundton des Gesprächsbereichs.';
$string['reg_briefingenabled'] = 'Briefing-Button anzeigen';
$string['reg_briefingenabled_desc'] = 'Zeigt auf dem Dashboard einen hervorgehobenen Briefing-Chip, der den Tutor um ein persönliches Tagesbriefing bittet.';
$string['reg_briefingprompt'] = 'Briefing-Prompt';
$string['reg_briefingprompt_desc'] = 'Die Nachricht, die der Briefing-Button sendet. Leer lassen für die eingebaute Vorgabe.';
$string['reg_coursescope'] = 'Wissensbasis';
$string['reg_coursescope_desc'] = 'Die Kursbereiche und Kurse, aus denen dieser Tutor antworten darf. Ein Bereich schließt alles darunter ein, auch später hinzugefügte Kurse. Ohne Auswahl sucht der Tutor in dem Kurs, in dem er steht.

Die Auswahl schränkt ein, sie erweitert nie: geantwortet wird immer nur aus Kursen, in denen die fragende Person eingeschrieben ist und die indexiert sind. Ein Tutor ohne Kurs — Dashboard oder abgeschalteter Kurskontext — sucht in allen Kursen der fragenden Person; ist hier etwas ausgewählt, gilt nur noch diese Auswahl. Die Startseite der Website ist ein Kurs und wird wie einer behandelt.';
$string['reg_coursescope_help'] = 'Legt fest, aus welchem Material dieser Tutor antworten darf. Ohne Auswahl sucht er in dem Kurs, in dem er steht.

**Was am Ende durchsucht wird**

Der Kurs, in dem der Tutor steht — **plus** die hier gewählten Kurse, aber davon nur die, in denen die fragende Person eingeschrieben ist **und** die indexiert sind.

**In einem Kurs: erst der eigene Kurs, dann auf Nachfrage der Rest**

Steht der Tutor in einem Kurs, sucht er zuerst nur dort. Findet er nichts Passendes, bietet er an, auch in den übrigen Kursen der Wissensbasis zu suchen — und tut das erst, wenn die Person zustimmt. Die Wissensbasis legt also fest, wohin der Tutor ausweichen *darf*; der eigene Kurs hat Vorrang. Ohne Kurs, etwa auf dem Dashboard, gibt es diese Extrarunde nicht: dort wird immer die ganze Menge durchsucht.

Die Auswahl ist damit ein Wunsch, **keine Berechtigung**: sie schränkt ein, sie erweitert nie. Wählen Sie einen Kurs, in dem jemand nicht eingeschrieben ist, bleibt er für diese Person stumm. Sie können also niemandem versehentlich Material zugänglich machen.

**Kursbereiche**

Ein Bereich schließt alles darunter ein, auch Unterbereiche und Kurse, die später darin angelegt werden. Sie müssen die Auswahl also nicht nachziehen, wenn ein Kurs hinzukommt. Aufgelöst wird bei jeder Frage neu.

**Indexiertes Material**

Ein Kurs ist nur durchsuchbar, wenn er in die Wissensquellen aufgenommen und indexiert wurde. Ein Kurs ohne Index existiert für den Tutor nicht — auswählen können Sie ihn, antworten wird der Tutor daraus nicht. Unter dem Feld steht deshalb, wie viele der gewählten Kurse tatsächlich indexiert sind; die Zeile bezieht sich auf den gespeicherten Stand und zählt nach dem Speichern neu.

**Ohne Kurs entscheidet allein die Auswahl**

Ein Tutor ohne Kurs — auf dem Dashboard oder mit abgeschaltetem Kurskontext — sucht in allen Kursen, in denen die fragende Person eingeschrieben ist; ist sie nirgends eingeschrieben, in den Kursen, die sie zuletzt geöffnet hat und weiterhin lesen darf. **Sobald hier aber etwas ausgewählt ist, gilt nur noch diese Auswahl** (weiterhin geschnitten mit den Einschreibungen). Genau so baut man einen Tutor für eine bestimmte Menge von Kursen: Kurskontext aus, Wissensbasis gesetzt.

Die Startseite der Website ist dabei keine Ausnahme: sie ist in Moodle ein Kurs und wird wie einer behandelt. Nur Flächen ohne Kurs — allen voran das Dashboard — fallen unter die Regel oben.

Ist eine Auswahl gesetzt und die fragende Person in keinem der gewählten Kurse eingeschrieben, antwortet der Tutor ohne Kursmaterial. Er fällt dann **nicht** auf die eigenen Kurse dieser Person zurück; das wäre das Gegenteil dessen, was die Auswahl bezweckt.

**Was Sie als Lehrkraft wählen dürfen**

Nur Kurse, in denen Sie selbst unterrichten, und Bereiche, in denen Sie Kurse verwalten dürfen. Wählen Sie etwas anderes, weist das Formular es beim Speichern namentlich ab. Wer die Website verwaltet, wählt frei.

**Leer lassen**

Eine leere Auswahl heißt „wie die Website es vorgibt". Sie erbt dann die Wissensbasis aus den Website-Einstellungen; ist dort auch nichts gesetzt, bleibt es beim Kurs, in dem der Tutor steht. Es gibt keine Möglichkeit, „gar kein Material" zu wählen — dafür gibt es die Antwortart „nur Modell".

**Grenze**

Pro Frage geht nur eine begrenzte Zahl von Kursen an die Suche; die Zahl gibt das Backend vor und steht in den Einstellungen der Chat-Engine. Weil zuerst mit den Einschreibungen geschnitten und erst dann gezählt wird, ist ein großer Bereich unproblematisch, solange die fragende Person in wenigen seiner Kurse steckt. Wird es doch mehr, wird die Liste gekürzt statt verworfen: Der Kurs, in dem der Tutor steht, bleibt immer dabei, die übrigen Plätze gehen an die Kurse, die die fragende Person zuletzt geöffnet hat. Mehr einzelne Kurse als diese Zahl lassen sich gar nicht erst speichern.';
$string['reg_dashboardenabled'] = 'Dashboard-Hero-Modus';
$string['reg_dashboardenabled_desc'] = 'Zeigt die Begrüßungs-Hero-Variante, wenn der Block auf dem Dashboard (/my/) liegt.';
$string['reg_dashboardgreeting'] = 'Dashboard-Begrüßung';
$string['reg_dashboardgreeting_desc'] = 'Die Überschrift über dem Chat auf dem Dashboard. {firstname} wird durch den Vornamen ersetzt. Leer lassen für die eingebaute Vorgabe.';
$string['reg_dashboardgreetingenabled'] = 'Dashboard-Begrüßung anzeigen';
$string['reg_dashboardgreetingenabled_desc'] = 'Aus zeigt statt der Überschrift das Marken-Logo über dem Chat. Für ein ruhigeres Dashboard ausschalten.';
$string['reg_displaymode'] = 'Anzeigemodus';
$string['reg_displaymode_desc'] = 'Wie das Widget dargestellt wird.';
$string['reg_followupaction_detail'] = 'Aktion „Ausführlicher“';
$string['reg_followupaction_detail_desc'] = '„Ausführlicher“ unter der neuesten Antwort anbieten: bittet um eine ausführlichere Erklärung.';
$string['reg_followupaction_example'] = 'Aktion „Beispiel“';
$string['reg_followupaction_example_desc'] = '„Beispiel“ unter der neuesten Antwort anbieten: bittet um ein Beispiel.';
$string['reg_followupaction_quizme'] = 'Aktion „Frag mich dazu ab“';
$string['reg_followupaction_quizme_desc'] = '„Frag mich dazu ab“ unter der neuesten Antwort anbieten: bittet um Übungsfragen zur Antwort oder startet die geführte Abfrage.';
$string['reg_followupaction_regenerate'] = 'Aktion „Neu antworten“';
$string['reg_followupaction_regenerate_desc'] = '„Neu antworten“ unter der neuesten Antwort anbieten: bittet um eine neue Antwort auf die letzte Frage.';
$string['reg_followupaction_simpler'] = 'Aktion „Einfacher“';
$string['reg_followupaction_simpler_desc'] = '„Einfacher“ unter der neuesten Antwort anbieten: bittet um eine einfachere Erklärung.';
$string['reg_followupactions'] = 'Aktionen unter der Antwort';
$string['reg_followupactions_desc'] = 'Die Aktionen unter der neuesten Antwort anzeigen („Einfacher“, „Ausführlicher“, „Beispiel“, „Frag mich dazu ab“, „Neu antworten“). Aus: Keine davon wird angezeigt, unabhängig von den einzelnen Aktionen unten. „Kopieren“ und die Bewertung bleiben an jeder Antwort.';
$string['reg_followupactions_help'] = 'Die Aktionen unter der neuesten Antwort senden eine feste Bitte im Namen der lernenden Person, zum Beispiel „Bitte erklären Sie das einfacher.“. Ausgeschaltet wird keine davon angezeigt, und der Tutor übergeht eine solche Bitte. Welche Aktionen angeboten werden, legen Sie einzeln fest. „Kopieren“, die Bewertung und das Angebot, in einem Selbstlern-Quiz zu üben, sind davon nicht betroffen.';
$string['reg_followupquestions'] = 'Vorgeschlagene Folgefragen';
$string['reg_followupquestions_desc'] = 'Unter der neuesten Antwort Folgefragen passend zum Antwortstil vorschlagen. Aus: Es werden keine angezeigt, auch nicht Ihre eigenen Fragen unten.';
$string['reg_followupquestions_explain'] = 'Eigene Folgefragen (Erklären)';
$string['reg_followupquestions_explain_desc'] = 'Eine Frage je Zeile, höchstens sechs; zwei stehen im Blick, die übrigen hinter „Mehr Vorschläge“. Sie ersetzen die mitgelieferten Fragen des Antwortstils „Erklären“. Leer: Es gelten die mitgelieferten Fragen.';
$string['reg_followupquestions_help'] = 'Unter der neuesten Antwort schlägt der Tutor Fragen vor, mit denen es weitergehen kann; ein Klick sendet die Frage im Namen der lernenden Person. Ausgeschaltet werden keine Fragen vorgeschlagen. Für jeden Antwortstil können Sie eigene Fragen eintragen, eine je Zeile; sie ersetzen die mitgelieferten.';
$string['reg_followupquestions_hint'] = 'Eigene Folgefragen (Nur Hinweise)';
$string['reg_followupquestions_hint_desc'] = 'Eine Frage je Zeile, höchstens sechs; zwei stehen im Blick, die übrigen hinter „Mehr Vorschläge“. Sie ersetzen die mitgelieferten Fragen des Antwortstils „Nur Hinweise“. Leer: Es gelten die mitgelieferten Fragen.';
$string['reg_followupquestions_quiz'] = 'Eigene Folgefragen (Abfragen)';
$string['reg_followupquestions_quiz_desc'] = 'Eine Frage je Zeile, höchstens sechs; zwei stehen im Blick, die übrigen hinter „Mehr Vorschläge“. Sie ersetzen die mitgelieferten Fragen des Antwortstils „Abfragen“. Leer: Es gelten die mitgelieferten Fragen.';
$string['reg_font_classic'] = 'Klassisch (Arial)';
$string['reg_font_inter'] = 'Inter (moderne serifenlose Schrift)';
$string['reg_font_mono'] = 'Monospace';
$string['reg_font_rounded'] = 'Abgerundet (Trebuchet)';
$string['reg_font_serif'] = 'Serif (Georgia)';
$string['reg_font_system'] = 'Systemstandard';
$string['reg_footermode'] = 'Fußzeile';
$string['reg_footermode_desc'] = 'Was die Fußzeile des Gesprächs anzeigt.';
$string['reg_footertext'] = 'Fußzeilentext';
$string['reg_footertext_desc'] = 'Eigener Fußzeilentext (wird verwendet, wenn die Fußzeile auf „benutzerdefiniert“ steht).';
$string['reg_historyenabled'] = 'Gesprächsverlauf';
$string['reg_historyenabled_desc'] = 'Ob Lernende frühere Gespräche durchsuchen und fortsetzen können.';
$string['reg_launcherstyle'] = 'Stil der Schaltfläche';
$string['reg_launcherstyle_desc'] = 'Der Stil der Schaltfläche, die den Chat öffnet.';
$string['reg_launchlabel'] = 'Beschriftung der Startschaltfläche';
$string['reg_launchlabel_desc'] = 'Text auf der Start-Schaltfläche.';
$string['reg_logo'] = 'Tutor-Logo';
$string['reg_logo_desc'] = 'Logo in der Kopfzeile und auf der Start-Schaltfläche.';
$string['reg_nudging'] = 'Proaktive Hinweise in diesem Kurs (Pilot)';
$string['reg_nudging_help'] = 'Schickt Lernenden in diesem Kurs wenige Hinweise als Mitteilung: wenn eine Aktivität bald fällig ist und sie noch nichts abgegeben haben, und wenn auf ihre eigene Forenfrage seit zwei Tagen niemand geantwortet hat. Jeder Hinweis nennt einen nächsten Schritt und führt mit einer vorbereiteten Frage in den Tutor. Höchstens wenige Hinweise je Person und Woche; alle können sie in ihren Mitteilungseinstellungen abstellen. Die Texte stammen aus festen Vorlagen, ohne KI und ohne Inhalte aus Gesprächen.';
$string['reg_opt_blueglow'] = 'Blaues Leuchten';
$string['reg_opt_comfortable'] = 'Komfortabel';
$string['reg_opt_compact'] = 'Kompakt';
$string['reg_opt_cosy'] = 'Gemütlich';
$string['reg_opt_current'] = 'Aktuell ({$a})';
$string['reg_opt_darkstrong'] = 'Stark (dunkler Hintergrund)';
$string['reg_opt_darksubtle'] = 'Dezent (dunkler Hintergrund)';
$string['reg_opt_default'] = 'Standard';
$string['reg_opt_far'] = 'Weiter vom Rand';
$string['reg_opt_high'] = 'Hoch';
$string['reg_opt_highest'] = 'Höchste';
$string['reg_opt_large'] = 'Groß';
$string['reg_opt_lightstrong'] = 'Stark (heller Hintergrund)';
$string['reg_opt_lightsubtle'] = 'Dezent (heller Hintergrund)';
$string['reg_opt_medium'] = 'Mittel';
$string['reg_opt_near'] = 'Nahe am Rand';
$string['reg_opt_none'] = 'Keine';
$string['reg_opt_normal'] = 'Normal';
$string['reg_opt_pill'] = 'Pille (voll abgerundet)';
$string['reg_opt_redglow'] = 'Rotes Leuchten';
$string['reg_opt_round'] = 'Rund';
$string['reg_opt_small'] = 'Klein';
$string['reg_opt_soft'] = 'Weich';
$string['reg_opt_softglow'] = 'Sanftes Leuchten';
$string['reg_opt_spacious'] = 'Großzügig';
$string['reg_opt_strong'] = 'Stark';
$string['reg_opt_subtle'] = 'Dezent';
$string['reg_persona'] = 'Persona-Name';
$string['reg_persona_audience'] = 'Zielgruppe';
$string['reg_persona_audience_desc'] = 'Wem der Tutor hilft, z. B. „Studierende im ersten Jahr“.';
$string['reg_persona_desc'] = 'Der Name, unter dem der Tutor auftritt (in der Kopfzeile angezeigt und an die KI gesendet).';
$string['reg_persona_instructions'] = 'Eigene Anweisungen';
$string['reg_persona_instructions_desc'] = 'Freitext-Vorgaben für Stimme und Verhalten des Tutors. Niemals Geheimnisse angeben; dies wird der KI als System-Prompt-Vorgabe gesendet und kann Sicherheit, Antwortstil oder Grounding-Regeln nicht außer Kraft setzen.';
$string['reg_persona_role'] = 'Rolle';
$string['reg_persona_role_desc'] = 'Was der Tutor ist, z. B. „ein geduldiger Mathe-Tutor“. Wird der KI als Persona-Vorgabe gesendet.';
$string['reg_persona_tone'] = 'Tonfall';
$string['reg_persona_tone_desc'] = 'Wie der Tutor klingen soll, z. B. „warm und ermutigend“.';
$string['reg_promptstarters'] = 'Vorgeschlagene Fragen';
$string['reg_promptstarters_desc'] = 'Vorgeschlagene Prompts, einer pro Zeile (bis zu sechs werden angezeigt). Formate: „action | fa-icon | Label | Prompt", „Label | Prompt" oder nur die Frage selbst. Ein führendes „action" lässt den Tutor seine Moodle-Werkzeuge nutzen, ohne die Kursmaterialien zu durchsuchen; „knowledge" erzwingt reine Material-Antworten.';
$string['reg_promptstarters_manager'] = 'Vorschlagsfragen (Manager/innen)';
$string['reg_promptstarters_manager_desc'] = 'Auf dem Dashboard für kursverwaltende Personen; eine pro Zeile („fa-icon | Label | Prompt"). Leer: Es gilt die Trainer-Liste, dann die eingebauten Vorgaben.';
$string['reg_promptstarters_student'] = 'Vorschlagsfragen (Lernende)';
$string['reg_promptstarters_student_desc'] = 'Auf dem Dashboard für Lernende; eine pro Zeile („fa-icon | Label | Prompt"). Leer: Es gelten die eingebauten Pills für Lernende. Die allgemeinen Vorschlagsfragen gelten auf dem Dashboard nicht.';
$string['reg_promptstarters_teacher'] = 'Vorschlagsfragen (Trainer/innen)';
$string['reg_promptstarters_teacher_desc'] = 'Auf dem Dashboard für Trainer/innen; eine pro Zeile („fa-icon | Label | Prompt"). Leer: Es gelten die eingebauten Vorgaben.';
$string['reg_quizlock'] = 'Während Tests sperren';
$string['reg_quizlock_desc'] = 'Ob der Tutor Nachrichten ablehnt, solange die Person einen Testversuch offen hat, egal in welchem Kurs. „Wie in der Chat-Engine eingestellt“ folgt der Website-Einstellung „Chat während Tests sperren“ der Chat-Engine. Lehrende sind über die Berechtigung local/elediaai_chatengine:bypassquizlock ausgenommen. Auf den Seiten eines laufenden Testversuchs wird der Tutor nur angezeigt, wenn ausdrücklich „Nicht sperren“ gewählt ist.';
$string['reg_quizlock_help'] = 'Ob dieser Tutor Nachrichten ablehnt, solange die Person einen Testversuch offen hat. Jeder offene Versuch zählt, in jedem Kurs; statt einer Antwort nennt der Tutor den Test. Vorschauversuche und Tests, die die Person nicht mehr erreichen kann, zählen nicht, und Lehrende sind ausgenommen.

* **Website-Standard verwenden**: was die Website-Einstellungen des Tutors sagen, standardmäßig die Einstellung der Chat-Engine.
* **Wie in der Chat-Engine eingestellt**: die Website-Einstellung „Chat während Tests sperren“.
* **Sperren** / **Nicht sperren**: für diesen Tutor, unabhängig von der Website.

Auf den Seiten eines laufenden Testversuchs („Versuch“ und „Zusammenfassung“) wird der Tutor nur angezeigt, wenn hier ausdrücklich **Nicht sperren** gewählt ist. Bei jeder anderen Einstellung, auch bei „Wie in der Chat-Engine eingestellt“, erscheint er dort nicht. Im gesicherten Testfenster und im Safe Exam Browser erscheint er nie.';
$string['reg_tok_accentcontrast'] = 'Text auf Akzent';
$string['reg_tok_accentcontrast_desc'] = 'Text-/Symbolfarbe auf der Akzentfarbe (z. B. Schaltflächenbeschriftungen).';
$string['reg_tok_accentdark'] = 'Akzent (Hover/Gedrückt)';
$string['reg_tok_accentdark_desc'] = 'Der dunklere Akzentton für Hover- und Gedrückt-Zustände.';
$string['reg_tok_assistantbg'] = 'Eingabe-Hintergrund';
$string['reg_tok_assistantbg_desc'] = 'Hintergrundfarbe des Eingabefelds.';
$string['reg_tok_assistantfg'] = 'Eingabetext';
$string['reg_tok_assistantfg_desc'] = 'Textfarbe im Eingabefeld.';
$string['reg_tok_avatarglow'] = 'Avatar-Leuchten';
$string['reg_tok_avatarglow_desc'] = 'Das Leuchten um den Tutor-Avatar. Beispiel: „Rotes Leuchten“ verleiht HAL sein glühendes Auge.';
$string['reg_tok_backdrop'] = 'Dialog-Hintergrund';
$string['reg_tok_backdrop_desc'] = 'Die Abdunklung hinter dem Chat, wenn er als Dialog geöffnet wird. Beispiel: „Stark“ für einen dunkleren, fokussierteren Hintergrund.';
$string['reg_tok_botfg'] = 'Text der Tutor-Nachricht';
$string['reg_tok_botfg_desc'] = 'Textfarbe in den Nachrichtenblasen des Tutors.';
$string['reg_tok_brand'] = 'Markenakzent';
$string['reg_tok_brand_desc'] = 'Eine sekundäre Markenfarbe, sparsam verwendet (z. B. das Logo).';
$string['reg_tok_bubbleheading'] = 'Zwischenüberschriften in Antworten';
$string['reg_tok_bubbleheading_desc'] = 'Größe einer Überschrift innerhalb einer Antwort, relativ zur Textgröße (z. B. 1.125em). Eine Antwort ist gesprochener Text; eine Überschrift darin ist eine Stufe, keine Schlagzeile.';
$string['reg_tok_bubbleleading'] = 'Zeilenabstand im Gespräch';
$string['reg_tok_bubbleleading_desc'] = 'Verhältnis von Zeilenhöhe zur Schriftgröße (z. B. 1.6). Größere Werte lockern längere Antworten auf.';
$string['reg_tok_bubbleradius'] = 'Blasenrundung';
$string['reg_tok_bubbleradius_desc'] = 'Eckenradius der Nachrichtenblasen (z. B. 16px).';
$string['reg_tok_bubblesize'] = 'Textgröße im Gespräch';
$string['reg_tok_bubblesize_desc'] = 'Schriftgröße von Fragen und Antworten (z. B. 0.9375rem). Betrifft nur das Gespräch, nicht die Bedienelemente.';
$string['reg_tok_codebg'] = 'Code-Hintergrund';
$string['reg_tok_codebg_desc'] = 'Hintergrund hinter Inline-Code und Codeblöcken.';
$string['reg_tok_errorbg'] = 'Fehler-Hintergrund';
$string['reg_tok_errorbg_desc'] = 'Hintergrundfarbe von Fehlermeldungen.';
$string['reg_tok_errorfg'] = 'Fehlertext';
$string['reg_tok_errorfg_desc'] = 'Textfarbe von Fehlermeldungen.';
$string['reg_tok_errorline'] = 'Fehler-Rahmen';
$string['reg_tok_errorline_desc'] = 'Rahmenfarbe von Fehlermeldungen.';
$string['reg_tok_fabbottom'] = 'Schwebende Schaltfläche – Abstand unten';
$string['reg_tok_fabbottom_desc'] = 'Wie weit die schwebende Schaltfläche vom unteren Rand entfernt ist. Beispiel: „Weiter weg“ wählen, um ein Cookie-Banner zu umgehen.';
$string['reg_tok_fabright'] = 'Schwebende Schaltfläche – Abstand rechts';
$string['reg_tok_fabright_desc'] = 'Wie weit die schwebende Schaltfläche vom rechten Rand entfernt ist.';
$string['reg_tok_focusring'] = 'Tastatur-Fokusring';
$string['reg_tok_focusring_desc'] = 'Das Leuchten um eine Schaltfläche oder ein Feld, wenn es per Tastatur ausgewählt wird. Beispiel: „Dezent“ für einen feinen Ring, „Stark“ für einen kräftigen.';
$string['reg_tok_gap'] = 'Abstände';
$string['reg_tok_gap_desc'] = 'Allgemeiner Abstand zwischen Elementen (z. B. 0.8rem).';
$string['reg_tok_groundedbg'] = 'Quellen-Badge-Hintergrund';
$string['reg_tok_groundedbg_desc'] = 'Hintergrund des Badges, das bei Antworten mit Kursmaterial-Bezug erscheint.';
$string['reg_tok_groundedline'] = 'Quellen-Badge-Rahmen';
$string['reg_tok_groundedline_desc'] = 'Rahmenfarbe des Kursmaterial-Badges.';
$string['reg_tok_headerfg'] = 'Kopfzeilentext & -symbole';
$string['reg_tok_headerfg_desc'] = 'Text- und Symbolfarbe in der Kopfzeile des Tutors.';
$string['reg_tok_ink'] = 'Haupttextfarbe';
$string['reg_tok_ink_desc'] = 'Die primäre Textfarbe im gesamten Tutor.';
$string['reg_tok_line'] = 'Rahmen & Trennlinien';
$string['reg_tok_line_desc'] = 'Farbe von Rahmen, Trennern und feinen Linien.';
$string['reg_tok_muted'] = 'Gedämpfter Text';
$string['reg_tok_muted_desc'] = 'Farbe für sekundären, weniger auffälligen Text.';
$string['reg_tok_mutedsoft'] = 'Gedämpfter Text (weich)';
$string['reg_tok_mutedsoft_desc'] = 'Ein weicherer Ton der sekundären Textfarbe.';
$string['reg_tok_overlay'] = 'Hover-Overlay';
$string['reg_tok_overlay_desc'] = 'Die feine Schattierung, die beim Überfahren von Elementen erscheint. Beispiel: hell auf hellen Designs, ein sanftes Weiß auf dunklen.';
$string['reg_tok_overlaystrong'] = 'Starkes Overlay';
$string['reg_tok_overlaystrong_desc'] = 'Eine stärkere Variante der Hover-Schattierung, für gedrückte Elemente.';
$string['reg_tok_radius'] = 'Eckenrundung';
$string['reg_tok_radius_desc'] = 'Eckenradius von Panel und Karten (z. B. 18px).';
$string['reg_tok_shadowlg'] = 'Großer Schatten';
$string['reg_tok_shadowlg_desc'] = 'Wie tief der große Schatten ist (wenn der Chat über der Seite schwebt).';
$string['reg_tok_shadowmd'] = 'Mittlerer Schatten';
$string['reg_tok_shadowmd_desc'] = 'Wie tief der Standardschatten ist (für Karten und Nachrichtenblasen).';
$string['reg_tok_shadowsm'] = 'Kleiner Schatten';
$string['reg_tok_shadowsm_desc'] = 'Wie tief der kleine, dezente Schatten ist (für kleinere Elemente).';
$string['reg_tok_statusonline'] = 'Online-Anzeige';
$string['reg_tok_statusonline_desc'] = 'Farbe des Online-Statuspunkts des Tutors.';
$string['reg_tok_surface'] = 'Panel-Hintergrund';
$string['reg_tok_surface_desc'] = 'Hintergrundfarbe des Chat-Panels selbst.';
$string['reg_tok_tint'] = 'Dezente Tönung';
$string['reg_tok_tint_desc'] = 'Eine schwache Tönung im Hintergrund einiger Elemente.';
$string['reg_tok_userfg'] = 'Text der Lernenden-Nachricht';
$string['reg_tok_userfg_desc'] = 'Textfarbe in den Nachrichtenblasen der Lernenden.';
$string['reg_tok_z'] = 'Stapelreihenfolge';
$string['reg_tok_z_desc'] = 'Legt fest, ob der Tutor über anderen Seitenelementen schwebt. Beispiel: „Normal“ passt für die meisten Websites; „Höchste“ nur wählen, wenn der Chat hinter einer fixierten Kopfzeile oder einem Menü verschwindet.';
$string['reg_tokenhint'] = 'Ein beliebiger gültiger CSS-Wert für dieses Design-Token. Leer lassen, um den eingebauten Standard zu verwenden.';
$string['reg_welcomemessage'] = 'Begrüßungsnachricht';
$string['reg_welcomemessage_desc'] = 'Einleitende Nachricht oberhalb des Gesprächs.';
$string['reg_windowwidth'] = 'Breite des Chatfensters';
$string['reg_windowwidth_desc'] = 'Wie breit das angedockte Fenster und der Dialog aufgehen. Standard: 380 px / 640 px. Breit: 480 px / 800 px, mit mehr Platz für Tabellen und Code. Sehr breit: 600 px / 960 px. Auf kleinen Bildschirmen wird das Fenster nie breiter als der Bildschirm. Vollbild und Eingebettet bleiben unverändert.';
$string['reggroup_accent'] = 'Akzentfarben';
$string['reggroup_bubbles'] = 'Nachrichtenblasen';
$string['reggroup_conversation'] = 'Anpassung des Tutors';
$string['reggroup_dashboard'] = 'Dashboard-Modus';
$string['reggroup_effects'] = 'Schatten & Effekte';
$string['reggroup_files'] = 'Logo & Avatar';
$string['reggroup_followups'] = 'Angebote unter der Antwort';
$string['reggroup_footer'] = 'Fußzeile';
$string['reggroup_knowledge'] = 'Wissensbasis';
$string['reggroup_launcher'] = 'Start-Schaltfläche';
$string['reggroup_nudging'] = 'Proaktive Hinweise (Pilot)';
$string['reggroup_persona'] = 'Persona & System-Prompt';
$string['reggroup_shape'] = 'Form & Abstände';
$string['reggroup_states'] = 'Zustände & Status';
$string['reggroup_surfaces'] = 'Flächen & Linien';
$string['reggroup_text'] = 'Text';
$string['report_byday'] = 'Fragen pro Tag (letzte 14 Tage)';
$string['report_disabled'] = 'Die Fragen-Analyse ist auf dieser Website deaktiviert. Eine Administratorin oder ein Administrator kann sie in den Einstellungen des eLeDia.ai Tutors aktivieren.';
$string['report_grounded'] = 'Aus Kursmaterialien beantwortet';
$string['report_groundedcol'] = 'Fundiert';
$string['report_hotspots'] = 'Schwerpunkte (letzte 30 Tage)';
$string['report_intro'] = 'Fragen, die Lernende dem Tutor in diesem Kurs gestellt haben. Fragende werden nicht angezeigt: Der Bericht dient dem Erkennen von Verständnisproblemen, nicht der Überwachung Einzelner.';
$string['report_last7'] = 'Letzte 7 Tage';
$string['report_link'] = 'Tutor-Analyse';
$string['report_none'] = 'Noch keine Fragen protokolliert.';
$string['report_question'] = 'Frage';
$string['report_recent'] = 'Neueste Fragen';
$string['report_style'] = 'Stil';
$string['report_title'] = 'eLeDia.ai Tutor — Fragen-Analyse';
$string['report_topic'] = 'Thema / Material';
$string['report_total'] = 'Fragen (gesamt)';
$string['report_when'] = 'Wann';
$string['retry'] = 'Neu versuchen';
$string['selfstudy_action'] = 'Als Selbstlern-Quiz üben';
$string['selfstudy_unavailable'] = 'Selbstlern-Quizzes stehen Ihnen in diesem Kurs nicht zur Verfügung.';
$string['send'] = 'Nachricht senden';
$string['senderyou'] = 'Sie';
$string['setting_allowinsecuretransport'] = 'Unsicheren (HTTP-)Transport erlauben';
$string['setting_allowinsecuretransport_desc'] = 'Erlaubt eine einfache http://-RAG-URL. Dringend abzuraten; nur für die lokale Entwicklung.';
$string['setting_allowllmonly'] = 'Nur-LLM-Modus erlauben';
$string['setting_allowllmonly_desc'] = 'Wenn aktiviert, kann ein Tutor-Block so eingestellt werden, dass er aus dem Allgemeinwissen des Sprachmodells antwortet, ohne die Wissensbasis des Kurses zu durchsuchen; Kurse ohne eingelesene Inhalte greifen automatisch darauf zurück. Wenn deaktiviert, ist dieser Modus nicht wählbar, und in einem Kurs ohne Wissensbasis zeigt der Tutor einen Hinweis "nicht verfügbar". Wo es eine Wissensbasis gibt, sucht der Tutor immer zuerst darin. Findet er nichts Passendes, sagt er das und gibt allgemeine Hinweise; eine solche Antwort ist als "Allgemeine Antwort" gekennzeichnet.';
$string['setting_allowprivatenetwork'] = 'Privaten/internen RAG-Host erlauben';
$string['setting_allowprivatenetwork_desc'] = 'Umgeht die cURL-Sicherheit von Moodle (gesperrte Hosts und erlaubte Ports) ausschließlich für den konfigurierten RAG-Server. Aktivieren Sie dies, wenn der RAG-Server in einem internen Netzwerk oder auf einem lokalen Entwicklungs-Host wie host.docker.internal läuft, dessen private Adresse oder nicht standardmäßiger Port andernfalls blockiert würde. In der Produktion AUS lassen: Es entfernt eine Schutzebene gegen SSRF.';
$string['setting_brandaccent'] = 'Akzentfarbe';
$string['setting_brandaccent_desc'] = 'Die Hauptfarbe für Schaltflächen, Links, die Kopfzeile und die Senden-Schaltfläche. Leer lassen für das standardmäßige Marineblau.';
$string['setting_brandavatar'] = 'Gesprächs-Avatar';
$string['setting_brandavatar_desc'] = 'Der Avatar neben den Nachrichten des Tutors im Gespräch. Ein quadratisches Bild eignet sich am besten. Fällt auf das Tutor-Logo zurück, wenn nicht gesetzt.';
$string['setting_brandbotbubble'] = 'Farbe der Tutor-Sprechblase';
$string['setting_brandbotbubble_desc'] = 'Hintergrundfarbe der Nachrichten-Sprechblasen des Tutors (Assistenten). Leer lassen für die standardmäßige weiße Karte.';
$string['setting_brandbubble'] = 'Farbe der Nutzer-Sprechblase';
$string['setting_brandbubble_desc'] = 'Hintergrundfarbe der eigenen Nachrichten-Sprechblasen der lernenden Person. Leer lassen für das standardmäßige Pfirsich.';
$string['setting_brandfont'] = 'Schriftart';
$string['setting_brandfont_desc'] = 'Optionaler CSS-font-family-Stack für das Widget, z. B. "Inter, sans-serif". Leer lassen, um die Schriftart Ihres Moodle-Themes zu übernehmen.';
$string['setting_brandiconhover'] = 'Hover-Farbe der Kopfzeilen-Symbole';
$string['setting_brandiconhover_desc'] = 'Hover-/Fokus-Hintergrund hinter den Symbol-Schaltflächen der Kopfzeile (Verlauf, neues Gespräch, Datenschutz, Schließen). Leer lassen, um den Wert des Themas zu verwenden.';
$string['setting_brandlaunchlabel'] = 'Beschriftung der Startschaltfläche';
$string['setting_brandlaunchlabel_desc'] = 'Text auf der Schaltfläche, die den Tutor öffnet (Modi angedockt/modal/Vollbild). Leer lassen für den Standard; beim Stil „Schwebende Schaltfläche mit Beschriftung“ steht dann der Name des Tutors darauf.';
$string['setting_brandlogo'] = 'Logo';
$string['setting_brandlogo_desc'] = 'Das Logo/Avatar in der Startschaltfläche und der Chat-Kopfzeile. Ein quadratisches Bild eignet sich am besten. Ersetzt die eingebaute eLeDia.ai-Marke.';
$string['setting_brandsurface'] = 'Gesprächshintergrund';
$string['setting_brandsurface_desc'] = 'Hintergrundton hinter dem Gespräch. Leer lassen für das standardmäßige Hellgrau.';
$string['setting_chatengineconnection'] = 'Verbindung zum Agenten';
$string['setting_chatengineconnection_desc'] = 'Adresse und Authentifizierungs-Token des Agenten, den Webservice für Rückrufe und die Gültigkeit der nutzerbezogenen Moodle-MCP-Tokens stellen Sie in den <a href="{$a}">Einstellungen der KI-Chat-Engine</a> ein. Sie gelten für alle Chat-Flächen der Suite.';
$string['setting_chattoolname'] = 'Name des Chat-Tools';
$string['setting_chattoolname_desc'] = 'Das über tools/call aufgerufene MCP-Tool zur Beantwortung einer Chat-Nachricht. Standard: tutor_chat.';
$string['setting_customcss'] = 'Eigenes CSS';
$string['setting_customcss_desc'] = 'Erweitert. CSS, das jedem Tutor-Widget auf der Website hinzugefügt wird. Sprechen Sie die eigenen Klassen des Widgets an (alle mit <code>.elediaai-chat-</code> beginnend), z. B. <code>.elediaai-chat-bubble { border-radius: 4px; }</code>. Gilt website-weit.';
$string['setting_dailymessagelimit'] = 'Tägliches Nachrichtenlimit';
$string['setting_dailymessagelimit_desc'] = 'Maximale Anzahl an Nachrichten, die eine Person pro Tag an den Tutor senden darf (0 = unbegrenzt). Wird serverseitig vor jedem KI-Aufruf durchgesetzt; Block-Instanzen können das Limit überschreiben, der Zähler gilt jedoch immer pro Person für die gesamte Website.';
$string['setting_defaultdisplaymode'] = 'Standard-Anzeigemodus';
$string['setting_defaultdisplaymode_desc'] = 'Anzeigemodus, der von neuen Block-Instanzen verwendet wird.';
$string['setting_deletetoolname'] = 'Name des Lösch-Tools';
$string['setting_deletetoolname_desc'] = 'Optionales MCP-Tool, das ein Gespräch auf dem RAG-Server löscht, z. B. tutor_delete_conversation. Wenn gesetzt, wird beim Löschen eines Gesprächs in Moodle dieses auch auf dem RAG-Server entfernt. Leer lassen, um nur den lokalen Verweis zu löschen.';
$string['setting_deleteusertoolname'] = 'Name des Tools zur Nutzerdaten-Löschung';
$string['setting_deleteusertoolname_desc'] = 'Optionales MCP-Tool, das ALLE Daten löscht, die der RAG-Server für die authentifizierte Person hält (alle Transkripte und ein etwaiges Langzeitgedächtnis), z. B. tutor_delete_user_data. Wenn gesetzt, wird es bei „Alle meine Daten löschen“-Anfragen dem Tool für einzelne Gespräche vorgezogen und ist auch dann vollständig, wenn Moodle keine Gesprächsreferenzen mehr besitzt. Leer lassen, wenn der Server es nicht unterstützt.';
$string['setting_enablecoursechat'] = 'Kurs-Chat aktivieren';
$string['setting_enablecoursechat_desc'] = 'Erlaubt dem Tutor, Kurskontext zu erhalten und kursspezifische Fragen zu beantworten.';
$string['setting_enableglobalchat'] = 'Globalen Chat aktivieren';
$string['setting_enableglobalchat_desc'] = 'Erlaubt dem Tutor, allgemeine (kursunabhängige) Fragen zu beantworten.';
$string['setting_enablesitewidechat'] = 'Websiteweiter schwebender Tutor';
$string['setting_enablesitewidechat_desc'] = 'Zeigt den schwebenden Tutor außerhalb der Moodle-Blockbereiche. Kurse werden weiterhin durch Hinzufügen des Tutor-Blocks freigeschaltet; danach bleibt der Tutor auf Kurs-Unterseiten und Aktivitäten verfügbar, ohne dass der Chat beim Navigieren verloren geht.';
$string['setting_footermode'] = 'Fußzeile';
$string['setting_footermode_desc'] = 'Was in der kleinen Fußzeile unter dem Eingabefeld angezeigt wird.';
$string['setting_footertext'] = 'Eigener Fußzeilentext';
$string['setting_footertext_desc'] = 'Wird angezeigt, wenn die Fußzeile auf „Eigener Text“ gesetzt ist.';
$string['setting_header_behaviour'] = 'Verhalten und Limits';
$string['setting_header_branding'] = 'Branding';
$string['setting_header_branding_desc'] = 'Passen Sie das Erscheinungsbild des Tutors an Ihre Einrichtung an. Alle Felder sind optional; leer lassen, um das eingebaute eLeDia.ai-Design zu verwenden. Farben und die Beschriftung der Schaltfläche lassen sich auch pro Block-Instanz überschreiben.';
$string['setting_header_chat_activation'] = 'Chat aktivieren';
$string['setting_header_nudging'] = 'Proaktive Hinweise (Pilot)';
$string['setting_header_privacy'] = 'Datenschutz';
$string['setting_header_tutor'] = 'Standard-Tutor (Design & Persona)';
$string['setting_header_tutor_desc'] = 'Die websiteweiten Standardwerte für die Persona und das visuelle Design des Tutors. Jede Einstellung kann über das Kontrollkästchen darunter für die Überschreibung pro Instanz freigegeben werden. Um ein komplettes Erscheinungsbild auf einmal festzulegen, wenden Sie auf der Tutoren-Seite eine Vorlage an.';
$string['setting_historytoolname'] = 'Name des Verlaufs-Tools';
$string['setting_historytoolname_desc'] = 'Optionales MCP-Tool, das frühere Nachrichten eines Gesprächs zurückgibt, z. B. tutor_get_history. Leer lassen, wenn der Server dies nicht unterstützt.';
$string['setting_info_conversation_availability_body'] = 'Globalen Chat, Kurs-Chat und reine LLM-Antworten steuern.';
$string['setting_info_conversation_availability_title'] = 'Verfügbarkeit';
$string['setting_info_conversation_persona_body'] = 'Rolle, Tonfall, Zielgruppe und Begrüßung des Tutors festlegen.';
$string['setting_info_conversation_persona_title'] = 'Persona';
$string['setting_info_conversation_privacy_body'] = 'Datenschutzhinweise und die Nutzerkontrollen pflegen.';
$string['setting_info_conversation_privacy_title'] = 'Datenschutz';
$string['setting_info_design_look_body'] = 'Farben, Flächen, Text, Abstände und Effekte des Tutor-Widgets.';
$string['setting_info_design_look_title'] = 'Look & Feel';
$string['setting_info_design_overrides_body'] = 'Festlegen, welche Werte pro Blockinstanz überschreibbar sind.';
$string['setting_info_design_overrides_title'] = 'Freigaben';
$string['setting_info_design_presets_body'] = 'Komplette Tutor-Designs verwalten, importieren und websiteweit anwenden.';
$string['setting_info_design_presets_title'] = 'Tutoren';
$string['setting_info_technical_connection_body'] = 'RAG-/MCP-Endpunkt, Authentifizierung und Tool-Namen konfigurieren.';
$string['setting_info_technical_connection_title'] = 'Verbindung';
$string['setting_info_technical_limits_body'] = 'Timeouts, Nachrichtenlängen und Nutzungsgrenzen definieren.';
$string['setting_info_technical_limits_title'] = 'Limits';
$string['setting_info_technical_observability_body'] = 'Frageanalyse, Re-Clustering und Protokollierung steuern.';
$string['setting_info_technical_observability_title'] = 'Analyse';
$string['setting_launcherstyle'] = 'Stil der Start-Schaltfläche';
$string['setting_launcherstyle_desc'] = 'Aussehen der Schaltfläche, die den Tutor öffnet (Modi angedockt/modal/Vollbild). Block-Instanzen können dies überschreiben.';
$string['setting_loggingverbosity'] = 'Protokollierungsdetailgrad';
$string['setting_loggingverbosity_desc'] = 'Wie viel der Connector protokolliert. Geheimnisse und vollständige Nachrichteninhalte werden niemals protokolliert.';
$string['setting_maxmessagelength'] = 'Maximale Nachrichtenlänge';
$string['setting_maxmessagelength_desc'] = 'Die längste akzeptierte Nutzernachricht, in Zeichen.';
$string['setting_mcpserviceid'] = 'Externer MCP-Service';
$string['setting_mcpserviceid_desc'] = 'Der externe MCP-Dienst, auf den Nutzertokens beschränkt sind. Wählen Sie einen der im Plugin webservice_elediamcp konfigurierten Dienste.';
$string['setting_memoryoptintoolname'] = 'Name des Gedächtnis-Zustimmungs-Tools';
$string['setting_memoryoptintoolname_desc'] = 'Optionales MCP-Tool, das die Zustimmung zum Langzeitgedächtnis auf dem RAG-Server festhält, z. B. tutor_set_memory_optin. Das Setzen erklärt den Server als gedächtnisfähig: Änderungen der Zustimmung werden sofort übertragen, jede Chat-Nachricht trägt die aktuelle Zustimmung als ltm_enabled, und ein Widerruf weist den Server an, gespeicherte Erinnerungen zu löschen. Leer lassen, solange der Server kein Gedächtnis unterstützt — dann werden keine Zustimmungsdaten übertragen.';
$string['setting_mobileherohome'] = 'Dashboard-Variante in der App';
$string['setting_mobileherohome_desc'] = 'In der Moodle App zeigt der Eintrag des Tutors im Hauptmenü die Dashboard-Variante (Begrüßung und vorgeschlagene Fragen wie auf dem Dashboard) statt der gewohnten Chat-Ansicht. Im Kurs bleibt die Chat-Ansicht wie bisher. Die Dashboard-Variante muss erlaubt sein („Dashboard-Hero-Modus“). Standardmäßig aus.';
$string['setting_nudgeleaddays'] = 'Vorlaufzeit für Fälligkeiten';
$string['setting_nudgeleaddays_desc'] = 'Wie viele Tage vor dem Fälligkeitsdatum einer Aufgabe oder dem Schließen eines Tests der Hinweis „Abgabe naht“ verschickt wird.';
$string['setting_nudgepilot'] = 'Pilot proaktive Hinweise';
$string['setting_nudgepilot_desc'] = 'Standardmäßig aus. Ist er an, können Trainer/innen proaktive Hinweise je Tutor-Instanz in ihrem Kurs einschalten (dort ebenfalls standardmäßig aus). Der Tutor schickt Lernenden dann Hinweise als Mitteilung, wenn eine Aktivität bald fällig ist oder ihre eigene Forenfrage seit zwei Tagen unbeantwortet ist. Die Texte stammen aus Vorlagen, ohne KI; keine Daten verlassen Moodle. Alle können die Hinweise in ihren Mitteilungseinstellungen abstellen.';
$string['setting_nudgeweeklycap'] = 'Hinweise je Person und Woche';
$string['setting_nudgeweeklycap_desc'] = 'Höchstens so viele Hinweise je Person innerhalb von sieben Tagen, über alle Kurse. Je Kurs höchstens ein Hinweis je Anlass innerhalb von sieben Tagen, und derselbe Anlass nie zweimal.';
$string['setting_nudgewindowend'] = 'Versandfenster endet um';
$string['setting_nudgewindowend_desc'] = 'Hinweise werden nur vor dieser Stunde (Serverzeit) und nur an Werktagen verschickt.';
$string['setting_nudgewindowstart'] = 'Versandfenster beginnt um';
$string['setting_nudgewindowstart_desc'] = 'Hinweise werden nur ab dieser Stunde (Serverzeit) und nur an Werktagen verschickt.';
$string['setting_privacyguidelinestext'] = 'Text der Datenschutzhinweise';
$string['setting_privacyguidelinestext_desc'] = 'Einrichtungsspezifischer Text, der im Dialog der Datenschutzhinweise angezeigt wird (auch über die Bestätigung bei der ersten Nutzung verlinkt, falls eingeschaltet). Leer lassen, um den eingebauten Standard zu verwenden. Wenn gesetzt, ersetzt dieser Text die Standard-Informationsabschnitte — einschließlich des Hinweises zur KI-Genauigkeit und der Beschreibungen, was gesendet und gespeichert wird — stellen Sie daher sicher, dass Ihr Text diese abdeckt. Die Opt-in-Einstellung für das Langzeitgedächtnis und die Funktionen zur Datenlöschung bleiben immer verfügbar. Multilang-Filter werden angewendet.';
$string['setting_promptstarters'] = 'Vorgeschlagene Fragen';
$string['setting_promptstarters_desc'] = 'Vorgeschlagene Fragen, die als antippbare Chips unter der Begrüßung angezeigt werden, eine pro Zeile (höchstens 6 werden angezeigt). Block-Instanzen können diese Liste überschreiben; leer lassen, um keine anzuzeigen.';
$string['setting_questionretention'] = 'Aufbewahrung der Fragen';
$string['setting_questionretention_desc'] = 'Wie lange aufgezeichnete Fragen und Antworten aufbewahrt werden, legt der Kern der Suite unter „Fragen und Antworten aufbewahren“ (Standard 90 Tage) in den <a href="{$a}">Einstellungen des KI-Audits</a> fest. Die Fragen-Auswertung des Tutors liest dieselben Einträge.';
$string['setting_ragauthmethod'] = 'RAG-Authentifizierungsmethode';
$string['setting_ragauthmethod_desc'] = 'Wie sich Moodle gegenüber dem RAG-Server authentifiziert. „Bearer“ sendet einen Authorization: Bearer-Header; „Eigener Header“ sendet den Token-Wert unverändert als vollständige Header-Zeile.';
$string['setting_ragauthtoken'] = 'RAG-Authentifizierungstoken';
$string['setting_ragauthtoken_desc'] = 'Der Bearer-Token oder die vollständige Zeile „Header-Name: Wert“ für die Methode mit eigenem Header. Mit dem Site-Verschlüsselungsschlüssel verschlüsselt gespeichert und nur serverseitig entschlüsselt; niemals an den Browser gesendet.';
$string['setting_ragserverurl'] = 'URL des RAG-MCP-Servers';
$string['setting_ragserverurl_desc'] = 'Der MCP-Streamable-HTTP-Endpunkt des RAG-/Tutor-Servers, z. B. https://rag.example.com/mcp. Muss HTTPS sein, sofern unten nicht ausdrücklich unsicherer Transport erlaubt wird.';
$string['setting_ratelimitperminute'] = 'Ratenbegrenzung (Nachrichten pro Minute)';
$string['setting_ratelimitperminute_desc'] = 'Maximale Anzahl von Chat-Nachrichten, die ein einzelner Nutzer pro Minute senden darf. Auf 0 setzen, um zu deaktivieren.';
$string['setting_reclusterfullrun'] = 'Alle 14 Tage alle Fragen neu einordnen';
$string['setting_reclusterfullrun_desc'] = 'Die Themenauswertung ordnet jede Nacht nur neue Fragen ein; eine Frage behält ihr Thema, sobald sie eines hat, damit die Zahlen in den Kurs-Einblicken von Tag zu Tag vergleichbar bleiben. Mit dieser Option werden zusätzlich alle 14 Tage alle Fragen der letzten 30 Tage einmal neu eingeordnet. Das repariert Themen, die mit der Zeit auseinandergelaufen sind (Dubletten, schlechte Erstbezeichnungen); in dieser Nacht können sich die Zahlen aber ändern, ohne dass neue Fragen dazugekommen sind. Standardmäßig aus.';
$string['setting_reclustertoolname'] = 'Name des Recluster-Tools';
$string['setting_reclustertoolname_desc'] = 'Optionales MCP-Tool, das kanonische Themenlabels für Stapel protokollierter Fragen neu ableitet, z. B. tutor_recluster_questions. Wenn gesetzt (und die Fragen-Analyse aktiviert ist), sendet eine nächtliche Aufgabe die Fragen der letzten 30 Tage pro Kurs in Stapeln von bis zu 200 — authentifiziert nur über die RAG-Autorisierung, ohne Nutzer-Token — und aktualisiert die gespeicherten Themen, sodass der Schwerpunkte-Bericht auch bei abweichenden Einzellabels konvergiert. Leer lassen, um das Reclustern zu überspringen.';
$string['setting_requesttimeout'] = 'Anfrage-Timeout (Sekunden)';
$string['setting_requesttimeout_desc'] = 'Maximale Wartezeit auf eine RAG-Antwort, bevor abgebrochen wird.';
$string['setting_requireacknowledgement'] = 'Bestätigung bei der ersten Nutzung verlangen';
$string['setting_requireacknowledgement_desc'] = 'Jede Person bestätigt vor dem ersten Chat-Turn, dass sie die Datenschutzhinweise gelesen hat. Die Bestätigung wird je Person mit Zeitstempel gespeichert und protokolliert. Standardmäßig aus: Die DSGVO (Art. 13) verlangt nur, dass die Hinweise bereitgestellt werden, nicht, dass sie bestätigt werden, und eine Bestätigung vor dem Chat kann als Einwilligung missverstanden werden, auf der die Verarbeitung nicht beruht. Nur einschalten, wenn Ihre Einrichtung eine dokumentierte Kenntnisnahme wünscht, etwa von Nutzungsregeln oder Hinweisen zur KI-Transparenz; der Text der Datenschutzhinweise unten sollte dann sagen, was bestätigt wird.';
$string['setting_section_conversation'] = 'Gespräch & Anzeige';
$string['setting_section_conversation_desc'] = 'Persona, Begrüßung, Antwortstil, Sichtbarkeit und Datenschutzhinweise für die Nutzererfahrung.';
$string['setting_section_design'] = 'Design';
$string['setting_section_design_desc'] = 'Websiteweite Gestaltung des Tutors: Farben, Flächen, Typografie, Launcher, Fußzeile, Logo und eigenes CSS.';
$string['setting_section_technical'] = 'Technische Einstellungen';
$string['setting_section_technical_desc'] = 'Wo die Verbindung zum Agenten eingestellt wird, Fragen-Auswertung und Protokollierung.';
$string['setting_streamingenabled'] = 'Streaming-Antworten aktivieren';
$string['setting_streamingenabled_desc'] = 'Verwendet Streaming (Server-Sent Events), wenn der RAG-Server dies unterstützt. Der Connector verarbeitet gestreamte Antworten transparent.';
$string['setting_theme'] = 'Design-Thema';
$string['setting_theme_desc'] = 'Eine vordefinierte Farbpalette für das Tutor-Widget. Ihre Farbüberschreibungen unten gelten weiterhin zusätzlich zum gewählten Thema. Block-Instanzen können ein anderes Thema wählen.';
$string['setting_tokenlifetime'] = 'Token-Gültigkeitsdauer (Sekunden)';
$string['setting_tokenlifetime_desc'] = 'Wie lange ein bereitgestellter Token gültig bleibt, bevor ein neuer erzeugt wird. Auf 0 setzen für nicht ablaufende Tokens (nicht empfohlen).';
$string['setting_tutor_managehint'] = 'Lieber das gesamte Erscheinungsbild auf einmal festlegen?';
$string['settings_back_to_overview'] = 'Zurück zur Übersicht';
$string['settings_expose_inline_label'] = 'Überschreiben erlauben';
$string['settings_hub_desc'] = 'Wählen Sie zuerst einen Bereich. Die darunterliegende Moodle-Form zeigt dann nur die dazugehörigen Einstellungen; gespeichert wird weiterhin zentral unten auf der Seite.';
$string['settings_hub_title'] = 'Einstellungsbereiche';
$string['settings_hub_topics_label'] = 'Themen im aktuellen Einstellungsbereich';
$string['shell_help_label'] = 'Hilfe zu eLeDia.ai Tutor';
$string['shell_settings_label'] = 'eLeDia.ai Tutor-Konfiguration';
$string['source'] = 'Quelle';
$string['sources'] = 'Quellen';
$string['starter_icon'] = 'Frage {$a}: Symbol';
$string['starter_intent'] = 'Frage {$a}: Absicht';
$string['starter_intent_action'] = 'Moodle-Aktion';
$string['starter_intent_auto'] = 'Entscheidet der Tutor';
$string['starter_intent_knowledge'] = 'Nur Wissensbasis';
$string['starter_label'] = 'Frage {$a}: Beschriftung';
$string['starter_prompt'] = 'Frage {$a}: gesendeter Text';
$string['starters_intro'] = 'Bis zu sechs Fragen, mit denen Lernende beginnen können. Die Beschriftung steht auf der Schaltfläche, der gesendete Text geht an den Tutor; ohne ihn wird die Beschriftung gesendet. Symbole, Absichten und weitere Zeilen finden Sie im Expertenmodus.';
$string['starters_label'] = 'Vorgeschlagene Fragen';
$string['starters_rest'] = 'Weitere vorgeschlagene Fragen (eine je Zeile)';
$string['starters_unsplit'] = 'Die gespeicherten Fragen enthalten Sprachblöcke über mehrere Zeilen; sie bleiben unverändert unter „Weitere vorgeschlagene Fragen“ im Expertenmodus erhalten.';
$string['suite_feature_desc'] = 'Persönlicher KI-Tutor für kontextbezogene Lernbegleitung in Kursen und globalen Lernräumen.';
$string['suite_feature_detail'] = 'Der Tutor unterstützt Lernende mit kursbezogenen Antworten, konfigurierbaren Tutor-Personas, Gesprächsverlauf, Datenschutzhinweisen und optionaler RAG-Verankerung. Er kann als Moodle-Block platziert und über das Tutor-Dashboard verwaltet werden.';
$string['suite_feature_key_1'] = 'Stellt einen lernendenseitigen KI-Tutor-Block mit kontextbezogener Gesprächsunterstützung bereit.';
$string['suite_feature_key_2'] = 'Unterstützt konfigurierbare Persona, Branding, Datenschutzhinweise und Long-Term-Memory-Optionen.';
$string['suite_feature_key_3'] = 'Kann an externe RAG-/MCP-Dienste anbinden, wenn diese separat installierten Plugins verfügbar sind.';
$string['suite_feature_name'] = 'KI-Tutor';
$string['support_back_to_dashboard'] = 'Zurück zum Dashboard';
$string['task_prune_usage'] = 'Abgelaufene Nutzungszählungen des Tutors löschen';
$string['task_recluster_questions'] = 'Themen der Tutor-Fragen neu clustern';
$string['task_send_nudges'] = 'Proaktive Hinweise des Pilots verschicken';
$string['theme_contrast'] = 'Hoher Kontrast';
$string['theme_default'] = 'eLeDia (Standard)';
$string['theme_forest'] = 'Wald (grün)';
$string['theme_hal'] = 'HAL 9000';
$string['theme_midnight'] = 'Mitternacht (dunkel)';
$string['thinking'] = 'Der Tutor denkt nach …';
$string['toolong'] = 'Ihre Nachricht ist zu lang.';
$string['tutor_applied_instance'] = 'Tutor auf die Blockinstanz angewendet.';
$string['tutor_applied_site'] = 'Tutor auf die Website angewendet.';
$string['tutor_apply'] = 'Anwenden';
$string['tutor_applysite'] = 'Auf Website anwenden';
$string['tutor_applysite_confirm'] = 'Diesen Tutor auf die gesamte Website anwenden? Dies ersetzt die aktuellen websiteweiten Design- und Persona-Standards.';
$string['tutor_back_to_library'] = 'Zurück zu Tutoren';
$string['tutor_bundle'] = 'Tutor-Paket (.zip)';
$string['tutor_copysuffix'] = '(Kopie)';
$string['tutor_create_title'] = 'Tutor erstellen';
$string['tutor_custom'] = 'Eigener';
$string['tutor_delete_confirm'] = 'Den Tutor „{$a}“ löschen? Dies kann nicht rückgängig gemacht werden.';
$string['tutor_deleted'] = 'Tutor gelöscht.';
$string['tutor_description'] = 'Beschreibung';
$string['tutor_duplicate'] = 'Duplizieren';
$string['tutor_edit_title'] = 'Tutor „{$a}“ bearbeiten';
$string['tutor_export'] = 'Exportieren';
$string['tutor_import'] = 'Importieren';
$string['tutor_import_help'] = 'Laden Sie ein Tutor-Paket (.zip) hoch, das von dieser oder einer anderen Website exportiert wurde. Unbekannte Einstellungen werden ignoriert.';
$string['tutor_imported'] = 'Tutor importiert.';
$string['tutor_instance'] = 'Instanz';
$string['tutor_instances'] = 'Blockinstanzen';
$string['tutor_location'] = 'Ort';
$string['tutor_name'] = 'Name';
$string['tutor_new'] = 'Tutor erstellen';
$string['tutor_notset'] = '(nicht gesetzt)';
$string['tutor_preset'] = 'Vorlage';
$string['tutor_saved'] = 'Tutor gespeichert.';
$string['tutor_shortname'] = 'Kurzname';
$string['tutor_shortname_help'] = 'Ein stabiler Maschinenname, der in Export-Paketen verwendet wird. Wird einmalig bei der Erstellung des Tutors festgelegt.';
$string['tutor_sitetutors'] = 'Tutoren';
$string['tutor_templates'] = 'Vorlagen';
$string['tutor_type'] = 'Typ';
$string['tutor_untitled'] = 'Unbenannter Tutor';
$string['unavailable_user'] = 'Der Tutor ist derzeit nicht verfügbar. Bitte versuchen Sie es später erneut.';
$string['ungroundedbadge'] = 'Allgemeine Antwort';
$string['ungroundedbadge_title'] = 'Diese Antwort basiert nicht auf der Wissensbasis — prüfen Sie wichtige Fakten nach.';
$string['windowwidth_standard'] = 'Standard';
$string['windowwidth_wide'] = 'Breit';
$string['windowwidth_xwide'] = 'Sehr breit';
