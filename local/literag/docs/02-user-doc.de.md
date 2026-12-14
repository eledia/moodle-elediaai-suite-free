# eLeDia.ai | LiteRAG — Benutzer-Dokumentation

## Meta

Deutsche Fassung der Benutzer- und Administrationsdokumentation von LiteRAG
(`feat01`–`feat07`). Die englische Fassung ist `02-user-doc.en.md`, mit
demselben Inhalt und demselben Gerüst; beide Fassungen werden gemeinsam
gepflegt. Die Hilfeseite der „eLeDia.ai | KI-Suite“ (Link „Dokumentation:
LiteRAG“) zeigt diese Datei bei deutscher Oberfläche, die englische Fassung in
den übrigen Sprachen; dieser Abschnitt erscheint dort nicht. Nicht umbenennen
oder verschieben. Stand: Release 1.1.13.

Die ältere englische Datei `02-user-doc.md` (bisher `docsBase: en`) bleibt
unverändert liegen. Sie hat noch das frühere Gerüst und ist inhaltlich nicht auf
dem Stand dieser Fassung; die Abweichungen stehen in `04-tasks.md` (`q01`).

---

# Produkt-Nutzung — Übersicht

eLeDia.ai | LiteRAG ist das Moodle-lokale RAG-Backend für den „eLeDia.ai |
KI-Tutor“. Es speichert indexierte Kursinhalte in der Moodle-Datenbank, sucht
passende Textstellen, prüft die Moodle-Sichtbarkeit der anfragenden Person und
erzeugt daraus mit einem OpenAI-kompatiblen Sprachmodell fundierte
Tutor-Antworten mit Quellen.

LiteRAG ist kein Chat-Frontend für Lernende. Lernende nutzen weiterhin den
KI-Tutor im Kurs oder auf der Tutor-Seite. LiteRAG arbeitet im Hintergrund als
sicherer Dienst für Retrieval, Gesprächsverlauf, optionales Langzeitgedächtnis
und die Verbindung zum LLM.

## Zielgruppen

Eine eigene Oberfläche hat LiteRAG nur für Administrator/innen. Teilnehmer/innen
und Trainer/innen arbeiten mit dem KI-Tutor und mit „eLeDia.ai | KI-Quellen“.

| Rolle | Typische Aufgaben |
|---|---|
| Teilnehmer/innen | Stellen Fragen im KI-Tutor und erhalten Antworten aus freigegebenen Kursinhalten. |
| Trainer/innen | Geben Kursinhalte für die Indexierung frei und prüfen, ob der Tutor kursbezogen antwortet. |
| Administrator/innen | Verbinden LiteRAG mit LLM, „eLeDia.ai \| KI-Quellen“, „Model Context Protocol“ und dem KI-Tutor; pflegen Datenschutz, Protokollierung und Aufbewahrung. |

## Hauptanwendungsfälle

LiteRAG sorgt dafür, dass Tutor-Antworten nicht nur aus allgemeinem
Modellwissen entstehen, sondern auf freigegebenen Moodle-Kursinhalten und den
Berechtigungen der lernenden Person basieren.

- Kursinhalte, die in „eLeDia.ai | KI-Quellen“ freigegeben sind, auf derselben
  Website durchsuchbar halten, ohne externen Dienst.
- Fragen im KI-Tutor mit belegten Antworten und Quellenhinweisen beantworten.
- Optional Live-Daten aus Moodle einbeziehen, etwa Fristen, Aufgaben oder
  Bewertungen der fragenden Person.
- Gesprächsverlauf, Langzeitgedächtnis, Protokollierung und Aufbewahrung
  datensparsam steuern.

## Typischer Ablauf

1. „eLeDia.ai | KI-Quellen“ liest freigegebene Kursinhalte aus Moodle.
2. KI-Quellen sendet Text und Metadaten an den LiteRAG-Ingest-Endpunkt.
3. LiteRAG speichert Dokumente und Chunks in Moodle-Tabellen.
4. Eine lernende Person stellt im Tutor eine Frage.
5. Der Tutor ruft den LiteRAG-MCP-Endpunkt auf.
6. LiteRAG sucht relevante Chunks und filtert sie gegen Moodle-Berechtigungen.
7. LiteRAG sendet Frage und Kontext an das konfigurierte LLM.
8. Der Tutor zeigt die Antwort mit Quellen in Moodle an.

