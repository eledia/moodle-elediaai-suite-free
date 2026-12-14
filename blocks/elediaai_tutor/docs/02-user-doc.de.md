# eLeDia.ai | KI-Tutor — Benutzer-Dokumentation

## Meta

Dieses Dokument beschreibt, **wie Lernende, Trainer/innen und Administrator/innen
mit dem eLeDia.ai Tutor (`block_elediaai_tutor`) arbeiten**. Es hat zwei
Aufgaben: das Produkt aus Nutzersicht erklären und die Bedienung der Features
(`featXX` aus `01-features.md`) dokumentieren. Es ist die **Quelle der Wahrheit
für die Nutzererfahrung**.

Deutsche Fassung. Die englische Fassung ist `02-user-doc.en.md`; beide sagen
inhaltlich dasselbe und werden gemeinsam geändert. Zur Laufzeit zeigt die
Hilfeseite der KI-Suite (`/local/elediaai_core/doc.php?component=block_elediaai_tutor`)
diese Datei für deutschsprachige Personen; sie liest `02-user-doc.<Sprache>.md`,
dann die Elternsprache, dann `02-user-doc.en.md` und erst zuletzt
`02-user-doc.md`. Dieser Meta-Abschnitt erscheint dort nicht. `02-user-doc.md`
ohne Sprachkürzel war eine wortgleiche Kopie von `02-user-doc.en.md` für das
frühere `../help.php` (seit Release 1.3.1 entfernt); sie ist nicht mehr
wortgleich, wird nur noch als letzte Rückfallstufe gelesen und hier nicht
bearbeitet (siehe `q25`, `q30` und `q32` in `04-tasks.md`). Dateien nicht
umbenennen oder verschieben.

Stand: Release 1.5.1 (`version.php` 2026121101). Oberfläche geprüft unter
Moodle 5.2 mit Theme Boost am 2026-12-09, die Karte des KI-Kursautors
(`feat21`) am 2026-12-11. Gerüst, Titel und Begriffe nach DevFlow-Revision
`8968967`, dem Redaktionsleitfaden der Suite
(`docs/redaktionsleitfaden-benutzerdoku.md` im Monorepo) und dem Glossar
(`moodle-glossar`). Die Bilder liegen unter `screenshots/de/`, Inventar und
Alt-Texte in `screenshots.md`.

### Verwendung

#### Für Menschen

Nutzen Sie dieses Dokument, um die Interaktion mit dem Tutor zu beschreiben,
Features verständlich und bedienbar zu halten, Abläufe, Schritte und erwartete
Ergebnisse festzuhalten und die Bedienbarkeit unabhängig von der
Implementierung zu prüfen. Leitfrage: Wie erlebt eine Person dieses Produkt?

#### Für KI

- Dieses Dokument ist die Quelle der Wahrheit für sichtbares Verhalten.
- Keine technischen Erklärungen.
- Konsistent mit `01-features.md` und `03-dev-doc.md`.
- Bei Unklarheit `qXX` in `04-tasks.md` anlegen.

### Was gehört hierher

Abläufe aus Nutzersicht, Schritt-für-Schritt-Bedienung, erwartete
Ergebnisse, Einschränkungen aus Nutzersicht, Anwendungsbeispiele.

### Was gehört nicht hierher

Implementierungsdetails und Architektur (`03-dev-doc.md`), Planung
(GitLab-Issue, Schritte einer Story in `04-tasks.md`), Bugs und Testprotokolle
(`05-quality.md`).

### Regeln

- Jedes Feature referenziert ein `featXX`.
- Sprache einfach und nutzerorientiert, keine Fachterminologie, Anweisungen
  handlungsorientiert. Leserinnen und Leser werden gesiezt.
- Bezeichnungen von Schaltflächen und Menüs stehen in „…“ genau so wie in der
  deutschen Oberfläche (`lang/de`), auch wo sie vom Glossar abweichen.
- Aktualisierung, sobald sich das sichtbare Verhalten ändert (sonst nicht
  „done“).
- Kapitel, ihre Namen und ihre Reihenfolge folgen dem Gerüst der Anleitung
  (DevFlow-README); im Teil „Funktionen bedienen“ gruppieren die Rollen
  „Für Teilnehmer/innen“, „Für Trainer/innen“ und „Für Administrator/innen“
  die Funktionsabschnitte (Redaktionsleitfaden).
- Die Abschnitte „Zielgruppen“, „Voraussetzungen und Einrichtung“,
  „Datenschutz“, „Grenzen“ und „FAQ und Fehlerbehebung“ bleiben Überschriften
  der zweiten Ebene: Aus diesem Dokument entstehen Handbuch und öffentliche
  Anleitung, PluginFlow prüft diese Abschnitte.
- Weil die Hilfeseite alles nach diesem Meta-Abschnitt anzeigt, stehen die
  Arbeitsregeln der Vorlage hier im Meta-Abschnitt und nicht am Dokumentende.

### Grundprinzip

Dieses Dokument erklärt, wie sich das Produkt für die Nutzenden anfühlt, nicht
wie es gebaut ist.

---

# Produkt-Nutzung — Übersicht

Der eLeDia.ai Tutor bringt einen KI-Tutor direkt in Moodle: als Karte im
Blockbereich eines Kurses, als Seitenleiste neben dem Kursinhalt, auf dem
Dashboard, als schwebende Schaltfläche auf Seiten ohne Tutor-Block, als eigene
Seite und in der Moodle App. Der Tutor erklärt, gibt Hinweise oder fragt ab.
Er arbeitet mit den Rechten der fragenden Person und nutzt nur Inhalte, die
diese Person in Moodle auch sehen darf.

## Zielgruppen

- **Teilnehmer/innen** stellen dem Tutor Fragen zum Kurs, lassen sich etwas erklären,
  holen sich Hinweise oder lassen sich abfragen.
- **Trainer/innen** stellen den Tutor im Kurs bereit, geben ihm Namen,
  Begrüßung, vorgeschlagene Fragen und Wissensbasis und sehen in der
  KI-Auswertung, wo Lernende Schwierigkeiten haben.
- **Administrator/innen** legen die Website-Einstellungen, Tutor-Profile und
  den Datenschutztext fest und entscheiden, was Trainer/innen je Tutor ändern
  dürfen.

## Hauptanwendungsfälle

- Lernende fragen im Kurs nach Inhalten und erhalten Antworten, die sagen,
  worauf sie beruhen.
- Lernende üben mit dem Tutor: Hinweise in Stufen statt fertiger Lösung oder
  eine geführte Abfrage mit mehreren Fragen.
- Trainer/innen richten in wenigen Minuten einen Tutor für ihren Kurs ein.
- Ein kursübergreifender Tutor antwortet aus einer gewählten Menge von Kursen
  und Kursbereichen.
- Trainer/innen lassen auswerten, wo die Fragen der Lernenden auf Lücken im
  Material zeigen.
- Die Website bietet den Tutor auf Seiten ohne Tutor-Block über eine
  schwebende Schaltfläche an.

## Typischer Ablauf

1. Die Administration richtet den Tutor ein und legt fest, was Trainer/innen
   ändern dürfen.
2. Trainer/innen fügen im Kurs den Block „eLeDia.ai | KI-Tutor“ hinzu und
   richten ihn ein: Name, Begrüßung, vorgeschlagene Fragen, Antwortquelle.
3. Lernende öffnen den Kurs, sehen die Karte des Tutors und klicken auf
   „Frage stellen“ oder auf eine vorgeschlagene Frage.
4. Der Tutor antwortet in der Seitenleiste; die Lernenden stellen Folgefragen,
   wechseln den Antwortstil oder lassen sich abfragen.
5. Die Trainer/innen sehen in der „KI-Auswertung“ ohne Namen, wie der Tutor
   genutzt wird und wo Material fehlt.

## Kernkonzepte (Benutzerperspektive)

- **Tutor-Block:** legt fest, wo der Tutor erscheint, wie er heißt und auftritt
  und aus welchem Material er antwortet. Je Seite gibt es höchstens einen
  Tutor-Block.
- **Antwortquelle:** „In Kursmaterialien verankert“ (der Tutor antwortet aus
  dem eingelesenen Kursmaterial) oder „Allgemeinwissen (nur LLM)“ (der Tutor
  antwortet aus dem Allgemeinwissen des Sprachmodells). Im zweiten Fall zeigt
  der Tutor oben den Hinweis „Allgemeinwissen-Modus — Antworten basieren nicht
  auf Ihren Kursmaterialien.“
