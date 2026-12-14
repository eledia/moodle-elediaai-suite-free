# eLeDia.ai | KI-Suite — Benutzer-Dokumentation

## Meta

Dieses Dokument beschreibt, wie Nutzer/innen mit dem Plugin
„eLeDia.ai | KI-Suite“ (`local_elediaai_core`) interagieren. Es ist die
Quelle der Wahrheit für sichtbares Verhalten: Flows, Schritte und erwartete
Ergebnisse. Keine technischen Erklärungen (`03-dev-doc.md`); konsistent mit
`01-features.md`; Unklares wird `qXX` in `04-tasks.md`. Jede
Feature-Beschreibung referenziert ein `featXX`. Aktualisierung, sobald sich
das sichtbare Verhalten ändert.

Hauptfassung ist diese deutsche Datei (`docsBase: de`); die englische Fassung
ist `02-user-doc.en.md`, beide sagen dasselbe. Daneben liegt `02-user-doc.md`
ohne Sprachkürzel. Sie war als inhaltsgleiche Kopie dieser Datei gedacht, ist
es aber nicht mehr (`q19`). Seit Release 1.14.7 wählt die Hilfeseite der Suite
die Anleitung in der Reihenfolge Sprache der Person, übergeordnete Sprachen,
Englisch und erst zuletzt die Datei ohne Sprachkürzel; weil es eine englische
Fassung gibt, liefert die Hilfeseite `02-user-doc.md` für dieses Plugin nicht
mehr aus. Abgeglichen mit der Oberfläche am 09.12.2026 (Release 1.14.6,
Moodle 5.2, Theme Boost); die Hilfeseite (Abschnitt „Dokumentation einer
Funktion lesen“) am 11.12.2026 mit Release 1.16.0. Der Abgleich von
`01-features.md` bleibt als `q09` offen.

---

# Produkt-Nutzung — Übersicht

„eLeDia.ai | KI-Suite“ ist die KI-Suite-Shell: ein Dach über alle
eLeDia.ai-KI-Funktionen. Es bringt selbst keine KI-Logik mit, sondern bündelt
die Funktionen der Schwester-Plugins zu einer sichtbaren Suite mit gemeinsamem
Launcher, Übersicht, Dokumentations-Seiten, Audit und Zustandsseite. Jede
konkrete KI-Aktion läuft über Moodles KI-Subsystem.

## Zielgruppen

- **Lernende:** sehen nur die KI-Funktionen, für die sie berechtigt sind, und
  nutzen sie über die jeweilige Aktivität oder den Block. Auf jeder Seite
  steht ihnen die Zeile „Fragen, finden, öffnen“ zur Verfügung.
- **Lehrende und Kursverantwortliche:** öffnen die KI-Suite über den Launcher,
  finden ihre KI-Werkzeuge an einem Ort und springen direkt in den jeweiligen
  Workflow.
- **Administrator/innen:** aktivieren und deaktivieren Funktionen, prüfen im
  KI-Audit die KI-Nutzung der Website, steuern Zugang und Aufbewahrung der
  Protokolle und sehen auf der Zustandsseite, ob die Suite richtig
  eingerichtet ist.

## Hauptanwendungsfälle

- Die KI-Werkzeuge der Suite an einem Ort finden und öffnen (Launcher und
  KI-Suite-Übersicht).
- Auf jeder Seite die eigenen Kurse und die Aktivitäten des aktuellen Kurses
  finden oder dem Tutor der Seite eine Frage stellen (die Zeile).
- Die mitgelieferte Dokumentation einer KI-Funktion lesen.
- Nachvollziehen, wofür KI genutzt wurde: was Lernende gefragt haben, was die
  KI getan hat, jede einzelne KI-Anfrage (KI-Audit).
- Festlegen, wer das Audit sieht, wie lange die Protokolle aufbewahrt werden
  und wie viele Tokens eine Person verbrauchen darf (Administrator/innen).
- Funktionen website-weit aktivieren und deaktivieren und prüfen, ob die
  Suite vollständig eingerichtet ist (Administrator/innen).

## Typischer Ablauf

Am Beispiel von Trainer/innen:

1. Sie öffnen angemeldet eine beliebige Seite und klicken in der
   Navigationsleiste auf den Knopf der KI-Suite.
2. Die KI-Suite-Übersicht zeigt die für Sie sichtbaren Funktionen, nach Zweck
   gegliedert.
3. Sie grenzen die Karten über das Suchfeld ein oder lesen über das Buch
   einer Karte deren Dokumentation.
4. Ein Klick auf eine Karte mit Pfeil öffnet das Werkzeug.
5. Ist Ihnen das Audit freigegeben, sehen Sie dort später, welche Themen
   Lernende in Ihrem Kurs gefragt haben und wo das Material nicht trägt.

## Kernkonzepte (Benutzerperspektive)

- **Launcher:** der Knopf mit Roboter-Symbol in der Navigationsleiste; er
  öffnet die KI-Suite-Übersicht.
- **KI-Suite-Übersicht und Karten:** je KI-Funktion eine Karte, nach Zweck in
  Abschnitte gegliedert. Eine Karte mit Pfeil öffnet ein Werkzeug, das Buch
  einer Karte die Dokumentation der Funktion.
