# Model Context Protocol — Benutzer-Dokumentation

## Meta

Diese Anleitung beschreibt, wie Administrator/innen das Plugin einrichten und wie
Nutzer/innen einen MCP-Client mit Moodle verbinden und die Tools nutzen. Sie ist
die deutsche Fassung; die englische Fassung `02-user-doc.en.md` hat dieselben
Kapitel und Funktionsabschnitte in derselben Reihenfolge.

- Die Datei wird zur Laufzeit gelesen: von der Hilfeseite „Hilfe zu Model
  Context Protocol“ der Suite und vom Tool `moodle_plugin_docs`. Kapitel und
  Abschnitte sollen deshalb auch einzeln verständlich bleiben.
- Die ältere `02-user-doc.md` ohne Sprachkürzel (englisch) bleibt unverändert
  bestehen. Diese Fassung deckt ihren Inhalt vollständig ab; offene Fragen zu ihr
  stehen in `04-tasks.md` (q09, q10).
- Der Teil „Funktionen bedienen“ ist nicht nach Rollen gruppiert: Tokens,
  Anmeldung und Tools stehen allen Nutzer/innen mit den nötigen Rechten offen,
  nicht nur Teilnehmer/innen oder Trainer/innen. Für wen ein Abschnitt gilt, steht
  jeweils unter „Voraussetzungen“.
- Bilder: Die Anleitung enthält drei Bilder aus `screenshots/de/`; Inventar und
  Alt-Texte stehen in `screenshots.md`.

---

# Produkt-Nutzung — Übersicht

Das eLeDia MCP-Plugin verbindet freigegebene MCP-Clients und KI-Agenten mit
Moodle über einen kuratierten Tool-Katalog. Jede Anfrage läuft unter dem
angemeldeten Moodle-Nutzerkonto und respektiert die normalen Moodle-Rechte,
Einschreibungen und Sichtbarkeiten.

## Zielgruppen

- **Administrator/innen** richten den Zugang ein: Sie wählen die externen
  MCP-Services, legen Token- und CORS-Regeln und Anfragegrenzen fest, aktivieren
  bei Bedarf die Anmeldung per OAuth und können den Endpunkt mit der
  Notabschaltung sofort sperren.
- **Lehrende** nutzen in ihrem MCP-Client Tools für ihre Kurse, etwa Abgaben
  lesen und bewerten, Kurse und Aktivitäten anlegen oder Lernziele setzen.
  Schreibende Schritte laufen immer über Vorschau und Bestätigung.
- **Lernende** fragen ihren MCP-Client nach ihren Kursen, Terminen, Bewertungen
  und Tests und bekommen nur, was sie in Moodle selbst sehen dürften.

## Hauptanwendungsfälle

- Einen MCP-Client, zum Beispiel Claude Desktop, mit Moodle verbinden, ohne eine
  eigene Schnittstelle zu bauen.
- Den Tutor der Suite und andere KI-Agenten mit aktuellen Daten aus Moodle
  versorgen: Kurse, Termine, Bewertungen, Tests.
- Lehrenden schreibende Hilfen geben (Nachricht, Kurs, Aktivität, Bewertung), bei
  denen die Person jeden Schritt vorher sieht und bestätigt.
- Einem Client die Anmeldung per OAuth erlauben, statt Tokens von Hand zu
  verteilen.
- Im Client nachschlagen lassen, wie eine Funktion eines installierten Plugins
  bedient wird.

## Typischer Ablauf

1. Administrator/innen aktivieren den MCP-Service und legen auf der
   MCP-Konfigurationsseite die Regeln für Tokens und Anfragen fest.
2. Sie erstellen unter **Einstellungen → MCP-Tokens** ein Token für Ihren
   MCP-Client und kopieren es sofort – oder Ihr Client meldet Sie per OAuth an.
3. Sie tragen Server-URL und Token in Ihren MCP-Client ein, zum Beispiel mit der
   Claude-Desktop-Konfiguration von der Token-Seite.
4. Sie stellen im Client Ihre Frage oder wählen einen Workflow-Prompt. Der Client
   ruft die passenden Tools auf; Moodle antwortet mit dem, was Ihr Nutzerkonto
   sehen darf.
5. Soll etwas in Moodle geändert werden, zeigt das Tool zuerst eine Vorschau.
   Erst nach Ihrer Bestätigung ändert Moodle etwas.
