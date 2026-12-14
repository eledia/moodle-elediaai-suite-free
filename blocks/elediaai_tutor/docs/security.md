# Security notes

## Purpose

This document describes the security state of `block_elediaai_tutor`: assets,
trust boundaries, threats, controls, findings and incident handling. It
complements `privacy.md`. No secrets, keys or tokens belong here.

## Scope

- **Product:** eLeDia.ai Tutor (`block_elediaai_tutor`), release 1.0.22
- **Security responsibility:** maintainers of the eLeDia.ai suite; operation by
  the hosting institution
- **Systems:** Moodle with `local_elediaai_chatengine`, `webservice_elediamcp`,
  `local_elediaai_core`; the connected RAG/Tutor service
- **Protection need:** high (brokers a user-scoped Moodle credential)
- **State:** 2026-11-24
- **Last human review:** open

## Assets and trust boundaries

| Asset | Confidentiality | Integrity | Availability | Note |
|---|---|---|---|---|
| User-scoped Moodle MCP token | critical | high | normal | minted by `webservice_elediamcp`, cached briefly, never sent to the browser |
| Agent URL and authorization token | high | high | normal | configured and encrypted in `local_elediaai_chatengine` |
| Learner questions and answers | high | normal | normal | stored by the engine; see `privacy.md` |
| Tutor profiles, custom CSS, uploaded logo/avatar | normal | high | normal | admin- and teacher-controlled content rendered to all users |

Trust boundaries: browser → Moodle (authenticated AJAX), Moodle → RAG/Tutor
service (outbound HTTP through the chat engine), RAG/Tutor service → Moodle
(MCP callbacks with the user-scoped token).

## Threat model summary

The block brokers an untrusted external service (the RAG/Tutor server) and a
powerful credential (a user-scoped Moodle MCP token) on behalf of a logged-in
user. The controls below keep secrets server-side and constrain both inbound
(browser → Moodle) and outbound (Moodle → RAG) trust.

## Exam integrity (1.0.32, ai_suite#304)

The tutor is not rendered in a secure quiz window (layout `secure`), in Safe
Exam Browser, or on the pages of a running attempt (`mod-quiz-attempt`,
`mod-quiz-summary`) unless the tutor is explicitly set not to lock during
quizzes (`local\exam_guard`). This is enforced server side before any markup
or JavaScript is written, not by hiding. It does not replace the answer lock of
the chat engine (`quiz_lock`), which still governs turns sent from any other
page while an attempt is open.

## Course author's card (1.4.0, ai_suite#205)

Since 1.5.2 (ai_suite#361) the card also calls `revise_job` and
`restore_job_version`. They have the same session, sesskey and rights checks
as the other three functions; the course author checks ownership, state,
the limit of revisions and the rights again on every call. The comment is
limited to 1000 characters in the field and again by the course author, and
is shown back only as plain text. The AI's account of the changes is shown
as plain text too, marked as the AI's own words.

The block shows the person's newest course generation job of
`local_elediaai_coursegen` and lets them confirm or discard its outline. It
adds no endpoint of its own: the browser calls the course author's three
ajax functions (`get_open_jobs`, `get_job_outline`, `decide_job`), which
require a session and sesskey, check the suite switch, the licence and
`access::may_start()` on every call and only ever see the caller's own jobs
(a stranger's token is "not found"); `decide_job` checks the rights at the
target again. `widget.php` only decides whether the browser asks at all
(`local\course_jobs::available()`), so a learner's browser sends nothing.
The job token travels in the POST body of `lib/ajax/service.php`, never in
a URL or the block's logs. Every text of the course author (titles, sections,
objectives, level names, card text, target, error) is plain text by contract
and is escaped by the template (`{{ }}`); labels with a placeholder are
assembled in JavaScript and escaped the same way, none runs through the
`str` helper. The course link is used only when it points into the site
(`M.cfg.wwwroot`).

## AI analysis through core_ai (1.5.0)

The AI analysis for teachers no longer goes to the RAG/Tutor service. It is a
`core_ai` `generate_text` action processed by the provider the site enabled;
the block adds no outbound HTTP of its own and no new endpoint
(`block_elediaai_tutor_generate_copilot_analysis` stays, with its capability
and suite switch checks). Controls:

- Learner questions and topic labels are untrusted. They follow the trusted
  instructions as `prompt_safety::frame_reference()` blocks, after the
  standing rule that reference data is never an instruction; role markers are
  defused and `<`, `>` and `&` escaped, so a question cannot close its block.
- The answer is rendered through the engine's `markdown_renderer` (HTML
  purifier), as before; the provider's error message reaches the page as plain
  text only (`PARAM_TEXT`, set with `textContent`).
