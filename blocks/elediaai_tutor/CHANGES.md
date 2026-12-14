# Changelog — block_elediaai_tutor

Wesentliche Änderungen, neueste zuerst. Version = `release` aus version.php.
Format angelehnt an Keep a Changelog. Frühere Stände siehe git log.
Bis 1.0.22 hieß diese Datei `CHANGELOG.md`; seit der DevFlow-Übernahme heißt
sie `CHANGES.md`, wie es das Moodle Plugins Directory erwartet.

## [Unreleased]

## [1.5.2] – noch nicht freigegeben

Version 2026121401. Anlass: ai_suite#361 (zu #348). Der KI-Kursautor 1.10.0
lässt die Gliederung per Kommentar überarbeiten; die Karte „Gliederung
bestätigen“ kannte das nicht.

### Neu

- Karte des KI-Kursautors: beschriftetes Kommentarfeld (höchstens 1000
  Zeichen, Zeichenzähler als Statusmeldung) und „Überarbeiten lassen“ neben
  „Ja, Kurs erzeugen“ und „Verwerfen“. Der Block ruft die neue Funktion
  `local_elediaai_coursegen_revise_job` direkt auf, nicht über den Agenten.
- Zustand `revising` („Die Gliederung wird überarbeitet …“): die Karte fragt
  alle 5 s nach und zeigt danach die neue Fassung. Die Erklärung der KI steht
  als deren eigene Darstellung gekennzeichnet über der Liste dessen, was sich
  tatsächlich geändert hat (vom Code gezählt).
- Liste „Frühere Fassungen“ mit „Diese Fassung wählen“
  (`local_elediaai_coursegen_restore_job_version`, kein KI-Aufruf), nur
  solange der Auftrag auf die Bestätigung wartet.
- Ist die Grenze der Überarbeitungen erreicht, entfallen Feld und
  Schaltfläche; bestätigen, verwerfen und eine frühere Fassung wählen bleiben.
- Eine fehlgeschlagene Überarbeitung wird einmal mit Hinweis gezeigt, die
  Gliederung bleibt unverändert.

### Geändert

- Neues AMD-Modul `chat/course_job_revise` (Überarbeiten, Rückkehr,
  Kontext der Revision); `course_jobs.js` blieb unter 500 Zeilen.
- Voraussetzung unverändert: Der Kursautor bleibt optional (`MIN_VERSION`
  2026120201). Vor 1.10.0 liefert er keinen Revisionsstand; die Karte zeigt
  dann weder Feld noch Fassungsliste und arbeitet wie bisher.

## [1.5.1] – noch nicht freigegeben

Version 2026121101. Anlass: Christopher am 11.12. nach dem ersten echten Lauf
auf /test: „Die Formatierung der Analyse muss sich erheblich verbessern.“ Die
Abschnitte kamen als „1. Frage?“ in normaler Schrift, darunter ein Absatz mit
Bindestrichen statt einer Liste, lange Sätze, nichts hervorgehoben. Ursache
zum einen der Prompt (er verlangte nummerierte Abschnitte als Fragen und
nichts zur Form), zum anderen Moodles klassisches Markdown, das eine
Aufzählung direkt nach einer nummerierten Zeile nicht als Liste erkennt. Den
Renderer der Engine behebt ein eigener Branch (nur
`local_elediaai_chatengine`); der Block wird davon unabhängig robust.

### Geändert

- Prompt (`copilot_prompt`, de/en): feste Markdown-Form mit einem
  Kernsatz und drei `###`-Abschnitten „Was Lernende beschäftigt“, „Betroffene
  Kursinhalte“, „Empfohlene Maßnahmen“ (Diagnose, Ort, Handlung; Titel als
  Aussagen, nicht als Fragen), je 2–4 Punkte, bei den Maßnahmen genau 3, ein
  Gedanke je Punkt, höchstens 25 Wörter, Thema fett am Anfang, Leerzeilen,
  keine nummerierten Listen, keine Absätze über zwei Sätze, Sie-Form, kein
  Codeblock. Auf /test mit gpt-4o sechs von sechs Läufen in dieser Form.
- Der Prompt enthält jetzt die Kursinhalte (sichtbare Abschnitte und
  Aktivitäten mit eigener Seite, nur Namen, höchstens 40) als eigenen Block
  `frame_reference('course_contents')`, damit die Analyse Kursinhalte mit
  ihrem Namen nennt statt welche zu erfinden.
- Neu `local\copilot_markdown::tidy()`: bringt die Antwort vor dem Rendern in
  Form, ohne Wörter zu ändern. Überschriften auf h3/h4 (die Karte ist h2),
  Leerzeile vor Überschriften und vor einer Liste nach anderem Text (auch nach
  einer nummerierten Zeile), Codezaun um die ganze Antwort entfernt; Code in
  Zäunen bleibt unberührt, „am\n3. Oktober“ wird keine Liste.
- Kennzeichnung als KI-Ausgabe wie in der Suite: mit `local_aitransparency`
  Herkunftsnachweis (`provenance::record`, mit Anbieter und Eintrag aus
  `ai_action_register`), maschinenlesbare Markierung und sichtbarer Hinweis
  mit „Herkunft prüfen“; ohne das Plugin ein eigener Hinweis
  (`copilot_aigenerated`).
- Darstellung auf der Seite: eigene Typografie statt der Chat-Stile, aus den
  Token des Kerns (Boost und theme_elediaai hell/dunkel): Kernsatz mit
  KI-Akzentlinie, Abschnittstitel fett in Lesegröße, echte Listen mit Einzug,
  Lesebreite 70 Zeichen.
- Nach der ersten Analyse heißt der Knopf „Neu erstellen“, daneben steht
  „Erstellt am …“ (neues Rückgabefeld `generatedlabel` der externen Funktion).
- Ladezustand: Satz „Die Analyse wird erstellt. Das dauert meist 10 bis 30
  Sekunden …“ mit Ring (ohne Bewegung bei `prefers-reduced-motion`), der
  Ergebnisbereich ist eine Live-Region mit `aria-busy` und wird erst
  vorgelesen, wenn er fertig ist.

## [1.5.0] – noch nicht freigegeben

Version 2026121100. Anlass: Befund auf /test vom 10.12. Die „KI-Analyse“ der
Seite „KI-Auswertung“ lieferte nur „Ihre Nachricht ist zu lang (maximal 150
Wörter). Bitte kürzen Sie sie.“ Der Block schickte den ganzen Analyse-Prompt
als Nutzernachricht an den Tutor-Agenten, und der Agent begrenzt
Nutzernachrichten inzwischen auf 150 Wörter. Entscheidung: Die Analyse ist
kein Tutor-Gespräch, sondern eine Zusammenfassung von Daten; sie läuft über
das KI-Subsystem von Moodle. Am Agenten und am Vertrag der Engine ändert sich
nichts.

### Geändert

- `copilot_service` ruft `\core_ai\manager::process_action()` mit
  `generate_text` im Kurskontext auf, über den Anbieter, den die Website für
  die Textgenerierung eingerichtet hat (in der Suite meist
  `aiprovider_eledia`). Zeitlimit 120 s über `ai_call_policy::with_timeout()`
  des Kerns. Backend-Wahl, `chat_request`, MCP-Token und der Neuversuch bei
  `adapter_exception` entfallen für die Analyse.
- Prompt: erst die Anweisung (`copilot_prompt`, jetzt ohne Daten-Platzhalter,
  mit `{$a->days}`), dann `prompt_safety::reference_instruction()`, dann
  Themen und Fragen als `frame_reference()`-Blöcke. Vorher war der ganze
  Prompt samt Anweisung als „untrusted user input“ gerahmt. Eine Themenzeile
  ist jetzt ein eigener Sprachtext (`copilot_prompt_topic`) statt einer fest
  deutschen Endung „% ungedeckt“.
- Das Kontingent der Suite bleibt unberührt, wie bisher: Die Analyse ging nie
  durch den `chat_service` und hat nie gebucht. Deshalb `core_ai\manager`
  direkt, nicht `quota_aware_ai_manager`.
- Die Seite zeigt bei fehlender Zustimmung zur KI-Nutzungsrichtlinie Moodles
  eigenen Dialog (`core_ai/policymodal`) und erstellt die Analyse danach.
- Privacy-Provider: Verweis auf das Subsystem `core_ai`
  (`privacy:metadata:core_ai`).

### Hinzugefügt

- Ablehnungen vor dem Aufruf, je mit eigener Meldung: kein Anbieter für
  Textgenerierung (`copilot_noprovider`; für Administratoren
  `copilot_noprovider_admin` mit Link auf die Anbieterseite), KI-Werkzeuge im
  Kurs nicht erlaubt (`copilot_aitoolsoff`, ab Moodle 5.0), Richtlinie nicht
  akzeptiert (`copilot_policyrequired`, `copilot_policydeclined`), weniger als
  5 Fragende in 30 Tagen (`copilot_toofew`). Der Kleinstzahl-Schutz war in den
  Release Notes zugesagt, aber für die Analyse nicht umgesetzt.
- Anbieterfehler: `copilot_providerfailed` mit der Meldung des Anbieters
  (`copilot_providermessage`), protokolliert wie bisher (`rag_request_failed`,
  Diagnose `copilot_error`).
- PHPUnit `copilot_service_test`: 11 Tests (Weg über `core_ai` mit
  Manager-Attrappe wie in Moodles Placement-Tests, Rahmung gegen
  eingeschleuste Anweisungen, Bestätigung, keine Daten, Kleinstzahl-Schutz,
  kein Anbieter mit dem echten Manager, Kursschalter, Richtlinie, Rate-Limit,
  Anbieterfehler).

## [1.4.1] – noch nicht freigegeben

Version 2026121001. Anlass: ai_suite#205, Befund auf /test (Theme eLeDia.ai,
dunkel). Die Karte des KI-Kursautors hatte eine eigene Scrollleiste, der Text
war unten abgeschnitten, die Knöpfe lagen erst nach innerem Scrollen frei,
und der Verlauf darüber wurde zusammengedrückt. Im Zustand „fertig“ saß die
Aufschrift von „Kurs öffnen“ nicht mittig im Knopf, „Hinweis schließen“ stand
lose darunter.

### Geändert

- Die Karte ist der letzte Eintrag im Gesprächsverlauf, nicht mehr ein
  Kasten zwischen Verlauf und Eingabe. Es gibt nur noch einen Scrollbereich,
  den Verlauf; `max-height` und `overflow` an der Karte entfallen.
  `chat/course_job_card.js` baut den Platz (`[data-region="course-job-card"]`)
  selbst, hängt ihn nur bei sichtbarer Karte an den Verlauf und hält ihn dort
  am Ende: Was die Engine dahinter anhängt (neue Nachrichten, Tippanzeige),
  wird davor gesetzt; die Karte selbst wird nie bewegt, ein Fokus darin
  bleibt. `resetLog()` entfernt nur Nachrichten, deshalb übersteht die Karte
  wiederhergestellte Gespräche und „Neues Gespräch“.
- Erscheint oder wächst die Karte, scrollt der Verlauf nur dann ans Ende, wenn
  die Person ihm folgt (nicht hochgescrollt hat, Regel der Engine); die Seite
  selbst wird nie bewegt.
- Gliederung und Lernziele sind eingeklappt (`<details>`, „Gliederung und
  Lernziele anzeigen“), auch bei kurzen Gliederungen. Sichtbar bleiben Kopf,
  Kartentext, Ziel und die Knöpfe.
- Alle Aktionen der Karte stehen in einer Zeile (`…__actions`, Flex mit
  Abstand): „Kurs öffnen“, „Erneut prüfen“ und „Hinweis schließen“ (jetzt als
  Umrissknopf statt Textlink). Die Knöpfe behalten die Maße von `.btn`/
  `.btn-sm` des Themes und zentrieren ihre Aufschrift (`inline-flex`); vorher
  ließ die Mindesthöhe an einem Blockknopf den Text oben stehen. Außerhalb
  der Entscheidung tragen die Knöpfe dieselben Farben wie „Ja“/„Verwerfen“
  (Akzent bzw. Fläche); unter Boost war „Kurs öffnen“ vorher blau.
- Die Ansagezeile (`role="status"`) bleibt außerhalb des Verlaufs; die Karte
  trägt `aria-live="off"`, damit der Verlauf ihre Änderungen nicht ein zweites
  Mal vorliest.
- Der Knopf im Zustand „fertig“ heißt schlicht „Kurs öffnen“ und nennt den
  Kurs nicht noch einmal; der Titel steht im Kopf der Karte. Damit passt
  „Hinweis schließen“ daneben.
- `coursejob_settled` sagt „am Ende des Gesprächs“ statt „unter dem Gespräch“.

### Hinzugefügt

- Sprachtexte `coursejob_details` und `coursejob_opencourse` (en, de).

### Entfernt

- Sprachtext `coursejob_open` (mit Kurstitel als Platzhalter), ersetzt durch
  `coursejob_opencourse`.
- Behat: Karte als letzter Verlaufseintrag ohne eigenen Scrollbereich,
  Knöpfe ohne Aufklappen sichtbar, Gliederung erst nach dem Aufklappen, Karte
  bleibt nach einer neuen Nachricht und „Neues Gespräch“ am Ende, „Hinweis
  schließen“ in der Aktionszeile.

## [1.4.0] – noch nicht freigegeben

Version 2026121000. Anlass: ai_suite#205 – nach einem Kurswunsch im Chat kam
die fertige Gliederung nie als Bestätigungskarte an, weil der Agent zwischen
zwei Nachrichten nichts tun kann. Jetzt holt der Block sie selbst beim
KI-Kursautor ab (feat21).

### Hinzugefügt

- Karte des KI-Kursautors zwischen Gesprächsverlauf und Eingabe
  (`templates/course_job_card.mustache`, `amd/src/chat/course_jobs.js` für
  Abfrage und Entscheidung, `amd/src/chat/course_job_card.js` für die
  Darstellung). Zeigt den neuesten eigenen Auftrag: Gliederung wird erstellt,
  Gliederung zur Bestätigung (Abschnitte, Lernziele mit Stufe, Kartentext und
  Ziel aus dem Kursautor), Kurs wird geschrieben (Fortschritt als Text),
  fertig (Link zum Kurs), fehlgeschlagen (Grund). „Ja, Kurs erzeugen“ und
  „Verwerfen“ rufen `local_elediaai_coursegen_decide_job` direkt auf, nicht
  den Agenten; Fehler des Kursautors erscheinen mit seiner Meldung.
- Abfrage über die externen Funktionen des Kursautors (`get_open_jobs`,
  `get_job_outline`): einmal, wenn der Chat zu sehen ist, und einmal nach
  jeder neuen Antwort; während der Gliederung alle 10 s, während des
  Schreibens alle 5 s, höchstens 30 Minuten im Blick, danach „Erneut prüfen“.
  Keine Abfrage bei verstecktem Tab oder geschlossenem Fenster, bei einer
  wartenden Gliederung oder nach dem Ende. Lesende Abfragen verlängern die
  Sitzung nicht.
- Eine aktive Karte je Auftrag: Liefert der Agent zur selben Gliederung eine
  eigene Karte (gleiche Abschnittstitel), werden deren Knöpfe abgeschaltet
  und auf die Karte des Kursautors verwiesen.
- `local\course_jobs::available()`: Der Block fragt nur, wenn der
  Kursautor ab 1.4.0 (2026120201) installiert, in der Suite eingeschaltet und
  freigeschaltet ist und die Person `access::may_start()` erfüllt (die
  Antwort auf die letzte Frage wird zehn Minuten in der Sitzung gehalten).
  Sonst setzt der Browser keinen einzigen zusätzlichen Request ab.
  Keine Abhängigkeit in `version.php`.
- Sprachtexte `coursejob_*` (en, de).
- Tests: `course_jobs_test.php`, `tests/behat/course_job_card.feature`;
  `.ci.env` hängt Kursautor und Lizenzstelle für die Tests ein.

