# Entwickler-Dokumentation

## Meta

Dieses Dokument beschreibt, wie das Plugin tatsaechlich implementiert ist.

Quelle der Wahrheit fuer den technischen Ist-Zustand. Begruendete Architektur-Entscheidungen stehen in `00-master.md` (adr01..adr05), das *Was/Warum* in `01-features.md`.

**Dieses Dokument wird zur Laufzeit gelesen.** Die Entwicklerseite (`classes/output/developer_page.php`) zeigt den Abschnitt „Design-System". Diese Ueberschrift nicht umbenennen, die Datei nicht verschieben (`00-master.md` §3). Bis zum 26.11.2026 las auch der Guide-Reiter „Entwicklung" aus dieser Datei; der Wegweiser ist entfallen.

Weitere Dokumente: Datenschutz `privacy.md`, Sicherheit `security.md`, suiteweite Dokumente in `docs/` im Wurzelverzeichnis des Monorepos (`00-master.md` §3). Der umgesetzte Audit-Plan und die Bestandsaufnahme von September 2026 stehen in der Git-Historie; der Ist-Stand ist in diesem Dokument beschrieben, offene Punkte daraus in `04-tasks.md`. Vertraege mit dem RAG-System und der Ingestionpipeline liegen nicht in diesem Plugin, sondern bei `local_elediaai_chatengine` (`docs/rag_server_spec.md`, `docs/contract.md`).

---

# System-Uebersicht

## Architektur