- **Die Zeile:** das Feld „Fragen, finden, öffnen“ auf jeder Seite, auch mit
  Strg+K erreichbar.
- **KI-Audit:** Auswertung der KI-Nutzung aus drei getrennten Protokollen
  (Fragen und Antworten, Handlungen der KI, Guthabenzähler).
- **Funktionsschalter:** Administrator/innen aktivieren oder deaktivieren
  jede Funktion website-weit, ohne Plugins zu deinstallieren.
- **Zustand:** Seite, auf der jedes Plugin der Suite meldet, ob es läuft und
  eingerichtet ist.

### Angebundene Funktionen

Die KI-Suite zeigt Funktionen an, die Schwester-Plugins selbst anmelden
(Stand 09.12.2026, Übersicht dieser Installation): KI-Aktivitätensuche,
KI-Fragen, KI-H5P-Autor, KI-Kursautor, KI-Kurstools, Teacher Tools (Inhalte
erstellen); Die Zeile, Elli | KI-Lernszenario, KI-Chat, KI-Suite Premium,
KI-Tutor, Lernpfad, Selbstlern-Quizzes (Lernende begleiten);
KI-Abgaben-Feedback, KI-Freitext-Frage (Prüfen und Rückmelden); KI-Quellen,
KI-Übersetzung, LiteRAG (Material und Quellen); KI-Audit, KI-Transparenz,
Theme eLeDia.ai, Model Context Protocol (Betrieb und Nachweis). Welche Karten
eine Installation zeigt, hängt von den installierten Plugins, Lizenzen und
Berechtigungen ab; Details und Akzeptanzkriterien stehen in `01-features.md`.

## Voraussetzungen und Einrichtung

- Moodle 5.2 mit aktiviertem KI-Subsystem. Das KI-Audit baut auf
  Moodles KI-Register auf und braucht mindestens Moodle 5.0.
- Mindestens ein konfigurierter KI-Anbieter (z. B. OpenAI) unter
  *Website-Administration > KI > KI-Provider*. Ohne KI-Anbieter erscheinen die
  Karten, aber KI-Aktionen schlagen fehl.
- Es werden keine eigenen API-Schlüssel im Plugin gepflegt; die gesamte
  Steuerung der KI-Anbieter bleibt in Moodle.
- Die Einstellungen der Suite stehen unter *Website-Administration > Plugins >
  Lokale Plugins > eLeDia.ai | KI-Suite*. Die Einstellungen zu Audit,
  Aufbewahrung und KI-Guthabenlimits stehen identisch auch auf der
  Suite-Seite „Zugang und Aufbewahrung“.
- Den Launcher und die Übersicht sehen Nutzer/innen mit der Fähigkeit
  „KI-Suite-Launcher und Übersicht verwenden“ (Standard: Manager/innen,
  Trainer/innen, Trainer/innen ohne Bearbeitungsrecht). Eigene Rollen erhalten
  die Fähigkeit über „Rollen verwalten“.

### Was Sie NICHT tun müssen

- Für Funktions-Einstellungen durch *Website-Administration > KI* navigieren
  — das Zahnrad der Karte führt direkt zur Einstellungsseite der Funktion.
- Eigene API-Schlüssel im Plugin pflegen — alles läuft über Moodles
  KI-Anbieter.
- Zwei Navigationsmuster jonglieren — jede Suite-Seite nutzt dieselbe Shell
  mit gleichem Kopf und gleicher Navigation.

## Datenschutz

Die Suite führt drei getrennte Protokolle mit je eigener Aufbewahrungsfrist
(einstellbar unter „Zugang und Aufbewahrung“):

- **Fragen und Antworten** werden ohne Namen gespeichert; an die Stelle der
  Person tritt ein Pseudonym. Lehrende sehen in der Kursauswertung die
  Themen und Fragen, nicht wer gefragt hat. Kürzeste Frist.
- **Handlungen der KI** (etwas wurde bewertet, angelegt, gesendet) werden mit
  der Person festgehalten, in deren Auftrag die KI gehandelt hat. Nach Ablauf
  der Frist wird der Personenbezug entfernt, die Handlung bleibt. Längste
  Frist.
- **Guthabenzähler** halten den Verbrauch je Person fest, gegen den die
  KI-Guthabenlimits geprüft werden.

Administrator/innen können zusätzlich einstellen, wer das Audit sieht, ob
Namen in der Anzeige anonymisiert werden und ob Prompts, Antworten,
Fehlerdetails und Tokenwerte angezeigt werden. Prompts können
personenbezogene Daten enthalten. Einzelheiten stehen in `privacy.md`.

## Grenzen

- Die Suite-Shell beantwortet selbst keine KI-Anfragen und bringt keinen
  eigenen KI-Anbieter mit; sie bündelt, was Schwester-Plugins anmelden.
- Das KI-Audit zeigt nur, was protokolliert wurde: Moodles Register kennt
  keine Komponente, das Suite-Protokoll endet an seiner Aufbewahrungsfrist.
- Die Zeile findet nur, was die Person selbst öffnen darf: eigene Kurse, im
  aktuellen Kurs nur sichtbare und verfügbare Aktivitäten.
- Eine Karte ohne mitgelieferte Dokumentation hat kein Buch; Karten „In
  Vorbereitung“ und „Installierbar“ ebenfalls nicht.