## Kernkonzepte (Benutzerperspektive)

LiteRAG verbindet drei Bereiche der eLeDia.ai-Tutor-Landschaft:

| Komponente | Aufgabe |
|---|---|
| „eLeDia.ai \| KI-Tutor“ | Zeigt den Chat in Moodle und ruft das LiteRAG-Tool `tutor_chat` auf. |
| „eLeDia.ai \| KI-Quellen“ | Sendet freigegebene Moodle-Kursinhalte an LiteRAG. |
| LiteRAG | Speichert, sucht, filtert und beantwortet Fragen mit Quellen. |
| „Model Context Protocol“ | Stellt optional Live-Moodle-Tools bereit, zum Beispiel Kurse, Aufgaben oder Fristen. |

- **Chunk:** ein gespeicherter Textabschnitt eines Kursinhalts. LiteRAG sucht
  in Chunks, nicht in ganzen Dateien.
- **Kandidaten- und Kontext-Chunks:** Die Suche liefert zuerst Kandidaten; nach
  der Prüfung der Berechtigungen gehen die passendsten als Kontext an das LLM.
  Ihre Zahl entspricht auch der Zahl der Quellenhinweise.
- **Quellen:** Die Antwort verweist mit Markern wie `[S1]` auf die Kursinhalte,
  aus denen sie stammt.
- **Tool:** eine Funktion, die der Tutor bei LiteRAG aufruft (etwa
  `tutor_chat`), oder ein Live-Moodle-Tool aus „Model Context Protocol“.
- **Langzeitgedächtnis:** optional gespeicherte Fakten zu einer Person, nur mit
  deren Zustimmung.

## Voraussetzungen und Einrichtung

- Moodle 4.5 bis 5.2.
- „eLeDia.ai | KI-Suite“ ist installiert.
- Für Kursinhalte: „eLeDia.ai | KI-Quellen“ mit LiteRAG als Aufnahmeziel.
- Für die Chat-Oberfläche: „eLeDia.ai | KI-Tutor“.
- Optional für Live-Moodle-Tools: „Model Context Protocol“.
- Ein OpenAI-kompatibler LLM-Endpunkt mit API-Schlüssel.
- Die Einstellungen gehören zur Website-Administration. Die Dokumentation zu
  LiteRAG sehen Personen mit der Fähigkeit „LiteRAG-Backend-Einstellungen
  verwalten“.

Öffnen Sie **Website-Administration > Plugins > Lokale Plugins > eLeDia.ai |
LiteRAG** oder auf der Übersicht der „eLeDia.ai | KI-Suite“ in der Gruppe
„Material und Quellen“ bei der Kachel „LiteRAG“ den Link „Einstellungen“. Über
den Einstellungen stehen die Links „Einstellungen“, „Zustand“ und „Tutor
einrichten“ sowie „LiteRAG“, „KI-Quellen“ und „MCP“. Auf der Kachel lässt sich
LiteRAG auch aktivieren und deaktivieren.

Die Einstellungsseite hat die Abschnitte „Verbindung“, „LLM
(OpenAI-kompatibel)“, „Retrieval & Chunking“, „Live-Moodle-Tools“, „Tool-Namen“
und „Gedächtnis, Logging & Aufbewahrung“. Wie Sie sie einrichten, steht im Teil
„Funktionen bedienen“. Jede Änderung übernehmen Sie mit „Änderungen speichern“.

## Datenschutz

LiteRAG unterstützt datensparsame Konfiguration.

- **In der Website gespeichert:** indexierte Kursinhalte, Gespräche mit dem
  KI-Tutor, das Langzeitgedächtnis (nur mit Zustimmung) und ein Protokoll der
  Anfragen. Den Fragetext enthält das Protokoll nur bei der Stufe „Vollständig
  (Fragetext speichern)“.
- **An das LLM gesendet:** die Frage, passende Auszüge aus Kursinhalten und,
  wenn aktiviert, Ergebnisse der Live-Moodle-Tools (etwa Bewertungen, Termine,
  Fortschritt) sowie eine Zusammenfassung oder Fakten aus dem Gedächtnis.
- **Aufbewahrung:** Das Protokoll der Anfragen wird standardmäßig 90 Tage
  aufbewahrt, Gespräche 365 Tage nach der letzten Nutzung. Ein geplanter Task räumt täglich auf.
