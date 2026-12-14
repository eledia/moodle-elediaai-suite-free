# eLeDia.ai | AI Sources — User documentation

## Meta

This document describes **how administrators and teachers work with AI
Sources**: the product from the user's point of view and how each feature
(`featXX` in `01-features.md`) is used. It is the **source of truth for the
user experience**. Structure follows the guide skeleton in the DevFlow README
and the template `docs/02-user-doc.de.md` (revision `8968967`); title and
language follow the suite's editorial guide
(`docs/redaktionsleitfaden-benutzerdoku.md` in the repository) and the glossary.

### Use

- For people: record interactions, steps and expected results; check usability
  independently of the implementation.
- For AI: source of truth for visible behaviour. No technical explanations.
  Consistent with `01-features.md` and `03-dev-doc.md`. When unclear, add a
  `qXX` to `04-tasks.md`.
- Belongs here: user flows, steps, expected results, constraints from the
  user's point of view, examples. Does not belong here: implementation
  (`03-dev-doc.md`), planning (GitLab issue, `04-tasks.md`), bugs and test logs
  (`05-quality.md`).

### Languages, runtime and images

- German version: `02-user-doc.de.md`. Both versions say the same and are
  changed together.
- `02-user-doc.md` (no language code, `docsBase: de`) was an identical copy of
  the German version until 2026-12-09, kept because the help page `help.php`
  and the free package read that name. It does not yet carry the later
  corrections, the new title, chapter names and glossary terms. See
  `04-tasks.md` q10, q15 and q18.
- The help page hides this meta section and resolves image paths relative to
  `docs/`.
- Images: `screenshots/en/`; inventory and alt texts in `screenshots.md`.
  Captured on 2026-12-09 on a local Moodle 5.2 site with the Boost theme,
  release 1.6.11, on the synthetic site "Campus" in the course "Understanding
  climate change" (CLIMATE-101), the English twin of the German course
  "Klimawandel verstehen" (KLIMA-101) used for the German images. The
  ingestion destination there was not fully set up and the course was not
  released, so the images show the state "Nothing indexed yet".

### Mapping to `01-features.md`

Ingestion destination `feat01`, releasing courses `feat02`, selecting
activities `feat03`, what is read `feat04`, the index follows the course
`feat05`, index status `feat06`, status display and reindexing `feat07`, dry
run `feat08`, tenant `feat09`, part of the eLeDia.ai suite `feat10`.

### Rules

- Every feature references a `featXX`; plain, action-oriented language.
- Button and menu names are given exactly as the English interface shows them.
- The sections "Target groups", "Requirements and setup", "Privacy", "Limitations"
  and "FAQ and troubleshooting" stay second-level headings; PluginFlow checks
  them.
- Update whenever visible behaviour changes.

---

# Using the product — overview

## Target groups

AI Sources decides which content of your Moodle site the AI tutor may use as a
source. Administrators release courses, teachers pick the activities within
them. The plugin keeps the knowledge base up to date in the background;
teachers do not need to export anything for normal course changes.

- **Administrators:** set up the plugin, choose the ingestion destination,
  release courses, keep an eye on the index and reindex when needed.
- **Managers and other permitted roles:** set the release on a course, unless
  course marking is locked.
- **Teachers:** decide per activity what the AI tutor may use, see the index
  status and check in the dry run what would be sent. Otherwise they edit their
  course as usual.

## Main use cases

- Add pilot courses to the AI tutor's knowledge base, then release whole
  categories.
- Exclude individual activities of a course from the AI.
- Check whether a file was processed, and see why not if it was not.
- Before releasing, see exactly which text would go to the knowledge base.
- Switch the ingestion destination and clear the old one in an orderly way.

## Typical workflow

1. The administrator chooses the ingestion destination and completes its
   settings.
2. They add one or more pilot courses.
3. Moodle processes the ingestion in the background (cron).
4. Teachers open **More** → **AI Sources** in the course, exclude activities the
   tutor should not use, and check the index status.
5. When needed, the administrator queues released courses together or reindexes
   a single course.
6. After the pilot, the administrator releases categories or adds more courses.

## Core concepts (user perspective)