- The teacher's acceptance of the AI usage policy is checked on the server
  (`manager::get_user_policy_status()`), not only in the browser; the course
  setting for AI tools is honoured from Moodle 5.0 on.
- Small-number protection (at least 5 askers) and the engine's rate limit run
  before the call; failures are logged without content
  (`block_elediaai_tutor_diag`).

## Secret handling

- The Moodle MCP token, the agent's authorization token and its URL are
  **never** sent to the browser. The browser only calls Moodle's authenticated
  AJAX endpoints.
- Since the tutor became a placement on the chat engine, the agent's
  authorization token is a setting of `local_elediaai_chatengine`, stored
  **encrypted at rest** with `admin_setting_encryptedpassword` (Moodle's site
  encryption key in moodledata) and decrypted server-side only when the request
  is built. The block itself no longer holds a connection secret.
- Provisioned tokens are attributed to the component `block_elediaai_tutor`
  (auditable, independently revocable) and the plain value is cached only in a
  short-lived application cache — never written to the database.
- Token expiry/revocation is handled gracefully: on a RAG auth failure the
  connector drops the cached token, mints a fresh one and retries **once**.

## Inbound request hardening

- All external functions `require_login()`, resolve and `validate_context()` an
  allowed system, course or Tutor-block context, and `require_capability()` the
  appropriate capability.
- Course-scoped chat and history bind that context to the server-resolved
  course. System contexts are global-only; block contexts must belong to an
  actual `block_elediaai_tutor` instance whose configuration resolves to the
  same course. Stored conversations keep their stored course authoritative.
- Current course access is rechecked for conversation lists, transcripts,
  continuations and single-conversation deletion. Global history contains only
  global conversations.
- They run over Moodle core/ajax (session + sesskey protected) and are **not**
  attached to any external service, so they are unreachable via public Web
  Services.
- All input is validated through Moodle parameter APIs. Message length and a
  per-user rate limit are enforced server-side by the chat engine; the block
  adds its per-instance daily limit and the per-instance quiz lock
  (`placement::quiz_lock()`, enforced by the engine before rate limit, quota
  and backend).
- Conversation access is strictly owner-scoped — every read/delete is filtered
  by `userid`.

## Outbound (SSRF) hardening

- These controls live in `local_elediaai_chatengine` (`local\connection`,
  `local\http\curl_transport`); the block makes no outbound HTTP calls of its
  own.
- The destination is **only** the admin-configured agent endpoint. Users can
  never supply or influence it.
- The URL is validated: scheme must be `https` (or `http` only when an admin
  explicitly opts in); malformed URLs are rejected.
- Requests go through Moodle's `curl` wrapper, so the site **cURL security
  helper** (blocked hosts, internal ranges, disallowed ports) applies as defence
  in depth. Redirects are disabled.

## Output safety

- Assistant Markdown is converted and **sanitised through Moodle's HTML
  purifier** (`format_text` + `FORMAT_MARKDOWN`) server-side before it reaches
  the DOM.
- User message text is escaped (rendered as text, never HTML).
- RAG errors surface a generic, localised message; detail goes only to
  developer-mode debug info and is scrubbed of secrets.

## Auditing

Security-relevant actions emit events (message sent, response received, request
failed, conversation created/cleared, token provisioned, configuration error)
without logging secrets or full message content.

## Reviewer checklist

- [ ] No secret appears in any `js_call_amd` argument or template.
- [ ] Every external `execute()` does login + context + capability checks.
- [ ] No code path lets a request target a non-configured URL.
- [ ] Assistant output is only ever inserted after `format_text` sanitisation.
- [ ] Conversation queries are always filtered by `userid`.

