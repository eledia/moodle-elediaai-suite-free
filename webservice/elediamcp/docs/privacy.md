# Datenschutz

## Zweck

Dieses Dokument beschreibt den projektspezifischen Umgang mit personenbezogenen
Daten. Es ist die Quelle der Wahrheit für Datenflüsse, Zwecke, Empfänger,
Aufbewahrung, Löschung und offene Datenschutzfragen.

Agents dokumentieren hier nachprüfbare technische und fachliche Fakten. Rechtliche
Bewertungen, Freigaben und Entscheidungen über Rechtsgrundlagen bleiben beim
verantwortlichen Menschen bzw. Datenschutzbeauftragten.

## Geltungsbereich

- **Produkt/Projekt:** `webservice_elediamcp` (MCP-Server für Moodle), Version 1.28.10
- **Verantwortlicher:** der Betreiber der jeweiligen Moodle-Website; zu klären je
  Installation
- **Datenschutzkontakt:** zu klären je Installation
- **Betroffene Systeme und Umgebungen:** die Moodle-Website (vier Plugin-Tabellen, die
  Core-Tabelle `external_tokens`, das Ereignisprotokoll, das Handlungsprotokoll der Suite,
  der Anwendungs-Cache) und der **MCP-Client**, den eine Person mit ihrem Konto verbindet.
  Das Plugin ruft selbst keinen externen Dienst auf; was ein Client mit den Antworten tut,
  liegt außerhalb dieses Plugins.
- **Stand:** 2026-12-10, abgeleitet aus `classes/privacy/provider.php`, `db/install.xml`,
  `db/caches.php`, `db/tasks.php`, `classes/local/server.php` (Aufrufprotokoll),
  `classes/local/security.php`, `classes/local/token_manager.php`,
  `classes/local/oauth/`, `classes/local/confirmation_gate.php`, `classes/event/` und
  `lang/en/webservice_elediamcp.php` (`privacy:metadata*`)
- **Letzte menschliche Prüfung:** keine dokumentiert

## Dateninventar und Verarbeitung

Das Plugin legt vier Tabellen an: `webservice_elediamcp_token`,
`webservice_elediamcp_oauth_client`, `webservice_elediamcp_oauth_code` und
`webservice_elediamcp_refresh`. Der Zähler der Anfragegrenze, die Zwischenspeicher der
Werkzeuge und die Merkliste der Bestätigungen liegen im Anwendungs-Cache.