- **Wissensbasis:** Kurse und Kursbereiche, aus denen ein Tutor antworten darf.
  Ohne Auswahl ist es der Kurs, in dem der Block steht.
- **Antwortstil:** „Erklären“, „Nur Hinweise“ oder „Abfragen“.
- **Gespräch:** Ihre Fragen und die Antworten des Tutors. Gespräche werden
  gespeichert und lassen sich im Gesprächsverlauf wieder öffnen, umbenennen
  und löschen.
- **Tutor-Profil (Vorlage):** ein gespeichertes Auftreten des Tutors mit
  Farben, Persona und Begrüßung, das die Administration auf die Website oder
  auf einzelne Blöcke anwendet.

## Voraussetzungen und Einrichtung

**Voraussetzungen**

- Moodle 4.5 bis 5.2. Diese Anleitung wurde unter Moodle 5.2 geprüft.
- Die Zusatzplugins der KI-Suite: „eLeDia.ai | KI-Chat-Engine“, der
  Webservice „Model Context Protocol“ und der Kern der Suite „eLeDia.ai |
  KI-Suite“. Für Antworten aus Kursmaterial außerdem „eLeDia.ai | KI-Quellen“
  und ein angebundener KI-Dienst. Für die Karte des KI-Kursautors (`feat21`)
  außerdem „eLeDia.ai | KI-Kursautor“.
- Lernende brauchen das Recht, den Tutor zu nutzen; Trainer/innen das Recht,
  den Block hinzuzufügen und einzurichten. Die Standardrollen bringen diese
  Rechte mit.

**Einrichtung durch die Administration**

1. Öffnen Sie *Website-Administration > Plugins > Blöcke > eLeDia.ai |
   KI-Tutor: Tutoren verwalten*. Die eigenen Seiten des Tutors tragen oben
   eine gemeinsame Reiterleiste: „Zustand“, „Einstellungen“, „Tutoren“,
   „Vorschau“, mit Sprüngen zu „LiteRAG“, „KI-Quellen“ und „MCP“,
   sofern installiert. (Der Menüpunkt *eLeDia.ai | KI-Tutor* daneben öffnet
   dieselben Einstellungen als einfache Moodle-Einstellungsseite ohne
   Reiterleiste.)
2. Unter „Einstellungen“ wählen Sie einen der Bereiche „Design“,
   „Gespräch & Anzeige“ oder „Technische Einstellungen“. Unter
   „Gespräch & Anzeige“ legen Sie unter anderem fest, ob „Globalen Chat
   aktivieren“, „Kurs-Chat aktivieren“, „Websiteweiter schwebender Tutor“
   und „Nur-LLM-Modus erlauben“ aktiviert sind, und pflegen den „Text
   der Datenschutzhinweise“.
3. Neben jedem Wert legt „Überschreiben erlauben“ fest, ob Trainer/innen ihn
   für ihren Tutor ändern dürfen.
4. Unter „Tutoren“ wenden Sie eine Vorlage auf die Website oder auf einzelne
   Blockinstanzen an (siehe „Tutor-Profile und Website-Einstellungen“ unten).
5. Die Verbindung zum KI-Dienst, Grenzen je Person (etwa Nachrichten je Tag)
   und die websiteweite Testsperre stellen Sie in den Einstellungen der
   KI-Chat-Engine ein (*Website-Administration > Plugins > Lokale Plugins*).
   Darauf verweist der Hinweis „Verbindung zum Agenten“ unter
   „Technische Einstellungen“.
6. Damit der Tutor aus Kursmaterial antwortet, lesen Sie den Kurs über
   KI-Quellen ein.

![Konfiguration des Tutors in der Website-Administration mit den Reitern „Zustand“, „Einstellungen“, „Tutoren“, „Vorschau“, „LiteRAG“, „KI-Quellen“ und „MCP“; gewählt sind „Einstellungen“ und der Bereich „Gespräch & Anzeige“ mit den Sprungmarken „Chat aktivieren“ bis „Datenschutz“, darunter „Proaktive Hinweise (Pilot)“. Sichtbar sind die aktivierten Einstellungen „Globalen Chat aktivieren“, „Kurs-Chat aktivieren“, „Websiteweiter schwebender Tutor“ und „Nur-LLM-Modus erlauben“, jeweils mit Standard „Ja“ und einer Erklärung.](screenshots/de/shot16-konfiguration-gespraech-de.png)

**Einrichtung durch Trainer/innen** steht unter „Tutor im Kurs bereitstellen
und einrichten“ (`feat17`).

## Datenschutz

- Ihre Nachricht und der Kurskontext gehen an den Tutor-Dienst; Moodle
  speichert Ihre Gespräche, damit Sie sie fortsetzen können. KI-Antworten
  können falsch sein. Diese Hinweise stehen jederzeit im Menü mit den drei
  Punkten im Kopf des Tutors unter „Datenschutzhinweise“.
- Der Browser spricht nur mit Moodle. Zugangsschlüssel und Adressen des
  KI-Dienstes bleiben auf dem Server.
- Der Tutor sieht nur, was die fragende Person in Moodle sehen darf.
- Das **Langzeitgedächtnis** ist standardmäßig deaktiviert und wird erst nach Ihrer
  Zustimmung genutzt.
- Mit „Alle meine Tutor-Daten löschen“ entfernen Sie Ihre Gespräche, die
  pseudonymisierten Fragen, Ihre Bestätigung, den Nachrichtenzähler und den
  Zugangsschlüssel des Tutors für Sie. Unterstützt der Tutor-Dienst die
  Fernlöschung, werden Ihre Gespräche auch dort gelöscht; sonst wenden Sie
  sich an Ihre Administration. Der Nachweis, dass Ihnen KI-Antworten gegeben
  wurden, und die Verbrauchsabrechnung der Website bleiben erhalten und werden
  nach der Frist Ihrer Administration anonymisiert oder entfernt.
- Eine Bestätigung der Datenschutzhinweise vor der ersten Nutzung ist
  standardmäßig nicht verlangt. Die Administration kann sie mit
  „Bestätigung bei der ersten Nutzung verlangen“ aktivieren.
- Trainer/innen sehen Rückmeldungen und Auswertungen nur zusammengefasst und
  ohne Namen; haben weniger als 5 verschiedene Personen beigetragen, zeigt die
  Auswertung keine Werte.
- Einzelheiten für den Betrieb stehen in `privacy.md`.

## Grenzen

- Der Tutor ersetzt keine Lehrperson. KI-Antworten können falsch sein; prüfen
  Sie wichtige Aussagen am Kursmaterial.
- Antworten aus dem Kursmaterial gibt es nur, wenn der Kurs eingelesen ist.
  Sonst antwortet der Tutor aus dem Allgemeinwissen des Sprachmodells (wenn
  die Website das erlaubt) oder ist nicht verfügbar.
- Je Seite gibt es höchstens einen Tutor-Block. Steht im Kurs schon einer,
  bietet „Block hinzufügen“ den Tutor dort nicht noch einmal an.
- Der Tutor bearbeitet keine Moodle-Inhalte für Sie und gibt keine Noten.
  Bei der Abfrage prüft der Tutor Ihre Antwort, Punkte gibt es nicht.
- Während eines laufenden Tests kann der Tutor gesperrt sein (siehe „Testsperre“).
- Erinnerungen im Langzeitgedächtnis lassen sich in Moodle nicht einzeln
  bearbeiten; Korrekturen sagen Sie dem Tutor im Gespräch.
- Die Auswertungen zeigen nichts, solange weniger als 5 verschiedene Personen
  den Tutor im Zeitraum genutzt haben.

## FAQ und Fehlerbehebung

**Der Tutor zeigt „Allgemeinwissen-Modus — Antworten basieren nicht auf Ihren
Kursmaterialien.“** Der Kurs ist nicht eingelesen oder der Tutor ist auf
„Allgemeinwissen (nur LLM)“ eingestellt. Trainer/innen sehen das in der
Einrichtung unter „Antwortquelle“. Lesen Sie den Kurs über KI-Quellen ein
oder wählen Sie eine „Wissensbasis“.

**Im Kurs ist keine Tutor-Karte zu sehen.** Öffnen Sie die Blockleiste
(Schaltfläche rechts oben unter der Navigationsleiste). Ist die Karte auch dort
nicht, hat der Kurs keinen Tutor-Block oder er ist für Ihre Rolle verborgen.

**Der Tutor ist im Block-Dialog nicht auswählbar.** Im Kurs steht bereits ein
Tutor-Block; je Seite ist nur einer möglich.

**„Gespräch exportieren“ ist grau.** Es ist noch kein Gespräch offen. Stellen
Sie zuerst eine Frage oder öffnen Sie ein Gespräch aus dem Verlauf.

