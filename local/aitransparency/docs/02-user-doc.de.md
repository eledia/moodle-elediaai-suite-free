# eLeDia.ai | KI-Transparenz — Benutzer-Dokumentation

## Meta

Dieses Dokument beschreibt, wie Teilnehmer/innen, Trainer/innen und
Administrator/innen mit dem Plugin „eLeDia.ai | KI-Transparenz“ arbeiten. Es ist
die deutsche Fassung der Anleitung; die englische Fassung
`02-user-doc.en.md` sagt dasselbe.

Stand: Plugin-Version 1.1.8, Moodle 5.2, Theme Boost. Grundlage sind die
aufgerufene Oberfläche und der Code; offene Punkte stehen als `qXX` in
`04-tasks.md`.

Verhältnis zur älteren `02-user-doc.md` (ohne Sprachkürzel, `docsBase: de`):
Sie bleibt vorerst unverändert im Repository und wird von dieser Fassung
nicht ersetzt oder gelöscht. Wie es mit ihr weitergeht, ist offen (`q12`).

---

# Produkt-Nutzung — Übersicht

## Zielgruppen

- **Teilnehmer/innen** und **Trainer/innen** lesen KI-erzeugte Inhalte in den
  Plugins der Suite. Sie sehen dort einen Hinweis, dass eine KI den Inhalt
  erzeugt hat, und können die Herkunft eines Inhalts prüfen.
- **Administrator/innen** und **Manager/innen** legen fest, wie der Hinweis
  aussieht und wie lange die Verknüpfung zur auslösenden Person erhalten
  bleibt. Sie lesen den Herkunftsbericht der Website.

---

## Hauptanwendungsfälle

- Erkennen, dass eine Antwort oder Rückmeldung von einer KI stammt.
- Nachsehen, welches Plugin, welcher Anbieter und welches Modell an einem
  Inhalt beteiligt waren.
- Prüfen, ob KI-Ausgaben der Website ohne ihre Kennzeichnung hinausgegangen
  sind.
- Den Hinweis für Chats und für übrige Inhalte getrennt einstellen.

---

## Typischer Ablauf

1. Als Teilnehmer/in stellen Sie in einem Chat der Suite eine Frage. Die KI
   antwortet.
2. Unter der Antwort steht „Dieser Inhalt wurde von einer KI erzeugt.“ mit dem
   Link „Herkunft prüfen“.
3. Der Link öffnet die Seite „Herkunft eines Inhalts“ mit den Angaben zu
   dieser Antwort. Über den Link oben kehren Sie zurück.
4. Als Administrator/in öffnen Sie in der KI-Suite die Kachel „KI-Transparenz“
   und sehen im Bericht „KI-Herkunftsnachweise“ alle Nachweise der Website und
   wie viele davon ohne Kennzeichnung sind.

---

## Kernkonzepte (Benutzerperspektive)

- **Herkunftsnachweis:** Eintrag, den die Website anlegt, wenn ein Plugin der
  Suite eine KI-Ausgabe erzeugt. Er hält fest, welches Plugin die Ausgabe
  erzeugt hat, Anbieter und Modell, den Zeitpunkt, die Art der Ausgabe und den
  Stand der Kennzeichnung. Er enthält keine Kopie des Inhalts, nur eine
  Prüfsumme. Jeder Nachweis hat eine eigene Kennung.
- **Kennzeichnung:** eine für Programme lesbare Markierung im Inhalt. Sie
  verweist auf den Herkunftsnachweis und ist in jeder Darstellung des Hinweises
  gleich.
- **KI-Hinweis:** der sichtbare Satz für Menschen, etwa „Dieser Inhalt wurde
  von einer KI erzeugt.“, je nach Einstellung voll oder als kleines
  „KI“-Zeichen.
- **Prüfsumme:** eine Zeichenfolge, die aus dem Inhalt berechnet wird. Sie
  bindet den Nachweis an genau diesen Inhalt, ohne ihn zu enthalten.
- **Ohne Kennzeichnung:** Der Nachweis existiert, aber die Ausgabe ist ohne
  ihre Markierung hinausgegangen. Der Bericht zeigt solche Nachweise als
  „Noch nicht gekennzeichnet“.

