# eLeDia.ai | KI-Quellen — Benutzer-Dokumentation

## Meta

Dieses Dokument beschreibt, **wie Administration und Lehrende mit KI-Quellen
arbeiten**: das Produkt aus Nutzersicht und die Bedienung der einzelnen
Features (`featXX` aus `01-features.md`). Es ist die **Quelle der Wahrheit für
die Benutzererfahrung**. Gliederung nach dem Gerüst der Anleitung in der
DevFlow-README und der Vorlage `docs/02-user-doc.de.md` (Revision `8968967`),
Titel und Sprache nach dem Redaktionsleitfaden der Suite
(`docs/redaktionsleitfaden-benutzerdoku.md` im Repository) und dem Glossar.

### Verwendung

- Für Menschen: Interaktion, Schritte und erwartete Ergebnisse festhalten;
  Usability unabhängig von der Implementierung prüfen.
- Für KI: Quelle der Wahrheit für sichtbares Verhalten. Keine technischen
  Erklärungen. Konsistent mit `01-features.md` und `03-dev-doc.md`. Bei
  Unklarheit `qXX` in `04-tasks.md`.
- Hierher gehören Benutzer-Flows, Schritte, erwartete Ergebnisse,
  Einschränkungen aus Nutzersicht und Beispiele. Nicht hierher gehören
  Implementierung (`03-dev-doc.md`), Planung (GitLab-Issue, `04-tasks.md`) und
  Bugs oder Testprotokolle (`05-quality.md`).

### Sprachen, Laufzeit und Bilder

- Englische Fassung: `02-user-doc.en.md`. Beide Fassungen sagen inhaltlich
  dasselbe und werden gemeinsam geändert.
- `02-user-doc.md` (ohne Sprachkürzel, `docsBase: de`) war bis 2026-12-09 eine
  inhaltsgleiche Kopie dieser Datei. Sie bleibt, weil die Hilfeseite `help.php`
  und das freie Paket (`release/free-docs-include.txt`) fest diesen Namen lesen.
  Sie hat die späteren Korrekturen, den neuen Titel, die Kapitelnamen und die
  Begriffe nach dem Glossar noch nicht übernommen (`04-tasks.md` q10, q15, q18).
- Die Hilfeseite blendet diesen Meta-Abschnitt aus und löst die Bildpfade
  relativ zu `docs/` auf.
- Bilder: `screenshots/de/`, Inventar und Alt-Texte in `screenshots.md`.
  Aufgenommen am 2026-12-09 auf einer lokalen Moodle-5.2-Instanz mit Theme
  Boost, Release 1.6.11, auf der synthetischen Website „Campus“ im Kurs
  „Klimawandel verstehen“ (KLIMA-101). Die englischen Bilder stammen aus dem
  englischen Zwillingskurs „Understanding climate change“ (CLIMATE-101). Das
  Aufnahmeziel war dort nicht vollständig eingerichtet und der Kurs nicht
  freigegeben; die Bilder zeigen deshalb den Stand „Noch nichts indexiert“.

### Zuordnung zu `01-features.md`

Aufnahmeziel `feat01`, Kurse freigeben `feat02`, Aktivitäten auswählen
`feat03`, Was gelesen wird `feat04`, Index folgt dem Kurs `feat05`, Indexstatus
`feat06`, Statusanzeige und Neuindexierung `feat07`, Probelauf `feat08`,
Mandant `feat09`, Teil der eLeDia.ai-Suite `feat10`.

### Regeln

- Jedes Feature referenziert ein `featXX`; Sprache einfach und handlungsorientiert.
- Leserinnen und Leser werden gesiezt. Bezeichnungen von Schaltflächen und
  Menüs stehen genau so, wie die deutsche Oberfläche sie zeigt, auch wenn sie
  vom Glossar abweichen; im übrigen Text gilt das Glossar.
- Die Abschnitte „Zielgruppen“, „Voraussetzungen und Einrichtung“,
  „Datenschutz“, „Grenzen“ und „FAQ und Fehlerbehebung“ bleiben Überschriften
  der zweiten Ebene; PluginFlow prüft sie.
- Aktualisieren, sobald sich das sichtbare Verhalten ändert.

---

# Produkt-Nutzung — Übersicht

## Zielgruppen

KI-Quellen legt fest, welche Inhalte Ihres Moodle der KI-Tutor als Quelle
nutzen darf. Die Administration gibt Kurse frei, Lehrende wählen darin die
Aktivitäten aus. Das Plugin hält die Wissensbasis im Hintergrund aktuell;
Lehrende müssen für normale Kursänderungen nichts exportieren.

- **Administration:** richtet das Plugin ein, wählt das Aufnahmeziel, gibt
  Kurse frei, behält den Indexstand im Blick und indexiert bei Bedarf neu.
- **Manager/innen und andere berechtigte Rollen:** setzen die Freigabe am Kurs,
  sofern die Kursmarkierung nicht gesperrt ist.
- **Lehrende:** entscheiden je Aktivität, was der KI-Tutor nutzen darf, sehen
  den Indexstatus und prüfen im Probelauf, was gesendet würde. Ansonsten
  bearbeiten sie ihren Kurs wie gewohnt.

## Hauptanwendungsfälle

- Pilotkurse in die Wissensbasis des KI-Tutors aufnehmen und danach ganze
  Kursbereiche freigeben.
- In einem Kurs einzelne Aktivitäten von der KI ausschließen.
- Prüfen, ob eine Datei verarbeitet wurde, und den Grund sehen, wenn nicht.
- Vor der Freigabe nachsehen, welcher Text genau an die Wissensbasis ginge.
- Das Aufnahmeziel wechseln und das alte Ziel geordnet räumen.

## Typischer Ablauf

1. Die Administration wählt das Aufnahmeziel und füllt dessen Einstellungen aus.
2. Sie trägt einen oder mehrere Pilotkurse ein.
3. Moodle arbeitet die Aufnahme im Hintergrund ab (Cron).
4. Lehrende öffnen im Kurs **Mehr** → **KI-Quellen**, schließen Aktivitäten
   aus, die der Tutor nicht nutzen soll, und prüfen den Indexstatus.
