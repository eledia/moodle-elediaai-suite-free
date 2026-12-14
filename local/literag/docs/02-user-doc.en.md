# eLeDia.ai | LiteRAG — User documentation

## Meta

English version of the user and administration documentation of LiteRAG
(`feat01`–`feat07`). The German version is `02-user-doc.de.md`, with the same
content and the same structure; both versions are maintained together. The help
page of "eLeDia.ai | AI Suite" (link "Documentation: LiteRAG") shows this file
in every language except German, which gets the German version; this section
does not appear there. Do not rename or move the file. State: release 1.1.13.

The older English file `02-user-doc.md` (so far `docsBase: en`) stays
unchanged. It still has the earlier structure and is not up to date with this
version; the differences are listed in `04-tasks.md` (`q01`).

---

# Using the product — overview

eLeDia.ai | LiteRAG is the Moodle-local RAG backend for "eLeDia.ai | AI Tutor".
It stores indexed course content in the Moodle database, retrieves matching text
passages, checks Moodle visibility for the requesting user and uses an
OpenAI-compatible language model to generate grounded tutor answers with
sources.

LiteRAG is not the learner-facing chat frontend. Learners continue to use the AI
Tutor in courses or on the tutor page. LiteRAG works in the background as the
secure service for retrieval, conversation history, optional long-term memory
and the LLM connection.

## Target groups

LiteRAG has an interface of its own only for administrators. Students and
teachers work with the AI Tutor and with "eLeDia.ai | AI Sources".

| Role | Typical tasks |
|---|---|
| Students | Ask questions in the AI Tutor and receive answers grounded in released course content. |
| Teachers | Release course content for indexing and check whether the tutor answers with course context. |
| Administrators | Connect LiteRAG to the LLM, "eLeDia.ai \| AI Sources", "Model Context Protocol" and the AI Tutor; maintain privacy, logging and retention. |

## Main use cases

LiteRAG makes tutor answers depend on released Moodle course content and on the
requesting learner's Moodle permissions, rather than only on general model
knowledge.

- Keep course content released in "eLeDia.ai | AI Sources" searchable on the
  same site, without an external service.
- Answer questions in the AI Tutor with grounded answers and source references.
- Optionally include live Moodle data, such as deadlines, assignments or grades
  of the person asking.
- Control conversation history, long-term memory, logging and retention with
  minimal data retention.

## Typical workflow

1. "eLeDia.ai | AI Sources" reads released course content from Moodle.
2. AI Sources sends text and metadata to the LiteRAG ingestion endpoint.
3. LiteRAG stores documents and chunks in Moodle tables.
4. A learner asks a question in the tutor.
5. The tutor calls the LiteRAG MCP endpoint.
6. LiteRAG retrieves relevant chunks and filters them against Moodle permissions.
7. LiteRAG sends question and context to the configured LLM.
8. The tutor displays the answer with sources in Moodle.

## Core concepts (user perspective)

LiteRAG connects three parts of the eLeDia.ai tutor landscape:

| Component | Purpose |
|---|---|
| "eLeDia.ai \| AI Tutor" | Shows the chat in Moodle and calls the LiteRAG `tutor_chat` tool. |
| "eLeDia.ai \| AI Sources" | Sends released Moodle course content to LiteRAG. |
| LiteRAG | Stores, retrieves, filters and answers questions with sources. |
| "Model Context Protocol" | Optionally provides live Moodle tools, such as courses, assignments or deadlines. |

- **Chunk:** a stored text passage of course content. LiteRAG searches chunks,
  not whole files.
- **Candidate and context chunks:** the search first returns candidates; after
  the permission check, the best matches go to the LLM as context. Their number
  is also the number of source references.
- **Sources:** the answer uses markers such as `[S1]` to point to the course
  content it comes from.
- **Tool:** a function the tutor calls in LiteRAG (such as `tutor_chat`), or a
  live Moodle tool from "Model Context Protocol".
- **Long-term memory:** optionally stored facts about a person, only with their
  consent.

## Requirements and setup

- Moodle 4.5 to 5.2.
- "eLeDia.ai | AI Suite" is installed.
- For course content: "eLeDia.ai | AI Sources" with LiteRAG as the ingestion
  destination.