6. Ein Token, das Sie nicht mehr brauchen, widerrufen Sie auf derselben Seite.

## Kernkonzepte (Benutzerperspektive)

- **MCP-Client:** die Anwendung, mit der Sie arbeiten, etwa ein
  Desktop-Assistent oder der Tutor der Suite. Sie spricht über das Model Context
  Protocol mit Moodle.
- **Tool:** eine Moodle-Funktion, die der Client aufrufen kann, zum Beispiel „meine
  Kurse auflisten“ oder „Abgabe bewerten“. Welche Tools ein Client sieht, hängt
  von Edition, Einstellungen und Ihren Rechten ab.
- **Token:** der Zugang eines Clients zu Ihrem Nutzerkonto. Es handelt in Ihrem
  Namen und ist so geheim wie ein Passwort.
- **Externer MCP-Service:** der in Moodle angelegte externe Service, für den Tokens
  ausgestellt werden. Nur Services, die die Administration für MCP freigibt,
  stehen zur Wahl.
- **Vorschau und Bestätigung:** Schreibtools ändern beim ersten Aufruf nichts,
  sondern zeigen, was geschehen würde. Erst der zweite Aufruf mit Bestätigung
  (`confirm=true`) ändert Moodle.
- **Free- und Premium-Tools:** Ohne Premium-Add-on stehen die freien Basis-Tools
  zur Verfügung; das Premium-Add-on schaltet den vollständigen Katalog frei.
- **Workflow-Prompt:** eine vorbereitete Anleitung für den Client, etwa
  **Wochenüberblick**, die mehrere Tools in sinnvoller Reihenfolge nutzt.

## Voraussetzungen und Einrichtung

- Moodle 4.5 bis 5.2 und das Plugin „eLeDia.ai | KI-Suite“ (Pflichtabhängigkeit).
- Webservices müssen in Moodle aktiviert sein, ebenso das Protokoll „Model Context
  Protocol“ unter „Website-Administration“ → „Server“ → „Webservices“ →
  „Protokolle verwalten“.
- Es braucht mindestens einen externen MCP-Service. Ist noch keiner konfiguriert,
  zeigt die MCP-Konfigurationsseite die Schaltfläche „MCP-Service aktivieren“. Sie
  aktiviert bei Bedarf die Webservices und das Protokoll und legt den
  Standard-Service an.
- Die MCP-Konfigurationsseite erreichen Administrator/innen über „Protokolle
  verwalten“ → „Einstellungen“ in der Zeile „Model Context Protocol“ oder über den
  Link „Einstellungen für Model Context Protocol“ im Kopf der Plugin-Seiten.
- Rechte: „MCP-Webservice nutzen“ (Zugriff auf den Endpunkt) und „Eigene
  MCP-Tokens erstellen und widerrufen“ (Token-Seite) haben standardmäßig alle
  angemeldeten Nutzer/innen. „Vorhandene Fragen finden und daraus Tests mit
  MCP-Werkzeugen anlegen“ hat standardmäßig nur die Rolle Manager/in.
- Für Claude Desktop und andere Clients, die nur stdio unterstützen, braucht der
  Client-Rechner Node.js.

## Datenschutz

- Jedes Tool liefert nur, was die angemeldete Person in Moodle selbst sehen darf.
  Die Antworten gehen an den MCP-Client, der das Token hält. Was der Client damit
  tut, zum Beispiel ob er sie an einen KI-Anbieter weitergibt, bestimmt der
  Client, nicht dieses Plugin.
- Das Plugin speichert keine Gesprächsinhalte. Antworten einzelner Tools hält es
  höchstens eine Minute zwischen.
- Zu jedem Token speichert das Plugin Bezeichnung, Service, Zeitpunkte und Status,
  nicht aber den Token-Wert selbst. Moodle protokolliert jeden Tool-Aufruf mit
  Name, Dauer und Fehlerstatus, ohne Eingabewerte und ohne Antwortinhalte.
- Einzelheiten zu Speicherorten, Aufbewahrung und Löschung stehen in `privacy.md`.

## Grenzen

- Das Plugin erweitert keine Rechte: Was Ihr Nutzerkonto in Moodle nicht darf,
  kann auch der Client nicht.