- **Ingestion destination:** where course content goes — the external service
  "eLeDia.ai ingestion API" or "LiteRAG" on the same site. Exactly one
  destination is active at a time.
- **Releasing a course:** only released courses are sent at all. Without a
  release nothing happens.
- **Selecting an activity:** in a released course the teacher decides per
  activity. Without a decision, the site setting "Activities without a
  decision" applies.
- **Index status:** shows per activity whether the destination accepted,
  processed or rejected the content.
- **Dry run:** shows what would be sent for an activity, without sending
  anything.

## Requirements and setup

**Requirements**

- Moodle 4.5 to 5.2.
- The plugin "eLeDia.ai | AI Suite" is installed.
- An ingestion destination: credentials for the eLeDia.ai ingestion API, or the
  plugin "eLeDia.ai | LiteRAG" with its ingestion key set on the same site.
- Moodle cron is running. Without cron, all ingestion stays queued.
- Permissions: settings and reindexing require site administration. Activity
  selection in a course is granted by default to editing teachers and
  managers.

**Installation**

1. Copy the plugin folder to `local/elediaai_sources`.
2. Run the Moodle upgrade, from site administration or on the command line.
3. Open the settings: **Site administration** → **Plugins** → **Local
   plugins** → **eLeDia.ai | AI Sources**. When the suite interface is present,
   the page appears as the **AI Sources** tab next to **Health**, **Tutor
   setup**, **LiteRAG** and **MCP**.

**Settings at a glance**

| Area | Setting | Effect |
|---|---|---|
| Destination | **Ingestion destination** | eLeDia.ai ingestion API (external service) or LiteRAG (on this site); the default is LiteRAG |
| Destination: eLeDia.ai ingestion API | **Service base URL**, **API key** | only needed for the ingestion API, see `feat01` |
| Destination: LiteRAG | — | nothing to set |
| Connection | **Allow private AI Sources target** | allows private hosts, internal service names and non-standard ports |
| Course selection | **Include all categories**, **Ingested course categories**, **Pilot courses** | which courses are released, see `feat02` |
| Course selection | **Activities without a decision** | opt-out (default) or opt-in, see `feat03` |
| Course selection | **Lock course marking (test phase)** | only pilot courses and categories count |
| Course selection | **Read on-screen text from SCORM packages** | reads the on-screen text in addition to the narration (currently Articulate Storyline); default: enabled |
| Limits | **Max Document Size (MB)** | default 20; see `feat04` |
| Limits | **Request Timeout (seconds)** | default 30 |

After saving, the suite's **Health** tab shows under "Ingestion destination"
whether the chosen destination is fully set up.

## Privacy

- **What is sent:** the readable content of released, selected activities that
  are visible to learners goes to the chosen ingestion destination, together
  with details for assigning it: title, the site address, an identifier of the
  site derived from it, course ID, activity ID, the activity's address and type.
- **Contributions by participants:** approved entries in database and glossary
  activities and pages of shared wikis may contain contributions by
  participants and are sent along.
- **What is never sent:** quiz questions, answers, feedback and hints;
  submissions; forum posts; feedback activities; personal wikis; group content
  in separate groups; database and glossary entries that are not approved.
- **What the plugin stores:** who last changed an activity's selection, and
  when. Moodle's privacy functions export and delete this link to the person;
  the decision itself remains.
- **Where to:** with LiteRAG the content stays on the same site. With the
  eLeDia.ai ingestion API it goes to the service at the configured address.
  Each installation determines the controller, legal basis, data processing
  agreement and storage location itself.
- **Removal:** deselecting, hiding or deleting an activity or a course removes
  its content from the active destination. A previous destination is only
  emptied with **Clear previous destination**.
- Free text in course material can also contain personal data. Before
  releasing, check whether course content contains names or other personal
  details.

## Limitations

- Only **one** ingestion destination is active at a time; running several in
  parallel is not intended.
- Forums, assignments, feedback and URLs are not read; they appear as "Not
  supported" in the activity selection. The site front page is never ingested.
- From quizzes only the name and description go into the knowledge base, never
  questions or solutions.
- Which file formats are processed is decided by the destination. Text, HTML
  and PDF are always offered, further formats only when the destination accepts
  them.
