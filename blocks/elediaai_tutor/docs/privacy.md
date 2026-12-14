# Privacy documentation

## Purpose

This document describes how `block_elediaai_tutor` handles personal data: data
flows, purposes, recipients, retention, deletion and open questions. It records
verifiable technical facts. Legal assessments, approvals and the choice of legal
basis remain with the responsible person or the data protection officer.

The block implements the Moodle Privacy API
(`\block_elediaai_tutor\privacy\provider`).

## Scope

- **Product:** eLeDia.ai Tutor (`block_elediaai_tutor`), release 1.0.22
- **Controller:** the institution operating the Moodle site
- **Privacy contact:** set by the operating institution
- **Systems:** Moodle (block, `local_elediaai_chatengine`,
  `local_elediaai_core`, `webservice_elediamcp`) and the connected RAG/Tutor
  service
- **State:** 2026-11-24
- **Last human review:** open (see open questions)

## Data inventory

| Processing | Data subjects | Data categories | Purpose | Legal basis | Source | Recipient | Storage | Retention / deletion |
|---|---|---|---|---|---|---|---|---|
| Chat turn | learners, teachers | message text, course id, conversation id, user identity (user-scoped token) | answer the question | to be decided by the controller | chat panel | RAG/Tutor service (external location `rag_server`) | service, per its own policy; turns in `local_elediaai_chatengine` | engine: retention setting and privacy provider; service: own policy, remote deletion best effort |
| Confirmation on first use (only when switched on) | users | `userid`, `timecreated` | documented acknowledgement of the guidelines | to be decided by the controller | privacy panel | none | `block_elediaai_tutor_consent` | until self-deletion, account deletion or privacy erasure |
| Admin diagnostics | users with failed turns | `userid`, `courseid`, `contextid`, `phase`, `errorcode`, short `detail` | troubleshooting | to be decided by the controller | failed tutor call | administrators | `block_elediaai_tutor_diag` | pruned after 30 days; erased with the user's data |
| Long-term memory preference | users | yes/no | gate for the optional long-term memory | consent (voluntary, off by default, revocable) | privacy panel | RAG/Tutor service (as `ltm_enabled`) | user preference `block_elediaai_tutor_ltm_enabled` | until changed, self-deletion or account deletion |
| Long-term memory view | users | memories and session notes held by the service | let users see what is remembered | as for the memory itself | RAG/Tutor service (`tutor_get_memory`) | the user's browser | not stored in Moodle | not applicable |
| Nightly topic assignment | learners (pseudonymous) | question texts, course name and language, existing labels with examples | topic statistics for teachers | to be decided by the controller | `local_elediaai_core_turn` | RAG/Tutor service | labels in `local_elediaai_core_turn` | service must not retain batches |
| Usage measurement (task33, task44, task47, task48) | users (pseudonymous) | action (opening the tutor, suggested question, source, answer style, action at an answer, fixed follow-up question, feedback given, "Explain this to me", conversation exported), optional short value (answer style, kind of action, helpful/unhelpful or `cut` for shortened marked text), course, block instance, day, salted pseudonym `askerkey` — no user id, no name, no time of day | tutor metrics for administrators (feat12) | to be decided by the controller | chat panel | administrators, only as aggregate counts with small-number protection (at least 5 persons) | `block_elediaai_tutor_usage` | same retention as the core turn log (`local_elediaai_core/turn_retentiondays`, default 90 days; daily task `prune_usage`); not exported or erased per person |
| Feedback on answers (task45) | users | `userid`, course, context, block instance, conversation and answer (engine message id), rating (helpful / not helpful), optional reason from a fixed list (wrong, unclear, does not fit the question, source missing or wrong, other — no free text), `timecreated`, `timemodified` | let learners say whether an answer helped; course aggregates for teachers (feat18) | to be decided by the controller | chat panel | the person; teachers and administrators only as aggregate counts without names, with small-number protection (at least 5 persons); since 1.3.0 the RAG/Tutor service (`tutor_feedback`: conversation id, request id of the answer, rating, reason) | `block_elediaai_tutor_feedback` | same retention as the core turn log (daily task `prune_usage`); deleted with the conversation, by self-deletion, account deletion and privacy erasure; exported per context |
| Proactive hints of the pilot (task58, task59) | users who received a hint | `userid`, course, tutor block instance, occasion (`deadline_approaching`, `unanswered_forum`), object (course module or discussion id), `timecreated`, `clicked` — no message text | the voluntary pilot of proactive hints (feat16): never the same hint twice, weekly limits, counts per occasion for teachers | to be decided by the controller (pilot opt-in by the site and per course; the person can turn the hints off) | scheduled task `send_nudges`, link `open.php` | the person (as Moodle notification); teachers only as counts per occasion without names, with small-number protection (at least 5 persons) | `block_elediaai_tutor_nudgelog`; the notification itself in core_message | kept while the pilot runs (no automatic pruning yet); erased by self-deletion, account deletion and privacy erasure; exported per course context |
| AI analysis of the questions (formerly “Copilot”) | learners (anonymised, only with at least 5 different askers in 30 days); the teacher who asks | topics and a sample of recent question texts, no names; the teacher's user id and the course context | course improvement for teachers | to be decided by the controller | `local_elediaai_core` insights | since 1.5.0 the AI provider the site set up for text generation in `core_ai` (in the suite usually `aiprovider_eledia`), no longer the RAG/Tutor service | Moodle's AI action log (`ai_action_register`, `ai_action_generate_text`: prompt and generated text under the teacher's user id); the block stores nothing | by `core_ai` and its privacy provider (export and erasure per user); the provider: its own policy |

No passwords, tokens, keys or full personal example data belong in this
document.

## Stored locally in Moodle

The **conversation is not the block's**. It lives in
`local_elediaai_chatengine`, together with every other chat surface in the
suite, and that plugin's privacy provider reports, exports and erases it. The
block deliberately does not name it a second time: two providers over the same
rows would export the same turns twice and let one erase report success while
the other still held the data.

> **Note on scope:** the shared store keeps the turns themselves, not just a
> pointer. That is deliberate — a learner reopening a conversation must not
> depend on an external service being reachable. A stateful backend keeps its
> own transcript as well, addressed through an opaque conversation id.

What the block still holds itself:

- `block_elediaai_tutor_consent` — the confirmations on first use, only when
  that is switched on
- `block_elediaai_tutor_diag` — short, redacted admin diagnostics
- the long-term memory preference (a user preference)
- `block_elediaai_tutor_feedback` — the person's feedback on single answers
- `block_elediaai_tutor_nudgelog` — which proactive hint of the pilot went to
  whom and when, and whether its link was followed (course context)
  (since task45, see below)

All of it is **exported** and **deleted** by the block's privacy provider for
subject access and erasure requests: the first three scoped to the system
context, the feedback in the context of its conversation (course or system).

## Privacy guidelines: provided, not acknowledged

The privacy guidelines fulfil the information duty of Art. 13 GDPR. They are
**provided**, always one click away (the shield in the chat header, under the
dashboard greeting and in the conversation footer), and by default
are **not confirmed**: no checkbox, no button, no gate before the first turn
(ai_suite#203).

Up to 1.0.12 the tutor asked every user to confirm the guidelines before the
first chat turn ("Agree and start"). Since 1.0.13 that is an admin setting,
**Require confirmation on first use** (`requireacknowledgement`), and it is
**off by default**: the GDPR does not ask for a confirmation, a confirmation in
front of the chat can be mistaken for a consent the processing does not rest
on, and a ticked box proves nothing the institution needs. Some institutions
still want a documented acknowledgement, for instance of usage rules or AI
transparency notes; they switch it on. Then:

- the panel asks for the confirmation ("Confirm and start") before the first
  turn, and the placement refuses a turn without one, server-side;
- the confirmation is documented in `block_elediaai_tutor_consent` (one row
  per user: `userid`, `timecreated`) plus the
  `\block_elediaai_tutor\event\consent_given` event;
- it is exported and erased like the rest; after "Delete all my tutor data"
  the user is asked again.

Rows already stored from earlier versions stay and are used again when the
setting is switched on.

The guidelines text shown can be replaced with institution-specific content via
the **Privacy guidelines text** admin setting (the memory opt-in and deletion
controls always remain).

The **long-term memory** opt-in is unaffected: that one is a real consent,
voluntary, off by default and revocable.

## Sent to the external RAG server

Declared as an external location (`rag_server`): your user identity (via a
user-scoped token), your message text, the course context (when provided), and
the conversation id. Since 1.3.0 also your rating of an answer (helpful, not
helpful, taken back) and the reason you picked, with the request id of the
answer (see “Feedback on answers”). The RAG server stores and retains the full conversation
according to **its own** policy — document that policy separately for your data
processing records.

## MCP token metadata

The user-scoped Moodle MCP token's own metadata is owned by
`webservice_elediamcp` and is exported/erased by *that* plugin's privacy
provider. The token secret is never persisted by either plugin.

## Question analytics

Earlier releases kept opt-in question analytics in `block_elediaai_tutor_qlog`.
That table is dropped on upgrade. The question statistics now come from the
suite-wide turn store `local_elediaai_core_turn`, which records the asker only
as a pseudonymous key; it is declared, exported and erased by the privacy
provider of `local_elediaai_core`. How long those records are kept is the
core's setting `local_elediaai_core/turn_retentiondays` (default 90 days,
deleted by the core's task `prune_turns`). The tutor has no retention of its
own: the former setting "Question analytics retention (days)"
(`analyticsretentiondays`, default 180) was never read by any code and was
removed in 1.0.23 (ai_suite#251). Its upgrade step hands the tutor value to
the core only if it is positive, not 180 and shorter than the core's current
retention (a missing core value counts as 90, 0 as indefinite), so a shorter
period an administrator chose there takes effect. A longer period is never
handed over.

When the backend offers topic assignment (for the RAG agent: the chat engine
setting **Regroup questions nightly**, off by default), a nightly task
sends logged question texts that have no topic yet (without user identities)
to the RAG server to assign their topic labels; with the optional 14-day full
run, all question texts of the last 30 days. Each call also carries the course
name and language and, per existing label, its count and up to three example
question texts of the same course. This transmits no new data category —
the same question texts already transited the same processor at chat time —
and the server must not retain the batches beyond processing (see the RAG
server specification of `local_elediaai_chatengine`, section A.6).

## Usage measurement (since task33)

**Purpose.** The tutor counts these actions beside asking: opening the tutor,
taking a suggested question, following a source out of an answer, choosing
an answer style and, since task44, an action at an answer (“Copy”,
“Simpler”, “More detail”, “Example”, “Quiz me on this”, “Answer again”),
a fixed follow-up question and, since task45, a given feedback (value
helpful/unhelpful; the feedback itself is described below). Since 1.2.0 it
also counts "Explain this to me" (task47), a conversation export (task48),
the start, early end and completion of a learning flow (task55, task57;
value: the flow, quiz or hints), the first click on the link of a proactive
hint (task59; value: the occasion) and a suggested question chosen on the
block card (`cardquestion`, task60; no value — neither the question nor its
text is stored). The counts feed the tutor metrics (feat12), which tell
administrators whether these offers are used at all — a baseline before the
interface changes.

**What is stored.** One row per action in `block_elediaai_tutor_usage`: the
action, an optional short value (only the chosen answer style, the kind
of an answer action, the flow or the occasion of a hint; never free text, never the text of a follow-up and
never the text marked for "Explain this to me"), the course, the block instance, the **day** (midnight, server time; no
time of day) and the salted pseudonym `askerkey`. There is **no user id and no
name**. The pseudonym is the one of the suite core
(`\local_elediaai_core\local\pseudonym::for_user()`, `sha256(userid | site
salt)`), the same key the core's turn log uses; it is never displayed, no
surface and no tool resolves it, and the salt never leaves the server. It
exists so the metrics can count *different persons* — for the small-number
protection — without naming any.

**Who sees it.** Nobody sees rows. The metrics view (`metrics.php`, capability
`block/elediaai_tutor:viewmetrics`, managers at site level) shows counts only, and only
when at least **5 different persons** acted in the selected period (q16);
below that it shows no course values.

**Retention.** The same period as the core turn log
(`local_elediaai_core/turn_retentiondays`, default 90 days, 0 = keep), so the
metrics from both sources cover the same time. The daily task
`\block_elediaai_tutor\task\prune_usage` deletes older rows.

**Rights.** The counts are not exported and not erased per person — neither
on a privacy request nor when an account is deleted — because no row names a
person and nobody can attribute a click to one in Moodle's interface or data
(feat12.AC04). They are declared in the privacy provider's metadata
(`privacy:metadata:block_elediaai_tutor_usage`).

## Exporting a conversation (since task48)

"Export conversation" in the menu "More actions" downloads the open
conversation as a Markdown file to the person's own device. It is built from
what is already stored (no new AI request) and only for the person's own
conversation in the tutor (`export.php`, checked against the owner and the
placement). The file holds the questions and answers with their dates, each
answer's origin and sources (title and address) and the notice that the
answers are AI-generated. Nothing new is stored; the usage measurement counts
only that a conversation was exported.

## "Explain this to me" (since task47)

Text a person marks on a page and hands to the tutor with "Explain this to
me" becomes an ordinary question in their name ("Explain this to me:
\"…\""): it goes through the same consent gate, limits and endpoint as a
typed question and is stored and deleted with the conversation like one.
Nothing is sent before the person chooses the action; where the site asks
for the privacy acknowledgement first, the question waits in the field. The
usage measurement counts only that the action was used.

## Feedback on answers (since task45)

**Purpose.** Under every answer a person can say “Helpful” or “Not helpful”
and, with “Not helpful”, choose one reason from a fixed list (wrong, unclear,
does not fit the question, source missing or wrong, other). There is no free
text. The feedback tells teachers, in aggregate, where the tutor falls short
(feat18, teachers' “AI analysis”).

**What is stored.** One row per person and answer in
`block_elediaai_tutor_feedback`: the user id, the course, the context of the
conversation, the block instance, the conversation and the answer (the chat
engine's message id), the rating, the optional reason and two timestamps.
It is personal on purpose: one feedback per person and answer, changing and
taking it back, export and erasure need it. The text of the answer is not
copied; it stays in the chat engine's conversation store.

**Who sees it.** The person sees their own feedback under the answer.
Teachers and administrators see counts only (feedback given, share
helpful, reasons), never names or single rows, and only when at least
**5 different persons** used the tutor in the selected period (q16, the same
small-number protection as the usage measurement).

**Retention.** The same period as the core turn log
(`local_elediaai_core/turn_retentiondays`, default 90 days; the daily task
`prune_usage` deletes older rows). Deleting a conversation deletes the
feedback on its answers.

**Rights.** Exported per context with the answer's message id, date, rating
and reason; erased by the privacy provider per person and context, by
“Delete all my tutor data” (`deletion_service`) and when the account is
deleted (`observer::user_deleted`, through the same service). Declared in the
metadata as `privacy:metadata:block_elediaai_tutor_feedback`. Each given
feedback is additionally counted, without the person, by the usage
measurement (`feedback`, value helpful/unhelpful).

**Passed to the agent (since 1.3.0, ai_suite#192).** After it is stored here,
every change (given, changed, reason picked, taken back) is passed to the
RAG/Tutor service with the tool `tutor_feedback`: the conversation id, the
request id of the answer (`requestid` in the chat engine, sent with the
question as `X-Request-ID`), the rating (1, -1, 0) and, with “Not helpful”,
the reason. The service attaches it to its trace of that answer. Nothing is
sent for answers stored before chat engine 1.9.0 (they have no request id),
without a conversation id, or with the engine setting `enabletool_feedback`
off. A failure is logged (`rag_request_failed`, reason `feedback`) and not
shown; the rating in Moodle stays. What the service keeps goes with
`tutor_delete_conversation` and `tutor_delete_user_data`. Declared in the
external location `rag_server` (`rating`, `reason`).

## Proactive hints of the pilot (since task58, task59)

**What and why.** A voluntary pilot (feat16, q14/q19): off site-wide by
default; with it on, teachers switch it on per tutor instance (off by
default). The tutor then sends learners a Moodle notification when an
assignment or quiz is due within the lead time and nothing has been
submitted, or when their own forum question has had no reply for 48 hours.
The text comes from fixed language-string templates in the person's language
— no AI, nothing from conversations, nothing leaves Moodle. Each notification
names a next step, links into the tutor (`open.php?nudge=<id>`, which puts a
prepared question into the field without sending it) and says how to turn the
hints off.

**What is stored.** `block_elediaai_tutor_nudgelog`: user id, course, tutor
instance, occasion, object (course module or discussion id), time and whether
the link was followed — no text. The notifications themselves are stored,
exported and erased by core_message (declared as subsystem link). The log
entry `nudge_sent` carries the occasion and the instance, never the text.
Following the link is counted once in the pseudonymous usage measurement
(`nudgeclick`, value: the occasion).

**Who sees it.** The person receives the notification. Teachers see on the
page "KI-Auswertung" per occasion the number of hints and of links followed,
without names, only when at least 5 different persons received hints in the
period.

**Opt-out and limits.** Everyone turns the hints off in the notification
preferences ("Hints from the tutor (pilot)"); a person who turned off every
channel is skipped and not logged. At most 3 hints per person and week over
all courses, one per course and occasion and week, never the same one twice,
only on working days within the sending window.

**Rights.** Export per course context (occasion, object, date, link
followed); erased by the privacy API per person and context, by "delete my
tutor data" and with the account.

## Log entries (since task32)

The tutor writes Moodle log entries for its turns: *message sent* (also for a
turn refused afterwards), *conversation created*, *response received* (with the
answer's origin — course material, the model's general knowledge or read out
of Moodle — and the number of sources), *conversation cleared* and, for people
who may manage the tutor, *configuration error* (at most once per person,
course and day). They live in Moodle's standard log with the acting user's id,
like every other log entry, and follow the site's log retention and the log
store's privacy provider. **No entry carries the question or the answer**: the
event classes refuse the keys `message`, `answer` and `prompt` in their data.
The block's former *MCP token provisioned* event is deprecated and no longer
written; the chat engine logs token provisioning itself.

## Usage counters (daily quota)

Daily message counters moved to the engine with the conversation
(`local_elediaai_chateng_usage`) — one row per user per day (`userid`,
`daykey`, `messagecount`), incremented on each successful chat turn and used
only to enforce the admin-configured daily message limit. Exported and deleted
by the privacy provider, erased by regular Moodle account deletion, pruned
after 60 days by the daily task, and removed by the explicit self-service
"Delete all my tutor data" control as part of complete erasure.

## User preferences

One user preference is stored: `block_elediaai_tutor_ltm_enabled` — the explicit
opt-in to the optional long-term memory feature. It defaults to **off**, is only
ever changed by the user themselves (audited via the *long-term memory
preference changed* event), and is declared and exported through the Privacy
API. If the configured backend supports long-term memory, the current
preference is sent as a per-request gate and existing memory is included in
external user-data deletion. Moodle stores the preference, but not the memory
content itself. When learners open the memory view (#238), Moodle reads the
content back from the backend (`tutor_get_memory`, with the learner's own
token), shows it in the browser and keeps nothing of it.

## In-product privacy controls

The chat header has a **Privacy guidelines** button that shows learners an AI
accuracy warning, what is sent and stored, the long-term memory opt-in, and a
**Delete all my tutor data** action. While the chat engine offers long-term
memory, the panel also shows what the tutor has remembered (memories by
category and one note per conversation), and switching memory off asks for
confirmation first, because the backend erases the memory at once and for
good; the confirmation links to that view. Deletion removes local conversation
metadata, question analytics, usage counters, diagnostics, the LTM preference
and, if stored, the confirmation on first use.
When the admin has configured a RAG delete tool, deletion is propagated to the
external server too; unsupported or failed external deletion is reported
separately and never blocks the local erase. Every request is recorded via the
*tutor data deletion requested* event with per-storage counters.

Moodle's administrator-driven Privacy API erasure paths use the same remote
deletion service. This applies to a single approved user, a batch, and
system-context deletion. Remote deletion remains best-effort so a RAG outage
cannot block erasure of the local Moodle records.

Regular Moodle account deletion uses the same complete service. The
`before_user_deleted` hook requests external erasure while the user-scoped MCP
token is still valid and removes all local stores. The later `user_deleted`
observer repeats the complete local cleanup only as a fallback if the pre-hook
did not finish. Connector and backend failures are logged in developer mode but
never block Moodle from deleting the account or the plugin from erasing its
local records.

## Questions handed over from the line (since 1.0.30)

The line of the AI Suite (`local_elediaai_core`, Ctrl+K) can hand a typed
question to the tutor on the page (`block_elediaai_tutor:ask`). The question
is written into the tutor's input field and sent the normal way. Nothing new
is collected or stored: the turn is processed, stored and deleted exactly
like one typed into the tutor, and a required privacy confirmation still
holds it back. The line itself sends nothing to the tutor's backend.

## The course author's card (since 1.4.0, ai_suite#205)

Since 1.5.2 the person can comment on the outline. The comment is sent to the
AI Course Author, which keeps it with the job and passes it on to the AI
provider; the block does not store it. The unsent draft of a comment stays in
the page's memory only and is gone when the page is closed.

For persons who may start a course generation, the tutor shows their newest
job of the AI Course Author (`local_elediaai_coursegen`) and lets them
confirm or discard the outline. The block stores nothing new and sends
nothing to the tutor's backend: it reads and decides through the course
author's own functions, which handle only the person's own jobs; the job
data stay with the course author and its privacy provider. Two small traces
stay in the browser session: whether the person may start a course
generation (a yes/no in the Moodle session, at most ten minutes old) and the
tokens of finished jobs whose notice the person closed (`sessionStorage`,
at most 20, gone with the tab). Neither leaves the device or the session.

## AI analysis of the questions (since 1.5.0 through core_ai)

The AI analysis on the page “AI analysis” is generated through Moodle's AI
subsystem (`core_ai`, action `generate_text`) by the AI provider the site has
set up and enabled for text generation, not by the RAG/Tutor service. Sent
are the instructions, the course's topics with their counts, a sample of up
to 40 recent learner questions of the last 30 days (each cut to 200
characters) and, since 1.5.1, the names of the course's sections and
activities visible to the teacher (at most 40, names only, no content), never
names, user ids or pseudonyms of learners. The request is
made on behalf of the teacher, so the provider and Moodle see the teacher's
user id and the course context.

Moodle itself records each request in its AI action log: `ai_action_register`
(user, context, provider, time, success) and `ai_action_generate_text`
(prompt and generated text). These tables belong to `core_ai`; its privacy
provider exports and erases them per user, the block declares the link
(`privacy:metadata:core_ai`). Moodle does not delete these records on a
schedule; that is part of the site's own retention decisions. Because the
prompt contains learner questions, the log holds question texts under the
teacher's user id, not under the learners'.

Before anything is sent, the analysis requires the teacher's acceptance of the
site's AI usage policy (Moodle's own dialogue) and at least 5 different persons
who asked in the period, the same small-number protection as on the page.
The analysis does not consume the suite's daily message quota.

Since 1.5.1 the result is marked as AI output. With `local_aitransparency`
installed, the block creates a provenance record for it (component, action,
provider, model, the teacher's user id, the course context, a SHA-256 hash of
the text; no text). That record belongs to `local_aitransparency`, which
declares, exports, erases and anonymises it under its own retention setting.

## Data subject rights and transparency

| Requirement | Implementation | Responsible | Evidence | Status |
|---|---|---|---|---|
| Access | Privacy API export of consent, diagnostics and preference; turns by the engine's provider | plugin | `tests/privacy_provider_test.php` | implemented |
| Rectification | memories are corrected through the conversation; no other editable personal data | plugin / service | `feat08` | implemented |
| Erasure | self-service "Delete all my tutor data", Privacy API erasure, account deletion hook; remote deletion best effort | plugin | `tests/deletion_service_test.php`, `tests/privacy_provider_test.php` | implemented |
| Restriction | not applicable: no processing beyond what the user starts | — | — | not applicable |
| Data portability | Privacy API export | plugin | `tests/privacy_provider_test.php` | implemented |
| Objection / withdrawal | long-term memory can be switched off at any time; switching off erases it at the service | plugin / service | `tests/ltm_test.php` | implemented |
| Privacy notice | privacy guidelines one click away; institution text via setting | institution | `feat04` | implemented |

## Risks and data protection impact assessment

| Risk / processing | Likelihood / impact | Measures | DPIA required? | Responsible | Status |
|---|---|---|---|---|---|
| External service keeps transcripts beyond Moodle's control | depends on the service | external location declared; remote deletion tools; document the service's policy in the records of processing | to be decided | controller | open |
| Long-term memory profiles learners | medium | opt-in, off by default, view and erase at any time | to be decided | controller | open |

## Open questions and decisions

| Question / decision | Reference | Decider | Due | Status |
|---|---|---|---|---|
| Legal basis per processing (column "to be decided") | `feat01`, `feat04` | controller / DPO | — | open |
| First human review of this document after the DevFlow adoption | `q04` in `04-tasks.md` | product owner | — | open |

## Review on changes and releases

- [ ] New or changed processing is listed in the data inventory.
- [ ] Privacy notices and consents are updated where needed.
- [ ] Processors and international transfers are checked.
- [ ] Erasure, export and access paths still work.
- [ ] Logs, telemetry and test data contain no unnecessary personal data.
- [ ] Open privacy risks are documented and assessed by a human.
- [ ] Relevant changes are in `CHANGES.md` and `releasenotes.md`.

**Release 1.2.0 (2026-12-01), wave 5:** The block card (task60) stores
nothing new beside the counter `cardquestion` above; the question chosen on
the card is sent like a typed one and stored only by the chat engine as part
of the conversation. "Exactly one way in" (task61) and the launcher position
process no data. The site setting `mobileherohome` (task62) is configuration
without personal data; the app page applies login, enrolment and capabilities
as before. The chat engine fix 1.7.4 changes only scrolling in the browser.
No new table, no new external transfer, provider metadata unchanged.