**Der Tutor lehnt meine Nachricht ab und nennt einen Test.** Sie haben einen
Testversuch offen, und die Testsperre gilt. Nach der Abgabe können Sie den
Tutor wieder nutzen.

**Der Tutor antwortet nicht oder meldet, der Dienst sei nicht verfügbar.**
Versuchen Sie es nach kurzer Zeit erneut. Bleibt der Fehler, prüft die
Administration den Bereich „Zustand“ in der Konfiguration des Tutors und die
Verbindung in der KI-Chat-Engine.

**Eine Einstellung lässt sich im Block nicht ändern.** Die Administration hat
den Wert nicht für Blockinstanzen freigegeben; er folgt der Website-Einstellung.

**Die KI-Auswertung oder die Kennzahlen zeigen keine Werte.** Im gewählten
Zeitraum haben weniger als 5 verschiedene Personen den Tutor genutzt. Zu ihrem
Schutz werden keine Werte angezeigt. Wählen Sie einen längeren Zeitraum.

**Antworten erscheinen erst nach einer Wartezeit am Stück.** Der Webserver
puffert die fortlaufende Anzeige. Die Administration prüft „Antworten
fortlaufend anzeigen“ in der KI-Chat-Engine.

---

# Funktionen bedienen

Je Feature: wie Sie damit arbeiten. Die Bilder zeigen die deutsche Oberfläche
unter Theme Boost; Kursinhalte und Texte Ihrer Einrichtung können abweichen.

---

## Für Teilnehmer/innen

### Den Tutor im Kurs öffnen und fragen (`feat01`, `feat19`)

**Was tut es?** Der Tutor steht im Kurs als Karte in der Blockleiste: Bild oder
Symbol, Name, ein Satz zur Vorstellung, bis zu zwei vorgeschlagene Fragen und
„Frage stellen“. Ein Klick öffnet den Tutor als Seitenleiste am rechten Rand.

**Wann nutze ich es?** Wenn Sie beim Lernen eine Frage zum Kurs haben.

**Bedienung**

1. Öffnen Sie den Kurs. Ist die Blockleiste zu, öffnen Sie sie mit der
   Schaltfläche rechts oben.
2. Klicken Sie auf der Karte des Tutors auf „Frage stellen“ oder auf eine
   der vorgeschlagenen Fragen.
3. Geben Sie Ihre Frage in das Feld „Stellen Sie eine Frage…“ ein und drücken
   Sie Enter oder klicken Sie auf das Senden-Symbol. **Umschalt+Enter** fügt
   eine neue Zeile ein.
4. Lesen Sie die Antwort und stellen Sie bei Bedarf eine Folgefrage.
5. Mit „Schließen“ (X) im Kopf schließen Sie den Tutor.

![Kursseite „Klimawandel verstehen“ aus Sicht eines Lernenden mit den Abschnitten „Allgemeines“ (Forum „Ankündigungen“), „Grundlagen“, „Austausch“ und „Vertiefung“ und geöffneter Blockleiste. Darin die Karte des Tutors mit Symbol, Name „eLeDia.ai Tutor“, dem Satz „Ich beantworte Ihre Fragen zu diesem Kurs und helfe Ihnen beim Lernen.“ und der Schaltfläche „Frage stellen“.](screenshots/de/shot07-kurs-mit-block-de.png)

**Erwartetes Ergebnis** Die Seitenleiste zeigt Name und Bild des Tutors, die
Begrüßung, über der Eingabe die Zeile „Bezieht sich auf: <Kurs>“ und den
Antwortstil. Eine vorgeschlagene Frage wird sofort gesendet; „Frage stellen“
öffnet den Tutor mit leerem Feld.

![Kursseite „Klimawandel verstehen“ aus Sicht eines Lernenden mit geöffneter Seitenleiste des Tutors „eLeDia.ai Tutor“. Oben der Hinweis „Allgemeinwissen-Modus — Antworten basieren nicht auf Ihren Kursmaterialien.“, darunter die Begrüßung „Hallo! Ich bin Ihr eLeDia.ai Tutor. Fragen Sie mich zu Ihren Kursen, Aufgaben oder allem, was Sie gerade lernen.“ Unten „Bezieht sich auf: Klimawandel verstehen“, der Antwortstil „Erklären“, der Hinweis „Umschalt+Enter für eine neue Zeile“, das Eingabefeld „Stellen Sie eine Frage…“ und „Bereitgestellt von eLeDia.ai“. Im Kopf die Symbole für neues Gespräch, weitere Aktionen und Schließen.](screenshots/de/shot01-chat-geoeffnet-de.png)

**Einschränkungen / Hinweise**

- Auf einer Seite gibt es je Tutor genau einen Einstieg: Steht ein Tutor-Block
  auf der Seite, erscheint daneben keine schwebende Schaltfläche. Auf Seiten
  ohne Block (etwa Profil oder Aktivitäten) bietet der websiteweite Tutor eine
  schwebende Schaltfläche in der unteren Ecke an, wenn die Administration ihn
  aktiviert hat.
- Auf der Seite einer Aktivität nennt die Zeile über der Eingabe die Aktivität
  und den Kurs; die Aktivität geht dann mit jeder Frage als Kontext mit.
- Ab 80 % der höchsten Nachrichtenlänge zeigt ein Zähler die verbleibenden
  Zeichen; ist die Nachricht zu lang, lässt sie sich nicht senden.
- Die vorgeschlagenen Fragen auf der Karte erscheinen nur, wenn
  Trainer/innen oder die Administration welche hinterlegt haben.

---

### Kopf, Menü und Antwortstil (`feat13`)

**Was tut es?** Der Kopf des Tutors zeigt direkt nur „Neues Gespräch“ (Plus)
und „Schließen“ (X). Alles Weitere liegt im Menü mit den drei Punkten:
„Gesprächsverlauf“, „Datenschutzhinweise“, „Gespräch exportieren“ und
„Chat vergrößern“. Der Antwortstil ist ein Umschalter über dem Eingabefeld.

**Wann nutze ich es?** Wenn Sie ein neues Gespräch beginnen, weitere Aktionen
erreichen oder festlegen wollen, wie der Tutor antwortet.

**Bedienung**

1. Klicken Sie im Kopf auf die drei Punkte, um das Menü zu öffnen. Mit den
   Pfeiltasten wählen Sie einen Eintrag, Esc schließt das Menü.
2. Klicken Sie auf den Antwortstil über dem Eingabefeld (zum Beispiel
   „Erklären“) und wählen Sie:
   - „Erklären“ — Knappe, fachlich korrekte Erklärungen zu Ihrer Frage.
   - „Nur Hinweise“ — Leitfragen oder ein erster Schritt statt der Lösung;
     die Hinweise werden konkreter, wenn Sie nicht weiterkommen.
   - „Abfragen“ — Übungsfragen zum Thema: Ihre Antwort wird geprüft, und die
     Schwierigkeit passt sich an.
3. „Neues Gespräch“ (Plus) beginnt ein leeres Gespräch.

![Seitenleiste des Tutors im Kurs „Klimawandel verstehen“ aus Sicht eines Lernenden mit geöffnetem Menü unter den drei Punkten: „Gesprächsverlauf“, „Datenschutzhinweise“, „Gespräch exportieren“ (ausgegraut, weil noch kein Gespräch offen ist) und „Chat vergrößern“.](screenshots/de/shot14-weitere-aktionen-de.png)

![Seitenleiste des Tutors mit geöffnetem Antwortstil-Umschalter: „Erklären“ ist mit Häkchen gewählt, darunter „Nur Hinweise“ und „Abfragen“, jeweils mit einem erklärenden Satz.](screenshots/de/shot15-antwortstil-de.png)

**Erwartetes Ergebnis** Der gewählte Stil gilt ab Ihrer nächsten Nachricht.
„Gespräch exportieren“ lädt das offene Gespräch als Markdown-Datei mit
Datum, Fragen, Antworten, deren Herkunft und Quellen sowie dem Hinweis, dass
die Antworten von einer KI stammen.

**Einschränkungen / Hinweise**

- Legt der Tutor-Block einen Stil fest, zeigt der Umschalter ihn mit dem
  Hinweis „Von den Trainer/innen festgelegt“ und lässt sich nicht ändern.
- „Gespräch exportieren“ ist ausgegraut, solange kein Gespräch offen ist.
- „Chat vergrößern“ gibt es nur mit dem Premium-Zusatz der Suite.
- Trainer/innen sehen im Menü zusätzlich „KI-Auswertung“ (siehe
  „KI-Auswertung im Kurs“).