- The dry run shows the content as it would be sent **now**, not the wording of
  an older version already in the index.
- Switching destinations does not clear the previous destination automatically.
- Only with the eLeDia.ai ingestion API does an activity count as "Indexed"
  after its processing is confirmed; LiteRAG reports immediately.
- Everything runs on Moodle cron. Changes therefore take effect with the next
  background run, not instantly.

## FAQ and troubleshooting

**Nothing arrives in the index.**
Check in this order: Is the ingestion destination set up (**Health** tab,
entry "Ingestion destination")? Is the course released (pilot courses,
categories, the course field "AI Sources", lock of course marking)? Is Moodle
cron running?

**Message "The selected ingestion destination is not configured. Please
complete its settings."**
For the ingestion API the base URL or the API key is missing. For LiteRAG the
plugin or its ingestion key is missing, or LiteRAG is disabled.

**The dry run says "Would not be sent".**
The reason is shown below, for example "Course is not marked for ingestion.",
"Activity is not selected for ingestion." or "Activity is hidden from
learners; not part of the index." Fix the reason given.

**An activity shows "Error".**
A readable reason appears below the status, for example "The file could not be
read (for example an encrypted or damaged PDF, or a page limit exceeded)."
Temporary errors are retried at the next nightly reconcile. Unreadable content
is only sent again once the file changes.

**The "AI Sources" menu item is missing in the course.**
It only appears with the permission to select activities, not while course
marking is locked, and not when AI Sources is disabled in the suite's
feature list.

**The service runs under an internal name or port and cannot be reached.**
Enable **Allow private AI Sources target**, but only inside a trusted internal
network.

**After cloning the site, the ingestion API no longer receives anything.**
The API key is stored encrypted with the site key. If that key is missing
after the clone, enter the API key again.

**The site address has changed.**
The site identifier is derived from its address. A new address therefore
counts as a new tenant; the courses must be ingested again.

---

# Using the features

### Choosing, setting up and switching the ingestion destination (`feat01`)

**What does it do?**
You decide where course content is sent: to the external eLeDia.ai ingestion
API or to LiteRAG on the same site.

**When do I use it?**
During setup and when you want to switch destinations.

**How to use it**

1. Open **Site administration** → **Plugins** → **Local plugins** →
   **eLeDia.ai | AI Sources**.
2. In the **Destination** section, set **Ingestion destination** to either
   **eLeDia.ai ingestion API (external service)** or **LiteRAG (on this
   site)**.
3. For the ingestion API, enter the **Service base URL** without a trailing
   path (for example `https://rag.example.com`) in the section **Destination:
   eLeDia.ai ingestion API**, and click **Click to enter text** next to **API
   key** to enter the key.
4. For LiteRAG there is nothing to enter here.
5. Click **Save changes**.

![Settings page "eLeDia.ai | AI Sources" with the button "Settings" and the tabs Health, Tutor setup, LiteRAG, AI Sources (active) and MCP. A green status card says "Released courses are indexed" and "There are currently no released courses waiting for indexing." with the button "Open reindex". Below it the "Destination" section: "Ingestion destination" is set to "eLeDia.ai ingestion API (external service)", the default being "LiteRAG (on this site)"; the explanation says exactly one destination is active at a time and switching re-indexes every marked course into the new one.](screenshots/en/shot05-settings-target-en.png)

**Expected result**

The chosen destination is active. The **Health** tab shows under "Ingestion
destination" whether it is reachable and fully set up. After a switch, all
released courses are ingested into the new destination.

**Limitations / notes**

- You do not set the tenant. It is derived from the site address (`feat09`).
- The previous destination is not cleared when switching, because it is often
  unreachable at that point. To tidy up, the reindex page then offers the
  section **Clear the previous destination** (`feat07`).
- The API key is stored encrypted.

**Common mistakes**

- Entering a base URL with a path such as `…/documents/upsert`. The plugin adds
  the paths itself.
- Choosing the ingestion API without an API key: the destination counts as not
  set up and nothing is sent.

---

### Releasing courses (`feat02`)

**What does it do?**
Only released courses are added to the knowledge base. You release courses
centrally through categories and pilot courses, or individually on the course.