- Übersetzungen außerhalb der Suite (DeepL-Filter) und Indexierung erscheinen
  nicht im Guthaben-Audit; sie laufen nicht über den Guthaben-Engpass.

## FAQ und Fehlerbehebung

- **Ich sehe den KI-Knopf in der Leiste nicht.** Entweder fehlt die Fähigkeit
  „KI-Suite-Launcher und Übersicht verwenden“ (Lernende sehen ihn
  standardmäßig nicht), oder Sie sind nicht angemeldet. Auf Anmelde-, Popup-
  und Wartungsseiten erscheint er nie.
- **Eine Karte reagiert nicht auf Klicks.** Karten ohne eigenes Werkzeug
  öffnen nichts; wo Sie die Funktion finden, sagt der Hinweis auf der Karte.
  Gesperrte und deaktivierte Funktionen öffnen ebenfalls nichts.
- **Eine Funktion ist verschwunden.** Vermutlich wurde sie deaktiviert.
  Administrator/innen sehen ihre Karte gedämpft mit dem Schalter auf „Aus“
  und können sie dort wieder aktivieren.
- **Strg+K öffnet die Zeile nicht.** Steht der Cursor in einem Formularfeld
  oder im Editor, gehört Strg+K dem Feld (im Editor: „Link einsetzen“).
  Klicken Sie dann auf „Fragen, finden, öffnen“ in der Leiste.
- **Das Audit ist leer.** Es wurden noch keine KI-Aktionen protokolliert,
  oder die Aufbewahrungsfrist hat ältere Einträge bereits entfernt.
- **Der direkte Aufruf einer Seite meldet einen Fehler.** Die Seiten der
  Suite prüfen Berechtigung und Funktionsschalter; eine deaktivierte
  Funktion meldet das statt zu öffnen.

---

# Funktionen bedienen

## Für Teilnehmer/innen

### Die Zeile: fragen, finden, öffnen (`feat17`)

**Was tut es?**
Ein Feld auf jeder Seite, mit dem Sie Ihre Kurse und die Aktivitäten des
Kurses, in dem Sie gerade sind, finden und öffnen. Liegt auf der Seite ein
Tutor, stellen Sie ihm von hier aus eine Frage. Die Zeile steht allen
angemeldeten Personen zur Verfügung, auch Lernenden.

**Wann nutze ich es?**
Wenn Sie schnell zu einem Kurs oder einer Aktivität wollen, ohne sich durch
die Navigation zu klicken, oder dem Tutor der Seite eine Frage stellen
möchten.

**Bedienung**

1. In der Navigationsleiste auf „Fragen, finden, öffnen“ klicken (auf
   schmalen Bildschirmen auf die Lupe) oder Strg+K drücken (Mac: Befehl+K).
2. Tippen. Die Treffer stehen in Gruppen: „In diesem Kurs“, „Kurse“, der
   Tutor und „Aktionen“.
3. Mit den Pfeiltasten wählen und mit Enter öffnen, oder anklicken.
4. Tab übergibt den getippten Text als Frage an den Tutor der Seite.
5. Esc schließt die Zeile; der Fokus steht wieder am Auslöser.

**Erwartetes Ergebnis**
Die gewählte Seite öffnet sich, oder der Tutor beantwortet die Frage wie eine
dort eingetippte.

![Kursseite „Klimawandel verstehen“ mit geöffneter Zeile und der Eingabe „treib“: unter „In diesem Kurs“ die Textseite „Der Treibhauseffekt“ (01 Grundlagen) und die Datei „Arbeitsblatt: Treibhausgase“ (04 Materialien), darunter unter „eLeDia.ai Tutor“ das Angebot „Den Tutor fragen: ‚treib‘“; am Fuß die Tastenhinweise wählen, öffnen, Tutor fragen, schließen.](screenshots/de/shot07-zeile-treffer-de.png)

Findet die Zeile nichts, bleibt das Tutor-Angebot stehen:

![Geöffnete Zeile auf der Kursseite „Klimawandel verstehen“ mit der Frage „Warum erwärmt sich die Erde?“: oben gewählt das Angebot „Den Tutor fragen“, darunter „Nichts gefunden für ‚Warum erwärmt sich die Erde?‘“.](screenshots/de/shot08-zeile-tutor-de.png)

**Einschränkungen / Hinweise**

- Die Zeile findet nur, was Sie selbst öffnen dürfen: Ihre Kurse, im
  aktuellen Kurs nur sichtbare und verfügbare Aktivitäten.
- Steht der Cursor in einem Formularfeld oder im Editor, gehört Strg+K dem
  Feld; klicken Sie dann auf den Auslöser.
- „Bewertungen öffnen“ und „Teilnehmer/innen öffnen“ erscheinen nur in einem
  Kurs und nur mit dem Recht dazu. „Dunkel einschalten“/„Hell einschalten“
  gibt es nur unter einem Theme, das einen Farbmodus mitbringt (Theme
  eLeDia.ai); unter Boost fehlt die Aktion.
- Auf Touchgeräten steht statt der Tastenhinweise ein Schließen-Knopf im
  Feld.
- Für Gäste gibt es die Zeile nicht, ebenso nicht auf Anmelde-, Popup- und
  Wartungsseiten und nicht im Fenster eines gesicherten Tests.