- Welche Tools verfügbar sind, hängt von Edition, Einstellungen, installierten
  Plugins der Suite und Ihren Rechten ab. Ohne Premium-Add-on gibt es nur die
  freien Basis-Tools.
- Ressourcen im Sinn des Model Context Protocol bietet das Plugin nicht an, und
  der Server führt keine Sitzungen.
- Ein Test, der den Browser braucht (zum Beispiel mit Kennwort oder Safe Exam
  Browser), lässt sich nicht im Client bearbeiten; das Tool verweist dann auf den
  Test in Moodle.
- Das Plugin ruft selbst keinen KI-Dienst auf. Nur die KI-Generierungs-Tools
  erzeugen Inhalte, und zwar über den KI-Anbieter der Moodle-Website.

## FAQ und Fehlerbehebung

**Ich sehe keinen Bereich zum Erstellen eines Tokens.**
Steht dort „Auf dieser Website ist noch kein MCP-Service konfiguriert.“, muss die
Administration den MCP-Service aktivieren. Steht dort, dass Sie keinen der
Services verwenden dürfen, wenden Sie sich an Ihre Administration.

**Ich habe das Token nicht kopiert.**
Moodle zeigt den Token-Wert nur einmal an. Widerrufen Sie das Token und erstellen
Sie ein neues.

**Der Client meldet „Rate Limit überschritten“.**
Der Client hat zu viele Anfragen in kurzer Zeit gestellt. Warten Sie die genannte
Zeit ab; die Grenzen legt die Administration fest.

**Der Client meldet, der MCP-Webservice sei vorübergehend deaktiviert.**
Die Administration hat die Notabschaltung aktiviert. Bis sie aufgehoben ist,
beantwortet der Endpunkt keine Anfrage.

**Der Client meldet, ein Tool gehöre zur Premium-Edition.**
Das Tool ist nur mit dem Premium-Add-on verfügbar, das auf dieser Website nicht
aktiv ist.

**Ein Tool oder Prompt fehlt im Client.**
Das Tool ist für Ihr Token nicht freigegeben, gehört zum Premium-Katalog oder setzt
ein Plugin der Suite voraus, das nicht installiert ist. Prompts blendet der Server
aus, wenn eines ihrer Tools fehlt.

---

# Funktionen bedienen

### MCP konfigurieren (`feat06`, `feat07`, `feat08`, `feat10`)

**Was tut es?**
Administrator/innen wählen auf der MCP-Konfigurationsseite aus, welche externen
Dienste MCP-Tokens ausstellen dürfen. Dort werden außerdem Token- und
CORS-Regeln, Anfragegrenzen und die Verfügbarkeit von Premium-MCP-Tools über
das optionale Premium-Add-on gesteuert.

**Wann nutze ich es?**
Bei der Einrichtung und immer, wenn sich ändert, wer sich wie mit Moodle
verbinden darf.

**Voraussetzungen**
Zugang zur Website-Administration.

**Bedienung**

1. Öffnen Sie die MCP-Konfigurationsseite (siehe „Voraussetzungen und
   Einrichtung“).
2. Prüfen Sie unter „Edition und Tool-Zugriff“, welche Edition aktiv ist und
   welche Tools sie freischaltet.

   ![MCP-Konfigurationsseite, Bereich „Edition und Tool-Zugriff“: Status „Premium aktiv“ mit 27 Free-Tools und 27 Premium-Tools, darunter die Liste der Premium-Tools; am unteren Rand beginnt der Bereich „Services und Tokens“ mit der Auswahl „Externe MCP-Services“.](screenshots/de/shot01-edition-tool-zugriff-de.png)

3. Wählen Sie unter „Services und Tokens“ bei „Externe MCP-Services“ die Services,
   die MCP-Tokens ausstellen dürfen.
4. Legen Sie unter „Sicherheit und Grenzwerte“ die erlaubten CORS-Origins, die
   Anfragegrenzen und die übrigen Grenzwerte fest.
5. Entscheiden Sie unter „Tool-Katalog“, ob zusätzlich rohe
   Moodle-Webservice-Funktionen bereitgestellt werden, und speichern Sie.

**Erwartetes Ergebnis**
Moodle meldet „MCP-Konfiguration gespeichert.“ Nutzer/innen können Tokens nur für
die gewählten Services erstellen, und der Endpunkt wendet die neuen Regeln an.

**Einschränkungen / Hinweise**