- For the chat interface: "eLeDia.ai | AI Tutor".
- Optional, for live Moodle tools: "Model Context Protocol".
- An OpenAI-compatible LLM endpoint with an API key.
- The settings are part of site administration. The LiteRAG documentation is
  available to users with the capability "Manage the LiteRAG backend settings".

Open **Site administration > Plugins > Local plugins > eLeDia.ai | LiteRAG**, or
on the overview of "eLeDia.ai | AI Suite", in the group "Material and sources",
use the link "Settings" on the "LiteRAG" tile. Above the settings are the links
"Settings", "Health" and "Tutor setup" as well as "LiteRAG", "AI Sources" and
"MCP". The tile also lets you enable and disable LiteRAG.

The settings page has the sections "Connection", "LLM (OpenAI-compatible)",
"Retrieval & chunking", "Live Moodle tools", "Tool names" and "Memory, logging &
retention". How to set them up is described in the part "Using the features".
Apply every change with "Save changes".

## Privacy

LiteRAG can be operated with minimal data retention.

- **Stored on the site:** indexed course content, conversations with the AI
  Tutor, long-term memory (only with consent) and a log of requests. The log
  contains the question text only at the level "Full (store query text)".
- **Sent to the LLM:** the question, matching excerpts from course content and,
  when enabled, results of live Moodle tools (such as grades, calendar events,
  progress) as well as a summary or facts from memory.
- **Retention:** the request log is kept for 90 days by default, conversations
  for 365 days after their last use. A scheduled task cleans up daily.
- **Export and deletion:** the Moodle Privacy Provider exports and deletes
  LiteRAG data as part of Moodle privacy processes.

The settings for this are described in the feature section "Setting memory,
logging and retention". Details are in `privacy.md`.

## Limitations

- LiteRAG is not a chat frontend; learners only see the AI Tutor.
- LiteRAG does not index courses directly from its own interface. "eLeDia.ai |
  AI Sources" handles that process.
- If a course is not indexed yet, the tutor may still answer generally but
  cannot provide grounded answers from that course.
- LiteRAG searches with the database's full-text search, without embeddings and
  without a vector database.
- Live Moodle tools only read. The tutor sends messages only when "Allow sending
  messages" is enabled, and only after a preview and an explicit in-chat
  confirmation.
- Tutor requests are limited per user and minute and per user and day.

## FAQ and troubleshooting

### The tutor answers without course sources

Check:

- Has the course been indexed by "eLeDia.ai | AI Sources"?
- Did documents arrive in LiteRAG?
- Does the tutor pass the course context?
- Does the requesting user have access to the course and activity?
- Are candidate and context chunk counts high enough?

### AI Sources cannot send documents

Check:

- Is "LiteRAG (on this site)" selected as "Ingestion destination" in
  "eLeDia.ai | AI Sources"?
- Is the "Ingestion API key" set in LiteRAG? AI Sources reads it straight from
  there.
- Is "Disable endpoints" disabled?
- Is LiteRAG enabled in the AI Suite overview?
- Can LiteRAG be reached at the site's own address? AI Sources calls it there.

### The tutor service is unavailable

Check:

- Is the LiteRAG MCP endpoint configured correctly in the tutor?
- Do tool names match in tutor and LiteRAG?
- Is the optional tutor transport token correct?
- Does the LLM connection work?
- Is the timeout sufficient, but still lower than the tutor timeout?

### Answers are slow

Possible causes:

- Too many candidate or context chunks.
- Enabled LLM reranking.
- Slow LLM endpoint.
- Live Moodle tools with many tool rounds.
- PDF text or large course content with unsuitable chunking.

Temporarily reduce candidates, context chunks or tool rounds and check latency
again.

### What needs doing during operation?

- Purge Moodle caches after deployments.
- After changing LLM, retrieval or tool names, test one general and one
  course-specific question.
- Review logging and retention against privacy requirements regularly.
- Check the index status in "eLeDia.ai | AI Sources" after larger course
  changes.
- When changing LLM provider or proxy, verify API base URL, model name and token
  limits.

### Where can I find further documentation?

- `README.md` in the plugin for installation, CI and technical details.
- `README.de.md` as German reference.
- Documentation of "eLeDia.ai | AI Tutor" for the chat UI and tutor profiles.
- Documentation of "eLeDia.ai | AI Sources" for course release and indexing
  workflows.

