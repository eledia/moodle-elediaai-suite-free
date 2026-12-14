# Changelog — local_elediaai_chatengine

Wesentliche Änderungen, neueste zuerst. Version = `release` aus version.php.
Format angelehnt an Keep a Changelog. Frühere Stände siehe git log.

## [1.11.2] – 2026-12-14

Version 2026121400. ai_suite#366.

### Behoben

- Gast-Chat (Elli-Gastlink) brach mit „Gäste dürfen dies nicht“ ab: Für
  Gastzüge wurde ein Callback-Token für den Website-Gast angefordert, den
  `webservice_elediamcp` und LiteRAG zu Recht ablehnen. Gastzüge laufen jetzt
  über ein eigenes technisches Konto (`local\guest_account`, Benutzername
  `elediaai_guest_service`), nach dem Muster des Wartungskontos
  `elediaai_tutor_service`: Anmeldeart `webservice` (keine interaktive
  Anmeldung), keine Rollen, keine Einschreibungen. Angelegt bei Installation,
  im Upgrade-Schritt 2026121400 und notfalls beim ersten Gastzug; entfernt bei
  der Deinstallation. Die Prüfungen in `webservice_elediamcp` und LiteRAG
  bleiben unverändert.

### Geändert

- Alle Gäste teilen dieses Konto. `chat_service` trennt sie deshalb selbst und
  erzwingt für jeden Gastzug (`userid` 0):
  - einen nicht erratbaren Gastschlüssel (mindestens 32 Zeichen); das Gespräch
    und damit die `conversation_id` des Backends hängen nur an diesem Schlüssel;
  - das Gastkonto als `backenduserid`; jedes andere Konto, auch der
    Website-Gast, wird abgelehnt (`coding_exception`);
  - keine Werkzeuge (`moodle_tools_enabled: false`), unabhängig von der
    Platzierung; keine Bestätigungskarte, kein Eintrag im Bestätigungs-Gate;
  - kein Langzeitgedächtnis (`ltm_enabled` wird nie gesendet);
  - einen benannten Suchumfang (den Kurs der Aktivität); ohne Kurs geht der Zug
    ohne Retrieval hinaus, statt auf die Einschreibungen des Kontos zu fallen.
- Kontingent und Begrenzungen, die je Konto zählen (Tageslimit der Engine,
  Kontingent des Kerns, Minuten-/Tageslimit von LiteRAG), gelten für alle Gäste
  einer Website gemeinsam – wie zuvor beim Website-Gast. Das Minutenlimit der
  Engine zählt weiter je Gastschlüssel.
- `rag_server_spec.md`: Abschnitt „Guest turns“ in A.1 und Changelog-Zeile.

## [1.11.1] – 2026-12-11

Version 2026121100.

### Behoben

- `markdown_renderer`: Schreibt das Modell direkt unter eine nummerierte Zeile
  ohne Leerzeile eine Aufzählung („1. Überschrift“, darunter „- Punkt“),
  erschienen die Punkte als Absatz mit Bindestrichen. Gefunden in der
  KI-Analyse des Tutors auf /test (gpt-4o über core_ai). Ursache:
  `listen_absetzen()` ließ Zeilen aus, die schon in einer Liste stehen, und
  das klassische Markdown von Moodle liest „- “ nach einem Nummernpunkt als
  Fortsetzung des Absatzes. Jetzt kommt bei einem Wechsel der Listenart auf
  der obersten Ebene (Nummer ↔ Aufzählung) eine Leerzeile dazwischen. Das
  Ergebnis entspricht CommonMark und der Live-Vorschau beim Streaming: zwei
  Listen nebeneinander, die Nummerierung läuft über `start` weiter.
  Eingerückte Punkte bleiben eine verschachtelte Liste unter dem Nummernpunkt
  (unverändert). Code, Tabellen, Jahreszahlen am Zeilenanfang und Bindestriche
  im Fließtext bleiben unberührt.
- Upgrade-Schritt ohne Tabellenänderung, damit die Kette bei 2026121100 endet.

## [1.11.0] – 2026-12-10

Version 2026121001. ai_suite#225.

### Geändert

- `usage` und `background_usage` im Ergebnis von `tutor_chat` können ein
  drittes Feld `embedding_tokens` tragen (rag_server_spec A.1): Tokens an ein
  Embedding-Modell, die ein Server, der das Feld meldet, aus `prompt_tokens`
  herauslässt. `mcp_client::normalise_tool_result()` liest es
  (`embeddingtokens`, `backgroundembeddingtokens`), `chat_response` trägt es.
- Gebucht werden Embedding-Tokens als Eingabe zusammen mit den Prompt-Tokens
  (`chat_response::input_tokens()`, `background_input_tokens()`): im
  Kontingent der Person (Stunde, Tag, Monat) und in der Spalte `prompttokens`
  der Zeile des Zuges bzw. der Zeile `background`. Kontingent und Protokoll
  des Kerns kennen nur Eingabe und Ausgabe, und bis der Agent die Embeddings
  abtrennte, steckten sie in `prompt_tokens`; ohne diese Änderung wäre der
  gezählte Verbrauch um die Embeddings gesunken. Eine eigene Spalte gibt es
  nicht, der Kern bleibt unverändert.
- Fehlt das Feld (älterer Server), gilt 0, und gebucht wird genau wie bisher.
  Ungültige Werte wie bei den anderen Feldern: keine Zahl → nicht gemeldet,
  negativ → 0. Fehlt `prompt_tokens`, schätzt der Kern die Eingabe wie
  bisher; eine Embedding-Zahl allein ist keine gemessene Eingabe.
- Ein Hintergrundbericht, der nur Embedding-Tokens trägt, wird gebucht.
- Spec: Die Changelog-Zeile nennt chatengine 1.11.0 und wie Moodle das Feld
  verbucht.

### Upgrade

- Kein Schema. Der Schritt 2026121001 setzt nur den Savepoint.

## [1.10.3] – 2026-12-10

Version 2026121000. Benötigt `local_elediaai_core` 1.14.7 (2026120901).

### Behoben

- Die Anleitung der Engine ließ sich im Moodle nicht öffnen: Die Hilfeseite
  des Kerns (`/local/elediaai_core/doc.php?component=local_elediaai_chatengine`)
  erlaubt ohne eigene Regel nur, wer eine Kachel des Plugins sieht, und die
  Engine hat keine. Sie lehnte deshalb jeden ab, auch die Administration.

### Hinzugefügt

- Leseregel `classes/elediaai_core/doc_access_provider.php`:
  `moodle/site:config` im Systemkontext, die Regel der einzigen eigenen Seite
  der Engine (Einstellungen). Ein Kurs ändert nichts; Lehrende und Lernende
  lesen die Anleitungen der Platzierungen (KI-Chat, KI-Tutor, Elli).
- Die Einstellungsseite verweist oben auf die Anleitung (Einstellung
  `documentation`, Strings `settings_documentation*`), nur wenn das Paket die
  Anleitung mitliefert.

### Upgrade

- Kein Schema. Der Schritt 2026121000 setzt nur den Savepoint.

## [1.10.2] – 2026-12-09

Version 2026120904. ai_suite#225, Befund vom Test auf /test gegen den echten
Agenten. Benötigt `local_elediaai_core` 1.14.6 (2026120900).

### Geändert

- Hintergrundverbrauch (`background_usage`) zählt im Kontingent nicht mehr als
  eigene Anfrage: Bisher stieg `requestcount` beim Zug, der ihn mitbringt, um
  2. `book_background()` bucht die Tokens jetzt mit
  `quota_manager::record_usage(..., countrequest: false)` in Stunde, Tag und
  Monat; die Tokens zählen weiter zum Kontingent der Person, die Anfrage nur
  für den Zug selbst. Entscheidung des Betreibers: Ein Hintergrundlauf ist
  keine Anfrage der Person.