- **Für Administrator/innen:** Deaktivieren über den Schalter der Kachel „Die
  Zeile“ auf der Übersicht oder unter *Website-Administration > Plugins >
  Lokale Plugins > eLeDia.ai | KI-Suite*, Abschnitt „Funktionen“, Checkbox
  „Die Zeile“ (Standard: aktiviert).

---

## Für Trainer/innen

### KI-Suite öffnen: der Launcher (`feat01`)

**Was tut es?**
Ein kleiner Knopf mit Roboter-Symbol in der obersten Navigationsleiste, der
die KI-Suite-Übersicht öffnet. Er ist das einzige Symbol der KI-Suite in der
Leiste.

**Wann nutze ich es?**
Wenn Sie eines Ihrer KI-Werkzeuge öffnen oder sehen möchten, welche
KI-Funktionen Ihnen zur Verfügung stehen.

**Bedienung**

1. Angemeldet eine beliebige Moodle-Seite öffnen.
2. Den Roboter in der Leiste anklicken (im Theme Boost zwischen dem Feld
   „Fragen, finden, öffnen“ und dem Nutzermenü).

![Navigationsleiste im Theme Boost mit dem Website-Namen „Campus“ und „Dashboard“ links; rechts Mitteilungen, Nachrichten, das Feld „Fragen, finden, öffnen“ mit dem Kürzel ⌘K, der Knopf der KI-Suite und das Nutzermenü.](screenshots/de/shot02-launcher-de.png)

**Erwartetes Ergebnis**
Die KI-Suite-Übersicht erscheint mit allen
für Sie sichtbaren Funktionen.

**Einschränkungen / Hinweise**

- Sichtbar nur mit der Fähigkeit „KI-Suite-Launcher und Übersicht verwenden“
  auf der Website oder in irgendeinem Kurs; dieselbe Fähigkeit schützt die
  Übersicht.
- Nicht sichtbar für Gäste, auf Anmelde-, Popup-, Embedded- und
  Wartungsseiten.
- Der Launcher enthält bewusst kein Aufklappmenü — die Auswahl lebt auf der
  Übersicht.

---

### KI-Suite-Übersicht (`feat04`)

**Was tut es?**
Eine zentrale Karten-Übersicht aller angemeldeten KI-Funktionen, nach Zweck
gegliedert: **Inhalte erstellen**, **Lernende begleiten**, **Prüfen und
Rückmelden**, **Material und Quellen**, **Betrieb und Nachweis**. Jede Karte
zeigt Name, Kurzbeschreibung und gegebenenfalls ein Beta-Abzeichen; Karten
mit eigenem Werkzeug sind klickbar und tragen einen Pfeil hinter dem Namen.

**Wann nutze ich es?**
Wenn Sie eine KI-Funktion suchen, ein Werkzeug öffnen oder wissen möchten, wo
eine Funktion in Moodle zu finden ist.

**Bedienung**

1. Über den Launcher die KI-Suite öffnen.

   ![KI-Suite-Übersicht im Theme Boost aus Sicht von Trainer/innen: Suchfeld „KI-Funktionen durchsuchen“ mit dem Platzhalter „Was möchten Sie tun?“, darunter die Abschnitte Inhalte erstellen, Lernende begleiten, Prüfen und Rückmelden, Material und Quellen sowie Betrieb und Nachweis mit Karten wie KI-Fragen, Die Zeile, KI-Tutor, KI-Abgaben-Feedback, KI-Quellen und Theme eLeDia.ai; einige Karten tragen ein Beta-Abzeichen, jede rechts unten ein Buch-Symbol zur Dokumentation.](screenshots/de/shot01-uebersicht-de.png)

2. Oben im Suchfeld „KI-Funktionen durchsuchen“ tippen, um zu filtern — die
   Suche durchsucht Name, Beschreibung, Details und Gruppenname und steht als
   `?q=…` in der Adresse. Passt keine Funktion, führt „Wieder alles zeigen“
   zur vollständigen Übersicht zurück.
3. Eine Karte mit Pfeil anklicken: das Werkzeug öffnet sich.

**Erwartetes Ergebnis**
Karten mit Werkzeug führen dorthin; Karten ohne eigenes Werkzeug sagen im
Hinweis, wo die Funktion zu finden ist (etwa im Aktivitätswähler eines
Kurses). Geplante Funktionen zeigen „In Vorbereitung“, fehlende externe
Plugins zeigen Administrator/innen einen Installieren-Hinweis.

**Einschränkungen / Hinweise**

- Innerhalb eines Abschnitts sind die Karten alphabetisch sortiert; ein
  Abschnitt ohne sichtbare Karte erscheint nicht.
- Funktionen hinter einer Berechtigung, die Sie nicht haben, erscheinen gar
  nicht; sind keine Funktionen sichtbar, zeigt die Seite einen Hinweis.
- **Was nur Administrator/innen sehen** (Fähigkeit „Moodle-Konfiguration
  anpassen“): Release und Version je Karte, einen An/Aus-Schalter (siehe
  „Funktionen aktivieren und deaktivieren“), ein Zahnrad zu den Einstellungen
  der Funktion sowie die Reiter **Audit** und **Zustand** oben auf der Seite.

---

### Dokumentation einer Funktion lesen (`feat04`)