---

### Gesprächsverlauf, Umbenennen und Löschen (`feat01`, `feat13`, `feat20`)

**Was tut es?** Der Gesprächsverlauf zeigt Ihre gespeicherten Gespräche als
eigene Ansicht im Tutor, gruppiert nach „Heute“, „Gestern“,
„Letzte 7 Tage“ und „Älter“, jedes mit Titel und Datum. Als Titel trägt
ein Gespräch seine erste Frage, gekürzt auf 60 Zeichen.

**Wann nutze ich es?** Wenn Sie ein früheres Gespräch fortsetzen, wiederfinden,
umbenennen oder löschen wollen.

**Bedienung**

1. Öffnen Sie das Menü mit den drei Punkten und wählen Sie
   „Gesprächsverlauf“.
2. Klicken Sie auf ein Gespräch, um es fortzusetzen.
3. „Gespräche durchsuchen“ filtert die Liste. Passt nichts, zeigt
   „Suche zurücksetzen“ wieder alle Gespräche.
4. Der Stift benennt ein Gespräch um: Enter speichert, Esc bricht ab. Ein
   leerer Titel stellt die erste Frage wieder her.
5. Der Papierkorb löscht ein Gespräch.
6. „Zurück“ führt zum offenen Gespräch.

![Seitenleiste des Tutors im Kurs „Klimawandel verstehen“ mit dem Gesprächsverlauf: oben „Zurück“ und „Gesprächsverlauf“, das leere Suchfeld „Gespräche durchsuchen“, darunter unter „Heute“ die Gespräche „Worin unterscheiden sich Wetter und Klim…“ und „Was ist der Treibhauseffekt?“ mit Datum und Uhrzeit, jeweils mit Stift und Papierkorb.](screenshots/de/shot04-gespraechsverlauf-de.png)

**Erwartetes Ergebnis** Ein gelöschtes Gespräch verschwindet aus der Liste;
war es das offene Gespräch, beginnt der Tutor leer.

**Einschränkungen / Hinweise**

- Der Verlauf erscheint nur, wenn er auf der Website bzw. im Block
  aktiviert ist.
- Kursgespräche erscheinen nur im Kurs, allgemeine Gespräche nur im
  allgemeinen Tutor. Verlieren Sie den Zugang zum Kurs, sind dessen Gespräche
  über den Tutor nicht mehr erreichbar.

---

### Antworten mit Herkunft, Aktionen und Rückmeldung (`feat14`, `feat20`)

**Was tut es?** Direkt unter jeder Antwort sagt eine leise Zeile, worauf sie
beruht, etwa „KI · Allgemeinwissen des Sprachmodells“, „KI · aus 2
Kursquellen“ oder „KI · mit Moodle-Daten“. Darunter stehen Symbole zum
Kopieren und für „Hilfreich“ und „Nicht hilfreich“. Unter der jüngsten
Antwort folgen Vorschläge: die Aktionen „Einfacher“, „Ausführlicher“,
„Beispiel“, „Frag mich dazu ab“ und „Neu antworten“ in einer Zeile und
darunter Folgefragen. Damit die Antwort im Vordergrund bleibt, stehen zunächst
nur einige Vorschläge da; was keinen Platz hat, finden Sie unter
„Mehr Vorschläge“.

**Wann nutze ich es?** Wenn Sie prüfen wollen, worauf eine Antwort beruht, mit
der Antwort weiterarbeiten oder sagen wollen, ob sie Ihnen geholfen hat.

**Bedienung**

1. Klicken Sie bei Antworten aus Kursquellen auf „Herkunft prüfen“. Die
   Quellen erscheinen als Karten mit Art der Quelle, Name der Aktivität, einem
   wörtlichen Zitat und „Öffnen“, das zur Aktivität führt.
2. Klicken Sie auf einen Vorschlag oder eine Folgefrage. Der Tutor sendet die
   passende Bitte in Ihrem Namen; die frühere Antwort bleibt stehen.
3. Bewerten Sie eine Antwort mit „Hilfreich“ oder „Nicht hilfreich“. Bei
   „Nicht hilfreich“ können Sie einen Grund wählen: Falsch, Unverständlich,
   Passt nicht zur Frage, Quelle fehlt oder falsch, Sonstiges. Ein erneuter
   Klick auf die gewählte Schaltfläche nimmt die Rückmeldung zurück.
4. Während eine Antwort entsteht, beendet „Stopp“ sie. Haben Sie nach oben
   gescrollt, führt „Neue Antwort“ wieder nach unten.

![Kursseite „Klimawandel verstehen“ mit vergrößertem Chat des Tutors „eLeDia.ai Tutor“ aus Sicht eines Lernenden. Oben das Ende einer Antwort auf die Frage nach den Aufgaben des Arbeitsblatts zu den Treibhausgasen: „Diese drei Punkte sind exakt die Aufgaben, die im Arbeitsblatt aufgeführt sind [S1].“ Darunter die Herkunftszeile „KI · aus 1 Kursquelle · Herkunft prüfen“ und die Symbole für Kopieren, „Hilfreich“ und „Nicht hilfreich“. Es folgt die aufgeklappte Quellenkarte „Kursquelle“ mit dem Titel „Arbeitsblatt: Treibhausgase“, einem Zitat mit den drei Aufgaben und „Öffnen“, dann der Hinweis „Dieser Inhalt wurde von einer KI erzeugt.“ mit „Herkunftsnachweis ansehen“. Darunter die Vorschläge „Einfacher“, „Ausführlicher“, „Beispiel“, „Frag mich dazu ab“ und „Neu antworten“, die Folgefragen „Können Sie mir ein Beispiel aus dem Alltag nennen?“ und „Was ist daran der wichtigste Punkt?“ und „Mehr Vorschläge“. Unten „Bezieht sich auf: Klimawandel verstehen“, der Antwortstil „Erklären“ und das Eingabefeld.](screenshots/de/shot02-antwort-mit-herkunft-de.png)

**Erwartetes Ergebnis** Sie sehen zu jeder Antwort, ob sie aus dem
Kursmaterial, aus dem Allgemeinwissen des Sprachmodells oder aus Moodle-Daten
stammt, und können mit einem Klick weiterarbeiten.

**Einschränkungen / Hinweise**

- Die Administration oder Ihre Trainer/innen können die Vorschläge und
  Folgefragen deaktivieren oder eigene Folgefragen hinterlegen.
- Eine Quelle ohne Adresse zeigt nur ihren Namen. Für Moodle-Daten gibt es
  kein Zitat.
- Rückmeldungen sehen Trainer/innen nur zusammengefasst und ohne Namen.

---

### Abfragen, Hinweise in Stufen und Übung (`feat15`)

**Was tut es?** „Abfragen“ ist ein geführter Ablauf mit mehreren Fragen.
„Nur Hinweise“ gibt zuerst einen Hinweis, auf Wunsch einen zweiten und erst
danach die Lösung.

**Wann nutze ich es?** Wenn Sie Ihr Wissen prüfen oder eine Aufgabe selbst lösen
wollen, statt die Lösung zu lesen.

**Bedienung — Abfrage**

1. Wählen Sie im Antwortstil „Abfragen“ oder unter einer Antwort
   „Frag mich dazu ab“.
2. Wählen Sie unter „Wie viele Fragen?“ 3, 5 oder 10 Fragen und klicken Sie
   auf „Abfrage starten“ (oder „Nicht jetzt“).
3. Beantworten Sie jede Frage im Eingabefeld. Eine Leiste über der Eingabe
   zeigt, bei welcher Frage Sie sind.
4. „Beenden“ beendet die Abfrage jederzeit; „Weiter üben“ beginnt neu.

![Vergrößerter Chat des Tutors im Kurs „Klimawandel verstehen“ während einer Abfrage. Oben die Antwort des Lernenden „Kohlendioxid, vor allem aus der Verbrennung von Kohle, Öl und Gas.“ mit dem angehängten Zusatz „(Bitte geben Sie mir eine Rückmeldung zu meiner Antwort und stellen Sie dann Frage 2 von 3.)“. Darunter die Antwort des Tutors „Gut gemacht! Kohlendioxid (CO₂) stammt tatsächlich vor allem aus der Verbrennung von fossilen Brennstoffen wie Kohle, Öl und Erdgas.“ mit „Frage 2 von 3: Nennen Sie ein weiteres wichtiges Treibhausgas und geben Sie ein Beispiel für seine Hauptquelle.“, die Herkunftszeile „KI · aus 3 Kursquellen · Herkunft prüfen“, die Symbole für Kopieren und Rückmeldung und die Vorschläge „Einfacher“ bis „Neu antworten“. Über der Eingabe die Leiste „Frage 2 von 3“ mit einem zu zwei Dritteln gefüllten Fortschrittsbalken und der Schaltfläche „Beenden“; der Antwortstil steht auf „Abfragen“.](screenshots/de/shot03-folgefrage-de.png)

