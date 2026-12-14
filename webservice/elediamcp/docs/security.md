# Datensicherheit

## Zweck

Dieses Dokument beschreibt den projektspezifischen Sicherheitsstand: schützenswerte
Werte, Vertrauensgrenzen, Bedrohungen, Schutzmaßnahmen, Findings und Reaktionen auf
Vorfälle. Es ergänzt `privacy.md`, ersetzt aber keine Datenschutzbewertung.

Keine produktiven Secrets, privaten Schlüssel, Tokens, Passwörter oder unmittelbar
ausnutzbaren Zugangsdaten dokumentieren. Stattdessen nur Namen sicherer Ablagen und
zuständige Rollen nennen.

## Geltungsbereich

- **Produkt/Projekt:** `webservice_elediamcp` (MCP-Server für Moodle), Version 1.28.8.
  Der Endpunkt `server.php` macht Moodle-Funktionen über das Model Context Protocol
  für Clients erreichbar und gilt deshalb als sicherheitskritisch.
- **Security-Verantwortung:** Wartung des Plugins (Meldeweg in `SECURITY.md` im Plugin-Ordner);
  Betrieb der Website beim Betreiber
- **Betroffene Systeme und Umgebungen:** die Moodle-Website, auf der das Plugin läuft; die
  MCP-Clients, die sich mit ihr verbinden; der Anwendungs-Cache (Zähler, Zwischenspeicher)
- **Schutzbedarf:** hoch (Zugang zu Kursdaten, Noten und Bewertungen im Namen einer Person;
  schreibende Werkzeuge)
- **Stand:** 2026-12-10, abgeleitet aus `server.php`, `classes/local/server.php`,
  `security.php`, `scope_gate.php`, `confirmation_gate.php`, `token_manager.php`,
  `classes/local/oauth/`, `oauth/*.php`, `token/index.php`, `db/access.php`,
  `settings.php`, `classes/form/configuration_form.php`
- **Letzte menschliche Prüfung:** keine dokumentiert

## Schutzwerte und Vertrauensgrenzen

| Schutzwert/System | Vertraulichkeit | Integrität | Verfügbarkeit | Verantwortlich | Bemerkung |
|---|---|---|---|---|---|
| Tokenwerte und OAuth-Zugänge | kritisch | kritisch | normal | Betreiber, Person | Tokenwert liegt im Kern (`external_tokens`); eigene Tabellen halten nur Hashes |
| Kurs-, Noten-, Bewertungs- und Nachrichtendaten, die Werkzeuge liefern | hoch | hoch | normal | Betreiber | Zugriff nur im Rahmen der Moodle-Rechte der Person |
| Schreibende Werkzeuge (Nachricht, Benutzer, Kurs, Einschreibung, Aktivität, Bewertung, Test) | normal | hoch | normal | Betreiber | Vorschau und Bestätigung; Moodle-Fähigkeiten |
| Endpunkt `server.php` | normal | normal | hoch | Betreiber | Anfragegrenzen, Größenlimit, Notabschaltung |
| Konfiguration (Dienste, Herkunftsadressen, OAuth) | normal | hoch | normal | Administration | nur über die Konfigurationsseite bzw. `moodle/site:config` |

Vertrauensgrenzen:

1. **Client zu Endpunkt:** Ein MCP-Client ist nicht vertrauenswürdig. Er legt ein Token oder einen
   OAuth-Zugang vor; alles andere (Argumente, Reihenfolge, Wiederholung) kann beliebig sein.
   Das Sprachmodell hinter dem Client gilt ebenfalls als nicht vertrauenswürdig.
2. **Endpunkt zu Moodle:** Der Server löst die Person aus dem Token auf, bevor er arbeitet. Jedes
   Werkzeug prüft Rolle, Einschreibung und Kontext selbst und läuft nie als Administrator der Website,
   sofern die Person keiner ist.
3. **Inhalte anderer Personen:** Fragentexte, Antworten und Dokumentationstexte, die ein Werkzeug
   zurückgibt, sind Daten, keine Anweisungen (`content_notice` bei `moodle_questions_search` und
   `moodle_plugin_docs`).

## Bedrohungsmodell