**Was tut es?**
Rechts unten auf einer Karte steht ein Buch. Es öffnet die mitgelieferte
Dokumentation der Funktion auf einer eigenen Seite der KI-Suite
(„Dokumentation: …“ mit dem Namen der Funktion), im selben Tab.

**Wann nutze ich es?**
Wenn Sie wissen möchten, was eine Funktion leistet, wie Sie sie bedienen und
was sie voraussetzt, bevor oder während Sie mit ihr arbeiten.

**Bedienung**

1. Auf der Übersicht das Buch einer Karte anklicken.

   ![Suite-Seite „eLeDia.ai | KI-Suite | Dokumentation: KI-Tutor“ mit den Reitern Übersicht, Audit und Zustand; darunter die Anleitung „eLeDia.ai | KI-Tutor — Benutzer-Dokumentation“ mit den Abschnitten Produkt-Nutzung — Übersicht, Zielgruppen (Teilnehmer/innen, Trainer/innen, Administrator/innen) und dem Beginn des Abschnitts Hauptanwendungsfälle.](screenshots/de/shot09-doku-seite-de.png)

2. Lesen; über den Reiter „Übersicht“ im Kopf oder „Zurück zur KI-Suite“ am
   Ende der Seite geht es zurück.

**Erwartetes Ergebnis**
Die Seite zeigt die Anleitung des Plugins in der Sprache, die Sie in Moodle
eingestellt haben. Fehlt diese Fassung, folgt die Fassung der übergeordneten
Sprache, danach die englische und zuletzt die Standardfassung des Plugins.

**Einschränkungen / Hinweise**

- Das Buch sieht jede und jeder, die die Karte sieht, auch auf
  deaktivierten und nicht lizenzierten Karten: Lesen geht immer. Ein Plugin
  kann zusätzlich selbst festlegen, wer seine Anleitung lesen darf, etwa
  Trainer/innen in ihrem Kurs.
- Den Reiter „Übersicht“, die übrigen Reiter der Suite und „Zurück zur
  KI-Suite“ sehen nur Personen, die die KI-Suite-Übersicht öffnen dürfen.
- Aus einem Kurs geöffnet (etwa über „Hilfe zu KI-Quellen“ in KI-Quellen)
  erscheint die Anleitung im Kurs: mit dem Kursnamen als Überschrift, der
  Kursnavigation und der Überschrift „Dokumentation: …“ mit dem Namen der Funktion,
  ohne Kopf und Reiter der KI-Suite.

  ![Kursseite „Klimawandel verstehen“ mit der Kursnavigation Kurs, Einstellungen, Teilnehmer/innen, Bewertungen, Aktivitäten und Mehr, Kursindex geschlossen; darunter die Überschrift „Dokumentation: KI-Tutor“ und die Anleitung „eLeDia.ai | KI-Tutor — Benutzer-Dokumentation“ mit den Abschnitten Produkt-Nutzung — Übersicht, Zielgruppen (Teilnehmer/innen, Trainer/innen, Administrator/innen) und dem Beginn des Abschnitts Hauptanwendungsfälle; kein Kopf und keine Reiter der KI-Suite.](screenshots/de/shot13-hilfeseite-im-kurs-de.png)

- Bringt ein Plugin keine Dokumentation mit, hat seine Karte kein Buch;
  Karten „In Vorbereitung“ und „Installierbar“ ebenfalls nicht.
- Mehrere Karten desselben Plugins führen zur selben Seite.

---

### KI-Audit: der Überblick (`feat05`)

**Was tut es?**
Der Reiter **Audit** der KI-Suite beantwortet vier Fragen, je eine Ansicht:
was die Lernenden gefragt haben, was die KI getan hat, jede einzelne
KI-Anfrage, und wer das alles lesen darf. Darunter stehen die Gesamtzahlen
(„Wie viel KI genutzt wurde“: Anfragen, Fehlgeschlagen, Zusammenfassen und
Erklären, Tokens) und der Verbrauch je Feature („Welches Feature benutzt
wird“).

**Wann nutze ich es?**
Wenn Sie einen Überblick brauchen, wie viel und wofür KI auf der Website
genutzt wurde, und von dort in die einzelnen Ansichten wechseln möchten.

**Bedienung**

1. In der KI-Suite den Reiter **Audit** öffnen (nur sichtbar mit passender
   Berechtigung).

   ![Audit-Überblick „KI-Audit“ mit den vier Karten Was die Lernenden gefragt haben, Was die KI getan hat, Jede KI-Anfrage und Zugang und Aufbewahrung; darunter die Kennzahlen 5 Anfragen, 0 fehlgeschlagen, 0 Zusammenfassen und Erklären, 1 801 Tokens sowie der Balken „KI-Tutor, 1 407, 7 Anfragen“.](screenshots/de/shot10-audit-ueberblick-de.png)

2. Eine der vier Karten anklicken oder die Reiter der Audit-Navigation
   nutzen.

**Erwartetes Ergebnis**
Berechtigte sehen den Überblick und die vier Ansichten; wer das Audit nicht
sehen darf, sieht weder Reiter noch Karten — es gibt keine toten Links.

**Einschränkungen / Hinweise**

- Wer das Audit sieht, stellen Administrator/innen unter „Zugang und
  Aufbewahrung“ ein (siehe unten).