### Geändert

- `chat/answer.js` meldet jede neue Antwort an die Kursautor-Karte.
- `styles.css`: Die Karte gibt im Panel vor der Eingabe nach (höchstens
  22rem bzw. 45 % der Fensterhöhe, darin scrollbar).


## [1.3.1] – noch nicht freigegeben

Version 2026120902. Die Hilfe liegt auf der Hilfeseite des Kerns und
erscheint in der Sprache der Person.

### Geändert

- Hilfe auf der Hilfeseite des Kerns: `help.php` ist entfernt, ohne
  Weiterleitung. Die Hilfe liegt auf
  `/local/elediaai_core/doc.php?component=block_elediaai_tutor[&id=<Kurs>]`
  (vorher `/blocks/elediaai_tutor/help.php[?id=<Kurs>]`). Hilfe-Knopf der
  Hülle und Link auf `edit_instance.php` zeigen dorthin; der Knopf erscheint
  nur, wenn die Person die Hilfe lesen darf.
- Leserecht unverändert, jetzt in `classes/elediaai_core/doc_access_provider.php`:
  im Kurs `block/elediaai_tutor:manage`, ohne Kurs `moodle/site:config`; dazu
  wie bisher auf `doc.php`, wer die Kachel des Tutors sieht.
- Sprache: `02-user-doc.<Sprache>.md`, Elternsprache, `02-user-doc.en.md`,
  dann `02-user-doc.md`. Vorher `de*` → `.de.md`, sonst fest `02-user-doc.md`.
- Benötigt `local_elediaai_core` 1.14.7 (2026120901).
- Tests: `help_access_test` → `doc_access_provider_test`; Behat prüft den
  Weg über den Hilfe-Knopf und die Sprachwahl (de/en).

## [1.3.0] – noch nicht freigegeben

Version 2026120901, Release 1.3.0 (noch nicht freigegeben). Anlässe: Ein Kunde
fand keine Einstellung, um die Angebote unter der Antwort abzuschalten
(task76); Bewertungen sollen den Agenten erreichen (ai_suite#192, Vertrag
`rag_server_spec.md` A.8). Benötigt `local_elediaai_chatengine` 1.9.0
(2026120901).

### Hinzugefügt

- Angebote unter der Antwort einstellbar und abschaltbar (task76): Neue
  Gruppe „Angebote unter der Antwort“ in den Einstellungen des Tutors und im
  Expertenmodus der Blockinstanz. **Aktionen unter der Antwort** schaltet
  „Einfacher“, „Ausführlicher“, „Beispiel“, „Frag mich dazu ab“ und „Neu
  antworten“ als Ganzes ab, **Aktion „…“** jede einzeln. **Vorgeschlagene
  Folgefragen** schaltet die Folgefragen ab; **Eigene Folgefragen** je
  Antwortstil (Erklären, Nur Hinweise, Abfragen) ersetzen die mitgelieferten,
  eine Frage je Zeile, höchstens sechs, leer = mitgelieferte. Jeder Wert
  folgt dem üblichen Muster: Website-Wert, Instanzwert nur, wenn die
  Administration ihn freigibt (Standard: freigegeben).
- Standardmäßig ist alles an und leer: Ohne geänderte Einstellung bleibt das
  Verhalten wie bisher.
- Was aus ist, wird nicht gerendert, auch nicht verborgen; „Mehr Vorschläge“
  erscheint nur, wenn etwas dahinter liegt. Der Server übergeht den Hinweis
  `followup` einer ausgeschalteten Aktion wie einen unbekannten Wert.
- Unverändert: Herkunftszeile, „Kopieren“, Rückmeldung, „Als Selbstlern-Quiz
  üben“, Messpunkte und Kennzahlen. Die Dashboard-Variante folgt denselben
  Werten; die Live-Vorschau der Instanz zeigt die Angebote unter der Antwort
  weiterhin nicht.