---

## Voraussetzungen und Einrichtung

- Moodle 4.5 bis 5.2 laut Plugin; geprüft ist diese Anleitung mit Moodle 5.2
  (`q04`).
- Installiert sein muss „eLeDia.ai | KI-Suite“.
- Inhalte werden nur gekennzeichnet, wenn das Plugin, das sie erzeugt, die
  Kennzeichnung nutzt. Den sichtbaren Hinweis zeigen heute „KI-Chat“,
  „eLeDia.ai | KI-Tutor“, Rückmeldungen der „KI-Freitext-Frage“ und
  „eLeDia.ai | Selbstlern-Quizzes“.
- Eine eigene Einrichtung ist nicht nötig. Die Vorgaben gelten sofort: Hinweis
  in voller Form, Verknüpfung zur Person 365 Tage.
- Die Einstellungen finden Sie unter „Website-Administration“ > „Plugins“ >
  „Lokale Plugins“ > „eLeDia.ai | KI-Transparenz“.
- Den Herkunftsbericht sehen Personen mit der Fähigkeit
  „KI-Transparenz-Provenance-Bericht ansehen“; standardmäßig Manager/innen und
  Administrator/innen.
- Die Seite „Herkunft eines Inhalts“ verlangt nur eine Anmeldung, keine
  besondere Fähigkeit.

---

## Datenschutz

- Je KI-Ausgabe speichert die Website einen Herkunftsnachweis in der eigenen
  Datenbank. Der Nachweis enthält keinen Inhalt, keine Prompts und keine
  Antworten, sondern eine Prüfsumme.
- Der Nachweis ist mit der Person verknüpft, die die Ausgabe ausgelöst hat.
  Nach der eingestellten Zahl von Tagen (Vorgabe 365) entfernt ein geplanter
  Task diese Verknüpfung. Der Nachweis selbst bleibt als Beleg erhalten.
- Eine Löschanfrage über den Datenschutz von Moodle entfernt ebenfalls nur die
  Verknüpfung zur Person; der Nachweis bleibt.
- Weder die Seite „Herkunft eines Inhalts“ noch der Herkunftsbericht nennen
  die auslösende Person.
- Das Plugin selbst überträgt keine Daten an externe Dienste. Die KI-Anfrage
  stellen die erzeugenden Plugins über ihren KI-Anbieter.
- Einzelheiten und offene Rechtsfragen stehen in `privacy.md`.

---

## Grenzen

- Bilder und Dateien werden noch nicht gekennzeichnet.
- Nicht jede KI-Funktion der Suite zeigt den sichtbaren Hinweis. Werkzeuge für
  Lehrende, deren Ergebnis vor der Weitergabe geprüft wird, zeigen ihn derzeit
  nicht; sie legen aber Herkunftsnachweise an.
- Die Seite „Herkunft eines Inhalts“ ist nur für angemeldete Personen der
  Website erreichbar. Eine Prüfung von außerhalb der Website gibt es nicht.
- Das Plugin ersetzt keine rechtliche Bewertung. Ob die Kennzeichnung und die
  Darstellung „Einmal je Gespräch“ an Ihrem Standort genügen, lassen Sie bitte
  rechtlich bestätigen.

---

## FAQ und Fehlerbehebung

**Unter einem KI-Inhalt steht kein Link „Herkunft prüfen“.**
Zu diesem Inhalt gibt es keinen Herkunftsnachweis. Der Hinweis zeigt dann
keinen Prüflink.

**Die Seite „Herkunft eines Inhalts“ meldet, es gebe keinen Nachweis mit
dieser Kennung.**
Die Kennung gehört zu keinem Nachweis dieser Website, etwa weil der Link von
einer anderen Website stammt oder unvollständig kopiert wurde.

**Die Seite meldet, es sei keine Kennung übergeben worden.**
Die Seite wurde ohne Kennung aufgerufen. Öffnen Sie sie über den Link
„Herkunft prüfen“ oder über „Öffnen“ im Herkunftsbericht.