**When do I use it?**
For a pilot with a few courses, and afterwards to release whole categories.

**How to use it**

Centrally in the settings:

1. Open the settings of **eLeDia.ai | AI Sources** and go to the **Course
   selection** section.
2. Under **Pilot courses**, pick individual courses via **Search courses**, or
   under **Ingested course categories** pick whole categories via **Search**.
   Subcategories are included.
3. Alternatively, enable **Include all categories**. Then every category counts,
   including categories created later.
4. Click **Save changes**.

![Settings section "Course selection" with the sentence "Opt-in rules that decide which courses may be sent to the RAG service.": "Include all categories" is off, nothing is selected under "Ingested course categories" and "Pilot courses" (fields "Search" and "Search courses", default "None" for both). "Activities without a decision" is set to "Included until the teacher excludes them (opt-out)". Each setting has an explanatory text. The remaining settings of the card are below the visible area.](screenshots/en/shot06-settings-course-selection-en.png)

On the course:

1. In the course, open **Settings** and expand the **AI tutor** section.
2. In the **AI Sources** field, choose:
   - **Default** — the central settings apply;
   - **Include** — the course is always ingested;
   - **Exclude** — the course is never ingested.
3. Save the course settings.

![Section "AI tutor" of the course settings: the field "AI Sources" is set to "Default". The help text explains that it decides whether this course's content is sent to the AI tutor's knowledge base: "Default" follows the site-wide settings (course categories and pilot courses), "Include" always sends, "Exclude" never sends.](screenshots/en/shot01-course-field-ai-sources-en.png)

**Expected result**

Released courses are ingested in the background. While something is waiting,
the status card on the settings page says "Released courses waiting for
indexing" or "Released courses only partly indexed".

**Limitations / notes**

- The order of checks is: first the lock of course marking, then the course
  field **AI Sources**, then pilot courses and categories. A course set to
  **Exclude** therefore stays out even in a released category.
- With **Lock course marking (test phase)** only pilot courses and categories
  count; the course field has no effect and teachers cannot change it. The
  stored course values are kept and take effect again when you remove the lock.
- The site front page is never ingested.

---

### Selecting activities (`feat03`)

**What does it do?**
In a released course, teachers decide per activity whether it goes into the AI
tutor's knowledge base.

**When do I use it?**
When the tutor should not use certain material, such as outdated scripts or
solution sheets.

**How to use it**

On the course page "AI Sources":

1. In the course, open **More** → **AI Sources**. The page is called "AI
   Sources — activity selection".
2. Activities are listed by course section. Flip the switch at the end of a row
   to include or exclude an activity.
3. For a whole section, use **Include all** or **Exclude all**.
4. **Reset** returns a single decision to the site default. The link only
   appears on rows that already have a decision.
5. In long courses, narrow the list with **Filter activities**.

![Page "AI Sources — activity selection" in the course "Understanding climate change" with the link "Help for AI Sources", the sentence that changes take effect with the next background run, and the notice "New activities are included automatically until excluded here." Course status "Nothing indexed yet" with Indexed 0, Processing 0, Errors 0, below it "All documents are finished; nothing is being processed." and the field "Filter activities". Activities are grouped into the sections General, Basics, Discussion, In depth and Materials: three pages and two files with the switch on; the forums "Announcements" and "Questions and discussion" and one URL are greyed out, marked "Not supported" with the switch off. Each row carries the badge "Unknown" and the link "Dry run"; sections with supported activities have "Include all" and "Exclude all".](screenshots/en/shot02-activity-selection-en.png)

In the activity's editing form:

1. Open the activity's settings.
2. Expand the **eLeDia.ai | AI Sources** section.
3. Tick or untick **Include in the AI tutor's knowledge base** and save.

![Section "eLeDia.ai | AI Sources" in the editing form of a page with the ticked checkbox "Include in the AI tutor's knowledge base" and a help icon.](screenshots/en/shot03-activity-form-en.png)

**Expected result**

Flipping a switch is saved at once; the page confirms "Selection for "…"
saved." Adding to or removing from the destination follows with the next
background run.

**Limitations / notes**