- Die Gesamtzahlen stammen aus Moodles eigenem KI-Register (alle Plugins,
  gesamte Laufzeit); die Aufteilung je Feature aus dem Turn-Protokoll der
  Suite (letzte 30 Tage).

---

### Audit: Was die Lernenden gefragt haben (`feat05`)

**Was tut es?**
Je Kurs: welche Themen das Material nicht beantworten konnte, und wo es
vorhanden ist und trotzdem nicht trägt. Einstieg ist die Liste „Kurse mit
KI-Fragen“, nach Menge geordnet; der Anteil rechts ist der ungedeckte Teil.

**Wann nutze ich es?**
Wenn Sie herausfinden möchten, wo Ihr Kursmaterial Lücken hat, die Lernende
mit Fragen an die KI füllen.

**Bedienung**

1. Im Audit „Was die Lernenden gefragt haben“ öffnen.

   ![Audit-Ansicht „Was die Lernenden gefragt haben“: Karte „Kurse mit KI-Fragen“ mit den Zeitfiltern 7 Tage, 30 Tage (gewählt) und Semester und dem Kurs „Klimawandel verstehen“ mit 5 Fragen von 3 Personen, 100 % ungedeckt.](screenshots/de/shot04-lernende-gefragt-de.png)

2. Zeitraum wählen: 7 Tage, 30 Tage oder Semester.
3. Einen Kurs anklicken, um dessen Themen, Lücken und Fragen zu sehen.

**Erwartetes Ergebnis**
Eine nach Menge geordnete Kursliste; je höher der ungedeckte Anteil, desto
eher lohnt der Blick in den Kurs.

**Einschränkungen / Hinweise**

- Die Fragen sind pseudonymisiert gespeichert; die Ansicht zeigt Themen und
  Fragen, nicht wer gefragt hat.
- Die Liste reicht so weit wie die Aufbewahrung der Fragen und Antworten.

---

### Audit: Was die KI getan hat (`feat05`)

**Was tut es?**
Das Handlungsprotokoll: jede Handlung, die der Assistent über ein Werkzeug
ausgeführt hat — eine geschriebene Bewertung, eine angelegte Aktivität, eine
gesendete Nachricht —, und die Person, in deren Auftrag sie lief. Fragen und
Antworten stehen hier nicht.

**Wann nutze ich es?**
Wenn Sie nachvollziehen müssen, was die KI im Auftrag einer Person in Moodle
verändert oder versendet hat.

**Bedienung**

1. Im Audit „Was die KI getan hat“ öffnen.
2. Oben die Kennzahlen lesen (Handlungen, davon schreibend, Fehlversuche,
   Personen).
3. Die Liste bei Bedarf einschränken: Alle, Nur schreibend, Nur Fehler.

**Erwartetes Ergebnis**
Die Handlungen, neueste zuerst; ohne Einträge ein Leerzustand („Nichts
anzuzeigen“).

**Einschränkungen / Hinweise**

- Der Personenbezug wird nach Ablauf der eingestellten Frist entfernt; die
  Handlung selbst bleibt.

---

### Audit: Jede KI-Anfrage (`feat05`)

**Was tut es?**
Zwei Listen, weil es zwei Protokolle gibt: die Anfragen der Suite (welches
Feature gefragt hat, was gefragt und geantwortet wurde, worauf die Antwort
gegründet war, Status, Dienst/Modell, Tokens) und darunter Moodles eigenes
Register für KI außerhalb der Suite. Sie überschneiden sich nicht.

**Wann nutze ich es?**
Wenn Sie einzelne KI-Anfragen prüfen möchten, etwa eine fehlgeschlagene
Anfrage oder eine Antwort, die nicht vom Material gedeckt war.

**Bedienung**

1. Im Audit „Jede KI-Anfrage“ öffnen.

   ![Audit-Ansicht „Jede KI-Anfrage“: in der Tabelle „Anfragen aus der Suite“ (Filter auf einen Zeitraum gesetzt) fünf Zeilen des Features eLeDia.ai | KI-Tutor im Kurs „Klimawandel verstehen“, Herkunft Modell, Thema Simulation, Status erfolgreich, Dienst „Simulator (ohne Sprachmodell)“; darunter die Liste „KI außerhalb der Suite“ aus Moodles Register, für den gefilterten Zeitraum mit „Nichts anzuzeigen“.](screenshots/de/shot03-jede-ki-anfrage-de.png)

2. Schnellfilter über der Suite-Liste nutzen: Alle, Chat-Turns, Text
   generieren, Nicht vom Material gedeckt, Nur Fehler; über „Filter“ stehen
   weitere Eingrenzungen (z. B. Zeitraum).
3. Lange Texte über das Augen-Symbol („Volltext anzeigen“) im Dialog öffnen.
4. Über „Tabellendaten herunterladen als“ die Liste als CSV exportieren.

**Erwartetes Ergebnis**
Je Zeile Zeit, Feature, Herkunft, Inhaltsname, Thema, Prompt, Antwort,
Status, Dienst/Modell und Tokens (Prompt/Antwort); fehlgeschlagene Zeilen
sind markiert.

**Einschränkungen / Hinweise**

- Die Suite-Liste hat bewusst keine Akteur-Spalte: ein Chat-Turn wird ohne
  Nutzer-ID protokolliert, und nichts hier löst das Pseudonym auf.
