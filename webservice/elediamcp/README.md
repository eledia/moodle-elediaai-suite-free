<p align="center">
  <a href="https://eledia.de" title="eLeDia GmbH — eLearning im Dialog">
    <img src="https://eledia.de/wp-content/uploads/2025/01/cropped-eLeDia_Logo-300x112.png"
         alt="eLeDia GmbH — eLearning im Dialog"
         width="220" height="82">
  </a>
</p>

<h1 align="center">Moodle MCP Web Service</h1>

<p align="center">
  <strong>Moodle plugin · <code>webservice_elediamcp</code></strong>
  <br>
  <em>An AI-native integration layer for Moodle: the Model Context Protocol (MCP)<br>
  exposed as a curated, LLM-friendly tool surface on top of Moodle's web services —<br>
  every call honouring the existing Moodle permission model.</em>
</p>

<p align="center">
  <a href="https://moodle.org"><img alt="Moodle 4.5+ / 5.x" src="https://img.shields.io/badge/Moodle-4.5%2B%20%E2%80%A2%205.x-003366?logo=moodle&logoColor=white"></a>
  <a href="https://www.php.net"><img alt="PHP 8.1+" src="https://img.shields.io/badge/PHP-8.1%2B-0066b3?logo=php&logoColor=white"></a>
  <img alt="Maturity: Stable" src="https://img.shields.io/badge/Maturity-Stable%20%C2%B7%20v1.8.2-00834a">
  <img alt="MCP 2025-11-25" src="https://img.shields.io/badge/MCP-2025--11--25%20%E2%80%A2%202025--03--26-6b7280">
  <img alt="Privacy: GDPR ready" src="https://img.shields.io/badge/Privacy-GDPR%20provider-6b7280">
  <a href="LICENSE"><img alt="GPL v3+" src="https://img.shields.io/badge/License-GPL%20v3%2B-0066b3"></a>
</p>

<p align="center">
  <a href="#-quick-start">Quick start</a> ·
  <a href="#-highlights">Highlights</a> ·
  <a href="#-ai-native-tools">AI tools</a> ·
  <a href="#-security-model">Security</a> ·
  <a href="#-token-management">Token management</a> ·
  <a href="#-testing">Development</a> ·
  <a href="https://eledia.de"><strong>eledia.de</strong></a>
</p>

---

## ✨ At a glance

This plugin implements the **Model Context Protocol (MCP)** as a Moodle web service
protocol. It bridges Moodle's external-function API with MCP so that AI tutors,
agents, RAG systems and MCP-compatible clients — Claude Desktop, Cursor, Windsurf,
Langflow, the eLeDia.ai Tutor Agent — can talk to Moodle through a single, standard
interface.

Instead of exposing Moodle's full raw web-service surface, it offers a **curated set
of stable, denormalised, LLM-friendly tools** (`moodle_me`, `moodle_my_courses`,
`moodle_course_contents`, …). Every tool runs **as the authenticated user** and
enforces the same capability, enrolment and visibility checks as the equivalent
Moodle screen — it can never reach data the user could not otherwise see.