- **Export und Löschung:** Der Moodle Privacy Provider exportiert und löscht
  LiteRAG-Daten im Rahmen der Moodle-Datenschutzprozesse.

Die Einstellungen dazu beschreibt der Funktionsabschnitt „Gedächtnis,
Protokollierung und Aufbewahrung einstellen“. Einzelheiten stehen in
`privacy.md`.

## Grenzen

- LiteRAG ist kein Chat-Frontend; Lernende sehen nur den KI-Tutor.
- LiteRAG indexiert Kurse nicht selbstständig aus der Oberfläche heraus. Dafür
  ist „eLeDia.ai | KI-Quellen“ zuständig.
- Wenn ein Kurs noch nicht indexiert ist, kann der Tutor zwar allgemein
  antworten, aber keine geerdeten Antworten aus diesem Kurs liefern.
- LiteRAG sucht mit der Volltextsuche der Datenbank, ohne Embeddings und ohne
  Vektor-Datenbank.
- Live-Moodle-Tools lesen nur. Nachrichten sendet der Tutor nur, wenn
  „Nachrichtenversand erlauben“ aktiviert ist, und erst nach Vorschau und
  ausdrücklicher Bestätigung im Chat.
- Tutor-Anfragen sind je Person und Minute sowie je Person und Tag begrenzt.

## FAQ und Fehlerbehebung

### Der Tutor antwortet ohne Kursquellen

Prüfen Sie:

- Ist der Kurs durch „eLeDia.ai | KI-Quellen“ indexiert?
- Sind Dokumente in LiteRAG angekommen?
- Übergibt der Tutor den Kurskontext?
- Hat die anfragende Person Zugriff auf Kurs und Aktivität?
- Sind genügend Kandidaten- und Kontext-Chunks konfiguriert?

### KI-Quellen kann keine Dokumente senden

Prüfen Sie:

- Ist in „eLeDia.ai | KI-Quellen“ als „Aufnahmeziel“ „LiteRAG (auf dieser
  Website)“ ausgewählt?
- Ist der „Ingest-API-Schlüssel“ in LiteRAG gesetzt? KI-Quellen liest ihn
  direkt von dort.
- Ist „Endpunkte deaktivieren“ deaktiviert?
- Ist LiteRAG auf der Übersicht der KI-Suite aktiviert?
- Ist LiteRAG unter der Adresse der Website erreichbar? KI-Quellen ruft es
  darüber auf.

### Der Tutor-Dienst ist nicht verfügbar

Prüfen Sie:

- Ist der LiteRAG-MCP-Endpunkt im Tutor korrekt eingetragen?
- Stimmen Tool-Namen im Tutor und in LiteRAG überein?
- Ist das optionale Tutor-Transport-Token korrekt?
- Funktioniert die LLM-Verbindung?
- Ist der Timeout ausreichend, aber kleiner als der Tutor-Timeout?

### Antworten sind langsam

Mögliche Ursachen:

- Zu viele Kandidaten- oder Kontext-Chunks.
- Aktiviertes LLM-Reranking.
- Langsamer LLM-Endpunkt.
- Live-Moodle-Tools mit vielen Tool-Runden.
- PDF-Texte oder große Kursinhalte mit ungünstigem Chunking.

Reduzieren Sie testweise Kandidaten, Kontext-Chunks oder Tool-Runden und prüfen
Sie die Latenz erneut.

### Was ist im laufenden Betrieb zu tun?

- Nach Deployments Moodle-Caches leeren.
- Nach Änderungen an LLM, Retrieval oder Tool-Namen eine allgemeine und eine
  kursbezogene Testfrage stellen.
- Protokollierung und Aufbewahrung regelmäßig gegen die Datenschutzvorgaben
  prüfen.
- Indexstatus in „eLeDia.ai | KI-Quellen“ nach größeren Kursänderungen
  kontrollieren.
- Bei LLM- oder Proxy-Wechsel API-Basis-URL, Modellname und Token-Limits
  prüfen.

### Wo finde ich weitere Dokumentation?

- `README.de.md` im Plugin für Installation, CI und technische Details.
- `README.md` als englische Referenz.
- Dokumentation zu „eLeDia.ai | KI-Tutor“ für die Chat-Oberfläche und
  Tutor-Profile.