- Welche Spalten Inhalte zeigen (Prompt, Antwort, Fehlerdetails, Tokens),
  steuern Administrator/innen unter „Zugang und Aufbewahrung“ — das wirkt
  auch auf den Export.
- Prompts können personenbezogene Daten enthalten — entsprechend sorgsam
  behandeln.

---

## Für Administrator/innen

### Audit: Zugang und Aufbewahrung (`feat05`, `feat12`)

**Was tut es?**
Die Einstellungsseite des Audits: wer es lesen darf, wie viel von einer
Anfrage gezeigt wird, wie lange jedes der drei Protokolle aufbewahrt wird,
und die KI-Guthabenlimits.

**Wann nutze ich es?**
Bei der Einrichtung der Suite und immer dann, wenn sich ändern soll, wer das
Audit sieht oder wie lange Protokolle aufbewahrt werden.

**Bedienung**

1. Auf einer Audit-Seite „Einstellungen“ wählen oder im Audit „Zugang und
   Aufbewahrung“ öffnen (erfordert die Fähigkeit „Moodle-Konfiguration
   anpassen“); identisch unter *Website-Administration > Plugins > Lokale
   Plugins > eLeDia.ai | KI-Suite*.

   ![Einstellungsseite „Zugang und Aufbewahrung“ mit der Auswahl „Wer darf das Audit sehen“ (Nutzer:innen mit Moodle-KI-Nutzungsbericht-Recht), den Anzeige-Optionen für Prompts, Antworten, Fehlerdetails und Token-Werte, den drei Aufbewahrungsfristen (Personenbezug der Handlungen 730 Tage, Fragen und Antworten 90 Tage, Guthabenzähler 90 Tage) und dem Abschnitt KI-Guthabenlimits mit Token-Limits je Stunde, Tag und Monat für Student und Teacher, alle auf 0.](screenshots/de/shot11-zugang-aufbewahrung-de.png)

2. Festlegen, wer das Audit sieht: „Nutzer:innen mit
   Moodle-KI-Nutzungsbericht-Recht“, „Lehrkräfte für eigene Kurse plus
   Nutzer:innen mit KI-Nutzungsbericht-Recht“ oder „Nur
   Website-Administrator:innen“.
3. Optional „Nutzer:innen im Audit anonymisieren“ aktivieren.
4. Die sichtbaren Bestandteile wählen: Prompts, KI-Antworten, Fehlerdetails,
   Token-Werte.
5. Die drei Aufbewahrungsfristen setzen (Personenbezug der Handlungen,
   Fragen und Antworten, Guthabenzähler; 0 = unbegrenzt).
6. Speichern.

**Erwartetes Ergebnis**
Anzeige und Export folgen sofort den gewählten Einstellungen.

**Einschränkungen / Hinweise**

- Ist „Lehrkräfte für eigene Kurse plus Nutzer:innen mit
  KI-Nutzungsbericht-Recht“ gewählt, sehen Trainer/innen nur Einträge aus
  Kursen, in denen sie als Trainer/in eingeschrieben sind.
- Die Anonymisierung wirkt nur auf die Anzeige; Moodle Core speichert die
  Nutzer-ID in seinen Tabellen unverändert weiter.
- Der Herkunftsnachweis wird im Plugin KI-Transparenz eingestellt.

---

### KI-Guthabenlimits (`feat12`)

**Was tut es?**
Begrenzt, wie viele Tokens eine Person je Stunde, Tag und Monat für
KI-Anfragen der Suite verbrauchen darf. Zwei Gruppen mit eigenen Limits:
**Student** (alle ohne Teacher-Zuordnung) und **Teacher**
(Administrator/innen der Website und alle mit einer Rolle vom Archetyp
Trainer/in, Trainer/in ohne Bearbeitungsrecht, Manager/in oder
Kursersteller/in in irgendeinem Kontext).

**Wann nutze ich es?**
Wenn der KI-Verbrauch je Person begrenzt werden soll, etwa passend zu einem
vereinbarten Tageslimit.

**Bedienung**

1. „Zugang und Aufbewahrung“ öffnen, Abschnitt „KI-Guthabenlimits“.
2. Je Gruppe die Limits pro Stunde, Tag und Monat in Tokens eintragen;
   `0` hebt ein Limit auf.
3. Speichern.

**Erwartetes Ergebnis**
Limits werden serverseitig geprüft, bevor eine externe KI-Anfrage gesendet
wird; wer sein Limit erreicht, bekommt eine Fehlermeldung mit dem Zeitfenster.

**Einschränkungen / Hinweise**

- Neuinstallationen beginnen mit einem Tageslimit von 800 000 Tokens für
  Student und 2 700 000 Tokens für Teacher (gerechnet für das Modell
  gpt-oss-120b); Stunden- und Monatslimits beginnen bei 0. Ein Upgrade
  ändert gespeicherte Werte nicht.
- Wird nach Verbrauch abgerechnet und ist kein Tageslimit vereinbart, beide
  Tageslimits auf `0` setzen.
- Parallele Anfragen können das Limit nicht überziehen; die tatsächliche
  Nutzung wird nach der Antwort korrigiert.

---

### Funktionen aktivieren und deaktivieren (`feat07`)