---

# Using the features

## For administrators

### Setting up the connection (`feat01`, `feat07`)

**What does it do?**

The "Connection" section contains the endpoints and shared secrets through
which AI Sources and the AI Tutor talk to LiteRAG.

**When do I use it?**

During initial setup, when a secret changes, or when you need to stop LiteRAG
in an emergency.

**How to use it**

1. Open the LiteRAG settings page (see "Requirements and setup"), section
   "Connection".
2. Read the target URLs under "Endpoint URLs". In "eLeDia.ai | AI Sources" you
   only select LiteRAG as the destination; the route
   `/local/literag/ingest.php/documents/upsert` is derived from the site's
   address. In the AI Tutor, enter your site's address `/local/literag/mcp.php`
   as the RAG server URL.
3. Set the fields:

   | Setting | Meaning |
   |---|---|
   | "Ingestion API key" | Shared secret sent by AI Sources in the `X-API-Key` header. AI Sources reads the value from here; there is no second place to enter it. |
   | "Tutor transport token (optional)" | Optional additional bearer token for tutor calls. |
   | "Tutor turns per user and minute", "Tutor turns per user and day" | Limits for tutor requests by one user (default 20 and 200, at least 1). |
   | "Disable endpoints" | Emergency switch for ingestion and tutor endpoints. |

4. Click "Save changes".

**Expected result**

AI Sources can send course content to LiteRAG, and the tutor reaches the tutor
endpoint. When "Disable endpoints" is enabled, both endpoints return a
service-unavailable response.

**Limitations / notes**

As long as no "Ingestion API key" is set, LiteRAG accepts no content.

### Connecting the language model (`feat03`)

**What does it do?**

The "LLM (OpenAI-compatible)" section connects the model that generates the
answers.

**When do I use it?**

During initial setup and whenever you change LLM provider, proxy or model.

**How to use it**

1. Open the LiteRAG settings page, section "LLM (OpenAI-compatible)".
2. Set the important fields:
   - "API base URL", for example `https://api.openai.com/v1` or a LiteLLM
     proxy.
   - "API key", stored server-side in Moodle only.
   - "Model", for example a chat-completions model.
   - "Temperature", "Max output tokens" and "Request timeout (seconds)".
   - Enable "Allow private/loopback LLM host" only for trusted local or Docker
     endpoints.

   ![Section "LLM (OpenAI-compatible)" of the LiteRAG settings with the fields Model, Temperature, Max output tokens and Request timeout (seconds) and the unchecked box Allow private/loopback LLM host; the fields API base URL and API key are hidden in the image](screenshots/en/shot01-settings-llm-en.png)

3. Click "Save changes".

**Expected result**

The tutor generates answers with the configured model.

**Limitations / notes**

- Keep the request timeout below the tutor block timeout (default 30 s) so that
  answers come back in time.
- "Allow private/loopback LLM host" disables Moodle's SSRF protection for the
  LLM address.

**Common mistakes**

If the tutor cannot generate an answer, first check API key, base URL, model
name and timeout.

### Setting retrieval and chunking (`feat02`)

**What does it do?**

The "Retrieval & chunking" section controls how much content LiteRAG retrieves
and sends to the model.

**When do I use it?**

When answers have too little course context, or are too slow or too expensive.

**How to use it**

1. Open the LiteRAG settings page, section "Retrieval & chunking".
2. Adjust the values:

   | Setting | Effect |
   |---|---|
   | "Chunk size (characters)" | Target size of stored text passages. |
   | "Chunk overlap (characters)" | Overlap between chunks so context survives boundaries. |
   | "Candidate chunks" | Number of search hits before permission filtering. |
   | "Context chunks" | Number of chunks sent to the LLM as context. |
   | "Enable LLM reranking", "Rerank model" | Optional LLM-based reordering of candidates; without a rerank model of its own, the answer model is used. |
   | "pdftotext path (optional)" | Optional Poppler path for higher-fidelity PDF extraction. |

3. Click "Save changes".

**Expected result**

New questions are answered with the changed values.

**Limitations / notes**