| Verarbeitung | Betroffene Personen | Datenkategorien | Zweck | Rechtsgrundlage | Quelle | Empfänger/Auftragsverarbeiter | Speicherort | Aufbewahrung/Löschung |
|---|---|---|---|---|---|---|---|---|
| Token-Metadaten | Inhaber, Ersteller und Widerrufende eines Tokens | Nutzer-Ids (`userid`, `creatorid`, `revokedby`), Bezeichnung des Tokens (Freitext der Person), Dienst, Komponente, Berechtigungsumfang (`scope`), OAuth-Client und Refresh-Familie, Erstell-, Ablauf-, Widerrufs- und letzter Zugriffszeitpunkt, SHA-256-Hash des Tokens | Tokens verwalten, Nachvollziehbarkeit, Widerruf | zu klären | Token-Seite, OAuth-Ablauf, interne API (`token_manager`) | keiner | Tabelle `webservice_elediamcp_token` | aktive Einträge bis zum Widerruf; widerrufene Einträge löscht die Aufgabe `prune_revoked_tokens` nach `token_retention_days` (Standard 30 Tage, 0 schaltet das Löschen aus); Löschung des Kontos löscht die eigenen Tokens |
| Tokenwert | Inhaber des Tokens | der Tokenwert selbst (Zugangsdaten) und `userid` | Anmeldung am Endpunkt | zu klären | Moodle-Kern (`external_tokens`) | keiner | Core-Tabelle `external_tokens` (nicht dieses Plugin) | bis zum Widerruf oder Ablauf; Widerruf und Konto-Löschung entfernen die Zeile |
| OAuth-Autorisierungscodes | autorisierende Person | `userid`, OAuth-Client, exakte Redirect-Adresse, PKCE-Prüfwert, Berechtigungsumfang, Zeitpunkte, Hash des Codes | einmaliger Tausch gegen ein Token | zu klären | Einwilligungsseite `oauth/authorize.php` | keiner | Tabelle `webservice_elediamcp_oauth_code` | höchstens `oauth_code_ttl` (Standard 300 s, 30 bis 600 s), beim Tausch gelöscht; abgelaufene Codes räumt die tägliche Aufgabe ab |
| OAuth-Refresh-Tokens (nur mit `oauth_refresh_enabled`, Standard aus) | angemeldete Person | `userid`, OAuth-Client, Berechtigungsumfang, Familie, Zeitpunkte, Hash des Tokens | Anmeldung eines Clients erneuern | zu klären | OAuth-Tokenendpunkt | keiner | Tabelle `webservice_elediamcp_refresh` | Familie endet spätestens nach `oauth_refresh_ttl` (Standard 30 Tage, höchstens 365); beendete und abgelaufene Zeilen räumt die tägliche Aufgabe ab |
| OAuth-Client-Registrierungen | keine (kein Personenbezug) | Anzeigename des Clients, Redirect-Adressen, Berechtigungsumfang | Clients registrieren (dynamische Registrierung nur mit `oauth_allow_dynamic_registration`, Standard aus) | nicht erforderlich | Registrierungsendpunkt, Konfiguration | keiner | Tabelle `webservice_elediamcp_oauth_client` | nie benutzte, dynamisch registrierte Clients löscht die Aufgabe nach `oauth_client_retention_days` (Standard 30, 0 behält alle) |
| Antworten der Werkzeuge an den Client | alle Personen, deren Daten ein Werkzeug liefert: die anfragende Person selbst, bei Lehrenden-Werkzeugen auch Teilnehmende (Abgaben, Bewertungen, Nachrichten) | was die Person in Moodle selbst sehen dürfte: Kurse, Fristen, Noten, Quiz-Versuche, Foren, Fragen, Profildaten nach Datenschutzeinstellungen | Aufgabe des Clients (Assistent, Tutor) erfüllen | zu klären | Moodle-Daten über die Werkzeuge in `classes/local/ai/tools/` | der verbundene MCP-Client und dessen Betreiber (zum Beispiel ein KI-Anbieter); Auswahl trifft die Person bzw. die Administration, nicht dieses Plugin | im Plugin keine Speicherung der Antworten (Zwischenspeicher siehe unten) | beim Empfänger, nicht steuerbar durch dieses Plugin |
| Aufrufprotokoll als Moodle-Ereignis | Person, die ein Werkzeug aufruft | `userid`, Werkzeugname, Fehler ja/nein, Dauer, ob das Token per URL kam, Protokollversion; bei Fehlern Fehlercode und eine auf 200 Zeichen gekürzte Fehlermeldung; Ereignis `write_performed` mit Werkzeugname; **keine Eingabewerte, keine Antwortinhalte** | Nachvollziehbarkeit, Missbrauchserkennung | zu klären | `server::record_tool_invocation()` | keiner | Protokollspeicher von Moodle (Ereignisse `tool_invoked`, `write_performed`, `token_created`, `token_revoked`, `context_verified`, OAuth-Ereignisse) | nach der Protokoll-Aufbewahrung von Moodle (Einstellung der Website) |
| Handlungsprotokoll der Suite | Person, die ein Werkzeug aufruft | Komponente, Werkzeugname, `userid`, schreibend ja/nein, Erfolg, Dauer, Kontext und Kurs (aus `cmid` oder `courseid` der Argumente, sonst 0), Fehlercode | Audit-Bereich der Suite | zu klären | `local_elediaai_core\local\action_recorder` (nur wenn der Kern installiert ist, er ist Pflichtabhängigkeit) | keiner | Tabellen von `local_elediaai_core` | nach Aufbewahrung und Privacy-Provider von `local_elediaai_core` |
| Zähler der Anfragegrenze | Person bzw. Aufrufer ohne Token | Schlüssel aus dem Hash des Tokens, bei fehlendem Token die **IP-Adresse** des Aufrufers (mit Token nur bei eingeschalteter Einstellung `rate_limit_ip_with_token`, Standard aus), Zähler je Minute und Stunde | Missbrauch begrenzen | zu klären | `security::enforce_rate_limit()` | keiner | Anwendungs-Cache `rate_limit` | Lebensdauer 3700 s |
| Zwischenspeicher der Werkzeuge | Person, für die geantwortet wurde | je Person gespeicherte Antworten von `moodle_my_courses`, `moodle_search_courses`, `moodle_course_contents`, `moodle_get_resource`, `moodle_calendar_upcoming` und `moodle_verify_user_context` | Wiederholte Aufrufe beschleunigen | zu klären | Werkzeuge | keiner | Anwendungs-Cache `responses` (60 s), `verify_context` (30 s) | 60 bzw. 30 Sekunden |
| Merkliste der Bestätigungen (nur Tokens der Chat-Engine) | Person, die einen Schritt bestätigt | `userid`, Werkzeugname, SHA-256 der Argumente, Zeit, ob zugestimmt wurde; **keine Argumentwerte, kein Nachrichtentext** | Schreibende Aktion nur mit Zustimmung der Person ausführen | zu klären | `confirmation_gate` | keiner | Anwendungs-Cache `confirmations` | eine Stunde; eine Zustimmung gilt einmal, für dieselben Argumente, höchstens zehn Minuten |

