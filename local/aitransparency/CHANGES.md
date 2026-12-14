# Changelog — local_aitransparency

Wesentliche Änderungen, neueste zuerst. Version = `release` aus version.php.
Format angelehnt an Keep a Changelog.
Frühere Stände siehe git log.

## [Unreleased]

## [1.1.8] – 2026-12-10

### Behoben

- Der kompakte Hinweis (`marker::notice()` im Stil `compact`) trägt an seinen
  reinen Screenreader-Texten neben `visually-hidden` auch `sr-only`: am Satz
  „Dieser Inhalt wurde von einer KI erzeugt.“ und am Link-Text zur
  Herkunftsprüfung. Moodle 4.x (Bootstrap 4) kennt nur `sr-only`; dort stand
  beides sichtbar auf der Seite. Die Regel in der Chat-Engine fängt das nur
  innerhalb des Chats ab, der Hinweis steht aber auch außerhalb, etwa unter
  der Begründung einer Stufenprüfung in `mod_aichat`. Unter Moodle 5.x ändert
  sich nichts. Gefunden auf Moodle 4.5 beim Anwaltsinstitut (ai_suite#334).

## [1.1.7] – 2026-12-09

### Hinzugefügt

- `provenance::get_own_by_contenthashes()` (ai_suite#339): findet für eine Reihe
  von Ausgaben die Einträge über den Inhalts-Hash, in einer Abfrage und nur
  solche derselben Person, derselben Komponente und desselben Kontexts. Damit
  findet der Chat zu einer wiederhergestellten Antwort den Eintrag, mit dem sie
  beim ersten Anzeigen gekennzeichnet wurde. Kein Schemawechsel; der Index auf
  `contenthash` besteht.

## [1.1.6] – 2026-12-01

### Geändert

- Dokumentation nach dem DevFlow-Dokumentvertrag geordnet, kein geändertes Verhalten. Aufgelöst: `docs/offene-rechtsfragen.md` (offene Rechtsfragen R-01, R-04, R-05 in `docs/privacy.md`, „Offene Fragen und Entscheidungen“; R-02 und R-03 waren entschieden), `docs/scope-matrix.md` (heutige Abdeckung in `docs/03-dev-doc.md`, „Abdeckung der Kennzeichnung“; die AP0-Matrix war überholt) und `docs/upstream-issue-draft.md` (noch nicht eingereicht, als `task01` in `docs/04-tasks.md`). Verweise im Plugin angepasst, auch der Kommentar in `classes/marker.php`.

## [1.1.5] – 2026-11-28

### Geändert

- Anzeigename in der Website-Administration nach dem Suite-Schema `eLeDia.ai | <Kachelname>`: „eLeDia.ai | KI-Transparenz“ statt „KI-Transparenz“. Nur `pluginname`. Nur Sprachstrings und Doku; technische Namen (Komponente, Setting-Keys, Seitennamen) unverändert.

## [1.1.4] – 2026-11-27

### Geändert

- Suite-Kachel in der Gruppe „Betrieb und Nachweis“ (`purpose` statt `audience`, local_elediaai_core 1.6.0).

## [1.1.3] – 2026-11-26

### Entfernt

- Anbindung an den Wegweiser entfernt: `classes/elediaai_guide/guide_provider.php`
  und die `guide_*`-Sprachstrings sind entfallen. Der Wegweiser
  (`local_elediaai_guide`) wurde aus der Suite genommen; die
  Nutzerdokumentation steht in `docs/02-user-doc.md`.

## [1.1.2] – 2026-11-26

### Geändert

- Die Prüfseite nennt Backend und Modell verständlich (ai_suite#259):
  `marker::public_provider_label()` setzt den öffentlichen Namen aus der
  Chat-Engine (`backend_resolver::public_name()`, etwa „eLeDia.ai RAG-Agent“)
  und das gespeicherte Modell zu „Backend / Modell“ zusammen. Fehlt die
  Methode in einer älteren Chat-Engine, gilt `provider_label()`. Der Bericht
  der Verwaltung bleibt bei `provider_label()`. Bestehende Nachweise werden
  nicht verändert.

### Dokumentation

- 01 (feat03.AC07), 02, 03, 05 (test08), `releasenotes.md` zu ai_suite#259.
- Dokumentation nach dem DevFlow-Standard: `CHANGELOG.md` heißt jetzt
  `CHANGES.md` (Moodle-Konvention), unter `docs/` stehen Features,
  Nutzerdoku, Qualität, Produktbeschreibung, Datenschutz, Sicherheit und
  Release Notes. Kein Code geändert.

## [1.1.1] – 2026-10-23

### Behoben

- Die Pruefseite „Herkunft pruefen“ war eine Sackgasse. Ueber der Karte steht
  jetzt ein Rueckweg im Stil der Suite (der leise Textlink wie „Zurueck zum
  Kurs“ in den Kurs-Einblicken). Das Ziel ist zuerst die Seite, von der man
  kam (meist der Chat), sonst der Ort, an dem der Inhalt entstand (Kurs oder
  Aktivitaet, mit Namen), sonst das Dashboard. Kurs- und Aktivitaetsnamen
  sieht nur, wer den Kurs sehen darf.

## [1.1.0] – 2026-10-14
### Hinzugefügt
- **Darstellung des KI-Hinweises einstellbar** (#42). Zwei Einstellungen:
  `noticestyle_chat` (voll · kompakt · einmal je Gespräch) und `noticestyle`
  für alles außerhalb eines Chats (voll · kompakt). **Standard bleibt „voll“**,
  es ändert sich also nichts, bis jemand umstellt.
- Kompakt: ein kleines „KI“-Zeichen mit Link zum Herkunftsnachweis; der Satz
  steht weiter unsichtbar im Baum, für Screenreader und beim Kopieren.
- „Einmal je Gespräch“: Der Satz steht einmal am Chat (`marker::chat_notice()`),
  jede Antwort trägt das kompakte Zeichen.
- `marker::notice()` hat einen optionalen Stil-Parameter, `marker::style()`
  liefert die Wahl je Oberfläche. Die maschinenlesbare Kennzeichnung
  (`wrap_text()`, `data-ai-record`) ist in allen Stilen unverändert.
- Ob „einmal je Gespräch“ Art. 50 Abs. 1 genügt, ist rechtlich noch zu
  bestätigen; die Beschreibung der Einstellung sagt das.

## [1.0.3] – 2026-09-28
### Geändert
- LICENSE beigelegt; `$plugin->supported = [405, 502]`.
- Die Chat-Engine legt je KI-Antwort genau einen Nachweis an und setzt ihn
  beim Kennzeichnen auf „marked"; der doppelte Eintrag aus LiteRAG und der
  ewige Zustand „pending" sind damit behoben (M-11, Änderung in der
  Chat-Engine).

## [1.0.2] – 2026-09-25
### Neu
- **Handbuchkapitel „KI-Transparenz: der Herkunftsbericht"** (Abschnitt
  Vertrauen, für die Administration). Jede Kachel ohne eigene Seite führt ins
  Handbuch, und der Wegweiser prüft, dass keine stumm ist — mit der Kachel aus
  #30 fehlte das Kapitel.

## [1.0.1] – 2026-09-25
### Neu
- **Kachel im Launcher der KI-Suite** (#30). Das Plugin meldete keinen
  `feature_provider` an und fehlte darum unter `/local/elediaai_core/index.php`
  — auf einem Kundensystem sah das aus wie „nicht installiert". Die Kachel
  führt zum Herkunftsbericht und hängt an dessen eigener Berechtigung
  `local/aitransparency:viewreport` (Manager, Administration), damit Launcher
  und Bericht dieselbe Antwort geben.

## [0.3.0] – 2026-09-19
### Neu
- **Der Nachweis kennt den Turn, aus dem er stammt** (`turnid`). Schicht C
  belegt, dass ein Inhalt aus der KI kam; `local_elediaai_core_turn` weiß, was
  gefragt und geantwortet wurde. Zwischen beiden fehlte die Verbindung. Die
  Spalte ist bewusst kein Fremdschlüssel: der Nachweis überlebt den Turn
  planmäßig, und läuft dessen Frist ab, bleibt der Nachweis stehen und die
  Spalte zeigt ins Leere.
- **Ein Wächter für die Kennzeichnung** (`marking_coverage_test`). Ob eine
  Fläche den Hinweis nach Art. 50 Abs. 1 zeigt, sieht man dem Bildschirm nicht
  an, nur dem Quelltext. Der Test liest ihn: er findet jede installierte
  Komponente, die den Engpass der Suite benutzt, und meldet die ohne
  Marker-Aufruf. Zwölf stehen als Schuld in einer Liste im Test — sie darf
  kürzer werden, aber nie länger, ohne dass jemand die Datei anfasst. Wo der
  Hinweis auf diesen Flächen stehen soll, ist eine Produktentscheidung: es
  hängt davon ab, wer die Ausgabe zu sehen bekommt, und das ist je Fläche
  verschieden.
- **Kennzeichnung (`marker`).** `wrap_text()` umhüllt KI-Ausgabe mit dem
  IPTC-Vokabular `trainedAlgorithmicMedia` und der auflösbaren UUID des
  Nachweises — Art. 50 Abs. 2 in der Auslegung, die R-01 festhält
  (heute in `docs/privacy.md`, „Offene Fragen und Entscheidungen“). `notice()` liefert den sichtbaren Hinweis für Abs. 1.
  Beide tun **nichts**, wenn kein Nachweis existiert: eine Markierung, die ins
  Leere zeigt, ist schlimmer als keine, weil sie wie ein Beleg aussieht.
- **Auflösung (`verify.php`).** Eine UUID lässt sich nachsehen: Komponente,
  Art der Ausgabe, Anbieter, Modell, Zeit, Zustand der Kennzeichnung und die
  Prüfsumme. **Ohne Person** — der Nachweis beantwortet, *ob* eine KI beteiligt
  war, nicht wer sie bedient hat. Login nötig, keine Capability: Art. 50 Abs. 2
  spricht dafür, dass jeder mit dem Inhalt prüfen kann, eine offene Seite würde
  aber jedem bestätigen, dass ein Datensatz existiert.
- **Bericht (`report.php`).** Die Capability `local/aitransparency:viewreport`
  war seit dem Grundgerüst definiert und beschrieb „the site-level report of
  provenance records and unsigned artefacts" — es gab ihn nicht. Er zählt jetzt
  vor allem eines: wie viele Ausgaben ohne ihre Kennzeichnung hinausgingen.
- Lesewege auf dem Nachweis (`recent()`, `count_records()`,
  `count_unmarked()`). Das Plugin hatte vier Schreiber und **keinen einzigen
  Leser** — nichts, was es aufzeichnete, war je sichtbar.
- Eigenes Stylesheet, das die Token aus `local_elediaai_core` liest (adr05).

### Geändert
- Die Chat-Engine kennzeichnet ihre Antworten. `chat_service::audit()` gibt die
  UUID des Nachweises zurück, und die gerenderte Antwort trägt Markierung und
  Hinweis. Bisher legte die Engine den Nachweis an und verwarf die Kennung.

### Offen
- `turnid`: der Nachweis soll auf den Turn in `local_elediaai_core_turn`
  verweisen. `registerid` setzt bis heute niemand; die Verknüpfung braucht, dass
  der Schreiber die Turn-Id zurückgibt, und steht als Nacharbeit im Plan.
- C2PA und Signierdienst (AP5), `filter_aitransparency` (AP3b) — unverändert
  zurückgestellt.

## [0.2.1] – 2026-08-06
### Neu
- Plugin-Grundgerüst: XMLDB-Schema, Privacy-API, Admin-Settings, Anonymisierungs-Task, CI-Registrierung (AP1)
- Scope-Matrix und Bestandsaufnahme: zwei KI-Chokepoints identifiziert (`core_ai`/`aiprovider_eledia` und `local_literag`) (AP0)