| Bedrohung/Missbrauchsfall | Betroffene Komponenten | Eintritt/Auswirkung | Schutzmaßnahmen | Restrisiko | Status |
|---|---|---|---|---|---|
| Tokenwert gestohlen oder weitergegeben | `server.php`, `token_manager` | Zugriff als die Person bis zum Widerruf | Wert nur einmal sichtbar; optionales Ablaufdatum; Widerruf löscht den Kern-Token sofort; Anfragegrenzen; Token wird nur im `Authorization`-Header angenommen, in der URL nur mit `allow_token_in_query` (Standard aus, mit `Deprecation`-Header) | Person muss das Token wie ein Passwort behandeln | beherrscht |
| Token gehört nicht zu einem MCP-Dienst | `server::authenticate_user()` | Ein Token eines anderen Webservice würde den Endpunkt nutzen | `enforce_mcp_service` (Standard an): das Token muss zu einem freigegebenen MCP-Dienst gehören; ohne Fähigkeit `webservice/elediamcp:use` (außer Administration) keine Verarbeitung | gering | beherrscht |
| Rechteausweitung über ein Werkzeug | `classes/local/ai/tools/` | Person sieht oder ändert mehr, als Moodle erlaubt | Jedes Werkzeug prüft Fähigkeiten, Einschreibung, Gruppenmodus, Sichtbarkeit vor der Arbeit; der Katalog zeigt ein Werkzeug nur, wenn die Person die nötigen Fähigkeiten hat (`tool_provider::user_may_see()`); `visibility_*`- und `negative_cases`-Tests | neue Werkzeuge müssen die Regel einhalten (Definition of Done in `00-master.md`) | beherrscht |
| Schreiben ohne Zustimmung der Person | schreibende Werkzeuge, `confirmation_gate` | Ein Modell legt Kurse an, sendet Nachrichten oder bewertet ohne Zustimmung | Vorschau, dann `confirm=true`; für Tokens der Chat-Engine führt der Server `confirm=true` nur aus, wenn die Person der Vorschau zugestimmt hat (einmalig, dieselben Argumente, höchstens zehn Minuten); bei anderen Clients fragt der Client selbst | Bei anderen Clients kann der Server die Zustimmung nicht prüfen | akzeptiert (keine Abschaltung vorgesehen) |
| Anweisungen in Inhalten (Prompt-Injection) | Werkzeuge mit Fremdinhalten | Ein Dokument oder eine Frage enthält Anweisungen an das Modell | Rahmung als Daten (`content_notice`); Schreiben immer nur mit Bestätigung; Berechtigungen der Person bleiben die Grenze | Das Modell kann Texte dennoch falsch deuten | beherrscht |
| Zu weiter Berechtigungsumfang | OAuth, `scope_gate` | Client darf mehr, als die Person zugestimmt hat | Umfänge `mcp:tools.read`, `mcp:tools.call`, `mcp:resources.read`, `mcp:prompts.read` stehen am Token und werden durchgesetzt (403 `insufficient_scope`); ein Token ohne Umfang ist unbegrenzt (persönliche Tokens); abschaltbar nur per `$CFG->webservice_elediamcp_enforce_scopes` | Persönliche Tokens begrenzen nicht | akzeptiert |
| Gefälschte Einwilligung (CSRF, offene Weiterleitung) | `oauth/authorize.php` | Person erteilt unbeabsichtigt Zugang | Anmeldung erforderlich (kein Gast), `require_sesskey()` bei der Entscheidung, exakt registrierte Redirect-Adressen, PKCE (nur `S256`), Code einmalig und kurzlebig (Standard 300 s), Fehler gehen nur an bereits geprüfte Adressen | gering | beherrscht |
| Missbrauch der dynamischen Registrierung | `oauth/register.php` | Fremde melden Clients mit Phishing-Namen an | Standardmäßig aus (`oauth_allow_dynamic_registration`); strengere Anfragegrenze (5 je Minute, 30 je Stunde je Aufrufer); unbenutzte Clients werden nach 30 Tagen gelöscht; die Einwilligungsseite nennt den Client | gering | beherrscht |
| Wiederverwendung eines Refresh-Tokens | `oauth/token.php`, `oauth_refresh` | Ein abgefangenes Token erneuert eine Anmeldung | Standardmäßig aus; Rotation bei jeder Verwendung; ein bereits benutztes Token, das wiederkommt, beendet die ganze Familie (Ereignis `oauth_refresh_reuse_detected`); Höchstlaufzeit 30 Tage (bis 365), Toleranzfenster `oauth_refresh_grace` (Standard 0, höchstens 300 s) | gering | beherrscht |
| Fremde Herkunft im Browser (CORS) | `security::is_origin_allowed()` | Eine Webseite ruft den Endpunkt mit der Anmeldung der Person auf | Aufrufe ohne `Origin` (Server zu Server) und von der eigenen Website sind erlaubt, andere nur laut Liste `allowed_origins` (403 sonst); `*` wird gespiegelt, aber nie mit `Access-Control-Allow-Credentials` | Eine Liste mit `*` öffnet den Endpunkt für Browser-Clients ohne Anmeldedaten | akzeptiert |
| Überlast und Missbrauch | `ensure_rate_limit_ok()`, `ensure_request_size_ok()` | Dienst nicht erreichbar, Kosten | Anfragegrenzen je Token und für Aufrufe ohne Token je IP-Adresse (Standard 60 je Minute, 600 je Stunde; 429 mit `Retry-After`); der Zähler je Adresse für Aufrufe mit Token ist die Einstellung `rate_limit_ip_with_token` (Standard aus), Größenlimit der Anfrage (Standard 1 MiB, 413), Antwortlänge von Listen begrenzt | Mit eingeschaltetem `rate_limit_ip_with_token` gilt der Zähler je Adresse (`getremoteaddr()` des aufrufenden Clients) zusätzlich zum Zähler je Token: Ein Server, der viele Personen bedient, etwa die Chat-Engine, teilt sich dann eine Grenze für alle, ebenso Personen hinter einem Proxy | beobachten |
| Roh-Funktionen öffnen die ganze Webservice-Fläche | `tool_provider`, `expose_raw_functions` | Funktionen, die nicht für Modelle gedacht sind | Nur mit Einstellung `expose_raw_functions` (Standard aus) **und** Premium (`mcp_tools`), nur Funktionen des Dienstes des Tokens; für den Umfang gelten alle Roh-Funktionen als schreibend | gering | beherrscht |
| Information in Fehlern und Protokollen | `server.php`, Ereignisse | Pfade, Quelltext oder Eingaben gelangen zum Client oder ins Protokoll | Fachliche Fehler als Klartext ohne Pfade; unerwartete Fehler liefern nur eine allgemeine Meldung und die Klasse der Ausnahme; Ereignisse enthalten keine Eingabewerte; Tokens nie im Protokoll | gering | beherrscht |
| Kompromittierter Endpunkt (Notfall) | `emergency_disable` | Es muss sofort gesperrt werden | Schalter `emergency_disable`: Antwort 503 vor jeder Verarbeitung; der Suite-Schalter für die Funktion „MCP“ (`suite_switch`) wirkt wie die Notabschaltung und sperrt zusätzlich OAuth und die Token-Seite | – | beherrscht |