**Unter „Anbieter und Modell“ steht nur ein Modell mit einem Schrägstrich
davor.**
Der Nachweis enthält keinen Anbieter, nur das Modell (`q10`).

**Im Herkunftsbericht sind alle Nachweise „Noch nicht gekennzeichnet“.**
Diese Ausgaben sind ohne ihre Markierung hinausgegangen. Prüfen Sie, welches
Plugin sie unter „Erzeugt von“ erzeugt hat; die Kennzeichnung setzt das
erzeugende Plugin.

**Die Kachel „KI-Transparenz“ fehlt in der KI-Suite.**
Die Kachel sehen nur Personen mit der Fähigkeit
„KI-Transparenz-Provenance-Bericht ansehen“.

---

# Funktionen bedienen

Die Funktionen sind nach Rollen gruppiert. Trainer/innen und alle anderen
angemeldeten Personen sehen den KI-Hinweis und die Prüfseite genauso wie
Teilnehmer/innen.

## Für Teilnehmer/innen

### KI-Hinweis lesen (`feat02`)

**Was tut es?**
Unter einem KI-erzeugten Inhalt steht ein Hinweis, dass eine KI ihn erzeugt
hat. Gibt es einen Herkunftsnachweis, verlinkt der Hinweis auf die Prüfseite.

**Wann nutze ich es?**
Wenn Sie wissen möchten, ob ein Text in einem Chat oder eine Rückmeldung von
einer KI stammt.

**Bedienung**

1. Lesen Sie den Hinweis unter der Antwort oder Rückmeldung, etwa „Dieser
   Inhalt wurde von einer KI erzeugt.“

   ![Aktivität „Klima-Coach: Treibhauseffekt“ mit der Frage „Welche Gase verstärken den Treibhauseffekt?“ und einer quellenbasierten Antwort zu Kohlendioxid, Methan und Lachgas; darunter der Hinweis „Dieser Inhalt wurde von einer KI erzeugt.“ mit dem Link „Herkunft prüfen“ und die Quellen [S1] bis [S3]](screenshots/de/shot01-chat-hinweis-de.png)

2. Klicken Sie bei Bedarf auf „Herkunft prüfen“ oder auf das „KI“-Zeichen.

**Erwartetes Ergebnis**
Je nach Einstellung der Website sehen Sie den ganzen Satz mit dem Link
„Herkunft prüfen“ oder ein kleines „KI“-Zeichen. Screenreader lesen in beiden
Fällen den ganzen Satz vor, und beim Kopieren einer Antwort wird der Satz
mitkopiert. Ist „Einmal je Gespräch“ eingestellt, steht am Chat einmal der
Satz „Antworten in diesem Chat werden von einer KI erzeugt. Jede Antwort ist
gekennzeichnet und lässt sich prüfen.“, und jede Antwort trägt das
„KI“-Zeichen.

**Einschränkungen / Hinweise**

- Ohne Herkunftsnachweis steht kein Link dabei.
- In „eLeDia.ai | Selbstlern-Quizzes“ steht der Satz einmal über den Fragen,
  ohne Prüflink.

### Herkunft eines Inhalts prüfen (`feat03`)

**Was tut es?**
Die Seite „Herkunft eines Inhalts“ zeigt die Angaben aus dem
Herkunftsnachweis eines Inhalts.

**Wann nutze ich es?**
Wenn Sie nachsehen möchten, welches Plugin, welcher Anbieter und welches
Modell an einem Inhalt beteiligt waren und ob er gekennzeichnet ist.

**Voraussetzungen**
Sie sind auf der Website angemeldet.

**Bedienung**

1. Klicken Sie unter dem Inhalt auf „Herkunft prüfen“ oder auf das
   „KI“-Zeichen. Die Seite „Herkunft eines Inhalts“ öffnet sich im selben Tab.

   ![Seite „Herkunft eines Inhalts“ mit dem Link „Zurück zum Dashboard“ und den Angaben Erzeugt von „KI-Abgaben-Feedback“, Art der Ausgabe „Text“, Anbieter und Modell „/ gpt-4o-2024-08-06“, Erzeugt am, Kennzeichnung „Noch nicht gekennzeichnet“ und Prüfsumme des Inhalts](screenshots/de/shot02-herkunft-pruefen-de.png)