5. Bei Bedarf plant die Administration freigegebene Kurse gesammelt ein oder
   indexiert einen einzelnen Kurs neu.
6. Nach dem Pilotbetrieb gibt die Administration Kursbereiche frei oder nimmt
   weitere Kurse auf.

## Kernkonzepte (Benutzerperspektive)

- **Aufnahmeziel:** wohin die Kursinhalte gehen — der externe Dienst
  „eLeDia.ai Ingestion-API“ oder „LiteRAG“ auf derselben Website. Es ist immer
  genau ein Ziel aktiv.
- **Freigabe eines Kurses:** Nur freigegebene Kurse werden überhaupt gesendet.
  Ohne Freigabe geschieht nichts.
- **Auswahl einer Aktivität:** In einem freigegebenen Kurs entscheiden
  Lehrende je Aktivität. Ohne Entscheidung gilt die Website-Einstellung
  „Aktivitäten ohne Entscheidung“.
- **Indexstatus:** zeigt je Aktivität, ob das Ziel die Inhalte angenommen,
  verarbeitet oder abgelehnt hat.
- **Probelauf:** zeigt, was für eine Aktivität gesendet würde, ohne etwas zu
  senden.

## Voraussetzungen und Einrichtung

**Voraussetzungen**

- Moodle 4.5 bis 5.2.
- Das Plugin „eLeDia.ai | KI-Suite“ ist installiert.
- Ein Aufnahmeziel: Zugangsdaten für die eLeDia.ai Ingestion-API oder das
  Plugin „eLeDia.ai | LiteRAG“ mit gesetztem Aufnahmeschlüssel auf derselben
  Website.
- Der Moodle-Cron läuft. Ohne Cron bleiben alle Aufnahmen in der Warteschlange.
- Rechte: Einstellungen und Neuindexierung brauchen die Website-Administration.
  Die Aktivitätsauswahl im Kurs ist standardmäßig für Trainer/innen mit
  Bearbeitungsrecht und Manager/innen freigegeben.

**Installation**

1. Den Plugin-Ordner nach `local/elediaai_sources` kopieren.
2. Das Moodle-Upgrade ausführen, über die Website-Administration oder per
   Kommandozeile.
3. Die Einstellungen öffnen: **Website-Administration** → **Plugins** →
   **Lokale Plugins** → **eLeDia.ai | KI-Quellen**. Ist die Suite-Oberfläche
   vorhanden, erscheint die Seite als Reiter **KI-Quellen** neben **Zustand**,
   **Tutor einrichten**, **LiteRAG** und **MCP**.

**Einstellungen im Überblick**

| Bereich | Einstellung | Wirkung |
|---|---|---|
| Ziel | **Aufnahmeziel** | eLeDia.ai Ingestion-API (externer Dienst) oder LiteRAG (auf dieser Website); Standard ist LiteRAG |
| Ziel: eLeDia.ai Ingestion-API | **Basis-URL des Dienstes**, **API-Schlüssel** | nur für die Ingestion-API nötig, siehe `feat01` |
| Ziel: LiteRAG | — | nichts einzustellen |
| Verbindung | **Privates KI-Quellen-Ziel erlauben** | erlaubt private Hosts, interne Dienstnamen und ungewöhnliche Ports |
| Kursauswahl | **Alle Kursbereiche einbeziehen**, **Indexierte Kursbereiche**, **Pilotkurse** | welche Kurse freigegeben sind, siehe `feat02` |
| Kursauswahl | **Aktivitäten ohne Entscheidung** | Opt-out (Standard) oder Opt-in, siehe `feat03` |
| Kursauswahl | **Kursmarkierung sperren (Testphase)** | nur Pilotliste und Kursbereiche zählen |
| Kursauswahl | **Bildschirmtexte aus SCORM-Paketen lesen** | liest zusätzlich zum Sprechertext die Bildschirmtexte (derzeit Articulate Storyline); Standard: aktiviert |
| Limits | **Maximale Dokumentgröße (MB)** | Standard 20; siehe `feat04` |
| Limits | **Anfrage-Timeout (Sekunden)** | Standard 30 |

Nach dem Speichern zeigt der Reiter **Zustand** der Suite unter
„Aufnahmeziel“, ob das gewählte Ziel vollständig eingerichtet ist.

## Datenschutz

- **Was gesendet wird:** Der lesbare Inhalt freigegebener, ausgewählter und für
  Lernende sichtbarer Aktivitäten geht an das gewählte Aufnahmeziel. Dazu kommen
  Angaben zur Zuordnung: Titel, Adresse der Website, eine daraus abgeleitete
  Kennung der Website, Kurs-ID, Aktivitäts-ID, Adresse und Typ der Aktivität.
- **Beiträge von Teilnehmenden:** Freigegebene Einträge aus Datenbank- und
  Glossar-Aktivitäten sowie Seiten gemeinsamer Wikis können Beiträge von
  Teilnehmenden enthalten und werden mitgesendet.
- **Was nie gesendet wird:** Fragen, Antworten, Rückmeldungen und Hinweise aus
  Tests; Abgaben; Forenbeiträge; Feedback-Aktivitäten; persönliche Wikis;
  Gruppeninhalte bei getrennten Gruppen; nicht freigegebene Datenbank- und
  Glossareinträge.
- **Was das Plugin speichert:** wer die Auswahl einer Aktivität zuletzt
  geändert hat und wann. Die Datenschutz-Funktionen von Moodle exportieren und
  löschen diesen Bezug auf die Person; die Entscheidung selbst bleibt.
- **Wohin:** Bei LiteRAG bleiben die Inhalte auf derselben Website. Bei der
  eLeDia.ai Ingestion-API gehen sie an den Dienst unter der eingetragenen
  Adresse. Verantwortlichen, Rechtsgrundlage, Auftragsverarbeitung und
  Speicherort legt jede Installation selbst fest.