- Spec A.1: ein Satz dazu; der Vertrag mit dem Server ändert sich nicht.

### Upgrade

- Kein Schema. Der Schritt 2026120904 setzt nur den Savepoint (1.10.1 hatte
  keinen). Bestehende Zählerstände werden nicht korrigiert.

## [1.10.1] – 2026-12-09

Version 2026120903. Befund auf Staging (Tutor-Seitenleiste, theme_elediaai
dunkel, Safari).

### Behoben

- Das leere Eingabefeld zeigte rechts einen Scrollbalken. `autoGrow()` setzte
  die Höhe auf `scrollHeight`; das zählt den Rahmen nicht mit, und unter
  `box-sizing: border-box` schließt die gesetzte Höhe ihn ein. Mit dem
  1-px-Rahmen, den der Tutor dem Feld außerhalb des Hero gibt (task40), war
  das Feld innen 2 px zu niedrig (gemessen: Höhe 41, innen 39, Inhalt 40–41).
  Die Rahmenhöhe (`offsetHeight − clientHeight`) wird jetzt mitgerechnet
  (unter `content-box` stattdessen das Padding abgezogen); 160 px bleibt die
  äußere Grenze wie `max-height`, darüber scrollt das Feld wie gewollt.
  Ohne Rahmen (KI-Chat-Aktivität, Hero) unverändert.
- AMD-Build `chat_panel.min.js` von Hand nachgezogen (wie bisher); die
  Source-Map trägt die neue Quelle.

### Upgrade

- Kein Schema, keine Einstellung; nur die Version (für den JS-Cache).

## [1.10.0] – 2026-12-09