- „Notabschaltung“ beantwortet jede Anfrage am Endpunkt mit einem Fehler; nutzen
  Sie sie nur vorübergehend bei einem Sicherheitsvorfall.
- Rohe Moodle-Webservice-Funktionen erfordern das Premium-Add-on und erweitern
  den Tool-Umfang erheblich; die Seite empfiehlt sie nur für kontrollierte Tests.

### Tokens erstellen und widerrufen (`feat07`)

**Was tut es?**
MCP-Clients authentifizieren sich mit Moodle-Tokens. Auf der Seite
**Einstellungen → MCP-Tokens** erstellen Sie Tokens für Ihre Clients, sehen Ihre
vorhandenen Tokens und widerrufen sie.

**Wann nutze ich es?**
Wenn Sie einen neuen MCP-Client verbinden oder einem Client den Zugriff entziehen
wollen.

**Voraussetzungen**
Das Recht „Eigene MCP-Tokens erstellen und widerrufen“ und mindestens ein
externer MCP-Service, den Sie verwenden dürfen.

**Bedienung**

1. Öffnen Sie im Nutzermenü „Einstellungen“ und dort unter „Verschiedenes“ den
   Eintrag „MCP-Tokens“.
2. Geben Sie unter „Token erstellen“ eine „Bezeichnung“ ein, an der Sie das Token
   wiedererkennen, und wählen Sie den „Service“.
3. Prüfen Sie „Gültig bis“. Ein neues Token läuft nach 90 Tagen ab, wenn Sie kein
   anderes Datum wählen.
4. Erstellen Sie das Token und kopieren Sie den angezeigten Wert sofort.
5. Zum Widerrufen wählen Sie in der Liste „Vorhandene Tokens“ beim Token
   „Widerrufen“ und bestätigen die Rückfrage.

![Seite „MCP-Tokens“ in den Einstellungen: Liste „Vorhandene Tokens“ mit einem aktiven Token „Claude Desktop“ für den Service „MCP Service“, darunter das Formular „Token erstellen“ mit den Feldern „Bezeichnung“, „Service“ und „Gültig bis“ und der Schaltfläche „Token erstellen“.](screenshots/de/shot02-mcp-tokens-de.png)

**Erwartetes Ergebnis**
Das neue Token steht mit dem Status „Aktiv“ in der Liste „Vorhandene Tokens“. Ein
widerrufenes Token hat den Status „Widerrufen“; jede Anwendung, die es verwendet,
verliert sofort den Zugriff.

**Einschränkungen / Hinweise**
Behandeln Sie jedes Token wie ein Passwort. Erstellen Sie ein eigenes Token pro
Client, widerrufen Sie nicht mehr benötigte Tokens und verwenden Sie bevorzugt
den `Authorization: Bearer`-Header statt Token-Werten in URLs.

**Häufige Fehler**

- Den Token-Wert nicht sofort kopieren: Moodle zeigt ihn nur einmal an.
- Ein Token für mehrere Clients verwenden: Dann trennt ein Widerruf alle auf
  einmal.

### Claude Desktop verbinden (`feat07`)

**Was tut es?**
Die MCP-Seite zeigt nach der Token-Erstellung eine sofort nutzbare
Claude-Desktop-Konfiguration.

**Wann nutze ich es?**
Wenn Sie Claude Desktop oder einen anderen MCP-Client, der nur stdio unterstützt,
mit Moodle verbinden.

**Voraussetzungen**
Node.js auf dem Client-Rechner.

**Bedienung**

1. Erstellen Sie ein Token (siehe „Tokens erstellen und widerrufen“). Kopieren Sie
   das Token direkt; Moodle zeigt den Token-Wert nur einmal an.
2. Übernehmen Sie den Ausschnitt unter „MCP-Client verbinden (Claude Desktop)“ in
   die Datei `claude_desktop_config.json`. Wo sie liegt, steht auf der Seite unter
   „Speicherort der Konfigurationsdatei“.
3. Starten Sie Claude Desktop anschließend vollständig neu.

**Erwartetes Ergebnis**
Claude Desktop ist mit Moodle verbunden und kann die für Ihr Token freigegebenen
Tools aufrufen.

**Einschränkungen / Hinweise**
Steht im Ausschnitt noch ein Platzhalter statt Ihres Tokens, ersetzen Sie ihn durch
ein Token, das Sie erstellt haben.

