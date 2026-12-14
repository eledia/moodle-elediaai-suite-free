# eLeDia.ai | AI Suite — User documentation

## Meta

This document describes how users interact with the plugin
"eLeDia.ai | AI Suite" (`local_elediaai_core`). It is the source of truth for
visible behaviour: flows, steps and expected results. No technical
explanations (`03-dev-doc.md`); consistent with `01-features.md`; anything
unclear becomes a `qXX` in `04-tasks.md`. Every feature section references a
`featXX`. Updated whenever visible behaviour changes.

The German file `02-user-doc.de.md` is the main version (`docsBase: de`);
this English version says the same. Next to them lies `02-user-doc.md`
without a language code. It was meant as an identical copy of the German
file but no longer is (`q19`). Since release 1.14.7 the suite's help page
picks the guide in the order: the person's language, parent languages,
English, and only then the file without a language code; because an English
version exists, the help page no longer serves `02-user-doc.md` for this
plugin. Checked against the running interface on 2026-12-09 (release 1.14.6,
Moodle 5.2, Boost theme); the help page (section "Reading a feature's
documentation") on 2026-12-11 with release 1.16.0. Reconciling
`01-features.md` remains open as `q09`.

---

# Using the product — overview

"eLeDia.ai | AI Suite" is the AI Suite shell: one roof over all eLeDia.ai AI
features. It contains no AI logic of its own; it bundles the features that
sibling plugins register into one visible suite with a shared launcher,
overview, documentation pages, audit and health page. Every actual AI action
runs through Moodle's AI subsystem.

## Target groups

- **Learners:** see only the AI features they are permitted to use, through
  the respective activity or block. The line "Ask, find, open" is available
  to them on every page.
- **Teachers and course leads:** open the AI Suite through the launcher,
  find their AI tools in one place and jump straight into each workflow.
- **Administrators:** enable and disable features, review the site's AI
  usage in the AI audit, control access to and retention of the logs, and
  check on the health page whether the suite is set up correctly.

## Main use cases

- Find and open the suite's AI tools in one place (launcher and AI Suite
  overview).
- On every page, find your own courses and the activities of the current
  course, or ask the tutor on the page a question (the line).
- Read the bundled documentation of an AI feature.
- Trace what AI was used for: what learners asked, what the AI did, every
  single AI request (AI audit).
- Decide who sees the audit, how long the logs are kept and how many tokens a
  person may use (administrators).
- Enable and disable features site-wide and check whether the suite is fully
  set up (administrators).

## Typical workflow

Taking teachers as an example:

1. While logged in, you open any page and click the AI Suite button in the
   navigation bar.
2. The AI Suite overview shows the features visible to you, grouped by
   purpose.
3. You narrow the tiles down with the search field, or read a tile's
   documentation via its book.
4. A click on a tile with an arrow opens the tool.
5. If the audit is open to you, you later see there which topics learners in
   your course asked about and where the material does not carry.

## Core concepts (user perspective)

- **Launcher:** the button with the robot icon in the navigation bar; it
  opens the AI Suite overview.
- **AI Suite overview and tiles:** one tile per AI feature, grouped by
  purpose into sections. A tile with an arrow opens a tool; a tile's book
  opens the feature's documentation.
- **The line:** the "Ask, find, open" field on every page, also reachable
  with Ctrl+K.
- **AI audit:** evaluation of AI usage from three separate logs (questions
  and answers, actions of the AI, credit counters).
- **Feature switches:** administrators enable or disable each feature
  site-wide without uninstalling plugins.
- **Health:** page on which each suite plugin reports whether it is working
  and set up.

### Connected features

The AI Suite shows features that sibling plugins register themselves (as of
2026-12-09, overview of this installation): AI Activity Search, AI
Questions, AI H5P Author, AI Course Author, AI Course Tools, Teacher Tools
(create content); The line, Elli | AI Learning Scenario, AI chat, AI Suite
Premium, AI Tutor, Learning path, Self-study quizzes (support learners); AI
submission feedback, AI free-text question (assess and give feedback); AI Sources,
AI Translation, LiteRAG (material and sources); AI Audit, AI transparency,
eLeDia.ai theme, Model Context Protocol (operate and account). Which
tiles an installation shows depends on installed plugins, licences and
permissions; details and acceptance criteria are in `01-features.md`.

## Requirements and setup