- An explicit decision always applies, regardless of the site setting.
- The site setting **Activities without a decision** only covers activities
  without a decision: with **Included until the teacher excludes them
  (opt-out)** they are included, with **Not included until the teacher selects
  them (opt-in)** they are not. The notice at the top of the page names the
  current setting.
- Only what is explicitly excluded is removed. Changing the site setting never
  deletes anything from the index.
- Duplicating and restoring carry over the decision, but not the index state.
  The copy initially counts as not indexed.
- Activity types the plugin cannot read are greyed out and marked "Not
  supported".
- While course marking is locked, the selection is not available.

---

### What is read (`feat04`)

**What does it do?**
AI Sources reads the learning content of every supported activity as text.

**When do I use it?**
It works automatically. Knowing it helps you judge what the tutor knows.

**How to use it**

No separate operation. Whether an activity can be read is shown in the activity
selection; exactly what is read is shown in the dry run (`feat08`).

**Expected result**

Read are: book, database, folder, glossary, H5P, IMS content package, text and
media area, lesson, page, quiz, file, SCORM, Video Time, wiki and workshop.

**Limitations / notes**

- Quiz: only name and description, never questions, answers, feedback or hints.
  H5P: questions without marking the correct answer.
- Database, glossary, wiki: only approved content or content readable by all.
- Folders and SCORM packages yield several documents. From SCORM packages the
  captions are read and, when **Read on-screen text from SCORM packages** is
  enabled, the on-screen text too.
- Text and HTML above the **Max Document Size (MB)** are shortened; larger
  binary files such as PDF are skipped. Every file not sent leaves a note with
  the reason.

---

### The index follows the course (`feat05`)

**What does it do?**
Changes in the course reach the knowledge base by themselves.

**When do I use it?**
Always, without doing anything.

**How to use it**

Edit your course as usual.

**Expected result**

- Activities that are created, changed or deleted are ingested or removed in
  the background; so are book chapters, glossary entries, lesson pages, wiki
  pages, database entries and changes to quizzes.
- Hidden activities (or activities in hidden sections) are removed from the
  index; making them visible brings them back.
- If you remove files from a folder, exactly those disappear from the index.
- When a course is deleted, its content is removed from the destination, later
  if the destination was unreachable at that moment.
- Unchanged content is not sent again.
- A nightly reconcile catches everything that triggers no event, such as a
  changed list of categories.

**Limitations / notes**

- Deletions the destination does not carry out at once are retried up to ten
  times with growing pauses. Until then the tutor can still find the content.
  The reindex page lists them under **Pending deletions**.

---

### Index status of an activity (`feat06`)

**What does it do?**
The activity selection shows, per activity and for the whole course, what is in
the index.

**When do I use it?**
When you want to check whether some material has reached the tutor.

**How to use it**

1. In the course, open **More** → **AI Sources**.
2. Read **Course status** and the counters **Indexed**, **Processing** and
   **Errors** at the top.
3. Read the badge below each activity's name.
4. While documents are being processed, **Refresh status** appears; use it to
   check the state right away.

![Page "AI Sources — activity selection" after indexing: course status "Indexed" with Indexed 5, Processing 0, Errors 0 and the sentence "All documents are finished; nothing is being processed." The three pages and the two files in the sections Basics, In depth and Materials carry the green badge "Indexed" and a switch that is on. Forums, question bank, AI chat, Elli learning scenario, assignment, AI submission feedback and URL carry the grey badge "Nothing to index", the note "Not supported" and a switch that is off. Every row has the link "Dry run".](screenshots/en/shot09-activity-selection-index-status-en.png)

**Expected result**

| Display | Meaning |
|---|---|
| **Queued** | Accepted by the destination, processing not yet confirmed. If "Next attempt: …" appears below, the destination is retrying a temporary error. |
| **Processing** | The destination is processing the content right now. |
| **Indexed** | Confirmed by the destination. For folders and SCORM only once all files are confirmed. |
| **Error** | Processing failed; the reason is shown below. |
| **Not confirmed** | Accepted but not confirmed within 24 hours; sent again at the next reconcile. |
| **Status not available** | The status could not be retrieved; the last known state is shown. |
| **Nothing to index** | Checked, but nothing that can be sent. |
| **Unknown** | No state yet, for example right after creation or in a course not yet ingested. |
| **Hidden – not in the index** | Hidden from learners and therefore not in the index. |