- **Entfernen:** Abwählen, Verbergen und Löschen einer Aktivität oder eines
  Kurses entfernen die Inhalte aus dem aktiven Ziel. Ein früheres Ziel wird
  erst mit **Bisheriges Ziel räumen** geleert.
- Auch Freitext in Kursmaterial kann Personenbezug haben. Prüfen Sie vor der
  Freigabe, ob Kursinhalte Namen oder andere persönliche Angaben enthalten.

## Grenzen

- Es ist immer nur **ein** Aufnahmeziel aktiv; ein Parallelbetrieb ist nicht
  vorgesehen.
- Foren, Aufgaben, Feedback und Links/URLs werden nicht gelesen; sie
  erscheinen in der Aktivitätsauswahl als „Nicht unterstützt“. Die Startseite
  der Website wird nie aufgenommen.
- Aus Tests gehen nur Name und Beschreibung in die Wissensbasis, nie Fragen
  oder Lösungen.
- Welche Dateiformate verarbeitet werden, bestimmt das Ziel. Text, HTML und PDF
  werden immer angeboten, weitere Formate nur, wenn das Ziel sie annimmt.
- Der Probelauf zeigt den Inhalt, wie er **jetzt** gesendet würde, nicht den
  Wortlaut einer älteren, bereits indexierten Fassung.
- Ein Zielwechsel räumt das bisherige Ziel nicht automatisch.
- Nur mit der eLeDia.ai Ingestion-API gilt eine Aktivität erst nach
  bestätigter Verarbeitung als „Indexiert“; LiteRAG meldet sofort.
- Alles läuft über den Moodle-Cron. Änderungen wirken deshalb nicht sofort,
  sondern mit dem nächsten Hintergrundlauf.

## FAQ und Fehlerbehebung

**Es kommt nichts im Index an.**
Prüfen Sie der Reihe nach: Ist das Aufnahmeziel eingerichtet (Reiter
**Zustand**, Eintrag „Aufnahmeziel“)? Ist der Kurs freigegeben (Pilotkurse,
Kursbereiche, Kursfeld „KI-Quellen“, Sperre der Kursmarkierung)? Läuft der
Moodle-Cron?

**Meldung „Das ausgewählte Aufnahmeziel ist nicht konfiguriert. Bitte dessen
Einstellungen vervollständigen.“**
Bei der Ingestion-API fehlt die Basis-URL oder der API-Schlüssel. Bei LiteRAG
fehlt das Plugin oder dessen Aufnahmeschlüssel, oder LiteRAG ist deaktiviert.

**Der Probelauf meldet „Würde nicht gesendet“.**
Darunter steht der Grund, zum Beispiel „Der Kurs ist nicht für die Indexierung
freigegeben.“, „Die Aktivität ist nicht für die Aufnahme ausgewählt.“ oder
„Die Aktivität ist für Lernende verborgen; nicht Teil des Index.“ Beheben Sie
den genannten Grund.

**Eine Aktivität steht auf „Fehler“.**
Unter dem Status steht ein lesbarer Grund, etwa „Die Datei konnte nicht
gelesen werden (z. B. verschlüsselte oder beschädigte PDF,
Seitenlimit überschritten).“ Vorübergehende Fehler werden beim nächsten
nächtlichen Abgleich erneut versucht. Nicht lesbare Inhalte werden erst wieder
gesendet, wenn sich die Datei ändert.

**Der Menüpunkt „KI-Quellen“ fehlt im Kurs.**
Er erscheint nur mit dem Recht zur Aktivitätsauswahl, nicht während der Sperre
der Kursmarkierung und nicht, wenn KI-Quellen in der Funktionsliste der Suite
deaktiviert ist.

**Der Dienst läuft unter einem internen Namen oder Port und wird nicht
erreicht.**
Aktivieren Sie **Privates KI-Quellen-Ziel erlauben**, aber nur in einem
vertrauenswürdigen internen Netz.

**Nach einem Klon der Website sendet die Ingestion-API nichts mehr.**
Der API-Schlüssel ist mit dem Schlüssel der Website verschlüsselt gespeichert.
Fehlt dieser nach dem Klon, tragen Sie den API-Schlüssel neu ein.

**Die Adresse der Website hat sich geändert.**
Die Kennung der Website leitet sich aus ihrer Adresse ab. Eine neue Adresse
gilt deshalb als neuer Mandant; die Kurse müssen neu aufgenommen werden.

---

# Funktionen bedienen

### Aufnahmeziel wählen, einrichten und wechseln (`feat01`)

**Was tut es?**
Sie legen fest, wohin Kursinhalte gesendet werden: an den externen Dienst
eLeDia.ai Ingestion-API oder an LiteRAG auf derselben Website.

**Wann nutze ich es?**
Bei der Einrichtung und wenn Sie das Ziel wechseln wollen.

**Bedienung**

1. Öffnen Sie **Website-Administration** → **Plugins** → **Lokale Plugins** →
   **eLeDia.ai | KI-Quellen**.
2. Wählen Sie im Abschnitt **Ziel** unter **Aufnahmeziel** entweder
   **eLeDia.ai Ingestion-API (externer Dienst)** oder **LiteRAG (auf dieser
   Website)**.
3. Für die Ingestion-API tragen Sie im Abschnitt **Ziel: eLeDia.ai
   Ingestion-API** die **Basis-URL des Dienstes** ohne angehängten Pfad ein
   (zum Beispiel `https://rag.example.com`) und klicken bei **API-Schlüssel**
   auf **Anklicken zur Texteingabe**, um den Schlüssel einzugeben.
4. Für LiteRAG ist hier nichts einzutragen.
5. Klicken Sie auf **Änderungen speichern**.