- Moodle 5.2 with the AI subsystem enabled. The AI audit builds
  on Moodle's AI register and needs at least Moodle 5.0.
- At least one configured AI provider (e.g. OpenAI) under
  *Site administration > AI > AI providers*. Without an AI provider the tiles
  appear, but AI actions fail.
- No API keys are kept in the plugin; control of the AI providers stays in
  Moodle.
- The suite's settings live under *Site administration > Plugins > Local
  plugins > eLeDia.ai | AI Suite*. The audit, retention and AI credit limit
  settings also appear, identically, on the suite page "Access and
  retention".
- The launcher and the overview are visible to users with the capability
  "Use the AI Suite launcher and overview" (default: managers, teachers,
  non-editing teachers). Custom roles receive it via "Define roles".

### What you do NOT have to do

- Navigate through *Site administration > AI* for feature settings — the
  cogwheel on the tile leads straight to the feature's settings page.
- Keep your own API keys in the plugin — everything runs through Moodle's
  AI providers.
- Juggle two navigation patterns — every suite page uses the same shell with
  the same header and navigation.

## Privacy

The suite keeps three separate logs, each with its own retention (set under
"Access and retention"):

- **Questions and answers** are stored without a name; a pseudonym stands in
  for the person. Teachers see topics and questions in the course view, not
  who asked. Shortest retention.
- **Actions of the AI** (something was graded, created, sent) are recorded
  with the person on whose behalf the AI acted. After the retention window
  the personal link is removed; the action itself is kept. Longest
  retention.
- **Credit counters** record consumption per person, against which the AI
  credit limits are checked.

Administrators can additionally control who sees the audit, whether names
are anonymised in the display, and whether prompts, responses, error details
and token values are shown. Prompts can contain personal data. Details are
in `privacy.md`.

## Limitations

- The suite shell answers no AI requests itself and ships no AI provider; it
  bundles what sibling plugins register.
- The AI audit shows only what was logged: Moodle's register knows no
  component, and the suite's own log ends at its retention window.
- The line only finds what the person may open themselves: their own
  courses, and in the current course only visible, available activities.
- A tile without bundled documentation has no book; "coming soon" and
  "installable" tiles have none either.
- Translations outside the suite (DeepL filter) and indexing do not appear
  in the credit audit; they do not pass the credit chokepoint.

## FAQ and troubleshooting

- **I cannot see the AI button in the bar.** Either the capability "Use the
  AI Suite launcher and overview" is missing (learners do not see it by
  default), or you are not logged in. It never appears on login, pop-up and
  maintenance pages.
- **A tile does not react to clicks.** Tiles without a tool of their own
  open nothing; the hint on the tile says where to find the feature. Locked
  and disabled features open nothing either.
- **A feature has disappeared.** It was probably disabled. Administrators
  still see its tile, dimmed, with the switch set to off, and can enable it
  again there.
- **Ctrl+K does not open the line.** If the cursor is in a form field or the
  editor, Ctrl+K belongs to the field (in the editor: insert link). Click
  "Ask, find, open" in the bar instead.
- **The audit is empty.** No AI actions have been logged yet, or the
  retention window has already removed older entries.
- **Opening a page directly shows an error.** The suite's pages check
  capability and feature switches; a disabled feature reports that instead
  of opening.

---

# Using the features

## For students

### The line: ask, find, open (`feat17`)

**What does it do?**
A field on every page for finding and opening your courses and the
activities of the course you are in. If a tutor is present on the page, you
can ask it a question from here. The line is available to every logged-in
person, including learners.

**When do I use it?**
When you want to get to a course or activity quickly without clicking
through the navigation, or want to ask the tutor on the page a question.

**How to use it**

1. Click "Ask, find, open" in the navigation bar (on narrow screens the
   magnifier) or press Ctrl+K (Mac: Cmd+K).
2. Type. Hits appear in groups: "In this course", "Courses", the tutor and
   "Actions".
3. Choose with the arrow keys and open with Enter, or click.
4. Tab hands the typed text to the tutor on the page as a question.
5. Esc closes the line; focus returns to the trigger.

**Expected result**
The chosen page opens, or the tutor answers the question as if typed there.

