# KI-Transparenz — Benutzer-Dokumentation

## Meta

Dieses Dokument beschreibt, wie Nutzende und Administration mit dem Plugin
KI-Transparenz arbeiten. Basissprache dieser Datei ist Deutsch
(`docsBase: de`). Eine englische Fassung gibt es derzeit nicht.

---

## Zielgruppen

- **Lernende und Lehrende** sehen bei KI-erzeugten Inhalten einen Hinweis und
  können die Herkunft eines Inhalts prüfen.
- **Administration und Management** wählen die Darstellung des Hinweises, legen
  die Aufbewahrung fest und lesen den Herkunftsbericht.

---

## Voraussetzungen

- Das Plugin „eLeDia.ai | KI-Suite“ ist installiert.
- KI-Inhalte werden nur gekennzeichnet, wenn das Plugin, das sie erzeugt, die
  Kennzeichnung nutzt. Heute tun das vor allem die Chat-Funktionen der Suite.

---

## Typischer Ablauf

1. Eine Person stellt im Chat eine Frage. Die KI antwortet.
2. Unter der Antwort steht: „Dieser Inhalt wurde von einer KI erzeugt.“ und der
   Link „Herkunft prüfen“.
3. Der Link öffnet eine Seite mit den Angaben zu dieser Antwort.
4. Die Administration sieht im Herkunftsbericht alle Nachweise der Website.

---

## Kernbegriffe

- **Herkunftsnachweis:** Eintrag, den die Website für jede gekennzeichnete
  KI-Ausgabe anlegt. Er enthält keine Kopie des Inhalts, nur eine Prüfsumme.
- **Kennzeichnung:** eine für Programme lesbare Markierung im Inhalt und ein
  sichtbarer Hinweis für Menschen.
- **Ohne Kennzeichnung:** Eine Ausgabe ist ohne ihre Markierung
  hinausgegangen. Das ist der Befund, auf den es ankommt.

---

## Funktionen

### KI-Hinweis lesen

**Was tut es?**
Unter KI-erzeugten Inhalten steht ein Hinweis, dass eine KI sie erzeugt hat.

**Bedienung**

1. Den Hinweis unter der Antwort lesen.
2. Bei Bedarf auf „Herkunft prüfen“ klicken.

**Erwartetes Ergebnis**
Je nach Einstellung der Website sehen Sie den ganzen Satz oder ein kleines
„KI“-Zeichen. Screenreader lesen in beiden Fällen den ganzen Satz vor. Beim
Kopieren einer Antwort wird der Satz mitkopiert.

**Hinweise**

- Steht kein Link „Herkunft prüfen“ dabei, gibt es zu diesem Inhalt keinen
  Nachweis.
- Ist „einmal je Gespräch“ eingestellt, steht der Satz einmal am Chat. Jede
  Antwort trägt dann das „KI“-Zeichen.

---

### Herkunft eines Inhalts prüfen

**Was tut es?**
Die Seite „Herkunft eines Inhalts“ zeigt, ob und welche KI an einem Inhalt
beteiligt war.

**Bedienung**

1. Unter einem Inhalt auf „Herkunft prüfen“ oder das „KI“-Zeichen klicken.
2. Die Angaben lesen.
3. Über den Link oben zurückkehren.

**Erwartetes Ergebnis**
Sie sehen: welches Plugin den Inhalt erzeugt hat, die Art der Ausgabe,
Anbieter und Modell, den Zeitpunkt, den Stand der Kennzeichnung und eine
Prüfsumme.

**Hinweise**

- Sie müssen angemeldet sein.
- Die Seite zeigt nie, wer den Inhalt ausgelöst hat.
- Der Rückweg führt zur vorherigen Seite. Gibt es keine, führt er zum Kurs
  oder zur Aktivität, sonst zum Dashboard. Einen Kurs nennt die Seite nur, wenn
  Sie ihn sehen dürfen.
- Ist die Kennung unbekannt, erscheint ein Hinweis statt eines Fehlers.
- Unter „Anbieter und Modell“ steht der Dienst, der geantwortet hat, und das
  Modell, etwa „eLeDia.ai RAG-Agent / gpt-oss-120b (IONOS)“. Fehlt das
  Modell, war es beim Erzeugen nicht bekannt. Die Angabe wird beim Erzeugen
  festgeschrieben und ändert sich später nicht.

---

### Herkunftsbericht lesen (Administration)

**Was tut es?**
Der Bericht „KI-Herkunftsnachweise“ listet alle Nachweise der Website, die
neuesten zuerst.

**Bedienung**

1. Die KI-Suite öffnen und die Kachel „KI-Transparenz“ wählen.
2. Die Zahl „ohne Kennzeichnung“ oben prüfen.
3. Einen Eintrag mit „Öffnen“ im Detail ansehen.

**Erwartetes Ergebnis**
Sie sehen je Nachweis: Art, „Erzeugt von“, Dienst und Modell, Zeitpunkt und
Stand der Kennzeichnung.

**Hinweise**

- Den Bericht sehen Personen mit der Berechtigung
  `local/aitransparency:viewreport`, standardmäßig Manager und Administration.
- Ein Eintrag „Noch nicht gekennzeichnet“ bedeutet: Die Ausgabe ging ohne
  ihre Markierung hinaus.
- Das Handbuch der KI-Suite erklärt den Bericht im Kapitel „KI-Transparenz:
  der Herkunftsbericht“.

---

### Einstellungen (Administration)

Die Einstellungen finden Sie unter Website-Administration > Plugins >
Lokale Plugins > KI-Transparenz.

| Einstellung | Wirkung | Vorgabe |
|---|---|---|
| Aufbewahrung der Nutzerverknüpfung (Tage) | Nach dieser Zahl von Tagen wird die Person aus dem Nachweis entfernt. Der Nachweis bleibt. 0 behält die Verknüpfung unbegrenzt. | 365 |
| KI-Hinweis im Chat | voll, kompakt oder einmal je Gespräch | voll |
| KI-Hinweis außerhalb des Chats | voll oder kompakt | voll |

**Hinweise**

- Die für Programme lesbare Markierung ist in jeder Darstellung gleich.
- Ob „einmal je Gespräch“ für Art. 50 Abs. 1 KI-VO an Ihrem Standort genügt,
  lassen Sie bitte rechtlich bestätigen.
- Die Entfernung der Person übernimmt die geplante Aufgabe „Nutzerverknüpfung
  abgelaufener KI-Provenance-Datensätze anonymisieren“, täglich nachts.

---

## Einschränkungen

- Bilder und Dateien werden noch nicht gekennzeichnet.
- Nicht jede KI-Funktion der Suite zeigt den sichtbaren Hinweis. Werkzeuge für
  Lehrende, deren Ergebnis vor der Weitergabe geprüft wird, zeigen ihn derzeit
  nicht.
- Das Plugin ersetzt keine rechtliche Bewertung.