![Einstellungsseite „eLeDia.ai | KI-Quellen“ mit der Schaltfläche „Einstellungen“ und den Reitern Zustand, Tutor einrichten, LiteRAG, KI-Quellen (aktiv) und MCP. Eine grüne Statuskarte meldet „Freigegebene Kurse sind indexiert“ und „Aktuell warten keine freigegebenen Kurse auf die Indexierung.“ mit der Schaltfläche „Reindex öffnen“. Darunter der Abschnitt „Ziel“: „Aufnahmeziel“ steht auf „eLeDia.ai Ingestion-API (externer Dienst)“, Standard ist „LiteRAG (auf dieser Website)“; der Erklärtext sagt, dass immer genau ein Ziel aktiv ist und beim Umschalten alle freigegebenen Kurse in das neue Ziel neu aufgenommen werden.](screenshots/de/shot05-einstellungen-ziel-de.png)

**Erwartetes Ergebnis**

Das gewählte Ziel ist aktiv. Der Reiter **Zustand** meldet unter
„Aufnahmeziel“, ob es erreichbar und vollständig eingerichtet ist. Nach einem
Wechsel werden alle freigegebenen Kurse in das neue Ziel aufgenommen.

**Einschränkungen / Hinweise**

- Den Mandanten stellen Sie nicht ein. Er ergibt sich aus der Adresse der
  Website (`feat09`).
- Das bisherige Ziel wird beim Wechsel nicht geräumt, weil es dann oft gar nicht
  mehr erreichbar ist. Zum Aufräumen bietet die Reindex-Seite danach den
  Abschnitt **Bisheriges Ziel räumen** an (`feat07`).
- Der API-Schlüssel wird verschlüsselt gespeichert.

**Häufige Fehler**

- Basis-URL mit Pfad eingetragen, etwa `…/documents/upsert`. Die Pfade ergänzt
  das Plugin selbst.
- Ingestion-API gewählt, aber kein API-Schlüssel eingetragen: Das Ziel gilt als
  nicht eingerichtet, es wird nichts gesendet.

---

### Kurse freigeben (`feat02`)

**Was tut es?**
Nur freigegebene Kurse werden in die Wissensbasis aufgenommen. Sie geben Kurse
zentral über Kursbereiche und Pilotkurse oder einzeln am Kurs frei.

**Wann nutze ich es?**
Für einen Pilotbetrieb mit wenigen Kursen und danach für die Freigabe ganzer
Kursbereiche.

**Bedienung**

Zentral in den Einstellungen:

1. Öffnen Sie die Einstellungen von **eLeDia.ai | KI-Quellen** und gehen Sie zum
   Abschnitt **Kursauswahl**.
2. Wählen Sie unter **Pilotkurse** über **Kurse suchen** einzelne Kurse oder
   unter **Indexierte Kursbereiche** über **Suchen** ganze Kursbereiche.
   Unterbereiche zählen mit.
3. Alternativ aktivieren Sie **Alle Kursbereiche einbeziehen**. Dann zählt
   jeder Kursbereich, auch später angelegte.
4. Klicken Sie auf **Änderungen speichern**.

![Einstellungsabschnitt „Kursauswahl“ mit dem Satz „Opt-in-Regeln, die festlegen, welche Kurse an den RAG-Dienst gesendet werden dürfen.“: „Alle Kursbereiche einbeziehen“ ist deaktiviert, unter „Indexierte Kursbereiche“ und „Pilotkurse“ ist nichts gewählt (Felder „Suchen“ und „Kurse suchen“, Standard jeweils „Keine“). „Aktivitäten ohne Entscheidung“ steht auf „Aufgenommen, bis die Lehrkraft sie ausschließt (Opt-out)“. Unter jeder Einstellung steht ein Erklärtext. Die übrigen Einstellungen der Karte liegen unterhalb des Bildausschnitts.](screenshots/de/shot06-einstellungen-kursauswahl-de.png)

Am Kurs:

1. Öffnen Sie im Kurs **Einstellungen** und klappen Sie den Abschnitt
   **KI-Tutor** auf.
2. Wählen Sie im Feld **KI-Quellen**:
   - **Standard der Website** — es gelten die zentralen Einstellungen;
   - **Aufnehmen** — der Kurs wird immer aufgenommen;
   - **Ausschließen** — der Kurs wird nie aufgenommen.
3. Speichern Sie die Kurseinstellungen.

![Abschnitt „KI-Tutor“ der Kurseinstellungen: Das Feld „KI-Quellen“ steht auf „Standard der Website“. Der Hilfetext erklärt, dass die Einstellung festlegt, ob die Inhalte dieses Kurses an die Wissensbasis des KI-Tutors gesendet werden: „Standard der Website“ folgt den zentralen Einstellungen (Kursbereiche und Pilotkurse), „Aufnehmen“ sendet immer, „Ausschließen“ nie.](screenshots/de/shot01-kursfeld-ki-quellen-de.png)

**Erwartetes Ergebnis**

Freigegebene Kurse werden im Hintergrund aufgenommen. Solange etwas wartet,
meldet die Statuskarte der Einstellungsseite „Freigegebene Kurse warten auf die
Indexierung“ oder „Freigegebene Kurse nur teilweise indexiert“.

**Einschränkungen / Hinweise**

- Geprüft wird in dieser Reihenfolge: zuerst die Sperre der Kursmarkierung,
  dann das Kursfeld **KI-Quellen**, dann Pilotkurse und Kursbereiche. Ein Kurs
  mit **Ausschließen** bleibt also auch in einem freigegebenen Kursbereich
  draußen.
- Mit **Kursmarkierung sperren (Testphase)** zählen nur Pilotkurse und
  Kursbereiche; das Kursfeld wirkt dann nicht, und Lehrende können es nicht
  ändern. Die gespeicherten Kurswerte bleiben erhalten und wirken wieder, wenn
  Sie die Sperre aufheben.
- Die Startseite der Website wird nie aufgenommen.

---

### Aktivitäten auswählen (`feat03`)

**Was tut es?**
Lehrende entscheiden in einem freigegebenen Kurs je Aktivität, ob sie in die
Wissensbasis des KI-Tutors kommt.