![Course page "Understanding climate change" with the open line and the query "greenh": under "In this course" the page "The greenhouse effect" (01 Basics) and the file "Worksheet: Greenhouse gases" (04 Materials), below them under "eLeDia.ai Tutor" the offer "Ask the tutor: 'greenh'"; at the bottom the key hints choose, open, ask the tutor, close.](screenshots/en/shot07-line-matches-en.png)

If the line finds nothing, the tutor offer remains:

![Open line on the course page "Understanding climate change" with the question "Why is the earth getting warmer?": at the top, selected, the offer "Ask the tutor", below it "Nothing found for 'Why is the earth getting warmer?'".](screenshots/en/shot08-line-ask-tutor-en.png)

**Limitations / notes**

- The line only finds what you may open yourself: your courses, and in the
  current course only visible, available activities.
- If the cursor is in a form field or the editor, Ctrl+K belongs to the
  field; click the trigger instead.
- "Open grades" and "Open participants" appear only in a course and only
  with the permission. "Switch to dark"/"Switch to light" exists only under
  a theme that ships a colour mode (the eLeDia.ai theme); Boost lacks the
  action.
- On touch devices a close button in the field replaces the key hints.
- Guests do not get the line; neither do login, pop-up and maintenance
  pages, nor the window of a secured quiz.
- **For administrators:** disable it via the switch on the tile "The line"
  on the overview, or under *Site administration > Plugins > Local plugins >
  eLeDia.ai | AI Suite*, section "Features", checkbox "The line" (default:
  enabled).

---

## For teachers

### Opening the AI Suite: the launcher (`feat01`)

**What does it do?**
A small button with a robot icon in the top navigation bar that opens the AI
Suite overview. It is the suite's only icon in the bar.

**When do I use it?**
When you want to open one of your AI tools or see which AI features are
available to you.

**How to use it**

1. While logged in, open any Moodle page.
2. Click the robot in the bar (in Boost between the "Ask, find, open" field
   and the user menu).

![Navigation bar in the Boost theme with the site name "Campus" and "Dashboard" on the left; on the right notifications, messages, the "Ask, find, open" field with the shortcut ⌘K, the AI Suite button and the user menu.](screenshots/en/shot02-launcher-en.png)

**Expected result**
The AI Suite overview appears with every
feature visible to you.

**Limitations / notes**

- Visible only with the capability "Use the AI Suite launcher and overview"
  on the site or in any course; the same capability protects the overview.
- Not visible to guests, or on login, pop-up, embedded and maintenance
  pages.
- The launcher deliberately has no fly-out — the choice lives on the
  overview.

---

### AI Suite overview (`feat04`)

**What does it do?**
A central tile overview of all registered AI features, grouped by purpose:
**Create content**, **Support learners**, **Assess and give feedback**,
**Material and sources**, **Operate and account**. Each tile shows name, short
description and, where applicable, a beta badge; tiles with their own tool
are clickable and carry an arrow after the name.

**When do I use it?**
When you are looking for an AI feature, want to open a tool, or want to know
where a feature is found in Moodle.

**How to use it**

1. Open the AI Suite through the launcher.

   ![AI Suite overview in the Boost theme as seen by a teacher: search field "Search the AI features" with the placeholder "What do you want to do?", below it the sections Create content, Support learners, Assess and give feedback, Material and sources, and Operate and account with tiles such as AI Questions, The line, AI Tutor, AI submission feedback, AI Sources and eLeDia.ai theme; some tiles carry a beta badge, each has a book icon for its documentation at the bottom right.](screenshots/en/shot01-overview-en.png)

2. Type in the search field "Search the AI features" to filter — the search
   covers name, description, details and group name and appears as `?q=…`
   in the address. If nothing matches, "Show everything again" returns to
   the full overview.
3. Click a tile with an arrow: the tool opens.