## Sicherheitskontrollen

| Bereich | Vorgabe/Umsetzung | Nachweis/Test | Verantwortlich | Status |
|---|---|---|---|---|
| Authentifizierung | Moodle-Webservice-Token (`external_tokens`), Bearer-Header, Bindung an Nutzer und MCP-Dienst; optional OAuth 2.1 (Code mit PKCE `S256`, Einwilligungsseite, einmalige Codes, Refresh mit Rotation und Wiederverwendungserkennung) | `tests/token_manager_test.php`, `oauth_service_test.php`, `oauth_refresh_test.php`, `server_test.php` | Entwicklung | umgesetzt |
| Autorisierung | Fähigkeiten `webservice/elediamcp:use` (Standard: Rolle Benutzer), `:managetokens` (Benutzer), `:viewcaps` (Manager), `:usequestiontools` (Manager, nur Fragen-Werkzeuge); Prüfung der Moodle-Rechte in jedem Werkzeug; Premium-Gate je Werkzeug; Berechtigungsumfänge am Token | `negative_cases_test.php`, `visibility_*_test.php`, `scope_gate_test.php`, `premium_test.php`, `questions_search_test.php` | Entwicklung | umgesetzt |
| Secrets | Tokenwert in den eigenen Tabellen nie im Klartext (SHA-256-Hash zur Zuordnung); Autorisierungscodes und Refresh-Tokens nur als Hash; der Tokenwert selbst liegt, solange das Token gültig ist, in `external_tokens` des Kerns und wird beim Widerruf gelöscht; Wert nur einmal angezeigt | `token_manager_test.php`, `privacy_provider_test.php` | Entwicklung | umgesetzt |
| Verschlüsselung | Das Plugin verschlüsselt nichts selbst; Transport per HTTPS ist Sache der Website (nicht erzwungen) | – | Betreiber | zu prüfen je Installation |
| Eingabe/Ausgabe | JSON-RPC-Anfrage wird geprüft (`request`), Parameter über Schemas typisiert, Roh-Funktionen typ-koerziert; SQL nur über die DML-API; Seiten des Plugins escapen Ausgaben und nutzen `sesskey`; Größenlimit | `request_test.php`, `server_test.php`, `page_markup_test.php` | Entwicklung | umgesetzt |
| Dependencies/SBOM | Pflichtabhängigkeit `local_elediaai_core`; mitgelieferte Dritt-Dateien nur Lucide-Symbole (ISC, `thirdpartylibs.xml`, `LICENSE-lucide.txt`); die Suite-Pipeline führt Trivy und Semgrep aus | `thirdpartylibs.xml`, Pipeline | Entwicklung | umgesetzt |
| Logging/Monitoring | Ereignisse `tool_invoked`, `write_performed`, `token_created`, `token_revoked`, `context_verified`, `oauth_token_refreshed`, `oauth_refresh_reuse_detected` ohne Eingabewerte; Handlungsprotokoll der Suite; Gesundheitsbericht (`health_provider`) | `write_event_test.php`, `tool_error_event_test.php` | Entwicklung | umgesetzt |
| Backup/Restore | Tokens und OAuth-Zeilen liegen in Plugin-Tabellen und gehören zur Datenbanksicherung; ein wiederhergestelltes Token wäre wieder gültig, deshalb nach einer Wiederherstellung aus alter Sicherung Tokens prüfen und gegebenenfalls widerrufen | – | Betreiber | zu prüfen je Installation |
| CI/CD und Deploy | Suite-Pipeline (PHPCS, PHPUnit, Behat, Semgrep, Trivy); das Plugin gehört zum freien Paket, Tutor-Paket und Deploy-Paket; das freie Paket liefert aus `docs/` nur die Anleitung | `release/build_free.py`, `ci/` | Maintainer | umgesetzt |