2. Lesen Sie die Angaben.
3. Kehren Sie über den Link oben zurück.

**Erwartetes Ergebnis**
Sie sehen die Überschrift „Dieser Inhalt wurde von einer KI erzeugt“ und die
Angaben „Erzeugt von“, „Art der Ausgabe“, „Anbieter und Modell“, „Erzeugt am“,
„Kennzeichnung“ und „Prüfsumme des Inhalts“. Darunter steht, dass die Seite
die auslösende Person nicht nennt, und ganz unten die Kennung des Nachweises.

**Beispiele**
Unter „Anbieter und Modell“ steht der Dienst, der geantwortet hat, und nach
einem Schrägstrich das Modell, etwa „eLeDia.ai RAG-Agent / gpt-oss-120b
(IONOS)“. Fehlt das Modell, steht nur der Dienst.

**Einschränkungen / Hinweise**

- Die Seite nennt nie, wer den Inhalt ausgelöst hat.
- Der Link oben führt zur vorherigen Seite („Zurück“). Gibt es keine, führt
  er zur Aktivität („Zurück zu …“) oder zum Kurs („Zurück zum Kurs …“), in
  dem der Inhalt entstand, sonst zum Dashboard („Zurück zum Dashboard“).
  Einen Kurs oder eine Aktivität nennt der Link nur, wenn Sie sie sehen dürfen.
- Die Angaben werden beim Erzeugen festgeschrieben und ändern sich später
  nicht.
- Die Seite sagt „Er trägt eine Kennzeichnung nach Art. 50 der
  EU-KI-Verordnung.“ auch dann, wenn unter „Kennzeichnung“ „Noch nicht
  gekennzeichnet“ steht (`q09`). Maßgeblich ist die Angabe unter
  „Kennzeichnung“.

**Häufige Fehler**

- Die Seite ohne Kennung aufrufen: Sie zeigt dann nur einen Hinweis statt der
  Angaben.

## Für Administrator/innen

### Herkunftsbericht lesen (`feat04`)

**Was tut es?**
Der Bericht „KI-Herkunftsnachweise“ listet alle Herkunftsnachweise der
Website, die neuesten zuerst, und zählt die Nachweise ohne Kennzeichnung.

**Wann nutze ich es?**
Wenn Sie prüfen möchten, ob KI-Ausgaben ohne ihre Kennzeichnung hinausgegangen
sind, etwa vor einem Audit.

**Voraussetzungen**
Die Fähigkeit „KI-Transparenz-Provenance-Bericht ansehen“; standardmäßig haben
sie Manager/innen und Administrator/innen.

**Bedienung**

1. Öffnen Sie die Übersicht „eLeDia.ai | KI-Suite“ über das Symbol
   „KI-Suite“ in der oberen Leiste.
2. Wählen Sie im Abschnitt „Betrieb und Nachweis“ die Kachel
   „KI-Transparenz“.
3. Prüfen Sie oben die Zahlen, etwa „156 Nachweise · 150 ohne Kennzeichnung“.

   ![Bericht „KI-Herkunftsnachweise“ mit dem Zähler „156 Nachweise · 150 ohne Kennzeichnung“, der Seitennavigation und einer Tabelle mit den Spalten Wann, Erzeugt von, Art, Dienst / Modell, Kennzeichnung und Nachweis; die neuesten Einträge stammen von „eLeDia.ai | KI-Fragen“ und „eLeDia.ai | KI-Kursautor“ mit „/ openai/openai/gpt-oss-120b“ und „Noch nicht gekennzeichnet“ sowie von „KI-Chat“ mit „LiteRAG (in dieser Instanz)“ und „Gekennzeichnet“, jede Zeile mit dem Link „Öffnen“](screenshots/de/shot03-herkunftsbericht-de.png)

4. Öffnen Sie einen Eintrag mit „Öffnen“ auf der Seite „Herkunft eines
   Inhalts“.