**Bedienung — Hinweise in Stufen**

1. Wählen Sie den Antwortstil „Nur Hinweise“ und stellen Sie Ihre Frage.
2. „Nächster Hinweis“ bittet um einen konkreteren Hinweis.
3. „Lösung zeigen“ bittet um die Lösung.

**Erwartetes Ergebnis** Nach jeder Antwort gibt der Tutor eine Rückmeldung; am
Ende einer Abfrage fasst er zusammen, welche Themen sicher und welche unsicher
wirkten.

**Einschränkungen / Hinweise**

- Punkte gibt es nicht; die Antwort prüft der Tutor.
- Haben Ihre Trainer/innen den Stil auf „Nur Hinweise“ festgelegt, wird keine
  Lösung angeboten.
- Stehen im Kurs Selbstlern-Quizzes zur Verfügung, führt
  „Als Selbstlern-Quiz üben“ zur Erstellung eines Selbstlern-Quiz mit dem
  Thema des Gesprächs.

---

### Erklär mir das (`feat14`)

**Was tut es?** Der Tutor erklärt Text, den Sie auf einer Seite markieren.

**Wann nutze ich es?** Wenn Sie beim Lesen eine Stelle im Inhalt nicht
verstehen.

**Bedienung** Markieren Sie auf einer Seite mit Tutor Text im Inhalt. Darunter
erscheint „Erklär mir das“. Mit der Tastatur erreichen Sie die
Schaltfläche nach dem Markieren mit Tab; Esc blendet sie aus.

**Erwartetes Ergebnis** Ein Klick öffnet den Tutor und bittet um eine
Erklärung des markierten Textes.

**Einschränkungen / Hinweise** Sehr langer Text wird gekürzt, und Sie erhalten
dazu einen Hinweis. Neben einem laufenden Test wird die Schaltfläche nicht
angeboten.

---

### Den Tutor aus der Suchzeile fragen (`feat09`)

**Was tut es?** Sie stellen dem Tutor eine Frage direkt aus der Suchzeile der
Navigationsleiste.

**Wann nutze ich es?** Wenn Sie eine Frage haben, ohne den Tutor erst zu öffnen.

**Bedienung** Tippen Sie Ihre Frage in die Zeile „Fragen, finden, öffnen“ der
Navigationsleiste (oder öffnen Sie sie mit Strg+K bzw. Befehl+K) und drücken Sie
Tab, oder wählen Sie die Zeile „Den Tutor fragen: …“ und drücken Sie Enter.

**Erwartetes Ergebnis** Der Tutor der Seite öffnet sich und stellt die Frage,
als hätten Sie sie dort eingetippt. Verlangt die Website vorher eine
Bestätigung der Datenschutzhinweise, steht die Frage im Eingabefeld, bis Sie
bestätigt und gesendet haben.

**Einschränkungen / Hinweise** Auf Seiten ohne Tutor bietet die Zeile ihn nicht
an.

---

### Ein Gespräch fortsetzen (`feat11`)

**Was tut es?** Ein Link führt Sie zurück in ein Gespräch, dort, wo es
weitergeht.

**Wann nutze ich es?** Wenn Sie ein Gespräch mit dem Tutor später fortsetzen
wollen.

**Bedienung** Folgen Sie einem Link „Gespräch fortsetzen“ oder „Letztes
Gespräch fortsetzen“ (etwa auf der Seite „Heute“ des Themes eLeDia.ai).

**Erwartetes Ergebnis** Die Seite öffnet sich dort, wo das Gespräch
weitergeht, mit geöffnetem Tutor, dem gewählten Gespräch und dem Fokus im
Eingabefeld.

**Einschränkungen / Hinweise** Ist der Kurs nicht mehr zugänglich oder steht
dort kein Tutor mehr, wird kein Link angeboten.

---

### Hell und dunkel (`feat10`)

**Was tut es?** Ist für den Tutor keine Farbe eingestellt, folgt er der
Darstellung der Seite.

**Wann nutze ich es?** Wenn Sie ein Theme im Dunkelmodus verwenden.

**Bedienung** Nicht anwendbar: Der Tutor folgt der Darstellung der Seite von
selbst; es gibt nichts zu bedienen.

**Erwartetes Ergebnis** Mit einem Theme im Dunkelmodus (etwa eLeDia.ai) ist
auch der Tutor dunkel. Unter Boost bleibt er hell.

**Einschränkungen / Hinweise** Hat die Website oder der Block eigene Farben,
bleibt er in beiden Modi so, wie er eingestellt ist.

---

### Datenschutzhinweise, Langzeitgedächtnis und Löschen (`feat04`, `feat08`)

**Was tut es?** Die Datenschutzhinweise sagen kurz, was mit Ihren Daten
geschieht. Dort aktivieren oder deaktivieren Sie das Langzeitgedächtnis und löschen
Ihre Tutor-Daten.

**Wann nutze ich es?** Wenn Sie wissen wollen, was mit Ihren Daten geschieht,
wenn Sie das Langzeitgedächtnis nutzen oder beenden oder Ihre Tutor-Daten
löschen wollen.

**Bedienung**

1. Öffnen Sie im Kopf des Tutors das Menü mit den drei Punkten und wählen Sie
   „Datenschutzhinweise“.
2. „Mehr erfahren“ klappt den vollständigen Text auf und wieder zu.
3. Unter „Langzeitgedächtnis (optional)“ erlauben Sie dem Tutor mit dem
   Kästchen, sich Informationen über Gespräche hinweg zu merken.
4. Wo angeboten, zeigt „Ansehen, was der Tutor sich über mich gemerkt hat“
   die gespeicherten Erinnerungen nach Kategorie und Notizen zu Ihren
   Gesprächen mit Kurs und Datum. Ist nichts gespeichert, steht dort „Es ist
   nichts gespeichert.“
5. „Alle meine Tutor-Daten löschen“ löscht Ihre Tutor-Daten.

![Dialog „Datenschutzhinweise“ über der Kursseite: ein kurzer Hinweis, dass KI-Antworten falsch sein können, was an den Tutor-Dienst geht und dass Moodle die Gespräche speichert, darunter „Mehr erfahren“. Es folgen der Abschnitt „Langzeitgedächtnis (optional)“ mit dem nicht angehakten Kästchen „Dem Tutor erlauben, sich Informationen über Gespräche hinweg zu merken (Langzeitgedächtnis)“, der Abschnitt „Ihre Daten löschen“ mit einer Erklärung, was gelöscht wird und was erhalten bleibt, und die Schaltfläche „Alle meine Tutor-Daten löschen“.](screenshots/de/shot05-datenschutzhinweise-de.png)

**Erwartetes Ergebnis** Deaktivieren Sie das Langzeitgedächtnis, fragt der Tutor
nach, weil alles Gemerkte sofort und endgültig gelöscht wird. Wo die Einsicht
aus Schritt 4 angeboten wird, prüfen Sie dort mit „Vorher ansehen“ zuerst,
was gespeichert ist. Abbrechen oder Schließen lässt das Gedächtnis
aktiviert. Nach dem Löschen aller Daten meldet der
Tutor das Ergebnis, auch wenn die Löschung beim Tutor-Dienst nicht gelang.

**Einschränkungen / Hinweise** Der Text der Datenschutzhinweise kann von Ihrer
Einrichtung stammen und von der Abbildung abweichen. Das Langzeitgedächtnis
gibt es nur, wenn die Website es anbietet.

---

### Moodle App (`feat01`, `feat19`)

**Was tut es?** Weil Blöcke von Drittanbietern in der Moodle App nicht wie im
Web erscheinen, bringt der Tutor eine eigene Seite mit
(`/blocks/elediaai_tutor/view.php`, im Kurs mit `?courseid=<Kurs-ID>`).

**Wann nutze ich es?** Wenn Sie den Tutor in der Moodle App nutzen.

**Bedienung** Fragen Sie auf der Seite des Tutors wie im Web (siehe „Den Tutor
im Kurs öffnen und fragen“). Mit der Website-Einstellung „Dashboard-Variante
in der App“ zeigt der Eintrag des Tutors im Hauptmenü der App Begrüßung und
vorgeschlagene Fragen wie auf dem Dashboard.