**Expected result**
Tiles with a tool lead there; tiles without a tool say in their hint where
to find the feature (for instance in a course's activity chooser). Planned
features show "Coming soon"; missing external plugins show administrators an
install hint.

**Limitations / notes**

- Within a section, tiles are sorted alphabetically; a section without a
  visible tile does not appear.
- Features behind a capability you lack do not appear at all; if no feature
  is visible, the page says so instead of showing an empty list.
- **What only administrators see** (capability "Change site
  configuration"): release and version per tile, an on/off switch (see
  "Enabling and disabling features"), a cogwheel to the feature's settings,
  and the **Audit** and **Health** tabs at the top of the page.

---

### Reading a feature's documentation (`feat04`)

**What does it do?**
At the bottom right of a tile sits a book. It opens the feature's bundled
documentation on a page of the AI Suite ("Documentation: …" with the feature's name),
in the same tab.

**When do I use it?**
When you want to know what a feature does, how to use it and what it
requires, before or while you work with it.

**How to use it**

1. On the overview, click the book on a tile.

   ![Suite page "eLeDia.ai | AI Suite | Documentation: AI Tutor" with the tabs Overview, Audit and Health; below them the guide "eLeDia.ai | AI Tutor — User documentation" with the sections Using the product — overview, Target groups (students, teachers, administrators) and the start of Main use cases.](screenshots/en/shot09-doc-page-en.png)

2. Read; the "Overview" tab in the header or "Back to AI Suite" at the end
   of the page leads back.

**Expected result**
The page shows the plugin's guide in the language you have set in Moodle. If
that version is missing, the version of the parent language follows, then
the English one and finally the plugin's default version.

**Limitations / notes**

- Everyone who sees the tile sees the book, including on disabled and
  unlicensed tiles: reading is always possible. A plugin can additionally
  decide itself who may read its guide, for instance teachers in their
  course.
- The "Overview" tab, the suite's other tabs and "Back to AI Suite" are
  shown only to people who may open the AI Suite overview.
- Opened from a course (for instance via "Help for AI Sources" in AI
  Sources), the guide appears inside the course: with the course name as
  heading, the course navigation and the heading "Documentation: …" with the feature's name,
  without the AI Suite's header and tabs.

  ![Course page "Understanding climate change" with the course navigation Course, Settings, Participants, Grades, Activities and More, course index closed; below it the heading "Documentation: AI Tutor" and the guide "eLeDia.ai | AI Tutor — User documentation" with the sections Using the product — overview, Target groups (students, teachers, administrators) and the start of Main use cases; no AI Suite header and no tabs.](screenshots/en/shot13-help-page-in-course-en.png)

- If a plugin ships no documentation, its tile has no book; "coming soon"
  and "installable" tiles have none either.
- Several tiles of the same plugin lead to the same page.

---

### AI audit: the overview (`feat05`)

**What does it do?**
The suite's **Audit** tab answers four questions, one view each: what
learners asked, what the AI did, every single AI request, and who is allowed
to read all of that. Below them are the totals ("How much AI was used":
requests, failed, summarise and explain, tokens) and consumption per feature
("Which feature is being used").

**When do I use it?**
When you need an overview of how much and for what AI was used on the site,
and want to move on from there into the individual views.

**How to use it**

1. Open the **Audit** tab in the AI Suite (visible only with the matching
   permission).

   ![Audit overview "AI audit" with the four cards What learners asked, What the AI did, Every AI request, and Access and retention; below them the figures 5 requests, 0 failed, 0 summaries and explanations, 1 801 tokens, and the bar "AI Tutor, 1 407, 7 requests".](screenshots/en/shot10-audit-overview-en.png)

2. Click one of the four cards, or use the audit navigation tabs.

**Expected result**
Authorised people see the overview and the four views; whoever may not see
the audit sees neither tab nor cards — there are no dead links.

**Limitations / notes**

- Who sees the audit is set by administrators under "Access and retention"
  (see below).
- The totals come from Moodle's own AI register (all plugins, whole
  lifetime); the per-feature split from the suite's own turn log (last 30
  days).

---

### Audit: What learners asked (`feat05`)

**What does it do?**
Per course: which topics your material could not answer, and where it exists
and still does not carry. The entry point is the list "Courses with AI
questions", ordered by volume; the share on the right is the uncovered part.

**When do I use it?**
When you want to find out where your course material has gaps that learners
fill with questions to the AI.

**How to use it**

1. Open "What learners asked" in the audit.

   ![Audit view "What learners asked": card "Courses with AI questions" with the time filters 7 days, 30 days (selected) and semester, and the course "Understanding climate change" with 2 questions from 1 person, 100% not covered.](screenshots/en/shot04-what-learners-asked-en.png)

2. Choose the window: 7 days, 30 days or semester.
3. Click a course to see its topics, gaps and questions.

**Expected result**
A course list ordered by volume; the higher the uncovered share, the more a
look into the course is worth it.

**Limitations / notes**

- Questions are stored pseudonymously; the view shows topics and questions,
  not who asked.