**Erwartetes Ergebnis**
Sie sehen eine Tabelle mit den Spalten „Wann“, „Erzeugt von“, „Art“,
„Dienst / Modell“, „Kennzeichnung“ und „Nachweis“. Gekennzeichnete Einträge
und Einträge ohne Kennzeichnung sind farblich unterschieden. Bei mehr als 50
Nachweisen blättern Sie über die Seitennavigation. Gibt es noch keinen Nachweis,
steht dort „Für diese Website wurde noch keine KI-Ausgabe verzeichnet.“

**Einschränkungen / Hinweise**

- Ein Eintrag „Noch nicht gekennzeichnet“ bedeutet: Die Ausgabe ging ohne ihre
  Markierung hinaus.
- Der Bericht nennt keine Personen.
- Unter „Dienst / Modell“ steht der Name des Dienstes aus den Einstellungen
  der Suite; die Seite „Herkunft eines Inhalts“ nennt manche Dienste mit ihrem
  öffentlichen Namen.
- Über das Symbol „Dokumentation: KI-Transparenz“ auf der Kachel öffnen Sie
  die Anleitung des Plugins, über „Einstellungen“ seine Einstellungen.

### Einstellungen festlegen (`feat02`, `feat05`)

**Was tut es?**
Sie legen fest, wie der KI-Hinweis aussieht, getrennt für Chats und für
übrige Inhalte, und nach wie vielen Tagen die Verknüpfung zur auslösenden
Person aus einem Nachweis entfernt wird.

**Wann nutze ich es?**
Wenn der volle Satz unter jeder Chat-Antwort zu oft erscheint oder wenn Ihr
Datenschutz eine andere Aufbewahrungsfrist vorgibt.

**Bedienung**

1. Öffnen Sie „Website-Administration“ > „Plugins“ > „Lokale Plugins“ >
   „eLeDia.ai | KI-Transparenz“, oder klicken Sie auf der Kachel
   „KI-Transparenz“ auf „Einstellungen“.

   ![Einstellungsseite „eLeDia.ai | KI-Transparenz“ mit „Aufbewahrung der Nutzerverknüpfung (Tage)“ auf 365 und den Auswahlfeldern „KI-Hinweis im Chat“ und „KI-Hinweis außerhalb des Chats“, beide auf „Voll: der Satz mit Link unter jeder Ausgabe“](screenshots/de/shot04-einstellungen-de.png)

2. Tragen Sie unter „Aufbewahrung der Nutzerverknüpfung (Tage)“ die Zahl der
   Tage ein. 0 behält die Verknüpfung unbegrenzt.
3. Wählen Sie unter „KI-Hinweis im Chat“ eine Darstellung:
   - „Voll: der Satz mit Link unter jeder Ausgabe“
   - „Kompakt: kleines „KI“-Zeichen mit Link; der Satz bleibt für
     Screenreader und beim Kopieren erhalten“
   - „Einmal je Gespräch: der Satz einmal am Chat, jede Antwort kompakt“
4. Wählen Sie unter „KI-Hinweis außerhalb des Chats“ „Voll“ oder „Kompakt“.
   Diese Einstellung gilt für Kursinhalte, erzeugte Aktivitäten und Fragen.
5. Klicken Sie auf „Änderungen speichern“.

**Erwartetes Ergebnis**
Neue Anzeigen des Hinweises folgen der gewählten Darstellung. Die für
Programme lesbare Kennzeichnung bleibt in jeder Darstellung gleich. Der
geplante Task „Nutzerverknüpfung abgelaufener KI-Provenance-Datensätze
anonymisieren“ entfernt die Verknüpfung zur Person aus Nachweisen, die älter
sind als die eingestellte Frist.

**Einschränkungen / Hinweise**

- Vorgabe ist überall „Voll“ und 365 Tage. Ob 365 Tage für Ihre Website
  passen, entscheidet Ihr Datenschutz (`q02`).
- Ob „Einmal je Gespräch“ für Art. 50 Abs. 1 KI-VO an Ihrem Standort genügt,
  lassen Sie bitte rechtlich bestätigen.
- Die Frist entfernt nur die Verknüpfung zur Person. Der Nachweis bleibt.