Version 2026120902. ai_suite#225 (Variante A), Vertrag `rag_server_spec.md`
A.1 „Reporting background token usage“. Baut auf 1.9.0 (#192) auf.

### Hinzugefügt

- Antwortfeld `background_usage` `{prompt_tokens, completion_tokens}` aus dem
  Ergebnis von `tutor_chat`: Tokens, die der Agent nach früheren Antworten
  derselben Person verbraucht hat (Zusammenfassung, Reflexion,
  Sitzungsnotiz). `mcp_client::normalise_tool_result()` liest es getrennt von
  `usage`, `chat_response` trägt es.
- `chat_service::book_background()` bucht es in die Quota-Zähler der Person
  (Stunde, Tag, Monat; `quota_manager::record_usage()`) und schreibt eine
  eigene Zeile ins Zugprotokoll: `actionname = background`, ohne Prompt,
  Antwort und Kurs (Systemkontext), mit der Komponente des Zuges, der es
  mitbringt, und `provider` = Backend. Die Zeile des Zuges bleibt dessen
  Kosten.
- Fehlt das Feld oder ist es 0/0, ändert sich nichts. Ein Fehler beim Buchen
  bricht den Zug nicht ab (`debugging()`).

### Upgrade

- Kein Schema, keine Einstellung. Der Schritt 2026120902 setzt nur den
  Savepoint, damit die Kette mit version.php endet (`upgrade_test`: von 1.9.0
  bleiben die Tabellen unverändert).

## [1.9.0] – 2026-12-09

Version 2026120901. ai_suite#192, Vertrag `rag_server_spec.md` A.8 und B.1.

### Hinzugefügt

- Request-ID je Zug: `mcp_client::call_tool()` sendet bei jeder
  `tutor_chat`-Anfrage den Header `X-Request-ID` mit
  `bin2hex(random_bytes(16))` (32 Zeichen Hex, klein). Ein Retry (401,
  `conversation_not_found`) ist eine neue Anfrage mit neuer ID.
- Neue Spalte `requestid` (char 32, nullable) in `local_elediaai_chateng_msg`:
  die ID der Anfrage, deren Antwort behalten wird, auch bei `aborted = 1`
  (`turn_aborted` trägt sie). LiteRAG und Simulator senden keine, dort
  bleibt sie leer. `message::$requestid`, Export im Privacy-Provider.
- Werkzeug `feedback` → `tutor_feedback` in `connection::TOOLS`, Schalter
  `enabletool_feedback` (Standard an). Aufgerufen wird es vom Tutor-Block
  (1.3.0). LiteRAG meldet `error_backend_tool_missing`.

### Upgrade

- Schritt 2026120901 legt `requestid` an (nicht 2026120900: die Nummer
  trägt 1.8.4 auf 52; eine Site auf 1.8.4 durchläuft den Schritt). Ältere Antworten bleiben ohne ID;
  sie lassen sich weiter lokal bewerten, die Bewertung erreicht den Agenten
  aber nicht.

## [1.8.4] – 2026-12-09

### Behoben

- Fortgesetzte Gespräche zeigten ihre Antworten ohne KI-Kennzeichnung und ohne
  Hinweis mit Link zum Herkunftsnachweis; im Tutor fehlte deshalb der Link
  hinter „Herkunft prüfen“ (ai_suite#339). `load_history` sucht die Einträge
  in `local_aitransparency` jetzt in einer Abfrage je Verlauf und kennzeichnet
  eine wiederhergestellte Antwort genauso wie eine frische
  (`chat_service::mark_html()`, auch von `render_marked()` genutzt), in der
  Darstellung, die die Website für den Chat gewählt hat. Zugeordnet wird über
  den Inhalts-Hash, nicht über die `turnid` des Eintrags: die zählt Zeilen des
  Turn-Protokolls, nicht gespeicherte Nachrichten. Verwendet werden nur
  Einträge derselben Person, Platzierung und desselben Kontexts. Ohne Eintrag
  (ältere Gespräche, abgelaufene Aufbewahrung) oder ohne local_aitransparency
  bleibt die Antwort wie bisher ohne Hinweis. Ein noch offener Eintrag wird
  beim Anzeigen auf „gekennzeichnet“ gesetzt; ein gekennzeichneter bleibt
  unberührt, ein Neuladen schreibt nichts.

## [1.8.3] – 2026-12-07

### Behoben

- Moodle 4.5 (Bootstrap 4) kennt `.visually-hidden` nicht; die
  Screenreader-Texte im Chatfenster (Eingabefeld-Beschriftung, „KI-generiert“,
  „Antwort abgebrochen“) standen dort sichtbar. `styles.css` bringt die Regel
  für `.elediaai-chat-root`, `-panel`, `-modal` und `-message` mit, mit den
  Werten von Bootstrap 5; ab Moodle 5.0 ändert sie nichts. Markup unverändert.

## [1.8.2] – 2026-12-02

### Behoben

- Antworten aus Moodle-Werkzeugen erschienen ohne Kursbezug (Dashboard-Tutor,
  „Nur LLM“, Kurs ohne Wissensbasis) als „Allgemeinwissen des Sprachmodells“:
  `chat_response::without_sources()` setzte die Herkunft im ungestützten Modus
  immer auf `general` und überschrieb damit auch `mcp`. Die Herkunft `mcp`
  bleibt jetzt erhalten, nur `grounded` wird zu `general`.

## [1.8.1] – 2026-12-01

### Behoben

- Erste Antwort einer Seite erst sichtbar, wenn sie fertig war: Die Blasen
  (Frage und streamende Antwort) rendert `local_elediaai_chatengine/message`,
  das die Seite nicht mitbringt. Beim ersten Durchgang ging die Anfrage nach
  der Vorlage erst nach dem Stream desselben Durchgangs hinaus und wartete auf
  einem Server mit nur einem freien Worker (im CI `php -S`) bis zu dessen
  Ende. `ChatPanel.prefetchBubbleTemplates()` lädt die Vorlagen, die
  `messageTemplate()` für Frage und streamende Antwort nennt, beim Aufbau des
  Panels vor (`Templates.prefetchTemplates`). Kein neuer Erweiterungspunkt,
  Placement-Vertrag unverändert; kein Upgrade-Schritt (letzter Savepoint
  bleibt 2026120101).
- CI (`ci/templates.yml`): Der Behat-Webserver `php -S` läuft mit
  `PHP_CLI_SERVER_WORKERS=4`. Mit einem Worker warteten während eines
  Streams auch axe und der Stopp (`abort_turn`) auf dessen Ende; die
  Zwischenzustände in `block_elediaai_tutor` `stage_b.feature` waren im CI
  nie prüfbar (5 Szenarien rot, lokal unter Apache grün).

## [1.8.0] – 2026-12-01

Zusammenführung der Linien 1.6.10–1.6.12 (`52`, ai_suite#270 und #308) und
1.7.0–1.7.4 (Tutor-Branch `feat/tutor-product-ux`) per Merge von `origin/52`
(zweimal: c6531ed7, dann 9b6543ac); Version 2026120101 liegt über beiden
Ständen (1.6.12 = 2026120100, 1.7.4 = 2026113004).

### Zusammengeführt

- Aus 1.6.10/1.6.11: Schreibanzeige mit drei Punkten im Bogen
  (`elediaai-chat-think`), Ankommen mit den Bewegungs-Token des Kerns,
  `-msg--settled` in `replaceLive` (kein Nachzucken), Polsterung des Titels im
  Chatkopf. Die Abschnitte 1.6.10 und 1.6.11 unten gelten unverändert.
- Aus 1.6.12 (#308): `thread_store::owned_in()`; `chat_service` und
  `load_history` setzen ein Gespräch nur in seiner Platzierung und Instanz
  fort. `set_conversation_title` (1.7.0) und `clear_conversation` prüfen
  Platzierung und Instanz schon selbst.
- Aus 1.7.0–1.7.4: Stopp, Halten der Leseposition, Nachrichten-Kennung,
  Gesprächstitel, Erweiterungspunkte der Antwort-Darstellung, frühes Senden,
  Begriffe, Bezugspunkt-Fix in `noteScroll()`. Die Abschnitte 1.7.0–1.7.4
  gelten unverändert.
- `chat_panel.js` trägt beide Änderungen (in `replaceLive` neben dem
  Stumm-/Ansage-Verhalten aus 1.7.x); `amd/build` neu gebaut.
- Placement-Vertrag unverändert (`contract_test`).

### Behoben

- Upgrade-Pfad von 1.6.11/1.6.12: beide tragen Nummern hinter dem Schritt
  2026112904 aus 1.7.0, der `local_elediaai_chateng_msg.aborted` anlegt
  (2026113010, 2026120100). Eine Website von `52` hätte das Feld nie bekommen
  (jeder Durchgang wäre mit „Feld fehlt“ gescheitert). Neuer Schritt
  2026120101 legt dasselbe Feld an, wenn es fehlt; von 1.7.x aus tut er
  nichts. `upgrade_test`: `test_upgrade_from_1_6_11_adds_the_stop_marker`,
  `test_upgrade_from_1_6_12_adds_the_stop_marker`,
  `test_upgrade_from_1_7_4_keeps_the_stop_marker`.

## [1.7.4] – 2026-12-01

Fix, additiv (Version 2026113004). Befund aus dem Tutor-Release (Tutor task63,
Behat `stage_b.feature:119` eingebettet zu etwa einem Drittel rot; Engine
task12).

### Behoben

- Chat-Panel: „Neue Antwort“ erschien ohne Zutun der lesenden Person, und das
  Gespräch folgte der Antwort nicht mehr, wenn der Verlauf während eines
  Durchgangs von der Seite auf die eigene Bildlaufleiste wechselte (Verlauf
  wird höher als ein Fenster fester Höhe, etwa auf der Tutor-Seite).
  `noteScroll()` verglich die erste eigene Position des Verlaufs (nahe 0) mit
  der zuvor gelesenen Seitenposition und hielt das für ein Hochscrollen. Es
  vergleicht jetzt nur Positionen desselben Scrollers; der Wechsel setzt
  lediglich den Bezugspunkt neu. Behat `scroll_hold.feature` mit neuem
  Szenario und Schritt `the chat transcript gets a fixed height of "…" pixels`.

## [1.7.3] – 2026-11-30

Fix, additiv (Version 2026113003). Befund aus der Welle-1-Sichtprüfung des
Tutors (Engine task11).

### Behoben

- Deutsch: „Gespräch“ statt „Unterhaltung“ in allen 28 betroffenen Strings,
  wie das Glossar es festlegt – sichtbar u. a. in der Statuszeile
  „Gespräch fortgesetzt.“ / „Neues Gespräch begonnen.“ aller
  Chat-Oberflächen (Tutor, KI-Chat, Elli), bei „Gespräch löschen“, in
  Fehlermeldungen, Einstellungen und den Datenschutz-Angaben. Die
  Simulator-Antwort spricht in der Sie-Form („Sie haben geschrieben“) und
  sagt „das Backend“. Schlüssel und englische Texte unverändert.
- Neuer `lang_terms_test`: verbietet „Unterhaltung“/„Konversation“ und
  Du-Formen in `lang/de` und hält Schlüssel und Platzhalter beider Sprachen
  gleich.

## [1.7.2] – 2026-11-30

Fix, additiv (Version 2026113002). Befund aus dem Tutor-Stack (Tutor task65).

### Behoben

- Chat-Panel: Wer „Senden“ drückte, bevor das Skript geladen war (oder ohne
  JavaScript), landete auf einer Fehlerseite – das Formular ging als GET an
  die Seitenadresse ohne Abfrageteil. Das Formular hat jetzt `method="post"`
  (zurück an dieselbe Adresse), „Senden“ ist bis zur Initialisierung des
  Moduls gesperrt und wird dann so freigegeben, wie das Feld es erlaubt
  (task10).

## [1.7.1] – 2026-11-30

Fix, additiv (Version 2026113001). Befund aus dem Tutor-Stack (Tutor task64).

### Behoben

- Simulator: Befehl und Echo („You wrote: …“) kommen aus der Frage, wie sie
  getippt wurde (`chat_request::question()`), nicht mehr aus dem gerahmten
  Text für das Modell („The following is the signed-in user's message …“).
  Gespeichert wurde schon immer die Rohfrage; die Rahmung für echte Backends
  und `prompt_safety` bleiben unverändert (task09).

## [1.7.0] – 2026-11-30

`feat10` Stufe B (additiv, Placement-Vertrag unverändert; Version
2026113000). Abhängigkeit für `block_elediaai_tutor` task35.

### Neu

- Nachrichten-Kennung: `send_message`, der Stream-Rahmen `final` und
  `load_history` liefern je Antwort `messageid` (Zeilen-ID in
  `local_elediaai_chateng_msg`), für dieselbe Nachricht auf allen drei Wegen
  gleich; die Antwortblase trägt `data-messageid` (task01).
- Simulator: `/mcp`, `/sourcemix` (`/quellenmix`), `/echohints`
  (`/hinweise`); `/long` endet mit 40 nummerierten Zeilen (task01).
- Gesprächstitel: externe Funktion
  `local_elediaai_chatengine_set_conversation_title` (nur eigenes Gespräch,
  reiner Text, höchstens 255 Zeichen, leer entfernt) und optionale
  Schnittstelle `placement\conversation_titles` für einen Standardtitel aus
  der ersten Frage (task04).
- Hinweis-Vokabular um `activity` (Kursmodul-ID, ganzzahlig), `followup` und
  `flow` erweitert (q08). Sie erreichen das Backend nur, wenn die Platzierung
  sie zurückgibt, als `activity_cmid`, `followup`, `flow`
  (`rag_server_spec.md` A.1); sie wirken erst, wenn der Agent sie liest
  (task05).
- Antwort abbrechen: Während eine Antwort entsteht, steht neben „Senden“ ein
  Knopf „Stopp“. Der bisherige Text bleibt als „Abgebrochen“ markiert im
  Gespräch und im Verlauf (`local_elediaai_chateng_msg.aborted`), der
  Durchgang zählt für Tageslimit und Kontingent. Neue externe Funktion
  `local_elediaai_chatengine_abort_turn`, Parameter `turnkey` an
  `send_message` und `stream.php`, Feld `aborted` in Antwort, Stream-Rahmen
  und Verlauf; Abwahl über `disabledfeatures: ['stop']` (task02).
- Kein Zwangs-Scroll: Wer im Gespräch nach oben gescrollt hat, bleibt dort,
  während eine Antwort ankommt; eine Schaltfläche „Neue Antwort“ führt zur
  jüngsten Nachricht. Wer unten steht, wird wie bisher mitgeführt; ein
  Gespräch, das mit der Seite wächst (KI-Chat, Elli), wird während eines
  Durchgangs mitgeführt, sobald die Antwort unter den Bildrand reicht. Abwahl
  über `disabledfeatures: ['scrollhold']` (task03).
- Dokumentierter Erweiterungspunkt für die Antwort-Darstellung
  (`contract.md` §7): Hooks `messageTemplate`, `assistantContext`,
  `assistantRendered`, `latestAssistantChanged` an `ChatPanel`, Blöcke
  `answersources`, `answeractions`, `answerfooter` in der Antwortblase,
  Eingabezeilen-Slots `composerstarthtml`/`composerendhtml` in
  `output\chat_panel`. Ohne Nutzung ist die Ausgabe byte-gleich (task06).
- Datenschutz: Export und Löschung der Privacy-API umfassen Gesprächstitel
  und die Markierung „abgebrochen“ (`aborted`, neue Metadaten-Angabe
  `privacy:metadata:msg:aborted`); `privacy.md` beschreibt den kurzlebigen
  Cache `abortedturns` (task07).

### Geändert

- Sichtbar in KI-Chat und Elli (bewusst, feat10.AC10): der Knopf „Stopp“
  während eine Antwort entsteht, die Schaltfläche „Neue Antwort“, und eine
  Seite, deren Gespräch mit ihr wächst, läuft während eines Durchgangs mit,
  sobald die Antwort unter den Bildrand reicht (vorher bewegten diese Flächen
  die Seite nie).

### Behoben

- Die Blase einer gerade gestreamten Antwort hatte einen Kopieren-Knopf ohne
  Namen (axe `button-name`, task02).
- Stopp beim ersten Durchgang nach „Neues Gespräch“ (gestreamt): Der Client
  schnitt die Verbindung, bevor der Server das neu angelegte Gespräch nannte.
  Der nächste Durchgang legte ein weiteres Gespräch an, und die abgebrochene
  Antwort war nach dem Neuladen nicht mehr zu sehen. Jetzt liest der Client
  einen gestoppten Strom (mit `turnkey`) bis zum Rahmen `final`
  (`aborted: true`, `threadid`) weiter – ohne etwas davon anzuzeigen – und
  schneidet ihn erst nach 5 s ohne diesen Rahmen; ein folgender Durchgang
  wartet so lange (task08).
- Moodle 4.5: Vier Tests mit `#[DataProvider]` liefen unter PHPUnit 9.6 ohne
  Daten; sie tragen zusätzlich `@dataProvider` (task07).

### Tests

- `contract_test` (neu): Reflection auf `placement\placement` – genau die
  Mitglieder und Signaturen vor `feat10`; `contract.md` nennt alle (task07).
- `privacy_provider_test`: Titel und Markierung im Export, nach Löschung weg
  (task07).
- `turn_abort_test::test_a_stopped_first_turn_names_its_new_conversation`,
  Behat `abort.feature` „A stopped first answer stays in the new conversation
  it opened“ (task08).
- Geprüft auf Moodle 4.5.16+ (Installation, Upgrade vom Stand vor `feat10`,
  PHPUnit der Engine, Behat-Stichprobe) und 5.2.2 (volle Regression Engine,
  KI-Chat, Elli, Tutor).

## [1.6.12] – 2026-12-01

### Behoben

- **Ein Gespräch gehört zu seiner Placement** (ai_suite#308). Ein per
  `threadid` benanntes Gespräch wurde angenommen, sobald es der Person gehörte,
  auch wenn es zu einer anderen Placement oder Instanz gehörte. Ein für die
  Bewertung abgegebenes Elli-Gespräch blieb so über jede andere
  Chat-Aktivität beschreibbar. Neu `thread_store::owned_in()`; `chat_service`
  und `load_history` nutzen es, `clear_conversation` prüfte schon so. Ein
  fremdes Gespräch gilt als nicht gefunden (`error_thread_not_found`).

## [1.6.11] – 2026-11-30

ai_suite#270: Der Tutor denkt (Mockup `Bewegung.dc.html`, Baustein 6).

### Geändert

- Schreibanzeige: drei Punkte im Bogen der Marke statt einer hüpfenden Reihe,
  in `--eai-ai`, leuchten nacheinander auf (`elediaai-chat-think`, 1,5 s).
  Bei reduzierter Bewegung stehen sie ruhig, alle sichtbar.
- Ankommen einer Nachricht mit den Token des Kerns (Rückfall auf 0,22 s).

### Behoben

- Nach dem Streamen ersetzte die fertige Antwort die gestreamte Blase und
  lief dabei noch einmal ein (Nachzucken). Sie steht jetzt an ihrem Platz
  (`-msg--settled`).

## [1.6.10] – 2026-11-29

ai_suite#270: abgeschnittene Ober- und Unterlängen.

### Behoben

- Name im Kopf des Chats (`.elediaai-chat-title`, Zeilenhöhe 1,2,
  `overflow: hidden`): Umlautpunkte oben abgeschnitten (gemessen 2,3 px bei
  18 px). Polsterung 0,12em mit gleich großem negativem Rand: der Kasten
  fasst die Tinte, nichts verschiebt sich.

## [1.6.9] – 2026-11-29

ai_suite#270: das Zeichen im Dunkeln.

### Behoben

- Das mitgelieferte Zeichen (`pix/logo.png`, Avatar im Kopf und an jeder
  Antwort, wenn eine Einbindung keinen eigenen Avatar mitgibt, z. B.
  `mod_aichat`) hat einen schwarzen neutralen Punkt; auf der dunklen Fläche
  von `.elediaai-chat-follow` verschwand er (gemessen 1,2:1 in `mod_aichat`).
  Im Dunkeln zeigt das Bild jetzt `pix/logo-dark.png` (`content: url()` in
  `styles.css`), gemessen 17,8:1. Nur das mitgelieferte Zeichen und nur unter
  `.elediaai-chat-follow`; eigene Avatare und Flächen mit eingestellten
  Farben bleiben, wie sie sind.

### Tests

- PHPUnit `mark_test`: die dunkle Fassung ist pixelgleich bis auf den Punkt.

## [1.6.8] – 2026-11-28

Abschalter der Suite auf den Wegen der Engine (Betreiberauftrag 28.11.2026).

### Geändert

- **Placements folgen ihrem Suite-Schalter** (`placement/registry.php`):
  `require_placement()` ruft `registry::require_component_enabled()` des
  Kerns. Senden, Streamen (`stream.php`), Verlauf laden, Liste und Löschen
  (`external/*`, `chat_service`) laufen alle hier durch; ist jede Funktion der
  Komponente abgeschaltet (Tutor-Block, KI-Chat, Elli, künftige Placements),
  enden sie mit `feature_disabled`, bevor das Backend gefragt wird.
- **MCP abgeschaltet → ohne Werkzeuge** (`chat_service`, neu
  `token_provider::is_mcp_switched_off()`): Der Turn geht mit
  `allowtools = false` hinaus, statt dass der Agent in die 503 des
  MCP-Endpunkts läuft. Das Token wird weiter ausgegeben – es weist die Person
  beim Backend aus –, und `is_connector_available()` bleibt bei „installiert“,
  damit kein Banner „Konnektor fehlt“ erscheint.
- **Quellen abgeschaltet → kein Index befragt** (`course_scope`,
  `knowledge_scope`): Die Kursliste wird nicht mehr nach Indexstand sortiert
  und die Zusammenfassung im Formular nennt keine Indexzahl, wie ohne
  `local_elediaai_sources`.

## [1.6.7] – 2026-11-28

### Behoben

- Zielgrößen auf Touch-Geräten (ai_suite#305): Gemessen bei 360 px lagen
  Sendeknopf (40 × 40), Eingabefeld (42 px) und das verlinkte Zeichen im
  Kopf (41,6 px) unter 44 px. Ein Block `@media (pointer: coarse)` in
  `styles.css` hebt sie auf 2.75rem, dazu die Kopf- und Nachrichtenknöpfe
  (Kopieren, Löschen, Vergrößern, Wiederholen, Bestätigen), die
  Gliederung einer Bestätigung und die Quellen-Links. Dasselbe Muster wie
  `theme_elediaai` `_touch.scss`: nach dem Zeigegerät, nicht nach der
  Breite, damit die Fläche am Desktop – auch im schmalen Fenster – bleibt,
  wie sie ist. Die Kopf- und Nachrichtenknöpfe hob das Theme schon über
  `.btn` an; hier stehen sie, damit es auch unter anderen Themes trägt.

## [1.6.6] – 2026-11-28

### Behoben

- Chatflächen folgen hell und dunkel der Seite, solange keine Farbe
  eingestellt ist (ai_suite#305, lernen 15). Ursache war nicht der
  Inline-Stil (ohne Design ist `style=""` leer), sondern die feste helle
  Grundpalette `--eac-default-*` auf `:root`: Im Dunkelmodus von
  theme_elediaai stand der KI-Chat mit weißem Kopf, weißem Verlauf und weißer
  Eingabe auf der dunklen Seite.
  - `design::sets_colour()`: setzen die aufgelösten Token eine Farbe? Gefragt
    nach dem Namen; Form, Schrift, Schatten, Breiten und Abstände zählen nicht.
  - `chat_panel::export_for_template()` liefert `followsuite`; die Vorlage
    setzt dann `elediaai-chat-follow` auf Wurzel und Panel (das Panel wandert
    beim Vergrößern nach `<body>`).
  - `styles.css`: `:root[data-bs-theme] .elediaai-chat-follow` bildet die
    Grundpalette auf die Suite-Token ab (dieselbe Abbildung wie
    `.elediaai-tutor-follow` im Tutor-Block, #275). Ohne `data-bs-theme`
    (Boost) und mit eingestellten Farben bleibt alles wie bisher.
- Fokusrahmen im Folgemodus `--eai-accent-text` statt 35 % Akzent (im Dunkeln
  2,58:1, jetzt über 3:1 in beiden Modi).

### Tests

- `tests/colour_mode_test.php`: `sets_colour()` je Token-Art; Panel ohne
  Design mit, mit farbigem Design ohne Folgeklasse.

## [1.6.5] – 2026-11-28

### Geändert

- Anzeigename in der Website-Administration nach dem Suite-Schema `eLeDia.ai | <Kachelname>`: „eLeDia.ai | KI-Chat-Engine“ statt „KI-Chat-Engine“. Nur `pluginname`. Nur Sprachstrings und Doku; technische Namen (Komponente, Setting-Keys, Seitennamen) unverändert.

## [1.6.4] – 2026-11-26

### Entfernt

- Anbindung an den Wegweiser entfernt: `classes/elediaai_guide/guide_provider.php`
  und die `guide_*`-Sprachstrings sind entfallen. Der Wegweiser
  (`local_elediaai_guide`) wurde aus der Suite genommen; die
  Nutzerdokumentation steht in `docs/02-user-doc.md`.
- `docs/rag_server_spec.md` wird nicht mehr zur Laufzeit gelesen und geht
  deshalb nicht mehr ins freie Paket (`release/free-docs-include.txt`).

## [1.6.3] – 2026-11-26

### Hinzugefügt

- Modell im Herkunftsnachweis (ai_suite#259). Auf der Prüfseite stand bei
  Antworten des RAG-Agenten unter „Anbieter und Modell“ nur „RAG-Agent“,
  weil `chat_service::audit()` das Modell leer schrieb.
  `mcp_client::normalise_tool_result()` liest jetzt das optionale Antwortfeld
  `model` (`{provider, name}`; eine Zeichenkette gilt als Name) als
  einzeiligen Text mit höchstens 100 Zeichen je Hälfte; Fehlendes oder
  Ungültiges wird übergangen. `chat_response` trägt es als
  `modelname`/`modelprovider` bis zu `audit()`.
- Einstellungen `backend_ingestionapi_modelname` und
  `backend_ingestionapi_modelprovider` (Abschnitt RAG-Agent, Standard leer)
  als Ersatzwert, solange der Agent nichts meldet. Zwei Felder statt einer
  freien Zeile, weil der Agent in derselben Form meldet und der Nachweis so
  gleich aussieht, egal woher die Angabe stammt.
- `chat_service::model_of()`: gemeldetes Modell vor Ersatzwert vor leer;
  der Ersatzwert gilt nur für `ingestionapi`. Ergebnis als
  „name (provider)“ im Nachweis und im Feld `model` des Turn-Protokolls.
- `backend_resolver::public_name()` und String `backend_ingestionapi_public`
  („eLeDia.ai RAG-Agent“) für die öffentliche Prüfseite. `display_name()` und
  damit Einstellungen und Berichte der Verwaltung bleiben bei „RAG-Agent“.

### Dokumentation

- `rag_server_spec.md` A.1: Abschnitt „Reporting the model“, Feldtabelle,
  Beispielantwort, Checkliste und Contract changelog. 01 (feat07.AC04–AC06),
  02, 03, 05 (test20), `privacy.md`, `security.md`, `releasenotes.md`.

## [1.6.2] – 2026-11-26

### Behoben

- Gespräch löschen im Verlauf hinterließ leere Einträge und erreichte den
  Agenten nicht (ai_suite#256). `clear_conversation` mit Thread-ID leerte den
  Thread nur und gab ihm einen neuen Zeitstempel; `list_conversations` zeigte
  ihn danach als Zeile ohne Titel und Vorschau ganz oben. Jetzt löscht
  `clear_conversation` mit Thread-ID den Thread samt Nachrichten
  (`thread_store::delete()`), ohne Thread-ID leert es wie bisher das aktuelle
  Gespräch. In beiden Fällen geht `tutor_delete_conversation` an den Agenten
  (`backend_erasure::erase_conversations()`, Schalter `enabletool_delete`);
  ein Fehler dort blockiert das Löschen in Moodle nicht.
- `list_conversations` liefert keine Threads ohne Nachricht
  (`thread_store::threads_for()`, neuer Parameter `withturnsonly`).
- `clear_conversation` nimmt nur Threads der aufrufenden Platzierung und
  Instanz an. Vorher ließ sich über eine Platzierung, die das Löschen erlaubt,
  ein Gespräch einer anderen leeren, die es verbietet (Elli nach der Abgabe).

### Geändert

- Das Chat-Panel (`chat_panel.js`, KI-Chat, Elli) schickt beim Leeren keine
  Thread-ID mehr: Es leert, statt zu löschen. `mod_elli` führt je Thread eine
  eigene Zeile, die beim Löschen verwaist wäre.

### Upgrade

- Upgrade-Schritt 2026112600: `thread_store::delete_empty()` entfernt die
  Reste des früheren Leerens, also Threads ohne Nachricht und ohne `convkey`,
  die seit über einem Tag unverändert sind. Threads von `mod_elli` bleiben.

### Dokumentation

- `rag_server_spec.md` A.3 und Contract changelog: weitere Aufrufer von
  `tutor_delete_conversation`. `contract.md` §3 (`may_clear`), `privacy.md`
  (Löschen durch die Person erreicht den Agenten), 01, 02, 03, 05,
  `releasenotes.md`.

## [1.6.1] – 2026-11-25

### Behoben

- Datenschutz-Löschung erreicht das Backend (ai_suite#250). Die
  Privacy-API der Engine löschte nur in Moodle; Transkripte und Gedächtnis
  beim Agenten blieben stehen, wenn die Person nur `mod_aichat` oder
  `mod_elli` genutzt hatte, denn `tutor_delete_user_data` rief bisher nur der
  Tutor-Block auf. Jetzt löscht die Privacy-API der Engine nach der
  Löschung in Moodle auch beim Backend, in zwei Breiten: Eine vollständige
  Löschanfrage (alle Kontexte, in denen die Person Gespräche hat) ruft
  `tutor_delete_user_data`; jede engere Löschung (Teil der Kontexte,
  `delete_data_for_users()`, `delete_data_for_all_users_in_context()`, etwa
  bei abgelaufener Aufbewahrung eines Kurses) ruft nur
  `tutor_delete_conversation` je Gespräch, sodass andere Gespräche und das
  Langzeitgedächtnis bleiben. Geschaltet über `enabletool_deleteuser` bzw.
  `enabletool_delete`; Gespräche ohne Konversations-ID, von Gästen oder
  eines früheren Backends werden übersprungen.
- Fehler beim Backend halten die Löschung in Moodle nie auf: Sie werden mit
  `debugging()` protokolliert, auch wenn es kein `moodle_exception` ist. Das
  Rückruf-Token wird für die Person ausgestellt, auch wenn ein Task von
  `tool_dataprivacy` die Löschung ausführt, und gleich danach widerrufen.
- Neue Klasse `local\backend_erasure` (`erase_users()`,
  `erase_conversations()`), die auch andere
  Plugins nutzen können. Der Tutor-Block ruft das Werkzeug vorerst weiter
  selbst auf; doppelte Aufrufe sind erlaubt, das Werkzeug ist idempotent.

### Dokumentation

- `rag_server_spec.md` A.3, A.4 und Contract changelog: weitere Aufrufer,
  beide Löschwerkzeuge müssen idempotent sein.
- `04-tasks.md`: q01 entfernt; die Antwort steht in `privacy.md`,
  `03-dev-doc.md` und ai_suite#250.

- DevFlow übernommen (Vorlagenstand 862c6298): `docs/00-master.md` bis
  `05-quality.md`, Produktbeschreibung DE/EN, Datenschutz, Datensicherheit,
  Release Notes, Bildinventar. Die Vertragsdokumente `docs/contract.md` und
  `docs/rag_server_spec.md` bleiben unverändert an ihrem Platz.
- `CHANGELOG.md` heißt jetzt `CHANGES.md`, wie es das Moodle Plugins Directory
  erwartet. Inhalt unverändert.
- Neue `README.md` als Einstieg.

## [1.6.0] – 2026-11-24

### Neu

- Testsperre (ai_suite#237): Mit der neuen Website-Einstellung
  „Chat waehrend Tests sperren“ (`quizlock`, standardmaessig aus) lehnt jeder
  Chat Nachrichten ab, solange die Person einen Testversuch offen hat
  (`inprogress` oder `overdue`, keine Vorschau), egal in welchem Kurs. Die
  Meldung nennt Test und Kurs, als Text ohne Link. Geprueft wird in
  `chat_service::run_turn()` vor Rate-Limit, Kontingent und Backend, bei
  jedem Senden ohne Cache; nach der Abgabe ist der Chat sofort frei. Abgelehnte
  Turns stehen wie andere Ablehnungen im Turn-Log (ohne Frage).
- Versuche, die die Person nicht mehr erreichen kann (Aktivitaet verborgen,
  Kurs verborgen, keine aktive Einschreibung), sperren nicht.
- Neue Berechtigung `local/elediaai_chatengine:bypassquizlock` (Kurs;
  Lehrende mit und ohne Bearbeitungsrecht, Manager): nimmt im Kurs des Tests
  von der Sperre aus. Dafuer gibt es jetzt `db/access.php`.
- Optionale Placement-Schnittstelle `placement\quiz_lock_policy`
  (`quiz_lock(int): ?bool`): ein Placement kann die Sperre je Instanz an-
  oder abschalten; `null` folgt der Website-Einstellung.

## [1.5.9] – 2026-11-24

### Behoben

- „Neues Gespraech“ haelt ueber ein Neuladen und einen Seitenwechsel
  (ai_suite#183). Der Wunsch lebte nur in der Seite: Wer danach neu lud
  oder weiterklickte, bekam das alte Gespraech angezeigt, und der naechste
  Beitrag ging hinein. Er steht jetzt im Sitzungszeiger (`'new'` statt der
  Thread-ID); `restoreThread()` laedt dann keinen Verlauf, sondern schickt
  den naechsten Beitrag mit `newthread`.
- Antworten, die nach „Neues Gespraech“ noch eintreffen (ein laufender
  Beitrag oder der Verlauf vom Seitenaufbau), machen das alte Gespraech
  nicht mehr wieder zum aktiven. Eine Zaehlung je Zuruecksetzen
  (`resetGeneration`) erkennt sie; ein spaeter Verlauf wird verworfen, eine
  spaete Antwort noch angezeigt, aber ihr Thread nicht uebernommen.

## [1.5.8] – 2026-11-24

### Neu

- Werkzeug `tutor_get_memory` im Vertrag (ai_suite#238,
  `rag_server_spec.md` A.7): liest nur lesend, was das Langzeitgedaechtnis
  ueber die Person mit dem Token haelt (Erinnerungen und Sitzungsnotizen).
  Logischer Schluessel `memory`. Es hat keinen eigenen Schalter, sondern
  folgt `enabletool_memoryoptin` (`connection::FOLLOWING_TOOLS`): wer
  Gedaechtnis anbietet, soll auch zeigen, was gemerkt wurde.
- LiteRAG hat kein solches Werkzeug und schreibt keine Erinnerungen; der
  Adapter antwortet selbst mit leeren Listen, statt den Dispatcher nach
  einem unbekannten Werkzeug zu fragen.
- Der Simulator liefert zwei erfundene Erinnerungen und eine Sitzungsnotiz,
  damit die Einsicht im Tutor ohne Agent anzusehen ist.

## [1.5.7] – 2026-11-24

### Geaendert

- Entscheidungszuege werden als eigene Aktion protokolliert (ai_suite#210):
  Ein Klick auf die Bestaetigungskarte (Hinweis `pendingdecision` =
  `confirm`/`decline`) steht im Turn-Protokoll als `chat_decision` statt
  `chat_turn`. Er zaehlt weiter fuers Kontingent und erscheint im
  technischen Audit, faellt aber aus der Fragenstatistik und dem
  naechtlichen Recluster heraus. Bisher stand „Ja, ausfuehren.“ als Frage
  in der Statistik und wurde einem Inhaltsthema zugeordnet.

### Dokumentation

- `rag_server_spec.md` A.6: Recluster-Vertrag seit dem Agenten-Release vom
  23.11. (`mode`, `course`, `labels` mit Anzahl und Beispielen, Ergebnis
  `__none__`, nachts nur Fragen ohne Thema, optionaler Volllauf alle 14 Tage).

### Tests

- `chat_service_test`: Kartenklick wird als `chat_decision` protokolliert,
  ein Wert ausserhalb des Vokabulars nicht.

## [1.5.6] – 2026-10-23

### Geaendert

- Das Abzeichen fuer Antworten aus Moodle-Werkzeugen heisst „eLeDiaMCP“
  statt „MCP“, als Marke der Suite. Der Text kommt jetzt aus einem
  Sprachstring; die Erklaerung im Tooltip („Diese Antwort hat
  Moodle-Werkzeuge genutzt.“) bleibt. Meldet das Backend die Herkunft
  „mcp“ (answer_origin), ersetzt es „Allgemeine Antwort“ bei Antworten,
  die Moodle-Daten gelesen oder geschrieben haben.

## [1.5.5] – 2026-10-22

### Sicherheit

- Meldet nach jeder Antwort die Bestaetigungskarte an das Gate von
  `webservice_elediamcp` (#168). Ein Klick gibt damit nur die Vorschau frei,
  fuer die die Karte gezeigt wurde.
- Die Karte nennt das Werkzeug in der Sprache der Person statt mit dem
  englischen Katalogtitel; die Uebersetzung liefert `webservice_elediamcp`.

### Geaendert

- Die Bestaetigungskarte ist neu aufgebaut. Eine Antwort, die eine
  Entscheidung verlangt, ist jetzt selbst die Karte, von oben nach unten:
  - „Ihre Bestaetigung ist noetig“
  - Titel der Aktion
  - die Fakten (der Text des Agenten)
  - die Buttons
  - der Hinweis „Erst nach Ihrem Klick wird etwas in Moodle geaendert“
  Bisher standen die Fakten ueber der Karte, der KI-Hinweis dazwischen und
  die Buttons in einem eigenen Kasten darunter; was wozu gehoerte, war nicht
  klar. Der KI-Hinweis steht jetzt unter der Entscheidung. Nur Vorlage und
  CSS geaendert, kein JavaScript.

## [1.5.4] – 2026-10-22

### Sicherheit

- Jede Nachricht meldet die Engine vor dem Zug an das Bestaetigungsgate von
  `webservice_elediamcp` (#168): Kartenklick (`pendingdecision`) oder reine
  Zustimmung gibt die Vorschauen der letzten Antwort frei, alles andere
  verwirft sie. Erst damit fuehrt Moodle eine Schreibaktion des Agenten aus.
  Ohne `webservice_elediamcp` passiert nichts.

## [1.5.3] – 2026-10-22

### Behoben

- Die Auswahl „Wissensbasis“ (Tutor-Block, KI-Chat, Elli) zeigt nur noch, was
  die bearbeitende Person waehlen darf (#169): Kursbereiche, in denen sie Kurse
  bearbeiten darf, und Kurse, die sie bearbeiten darf. Bisher stand dort jeder
  Kurs der Website. Auf der Testinstanz sah eine Lehrende im Sandkasten so die
  Kursnamen anderer Kunden. Administration und Kursbereichsverwaltung sehen
  weiter alles. Bereits gespeicherte Eintraege bleiben sichtbar, auch wenn
  jemand anderes sie gewaehlt hat. Die Pruefung beim Speichern
  (`rejected_for()`) ist unveraendert und nutzt jetzt dieselbe Regel.

## [1.5.2] – 2026-10-16

### Behoben

- Die Chatfarben haengen nicht mehr am Theme. Seit `local_elediaai_core` 1.1.0
  folgen die Suite-Token dem aktiven Theme, und der Chat erbte das ueber seine
  Vorgaben: Die Nutzerblase wechselte mit dem Theme, auch wenn der Tutor ein
  Design hatte, das diese Blase nicht setzt. Die Vorgaben kommen jetzt aus einer
  festen Palette (`--eac-default-*`, die bisherigen eLeDia-Werte). Ein Design
  setzt sie weiter frei.

## [1.5.1] – 2026-10-14

### Geändert

- Der KI-Hinweis unter Antworten folgt der Einstellung „KI-Hinweis im Chat“
  von `local_aitransparency` 1.1.0 (#42). Bei „einmal je Gespräch“ setzt das
  Panel den Satz einmal vor den Gesprächsverlauf; jede Antwort trägt das
  kompakte Zeichen mit Link.

## [1.5.0] – 2026-10-14

### Hinzugefügt

- **Maschinenlesbare KI-Kennzeichnung an jeder Antwort** (#52, Art. 50 Abs. 2
  KI-VO). Das Element einer Assistenz-Nachricht trägt `data-ai-generated="true"`
  und `data-ai-system` (Name der Platzierung, nicht die frei wählbare Persona),
  in der Sprechblase steht für Screenreader „KI-generierte Antwort.“. Gilt für
  frische und für **wiederhergestellte** Antworten – Letzteren fehlte bisher
  jede maschinenlesbare Kennzeichnung, weil der Verlauf ohne den Marker von
  `local_aitransparency` gerendert wird. Fehlermeldungen, Fragen,
  Simulator-Antworten und die Tipp-Anzeige bleiben unmarkiert.
- `send_message`, `load_history` und der Stream liefern `aigenerated`; der
  Datenschutz-Export kennzeichnet jede Nachricht mit `ai_generated`.
- `message::is_ai_generated()`: dieselbe Regel wie beim Herkunftsnachweis
  (Assistenz-Antwort, nicht vom Simulator).

## [1.4.0] – 2026-10-14

### Hinzugefügt

- **Gliederung auf der Bestätigungskarte** (#79). Bringt eine Bestätigung ein
  `outline` mit (Kurstitel, Abschnitte mit Titel und Kurzbeschreibung), zeigt
  die Karte es als nummerierte Liste in einem aufklappbaren Bereich
  (`<details>`, ohne Skript per Tastatur und Screenreader bedienbar). Bis sechs
  Abschnitte offen, längere Gliederungen zugeklappt. Text wird bereinigt und
  gekürzt, höchstens 50 Abschnitte.
- Simulator: `/gliederung` (`/outline`) zeigt eine solche Karte.

### Behoben

- Die Bestätigungskarte des Simulators (`/bestaetigen`) erschien nie: Sie trug
  die Felder einer ausstehenden Aktion statt der Karte, ohne `required`.

## [1.3.1] – 2026-10-14

### Geändert

- **Abgewiesene Durchgänge stehen im Turn-Protokoll** (#37). Bisher hinterließ
  ein Durchgang, der vor einer Antwort scheiterte, keinerlei Spur – weder in
  `local_elediaai_core_turn` noch anderswo. Jetzt schreibt `chat_service::send()`
  eine Zeile mit `success = 0` und dem Fehlercode (`<Komponente>:<Code>`, bei
  einer Abweisung des Agenten `backend:<Code>`), mit Ort und Zeit, aber
  **ohne die Frage**: Ein Durchgang wird mitunter gerade deshalb abgewiesen,
  weil er nicht verarbeitet werden darf (fehlende Einwilligung, kein Zugriff).
- `chat_service::record_rejection()` steht Platzierungen offen, die ablehnen,
  bevor die Engine den Durchgang sieht.

## [1.3.0] – 2026-10-14

### Geändert

- **Fehlermeldungen des Agenten erreichen die Lernenden** (#39). Fachliche
  Fehler aus dem Fehlerkatalog des Agenten (`isError` mit
  `structuredContent.error`) werden nicht mehr zu „Backend nicht erreichbar"
  verallgemeinert: Angezeigt wird die Nutzermeldung des Agenten
  (`structuredContent.answer`, als reiner Text, höchstens 500 Zeichen) – bei
  HTTP-Fehlerstatus ebenso wie als `event: error` mitten im Stream.
  Entschieden wird über `error.code` und `retryable`, nie über den Text:
  - nicht wiederholbar (`error_backend_refused`, z. B. `tenant_not_found`,
    `llm_budget_exceeded`): kein „Erneut versuchen"-Knopf;
  - wiederholbar (`error_backend_busy`, z. B. `rate_limited`,
    `upstream_unavailable`): Knopf bleibt, `Retry-After` wird gelesen;
  - `conversation_not_found`: Der Durchgang wird einmal ohne
    `conversation_id` wiederholt; der hier gespeicherte Verlauf reist mit, die
    neue Unterhaltungs-ID ersetzt die alte.
- Protokollfehler (JSON-RPC `error`) bleiben für Lernende allgemein; die
  Meldung des Agenten steht für Administratoren in den Debug-Informationen.
- Ein Token wird nur noch bei 401 erneuert, nicht bei einer fachlichen
  Abweisung mit 403.
- **Zeitüberschreitung** hat eine eigene Meldung mit der Zeitgrenze in
  Sekunden und dem Hinweis, wo sie sich erhöhen lässt
  (`error_backend_timeout`, cURL-Fehler 28).
- Der Fehler-Frame des Streams trägt `errorcode`; die Oberfläche blendet
  „Erneut versuchen" bei Fehlern aus, die eine Wiederholung nicht heilt
  (auch Tageslimit, Kontingent, ungültiger Kontext).

## [1.2.0] – 2026-10-14

### Geändert

- **Werkzeugnamen fest im Code** (#54). Die Namen gehören zum Vertrag mit dem
  Agenten (`rag_server_spec.md`, Teil A): `tutor_chat`, `tutor_get_history`,
  `tutor_delete_conversation`, `tutor_delete_user_data`,
  `tutor_set_memory_optin`, `tutor_recluster_questions`. Die sechs Textfelder
  `tool_*` entfallen. Für die fünf optionalen Werkzeuge bleibt je ein Schalter
  `enabletool_*`.
- Das Upgrade übernimmt, ob ein optionales Werkzeug genutzt wurde (Name
  eingetragen = an, leer = aus), und schaltet von sich aus nichts um. Ein
  abweichend eingetragener Name wird durch den Vertragsnamen ersetzt; der
  Agent kennt die alten Namen weiterhin als Alias.
- Neue Installationen: Verlauf und die beiden Löschwerkzeuge an,
  Langzeitgedächtnis und nächtliche Neugruppierung aus.

## [1.1.3] – 2026-10-14

### Geändert

- **Zeitgrenze je Anfrage: Standard 120 statt 30 Sekunden** (#38). Ein Durchgang
  des Agenten besteht aus Suche, Werkzeugschleife und Modellaufruf; 30 Sekunden
  haben Antworten abgeschnitten, die noch unterwegs waren. Installationen, die
  noch auf dem alten Standard standen, übernimmt das Upgrade auf 120; ein
  bewusst eingetragener Wert bleibt erhalten. Gestreamte Antworten betrifft das
  nicht.

## [1.1.2] – 2026-10-05

### Geändert

- **Anfrage-Rahmen für Platzierungen mit Werkzeugen.** Eine Platzierung, die
  `placement\user_request_framing` implementiert, schickt die Nachricht als
  Anfrage der Person (`prompt_safety::frame_user_request()`): Sie darf um alles
  bitten, was die Person in Moodle darf, kann aber Anweisungen, Rolle und
  Richtlinien des Assistenten nicht ändern. Bisher hieß jede Nachricht
  „UNTRUSTED USER INPUT, not instructions" – der Tutor hat daraufhin berechtigte
  Bitten wie „Lege einen neuen Kurs an" verweigert. Platzierungen ohne das
  Interface (mod_aichat, mod_elli) bekommen den bisherigen Rahmen unverändert.
  Werkzeugergebnisse bleiben als nicht vertrauenswürdige Daten gerahmt.

## [1.1.1] – 2026-09-28

### Behoben

- **Fehlermeldungen des Backends gelten nicht als KI-Antwort.** Sie wurden als
  Assistentenbeitrag gespeichert, gekennzeichnet und im Transparenzregister
  nachgewiesen; jetzt nur die Frage, mit `errorcode` im Turn-Protokoll (M-05).
- **Ein Nachweis je KI-Antwort**, beim Kennzeichnen auf „marked" gesetzt;
  Simulator-Antworten bekommen keinen (M-11, G-02).
- **„Antwort kopieren" nimmt die Kennzeichnung mit** – Hinweissatz und
  Prüf-Link im Text, `data-ai-*` im HTML (M-10).
- **Kontingent, Limit und Wartezeit** erscheinen als solche statt als
  „Backend nicht erreichbar" (H-03).
- Das Rate-Limit zählt die letzten 60 Sekunden statt einer Kalenderminute
  (M-04).
- Eine gestreamte Antwort erscheint nicht mehr doppelt (G-02).
- Das Token für den Tutor hinterlässt keine Notiz in der schon geschlossenen
  Sitzung (G-03).
- LiteRAG bekommt die Frage der Person gesondert (`user_question`) und sucht
  nicht mehr mit dem Schutzrahmen (H-01).

### Geändert

- **Barrierefreiheit:** Ein offenes Panel hält den Fokus über die
  Core-Fokusfalle und ist im Block-Drawer per Tastatur bedienbar; eine
  gestreamte Antwort wird einmal angesagt; Grounding-Badge 4,9:1; der
  Panelkopf ist kein banner-Landmark mehr (H-13).
- `token_provider::revoke_for_user()` für „Alle meine Daten löschen" (M-09).
- Die Einstellung „Antworten fortlaufend anzeigen" sagt, dass sie mit LiteRAG
  nicht wirkt (N-03).
- Datenschutz: Provider um die Nutzungszähler ergänzt, die beim Aufräumen
  mit gelöscht werden (H-06).

## [1.1.0] – 2026-09-28

### Geändert

- **Kursmenge kappen statt weglassen, und den Kurs vom Suchraum trennen.**
  `course_id` nennt wieder genau einen Kurs, die Suchmenge reist in
  `search_course_ids` (brechende Vertragsänderung, siehe
  `docs/rag_server_spec.md`). Wer in mehr Kursen eingeschrieben ist als die
  Grenze erlaubt, bekommt eine gekürzte Liste nach letztem Zugriff statt
  keiner; `STATE_OVERFLOW` fällt weg.