- Dokumentation zu „eLeDia.ai | KI-Quellen“ für Kursfreigabe und
  Indexierungsprozesse.

---

# Funktionen bedienen

## Für Administrator/innen

### Verbindung einrichten (`feat01`, `feat07`)

**Was tut es?**

Im Abschnitt „Verbindung“ werden die Endpunkte und Secrets gepflegt, über die
KI-Quellen und der KI-Tutor mit LiteRAG sprechen.

**Wann nutze ich es?**

Bei der Ersteinrichtung, wenn sich ein Secret ändert oder wenn Sie LiteRAG im
Notfall stoppen müssen.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG (siehe „Voraussetzungen und
   Einrichtung“), Abschnitt „Verbindung“.
2. Lesen Sie unter „Endpunkt-URLs“ die Ziel-URLs ab. In „eLeDia.ai |
   KI-Quellen“ wählen Sie nur LiteRAG als Ziel aus; die Route
   `/local/literag/ingest.php/documents/upsert` wird aus der Adresse der Website
   abgeleitet. Im KI-Tutor tragen Sie als RAG-Server-URL die Adresse
   `/local/literag/mcp.php` Ihrer Website ein.
3. Setzen Sie die Felder:

   | Einstellung | Bedeutung |
   |---|---|
   | „Ingest-API-Schlüssel“ | Gemeinsames Secret, das KI-Quellen im Header `X-API-Key` mitsendet. KI-Quellen liest den Wert von hier; es gibt keine zweite Stelle dafür. |
   | „Tutor-Transport-Token (optional)“ | Optionales zusätzliches Bearer-Token für Tutor-Aufrufe. |
   | „Tutor-Anfragen pro Person und Minute“, „Tutor-Anfragen pro Person und Tag“ | Obergrenzen für Tutor-Anfragen einer Person (Standard 20 bzw. 200, mindestens 1). |
   | „Endpunkte deaktivieren“ | Not-Aus für Ingest- und Tutor-Endpunkt. |

4. Klicken Sie auf „Änderungen speichern“.

**Erwartetes Ergebnis**

KI-Quellen kann Kursinhalte an LiteRAG senden, und der Tutor erreicht den
Tutor-Endpunkt. Ist „Endpunkte deaktivieren“ aktiviert, liefern beide Endpunkte
eine Service-unavailable-Antwort.

**Einschränkungen / Hinweise**

Solange kein „Ingest-API-Schlüssel“ gesetzt ist, nimmt LiteRAG keine Inhalte
an.

### Sprachmodell anbinden (`feat03`)

**Was tut es?**

Im Abschnitt „LLM (OpenAI-kompatibel)“ wird das Modell angebunden, das die
Antworten erzeugt.

**Wann nutze ich es?**

Bei der Ersteinrichtung und bei jedem Wechsel von LLM-Anbieter, Proxy oder
Modell.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG, Abschnitt „LLM
   (OpenAI-kompatibel)“.
2. Setzen Sie die wichtigen Felder:
   - „API-Basis-URL“, zum Beispiel `https://api.openai.com/v1` oder ein
     LiteLLM-Proxy.
   - „API-Schlüssel“, der nur serverseitig in Moodle gespeichert wird.
   - „Modell“, zum Beispiel ein Chat-Completions-Modell.
   - „Temperatur“, „Maximale Ausgabe-Token“ und „Anfrage-Timeout (Sekunden)“.
   - „Private/Loopback-LLM-Hosts erlauben“ nur für vertrauenswürdige lokale
     oder Docker-Endpunkte aktivieren.

   ![Abschnitt „LLM (OpenAI-kompatibel)“ der LiteRAG-Einstellungen mit den Feldern Modell, Temperatur, Maximale Ausgabe-Token und Anfrage-Timeout (Sekunden) sowie dem nicht aktivierten Kontrollkästchen Private/Loopback-LLM-Hosts erlauben; die Felder API-Basis-URL und API-Schlüssel sind im Bild ausgeblendet](screenshots/de/shot01-einstellungen-llm-de.png)

3. Klicken Sie auf „Änderungen speichern“.

**Erwartetes Ergebnis**

Der Tutor erzeugt Antworten über das eingestellte Modell.

**Einschränkungen / Hinweise**