**Wann nutze ich es?**
Wenn der Tutor bestimmte Materialien nicht verwenden soll, etwa veraltete
Skripte oder Lösungsblätter.

**Bedienung**

Auf der Kursseite „KI-Quellen“:

1. Öffnen Sie im Kurs **Mehr** → **KI-Quellen**. Die Seite heißt
   „KI-Quellen — Aktivitätsauswahl“.
2. Die Aktivitäten stehen nach Kursabschnitten. Legen Sie den Schalter am
   Zeilenende um, um eine Aktivität aufzunehmen oder auszuschließen.
3. Für einen ganzen Abschnitt nutzen Sie **Alle aufnehmen** oder **Alle
   ausschließen**.
4. Mit **Zurücksetzen** geben Sie eine einzelne Entscheidung wieder an den
   Standard der Website zurück. Der Link erscheint nur bei Zeilen, für die schon
   entschieden wurde.
5. In langen Kursen grenzen Sie die Liste mit **Aktivitäten filtern** ein.

![Seite „KI-Quellen — Aktivitätsauswahl“ im Kurs „Klimawandel verstehen“ mit dem Link „Hilfe zu KI-Quellen“, dem Satz, dass Änderungen mit dem nächsten Hintergrundlauf wirken, und dem Hinweis „Neue Aktivitäten werden automatisch aufgenommen, bis sie hier ausgeschlossen werden.“ Kursstatus „Noch nichts indexiert“ mit Indexiert 0, In Verarbeitung 0, Fehler 0, darunter „Alle Dokumente sind abgeschlossen; nichts ist in Verarbeitung.“ und das Feld „Aktivitäten filtern“. Die Aktivitäten stehen in den Abschnitten Allgemeines, Grundlagen, Austausch, Vertiefung und Materialien: drei Textseiten und zwei Dateien mit eingeschaltetem Schalter; die Foren „Ankündigungen“ und „Fragen und Diskussion“ sowie ein Link sind ausgegraut, mit „Nicht unterstützt“ und ausgeschaltetem Schalter. Jede Zeile trägt die Marke „Unbekannt“ und den Link „Probelauf“; Abschnitte mit unterstützten Aktivitäten haben „Alle aufnehmen“ und „Alle ausschließen“.](screenshots/de/shot02-aktivitaetsauswahl-de.png)

Im Bearbeitungsformular der Aktivität:

1. Öffnen Sie die Einstellungen der Aktivität.
2. Klappen Sie den Abschnitt **eLeDia.ai | KI-Quellen** auf.
3. Setzen oder entfernen Sie den Haken **In die Wissensbasis des KI-Tutors
   aufnehmen** und speichern Sie.

![Abschnitt „eLeDia.ai | KI-Quellen“ im Bearbeitungsformular einer Textseite mit dem angehakten Kästchen „In die Wissensbasis des KI-Tutors aufnehmen“ und einem Hilfesymbol.](screenshots/de/shot03-aktivitaet-bearbeiten-de.png)

**Erwartetes Ergebnis**

Ein Umlegen des Schalters wird sofort gespeichert; die Seite bestätigt
„Auswahl für „…“ gespeichert.“ Die Aufnahme oder Entfernung im Ziel folgt mit
dem nächsten Hintergrundlauf.

**Einschränkungen / Hinweise**

- Eine ausdrückliche Entscheidung gilt immer, unabhängig von der
  Website-Einstellung.
- Die Website-Einstellung **Aktivitäten ohne Entscheidung** gilt nur für
  Aktivitäten ohne Entscheidung: Bei **Aufgenommen, bis die Lehrkraft sie
  ausschließt (Opt-out)** werden sie aufgenommen, bei **Nicht aufgenommen, bis
  die Lehrkraft sie auswählt (Opt-in)** nicht. Der Hinweis oben auf der Seite
  nennt die aktuelle Einstellung.
- Entfernt wird nur, was ausdrücklich ausgeschlossen wurde. Ein Wechsel der
  Website-Einstellung löscht nie etwas aus dem Index.
- Duplizieren und Wiederherstellen übernehmen die Entscheidung, nicht aber den
  Indexzustand. Die Kopie gilt zunächst als nicht indexiert.
- Aktivitätstypen, die das Plugin nicht lesen kann, sind ausgegraut und als
  „Nicht unterstützt“ gekennzeichnet.
- Während der Sperre der Kursmarkierung ist die Auswahl nicht verfügbar.

---

### Was gelesen wird (`feat04`)

**Was tut es?**
KI-Quellen liest aus jeder unterstützten Aktivität den Lerninhalt als Text.

**Wann nutze ich es?**
Es wirkt automatisch. Wissen sollten Sie es, um einzuschätzen, was der Tutor
kennt.

**Bedienung**

Keine eigene Bedienung. Ob eine Aktivität gelesen werden kann, zeigt die
Aktivitätsauswahl; was genau gelesen wird, zeigt der Probelauf (`feat08`).

**Erwartetes Ergebnis**

Gelesen werden Buch, Datenbank, Verzeichnis, Glossar, H5P, IMS-Content,
Text- und Medienfeld, Lektion, Textseite, Test, Datei, SCORM, Video Time, Wiki
und Gegenseitige Beurteilung.

**Einschränkungen / Hinweise**

- Test: nur Name und Beschreibung, nie Fragen, Antworten, Rückmeldungen oder
  Hinweise. H5P: Fragen ohne Markierung der richtigen Antwort.
- Datenbank, Glossar, Wiki: nur freigegebene bzw. für alle lesbare Inhalte.
- Verzeichnisse und SCORM-Pakete ergeben mehrere Dokumente. Aus SCORM-Paketen
  werden Untertitel gelesen und, wenn **Bildschirmtexte aus SCORM-Paketen
  lesen** aktiviert ist, auch die Bildschirmtexte.
- Text und HTML über dem Wert **Maximale Dokumentgröße (MB)** werden gekürzt,
  größere Binärdateien wie PDF übersprungen. Jede nicht gesendete Datei
  hinterlässt einen Hinweis mit Grund.