The **Course status** reads "Processing", "Partly indexed", "Indexed",
"Error" or "Nothing indexed yet".

**Limitations / notes**

- With the ingestion API, "Indexed" means confirmed by the destination. With
  LiteRAG an activity is indexed immediately.
- The status is checked in the background every five minutes. **Refresh
  status** asks at most every 30 seconds per course; a faster click shows "The
  status was refreshed just now. Please try again in … seconds."

---

### Status display and reindexing (`feat07`)

**What does it do?**
Administrators see whether released courses are waiting to be ingested, and can
reindex them together or one at a time.

**When do I use it?**
After releasing new courses, after errors, or when the destination has lost
data.

**How to use it**

Status card:

The settings page shows a status card at the top:

- "Released courses are indexed" — nothing is waiting. The button **Open
  reindex** leads to the reindex page.
- "Released courses waiting for indexing" or "Released courses only partly
  indexed" — the button **Index released courses now** queues the affected
  courses as background tasks.

Reindexing one course:

1. Open the reindex page via **Open reindex** or via **Site administration** →
   **Plugins** → **Local plugins** → **eLeDia.ai | AI Sources: Reindex**.
2. Under **Manual course reindex**, enter the numeric **Course ID** and click
   **Reindex Course**.
3. The next page names the course. Choose **Reindex Course Content** or
   **Reindex Course Content (force)**. **Cancel** goes back without doing
   anything.

![Page "Reindex Course Content" under the AI Sources tab with the sentence "Queue released courses for indexing or reindex one course manually by Moodle course ID.", the section "Manual course reindex" (field "Course ID", button "Reindex Course") and the section "Dry run for a single activity" (field "Activity id (cmid)", button "Open dry run"). No course is waiting, so there is no status card.](screenshots/en/shot07-reindex-page-en.png)

![Confirmation before reindexing the course "Understanding climate change" with the buttons "Reindex Course Content" and "Reindex Course Content (force)", a note that the plain reindex skips unchanged activities while force re-sends everything, and the button "Cancel".](screenshots/en/shot08-reindex-confirmation-en.png)

**Expected result**

The page lists the result per activity ("Success", "Skipped", "Error" or
"Queued") and ends with a message such as "… activity(ies) accepted by the
destination; processing is confirmed within a few minutes." Unsupported or empty
activities are skipped. Errors in single activities do not stop the course run.

Further sections of the reindex page (shown only when relevant):