**Erwartetes Ergebnis** Der Tutor antwortet in der App wie im Web.

**Einschränkungen / Hinweise** Anmeldung, Einschreibung, Rechte und Grenzen
gelten wie im Web.

---

### Barrierefreiheit (`feat13`, `feat14`)

**Was tut es?** Der Tutor ist per Tastatur bedienbar und für Screenreader
ausgezeichnet.

**Wann nutze ich es?** Wenn Sie mit Tastatur, Screenreader oder reduzierter
Bewegung arbeiten.

**Bedienung** Der Tutor ist per Tastatur bedienbar; Menüs schließen mit Esc.

**Erwartetes Ergebnis** Neue Antworten werden Screenreadern angesagt,
KI-Antworten als „KI-generierte Antwort“.

**Einschränkungen / Hinweise** Reduzierte Bewegung wird berücksichtigt,
Fokuszustände sind sichtbar.

---

## Für Trainer/innen

### Tutor im Kurs bereitstellen und einrichten (`feat17`, `feat03`)

**Was tut es?** Trainer/innen fügen den Tutor als Block hinzu und richten ihn
auf einer Seite ein: Name und Bild, Begrüßung, vorgeschlagene Fragen,
Antwortquelle und Antwortstil. Alles Weitere, was die Administration
freigibt, liegt im eingeklappten „Expertenmodus“. Eine „Live-Vorschau“
zeigt den Tutor so, wie Lernende ihn sehen.

**Wann nutze ich es?** Wenn Sie Ihren Lernenden im Kurs einen Tutor anbieten
oder ändern wollen, wie er auftritt und woraus er antwortet.

**Bedienung — Block hinzufügen**

1. Aktivieren Sie oben rechts „Bearbeiten“.
2. Klicken Sie in der Blockleiste auf „Block hinzufügen“.
3. Wählen Sie „eLeDia.ai | KI-Tutor“.

![Dialog „Block hinzufügen“ im Kurs „Erneuerbare Energien“ mit aktiviertem „Bearbeiten“: eine alphabetische, scrollbare Liste verfügbarer Blöcke von „Aktivitätsergebnisse …“ bis „Mentoren“, darunter „eLeDia.ai | KI-Tutor“; unten die Schaltfläche „Abbrechen“.](screenshots/de/shot06-block-hinzufuegen-de.png)

**Bedienung — Einrichten**

1. Öffnen Sie im Aktionsmenü des Blocks (drei Punkte) „'eLeDia.ai | KI-Tutor'
   konfigurieren“. Die Seite „Einstellungen“ öffnet sich mit den Reitern
   „Einstellungen“, „Tutor“, „Vorschau“ und „MCP-Tokens“.
2. Tragen Sie unter „Persona-Name“ den Namen ein und laden Sie bei Bedarf einen
   „Gesprächs-Avatar“ hoch.
3. Schreiben Sie die „Begrüßungsnachricht“.
4. Tragen Sie unter „Vorgeschlagene Fragen“ bis zu sechs Fragen ein: je eine
   „Beschriftung“ (Text der Schaltfläche) und einen „gesendeten Text“ (ohne
   ihn wird die Beschriftung gesendet).
5. Prüfen Sie „Antwortquelle“ und wählen Sie bei Bedarf eine
   „Wissensbasis“ aus Kursbereichen und Kursen.
6. Legen Sie „Standard-Antwortstil“ und „Stilwechsel erlauben“ fest.
7. Klicken Sie auf „Änderungen speichern“.

![Seite „eLeDia.ai | KI-Tutor | Einstellungen (Klimawandel verstehen)“ unter „Kurse / Naturwissenschaften / KLIMA-101“ mit den Reitern „Einstellungen“, „Tutor“, „Vorschau“ und „MCP-Tokens“, darunter „Blockinstanz bearbeiten“ mit kurzer Erklärung, der Link „Hilfe zu eLeDia.ai Tutor“, das Feld „Persona-Name“ mit „Klima-Tutor“ und das Feld „Gesprächs-Avatar“ mit Ablagefläche für Dateien und den erlaubten Bildformaten.](screenshots/de/shot08-instanz-einstellungen-de.png)

![Felder „Begrüßungsnachricht“ mit „Hallo! Ich bin der Klima-Tutor. Ich beantworte Ihre Fragen zu den Materialien dieses Kurses.“ und „Vorgeschlagene Fragen“ mit Erklärtext; Frage 1 mit Beschriftung „Treibhauseffekt“ und gesendetem Text „Was ist der Treibhauseffekt?“, Frage 2 mit „Wetter und Klima“ und „Worin unterscheiden sich Wetter und Klima?“ (die gesendeten Texte im Feld gekürzt), Fragen 3 bis 6 leer. Rechts die schwebende „Live-Vorschau“ mit dem Tutor „Klima-Tutor“, dem Hinweis zum Allgemeinwissen-Modus, der Begrüßung, den Fragen „Treibhauseffekt“ und „Wetter und Klima“, „Bezieht sich auf: Klimawandel verstehen“ und dem Antwortstil „Erklären“.](screenshots/de/shot11-instanz-begruessung-de.png)

![Unterer Teil der Einrichtung: leere Felder ab „Frage 4: gesendeter Text“ bis Frage 6, „Antwortquelle“ mit dem Hinweis „Allgemeinwissen (nur LLM) — dieser Kurs hat keine eingelesene Wissensbasis, daher sind verankerte Antworten nicht verfügbar. Markieren Sie den Kurs für die Ingestion, um sie zu aktivieren.“, „Wissensbasis“ mit „Keine Auswahl“ und Suchfeld, „Standard-Antwortstil“ und „Stilwechsel erlauben“ auf „Website-Standard verwenden“, der eingeklappte „Expertenmodus“ und die Schaltflächen „Änderungen speichern“ und „Abbrechen“. Unten rechts die eingeklappte „Live-Vorschau“.](screenshots/de/shot09-instanz-wissensbasis-de.png)

**Bedienung — Expertenmodus**

1. Klicken Sie auf „Expertenmodus“, um ihn aufzuklappen (oder drücken Sie
   Enter).
2. Lesen Sie den Warnhinweis. Danach folgen unter anderem
   „Blockeinstellungen“ („Blocktitel“, „Kurskontext übergeben“,
   „Tägliches Nachrichtenlimit“, „Diesen Tutor importieren / exportieren …“),
   „Persona & System-Prompt“ (Rolle, Tonfall, Zielgruppe, Eigene
   Anweisungen), Farben und Darstellung, „Anpassung des Tutors“ (unter anderem
   „Anzeigemodus“, „Breite des Chatfensters“, „Gesprächsverlauf“,
   „Während Tests sperren“), Symbol und Absicht der vorgeschlagenen Fragen,
   „Angebote unter der Antwort“, Dashboard-Modus, „Start-Schaltfläche“ sowie
   „Logo & Avatar“.
3. Leere Felder folgen den Website-Einstellungen.

![Aufgeklappter „Expertenmodus“: Warnhinweis „Diese Werte können Darstellung und Verhalten des Tutors stark verändern. Leere Felder folgen den Website-Einstellungen. …“, darunter „Blockeinstellungen“ mit „Blocktitel“ „eLeDia.ai | KI-Tutor“, „Kurskontext übergeben“ „Ja“, „Tägliches Nachrichtenlimit“ „-1“ und der Schaltfläche „Diesen Tutor importieren / exportieren …“, dann „Persona & System-Prompt“ mit leeren Feldern „Rolle“, „Tonfall“, „Zielgruppe“ und „Eigene Anweisungen“ und der Beginn von „Akzentfarben“ mit dem Farbwähler für „Akzentfarbe“.](screenshots/de/shot10-instanz-expertenmodus-de.png)

**Erwartetes Ergebnis** Die Live-Vorschau zeigt Änderungen schon vor dem
Speichern, einschließlich der Zeile „Bezieht sich auf“. Aus der Vorschau lässt
sich nichts senden. Nach dem Speichern sehen Lernende den Tutor so im Kurs.

**Einschränkungen / Hinweise**

- Jedes Feld erscheint nur, wenn die Administration es für Blockinstanzen
  freigegeben hat.
- „Tägliches Nachrichtenlimit“: -1 = Website-Voreinstellung, 0 = unbegrenzt,
  sonst Nachrichten je Person und Tag.
- Die „Live-Vorschau“ lässt sich verschieben und mit dem Strich oben rechts
  einklappen.
- Ohne eingelesenes Kursmaterial zeigt „Antwortquelle“ nur einen Hinweis
  statt einer Auswahl.

---