> Built and maintained by [eLeDia GmbH](https://eledia.de), Berlin.

---

## 🚀 Quick start

```bash
# 1. Drop the plugin and its required dependency local_elediaai_core into your
#    Moodle install. Moodle 5.1+ keeps plugins under public/; on Moodle 4.5 and 5.0
#    use the Moodle root instead (drop "public/" from the target paths).
git clone https://github.com/eledia/moodle-elediaai-suite-free.git /tmp/elediaai-suite-free
cp -R /tmp/elediaai-suite-free/webservice/elediamcp path/to/moodle/public/webservice/elediamcp
cp -R /tmp/elediaai-suite-free/local/elediaai_core path/to/moodle/public/local/elediaai_core

# 2. Trigger the install:
php path/to/moodle/admin/cli/upgrade.php --non-interactive
```

Then, as a site administrator:

1. **Enable web services** under *Site administration → Advanced features*.
2. **Enable the MCP protocol** under *Plugins → Web services → Manage protocols*.
3. **Open the MCP configuration** at *Plugins → Web services → Model Context Protocol*
   and select which **external service(s)** may issue MCP tokens.
4. **Create a token** — admins via the configuration page, users via
   *Preferences → MCP tokens* (requires `webservice/elediamcp:managetokens`).
5. **Connect a client** to the endpoint with an `Authorization: Bearer` header
   (see [Usage](#-usage)).

> The token page renders a ready-to-paste Claude Desktop snippet with your token
> pre-filled at creation time.

---

## 🧩 Highlights

- **AI-native tool layer** — stable, curated tools layered on top of raw Moodle
  Web Services, designed to be stable across Moodle minor releases. The free
  edition ships 16 of them (plus tools contributed by installed suite plugins);
  the optional premium add-on unlocks the full catalogue. See
  [AI-native tools](#-ai-native-tools).
- **Token management** — self-service UI for users to create, inspect metadata for,
  and revoke their own MCP tokens, plus an internal PHP API for trusted first-party
  plugins to provision and revoke user-scoped tokens. See [Token management](#-token-management).
- **MCP multi-version support** — negotiates `2025-11-25`, `2025-06-18` and
  `2025-03-26` (legacy) per the current MCP specification.
- **Streamable HTTP transport** with the full lifecycle (`initialize`,
  `notifications/initialized`, `ping`, `tools/list`, `tools/call`).
- **Canonical structured output** — matches the MCP 2025-06-18+ shape; the legacy
  `{ "result": … }` envelope is still emitted for older clients.
- **Tool annotations** — `readOnlyHint`, `destructiveHint`, `idempotentHint`,
  `openWorldHint` and `title` advertised on every tool.
- **Tool execution errors as `isError: true`** — business errors are surfaced as MCP
  tool results so LLMs can self-correct, instead of JSON-RPC errors that abort the
  conversation.
- **`tools/list` pagination** with opaque cursors.
- **MCP prompts** — `prompts/list` and `prompts/get` expose guided Suite
  workflows and hide prompts whose tools are unavailable to the token.
- **Security hardening** — Origin validation, CORS allow-list, optional query-string
  token (off by default), rate limiting, request-size limits, emergency disable.
- **OAuth Protected Resource discovery** (`/.well-known/oauth-protected-resource.php`)
  and `WWW-Authenticate` on 401 for zero-config client onboarding.
- **OAuth 2.1 Authorization Code + PKCE** (opt-in, off by default) — compliant
  MCP clients can obtain a token through a standard browser sign-in + consent
  flow, with Authorization Server Metadata and Dynamic Client Registration.
- **Comprehensive audit logging** via Moodle events (`tool_invoked`,
  `write_performed`, `context_verified`, `token_created`, `token_revoked`).
- **Service-scoped raw-function discovery** *(premium add-on)* — when raw functions
  are exposed, only the functions assigned to the authenticated external service are
  advertised.

---

## 🤔 What is MCP?

The **Model Context Protocol (MCP)** is an open protocol that standardises how
applications provide context and tools to AI assistants and Large Language Models.
This plugin bridges Moodle's web service API with MCP, allowing AI agents to interact
with Moodle through a standard interface while honouring every existing Moodle
capability check.

---

## 🗂 Requirements & compatibility

| Component | Version |
|-----------|---------|
| Moodle    | **4.5 and newer**, including 5.x (required by `local_elediaai_core`) |
| PHP       | **8.1+** |
| Required plugin | `local_elediaai_core` (eLeDia.ai Suite core) |
| Web services | Must be enabled in Moodle |

---

## 📥 Installation

1. Place the plugin folder into your Moodle installation so it resolves to
   `webservice/elediamcp` (on a Moodle 5.1+ `public/` root that is
   `public/webservice/elediamcp`). Install `local_elediaai_core` as well — it is a
   required dependency.
2. Visit **Site administration → Notifications** to complete the installation.
3. The plugin is installed as `webservice_elediamcp`.

---

## ⚙️ Configuration

### 1. Enable web services

**Site administration → Advanced features**: enable **Enable web services**.

### 2. Enable the MCP protocol

**Site administration → Plugins → Web services → Manage protocols**: enable
**Model Context Protocol**.

### 3. Configure MCP-specific settings

**Site administration → Plugins → Web services → Model Context Protocol** exposes:

| Setting | Default | Purpose |
|---|---|---|
| **MCP external services** | _(none)_ | Which external services may issue MCP tokens. Only these appear in the self-service UI and the internal API. |
| **Allowed CORS origins** | _(empty)_ | One origin per line. Empty = same-origin only. Wildcard is rejected by the form. |
| **Allow token in query string** | Off | When off (recommended), only `Authorization: Bearer` is accepted. When on, `?wstoken=` is also accepted and a `Deprecation` header is emitted. |
| **Expose raw Moodle Web Service functions** | Off | *Premium add-on only.* When off, only the curated AI-native tools are advertised. Recommended for production AI agents. Without the premium add-on the setting has no effect. |
| **Rate limit per minute / per hour** | 60 / 600 | Per-token (or per-IP if unauthenticated). |
| **Also count requests with a token per client address** | Off | When on, a request with a token is also counted against the address of the calling client (`getremoteaddr()`), with the same limits. A server that calls on behalf of many people, such as the chat engine, then shares one limit between all of them; so do people behind one proxy. Leave it off unless clients call the endpoint directly. |
| **Maximum response size (characters)** | 12000 | Upper size of a tool response in characters (2000 to 100000). The list tools (`moodle_my_assignments`, `moodle_quiz_info`, `moodle_my_courses`, `moodle_get_announcements`) cut their pages to fit it and report `has_more` and `next_offset`. Set it to the limit of your client. |
| **Maximum request body size** | 1 MiB | Larger requests are rejected with HTTP 413. |
| **Default page size for tools/list** | 50 | Larger catalogues are paginated through `nextCursor`. |
| **Token retention (days)** | 30 | How long revoked token metadata is kept before the cleanup task prunes it. |
| **Emergency disable** | Off | Returns HTTP 503 for every request. Incident-response kill switch. |

### 4. Create an external service

**Site administration → Server → Web services → External services**. Add an MCP
service (e.g. *Name*: `MCP Service`, *Short name*: `mcp_service`, *Enabled*: Yes,
*Authorized users only*: Yes — recommended). With the premium add-on you can also add
the raw external functions you want to expose. The AI-native tools are always
available, independent of the service's function list. Finally select the service under **MCP external services**
(step 3) so it can issue MCP tokens.

### 5. Create a token

Admins use the **MCP configuration page**; users with
`webservice/elediamcp:managetokens` use **Preferences → MCP tokens**. The full token
value is shown **exactly once**, right after creation.

### 6. Assign the capability

Ensure users have `webservice/elediamcp:use` (granted by default to the `user`
archetype) to access the MCP endpoint. Site administrators additionally hold
`webservice/elediamcp:viewcaps`, required to use the `include_capabilities` argument
of `moodle_verify_user_context`.

The question tools (`moodle_questions_search`, `moodle_quiz_create`) additionally need
`webservice/elediamcp:usequestiontools` in the course (granted by default to the `manager`
archetype only; assign it to other roles if teachers should use these tools). The
Moodle question and quiz capabilities keep deciding which questions a person may see and
use. The site setting **Where the question tools search for questions** on the MCP
configuration page limits the search to the question banks of the target course
(default) or extends it to every question bank the person may view.

---

## 🔌 Usage

### Endpoint

```
https://your-moodle-site.com/webservice/elediamcp/server.php
```

Authentication uses an HTTP **Authorization** header:

```
Authorization: Bearer YOUR_TOKEN
```

The query-string fallback (`?wstoken=YOUR_TOKEN`) is **off by default**. Enable it
under the plugin settings if you need it for development.

### Connecting an MCP client

| Setting | Value |
|---|---|
| Transport | HTTP / Streamable HTTP |
| URL | `https://your-moodle-site.com/webservice/elediamcp/server.php` |
| Headers | `{"Authorization": "Bearer YOUR_TOKEN"}` |
| Negotiated protocol | `2025-11-25` for new clients, automatic fallback to `2025-03-26` for older ones |

#### Claude Desktop (and other stdio-only clients) via `mcp-remote`

Claude Desktop speaks MCP over stdio, so it reaches this remote HTTP server through
the [`mcp-remote`](https://www.npmjs.com/package/mcp-remote) bridge, which needs
[Node.js](https://nodejs.org/) (for `npx`) on the client machine. Add the following
to `claude_desktop_config.json`
(macOS: `~/Library/Application Support/Claude/claude_desktop_config.json`,
Windows: `%APPDATA%\Claude\claude_desktop_config.json`), then fully restart Claude
Desktop:

```json
{
  "mcpServers": {
    "moodle": {
      "command": "npx",
      "args": [
        "-y",
        "mcp-remote",
        "https://your-moodle-site.com/webservice/elediamcp/server.php",
        "--header",
        "Authorization:${AUTH_HEADER}"
      ],
      "env": {
        "AUTH_HEADER": "Bearer YOUR_TOKEN"
      }
    }
  }
}
```

> The header value is passed through the `AUTH_HEADER` environment variable, and the
> `--header` argument has no space after the colon. This is the documented workaround
> for Claude Desktop stripping spaces from command arguments.

The self-service token page (**Preferences → MCP tokens**) renders this exact snippet
with your token pre-filled at creation time — copy it straight into the config file.

Discovery for OAuth-aware clients:

```
GET https://your-moodle-site.com/webservice/elediamcp/oauth/protected-resource.php
```

When a request is unauthenticated, the server responds with:

```
HTTP/1.1 401 Unauthorized
WWW-Authenticate: Bearer realm="Moodle MCP", resource_metadata="https://.../webservice/elediamcp/oauth/protected-resource.php"
```

---

## 🧰 AI-native tools

These tools are stable, low-cost, and recommended for AI agents. Every tool runs **as
the authenticated user** and enforces the same capability, enrolment and visibility
checks as the equivalent Moodle screen — they cannot be used to reach data the user
could not otherwise see. `tools/list` only advertises the tools the token owner
holds the required capabilities for (for example, `moodle_create_user` is hidden
from anyone without `moodle/user:create`). Calling a tool that is locked in this
edition, or a raw function that is not released for the token, returns a JSON-RPC
error (`-32602`) that names the reason. Write tools require an explicit two-step
confirmation (preview first, then `confirm=true`).

### Free edition

Available without any add-on:

| Tool | Type | Purpose |
|---|---|---|
| `moodle_me` | read | Identity probe: who is the authenticated user, on which site, in which language. Cheap to call every turn. |
| `moodle_verify_user_context` | read | Compact bootstrap: enumerates active enrolments with roles and groups, optionally the user's capability set (gated by `webservice/elediamcp:viewcaps`). |
| `moodle_plugin_docs` | read | Reads the user documentation (`docs/02-user-doc.md`, in the person's language where a `02-user-doc.<language>.md` exists) of the installed plugins: without arguments the plugins with their main headings, with `query` a search with excerpts, with `plugin` its headings, with `plugin` and `section` one section. Never a whole document; the answer stays within `response_max_chars`. Without a version in the person's language it returns the base file and says so (setting `help_language_fallback`, default on). Available to everyone who may use MCP. |
| `moodle_my_courses` | read | Lists the user's enrolled courses with progress classification and search. |
| `moodle_search_courses` | read | Searches the visible course catalogue (respects course/category visibility). |
| `moodle_list_course_categories` | read | Lists the course categories the user may create courses in, with id and path, so a named category can be turned into a `category_id`. |
| `moodle_course_contents` | read | Lists sections and visible activities of a course the user may access. |
| `moodle_get_resource` | read | Returns the readable body of a page/book chapter/label/URL/resource by `cmid`, and for an assignment its description, instructions and attached files (for learners only once Moodle shows the description). |
| `moodle_search_content` | read | Full-text search across accessible content via global search (graceful fallback to activity names/descriptions when disabled). |
| `moodle_get_announcements` | read | Recent news-forum posts across the user's enrolled courses that Moodle's forum would show the user (display period, groups). |
| `moodle_calendar_upcoming` | read | Upcoming deadlines and events scoped to the user's courses/groups. |
| `moodle_due_work` | read | Due and overdue work across the user's courses. |
| `moodle_my_assignments` | read | Assignment submission and grade status across enrolled courses, with the person's own due dates (overrides, extensions). A grade appears only once Moodle shows it (`grade_withheld` marks a grade that exists but is not shown yet). |
| `moodle_my_grades` | read | Course-final grades, or per-item breakdown, under the gradebook user report's visibility rules (hidden grades, categories and totals are withheld, marked by `grade_withheld`). |
| `moodle_my_progress` | read | Completion progress per enrolled course, optionally per-activity states for one course. |
| `moodle_quiz_info` | read | Quizzes with timing/attempt limits and the user's **own** attempt history and best grade — never other users' attempts. |
| `moodle_create_user` | **write** | Creates a user account. Two-step confirmation; requires `moodle/user:create`. |
| `moodle_quiz_start_attempt` | **write** | Starts an attempt at a normal quiz or continues the open one (a new attempt with a time limit or a limited number of attempts first returns a preview with `requires_confirmation` and a `preview` object (`quiz_name`, `attempt_number`, `attempts_allowed`, `time_limit_minutes`, `card_summary`); call again with `confirm=true` after the user agreed); returns `inline_supported=false` and a `fallback_url` when an access rule, sequential navigation or a question type needs the browser. Requires `mod/quiz:attempt`. |
| `moodle_quiz_get_page` | read | One page of the user's **own** open attempt as plain text with structured inputs (`single`, `multi`, `text`, `number`, `match`, `unsupported`) and the saved answers — never the solutions. A page with many or long questions comes in parts that fit the response size (`offset`, `has_more`, `next_offset`). Opening a page changes nothing in the attempt (it does not remember the page and does not close an attempt whose time is up; for such an attempt it answers `attempt_overdue`), so `mcp:tools.read` is enough. The first write tool (`moodle_quiz_save_answers`, `moodle_quiz_check_question`, `moodle_quiz_finish`) closes the attempt as the attempt page does. Questions with images, audio or video carry `has_media` and a `fallback_url`; essay questions report their word limits. |
| `moodle_quiz_save_answers` | **write** | Saves answers in the user's own open attempt through the question engine. Idempotent. `answers_checked` shows the saved answer per slot as the user sees it; a value may be the label of an option. A question already checked in the browser (Check button) is refused with `question_finished`. Send the `sequence` of each question (from `moodle_quiz_get_page` or the previous save): an answer to a question that changed elsewhere is refused with `out_of_sequence`. |
| `moodle_quiz_check_question` | **write** | Saves and checks one answer like the Check button (behaviours immediate feedback and interactive; others are refused with `not_checkable`). Returns `answer_checked` (the answer as the user sees it), `state`, `feedback` and `right_answer` only as far as the review options "during the attempt" show them; interactive questions with tries left return `finished: false` and `tries_left`. |
| `moodle_quiz_finish` | **write** | Submits the user's own attempt for grading by Moodle. Two-step confirmation (`destructiveHint`); the preview is a `preview` object (`quiz_name`, `answered`, `unanswered`, `card_summary`). |
| `moodle_quiz_get_review` | read | Review of the user's own finished attempt, filtered by the quiz review options; requires `mod/quiz:reviewmyattempts` after the "immediately after" period. A long review comes in parts that fit the response size (`offset`, `has_more`, `next_offset`). `requires_manual_grading` marks a provisional grade, `teacher_comment` carries the teacher's comment. |

Installed plugins can contribute further tools; these are not subject to the
premium gating. `local_elediaai_core`, which this plugin requires, contributes:

| Tool | Type | Purpose |
|---|---|---|
| `moodle_my_ai_data` | read | What the AI suite stores about the caller, how long it is kept, and where to download or delete it. Answers only about the caller. |
| `moodle_ai_course_insights` | read | For teachers: what learners asked the AI tutor in one course, grouped by topic, without personal data. |

### Premium add-on

The following tools are part of the catalogue but are only advertised and callable
when the separate premium add-on (`local_elediaai_tutor_premium`, feature
`mcp_tools`) is installed and enabled. It is **not** part of the free edition.

| Tool | Type | Purpose |
|---|---|---|
| `moodle_find_user` | read | Resolves a free-text name fragment to messageable users (respects messaging privacy rules). |
| `moodle_forum_discussions` | read | Course forum discussions and posts (enforces groups, Q&A gating, timed posts and private replies via the forum API). |
| `moodle_my_submission_files` | read | The user's **own** latest submission for one assignment: files and online-text content. Strictly self-scoped. |
| `moodle_grading_queue` | read | Assignments waiting for grading. |
| `moodle_unanswered_forum_posts` | read | Unanswered forum discussions. |
| `moodle_course_health` | read | Course health report. |
| `moodle_read_submission` | read | Reads a student submission. |
| `moodle_questions_search` | read | Finds **existing** questions in question banks (id, type, text, answers, correct answers) for teachers and managers. Needs `webservice/elediamcp:usequestiontools` and the Moodle question view rights. |
| `moodle_send_message` | **write** | Sends a one-to-one message. Respects `can_send_message()`. |
| `moodle_message_course_students` | **write** | Messages course students. |
| `moodle_create_course` | **write** | Creates a course in a category; requires `moodle/course:create` in the category context. |
| `moodle_update_course` | **write** | Updates course title, shortname, visibility, summary and dates; requires `moodle/course:update`. |
| `moodle_enrol_user` | **write** | Enrols an existing user through manual enrolment; requires `enrol/manual:enrol`. |
| `moodle_create_activity` | **write** | Creates a course activity. |
| `moodle_quiz_create` | **write** | Creates a quiz in a course section and fills it with existing questions (ids from `moodle_questions_search`); preview first, then `confirm=true`. Needs `webservice/elediamcp:usequestiontools`, `moodle/course:manageactivities`, `mod/quiz:addinstance` and `moodle/question:useall` (or `usemine`) for each question. |
| `moodle_update_activity` | **write** | Updates a course activity. |
| `moodle_manage_sections` | **write** | Manages course sections. |
| `moodle_grade_submission` | **write** | Grades a student submission. |

With the premium add-on, further generation tools appear when the plugin they wrap
is installed: `moodle_generate_h5p`, `moodle_generate_questions` and the
`moodle_selfstudy_*` practice-quiz tools.

Also premium-only: when **Expose raw Moodle Web Service functions** is enabled, every
external function assigned to the authenticated service is additionally exposed as
an MCP tool. This is convenient for power users but enlarges the schema surface;
disable it for production AI agents to restrict the catalogue to the curated set.
Without the premium add-on the setting has no effect.

### Error semantics

Business errors (capability denied, validation failures, not found) are returned as
MCP tool execution errors so the LLM can self-correct:

```json
{
  "jsonrpc": "2.0",
  "id": 7,
  "result": {
    "isError": true,
    "content": [{ "type": "text", "text": "Course 9999 does not exist or you do not have access to it." }],
    "structuredContent": { "error": "Course 9999 does not exist or you do not have access to it." }
  }
}
```

Protocol errors (malformed request, unknown method, unsupported protocol version)
remain JSON-RPC errors with the appropriate code.

### Supported MCP methods

| Method | Description |
|---|---|
| `initialize` | Capability negotiation; honours the client's `protocolVersion`. |
| `notifications/initialized` | Acknowledged with HTTP 202 per Streamable HTTP spec. |
| `ping` | Lightweight health check. |
| `tools/list` | Paginated list of curated AI-native tools + (optionally, premium add-on) raw Moodle Web Service functions. Supports `cursor` / `nextCursor`. |
| `tools/call` | Invokes either an AI-native tool or (premium add-on) a Moodle external function in the authenticated user's security context. |
| `resources/list` | Currently returns an empty list. Reserved for an upcoming release. |
| `prompts/list` | Paginated, token-filtered Suite workflow prompts. |
| `prompts/get` | Renders a selected prompt with validated arguments. |

`GET` without `Accept: text/event-stream` returns a server-info JSON (server name,
protocol versions and the OAuth metadata link; the plugin release is only reported
to authenticated clients in `serverInfo`). `OPTIONS`
returns 204 for CORS preflight. `DELETE` returns 405 (sessions are not currently
issued).

---

## 🛡 Security model

| Boundary | Enforcement |
|----------|-------------|
| Token in URLs | Off by default; query-string tokens are opt-in and emit a `Deprecation` header when used. |
| Origin | Validated against an admin allow-list. Same-origin and server-to-server requests (no `Origin`) are always accepted. |
| CORS | Reflects only allow-listed origins; never `*` together with credentials. |
| Rate limiting | Per token (or per IP if unauthenticated). HTTP 429 with `Retry-After` and `X-RateLimit-Remaining-*` headers. |
| Request size | Enforced at the entry point (HTTP 413 above the limit). |
| OAuth scopes | A token issued through the OAuth consent flow is limited to the scopes the person agreed to: `mcp:tools.read` for tools that only read, `mcp:tools.call` for tools that change data, `mcp:prompts.read` for prompt templates. A request outside the scopes gets HTTP 403 with `WWW-Authenticate: Bearer error="insufficient_scope"`. `tools/list` shows a token without `mcp:tools.call` only the read-only tools, and `prompts/list` answers with an empty list without `mcp:prompts.read` (`prompts/get` is refused). Raw Moodle web service functions (premium) always need `mcp:tools.call`. `mcp:resources.read` is reserved for resources, which this plugin does not serve yet. Manual tokens and tokens issued before 1.12.0 carry no scope and are not limited. A site can switch the check off with `$CFG->webservice_elediamcp_enforce_scopes = false;` (or `0`) in `config.php` (host setting, not an admin setting). |
| OAuth endpoints | `oauth/register.php` (no sign-in): 5 registrations per minute and 30 per hour per address, `oauth/token.php`: site rate limit per address, HTTP 429 with `Retry-After`. `oauth/authorize.php` shows faulty requests as an error page; only the person's own allow or deny goes back to the client's redirect address. |
| Endpoint capability | `webservice/elediamcp:use` checked at system context after authentication, in addition to per-function Moodle capability checks. |
| Per-tool authorisation | Each tool re-checks the relevant Moodle capability with the explicit user id and stays scoped to the authenticated user's data. |
| Audit | `tool_invoked`, `write_performed`, `context_verified`, `token_created`, `token_revoked` events under *Site admin → Reports → Logs* (forwardable via Logstore plugins). `write_performed` is emitted only when a tool actually changed data, not for the preview of a two-step write. |
| Emergency disable | Returns HTTP 503 immediately, before any other processing. |

### Server-side confirmation of write tools

Write tools answer a first call with a preview and act only on `confirm=true`.
For the agent of the chat engine, Moodle checks itself that the person agreed,
instead of trusting the model:

- **Scope:** only calls with a token that `local_elediaai_chatengine`
  provisioned. Personal tokens and OAuth apps (Claude Desktop and others) are not
  gated; their own client asks the person.
- **Flow:** Moodle remembers each preview (person, tool, a hash of the
  arguments, time). The person approves it by clicking the confirmation card,
  or by a message that is nothing but an agreement ("ja", "ok, mach das") to an
  answer that showed a card. A message with a question mark, a longer request
  or a "ja" to a question in plain text approves nothing. A card that names one
  tool approves only that tool's preview. Messages and grades need the click
  (`moodle_send_message`, `moodle_message_course_students`,
  `moodle_grade_submission`).
- **Window:** an approval is valid for ten minutes, for exactly the arguments
  of the preview, and once. Without it the tool answers with its preview again
  and a `confirmation_withheld` hint; the `tool_invoked` event carries
  `withheld`.
- **What is stored:** per person, in the Application cache `confirmations`
  (lifetime one hour): tool name, hash of the arguments, time and whether it was
  approved, no argument values and no message text. The Privacy provider
  needs nothing for it; a cache purge only costs a second preview.

> **Note on confirmations with several web nodes:** the server-side check of
> write tools (preview, then `confirm=true`) keeps its state in the Application
> cache `confirmations`. The person's answer reaches Moodle in one request and
> the tool call in another, so all web nodes must use the same store for it
> (shared moodledata for the default file store, or a shared store such as
> Redis). With a store per node the tool never finds the approval, answers with
> its preview again and the agent runs in circles. A lost or purged entry never
> lets a write through. Changes to the state run under a Moodle lock per person.

> **Note on rate limiting:** counters live in the Moodle Application cache. For strict
> production limits, configure a shared atomic cache store (e.g. Redis); the increment
> is not guaranteed to be atomic on every backend.

---

## 🔑 Token management

Beyond the admin **Manage tokens** page, the plugin ships production-grade,
MCP-scoped token management with a clean audit trail.

### Configuring MCP services

Under **Site administration → Plugins → Web services → Model Context Protocol**, the
**MCP external services** setting selects which external services may issue MCP
tokens. Only services listed there can be chosen in the self-service UI or targeted
through the internal API. This keeps MCP credentials isolated from unrelated web
services.

### Self-service UI

Users holding `webservice/elediamcp:managetokens` (granted to the `user` archetype by
default) get an **MCP tokens** entry on their **Preferences** page. Because a token
acts as its owner, the capability carries the personal-data, spam and data-loss risk
flags; remove it from the `user` role if only selected people should issue tokens.
There they can:

- **create** a token by choosing a label, an MCP service they are permitted to use,
  and an expiry date (proposed 90 days ahead; it can be switched off deliberately);
- **view metadata** for their existing tokens — label, service, creation date,
  expiry, last-used date and status (active / expired / revoked);
- **revoke** a token, which immediately deletes the backing credential.

The full token value is shown **exactly once**, right after creation. The plugin's own
table never stores it — only a SHA-256 hash is retained for correlation. While the token is
valid, the value itself lives in Moodle core's `external_tokens` table (as for every
Moodle web service token) and is deleted on revocation.

### Internal PHP API

Trusted first-party plugins provision and revoke user-scoped MCP tokens through
`\webservice_elediamcp\api`. Every call is attributed to the calling component for
auditing, and component-scoped revocation only affects tokens that component created
(self-service tokens are never touched).

```php
// Provision a token for a learner's AI tutor.
$result = \webservice_elediamcp\api::create_token(
    'local_aitutor',     // calling component (must be installed)
    $userid,             // token owner
    $serviceid,          // a configured MCP external service
    'AI tutor',          // label
    time() + WEEKSECS    // optional expiry (0 = never)
);
// Show $result->token to the user once, then discard it.
$tokenmetadata = $result->record; // metadata only, no secret

// Later: revoke a single token, or all of this component's tokens for the pair.
\webservice_elediamcp\api::revoke_token('local_aitutor', $result->record->id);
\webservice_elediamcp\api::revoke_user_service_tokens('local_aitutor', $userid, $serviceid);

// Read-only metadata listing (no secrets) and the configured service list.
$tokens   = \webservice_elediamcp\api::get_user_tokens($userid);
$services = \webservice_elediamcp\api::get_services();
```

Creation always enforces the same guarantees regardless of caller: the service must
be a configured, enabled MCP service; the target user must be active and satisfy the
service's required capability (and authorised-user list, for restricted services);
and any expiry must be in the future. Lifecycle changes emit the `token_created` and
`token_revoked` audit events.

### Storage model

Authentication continues to flow through Moodle's core `external_tokens` table. A
companion `webservice_elediamcp_token` table holds the MCP-specific lifecycle and
audit metadata and **survives revocation** (the backing core token is deleted so it
can no longer authenticate, while the metadata row is flagged revoked and the
last-used timestamp is snapshotted), keeping revoked tokens auditable. A scheduled
task prunes revoked metadata older than the configured retention window.

---

## 🛂 Privacy / GDPR

This plugin stores token metadata — owner, service, label, timestamps and revocation
state — in `webservice_elediamcp_token`, and, when OAuth is switched on, short-lived
authorization codes and refresh tokens bound to a person. Its own tables never hold a secret
in clear text (only SHA-256 hashes); the token value itself lives in Moodle core's
`external_tokens` table while the token is valid. A full privacy provider declares this
data and implements export and erasure, including detaching deleted users from tokens
they merely created or revoked. The protocol layer itself stores no personal data.

---

## ✅ Testing

```bash
# From the Moodle root, after php admin/tool/phpunit/cli/init.php:
vendor/bin/phpunit --testsuite webservice_elediamcp_testsuite
```

Test coverage includes:

- JSON-RPC 2.0 request parsing and validation (`request_test`)
- Protocol version negotiation (`protocol_test`)
- Security helper, Origin validation, rate limiting (`security_test`)
- Tool provider, annotation inference, pagination (`tool_provider_test`, `tool_provider_extras_test`)
- AI-native, content and learner tools (`ai_tools_test`, `content_tools_test`, `learner_tools_test`)
- Negative / failure cases across all tools (`negative_cases_test`)
- Server lifecycle and parameter coercion (`server_test`)
- Token lifecycle manager: creation, revocation, expiry, listing (`token_manager_test`)
- Internal token API: component attribution and ownership scoping (`api_test`)
- Privacy provider export/erase (`privacy_provider_test`)
- Client library (`client_test`)

Behat coverage (`--tags @webservice_elediamcp`) drives the self-service UI end to end:
the Preferences link, the create → reveal-once → revoke flow, and the "no usable
service" guidance.

---

## 🩺 Troubleshooting

| Symptom | Resolution |
|---|---|
| "Invalid token" | Verify the token, the user's `webservice/elediamcp:use` capability, and that the service is enabled. |
| 401 with `WWW-Authenticate` | The request is unauthenticated. Add `Authorization: Bearer YOUR_TOKEN`. |
| 403 "Origin not allowed by site policy" | Add the client origin to **Allowed CORS origins** in the plugin settings. |
| 429 with `Retry-After` | Rate limit exceeded; wait the indicated number of seconds or raise the limits in settings. |
| 413 "Request body exceeds the maximum allowed size" | Raise the **Maximum request body size** setting. |
| 503 with `Retry-After: 3600` | **Emergency disable** is on in plugin settings. |
| Empty tools list | Check that the user holds the required capabilities. AI-native tools are always present; raw tools additionally need the premium add-on and functions added to the service. |
| `?wstoken=` returns 401 | Enable **Allow token in query string** in plugin settings, or use the Authorization header. |

---

## 🔐 OAuth 2.1 sign-in (optional)

An in-Moodle OAuth 2.1 Authorization Code + PKCE authorization server lets a
compliant MCP client obtain a token through a browser sign-in and consent screen,
instead of a manually created token. It is **off by default**; enable it under
the MCP configuration page (**Enable OAuth 2.1**). When enabled, the plugin
publishes Authorization Server Metadata at
`/.well-known/oauth-authorization-server` (RFC 8414) and offers Dynamic Client
Registration (RFC 7591). Only the `S256` PKCE method is accepted, clients are
public (no client secret), and redirect URIs must be pre-registered. Tokens
issued this way appear under **Preferences → MCP tokens** and can be revoked
there. Existing bearer-token clients keep working regardless of the setting.

### Refresh tokens (optional)

With **Refresh tokens for OAuth sign-ins** (`oauth_refresh_enabled`, off by default, one
setting for the whole site) and an **OAuth access token lifetime** above 0, the token
endpoint accepts `grant_type=refresh_token` and hands out a refresh token with every access
token. A client can then keep short-lived access tokens without a new sign-in.

- Every refresh returns a new access token and a new refresh token; the old pair stops working.
- A refresh token that was already used and is presented again ends the whole sign-in
  (OAuth 2.1, RFC 9700). The event *MCP OAuth refresh token reused* records it.
- A sign-in lasts at most **30 days** (`oauth_refresh_ttl`, 1 hour to 365 days), however
  often the client refreshes.
- *Grace window* (`oauth_refresh_grace`, default 0, at most 300 seconds): a client whose
  response with the new pair got lost may send the token it used last once more within that
  time and receives a new pair. With 0 a second use ends the sign-in at once.
- The scope can stay or shrink on refresh, never grow. Person, service and capability are
  checked on every refresh; revoking the token under **Preferences → MCP tokens**, switching
  off OAuth or the service ends the sign-in.
- The token list shows one row per sign-in. Without the setting nothing changes: no refresh
  token is issued and the metadata lists only `authorization_code`.

> The address announced in the `WWW-Authenticate` header (the Protected Resource
> Metadata document, `oauth/protected-resource.php`, outside a dot directory) works without a
> web server rule; the same document is still served at `.well-known/oauth-protected-resource.php`. The
> extensionless `/.well-known/*` discovery URLs at the root of the site, such as
> `/.well-known/oauth-authorization-server` (RFC 8414), still require the web
> server to rewrite them to the matching `*.php` files.

## 🤝 Contributing

Pull requests, issues, and security reports are welcome. Please consult
[CONTRIBUTING.md](CONTRIBUTING.md) for branching conventions, commit message
standards, and review expectations, and [SECURITY.md](SECURITY.md) for the private
vulnerability-disclosure process. The release history lives in
[CHANGES.md](CHANGES.md).

## 📜 License

GPL v3 or later — see [LICENSE](LICENSE) for the full text.

---

<p align="center">
  <a href="https://eledia.de" title="eLeDia GmbH — eLearning im Dialog">
    <img src="https://eledia.de/wp-content/uploads/2025/01/cropped-eLeDia_Logo-136x51.png"
         alt="eLeDia GmbH"
         width="136" height="51">
  </a>
  <br><br>
  <strong>eLeDia GmbH</strong> · <em>eLearning im Dialog</em><br>
  Wilhelmsaue 37 · 10713 Berlin · Germany<br>
  <a href="tel:+4930505610700">+49 30 5056 10-70</a> ·
  <a href="mailto:info@eledia.de">info@eledia.de</a> ·
  <a href="https://eledia.de">eledia.de</a><br>
  <sub>Moodle Premium Partner · Moodle Global Partner of the Year 2025</sub>
</p>

<p align="center">
  <sub>© 2025–2026 eLeDia GmbH, Berlin · Released under the GNU GPL v3 or later · Built with ❤️ in Berlin</sub>
</p>


## Dokumentation

Projektstand und Entwicklungsdokumentation: [DevFlow](docs/00-master.md).