- Status card with **Index released courses now** while courses are waiting.
- **Clear the previous destination** after a switch: checks whether the old
  destination answers, asks for confirmation ("Remove the documents of …
  course(s) from …?") and queues the removal per course in the background. It
  changes nothing at the new destination.
- **Recent ingestion errors** per activity with course, module, details and
  date. Previously indexed content stays in the index.
- **Pending deletions** with source ID, status ("Waiting" or "Given up"),
  attempts, next attempt and last error. "Given up" means the destination
  refuses permanently, or the ten attempts are used up. Such content must be
  removed at the destination.

![Page "Reindex Course Content" under the AI Sources tab with the sections "Manual course reindex", "Dry run for a single activity" and "Pending deletions". The explanation mentions retries every five minutes, at most 10 times, and explains "Given up". The table with the columns Source ID, Status, Attempts, Next attempt and Details lists 16 deletions "(with all sub-documents)" with the status "Waiting": nine with 0 attempts, seven with 1 attempt and the detail "No answer from the destination". The source IDs are hidden.](screenshots/en/shot11-reindex-pending-deletions-en.png)

The source IDs are hidden in the image because they contain the address of the
test site.

**Limitations / notes**

- **Force** sends unchanged content again too. Use it when the destination has
  lost data.
- A course with errors stays marked as not ingested, so that a later reconcile
  tries again.

---

### Dry run of an activity (`feat08`)

**What does it do?**
The dry run shows what would be sent to the knowledge base for an activity
right now. Opening it sends nothing.

**When do I use it?**
Before releasing, or when an activity does not reach the tutor.

**How to use it**

1. In the activity selection, click **Dry run** in the activity's row.
2. Alternatively (administrators): on the reindex page, enter the **Activity id
   (cmid)** under **Dry run for a single activity** and click **Open dry run**.
   The activity ID is the number a source ID ends with; the error list names it
   too.
3. **Back to the activity selection** returns to the course.

![Dry run of the page "The greenhouse effect": the sentence "What would be sent to the knowledge base for this activity right now. Nothing is sent by opening this page.", the activity name as a link with the type "Page", the badge "Would not be sent" with the reason "Course is not marked for ingestion.", destination "eLeDia.ai ingestion API (external service)", in the index "Not in the index.", "Documents (0)" with "Nothing would be sent for this activity." and the link "Back to the activity selection". The source ID below the activity name is hidden.](screenshots/en/shot04-dry-run-en.png)

The source ID is hidden in the image because it contains the address of the
test site; the dry run shows it in full below the activity name.

**Expected result**

- The **verdict**: "Would be sent", "Would be removed from the index" or "Would
  not be sent", with the reason.
- **Destination** and **In the index**: for example "Not in the index.",
  "Identical to what is in the index", an older version, a record of the
  previous destination, or a failed last attempt.
- For content that would be sent: the **Content fingerprint**, the **Metadata
  sent alongside** and every document with type, size and its content verbatim,
  as it would be sent. Binary content such as PDF is described, not printed.
- For packages with audio or video, an additional **Accessibility** finding:
  how many media files carry captions and which do not. Video with sound needs
  captions; for audio without a picture a transcript shipped with the package
  is enough.

![Dry run of the page "The greenhouse effect" with the green badge "Would be sent": destination "LiteRAG (on this site)", in the index "Identical to what is in the index" with the time it was sent, the content fingerprint and a note that a reindex would skip the unchanged activity and "force" sends it anyway. The table "Metadata sent alongside" lists title, tenant_id, site_url, course_id, cmid, module_url and module_type; "Documents (1)" shows one text/html document of 489 bytes with its HTML content verbatim. Below it the link "Back to the activity selection". The values of tenant_id, site_url and module_url and the source IDs are hidden.](screenshots/en/shot10-dry-run-would-be-sent-en.png)

The source IDs and the values of `tenant_id`, `site_url` and `module_url` are
hidden in the image because they contain the address of the test site.

**Limitations / notes**

- The wording of an older version already in the index cannot be shown; only
  its fingerprint is stored.
- For large packages the dry run takes a moment.
- Teachers need the same permission as for the selection. While course marking
  is locked, the dry run is available to administrators only.

---

### Tenant from the site address (`feat09`)

**What does it do?**
Every document sent carries an identifier of your site. This lets the service
keep the content of different sites safely apart.

**When do I use it?**
It works automatically.

**How to use it**

Nothing to do. The identifier is derived from the site address.

**Expected result**

The service assigns documents, deletions and status checks to your site.

**Limitations / notes**

- If the site address changes, it counts as a new tenant; the courses must be
  ingested again. Deletions queued before the change of address are refused by
  the destination; that content must be removed at the destination.

---

### Part of the eLeDia.ai suite (`feat10`)

**What does it do?**
AI Sources fits into the shared interface of the eLeDia.ai suite.

**When do I use it?**
For setup, monitoring, and when you need help.

**How to use it**

- The settings and reindex pages appear under the suite's **AI Sources** tab;
  the activity selection stays in the familiar course interface.
- **Help for AI Sources** on the activity selection opens this guide. Outside a
  course the help page is reserved for administrators.
- The **Health** tab shows under "Ingestion destination" whether the
  destination is set up and reachable. Once it is set up, it also lists the
  "Document formats" and, whenever there is something to report, "Documents
  being processed", "Activities with errors", problems with the "Processing
  status", "Pending deletions" and "Courses waiting to be indexed".

**Expected result**

You reach settings, reindexing, help and the health report in one place.

**Limitations / notes**

- If AI Sources is disabled in the suite's feature list, the course menu
  item and the reindex page are not offered; the settings are kept.