- The list reaches as far as the retention of questions and answers.

---

### Audit: What the AI did (`feat05`)

**What does it do?**
The action log: every action the assistant carried out through a tool — a
written grade, a created activity, a sent message — and the person on whose
behalf it ran. Questions and answers are not here.

**When do I use it?**
When you need to trace what the AI changed or sent in Moodle on someone's
behalf.

**How to use it**

1. Open "What the AI did" in the audit.
2. Read the figures at the top (actions, of those writing, failed,
   people).
3. Narrow the list if needed: All, Only writing, Only errors.

**Expected result**
The actions, newest first; without entries an empty state ("Nothing to
display").

**Limitations / notes**

- The personal link is removed after the configured window; the action
  itself is kept.

---

### Audit: Every AI request (`feat05`)

**What does it do?**
Two lists, because there are two logs: the suite's requests (which feature
asked, what was asked and answered, what the answer was grounded on, status,
service/model, tokens) and, below, Moodle's own register for AI outside the
suite. They do not overlap.

**When do I use it?**
When you want to check individual AI requests, for instance a failed request
or an answer that was not covered by the material.

**How to use it**

1. Open "Every AI request" in the audit.

   ![Audit view "Every AI request": in the table "Requests from the suite" (filter set to a time range) two rows of the feature eLeDia.ai | AI Tutor in the course "Understanding climate change", source Model, topic Simulation, status succeeded, service "Simulator (no language model)"; below it the list "AI outside the suite" from Moodle's register, showing "Nothing to display" for the filtered range.](screenshots/en/shot03-every-ai-request-en.png)

2. Use the quick filters above the suite list: All, Chat turns, Generate
   text, Not covered by material, Only errors; "Filters" offers further
   narrowing (e.g. time range).
3. Open long texts via the eye icon ("Show full text") in a dialog.
4. Export the list as CSV via "Download table data as".

**Expected result**
Per row: time, feature, origin, content name, topic, prompt, response,
status, service/model and tokens (prompt/response); failed rows are marked.

**Limitations / notes**

- The suite list deliberately has no actor column: a chat turn is logged
  without a user ID, and nothing here resolves the pseudonym.
- Which columns show content (prompt, response, error details, tokens) is
  controlled by administrators under "Access and retention" — this also
  applies to the export.
- Prompts can contain personal data — handle accordingly.

---

## For administrators

### Audit: Access and retention (`feat05`, `feat12`)

**What does it do?**
The audit's settings page: who may read it, how much of a request is shown,
how long each of the three logs is kept, and the AI credit limits.

**When do I use it?**
When setting up the suite, and whenever who sees the audit or how long logs
are kept should change.

**How to use it**

1. Choose "Settings" on an audit page or open "Access and retention" in the
   audit (requires the capability "Change site configuration"); identical
   under *Site administration > Plugins > Local plugins > eLeDia.ai | AI
   Suite*.

   ![Settings page "Access and retention" with the selector "Who may view the audit" (users with Moodle AI usage report permission), the display options for prompts, responses, error details and token values, the three retention windows (personal link on actions 730 days, questions and answers 90 days, credit counters 90 days) and the section AI credit limits with token limits per hour, day and month for student and teacher, all set to 0.](screenshots/en/shot11-access-retention-en.png)

2. Set who sees the audit: "Users with Moodle AI usage report permission",
   "Teachers for their own courses, plus AI usage report users" or "Site
   administrators only".
3. Optionally enable "Anonymise users in the audit".
4. Choose the visible parts: prompts, AI responses, error details, token
   values.
5. Set the three retention windows (personal link on actions, questions and
   answers, credit counters; 0 = indefinitely).
6. Save.

**Expected result**
Display and export follow the chosen settings immediately.

**Limitations / notes**

- With "Teachers for their own courses, plus AI usage report users"
  selected, teachers see only entries from courses where they are enrolled
  as teachers.
- Anonymisation affects the display only; Moodle core keeps the user ID in
  its tables unchanged.
- The provenance record is configured in the AI Transparency plugin.

---

### AI credit limits (`feat12`)

**What does it do?**
Limits how many tokens a person may spend on the suite's AI requests per
hour, day and month. Two groups with their own limits: **Student** (everyone
without a teacher assignment) and **Teacher** (site administrators and
everyone holding a role with the archetype teacher, non-editing teacher,
manager or course creator in any context).

**When do I use it?**
When AI consumption per person should be limited, for instance to match an
agreed daily cap.

**How to use it**

1. Open "Access and retention", section "AI credit limits".
2. Enter the limits per hour, day and month in tokens for each group; `0`
   removes a limit.
3. Save.

**Expected result**
Limits are enforced server-side before an external AI request is sent;
whoever reaches a limit receives an error message naming the window.

**Limitations / notes**

- New installations start with a daily limit of 800,000 tokens for students
  and 2,700,000 tokens for teachers (calculated for the model gpt-oss-120b);
  hourly and monthly limits start at 0. Upgrading keeps stored values.
- If billing is usage-based and no daily cap was agreed, set both daily
  limits to `0`.
- Parallel requests cannot overdraw a limit; actual usage is corrected
  after the response.

---

### Enabling and disabling features (`feat07`)

**What does it do?**
Disable individual AI features site-wide without uninstalling the plugin.
Two equivalent ways, both changing the same setting of the feature.

**When do I use it?**
When a feature should not be used on the site, or may be used again.

**How to use it**

1. Use the switch on the feature's tile on the AI Suite overview — with
   JavaScript the tile changes immediately; with the keyboard: Tab to the
   switch, Space or Enter.
2. Or under *Site administration > Plugins > Local plugins > eLeDia.ai | AI
   Suite*, section "Features", change the checkbox and save.

**Expected result**
The disabled feature disappears for everyone but administrators from the
overview, launcher and navigation; its pages report it is switched off.
Administrators still see the tile, dimmed, with the switch set to off.

**Limitations / notes**

- The AI disclosure (tile "AI transparency", legal requirement), the
  eLeDia.ai theme and announced features ("coming soon", "installable") have
  no switch.
- Every change appears in the configuration log (*Reports > Config
  changes*).

---

### Health of the suite

**What does it do?**
The **Health** tab ("How the suite is doing") shows one line per check that
a suite plugin reports about itself: working, worth knowing, not set up,
switched off or broken — with an explanation and a link to the matching settings. Nothing
there is guessed on a plugin's behalf.

**When do I use it?**
After setup and after updates, to check whether all suite plugins are
working and set up.

**How to use it**

1. Open the **Health** tab in the AI Suite (administrators).

   ![Health page "How the suite is doing" with twelve status cards: at the top the note "1 check(s) report a fault or a warning; 2 not set up yet", below it "Worth knowing" for the privacy notice, "Not set up" for the ingestion destination and exposed services, and "Working" for the rest, such as the chat backend with "Simulator active"; most cards carry a Settings button.](screenshots/en/shot12-health-en.png)

2. Read the cards marked "Worth knowing" or "Not set up" and jump straight
   to the cause via "Settings".

**Expected result**
An honest overview of whether the suite is fully set up; the summary at the
top counts faults, warnings and missing setup.

**Limitations / notes**

- The page shows only checks that the suite's plugins report themselves; a
  plugin without a check of its own does not appear.
- There is no `featXX` for this page in `01-features.md` yet (`q15` in
  `04-tasks.md`).

---

### Developer page: installed components (`feat14`)

**What does it do?**
`/local/elediaai_core/developer.php` carries the section "Installed
components": every suite plugin with release, version and status — including
those without a tile, such as the chat engine. Below, the page renders the
suite's design system against this installation.

**When do I use it?**
When you need to know which suite plugins are installed in which version and
what status they have.

**How to use it**

1. Enable "Show developer documentation" in the suite's settings (*Site
   administration > Plugins > Local plugins > eLeDia.ai | AI Suite*, section
   "For developers").
2. Open `/local/elediaai_core/developer.php` (requires the capability
   "Change site configuration").

   ![Developer page "Development" (excerpt) with the Environment section (Moodle 5.2.2+, PHP 8.3.30, theme boost) and the table "Installed components": 22 suite plugins with release, version and status, nearly all "Active", some "Active (no switch)", Model Context Protocol "Disabled in Moodle"; below it the link "Change the feature switches".](screenshots/en/shot06-developer-page-en.png)

**Expected result**
Environment, component table and design tokens; the status follows the
feature switches, and "Change the feature switches" leads to the settings.

**Limitations / notes**

- With "Show developer documentation" disabled, calling the page directly
  shows an error instead of the page.