### Testsperre (`feat07`)

**Was tut es?** Der Tutor kann Nachrichten ablehnen, solange eine Person
einen Testversuch offen hat; statt einer Antwort nennt er den Test.

**Wann nutze ich es?** Wenn der Tutor während eines Tests nicht helfen soll
oder ausdrücklich helfen darf.

**Bedienung** Stellen Sie im Expertenmodus der Einrichtung „Während Tests
sperren“ ein:

- „Website-Standard verwenden“ — was die Website-Einstellungen des Tutors
  sagen.
- „Wie in der Chat-Engine eingestellt“ — die Website-Einstellung „Chat
  während Tests sperren“ der KI-Chat-Engine.
- „Sperren“ / „Nicht sperren“ — für diesen Tutor, unabhängig von der
  Website.

**Erwartetes Ergebnis** Jeder offene Versuch zählt, in jedem Kurs.
Vorschauversuche und Tests, die die Person nicht mehr erreichen kann, zählen
nicht. Auf den Seiten eines laufenden Versuchs erscheint der Tutor nur, wenn
ausdrücklich „Nicht sperren“ gilt. In Tests mit Browsersicherheit
(Vollbild-Popup mit JavaScript-Sicherheit) und im Safe Exam Browser erscheint
er nie.

**Einschränkungen / Hinweise** Personen mit dem Recht, den Chat während Tests
zu nutzen (standardmäßig Trainer/innen), sind ausgenommen.

---

### KI-Auswertung im Kurs (`feat18`, `feat06`)

**Was tut es?** Die Seite „KI-Auswertung“ zeigt für einen Kurs, ohne Namen,
was der Tutor bewirkt und wo Material fehlt: „Kennzahlen“,
„Rückmeldungen“, „Themen“ und eine „KI-Analyse“.

**Wann nutze ich es?** Wenn Sie wissen wollen, wie Lernende den Tutor nutzen
und wo Ihr Kursmaterial Lücken hat.

**Bedienung**

1. Öffnen Sie im Kurs „Mehr“ → „KI-Auswertung“ oder im Menü des Tutors
   (drei Punkte) „KI-Auswertung“.
2. Wählen Sie unter „Zeitraum“ die letzten 7, 30 oder 90 Tage.
3. Klicken Sie unter „KI-Analyse“ auf „Analyse erstellen“, damit die KI
   zusammenfasst, womit Lernende Schwierigkeiten haben, und Maßnahmen
   vorschlägt.
4. „Fragen im Wortlaut in den Kurs-Einblicken“ führt zu den Kurs-Einblicken
   der Suite.

![Seite „eLeDia.ai | KI-Tutor | KI-Auswertung“ im Kurs „Klimawandel verstehen“: Erklärsatz, Auswahl „Zeitraum“ mit „Letzte 30 Tage“, der Link „Fragen im Wortlaut in den Kurs-Einblicken“, dann die Abschnitte „Kennzahlen“ und „Themen“ mit dem Hinweis, dass weniger als 5 verschiedene Personen beteiligt waren und deshalb keine Werte angezeigt werden, dazwischen „Rückmeldungen“ mit „In diesem Zeitraum hat noch niemand eine Antwort bewertet.“ und zuletzt „KI-Analyse“ mit Erklärsatz und der Schaltfläche „Analyse erstellen“.](screenshots/de/shot12-ki-auswertung-de.png)

**Erwartetes Ergebnis** Die Abschnitte zeigen Werte, sobald genug
verschiedene Personen beteiligt sind. Themen mit wenig Kursmaterial tragen
einen Hinweis, dass Quellen fehlen, mit einem Link zum Ergänzen. Die KI-Analyse entsteht meist in 10 bis 30
Sekunden und ist als KI-generiert gekennzeichnet. Danach steht daneben, wann
sie erstellt wurde („Erstellt am …“), und die Schaltfläche heißt
„Neu erstellen“.

**Einschränkungen / Hinweise** Jeder Abschnitt zeigt nur dann Werte, wenn
mindestens 5 verschiedene Personen dahinterstehen. Die Seite sehen
Trainer/innen mit dem Recht auf die Auswertung des Tutors oder auf die
Kurs-Einblicke der Suite. Die KI-Analyse wird erst erstellt, wenn in den
letzten 30 Tagen mindestens 5 verschiedene Personen Fragen gestellt haben.
Haben Sie der KI-Nutzungsrichtlinie von Moodle noch nicht zugestimmt, fragt
Moodle vorher danach.

---

### Einen Kurs mit dem KI-Kursautor aus dem Chat anlegen (`feat21`)

**Was tut es?** Wünschen Sie sich im Gespräch mit dem Tutor einen Kurs, gibt
der Tutor den Auftrag an den KI-Kursautor weiter; die Gliederung entsteht
danach im Hintergrund. Den Stand Ihres neuesten Auftrags zeigt der Tutor als
Karte „KI-Kursautor“ am Ende des Gesprächs: während die Gliederung erstellt
wird, wenn sie auf Ihre Bestätigung wartet, während der Kurs geschrieben wird
und wenn er fertig ist oder nicht erzeugt werden konnte.

**Wann nutze ich es?** Wenn Sie im Tutor einen Kurs gewünscht haben und die
Gliederung prüfen, bestätigen oder verwerfen wollen.

**Voraussetzungen** Auf der Website ist „eLeDia.ai | KI-Kursautor“
installiert, aktiviert und freigeschaltet, und Sie dürfen mit ihm einen Kurs
erstellen. Sonst erscheint keine Karte.

**Bedienung**

1. Öffnen Sie den Tutor. Wartet eine Gliederung auf Ihre Bestätigung, steht die
   Karte ohne Nachfrage als letzter Eintrag im Gespräch: der Titel des Kurses,
   der Stand „Die Gliederung wartet auf Ihre Bestätigung“, ein Satz dazu, was
   die Bestätigung bewirkt, und das Ziel.

   ![Kursseite „Klimawandel verstehen“ mit geöffneter Seitenleiste des Tutors „eLeDia.ai Tutor“. Unter der Begrüßung steht als letzter Eintrag im Gespräch die Karte „KI-Kursautor“ mit dem Titel „Wetter und Klima im Alltag“, dem Stand „Die Gliederung wartet auf Ihre Bestätigung“, dem Satz „Mit der Bestätigung werden die Inhalte für 3 Abschnitte mit einem KI-Aufruf je Abschnitt erstellt und in den vorhandenen Kurs „Klimawandel verstehen“ eingefügt.“, „Ziel: Klimawandel verstehen“, dem eingeklappten „Gliederung und Lernziele anzeigen“, den Schaltflächen „Ja, Kurs erzeugen“ und „Verwerfen“ und dem Hinweis „Vor Ihrer Bestätigung wird nichts angelegt.“ Darunter die Eingabe des Tutors.](screenshots/de/shot18-kursautor-karte-de.png)

2. Klicken Sie auf „Gliederung und Lernziele anzeigen“, um die Abschnitte und
   die Lernziele mit ihrer Stufe zu sehen.
3. Soll die Gliederung anders werden, beschreiben Sie im Feld „Kommentar zur
   Gliederung“, was sich ändern soll (bis zu 1000 Zeichen; der Zähler unter dem
   Feld nennt die verbleibenden Zeichen), und klicken Sie auf „Überarbeiten
   lassen“. Die Karte meldet „Die Gliederung wird überarbeitet …“ und
   aktualisiert sich selbst. Die neue Gliederung kommt mit der eigenen
   Darstellung der KI zu den Änderungen (sie muss nicht zur Liste passen) und
   einer Liste dessen, was sich tatsächlich geändert hat.
4. „Frühere Fassungen“ listet die bisherigen Gliederungen. „Diese Fassung
   wählen“ macht eine davon wieder zur aktuellen, ohne neuen KI-Aufruf.
5. Klicken Sie auf „Ja, Kurs erzeugen“ oder auf „Verwerfen“.
6. Ist der Kurs fertig, öffnet „Kurs öffnen“ ihn. „Hinweis schließen“
   blendet eine abgeschlossene Karte aus.

**Erwartetes Ergebnis** Nach „Ja, Kurs erzeugen“ zeigt die Karte „Der Kurs
wird geschrieben …“ mit dem Fortschritt in Prozent und zuletzt „Der Kurs ist
fertig“ mit „Kurs öffnen“. Nach „Verwerfen“ steht dort „Die Gliederung
wurde verworfen. Es wurde kein Kurs angelegt.“ Konnte der Kurs nicht erzeugt
werden, nennt die Karte den Grund. Vor Ihrer Bestätigung wird nichts angelegt.