## Findings und Schwachstellen

Sicherheitsrelevante Details nur so weit dokumentieren, dass das Repository sie
sicher enthalten darf. Für vertrauliche Findings auf ein geschütztes System
verweisen.

| Finding | Schweregrad | Bezug zu Feature/Task/Bug | Maßnahme | Verantwortlich | Status |
|---|---|---|---|---|---|
| Die Zusage „Secrets nie gespeichert“ in README, `SECURITY.md` und `01-features.md` stimmte nicht ganz: Moodles Kern hält den Tokenwert in `external_tokens`. Aussage am 2026-12-10 auf den tatsächlichen Stand gebracht (#282). | niedrig | feat07 | Texte angepasst | Entwicklung | erledigt |
| Der Zähler der Anfragegrenze je IP-Adresse galt bis 1.28.8 auch für Aufrufe mit Token; ein Server, der viele Personen bedient (etwa die Chat-Engine), teilte sich eine Grenze. | niedrig | feat08 | Seit 1.28.9 zählt eine Anfrage mit Token nur je Token; der Zähler je Adresse dafür ist die Einstellung `rate_limit_ip_with_token` (Standard aus, der Einstellungstext nennt die Folgen). Ohne Token zählt weiter die Adresse (#353) | Entwicklung | erledigt |

Keine offenen kritischen oder hohen Findings in diesem Dokument.

## Incident Response

- **Meldeweg:** vertraulich an die im Plugin-Ordner unter `SECURITY.md` genannte Adresse, nicht
  in öffentliche Issues oder Merge Requests; Bestätigung binnen zwei, Ersteinschätzung binnen fünf
  Werktagen (Zusage laut `SECURITY.md`).
- **Ersteinschätzung und Eskalation:** Betroffene Version (`$plugin->release`), Auswirkung (Datenabfluss,
  Rechteausweitung, Umgehung der Anmeldung) und Reproduktion klären; Meldung an Betreiber der betroffenen
  Websites.
- **Eindämmung:** Endpunkt mit `emergency_disable` sperren (503); betroffene Tokens widerrufen (Seite „MCP-Tokens“,
  Konfigurationsseite oder die interne API (`\webservice_elediamcp\api`)); OAuth und dynamische Registrierung ausschalten; das
  Protokoll `elediamcp` in der Webservice-Verwaltung deaktivieren.
- **Beweissicherung und Protokolle:** Ereignisprotokoll (`tool_invoked`, `write_performed`, `token_*`, `oauth_*`) und das
  Handlungsprotokoll der Suite sichern; sie enthalten Person, Werkzeug, Zeit, Fehlercode, keine Eingabewerte.
- **Wiederherstellung:** Fehler beheben, neue Version ausrollen, Tokens neu ausstellen, Endpunkt wieder freigeben.
- **Kommunikation/Datenschutzbezug:** Betreiber prüfen Meldepflichten gegenüber Aufsicht und Betroffenen; die
  Datenschutzbeauftragten werden bei Datenabfluss einbezogen (`privacy.md`).
- **Nachbereitung und Lessons Learned:** Regressionstest im Plugin, Eintrag in `05-quality.md`, Eintrag in `CHANGES.md`
  ohne Ausnutzungsdetails.

## Prüfung bei Änderungen und Releases

- [ ] Neue oder geänderte Angriffsflächen sind im Bedrohungsmodell erfasst.
- [ ] Authentifizierung, Autorisierung und Mandantentrennung sind geprüft.
- [ ] Keine Secrets oder produktiven Daten wurden committed oder geloggt.
- [ ] Abhängigkeiten und bekannte Schwachstellen sind geprüft.
- [ ] Relevante automatisierte und manuelle Security-Tests sind dokumentiert.
- [ ] Backup, Restore, Monitoring und Incident-Prozess bleiben funktionsfähig.
- [ ] Offene kritische oder hohe Findings blockieren das Release oder sind menschlich akzeptiert.
- [ ] Relevante Änderungen stehen in `CHANGES.md` und `releasenotes.md`.