---

### Index folgt dem Kurs (`feat05`)

**Was tut es?**
Änderungen im Kurs kommen von selbst in der Wissensbasis an.

**Wann nutze ich es?**
Immer, ohne eigenes Zutun.

**Bedienung**

Bearbeiten Sie Ihren Kurs wie gewohnt.

**Erwartetes Ergebnis**

- Angelegte, geänderte und gelöschte Aktivitäten werden im Hintergrund
  aufgenommen bzw. entfernt; ebenso Buchkapitel, Glossareinträge,
  Lektionsseiten, Wiki-Seiten, Datenbankeinträge und Änderungen an Tests.
- Verborgene Aktivitäten (oder Aktivitäten in verborgenen Abschnitten) werden
  aus dem Index entfernt; sichtbar schalten bringt sie zurück.
- Entfernen Sie Dateien aus einem Verzeichnis, verschwinden genau diese aus dem
  Index.
- Wird ein Kurs gelöscht, werden seine Inhalte aus dem Ziel entfernt, auch
  nachträglich, falls das Ziel gerade nicht erreichbar war.
- Unveränderte Inhalte werden nicht erneut gesendet.
- Ein nächtlicher Abgleich fängt alles auf, was kein Ereignis auslöst, etwa eine
  geänderte Liste der Kursbereiche.

**Einschränkungen / Hinweise**

- Löschungen, die das Ziel nicht sofort ausführt, werden mit wachsenden Pausen
  bis zu zehnmal wiederholt. Bis dahin findet der Tutor die Inhalte noch. Die
  Reindex-Seite zeigt sie unter **Ausstehende Löschungen**.

---

### Indexstatus einer Aktivität (`feat06`)

**Was tut es?**
Die Aktivitätsauswahl zeigt je Aktivität und für den ganzen Kurs, was im Index
liegt.

**Wann nutze ich es?**
Wenn Sie prüfen wollen, ob ein Material beim Tutor angekommen ist.

**Bedienung**

1. Öffnen Sie im Kurs **Mehr** → **KI-Quellen**.
2. Lesen Sie oben **Kursstatus** und die Zähler **Indexiert**, **In
   Verarbeitung** und **Fehler**.
3. Lesen Sie die Marke unter dem Namen jeder Aktivität.
4. Solange Dokumente in Bearbeitung sind, erscheint **Status aktualisieren**;
   damit fragen Sie den Stand sofort ab.

![Seite „KI-Quellen — Aktivitätsauswahl“ nach der Indexierung: Kursstatus „Indexiert“ mit Indexiert 5, In Verarbeitung 0, Fehler 0 und dem Satz „Alle Dokumente sind abgeschlossen; nichts ist in Verarbeitung.“ Die drei Textseiten und die zwei Dateien in den Abschnitten Grundlagen, Vertiefung und Materialien tragen die grüne Marke „Indexiert“ und einen eingeschalteten Schalter. Foren, Fragensammlung, KI-Chat, Elli-Lernszenario, Aufgabe, KI-Abgaben-Feedback und Link/URL tragen die graue Marke „Nichts zu indizieren“, den Hinweis „Nicht unterstützt“ und einen ausgeschalteten Schalter. Jede Zeile hat den Link „Probelauf“.](screenshots/de/shot09-aktivitaetsauswahl-indexstatus-de.png)

**Erwartetes Ergebnis**

| Anzeige | Bedeutung |
|---|---|
| **In Warteschlange** | Vom Ziel angenommen, Verarbeitung noch nicht bestätigt. Steht „Nächster Versuch: …“ darunter, wiederholt das Ziel einen vorübergehenden Fehler. |
| **In Verarbeitung** | Das Ziel verarbeitet die Inhalte gerade. |
| **Indexiert** | Vom Ziel bestätigt. Bei Verzeichnissen und SCORM erst, wenn alle Dateien bestätigt sind. |
| **Fehler** | Die Verarbeitung ist gescheitert; darunter steht der Grund. |
| **Nicht bestätigt** | Angenommen, aber 24 Stunden lang nicht bestätigt; wird beim nächsten Abgleich erneut gesendet. |
| **Status nicht verfügbar** | Der Status ließ sich nicht abfragen; angezeigt wird der zuletzt bekannte Stand. |
| **Nichts zu indizieren** | Geprüft, aber nichts, was gesendet werden kann. |
| **Unbekannt** | Noch kein Stand, etwa direkt nach dem Anlegen oder in einem noch nicht aufgenommenen Kurs. |
| **Verborgen – nicht im Index** | Für Lernende verborgen und deshalb nicht im Index. |

Der **Kursstatus** lautet „In Verarbeitung“, „Teilweise indexiert“,
„Indexiert“, „Fehler“ oder „Noch nichts indexiert“.

**Einschränkungen / Hinweise**

- „Indexiert“ heißt mit der Ingestion-API: vom Ziel bestätigt. Mit LiteRAG
  ist eine Aktivität sofort indexiert.
- Der Status wird alle fünf Minuten im Hintergrund abgefragt. **Status
  aktualisieren** fragt höchstens alle 30 Sekunden je Kurs; ein schnellerer
  Klick zeigt „Der Status wurde gerade erst aktualisiert. Bitte in …
  Sekunden erneut versuchen.“

---

### Statusanzeige und Neuindexierung (`feat07`)

**Was tut es?**
Die Administration sieht, ob freigegebene Kurse auf die Aufnahme warten, und
kann gesammelt oder gezielt neu indexieren.

**Wann nutze ich es?**
Nach der Freigabe neuer Kurse, nach Fehlern oder wenn das Ziel Daten verloren
hat.

**Bedienung**

Statuskarte:

Oben auf der Einstellungsseite steht eine Statuskarte:

- „Freigegebene Kurse sind indexiert“ — es wartet nichts. Die Schaltfläche
  **Reindex öffnen** führt zur Reindex-Seite.