Keine Passwörter, Tokens, Schlüssel, vollständigen personenbezogenen Beispieldaten
oder andere Secrets in diesem Dokument ablegen.

## Datenflüsse und Drittanbieter

### Antwort eines Werkzeugs an einen MCP-Client

1. **Auslöser und Quelle:** Ein MCP-Client ruft mit einem Token oder OAuth-Zugang ein
   Werkzeug auf (`tools/call`). Die Daten stammen aus Moodle.
2. **Übertragene Daten:** Was das Werkzeug für die angemeldete Person liefert. Jedes
   Werkzeug prüft Rolle, Einschreibung, Gruppenmodus und Sichtbarkeit vor der Arbeit;
   eigene Daten (Quiz-Versuche, Abgaben, Noten) sind auf die Person beschränkt;
   zurückgehaltene Noten (auch ihr Höchstwert), verborgene Abschnitte und die
   Einstellung `maildisplay` gelten. Listen sind auf `response_max_chars` begrenzt.
3. **Zielsystem und Empfänger:** der Client, der das Token hält. Das ist je nach Einsatz ein
   Desktop-Assistent der Person, der Tutor der Suite (`local_elediaai_chatengine`) oder ein
   Dienst, den die Website mit einem Token ausgestattet hat. Wohin der Client die Antworten
   weitergibt (etwa an einen KI-Anbieter), weiß dieses Plugin nicht.
4. **Übertragungsweg und Region:** HTTPS zum Endpunkt `server.php` der Website; der Weg
   danach ist Sache des Clients. Das Plugin erzwingt kein HTTPS und keine Region.
5. **Rückgabe, Speicherung und Löschung:** Das Plugin speichert die Antworten nicht (nur die
   kurzlebigen Zwischenspeicher oben). Löschen beim Empfänger muss dort geschehen.
6. **Fehler- und Widerrufsverhalten:** Ein widerrufenes Token wird sofort abgelehnt (der
   Kern-Token wird gelöscht). Fachliche Fehler kommen als Klartext ohne interne Details; ein
   unerwarteter Fehler liefert nur eine allgemeine Meldung und die Klasse der Ausnahme.

### Schreibende Werkzeuge

Schreibende Werkzeuge (Nachricht, Benutzer, Kurs, Einschreibung, Aktivität, Bewertung,
Test) zeigen erst eine Vorschau und führen erst mit `confirm=true` aus. Für Tokens der Chat-Engine
setzt der Server das durch: Er führt `confirm=true` nur aus, wenn die Person der Vorschau
zugestimmt hat. Andere Clients fragen die Person selbst, der Server sieht deren Antwort nicht.
Die geschriebenen Daten liegen danach in den regulären Moodle-Tabellen (Nachrichten, Benutzer,
Kurse, Bewertungen).

### Generierungswerkzeuge

`moodle_generate_h5p`, `moodle_generate_questions` und `moodle_selfstudy_*` (nur mit
installierten Suite-Plugins und Premium) übergeben an `local_elediaai_h5pauthor`,
`local_elediaai_questiongen` bzw. `local_elediaai_selfstudy`. Deren Datenflüsse zum KI-Anbieter
sind in der Dokumentation dieser Plugins beschrieben, nicht hier.

### Abgrenzung