**Einschränkungen / Hinweise**

- Die Karte zeigt nur Ihren neuesten Auftrag. Gestartet wird ein Auftrag nur im
  Gespräch, nicht auf der Karte.
- Das Überarbeiten verlangt den KI-Kursautor ab 1.10.0. Die Zahl der
  Überarbeitungen je Auftrag ist begrenzt; an der Grenze entfallen Feld und
  „Überarbeiten lassen“, bestätigen, verwerfen und eine frühere Fassung wählen
  bleiben möglich. Frühere Fassungen lassen sich nur wählen, solange die
  Gliederung auf Ihre Bestätigung wartet. Klappt eine Überarbeitung nicht,
  sagt die Karte das, und die Gliederung bleibt, wie sie war.
- Die Karte bleibt der letzte Eintrag im Gespräch, auch nach einer neuen
  Nachricht und nach „Neues Gespräch“.
- Solange der Tutor zu sehen ist, aktualisiert die Karte den Stand von selbst,
  höchstens 30 Minuten lang. Danach steht dort „Der Stand wird nicht mehr
  automatisch aktualisiert.“, und „Erneut prüfen“ fragt den Stand noch einmal
  ab. Liegt der Tab im Hintergrund, wird nicht nachgefragt.
- Lehnt der KI-Kursautor Ihre Entscheidung ab, etwa weil Sie in den Zielkurs
  nicht schreiben dürfen, zeigt die Karte seine Meldung; der Auftrag bleibt
  unverändert.
- Zeigt der Tutor im Gespräch selbst eine Karte zur selben Gliederung, lassen
  sich deren Schaltflächen nicht bedienen. Ein Hinweis sagt, dass die
  Gliederung auf der Karte des KI-Kursautors am Ende des Gesprächs bearbeitet
  wird.

---

### Proaktive Hinweise (Pilot) (`feat16`)

**Was tut es?** Ein freiwilliger Pilot, standardmäßig deaktiviert. Lernende erhalten
eine Moodle-Mitteilung, wenn eine Aufgabe oder ein Test bald fällig ist und sie
noch nichts abgegeben haben, oder wenn auf ihre eigene Forenfrage seit 48
Stunden niemand geantwortet hat.

**Wann nutze ich es?** Wenn der Tutor Lernende an Fälliges und an
unbeantwortete Forenfragen erinnern soll.

**Bedienung**

1. Die Administration aktiviert den Pilot unter „Gespräch & Anzeige“ →
   „Proaktive Hinweise (Pilot)“ und legt Vorlaufzeit, Hinweise je Person
   und Woche und das Versandfenster fest.
2. Trainer/innen aktivieren ihn danach im Expertenmodus ihres Tutors
   („Proaktive Hinweise in diesem Kurs (Pilot)“).

**Erwartetes Ergebnis** Lernende erhalten dann die Mitteilungen. Der Link
„Den Tutor dazu fragen“ öffnet den Kurs mit geöffnetem Tutor und einer
vorbereiteten Frage im Eingabefeld; gesendet wird erst, wenn Sie senden.

**Einschränkungen / Hinweise** Abstellen lassen sich die Hinweise in den
Mitteilungseinstellungen unter „Hinweise des Tutors (Pilot)“.

---

## Für Administrator/innen

### Kennzahlen des Tutors (`feat12`)

**Was tut es?** Die Seite „Kennzahlen des Tutors“ zeigt ohne Namen, wie der
Tutor auf der Website oder in einem Kurs genutzt wird.

**Wann nutze ich es?** Wenn Sie als Administrator/in die Nutzung des Tutors
überblicken wollen.

**Bedienung** Öffnen Sie als Administrator/in *Website-Administration >
Berichte > Kennzahlen des Tutors*. Wählen Sie „Bereich“ (Gesamte Website oder
ein Kurs mit Tutor) und „Zeitraum“.

![Seite „Kennzahlen des Tutors“ unter dem Reiter „Berichte“ der Website-Administration: Erklärsatz „Wie der Tutor genutzt wird, gezählt ohne Namen. Die Ansicht legt keine Zielwerte fest.“, Auswahl „Bereich“ mit „Gesamte Website“ und „Zeitraum“ mit „Letzte 30 Tage“, der Hinweis, dass weniger als 5 verschiedene Personen den Tutor genutzt haben und deshalb keine Werte angezeigt werden, und der Satz zur Löschung von Daten, die älter als 90 Tage sind.](screenshots/de/shot13-kennzahlen-de.png)

**Erwartetes Ergebnis** Die Seite zeigt ohne Namen unter anderem aktive
Fragende, den Anteil quellenbasierter Antworten, Fragen je Gespräch, Fehler-
und Ablehnungsquote und die Antwortzeit sowie, wie oft der Tutor geöffnet und
seine Angebote genutzt wurden. Zielwerte legt die Seite nicht fest.

**Einschränkungen / Hinweise** Haben im Zeitraum weniger als 5 verschiedene
Personen den Tutor genutzt, zeigt die Seite keine Werte. Daten älter als die
Aufbewahrungsfrist des Kerns der KI-Suite fehlen.

---

### Tutor-Profile und Website-Einstellungen (`feat03`)

**Was tut es?** Die Administration legt fest, wie der Tutor websiteweit
auftritt und was Trainer/innen je Block ändern dürfen. Vorlagen bündeln
Farben, Persona und Begrüßung.

**Wann nutze ich es?** Wenn Sie das Auftreten des Tutors für die ganze Website
oder für einzelne Blöcke festlegen wollen.

**Bedienung**

1. Öffnen Sie in der Konfiguration des Tutors den Reiter „Tutoren“.
2. Unter „Vorlagen“ wenden Sie eine Vorlage mit dem Häkchen auf die Website
   an, exportieren sie oder duplizieren sie. Mit Plus erstellen Sie einen
   Tutor, mit dem Pfeil nach oben importieren Sie einen.
3. Unter „Blockinstanzen“ wählen Sie je Tutor-Block eine Vorlage und klicken
   auf „Anwenden“; dort lässt sich ein Block auch exportieren und
   importieren.
4. Unter „Einstellungen“ → „Design“ legen Sie Farben, Schrift,
   Nachrichtenblasen, Start-Schaltfläche, Fußzeile sowie Logo und Avatar fest.

![Reiter „Tutoren“ der Konfiguration: Überschrift „Tutoren“ mit Schaltflächen für Erstellen und Importieren, darunter „Vorlagen“ mit fünf Karten „eLeDia (Standard)“, „Wald (grün)“, „Mitternacht (dunkel)“, „Hoher Kontrast“ und „HAL 9000“, jeweils mit Farbvorschau, Kennzeichen „VORLAGE“, einer Beschreibung des Tonfalls (bei „HAL 9000“ englisch) und Schaltflächen zum Anwenden, Exportieren und Duplizieren.](screenshots/de/shot17-tutoren-vorlagen-de.png)

**Erwartetes Ergebnis** Neue Tutor-Blöcke verwenden die Website-Einstellungen.
Ein Block weicht nur in Werten ab, die für Blockinstanzen freigegeben sind.

**Einschränkungen / Hinweise**

- Begrüßung, Persona, vorgeschlagene Fragen, Beschriftung der
  Start-Schaltfläche und Fußzeile lassen sich mehrsprachig hinterlegen; jede
  Person sieht ihre Sprache. Dafür muss der Filter „Mehrsprachiger Inhalt“
  aktiviert sein. Beispiel:
  `<span lang="de" class="multilang">Hallo!</span><span lang="en" class="multilang">Hello!</span>`
- „Breite des Chatfensters“: Standard, Breit oder Sehr breit; auf kleinen
  Bildschirmen wird das Fenster nie breiter als der Bildschirm.

---

### Ohne eigene Bedienung (`feat02`, `feat05`)

**Was tut es?**

- `feat02`: Der Tutor fragt Moodle im Namen der angemeldeten Person ab und
  sieht nur, was diese sehen darf.
- `feat05`: Der Block heißt technisch `block_elediaai_tutor`.

**Wann nutze ich es?** Nicht anwendbar: Beides wirkt bei jeder Nutzung des
Tutors von selbst.

**Bedienung** Nicht anwendbar: Es gibt dafür nichts zu bedienen.

**Erwartetes Ergebnis** Der Tutor antwortet nur aus dem, was Sie sehen dürfen.
Für Nutzende ändert sich durch den technischen Namen nichts.

**Einschränkungen / Hinweise** Nicht anwendbar: Beides hat keine eigenen
Grenzen; es gelten die Grenzen im Kapitel „Grenzen“.