- „Freigegebene Kurse warten auf die Indexierung“ oder „Freigegebene Kurse nur
  teilweise indexiert“ — die Schaltfläche **Freigegebene Kurse jetzt
  indexieren** plant die betroffenen Kurse als Hintergrund-Tasks ein.

Einen Kurs neu indexieren:

1. Öffnen Sie die Reindex-Seite über **Reindex öffnen** oder über
   **Website-Administration** → **Plugins** → **Lokale Plugins** →
   **eLeDia.ai | KI-Quellen: Neu indexieren**.
2. Tragen Sie unter **Manuelle Kurs-Reindexierung** die numerische **Kurs-ID**
   ein und klicken Sie auf **Kurs neu indexieren**.
3. Die nächste Seite nennt den Kurs. Wählen Sie **Kursinhalte neu indexieren**
   oder **Kursinhalte neu indexieren (erzwingen)**. **Abbrechen** führt
   zurück, ohne etwas zu tun.

![Seite „Kursinhalte neu indexieren“ unter dem Reiter KI-Quellen mit dem Satz „Freigegebene Kurse zur Indexierung einplanen oder einen einzelnen Kurs gezielt per Moodle-Kurs-ID neu indexieren.“, dem Bereich „Manuelle Kurs-Reindexierung“ (Feld „Kurs-ID“, Schaltfläche „Kurs neu indexieren“) und dem Bereich „Probelauf für eine einzelne Aktivität“ (Feld „Aktivitäts-ID (cmid)“, Schaltfläche „Probelauf öffnen“). Es wartet kein Kurs, deshalb fehlt die Statuskarte.](screenshots/de/shot07-reindex-seite-de.png)

![Rückfrage vor der Neuindexierung des Kurses „Klimawandel verstehen“ mit den Schaltflächen „Kursinhalte neu indexieren“ und „Kursinhalte neu indexieren (erzwingen)“, dem Hinweis, dass die normale Neuindexierung unveränderte Aktivitäten überspringt und Erzwingen alles erneut sendet, und der Schaltfläche „Abbrechen“.](screenshots/de/shot08-reindex-bestaetigung-de.png)

**Erwartetes Ergebnis**

Die Seite listet je Aktivität das Ergebnis („Erfolgreich“, „Übersprungen“,
„Fehler“ oder „In Warteschlange“) und meldet zum Schluss zum Beispiel „…
Aktivität(en) vom Ziel angenommen; die Verarbeitung wird in einigen Minuten
bestätigt.“ Nicht unterstützte oder leere Aktivitäten werden übersprungen.
Fehler einzelner Aktivitäten halten den Kurslauf nicht an.

Weitere Bereiche der Reindex-Seite (erscheinen nur bei Bedarf):

- Statuskarte mit **Freigegebene Kurse jetzt indexieren**, solange Kurse
  warten.
- **Bisheriges Ziel räumen** nach einem Zielwechsel: prüft, ob das alte Ziel
  antwortet, fragt nach („Die Dokumente von … Kurs(en) aus … entfernen?“) und
  plant das Entfernen je Kurs im Hintergrund ein. Am neuen Ziel ändert es nichts.
- **Letzte Aufnahmefehler** je Aktivität mit Kurs, Modul, Details und Datum.
  Der zuvor indexierte Inhalt liegt weiterhin im Index.
- **Ausstehende Löschungen** mit Source-ID, Status („Wartet“ oder
  „Aufgegeben“), Versuchen, nächstem Versuch und letztem Fehler.
  „Aufgegeben“ heißt: Das Ziel lehnt dauerhaft ab, oder die zehn Versuche sind
  verbraucht. Solche Inhalte müssen beim Ziel entfernt werden.

![Seite „Kursinhalte neu indexieren“ unter dem Reiter KI-Quellen mit den Bereichen „Manuelle Kurs-Reindexierung“, „Probelauf für eine einzelne Aktivität“ und „Ausstehende Löschungen“. Der Erklärtext nennt Wiederholungen alle fünf Minuten, höchstens 10-mal, und erklärt „Aufgegeben“. Die Tabelle mit den Spalten Source-ID, Status, Versuche, Nächster Versuch und Details listet 16 Löschungen „(mit allen Teildokumenten)“ im Status „Wartet“: neun mit 0 Versuchen, sieben mit 1 Versuch. Die Source-IDs und die Einträge der Spalte „Details“ sind ausgeblendet.](screenshots/de/shot11-reindex-loeschungen-de.png)

In der Abbildung sind die Source-IDs ausgeblendet, weil sie die Adresse der
Testinstanz enthalten, und die Einträge der Spalte **Details**, weil die
Testinstanz sie auf Englisch gespeichert hatte.

**Einschränkungen / Hinweise**

- **Erzwingen** sendet auch unveränderte Inhalte erneut. Nutzen Sie es, wenn
  das Ziel Daten verloren hat.
- Ein Kurs mit Fehlern bleibt als nicht aufgenommen vermerkt, damit ein
  späterer Abgleich es erneut versucht.

---

### Probelauf einer Aktivität (`feat08`)

**Was tut es?**
Der Probelauf zeigt für eine Aktivität, was jetzt an die Wissensbasis gesendet
würde. Das Öffnen sendet nichts.

**Wann nutze ich es?**
Vor einer Freigabe oder wenn eine Aktivität nicht beim Tutor ankommt.

**Bedienung**

1. Klicken Sie in der Aktivitätsauswahl in der Zeile der Aktivität auf
   **Probelauf**.
2. Alternativ (Administration): Tragen Sie auf der Reindex-Seite unter
   **Probelauf für eine einzelne Aktivität** die **Aktivitäts-ID (cmid)** ein
   und klicken Sie auf **Probelauf öffnen**. Die Aktivitäts-ID ist die Zahl, auf
   die eine Quell-ID endet; auch die Fehlerliste nennt sie.
3. **Zurück zur Aktivitätsauswahl** führt zurück in den Kurs.