### Anmeldung per OAuth (optional) (`feat11`)

**Was tut es?**
Wenn die Administration den OAuth-2.1-Ablauf aktiviert, kann sich ein konformer
MCP-Client verbinden, ohne dass Sie ein Token von Hand kopieren.

**Wann nutze ich es?**
Wenn Ihr MCP-Client die Anmeldung per OAuth anbietet.

**Voraussetzungen**
Die Administration hat „OAuth 2.1 aktivieren (Authorization Code + PKCE)“
aktiviert.

**Bedienung**

1. Der Client leitet Sie auf eine Moodle-Anmeldeseite.
2. Nach der Anmeldung erscheint ein kurzer Zustimmungsdialog mit dem Namen der
   Anwendung.
3. Stimmen Sie mit „Verbinden“ zu, übergibt Moodle dem Client ein an Ihr Konto
   gebundenes Token, und der Client ist verbunden. Mit „Abbrechen“ lehnen Sie ab.

![Zustimmungsdialog der OAuth-Anmeldung: Die Anwendung „Claude“ möchte sich mit dem Konto der angemeldeten Person verbinden; darunter die Liste der Zugriffe, die sie erhält, ein Hinweis, dass das Passwort bei der Plattform bleibt, und die Schaltflächen „Verbinden“ und „Abbrechen“. Links das Begrüßungsbild der Anmeldeseite.](screenshots/de/shot03-oauth-zustimmung-de.png)

**Erwartetes Ergebnis**
Mit der Zustimmung entsteht ein gewöhnliches MCP-Token — Sie behalten die
Kontrolle: Öffnen Sie jederzeit **Einstellungen → MCP-Tokens**, um das Token
(mit dem Anwendungsnamen beschriftet) zu sehen und zu widerrufen; das trennt den
Client sofort.

**Einschränkungen / Hinweise**
Zustimmen können nur anmeldefähige Moodle-Konten, keine Gäste.
Ist OAuth deaktiviert, verbinden Sie sich wie oben beschrieben mit einem
manuell erstellten Token.

### Free- und Premium-Tools nutzen (`feat02`, `feat03`, `feat10`, `feat14`)

**Was tut es?**
Ohne Premium-Add-on stellt MCP die freien Basis-Tools für Identität,
Kursübersicht, Kursinhalte, Ressourcen, Ankündigungen, Kalender, Aufgaben,
Bewertungen, Fortschritt, Testinformationen, Kurssuche, Inhaltssuche und
Nutzererstellung bereit, sofern das Moodle-Nutzerkonto die nötigen Rechte
besitzt.

Mit der Premium-Funktion „Vollständiger MCP-Toolkatalog“ wird der vollständige
MCP-Katalog freigeschaltet, einschließlich weiterer Kommunikations-, Forum-, Abgabe-,
Kurserstellungs- und roher Moodle-Webservice-Tools, sofern die Richtlinie dies
zulässt. Premium-Schreibtools umfassen Kurserstellung, Kursaktualisierung,
manuelle Kurseinschreibung und Aktivitätserstellung (Textseite, Text- und
Medienfeld, Link/URL, Buch, Aufgabe). Sie nutzen eine Vorschau und verändern Moodle erst
beim zweiten Aufruf mit `confirm=true`.

Lehrende können außerdem Lernziele in Kurs-, Abschnitts- und
Aktivitätsbeschreibungen setzen und ergänzen. Ist „Components for Learning“
(C4L) installiert, erscheinen die Lernziele im C4L-Kasten „Learning
outcomes“. Wenn Kompetenzen auf der Website aktiviert sind, lassen sich passende
Kompetenzen suchen und mit Kurs und Aktivitäten verknüpfen.

**Wann nutze ich es?**
Immer, wenn Sie im MCP-Client etwas über Ihre Kurse wissen oder in Moodle etwas
ändern lassen wollen.

**Bedienung**

1. Stellen Sie im verbundenen MCP-Client Ihre Frage oder Ihren Auftrag.
2. Der Client ruft die passenden Tools auf.
3. Bei einem Schreibtool prüfen Sie die Vorschau und bestätigen sie, wenn alles
   stimmt.

**Erwartetes Ergebnis**
Lesende Tools liefern direkt eine Antwort. Schreibtools ändern Moodle erst nach
Ihrer Bestätigung.

