# Changelog — local_elediaai_core

Wesentliche Änderungen, neueste zuerst. Version = `release` aus version.php.
Format angelehnt an Keep a Changelog.
Frühere Stände siehe git log.

## [1.16.0] – 2026-12-10

Version 2026121003. Strukturierte Ausgabe für einen KI-Aufruf (#327).

### Neu

- `quota_aware_ai_manager::process_action()` nimmt als letzten Parameter `$responseformat` (`['type' => 'json_object']` oder `json_schema`). Der Wunsch gilt für die Dauer dieses Aufrufs und wird danach, auch nach einem Fehler, zurückgesetzt; der Anbieter fragt ihn mit `current_response_format()` ab, wie die Obergrenze der Antwort mit `current_max_completion_tokens()`. Ohne Angabe ändert sich nichts.

## [1.15.0] – 2026-12-10

Version 2026121001. Diagramm-Layouter und SVG-Bereinigung liegen jetzt im Kern.

### Neu

- `local\diagram_layout` (Strukturdiagramme: Ablauf, Eingabe/Verarbeitung/Ausgabe,
  Kreislauf, Hierarchie, Vergleich, Zeitleiste) und `local\svg_sanitizer`
  (Positivliste, baut ein neues Dokument; `fit()` passt es an) mit ihren Tests.
  Die Klassen lagen bisher als Kopie in zwei Plugins der Suite; es gibt jetzt
  eine Quelle (#337).

## [Unreleased]

## [1.14.7] – 2026-12-09

Version 2026120901. Hilfe in der eingestellten Sprache, eine Hilfeseite für
alle Plugins.

### Geändert

- `doc.php` ist die eine Hilfeseite der Suite. Neu: Parameter `id` (Kurs);
  aus einem Kurs geöffnet läuft sie im Kurskontext mit Seitentyp `incourse`
  und ohne Hülle der Suite. Rückweg und Reiter der Suite nur noch für
  Personen mit Zugang zur Übersicht.
- `feature_docs::file_in()` und `file()` wählen die Anleitung in der
  Reihenfolge Sprache der Person, Elternsprachen laut Sprachpaket
  (`get_parent_language()`), Teil vor dem ersten Unterstrich, `en`, dann
  `02-user-doc.md`. Bisher fehlte der Schritt `en`. `file_in()` nimmt die
  Sprache optional (sonst `current_language()`).
- `help_document::clean()` nimmt Klammereinschübe mit Verweis auf ein
  Nachbardokument auch dann heraus, wenn der Verweis nicht vorn steht
  (`(`q15` in `04-tasks.md`)`). Bisher blieb so ein interner Hinweis in der
  Anleitung des Kerns sichtbar.
- `feature_docs::can_read()`, `resolve()` nehmen optional den Kurs.
- Das `<article>` der Seite trägt `lang`, wenn der Dateiname die Sprache nennt.

### Hinzugefügt

- Vertrag `local\doc_access_provider`: ein Plugin sagt mit
  `<component>\elediaai_core\doc_access_provider::context(?stdClass $course)`,
  wer seine Doku liest. Erlaubt ist, was die Regel des Plugins oder (ohne
  Kurs) eine sichtbare Kachel erlaubt.
- `feature_docs::help_url()`, `context()`, `languages()`, `language_of()`.
- Behat-Schritte `the minimal "<lang>" language pack is installed` und
  `I visit the documentation of "<component>" in the course "<kurz>"`.

### Paketbau

- `release/free-docs-include.txt` nimmt Muster (fnmatch);
  `<plugin>/docs/02-user-doc*.md` bringt alle Sprachfassungen ins freie
  Paket, die Bilder von Tutor und KI-Quellen je Sprache über
  `screenshots/de/*.png` und `screenshots/en/*.png`. Ein fester Pfad muss
  weiter existieren, ein Muster darf leer sein.

### Upgrade

- Kein Schema, keine Einstellung. Tutor-Block, KI-Quellen, LiteRAG, MCP und
  Übersetzung verlangen diese Version, sobald sie ihre `help.php` abgeben.

## [1.14.6] – 2026-12-09

Version 2026120900. ai_suite#225.

### Hinzugefügt

- `quota_manager::record_usage()` und `commit()` nehmen den optionalen
  Parameter `bool $countrequest = true`. Mit `false` werden die Tokens in
  Stunde, Tag und Monat gebucht, ohne `requestcount` zu erhöhen, auch beim
  ersten Buchen in ein neues Fenster (Zähler 0 statt 1). Für Tokens, die der
  Person gehören, die sie aber nicht angefragt hat: den Hintergrundverbrauch
  des Agenten (Chat-Engine 1.10.2).
- Abwärtskompatibel: Ohne den Parameter bleibt alles wie bisher, kein
  bestehender Aufrufer ändert sich. `requestcount` wird nirgends begrenzt oder
  ausgewertet, nur im Datenschutz-Export ausgegeben.

### Upgrade

- Kein Schema, keine Einstellung, keine Datenkorrektur.

## [1.14.5] – 2026-12-07

### Behoben

- Moodle 4.5: `audit_didactic.php` prüfte nicht, ob der KI-Bericht von Moodle
  verfügbar ist, und lehnte mit der Capability `moodle/ai:viewaiusagereport`
  ab, die es dort nicht gibt (im Entwicklermodus eine Ausnahme, sonst
  `[[ai:viewaiusagereport]]` auf der Seite). Jetzt wie `audit_technical.php`
  die Seite „nicht verfügbar“.

## [1.14.4] – 2026-12-07

### Behoben

- Moodle 4.5 (Bootstrap 4) kennt `.visually-hidden` nicht; die
  Statusmeldung der Befehlspalette stand dort sichtbar. `styles.css` bringt
  die Regel für `.eai-palette` mit, mit den Werten von Bootstrap 5; ab
  Moodle 5.0 ändert sie nichts.
- Moodle 4.5: Die Protokollseiten (`audit_actions.php`, `audit_technical.php`)
  brachen mit einem Fatal Error ab, weil die Berichts-Entitäten `turn` und
  `action` kein `initialise()` hatten (in 4.5 abstrakt) und
  `#[\Override]` an Methoden stand, die 4.5 in `base` nicht kennt. Der Trait
  `initialise_entity` tut, was die 5.x-Fassung tut.
- Moodle 4.5: Kurspfad und Befehlspalette brachen ab, weil
  `cm_info::is_of_type_that_can_display()` erst ab 5.0 existiert;
  `course_path::is_listed()` nimmt auf 4.5 jeden Aktivitätstyp als
  darstellbar (die Unterscheidung kam erst mit 5.0).
- Moodle 4.5: Eine abgeschnittene KI-Antwort meldete statt des Hinweistexts
  den internen Schlüssel `responsetruncated`, weil der Konstruktor der
  Antwort dort einen Parameter weniger hat. `quota_aware_ai_manager` baut die
  Antwort jetzt mit benannten Argumenten.
- Tests laufen unter PHPUnit 9 (Moodle 4.5): `@dataProvider` neben dem
  Attribut, `get_error()` nur ab 5.0 geprüft.

## [1.14.3] – 2026-12-07

### Behoben

- Upload-Textauszug: Ein gescanntes PDF ohne Textebene liefert nicht mehr Zeichensalat als „Text“ (#156). Der einfache PDF-Leser nahm die Bilddaten der Seite für Textoperatoren; Kursautor und KI Fragen erhielten dadurch Unsinn als Quelle und keinen Hinweis. `upload_text_extractor` prüft jetzt jedes PDF-Ergebnis auf Lesbarkeit (kaum Steuerzeichen, überwiegend wortartige Teile). Ein unlesbares Ergebnis gilt wie leerer Text; der nächste Leseweg kommt an die Reihe, am Ende steht die bestehende Meldung, dass sich kein Text lesen ließ. Kein Schema, keine neue Einstellung.

## [1.14.2] – 2026-12-01

Zuerst als 1.11.1 (2026112902) im Tutor-Branch `feat/tutor-product-ux`
entstanden; beim Merge von `origin/52` auf den Stand 1.14.0 neu angewendet und
als 1.14.1 (2026120100) eingeordnet. Beim dritten Merge von `origin/52` auf den
Stand 1.14.1 (2026120102, DevFlow-Dokumentnamen) erneut angewendet und als
1.14.2 (2026120103) eingeordnet: Die Nummer 1.14.1 gehört auf `52` dem
Abschnitt unten, die Nummer 1.11.1 dem Abschnitt „Linie und Zeile schneiden
keine Tinte mehr ab“.

### Hinzugefügt

- Kurs-Einblicke: Hat der Kurs einen Tutor-Block, führt ein Link „KI-Auswertung des Tutors“ in der Wegzeile auf dessen Seite „KI-Auswertung“ (Kennzahlen, Rückmeldungen, Themen, KI-Analyse an einem Ort; block_elediaai_tutor task53). Neu: `insights_page::tutor_evaluation_url()`, String `insights_tutorevaluation`. Additiv, keine neue Abhängigkeit.

## [1.14.1] – 2026-12-01

### Geändert
- Dokumentnamen nach DevFlow. In `docs/` stehen nur noch die DevFlow-Dokumente.
  Der Abnahmetest aus `06-uat.md` steht in `05-quality.md`. Die suiteweiten
  Dokumente (UAT-Handbuch und -Prozess, Roadmap, Feature-Konzepte, CI/CD-,
  Server- und Entwicklungsdoku der früheren Umgebung) liegen jetzt in `docs/` im
  Wurzelverzeichnis des Monorepos und werden nicht ausgeliefert. Der umgesetzte
  Audit-Plan, die Bestandsaufnahme, der Barrierefreiheits-Audit vom Juli und
  die Eduplaces-Analyse sind entfallen (Git-Historie). `04-tasks.md` führt nur
  noch Offenes. Kein Verhalten geändert.

## [1.14.0] – 2026-11-30

### Hinzugefügt
- #216: `local\ai_call_policy` ist der gemeinsame Baustein für das Zeitlimit eines KI-Aufrufs: Limit je Versuch, genau ein zweiter Versuch nach einem Zeitlimit (Ausnahme oder Antwort mit Fehlercode 504 von `aiprovider_eledia`), `bounded_setting()` für die Einstellung. Der H5P Autor, der Kursautor und KI Fragen nutzen ihn.

## [1.13.3] – 2026-11-30

ai_suite#270, Nachtrag Bewegung: die Zahl zählt auch auf der Kursseite immer.

### Geändert

- Der Bogen füllt sich und die Zahl zählt bei jedem Erscheinen, auf „Heute“
  wie auf der Kurshauptseite. 1.13.1 ließ beides stehen, wenn man aus dem Kurs
  auf die Kurshauptseite kam oder sie neu lud (`data-eai-line-stays`);
  Rückmeldung des Product Owners: das wirkt uneinheitlich. Der Bogen steht nur
  auf diesen beiden Seiten, nie auf den Seiten, durch die man im Kurs blättert.
  Die Linie behält ihre Regel und bleibt beim Blättern stehen.

## [1.13.2] – 2026-11-30

ai_suite#270, Nachtrag Bewegung: die Zahl am Bogen zählt langsamer.

### Geändert

- Zählt die Zahl mit, ist der Takt der Punkte 240 ms statt 120 ms (sechs
  Staffelschritte, `--eai-arc-unit`): Ein Punkt ist gewachsen, dann kommt der
  nächste. Rückmeldung des Product Owners zu 1.13.1: das Zählen war zu schnell
  vorbei. Bis zum letzten Punkt höchstens 960 ms statt 450 ms
  (`progress_arc::COUNT_SPAN` 4 statt 3,75); ab sechs Kapiteln wird der
  Schritt kürzer. Bei reduzierter Bewegung und in Behat steht die Zahl weiter
  sofort.

## [1.13.1] – 2026-11-30

ai_suite#270, Nachtrag Bewegung: die Zahl am Bogen zählt mit.

### Neu

- Die große Zahl am Bogen zählt im Takt der Punkte: füllt sich Punkt 1,
  steht „1“, dann „2“ … bis zum Ring. Nur CSS (`@property --eai-n`,
  `steps()`, `counter()`); die Ziffern bleiben im Dokument (Breite der Endzahl,
  kein Versatz), während des Zählens durchsichtig. Nur wenn die Zahl die Stelle
  des Rings ist; Kapitelzahl ohne Fortschritt, Haken und Linie über zwölf
  Kapiteln stehen. `progress_arc` liefert `counts`/`countstep`, die Vorlage
  `eai-arc--counting` und `.eai-count`.
- Zählt die Zahl mit, ist der Takt der Punkte 120 ms (drei Staffelschritte)
  statt 40 ms; bis zum letzten Punkt höchstens 450 ms
  (`progress_arc::stagger($count, true)`).
- Steht der Bogen in etwas, das aufsteigt (`--eai-rise-i` des Themes auf
  „Heute“), wartet er dessen Staffel ab (`--eai-arc-delay`).

### Geändert

- Einmal je Betreten: innerhalb des Kurses (vorige und diese Seite mit Linie)
  steht auch der Bogen (`data-eai-line-stays`); Seiten ohne Linie wie „Heute“
  füllen ihn jedes Mal.

## [1.13.0] – 2026-11-30

### Geändert

- #224: Die Antwortlänge ist begrenzt, und die Reservierung der Quota deckt sie. Die Einstellung `quota_max_completion_tokens` („Maximale Antwortlänge pro Anfrage“, Standard 4096, kleinster Wert 256) ersetzt `quota_completion_buffer`. Sie ist die einzige Quelle für zwei Dinge: Der Anbieter `aiprovider_eledia` schickt sie als `max_completion_tokens` mit, und `quota_manager` reserviert die geschätzte Prompt-Länge plus diese Obergrenze statt der festen 500 Tokens. Eine einzelne Antwort kann ein Limit damit nicht mehr überschreiten. Aufrufer mit langen Ergebnissen heben die Obergrenze für einen Aufruf mit `$actionparams['max_completion_tokens']` an (`quota_aware_ai_manager::process_action()`); der Kursautor, die KI Fragen und der H5P Autor setzen 16384.
- Endet eine Textantwort an der Obergrenze (`finish_reason` „length“), gibt `process_action()` eine Fehlerantwort mit eigener Meldung zurück (`error_responsetruncated`) statt des abgeschnittenen Textes. Die Tokens werden trotzdem gebucht, der Zug steht als nicht erfolgreich im Turn-Protokoll, ein Herkunftsnachweis entsteht nicht.

### Hinzugefügt

- `quota_manager::max_completion_tokens()` und die Konstanten `DEFAULT_MAX_COMPLETION_TOKENS` und `MIN_MAX_COMPLETION_TOKENS`; `quota_aware_ai_manager::current_max_completion_tokens()` nennt dem Anbieter die Obergrenze des laufenden Aufrufs.

### Hinweis zum Upgrade

- Der Upgrade-Schritt entfernt `quota_completion_buffer`. Stand dort ein Wert über 500, wird er als neue Obergrenze übernommen, sonst gilt der Standard 4096. Wer Limits einsetzt, sollte beachten, dass jede Anfrage jetzt Prompt-Schätzung plus Obergrenze (statt plus 500) als freien Spielraum braucht.

### Tests

- `quota_manager_test`, `quota_aware_ai_manager_test`: Reservierung mit Obergrenze und mit Anhebung je Aufruf, Obergrenze für den Anbieter während des Aufrufs, abgeschnittene Antwort (Buchung, Fehlerantwort, Turn), Upgrade-Schritt.

## [1.12.0] – 2026-11-30

ai_suite#270: Bewegungsdurchgang (Mockup `Bewegung.dc.html`).

### Neu

- Bewegungs-Token in `:root`: `--eai-motion-short|medium|long` (120/220/420 ms),
  `--eai-motion-stagger` (40 ms), `--eai-ease-out|spring|move`, `--eai-lift`
  (−3 px). Unter `prefers-reduced-motion: reduce` null.
- Der Bogen füllt sich: unter jedem erledigten Punkt ein grauer
  (`eai-arc__under`), der gefüllte wächst gestaffelt darüber, danach der Ring
  (`eai-dot-in`, Staffel aus `progress_arc::stagger()`, ganze Staffel ≤ 240 ms).
- `progress_arc::with_link()`: Bogen und Zahl als ein Link (`eai-arc--link`),
  optional mit Hinweis je Punkt (`eai-arc__hit`/`__tip`) und einer Liste bei
  Tastaturfokus, die den Link beschreibt (`aria-describedby`). Ohne Hinweise
  über zwölf Kapiteln. `progress_arc::chapter_hints()` liefert „02 Name · Stand“.
- Die Linie füllt sich beim Betreten eines Kurses ebenso; kommt man von einer
  Seite mit Linie, bleibt sie stehen (`hook_callbacks::line_memory()`,
  sessionStorage, `data-eai-line-stays`). Punkte tragen `--i`, Schritte
  `data-cmid` und `data-stepname`.
- `amd/src/line.js`: Wird ein Schritt als erledigt markiert
  (`core_course:manualcompletiontoggled`), füllt sich sein Punkt sofort mit
  einem Puls in `--eai-mark`, der Ring rückt auf den nächsten offenen Schritt,
  der zugängliche Name ändert sich mit.

### Geändert

- Übergänge auf die Token (Einträge, Pille der Zeile, Öffnen der Zeile 220 ms,
  Punkte der Linie beim Überfahren mit Feder).

## [1.11.2] – 2026-11-30

ai_suite#270.

### Geändert

- Kein Tastaturhinweis an der Pille der Zeile (`.eai-palette-trigger__kbd`)
  auf Touch als Hauptzeiger (`pointer: coarse`): ein Android-Telefon in der
  Desktop-Ansicht zeigte „Strg K“ ohne Tastatur. Das Kürzel selbst und
  `aria-keyshortcuts` bleiben. Das Theme zeigt im großen Feld auf „Heute“
  jetzt denselben Hinweis: `markShortcut()` stellt jedes Element mit
  `data-region="eai-palette-shortcut"` um, nicht nur die Pille.

## [1.11.1] – 2026-11-29

ai_suite#270: abgeschnittene Ober- und Unterlängen.

### Behoben

- Name des Kapitels in der Linie (`.eai-line__text`, zwei Zeilen mit
  Auslassung): bei der geerbten Zeilenhöhe (1,275) passt die Tinte von
  Manrope nicht in ihre Zeile; die Unterlänge der zweiten Zeile wurde
  abgeschnitten, Umlautpunkte der dritten ragten herein. Zeilenhöhe 1,4 mit
  negativem Rand; in der beschrifteten Linie (einzeilig) bleibt sie geerbt.
- Einzeilige Kästen mit Auslassung bekommen Luft für die Tinte (Polsterung
  0,12em, gleich großer negativer Rand): Beschriftung der Linie
  (`.eai-line__label`, oben 0,5 px), Name und Hinweis in der Zeile
  (`.eai-palette__name` oben 1,6 px, `.eai-palette__hint`).

## [1.11.0] – 2026-11-29

### Hinzugefügt

- **`output\progress_lines`** (ai_suite#270, vom Product Owner bestätigt): die
  Zeilen neben dem Bogen nach einer Regel für Kurskopf, Kurskarten und „Heute“.
  - Die Zahl steht am Bogen. Zeile 1 setzt sie fort, ohne sie zu wiederholen
    („von 3 Kapiteln“, „Kapitel“, „Alle 3 Kapitel erledigt“).
  - Zeile 2 nennt die Schritte („0 von 12 Schritten“, „8 Schritte“).
  - `spoken` ist der eine Satz für Screenreader: Name des Bogens und Zeile 2
    („Noch nicht begonnen, 3 Kapitel, 0 von 12 Schritten“).
  - `line1hidden` sagt, ob Zeile 1 vor Screenreadern zu verbergen ist;
    `export()` liefert den Vorlagenkontext.
  - Ein Kapitel zeichnet keinen Bogen; dann steht Zeile 1 für sich
    („1 Kapitel“, „1 Kapitel erledigt“) und wird gelesen.
  - Einzahl sauber: „1 Schritt“, „0 von 1 Schritt“.
- Strings `path_lines_alldone(_one)`, `path_lines_chapters`,
  `path_lines_ofchapters`, `path_lines_spoken`, `path_lines_stepsdone(_one)`,
  de und en. Inhaltlich dieselben wie die des Themes auf
  `fix/270-zeile-lernende` (`today_*`, `band_stepsdone*`), damit das Theme
  ohne Textänderung umstellen kann.
- `tests/progress_lines_test.php`: alle Zustände, de und en.

## [1.10.0] – 2026-11-29

Abschalter vollständig wirksam (Betreiberauftrag 28.11.2026).

### Hinzugefügt

- **`registry::is_component_enabled()` / `require_component_enabled()`**
  (`classes/feature/registry.php`): Für Stellen, die eine fremde Funktion nur
  über ihre Komponente kennen (Placement-Registry der Chat-Engine,
  MCP-Werkzeugkatalog, Übergaben). Falsch nur, wenn jede schaltbare Funktion
  der Komponente aus ist; eine Komponente ohne Schalter gilt als an.
- **`audit_config::has_access()`**: die Zugangsregel des Audits ohne den
  Schalter, für die gedämpfte Admin-Kachel.
- **Entwickler-Doku „Vertrag: Abschalter“** (`docs/03-dev-doc.md`): Helfer
  `suite_switch`, was bei „aus“ weg ist und was bleibt, Regeln je
  Einstiegsart, der Randfall „Provider wirft“.

### Geändert

- **Audit ganz aus**: `audit_config::can_view()` sagt bei abgeschaltetem
  `audit` nein. Damit sind Reiter (`section_nav`), die Systemberichte `audit`
  und `turns` samt AJAX- und Download-Wegen zu; `aiactions::can_view()` ebenso.
  `course_insights.php` ruft `require_enabled('audit')`; das MCP-Werkzeug
  `moodle_ai_course_insights` fehlt dann im Katalog und verweigert den Aufruf.
  Aufzeichnung, Aufbewahrungs-Tasks, `audit_settings.php`, `health.php` und die
  Selbstauskunft `moodle_my_ai_data` bleiben.
- **`cli/sync_knowledge_course.php --reindex`** bricht bei abgeschalteten
  Quellen (`sources`) mit Meldung ab, bevor etwas angelegt oder eingereiht
  wird. Ohne `--reindex` läuft das Skript wie bisher.
- **Hilfetext `feature_enabled_desc`** (de/en) sagt jetzt, was stimmt: weg sind
  Seiten, Einstiege, Dienste und Hintergrundarbeit; Inhalte, Ergebnisse und
  Einstellungen bleiben, Aufräumen, Löschen und Datenschutz laufen weiter.

## [1.9.0] – 2026-11-28

### Entfernt

- **Symbol „eLeDia.ai Tutor“ im Kopf der Suite-Übersicht** (`index.php`), das
  auf die Tutor-Startseite `blocks/elediaai_tutor/home.php` zeigte. Die Seite
  ist mit Tutor 1.1.0 entfernt (ai_suite#305). Ersatzlos: `view.php` führt
  Administratoren in die Verwaltungshülle, das wäre ein anderes Ziel unter
  demselben Namen.
  - Der String `shell_aitutor_label` ist entfernt, de und en.
  - Die Klasse `lh-plugin-header__action--aitutor` hatte keine Regel in
    `styles.css`; sie stand nur im Code.
  - `tests/output_test.php` prüft das Kopf-Symbol der Hülle jetzt mit einer
    neutralen URL.

## [1.8.7] – 2026-11-28

### Geändert

- **Bogen** (`progress_arc`, ai_suite#270, Befund des Product Owners): Bei
  zwei Kapiteln standen zwei graue Punkte an den Enden des C, rund 80 px
  auseinander, ohne Zahl. Das las niemand als Bogen. Jetzt gilt:
  - Bis acht Kapitel stehen die Punkte in festem Abstand
    (`progress_arc::STEP` = 20 Grad, die Teilung von acht Kapiteln,
    Punktradius 4), die Gruppe mittig um die linke Mitte des C. Zwei oder
    drei Kapitel stehen dicht beieinander.
  - Ab neun Kapiteln füllt die Gruppe das C, der Abstand schrumpft.
  - Über zwölf Kapiteln bleibt es bei der Linie auf demselben C.
  - Neben dem Bogen steht immer etwas:
    - Mit eigenem Fortschritt das Kapitel wie bisher.
    - Ohne eigenen Fortschritt (Lehrende, Gäste) oder ohne markiertes
      Kapitel die Zahl der Kapitel, leiser (`.eai-arc__number--count`,
      `--eai-muted`).
    - Bei einem abgeschlossenen Kurs der Haken.
  - Ein einzelnes Kapitel bekommt keinen Bogen: `progress_arc::is_drawn()`,
    Kontextfeld `isdrawn`, die Vorlage rendert nichts, der Aufrufer zeigt
    nur seine Textzeile.
  - Bisher Punktradius 5 bis sechs Kapitel; jetzt 4, sonst hätten die
    Punkte im festen Abstand einander berührt.

## [1.8.6] – 2026-11-28

### Behoben

- **Linie ohne Namen** (Streifen des Themes auf Aktivitätsseiten, `styles.css`,
  `templates/course_line.mustache`): Unter 30rem blendete die schmale Darstellung
  alle Schritte aus und erwartete einen Kapitelnamen, der zum Punkt wird. Die
  namenlose Linie hat keinen; es blieben nur die Verbinder. Jetzt steht je
  Kapitel ein Punkt in einer Reihe: einer seiner Schritte (der gerade offene,
  sonst der, mit dem es weitergeht, sonst der erste; per `:has()`), die
  Verbinder teilen den Rest gleich. Ein Kapitel ohne Schritte trägt auch in
  der namenlosen Linie den leeren Punkt. Das Theme braucht die Mindestbreite
  von 31rem für die Linie danach nicht mehr. ai_suite#307.

## [1.8.5] – 2026-11-28

Feinschliff der einreihigen Linie (ai_suite#307, Abnahme auf /test).

### Geändert

- **Eine Achse** (`styles.css`): Schrittpunkte, Kapitelpunkte, Ring, leerer
  Punkt und Verbinder stehen alle auf der Mitte der 44 px hohen Punktreihe.
  Bis 1.8.4 trug der Namenslink 2 px Innenabstand oben, und ein
  `min-height: 0` hob die Höhe des Kapitelpunkts auf; die Kapitelpunkte
  standen 2–3 px neben den Schritten. Kleine Punkte bleiben mittig
  (Flex-Zentrierung statt fester Ränder).
- **Ein Takt**: Außer im vollen Zustand beansprucht der Name des
  Fokuskapitels keinen Platz in der Reihe. Er steht absolut unter den
  Punkten seines Kapitels, mittig oder – nahe am Anfang bzw. Ende der Linie –
  bündig, mit einer Breite, die nicht über die Linie hinausragt. Export neu
  am Fokuskapitel: `at` (Stelle 0–1, als `--eai-line-at`) und `align`
  (`start|center|end`), `course_line::place()`, `alignment()`. Jedes Kapitel
  außer dem ersten wächst gleich, der Zuwachs geht in seinen Verbinder: alle
  Verbinder einer Linie sind gleich lang.
- **Ein Ring**: Der Ring gehört allein der Lernposition. Das geöffnete
  Kapitel zeigt einen kurzen Strich in Tintenfarbe (`--eai-fg`) unter seinen
  Punkten und seinen Namen in voller Schrift; der Hof um den Punkt und die
  Akzentlinie unter dem Namen entfallen. Gleich bei allen Breiten.
  `aria-current="page"` bleibt am geöffneten Kapitel. Der Ring wird nie
  kleiner als 11 px, damit er auch in sehr engen Linien kein voller Punkt
  ist.

## [1.8.4] – 2026-11-28

Die Linie steht in einer Reihe (ai_suite#307, Vorgabe des Product Owners).

### Geändert

- **Linie mit Namen** (`templates/course_line.mustache`, `output/course_line.php`,
  `styles.css`): kein Umbruch mehr. Drei Zustände in einer Reihe – voll (jedes
  Kapitel mit Punkten und Namen), Fokus (Fokuskapitel voll, jedes andere ein
  Punkt), knapp (jedes Kapitel ein Punkt, Fokuskapitel mit Namen). Gewählt per
  Container-Abfrage gegen serverseitig geschätzte Breiten:
  `course_line::mode_widths()`, `mode_classes()`, `bucket_rem()`,
  `focus_index()`; Klassen `eai-line--focus-NN`/`eai-line--full-NN`, Stufen
  zu 4rem von 16 bis 128rem. Export neu: `modeclasses`, `chapterlabel`
  (Name und Zustand, als `aria-label` und `title` am Namenslink),
  `namelength`, `isfocus`; `statelabel` und `.eai-line__state` entfallen.
  Neuer String `path_chapter_restricted`. Kapitel ohne Schritte: leerer Punkt
  `.eai-line__steps--empty`, Klasse `eai-line__chapter--empty`. Die Linie ohne
  Namen bleibt wie in 1.8.2.

### Behoben

- `amd/src/audit_table.js`: `core_table/local/dynamic/events` exportiert in
  Moodle 5.2 nur ein Standardobjekt; der benannte Import `{eventTypes}` war
  undefined und warf auf den Audit-Seiten und in `/local/aitransparency/
  report.php` „Cannot read properties of undefined (reading
  'tableContentRefreshed')“. Standardimport, Bundle mit grunt neu gebaut.

## [1.8.3] – 2026-11-28

### Geändert

- Die Einstellungsseite `local_elediaai_core_audit` trägt in der Website-Administration den Plugin-Namen „eLeDia.ai | KI-Suite“ statt „KI-Audit“ (`settings.php`: Titel aus `pluginname` statt `audit_settings_heading`, Suite-Schema `eLeDia.ai | <Kachelname>`). Die Überschrift auf der Seite bleibt „KI-Audit“.
- Installationshinweise der Kacheln mit den neuen Namen: „eLeDia.ai | KI-Tutor“ (`feature_tutor_install_desc`) und „eLeDia.ai | KI-Kursautor“ (`feature_coursegen_install_desc`). Technische Namen unverändert.

## [1.8.2] – 2026-11-28

Fehlerbehebung ai_suite#302 (Fehlersuche „Punkt für Punkt“, lernen 10, 11,
26, lehren 02), dazu die Sperre des Layouts `secure` für ai_suite#304.

### Behoben

- **Linie auf dem Telefon** (`styles.css`, `templates/course_line.mustache`):
  `.eai-line__group { flex: none }` ließ keine Kapitelgruppe schrumpfen; ein
  langer Kapitelname machte Kursseiten 655–675 px breit. `.eai-line` ist jetzt
  ein Container (`container: eai-line / inline-size`, `inline-size: 100%`),
  Kapitel tragen `max-inline-size: 100%` (wirkt auch gegen `flex: none` aus
  einem Theme), Gruppen schrumpfen, Schritte brechen um. Der Name steht in
  `.eai-line__text` (zwei Zeilen, `overflow-wrap: anywhere`, höchstens 18em).
  Unter 30rem ist jedes Kapitel ein Punkt (`@container eai-line`): der
  Namenslink wird zum Punkt, Position, Name und Zustand bleiben als
  zugänglicher Name. Neu im Export: `statelabel` je Kapitel, Strings
  `path_chapter_done|here|open`.
- **Auslöser der Zeile** (`palette_trigger.mustache`, `styles.css`): `aria-label`
  gleich der Beschriftung; schmal wird `.eai-palette-trigger__label` nur noch
  optisch versteckt (Muster `visually-hidden`) statt `display: none`. Vorher
  hatte der Knopf auf dem Telefon keinen Namen.
- **Fokus nach Escape** (`amd/src/palette.js`, `originOf()`): öffnet ein nicht
  echter Klick auf den Auslöser die Zeile (`trigger.click()` aus dem Feld auf
  „Heute“), kehrt der Fokus zu dem Element zurück, das ihn hatte.
- **Tastenhinweise auf Touchgeräten** (`styles.css`, `palette.mustache`): unter
  `(pointer: coarse)` fallen `.eai-palette__esc`, `.eai-palette__enter` und
  `.eai-palette__keys` weg; ein Schließen-Knopf `.eai-palette__close`
  (`data-action="eai-palette-close"`, Name `closebuttontitle`) erscheint.

### Geändert

- Im Layout `secure` (Fenster eines Tests mit Browsersicherheit) gibt es keine
  Zeile (`palette::NO_LINE_LAYOUTS`) und keinen Starter der Suite
  (`hook_callbacks::inject_launcher()`), ai_suite#304.

## [1.8.1] – 2026-11-28

Fehlerbehebung ai_suite#298: Kapitel- und Schrittnamen mit „&“ wurden doppelt
maskiert („Kursmaterialien &amp;amp; Inhalte“).

### Behoben

- `output\course_line`: der Kapitelname (formatiertes HTML aus
  `get_section_name()`) steht unmaskiert im Elementinhalt (`{{{name}}}`);
  die zugänglichen Namen der Schritte (`step_label()`, `aria-label`) bauen
  auf dem reinen Text auf und werden einmal maskiert.

### Neu

- Regel für die Namen aus `course_path` (Docblock der Klasse,
  `03-dev-doc.md`): `chapter::$name`/`step::$name` sind formatiertes HTML;
  allein im Elementinhalt unmaskiert, sonst als reiner Text.
- `course_path::plain_text()`, `chapter::plain_name()`, `step::plain_name()`:
  Tags entfernt, Entities aufgelöst; für Beschriftungen, Attribute,
  `get_string()`-Platzhalter und `textContent`. `palette` nutzt denselben
  Helfer (vorher eine eigene Kopie, gleiches Ergebnis).

### Geprüft, unverändert

- `progress_arc` und `dots` tragen keine Namen (nur Zahlen); die Zeile
  (`palette`) gab Namen schon als reinen Text an `textContent`.

### Tests

- `tests/path_blocks_test.php`: Name mit `&`, `<b>`, `"` und mit
  Mehrsprach-Markierung, genau einmal maskiert; `plain_text()` macht aus
  maskiertem Markup nie ein Tag.

## [1.8.0] – 2026-11-27

Zusammenführung von `52` (1.7.0) in den Integrationsbranch
`feat/punkt-fuer-punkt` (1.6.1 und 1.6.2, ai_suite #270). Beide Seiten trugen
die Versionsnummer 2026112703 mit verschiedenem Inhalt; 1.8.0 bekommt
2026112704, damit eine Website auf dem Stand von `52` aktualisieren kann.

### Zusammengeführt

- Alles aus 1.7.0 (Kachelregel, Doku-Symbol, `doc.php`, `feature_docs`) und
  aus 1.6.1/1.6.2 (Token hell/dunkel, `course_path`, Bogen/Linie/Punkte, die
  Zeile mit `local_elediaai_core_palette_index`) bleibt unverändert. Kein
  Upgrade-Schritt auf einer der beiden Seiten, keine neuen Einstellungen
  durch die Zusammenführung; `feature_palette_enabled` (1.6.2) bleibt.
- `styles.css`: die Bausteine des Wegs und die Zeile (1.6.x) und die
  Doku-Seite `.lh-ai-suite-doc` (1.7.0) stehen nacheinander am Ende.
- Die neuen Kacheln des Vorhabens erfüllen die Kachelregel von 1.7.0 ohne
  Codeänderung: „Die Zeile“ (`palette`, Kern), das Theme (`theme`,
  theme_elediaai) und der Kurs-Canvas (`coursecanvas`) haben kein
  `launchurl`, ihr Titel ist reiner Text ohne Pfeil und ohne Hover; jede trägt
  das Buch, weil ihr Plugin `docs/02-user-doc.md` mitbringt. Das Buch der
  Zeile führt wie das der Audit-Kachel auf die Doku der Suite (der Kern heißt
  immer nach sich selbst), die den Abschnitt „Die Zeile“ (`feat17`) enthält.
  Das Theme hat als einzige keinen Schalter (`registry::ALWAYS_ON`).
- Tests in `05-quality.md`: test36 bleibt „Kachelüberschrift, Hover und
  Doku-Symbol“ (1.7.0); die Tests des Integrationsbranches heißen jetzt
  test40 (`course_path`), test41 (Bausteine), test42/test43 (die Zeile).
  Screenshot shot07/shot08 bleiben die der Zeile, die geplante Doku-Seite ist
  shot09.
- Abhängigkeiten: `format_elediaai` 1.3.0 und `theme_elediaai` 0.2.0
  verlangen 2026112704.

## [1.7.0] – 2026-11-27

Fasst den nie ausgelieferten Stand 1.6.1 (Bedienung der Kachel) mit dem
Doku-Symbol zusammen.

### Neu

- **Doku-Symbol auf jeder Kachel.** Ein Buch (Lucide `book`) steht in der
  Symbolgruppe der Fußzeile vor dem Zahnrad, Klasse
  `lh-ai-suite-card__action lh-ai-suite-card__doc`. Es ist für alle sichtbar,
  die die Kachel sehen, auch auf abgeschalteten und gesperrten Kacheln, und
  öffnet im selben Tab die Nutzerdoku des Plugins. Zugänglicher Name und
  Tooltip: neuer String `feature_docs` („Dokumentation: {$a}“ /
  „Documentation: {$a}“). Unter dem Zeiger hebt sich das Buch um 2 px, bei
  `prefers-reduced-motion: reduce` nicht. Kein Symbol, wenn das Plugin keine
  `docs/02-user-doc*.md` mitbringt (freies Paket: Positivliste) und auf
  Platzhalter-Kacheln („In Vorbereitung“, „Installierbar“).
- **Doku-Seite `doc.php?component=<frankenstyle>`** in der Hülle der Suite
  (Lesebreite, `report`, Rückweg zur Übersicht im Kopf und unter dem Text).
  Zeigt `docs/02-user-doc.<sprache>.md`, sonst `docs/02-user-doc.md`, über
  `help_document::read()` und `format_text(FORMAT_MARKDOWN)`. Titel
  „Dokumentation: <Name>“: Name der Kachel, bei Plugins mit mehreren Kacheln
  und beim Kern der Name des Plugins. Neue Klasse
  `\local_elediaai_core\local\feature_docs` entscheidet beides — ob eine
  Kachel ein Buch trägt und wer die Seite lesen darf (angemeldet, Zugang zur
  Übersicht, mindestens eine sichtbare Kachel des Plugins aus
  `registry::dashboard()`, Datei vorhanden); sonst die Ausnahme
  `feature_docs_unavailable`. Der Dateipfad entsteht nur aus
  `core_component::get_component_directory()` und dem festen Dateinamen.
  Neue Methode `feature_grid::doc_url()`.
- Styles der Doku-Seite in `styles.css` (`.lh-ai-suite-doc`): Zeilenlänge
  72ch, Tabellen scrollen in sich, Bilder höchstens so breit wie der Text,
  `overflow-wrap: break-word`.

### Geändert

- **Eine Regel für die Kachelüberschrift: Sie ist nur dann ein Link, wenn
  die Kachel ein Werkzeug öffnet.** Neu `feature_grid::tool_url()` (Ziel
  unabhängig vom Schalter: `launchurl`, sofern sie nicht `configurl` gleicht;
  `installurl` bei Installations-Kacheln; `null` bei gesperrten Funktionen)
  und `feature_grid::opens_tool()` (Ziel und eingeschaltet). Karten mit Ziel
  tragen `lh-ai-suite-card--opens` (`feature_grid::CARD_OPENS`), einen
  Lucide-Pfeil (`arrow-right`, `aria-hidden`) hinter dem Namen und als
  einzige die Hover-Hervorhebung (Akzentrand, Titel in Akzentfarbe,
  Bildfläche, Pfeil 3 px nach rechts). Karten ohne Ziel haben einen Titel
  ohne Link und reagieren nicht auf den Zeiger. Anlass: Rund die Hälfte der
  Kacheln führte bisher zurück auf die Übersicht, der Klick lud nur die Seite
  neu.
- Abgeschaltete Karten mit Schalter behalten ein `<a>` ohne `href`
  (`data-href-on` bleibt); `amd/src/feature_switch.js` setzt bzw. entfernt nur
  `href` und `--opens`. `data-href-off` entfällt. Build
  `amd/build/feature_switch.min.js(.map)` mit `grunt amd` aus dem
  5.2-Checkout.
- Fußzeile der Kachel: Schalter links, Symbolaktionen rechts in
  `.lh-ai-suite-card__tools`. Neue wiederverwendbare Klasse
  `.lh-ai-suite-card__action` (runde Trefferfläche 40×40 px, Akzentfläche bei
  Hover/Fokus); das Zahnrad trägt sie und dreht sich um 60°. Die unbenutzte
  Klasse `lh-btn-action` am Zahnrad ist entfallen.
- Schalter: Bei Hover/Fokus rückt der Knopf 3 px in Richtung des Zustands,
  in den ein Klick schaltet, die Bahn bekommt einen weichen Akzentring.
- `prefers-reduced-motion: reduce`: Knopf, Pfeil und Zahnrad bewegen sich
  nicht, nur die Farben wechseln.
- Der Roboter in der Navigationsleiste trägt keine eigene Ebene mehr
  (`position: relative; z-index: 1040` am `.lh-ai-launcher-host` entfernt,
  Überbleibsel des früheren Ausklappmenüs).
- `help_document::clean()` nimmt den Meta-Hinweis auch dann heraus, wenn er als
  Zitatblock direkt unter dem Titel steht („Technik in `03-dev-doc.md`, Intent
  in `01-features.md`“). Der Satzschnitt ließ dort einen halben Satz stehen,
  weil der Verweis über zwei Zitatzeilen läuft; auf der Doku-Seite war das bei
  acht Plugins zu sehen. Ein führendes Zitat ohne Verweis bleibt.

### Entfernt

- `feature_grid::handbook_url()` und der Rückfall „Kachel ohne Ziel führt
  aufs Dashboard“, ebenso für gesperrte und abgeschaltete Kacheln.

### Tests

- `feature_grid_test`: Kachel mit Ziel ist Link mit Pfeil; ohne Ziel kein
  Link; `launchurl` == `configurl` kein Link, Zahnrad in der Symbolgruppe;
  gleicher Pfad mit anderen Parametern ist ein Ziel; Installations-Kachel
  öffnet die Installationsseite; gesperrt kein Link; abgeschaltet ein `<a>`
  ohne `href` mit `data-href-on`, ohne Admin-Bedienelemente reiner Text.
- Behat `launcher_smoke.feature`, `launcher_pages.feature`: Der Klickpfad
  läuft über die Audit-Kachel; LiteRAG und MCP haben keinen Titel-Link mehr.
- `feature_docs_test`: Sprachrückfall (`de_du` → `de` → ohne Sprache),
  fehlende Datei, Platzhalter ohne Buch, Name bei einer und mehreren
  Kacheln, Zugriff (ungültiges oder unbekanntes Component, Plugin ohne
  sichtbare Kachel, Nutzer ohne Zugang zur Übersicht).
- `feature_grid_test`: Buch vor dem Zahnrad, für Nicht-Admins, auf
  abgeschalteten Kacheln; kein Buch ohne Datei.
- Behat `feature_docs.feature`: Buch anklicken, Doku lesen, zurück zur
  Übersicht — als Administration und als Lehrkraft, dazu die
  Barrierefreiheitsprüfung der Hülle der Seite (`.elediaai-core-shell`; die
  ganze Seite trägt zwei Fundstellen fremder Plugins aus Navigationsleiste
  und Fuß). In `launcher_pages.feature` und `launcher_smoke.feature` prüft
  „kein Titel-Link“ jetzt nur noch den Titel — der Name des Buchs
  („Documentation: LiteRAG“) traf sonst mit.

## [1.6.2] – 2026-11-27 (Integrationsbranch, nicht ausgeliefert)

Paket E des Vorhabens „Punkt für Punkt“ (ai_suite #270/#275): die Zeile,
Stufe 1.

### Neu

- **Die Zeile** (`feat17`): `classes/local/palette.php`, externe Funktion
  `local_elediaai_core_palette_index` (`classes/external/palette_index.php`,
  lesend, nur für die angemeldete Person), Vorlagen
  `local_elediaai_core/palette_trigger` und `local_elediaai_core/palette`,
  AMD-Modul `local_elediaai_core/palette`. Der Auslöser kommt über
  `local_elediaai_core_render_navbar_output()` in `#usernavigation`
  (`<button class="eai-palette-trigger">`), der Dialog ist ein natives
  `<dialog>` mit Combobox/Listbox. Gruppen: In diesem Kurs, Kurse, Tutor,
  Aktionen (Dashboard, Meine Kurse, Bewertungen, Teilnehmer/innen,
  Hell/Dunkel über `theme_elediaai/colourmode`, weich geladen).
- Übergabe an den Tutor über das Dokument-Ereignis `block_elediaai_tutor:ask`
  (`detail.question`, abbrechbar); keine Abhängigkeit vom Tutor.
- Kachel `palette` im Suite-Dashboard (Art „im Kurs“, Zeichnung
  `pix/feature_palette.svg`); ihr Schalter
  `local_elediaai_core/feature_palette_enabled` schaltet die Zeile ab
  (Vorgabe an).
- Token `--eai-scrim` (Abdunklung hinter schwebenden Dialogen), hell und
  dunkel.
- Tests: `tests/palette_test.php`, `tests/external/palette_index_test.php`,
  `tests/registry_theme_discovery_test.php`, Behat
  `tests/behat/palette.feature`.

### Geändert

- `feature\registry::ALWAYS_ON` enthält `theme`: die Kachel von
  theme_elediaai trägt keinen Schalter mehr, der nichts bewirkte (ein Theme
  wählt man in der Darstellung).
- `output\course_line`: neues letztes Konstruktor-Argument
  `int $viewingsectionid = 0` markiert das Kapitel, dessen Seite offen ist
  (`.eai-line__chapter--viewing`, Name mit `aria-current="page"`); bisherige
  Aufrufe bleiben gültig.
- `course_path_test::test_the_counts_match_the_course_canvas` ersetzt durch
  `test_the_counting_rule_at_fixed_values` (feste Erwartungswerte statt
  Vergleich mit dem Format, das seit 1.2 den Kern durchreicht).
- Bogen, Linie und Punkte zeichnen „erledigt“ und „hier“ mit
  `var(--eai-mark, var(--eai-accent))`. Ein Theme, dessen Akzent auf Weiß
  keine 3:1 hält (das Markenorange #f98012 hat 2,58:1), setzt `--eai-mark`.

## [1.6.1] – 2026-11-27 (Integrationsbranch, nicht ausgeliefert)

Paket A des Vorhabens „Punkt für Punkt“ (ai_suite #270/#271), adr08 und adr09.

### Neu

- `styles.css`: Rollen `--eai-sunk`, `--eai-dot`, `--eai-field`, aus Grund,
  Linie und Schrift gerechnet. Schriftrollen
  `--eai-type-{display,title,chapter,reading,ui,small,label}-{size,weight,leading,tracking}`
  und `--eai-type-label-case`, auf der Schriftskala aufgebaut
  (`--eai-type-ratio: 1.0625`).
- `styles.css`: Dunkel-Satz unter `:root[data-bs-theme="dark"]` für
  `--eai-surface`, `--eai-raised`, `--eai-ai`, `--eai-ai-wash`,
  Erfolg/Warnung/Gefahr samt Waschungen, `--eai-shadow*`,
  `--eai-accent-hover`, `--eai-danger-hover`, `--eai-accent-wash`,
  `--eai-field`. Kontraste gemessen (siehe `03-dev-doc.md`).
- `\local_elediaai_core\local\course_path` mit `course_path\chapter` und
  `course_path\step`: Kapitel und Schritte je Kurs und Person, Zustand
  `open | here | done`, Zählregel des Kurs-Canvas, je Anfrage gecacht.
- Renderables `output\progress_arc`, `output\course_line`, `output\dots` mit
  den Vorlagen `local_elediaai_core/progress_arc`, `course_line`, `dots` und
  CSS (`.eai-arc`, `.eai-line`, `.eai-dots`). Sprachstrings `path_*`.
- Entwicklerseite: Abschnitt „Bausteine des Wegs“ mit erfundenen Kursen
  (`developer_page::path_samples()`).
- Tests: `course_path_test`, `progress_arc_test`, `path_blocks_test`.

### Geändert

- `--eai-fg-dim` mischt zur Kartenfläche statt zu Weiß (hell derselbe Wert).
- Audit: `.lh-ai-audit__quickfilter.is-active` setzt die Schrift über
  `--eai-accent-ink` statt `--eai-fg`.
- `.ci.env`: `format_elediaai` als Test-Mount für den Gleichstandstest.

## [1.6.0] – 2026-11-27

PO-Entscheidung vom 27.11.2026, `docs/00-master.md` adr07: Gruppen nach Zweck
statt Zielgruppe.

### Geändert (Provider-Vertrag)

- `descriptor`: Feld `purpose` (`?string`, eine der Konstanten
  `registry::PURPOSE_*`) ersetzt `audience`. Ein Provider, der noch
  `audience:` übergibt, wirft beim Laden einen Fehler; die Registry fängt ihn
  und meldet ihn per `debugging()`.
- `registry`: neu `PURPOSE_CREATE`, `PURPOSE_SUPPORT`, `PURPOSE_ASSESS`,
  `PURPOSE_MATERIAL`, `PURPOSE_OPERATE`, `purposes()` (Abschnittsreihenfolge),
  `purpose()` (Rückfall `create` mit `debugging(..., DEBUG_DEVELOPER)`),
  `purpose_label()`. `narrow($features, $query)` ohne Zielgruppen-Parameter.
  `search_haystack()` enthält die Gruppenbezeichnung. `icon_modifier()` liest
  den Zweck.
- Die vier Kern-Descriptoren: `audit` → `operate`, `coursegen` → `create`,
  `translate` → `material`, `tutor` → `support` (wie die Live-Descriptoren).

### Geändert

- Dashboard: ein Abschnitt je Zweck in fester Reihenfolge (`<section
  data-purpose="…" aria-labelledby="…">` mit `h2` und Einleitungssatz) statt
  der zwei Abschnitte nach `kind`. Leere Gruppen entfallen; Abschnitte ohne
  Suchtreffer werden mit `hidden` ausgeliefert. `feature_grid::render()`
  Option `groupbypurpose` statt `groupbykind`.
- `feature_grid::render_controls($baseurl, $query)`: nur das Suchfeld.
- `index.php`: kein Parameter `audience` mehr, auch nicht im Redirect nach
  dem Kachel-Schalter.
- `amd/src/feature_filter.js`: nur noch Suche; leere Abschnitte klappen zu.
- `insights_page::tool_links()`: Werkzeuge mit `PURPOSE_CREATE` statt
  `AUDIENCE_DESIGNER`.
- Strings (de/en) neu: `dashboard_purpose_<wert>`,
  `dashboard_purpose_<wert>_intro`, `feature_purpose_<wert>`;
  `dashboard_nomatch` ohne Verweis auf eine andere Gruppe.

### Entfernt

- `descriptor->audience`, `registry::AUDIENCE_*`, `registry::audience()`,
  `audiences()`, `audience_label()`.
- `feature_grid::render_audience_filter()`, Option `showaudiencebadge`, Badge
  `.lh-ai-suite-card__audience`, `data-audience`, CSS `.lh-ai-suite-legend*`.
- Strings `dashboard_audience_all`, `dashboard_kind_incourse`,
  `dashboard_kind_incourse_intro`, `dashboard_kind_page`,
  `dashboard_kind_page_intro`, `feature_audience_admin`,
  `feature_audience_designer`, `feature_audience_legend`,
  `feature_audience_student`, `feature_audience_teacher`.

### Tests

- `feature_grid_test`: Abschnitte nach Zweck in fester Reihenfolge, leere
  Gruppe fehlt, Abschnitt ohne Treffer versteckt, kein Badge, keine Pillen.
- `registry_test`: deklarierter Zweck, unbekannter Zweck mit Debugging,
  Reihenfolge und Strings der Zwecke, jedes Feature nennt einen gültigen
  Zweck, Platzhalter und Live-Descriptor teilen den Zweck, Gruppenname als
  Suchwort, `narrow()` ohne dritten Parameter.
- Behat `launcher_pages.feature`: Abschnittsüberschriften und Zuordnung,
  keine Pillen, Suche nach Gruppenname ohne und mit JavaScript.

## [1.5.0] – 2026-11-27

PO-Entscheidungen vom 27.11.2026, `docs/00-master.md` adr06.

### Hinzugefügt

- **Schalter auf der Dashboard-Kachel** (nur `moodle/site:config`):
  `role="switch"`-Knopf in einem POST-Formular (`sesskey`, `feature`,
  `enabled`), verarbeitet in `index.php` (`require_sesskey`, Capability,
  Redirect auf dieselbe URL mit `q`/`audience`). Mit JavaScript über das neue
  AMD-Modul `feature_switch` und die neue External Function
  `local_elediaai_core_set_feature_enabled` (`db/services.php`,
  `classes/external/set_feature_enabled.php`) ohne Neuladen, mit
  `core/toast`-Meldung; bei Fehler `core/notification`. Keine Schalter für
  `aitransparency` und Platzhalter.
- `local\feature_switch`: gemeinsame Prüfung beider Wege (Capability,
  Feature existiert, Feature schaltbar) und Eintrag ins Config-Log.
- **Release und Version auf der Kachel** (nur `moodle/site:config`):
  `.lh-ai-suite-card__version` aus `core_plugin_manager` (`release`,
  `versiondb`), mit `title` und sr-only-Text.
- `registry::dashboard()`: die Launcher-Menge plus, für Admins, abgeschaltete
  Funktionen. `launcher()` und `visible()` unverändert.
- Abgeschaltete Kacheln für Admins: `feature_grid::CARD_OFF`
  (`lh-ai-suite-card--off`), Hinweis „Abgeschaltet“, Titel führt aufs
  Dashboard statt in die Funktion.
- `developer_page::components()`: die Komponentenliste als Abschnitt der
  Entwicklerseite.
- Strings `feature_status_off`, `feature_switch_label`, `feature_switch_on`,
  `feature_switch_off`, `feature_switched_on`, `feature_switched_off`,
  `feature_version`, `feature_notswitchable` (de/en).

### Geändert

- `index.php` liest `registry::dashboard()` statt `registry::launcher()` und
  gibt `component_overview::render()` nicht mehr aus.
- `component_overview::render()` erscheint auf `developer.php`, gestaltet als
  `lh-dev__section`; `developer_page::environment()` ohne Zeile „Plugins“
  (die private Methode `suite_components()` entfällt mit ihr).
- Launcher-Pille: Lucide-Symbol `robot` statt Astroid (Template-Kontext
  `icon`). Einziges Suite-Symbol der Navbar. `inject_launcher()` fragt
  `registry::dashboard()` statt `visible()`: Sind alle Funktionen
  abgeschaltet, bleibt der Roboter für die Administration stehen, weil er der
  Weg zu den Schaltern ist; für alle anderen ändert sich nichts.
- Strings `components_intro` und `feature_enabled_desc` (de/en) an das neue
  Verhalten angepasst.

### Entfernt

- `hook_callbacks::extend_primary_navigation()` und die
  `primary_extend`-Registrierung in `db/hooks.php`: kein Eintrag „KI-Suite“
  mehr in Moodles Hauptnavigation (Navigationsknoten `aisuite`).
  `theme_elediaai` 0.1.3 zeigt dafür die Pille.

### Tests

- Neu: `tests/external/set_feature_enabled_test.php`.
- `feature_grid_test`: Admin sieht Version und Schalter, Nicht-Admin nicht;
  abgeschaltete Karte gedämpft ohne Feature-Link; Karte ohne Schalter für
  `aitransparency` und Platzhalter; Formularziel mit Filtern.
- `registry_switch_test`: `dashboard()` für Admin und Lehrende, Platzhalter,
  Capability-Regel. `developer_page_test`, `component_overview_test`:
  Abschnitt auf der Entwicklerseite. `launcher_access_test`: Roboter im
  Launcher, keine `primary_extend`-Registrierung mehr.
- Behat `launcher_pages.feature`: Komponentenliste auf der Entwicklerseite,
  Schalter ohne JavaScript und mit `@javascript`, Version auf der Kachel,
  Roboter statt Hauptnavigation.

## [1.4.6] – 2026-11-27

### Geändert

- Rückfall-String `feature_tutorpremium_name` auf „KI-Suite Premium“ /
  „AI Suite Premium“, gleichlautend mit `local_elediaai_tutor_premium` 0.4.3.
- Rückfall-Strings „KI-Kursautor“, „KI-Fragen“, „KI-Übersetzung“ mit Bindestrich,
  gleichlautend mit den Plugins.

## [1.4.5] – 2026-11-26

### Entfernt

- **Hilfe-Knopf der Seitenhülle.** `plugin_shell::help_url()` liefert die leere
  Zeichenkette, beide Hüllen lassen den Knopf weg. Der Wegweiser
  (`local_elediaai_guide`) wurde aus der Suite genommen; ein Ersatz entsteht
  als MCP-Werkzeug über die `docs/02-user-doc.md` der Plugins.
- **Handbuch-Link der Kacheln.** Eine Kachel ohne eigene Seite führt zurück
  aufs Dashboard statt ins Handbuch (`feature_grid::handbook_url()`).
- Eigener `guide_provider` (Vertragskapitel aus `docs/03-dev-doc.md`). Die
  Entwicklerseite liest die Datei weiter.
- Reiter „KI-Plugins“ der Strategie-Hilfe in `section_nav`;
  `local_elediaai_strategy` wurde aus der Suite genommen.

### Tests

- `output_test`, `feature_grid_test`: nur noch die Lage ohne Wegweiser.
  `component_usage_test`, `quota_aware_ai_manager_test`: Beispielkomponente
  `local_elediaai_sources` statt der entfernten Strategie-Hilfe. Behat:
  Szenarien zu Handbuch und Strategie-Einstellungen entfallen.

### Dokumentation

- `03-dev-doc.md`: Vertrag „Erklären“ (`guide_provider`) entfällt;
  `02-user-doc.md`: Abschnitt „Hilfe-Handbuch“ entfällt.
- `releasenotes.md`: Abschnitt 1.4.5.

## [1.4.4] – 2026-11-26

### Hinzugefügt

- **Marke „Nur intern“ auf der Kachel.** Ein Plugin kann in seinem
  `descriptor` `distribution: descriptor::DISTRIBUTION_INTERNAL` angeben. Die
  Kachel im Dashboard trägt dann oben rechts die Marke „Nur intern“ mit
  erklärendem Titeltext. Gedacht für Werkzeuge, die nur auf den eigenen
  Test- und Vorschauinstanzen des Herstellers laufen und nie ausgeliefert
  werden. Neu `descriptor::is_internal()`. Ohne Angabe ändert sich nichts.
- Die Marke ist eine Auskunft für Besuchende. Ein Plugin aus einem Paket
  herauszuhalten ist Sache des Paketbaus, nicht dieses Feldes.

### Geändert

- Reifegrad-Marke und „Nur intern“ stehen in einer gemeinsamen Reihe
  (`lh-ai-suite-card__marks`). Eine Kachel mit beiden Marken zeigt sie
  nebeneinander. Die Reifegrad-Marke sieht aus wie bisher.

### Tests

- `tests/feature_grid_test.php`: zwei Fälle (interne Kachel trägt die Marke,
  ausgelieferte Kachel trägt keine und keine leere Hülle).

### Dokumentation

- 03 (Deskriptor, Abschnitt „Nur intern betriebene Werkzeuge“), 05 (test26),
  `releasenotes.md`.

## [1.4.3] – 2026-11-25

### Behoben

- **Bilder auf den Hilfeseiten der Suite.** Die Nutzerdokus binden ihre
  Bildschirmfotos relativ zu sich selbst ein (`screenshots/de/...`), wie
  DevFlow es vorgibt. Auf einer Hilfeseite löste der Browser diesen Pfad
  gegen die Adresse von `help.php` auf, wo `docs/` fehlt, und das Bild brach.
  Neu `help_document::resolve_images()`: `read()` und `section()` lösen jeden
  relativen Bildpfad gegen den Ordner des Dokuments auf und schreiben ihn als
  Adresse unter wwwroot. Ein Bild, das im Paket fehlt, nicht unter dem Webroot
  liegt, keine Bilddatei ist oder mit `..` den Ordner verlässt, fällt ganz
  heraus, statt kaputt angezeigt zu werden. Absolute Adressen, Wurzelpfade
  und Anker bleiben unverändert. Anlass sind die ersten Screenshots von
  Tutor-Block und KI Quellen.

### Tests

- `tests/help_document_test.php` um fünf Fälle erweitert (aufgelöstes Bild,
  fehlendes Bild, Pfad mit `..` und Nicht-Bild, Ordner außerhalb des Webroots,
  absolute Ziele). Neue Fixture unter `tests/fixtures/help_document/`.

## [1.4.2] – 2026-11-25

### Geändert

- `quota_manager::role_bucket()` ordnet zusätzlich Website-Admins und alle
  Personen mit einer Rolle der Archetypen `manager` oder `coursecreator` (in
  jedem Kontext) dem Teacher-Limit zu. `editingteacher` und `teacher` bleiben
  dort. Die Prüfung ist eine einzige Abfrage über `role_assignments` und
  `role.archetype`; Admins erkennt `is_siteadmin()` ohne Abfrage. Neu:
  `quota_manager::TEACHER_ARCHETYPES`.
- Standardwerte für die Tageslimits in `settings.php`: `quota_student_day`
  800000, `quota_teacher_day` 2700000 (rund 150 bzw. 500 Credits mit
  gpt-oss-120b). Stunden- und Monatslimits bleiben 0. Neu:
  `quota_manager::default_limit()`, `DEFAULT_STUDENT_DAY_LIMIT`,
  `DEFAULT_TEACHER_DAY_LIMIT`. Kein Upgrade-Schritt; gespeicherte Werte
  bleiben unverändert.
- Die Beschreibungen der Limit-Einstellungen und der Audit-Einstellungsseite
  nennen, wer zur Gruppe Student bzw. Teacher gehört, die Herkunft der
  Standardwerte und dass 0 das Limit abschaltet.
- Dokumentation nach dem DevFlow-Standard: `CHANGELOG.md` heißt jetzt
  `CHANGES.md` (Moodle-Konvention). Neu unter `docs/`: Produktbeschreibung
  (de/en), Datenschutz, Sicherheit, Release Notes, Bildinventar und
  Vorlagenstand; `00-master.md` ist auf die Vorlage gebracht. `03-dev-doc.md`
  wird zur Laufzeit gelesen und ist nur im Meta-Block ergänzt.

### Tests

- Neu `tests/quota_role_bucket_test.php`: Zuordnung je Archetyp und
  Kontextebene, Website-Admin ohne Rolle, Teilnehmende, Wechsel der Gruppe im
  laufenden Zeitfenster.
- Neu `tests/quota_defaults_test.php`: Standardwerte einer Neuinstallation
  (die PHPUnit-Site wird über `install_cli_database()` installiert), Upgrade
  behält gespeicherte Werte, 0 schaltet ab.

## [1.4.1] – 2026-11-24

### Behoben

- `moodle_my_ai_data`: Das Eingabeschema meldete leere `properties` als `[]` statt als Objekt. Das ist kein gültiges JSON-Schema; Claude Code verwirft daraufhin die gesamte Werkzeugliste des MCP-Servers („tools fetch failed“). Das Schema liefert jetzt `{}`, wie die übrigen Werkzeuge ohne Eingabe. Der Test prüft die JSON-Form.

## [1.4.0] – 2026-11-24

### Behoben

- #206: Abgelehnte Chat-Züge zählen nicht mehr als Fragen. Die Chat-Engine schreibt Ablehnungen (keine Einwilligung, kein Zugriff, Backend-Ablehnung, Kontingent) bewusst mit leerem Prompt und `success = 0` ins Turn-Protokoll. `insights::fetch_for_recluster()` gab sie in den nächtlichen Recluster-Stapel, und der Agent lehnte daraufhin den ganzen Stapel des Kurses ab. Jetzt liefert die Methode nur beantwortete Züge mit nicht leerem Prompt; die Zähler der Kurs-Einblicke (`summary`, `gaps`, `unclear`, Tagesverlauf, Wortlaut, `active_courses`, `courses_with_activity`) zählen nur noch `success = 1`.
- #210: Das reservierte Label `__none__` („passt zu keinem Thema“), das der Recluster-Agent seit dem 23.11. für Begrüßungen, Dank, Bestätigungen und Testeingaben vergibt, erscheint nicht mehr als Thema in Lücken, Unklarem, den Schwerpunkten des Copiloten und dem MCP-Werkzeug `moodle_ai_course_insights`. Es zählt weiter als Frage und steht als Nebenzahl bei „Fragen“ („davon N ohne Thema“), im MCP-Werkzeug als `no_topic_questions`. In der Themenspalte des technischen Audits heißt es „Ohne Thema“.

### Hinzugefügt

- `insights::TOPIC_NONE` und `insights::topic_label()` (übersetzt `__none__` für die Anzeige), `insights::ACTION_DECISION` (`chat_decision`, Entscheidungszüge der Chat-Engine; im Audit-Schnellfilter „Chat“ enthalten, in keiner Auswertung).
- `insights::labels_with_examples()`: die Labels eines Kurses mit Anzahl und bis zu drei Beispielfragen, im Format, das `tutor_recluster_questions` als `labels` erwartet.
- `insights::fetch_for_recluster()` mit den optionalen Argumenten `$untopiconly` (nur Züge ohne Thema) und `$afterid` (Blättern über die id). Bestehende Aufrufe bleiben gültig.
- `insights::summary()` liefert zusätzlich `notopic`.

### Hinweis zum Upgrade

- Keine Datenmigration: Bestehende Zeilen mit Thema `__none__` (Test 36, Staging 46) werden durch das neue Leseverhalten sofort richtig behandelt.

### Tests

- `turn_log_test`: Ablehnung weder im Recluster-Stapel noch gezählt; Kurs nur mit Ablehnungen ist nicht aktiv; `__none__` ist kein Thema; Labels mit Anzahl und Beispielen; Stapel nur ohne Thema und id-Cursor.
- `insights_page_test`: Nebenzahl „ohne Thema“, keine Lücke `__none__`.
- `mcp_tools_test`: `no_topic_questions`, `__none__` nie als Thema.
- `turn_entity_display_test`: „Ohne Thema“ in der Themenspalte.

## [1.3.4] – 2026-11-24

### Behoben

- #230: Der Inhalt springt beim Wechsel zwischen den Suite-Seiten nicht mehr zur Seite. Übersicht, Health und Entwicklerseite setzten den Seitentyp `report`, Audit, Didaktik, Technik, KI-Aktionen und Audit-Einstellungen `standard` und die Seite „Audit nicht verfügbar" `admin`; Moodle und die Themes geben je Seitentyp eine andere Inhaltsbreite und Position vor. Jetzt setzen alle Seiten im Systemkontext `report`. `audit_actions.php` setzt im Kurskontext (`courseid`) `incourse`, wie `course_insights.php`.

### CI

- `ci/design-lint.php` prüft mit der neuen Regel `seitentyp`, dass die Seiten von `local_elediaai_core` nur `report` und `incourse` setzen. Andere Plugins prüft die Regel noch nicht.

## [1.3.3] – 2026-11-12

### Behoben

- #113: Ein von der KI erzeugtes Bild hat jetzt einen Herkunftsnachweis. `quota_aware_ai_manager` schrieb den Nachweis nur für Text (`generatedcontent`); ein Bild, das der Anbieter als Datei (`draftfile`) liefert, blieb ohne Beleg. Jetzt wird für das Bild ein Nachweis vom Typ `image` angelegt, gebunden an den SHA-256-Hash der Datei (die Datei ist die Fassung nach dem Wasserzeichen). Andere Dateien erhalten den Typ `file`. Eine Antwort ohne Text und ohne Datei bleibt ohne Nachweis, wie bisher. Die Schnittstelle ist unverändert; ohne `local_aitransparency` gibt es weiterhin keinen Nachweis und keinen Fehler.

### Tests

- `quota_aware_ai_manager_test`: Bild-Nachweis mit Typ und Dateihash; Antwort ohne Text und Datei schreibt nichts.

## [1.3.2] – 2026-11-12

### Geaendert

- Handbuch und Funktionsbeschreibung des Tutors: Die Bestaetigung der
  Datenschutzhinweise ist optional und standardmaessig aus (ai_suite#203).

## [1.3.1] – 2026-11-04

### Behoben

- #114: Eine Reservierung überschreibt keine zwischenzeitlich abgerechnete Nutzung mehr. `quota_manager::reserve_window()` las die ganze Zeile des Nutzungszählers und schrieb sie mit `update_record()` zurück; `commit_window()` ändert dieselben Zähler ohne den Quota-Lock. Wurde zwischen Lesen und Zurückschreiben eine Anfrage derselben Person abgerechnet, gingen `totaltokens`, `prompttokens`, `completiontokens` und `requestcount` verloren, und die schon freigegebene Reservierung erschien wieder. Der Verbrauch wurde dadurch zu niedrig erfasst (die Limits selbst wurden nicht umgangen). Jetzt erhöht ein atomares `UPDATE` nur `reservedtokens`. Die Schnittstelle (`reserve`, `commit`, `release` und die `*_for_action`-Varianten) ist unverändert, Aufrufer müssen nichts ändern.

### Tests

- Neu `tests/quota_manager_race_test.php`: Referenzablauf ohne Überschneidung und ein Ablauf, in dem eine Abrechnung zwischen dem Lesen und dem Schreiben einer Reservierung landet.

## [1.3.0] – 2026-11-04

### Hinzugefügt

- #196: `upload_text_extractor` liest PDFs jetzt auch dann, wenn sie aus Word oder LibreOffice stammen. Bisher lieferten solche PDFs (Text in eingebetteten Schriften) 0 Zeichen. Reihenfolge bei PDFs: 1. ein konfiguriertes `pdftotext` (Poppler, beste Qualität; Einstellung `pdftotext_path` unter „PDF-Dateien lesen“ oder `$CFG->pathtopdftotext`, leer = aus), 2. die mitgelieferte Bibliothek `smalot/pdfparser` 2.12.5 (LGPL-3.0, `vendor/smalot/pdfparser`, `thirdpartylibs.xml`; dieselbe Version wie in `local_literag`), 3. der bisherige einfache Leser als letzter Rückfall. Ein Weg, der scheitert oder keinen Text findet, übergibt an den nächsten; es wird keine Ausnahme geworfen. Gescannte Seiten ohne Textebene bleiben leer (kein OCR). Die Schnittstelle `extract(string $content, string $filename): string` bleibt; neu ist `pdftotext_path()`.
  - `pdftotext` läuft ohne Shell (`proc_open`) mit 30 Sekunden Zeitlimit und 8 MB Ausgabegrenze; PDFs über 30 MB geben keinen Text statt einer langen Anfrage. Das Seitenende-Zeichen (Form Feed) von `pdftotext` zählt nicht als Text. Bilddaten werden beim Lesen mit smalot nicht behalten.
  - Wirkt auf alle Aufrufer: Kursautor (Upload und Kursmaterial aus Kursen, #191) und KI Fragen (über die Weiterleitung `local_elediaai_questiongen\local\upload_text_extractor`).
  - Free-Paket: Das Plugin bringt jetzt `vendor/` mit (LGPL-3.0, Lizenz im Verzeichnis, Eintrag in `thirdpartylibs.xml`).
  - Tests: `upload_text_extractor_test` (PDF mit eingebetteten Schriften aus Word/LibreOffice, kaputte PDF liefert leer, `pdftotext` zuerst, Binary ohne Text, nur Form Feed, Fehlercode oder fehlend fällt durch, Verzeichnis als Pfad, zu große PDF, Pfad aus `$CFG`).

## [1.2.0] – 2026-10-27

### Geändert

- Der KI-Button in der Kopfleiste, der Eintrag „AI Suite“ in der
  Hauptnavigation und die Übersicht mit den Kacheln gibt es nur noch für
  Nutzer mit der neuen Capability `local/elediaai_core:uselauncher`.
  Standardrollen: Manager, Trainer, Trainer ohne Bearbeitungsrecht.
  Lernende bekommen sie nicht. Das Recht zählt, wenn es auf der Website oder in
  irgendeinem Kurs gilt. `index.php` prüft es auch beim direkten Aufruf.
  Nach dem Upgrade verlieren Lernende und Nutzer eigener Rollen ohne das Recht
  den Zugang; eigene Rollen vergibt die Administration unter „Rollen
  definieren“.
- Der Rücklink im Seitenkopf der Plugins („zurück zur Suite“) und der Punkt
  „AI Suite“ in der Navigation der Funktionsseiten führen Lernende auf das
  Dashboard bzw. entfallen, statt auf die gesperrte Übersicht zu zeigen
  (Hilfe und Feedback sind für Lernende offen). Geregelt wird das zentral im
  Seitenkopf und in der Navigation des Kerns, die anderen Plugins ändern sich
  nicht.

## [1.1.2] – 2026-10-22

### Behoben

- Kurs-Einblicke zaehlen nur noch Chat-Fragen (#170). Das Turn-Protokoll
  enthaelt seit der Credit-Sperre auch jeden core_ai-Aufruf eines Werkzeugs.
  Der Prompt des Fragengenerators („Generate 5 quiz questions … Return ONLY
  Moodle question XML“) stand deshalb unter „Im Wortlaut“ als Frage einer
  lernenden Person. Kennzahlen, Luecken, Unklarheiten, Verlauf, Wortlaut und
  Themen-Neuordnung lesen jetzt nur Zeilen mit `actionname = chat_turn`.
  Verbrauch je Funktion und die Aufsichtsseiten zaehlen weiter alles.
- „Luecken“ meldete bei 0 % Abdeckung „Jedes Thema … war aus Ihrem
  Kursmaterial beantwortbar“. Die leere Liste hiess nur, dass kein *Thema*
  offen war; Fragen ohne Thema bilden keine Zeile. Die Erfolgsmeldung kommt
  jetzt nur, wenn alle Fragen gedeckt waren, sonst ein Hinweis auf den
  Wortlaut.

## [1.1.1] – 2026-10-20

### Behoben

- Die Rueckfallwerte fuer die LernHive-Token (`--lh-*`) stehen jetzt in der Kaskadenebene `eledia-lh-fallback` statt direkt auf `:root` (#132). LernHive definiert diese Token selbst; bisher ueberschrieb die Suite sie auf jeder LernHive-Seite, und dort griffen Boost Union und der Akzent nicht mehr. Deklarationen ausserhalb einer Ebene gewinnen unabhaengig von der Reihenfolge, also gelten mit LernHive dessen Werte, ohne LernHive unsere. Zusammengefuehrt sind auch die Werte, die bisher Tutor, LiteRAG und Uebersetzung je auf `.lh-plugin-shell` setzten. Radius und Kartenschatten gelten dort jetzt einheitlich als Suite-Wert (10px statt 8px, ohne Schatten).

## [1.1.0] – 2026-10-16
### Geändert
- **Die Suite folgt den Farben des aktiven Themes** (Betreiberentscheidung).
  Akzent, Marke, Linkton, Seitengrund, Schrift, Linien und Zustände lesen die
  Bootstrap-Variablen des Themes (`--bs-primary`, `--bs-body-color`,
  `--bs-border-color`, `--bs-success` usw.; unter 4.5 `--primary` usw.); die
  eLeDia-Werte sind nur noch Rückfall. Abstufungen werden per `color-mix()`
  aus dem Grundton gerechnet. Ein Kunde mit eigenem Theme oder Boost mit
  eigener Markenfarbe sieht die Suite in seinen Farben statt im eLeDia-Orange.
- Bewusst nicht aus dem Theme: die weiße Kartenfläche, das Lavendel der
  KI-Herkunft und die einstellbaren Tutor-Designs.
- `03-dev-doc.md` (Token-Schicht) und `ci/README.md` nachgezogen.

## [1.0.3] – 2026-09-28
### Hinzugefügt
- **Funktionsschalter** unter „Funktionen" in den Einstellungen: eine
  abgeschaltete Funktion verschwindet aus Übersicht und Navigation, und ihre
  Einstiege lehnen ab (`registry::require_enabled()`, `is_switchable()`). Die
  KI-Kennzeichnung ist nicht abschaltbar (K2, N-05).
- **Suite-Übersicht zeigt Administratoren alle Komponenten** mit Release,
  Version und Status, auch die Chat-Engine (M-23).
- `$plugin->supported = [405, 502]`.
### Geändert
- **Kacheln und Navigationspunkt folgen den Rechten.** Eine Rolle ohne
  Plugin-Recht sieht weder „AI Suite" noch Kacheln (H-14); die Registry fragt
  keine Capability eines nicht installierten Plugins mehr ab (N-06).
- **Health-Seite:** die Zusammenfassung nennt Störungen und nicht
  Eingerichtetes getrennt; Zeilen ohne eigenes Ziel verlinken die
  Einstellungsseite ihres Plugins (M-13).
- Aufgaben loggen über Sprachstrings statt fest auf Deutsch (G-06).
- Der Knopf „AI Suite" in der Navigation zeigt einen Fokusring (G-07).
### Behoben
- Behat-Tests laufen mit dem freien Paket; die Zahnräder der Kacheln Sources
  und MCP führten auf „Section error!" (M-25).
- Irreführenden Lizenzkommentar aus version.php entfernt; Kommentar in der
  Registry nennt keinen Kunden mehr (M-16, H-08).
- Datenschutz: Provider exportiert die gespeicherten Felder vollständig.

## [1.0.2] – 2026-09-25
### Geändert
- **Nicht lizenzierte Premium-Funktionen bleiben in der Übersicht** (#29),
  gesperrt gezeichnet mit „Nicht lizenziert" und einem Link ins Handbuch statt
  in die Funktion. Vorher verschwand die Kachel, und eine abgeschaltete
  Freigabe sah aus wie ein fehlendes Plugin. Neu: `registry::launcher()` und
  `registry::is_locked()`; `registry::visible()` bleibt unverändert.
- **Platzhalter für nicht installierte Funktionen sind per Vorgabe aus** (#31).
  Neue Einstellung `showplaceholders` („Nicht installierte Funktionen als
  Vorschau zeigen") für Demo- und Vertriebsinstanzen. Der Platzhalter des
  Kursautors heißt nicht mehr „In Vorbereitung" — das Plugin existiert —,
  sondern „Installierbar", und nur für die Administration.

## [1.0.1] – 2026-09-25
### Hinzugefügt
- **`local\course_creator`**: Bereichswahl und Einschreibung des Erstellers
  rund um `create_course()`, wie sie `course/edit.php` macht. Die MCP-Werkzeuge
  und der Kursautor riefen `create_course()` allein auf; Kursersteller eines
  Bereichs scheiterten am Standardbereich oder standen vor dem eigenen Kurs
  ohne Zugang (#33, #34).

## [0.8.0] – 2026-09-19
### Hinzugefügt
- **Der Reifegrad steht auf der Kachel.** Alles ist Beta außer Tutor, MCP,
  Übersetzung und Quellen (Betreiberentscheidung 19.09.2026). Die Angabe kommt
  aus `$plugin->maturity` des jeweiligen Plugins — kein zweiter Vertrag, kein
  Deskriptorfeld, das dieselbe Auskunft ein zweites Mal gibt. Überraschung
  dabei: Moodle **behält** den Wert für installierte Plugins nirgends;
  `plugininfo` weist ihn mit „Invalid plugin property accessed" ab, weil die
  Konstante nur dem Aktualisierungsprüfer dient. `registry::maturity()` liest
  die `version.php` deshalb selbst und merkt sich die Antwort für den
  Seitenaufbau. Wer nichts deklariert, gilt als freigegeben.
- **Ein Handbuchkapitel „Was die KI-Suite protokolliert".** Die drei
  Protokolle in Alltagssprache, im Vertrauensteil des Wegweisers — das ist die
  Fläche, auf der Lernende und Lehrkräfte die Antwort auf Art. 50 Abs. 1
  tatsächlich lesen. Das Datenschutzkapitel daneben behauptete bis dahin,
  Moodle behalte nur „Zeiger auf Ihre Gespräche und eine kurze Vorschauzeile";
  das stimmt seit Schicht B nicht mehr und ist richtiggestellt.
- **Ein eigener Turn-Speicher für die Suite** (`local_elediaai_core_turn`).
  Bisher war das Audit eine Sicht auf Moodles `ai_action_register` und erbte
  dessen Grenzen: keine `component`-Spalte, also war „welches Feature wird
  benutzt" dort unbeantwortbar, und alles außerhalb von `core_ai` fehlte. Die
  Zeile entsteht an genau zwei Stellen — `quota_aware_ai_manager::process_action()`
  und, für den Chat, `chat_service` —, durch die per Test jeder KI-Aufruf der
  Suite läuft. Damit sind dreizehn Plugins mit einem Aufruf abgedeckt.
- **Die Felder, die seit dem 27.08.2026 ins Leere liefen.** `chat_response`
  trägt `origin` (gedeckt / aus dem Modell / aus Moodle gelesen), `topic` und
  die Quellenangabe; seit der Block ein Placement wurde, nahm sie niemand mehr
  entgegen. Sie stehen jetzt im Turn-Speicher und sind die Grundlage für die
  Kurs-Einblicke.
- **Ein gesalzener Pseudonym-Schlüssel** statt einer Nutzerkennung
  (Betreiberentscheidung 19.09.2026). Er zählt Fragende, ohne eine zu benennen,
  und macht eine Löschanfrage beantwortbar; keine Oberfläche löst ihn auf. Das
  ist pseudonym, nicht anonym — und genau deshalb funktioniert das Löschen.
- **Welches Feature wird benutzt.** Das Audit zeigt den Tokenverbrauch je
  Suite-Komponente, gezählt aus dem Turn-Speicher.
- **Einstellbare Aufbewahrungsfristen** für Turns und Guthaben-Hauptbuch, samt
  den beiden Aufräum-Tasks. Das Plugin hatte bis hierher **gar keine**
  `db/tasks.php`: `quota_manager::prune()` existierte seit Anfang und hatte
  keinen Aufrufer, das Hauptbuch wuchs unbegrenzt.
- Ein zweiter Bericht auf der technischen Audit-Seite: Suite-Turns und Moodles
  Register für Fremd-KI stehen nebeneinander statt in einer Vereinigung. Solange
  `local_aitransparency_rec.registerid` niemand setzt, würde ein Zusammenführen
  dieselbe Aktion doppelt zählen.

### Korrigiert gegenüber dem ersten Anlauf dieses Release
- Die erste Fassung las „welches Feature wird benutzt" aus
  `local_elediaai_core_usage`, weil dort eine `component`-Spalte steht. Das war
  falsch: der eindeutige Index dieser Tabelle ist
  `(userid, rolebucket, windowtype, windowstart)` **ohne** Komponente. Es gibt
  eine Zeile je Person und Fenster, und die Spalte hält nur fest, welches
  Feature **zuletzt** gebucht hat — ihr eigener Privacy-String sagt das wörtlich.
  Ein Test hat es aufgedeckt, und ein Test hält die Eigenschaft jetzt fest,
  damit sie nicht erneut für eine Zuordnung gehalten wird. Quelle ist der
  Turn-Speicher, der eine Zeile je Anfrage führt.

### Geändert
- **Ein Ziel, ein Name.** „Technisches Audit" und „didaktisches Audit" sind
  weg: beides waren Begriffe, die man erklären musste, bevor jemand wusste, wo
  er klicken soll. Dieselbe Fläche hieß außerdem an drei Stellen verschieden —
  „Kurs-Einblicke" im Reiter, „Was die Lernenden gefragt haben" auf der Karte,
  „Welcher Kurs?" in der Titelzeile. Es gibt jetzt vier Flächen mit vier
  Namen, wortgleich in Reiter, Einstiegskarte und Seitentitel: **Was die
  Lernenden gefragt haben**, **Was die KI getan hat**, **Jede KI-Anfrage**,
  **Zugang und Aufbewahrung**. `audit_naming_test` hält das fest, auch gegen
  die Seitenskripte selbst — ein Seitentitel steht in keiner Klasse und driftet
  sonst unbemerkt ab.
- **Die Übersicht zeigt zuerst die Wege, dann die Zahlen.** Vorher standen
  zwei Zahlenblöcke oben und man musste an ihnen vorbeiscrollen, um zu
  erfahren, wohin es überhaupt geht.
- Der Zustandsblock nennt seine Grundmenge („Ganze Website, ganze Laufzeit",
  aus Moodles Register). Daneben steht eine Aufteilung über 30 Tage aus dem
  Turn-Protokoll; ohne die Angabe las sich das wie ein Widerspruch.
- Die Anfragenseite zeigt nur noch Anfragen. Sie trug dieselben zwei
  Zahlenblöcke ein zweites Mal und schob damit ihre eigenen Tabellen unter den
  Falz.
- Die Kacheltexte des Audits sagen wieder, was der Bericht tut. Sie behaupteten
  seit dem 05.09.2026, Chat-Turns würden „gegen das Token-Budget gezählt statt
  hier verzeichnet" — das war 32 Minuten lang wahr, dann schrieb der
  Chat-Recorder sie mit.

### Behoben
- **Eine Antwort hatte zwei Herkunftsnachweise.** Vier Stellen schrieben sie
  auf drei Ebenen: `aiprovider_eledia` für alles, was er erzeugt,
  `qtype_aitext` zusätzlich für sich, dazu Chat-Engine und LiteRAG. Eine über
  diesen Anbieter bewertete aitext-Frage sammelte damit zwei Belege für
  denselben Text. Der Nachweis entsteht jetzt am Engpass der Suite — der
  einzigen Stelle, die Komponente, Turn und Registerzeile kennt —, und der
  Anbieter tritt zurück, solange `in_suite_call()` gilt.
- **Die beiden Anfragenlisten überschnitten sich.** Eine Anfrage der Suite
  läuft durch `core_ai` und stand deshalb auch in Moodles Register. Der Turn
  merkt sich jetzt die Nummer seiner Registerzeile, und die Registeransicht
  lässt genau diese Zeilen aus.
- **Der Tutor kostete laut Audit nichts, laut Guthaben aber doch.** Meldet ein
  Chat-Backend keinen Verbrauch — der RAG-Agent tut das nicht —, fällt der
  Engpass auf eine Schätzung zurück und bucht sie auf das Guthaben; ins
  Protokoll schrieb die Chat-Engine daneben die rohe Null der Antwort. Der
  Bericht behauptete damit, jede Tutor-Anfrage auf diesem Backend habe nichts
  gekostet. `process_callback()` gibt das Gebuchte jetzt heraus, die Engine
  schreibt dieselbe Zahl, und die neue Spalte `tokensestimated` hält fest,
  welche der beiden man vor sich hat (`≈ 120 / 60` im Bericht).
- **Der Provider hieß „ingestionapi".** Das ist die Kennung des Chat-Backends,
  nicht die eines Providers — der Tutor spricht nie selbst mit einem Modell.
  Gespeichert bleibt die Kennung (stabil, sprachunabhängig), gezeigt wird der
  Name des Adapters, aufgelöst beim Chat-Plugin.
- Ein Thema ohne eine einzige Nachfrage stand unter „Material da, trägt aber
  nicht" — mit 0 %. Dieselbe Regel wie bei den Lücken und aus demselben Grund:
  ein Gegenbeispiel in einer Liste lässt den Leser an der ganzen Liste
  zweifeln.
- Zwei Reiter zeigten auf dieselbe Seite („Überblick" und „Audit"). Die
  Einstellungen hatten umgekehrt gar keinen und waren im Menü nicht
  auffindbar.
- `course_insights.php` hatte zwei Überschriften erster Ordnung mit
  verschiedenem Wortlaut; die Handlungstabelle hatte gar keine.
- Die Reiterzeile schob die letzten Punkte aus dem Sichtfeld, seit die Namen
  länger sind — sie bricht jetzt um statt zu scrollen. Die Zahlenkacheln
  standen je nach Breite drei plus eine; sie stehen jetzt fest zwei mal zwei,
  ab Tablettbreite vier.
- Die Audit-Kachel folgt ihrer eigenen Zugangsregel, auch wenn diese nein sagt.
  Ein „nein" von `audit_config::can_view()` fiel vorher in die normale
  Capability-Prüfung durch: im Modus „nur Administration" sah jede Person mit
  `moodle/ai:viewaiusagereport` die Kachel und bekam auf `audit.php` eine
  Fehlerseite. Auf Moodle 4.5 kam dazu eine Debugging-Meldung je Seitenaufruf,
  weil die Capability dort nicht existiert.

### Entfernt
- **`audit_recorder`.** Er schrieb Suite-Anfragen in Moodles Kernregister,
  damit sie im Audit auftauchen. Das tun sie jetzt über Schicht B, und zwar
  mit Komponente — was das Register nicht kann. Die Zeilen, die er zwischen
  dem 05. und 19.09.2026 dort hinterlassen hat, bleiben liegen und lesbar.
- Rund dreißig Sprachstrings der alten Aufteilung (`audit_technical_*`,
  `audit_didactic_*`, `nav_audit_didactic`, `nav_audit_technical` und die
  doppelten Namen der vier Flächen). Alle in `deprecated.txt` eingetragen.
- Der verwaiste Sprachstring `audit_intro` — Rest der einseitigen Audit-Fläche
  vor der Aufteilung in Übersicht, technische und didaktische Seite. Kein
  Aufrufer in PHP oder Mustache.

### Nachgetragen
Die folgenden Änderungen vom 05.09.2026 fehlten in diesem Changelog:
- Chat-Turns stehen im Audit — mit Prompt, Antwort, Ort und Tokens, **ohne
  Nutzerkennung** (`audit_recorder`, Betreiberentscheidung vom 05.09.2026).
- Eine anonym aufgezeichnete Zeile sagt „Nicht erfasst" statt eine leere
  Akteur-Zelle zu zeigen (eigene Spalte `actor_named`; Moodles
  `user:fullnamewithlink` liefert bei leerem LEFT JOIN den leeren String).

## [0.7.1] – 2026-09-05
### Entfernt
- **Der KI-Session-Komponist (feat13).** Sein einziger Einstieg war
  `local_elediaai_core_lernhive_session_compose()` — ein Callback für den Hook
  `lernhive_session_compose`, den nur `local_lernhive` aufgerufen hätte.
  Dieses Plugin gehört nicht zur Suite und existiert nicht; die Funktion konnte
  nie laufen. Weg sind der Callback, `classes/local/session_composer.php`, die
  Einstellung `enable_session_composer` samt beider Sprachstrings und
  `tests/session_composer_test.php`. Ein Upgrade-Schritt räumt den verwaisten
  Konfigurationswert weg.
- Damit löst die Suite von sich aus keine KI-Aktion mehr aus: jede verbliebene
  geht von einer Eingabe aus.

## [0.6.4] – 2026-08-25
### Geändert
- Seitenrahmen, Header-Aktionen, Dashboard-Icons und Handbuch-Rendering sind
  jetzt vollständig Teil von AI Suite Core. `local_lernhive` wird für die
  Installation oder Laufzeit nicht mehr benötigt (DEL-518).

## [0.6.3] – 2026-08-20
### Hinzugefügt
- Legacy-Adapter können `process_callback()` einen optionalen Usage Resolver
  übergeben. Gemessene Prompt-/Completion-Tokens werden normalisiert und
  gebucht; fehlende oder ungültige Werte fallen feldweise auf die bestehende
  Schätzung zurück (DEL-518).

## [0.6.2] – 2026-08-19
### Hinzugefügt
- Ein Compatibility-Einstieg bindet bestehende Suite-Adapter mit eigener
  Transportlogik an denselben zentralen Quota-Lebenszyklus an (DEL-518).

## [0.6.1] – 2026-08-19
### Geändert
- Session Composer und Elli-Bildassistent nutzen ebenfalls die zentrale
  quota-fähige Ausführungsgrenze (DEL-518).

## [0.6.0] – 2026-08-19
### Hinzugefügt
- `quota_aware_ai_manager` ist die zentrale Ausführungsgrenze für eLeDia.ai:
  Quota wird vor dem Moodle-Core-AI-Aufruf reserviert, bei Erfolg mit den
  gemessenen Tokens verbucht und bei Fehlern wieder freigegeben (DEL-518).

## [0.5.6] – 2026-08-14
### Sicherheit
- Der LLM-Session-Composer kennzeichnet Kandidatenfelder ausdrücklich als
  nicht vertrauenswürdige Daten, grenzt sie klar vom Anweisungsteil ab und
  verbietet dem Modell, darin enthaltenen Anweisungen zu folgen.

## [0.5.5] – 2026-08-14
### Behoben
- Fehlerhafte Feature-Provider bleiben voneinander isoliert, werden aber mit
  Klassenname und Ursache in Moodles Developer-Diagnose gemeldet. Dies umfasst
  unlesbare Dateien, nicht ladbare oder inkompatible Klassen, Exceptions und
  ungültige Descriptor-Werte.

## [0.5.4] – 2026-08-14
### Behoben
- Quota-Reservierungen tragen jetzt ihren ursprünglichen Rollen-Bucket und die
  Startzeitpunkte der Stunden-, Tages- und Monatsfenster. `commit()` und
  `release()` rechnen dadurch auch über Fenster- oder Rollenwechsel hinweg
  gegen dieselben Zeilen ab, in denen der Request reserviert wurde (DEL-518).

## [0.5.3] – 2026-08-06
### Neu
- Bildguthaben für `generate_image`: Token-äquivalente Preisstufen nach Größe
  und Anzahl (1.000 / 2.000 / 4.000 Credits), atomare Reservierung und
  Verbuchung über denselben `quota_manager`-Pfad wie Text-Tokens; Audit zeigt
  Bildguthaben in der bestehenden Token-Spalte (SUI-613).
### Geändert
- Suite-Dashboard nutzt das Moodle-`report`-Layout, damit die Wide-Shell und
  das dreispaltige Feature-Raster den verfügbaren Seitenbereich ausnutzen
  (SUI-660).
- Token-Quota und LLM-Session-Composer in `03-dev-doc.md` dokumentiert
  (Public-API-Tabellen, Reservierungs-Lebenszyklus, Grounding-Vertrag,
  Fallback-Verhalten); `01-features.md` beschreibt feat12/feat13 anwendernah
  (task18).

## [0.5.1] – 2026-08-04
### Geändert
- Suite-Dashboard (`/local/elediaai_core/index.php`) öffnet die Plugin-Shell jetzt mit `MODIFIER_WIDE` (88rem statt 72rem), damit das bereits gesetzte 3-Spalten-Kartenraster (`lh-plugin-grid--cols-3`) tatsächlich dreispaltig statt zweispaltig rendert (SUI-602)

## [0.5.0] – 2026-08-03
### Geändert
- **Breaking:** Frankenstyle-Komponente von `local_lernhive_ai` auf `local_elediaai_core` umbenannt — Verzeichnis, Namespaces, Sprachdateien, Capabilities, Webservice-Funktionen, Tasks, Events und AMD-Module ziehen mit. Tabelle `local_lernhive_ai_usage` → `local_elediaai_core_usage`. Kein Migrationspfad: Moodle sieht ein neues Plugin, die Suite wird auf dev und demo neu installiert (SUI-560)

## [0.4.0] – 2026-08-02
### Geändert
- Token-Quota als harte Credit-Grenze: Vor einem externen AI-Request werden Prompt-Schaetzung plus konfigurierter Completion-Puffer (`quota_completion_buffer`, Standard 500) pro Stunden-/Tages-Fenster atomar reserviert; parallele Requests koennen das Limit nicht mehr durch gleichzeitige Preflight-Pruefung ueberziehen. Nach der Antwort wird auf die tatsaechlichen Tokens korrigiert, Fehlerpfade geben die Reservierung frei (SUI-517)

## [0.3.2] – 2026-07-31
### Neu
- Kundenfähige Produktdoku: 13 deutsche Handbücher zentral unter `content/docs/plugins/` (außerhalb des Moodle-Webroots), je Katalogprodukt ein Handbuch (task15)
### Geändert
- Translation-Spans für `qtype_aitext`-Felder: `graderinfo`/`responsetemplate` werden explizit ihren `...format`-Feldern zugeordnet; alle Wartungstasks nutzen die zentrale Zuordnung (task11)
- Kursgenerator-Track `local_elediaai_coursegen` als eigenes Suite-Plugin vorbereitet und live in der AI Suite angemeldet (ersetzt Coming-soon-Stub) (task12)
- Website-UX/UI- und Code-Review umgesetzt: mobile Navigation, Skip-Link/Fokusführung, Kontrast/Touch-Ziele, Breadcrumbs, protokollbeschränkte Chat-Quellen-Validierung, gehärteter Chat-Proxy (task17)
- CI-Matrix an deklarierte Plugin-Versionen gebunden: `scripts/ci-matrix.php` erzeugt Installationszellen nur noch innerhalb `requires`/`supported` je Plugin; Regressionstest deckt Mindest-/Obergrenzen ab (task19)