`local_elediaai_core` ist ein Moodle Local Plugin und das Dach („Umbrella") der LernHive-KI-Suite. Es enthaelt **keine** eigene KI-Geschaeftslogik, sondern ist reine Orchestrierung und UI-Mantel: Discovery, Launcher-Platzierung, Feature-Erklaerseiten und Audit. Jede konkrete KI-Aktion laeuft durch `core_ai\manager`.

Hauptebenen:

- **Discovery:** `classes/feature/registry.php` findet pro Request die Funktionen der Schwester-Plugins ueber die `feature_provider`-Konvention.
- **UI-Boundary:** `index.php` und die vier Audit-Seiten rendern in der LernHive Plugin-Shell. Die Suite-Uebersicht nutzt das Moodle-`report`-Layout als full-width entry point und `MODIFIER_WIDE`, damit das dreispaltige Feature-Raster nicht durch den schmalen Standard-Inhaltsbereich begrenzt wird.
- **Launcher:** `classes/hook_callbacks.php` injiziert die Navbar-Pille ueber einen Hook.
- **Audit:** Reportbuilder-Entity-Subclass + System-Report auf den `core_ai`-Tabellen, plus aggregierende Helper-Klassen.
- **Shared Helper:** `classes/local/stale_marker.php` (Stale/Regenerate-Fingerprint), genutzt von mehreren Schwester-Plugins.
- **Shared Context DTOs:** `classes/context/context_item.php` und `classes/context/context_bundle.php` modellieren die erste gemeinsame, resolver-freie Kontext-Schicht fuer Suite-Plugins.
- **Token-Quota:** `classes/local/quota_manager.php` ist die suiteweite Guthaben-Waehrung. Einzige eigene Tabelle: `local_elediaai_core_usage`.
- **Persistenz:** eine eigene Tabelle (`local_elediaai_core_usage`, nur Quota-Zaehler), Plugin-Config (`feature_<id>_enabled`, `audit_*`, `quota_*`) und die Moodle-Core-`core_ai`-Tabellen.

## Installation fuer Entwicklung

Das Repository wird als Moodle-Plugin-Pfad eingebunden:

```bash
export MOODLE_ROOT=/path/to/moodle
ln -s /path/to/ai_suite/public/local/elediaai_core "$MOODLE_ROOT/local/elediaai_core"
cd "$MOODLE_ROOT"
php admin/cli/upgrade.php
```

Die Plugin Shell ist eine Core-eigene Runtime-Komponente unter
`classes/output/`. `local_lernhive` ist keine UI-Abhängigkeit.
Die Suite rendert ihre Seiten daher ohne externe Runtime-Prüfung. Der optionale
Session-Composer-Hook bleibt davon getrennt und wird nur aufgerufen, wenn ein
anderes Plugin ihn bereitstellt.

## Repository-CI-Matrix

`scripts/ci-matrix.php` ist der zentrale Matrix-Katalog fuer das Monorepo. Er
liest die Kompatibilitaet lokaler Plugins direkt aus `version.php`:

- `$plugin->requires` wird gegen den Build der jeweiligen Moodle-Branch
  geprueft. Die Builds stehen in `MOODLE_RELEASES` und sind die `.0`-Releases
  der offiziellen Releaseliste: 4.5.0 = `2024100700`, 5.1.0 = `2025100600`,
  5.2.0 = `2026042000`. Ein Zahlendreher faellt hier nicht auf, sondern
  entfernt still eine Zelle.
- `$plugin->supported` wird als inklusiver Bereich `[minimum, maximum]`
  ausgewertet; ohne Feld gilt die Kompatibilitaet ab `requires` aufwaerts.
- Die Pruefung umfasst Haupt-Plugins und `TEST_EXTRAS`, weil beide im Job
  installiert werden.

Gruppen mit keinem gemeinsamen Supportbereich werden getrennt katalogisiert:
`core-elli` fuehrt die `local_elediaai_core`-Vertragstests mit `mod_elli` auf
Moodle 4.5/5.1, `subscription` prueft `local_elediaai_subscription` ab
Moodle 5.2, und `rag` bleibt wegen `mod_elli` auf 4.5/5.1 begrenzt. Der
Regressionstest `scripts/ci-matrix-test.php` wird im Changes-Job ausgefuehrt
und verifiziert diese unteren und oberen Grenzen vor der Matrixausgabe.

Welche Zweige ein Lauf ueberhaupt anfordert, entscheidet `matrix_request()`
im selben Skript aus `EVENT_NAME` und `MOODLE_INPUT`: Push und Pull-Request
fahren die schnelle Spur gegen den niedrigsten und den hoechsten Zweig,
`schedule` und `workflow_dispatch` die volle Matrix. Diese Auswahl gehoert
bewusst nicht mehr in den Workflow — ein `schedule` liefert keinen
`moodle`-Input, und die dortige Standardverzweigung liess den Nachtlauf auf
die 4.5/5.2-Grenzen zurueckfallen, sodass Moodle 5.1 nachts ungeprueft blieb.
Der Workflow reicht nur noch Event, Input und die geaenderten Dateien durch;
`ci-matrix-test.php` deckt Schedule-, Push- und Dispatch-Auswahl ab.

## Kernkomponenten

| Komponente | Zweck |
| --- | --- |
| `classes/feature/descriptor.php` | Readonly-Value-Object, das eine KI-Funktion beschreibt, inklusive Tier, Install-Status und Key-Features. |
| `classes/feature/feature_provider.php` | Interface, das jedes Sub-Plugin implementiert (`get_descriptors()`). |
| `classes/feature/registry.php` | Discovery, Sichtbarkeit (Capability + Toggle), Reihenfolge, In-Process-Cache. |
| `classes/elediaai_core/feature_provider.php` | Eigene Descriptors der Suite: Audit-Kachel + Roadmap-Stubs (coursegen/translate/tutor). |
| `classes/context/context_item.php` | Readonly-DTO fuer ein einzelnes Kontextstueck mit Typ, Course-/Context-ID, Titel, Text, Metadaten, Sensitivitaet und Truncation-Flag. |
| `classes/context/context_bundle.php` | Readonly-DTO fuer eine geordnete Item-Sammlung mit kombiniertem Text, Summary, Target-Context und stabilem Fingerprint. |
| `classes/content/content_extractor.php` | Lesbarer Text einer **Kursaktivitaet** (Seite, Buch, Datei, Verzeichnis, Lektion). Geteilt von questiongen, h5pauthor, teachertools und coursegen. |
| `classes/content/upload_text_extractor.php` | Lesbarer Text einer **hochgeladenen Datei** (docx, doc, pdf, html, md, txt). PDFs in dieser Reihenfolge (#196): konfiguriertes `pdftotext` (Einstellung `pdftotext_path` oder `$CFG->pathtopdftotext`), mitgeliefertes `vendor/smalot/pdfparser` (liest auch PDFs aus Word und LibreOffice mit eingebetteten Schriften), einfacher Leser für Klartext-Operatoren; jeder Weg, der scheitert oder keinen Text findet, übergibt an den nächsten, es wird nie eine Ausnahme geworfen. Ein Ergebnis zählt nur als Text, wenn es lesbar ist (überwiegend wortartig, kaum Steuerzeichen; #156): Das Bild einer gescannten Seite, das der einfache Leser sonst als Zeichensalat liefert, gilt als leer. Gescannte Seiten bleiben leer (kein OCR). Am 07.09.2026 aus `local_elediaai_questiongen` hierher gezogen, weil der Kursautor denselben Text braucht; dort steht ein BC-Shim. |
| `classes/feature/policy.php` | Premium-Freigaben: `is_allowed(descriptor)`, `allows_feature(id)`, `require_allowed(id)`. |
| `classes/hook_callbacks.php` | Launcher-Injektion (Roboter) ueber `before_standard_top_of_body_html_generation`. Seit 1.5.0 kein `primary_extend`-Callback mehr. |
| `classes/local/feature_switch.php` | Die eine Regel hinter dem Kachel-Schalter (seit 1.5.0): `can_switch()`, `has_switch(descriptor)`, `set(id, bool)` mit Capability-, Existenz- und Schaltbarkeitspruefung und Eintrag ins Config-Log. |
| `classes/external/set_feature_enabled.php` | External Function `local_elediaai_core_set_feature_enabled` (seit 1.5.0), `db/services.php`. |
| `classes/output/feature_grid.php` | Geteilter Renderer fuer Suite-Karten, die Abschnitte nach Zweck und das Suchfeld. |
| `classes/output/section_nav.php` | Suite- und Feature-Section-Navigation (Tab-Renderer). |
| `classes/output/help_document.php` | Bereitet ein `docs/`-Dokument für eine Hilfeseite auf (`read()`, `section()`): Meta-Block und Verweise auf Nachbardokumente fallen, Überschriften rutschen eine Ebene tiefer, und seit 1.4.3 löst `resolve_images()` relative Bildpfade gegen den Ordner des Dokuments in Adressen unter wwwroot auf. Ein Bild, das fehlt, nicht unter dem Webroot liegt, keine Bilddatei ist oder mit `..` den Ordner verlässt, fällt heraus. Genutzt von `doc.php`, der einen Hilfeseite der Suite (seit 1.14.7; vorher die `help.php` von Tutor, KI-Quellen, LiteRAG, MCP und Übersetzung); welche Sprachfassung, entscheidet `local\feature_docs::file_in()`. |
| `classes/local/audit_config.php` | Liest alle audit-bezogenen Plugin-Settings an einer Stelle. |
| `classes/local/audit_page.php` | Geteilte Rendering-Helper fuer die Audit-Seiten (CSS, Metriken, Panels, Aggregate). |
| `classes/local/stale_marker.php` | Gemeinsamer Stale/Regenerate-Fingerprint-Helper (Hash + Vergleich). |
| `classes/local/course_creator.php` | Was jeder Suite-Weg rund um `create_course()` tun muss, wie `course/edit.php`: `creatable_categories()`, `resolve_category()` (einziger erlaubter Bereich, sonst Standardbereich wenn erlaubt, sonst `null` = nachfragen) und `enrol_creator()` (`$CFG->creatornewroleid`). Genutzt von `moodle_create_course` und dem Kursautor (#33, #34, 25.09.2026). **Wer einen Kurs anlegt, geht hier durch** — `create_course()` allein laesst Kursersteller eines Bereichs ohne Zugang zum eigenen Kurs. |
| `classes/local/quota_manager.php` | Per-User-Token-Quota als harte Kreditgrenze: atomare Reservierung, Verbuchung und Freigabe in Stunden-, Tages- und Monatsfenster. |
| `classes/reportbuilder/local/entities/ai_action_audit.php` | Entity-Subclass von `core_ai`-`ai_action_register` mit Praesentationsspalten. |
| `classes/reportbuilder/local/systemreports/audit.php` | Der auf `audit_technical.php` gemountete System-Report. |
| `classes/form/audit_settings.php` | Moodle Form fuer die in-Shell-Audit-Einstellungen. |
| `classes/privacy/provider.php` | Metadata-, Plugin- und Userlist-Provider fuer die Quota-Zaehler; die Audit-Basisdaten bleiben `core_ai`-Hoheit. |
| `lib.php` | `local_elediaai_core_lernhive_session_compose()` als Hook-Provider. |
| `index.php` | KI-Suite-Uebersicht (Karten-Grid mit Icon-Actions); nimmt seit 1.5.0 den POST des Kachel-Schalters entgegen. |
| `styles.css` | Core-eigene Shell, Karten, Tags, Buttons und Action-Icons. |
| `feature.php` | Feature-Erklaerseite pro Descriptor mit wesentlichen Funktionen. |
| `doc.php` | Die eine Hilfeseite der Suite: Nutzerdoku eines Plugins in der Sprache der Person (`?component=`, optional `&id=<kurs>`), siehe „Kachel-Vertrag: Doku-Symbol und Doku-Seite“. Ein `help.php` hat der Kern nicht mehr. |
| `audit.php` | Audit-Uebersicht mit zwei Pfaden (technisch/didaktisch). |
| `audit_technical.php` | Technisches Audit (System-Report + Schnellfilter). |
| `audit_didactic.php` | Didaktisches Audit (aggregierte Support-Kontexte). |
| `audit_settings.php` | In-Shell-Settingseite fuer die Audit-Anzeige. |
| `templates/launcher.mustache` | Icon-Link auf die Suite-Uebersicht. |
| `templates/feature_info.mustache` | Feature-Erklaerkarte. |
| `amd/src/audit_preview.js` | Augen-Icon → Modal-Vorschau fuer Prompt/Antwort/Fehler. |
| `amd/src/feature_filter.js` | Live-Suche des Dashboards (blendet Kacheln und leere Abschnitte aus). |
| `amd/src/feature_switch.js` | Kachel-Schalter ohne Neuladen (seit 1.5.0). |
| `db/services.php` | Registriert `local_elediaai_core_set_feature_enabled` (seit 1.5.0). |
| `db/hooks.php` | Registriert den Launcher-Hook-Callback. |
| `db/access.php` | Leer. Das Plugin fuehrt keine eigene Capability mehr; Audit nutzt die Core-Capability. |
| `db/install.xml` | Einzige eigene Tabelle `local_elediaai_core_usage` (Quota-Zaehler). |
| `settings.php` | Admin-Settingpage `local_elediaai_core_audit` (Spiegel der Audit-Einstellungen). |

## Datenmodell

`local_elediaai_core` legt **drei** eigene Tabellen an. Alles Uebrige liegt in Plugin-Config und in Core-Tabellen:

- **`local_elediaai_core_usage`** (`db/install.xml`) — die Quota-Zaehler, siehe „Token-Quota".
- **`local_elediaai_core_turn`** — Schicht B: eine Zeile je KI-Anfrage der Suite, mit Frage, Antwort, Herkunft der Antwort, Thema, Komponente und Tokenzahlen. **Ohne Nutzerkennung:** an ihrer Stelle steht `askerkey`, ein gesalzenes Pseudonym (`sha256(userid . '|' . Salz)`, Salz einmalig im Upgrade erzeugt). Das ist pseudonym, nicht anonym — es traegt weiter einen Personenbezug, nur keinen aufloesbaren.
- **`local_elediaai_core_action`** — Schicht A: eine Zeile je Werkzeugaufruf des Assistenten, **mit** `userid`, aber ohne Inhalt. Sie beantwortet „in wessen Auftrag hat die KI was getan", und nur das.

Die drei sind nach Lebensdauer und Personenbezug geschnitten, nicht nach Thema: A traegt die Person und die laengste Frist, B den freien Text und die kuerzeste, und der Herkunftsnachweis in `local_aitransparency` ueberlebt beide, weil er nur einen Hash haelt. Jede Frist ist einzeln einstellbar (`action_retentiondays`, `turn_retentiondays`, `usage_retentiondays`); `0` bewahrt unbegrenzt auf. Beim Ablauf wird B geloescht, A dagegen **anonymisiert** — ein Aufsichtsnachweis, der auf Zuruf verschwindet, belegt nichts.

Alle drei sind personenbezogen und zusammen der Grund, warum `classes/privacy/provider.php` kein `null_provider` mehr ist.
- **Plugin-Config** (`mdl_config_plugins`, Komponente `local_elediaai_core`):
  - `feature_<id>_enabled` — Per-Feature-Toggle (`feat07`), Default `1`.
  - `audit_access` — `corecap` (Standard), `teacherowncourses` oder `adminonly`.
  - `audit_anonymize_users` — `0/1`.
  - `audit_show_prompt`, `audit_show_response`, `audit_show_error`, `audit_show_tokens` — je `0/1`, Default `1`.
  - `quota_<bucket>_<window>` — sechs Limits (`student|teacher` × `hour|day|month`), Default `0` = unbegrenzt.
  - `quota_max_completion_tokens` — Obergrenze für die Länge einer Textantwort, Default `4096`, Formular-Minimum `256` (ersetzt `quota_completion_buffer`, #224).
  - `quota_image_cost_256|512|1024` — Defaults `1000` / `2000` / `4000`.
- **Moodle Core `core_ai`-Tabellen** als Source-of-Truth fuer das Audit (siehe unten).

Die Context-DTOs sind bewusst reine In-Memory-Transportobjekte. Sie speichern
nichts selbst und enthalten noch keine Picker-/Resolver-Logik. Schwester-Plugins
koennen daraus einen `context_bundle` bauen, dessen `combinedtext` direkt als
Prompt-Grounding verwendbar ist und dessen `fingerprint` fuer Stale-/Cache-
Vergleiche stabil bleibt.

### Quelle des Audits: `ai_action_register` + Detailtabellen

Moodle 5.x schreibt jede `core_ai`-Aktion automatisch in `ai_action_register` und je nach Aktionstyp in eine Detailtabelle:

- `ai_action_generate_text`
- `ai_action_summarise_text`
- `ai_action_explain_text`

Die Detailtabellen tragen Prompt, generierten Inhalt und Tokenfelder; `core_ai` speichert die Antwort-Tokenzahl als `completiontoken` (Singular). `ai_action_generate_image` trägt zusätzlich die Bildparameter `quality`, `aspectratio` und `numimages`. `ai_action_register` traegt `actionname`, `actionid`, `userid`, `contextid`, `provider`, `model`, `success`, `errormessage`, `timecreated`.

### Versionsgate: Audit nur ab Moodle 5.0

Die `ai_action_register`-Tabelle, die gleichnamige Reportbuilder-Entity und die Capability `moodle/ai:viewaiusagereport` gibt es erst ab Moodle 5.0 (das AI-Subsystem in 4.5 hat weder Tabelle noch Report noch Capability, `ai/db/` ist dort leer). Auf Moodle 4.5 wuerde deshalb jeder Audit-Pfad fatal — die Entity kann ihre fehlende Core-Oberklasse nicht laden, die Queries laufen gegen eine nicht existente Tabelle, und `has_capability('moodle/ai:viewaiusagereport')` wirft eine `coding_exception`. Kritisch: `audit_config::can_view()` wird ueber den geteilten Launcher-Hook (`registry::visible()`) bei jedem eingeloggten Seitenaufbau erreicht, sodass der 4.5-Bruch nicht nur die Audit-Seiten, sondern jede AI-Suite-Seite (und die PHPUnit-Runs aller abhaengigen Plugin-Gruppen) trifft.

`audit_config::feature_available()` (`class_exists(\core_ai\reportbuilder\local\entities\ai_action_register::class)`) ist die zentrale Feature-Erkennung. Alles Audit-Bezogene ist dahinter gegatet: Der Launcher blendet die Audit-Kachel auf < 5.0 aus (`elediaai_core\feature_provider`), `can_view()` gibt dort `false` zurueck (nie die fehlende Capability), die Audit-Seiten rendern eine `render_unavailable_page()`-Hinweisseite statt zu fatalen, und die Audit-Tests (`audit_entity_test`, die Audit-Assertions in `registry_test`) ueberspringen sich. Alle uebrigen Suite-Funktionen bleiben auf 4.5 voll nutzbar. Feature-Detection statt harter Versionsnummer haelt das robust gegen kuenftige Core-Aenderungen.

### Lese-API des Turn-Protokolls: Fragen, Themen, Recluster (`classes/local/insights.php`)

Fremde Plugins lesen `local_elediaai_core_turn` nur ueber `insights` (TD-007). Drei Regeln gelten fuer jede Auswertung dort und sind Vertrag:

- **Eine Frage ist ein beantworteter Chat-Zug:** `actionname = insights::ACTION_CHAT` (`chat_turn`) **und** `success = 1` (#206). Abgelehnte Zuege schreibt die Chat-Engine bewusst mit leerem Prompt und `success = 0` (`chat_service::record_rejection()`); sie bleiben fuer die Diagnose im Protokoll, zaehlen aber in keiner Kennzahl und gehen nie in den Recluster-Stapel. `fetch_for_recluster()` verlangt zusaetzlich einen nicht leeren Prompt (`sql_isnotempty`, die Spalte ist TEXT).
- **Entscheidungszuege sind keine Fragen:** Die Antwort auf eine Bestaetigungskarte (`pendingdecision` gesetzt) protokolliert die Chat-Engine als `insights::ACTION_DECISION` (`chat_decision`, #210). Sie zaehlt fuers Kontingent und erscheint im technischen Audit (Schnellfilter „Chat" nimmt beide Aktionen), aber in keiner Auswertung von `insights`.
- **`insights::TOPIC_NONE` (`__none__`) ist kein Thema (#210).** Der Recluster-Agent vergibt es fuer Begruessungen, Dank, Bestaetigungen, Meta-Fragen und Testeingaben. Es ist ein echtes Label und nicht `NULL`, weil `NULL` „noch nicht eingeordnet" heisst und jede Nacht erneut gesendet wuerde. `gaps()`, `unclear()`, die Nachfass-Zaehlung, `distinct_topics()` und `labels_with_examples()` lassen es weg; `summary()` meldet es als Nebenzahl `notopic`, die Kurs-Einblicke zeigen sie als Zusatz bei „Fragen", das MCP-Werkzeug `moodle_ai_course_insights` als `no_topic_questions`. **Wo ein Label einer Person gezeigt wird, geht es durch `insights::topic_label()`** — das macht aus `__none__` den Sprachstring `insights_topic_none` („Ohne Thema" / „No topic"); so die Themenspalte des technischen Audits. Bestehende `__none__`-Zeilen brauchen deshalb keine Datenmigration.
- **Kurs-Einblicke fuehren zur „KI-Auswertung“ des Tutors (block_elediaai_tutor task53, 1.14.2; zuerst als 1.11.1 im Tutor-Branch, beim Merge von `origin/52` auf 1.14.0 als 1.14.1 und beim dritten Merge auf 1.14.1 als 1.14.2 neu angewendet).** `insights_page::tutor_evaluation_url(int $courseid)` liefert `/blocks/elediaai_tutor/report.php?courseid=…`, wenn der Block installiert ist, die Funktion `tutor` in der Registry an ist und der Kurs irgendwo (Kursseite oder Aktivitaet) einen Tutor-Block hat; sonst `null`. `course_insights.php` setzt dann in der Wegzeile den Link „KI-Auswertung des Tutors“ (`insights_tutorevaluation`, `data-region="tutor-evaluation"`). Additiv: der Kern haengt weiter von keinem Plugin ab, die Pruefung geht ueber `core_component` und `block_instances`. Die Rechte sind dieselben wie die der Kurs-Einblicke (`viewcourseinsights` oder `viewreports`), die Tutor-Seite prueft sie selbst noch einmal.

Fuer den naechtlichen Recluster (`block_elediaai_tutor`, `recluster_service`):

| Methode | Vertrag |
| --- | --- |
| `fetch_for_recluster($courseid, $days, $limit, $offset = 0, $untopiconly = false, $afterid = 0)` | id und Prompt beantworteter Fragen, aelteste zuerst. `$untopiconly` liefert nur Zeilen mit `topic IS NULL` (Variante B: einmal eingeordnet bleibt eingeordnet). `$afterid` blaettert ueber die id — wer jeden Stapel vor dem naechsten beschriftet, wuerde mit dem Versatz Zeilen ueberspringen. |
| `labels_with_examples($courseid, $limit = 100, $examples = 3)` | Die Labels des Kurses als `[{label, count, examples[]}]`, meistgenutzte zuerst, ohne `TOPIC_NONE`; je Label bis zu drei verschiedene juengste Fragen, auf 300 Zeichen gekuerzt. Genau das Format, das `tutor_recluster_questions` als `labels` erwartet. Nur Fragetext, nie Antwort oder Pseudonym. |
| `apply_topics($map, $courseid, $allowedids)` | Unveraendert: schreibt nur ids, die gesendet wurden und zum Kurs gehoeren; `__none__` wird wie jedes Label gespeichert. |

## Datenfluss: KI-Aktion → Audit

Zwei Wege, die sich nicht vereinigen lassen.

**Aus der Suite heraus** (Schicht B):

1. Ein Sub-Plugin ruft `quota_aware_ai_manager::process_action()` oder
   `process_callback()` auf.
2. Der Einstieg reserviert Guthaben, fuehrt aus, verbucht — und schreibt dabei
   eine Zeile nach `local_elediaai_core_turn`. Das Sub-Plugin tut dafuer
   nichts.
3. `audit_technical.php` mountet den System-Report `turns`.

**Aus dem Rest von Moodle** (Moodles eigenes Register):

1. Ein fremdes Plugin ruft `core_ai\manager::process_action()` direkt auf.
2. Moodle Core protokolliert in `ai_action_register` und der passenden
   Detailtabelle.
3. Derselbe Bildschirm mountet daneben den System-Report `audit`; die Entity
   joint die Detailtabellen per `LEFT JOIN` und `COALESCE`, sodass eine
   einzige Spalte fuer jeden Aktionstyp funktioniert. Der Bildjoin wird nur
   aktiviert, wenn Moodle die Tabelle bereitstellt.

**Warum zwei Listen und nicht eine.** Eine Suite-Anfrage steht in beiden
Speichern: der Kern protokolliert sie ebenfalls. Nichts verbindet die beiden
Zeilen zuverlaessig miteinander — `ai_action_register` fuehrt keine Komponente
und `local_elediaai_core_turn` keine `registerid`. Eine Vereinigung wuerde
dieselbe Aktion doppelt zaehlen; getrennt nebeneinander ist die ehrlichere
Darstellung und der Grund, warum die Ueberschriften „Anfragen aus der Suite"
und „Anfragen anderer Plugins" lauten.

**Warum die Komponenten-Auswertung aus B kommt und nicht aus dem Hauptbuch.**
`local_elediaai_core_usage` fuehrt eine `component`-Spalte, was es wie die
naheliegende Quelle aussehen laesst. Sein eindeutiger Index ist aber
`(userid, rolebucket, windowtype, windowstart)` **ohne** Komponente: es gibt
eine Zeile je Person und Fenster, und die Spalte haelt nur fest, welches
Feature zuletzt gebucht hat. `component_usage_test` haelt diese Eigenschaft
fest, damit sie niemand erneut fuer eine Zuordnung haelt.

## Token-Quota (`classes/local/quota_manager.php`)

`quota_manager` ist die gemeinsame Guthaben-Währung der Suite: eine
**harte Kreditgrenze pro Nutzer:in**, die *vor* dem externen Provider-Aufruf
greift. Die Klasse ist final, static-only und hat einen privaten Konstruktor;
sie kennt weder `core_ai` noch einen konkreten Provider und ist deshalb aus
jedem Schwester-Plugin aufrufbar.

### Buckets, Fenster und Limits

- **Buckets:** `BUCKET_STUDENT` / `BUCKET_TEACHER`. `role_bucket()` liefert
  `teacher` für Website-Admins (`is_siteadmin()`, ohne Abfrage) und sobald der
  Nutzer irgendwo eine Rolle mit einem Archetyp aus `TEACHER_ARCHETYPES` hält
  (`editingteacher`, `teacher`, `manager`, `coursecreator`) — sonst `student`.
  Die Rollenprüfung ist eine einzige Abfrage über `role_assignments` und
  `role.archetype`; es gibt keinen Cache, weil der Aufruf einmal je
  Reservierung fällt. Die Prüfung ist bewusst site-weit und nicht
  kurskontext-abhängig, weil die Quota selbst nutzerweit ist.
- **Fenster:** `WINDOW_HOUR`, `WINDOW_DAY`, `WINDOW_MONTH`. `window_start()`
  rastert auf die volle Stunde, den Tagesbeginn bzw. den Monatsersten in der
  Serverzeitzone. Es sind Kalenderfenster, keine gleitenden.
- **Limit:** `get_config('local_elediaai_core', 'quota_<bucket>_<window>')`.
  `0` bedeutet **unbegrenzt** — das Fenster wird dann komplett
  übersprungen, es entsteht auch keine Reservierung. Sind alle sechs Limits
  `0`, ist die Quota faktisch aus.
- **Standardwerte:** `default_limit($bucket, $window)` liefert den Default aus
  `settings.php`: `DEFAULT_STUDENT_DAY_LIMIT` (800000) und
  `DEFAULT_TEACHER_DAY_LIMIT` (2700000) für die Tagesfenster, sonst 0. Moodle
  speichert ihn bei der Installation über `admin_apply_default_settings()`
  (in `install_cli_database()`, also CLI-Installation und PHPUnit-Site) und
  bei `admin/cli/upgrade.php` nur für nie gespeicherte Einstellungen.
  `limit()` liest weiter nur den gespeicherten Wert; eine Installation, die die
  Einstellung schon mit 0 gespeichert hat, bleibt unbegrenzt. Kein
  Upgrade-Schritt.

### Reservieren → Verbuchen → Freigeben

Der Preflight allein reicht nicht: zwei parallele Requests könnten beide
denselben freien Rest sehen und passieren. Deshalb ist der reguläre Pfad
dreistufig, und eine Reservierung zählt sofort gegen das Limit:

1. `reserve($userid, $estimatedtokens, $component): quota_reservation` —
   reserviert
   `max(0, $estimatedtokens) + quota_max_completion_tokens` atomar in **jedem**
   limitierten Fenster und gibt einen Handle mit Betrag, Rollen-Bucket und den
   exakten Startzeitpunkten aller drei Fenster zurück. Schlägt ein Fenster fehl,
   werden die bereits erfolgreichen Fenster wieder freigegeben, bevor die
   Exception weiterfliegt — es bleibt keine halbe Reservierung stehen.
2. `commit($userid, $reservation, $prompttokens, $completiontokens, $component)`
   — bucht die tatsächlich gemessene Nutzung in die beim Reservieren erfassten
   Fenster und gibt die Reservierung im selben UPDATE frei (`reservedtokens`
   wird nie negativ). Fehlt die Zeile, wird sie angelegt; ein Unique-Konflikt
   beim Insert fällt auf ein zweites UPDATE zurück.
3. `release($userid, $reservation)` — der Fehlerpfad. Gibt die Reservierung in
   den ursprünglichen Fenstern und im ursprünglichen Rollen-Bucket frei, ohne
   Nutzung zu verbuchen.

Atomarität kommt aus `\core\lock\lock_config` (Lock-Typ
`local_elediaai_core_quota`, ein Lock pro `userid/bucket/window`, 5 s Timeout).
Nur die Read-check-write-Sequenz der Reservierung läuft unter dem Lock;
`commit()`/`release()` sind reine relative UPDATEs und brauchen keinen. Ist der
Lock nicht zu bekommen, wirft die Klasse `error_quota_unavailable` — Requests
laufen im Zweifel **nicht** ungezählt durch.

Konsumenten müssen denselben `quota_reservation`-Handle vom Preflight bis zum
Erfolgs- oder Fehlerpfad weiterreichen. Dadurch bleibt die Zuordnung auch dann
korrekt, wenn ein Request eine Stunden-, Tages- oder Monatsgrenze überschreitet
oder sich der Rollen-Bucket zwischenzeitlich ändert.

### Public API

| Methode | Zweck |
| --- | --- |
| `reserve(int $userid, int $estimatedtokens, string $component): quota_reservation` | Prompt-Schätzung + Obergrenze der Antwortlänge (`quota_max_completion_tokens`) atomar reservieren und ursprüngliche Fenster festhalten. |
| `reserve_for_action(int $userid, string $actiontype, array $params, string $component, int $estimatedtokens = 0): quota_reservation` | Wie `reserve()`, aber mit aktionsspezifischem Preis (Bilder). |
| `commit(int $userid, quota_reservation\|int $reservation, int $prompttokens, int $completiontokens, string $component, bool $countrequest = true): void` | Gemessene Nutzung in den ursprünglichen Fenstern verbuchen und Reservierung auflösen. Mit `$countrequest = false` (seit 1.14.6, ai_suite#225) ohne `requestcount` zu erhöhen. |
| `commit_action(int $userid, quota_reservation\|int $reservation, string $actiontype, array $actualparams, int $prompttokens, int $completiontokens, string $component): void` | Verbuchen mit vom Provider bestätigten Aktionsparametern. |
| `release(int $userid, quota_reservation\|int $reservation): void` | Reservierung in den ursprünglichen Fenstern ohne Verbuchung freigeben. |
| `assert_can_request(int $userid, int $estimatedtokens = 0): void` | Nicht-mutierender Preflight; wirft `error_quota_token_exceeded`. |
| `assert_can_request_for_action(int $userid, string $actiontype, array $params = [], int $estimatedtokens = 0): void` | Preflight mit Aktionspreis. |
| `action_cost(string $actiontype, array $params = [], int $estimatedtokens = 0): int` | Token-äquivalenter Preis einer Aktion. |
| `record_usage(int $userid, ?int $prompttokens, ?int $completiontokens, string $component, bool $countrequest = true): void` | Rückwärtskompatible Verbuchung ohne Reservierung (= `commit()` mit `$reservedtokens = 0`). `countrequest: false` bucht Tokens, die keine Anfrage der Person sind (Hintergrundverbrauch des Agenten). |
| `used_tokens(int $userid, string $bucket, string $window): int` | Verbuchte `totaltokens` im aktuellen Fenster (**ohne** offene Reservierungen). |
| `estimate_tokens(string $text): int` | Grobe Schätzung `ceil(strlen / 4)` für Systeme ohne Usage-Werte. |
| `role_bucket(int $userid): string` | `student` oder `teacher` (Admins und Archetypen aus `TEACHER_ARCHETYPES`). |
| `default_limit(string $bucket, string $window): int` | Standardwert einer Limit-Einstellung für Neuinstallationen. |
| `prune(int $days = self::RETENTION_DAYS): int` | Löscht Zeilen mit `windowstart` älter als `$days` (Default 90) und gibt die Anzahl zurück. |
| `delete_for_user(int $userid): int` | Löscht alle Zähler eines Nutzers und gibt die Anzahl zurück. |

`assert_can_request()` ist der Alt-Pfad für Aufrufer ohne Reservierungslogik
(z. B. `block_elediaai_tutor\local\token_quota::assert_can_request()`). Er
verwendet dieselbe Formel, sieht aber offene Reservierungen anderer Requests
nicht — er ist eine Anzeige, keine Garantie. Neuer Code nutzt `reserve()`.

### Tabelle `local_elediaai_core_usage`

Eine Zeile pro `(userid, rolebucket, windowtype, windowstart)`, erzwungen durch
den Unique-Index `userwindow_uix`; `windowstart_ix` bedient `prune()`.

| Feld | Bedeutung |
| --- | --- |
| `userid`, `rolebucket`, `windowtype`, `windowstart` | Fenster-Schlüssel. |
| `prompttokens`, `completiontokens`, `totaltokens` | Verbuchte Nutzung. `totaltokens` ist die Größe, gegen die das Limit prüft. |
| `reservedtokens` | Offene, noch nicht verbuchte Reservierungen. Limitprüfung rechnet `totaltokens + reservedtokens`. |
| `requestcount` | Anzahl `commit()`-Aufrufe im Fenster, die als Anfrage zählen (`countrequest`, Standard ja). Wird nicht begrenzt, nur exportiert. |
| `component` | Zuletzt schreibende Komponente (Diagnose, keine Abrechnungsdimension). |

Es werden **keine** Prompts oder Antworten gespeichert, nur Zähler.
`classes/privacy/provider.php` exportiert und löscht diese Zeilen im
System-Kontext (`delete_data_for_user`, `delete_data_for_users`,
`delete_data_for_all_users_in_context`, `get_users_in_context`).

**Bekannte Lücke:** `prune()` ist implementiert und getestet, aber an keinen
Scheduled Task gebunden (`db/tasks.php` existiert nicht). Die 90-Tage-Retention
gilt heute nur, wenn ein Aufrufer `prune()` selbst anstößt. Wer die Retention
zusagt, muss vorher den Task nachziehen.

### Quota-Contract für Bildaktionen

Bilder nutzen dieselbe Währung wie Text, damit bestehende Limits unverändert
bleiben:

- `action_cost('generate_image', ['size' => '1024x1024', 'numimages' => 2])` berechnet die token-äquivalente Reservierung.
- `reserve_for_action($userid, $actiontype, $params, $component)` prüft und reserviert atomar vor `process_action()`.
- `commit_action($userid, $reserved, 'generate_image', $actualparams, 0, 0, $component)` verbucht den tatsächlich bestätigten Bildpreis; `release()` bleibt der Fehlerpfad.
- Für Textaktionen bleiben `reserve()`, `assert_can_request()` und `commit()` unverändert.

Der Schwester-Processor muss `size` (alternativ `quality`) und `numimages` im
Parameterarray übergeben. Die Preisstufen sind als `quota_image_cost_256`,
`quota_image_cost_512` und `quota_image_cost_1024` konfigurierbar; unbekannte Größen
werden sicher auf die 1024px-Stufe gerundet. Fehlt `size`, wird `quality`
(`low`/`medium`/sonst) auf 256/512/1024 px abgebildet.

Aufrufer im Repo: `aiprovider_eledia` (Text + Bild),
`block_elediaai_tutor\local\token_quota` (Fassade für den Chat) und
`local_elediaai_core\local\audit_page` (rechnet Bildguthaben für die
Audit-Summen nach).

## LLM-Session-Composer — **entfernt am 05.09.2026**

Er beantwortete den Hook `lernhive_session_compose`, den nur `local_lernhive`
aufgerufen haette. Dieses Plugin gehoert nicht zur Suite und existiert nicht,
also ist die Funktion nie gelaufen. Siehe `01-features.md` feat13.

Damit loest die Suite **von sich aus gar keine** KI-Aktion mehr aus: jede
verbliebene geht von einer Eingabe aus.


## Die Vertraege der Suite

Ein Suite-Plugin spricht ueber sieben Schnittstellen mit dem Kern und seinen
Nachbarn. Fuenf sind Konventionen ueber Klassennamen — es gibt keine
Registrierungstabelle, keinen Install-Hook und nichts, was beim Deinstallieren
zurueckbleibt. Installieren genuegt, Deinstallieren auch. Zwei sind Aufrufe:
etwas, das ein Plugin benutzt, statt etwas, das es bereitstellt.

| Vertrag | Wo | Wofuer | Provider im Repo |
| --- | --- | --- | --- |
| **Anmelden** | `\<component>\elediaai_core\feature_provider` | Die Kachel auf dem Dashboard | 23 |
| **Zustand melden** | `\<component>\elediaai_core\health_provider` | Die Zeile im Zustandsbericht | 6 |
| **Chat anbieten** | `\<component>\chatengine\placement` | Eine Oberflaeche, auf der ein Chat laeuft | 3 |
| **Premium freischalten** | `\<component>\elediaai_core_policy\policy_provider` | Zugang zu Premium-Features | 1 |
| **KI aufrufen** | `local_elediaai_core\quota_aware_ai_manager` | Guthaben und Audit | *Aufruf, kein Provider* |
| **Aussehen** | `local_elediaai_core\output\plugin_page` + `plugin_shell` | Die gemeinsame Seitenhuelle | *Aufruf, kein Provider* |

Die Zahlen sind Dateien im Repo, Stand 08.09.2026, und altern:

```bash
find public -path '*/classes/elediaai_core/feature_provider.php' | wc -l
find public -path '*/classes/elediaai_core/health_provider.php' | wc -l
```

Sie sind hoeher als die Zahl der Kacheln: `mod_aichat` etwa liefert bewusst
einen Provider, der nichts zurueckgibt — seine Kachel kommt vom Block.

**Alle Provider liegen im selben Namensraum je Komponente**, deshalb
filtert jede Registry nach dem Klassennamen und nicht nur nach dem
implementierten Interface. Ohne das meldet die Feature-Registry den
`health_provider` desselben Plugins als kaputten Feature-Provider — eine
Fehlermeldung ueber Code, der in Ordnung ist. Das ist genau einmal passiert,
und der Filter sitzt seitdem in `registry::collect()`, **nicht** in
`collect_providers()`: dort speisen die Tests anonyme Attrappen ein, deren
Name auf nichts endet, und ein Filter haette die Pruefung der
Ausfallsicherheit stillgelegt.

Die meisten sind optional in dem Sinn, dass ein Plugin ohne sie laeuft — es ist
dann nur nicht im Index oder sieht anders aus. Der Aufruf der KI ist es nicht:
wer ihn umgeht, verbraucht Guthaben ohne es zu buchen.

### Optional heisst nicht unauffaellig

Die optionalen Vertraege haben eine gemeinsame Eigenschaft, die sie
gefaehrlicher macht als eine harte Abhaengigkeit: **sie scheitern lautlos.**
Wer im `descriptor` `imagename` weglaesst, bekommt keinen
Fehler — die Kachel faellt auf `render_image_fallback()` zurueck und zeigt den
blossen Symbolkreis. Beides sieht aus wie Absicht.

`format_elediaai` ist damit angetreten: Feature-Provider ja, `imagename` nein.
Auf dem Dashboard war es die einzige Kachel ohne Zeichnung — und gemeldet hat
das nicht die CI, sondern ein Mensch, der hingesehen hat.

Deshalb prueft ein neues Plugin seine eigenen Vertraege in seinen eigenen
Tests, nicht der Kern die aller anderen: eine Pruefung in `local_elediaai_core`
sieht in der CI nur die Plugins, die in diesem Job gemountet sind. Das Muster
steht in `format_elediaai/tests/feature_provider_test.php` — zwei
Zusicherungen, die genau die stillen Faelle abdecken:

- `imagename` ist nicht `null`, und die Datei ist unter
  `<component>/pix/<name>.svg` lesbar.
- `lucide_icon::render($icon)` gibt nicht die leere Zeichenkette zurueck (ein
  unbekannter Name malt nichts und sagt nichts).

### 1. Anmelden — `feature_provider`

Siehe „Feature-Discovery" unten fuer die Mechanik. Was ein Plugin liefert, ist
ein `descriptor` je Feature.

### 3. Zustand melden — `health_provider`

```php
namespace local_meinplugin\elediaai_core;

use local_elediaai_core\health\check;
use local_elediaai_core\health\health_provider as health_provider_contract;

final class health_provider implements health_provider_contract {
    public static function get_checks(): array {
        if (!class_exists(check::class)) {
            return [];   // Kern nicht installiert.
        }

        return [
            new check(
                id: 'backend',
                component: 'local_meinplugin',
                label: get_string('health_backend', 'local_meinplugin'),
                status: check::STATUS_OK,   // OK | UNCONFIGURED | WARNING | ERROR | DISABLED
                detail: get_string('health_backend_ok', 'local_meinplugin'),
                actionurl: new moodle_url('/admin/settings.php', ['section' => 'local_meinplugin']),
                actionlabel: get_string('settings'),
            ),
        ];
    }
}
```

Der Bericht steht unter `/local/elediaai_core/health.php`, als Reiter
„Zustand" neben dem Audit auf der Suite-Leiste und als Querverweis in der
Infrastruktur-Leiste. Wie der Reiter aussieht, sagt
`section_nav::health_item()` — einmal, fuer alle drei Leisten. Drei Dinge, die diesen Vertrag von den anderen
unterscheiden:

- **Er darf langsam sein.** `feature_provider` und `guide_provider` laufen bei
  jedem Seitenaufruf und duerfen kein Backend fragen. Dieser laeuft auf einer
  Seite, die jemand absichtlich geoeffnet hat, und *soll* fragen. Eigene
  Zeitgrenzen setzen; ein nicht erreichbares Backend ist eine Meldung mit
  `STATUS_ERROR`, keine Ausnahme.
- **Fuenf Zustaende, und die Unterscheidung ist der Zweck.** „Nicht
  eingerichtet" ist eine Aufgabe, „abgeschaltet" eine Entscheidung, „gestoert"
  ein Alarm. Nur `ERROR` und `WARNING` gelten als handlungsbeduerftig
  (`check::needs_attention()`). Wer alles auf „gestoert" abbildet, bekommt eine
  Seite, die immer rot ist und die deshalb niemand mehr liest.
- **Nur ueber sich selbst berichten.** Der Kern fragt bewusst niemanden aus:
  ob ein Aufnahmeziel antwortet, weiss `local_elediaai_sources`, und niemand
  sonst kann es wissen, ohne in dessen Innereien zu greifen. Genau das tat die
  frueher zustaendige Seite in `block_elediaai_tutor`.

Ein Provider, der wirft, kostet sich selbst: sein Scheitern wird zu einer
eigenen Meldung, die uebrigen Berichte bleiben stehen. Nichts wird
zwischengespeichert — ein Bericht aus dem Cache ist kein Bericht.

### 4. Chat anbieten — `chatengine\placement`

```php
namespace mod_meinchat\chatengine;

use local_elediaai_chatengine\placement\placement as placement_contract;

final class placement implements placement_contract {
    // Wo der Chat erscheint, wer ihn benutzen darf, in welcher Stimme er
    // antwortet. Die Engine fuehrt den Turn aus, die Placement entscheidet
    // den Rahmen.
}
```

Eine Placement ist eine Oberflaeche, auf der ein Chat laeuft — ein Block, eine
Aktivitaet. Sie besitzt den Ort, die Berechtigung und die Persona; die Engine
besitzt den Turn, das Guthaben und das Audit. Umgesetzt von
`block_elediaai_tutor`, `mod_aichat` und `mod_elli`.

**Seit 20.09.2026 gehoert `knowledge_scope(int $instanceid): string` dazu** —
die Kursbereiche und Kurse, aus denen diese Flaeche antworten darf, als
gespeicherte Auswahl im Format von
`local_elediaai_chatengine\local\knowledge_scope` (`cat:12,course:7`). Eine
Flaeche ohne solche Einstellung gibt den leeren String zurueck; das ist kein
Sonderfall, sondern die Vorgabe.

Der Wert ist ein **Wunsch, keine Berechtigung**. Die Engine schneidet damit
ein und weitet nie: gesucht wird in der Auswahl **geschnitten mit** den
Einschreibungen der fragenden Person **und** mit dem, was indexiert ist. Eine
Flaeche ohne Kurs — etwa das Dashboard — ignoriert die Auswahl und sucht in
allen Kursen der Person; sie gehoert der Person, nicht einem Kurs
(Betreiberentscheidung 20.09.2026). Die aufgeloeste Menge geht als
kommagetrennte Liste im Argument `course_id` an das Backend; der Kontrakt
dazu steht in `local_elediaai_chatengine/docs/rag_server_spec.md`, Abschnitt
A.1 und „Entitlement".

Wer eine eigene Placement mitbringt, muss die Methode implementieren — das
Interface verlangt sie, ein Plugin ohne sie laedt nicht mehr.

**Fehler sieht die Person so, wie das Backend sie meint (seit 14.10.2026,
#39).** Eine fachliche Abweisung des Agenten (Fehlerkatalog, Teil D der
Spezifikation) kommt als `adapter\backend_refusal` mit der Nutzermeldung des
Agenten: `error_backend_refused` (Wiederholen hilft nicht) oder
`error_backend_busy` (hilft spaeter). Ob das Panel „Erneut versuchen" anbietet,
entscheidet es am Fehlercode (`NO_RETRY` in `amd/src/chat_panel.js`), beim
Stream wie beim gepufferten Aufruf. Eine Placement, die selbst ablehnt, wirft
dafuer einen eigenen Code; soll dort kein Wiederholen-Knopf erscheinen, gehoert
der Code in diese Liste (heute: Einwilligung fehlt, Kurs- bzw. globaler Chat aus,
ungueltiger Kontext).

**KI-Kennzeichnung (#52).** `chat_service::send()` liefert `aigenerated`; das
Panel setzt daraus `data-ai-generated`/`data-ai-system` am Nachrichten-Element
und einen Screenreader-Satz. Eine Placement mit eigenem Sende-Endpunkt muss das
Feld durchreichen und in `execute_returns()` erklaeren, sonst fehlt die
Kennzeichnung im gepufferten Pfad (Stand 14.10.: offen bei `mod_elli`).

**Abgewiesene Durchgaenge werden protokolliert (#37).** `chat_service::send()`
schreibt bei jeder Ablehnung eine Zeile ins Turn-Protokoll (`success = 0`,
`errorcode` als `<Komponente>:<Code>` bzw. `backend:<Code>`, ohne Frage und
Antwort). Lehnt eine Placement ab, **bevor** sie die Engine ruft — der Tutor
prueft die Oberflaeche in seinem eigenen Endpunkt —, ruft sie dafuer
`chat_service::record_rejection()` selbst auf, und zwar nur am gepufferten
Endpunkt: Ein so abgelehnter Stream faellt auf ihn zurueck.

Die Engine bucht ueber `quota_aware_ai_manager::process_callback()` und
schreibt ihr Audit ueber
`local_elediaai_core\local\audit_recorder::record_without_user()` — **ohne
Nutzerkennung**, so vom Betreiber entschieden: Prompt, Antwort, Ort und Zeit
werden erfasst, wer gefragt hat nicht.

### 5. Premium freischalten — `policy_provider`

```php
namespace local_meinplugin_premium\elediaai_core_policy;

use local_elediaai_core\feature\policy_provider as policy_provider_contract;

final class policy_provider implements policy_provider_contract {
    // Sagt, ob ein Feature mit tier::PREMIUM benutzt werden darf.
}
```

Ein Descriptor mit `tier: tier::PREMIUM` bleibt unsichtbar, solange kein
Provider ihn freigibt. `local_elediaai_tutor_premium` setzt das um: eine
Checkbox je Premium-Descriptor in seinen Einstellungen, **standardmaessig
aus**. Installieren allein schaltet nichts frei.

**Das Add-on ist die Lizenzstelle der Suite, kein Feature unter Feature**
(seit 07.09.2026). Sein `policy_provider` antwortete zuvor nur fuer
Descriptoren der **eigenen** Komponente und gab fuer alle anderen `false`
zurueck. Da es der einzige Provider der Suite ist, war eine Premium-Funktion
in einem anderen Plugin damit dauerhaft ungrantbar — der Schalter existierte
nirgends. Der Schluessel bleibt `grant_<id>`: Descriptor-IDs sind suiteweit
eindeutig (die Registry schluesselt ihr Ergebnis danach), ein
Komponenten-Praefix ist unnoetig, und die bereits gespeicherten Freigaben
gelten weiter.

**Zwei verschiedene Fragen, zwei verschiedene Pruefungen.** Eine Capability
sagt, *wer* darf; ein Grant sagt, ob die Website *ueberhaupt* darf. Beides
gehoert an jede Flaeche eines Premium-Features:

```php
use local_elediaai_core\feature\policy;

require_login();
require_capability('moodle/site:config', $context);   // wer
policy::require_allowed('coursegen');                 // ob die Website
```

`allows_feature(string $id): bool` fuer den weichen Fall (eine Kachel
weglassen, ein Werkzeug nicht in den Katalog stellen),
`require_allowed(string $id): void` fuer die harte Grenze. **Eine unbekannte
Descriptor-ID gilt als nicht erlaubt** — ein Premium-Feature, dessen
Descriptor fehlt, ist dadurch nicht frei.

**Beigesteuerte MCP-Werkzeuge muessen selbst pruefen.**
`webservice_elediamcp` laesst Werkzeuge aus fremden Plugins bewusst am
Premium-Gate des Servers vorbei („die Website hat sie ja selbst
installiert"). Wer ein Premium-Feature per `<component>_elediamcp_tools()`
beisteuert, prueft deshalb zweimal selbst: beim Zurueckgeben des Katalogs und
in `execute()`. Ein Werkzeug, das im Katalog fehlt, kann ein Agent nicht
raten; eines, das trotz geschlossenem Gate ausfuehrt, waere ein Lizenzloch.

**Ein Werkzeug darf nicht warten.** Agenten brechen einen Werkzeugaufruf nach
wenigen Sekunden ab -- der eLeDia.ai-Agent nach **zehn**. Wer ein
Sprachmodell im Aufruf befragt, ist darueber: der Kursautor brauchte fuer
seine Gliederung zwoelf Sekunden, Moodle antwortete mit `HTTP 200`, und der
Agent hatte laengst aufgegeben (`MoodleCallbackError: Moodle callback timed
out`). Ergebnis am 08.09.2026: zwei fertige Gliederungen in der Datenbank,
zwei Fehlermeldungen beim Nutzer, kein Kurs. Im Zugriffsprotokoll sieht so
ein Fall aus wie lauter Erfolge.

Deshalb: **jeder Aufruf kehrt sofort zurueck.** Lange Arbeit wird als
`adhoc_task` eingereiht, der Aufruf gibt eine Kennung zurueck, und ein
zweites, lesendes Werkzeug liefert den Fortschritt und am Ende das Ergebnis.
Der Web-Weg des Kursautors machte das von Anfang an richtig; nur sein
MCP-Werkzeug war die Ausnahme. Wer das Ergebnis der langen Arbeit braucht,
holt es aus dem Statuswerkzeug -- also muss dieses es auch herausgeben, sonst
ist die Kette unterbrochen.

Dazu gehoert, dass das Werkzeug **sagt, wie lange es dauert**. Ein Agent
fragt sonst ein paar Sekunden lang ab und gibt auf -- am 08.09.2026 vier
Abfragen in vier Sekunden, waehrend die Arbeit drei Minuten brauchte, weil
sie am Cron-Takt haengt. Die Antwort des Statuswerkzeugs nennt deshalb die
uebliche Dauer und sagt ausdruecklich, der Lehrkraft Bescheid zu geben statt
stumm aufzuhoeren.

**Ein Werkzeug verlangt kein Vokabular, das der Nutzer nicht hat.** Eine
Lehrkraft sagt „ein Kurs zur Bruchrechnung fuer die 6. Klasse", nicht
`targetgroup=secondary1, level=6, recipe=activating`. Wo ein Schema
Aufzaehlungen braucht, ist das die Aufgabe des **Agenten**, nicht des
Menschen -- also gehoert die Zuordnung von Alltagssprache auf die Schluessel
in die `description`, mit Beispielen („Azubis" -> `vocational`/`training`).
Und was sich sinnvoll ableiten laesst, wird abgeleitet statt verlangt: der
Kursautor waehlt den Nachweis nach der Anspruchsstufe des Lernziels, wenn
niemand einen nennt. Pflichtfelder sind nur die, die wirklich niemand
erraten kann. Abgeleitetes bleibt sichtbar -- es steht in der Gliederung, die
die Lehrkraft ohnehin bestaetigt.

### 6. KI aufrufen — `quota_aware_ai_manager`

**Nie direkt an Moodles `manager::process_action()`.** Der Aufruf funktioniert
dann tadellos — die Antwort kommt ja —, er zaehlt nur gegen kein Guthaben und
steht in keinem Suite-Audit. Vier Plugins taten das monatelang, ohne dass es
jemandem auffiel; ein Test in `local_elediaai_core` prueft es seitdem.

```php
use local_elediaai_core\local\quota_manager;
use local_elediaai_core\quota_aware_ai_manager;

$action = new generate_text($contextid, $userid, $prompt);
$response = quota_aware_ai_manager::process_action(
    $action,
    'local_meinplugin',                        // Frankenstyle, fuer die Buchung
    quota_manager::estimate_tokens($prompt),   // konservative Schaetzung
);
```

Der Einstieg reserviert vorher, verbucht bei Erfolg mit den echten Tokenzahlen
und gibt bei Misserfolg wieder frei. **Und er protokolliert.** Der Engpass ist
seit dem 19.09.2026 nicht nur die Guthabenstelle, sondern auch die
Protokollstelle: dieselbe Buchung schreibt eine Zeile nach
`local_elediaai_core_turn`. Deshalb kann das Audit sagen, welches Feature was
verbraucht hat — eine Frage, die Moodles Register nicht beantworten kann, weil
es keine Komponente fuehrt.

Wer einen eigenen Aufruf protokollieren will, ohne den Engpass zu benutzen,
ruft `turn_recorder::record()` direkt; es gibt die id der geschriebenen Zeile
zurueck und wirft nie in den Aufrufer. Ein fehlendes Protokoll darf keine
KI-Antwort verhindern.

Zwei Sonderfaelle:

- **`process_callback()`** ist fuer Aufrufe, die nicht ueber `core_ai` laufen:
  reservieren, eigenen Transport ausfuehren, verbuchen. Einziger Aufrufer ist
  die Chat-Engine. Ihre Turns landen in derselben Schicht B wie alle anderen —
  ohne Nutzerkennung, mit dem Pseudonym an deren Stelle, so vom Betreiber
  entschieden. Bis zum 19.09.2026 schrieb sie stattdessen ueber einen eigenen
  Recorder in Moodles Kernregister; die Zeilen von damals liegen dort noch und
  bleiben lesbar.
- **`require_text_provider()`-Muster:** die Frage, *ob* ein Anbieter da ist,
  geht weiter direkt an Moodles Manager. Das ist kein Aufruf und verbraucht
  nichts.

Wer den Kern so aufruft, braucht ihn als **harte Abhaengigkeit** in seiner
`version.php`. Fuer die optionalen Vertraege genuegt eine weiche Pruefung
(`class_exists` / `interface_exists`).

### 7. Aussehen — die gemeinsame Seitenhuelle

```php
use local_elediaai_core\output\plugin_page;
use local_elediaai_core\output\plugin_shell;

echo $OUTPUT->header();
plugin_page::open([
    'name' => get_string('shell_name', 'local_elediaai_core'),
    'tagline' => get_string('pluginname', 'local_meinplugin'),
    'subtitle' => '…',
    'homeurl' => (new moodle_url('/local/elediaai_core/index.php'))->out(false),
    'sectionnav' => section_nav::render_for_feature('meinfeature', section_nav::FEATURE_OVERVIEW),
] + plugin_shell::action_slots('local_meinplugin', $cansiteconfig, $settingsurl),
    plugin_page::MODIFIER_DEFAULT);   // DEFAULT | READING | WIDE
plugin_shell::content_open();
// … Inhalt …
plugin_shell::content_close();
plugin_page::close();
echo $OUTPUT->footer();
```

`action_slots()` setzt den Hilfe-Knopf selbst. Seit dem Rueckbau des
Wegweisers (26.11.2026) gibt es keine Hilfeseite der Suite mehr, `help_url()`
liefert die leere Zeichenkette und beide Huellen lassen den Knopf weg. Ein
Plugin muss `helpurl` nicht angeben; der Ersatz entsteht als MCP-Werkzeug
ueber die `docs/02-user-doc.md` der Plugins.

Das CSS der Huelle liegt in `local/elediaai_core/styles.css` und ist **nicht**
an einen Pfad gebunden. Das war es einmal, und genau deshalb entstanden zwei
Kopien der Huelle in anderen Plugins: wer sie benutzen wollte, musste das CSS
mitnehmen. Ein Plugin braucht sein eigenes Stylesheet nur noch fuer seinen
eigenen Inhalt.

Eigene Huellen haben heute noch `block_elediaai_tutor` (echte Erweiterung: zwei
zusaetzliche Breiten), `filter_eledia_translate`, `local_elediaai_sources`,
`local_literag` und `webservice_elediamcp`.

**Ein Seitentyp je Oberflaeche (#230).** Moodle und die Themes (Boost, Boost
Union) geben je Seitentyp eine andere Inhaltsbreite und Position vor. Setzen
die Seiten einer Oberflaeche verschiedene Typen, springen Ueberschrift und
Inhalt beim Wechsel zwischen ihnen. Die Seiten von `local_elediaai_core`
setzen deshalb `report`, wenn sie im Systemkontext laufen (Uebersicht, Health,
Entwicklerseite, Audit und seine Unterseiten, auch die Seite „Audit nicht
verfuegbar"), und `incourse` im Kurskontext (`course_insights.php`,
`audit_actions.php?courseid=…`). `ci/design-lint.php` prueft das mit der
Regel `seitentyp`; die erlaubten Typen stehen dort je Plugin in
`SEITENTYPEN`. Andere Suite-Plugins sollen derselben Regel folgen und werden
in die Liste aufgenommen, sobald ihre Seiten vereinheitlicht sind.

**Wer sich nachladen laesst, muss seinen Zustand in `$PAGE->url` tragen.**
`$PAGE->set_periodic_refresh_delay()` ist der Weg, eine laufende Erzeugung
ohne JavaScript aktuell zu halten. Das Ziel des Meta-Refresh baut Moodle aber
nicht aus der aufgerufenen Adresse, sondern aus `$PAGE->url` (siehe
`core\output\core_renderer::standard_head_html()`):

```php
$jobid = optional_param('job', '', PARAM_ALPHANUM);
$PAGE->set_url($jobid !== '' ? new moodle_url($url, ['job' => $jobid]) : $url);
```

Wird die Seiten-URL ohne den Parameter gesetzt, laedt sich die laufende Seite
selbst **ohne** ihren Auftrag nach, findet keinen und faellt auf ihren
Anfangszustand zurueck. Der Auftrag laeuft dabei weiter — er ist nur nicht
mehr erreichbar. Am 08.09.2026 im Kursautor aufgetreten; der Fehler sieht von
aussen aus wie „das Formular springt auf Anfang" und hat mit dem Formular
nichts zu tun.

Dazu gehoert die Gegenprobe: ein Auftrag, der Minuten laeuft, ueberlebt das
Fenster, das ihn gestartet hat. Wer das in seinen Texten zusagt, schuldet
auch eine Liste, ueber die man in ihn zurueckfindet — sonst haengt der einzige
Weg dorthin an der Adresszeile. Im Kursautor macht das
`output\job_list`.

## Feature-Discovery (Registry-Contract)

`registry::all()` ruft `core_component::get_component_classes_in_namespace(null, 'elediaai_core')` und akzeptiert jede Klasse, die `feature_provider` implementiert. Jeder Provider liefert ein Array von `descriptor`-Value-Objects. Discovery ist statefrei (kein Install-Hook, keine Registry-Tabelle, siehe `00-master.md` adr02).

Eigenschaften:

- **Kollision per id:** Existieren zwei Descriptors mit gleicher `id`, gewinnt der Live-Descriptor (`comingsoon=false`) ueber den Roadmap-Stub (`comingsoon=true`). So ersetzt z. B. ein installiertes Translate-Plugin (`id=translate`) den Translate-Stub automatisch.
- **Robustheit:** Nicht lesbare Provider-Dateien, ungueltige Klassen und Provider-Exceptions werden uebersprungen (`provider_file_is_readable()` + try/catch), damit ein defektes Schwester-Plugin die Suite nicht lahmlegt.
- **Reihenfolge:** `uasort()` alphabetisch nach Anzeigename — deterministisches Render.
- **Cache:** `self::$descriptors` (Request-Scope). `registry::reset_cache()` ist fuer Tests.

`registry::visible()` filtert zusaetzlich:

1. Per-Feature-Toggle `feature_<id>_enabled` (`is_enabled()`, Default `1`).
2. Descriptor-`capability` (falls gesetzt) gegen den System-Kontext.

Drei Leser, ein Filter (`registry::filter()`):

| Methode | Gesperrte Premium-Kacheln | Abgeschaltete Funktionen | Leser |
| --- | --- | --- | --- |
| `visible()` | nein | nein | Tutor-Kurzbefehle, Insights, alle, die eine Funktion *nutzen* |
| `launcher()` | ja | nein | (bis 1.4.6 `index.php`) |
| `dashboard()` | ja | nur mit `moodle/site:config`, nie Platzhalter | `index.php` und der Launcher-Hook seit 1.5.0 |

`dashboard()` aendert weder `visible()` noch `launcher()`: Behat-Steps und
alle anderen Aufrufer sehen eine abgeschaltete Funktion weiterhin nicht. Der
Launcher-Hook (`inject_launcher()`) liest seit 1.5.0 `dashboard()`, damit der
Roboter fuer die Administration auch dann stehen bleibt, wenn alle Funktionen
abgeschaltet sind -- er ist der Weg zu den Schaltern. Fuer alle ohne
`moodle/site:config` ist `dashboard()` gleich `launcher()`.

Der `descriptor` (alle Felder readonly):

```php
new descriptor(
    id:                'qtype_aitext',   // stabiler Slug fuer URLs + Config-Keys
    component:         'qtype_aitext',   // Frankenstyle des besitzenden Plugins
    name:              'Free text',       // lokalisierter Anzeigename
    description:       '…',               // kurze Karten-Beschreibung
    launchurl:         null | moodle_url, // Werkzeugseite; null = keine. == configurl zaehlt nicht (s. u.)
    icon:              'pen-fancy',        // Icon-Name (via lucide_icon aufgelöst, historischer FA-Name ohne 'fa-')
    capability:        null | 'mod/...:view',
    configurl:         null | moodle_url, // Einstellungsseite
    tier:              tier::FREE,         // Premium-Features brauchen Policy-Grant
    installrequired:   false,              // Install-Hinweis fuer fehlende externe Plugins
    installurl:        null | moodle_url,  // Ziel fuer Install-/Paket-Hinweis
    comingsoon:        bool,
    detaildescription: null | '…',        // laengerer Nutzentext
    keyfeatures:       ['…', '…'],         // kurze Funktionsliste
    purpose:           registry::PURPOSE_ASSESS,     // create|support|assess|material|operate
    imagename:         'feature_meins',     // SVG in pix/, ohne Endung
    kind:              descriptor::KIND_PAGE,        // PAGE | IN_COURSE
    usagehint:         null | '…',          // wo man eine Kurs-Faehigkeit findet
    origin:            null | ['title' => …, 'authors' => …, 'url' => …, 'note' => …],
    distribution:      null | descriptor::DISTRIBUTION_INTERNAL, // nur eigene Instanzen, nie ausgeliefert
);
```

#### Descriptor-Vertrag: Zweck und Abschnitte

Seit 1.6.0 (`00-master.md` adr07) gliedert sich das Dashboard nach **Zweck**.
Jeder Provider sagt mit `purpose` selbst, in welche Gruppe seine Kachel
gehoert; die Gruppen sind zugleich die Abschnitte der Seite, in dieser
Reihenfolge (`registry::purposes()`):

| Konstante | Wert | Ueberschrift de / en |
| --- | --- | --- |
| `registry::PURPOSE_CREATE` | `create` | Inhalte erstellen / Create content |
| `registry::PURPOSE_SUPPORT` | `support` | Lernende begleiten / Support learners |
| `registry::PURPOSE_ASSESS` | `assess` | Prüfen und Rückmelden / Assess and give feedback |
| `registry::PURPOSE_MATERIAL` | `material` | Material und Quellen / Material and sources |
| `registry::PURPOSE_OPERATE` | `operate` | Betrieb und Nachweis / Operate and account |

Beispiel (Ausschnitt eines Providers):

```php
use local_elediaai_core\feature\descriptor;
use local_elediaai_core\feature\registry;

return [
    new descriptor(
        id: 'meinwerkzeug',
        component: 'local_meinwerkzeug',
        name: get_string('suite_feature_name', 'local_meinwerkzeug'),
        description: get_string('suite_feature_desc', 'local_meinwerkzeug'),
        launchurl: new \moodle_url('/local/meinwerkzeug/index.php'),
        icon: 'magic',
        purpose: registry::PURPOSE_CREATE,
        kind: descriptor::KIND_PAGE,
    ),
];
```

Regeln:

- `registry::purpose($id)` liefert den deklarierten Wert. Fehlt er oder ist er
  unbekannt, gilt `PURPOSE_CREATE`, und fuer ein registriertes Feature meldet
  sich `debugging(..., DEBUG_DEVELOPER)`. `registry_test::
  test_every_feature_declares_its_purpose` haelt fest, dass kein installiertes
  Feature im Rueckfall landet.
- Platzhalter im Kern (`coursegen`, `translate`, `tutor`, dazu `audit`) und
  der Live-Descriptor desselben Features tragen denselben Zweck; sonst
  wechselte die Kachel beim Installieren den Abschnitt.
- `registry::purpose_label($id)` liefert die Gruppenbezeichnung
  (`feature_purpose_<wert>`), die Ueberschrift des Abschnitts steht in
  `dashboard_purpose_<wert>`, der Satz darunter in `dashboard_purpose_<wert>_intro`.
- `kind` bleibt Teil des Vertrags (Capability-Pruefung in Kursen in
  `registry::may_use()`; die Shortcut-Leiste `home_shortcuts` des Tutors ist
  mit dessen Startseite in Tutor 1.1.0 entfallen), steuert aber keine
  Abschnitte mehr. Was keine eigene Seite hat, sagt es weiter mit `usagehint`
  auf der Kachel.
- Entfernt in 1.6.0: `descriptor->audience`, `registry::AUDIENCE_*`,
  `audience()`, `audiences()`, `audience_label()`, der dritte Parameter von
  `registry::narrow()` und `feature_grid::render_controls()`, die Option
  `showaudiencebadge`, das Badge `.lh-ai-suite-card__audience`, die Pillen
  `.lh-ai-suite-legend*` und `data-audience`.

**Abschnitte.** `feature_grid::render()` (Option `groupbypurpose`, Vorgabe
`true`) schreibt je Zweck mit mindestens einer Kachel:

```html
<section class="lh-ai-suite-section" data-region="feature-section"
         data-purpose="material" aria-labelledby="lh-ai-suite-section-material">
  <h2 class="lh-ai-suite-section__title" id="lh-ai-suite-section-material">Material und Quellen</h2>
  <p class="lh-ai-suite-section__intro">…</p>
  <div class="lh-plugin-grid lh-plugin-grid--cols-3 lh-ai-suite-grid" role="list">
    <article class="lh-plugin-card lh-ai-suite-card" role="listitem"
             data-feature-id="sources" data-search="…">…</article>
  </div>
</section>
```

Eine Gruppe ohne Kachel entfaellt samt Ueberschrift. Eine Gruppe, deren
Kacheln die Suche alle ausschliesst (Option `matching`), wird mit `hidden`
ausgeliefert; `feature_filter.js` blendet sie beim Tippen genauso aus und ein.
`groupbypurpose => false` zeichnet ein einziges Raster ohne Ueberschriften.

**Suche.** `feature_grid::render_controls($baseurl, $query)` zeichnet nur
noch das Suchformular (GET-Parameter `q`). `registry::narrow($features,
$query)` und `data-search` lesen beide `registry::search_haystack()`: Name,
Kurzbeschreibung, Detailtext, Nutzungshinweis, Merkmale und die
Gruppenbezeichnung -- „Quellen“ oder „Nachweis“ findet so die ganze Gruppe.
`index.php` liest `audience` nicht mehr; ein alter Link mit `?audience=`
zeigt alles, und der Redirect nach dem Kachel-Schalter traegt nur `q`.

#### Nur intern betriebene Werkzeuge

Seit 1.4.4 (26.11.2026) kann ein Plugin sagen, dass es nie ausgeliefert wird:
`distribution: descriptor::DISTRIBUTION_INTERNAL`. Die Kachel trägt dann die
Marke „Nur intern“ (`feature_grid::render_distribution()`), als Text und mit
Titeltext. Wer das Werkzeug auf einer Vorschauinstanz sieht, soll nicht
erwarten, es auf der eigenen Website zu bekommen. `null` heißt: wird wie der
Rest der Suite ausgeliefert.

Der Kern führt dafür keine Liste von Plugins. Die Auskunft kommt aus dem
Deskriptor, wie Reifegrad, Bild und Zweck.

Die Marke allein hält kein Plugin aus einem Paket heraus. Das regelt der
Paketbau: Er führt seine eigene Sperrliste, vergleicht sie mit dieser Angabe
und bricht ab, wenn beide einander widersprechen.

Reifegrad und „Nur intern“ sind zwei verschiedene Fragen und teilen sich die
Ecke der Kachel in einer Reihe (`render_marks()`).

### Wie Schwester-Plugins ihr Feature anmelden

Jedes Sub-Plugin liefert eine Klasse `<frankenstyle>\elediaai_core\feature_provider` (Datei `classes/elediaai_core/feature_provider.php`), die `feature_provider` implementiert und in `get_descriptors()` einen oder mehrere `descriptor` zurueckgibt. Installation genuegt — keine weitere Registrierung noetig.

Die Provider dieser Installation — 21 Features aus 21 Komponenten (Stand
07.09.2026, aus `registry::all()` erzeugt statt von Hand gepflegt):

| Komponente | Descriptor-id(s) |
| --- | --- |
| `block_elediaai_path` | `learningpath` |
| `block_elediaai_tutor` | `tutor` |
| `filter_eledia_translate` | `translate` |
| `local_activityfilter` | `activityfilter` |
| `local_elediaai_core` | `audit` |
| `local_elediaai_coursegen` | `coursegen` |
| `local_elediaai_h5pauthor` | `h5pauthor` |
| `local_elediaai_questiongen` | `questiongenerator` |
| `local_elediaai_selfstudy` | `selfstudy` |
| `local_elediaai_sources` | `sources` |
| `local_elediaai_tactics` | `tactics` |
| `local_elediaai_teachertools` | `teacher_tools` |
| `local_elediaai_tutor_premium` | `tutorpremium` |
| `local_literag` | `literag` |
| `mod_aifeedback` | `aifeedback` |
| `mod_elli` | `elli` |
| `qtype_aitext` | `qtype_aitext` |
| `webservice_elediamcp` | `mcp` |

Ohne Kachel bleiben absichtlich: `theme_elediaai` (zeichnet die Suite),
`local_elediaai_chatengine` (traegt sie), `local_aitransparency`
(protokolliert), `aiprovider_eledia` (die Anbindung) sowie drei
Zweitoberflaechen zu Kacheln, die es schon gibt — der Tactics-Block, die
qbank-Integration des Fragengenerators und die Tiny-Schaltflaeche der
Uebersetzung. Ein Test in `local_elediaai_core` haelt diese Liste fest und
meldet jedes Suite-Plugin, das neu dazukommt, ohne sich anzumelden.

Externe Provider, die **nicht** in dieses Repo kopiert werden sollen, koennen
dieselbe Konvention nutzen: sie bleiben eigene Plugins, und die Suite zeigt nur
den registrierten Descriptor.

## Launcher-Platzierung

`hook_callbacks::inject_launcher()` lauscht auf `before_standard_top_of_body_html_generation` (Hook in `db/hooks.php`, Prioritaet `500`, also nach dem Haupt-Launcher mit `600`, damit die KI-Pille rechts davon sitzt). Die gerenderte Pille ist ein direkter Link auf `/local/elediaai_core/index.php`; einzelne Funktionen werden im Launcher bewusst nicht gerendert (`00-master.md` adr03). JS verschiebt das Host-Element neben die LernHive-Launcher-Pille, mit Fallback auf `.usermenu` bzw. den Navbar-Container.

Seit 1.5.0 (`00-master.md` adr06) traegt die Pille das Lucide-Symbol `robot` aus dem Sprite
(`lucide_icon::render('robot')`, Template-Kontext `icon`) und ist das einzige
Suite-Symbol der Leiste:

- Der Admin-Launcher des Tutor-Blocks (`fa-robot`, Ziel `health.php`) ist
  entfernt (`block_elediaai_tutor` 1.0.28). `health.php` erreicht man ueber den
  Reiter „Zustand“ der Suite-Leiste (`section_nav::health_item()`, nur
  `moodle/site:config`).
- `hook_callbacks::extend_primary_navigation()` und seine `primary_extend`-
  Registrierung sind entfernt: kein Navigationsknoten `aisuite` mehr.
  `theme_elediaai` baute daraus bisher die Suite-Kachel seines Starters und
  blendete die Pille aus; seit 0.1.3 zeigt es die Pille als vierte Scheibe der
  Leiste. Sichtbarkeit: `launcher_access::can_use()` und
  `registry::dashboard()` nicht leer (bis 1.4.6 `visible()`; der Unterschied
  betrifft nur die Administration bei komplett abgeschalteter Suite).
- Behat oeffnet die Suite ueber die URL (`I open the AI Suite`), nicht ueber
  die Navigation; daran aendert sich nichts.

## Kachel-Schalter, Version und abgeschaltete Kacheln (seit 1.5.0)

Nur fuer `moodle/site:config` (`feature_switch::can_switch()`); fuer alle
anderen rendert `feature_grid::render()` die Karte wie bisher. Option
`showadmincontrols => false` schaltet die Admin-Elemente auch fuer Admins ab.

**Version.** `feature_grid::render_version()` liest
`core_plugin_manager::instance()->get_plugin_info($descriptor->component)`
(`release`, `versiondb`, einmal je Komponente und Request) und schreibt eine
Zeile `.lh-ai-suite-card__version` (`data-region="feature-version"`) in den
Meta-Bereich: sichtbar „release · version“ (`aria-hidden`), dazu `title` und
sr-only-Text aus `feature_version`. Kein Eintrag, wenn die Komponente nicht
installiert ist (Platzhalter).

**Schalter.** `feature_grid::render_switch()` rendert je schaltbarer Karte
(`feature_switch::has_switch()`: `registry::is_switchable()` und kein
Platzhalter) ein Formular `data-region="feature-switch-form"`, `method="post"`,
Ziel ist die Seiten-URL mit `q` (Option `switchurl`). Felder:
`sesskey`, `feature` (Id), `enabled` (der Zielzustand,
`data-region="feature-switch-target"`). Der Knopf ist
`<button type="submit" role="switch" aria-checked="…">` mit sr-only-Namen
`feature_switch_label`; „An“/„Aus“ neben der Spur sind `aria-hidden`.

**POST-Pfad ohne JavaScript (`index.php`).**
`optional_param('feature', '', PARAM_ALPHANUMEXT)`; nur wenn gesetzt und
`data_submitted()`: `require_sesskey()`, `require_capability('moodle/site:config')`,
`feature_switch::set($id, required_param('enabled', PARAM_BOOL))`, dann
`redirect($url)` auf dieselbe URL mit denselben Filterparametern und der
Meldung `feature_switched_on`/`_off`.

**External Function** `local_elediaai_core_set_feature_enabled`
(`classes/external/set_feature_enabled.php`, `db/services.php`, `type=write`,
`ajax=true`, `capabilities=moodle/site:config`). Parameter `featureid`
(`PARAM_ALPHANUMEXT`), `enabled` (`PARAM_BOOL`); Rueckgabe `featureid`,
`enabled` (der gespeicherte Zustand). `validate_context(system)`,
`require_capability`, dann `feature_switch::set()`. Sesskey prueft
`core/ajax` bzw. `lib/ajax/service.php`.

**`feature_switch::set()`** ist fuer beide Wege dieselbe Pruefung: Capability,
Id muss in `registry::all()` stehen (`feature_notfound`), Funktion muss einen
Schalter haben (`feature_notswitchable`). Dann `registry::set_enabled()` und
`add_to_config_log()` — der Kachel-Schalter ist im Konfigurationsprotokoll so
sichtbar wie die Checkbox in `settings.php` (die bleibt).

**AMD `local_elediaai_core/feature_switch`.** Ein delegierter
`submit`-Listener auf `document` (nur fuer `[data-region=feature-switch-form]`,
der Suchformular-Submit von `feature_filter` bleibt unberuehrt). Zeichnet den
Zielzustand sofort, ruft die External Function, zeichnet das Ergebnis
(`lh-ai-suite-card--off`, `aria-checked`, Zielwert im Formular, Hinweis
`[data-region=feature-off]`; bei einer Karte mit Ziel `href` des Titel-`<a>`
aus `data-href-on` setzen bzw. entfernen und `lh-ai-suite-card--opens`
umschalten -- siehe „Kachel-Vertrag: Wann oeffnet eine Kachel ein Werkzeug?“)
und zeigt eine `core/toast`-Meldung. `data-href-off` gibt es seit 1.7.0 nicht
mehr. Bei
Fehler: alter Zustand und `core/notification.exception()`. Geladen nur fuer
Admins, nach `feature_filter`.

**Abgeschaltete Kachel.** `registry::dashboard()` liefert sie nur Admins.
`feature_grid` setzt `feature_grid::CARD_OFF` (`lh-ai-suite-card--off`:
Flaeche `--eai-bg`, gestrichelter Rand, Bild graustufig, Titel und Text in
`--eai-muted`), zeigt den Hinweis „Abgeschaltet“ und gibt dem Titel keinen
Link, weil die Seiten der Funktion bei abgeschalteter Funktion
`require_enabled()` werfen. Bis 1.6.0 zeigte der Titel stattdessen auf das
Dashboard (`handbook_url()`, entfernt).

### Kachel-Vertrag: Wann oeffnet eine Kachel ein Werkzeug? (seit 1.7.0)

Eine Regel: **Die Ueberschrift ist nur dann ein Link, wenn die Kachel ein
Werkzeug oeffnet.** Sie steht in zwei Methoden von `feature_grid`:

- `feature_grid::tool_url(descriptor): ?moodle_url` -- das Ziel, unabhaengig
  vom Schalter. `null` bei gesperrter Funktion (`registry::is_locked()`); bei
  `installrequired` die `installurl`; sonst `launchurl`, aber **nicht**, wenn
  sie `configurl` gleicht (`moodle_url::compare(..., URL_MATCH_EXACT)`, also
  Pfad und Parameter). Eine Startseite, die die Einstellungsseite ist, ist
  kein eigenes Ziel -- das Zahnrad fuehrt schon dorthin
  (`webservice_elediamcp`). Gleicher Pfad mit anderen Parametern zaehlt als
  eigenes Ziel.
- `feature_grid::opens_tool(descriptor): bool` -- `tool_url() !== null` und
  `registry::is_enabled()`.

Markup (`feature_grid::render_title()`):

| Fall | Karte | Titel |
| --- | --- | --- |
| oeffnet ein Werkzeug | `lh-ai-suite-card--opens` (`feature_grid::CARD_OPENS`) | `<a class="lh-ai-suite-card__link" href="…">Name<svg class="lucide lucide-arrow-right lh-ai-suite-card__arrow" aria-hidden="true"></a>`, mit Schalter zusaetzlich `data-href-on` |
| Ziel, aber abgeschaltet, mit Schalter | ohne `--opens` | dasselbe `<a>` **ohne** `href` (kein Link, nicht fokussierbar), `data-href-on` bleibt |
| kein Ziel, oder abgeschaltet ohne Schalter | ohne `--opens` | reiner Text |

Alle Hover-Regeln der Karte (Akzentrand, Titelfarbe, Bildflaeche, Pfeil 3 px
nach rechts) und das `::after` ueber der ganzen Karte haengen an
`--opens`; eine Karte ohne Ziel antwortet nicht auf den Zeiger. Das
AMD-Modul `feature_switch` setzt nach dem Umschalten nur `href` und `--opens`
und ergibt damit dasselbe Markup wie ein Neuladen.

Wer eine Kachel ohne eigenes Werkzeug anmeldet, setzt `launchurl: null` und
sagt im `usagehint`, wo man die Funktion findet. Eine Hilfeseite ist kein
Werkzeug (LiteRAG bis 1.1.7).

**Fusszeile.** `.lh-plugin-card__actions` ist eine Flex-Zeile: links der
Schalter (falls da), rechts `div.lh-ai-suite-card__tools` mit
`margin-left: auto` -- die Symbole stehen auch ohne Schalter rechts. Jede
Symbolaktion darin ist ein `<a>` mit `lh-ai-suite-card__action` (runde
Trefferflaeche 40×40 px, `z-index: 1` ueber dem `::after` der Karte, Hover:
`--eai-accent-wash`); das Zahnrad traegt zusaetzlich
`lh-ai-suite-card__settings` (dreht sich bei Hover/Fokus um 60°). Unter
`prefers-reduced-motion: reduce` bewegt sich nichts, nur die Farben wechseln.

### Kachel-Vertrag: Doku-Symbol und Doku-Seite (seit 1.7.0)

Jede Kachel traegt in `lh-ai-suite-card__tools` **vor** dem Zahnrad ein Buch
(Lucide `book` aus `pix/lucide.svg`), `<a class="lh-ai-suite-card__action
lh-ai-suite-card__doc">` mit `aria-label` und `title` = `feature_docs`
(„Dokumentation: {$a}“). Es ist unabhaengig von Rolle, Schalter und Lizenz:
wer die Kachel sieht, sieht das Buch. Bewegung: Symbol 2 px nach oben bei
Hover/Fokus, still unter `prefers-reduced-motion`.

Alles Weitere entscheidet `\local_elediaai_core\local\feature_docs`, fuer das
Symbol wie fuer die Seite -- ein Buch fuehrt nie auf einen Fehler:

- **Datei.** `feature_docs::file(component)`:
  `core_component::get_component_directory()` + `docs/02-user-doc.<lang>.md`
  fuer jede Sprache aus `feature_docs::languages(lang)`, dann
  `docs/02-user-doc.md` (Datei ohne Kuerzel, DevFlow-Bestand, Sprache in
  `docsBase`). `languages()` liefert seit 1.14.7: voller Sprachcode
  (`de_kids`), die Elternsprachen laut Sprachpaket (`get_parent_language()`,
  `de_du`, `de`; hoechstens fuenf Stufen), den Teil vor dem ersten
  Unterstrich (`de`, fuer ein nicht installiertes Paket), zuletzt `en`. Ein
  Code, der nicht wie ein Sprachcode aussieht, faellt weg; `en` bleibt.
  Sprache aus `current_language()`. Der Pfad entsteht nie aus Nutzereingabe.
  Bis 1.14.6 fehlte der Schritt `en`: eine `02-user-doc.en.md` wurde fuer
  `fr` nie gefunden.
- **Eine Hilfeseite fuer alle Plugins (seit 1.14.7).** `doc.php` ersetzt die
  plugin-eigenen `help.php` von Tutor-Block, KI-Quellen, LiteRAG, MCP und
  Uebersetzung; diese Dateien sind entfernt, Weiterleitungen gibt es nicht.
  Adresse immer ueber `feature_docs::help_url(component, ?courseid)`:
  `/local/elediaai_core/doc.php?component=<frankenstyle>[&id=<kurs>]`.
  Relative Bilder bleiben relativ zum Ordner der Datei (`docs/`), gleich
  welche Sprachfassung gewaehlt ist (`help_document::resolve_images()`, nur
  Bilddateien, kein `..`, nur unter dem Webroot).
- **Leserecht des Plugins.** Ein Plugin kann
  `<component>\elediaai_core\doc_access_provider` liefern (Vertrag
  `local\doc_access_provider`, eine statische Methode
  `context(?stdClass $course): ?\core\context`, wirft nicht). Es traegt die
  Regel seiner frueheren `help.php` (Tutor: im Kurs
  `block/elediaai_tutor:manage`, sonst `moodle/site:config`; KI-Quellen: im
  Kurs `local/elediaai_sources:selectactivities`, sonst `moodle/site:config`;
  LiteRAG: `local/literag:manage`; MCP: kein Gast und `moodle/site:config` oder
  `webservice/elediamcp:managetokens`; Uebersetzung: Schalter an und eine der
  vier Rechte der frueheren Seite). `feature_docs::context()` erlaubt, wenn
  die Regel des Plugins einen Kontext nennt -- im Kurs nur so -- oder ohne
  Kurs, wenn die Person eine Kachel des Plugins sieht. Das ist die
  Vereinigung der beiden bisherigen Seiten: niemand liest mehr als vorher.
  Ein Kurs-Leser bekommt Seitentyp `incourse` ohne Huelle der Suite; die
  Startseite (`SITEID`) zaehlt nicht als Kurs. Rueckweg und Reiter der Suite
  erscheinen nur fuer `launcher_access::can_use()`.
- **Sprache am Text.** `feature_docs::language_of(file)` liest die Sprache
  aus dem Dateinamen; `doc.php` setzt sie als `lang` am `<article>` (nur der
  Teil vor `_`). Die Datei ohne Kuerzel bekommt kein `lang`.
- **Behat.** Schritt `the minimal "<lang>" language pack is installed` legt
  eine `langconfig.php` in `dataroot/lang/<lang>` an; danach waehlt
  `doc.php?...&lang=de` die deutsche Fassung. Schritt
  `I visit the documentation of "<component>" in the course "<kurz>"`.
- **Symbol.** `feature_grid::doc_url(descriptor)` (= `feature_docs::url()`):
  `null` fuer Platzhalter (`registry::is_placeholder()` -- ihr Component ist
  der Kern, der fuer ein fehlendes Plugin einspringt) und wenn
  `file()` nichts findet. Dann **kein Symbol**.
- **Seite.** `doc.php?component=<frankenstyle>[&id=<kurs>]`
  (`PARAM_COMPONENT`, `PARAM_INT`), `require_login($course)`, dann
  `feature_docs::context()`/`resolve()`: erlaubt nur fuer ein installiertes
  Plugin mit Datei und entweder nach der Regel des Plugins (siehe oben) oder,
  ohne Kurs, wenn `launcher_access::can_use()` und mindestens eine Kachel
  des Components in `registry::dashboard()` (dieselbe Quelle wie
  `index.php`, ohne Platzhalter) sichtbar ist. Jede Ablehnung ist dieselbe `moodle_exception`
  `feature_docs_unavailable`. Gerendert ueber `help_document::read()` (Meta-
  Block und Repo-Verweise raus, Ueberschriften eine Ebene tiefer, Bilder
  aufgeloest) und `format_text(FORMAT_MARKDOWN)`; Huelle `plugin_page`
  `MODIFIER_READING`, Seitentyp `report`, kein Reiter aktiv, Rueckweg ueber den
  Namen der Suite im Kopf und einen Knopf unter dem Text. Styles:
  `.lh-ai-suite-doc` in `styles.css`.
- **Name.** `feature_docs::title()`: „Dokumentation: <Name>“ -- Seitentitel,
  Tagline der Huelle (die eine `h1`) und Name des Symbols. `<Name>` ist der
  Kachelname, wenn das Plugin im Katalog (`registry::all()`) genau eine Kachel
  anmeldet, sonst `pluginname` des Plugins. Der Kern heisst immer nach sich
  selbst, weil sein Dokument die Suite beschreibt und nicht die eine Kachel
  (Audit), die von seinen Anmeldungen uebrig bleiben kann.

**Pakete.** Deploy- und Tutor-Paket liefern `02-user-doc*.md` immer mit
(`release/devflow_docs.py`, `PUBLIC`). Das **freie Paket** nimmt `docs/` nur
ueber `release/free-docs-include.txt`; fehlt die Datei dort, fehlt sie im
Paket, und die Kachel hat dort kein Buch. Die Liste nimmt seit 1.14.7 auch
Muster (fnmatch): `<plugin>/docs/02-user-doc*.md` bringt alle Sprachfassungen
mit. Wer einem freien Plugin das Buch geben will, traegt dieses Muster samt
eingebundener Bilder in die Positivliste ein -- erst nach Pruefung auf interne
Namen und Adressen. Der Kern verweist bewusst nicht mit einem Literal `'/docs/<datei>'`
auf die Datei: der Build verlangte sonst die Nutzerdoku des Kerns selbst in
der Liste, obwohl das fehlende Buch der vorgesehene Fall ist.

**Komponentenliste.** `component_overview::render()` steht nicht mehr auf
`index.php`, sondern als Abschnitt auf `developer.php`
(`developer_page::components()`); die Zeile „Plugins“ in
`developer_page::environment()` ist entfallen.

### Was die Uebersicht zeigt, wenn eine Funktion nicht nutzbar ist (#29, #31, 25.09.2026)

`index.php` fragte bis 1.4.6 `registry::launcher()`, seit 1.5.0
`registry::dashboard()` (dieselbe Menge plus, fuer Admins, abgeschaltete
Funktionen); alle anderen Leser weiter `registry::visible()`. Der Unterschied
zwischen `launcher()` und `visible()` ist genau eine Klasse von Kacheln:

| Fall | `visible()` | `launcher()` | Darstellung |
| --- | --- | --- | --- |
| Premium, installiert, **nicht lizenziert** (`registry::is_locked()`) | fehlt | da | gesperrt, „Nicht lizenziert", Titel ohne Link (seit 1.7.0; vorher aufs Dashboard) |
| Platzhalter fuer **nicht installierte** Funktion (`registry::is_placeholder()`: `comingsoon` oder `installrequired`) | nur mit `showplaceholders` | nur mit `showplaceholders` | „In Vorbereitung" / „Installierbar" |

`local_elediaai_core/showplaceholders` steht per Vorgabe auf **aus**: ein
Kundensystem kuendigt keine Werkzeuge an, die es nicht hat. Demo- und
Vertriebsinstanzen schalten es ein. Wer eine nicht nutzbare Funktion *nutzen*
will (Tutor-Kurzbefehle, Strategie-Matrix, Insights), fragt weiter
`visible()` -- dort bleibt eine gesperrte Funktion unsichtbar.

## Vertrag: Abschalter (seit 1.10.0)

Jede installierte Funktion hat einen Schalter
`local_elediaai_core/feature_<id>_enabled` (Vorgabe 1; Kachel, `settings.php`,
External Function, siehe oben). Der Schalter ist nur dann mehr als eine
ausgeblendete Kachel, wenn **das Plugin ihn an jedem Einstieg abfragt**. Das
ist Pflicht fuer jedes Suite-Plugin; der Kern kann es nicht fuer andere tun.

### Abfragen

| Aufruf | Wofuer |
| --- | --- |
| `registry::is_enabled('<id>')` | bool, reiner Config-Read, billig genug fuer heisse Pfade (Filter, Hooks) |
| `registry::require_enabled('<id>')` | wirft `moodle_exception('feature_disabled', 'local_elediaai_core')` |
| `registry::is_component_enabled('<frankenstyle>')` | fuer Stellen, die eine **fremde** Funktion nur ueber ihre Komponente kennen (Placement-Registry der Chat-Engine, MCP-Werkzeugkatalog, Uebergaben, Links). Falsch nur, wenn **jede** schaltbare Funktion der Komponente aus ist; eine Komponente ohne schaltbare Funktion (kein Provider, nur Platzhalter, nur `aitransparency`/`theme`) gilt als an. Liest `registry::all()` -- nicht im heissen Pfad je Textstueck aufrufen. |
| `registry::require_component_enabled('<frankenstyle>')` | wirft dieselbe Ausnahme |

`is_enabled()` prueft die Id **nicht** gegen den Katalog: eine unbekannte Id
gilt als an. Ein Tippfehler sperrt also nichts -- deshalb steht die Id in genau
einer Konstante (naechster Abschnitt) und ein Test vergleicht sie mit dem
eigenen `feature_provider`. Eine Pruefung in `is_enabled()` waere zu teuer:
sie muesste `registry::all()` aufbauen.

### Der Helfer `suite_switch`

Kein Plugin darf hart vom Kern abhaengen, nur um den Schalter zu lesen. Jedes
Plugin traegt deshalb denselben kleinen Helfer
`<component>\local\suite_switch` mit `FEATURE = '<id>'`, `is_off()` (weich
ueber `class_exists`, ohne Kern nie aus) und `require_on()` (wirft
`feature_disabled` aus `local_elediaai_core`). Plugins mit zwei Verzeichnissen
haben ihn im local-Plugin, wenn das andere davon abhaengt, sonst je einen.
Wer ohnehin hart vom Kern abhaengt, darf `registry` direkt rufen.

### Was „aus" bedeutet

Weg ist:

- jede Seite der Funktion -- ausser Einstellungs- und Konfigurationsseiten
  fuer die Administration;
- jeder Einstieg: Navigation, Kursmenue, Hooks, Knoepfe, Blockinhalt,
  App-Menues, Aktivitaets- und Fragetyp-Auswahl;
- jede Web-Service-/AJAX-Funktion und jedes MCP-Werkzeug;
- jeder KI-Aufruf und jede Hintergrundarbeit, die Neues erzeugt oder nach
  aussen sendet.

Es bleibt:

- Einstellungen, gespeicherte Daten und bereits erzeugte Ergebnisse (lesbar:
  freigegebenes Feedback, Berichte, Export, Bewertungen, Downloads,
  `pluginfile`);
- Backup/Restore, Datenschutz-API, Selbstauskunft und Selbstloeschung;
- Loesch- und Aufraeumpfade (`cleanup*`, `prune*`, Loesch-Queues, Observer
  fuer geloeschte Kurse und Module);
- Pflichtprotokolle: die Audit-Aufzeichnung (`turn_recorder`,
  `action_recorder`) laeuft weiter, gesperrt wird nur ihre Ansicht.

### Regeln je Einstiegsart

| Einstieg | Regel |
| --- | --- |
| Seite | `suite_switch::require_on()` direkt nach `require_login(...)` |
| External Function, MCP-Werkzeug | nach Kontext- und Rechtepruefung; MCP-Werkzeuge zusaetzlich aus dem Katalog nehmen |
| Hook, Navigations-Callback, Navbar-Ausgabe | frueh zurueckkehren |
| Block | leerer Inhalt; `user_can_addto()` false, wo vorhanden |
| Aktivitaet | bestehende Instanzen bleiben im Kurs; `view.php` zeigt die Hinweisseite mit `feature_disabled` (`NOTIFY_INFO`); `*_add_instance` ruft `require_on()`; die Aktivitaetsauswahl bekommt eine leere Liste |
| Fragetyp | `menu_name()` leer; bestehende Fragen bleiben spielbar, nur die KI-Bewertung entfaellt |
| Aufgabe (scheduled, adhoc) | **still** zurueckkehren (`mtrace` mit kurzem Hinweis), nie werfen. Einen Auftrag sauber schliessen oder offen lassen, sodass er nach dem Wiedereinschalten weiterlaeuft -- nie Daten als fehlgeschlagen beschaedigen. Zugesagte Zustellungen zurueckstellen, nicht verwerfen |
| Engpass | Wo viele Wege durch eine Stelle laufen (Placement-Registry, Filter, Werkzeugkatalog), dort pruefen **und** die Seiten zusaetzlich direkt sperren |
| fremde Funktion | Wer auf eine andere Funktion verlinkt oder sie anbietet, fragt `registry::is_component_enabled('<fremde komponente>')` (weich) |

Getestet wird je Plugin: `FEATURE` stimmt mit dem eigenen `feature_provider`
ueberein und `is_off()` folgt der Konfiguration; je gesperrtem Dienst ein Test
„aus → Ausnahme bzw. leeres Ergebnis"; je Aufgabe „aus → kein KI-Aufruf, kein
Fehlerzustand"; „an" verhaelt sich wie bisher. Geschaltet wird im Test mit
`set_config('feature_<id>_enabled', 0, 'local_elediaai_core')`.

### Was der Kern selbst sperrt

- `audit`: `audit_config::can_view()` sagt bei „aus" nein -- damit sind die
  Seiten, der Reiter in `section_nav`, die Systemberichte `audit` und `turns`
  samt ihren AJAX- und Download-Wegen zu; `aiactions::can_view()` ebenso.
  `course_insights.php` ruft `require_enabled('audit')`, das MCP-Werkzeug
  `moodle_ai_course_insights` verlaesst den Katalog und verweigert. Die
  Registry fragt fuer die gedaempfte Admin-Kachel `audit_config::has_access()`
  (die Zugangsregel ohne Schalter). Es bleiben: Aufzeichnung, die
  Aufbewahrungs-Tasks, `audit_settings.php`, `health.php` und
  `moodle_my_ai_data`.
- `palette`: `palette::is_enabled()`.
- `cli/sync_knowledge_course.php --reindex` bricht bei abgeschaltetem
  `sources` mit `cli_error` ab, bevor es etwas anlegt oder einreiht.

### Randfall: der Provider wirft

Gibt es fuer eine Id einen Platzhalter des Kerns (`coursegen`, `translate`,
`tutor`) und wirft der echte Provider beim Laden (oder ist seine Datei
unlesbar), gewinnt in `keep_best()` der Platzhalter. Dann ist
`is_placeholder()` wahr, `has_switch()` falsch und `settings.php` legt keinen
Schalter an -- ein **gespeichertes** `feature_<id>_enabled = 0` wirkt aber in
`is_enabled()` weiter, ohne dass die Administration es zuruecknehmen kann.
Abhilfe: den Provider reparieren; bis dahin den Wert mit
`set_config('feature_<id>_enabled', 1, 'local_elediaai_core')` (oder
`admin/cli/cfg.php --component=local_elediaai_core --name=feature_<id>_enabled --set=1`)
zuruecksetzen. Bewusst nicht umgebaut.

## Feature-Textebenen

Der Feature-Text ist bewusst dreigeteilt:

1. `descriptor::description` — kurze Karten-Beschreibung fuer `index.php`.
2. `descriptor::detaildescription` — entscheidungsorientierter Nutzentext fuer `feature.php`.
3. Support-Hub-Handbuch — funktionale Bedienhilfe im Help Hub.

So bleiben Uebersichtskarten scanbar, ohne das laengere Handbuch zu duplizieren.

## Section-Navigation

`section_nav` hat zwei Modi:

- `render(SECTION_OVERVIEW|SECTION_AUDIT)` — Suite-Scope.
- `render_for_feature(string $featureid, $current)` — Feature-Scope: „KI-Suite" → `index.php`, „Uebersicht" → die *Feature*-Startseite (`feature.php?id=...`), „Einstellungen" nur, wenn der Descriptor eine in-Shell-`configurl` mitbringt und der Nutzer `moodle/site:config` haelt. Admin-Tree-URLs (`/admin/`) werden als Settings-Ziel verweigert (ux-system §3.5).

## Feature-Shell-Action-Routing

`feature.php` haelt doppelte Body-Actions bewusst aus `feature_info.mustache` heraus. Feature-Seiten nutzen:

- Zone-A-Hilfe ueber `plugin_shell::action_slots($descriptor->component, ...)`, damit der Help Hub das Sub-Plugin-Handbuch oeffnet (z. B. `local_elediaai_questiongen` fuer **Fragen**) statt des Suite-Handbuchs. Nur fuer Component `local_elediaai_core` wird die `helpurl` explizit auf `/local/elediaai_core/help.php` gesetzt.
- Zone-A-Einstellungen nur, wenn `configurl` eine plugin-eigene in-Shell-URL ist; `/admin/`-URLs werden als Cog-Ziel unterdrueckt (`$shellsettingsurl`-Logik).
- Feature-Section-Navigation zur Rueckkehr in die KI-Suite und zum Wechsel zwischen Uebersicht/Einstellungen.

## Audit-Architektur

### Reportbuilder-Entity

`ai_action_audit` erweitert `core_ai\reportbuilder\local\entities\ai_action_register` und erbt damit die Core-Spalten (Provider, Aktion, `timecreated`, `success`, Token-Spalten). Darueber legt sie Praesentationsspalten:

| Spalten-id | Quelle | Render (Anzeige) | Render (CSV) |
| --- | --- | --- | --- |
| `actor_anonymized` | `userid` + `contextid` | Rollen-/Kontext-Label statt Klarname (wenn Anonymisierung aktiv) | dito |
| `action_icon` | `actionname` | kompaktes Action-Icon mit Tooltip | roher Action-Name |
| `context_link` | `contextid` | verlinkter Kontextname, wenn Moodle eine URL liefert | Kontextname |
| `prompt` | `COALESCE` ueber `prompt` der drei Detailtabellen | Augen-Icon-Button + `<template>` mit Volltext | gekuerzter 240-Zeichen-Text |
| `generatedcontent` | `COALESCE` ueber `generatedcontent` | Augen-Icon-Button + `<template>` | gekuerzter 240-Zeichen-Text |
| `provider_display` | `provider` | Kurzlabel (z. B. `OpenAI`) | dito |
| `model` | `model` | Text | dito |
| `success_icon` | `success` + `errormessage` | Häkchen gruen / X rot (inline Lucide-SVG); Fehlertext im Modal | „Ja"/„Nein", Fehlertext bei Fehlern |
| `tokens` | `COALESCE` ueber `prompttokens` + `completiontoken` | `prompt / completion` mit Tooltip, `—` bei `0/0` | dito |

Details:

- Der Entity-Name (Basename der Klasse) ist `ai_action_audit`; der System-Report referenziert Spalten als `ai_action_audit:prompt` etc. Die geerbten Core-Spalten bleiben verfuegbar, sind aber nicht Teil des Default-Spaltensets.
- Der Anzeige/Download-Schalter ist `ai_action_audit::is_downloading_now()` und liest `optional_param('download', '', PARAM_ALPHA)`. So bleiben die Callback-Signaturen frei von Tabellen-State.
- Moodle 5.2 kann formatierte Tokenwerte als String an Callbacks reichen, daher akzeptiert `format_tokens_cell()` `int|string|null` und castet die Row-Felder selbst.
- Sichtbarkeit: `format_success_icon()` gibt im Downloadpfad nur dann den Fehlertext aus, wenn `audit_show_error` aktiv ist; `audit_config` kapselt diese Checks.

### Seitenstruktur

- `audit.php` — Uebersicht: technisches Summary-Panel + didaktisches Vorschau-Panel + zwei Pfad-Karten (Open technical / Open didactic). Mountet keinen Report.
- `audit_technical.php` — mountet den System-Report ueber `system_report_factory::create(audit_report::class, $context)`, rendert die allowlisteten Schnellfilter (`participants`, `generate_text`, `summarise_text`, `explain_text`, `failed`) und laedt das AMD-Modul `audit_preview`.
- `audit_didactic.php` — rendert aggregierte Support-Kontexte (`audit_page::support_contexts()`), `limit` zwischen 10 und 100, plus eine „Naechster Ausbau"-Liste.
- `audit_settings.php` — Moodle Form (`classes/form/audit_settings.php`) + `set_config`-Persistenz, gerendert in der Plugin-Shell.

### Aggregations-Helper

`audit_page::overview_data()` zaehlt Gesamt-/Fehler-/Support-Requests und summiert Tokens ueber alle drei Detailtabellen (`completiontoken` als Antwort-Tokenfeld). `audit_page::support_contexts()` gruppiert `summarise_text`/`explain_text` nach `contextid` und sortiert nach Anzahl. Beide vermeiden eine eigene Tabelle und lesen direkt aus den Core-Tabellen.

### Augen-Icon-Modal (`amd/src/audit_preview.js`)

Jede Prompt-/Antwort-/Fehlerzelle rendert einen Button mit `data-action="lh-audit-preview"` und ein nicht gerendertes `<template class="lh-audit-preview-content">` mit dem `s()`-escapeten Volltext. Das AMD-Modul bindet **einen** delegierten Click-Listener auf `document` (Reportbuilder rerendert Zeilen bei Filter/Sort/Page), liest Titel + Template-`innerHTML`, wrappt den Body in `<pre class="lh-audit-preview-body">` und oeffnet ein `core/modal_cancel`. Fehlgeschlagene Zeilen werden nach dem Render mit `lh-audit-row--failed` markiert (rote Zeilenbetonung, scoped unter `.lh-ai-audit`).

Hardening (2026-05-25):

- Schnellfilter-Parameter werden auf Seitenebene allowlistet, bevor sie den System-Report erreichen.
- Der Teilnehmerfilter ist ueber den Aktionskontext-Pfad begrenzt, nicht ueber beliebige historische Rollen sitewide.
- Provider-Discovery ist defensiv (siehe Registry).
- Der Fehlertext-Export respektiert die Audit-Sichtbarkeitseinstellung.

## Stale-/Regenerate-Helper (`classes/local/stale_marker.php`)

`stale_marker` zentralisiert das Stale/Regenerate-Pattern (`feat09`): ein KI-Output wird aus Eingabeteilen (Prompt, System-Prompt, Modell) erzeugt; aendern sich die Inputs, ist der Output „stale" und der Nutzer bekommt eine Regenerate-/Reset-Aktion angeboten.

Normalisierungs-Contract (stabil — bestehende Hashes muessen weiter matchen):

- Jedes Teil wird zu String gecastet und getrimmt.
- **Ein** Teil → `sha1(trim($value))` ohne Wrapping. Das ist byte-kompatibel zum historischen `mod_aifeedback`-Hash `sha1(trim((string) $prompt))`, daher keine Migration noetig.
- **Mehrere** Teile → `sha1` ueber die getrimmten Teile, verbunden mit dem Record-Separator `\x1e`. Der Separator kann in normalem Text nicht vorkommen, daher kollidieren unterschiedliche Grenzen nie.
- Array-Keys werden ignoriert; nur die **Reihenfolge** der Werte zaehlt.

API:

- `stale_marker::hash(array $parts): string` — 40-stelliger sha1-Hex.
- `stale_marker::is_stale(?string $storedhash, array $currentparts): bool` — ein leerer/fehlender gespeicherter Hash gilt als „nicht stale" (rueckwaertskompatibel).

### Nutzung in anderen Plugins

| Plugin | Datei | Nutzung |
| --- | --- | --- |
| `mod_aichat` | `view.php` | `is_stale($storedhash, [(string) ($aichat->systemprompt ?? '')])` — Drift des System-Prompts erkennen. |
| `mod_aichat` | `classes/external/send_message.php` | `hash([(string) ($aichat->systemprompt ?? '')])` — Hash beim ersten Turn pinnen (Tabelle `aichat_thread`, Feld `systemprompthash`). |
| `mod_aifeedback` | `classes/local/submission_sync.php` | `hash([(string) $aifeedback->prompt])` + `is_stale(...)` — Prompt-Fingerprint fuer Stale-Banner und Regenerate. |

`local_elediaai_questiongen` nutzt fuer `coursecontents` weiterhin seinen eigenen Eingabe-Fingerprint (Quell-cmid + Inhalts-Hash); der gemeinsame Helper deckt die prompt-basierten Faelle ab.

## Plugin-Layout

```
local_elediaai_core/
├── classes/
│   ├── feature/
│   │   ├── descriptor.php
│   │   ├── feature_provider.php
│   │   └── registry.php
│   ├── form/
│   │   └── audit_settings.php
│   ├── hook_callbacks.php
│   ├── elediaai_core/
│   │   └── feature_provider.php
│   ├── local/
│   │   ├── audit_config.php
│   │   ├── audit_page.php
│   │   ├── quota_manager.php
│   │   └── stale_marker.php
│   ├── output/
│   │   └── section_nav.php
│   ├── privacy/
│   │   └── provider.php
│   └── reportbuilder/local/
│       ├── entities/ai_action_audit.php
│       └── systemreports/audit.php
├── amd/{src,build}/audit_preview*.js
├── db/{hooks.php, access.php, install.xml, upgrade.php}
├── docs/00-master.md … 05-quality.md
├── lang/{en,de}/local_elediaai_core.php
├── templates/{launcher.mustache, feature_info.mustache}
├── audit.php, audit_technical.php, audit_didactic.php, audit_settings.php
├── feature.php, help.php, index.php
├── lib.php, settings.php
└── version.php
```

## Design-System

`local_elediaai_core/styles.css` beginnt mit einem `:root`-Block. Das ist die
Design-Schicht der Suite (adr05): **hier** entstehen die Werte, überall sonst
werden sie gelesen. Jedes Suite-Plugin hängt per `$plugin->dependencies` an
Core, es gibt also keine Installation, in der die Token fehlen könnten —
Rückfallwerte in `var(--eai-x, #abc)` sind in Plugins deshalb weder nötig noch
erwünscht.

**Die Farben folgen dem aktiven Theme** (Betreiberentscheidung 16.10.2026,
vorher galt das Gegenteil). Core liest für Akzent, Marke, Linkton,
Seitengrund, Schrift, Linien und Zustände die Bootstrap-Variablen, die jedes
Moodle-Theme veröffentlicht (`--bs-primary`, `--bs-link-color`,
`--bs-body-bg`, `--bs-body-color`, `--bs-border-color`, `--bs-secondary-color`,
`--bs-tertiary-color`, `--bs-success`, `--bs-warning-text-emphasis`,
`--bs-danger`, `--bs-*-bg-subtle`; unter 4.5 die Bootstrap-4-Namen
`--primary` usw.). Die eLeDia-Werte stehen nur noch als letzter Rückfall
dahinter. Abstufungen (`-hover`, `-strong`, `-wash`, `--eai-fg-dim`,
`--eai-line-soft`) werden per `color-mix()` aus dem Grundton gerechnet. Ein
Kunde mit eigenem Theme oder Boost mit eigener Markenfarbe sieht die Suite
also in seinen Farben.

Bewusst **nicht** aus dem Theme: die weiße Kartenfläche (`--eai-surface`,
`--eai-raised` — `--bs-body-bg` ist unter `theme_elediaai` der getönte
Seitengrund), das Lavendel der KI-Herkunft (`--eai-ai`, `--eai-ai-wash`),
sowie Schrift, Skala, Abstände, Radien und Schatten. Die Tutor-Farben folgen
ihren eigenen, je Instanz einstellbaren Designs.

Grenze: Ob Weiß auf dem Akzent eines fremden Themes noch 4,5:1 trägt,
entscheidet dieses Theme; CSS kann den Kontrast nicht prüfen. Schrift auf einer
Akzentfläche läuft deshalb **immer** über `--eai-accent-ink` — nie `#fff`,
nie `--eai-fg`. Seit 1.6.1 gilt das auch für den aktiven Schnellfilter im
Audit, der bis dahin `--eai-fg` trug und im Dunkeln hell auf Orange gestanden
hätte. Das eLeDia-Paar `#f98012` mit `#1d1203` setzt das Theme, nicht der
Kern (adr09).

**Dunkel (seit 1.6.1, adr09).** Unter `:root[data-bs-theme="dark"]` steht ein
zweiter Satz für alles, was hell fest ist: `--eai-surface` `#15181e`,
`--eai-raised` `#1c2028`, `--eai-ai` `#aab3ff` / `--eai-ai-wash` `#1b1e33`,
Erfolg `#5fd08a` / `#12261a`, Warnung `#f2b85b` / `#2b2111`, Gefahr
`#ff8cc6` / `#2e1424`, dazu die drei Schatten und die Ableitungen, deren
Richtung sich umkehrt (Hover zum Licht, `--eai-field`). Alles andere folgt dem
Theme, das Bootstrap unter demselben Attribut selbst umschaltet. Gemessen
(27.11.2026): jede Zustandsfarbe trägt mindestens 7,6:1 auf Fläche, erhöhter
Fläche und ihrer Waschung. Nur auf `:root`, nicht auf einzelnen Kästen — die
abgeleiteten Token werden am `:root` berechnet.

Das Theme ist die **Haut**, nicht die Quelle. `theme_elediaai` überschreibt in
`scss/elediaai/_tokens.scss` die Token aus seinen eigenen Einstellungen
(`--eai-bg`, `--eai-accent`, `--eai-accent-wash`, `--eai-brand`, `--eai-font`)
und hält seit 16.10.2026 zusätzlich seine abgestimmte Palette fest
(Abstufungen, gedämpfte Schrift, Zustände), damit sie nicht durch Bootstraps
Ableitungen ersetzt wird. Gemessen und belegt: `ci/README.md`, Abschnitt
„Messlauf gegen zwei Themes".

### Die Skalen

**Schrift — acht Stufen, benannt nach der Rolle, nicht nach der Größe.**

| Token | Wert | Wofür |
|---|---|---|
| `--font-size-display` | 2.5rem | Anmeldung, Dashboard-Hero |
| `--font-size-h1` | 2rem | Seitentitel |
| `--font-size-h2` | 1.5rem | Abschnitt einer Seite |
| `--font-size-h3` | 1.25rem | Untertitel, Kartengruppe |
| `--font-size-h4` | 1.125rem | Kartentitel, kleine Überschrift |
| `--font-size-body` | 1rem | Fließtext, Bedienelemente, Eingaben |
| `--font-size-small` | 0.875rem | gedämpfter Nebentext, Metazeilen |
| `--font-size-caption` | 0.75rem | Marken, Zustände, Versalien |

Für Bedienoberflächen beginnt die Skala bei `body`. `caption` ist die
Untergrenze — darunter fängt Text an, unlesbar zu werden.

**Schriftrollen — ein Satz je Rolle, auf der Skala gebaut (seit 1.6.1).**
Je Rolle vier Token: `--eai-type-<rolle>-size`, `-weight`, `-leading`,
`-tracking`; das Etikett dazu `--eai-type-label-case: uppercase`.

| Rolle | Größe | Gewicht / Zeile / Laufweite | Herleitung |
|---|---|---|---|
| `display` | 40 → 68px | 300 / 1.04 / −0.035em | `clamp(--font-size-display, …, 4.25rem)` |
| `title` | 28 → 38px | 500 / 1.12 / −0.025em | `clamp(chapter-size, 3vw, 2.375rem)` |
| `chapter` | 24 → 28px | 500 / 1.2 / −0.02em | `clamp(--font-size-h2, …, 1.75rem)` |
| `reading` | 19px | 400 / 1.7 / 0 | `--font-size-h4 × --eai-type-ratio` |
| `ui` | 17px | 400 / 1.5 / 0 | `--font-size-body × ratio` |
| `small` | 15px | 400 / 1.45 / 0 | `--font-size-small × ratio` |
| `label` | 13px | 600 / 1.3 / 0.08em, Versalien | `--font-size-caption × ratio` |

Die Rollen sind keine zweite Skala: Die Bedienrollen sind je eine Stufe der
Skala mal `--eai-type-ratio` (17/16 — das Mockup ist auf 17px Oberfläche
gesetzt, die Skala auf 16px), die Überschriftsrollen wachsen fließend von einer
Stufe der Skala bis zum Wert des Mockups. Wer nur eine Größe braucht, nimmt die
Skala; wer eine Rolle setzt, nimmt den Satz. Die Schrift selbst (Manrope,
variabel 200–800) liefert das Theme.

**Abstand — ein Achter-Rhythmus**, `--eai-space-1` bis `-8`, benannt nach dem
Zweck: eng Zusammengehöriges, verwandte Bedienelemente, Überschrift zu ihrem
Inhalt, innerhalb eines Abschnitts, zwischen Abschnitten. Wo ein Abstand nicht
auf der Liste steht, ist das ein Hinweis auf das Layout und nicht auf eine
weitere Zahl.

**Form** — `--eai-radius`, `--eai-radius-lg`, `--eai-radius-pill`. `0` und
`50%` sind Formen und keine Werte; die dürfen roh dastehen.

**Farbe** — Flächen (`--eai-bg`, `--eai-surface`, `--eai-line`, seit 1.6.1
`--eai-sunk` für die abgesenkte Fläche), Schrift darauf (`--eai-fg`,
`--eai-muted`, `--eai-faint`), Akzent und Marke. Für die Punkte des Wegs
`--eai-dot` (offener Punkt) und `--eai-field` (Punktraster); alle drei neuen
Rollen sind aus Grund, Linie und Schrift gerechnet und gehen mit dem Theme. Rollen,
keine Farbnamen: wer `--eai-muted` liest, bekommt „gedämpfter Text" und nicht
„grau".

**Herkunft** — `--eai-ai-wash` und `--eai-ai`. Ein Lavendel, das quer durch
die Suite markiert „hier ist KI im Spiel": an Funktionskacheln,
Empfehlungsmarken, Bausteinen des Strategieassistenten, im Launcher. Es ist
kein Zustand und kein Akzent, sondern eine Herkunftsangabe. Den Namen
`--lh-pastel-ai` gab es längst; definiert war er nirgends, sechs Stellen
hielten ihn nur über ihren Rückfallwert am Leben.

**Zustand** — `--eai-success`, `--eai-warning`, `--eai-danger`, jeweils mit
einem `-wash` als Fläche und der starken Farbe als Text darauf. Sie gehören
**nicht** zum Akzent: der Akzent sagt „hier entlang", ein Zustand sagt „so
steht es". Bis zum 05.09.2026 führten die Plugin-Hüllen eigene Werte — Erfolg
war ein Türkis mit 2,71:1 auf Weiß, Warnung war die Markenfarbe selbst mit
2,58:1. Beides zu schwach für Text nach WCAG 1.4.3, und eine Warnung, die
aussieht wie der Akzent, ist keine. Die Nachfolger tragen 5,07:1 (Erfolg),
7,09:1 (Warnung) und 6,60:1 (Gefahr).

### Symbole: zwei Sätze, und sie sind nicht austauschbar

**Im Inhalt: Lucide.** Kachelsymbole, Einträge im
Launcher, die Zeichnungen auf den Kacheln — aus
`local_elediaai_core/pix/lucide.svg` über `lucide_icon::render()`.

**Im Chrome: Font Awesome**, also Moodles eigener Satz. Alles, was dauerhaft
in der Leiste oder in einer Bildschirmecke steht. Die Glocke kommt als
`fa-bell` aus dem Kern; wer sich danebenstellt, stellt sich in diese Reihe.
Über `pix_icon()` beziehungsweise den pix-Helfer, damit Moodles Symbolsystem
die Zuordnung macht und nicht das Plugin.

**Gefüllt oder Kontur entscheidet das Paar, nicht die Regel.** Eine gefüllte
Glyphe trägt bei 15px sichtbarer Zeichnung deutlich mehr Farbe als eine
Kontur derselben Größe; nebeneinander wirkt die Kontur dünn, auch wenn beide
gleich groß gemessen sind. Zeichen, die zusammen stehen, müssen deshalb
dasselbe Gewicht haben — quer über die ganze Oberfläche lässt sich das nicht
verordnen, weil der Kern seine eigenen mitbringt.

Am 09.09.2026 durchgespielt an den beiden Knöpfen unten rechts: erst standen
sie als Lucide-Konturen neben einer gefüllten Glocke und wirkten dünn, dann
beide gefüllt — und das gefüllte `fa-circle-question` war ein Ring im Ring,
weil der Knopf schon der Kreis ist. Geworden sind es ein bloßes `fa-question`
und eine Kontur-Blase: zwei leichte Zeichen, die zueinander passen.

Zwei Zahlen, die dabei entstanden sind und beim nächsten Mal Zeit sparen: der
Launcher zeigt **15px** sichtbare Zeichnung, die Glocke steht auf
`font-size: 16px`.

**Ein Fallstrick beim Dokumentieren:** ein Mustache-Kommentar endet an den
ersten `}}`. Wer den pix-Helfer darin ausschreibt, beendet den Kommentar
mittendrin — der Rest steht danach als Text auf der Seite. Einmal passiert,
am selben Tag.

### Was ein Plugin darf und was nicht

**Darf:**

- Token lesen: `font-size: var(--font-size-small)`.
- Eigene Token **aus** Suite-Token ableiten, wenn es einen eigenen Namensraum
  führt: `--eac-accent: var(--eai-accent)`. So bleibt eine plugin-eigene
  Stellschraube erhalten, ohne dass die Farbe zweimal existiert.
- Rohe Werte dort setzen, wo es keine Rolle gibt: Zustandsfarben (Fehler,
  Erfolg), die Größe eines Zeichens, `0` und `50%`.

**Darf nicht:**

- Eine Schriftgröße als Zahl schreiben. 13px, 15px und 17px gibt es in dieser
  Suite nicht.
- Eine Rollenfarbe als Hex-Wert schreiben.
- `var(--eai-x, #abc)` mit Rückfallwert. Jedes Plugin hängt an Core; der
  Rückfall ist eine zweite Wahrheit, die niemand pflegt.
- `!important` ohne Kommentarzeile darüber, die sagt, wogegen es sich wehrt.

### Wer das nachhält

- **`ci/design-lint.php`** prüft die Quelle — vier CSS-Regeln und den
  Seitentyp (`seitentyp`, siehe „Aussehen — die gemeinsame Seitenhuelle"), läuft je Plugin in
  der Stage `lint`. Liest `.css`, `.scss`, `.php` und `.mustache`, denn die
  Suite gibt CSS auch aus PHP und aus `<style>`-Blöcken aus.
- **`ci/design-measure.mjs`** prüft das Ergebnis im Browser und vergleicht zwei
  Themes miteinander.
- **Die Entwicklerseite** `local/elediaai_core/developer.php` zeigt denselben
  Vertrag an der laufenden Installation: aufgelöste Token mit ihrer Herkunft,
  die Skalen gerendert, die Bausteine live. Sie hängt am Setting
  `local_elediaai_core/developerdocs` und ist ohne `moodle/site:config`
  unerreichbar.

Beides zusammen ist der Nachweis: der Lint sagt, was geschrieben steht, der
Messlauf, was ankommt. Ein Plugin kann sauber geschrieben sein und trotzdem
falsch aussehen.

### Eine Reihe Knöpfe ist eine Flex-Zeile, keine Kette von Abständen

`theme_elediaai` überschreibt `.btn` auf `display: inline-flex` mit
`min-height: 2.25rem`; Bootstrap richtet denselben Knopf `vertical-align:
middle` aus. Ein Element daneben, das **kein** `.btn` ist — typisch ein
`<form class="d-inline-block">` um einen Submit herum — hängt dagegen auf der
Grundlinie und hat keine Mindesthöhe. Die beiden stehen dann sichtbar
versetzt, und zwar nur im Suite-Theme: unter Boost fällt es nicht auf.

Deshalb: mehrere Aktionen nebeneinander kommen in **einen** Container,

```php
['class' => 'd-flex flex-wrap align-items-center gap-2 mt-3']
```

und die einzelnen Knöpfe tragen **keine** eigenen `mt-*`/`me-*`. Das trägt
auch den zweiten Fehler ab, den die Einzelabstände begünstigen: ein Knopf mit
`mt-3` neben einem ohne. Gefunden am 08.09.2026 im Kursautor, siehe
`local/elediaai_coursegen/index.php`.

**Nebenbefund:** `mr-2`/`ml-2` sind Bootstrap 4. Moodle 5 liefert sie noch
über `theme/boost/scss/moodle/bs4-compat.scss` aus, markiert sie aber mit
`deprecated-styles()` — im Theme-Designer-Modus und auf jeder Behat-Site
bekommt so ein Element einen roten Rahmen und den eingeblendeten Text
„Deprecated style in use (.mr)". Die Suite schreibt `me-*`/`ms-*`.

---

## Der Weg durch den Kurs: `course_path` und die Bausteine (seit 1.6.1)

adr08. Ein Datenbauer und drei Bausteine, die Format, Theme und Dashboard
gemeinsam nutzen. **Die Namen unten sind ein Vertrag** für die Pakete C
(`format_elediaai`), D (`theme_elediaai`) und E (die Zeile).

### Datenbauer

```php
use local_elediaai_core\local\course_path;

$path = course_path::for_course($course, $userid);   // 0 = angemeldete Person
$path->is_tracked();         // false: kein "hier", kein Fortschritt
$path->has_progress();       // verfolgt und mindestens ein verfolgter Schritt
$path->is_complete();        // alle verfolgten Schritte erledigt
$path->get_chapters();       // chapter[] ohne Einstieg; get_chapters(true) mit
$path->get_intro();          // Abschnitt 0 oder null
$path->get_chapter(2);       // nach Abschnittsnummer
$path->get_steps();          // flache Liste, ohne Einstieg; (true) mit
$path->find_step($cmid);
$path->next_step();          // der Schritt mit Zustand "here" oder null
$path->current_chapter();    // dessen Kapitel oder null
$path->count_chapters(); $path->count_chapters_done();
$path->count_steps(); $path->count_tracked(); $path->count_done();
course_path::reset_caches(); // nach einer Abschlussänderung in derselben Anfrage
course_path::from_chapters($chapters, $tracked);  // aus Daten (Tests, Muster)
```

`course_path\chapter`: `number` (Abschnittsnummer), `position` (1-basiert
unter den Kapiteln, die die Person sieht; 0 für den Einstieg), `sectionid`,
`name`, `url`, `steps`, `done`, `tracked`, `total`, `state`, `hidden`,
`restricted`, `reachable`; `is_intro()`, `is_complete()`, `counts()`
(`[erledigt, verfolgt]` wie `section_presentation::completion_counts()`).

`course_path\step`: `cmid`, `name`, `url` (`''` ohne Ziel), `modname`,
`state`, `tracked`, `reachable`, `chapter` (Abschnittsnummer des Kapitels),
`sectionid` (Abschnitt, in dem die Aktivität steht), `insubsection`;
`is_done()`, `is_here()`. Zustände: `course_path::OPEN|HERE|DONE`.

**Namen ausgeben (seit 1.8.1, ai_suite#298).** `chapter->name` und
`step->name` sind **formatiertes HTML**, wie Moodle sie liefert
(`get_section_name()`, `cm_info::get_formatted_name()`, beide über
`format_string()`): Entities maskiert (`A &amp; B`), Filter angewandt,
Mehrsprach-Markierung aufgelöst, Tags je nach `formatstringstriptags`
entfernt. Dasselbe gilt für alles andere aus `format_string()` (Kursname,
Kursbereich über `get_formatted_name()`). Die Regel für Abnehmer:

| Wo | Wert | Mustache |
|---|---|---|
| allein im Elementinhalt (`<a>Name</a>`, `<p>Name</p>`) | `$chapter->name` | `{{{name}}}` |
| zusammengesetzte Beschriftung („Kurs · Kapitel 2 · Name“) | `$chapter->plain_name()`, `course_path::plain_text($coursename)` | `{{meta}}` |
| `aria-label`, `title`, `alt`, `data-*` | `plain_name()` | `{{label}}` |
| Platzhalter in `get_string()` | `plain_name()` | Ergebnis mit `{{…}}` |
| Daten für JavaScript (`textContent`) | `plain_name()` | – |

Unmaskiert (`{{{…}}}`) nur, wo der Wert sicher aus `format_string()`,
`get_section_name()` oder `get_formatted_name()` stammt, nie nach
`plain_text()`: der aufgelöste Text kann `<` enthalten. `plain_text()` entfernt
erst die Tags und löst dann die Entities auf, damit ein maskiertes
`&lt;b&gt;` Text bleibt. Wer `{{name}}` auf einen formatierten Namen setzt,
maskiert doppelt (`A &amp;amp; B`) – das war #298.

**Die Zählregel** (wie der Kurs-Canvas, Gleichstand per Test):
Kapitel sind die obersten Abschnitte, die das Format der Person zeigt
(`is_section_visible()`); Schritte sind Aktivitäten mit
`is_visible_on_course_page() && is_of_type_that_can_display()`; ein
Unterabschnitt ist kein Schritt, sein Inhalt steht an seiner Stelle im Kapitel,
wenn die Person ihn öffnen darf; erledigt heißt `COMPLETE`, `COMPLETE_PASS`
oder `COMPLETE_FAIL`. Abschnitt 0 zählt in keine Summe.

**„Hier“** ist der erste verfolgte, nicht erledigte Schritt in Kursreihenfolge,
der sichtbar und erreichbar ist (`uservisible`), in einem Kapitel, das weder
verborgen noch eingeschränkt ist, und nicht im Einstieg. Höchstens einer.

**Kosten:** je Kurs und Person einmal pro Anfrage gebaut, aus
`get_fast_modinfo()` und `completion_info`. Für die angemeldete Person lädt
`get_data(..., true)` den Abschlussstand des Kurses mit einer Abfrage in den
Moodle-Cache; für andere Personen fragt `completion_info` je Aktivität (wie
überall im Kern).

**Rechte:** `course_path` prüft keine. Für die angemeldete Person ist das
richtig (sie sieht ihren eigenen Stand); wer den Weg einer anderen Person
zeigt, prüft vorher, ob er deren Abschluss sehen darf (etwa
`report/progress:view` im Kurskontext).

### Bausteine

Alle drei sind `named_templatable`; `$OUTPUT->render($baustein)` genügt.

| Klasse | Vorlage | Bau |
|---|---|---|
| `output\progress_arc` | `local_elediaai_core/progress_arc` | `progress_arc::from_path($path, progress_arc::SIZE_SMALL\|MEDIUM\|LARGE)` oder `new progress_arc(string[] $states, bool $tracked, string $size, ?bool $complete, bool $started)` |
| `output\progress_lines` (seit 1.11.0) | — (Kontext für die Vorlage des Aufrufers) | `progress_lines::from_path($path)`: `line1`, `line2`, `line1hidden`, `spoken`, `drawn`; `->export()` für Mustache (`haslines`, `line1`, `line2`, `hasline2`, `line1hidden`, `spoken`, `isdrawn`) |
| `output\course_line` | `local_elediaai_core/course_line` | `new course_line($path, bool $showlabels = true, int $viewingcmid = 0, bool $includeintro = false, string $label = '', int $viewingsectionid = 0)` — `$viewingsectionid` (seit 1.6.2): Abschnitts-ID des offenen Kapitels, `.eai-line__chapter--viewing`, Name mit `aria-current="page"` |
| `output\dots` | `local_elediaai_core/dots` | `dots::from_chapter($chapter, $path->is_tracked(), dots::SIZE_SMALL\|MEDIUM)` oder `new dots(string[] $states, bool $tracked, string $size, string $label)` |

`progress_arc::geometry(int $count)` gibt die Punktlage zurück: Mitte 40/40,
Radius 30. Bis acht Kapitel stehen die Punkte `progress_arc::STEP` = 20°
auseinander, Punktradius 4, die Gruppe mittig um 180° (zwei Kapitel bei 190°
und 170°, drei bei 200°/180°/160°). Ab neun Kapiteln füllt die Gruppe das C von
250° bis 110°, der Abstand schrumpft, Punktradius 3,6, höchstens so groß, dass
zwischen Nachbarn eine Einheit Luft bleibt (greift bei 11 und 12). Über zwölf
Kapiteln (`progress_arc::MAX_DOTS`) Modus `line`: eine Linie auf demselben C,
anteilig gefüllt, mit Ring auf dem aktuellen Kapitel. Unter zwei Kapiteln
Modus `none`: `progress_arc::is_drawn($count)` ist falsch, die Vorlage rendert
nichts; der Aufrufer zeigt nur seine Textzeile (seit 1.8.7, #270).

**Die Zeilen neben dem Bogen** (`output\progress_lines`, seit 1.11.0, #270):
eine Regel für Kurskopf, Kurskarten und „Heute“. Zeile 1 setzt die Zahl fort
und wiederholt sie nicht („von 3 Kapiteln“; ohne Fortschritt oder ohne
markiertes Kapitel „Kapitel“; fertig „Alle 3 Kapitel erledigt“), Zeile 2 nennt
die Schritte („0 von 12 Schritten“, ohne Fortschritt „8 Schritte“). Ist der
Bogen gezeichnet, ist Zeile 1 vor Screenreadern zu verbergen (`line1hidden`);
`spoken` ist der Satz für Screenreader: Name des Bogens, Komma, Zeile 2. Ohne
Bogen (ein Kapitel) steht Zeile 1 für sich („1 Kapitel“, „1 Kapitel
erledigt“) und `spoken` ist „Zeile 1, Zeile 2“. Aufrufer, die eine
gemeinsame Beschriftung brauchen (Kartenlink), nehmen `spoken`; wer Bogen und
Zeilen getrennt zeigt, setzt die sichtbare Reihe `aria-hidden` und gibt
`spoken` versteckt aus (so der Kurskopf des Formats).

Die Zahl neben dem Bogen: das Kapitel, in dem man steht; ist keins markiert
oder ist der Nutzer nicht verfolgt (Lehrende, Gäste), die Zahl der Kapitel
(`iscount`, Klasse `.eai-arc__number--count`, Farbe `--eai-muted`); bei
abgeschlossenem Kurs statt der Zahl der Haken.

**Kontextfelder** — `progress_arc`: `isdrawn`, `size`, `label`, `viewbox`, `istracked`,
`isline`, `dots[] {cx, cy, r, angle, state, ishere, ringr, stroke}`,
`line {track, progress, hasmarker, mx, my, mr, mstroke}`, `hasnumber`,
`number`, `iscount`, `iscomplete`. `course_line`: `label`, `showlabels`, `istracked`,
`haschapters`, `chapters[] {number, position, positionlabel, name, url,
haslink, state, iscurrent, isintro, hidden, restricted, hassteps, steps[]
{cmid, name, label, url, haslink, state, isviewing}}`. `dots`: `size`,
`label`, `hasdots`, `dots[] {state}`.

**CSS-Klassen** — `.eai-arc` mit `--small|--medium|--large`, `--untracked`,
`--complete`; `__mark`, `__dot--open|done`, `__ring`, `__ring--line`,
`__track`, `__progress`, `__number`, `__number--count`, `__check`. `.eai-line` mit
`--labelled`, `--untracked`; `__chapters`, `__chapter--open|here|done`,
`--intro`, `--hidden`, `--restricted`, `__group`, `__steps`, `__item`,
`__step--open|here|done`, `__step--viewing`, `__dot`, `__name`,
`__position`. `.eai-dots` mit `--small|--medium`; `__dot--open|here|done`.
Stellschrauben: `--eai-arc-h` (Höhe der Zeichnung), `--eai-arc-ground`
(Fläche hinter dem Ring auf der Linie, Vorgabe `--eai-surface`),
`--eai-line-ground` (Fläche hinter dem Hof, Vorgabe `--eai-bg`).

**Zugänglich:** Bogen und Punkte sind je ein `role="img"` mit Namen aus
Sprachstrings („Kapitel 2 von 3“, „Noch nicht begonnen, 8 Kapitel“, „Kurs
abgeschlossen, 3 Kapitel“, „2 von 6 Schritten erledigt“). Die Linie ist ein
`<nav>`; jeder Punkt ist ein Link „Name, erledigt | hier geht es weiter |
offen“, der Hof setzt `aria-current="page"`, das aktuelle Kapitel
`aria-current="step"`. Trefferflächen 24 × 44px je Punkt (WCAG 2.5.8; 44 in
der Breite hätte die Linie vervierfacht), Kapitelnamen 44px hoch.

**Bewegung:** nur das Wachsen des Punkts unter dem Zeiger, hinter
`prefers-reduced-motion: no-preference`.

## Die Zeile (seit 1.6.2, #275)

Plan E-07, Stufe 1. Bestandteile:

| Teil | Ort |
|---|---|
| Regeln, Daten, Ausgabe | `classes/local/palette.php` |
| Externe Funktion | `local_elediaai_core_palette_index` → `classes/external/palette_index.php` (`type: read`, `ajax: true`) |
| Auslöser in der Leiste | `local_elediaai_core_render_navbar_output()` in `lib.php` → Vorlage `local_elediaai_core/palette_trigger` |
| Dialog | Vorlage `local_elediaai_core/palette` (natives `<dialog>`) |
| Verhalten | AMD `local_elediaai_core/palette` (`init({courseid, colourmode})`) |
| Schalter | Funktionsschalter `feature_palette_enabled` (Kachel `palette`, `palette::is_enabled()`) |

### Vertrag mit dem Theme

```html
<button type="button" class="eai-palette-trigger" data-action="eai-palette-open"
        aria-haspopup="dialog" aria-keyshortcuts="Control+K Meta+K">
    <svg class="eai-palette-trigger__icon" …></svg>
    <span class="eai-palette-trigger__label">Fragen, finden, öffnen</span>
    <kbd class="eai-palette-trigger__kbd" aria-hidden="true">Strg K</kbd>
</button>
```

- Steht ohne Wrapper in `#usernavigation` (Moodles `navbar_plugin_output`).
  Der Kern gibt ihn serverseitig aus; anders als der Roboter wird er nicht
  per Skript in die Leiste geschoben.
- Das CSS des Kerns nutzt `.eai-palette-trigger` (eine Klasse), das Theme
  `.navbar .eai-palette-trigger` und gewinnt damit ohne Nachdruck.
- Auf einem Mac schreibt das Modul `⌘K` in den `kbd`
  (`data-region="eai-palette-shortcut"`).
- Jedes Element mit `data-action="eai-palette-open"` öffnet die Zeile; ein
  Theme kann so einen zweiten Auslöser (etwa im Dashboard) setzen, ohne Code.

### Farbmodus

Die Aktion „Dunkel/Hell einschalten“ gehört dem Theme. Der Kern lädt
`theme_elediaai/colourmode` nur, wenn `palette::colourmode_available()` ja
sagt (Theme der Seite ist theme_elediaai oder erbt davon, Build vorhanden),
und bietet die Aktion nur an, wenn das Modul `toggle()` exportiert. Die
Beschriftung richtet sich nach `current()` (`'dark' | 'light'`), sonst nach
`data-bs-theme` an `<html>`.

### Übergabe an den Tutor

Der Kern hängt nicht vom Tutor ab. Er fragt das Dokument:

```js
document.querySelector('.elediaai-chat-root[data-region="elediaai_tutor"][data-tutor-ready]');
```

und schickt die Frage als abbrechbares Ereignis:

```js
const event = new CustomEvent('block_elediaai_tutor:ask', {detail: {question}, cancelable: true});
document.dispatchEvent(event);
// event.defaultPrevented === true: ein Tutor hat sie angenommen.
```

Name, Logo und ob der Tutor aus einem Kurs antwortet, liest die Zeile aus
`data-tutor-name`, `data-tutor-logo`, `data-tutor-grounded` an derselben
Wurzel. Die Gegenseite beschreibt `block_elediaai_tutor/docs/03-dev-doc.md`.

### Daten und Rechte

`palette::index(int $courseid)` rechnet immer für `$USER`; es gibt keinen
Nutzerparameter. Kurse: `enrol_get_my_courses()` (aktive Einschreibung,
höchstens 500). Schritte nur, wenn die Person eingeschrieben ist oder den Kurs
ohne Einschreibung betrachten darf (`is_viewing`); Gastzugang zählt nicht.
Aus `course_path` fallen Kapitel ohne Zugang (`chapter->reachable`) und
Schritte ohne Zugang oder ohne URL. Bewertungen bei `moodle/grade:viewall`
oder `moodle/grade:view`, Teilnehmer/innen bei
`moodle/course:viewparticipants`. Alle Texte gehen als Klartext hinaus
(`strip_tags` + `html_entity_decode`); das Modul schreibt sie mit
`textContent`.

### Barrierefreiheit

Natives `<dialog>` mit `showModal()`: die Seite dahinter ist inert, Esc
schließt. Das Feld ist `role="combobox"` mit `aria-controls` auf die Listbox
und `aria-activedescendant` auf die gewählte Zeile; Gruppen sind
`role="group"` mit `aria-labelledby`. Die Trefferzahl geht nach 450 ms Pause
in eine `role="status"`-Zeile. Tab verlässt das Feld nicht (der Dialog hat
nur dieses eine Bedienelement); mit Tutor-Zeile fragt Tab den Tutor. Der
Fokus kehrt beim Schließen dorthin zurück, wo er vorher stand.

Das globale Tastenkürzel greift nicht, wenn das Ereignis aus `input`,
`textarea`, `select` oder `contenteditable` kommt; Ereignisse aus dem
Editor-iframe (TinyMCE) erreichen das Dokument ohnehin nicht.

### `--eai-mark`

Bogen, Linie und Punkte zeichnen „erledigt“ und „hier“ mit
`var(--eai-mark, var(--eai-accent))`. Der Kern definiert `--eai-mark` nicht;
ein Theme setzt es, wenn sein Akzent als Grafik auf Weiß keine 3:1 hält
(WCAG 1.4.11; das Markenorange `#f98012` hat 2,58:1). So bleibt der Akzent der
Bedienelemente unberührt.

### Registry und Themes

Beide Registries (`feature\registry`, `health\registry`) entdecken Provider
mit `core_component::get_component_classes_in_namespace(null, 'elediaai_core')`.
Die Klassenkarte dahinter enthält alle Plugin-Typen, Themes eingeschlossen;
`theme_elediaai\elediaai_core\feature_provider` wird ohne Änderung gefunden
(`tests/registry_theme_discovery_test.php`). Seit 1.6.2 steht die Kachel
`theme` in `registry::ALWAYS_ON`: ein Theme wählt man in der Darstellung,
ein Schalter auf seiner Kachel hätte nur einen ungelesenen Wert gespeichert.

## Erweiterungspunkt: neues Feature anbinden

1. Im neuen/bestehenden Sub-Plugin eine Klasse `<frankenstyle>\elediaai_core\feature_provider` in `classes/elediaai_core/feature_provider.php` anlegen, die `local_elediaai_core\feature\feature_provider` implementiert.
2. In `get_descriptors()` einen `descriptor` mit stabiler `id`, `component`, lokalisiertem `name`/`description`/`detaildescription`, `keyfeatures`, `icon`, optionaler `launchurl`, `capability` und `configurl` liefern.
3. Soll eine Roadmap-Kachel ersetzt werden, dieselbe `id` wie der Stub verwenden und `comingsoon` weglassen/auf `false` setzen.
4. Eine in-Shell-Einstellungsseite als `configurl` liefern, damit das Zahnrad in Zone A erscheint. Wenn das Plugin eigenstaendig ohne Suite/Core laufen muss, diese Seite mit einem Shell-Fallback bauen. `/admin/`-URLs werden in der Feature-Section-Nav abgewiesen.
5. Caches leeren. Die Funktion erscheint automatisch in der Suite; kein Code im Umbrella-Plugin noetig.

## Abhaengigkeiten und Integrationspunkte

- Keine UI-Runtime-Abhängigkeit: `output\plugin_page`, `output\plugin_shell`,
  `output\icon_kit` und das Handbuch-Rendering gehören zu Core. Lediglich der
  `lernhive_session_compose`-Hook bleibt eine defensive, optionale Integration
  (ADR-P15 Stufe 2).
- `core_ai` — `manager::process_action()` (von Sub-Plugins und vom Session-Composer genutzt), `ai_action_register` + Detailtabellen (Audit-Quelle), Capability `moodle/ai:viewaiusagereport`.
- `core_reportbuilder` — `system_report_factory` als Host des Audit-Reports.
- `\core\lock` — Lock-Factory `local_elediaai_core_quota` fuer die atomare Quota-Reservierung.
- `aiprovider_eledia`, `block_elediaai_tutor` — Konsumenten von `quota_manager`.
- Hook `before_standard_top_of_body_html_generation` — Launcher-Injektion.

## Capabilities

`db/access.php` ist leer: seit dem Wegfall des kursgebundenen Teacher-Dashboards (2026-09-06) fuehrt das Plugin keine eigene Capability mehr. Der Audit-Zugang nutzt weiterhin die Core-Capability `moodle/ai:viewaiusagereport` bzw. den Admin-Only-Modus aus `audit_config`. Site-Config-Aktionen (Settings-Cog, Audit-Einstellungen, Quota-Limits) sind ueber `moodle/site:config` gegated. Die Token-Quota selbst ist **keine** Capability-Frage: sie wird ueber den Rollen-Archetyp-Bucket aus `quota_manager::role_bucket()` aufgeloest.

## Technische Constraints

- Das Plugin benoetigt Moodle-Bootstrap; isolierte Ausfuehrung ist nur begrenzt moeglich.
- Ausser den Quota-Zaehlern legt es keine eigenen Daten an; das Audit ist nur so vollstaendig wie die Core-`core_ai`-Protokollierung.
- Die Token-Quota greift nur, wenn der aufrufende Provider sie aufruft. Sie ist ein Vertrag zwischen Suite und Provider, keine Core-Schranke: ein `core_ai`-Provider, der `quota_manager` nicht nutzt (z. B. `aiprovider_openai` direkt), wird nicht gedeckelt.
- Die Quota-Reservierung braucht eine funktionierende `\core\lock`-Factory; ohne Lock wird der Request abgewiesen statt ungezaehlt durchgelassen.
- UI-Ausgaben sollen ueber die LernHive Plugin-Shell, Mustache und AMD laufen — kein eigenes Chrome.
- Provider-Verwaltung ist `core_ai`-Hoheit; das Plugin pflegt keine API-Keys.

## CI-Fehlerdiagnose

Die repositoryweite Forgejo-CI schreibt bei fehlgeschlagenen Testschritten die
Ausgabe zusätzlich nach `$RUNNER_TEMP/ci-output.log`. Ein nachgelagerter,
fehlertoleranter Schritt extrahiert daraus die ersten relevanten Zeilen und
setzt über die Forgejo-API den Commit-Status `ci-fixer/error`; dessen
`target_url` verweist auf den konkreten Lauf. Der CI-Fixer erhält bei einem
roten `main`-Push außerdem genau einen POST an das Secret
`CI_FIXER_WEBHOOK_URL`. Die URL wird weder im Workflow noch in einem Status
gespeichert. Da Forgejo-Job-Logs und Artifacts für den CI-Fixer nicht
zuverlässig lesbar sind, ist der Commit-Status der maschinenlesbare
Fehlerkanal. Der gemeinsame Helper erzeugt das Status-JSON mit dem in allen
fünf Prüf-Images verfügbaren Node.js; PHP ist dafür keine implizite
Laufzeitabhängigkeit. `scripts/ci-fixer-status.test.mjs` prüft den Boundaries-
Fehlerpfad gegen einen lokalen HTTP-Endpunkt und erwartet genau einen
erfolgreichen Status-POST.

## Linie in schmalen Behältern (1.8.2, ai_suite#302)

`.eai-line` ist ein Container (`container: eai-line / inline-size`) und nimmt
mit `inline-size: 100%` die volle Breite seines Platzes ein: ein Container
mit Größeneindämmung hat keine Breite aus seinem Inhalt und fiele in einem
Flex-Elternteil sonst auf null. Wer die Linie einbaut, gibt ihr deshalb einen
Platz mit eigener Breite (Block oder Flex-Eintrag mit Grundbreite).
`.eai-line__chapter` trägt `max-inline-size: 100%`; das begrenzt die
Ausgangsgröße eines Flex-Eintrags und wirkt auch gegen `flex: none` aus einem
Theme. Unter `@container eai-line (max-width: 30rem)` sind die Schritte
ausgeblendet und `.eai-line__name::before` ist der Kapitelpunkt; Position,
`.eai-line__text` und `.eai-line__state` (Export `statelabel`, Strings
`path_chapter_*`) bleiben als zugänglicher Name, nur unsichtbar.

## Linie in einer Reihe (1.8.4, ai_suite#307)

Die Linie mit Namen (`.eai-line--labelled`) bricht nicht mehr um. Drei
Zustände (voll, Fokus, knapp) wählt CSS: `course_line::mode_classes()`
schätzt die Breite des vollen und des Fokuszustands in px
(`mode_widths()`: Schritt 24 px, offener Schritt 32, Name 7,6 px je Zeichen
plus 14, Verbinder 36 bzw. 12, Kapitelpunkt 44, Fokusname höchstens 160,
Zugabe 16) und rundet auf Stufen zu 4rem zwischen 16 und 128rem
(`bucket_rem()`); daraus die Klassen `eai-line--focus-NN` und
`eai-line--full-NN`. In `styles.css` steht für jede Stufe eine
`@container eai-line (min-width: NNrem)`-Regel, die an `.eai-line__chapters`
nur Variablen setzt (`--eai-o-*` für andere Kapitel, `--eai-f-*` für das
Fokuskapitel, `--eai-conn-*` für Verbinder); ohne passende Stufe gilt
„knapp“. `test_every_step_has_its_container_rule` hält Server und CSS
zusammen: Wer `BUCKET_*` ändert, ändert die Regeln mit. `.eai-line--labelled`
hat `overflow: clip` als Sicherheitsnetz; die Selektoren tragen
`.eai-line.eai-line--labelled` und schlagen damit Regeln eines Themes für Band
und Streifen mit einer Klasse weniger. Der Namenslink trägt `aria-label` und
`title` (`chapterlabel`); der sichtbare Name steht in `.eai-line__label`.

### Feinschliff 1.8.5

Jede Punktreihe ist 44 px hoch (`.eai-line__steps { height: 44px }`,
Namenslink `min-block-size` 44 px, Punkt per Flex zentriert); Verbinder
`margin-top: 21px` plus halbe Linie. Kein `min-height` neben
`min-block-size` setzen: beide sind dieselbe Eigenschaft, die spätere gewinnt.
Gleiche Verbinder: Kapitel ab dem zweiten `flex: 1 1 auto`, Verbinder
`flex: 1 1 0`, Gruppe `flex: 0 1 auto`. Der Name des Fokuskapitels ist
knapp das absolut positionierte `.eai-line__label` unter dem Punkt, im
Fokuszustand der absolut positionierte Namenslink unter den Schritten
(`--eai-f-linkpos`, `--eai-f-labelpos`); Ausrichtung über die Klassen
`eai-line__chapter--align-start|center|end` und `--eai-line-at` am Kapitel,
Breite `--eai-align-room` aus `100cqi`. Variablen, die auf solche
Kapitelwerte zurückgreifen, werden am Element des Namens aufgelöst; an der
Liste setzt eine Stufe deshalb nur Schalter (`--eai-f-namemax: initial`
lässt den Rückfall greifen).

## Bewegung: Token, Bogen und Linie (1.12.0, ai_suite#270)

Token in `:root` (`styles.css`): `--eai-motion-short|medium|long`
(120/220/420 ms), `--eai-motion-stagger` (40 ms), `--eai-ease-out`
(Auslauf), `--eai-ease-spring` (Feder, leichtes Überschwingen),
`--eai-ease-move` (Ortswechsel), `--eai-lift` (−3 px). Unter
`prefers-reduced-motion: reduce` sind Dauern, Staffel und Hub null; das Theme
setzt sie in Behat ebenso. Wer Bewegung baut, nimmt diese Werte und animiert
nur `transform`/`translate`/`opacity`.

Bogen: erledigte Punkte als Paar (`eai-arc__under` grau, 0,85, darüber
`eai-arc__fill`), `eai-dot-in` mit `--i` × Staffel, Füllung `backwards`
(sonst hielte die Animation `transform` fest). `with_link($url, $label,
$hints)` macht Bogen und Zahl zu einem `<a>`; Hinweise nur im Punktmodus und
nur mit genau einem je Kapitel. Linie: dieselbe Füllung über `::before` (grau)
und den Punkt selbst; `hook_callbacks::line_memory()` merkt sich beim
Verlassen einer Seite, ob sie eine Linie hatte, und setzt auf der nächsten
`data-eai-line-stays` vor dem ersten Zeichnen. `amd/src/line.js` hört auf
`core_course:manualcompletiontoggled` und ändert Zustand, Namen und Ring als
Vorschau der Regel von `course_path`.


Seit 1.13.1 zählt die Zahl mit (`.eai-count` in `styles.css`): die Ziffern
stehen im Dokument (Breite, Text für alle Leser), eine registrierte ganze Zahl
`--eai-n` läuft per `steps(N, jump-start)` im Abstand der Punkte, ein
`::after` mit `counter()` zeigt sie, `--eai-counting` blendet zwischen Ziffern
und Zähler. Takt beim Zählen 240 ms (`--eai-arc-unit`; 1.13.1: 120 ms), Weg ≤ 960 ms. Seit 1.13.3 füllt sich der Bogen bei
jedem Erscheinen („Heute“ und Kurshauptseite); `data-eai-line-stays` gilt nur
noch für die Linie. Variante
„auch die Schrittzahl in der Zeile zählt“ wurde gefilmt und verworfen (zwei
Zähler im selben Fenster flimmern, Nachweis `shots/h/325/`).
## Zeile: Herkunft des Fokus und Touch (1.8.2)

`palette.js` merkt sich als Rückgabeziel das Element, das den Fokus hatte,
wenn ein nicht echter Klick (`event.isTrusted === false`) den Auslöser trifft
(`originOf()`); sonst den Auslöser. Bausteine, die die Zeile über
`trigger.click()` öffnen, sollten vorher selbst den Fokus haben (Safari und
Firefox auf dem Mac fokussieren Knöpfe beim Klick nicht). Unter
`(pointer: coarse)` zeigt der Dialog `.eai-palette__close`
(`data-action="eai-palette-close"`) statt der Tastenhinweise. Im Layout
`secure` gibt es weder Zeile noch Starter.