**Einschränkungen / Hinweise**

- Jedes Tool prüft die Moodle-Rechte des Nutzerkontos; fehlt ein Recht, meldet es
  einen Fehler.
- Die Tools für vorhandene Fragen und Tests brauchen das Recht „Vorhandene Fragen
  finden und daraus Tests mit MCP-Werkzeugen anlegen“, das standardmäßig nur die
  Rolle Manager/in hat.

### Plugin-Dokumentation lesen (`feat02`)

**Was tut es?**
Das freie Tool `moodle_plugin_docs` lässt einen KI-Client nachschlagen, wie eine
Funktion bedient wird. Es liest die Nutzerdokumentation der auf der Website
installierten Plugins, in der Sprache der Person, soweit das Plugin diese Sprache
mitliefert; sonst liefert es eine andere Fassung (zuerst Englisch, dann die Datei
ohne Sprachkürzel, dann irgendeine vorhandene Sprache) und weist darauf hin,
welche es ist. Der KI-Client darf sie übersetzen.

**Wann nutze ich es?**
Wenn Sie im Client fragen, wie eine Funktion eines installierten Plugins bedient
wird.

**Bedienung**

1. Fragen Sie im MCP-Client, wie eine Funktion bedient wird.
2. Das Tool listet die Plugins mit ihren Überschriften und durchsucht
   Überschriften und Text; der Client ruft den passenden Abschnitt ab.

**Erwartetes Ergebnis**
Das Tool liefert immer nur einen Abschnitt, nie ein ganzes Dokument.

**Einschränkungen / Hinweise**
Administrator/innen können den Rückfall auf der Konfigurationsseite deaktivieren
(„Dokumentation in anderen Sprachen“); dann kommt nur Dokumentation in genau der
Sprache der Person.

### Workflow-Prompts (`feat12`)

**Was tut es?**
MCP-Clients können geführte Slash-Commands wie **Wochenüberblick**,
**Kurs-Health-Check**, **Bewertungssitzung**, **Kursmaterial zusammenfassen**
und **Kurs aus Dokument erstellen** anzeigen.

**Wann nutze ich es?**
Wenn Sie einen wiederkehrenden Ablauf nicht Schritt für Schritt beschreiben
wollen.

**Bedienung**

1. Wählen Sie im MCP-Client den Prompt aus.
2. Die Auswahl liefert Anweisungen an den Client, der daraufhin die nötigen Tools
   aufruft.

**Erwartetes Ergebnis**
Der Client arbeitet den Ablauf ab. Schreibtools erfordern weiterhin Vorschau und
ausdrückliche Bestätigung.

**Einschränkungen / Hinweise**
Der Server blendet einen Prompt aus, wenn eines seiner erforderlichen Tools für
das Token nicht verfügbar ist. Das Dokument für die Kurserstellung bleibt auf dem
Client und wird nie an diesen Webservice gesendet.

### KI-Generierungs-Tools (eLeDia.ai-Suite) (`feat05`)

**Was tut es?**
Auf Instanzen mit installierter eLeDia.ai-Suite erscheinen automatisch zwei
weitere Premium-Tools: `moodle_generate_h5p` (benötigt „eLeDia.ai |
KI-H5P-Autor“) erzeugt interaktive H5P-Inhalte und veröffentlicht sie im
Inhaltsspeicher oder als Kursaktivität; `moodle_generate_questions` (benötigt
„eLeDia.ai | KI-Fragen“) erzeugt Testfragen in einer Fragensammlung des Kurses.

**Wann nutze ich es?**
Wenn Sie aus dem MCP-Client heraus H5P-Inhalte oder Fragen für einen Kurs
erzeugen lassen wollen.

**Voraussetzungen**
Premium-Add-on und das jeweilige Plugin der Suite.

**Bedienung**

1. Beschreiben Sie im MCP-Client, was erzeugt werden soll.
2. Prüfen Sie die Vorschau und bestätigen Sie sie.

**Erwartetes Ergebnis**
Beide Tools generieren serverseitig über den konfigurierten KI-Anbieter der
Moodle-Instanz („Website-Administration“ → „KI“) und nutzen wie die übrigen
Schreibtools den Vorschau-Ablauf mit `confirm=true`.

**Einschränkungen / Hinweise**
Ohne die jeweiligen Plugins der Suite tauchen die Tools nicht auf.