- Daumen hoch/runter erreichen den Agenten (ai_suite#192): `set_feedback`
  speichert wie bisher lokal und ruft danach `feedback::forward()`, das
  `tutor_feedback` mit `conversation_id` (convkey des Gesprächs),
  `message_id` (`requestid` der Antwort), `rating` (1/−1/0) und `reason`
  (nur bei −1, wenn gewählt) aufruft. Der Grund kommt als zweiter Aufruf. Ohne `requestid` (Antworten
  vor Engine 1.9.0) oder `convkey` und mit `enabletool_feedback` aus kein
  Aufruf.
- Best-effort: Ein Fehler löst `rag_request_failed` (Grund `feedback`) und
  eine Entwicklermeldung aus, die Person sieht nichts, die lokale Bewertung
  bleibt.
- Privacy: externer Ort `rag_server` nennt `rating` und `reason`.

## [1.2.3] – 2026-12-08

Version 2026120800. Befund vom 2026-12-07 auf einer Boost-Union-Instanz (#324).

### Behoben

- Die Seitenleiste lässt die Navigationsleiste frei (task75, #324): Unter
  Boost, Boost Union und jedem Theme mit fester Navigationsleiste beginnt die
  angedockte Ansicht an deren Unterkante statt bei 0. Benutzermenü, Suche und
  die übrigen Knöpfe der Leiste bleiben sichtbar; ab 1200 px bleibt die
  Leiste fensterbreit und ihre Menüs öffnen sich über der Seitenleiste. Die
  Höhe wird gemessen (auch zwei gestapelte Leisten in Boost Union), nicht als
  feste 60 px angenommen. Unter 1200 px bleibt die Schublade modal, die
  Leiste ist dann sichtbar, aber wie die übrige Seite nicht bedienbar.
  Unter `theme_elediaai` unverändert.

## [1.2.2] – 2026-12-07

Version 2026120701. Befunde aus der Browserprüfung auf Moodle 4.5.

### Behoben

- Moodle 4.5: Escape in einem offenen Menü (Weitere Aktionen, Antwortstil)
  schloss das ganze Tutor-Fenster. Bootstrap 4 verarbeitet die Taste erst am
  Dokument, nach dem Handler des Fensters. Der Handler überlässt Escape jetzt
  einem offenen Menü. Unter 5.x unverändert, dort fängt Bootstrap die Taste
  vorher ab.
- Moodle 4.5: In den Block-Einstellungen stand neben „Überschreiben erlauben“
  die ganze Beschreibung in einer Zeile und lief über den Rand. 4.5 zeichnet
  sie als `.form-description` aus statt `.form-text`; die Settings-Shell
  blendet beide aus, die Stilregeln gelten für beide.

## [1.2.1] – 2026-12-07

Version 2026120700. Enthält die PO-Befunde vom 2026-12-02 unten.

### Geändert

- Der Block läuft wieder auf Moodle 4.5 bis 5.2 (`requires 2024100700`,
  `supported [405, 502]`), wie das übrige Tutor-Paket (adr12, löst adr09 ab).
  Unter 5.2 ändert sich an der Darstellung nichts.

### Behoben (nur Moodle 4.5)

- Die Menüs „Weitere Aktionen“ und Antwortmodus öffneten sich unter
  Bootstrap 4 nicht: Sie schreiben jetzt dort `data-toggle` und
  `dropdown-menu-right` (Flag `bootstrap4` aus `widget::render()`), unter
  5.x unverändert `data-bs-toggle` und `dropdown-menu-end`.
- Screenreader-Texte (`.visually-hidden`) standen sichtbar im Fenster und in
  den Tabellen der Auswertung; `styles.css` bringt die Regel mit den Werten
  von Bootstrap 5 für die eigenen Bausteine mit.
- Kartensymbol: Hintergrund fällt auf `--light` zurück.
- Tests laufen unter PHPUnit 9: `@dataProvider` neben dem Attribut,
  Hilfsmethode `at()` im Test der Hinweise heißt `at_time()`.

PO-Befund vom 2026-12-02 (Branch `fix/tutor-hero-layout`), Version 2026120201.

### Behoben

- Dashboard-Variante in kleinen Fenstern (task74): Das Gespräch hat Vorrang.
  Sobald die erste Frage gestellt oder ein Gespräch wiederhergestellt ist,
  treten Begrüßung und Startkarten zurück – die Karten stehen dann in einer
  Zeile zum Wischen, der Verlauf bekommt den Platz (bei 320 × 640 rund zwei
  Drittel statt bisher 0 px). Vor der ersten Frage rollen Karten, die nicht
  passen, im Panel; das Eingabefeld bleibt immer sichtbar. Ein beim Öffnen
  wiederhergestelltes Gespräch blendet die Begrüßung jetzt ebenfalls aus und
  zeigt Papierkorb und Datenschutz-Schild. Große Fenster unverändert.

PO-Befund vom 2026-12-02 (Branch `fix/tutor-suggestions`), Version 2026120200.

### Geändert

- Kompakte Vorschlagszone nach einer Antwort (task73): Die Antwort bleibt im
  Vordergrund. Die Vorschlagswörter („Einfacher“, „Ausführlicher“ …) stehen
  in genau einer Zeile in ihrer Reihenfolge; was nicht passt, liegt hinter
  „Mehr Vorschläge“. Von den Folgefragen sind zwei sichtbar, als schlanke
  Zeilen mit Pfeil statt als Pillen in voller Breite; die übrigen liegen
  hinter derselben Klappe (`aria-expanded`, je Antwort). Auf schmalen
  Bildschirmen wird die Wortzeile ein Band zum Wischen. Gilt in der
  Seitenleiste, eingebettet und in der Dashboard-Variante; alle Vorschläge
  bleiben per Tastatur und Screenreader erreichbar.

PO-Befunde vom 2026-12-01 (Branch `fix/tutor-findings`), Version ab 2026120104.

### Behoben

- Moodle-Daten als Quelle wieder sichtbar (task69, Regression aus task43):
  Eine Antwort, die der KI-Agent über die Moodle-Werkzeuge gelesen hat
  (`answer_origin: mcp`), sagt in der Herkunftszeile „KI · mit Moodle-Daten ·
  Herkunft prüfen“ und hat dahinter eine Quellenkarte der Art „Moodle-Daten“
  („In Moodle nachgeschlagen“ mit einem erklärenden Satz). Jede Quellenkarte
  nennt jetzt ihre Art („Kursquelle“ oder „Moodle-Daten“).
- Kein doppelter Linktext mehr hinter „Herkunft prüfen“ (task70): Der Link
  des KI-Hinweises zur Prüfseite heißt dort „Herkunftsnachweis ansehen“
  („View provenance record“) statt ebenfalls „Herkunft prüfen“.
- Die Seitenleiste lässt die Statusleiste von `theme_elediaai` frei (task71):
  Unter dem Band „Testumgebung“ am oberen Rand beginnt sie an dessen
  Unterkante statt es zu verdecken. Unter Boost unverändert.
- Reihenfolge unter einer Antwort (task72): Direkt unter dem Antworttext
  steht die Herkunftszeile („KI · …“), darunter „Kopieren“ und die
  Rückmeldung, danach die Vorschläge – erst „Einfacher“, „Ausführlicher“ … , darunter die
  Folgefragen. Vorher standen die Vorschlagswörter zwischen Antwort und
  Herkunftszeile. Für Screenreader gilt dieselbe Reihenfolge.

## [1.2.0] – 2026-12-01

Produktplan vom 29.11.2026, Wellen 0–5 (`feat12`–`feat20`), Version
2026120103 (bis zu den Merges von `origin/52` 2026113031, dann 2026120100).
Verlangt Moodle 5.2 (adr09), `local_elediaai_chatengine` 1.8.0 (2026120101;
1.7.4 aus Stufe B zusammengeführt mit 1.6.10–1.6.12 aus `52`) und
`local_elediaai_core` 1.14.2 (2026120103; Kurs-Einblicke-Link, zuerst 1.11.1,
dann 1.14.1, auf Kern 1.14.1 aus `52` neu angewendet). Enthält 1.1.4
(Tinten-Polsterung) und 1.1.5 (DevFlow-Dokumentnamen) aus `52`, siehe dort.
Websites auf Moodle 4.5 bis 5.1 bleiben auf der Linie 1.1.x (zuletzt 1.1.5).

### Upgrade

- Neuer Schritt 2026120103: 1.1.5 trägt 2026120102 und liegt über den
  Schritten der neuen Tabellen (2026112909, 2026113014, 2026113027). Auf einer
  Website mit 1.1.5 legt der Schritt `block_elediaai_tutor_usage`,
  `_feedback` und `_nudgelog` an, falls sie fehlen; die Tabellendefinitionen
  liegen dafür in `db/upgradelib.php` (`block_elediaai_tutor_create_*_table()`).

### Neu

- Block als Karte (task60, feat19.AC01, AC02, AC06): Im Blockbereich (Kurs,
  Aktivität) steht statt der Inline-Startschaltfläche eine Karte – Bild
  (hochgeladener Avatar oder Logo der Instanz bzw. Website, sonst Symbol
  `graduation-cap`), Name, erster Satz der Begrüßung (höchstens 140 Zeichen,
  sonst `card_intro_default`), die ersten zwei vorgeschlagenen Fragen und
  „Frage stellen“. Eine Frage öffnet den Tutor und sendet sie (mit
  Bestätigungspflicht nur ins Feld), Modul `chat/card.js`. Neuer Messpunkt
  `cardquestion` der pseudonymen Nutzungsmessung, Zeile in der
  Kennzahlen-Ansicht. Schwebende Stile, „eingebettet“, Dashboard-Hero und
  Vorschau unverändert.
- Dashboard-Variante in der Moodle App (task62, feat19.AC05, ersetzt task09):
  Website-Einstellung `mobileherohome` (Standard aus). Ist sie an, hängt
  `output\mobile::iframe_response()` für den globalen App-Eintrag `hero=1`
  an, und `view.php` rendert ohne Kurs die Dashboard-Variante (sofern
  `dashboardenabled`); der Kurs-Eintrag bleibt beim Chat. Safe-Area-Abstände
  im eingebetteten Layout.

- Abfragen als geführter Ablauf (task55, feat15.AC01–AC03): Modus „Abfragen“
  oder „Frag mich dazu ab“ bietet 3, 5 oder 10 Fragen an; eine Leiste über der
  Eingabe zeigt „Frage x von n“ mit Fortschritt (Statuszeile für
  Screenreader), „Beenden“ jederzeit, Abschluss „k von n Fragen beantwortet“
  mit „Weiter üben“. Jeder Schritt ist eine sichtbare Nachricht mit Hinweis
  `flow`; Fragen, Prüfung und Zusammenfassung liefert das Backend im Stil
  `quiz`. Messpunkte `flowstart`, `flowabort`, `flowend`.
- Hinweis-Stufen im Modus „Nur Hinweise“ (task56, feat15.AC04–AC06):
  Stufenanzeige „Hinweis 1 von 2“, dann „Nächster Hinweis“ und danach „Lösung
  zeigen“ als sichtbare Bitten; die Hinweise selbst gibt das Backend. Sperrt
  die Instanz oder die Website den Stil auf „Nur Hinweise“, wird keine Lösung
  angeboten, und der Server verwirft den Schritt `solution`.
- Übergabe an Selbstlern-Quizzes (task57, feat15.AC07–AC09): „Als
  Selbstlern-Quiz üben“ in der Aktionsleiste und am Abschluss einer Abfrage,
  nur wenn `local_elediaai_selfstudy` installiert, im Kurs eingeschaltet und
  für die Person nutzbar ist; öffnet dessen Erstellung mit dem Thema des
  Gesprächs (Titel, sonst letzte Frage). Kennzahlen zählen Start, Abbruch und
  Abschluss je Ablauf.
- Pilot proaktive Hinweise (task58, feat16.AC01–AC06, AC08, AC11): websiteweit
  standardmäßig aus; ist er an, schalten Trainer/innen ihn je Tutor-Instanz im
  Expertenmodus ein. Zwei Anlässe – „Abgabe naht“ (Aufgabe oder Test innerhalb
  der Vorlaufzeit ohne Abgabe) und „Forenfrage unbeantwortet“ (eigene Frage
  seit 48 Stunden ohne Antwort) – als Moodle-Mitteilung aus festen Vorlagen,
  mit nächstem Schritt, Link in den Tutor und Abstell-Hinweis. Höchstens 3
  Hinweise je Person und Woche, je Kurs 1 je Anlass, derselbe Anlass nie
  zweimal, nur werktags im Zeitfenster. Neue Tabelle
  `block_elediaai_tutor_nudgelog`, Mitteilungs-Provider `nudge`, Ereignis
  `nudge_sent` ohne Text, geplante Aufgabe `send_nudges`.
- Pilot: Link mit vorbelegter Frage und Auswertung (task59, feat16.AC07, AC09,
  AC10): der Link eines Hinweises öffnet den Tutor im Kurs mit der passenden
  Frage im Eingabefeld, ohne sie zu senden; die KI-Auswertung zeigt je Anlass
  verschickte Hinweise und gefolgte Links ohne Namen (Kleinstzahl-Schutz).
  Messpunkt `nudgeclick` in den Kennzahlen; Datenschutzdokumentation nennt
  den Pilot.

### Behoben

- Tutor-Seite (`view.php`, eingebettetes Fenster): Nach einer langen Antwort
  erschien gelegentlich „Neue Antwort“, obwohl niemand gescrollt hatte, und
  das Fenster folgte der nächsten Antwort nicht. Ursache in der Chat-Engine
  (Wechsel des Verlaufs von der Seite auf die eigene Bildlaufleiste wurde als
  Hochscrollen gelesen), behoben in `local_elediaai_chatengine` 1.7.4; der
  Block verlangt sie jetzt (task63).
- Die leere Ablauf-Leiste (task55) verschob im eingebetteten Fenster die
  Leselage („Neue Antwort“ nach einer langen Antwort); ohne Inhalt ist sie
  jetzt ausgeblendet (task57).

### Entfernt

- Toter String `conversation_resumed` (EN/DE) samt Ladeeintrag in
  `chat/strings.js`: geladen, nie gelesen. „Gespräch fortgesetzt.“ in der
  Statuszeile kommt aus der Chat-Engine (ab 1.7.3 glossarkonform; vorher
  „Unterhaltung fortgesetzt.“). Nachtrag zu task42.

### Tests

- `selfstudy_handoff.feature` nutzt einen block-eigenen Schritt (`the tutor
  course "…" offers self-study quizzes`) statt des Schritts aus
  `local_elediaai_selfstudy`: ohne das Plugin (CI-Job des Blocks) war er
  undefiniert und hätte den Behat-Lauf rot gemacht (task63, CI-Spiegel).
- Eingabezeile unter theme_elediaai (Nachtrag zu task40): neuer Behat-Schritt
  misst den Anteil des Felds an der Eingabebreite und dass die Hinweiszeile
  darüber endet, unter Boost und theme_elediaai (hell, dunkel). Der Befund
  „Feld 56 px breit“ war ein veraltetes Rückfall-Stylesheet direkt nach dem
  Theme-Wechsel, kein CSS-Fehler; das Block-CSS bleibt unverändert.

### Geändert

- Genau ein Einstieg je Seite (task61, feat19.AC03): Der websiteweite
  schwebende Tutor erscheint nie auf einer Seite mit Tutor-Block. Die
  pauschale Ausnahme für `course-view-*` entfällt; entscheidend sind allein
  die Blöcke der Seite. Verhaltensänderungen (PO-bestätigt 2026-12-01): Eine
  Kursseite, deren Kurs den Block nur in einer Aktivität hat, bekommt jetzt
  den schwebenden Tutor (vorher keinen Einstieg); ein für die Person
  ausgeblendeter Tutor-Block zählt wie kein Block, auf der Kursseite
  erscheint dann der schwebende Tutor (vorher nicht).
- Startschaltfläche ohne Abschneiden (task61, feat19.AC04): logische
  Abstände (`inset-inline-end`/`inset-block-end`) plus
  `env(safe-area-inset-*)`, `max-inline-size` gegen das Fensterende, Abstand
  zu Boosts Hilfe-/Kommunikationsknopf, klebender Fußzeile und offener
  Block-Schublade über die Token `--eat-fab-lift`/`--eat-fab-aside`.
- Text-Durchgang (task42, feat13.AC14): Einheitlich „Gespräch“ /
  „conversation“ (drei Strings sagten „Chats“/„chats“), die Analyse für
  Lehrende heißt „KI-Auswertung“ / „AI analysis“ statt „Copilot“, die Seite
  „KI-Auswertung der Fragen“; Deutsch durchgehend in der Sie-Form (Ausnahme:
  der Prompt an das Sprachmodell). Sprachdateien alphabetisch, ein neuer Test
  hält Begriffe, Sie-Form, Gleichlauf und Reihenfolge fest.
- Mindestversion Moodle 5.2 (adr09, task25): `requires 2026042000`,
  `supported [502, 502]`. Websites auf Moodle 4.5 bis 5.1 bleiben auf der
  Linie 1.1.x. Die Chat-Engine bleibt 4.5+; das Premium-Add-on bleibt
  unverändert (hängt nur vom Kern ab, der Block fragt es weich ab).
- Kontext-Aliase `\context_course`/`\context_system` im Produktivcode durch
  `\core\context\course`/`\core\context\system` ersetzt.
- Stylesheet in feste Abschnitte §0–§9 gegliedert (Token, Chat-Fenster,
  Darstellungen, Einstieg, Dashboard-Hero, Datenschutz, Verwaltung,
  Dunkelmodus der Verwaltung, lh-core, Akzent als Text), weiter eine
  `styles.css`; Regelmenge und wirksame Reihenfolge unverändert, keine
  sichtbare Änderung (adr11, task30).
- Chat-Skript in AMD-Module mit je einer Aufgabe geschnitten
  (`amd/src/chat.js` plus `chat/overlay`, `starters`, `style`, `privacy`,
  `history`, `strings`); Methodennamen, Exporte und Verhalten unverändert,
  kein Modul über 500 Zeilen (adr11, task31).

### Hinzugefügt

- KI-Auswertung: Rückmeldungen und Themenlücken (task54, feat18.AC02–AC04,
  AC07): Anteil „hilfreich“, Gründe für „nicht hilfreich“, Verlauf je Tag und
  die als nicht hilfreich bewerteten Fragen ohne Namen; Themen der letzten 30
  Tage mit dem Hinweis „Zu Thema „X“ fehlen Quellen“ ab 5 Fragen mit weniger
  als der Hälfte aus dem Kursmaterial (q20), mit Sprung zur Wissensbasis;
  Kleinstzahl-Schutz (unter 5 Personen ein Hinweis statt Werten, q16) und
  Leerzustände je Abschnitt und Liste.
- Seite „KI-Auswertung“ je Kurs (task53, feat18.AC01, AC05, AC06):
  Kennzahlen, Rückmeldungen, Themen und die KI-Analyse (bisher „Copilot“) an
  einem Ort für Trainer/innen mit `viewreports` oder `viewcourseinsights`.
  Einstiege: Tutor-Menü „Weitere Aktionen“, Kursnavigation (ersetzt dort den
  Eintrag „Kurs-Einblicke“) und die Kurs-Einblicke des Kerns (ab Kern 1.11.1,
  neue Mindestversion 2026112902).
- UAT „Einrichtung in zwei Minuten“ (task52, feat17.AC06): Protokoll
  `uat16` in `docs/06-uat.md` und ein automatisierter Durchlauf desselben
  Wegs (`tests/behat/uat_setup.feature`); die Messung mit einer Testperson
  steht aus.
- Verbindliche Vorschau (task51, feat17.AC07, AC08): Die Live-Vorschau der
  Einrichtung zeigt den Tutor dieser Instanz so, wie er im Kurs erscheint –
  vom Server gerendert über denselben Weg (Website-Werte → Chat-Design →
  Instanzwerte, Kontextzeile „Bezieht sich auf“) – und mit den noch nicht
  gespeicherten Werten des Formulars, auch Bildern. Senden bleibt gesperrt.
  Die bisherige Nachbildung im Browser entfällt.
- Vorgeschlagene Fragen als Einzelfelder (task50, feat17.AC04, AC05): bis zu
  sechs Fragen mit je Beschriftung und gesendetem Text auf der Seite, Symbol
  und Absicht im Expertenmodus, weitere Zeilen als Freitext daneben. Das
  Speicherformat bleibt das Zeilenformat; bestehende Fragen erscheinen ohne
  Verlust in den Feldern, Speichern ohne Änderung lässt Werte, Aussehen und
  laufende Gespräche unverändert.
- Einrichtung auf einer Seite (task49, feat17.AC01–AC03): Die Einstellungsseite
  einer Instanz hat keine Kacheln und Unterreiter mehr. Oben stehen Name und
  Bild, Begrüßung, vorgeschlagene Fragen, Antwortquelle mit Wissensbasis und
  Antwortstil; darunter der eingeklappte „Expertenmodus“ mit Warnhinweis und
  allen übrigen für Instanzen freigegebenen Werten (wie bisher, nicht
  admin-only). Jeder freigegebene Wert erscheint genau einmal, nicht
  freigegebene nirgends; Persona-Felder behalten Werte und Freigaben.
- Gespräch exportieren (task48, feat14.AC13, AC14): „Weitere Aktionen →
  Gespräch exportieren“ lädt das offene Gespräch als Markdown-Datei
  („Tutor-Gespräch <Titel> <Datum>.md“) – Datum, alle Fragen und Antworten in
  Reihenfolge, je Antwort Herkunft „KI · …“ und Quellen mit Titel und Adresse,
  dazu der Hinweis, dass die Antworten KI-erzeugt sind; ohne neue KI-Anfrage,
  nur das eigene Gespräch. Messpunkt `export`; die Kennzahlen-Ansicht zählt
  damit alle Nutzungen der Welle 2 (Aktion, Folgefrage, Rückmeldung, „Erklär
  mir das“, Export).
- „Erklär mir das“ (task47, feat14.AC11, AC12): markierter Text im
  Seiteninhalt lässt sich mit einer kleinen Schaltfläche an den Tutor geben,
  der sich öffnet und „Erklär mir das: „…““ sendet; zu langer Text wird
  gekürzt (Hinweis), fehlt die Datenschutzbestätigung, wartet die Frage im
  Feld. Mit Tastatur erreichbar (Tab, Esc), nicht im Tutor, nicht in Feldern,
  nicht neben einem laufenden Test. Messpunkt `explain`.
- Sichtbarer Kontext (task46, feat14.AC10, feat20.AC05): über der Eingabe
  steht „Bezieht sich auf: <Kurs>“, auf einer Aktivitätsseite „<Aktivität> in
  <Kurs>“, ohne Kurs die Wissensbasis der Instanz („Ihre Kurse“, die
  eingestellten Kurse) bzw. „Allgemeinwissen“. Behoben: die Aktivität der
  Seite ging bisher nie mit dem Durchgang (`empty()` auf `$PAGE->cm`).
- Rückmeldung je Antwort (task45, feat14.AC07–AC09, feat20.AC04):
  „Hilfreich“/„Nicht hilfreich“ als Umschaltknöpfe, bei „Nicht hilfreich“ ein
  Grund aus fester Liste; sichtbar bestätigt und angesagt, änderbar und
  zurücknehmbar, eine je Person und Antwort – über die Nachrichten-Kennung der
  Engine auch für Antworten aus dem Verlauf. Neue Tabelle
  `block_elediaai_tutor_feedback`, Dienste `block_elediaai_tutor_set_feedback`
  und `block_elediaai_tutor_get_feedback`, Privacy (Export, Löschung je Person
  und Kontext, Selbst- und Kontolöschung), Aufbewahrung wie das
  Turn-Protokoll, Messpunkt `feedback`, zwei Zeilen in der Kennzahlen-Ansicht
  als Vorbereitung der KI-Auswertung.
- Aktionsleiste und feste Folgefragen (task44, feat14.AC04–AC06): „Kopieren“
  an jeder Antwort, an der jüngsten zusätzlich „Einfacher“, „Ausführlicher“,
  „Beispiel“, „Frag mich dazu ab“ und „Neu antworten“ (je mit zugänglichem
  Namen, Ziel ≥ 44 × 44 px). Jede Aktion sendet eine sichtbare Folgenachricht
  im Namen der Person mit dem Hinweis `followup`, die frühere Antwort bleibt.
  Darunter bis zu drei feste Folgefragen je Antwortstil, ohne zusätzlichen
  KI-Aufruf. Neue Messpunkte `action` und `followup` der pseudonymen
  Nutzungsmessung.
- Ein Herkunftssignal je Antwort (task43, feat14.AC01–AC03): eine leise Zeile
  „KI · aus 2 Kursquellen · Herkunft prüfen“ bzw. „KI · Allgemeinwissen des
  Sprachmodells“ / „KI · aus Moodle gelesen“ statt Marke „Quellenbasiert“,
  KI-Kasten und Quellenliste. „Herkunft prüfen“ klappt Quellenkarten auf
  (Aktivitätsname, wörtliches Zitat aus der Quelle als gekennzeichnetes Zitat,
  höchstens drei Zeilen, „Öffnen“ nur mit Adresse) und den Hinweis der
  KI-Transparenz; „Kopieren“ übernimmt die Kennzeichnung wie bisher,
  `data-ai-generated` und der Screenreader-Satz bleiben. Umgesetzt über den
  Erweiterungspunkt der Chat-Engine (`templates/answer.mustache`,
  `amd/src/chat/answer.js`), ein Test hält die Überschreibungen auf die
  dokumentierten Hooks fest.
- Zweistufiger Datenschutzhinweis (task42, feat13.AC15): Das Fenster
  „Datenschutzhinweise“ zeigt zuerst einen kurzen Hinweis in drei Sätzen;
  „Mehr erfahren“ klappt den vollständigen Text (bzw. den Text der
  Einrichtung) auf. Langzeitgedächtnis und „Alle meine Tutor-Daten löschen“
  stehen unverändert darunter.
- Verlauf als eigene Ansicht (task41, feat13.AC12, AC13, feat20.AC03): Der
  Gesprächsverlauf füllt das Fenster, hat „Zurück“ und gruppiert die Gespräche
  nach Heute, Gestern, Letzte 7 Tage und Älter (Tage in der Zeitzone der
  Person), je Gespräch Titel, letzte Frage und Datum. Eine Suche filtert nach
  Titel und letzter Frage, ohne Treffer mit „Suche zurücksetzen“.
  „Umbenennen“ ändert den Titel an Ort und Stelle (Enter speichert, Esc bricht
  ab, leer stellt die gekürzte erste Frage wieder her). Nach dem Löschen geht
  der Fokus zum nächsten Gespräch; wer die Leiste aus dem Verlauf schließt,
  öffnet sie wieder beim Gespräch.
- Lesbarkeit (task40, feat13.AC08–AC11): Antworten im Vollbild, in der
  großen Ansicht und auf der eigenen Seite mit begrenzter Zeilenlänge (höchstens
  rund 80 Zeichen); das Eingabefeld hat auch ohne Fokus einen sichtbaren
  Rahmen (mindestens 3:1, hell und dunkel); neben dem Antwortstil steht
  „Umschalt+Enter für eine neue Zeile“; ab 80 % der höchsten Nachrichtenlänge
  zeigt ein Zähler die verbleibenden Zeichen, für Screenreader nur bei 80, 90,
  100 % und über der Grenze angesagt; darüber ist „Senden“ gesperrt, mit
  Begründung. In der Grundpalette trägt nur „Senden“ die Akzentfarbe als
  Fläche.
- Seitenleiste neben Boosts Schubladen, als Schublade und auf dem Telefon
  (task39, feat13.AC05/AC06): Ab 1200 px schließt das Öffnen des Tutors eine
  offene Block-Schublade und öffnet sie beim Schließen wieder (die
  gespeicherte Einstellung bleibt); der Kursindex bleibt. Zwischen 768 und
  1199 px liegt die Leiste modal über der Seite (Seite inert, Fokus bleibt im
  Tutor, Esc und „Schließen“ geben ihn zurück). Bei 320 px volle Breite ohne
  waagrechten Bildlauf, alle Ziele mindestens 44 × 44 px. Ein Größenwechsel
  bei offenem Tutor behält Gespräch, Entwurf und Fokus. Gleiches Verhalten
  unter theme_elediaai.
- „Angedockt“ ist eine Seitenleiste (task38, feat13.AC02/AC05/AC07): volle
  Fensterhöhe am Rand, Standardbreite 420 px („Breit“/„Sehr breit“ wie
  bisher), nie breiter als das Fenster. Ab 1200 px rückt der Seiteninhalt
  (samt Navigationsleiste) zur Seite, statt verdeckt zu werden; dort ist die
  Leiste nicht modal. Kopf, Status und Eingabe belegen bei 1280 × 800
  höchstens 40 % der Höhe. Bestehende Instanzen brauchen kein Upgrade.
- Modus-Umschalter in der Eingabezeile (task37, feat13.AC03/AC04): Der
  Antwortstil wird über einen Knopf am Anfang der Eingabe gewählt; jedes der
  drei Angebote nennt in einem Satz, was der KI-Agent darin tut. Ein von der
  Instanz festgelegter Stil wird mit „Von den Trainer/innen festgelegt“
  angezeigt und lässt sich nicht ändern. Die eigene Zeile mit Stil-Chips
  entfällt.
- Schlanker Kopf (task36, feat13.AC01): links Bild und Name, rechts nur
  „Neues Gespräch“ und „Schließen“; Verlauf, Datenschutz, Gedächtnis (nur
  wenn der Agent die Einsicht anbietet) und Vergrößern (nur mit
  Premium-Freigabe) im beschrifteten Menü „Weitere Aktionen“, per Tastatur
  bedienbar. Die Anzeige „Online“ entfällt.
- Stufe B der Chat-Engine im Tutor (task35, feat20): setzt
  `local_elediaai_chatengine` 2026113000 voraus. „Stopp“ beendet eine
  Antwort auch auf dem Server (Parameter `turnkey` an
  `block_elediaai_tutor_send_message` und `stream.php`), die bisherige Antwort
  bleibt als abgebrochen gespeichert; wer hochscrollt, bleibt dort, „Neue
  Antwort“ führt nach unten. Gespräche erhalten die auf 60 Zeichen gekürzte
  erste Frage als Titel. Auf einer Aktivitätsseite geht die Aktivität als
  geprüfter Hinweis mit. `send_message` gibt zusätzlich `messageid` und
  `aborted` zurück; Antworten aus dem Verlauf tragen Kennung und
  Abbruch-Markierung.
- Protokolleinträge für jeden Durchgang (task32, feat12.AC01/AC02):
  „Nachricht gesendet“ (auch bei späterer Ablehnung durch Testsperre,
  Tageslimit oder Länge), „Gespräch begonnen“, „Antwort erhalten“ mit
  Herkunft und Zahl der Quellen, „Gespräch gelöscht“ über die neue externe
  Funktion `block_elediaai_tutor_delete_conversation` und
  „Konfigurationsfehler“ (für Verwaltende, höchstens einmal je Person, Kurs
  und Tag; Cache `configerrorseen`). Kein Eintrag enthält Frage- oder
  Antworttext. Auf dem Streaming-Weg wird das Ergebnis nach dem Durchgang aus
  dem Gesprächsspeicher der Engine gelesen.

- Pseudonyme Nutzungsmessung (task33, feat12.AC03/AC04): Öffnen, Klick auf
  eine vorgeschlagene Frage, Klick auf eine Quelle und Wahl des Antwortstils
  werden ohne Nutzer-ID und ohne Uhrzeit gezählt (Tabelle
  `block_elediaai_tutor_usage`, Pseudonym des Kerns, Tagesauflösung), über
  die externe Funktion `block_elediaai_tutor_record_usage` und das Modul
  `block_elediaai_tutor/usage`. Aufbewahrung wie das Turn-Protokoll des
  Kerns (geplante Aufgabe `prune_usage`); im Privacy-Provider deklariert.

- Kennzahlen-Ansicht des Tutors (task34, feat12.AC03/AC05/AC06):
  `metrics.php` (Berichte → „Kennzahlen des Tutors“) zeigt websiteweit und je
  Kurs für 7, 30 oder 90 Tage aktive Fragende je Monat, Anteil
  quellenbasierter Antworten, Nachfrage innerhalb von 30 Minuten, Fragen je
  Gespräch, Abbruch nach der ersten Antwort, Fehler- und Ablehnungsquote,
  Antwortzeit (Median, 95. Perzentil) und die Klickzahlen der
  Nutzungsmessung – ohne Namen, unter 5 Personen ohne Werte. Neue Fähigkeit
  `block/elediaai_tutor:viewmetrics` (System, Manager/in).

### Veraltet

- Das Block-Ereignis `token_provisioned` ist abgekündigt (`is_deprecated()`)
  und wird nicht mehr ausgelöst; maßgeblich ist das gleichnamige Ereignis der
  Chat-Engine (q22, task32).

### Behoben

- Links in Tutor-Antworten, etwa die Quellentitel, standen mit 3:1 Kontrast
  auf Weiß (axe, WCAG 1.4.3); sie nehmen jetzt die Textstufe des Akzents
  (`--eac-accent-strong`), angedockt, als Fenster, Vollbild und eingebettet
  (bug32, task28).
- Mit eingeschaltetem Simulator zitierte die Antwort „You wrote:“ den
  Sicherheitsrahmen der Engine („The following is the signed-in user's
  message …“) statt der Frage, auch im Verlauf. Behoben in der Chat-Engine
  1.7.1 (Simulator liest die Rohfrage); der Block verlangt jetzt
  `local_elediaai_chatengine` 2026113001 (task64).
- Wer „Senden“ drückte, bevor das Chat-Skript geladen war, landete auf der
  Fehlerseite „Must specify course id“ (nativer GET-Submit auf
  `/course/view.php` ohne `id`). Das Formular geht jetzt per POST an dieselbe
  Adresse zurück, „Senden“ ist bis zur Initialisierung gesperrt; der Block
  verlangt `local_elediaai_chatengine` 2026113002 (task65).

## [1.1.5] – 2026-12-01

Dokumentation nach DevFlow geordnet; keine Verhaltensänderung.

### Geändert

- `docs/06-uat.md` ist in `docs/05-quality.md` aufgegangen (Abschnitt
  „Abnahmetest (UAT)“), das Nudging-Konzept als `task28` in
  `docs/04-tasks.md`, der Wissensbasis-Plan als Ist-Beschreibung in
  `docs/03-dev-doc.md` (offener Rest `task29`; im Zweig mit 1.2.0 als `task66`
  und `task67` geführt, weil `task28`/`task29` dort schon vergeben sind).
  Erledigte Tasks aus
  `docs/04-tasks.md` entfernt. Der Verweis auf das UAT-Handbuch zeigt auf
  `docs/uat-handbuch.md` im Wurzelverzeichnis des Monorepos. Ein
  Code-Kommentar in `classes/local/registry.php` verweist jetzt auf
  `docs/03-dev-doc.md`.

## [1.1.4] – 2026-11-29

ai_suite#270: abgeschnittene Ober- und Unterlängen.

### Behoben

- Beschriftung des schwebenden Knopfs mit Text (`fablabel`): Zeilenhöhe 1,3
  mit `overflow: hidden` schnitt Umlautpunkte oben ab (gemessen 0,9 px bei
  14 px). Polsterung 0,12em mit gleich großem negativem Rand: der Kasten
  fasst die Tinte, nichts verschiebt sich. Ebenso an den übrigen Kästen mit
  Auslassung: Kicker des kompakten Knopfs, Titel und Vorschau im Verlauf,
  Beschriftung der Balken (`.eat-bar-label`).

## [1.1.3] – 2026-11-29

ai_suite#270: das Zeichen im Dunkeln (Befund des Product Owners auf Staging).

### Behoben

- Das mitgelieferte Zeichen (`pix/logo.png`) hat einen schwarzen neutralen
  Punkt; auf dunkler Fläche verschwand er (gemessen 1,2:1): im schwebenden
  Knopf, im Kopf des Chatfensters, am Avatar jeder Antwort. Regel der Marke:
  der neutrale Punkt trägt die Tinte der Fläche. Im Dunkeln zeigt das Bild
  jetzt `pix/logo-dark.png` (heller Punkt, Orange unverändert), per
  `content: url()` in `styles.css`; gemessen 17,8:1, hell unverändert 21:1.
- Getroffen wird nur das mitgelieferte Zeichen (Adresse über
  `theme/image.php`, endet auf `logo`). Eigene Logos und Avatare der Betreiber
  (pluginfile.php) bleiben unangetastet. Wo die Fläche im Dunkeln hell bleibt,
  bleibt der schwarze Punkt: Tutor mit eingestellten Farben (ohne
  `.elediaai-tutor-follow`) im Fenster und im Pill-Knopf, und der gefüllte
  Knopf („solid“, Akzentfläche mit dunkler Schrift). Die Scheiben von
  „fab“, „fablabel“ und „compact“ stehen auf `--eai-surface` und sind im
  Dunkeln immer dunkel.
- Die Zeile des Kerns übernimmt das Zeichen aus `data-tutor-logo` und folgt
  derselben Regel, ohne dass der Kern etwas ändern muss.

### Tests

- PHPUnit `mark_test`: die dunkle Fassung ist pixelgleich bis auf den Punkt.

## [1.1.2] – 2026-11-29

### Geändert

- Hilfetext und Beschreibung der Einstellung „Während Tests sperren“
  (`reg_quizlock_help`, `reg_quizlock_desc`, de und en) nennen jetzt die Regel
  aus 1.0.32 (`local\exam_guard`): Auf den Seiten eines laufenden Versuchs
  erscheint der Tutor nur bei ausdrücklichem „Nicht sperren“, im gesicherten
  Fenster und in Safe Exam Browser nie. Der Product Owner hat die Regel am
  29.11.2026 bestätigt; bisher stand sie nur in der Nutzerdokumentation und
  den Release Notes, nicht dort, wo die Einstellung getroffen wird. Kein Code
  geändert.

## [1.1.1] – 2026-11-29

### Geändert

- Abschalter der Suite vollständig wirksam: Ist der Tutor in
  `local_elediaai_core` abgeschaltet, ist er auf der ganzen Website weg, nicht
  nur Block und Kachel. Alle Abfragen laufen über den neuen Helfer
  `classes/local/suite_switch.php`; die vier bisherigen Stellen (Block,
  Placement, Fortsetzen, `view.php`) sind darauf umgestellt.
  Neu gesperrt:
  - der schwebende Tutor (`hook_callbacks::inject_sitewide_tutor()`) und damit
    die Übergabe aus der Palette, das Hinzufügen neuer Blöcke
    (`user_can_addto()`);
  - die App-Ansichten (`output\mobile`) zeigen einen Hinweis statt des Chats;
  - `report.php` und die Dienste `generate_copilot_analysis`, `set_ltm`,
    `get_memory`, `give_consent` werfen `feature_disabled`;
  - die Aufgabe `recluster_questions` kehrt still zurück, ohne KI-Aufruf.
  Es bleiben: `delete_my_data`, die Datenschutz-Hooks und -Observer, die
  Konfigurationsseiten und alle gespeicherten Gespräche und Einstellungen.
- Der Kursmenü-Eintrag „Kurs-Einblicke“ (`lib.php`) erscheint nur, solange
  die Funktion `audit` des Kerns eingeschaltet ist; er führt auf deren Seite.
- Ist die Funktion `sources` abgeschaltet, gilt kein Kurs mehr als indexiert
  (`chat_mode::ingestion_available()`): der Tutor antwortet dann nicht aus dem
  Kurs-Index, sondern wie in einem nicht indexierten Kurs.

## [1.1.0] – 2026-11-28

Entscheidung des Product Owners vom 28.11.2026 (ai_suite#305): Die
Tutor-Startseite „AI-Home“ entfällt. Sie sah unter dem Suite-Theme falsch
aus, besonders dunkel, und „Heute“ im Theme erfüllt denselben Zweck.

### Entfernt

- `home.php` und die Shortcut-Leiste `classes/local/home_shortcuts.php`.
  Wer die Seite noch aufruft, bekommt die 404 des Servers; es bleibt bewusst
  keine Weiterleitungsdatei.
- Die Auswahl unter „Startseite für Nutzer“:
  `hook_callbacks::add_tutor_home_option()` und der Eintrag
  `extend_default_homepage` in `db/hooks.php`.
- Die Einstellungsüberschrift `headerhome` mit dem Verweis auf die Seite.
- Die Strings `home_title`, `home_shortcuts_intro|open|title|toggle`,
  `landingpage_tutorhome` und `setting_header_home(_desc)`, de und en.
- Die Stile nur dieser Seite (`.elediaai-chat-home…`,
  `.elediaai-chat-homebody…`, `.elediaai-chat-featuredock…`). Vorher je
  Selektor geprüft, dass ihn nur `home.php` oder `home_shortcuts.php`
  setzten.
- Tests dazu: zwei Tests in `hook_callbacks_test.php` und das Behat-Szenario
  „The AI home initialises tutor interactions“.

### Upgrade

- Schritt 2026112805 (`classes/local/homepage_cleanup.php`):
  - Steht `defaulthomepage` der Website auf `/blocks/elediaai_tutor/home.php`
    (auch mit Abfrage), wird sie auf das Dashboard (`HOMEPAGE_MY`) gesetzt.
  - Nutzereinstellungen `user_home_page_preference` mit dieser URL werden
    gelöscht; für diese Nutzer gilt wieder die Vorgabe der Website.
  - Was woanders hinzeigt, bleibt unverändert.
  - Geprüft in `tests/homepage_cleanup_test.php`.

### Bleibt

- Die Hero-Variante des Widgets (`widget::render(..., ['dashboard' => true])`)
  für den Dashboard-Block auf `/my/` und für „Heute“.
- `view.php` als eigene Seite.

## [1.0.35] – 2026-11-28

### Behoben

- Zielgrößen auf Touch (ai_suite#305): Ein Block `@media (pointer: coarse)`
  am Ende von `styles.css` hebt die Bedienelemente, die der Tutor selbst
  zeichnet, auf mindestens 44 px, wie es die Chat-Engine seit 1.6.7 für ihre
  eigenen tut. Gemessen bei 360 px mit Touch-Emulation (Playwright):
  - Antwortstil-Chips: 31 → 44 px hoch.
  - Starter: 34,2 → 44 px.
  - Benannter Datenschutz-Link auf dem Dashboard: 24 → 44 px.
  - Datenschutz und Löschen am Fuß des Dashboards: 28 × 28 → 44 × 44.
  - Zustimmung: Die Zeile mit der Beschriftung ist das Ziel (42 → 44 px),
    das Häkchen 14 → 20 px.

  Verlaufseinträge (53 px) und die Knöpfe im Kopf (Verlauf, Neu,
  Datenschutz, Schließen, 44 × 44 über Engine und Theme) waren schon groß
  genug. Die Verlaufseinträge sichert der Block zusätzlich ab.

  Bilanz: Schwebend, Schublade, Seite, Zustimmung, Dashboard und die drei
  übrigen Startknopf-Stile, je hell und dunkel, 638 Messungen. Vorher lagen
  188 unter 44 px, nachher 0.

  Am Desktop (1440 px, Maus) sind alle Maße und alle 16 Fensteraufnahmen
  vorher und nachher pixelgleich.

## [1.0.34] – 2026-11-28

### Behoben

- Startknopf als Pille (`.elediaai-chat-root .elediaai-chat-launch`): die
  Beschriftung nimmt `--eac-accent-strong` (unter den Suite-Token
  `--eai-accent-text`) statt der Füllfarbe, auch beim Überfahren und Drücken
  (hell 2,58:1 → 5,42:1, dunkel 8,30 → 9,51:1); Zeilenhöhe 1.3 statt 1, ebenso
  `.elediaai-chat-launch-text` am beschrifteten schwebenden Knopf (Unterlängen
  waren abgeschnitten). Refs #270.
- Aktiver Reiter der Abschnittsnavigation (`.lh-plugin-section-nav__item[aria-current=page]`):
  nur noch auf den Seiten des Tutors (`.path-blocks-elediaai_tutor`,
  `.path-block-elediaai_tutor`) und im Textton des Akzents. Die Regel galt über
  `.lh-plugin-shell` auf den Seiten aller Plugins; dort gilt jetzt die Regel des Kerns.

## [1.0.33] – 2026-11-28

### Geändert

- Anzeigename in der Website-Administration nach dem Suite-Schema `eLeDia.ai | <Kachelname>`: „eLeDia.ai | KI-Tutor“ statt „eLeDia.ai | Tutor“. Gilt für alle Strings mit dem Namen (Capabilities, `landingpage_tutorhome`, `launch`, `nav_label`, `notenabledincourse`, `setting_header_home_desc`) und die Behat-Erwartungen. Nur Sprachstrings und Doku; technische Namen (Komponente, Setting-Keys, Seitennamen) unverändert.
- Admin-Unterseiten in `settings.php` nach demselben Schema: Der Link auf die Systemstatus-Seite heißt „eLeDia.ai | KI-Tutor: Systemstatus“ statt „Dashboard“ (String `configuration`, nur dort verwendet); die Tutorenverwaltung heißt im Admin-Baum „eLeDia.ai | KI-Tutor: Tutoren verwalten“ (neuer String `managetutors_admin`). `managetutors` bleibt Seitentitel von manage_tutors.php, `nav_configuration` bleibt unverändert.

## [1.0.32] – 2026-11-28

Fehlerbehebung ai_suite#304 (lernen 18, 25, Starter-Kacheln) und die Tutor-Befunde
aus ai_suite#305 (lehren 16, 19, 29). Abhängigkeiten unverändert.

### Behoben

- **Kein Tutor im gesicherten Test** (`classes/local/exam_guard.php`, neu):
  `blocks_page()` sperrt das Layout `secure` und Safe Exam Browser (Kopfzeilen
  `X-SafeExamBrowser-*`, User-Agent wie `quizaccess_seb`) immer, die Seiten
  `mod-quiz-attempt` und `mod-quiz-summary` nur dann nicht, wenn `quizlock`
  ausdrücklich `off` ist (Block oder Website-Wert des Tutors). Aufgerufen in
  `hook_callbacks::inject_sitewide_tutor()` und `block_elediaai_tutor::get_content()`
  vor jeder Ausgabe.
- **Starter-Kacheln in schmalen Spalten** (`styles.css`): Container
  `eai-tutor-hero` auf `.elediaai-chat-hero-footer`; unter 44rem zwei Spalten,
  unter 26rem eine. Die Viewport-Abfragen sahen die Blockschublade nicht;
  Namen standen buchstabenweise untereinander. Umbruch an Wortgrenzen
  (`overflow-wrap: break-word`, `hyphens: auto`) statt `anywhere`.
- **Platzhalter einzeilig** (`styles.css`): `::placeholder` mit `nowrap` und
  Auslassung.
- **Persona im falschen Kontext** (`chatengine/placement::persona()`): die
  Kurs-ID wurde als Block-ID gelesen (`context_block::instance($instanceid)`);
  jetzt die bewiesene Oberfläche, sonst Kurs bzw. System.
- **Doppelt maskierter Kursname** in der Instanzliste von `manage_tutors.php`
  (`s()` auf `get_context_name()`).
- **Reiter „Einstellungen“ mit Debug** (`operator_settings.php`): die
  Konfiguration der Hülle geht per `js_amd_inline()` statt `js_call_amd()`
  (über 1024 Zeichen).
- **Akzent als Schrift** (`styles.css`): Titel der Hülle, aktive Reiter,
  Zähler, Geisterknöpfe und Abzeichen „Vorlage“ nehmen `--eai-accent-text`
  statt der Füllfarbe; der Name in der Begrüßung des Dashboard-Tutors
  (`.elediaai-chat-hero-name`) nimmt `--eac-accent-strong` (unter den
  Suite-Token `--eai-accent-text`). Außerdem in CSS ungültige `//`-Kommentare in
  `.elediaai-chat-panel--hero` ersetzt; sie schluckten die Zeilenhöhe.

## [1.0.31] – 2026-11-28

Fehlerbehebung ai_suite#297: „Gespräch fortsetzen“ auf dem Dashboard „Heute“
des Themes führte in die Tutor-Vorschau der Verwaltung.

### Neu

- `local\resume::target($thread, $userid)`: wo ein gespeichertes Gespräch
  weitergeht – die Kursseite, wenn dort ein Tutor-Block des Kurses steht,
  sonst `view.php?resume=1` (mit `courseid` bei Kursgesprächen); `null`, wenn
  die Person dort nicht chatten kann. Das Ziel trägt die Sprungmarke
  `#elediaai-tutor-<bereich>-<gespräch>`.
- Browser-Schnittstelle „öffnen ohne Frage“: Ereignis
  `block_elediaai_tutor:open` auf `document` (`detail: {scope, threadid}`,
  abbrechbar), Exporte `open({scope, threadid})` und `OPEN_EVENT`;
  `isAvailable(scope)` nimmt jetzt einen Bereich. Gestartete Tutoren tragen
  zusätzlich `data-tutor-scope`. Der Tutor lädt das genannte Gespräch,
  öffnet sich (Overlay-Fenster oder, eingebettet, die Blockschublade) und
  setzt den Fokus ins Eingabefeld (fehlt die Datenschutzbestätigung, auf sie).
- Die Sprungmarke wird beim Start und bei `hashchange` ausgewertet und danach
  aus der Adresse genommen.
- Behat-Schritte `"…" has a tutor conversation "…" without a course` und
  `"…" has started an empty tutor conversation in course "…"`.

### Geändert

- `view.php?resume=1` zeigt den Chat ohne Verwaltungshülle, auch mit
  `moodle/site:config`. Ohne den Parameter bleibt die Vorschau der Verwaltung
  (Reiter „Vorschau“, Kachel) unverändert.

### Befund (Antwort auf die Frage im Ticket)

- Gespräche hängen am Bereich, nicht an der Blockinstanz: `instanceid` ist die
  Kurs-ID (0 kurslos, die Startseite als ihr Kurs), `contextid` der Kurs- oder
  Systemkontext – bei einem Block wie bei `view.php`. Jeder Tutor desselben
  Bereichs zeigt dieselben Gespräche im Verlauf und macht nach dem Öffnen im
  zuletzt benutzten weiter (Zeiger im sessionStorage, sonst das jüngste). Das
  kann ein anderes sein als das gemeinte; die Sprungmarke behebt das.

## [1.0.30] – 2026-11-27

Paket E des Vorhabens „Punkt für Punkt“ (ai_suite #270/#275).

### Neu

- Browser-Schnittstelle „öffnen und diese Frage stellen“ (feat09): Ereignis
  `block_elediaai_tutor:ask` auf `document` (`detail.question`, abbrechbar;
  `preventDefault()` heißt „angenommen“) und die Exporte `ask(question)`,
  `isAvailable()` und `ASK_EVENT` von `block_elediaai_tutor/chat`. Die Frage
  geht über Eingabefeld und `send()`, also über Bestätigung, Testsperre und
  Limits wie eine getippte. Gestartete Tutoren tragen `data-tutor-ready`,
  dazu `data-tutor-name`, `data-tutor-logo`, `data-tutor-grounded`.
- Hell und dunkel ohne eingestellte Farben (feat10, OPEN-T1):
  `branding::follows_suite()` und `branding::colour_token_names()`. Hat
  niemand eine Farbe gesetzt (Website, Instanz, Chat-Design), tragen Wurzel,
  Auslöser, Fenster und Dialoge `.elediaai-tutor-follow`, und unter einem
  Theme mit `data-bs-theme` folgt der Tutor den `--eai-*`-Token.
- Tests: `tests/colour_mode_test.php`, Behat
  `tests/behat/palette_handoff.feature`.

## [1.0.29] – 2026-11-27

### Geändert

- Suite-Kachel in der Gruppe „Lernende begleiten“ (`purpose` statt `audience`, local_elediaai_core 1.6.0).

## [1.0.28] – 2026-11-27

### Entfernt

- Admin-Launcher in der Navbar, der Roboter gehört jetzt dem Suite-Launcher.
  `hook_callbacks::inject_admin_launcher()` und seine Registrierung in
  `db/hooks.php`, das AMD-Modul `admin_launcher` samt Build, die Strings
  `navbar_dashboard_label` (de/en) und die `.eat-admin-launcher-host`-Regeln in
  `styles.css`. Der Roboter des Kerns (`local_elediaai_core` 1.5.0) führt aufs
  Suite-Dashboard; der Zustandsbericht (`health.php`) bleibt über den Reiter
  „Zustand“ der Suite-Leiste und das Zahnrad der Tutor-Kachel erreichbar.

## [1.0.27] – 2026-11-27

### Geändert

- Schreibweise der Namen vereinheitlicht: „KI-“ mit Bindestrich (z. B. „KI-Quellen“ statt „KI Quellen“), wie bei den übrigen Plugins der Suite. Nur die deutschen Sprachstrings; technische Namen unverändert.

## [1.0.26] – 2026-11-26

### Behoben

- **Websiteweite Startschaltfläche oben links** (ai_suite#260). Auf Seiten
  ohne Tutor-Block (Administration, Profil, Aktivitäten) stand die
  Startschaltfläche im Stil Pille, Gefüllt oder Kompakt in der linken oberen
  Ecke, halb unter der Navigationsleiste. Diese Stile sind Inline-Schaltflächen,
  die der Blockbereich platziert; der websiteweite Tutor wird ohne
  Blockbereich am Anfang des Body ausgegeben, und nur die schwebenden Stile
  haben eine feste Position. `inject_sitewide_tutor()` setzt jetzt
  `branding::OUTSIDE_BLOCK_REGION`; `branding::resolve()` macht daraus für die
  Inline-Stile die schwebende Schaltfläche mit Beschriftung. Im Block selbst
  bleibt der gewählte Stil.
- **Websiteweiter Tutor auf den eigenen Seiten des Blocks** (ai_suite#260).
  `sitewide_tutor_allowed_on_page()` verglich den URL-Pfad mit
  `/blocks/elediaai_tutor/`. Liegt Moodle in einem Unterverzeichnis, beginnt
  der Pfad mit diesem (`/test/blocks/...`), und der Tutor erschien z. B. auf
  „KI-Deutung der Fragen“ (`report.php`). Verglichen wird jetzt mit dem Pfad
  der Block-URL.

## [1.0.25] – 2026-11-26

### Hinzugefügt

- **Bildschirmfotos in der Hilfe.** Zwölf Aufnahmen unter
  `docs/screenshots/de/` (`shot01`–`shot12`), eingebunden in
  `docs/02-user-doc.de.md` und `docs/02-user-doc.md` (dort mit dem Hinweis,
  dass sie die deutsche Oberfläche zeigen); Inventar und Alt-Texte in
  `docs/screenshots.md`. Die Nutzerdoku nennt dazu Quellenangabe,
  KI-Kennzeichnung und den Aufbau der Einstellungsseite.
- `styles.css`: Bilder auf der Hilfeseite (`.eat-help-doc`) werden nie
  breiter als der Text und sind mit Rahmen abgesetzt.

### Geändert

- Abhängigkeit `local_elediaai_core` auf `2026112501` (1.4.3): Erst dieser
  Kern löst relative Bildpfade auf der Hilfeseite auf.

## [1.0.24] – 2026-11-26

### Behoben

- **Gelöschtes Gespräch blieb im Fenster stehen** (ai_suite#256). Der
  Papierkorb im Verlauf entfernte das Gespräch, in dem das Fenster gerade
  war, aus der Liste, ließ aber seine Nachrichten im Fenster stehen. Jetzt
  leert `deleteConversation()` in `amd/src/chat.js` das Fenster und zeigt die
  Einstiegsvorschläge, wie es der Papierkorb im Kopf schon tat.
- **Verlauf zeigte nach dem Neuladen „keine Gespräche“** (ai_suite#256,
  beim Behat-Test gefunden). `toggleHistory()` lud die Liste nur, solange
  `historyLoaded` falsch war; dieselbe Eigenschaft setzt die Engine, wenn sie
  beim Seitenaufruf das offene Gespräch wiederherstellt. Mit einem
  wiederhergestellten Gespräch wurde die Liste deshalb nie geholt. Jetzt lädt
  der Verlauf die Liste bei jedem Öffnen; der Tutor liest das Flag nicht mehr.
- Löschen aus dem Verlauf löscht das Gespräch jetzt wirklich, auch beim
  Agenten, und die Liste zeigt keine leeren Zeilen mehr. Das leistet die
  Chat-Engine 1.6.2; die Abhängigkeit steht auf `2026112600`.

### Tests

- Behat `chat_ui.feature`: „A conversation deleted from the history leaves no
  empty row behind“, mit dem Schritt `"<user>" has a tutor conversation
  "<frage>" in course "<kurs>"` in `tests/behat/behat_block_elediaai_tutor.php`.

## [1.0.23] – 2026-11-25

### Behoben

- **„Aufbewahrung der Fragen-Analyse (Tage)“ entfernt** (ai_suite#251). Die
  Einstellung `analyticsretentiondays` (Standard 180) las kein Code; ihr
  Hilfetext versprach eine tägliche Löschung, die nicht stattfand. Gelöscht
  wird nach `local_elediaai_core/turn_retentiondays` (Standard 90, Task
  `prune_turns`). Der Upgrade-Schritt 2026112500
  (`block_elediaai_tutor_retire_analytics_retention()` in `db/upgradelib.php`)
  übernimmt einen Tutor-Wert in den Kern, wenn er größer als 0, ungleich 180
  und kürzer als die aktuelle Frist des Kerns ist (fehlender Kern-Wert zählt
  als 90, Kern-Wert 0 als unbegrenzt). Eine längere Frist wird nie
  übernommen. Die Tutor-Einstellung wird in jedem Fall gelöscht. An
  ihrer Stelle steht ein Hinweis mit Link auf die Einstellung des Kerns
  (Seite `local_elediaai_core_audit`).
- **Leere Einstellungsüberschriften ersetzt** (ai_suite#251). „RAG-/Tutor-MCP-
  Server“ und „Moodle-MCP-Token“ standen ohne Einstellung darunter; die Werte
  liegen seit DEL-517 in der Chat-Engine. Ein Hinweis „Verbindung zum
  Agenten“ verlinkt jetzt deren Einstellungsseite
  (`local_elediaai_chatengine_settings`). Entfallen sind die Strings
  `setting_header_rag*`, `setting_header_token*`, `setting_analyticsretention*`
  und `setting_mcpserviceid_none`, die leeren Zeilen in `settings.php` und die
  dort noch berechnete, nirgends genutzte Liste der MCP-Dienste.

### Geändert

- Veraltete Verweise korrigiert: `classes/external/send_message.php` nennt den
  Vertrag jetzt unter `local/elediaai_chatengine/docs/contract.md` §6;
  `.ci.env` begründet die Zusatz-Mounts richtig und hängt Kern und MCP nicht
  mehr zusätzlich ein (beide sind harte Abhängigkeiten und kommen über
  `ci/generate.sh`), nur noch LiteRAG und KI-Quellen.
- Dokumentation auf DevFlow umgestellt: `CHANGELOG.md` heißt `CHANGES.md`,
  neu sind `docs/product.de.md`, `docs/product.en.md`, `docs/screenshots.md`,
  `docs/releasenotes.md`, `docs/devflow-version.md` und `docs/playbooks/`.
  Hilfe und README nennen die Einstellungen wieder dort, wo sie seit der
  Chat-Engine liegen, und beschreiben Testsperre (#237), Gedächtnisansicht
  (#238) und beschriftete Startschaltfläche (#234).

## [1.0.22] – 2026-11-24

### Neu

- „Waehrend Tests sperren“ je Blockinstanz (ai_suite#237): Website-Standard,
  „Wie in der Chat-Engine eingestellt“ (Standard), „Sperren“ oder „Nicht
  sperren“. Die Sperre selbst kommt aus `local_elediaai_chatengine` 1.6.0;
  der Block setzt dafuer `quiz_lock_policy` um. Der Website-Launcher folgt
  der freischaltenden Instanz. Setzt Chat-Engine 2026112403 voraus.

## [1.0.21] – 2026-11-24

### Behoben

- „Neues Gespraech“ (Plus) beginnt wirklich ein neues Gespraech
  (ai_suite#183). Bei ausgeschaltetem Verlauf zeigte das Fenster nach dem
  Neuladen nichts, das Gespraech lief auf dem Server aber weiter; das Plus
  kehrte bei leerem Fenster frueh zurueck und meldete den Wunsch nicht. Es
  tut das jetzt immer. Dass der Wunsch ein Neuladen und spaete Antworten
  ueberlebt, kommt aus `local_elediaai_chatengine` 1.5.9.

## [1.0.20] – 2026-11-24

### Neu

- Startschaltflaeche „Schwebende Schaltflaeche mit Beschriftung (untere
  Ecke)“ (ai_suite#234): dieselbe schwebende Schaltflaeche an derselben
  Stelle, aber als Pille mit Logo und Text. Waehlbar wie die uebrigen Stile
  auf der Website und je Blockinstanz. Der Text kommt aus „Beschriftung der
  Startschaltflaeche“ (mehrsprachig ueber den Filter); ist sie leer, steht
  der Name des Tutors darauf. Der Text ist echter Text im Button und damit
  sein zugaenglicher Name. Unter 768 Pixel Breite wird die Schaltflaeche
  wieder zum Kreis; der Text ist dann nur optisch ausgeblendet. Die Abstaende
  `tok_fabbottom`/`tok_fabright` gelten unveraendert. Der bisherige Behelf
  per „Eigenes CSS“ (`::after` an `.elediaai-chat-launch--fab`) ist damit
  entbehrlich.
- `branding::is_floating()` beantwortet an allen Stellen, ob ein Stil
  schwebt (Verschieben an `<body>`, leere Blockhuelle, Hinweis bei
  fehlendem Backend), statt dort mit `'fab'` zu vergleichen.
- Einsicht ins Langzeitgedaechtnis (ai_suite#238): Im Datenschutzfenster
  oeffnet „Ansehen, was der Tutor sich ueber mich gemerkt hat“ eine
  Uebersicht mit den Erinnerungen nach Kategorie und den Notizen zu den
  Gespraechen mit Kurs und Datum, sonst „Es ist nichts gespeichert.“ Die
  Daten kommen ueber `tutor_get_memory` vom Agenten (neue Webservice-Funktion
  `block_elediaai_tutor_get_memory`, nur die eigenen Daten, Faehigkeit
  `block/elediaai_tutor:use`, erst nach der Erstbestaetigung, falls die
  verlangt ist) und werden nicht in Moodle gespeichert. Variante A: alle
  Erinnerungen, von den Gespraechsnotizen zuerst die neuesten zehn, „Mehr
  anzeigen“ innerhalb der gelieferten. Die englischen Zeilenanfaenge der
  Notizen („Worked on:“, „Open:“, „Moodle:“) ersetzt der Block durch eigene
  Sprachstrings. Angeboten wird die Einsicht, solange die Chat-Engine
  Langzeitgedaechtnis anbietet (`enabletool_memoryoptin`).

### Geaendert

- Das Abschalten des Langzeitgedaechtnisses fragt jetzt nach (ai_suite#238):
  Der Agent loescht dabei alles Gemerkte sofort und endgueltig, und bisher
  genuegte ein versehentlicher Klick. Der Dialog bietet „Vorher ansehen“;
  Abbrechen oder Schliessen laesst das Gedaechtnis eingeschaltet.
- Abhaengigkeit `local_elediaai_chatengine` 2026112401 (Werkzeug `memory`).

## [1.0.19] – 2026-11-24

### Behoben

- Recluster: Abgelehnte Chat-Zuege mit leerem Prompt gehen nicht mehr an
  den Agenten (#206). Eine einzige solche Zeile liess bisher den ganzen
  Stapel eines Kurses scheitern („questions[N].text must be a non-empty
  string“). Der Kern liefert sie nicht mehr; leere Prompts werden hier
  zusaetzlich uebersprungen.

### Geaendert

- Recluster nachts nur fuer neue Fragen (ai_suite#210, Variante B): gesendet
  werden nur Fragen ohne Thema. Eine einmal eingeordnete Frage behaelt ihr
  Thema, die Zahlen in den Kurs-Einblicken springen nicht mehr von Nacht zu
  Nacht.
- Recluster-Aufruf im Format des Agenten seit 23.11.: `mode: classify`,
  `course {fullname, lang}` und `labels [{label, count, examples}]` statt
  `existing_labels`. Das Ergebnis `__none__` („passt zu keinem Thema“) wird
  gespeichert und vom Kern aus allen Auswertungen herausgehalten.

### Hinzugefuegt

- Einstellung „Alle 14 Tage alle Fragen neu einordnen“
  (`reclusterfullrun`, Variante C, Standard aus): ordnet alle 14 Tage alle
  Fragen der letzten 30 Tage neu ein und repariert so abgedriftete Themen.
  Die erste Nacht nach dem Einschalten ist sofort faellig. Der Zeitpunkt des
  letzten Volllaufs steht in `reclusterlastfullrun`.

### Hinweis zum Upgrade

- Benoetigt `local_elediaai_core` 1.4.0 (2026112401). Keine Datenmigration:
  vorhandene `__none__`-Zeilen behandelt der Kern beim Lesen richtig.

### Tests

- `recluster_service_test`: vorab protokollierte Ablehnung wird nicht
  gesendet; nachts nur Zuege ohne Thema im neuen Format; `__none__` wird
  gespeichert und steht in keiner Luecke; zweiter Stapel wird nicht
  uebersprungen; Volllauf folgt Einstellung und 14-Tage-Takt.

## [1.0.18] – 2026-11-20

### Behoben

- Fehlerfenster „sitepolicynotagreed“ vor der Datenschutzerklaerung: Der
  websiteweite Tutor wurde fuer angemeldete Personen auch dann eingebunden,
  wenn Moodle sie nach dem Login noch aufhaelt (Datenschutzerklaerung nicht
  bestaetigt, erzwungene Kennwortaenderung, unvollstaendiges Profil). Sein
  erster Webservice-Aufruf wurde abgewiesen und als Fehlerfenster angezeigt.
  Auf diesen Seiten erscheint er jetzt nicht mehr.

- Fehlerfenster „requireloginerror“ auf der Einschreibeseite: Die Seite
  gehoert zum Kurs, die Person ist aber noch nicht eingeschrieben. Der
  websiteweite Tutor erscheint in einem Kurs nur noch, wenn die Person
  Zugang zum Kurs hat.

- Nach Registrierung oder Login wurde das Tutor-Logo bzw. der Avatar als
  Download angeboten: Wurde ein solches Bild ohne gueltige Sitzung
  angefordert, merkte sich Moodle die Bildadresse als Ruecksprungziel. Die
  Bildauslieferung setzt kein Ruecksprungziel mehr; ein bereits gemerktes
  wird vor der naechsten Seite verworfen.

## [1.0.17] – 2026-11-12

### Behoben

- Startseite mit Tutor-Block zeigte zwei Launcher (ai_suite#207): den der
  Blockinstanz und zusaetzlich den websiteweiten mit den Website-Standards.
  Der websiteweite Tutor trat nur auf Kursseiten (`course-view-*`) zurueck,
  die Startseite hat den Seitentyp `site-index`. Er tritt jetzt auf jeder
  Seite zurueck, auf der ein Tutor-Block platziert ist; in Aktivitaeten
  eines Kurses mit Block erscheint er weiterhin, damit der Chat beim
  Navigieren nicht verloren geht.

- Der websiteweite Launcher ist auf Seiten ohne eigenen Block jetzt der
  Tutor der Blockinstanz, die den Kurs freischaltet: Name, Logo,
  Launcher-Stil und Einstellungen dieser Instanz statt der Website-Standards
  (#207). Er laeuft im Kontext dieses Blocks, wie auf der Seite, auf der der
  Block steht. Bei mehreren Instanzen gilt die auf der Kursseite, sonst die
  aelteste.

Wer bis dahin den doppelten Launcher per „Zusaetzliches HTML“ ausgeblendet
hat (`body#page-site-index #page-wrapper > .elediaai-chat-root`), kann den
Eintrag nach dem Update entfernen.

## [1.0.16] – 2026-11-12

### Behoben

- Start-Schaltflaeche, Persona (auch das, was ans Modell geht) und Fusszeile
  wurden im Systemkontext aufgeloest, Begruessung und Einstiegsfragen im
  Kontext der Seite (ai_suite#209). War der Filter „Mehrsprachiger Inhalt“
  nur fuer einen Kurs eingeschaltet, blieben diese drei dort roh.
  `branding::resolve()`, `persona()` und `footer_text()` nehmen jetzt den
  Kontext mit; der Chat-Turn liest die Persona im Kontext des Blocks.
- Auf dem Handy liegt das angedockte Fenster wieder als Leiste ueber die
  ganze Breite, wie es die Chat-Engine vorsieht. Die feste Breite des Blocks
  stand in der Kaskade spaeter und gewann: Das Fenster sass links buendig mit
  einer Luecke rechts, bei jeder Breitenstufe (gefunden beim Test von #208
  auf der Testinstanz).

## [1.0.15] – 2026-11-12

### Neu

- Die einstellbaren Texte sind mehrsprachig (ai_suite#209): Begruessung,
  Persona-Name und -Felder, Einstiegsfragen (Kurs und Dashboard),
  Dashboard-Begruessung, Briefing-Prompt, Start-Schaltflaeche und Fusszeile
  verstehen die Schreibweise des Filters „Mehrsprachiger Inhalt“
  (`<span lang="de" class="multilang">…</span>`) und von filter_multilang2
  (`{mlang de}…{mlang}`). Jede Person sieht den Text in ihrer Sprache.
- Bisher lief ueber die Begruessung gar kein Filter (`'filter' => false`),
  ueber die einzeiligen Texte nur mit „Alle Zeichenketten filtern“, ueber die
  Start-Schaltflaeche nie. Neu wendet `text::localise()` nur die Sprachfilter
  an, unabhaengig von „Alle Zeichenketten filtern“; Glossar- und
  Aktivitaetslinks bleiben aus den Tutor-Texten heraus.
- Was an das Modell geht (Persona-Felder, Briefing-Prompt, abgeschickte
  Einstiegsfrage), wird vorher ebenso aufgeloest, damit das Modell nicht
  beide Sprachen auf einmal bekommt.
- Hilfetexte: Jedes Textfeld in Instanz- und Profilformular hat eine Hilfe
  zur Schreibweise, die Website-Einstellungen zeigen sie unter der
  Beschreibung samt Hinweis, ob ein Sprachfilter eingeschaltet ist.

Ist kein Sprachfilter aktiv, bleiben die Texte unveraendert. Formulare und
Export lesen weiter den Rohwert, die anderen Sprachen gehen also nicht
verloren.

## [1.0.14] – 2026-11-12

### Neu

- Einstellung „Breite des Chatfensters“ (`windowwidth`, ai_suite#208) mit den
  Stufen Standard, Breit und Sehr breit. Sie gilt fuer das angedockte Fenster
  (380 / 480 / 600 px) und den Dialog (640 / 800 / 960 px). Bisher war die
  Breite fest, und 380 px sind knapp, sobald Antworten Tabellen oder Code
  enthalten. Eine Stufe statt zweier Pixelfelder, weil sie beide Fenster
  zusammen regelt und niemand wissen muss, wie 380 px aussehen; genaue Werte
  gehen weiter ueber das eigene CSS (`--eac-docked-width`, `--eac-modal-width`).
- Die Einstellung ist wie die anderen Darstellungswerte pro Instanz
  ueberschreibbar. Auf kleinen Bildschirmen bleibt das Fenster innerhalb des
  Bildschirms; Vollbild und Eingebettet bleiben unveraendert.

## [1.0.13] – 2026-11-12

### Geaendert

- Die Datenschutzhinweise werden standardmaessig nur noch bereitgestellt,
  nicht mehr bestaetigt (ai_suite#203). Der Absatz bei der ersten Nutzung mit
  Haekchen und Knopf entfaellt, der Tutor ist ab dem ersten Oeffnen nutzbar.
  Art. 13 DSGVO verlangt Information, keine Bestaetigung, und eine Zustimmung
  vor der Nutzung liest sich wie eine Einwilligung, auf der die Verarbeitung
  nicht beruht. Die Hinweise bleiben ueber das Schild in der Kopfzeile, unter
  der Begruessung des Dashboards und im Gespraechsfuss erreichbar.
- Wer eine dokumentierte Kenntnisnahme braucht, etwa von Nutzungsregeln oder
  Hinweisen zur KI-Transparenz, schaltet die neue Einstellung „Bestaetigung bei
  der ersten Nutzung verlangen“ (`requireacknowledgement`) ein. Dann gilt das
  bisherige Verhalten: Abfrage im Panel, serverseitiges Gate fuer Chat und
  Copilot, Speicherung mit Zeitstempel und Ereignis.
- Neue Texte der Abfrage: „Ich habe die Datenschutzhinweise gelesen.“ und
  „Bestaetigen und starten“ statt „Zustimmen und starten“.

Gespeicherte Bestaetigungen bleiben erhalten. Das Langzeitgedaechtnis bleibt
eine echte Einwilligung, freiwillig, standardmaessig aus und widerrufbar.

## [1.0.12] – 2026-11-05

### Geaendert

- Der Hilfetext von „Nur-LLM-Modus erlauben“ beschreibt jetzt das tatsaechliche
  Verhalten: Ist die Einstellung aus, laesst sich der Modus nicht waehlen, und
  ein Kurs ohne Wissensbasis zeigt „nicht verfuegbar“. Wo es eine Wissensbasis
  gibt, sucht der Tutor immer zuerst darin; findet er nichts, sagt er das und
  gibt allgemeine Hinweise, gekennzeichnet als „Allgemeine Antwort“. Bisher
  hiess es, der Tutor antworte dann „ausschliesslich“ aus Kursmaterial.

## [1.0.11] – 2026-10-26

### Zurueckgenommen

- Die Aenderung aus 1.0.10 ist wieder entfernt: Das Tagesbriefing ist ein
  vorformulierter Prompt wie die anderen Vorschlaege und laeuft im
  aktuellen Gespraech weiter. Wer neu anfangen will, nutzt den Loeschknopf.

## [1.0.10] – 2026-10-26

### Behoben

- Das Tagesbriefing im Dashboard begann nie ein neues Gespraech. Das
  Dashboard hat keinen Knopf „Neues Gespraech“, deshalb landeten alle
  Briefings in einem Gespraech, und dessen Verlauf wuchs ohne Grenze. Jeder
  Klick auf das Briefing oeffnet jetzt ein eigenes Gespraech; fruehere
  Briefings bleiben gespeichert, nur das Panel beginnt leer.

## [1.0.9] – 2026-10-22

### Behoben

- „Allgemeinwissen-Modus“ trotz indexierter Wissensbasis (#171): Der Banner im
  Tutor-Kopf und der Hinweis „Antwortquelle“ in beiden Instanzformularen fragten
  nur, ob der eigene Kurs indexiert ist. Die Wissensbasis der Instanz pruefte
  nur der Chat-Zug selbst, deshalb antwortete der Tutor aus dem Handbuch und
  meldete gleichzeitig „nicht auf Ihren Kursmaterialien“. Banner, Hinweis und
  Zug fragen jetzt dasselbe: eigener Kurs **oder** ein Kurs der Wissensbasis
  indexiert.
- Dashboard-Startkacheln je Zielgruppe (#172): Auf dem Dashboard gilt die
  allgemeine Liste „Vorgeschlagene Fragen“ nicht mehr. Bisher bekamen
  Lernende diese Liste. Auf der Testinstanz stand dort eine Admin-Liste, und
  Studierende sahen „Kurs anlegen“, „Nutzer finden“, „Plattform-Report“.
  Neu ist das Feld „Vorschlagsfragen (Lernende)“. Lernende lesen diese Liste,
  Trainer/innen ihre eigene, Manager/innen ihre und dann die der
  Trainer/innen. Ist eine Liste leer, gelten die eingebauten Pills der
  Zielgruppe. Die allgemeine Liste bleibt fuer den Tutor im Kurs.
  **Achtung beim Update:** Wer Lernenden auf dem Dashboard bisher ueber die
  allgemeine Liste eigene Kacheln gezeigt hat, traegt sie jetzt unter
  „Vorschlagsfragen (Lernende)“ ein.

## [1.0.8] – 2026-10-20

### Behoben

- Setzt die LernHive-Token (`--lh-*`) nicht mehr auf `.lh-plugin-shell` (#132). Sie kamen auf jeder LernHive-Seite an und verdraengten dort LernHives eigene Farben. Die Rueckfallwerte liegen jetzt zentral in `local_elediaai_core`.

## [1.0.7] – 2026-10-14

### Geändert

- Der Tutor reicht die Wahl „KI-Hinweis einmal je Gespräch“ an sein Panel
  weiter (#42).

## [1.0.6] – 2026-10-14

### Geändert

- Antworten tragen die maschinenlesbare KI-Kennzeichnung der Chat-Engine 1.5.0
  (#52): `send_message` liefert `aigenerated`, der wiederhergestellte Verlauf
  reicht es an die Sprechblase weiter.

## [1.0.5] – 2026-10-14

### Geändert

- **Eine abgewiesene Oberfläche hinterlässt eine Spur** (#37). Prüft der Tutor
  den Kontext, aus dem eine Nachricht kommt, und lehnt ab („Ungültiger
  Kontext"), steht das jetzt mit Code, Ort und Zeit im Turn-Protokoll der Suite
  – bisher war der Screenshot der Kundin der einzige Beleg. Protokolliert wird
  am gepufferten Endpunkt; ein so abgelehnter Stream fällt auf ihn zurück und
  wird damit nicht doppelt gezählt.
- „Erneut versuchen" erscheint bei dieser Ablehnung nicht mehr (Chat-Engine
  1.3.0): Sie lässt sich durch Wiederholen nicht beheben.

## [1.0.4] – 2026-10-05

### Geändert

- **Die Nachricht gilt als Anfrage der Person.** Der Tutor nutzt den neuen
  Anfrage-Rahmen der Chat-Engine (`user_request_framing`) und führt damit
  Bitten wie „Lege eine Aufgabe an" wieder aus – im Rahmen der Moodle-Rechte
  der Person. Setzt local_elediaai_chatengine 1.1.2 (2026100500) voraus.

## [1.0.2] – 2026-09-28

### Behoben

- **Der Block lässt sich wieder deinstallieren.** `db/uninstall.php` lud
  `classes/local/service_user.php`, das seit DEL-517 als
  `local_elediaai_chatengine\local\service_user` in der Chat-Engine liegt.
  Die Deinstallation brach mit einem Fatal Error ab, und weil elediamcp,
  Chat-Engine und Kern vom Tutor abhängen, ließen auch sie sich nicht mehr
  entfernen. Neuer Test `uninstall_test` ruft die Uninstall-Funktion direkt auf.
- **Tutor-Turns nur noch über den eigenen Block.** Der geteilte Endpunkt der
  Chat-Engine nahm Tutor-Turns ohne Block an und umging damit dessen
  Einstellungen (H-04).
- **Abschalten wirkt.** Ist der Tutor im Kern abgeschaltet, verschwinden
  Block, Startseite und Einzelseite; der Kern ist deshalb jetzt Pflicht-
  abhängigkeit (K2, N-02).
- **Ohne Backend erklärt sich der Tutor**, statt kommentarlos zu verschwinden:
  der Hinweis steht an der Stelle des schwebenden Startknopfs (M-22).
- **Datenschutzhinweis sagt, was gespeichert wird** – Gespräche im Volltext,
  die Kopie bei LiteRAG, pseudonymisierte Fragen, der Nachweis je KI-Antwort –
  und nennt das Langzeitgedächtnis nicht mehr „demnächst" (H-05).
- **„Alle meine Tutor-Daten löschen"** widerruft auch den Zugangsschlüssel und
  sagt, was als Aufzeichnung der Website bleibt (M-09).
- **Dashboard-Starter** bieten im freien Paket nur an, was die freien
  Werkzeuge können (M-24).
- **Begrüßungstext und andere Textfelder** entfernen Skript- und Stilblöcke
  samt Inhalt; aus `<script>alert(1)</script>` wurde vorher „alert(1)" (G-01).
- **Die Hilfe ist für Lehrkräfte im Kurs lesbar** (`help.php?id=<Kurs>`,
  Recht `block/elediaai_tutor:manage`) und von der Einrichtungsseite verlinkt
  (G-05).
- **Barrierefreiheit:** Das Overlay-Panel ist ein modaler Dialog, im
  Block-Drawer per Tastatur erreichbar; Kontrast des aktiven Stil-Chips
  5,6:1; ein wiederhergestellter Verlauf wird nicht mehr vorgelesen (H-13).
- **Datenschutz:** Provider aufgeräumt, Löschung räumt die Zähler mit ab.
- **Paket:** Lucide-Icons in `thirdpartylibs.xml` deklariert, LICENSE und
  README auf den freien Stand gebracht.

## [0.29.8] – 2026-09-20

### Geändert

- **Die Startseite der Website ist ein Kurs und wird wie einer behandelt.**
  Sie war an fünf Stellen ausgenommen und verhielt sich dadurch wie das
  Dashboard — eine Sonderbehandlung, die in der Oberfläche nirgends sichtbar
  war. Betroffen ist je ein Block pro Instanz. Achtung: der Website-Kurs wird
  nie indexiert, ein Tutor dort braucht also eine Wissensbasis, um überhaupt
  aus Material zu antworten.
- **Die Wissensbasis gilt jetzt auch ohne Kurskontext.** Wer in den
  Instanzeinstellungen *Kurskontext übergeben* abschaltet und eine
  Wissensbasis wählt, bekommt genau diese Kurse — das ist der gerade Weg zu
  einem kursübergreifenden Tutor. Vorher wurde die Auswahl dort ignoriert,
  die Einstellung war also wirkungslos, wo man sie am ehesten brauchte.
- Ist dabei die fragende Person in keinem der gewählten Kurse eingeschrieben,
  antwortet der Tutor **ohne** Kursmaterial statt auf ihre eigenen Kurse
  zurückzufallen. Letzteres wäre das Gegenteil dessen, was die Auswahl
  bezweckt, und das Protokoll kann „keine Kurse" nicht ausdrücken.
- **Eigene Karte „Wissensbasis"** in den Instanzeinstellungen, neben Design,
  Gespräch & Anzeige und Technischen Einstellungen. Darauf liegen die drei
  Einstellungen, die zusammen bestimmen, woraus der Tutor antwortet:
  *Kurskontext übergeben*, *Antwortquelle* und die Wissensbasis selbst.
- Hilfetext und Feldbeschreibung sagen beides ausdrücklich: dass die
  Startseite keine Ausnahme ist, und was ohne Kurskontext gilt.

## [0.29.7] – 2026-09-20

### Geändert

- **Die Wissensbasis liegt jetzt ausdrücklich auf der Karte „Technische
  Einstellungen"**, neben „Kurskontext übergeben" und „Antwortquelle" — die
  drei zusammen sagen, woraus dieser Tutor schöpfen darf. Vorher stand die
  Gruppe in keiner der beiden Zuordnungslisten und landete über den Fallback
  des Hubs auf der letzten Karte: dasselbe Ergebnis, aber aus Versehen. Die
  Kartenbeschreibung nennt die Wissensbasis jetzt.

## [0.29.6] – 2026-09-20

### Entfernt

- **Die Einstellung „Feste Kurs-ID (optional)".** Sie nannte einen Kurs
  **ohne jede Einschreibungsprüfung** — genau die Regel, für die die
  Wissensbasis gebaut wurde. Zwei Einstellungen, die gleich aussehen und sich
  darüber uneinig sind, wer was sehen darf, sind eine Falle. Auf beiden
  Sandbox-Instanzen war sie in keinem einzigen von 70 Tutor-Blöcken gesetzt,
  die Entfernung ändert also für niemanden etwas. Wer einen Tutor auf fremdes
  Kursmaterial richten will, wählt es in der Wissensbasis — dort entscheidet
  weiterhin die Einschreibung.

## [0.29.5] – 2026-09-20

### Behoben

- **Die Wissensbasis war im Formular, das man wirklich benutzt, wirkungslos.**
  Die Block-Konfiguration leitet auf `edit_instance.php` um; dort kannte der
  Schalter den neuen Feldtyp nicht und rendete ein einfaches Textfeld, und
  `registry::sanitise()` gab für den unbekannten Typ `null` zurück — der Wert
  wäre also nicht einmal gespeichert worden. Jetzt steht dort dasselbe
  Auswahlfeld mit Bilanzzeile, Hilfetext und der Prüfung, dass eine Lehrkraft
  nur eigene Kurse wählt.

## [0.29.4] – 2026-09-20

### Geändert

- **Ausführlicher Hilfetext am Feld** (Fragezeichen): was durchsucht wird, warum die Auswahl einschränkt statt zu erweitern, wie Kursbereiche sich auflösen, was „nicht indexiert" bedeutet, warum die Startseite ausgenommen ist, was eine Lehrkraft wählen darf und was leer lassen heißt.

- **Die Wissensbasis steht jetzt vorn und aufgeklappt.** Sie lag als neunter
  von vierzehn zugeklappten Abschnitten zwischen den Design-Token und wurde
  prompt als fehlend gemeldet. Was ein Tutor weiß, ist eine andere Art von
  Frage als wie er aussieht: der Abschnitt ist die erste Gruppe, im
  Instanzformular direkt unter den Feldern zum Kurskontext und offen, im
  Profileditor ebenfalls offen.

## [0.29.3] – 2026-09-20

### Hinzugefügt

- **Die Wissensbasis ist wählbar.** Unter „Wissensbasis" lassen sich
  Kursbereiche und einzelne Kurse auswählen, aus denen dieser Tutor antworten
  darf — site-weit, je Block und je Tutor-Profil. Die Auswahl schränkt ein und
  erweitert nie: geantwortet wird nur aus Kursen, in denen die fragende Person
  eingeschrieben ist und die indexiert sind. Auf der Tutor-Startseite wirkt sie
  nicht; dort gelten immer alle Kurse der Person.
- Unter dem Feld steht, wie viele der gewählten Kurse tatsächlich indexiert
  sind — die Frage, die sonst erst mitten im Gespräch auffällt.
- Eine Lehrkraft kann am Block nur Kurse wählen, in denen sie selbst
  unterrichtet; geprüft wird beim Speichern, nicht nur in der Auswahlliste.
- Ein Kurs ohne eigenen Index zählt jetzt als „hat Material", wenn seine
  Wissensbasis welches hat. Vorher antwortete der Tutor dort modellbasiert,
  obwohl ihm Material ausdrücklich zugewiesen war.

## [0.29.2] – 2026-09-20

### Geändert

- **Das Datenschutz-Schild wandert im Gespräch mit in die Fußzeile.** Es stand
  bisher nur unter der Begrüßung — und die wird mit der ersten Nachricht
  ausgeblendet. Damit waren die Hinweise mitten im Gespräch gar nicht mehr
  erreichbar: der Einwilligungshinweis blendet sich nach der Zustimmung aus,
  und die Kopfzeile führt auf dieser Fläche keinen.
- Beide Schilde sind nie gleichzeitig zu sehen. Die stille Ecke unten rechts
  erscheint genau dann, wenn der Hero verschwindet, und trägt dann Schild und
  Mülleimer nebeneinander.

## [0.29.1] – 2026-09-20

### Geändert

- **Die Tutor-Startseite bekommt einen Mülleimer statt eines zweiten
  Gesprächs.** Gemeldet war, dass sich auf dem Dashboard kein neues Gespräch
  beginnen lässt (AI-76). Der erste Versuch war ein benannter Knopf „Neues
  Gespräch" in der Kopfzeile; der ist wieder weg. Auf dieser Seite gibt es ein
  Gespräch, und es ist die Seite — was fehlte, war der Weg, es zu beenden.
- Der Mülleimer steht in der klebenden Fußzeile, rechts unter den
  Schnellstart-Kacheln und auf der rechten Kante des Eingabefelds. Nicht neben
  dem Schild im Hero: der Hero wird mit der ersten Nachricht ausgeblendet, ein
  Knopf dort gäbe es also nur, solange es nichts zu löschen gibt. Nicht in der
  Kopfzeile: die ist auf dieser Fläche absichtlich leer, und ein einzelnes
  Zeichen in der Ecke einer breiten Karte liest sich als Zierde.
- Er erscheint mit dem Gespräch und geht mit ihm. Die Zeile behält ihre Höhe,
  solange er verborgen ist, damit das Eingabefeld beim Erscheinen nicht
  springt.
- Gelöscht wird nur das offene Gespräch, nach Rückfrage; die übrigen bleiben.
  Der Eintrag im Verlaufsbrowser verschwindet mit — dieselbe Buchführung, die
  der Verlauf für seinen eigenen Löschknopf nutzt, jetzt an einer Stelle.

## [0.29.0] – 2026-09-19

### Entfernt

- **Das Frage-Log (`qlog`) samt Opt-in-Schalter.** Es hielt Frage, Thema und
  Kurs — genau die Spalten, die `local_elediaai_core_turn` seit dem 19.09.2026
  führt, nur ohne Pseudonym und hinter einer Einstellung, die niemand fand.
  Weg sind: die Tabelle, die Aufräum-Aufgabe `prune_question_log`, die
  Einstellung `enableanalytics`, der zugehörige Privacy-Eintrag und die
  eigenen Tests. `recluster_service` liest jetzt `insights::*`.
- Der Schalter schaltete eine Auswertung ab, deren Daten ohnehin anfallen. An
  seine Stelle tritt beim Reclustern die Frage, ob überhaupt ein Backend
  eingerichtet ist — und die nur, wenn kein Adapter übergeben wurde. Sonst
  wäre es dieselbe Prüfung zweimal, und die zweite wiese einen eingereichten
  Adapter ab.

### Geändert

- Der Kursbericht des Blocks ist auf den Copiloten zusammengeschrumpft. Die
  Auswertung der Fragen steht in der Suite unter **Was die Lernenden gefragt
  haben** (`local_elediaai_core/course_insights.php`); der Menüpunkt im Kurs
  zeigt dorthin. Die Fläche des Blocks war ein zweiter Ort für dieselbe Frage.
- Der Copilot liest seine Lücken und Zitate aus Schicht B statt aus dem
  eigenen Log. Die Analyse hängt damit nicht mehr an einer Einstellung,
  sondern nur noch an der Berechtigung.

## [0.28.0] – 2026-09-06

### Hinzugefügt

- **RAG-Server-Spezifikation 0.28.0: das Chat-Argument `moodle_tools_enabled`.**
  Ein Verbot pro Zug, in Moodle zurueckzurufen — kein Hinweis, den ein Server
  abwaegen darf. Bisher konnte Moodle „diese Flaeche darf nicht handeln" nur
  sagen, indem es den undokumentierten `intent`-Hinweis auf `knowledge`
  herunterstufte; ein Server durfte den ignorieren, und nebenbei unterdrueckte
  das auch das Retrieval. Betroffen ist vor allem `mod_elli`, dessen Rollenspiel
  nie im Namen der lernenden Person handeln soll. Der alte `intent`-Weg wird
  eine Version lang weiter mitgeschickt, damit Server, die noch nicht
  nachgezogen haben, sich verhalten wie bisher. In diesem Plugin aendert sich
  nur die Dokumentation — gesendet wird das Argument von
  `local_elediaai_chatengine`.

## [0.25.1] – 2026-09-01

### Geändert

- **Das Abzeichen an belegten Antworten heisst nicht mehr „Kursbasiert",
  sondern „Quellenbasiert"** (englisch „Source based"). Der alte Text
  versprach mehr, als die Antwort haelt: laeuft der Chat websiteweit, geht gar
  keine `course_id` ans Backend, die Suche laeuft also ueber die ganze
  Wissensbasis des Mandanten und nicht ueber einen Kurs. Und eine Wissensbasis
  kann Inhalte enthalten, die nie aus einem Moodle-Kurs kamen. Die Kurzhinweise
  sprechen jetzt ebenfalls von der Wissensbasis. Die Zeichenketten liegen in
  der Chat-Engine; der Block haelt nur noch seine eigene Kopie fuer den Bericht.

## [0.25.0] – 2026-09-01

### Geändert

- **Der Tutor benennt jetzt die Grundanweisung, in der er beantwortet wird**
  (`system_prompt_id: tutor`). Fuer den Tutor aendert sich damit nichts — es ist
  genau der Wert, den ein Server annimmt, wenn das Argument fehlt. Der Vertrag
  in `docs/rag_server_spec.md` ist entsprechend erweitert (neues Argument,
  praezisierte `persona`-Zeile), weil ihn inzwischen drei Oberflaechen und zwei
  Backends teilen und bisher **jede** davon als Tutor beantwortet wurde.

## [0.24.1] – 2026-09-01

### Behoben

- **Das Plus im Chat-Kopf oeffnete keine neue Unterhaltung.** Der Knopf leerte
  nur das Protokoll und liess den Zeiger des Panels fallen — und ein Turn ohne
  Unterhaltungs-Id heisst fuer die Engine „mach dort weiter, wo ich aufgehoert
  habe". Die lernende Person sah einen leeren Verlauf, waehrend das Backend die
  komplette vorige Unterhaltung mitgeschickt bekam, und in der Gespraechsliste
  erschien nie ein zweiter Eintrag. Seit der Umstellung auf die Chat-Engine
  (DEL-517) so; vorher war die Unterhaltungs-Id eine Zeichenkette, die leer an
  den RAG-Server ging und dort einen frischen Faden begann.

  Der Wunsch wird jetzt ausgesprochen (`newthread`) und faehrt auf beiden
  Transportwegen mit. Er gilt bis eine Unterhaltung zurueckkommt, damit ein
  zweiter Anlauf desselben Turns — ein Wiederholen, oder der Ruecksprung vom
  Datenstrom auf den gepufferten Weg — nicht doch in der alten landet. Die
  vorige Unterhaltung bleibt erhalten; angelegt wird die neue erst vom Turn,
  ein Klick ohne Nachricht hinterlaesst also keinen leeren Faden.

- Dieselbe Luecke beim Loeschen: wer die gerade offene Unterhaltung aus der
  Liste entfernte, landete mit der naechsten Nachricht stillschweigend in der
  davor.

## [0.24.0] – 2026-08-31

### Behoben

- **Die Instanz-Einstellungen wirkten auf keinen einzigen Turn.** Persona,
  Antwortmodus, Tagesbudget und die Sperre der Stilwahl liegen an der
  Block-Instanz, `helper::block_config()` liefert aber nur fuer einen
  Block-Kontext etwas — und die Chat-Platzierung reichte ihr grundsaetzlich
  einen Kurs- oder Systemkontext, weil `instanceid` beim Tutor die Kurs-Id ist.
  Vier Aufrufstellen bekamen dadurch immer ein leeres Objekt; konfiguriert
  wurde, gewirkt hat nichts.

### Geändert

- Der Tutor sendet wieder ueber eigene Endpunkte
  (`block_elediaai_tutor_send_message` und `stream.php`), damit ein Turn die
  Flaeche benennen kann, von der er kommt. Der Faden bleibt am Kurs — die
  eigenstaendige Seite beantwortet ueber `view.php?courseid=` jeden Kurs, ohne
  dass es dafuer eine Block-Instanz gaebe —, die Konfiguration kommt jetzt von
  der Instanz, die die Person vor sich hat. Der benannte Kontext wird
  serverseitig gegen den Kurs geprueft, bevor er geglaubt wird.
- Verlauf, Gespraechsliste und Loeschen bleiben bei der Chat-Engine. Am Vertrag
  mit dem RAG-Backend aendert sich nichts: es werden dieselben Argumente
  gesendet, nur mit den Werten, die tatsaechlich eingestellt sind.

## [0.23.1] – 2026-08-31

### Behoben

- Die Chat-Platzierung rief `security::memory_optin_tool_name()` auf. Die
  Methode ist mit dem Werkzeugkatalog in die Chat-Engine gewandert und im Block
  entfallen; jeder Tutor-Turn brach dort ab, bevor er ein Backend erreichte.
  Gefragt wird jetzt `connection::tool_name('memoryoptin')`.
- Der Kurschat brach mit "Ungueltiger Parameterwert" ab: das Panel schickt seit
  dem Umbau auf die Chat-Engine `answerstyle` und `intent` mit jedem Turn, der
  gemeinsame Endpunkt kannte beide nicht und Moodle lehnt unbekannte Schluessel
  ab. Beide Einstiegspunkte der Engine nehmen sie jetzt als optionale Hinweise
  an. Der Antwortstil wird weiterhin serverseitig aufgeloest: gesperrt bleibt
  gesperrt, ein unbekannter Stil faellt auf die Instanzvorgabe zurueck.

## [0.20.2] – 2026-08-14

### Geändert

- Der optionale Core-Quota-Adapter reicht fenstergebundene Reservierungs-Handles
  durch `reserve()`, `commit()` und `release()`. Requests werden dadurch auch
  über Stunden-, Tages-, Monats- oder Rollenwechsel hinweg dem ursprünglichen
  Quota-Fenster zugeordnet (DEL-518).

## [0.20.1] – 2026-08-06

### Geändert

- Tutor-Shell nutzt den gestempelten `lh-core`-Block aus `design/lh-core.css`
  (Zone-A-Actionbar, 44px-Hit-Areas, sichtbare Fokus-Ringe, Full-Shell-Content-Breite);
  vendored `lh-*`-Regeln in `body:not(.theme-lernhive)`-Scope entfernt (task22, SUI-393)
- Site-weiter Shell-Token-Leak geschlossen: keine `body:not(.theme-lernhive)`-Deklarationen
  mehr in `styles.css`; Lint-Script `scripts/lint-vendored-shell.php` prüft
  repo-weit auf verbleibende `--lh-*`-Deklarationen in `body`/`:root`-Regeln (task23, SUI-381)
- Tutor-Shell-Seiten verwenden das `report`-Page-Layout und die Standard-72-rem-Breite;
  Help-Seiten bleiben auf Lesebreite (58 rem) begrenzt

## [0.20.0] – 2026-08-03
### Geändert
- Referenzen auf die umbenannten Suite-Komponenten nachgezogen (`local_lernhive_ai` → `local_elediaai_core` usw.); keine Verhaltensänderung (SUI-560)
### Behoben
- Kontrakt-Test der geteilten Token-Quota erwartete zwei Usage-Zeilen (Stunde, Tag), obwohl `quota_manager` seit dem Monatsfenster drei schreibt. Erwartung korrigiert und um eine Prüfung der Fensterarten ergänzt; der Test lief nur in der CI-Gruppe `tutor-with-quota` und dort zuletzt nicht mit (SUI-560)
### Entfernt
- Einmal-Migration vom früheren Komponentennamen `block_eledia_aitutor` (`classes/local/component_migration.php`, `db/install.php`, zugehoeriger Test). Die beiden Upgrade-Schritte bleiben als reine Versions-Gates stehen (SUI-560)

## [0.19.14] – 2026-08-02
### Geändert
- Chat-Turn reserviert die Token-Quota (Prompt-Schaetzung plus Completion-Puffer) atomar vor dem RAG-Call und gibt sie im Fehlerfall wieder frei; `token_quota`-Adapter stellt `reserve()`/`commit()`/`release()` bereit (SUI-517)

## [0.19.13] – 2026-08-01
### Sicherheit
- Das RAG-Authentifizierungstoken wird jetzt tatsächlich verschlüsselt at rest
  gespeichert (`admin_setting_encryptedpassword` statt `configpasswordunmask`)
  und nur serverseitig in `security::rag_auth_token()` entschlüsselt. Ein
  Upgradeschritt verschlüsselt vorhandene Klartexttokens genau einmal
  (idempotent, keine Doppelverschlüsselung); leere Werte und Tokenrotation
  funktionieren weiter. Sprachstrings und `docs/security.md` beschreiben den
  Schutz nun zutreffend (SUI-416, P2).

## [0.19.12] – 2026-08-01
### Behoben
- Die Komponenten-Umbenennung migriert Dateien jetzt mit korrekt neu
  berechnetem `pathnamehash`, sodass gespeicherte Logos und Avatare über
  `get_file()` und Pluginfile-URLs auffindbar bleiben statt 404 zu liefern.
  Kollisionen erhalten die kanonische Datei und legen Legacy-Inhalte
  deterministisch unter `legacy-<id>-…` ab; ein Reparatur-Upgradeschritt
  korrigiert bereits umgestellte Sites (SUI-382).

## [0.19.11] – 2026-08-01
### Behoben
- Fixkurs-Block-Capability-Bypass geschlossen (SUI-454, P1): Die kursbezogenen
  AJAX-Endpunkte (`send_message`, `get_conversations`, `get_history`,
  `clear_conversation`) prüfen die fachliche Capability nun zusätzlich im
  autoritativen Kurskontext. Ein Tutorblock mit `fixedcourseid` auf Kurs B — im
  Dashboard oder in Kurs A platziert — kann ein `CAP_PROHIBIT` in Kurs B für
  `use`, `viewhistory` oder `deleteownhistory` nicht mehr umgehen; die
  bestehende Block-Kontext-Prüfung bleibt für lokale Instanzverbote erhalten.

## [0.19.10] – 2026-07-31
### Behoben
- Die reguläre Moodle-Kontolöschung entfernt jetzt alle fünf nutzerbezogenen
  Tutor-Tabellen und die LTM-Präferenz über die zentrale Löschroutine
  (SUI-423, bug29).
- Externe Transkripte und Langzeitgedächtnis werden best effort angefordert,
  solange das Nutzerkonto und sein MCP-Token noch aktiv sind; der nachgelagerte
  `user_deleted`-Observer sichert die lokale Bereinigung als Fallback ab.

## [0.19.9] – 2026-07-31
### Behoben
- AJAX-Kontexte sind jetzt serverseitig an globalen Chat, den exakten Kurs
  oder eine konkrete Tutorblock-Instanz gebunden; fremde Blockkomponenten und
  abweichende System-/Kurskontexte werden abgelehnt (SUI-414, bug28).
- Gesprächsliste, Verlauf, Fortsetzung und Einzellöschung prüfen den aktuellen
  Kurszugriff und lokale Capability-Verbote erneut; globaler Verlauf enthält
  ausschließlich globale Gespräche (task19).

## [0.19.8] – 2026-07-31
### Behoben
- Selbstlöschung entfernt jetzt vollständig und nutzerbezogen Gespräche,
  Fragenprotokolle, Consent, Nutzung, Diagnostik und LTM-Präferenz; UI und
  Privacy API verwenden dieselbe zentrale Löschroutine (SUI-383, bug27).
- Lokale Gesamt-/Einzelzähler und externe Fehlschläge werden korrekt
  ausgewiesen; ein externer Fehler blockiert die lokale Löschung nicht und das
  First-Use-Consent-Gate wird anschließend erneut aktiviert (task18).

## [0.19.7] – 2026-07-31
### Neu
- Optionale `local_elediaai_core`-Token-Quota gekapselt: Tutor läuft ohne harte Abhängigkeit im LLM-only-Betrieb (lokaler Schätz-Fallback), nutzt bei installierter Suite aber die gemeinsame Quota (task16).
### Behoben
- Undeklarierte `local_elediaai_core`-Abhängigkeit im Chat behoben: Quota-Aufrufe laufen über `local/token_quota` und brechen ohne Companion-Plugin nicht mehr mit `Class not found` ab (bug25, S1).
- DDL-Kollision nach Komponenten-Rename behoben: kanonische Tabellennamen und idempotenter Install-/Upgrade-Migrator übernehmen den Altbestand verlustfrei, bevor Alt-Tabellen entfernt werden (bug26, S1; task17).
- Privacy-API-Löschung propagiert nun auch bei Einzel-, Batch- und Systemkontext-Löschung an den RAG-Dienst (`tutor_delete_user_data`); externe Fehler blockieren die lokale Löschung nie (task11).
### Geändert
- Block auf Komponente `elediaai_tutor` umbenannt: Pfad, Namespace, Sprachdateien, AMD-Module, Capabilities, Webservice-Namen, URLs und Behat-Tags umgestellt; Persistenz per Datenmigration übernommen (task15/task17).
- Standalone-Tutor an die Plugin-Shell-Breite angeglichen: shell-spezifischer Override hebt die innere 860-px-Grenze nur im Shell-Kontext auf (bug24, S3; task13).
- Supportvertrag konsolidiert: Moodle 4.5–5.2 / PHP 8.3+; CI prüft die Supportgrenzen mit harten Installations-, PHP-Lint- und PHPUnit-Gates (task14).

## [0.19.x] – 2026-06-27
### Behoben
- Stored XSS über ungeprüfte SVG-Uploads (Logo/Avatar) geschlossen: Force-Download aller Branding-Dateien plus gehärtete `tutor_io::is_safe_image()` (bug13, S2).
- `unserialize()` in `db/upgrade.php` durch `unserialize_object()` ersetzt (bug03, S2).
- LTM-Sync kommuniziert nicht mehr vor Privacy-Consent extern: `ltm::sync_to_rag()` prüft zentral den Consent (bug04, S2).
- `customcss` gegen `</style>`-Breakout, `@import`, `expression()` und `javascript:` gehärtet (bug14, S3).
- Citation-URLs serverseitig mit `PARAM_URL` normalisiert (bug05, S3); Admin-Navbar-Hook ohne Inline-JS/CSS, CSP-kompatibel (bug06, S3).
- Help-Link der Plugin-Shell zeigt auf plugin-eigene `help.php` statt auf `local_lernhive`; keine Runtime-Abhängigkeit mehr (bug09, S1).
- Diverse Fokus-/A11y-Fixes in Chat- und Settings-UI (bug11, bug15).
### Geändert
- Moodle CodeChecker (moodle-cs) grün: 0 errors / 0 warnings (task07).