- Halten Sie den Anfrage-Timeout unter dem Timeout des Tutor-Blocks (Standard
  30 s), damit Antworten rechtzeitig zurückkommen.
- „Private/Loopback-LLM-Hosts erlauben“ deaktiviert den SSRF-Schutz von Moodle
  für die LLM-Adresse.

**Häufige Fehler**

Wenn der Tutor keine Antwort erzeugt, prüfen Sie zuerst API-Schlüssel,
Basis-URL, Modellname und Timeout.

### Retrieval und Chunking einstellen (`feat02`)

**Was tut es?**

Im Abschnitt „Retrieval & Chunking“ wird gesteuert, wie viele Inhalte LiteRAG
sucht und an das Modell übergibt.

**Wann nutze ich es?**

Wenn Antworten zu wenig Kursbezug haben oder zu langsam bzw. zu teuer sind.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG, Abschnitt „Retrieval &
   Chunking“.
2. Passen Sie die Werte an:

   | Einstellung | Wirkung |
   |---|---|
   | „Chunk-Größe (Zeichen)“ | Zielgröße gespeicherter Textabschnitte. |
   | „Chunk-Überlappung (Zeichen)“ | Überlappung zwischen Chunks, damit Kontext erhalten bleibt. |
   | „Kandidaten-Chunks“ | Anzahl der Suchtreffer vor Berechtigungsfilterung. |
   | „Kontext-Chunks“ | Anzahl der Chunks, die dem LLM als Kontext übergeben werden. |
   | „LLM-Reranking aktivieren“, „Rerank-Modell“ | Optionales Nachsortieren der Suchtreffer durch das LLM; ohne eigenes Rerank-Modell dient das Antwortmodell. |
   | „pdftotext-Pfad (optional)“ | Optionaler Poppler-Pfad für bessere PDF-Textextraktion. |

3. Klicken Sie auf „Änderungen speichern“.

**Erwartetes Ergebnis**

Neue Fragen werden mit den geänderten Werten beantwortet.

**Einschränkungen / Hinweise**

- Mehr Kandidaten und mehr Kontext können Antworten verbessern, erhöhen aber
  Latenz und Kosten.
- Ohne „pdftotext-Pfad“ liest LiteRAG PDFs mit dem mitgelieferten Parser.

### Live-Moodle-Tools einstellen (`feat05`)

**Was tut es?**

LiteRAG kann optional lesende Moodle-Tools aus „Model Context Protocol“
verwenden. Dadurch kann der Tutor neben indexierten Kursinhalten auch Live-Daten
einbeziehen, etwa:

- aktuelle Kurse,
- Aufgaben und Abgabestatus,
- Fristen aus dem Kalender,
- Bewertungen,
- Fortschritt und Kursaktivitäten.

**Wann nutze ich es?**

Wenn Lernende den Tutor auch nach eigenen Fristen, Abgaben oder Bewertungen
fragen sollen.

**Voraussetzungen**

Live-Moodle-Tools benötigen „Model Context Protocol“.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG, Abschnitt „Live-Moodle-Tools“.
2. Aktivieren oder deaktivieren Sie „Live-Moodle-Tools aktivieren“ (Standard:
   aktiviert).
3. Begrenzen Sie bei Bedarf „Maximale Tool-Runden“ und „Tool-Call-Timeout
   (Sekunden)“.
4. Aktivieren Sie „Nachrichtenversand erlauben“ nur bewusst (Standard:
   deaktiviert).
5. Klicken Sie auf „Änderungen speichern“.

**Erwartetes Ergebnis**

Der Tutor beantwortet Fragen nach persönlichen Moodle-Daten mit den
Berechtigungen der fragenden Person. Ohne Live-Tools antwortet er nur aus den
indexierten Kursinhalten.

**Einschränkungen / Hinweise**

Standardmäßig sind nur lesende Tools sinnvoll. Schreibende Tools bleiben an
explizite Zwei-Schritt-Bestätigungen gebunden: Der Tutor zeigt eine Vorschau
der Nachricht und sendet erst nach ausdrücklicher Bestätigung im Chat.

### Tool-Namen abstimmen (`feat03`, `feat04`)

**Was tut es?**

Die Tool-Namen in LiteRAG müssen zu den Tool-Namen im Tutor passen.

**Wann nutze ich es?**