**Was tut es?**
Einzelne KI-Funktionen website-weit deaktivieren, ohne das jeweilige
Sub-Plugin zu deinstallieren. Zwei gleichwertige Wege, beide ändern dieselbe
Einstellung der Funktion.

**Wann nutze ich es?**
Wenn eine Funktion auf der Website nicht genutzt werden soll oder wieder
genutzt werden darf.

**Bedienung**

1. Auf der KI-Suite-Übersicht den Schalter auf der Karte der Funktion
   betätigen — mit JavaScript wechselt die Karte sofort, mit der Tastatur:
   Tab bis zum Schalter, Leertaste oder Enter.
2. Oder unter *Website-Administration > Plugins > Lokale Plugins > eLeDia.ai |
   KI-Suite*, Abschnitt „Funktionen“, die Checkbox umstellen und speichern.

**Erwartetes Ergebnis**
Die deaktivierte Funktion verschwindet für alle außer Administrator/innen aus
Übersicht, Launcher und Navigation; ihre Seiten melden „abgeschaltet“.
Administrator/innen sehen die Karte gedämpft weiter, mit
dem Schalter auf „Aus“.

**Einschränkungen / Hinweise**

- Keinen Schalter haben die KI-Kennzeichnung (Karte „KI-Transparenz“,
  gesetzliche Pflicht), das Theme eLeDia.ai und angekündigte Funktionen („In
  Vorbereitung“, „Installierbar“).
- Jede Änderung steht im Konfigurationsprotokoll (*Berichte >
  Konfigurationsänderungen*).

---

### Zustand der Suite

**Was tut es?**
Der Reiter **Zustand** („Wie es der Suite geht“) zeigt je eine Zeile pro
Prüfung, die ein Plugin der Suite über sich selbst meldet: läuft, beachten,
nicht eingerichtet, abgeschaltet oder kaputt — mit Erklärung und Link zu den passenden
Einstellungen. Nichts davon ist stellvertretend geraten.

**Wann nutze ich es?**
Nach der Einrichtung und nach Updates, um zu prüfen, ob alle Plugins der
Suite laufen und eingerichtet sind.

**Bedienung**

1. In der KI-Suite den Reiter **Zustand** öffnen (Administrator/innen).

   ![Zustandsseite „Wie es der Suite geht“ mit zwölf Statuskarten: oben der Hinweis „1 Prüfung(en) melden eine Störung oder einen Hinweis; 2 noch nicht eingerichtet“, darunter „Beachten“ beim Datenschutzhinweis, „Nicht eingerichtet“ bei Aufnahmeziel und Freigegebene Dienste und „Läuft“ bei den übrigen, etwa Chat-Backend mit „Simulator aktiv“; die meisten Karten mit Knopf „Einstellungen“.](screenshots/de/shot12-zustand-de.png)

2. Karten mit „Beachten“ oder „Nicht eingerichtet“ lesen und über
   „Einstellungen“ direkt zur Ursache springen.

**Erwartetes Ergebnis**
Ein ehrlicher Überblick, ob die Suite vollständig eingerichtet ist; die
Zusammenfassung oben zählt Störungen, Hinweise und offene Einrichtung.

**Einschränkungen / Hinweise**

- Die Seite zeigt nur Prüfungen, die die Plugins der Suite selbst melden;
  ein Plugin ohne eigene Prüfung erscheint nicht.
- Für diese Seite gibt es noch kein `featXX` in `01-features.md` (`q15` in
  `04-tasks.md`).

---

### Entwicklerseite: installierte Komponenten (`feat14`)

**Was tut es?**
Unter `/local/elediaai_core/developer.php` steht der Abschnitt „Installierte
Komponenten“: jedes Plugin der Suite mit Release, Version und Status — auch
die ohne eigene Karte, etwa die Chat-Engine. Darunter zeigt die Seite das
Design-System der Suite an dieser Installation.

**Wann nutze ich es?**
Wenn Sie wissen müssen, welche Plugins der Suite in welcher Version
installiert sind und welchen Status sie haben.

**Bedienung**

1. In den Einstellungen der Suite (*Website-Administration > Plugins >
   Lokale Plugins > eLeDia.ai | KI-Suite*, Abschnitt „Für Entwickelnde“)
   „Entwickler-Dokumentation anzeigen“ aktivieren.
2. `/local/elediaai_core/developer.php` aufrufen (erfordert die Fähigkeit
   „Moodle-Konfiguration anpassen“).

   ![Entwicklerseite „Entwicklung“ (Ausschnitt) mit dem Abschnitt Umgebung (Moodle 5.2.2+, PHP 8.3.30, Theme boost) und der Tabelle „Installierte Komponenten“: 22 Suite-Plugins mit Release, Version und Status, fast alle „Aktiv“, einige „Aktiv (ohne Schalter)“, Model Context Protocol „In Moodle deaktiviert“; darunter der Link „Funktionsschalter ändern“.](screenshots/de/shot06-entwicklerseite-de.png)

**Erwartetes Ergebnis**
Umgebung, Komponententabelle und Design-Token; der Status folgt den
Funktionsschaltern, „Funktionsschalter ändern“ führt in die Einstellungen.

**Einschränkungen / Hinweise**

- Ist „Entwickler-Dokumentation anzeigen“ deaktiviert, meldet der direkte
  Aufruf einen Fehler statt der Seite.