![Probelauf der Textseite „Der Treibhauseffekt“: der Satz „Was für diese Aktivität gerade an die Wissensbasis gesendet würde. Das Öffnen dieser Seite sendet nichts.“, der Aktivitätsname als Link mit dem Typ „Textseite“, die Marke „Würde nicht gesendet“ mit dem Grund „Der Kurs ist nicht für die Indexierung freigegeben.“, Ziel „eLeDia.ai Ingestion-API (externer Dienst)“, im Index „Nicht im Index.“, „Dokumente (0)“ mit „Für diese Aktivität würde nichts gesendet.“ und der Link „Zurück zur Aktivitätsauswahl“. Die Quell-ID unter dem Aktivitätsnamen ist ausgeblendet.](screenshots/de/shot04-probelauf-de.png)

In der Abbildung ist die Quell-ID ausgeblendet, weil sie die Adresse der
Testinstanz enthält; der Probelauf zeigt sie unter dem Aktivitätsnamen
vollständig.

**Erwartetes Ergebnis**

- Das **Urteil**: „Würde gesendet“, „Würde aus dem Index entfernt“ oder „Würde
  nicht gesendet“, mit Begründung.
- **Ziel** und **Im Index**: zum Beispiel „Nicht im Index.“, „Identisch mit dem,
  was im Index liegt“, eine ältere Fassung, ein Eintrag des vorherigen Ziels
  oder ein gescheiterter letzter Versuch.
- Bei Inhalten, die gesendet würden: der **Inhalts-Fingerabdruck**, die
  Angaben unter **Mitgesendete Metadaten** und jedes Dokument mit Typ, Größe und Inhalt im
  Wortlaut, so wie er gesendet würde. Binärinhalte wie PDF werden beschrieben,
  nicht abgedruckt.
- Bei Paketen mit Ton oder Video zusätzlich ein Befund **Barrierefreiheit**:
  wie viele Mediendateien Untertitel haben und welche nicht. Video mit Ton
  braucht Untertitel; für Ton ohne Bild genügt ein mitgeliefertes Transkript.

![Probelauf der Textseite „Der Treibhauseffekt“ mit der grünen Marke „Würde gesendet“: Ziel „LiteRAG (auf dieser Website)“, im Index „Identisch mit dem, was im Index liegt“ mit dem Sendezeitpunkt, der Inhalts-Fingerabdruck und der Hinweis, dass eine Neuindexierung die unveränderte Aktivität überspränge und „erzwingen“ sie trotzdem sendet. Die Tabelle „Mitgesendete Metadaten“ nennt title, tenant_id, site_url, course_id, cmid, module_url und module_type; „Dokumente (1)“ zeigt ein Dokument vom Typ text/html mit 498 Bytes und seinem HTML-Inhalt im Wortlaut. Darunter der Link „Zurück zur Aktivitätsauswahl“. Die Werte von tenant_id, site_url und module_url sowie die Quell-IDs sind ausgeblendet.](screenshots/de/shot10-probelauf-wuerde-gesendet-de.png)

In der Abbildung sind die Quell-IDs und die Werte von `tenant_id`, `site_url`
und `module_url` ausgeblendet, weil sie die Adresse der Testinstanz enthalten.

**Einschränkungen / Hinweise**

- Der Wortlaut einer älteren, bereits indexierten Fassung lässt sich nicht
  zeigen; gespeichert ist nur ihr Fingerabdruck.
- Bei großen Paketen dauert der Probelauf einen Moment.
- Lehrende brauchen dasselbe Recht wie für die Auswahl. Während der Sperre der
  Kursmarkierung ist der Probelauf nur für die Administration erreichbar.

---

### Mandant aus der Website-Adresse (`feat09`)

**Was tut es?**
Jedes gesendete Dokument trägt eine Kennung Ihrer Website. Damit kann der
Dienst die Inhalte verschiedener Websites sicher trennen.

**Wann nutze ich es?**
Es wirkt automatisch.

**Bedienung**

Keine. Die Kennung ergibt sich aus der Adresse der Website.

**Erwartetes Ergebnis**

Der Dienst ordnet Dokumente, Löschungen und Statusabfragen Ihrer Website zu.

**Einschränkungen / Hinweise**

- Ändert sich die Adresse der Website, gilt sie als neuer Mandant; die Kurse
  müssen neu aufgenommen werden. Löschungen, die vor dem Adresswechsel
  vorgemerkt wurden, lehnt das Ziel ab; diese Inhalte müssen beim Ziel entfernt
  werden.

---

### Teil der eLeDia.ai-Suite (`feat10`)

**Was tut es?**
KI-Quellen fügt sich in die gemeinsame Oberfläche der eLeDia.ai-Suite ein.

**Wann nutze ich es?**
Bei Einrichtung, Überwachung und wenn Sie Hilfe brauchen.

**Bedienung**

- Einstellungs- und Reindex-Seite erscheinen unter dem Reiter **KI-Quellen**
  der Suite; die Aktivitätsauswahl bleibt in der gewohnten Kursoberfläche.
- **Hilfe zu KI-Quellen** auf der Aktivitätsauswahl öffnet diese Anleitung.
  Ohne Kurs ist die Hilfeseite der Administration vorbehalten.
- Der Reiter **Zustand** meldet unter „Aufnahmeziel“, ob das Ziel eingerichtet
  und erreichbar ist. Ist es eingerichtet, nennt er außerdem die
  „Dokumentformate“ und, sobald es etwas zu melden gibt, „Dokumente in
  Verarbeitung“, „Aktivitäten mit Fehler“, Störungen beim
  „Verarbeitungsstatus“, „Ausstehende Löschungen“ und „Kurse warten auf
  Indexierung“.

**Erwartetes Ergebnis**

Sie erreichen Einstellungen, Neuindexierung, Hilfe und Zustandsbericht an einer
Stelle.

**Einschränkungen / Hinweise**

- Ist KI-Quellen in der Funktionsliste der Suite deaktiviert, fehlen der
  Menüpunkt im Kurs und die Reindex-Seite; die Einstellungen bleiben erhalten.