Nur wenn der Tutor mit anderen Tool-Namen konfiguriert ist.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG, Abschnitt „Tool-Namen“.
2. Prüfen Sie die Standardwerte:

   | Tool | Zweck |
   |---|---|
   | `tutor_chat` | Antwort auf eine Tutor-Frage erzeugen. |
   | `tutor_get_history` | Gesprächsverlauf abrufen. |
   | `tutor_delete_conversation` | Einzelnes Gespräch löschen. |
   | `tutor_delete_user_data` | Nutzerdaten löschen. |
   | `tutor_set_memory_optin` | Zustimmung zum Langzeitgedächtnis setzen. |
   | `tutor_recluster_questions` | Fragen nächtlich neu nach Themen gruppieren. |

3. Klicken Sie nach einer Änderung auf „Änderungen speichern“.

**Erwartetes Ergebnis**

Der Tutor findet alle Tools, die er bei LiteRAG aufruft.

**Einschränkungen / Hinweise**

Ändern Sie diese Namen nur, wenn der Tutor entsprechend angepasst ist.

### Gedächtnis, Protokollierung und Aufbewahrung einstellen (`feat04`, `feat06`)

**Was tut es?**

Im Abschnitt „Gedächtnis, Logging & Aufbewahrung“ legen Sie fest, was LiteRAG
über Personen speichert und wie lange.

**Wann nutze ich es?**

Bei der Einrichtung und wenn sich die Datenschutzvorgaben der Website ändern.

**Bedienung**

1. Öffnen Sie die Einstellungsseite von LiteRAG, Abschnitt „Gedächtnis, Logging
   & Aufbewahrung“.
2. Wichtige Optionen:
   - „Langzeitgedächtnis aktivieren“ nur, wenn der gewünschte Nutzungsfall und
     die Zustimmung klar geregelt sind.
   - Den „Protokollierungsdetailgrad“ möglichst niedrig halten, wenn keine
     Detailanalyse notwendig ist („Nur Fehler“, „Zählwerte (ohne Fragetext)“
     oder „Vollständig (Fragetext speichern)“).
   - „Aufbewahrung des Query-Logs (Tage)“ und „Aufbewahrung von Gesprächen
     (Tage)“ passend zur Richtlinie der Website setzen (0 = dauerhaft behalten).
3. Klicken Sie auf „Änderungen speichern“.
4. Prüfen Sie nach Änderungen an Datenschutztexten und Backend-Speicherung die
   Zustimmung im Tutor.

**Erwartetes Ergebnis**

Abgelaufene Protokolleinträge und lange nicht genutzte Gespräche löscht ein
geplanter Task täglich. Ohne Zustimmung wird nichts gemerkt; ein Widerruf leert
das gespeicherte Gedächtnis.

**Einschränkungen / Hinweise**

Der Moodle Privacy Provider exportiert und löscht LiteRAG-Daten im Rahmen der
Moodle-Datenschutzprozesse.

### Kursinhalte indexieren (`feat01`, `feat02`)

**Was tut es?**

Kursinhalte gelangen über „eLeDia.ai | KI-Quellen“ in LiteRAG und stehen dem
Tutor danach als Quellen zur Verfügung.

**Wann nutze ich es?**

Wenn der Tutor zu einem Kurs belegte Antworten geben soll.

**Bedienung**

Empfohlener Ablauf:

1. Den „Ingest-API-Schlüssel“ von LiteRAG setzen.
2. In „eLeDia.ai | KI-Quellen“ als „Aufnahmeziel“ „LiteRAG (auf dieser
   Website)“ auswählen; mehr ist dort nicht einzutragen.
3. Kurse oder Aktivitäten für die Aufnahme freigeben.
4. Die Aufnahme in KI-Quellen auslösen oder den geplanten Task abwarten.
5. In KI-Quellen am Indexstatus prüfen, ob der Kurs indexiert ist.
6. Im Kurs eine fachliche Testfrage stellen.

**Erwartetes Ergebnis**

Der Tutor antwortet zu diesem Kurs mit Quellenhinweisen auf die freigegebenen
Inhalte.

**Einschränkungen / Hinweise**

LiteRAG indexiert Kurse nicht selbstständig aus der Oberfläche heraus. Wenn ein
Kurs noch nicht indexiert ist, kann der Tutor zwar allgemein antworten, aber
keine geerdeten Antworten aus diesem Kurs liefern.