- Das Plugin ruft im Betrieb **keine externen Dienste** auf. Der Hilfsklient `classes/client.php`
  (für Plugins der Suite) und der Testclient der Webservice-Verwaltung (`simpletest()` in
  `locallib.php`) senden einen Aufruf nur an die Adresse, die ihnen übergeben wird, und nutzen dafür
  Moodles `\curl` mit Proxy-Einstellungen und der Sperre für gesperrte Hosts und Ports.
- Das Plugin speichert **keine Gesprächsinhalte** und keine Eingabewerte der Werkzeuge.
- Anbieter und Auftragsverarbeiter außerhalb des Plugins (KI-Anbieter, Betreiber des Clients) sind
  je Installation zu klären.

### Internationale Übermittlungen

| Empfänger/Land | Daten | Transfergrundlage | Schutzmaßnahmen | Status |
|---|---|---|---|---|
| vom Plugin selbst keine | Antworten der Werkzeuge gehen an den verbundenen Client; ob dieser in ein Drittland übermittelt, hängt vom Client ab | je Installation zu klären | Erlaubte Herkunftsadressen (`allowed_origins`), Token-Ausstellung nur über freigegebene Dienste, Widerruf | offen |

## Betroffenenrechte und Transparenz

| Anforderung | Umsetzung/Prozess | Verantwortlich | Nachweis | Status |
|---|---|---|---|---|
| Auskunft | Privacy-Provider exportiert Token-Metadaten (als Inhaber, Ersteller und Widerrufende), Autorisierungscodes und Refresh-Tokens der Person (ohne Hashwerte); Ereignisprotokoll, Handlungsprotokoll und `external_tokens` exportieren der Kern bzw. `local_elediaai_core` | Betreiber | `classes/privacy/provider.php`, `tests/privacy_provider_test.php` | umgesetzt; der Export nennt je Token auch `clientid` und `familyid` (#356) |
| Berichtigung | nicht anwendbar: gespeichert werden nur technische Metadaten; die Bezeichnung eines Tokens kann die Person durch ein neues Token ersetzen | Betreiber | | nicht anwendbar |
| Löschung | Privacy-Provider löscht Tokens der Person samt Kern-Token, Autorisierungscodes und Refresh-Tokens; Einträge, bei denen die Person nur Ersteller war, verlieren den Bezug (`creatorid` 0), bei Widerruf durch die Person wird `revokedby` geleert; Löschung für alle Personen im Systemkontext möglich | Betreiber | `delete_data_for_user()`, `delete_data_for_users()`, `delete_data_for_all_users_in_context()` | umgesetzt |
| Einschränkung | Token widerrufen (Self-Service, Konfigurationsseite) oder Endpunkt mit `emergency_disable` sperren | Betreiber, Person | Seite „MCP-Tokens“ | umgesetzt |
| Datenübertragbarkeit | über den Export der Moodle-Datenschutzfunktion | Betreiber | wie Auskunft | umgesetzt |
| Widerspruch/Widerruf | Token widerrufen; die Einwilligung in die OAuth-Anmeldung ist je Client widerrufbar, indem das Token widerrufen wird; die Einwilligungsseite zeigt Client und Berechtigungsumfang | Person | Einwilligungsseite `oauth/authorize.php` | umgesetzt |
| Datenschutzhinweise | Der Betreiber nennt den Einsatz eines MCP-Clients und dessen Empfänger in seinen Hinweisen; das Plugin liefert die Beschreibung der gespeicherten Daten über `privacy:metadata` | Betreiber | `lang/*/webservice_elediamcp.php` | zu klären |

## Privacy by Design

- **Datenminimierung:** Das Aufrufprotokoll enthält keine Eingabewerte und keine Antwortinhalte. Der
  Server speichert den Tokenwert in den eigenen Tabellen nie, nur einen SHA-256-Hash. Autorisierungscodes
  und Refresh-Tokens werden nur als Hash abgelegt.
- **Zweckbindung:** Neue Werkzeuge sind in `registry::all()` einzutragen; jedes prüft die Moodle-Rechte der Person
  selbst. Werkzeuge, die Rechte über die der Person hinaus gäben, sind nicht vorgesehen.
- **Standardwerte:** OAuth, dynamische Client-Registrierung, Refresh-Tokens, rohe Webservice-Funktionen und
  Token in der URL sind aus. Die Token-Ausstellung ist auf freigegebene MCP-Dienste beschränkt
  (`enforce_mcp_service`, Standard an). Die Anfragegrenzen sind eingeschaltet (60 je Minute, 600 je Stunde).
- **Trennung:** Rollen und Einschreibungen werden bei jedem Werkzeug geprüft, Lehrende sehen getrennte Gruppen
  nur im Rahmen ihrer Rechte, Teilnehmende nur eigene Daten.
- **Testdaten:** Die PHPUnit-Tests verwenden die Moodle-Generatoren mit synthetischen Daten.
- **Protokollierung:** Ereignisse tragen nur die Werkzeugnamen und technische Felder. Die Aufbewahrung der
  Ereignisse regelt die Website.

## Risiken und Datenschutz-Folgenabschätzung

| Risiko/Verarbeitung | Eintritt/Auswirkung | Maßnahmen | DSFA erforderlich? | Verantwortlich | Status |
|---|---|---|---|---|---|
| Daten einer Person gelangen über den Client an einen externen KI-Anbieter | Jede Antwort eines Werkzeugs kann den Bereich verlassen, den Moodle kontrolliert | Auswahl und Vertrag mit Client und Anbieter durch den Betreiber; Token-Ausstellung nur über freigegebene Dienste; Widerruf; Notabschaltung | zu klären | Betreiber, Datenschutzbeauftragte | offen |
| Lehrenden-Werkzeuge liefern Daten Dritter (Abgaben, Bewertungen) | Teilnehmendendaten erreichen den Client einer Lehrperson | Moodle-Rechte der Lehrperson, getrennte Gruppen, Bestätigungsschritt für Bewertung und Nachrichten, Zustimmung durch die Person beim Tutor der Suite | zu klären | Betreiber | offen |
| Ein gestohlenes Token | Zugriff als die Person bis zum Widerruf | Ablaufdatum, Widerruf, Tokenwert nur einmal sichtbar, Anfragegrenzen, Herkunftsprüfung, OAuth mit begrenzten Berechtigungsumfängen | zu klären | Person, Betreiber | offen |
| IP-Adresse im Zähler der Anfragegrenze | Personenbezug im Cache für 3700 s | kurze Lebensdauer, kein Eintrag im Protokoll | nein (technisch notwendig) | Betreiber | beobachten |
| Ereignisprotokoll nennt Person, Werkzeug und Zeitpunkt | Nutzungsprofil einer Person | keine Eingabewerte; Aufbewahrungsfrist des Protokollspeichers | zu klären | Betreiber | offen |

## Offene Fragen und Entscheidungen

| Frage/Entscheidung | Bezug zu Feature/Task | Entscheider | Fällig | Status/Ergebnis |
|---|---|---|---|---|
| Datenschutzerklärung der Website nennt den Einsatz eines MCP-Clients und dessen Empfänger | feat07, feat09 | Betreiber, Datenschutzbeauftragte | je Installation | offen |
| Privacy-Metadaten der Plugin-Tabellen waren bis 1.28.9 unvollständig (Felder `tokenhash`, `externaltokenid`, `timerevoked`, `clientid`, `familyid`, `codehash`, `redirecturi`, `codechallenge*`, `codechallengemethod`) | feat09 | Entwicklung | Seit 1.28.10 sind alle Spalten der drei Tabellen mit Personenbezug deklariert; ein Test vergleicht die Deklaration mit `db/install.xml` (#356) | erledigt |
| Veröffentlichen dieses Dokuments im freien Paket | `q06` in `04-tasks.md` | Produktverantwortung | offen | offen |

## Prüfung bei Änderungen und Releases

- [ ] Neue oder geänderte Datenverarbeitungen sind im Dateninventar erfasst.
- [ ] Datenschutzhinweise und Einwilligungen sind bei Bedarf aktualisiert.
- [ ] Auftragsverarbeiter und internationale Transfers sind geprüft.
- [ ] Lösch-, Export- und Auskunftswege funktionieren weiterhin.
- [ ] Logs, Telemetrie und Testdaten enthalten keine unnötigen Personendaten.
- [ ] Offene Datenschutzrisiken sind dokumentiert und menschlich bewertet.
- [ ] Relevante Änderungen stehen in `CHANGES.md` und `releasenotes.md`.