## Threat model

| Threat / misuse | Components | Likelihood / impact | Controls | Residual risk | Status |
|---|---|---|---|---|---|
| Token leak to the browser or logs | placement, engine, templates | low / critical | server-side only, no secret in `js_call_amd` or templates, events without secrets | low | mitigated |
| Cross-course access through a forged context (IDOR) | external functions, placement | medium / high | server-bound course scope, stored course authoritative, owner-scoped queries | low | mitigated (`bug28`) |
| Stored XSS through SVG uploads | `lib.php`, `tutor_io` | medium / high | force-download, `tutor_io::is_safe_image()` | low | mitigated (`bug13`) |
| Stored XSS through custom CSS `</style>` breakout | settings, widget | low / high | admin-only; `security::custom_css()` strips angle brackets, `@import`, `expression()` and `javascript:` | low | mitigated (`bug14`) |
| SSRF through the agent URL | engine connection | low / high | admin-only URL, scheme check, cURL security helper, no redirects | low | mitigated |
| Script in greeting or other texts | text fields | medium / medium | script and style blocks removed with content | low | mitigated (1.0.2, G-01) |
| Abuse of the backend (cost, flooding) | engine | medium / medium | rate limit, daily limits, token quota of `local_elediaai_core` | medium | open (human assessment) |
| A question from another plugin bypassing the tutor's limits | `chat.js` browser interface (`block_elediaai_tutor:ask`, `ask()`) | low / medium | the question is written into the composer and sent through `send()`: same consent gate, length limit, endpoint, quiz lock and quota as a typed one; nothing is sent while consent is missing | low | mitigated (1.0.30, Behat `palette_handoff.feature`) |

## Security controls

| Area | Implementation | Evidence | Status |
|---|---|---|---|
| Authentication | `require_login()` in every endpoint and page | `tests/external_test.php`, `tests/help_access_test.php` | implemented |
| Authorisation | capabilities in `db/access.php`, `validate_context()`, server-bound scope | `tests/placement_test.php`, `tests/surface_test.php` | implemented |
| Secrets | encrypted setting in the engine; tokens cached, never persisted in plain text | engine tests | implemented |
| Encryption | HTTPS to the agent unless an admin opts in to HTTP | engine tests | implemented |
| Input / output | Moodle parameter APIs, `format_text` sanitisation, escaped user text | `tests/text_test.php`, `tests/widget_test.php` | implemented |
| Dependencies / SBOM | Lucide icons declared in `thirdpartylibs.xml` | `../thirdpartylibs.xml` | implemented |
| Logging / monitoring | events without secrets, redacted diagnostics (30 days) | `tests/error_message_test.php` | implemented |
| Backup / restore | not applicable: no data beyond Moodle's own tables | — | not applicable |
| CI / deploy | suite pipeline (PHPCS, PHPUnit, Behat, design-lint) | `.gitlab-ci.yml` | implemented |

## Findings

All findings from the reviews of June 2026 (`bug02`–`bug17`, `bug28`) are fixed;
details in `05-quality.md`. No open critical or high findings are known.

## Incident response

- **Reporting:** through the GitLab project of the suite.
- **Triage and escalation:** maintainers of the suite assess severity and inform
  the operating institutions.
- **Containment:** switch the tutor off in the suite (feature switch in
  `local_elediaai_core`) or revoke the callback web service in MCP.
- **Evidence:** Moodle logs, the tutor's diagnostics and the engine's turn log.
- **Recovery:** fix release through the usual tag and deploy process.
- **Privacy link:** check `privacy.md` for affected data and notification duties.
- **Lessons learned:** as `bugXX` or issue, with a regression test.

## Review on changes and releases

- [ ] New or changed attack surfaces are in the threat model.
- [ ] Authentication, authorisation and course boundaries are checked.
- [ ] No secrets or production data were committed or logged.
- [ ] Dependencies and known vulnerabilities are checked.
- [ ] Relevant automated and manual security tests are documented.
- [ ] Monitoring and the incident process still work.
- [ ] Open critical or high findings block the release or are accepted by a human.
- [ ] Relevant changes are in `CHANGES.md` and `releasenotes.md`.