- More candidates and more context may improve answers, but increase latency
  and cost.
- Without a "pdftotext path", LiteRAG reads PDFs with the bundled parser.

### Setting live Moodle tools (`feat05`)

**What does it do?**

LiteRAG can optionally use read-only Moodle tools from "Model Context Protocol".
This lets the tutor combine indexed course content with live data, such as:

- current courses,
- assignments and submission status,
- calendar deadlines,
- grades,
- progress and course activities.

**When do I use it?**

When learners should also be able to ask the tutor about their own deadlines,
submissions or grades.

**Requirements**

Live Moodle tools require "Model Context Protocol".

**How to use it**

1. Open the LiteRAG settings page, section "Live Moodle tools".
2. Enable or disable "Enable live Moodle tools" (default: enabled).
3. If needed, limit "Max tool rounds" and "Tool call timeout (seconds)".
4. Enable "Allow sending messages" only deliberately (default: disabled).
5. Click "Save changes".

**Expected result**

The tutor answers questions about personal Moodle data with the permissions of
the person asking. Without live tools, it answers from indexed course content
only.

**Limitations / notes**

Read-only tools are the normal production choice. Write tools remain bound to
explicit two-step confirmation flows: the tutor shows a preview of the message
and sends it only after an explicit in-chat confirmation.

### Matching tool names (`feat03`, `feat04`)

**What does it do?**

Tool names in LiteRAG must match the tool names configured in the tutor.

**When do I use it?**

Only when the tutor is configured with different tool names.

**How to use it**

1. Open the LiteRAG settings page, section "Tool names".
2. Check the defaults:

   | Tool | Purpose |
   |---|---|
   | `tutor_chat` | Generate an answer for a tutor question. |
   | `tutor_get_history` | Retrieve conversation history. |
   | `tutor_delete_conversation` | Delete one conversation. |
   | `tutor_delete_user_data` | Delete user data. |
   | `tutor_set_memory_optin` | Store long-term-memory consent. |
   | `tutor_recluster_questions` | Regroup questions by topic every night. |

3. After a change, click "Save changes".

**Expected result**

The tutor finds every tool it calls in LiteRAG.

**Limitations / notes**

Change these names only when the tutor configuration is changed accordingly.

### Setting memory, logging and retention (`feat04`, `feat06`)

**What does it do?**

In the "Memory, logging & retention" section you decide what LiteRAG stores
about people and for how long.

**When do I use it?**

During setup and whenever the site's privacy requirements change.

**How to use it**

1. Open the LiteRAG settings page, section "Memory, logging & retention".
2. Important options:
   - "Enable long-term memory" only when the use case and consent are clearly
     defined.
   - Keep "Logging verbosity" as low as possible when detailed analysis is not
     needed ("Errors only", "Counts (no query text)" or "Full (store query
     text)").
   - Set "Query-log retention (days)" and "Conversation retention (days)"
     according to the site policy (0 = keep forever).
3. Click "Save changes".
4. After changing privacy text or backend storage, check the consent flow in
   the tutor.

**Expected result**

A scheduled task deletes expired log entries and long-unused conversations
daily. Without consent nothing is remembered; withdrawing consent empties the
stored memory.

**Limitations / notes**

The Moodle Privacy Provider exports and deletes LiteRAG data as part of Moodle
privacy processes.

### Indexing course content (`feat01`, `feat02`)

**What does it do?**

Course content reaches LiteRAG through "eLeDia.ai | AI Sources" and is then
available to the tutor as sources.

**When do I use it?**

When the tutor should give grounded answers for a course.

**How to use it**

Recommended flow:

1. Set LiteRAG's "Ingestion API key".
2. In "eLeDia.ai | AI Sources", select "LiteRAG (on this site)" as "Ingestion
   destination"; nothing else needs to be entered there.
3. Release courses or activities for ingestion.
4. Trigger ingestion in AI Sources or wait for the scheduled task.
5. Check the index status in AI Sources to confirm the course is indexed.
6. Ask a subject-specific test question in the course.

**Expected result**

The tutor answers for this course with source references to the released
content.

**Limitations / notes**

LiteRAG does not index courses directly from its own interface. If a course is
not indexed yet, the tutor may still answer generally but cannot provide
grounded answers from that course.
