# eLeDia.ai Tutor — User documentation

## Meta

This document describes **how learners, teachers and administrators work with
the eLeDia.ai Tutor (`block_elediaai_tutor`)**. It has two tasks: to explain
the product from the user's point of view and to document how the features
(`featXX` in `01-features.md`) are operated. It is the **source of truth for
the user experience**.

English version. The German version is `02-user-doc.de.md`; both say the same
and are changed together. `02-user-doc.md` without a language code is a
verbatim copy of this file. It only exists because `../help.php` reads it for
every language except German (`docsBase: en`); it is not edited on its own
(see `q25` in `04-tasks.md`). `../help.php` shows this text at runtime; this
Meta section does not appear there. Do not rename or move the files.

State: release 1.3.0 (`version.php` 2026120901), interface checked on
2026-12-09 on Moodle 5.2 with the Boost theme. The images are in
`screenshots/en/`; inventory and alt texts are in `screenshots.md`.

### Usage

#### For humans

Use this document to describe how people interact with the tutor, to keep
features understandable and usable, to record flows, steps and expected
results, and to check usability independently of the implementation. Guiding
question: how does a person experience this product?

#### For AI

- Treat this document as the source of truth for visible behaviour.
- No technical explanations.
- Consistent with `01-features.md` and `03-dev-doc.md`.
- If unclear, add a `qXX` to `04-tasks.md`.

### What belongs here

User flows, step-by-step operation, expected results, constraints from the
user's point of view, usage examples.

### What does not belong here

Implementation details and architecture (`03-dev-doc.md`), planning (GitLab
issue, steps of a story in `04-tasks.md`), bugs and test logs
(`05-quality.md`).

### Rules

- Every feature references a `featXX`.
- Plain, user-oriented language, no jargon, action-oriented instructions.
- Button and menu labels are written exactly as in the English interface
  (`lang/en`).
- Update as soon as visible behaviour changes (otherwise not "done").
- The sections "Target audiences", "Requirements and setup", "Privacy",
  "Limitations" and "FAQ and troubleshooting" stay second-level headings: the
  manual and the public guide are built from this document.
- Because `../help.php` shows everything after this Meta section, the
  template's working rules are kept here in the Meta section and not at the
  end of the document.

### Basic principle

This document explains how the product feels to its users, not how it is
built.

---

# Using the product — overview

The eLeDia.ai Tutor brings an AI tutor into Moodle: as a card in a course's
block region, as a sidebar next to the course content, on the Dashboard, as a
floating button on pages without a tutor block, as a page of its own and in
the Moodle App. The tutor explains, gives hints or quizzes you. It works with
the permissions of the person asking and only uses content this person may
see in Moodle.

## Target audiences

- **Learners** ask the tutor questions about the course, have things
  explained, get hints or let the tutor quiz them.
- **Teachers** provide the tutor in their course, give it a name, a welcome
  message, suggested questions and a knowledge base, and see in the AI
  analysis where learners struggle.
- **Administrators** set the site settings, tutor profiles and the privacy
  text, and decide what teachers may change per tutor.

## Main use cases

- Learners ask about content in a course and get answers that say what they
  rest on.
- Learners practise with the tutor: hints in steps instead of a finished
  solution, or a guided quiz with several questions.
- Teachers set up a tutor for their course in a few minutes.
- A cross-course tutor answers from a chosen set of courses and course
  categories.
- Teachers see where learners' questions point to gaps in the material.
- The site offers the tutor through a floating button on pages without a
  tutor block.

## Typical workflow

1. The administration sets up the tutor and decides what teachers may change.
2. A teacher adds the block **eLeDia.ai | AI Tutor** to the course and sets it
   up: name, welcome message, suggested questions, answer source.
3. A learner opens the course, sees the tutor's card and clicks **Ask a
   question** or a suggested question.
4. The tutor answers in the sidebar; the learner asks follow-up questions,
   changes the answer style or lets the tutor quiz them.
5. The teacher sees in the **AI analysis**, without names, how the tutor is
   used and where material is missing.

## Key concepts (user perspective)

- **Tutor block:** decides where the tutor appears, what it is called, how it
  presents itself and which material it answers from. A page holds at most
  one tutor block.
- **Answer source:** "Grounded in course materials" (the tutor answers from the
  ingested course material) or "General knowledge (LLM only)" (the tutor
  answers from the language model's general knowledge). In the second case the
  tutor shows the note "General knowledge mode — answers are not based on your
  course materials." at the top.
- **Knowledge base:** courses and course categories the tutor may answer from.
  Without a selection, it is the course the block sits in.
- **Answer style:** **Explain**, **Hints only** or **Quiz me**.
- **Conversation:** your questions and the tutor's answers. Conversations are
  saved and can be reopened, renamed and deleted in the conversation history.
- **Tutor profile (template):** a saved presentation of the tutor with
  colours, persona and welcome message that the administration applies to the
  site or to individual blocks.

## Requirements and setup

**Requirements**

- Moodle 4.5 to 5.2. This guide was checked on Moodle 5.2.
- The AI suite add-ons: AI Chat Engine (`local_elediaai_chatengine`), the MCP
  web service (`webservice_elediamcp`) and the suite core
  (`local_elediaai_core`). For answers from course material also AI Sources
  (`local_elediaai_sources`) and a connected AI service.
- Learners need the permission to use the tutor; teachers the permission to
  add and set up the block. The standard roles have these permissions.

**Setup by the administration**

1. Open *Site administration > Plugins > Blocks > eLeDia.ai | AI Tutor:
   Manage tutors*. The tutor's own pages carry a shared tab bar at the top:
   **Health**, **Settings**, **Tutors**, **Preview**, with links to
   **LiteRAG**, **AI Sources** and **MCP** when they are installed. (The
   menu entry *eLeDia.ai | AI Tutor* next to it opens the same settings as a
   plain Moodle settings page without the tab bar.)
2. Under **Settings**, choose one of the areas **Design**, **Conversation &
   display** or **Technical settings**. Under **Conversation & display** you
   decide, among other things, whether **Enable global chat**, **Enable course
   chat**, **Site-wide floating tutor** and **Allow LLM-only mode** are on, and
   you maintain the **Privacy guidelines text**.
3. Next to each value, **Allow override** decides whether teachers may change
   it for their tutor.
4. Under **Tutors** you apply a template to the site or to individual block
   instances (see "Tutor profiles and site settings" below).
5. The connection to the AI service, limits per person (such as messages per
   day) and the site-wide quiz lock are set in the AI Chat Engine settings
   (*Site administration > Plugins > Local plugins*). The note **Connection to
   the agent** under **Technical settings** points there.
6. For the tutor to answer from course material, ingest the course through AI
   Sources.

![Tutor configuration in the site administration, tab "Settings", area "Conversation & display" with the jump links "Enable chat" to "Privacy"; visible are the ticked values "Enable global chat", "Enable course chat", "Site-wide floating tutor" and "Allow LLM-only mode", each with default "Yes".](screenshots/en/shot16-configuration-conversation-en.png)

**Setup by teachers** is described under "Providing and setting up the tutor
in a course" (`feat17`).

## Privacy

- Your message and the course context go to the tutor service; Moodle keeps
  your conversations so that you can continue them. AI answers can be wrong.
  These notes are always available in the three-dot menu in the tutor's
  header under **Privacy guidelines**.
- The browser only talks to Moodle. Access keys and addresses of the AI
  service stay on the server.
- The tutor only sees what the person asking may see in Moodle.
- **Long-term memory** is off by default and only used after you opt in.
- **Delete all my tutor data** removes your conversations, the
  pseudonymised questions, your acknowledgement, the message count and the
  tutor's access key for you. Where the tutor service supports remote
  deletion, your transcripts are deleted there too; otherwise contact your
  administration. The record that AI answers were given to you and the site's
  usage accounting are kept and anonymised or removed after the period your
  administration has set.
- Confirming the privacy guidelines before first use is not required by
  default. The administration can switch it on with **Require confirmation on
  first use**.
- Teachers see feedback and analyses only in aggregate and without names; if
  fewer than 5 different persons contributed, the analysis shows no values.
- Details for operations are in `privacy.md`.

## Limitations

- The tutor does not replace a teacher. AI answers can be wrong; check
  important statements against the course material.
- Answers from course material are only possible when the course has been
  ingested. Otherwise the tutor answers from the language model's general
  knowledge (if the site allows it) or is not available.
- A page holds at most one tutor block. If a course already has one, **Add a
  block** does not offer the tutor there again.
- The tutor does not edit Moodle content for you and does not grade. In a
  quiz the tutor checks your answer; there are no points.
- During a running quiz the tutor may be locked (see "Lock during quizzes").
- Memories in long-term memory cannot be edited one by one in Moodle; tell the
  tutor in the conversation if something is wrong.
- The analyses show nothing as long as fewer than 5 different persons used the
  tutor in the period.

## FAQ and troubleshooting

**The tutor shows "General knowledge mode — answers are not based on your
course materials."** The course has not been ingested, or the tutor is set to
"General knowledge (LLM only)". Teachers see this in the setup under **Answer
source**. Ingest the course through AI Sources or choose a **Knowledge base**.

**There is no tutor card in the course.** Open the block drawer (button at the
top right below the navigation bar). If the card is not there either, the
course has no tutor block or it is hidden for your role.

**The tutor cannot be chosen in the block dialog.** The course already has a
tutor block; only one per page is possible.

**"Export conversation" is greyed out.** No conversation is open yet. Ask a
question first or open a conversation from the history.

**The tutor refuses my message and names a quiz.** You have a quiz attempt
open and the quiz lock applies. After submitting you can use the tutor again.

**The tutor does not answer or says the service is unavailable.** Try again
after a short while. If the error remains, the administration checks the
**Health** area in the tutor's configuration and the connection in the AI Chat
Engine.

**A setting cannot be changed in the block.** The administration has not
exposed the value for block instances; it follows the site setting.

**The AI analysis or the metrics show no values.** Fewer than 5 different
persons used the tutor in the chosen period. To protect them, no values are
shown. Choose a longer period.

**Answers only appear all at once after a wait.** The web server buffers the
streamed answer. The administration checks "Stream answers" in the AI Chat
Engine.

---

# Operating the features

Per feature: how you work with it. The images show the English interface with
the Boost theme; course content and your institution's texts may differ.

---

### Opening the tutor in a course and asking (`feat01`, `feat19`)

**What does it do?** In a course the tutor is a card in the block drawer:
picture or icon, name, one sentence introducing it, up to two suggested
questions and **Ask a question**. A click opens the tutor as a sidebar at the
right edge.

**When do I use it?** When you have a question about the course while
learning.

**Steps**

1. Open the course. If the block drawer is closed, open it with the button at
   the top right.
2. On the tutor's card, click **Ask a question** or one of the suggested
   questions.
3. Type your question into the field "Ask a question…" and press Enter or
   click the send icon. **Shift+Enter** adds a new line.
4. Read the answer and ask a follow-up question if needed.
5. **Close** (X) in the header closes the tutor.

![Course page "Klimawandel verstehen" with the block drawer open. It holds the tutor's card with an icon, the name "eLeDia.ai Tutor", the sentence "I answer your questions about this course and help you learn." and the button "Ask a question".](screenshots/en/shot07-course-with-block-en.png)

**Expected result** The sidebar shows the tutor's name and picture, the
welcome message, the line "Refers to: <course>" above the input and the answer
style. A suggested question is sent at once; **Ask a question** opens the
tutor with an empty field.

![Course page with the tutor sidebar "eLeDia.ai Tutor" open. At the top the note "General knowledge mode — answers are not based on your course materials.", below it the welcome message. At the bottom "Refers to: Klimawandel verstehen", the answer style "Explain", the hint "Shift+Enter for a new line" and the input field "Ask a question…". The header has icons for new conversation, more actions and close.](screenshots/en/shot01-chat-opened-en.png)

**Restrictions / notes**

- There is exactly one way in per tutor on a page: where a tutor block is on
  the page, no floating button appears beside it. On pages without a block
  (such as the profile or activities) the site-wide tutor offers a floating
  button in the lower corner, if the administration has switched it on.
- On an activity page the line above the input names the activity and the
  course; the activity then goes along with every question as context.
- From 80 % of the maximum message length a counter shows the characters left;
  a message that is too long cannot be sent.
- The suggested questions on the card only appear when teachers or the
  administration have added some.

---

### Header, menu and answer style (`feat13`)

**What does it do?** The tutor's header shows only **New conversation** (plus)
and **Close** (X) directly. Everything else is in the three-dot menu:
**Conversation history**, **Privacy guidelines**, **Export conversation** and
**Enlarge chat**. The answer style is a switch above the input field.

**Steps**

1. Click the three dots in the header to open the menu. Use the arrow keys to
   choose an entry; Escape closes the menu.
2. Click the answer style above the input field (for example **Explain**) and
   choose:
   - **Explain** — Short, accurate explanations of what you ask.
   - **Hints only** — Guiding questions or a first step instead of the
     solution; the hints get more concrete if you get stuck.
   - **Quiz me** — Practice questions on the topic: your answer is checked, and
     the difficulty adapts.
3. **New conversation** (plus) starts an empty conversation.

![Tutor sidebar with the three-dot menu open: "Conversation history", "Privacy guidelines", "Export conversation" (greyed out because no conversation is open yet) and "Enlarge chat".](screenshots/en/shot14-more-actions-en.png)

![Tutor sidebar with the answer style switch open: "Explain" is ticked, below it "Hints only" and "Quiz me", each with one explaining sentence.](screenshots/en/shot15-answer-style-en.png)

**Expected result** The chosen style applies from your next message. **Export
conversation** downloads the open conversation as a Markdown file with the
date, the questions and answers, their origin and sources, and the notice
that the answers were generated by AI.

**Restrictions / notes**

- If the tutor block fixes a style, the switch shows it with the note "Set by
  your teachers" and cannot be changed.
- **Export conversation** is greyed out as long as no conversation is open.
- **Enlarge chat** is only available with the suite's premium add-on.

---

### Conversation history, renaming and deleting (`feat01`, `feat13`, `feat20`)

**What does it do?** The conversation history shows your saved conversations
as a view of its own inside the tutor, grouped into **Today**, **Yesterday**,
**Last 7 days** and **Older**, each with title and date. A conversation's
title is its first question, cut to 60 characters.

**Steps**

1. Open the three-dot menu and choose **Conversation history**.
2. Click a conversation to continue it.
3. **Search conversations** filters the list. If nothing matches, **Reset
   search** shows all conversations again.
4. The pencil renames a conversation: Enter saves, Escape cancels. An empty
   title brings back the first question.
5. The bin deletes a conversation.
6. **Back** returns to the open conversation.

![Tutor sidebar showing the conversation history: at the top "Back" and "Conversation history", the search field "Search conversations", below it under "Today" the conversations "How do weather and climate differ?" and "What is the greenhouse effect?" with date and time, each with a pencil and a bin.](screenshots/en/shot04-conversation-history-en.png)

**Expected result** A deleted conversation disappears from the list; if it
was the open conversation, the tutor starts empty.

**Restrictions / notes**

- The history only appears when it is switched on for the site or the block.
- Course conversations only appear in their course, general conversations only
  in the general tutor. If you lose access to a course, its conversations are
  no longer available through the tutor.

---

### Answers with origin, actions and feedback (`feat14`, `feat20`)

**What does it do?** Right under every answer a quiet line says what it rests
on, such as "AI · general knowledge of the language model", "AI · from 2
course sources" or "AI · with Moodle data". Below it are icons to copy and for
**Helpful** and **Not helpful**. Under the newest answer suggestions follow:
the actions **Simpler**, **More detail**, **Example**, **Quiz me on this** and
**Answer again** in one line, and follow-up questions below. To keep the
answer in front, only some suggestions are shown at first; whatever does not
fit is under **More suggestions**.

**Steps**

1. For answers from course sources, click **Check origin**. The sources appear
   as cards with the kind of source, the activity's name, a verbatim quote and
   **Open**, which leads to the activity.
2. Click a suggestion or a follow-up question. The tutor sends the matching
   request in your name; the earlier answer stays.
3. Rate an answer with **Helpful** or **Not helpful**. With "Not helpful" you
   can pick a reason: Wrong, Unclear, Does not fit the question, Source missing
   or wrong, Other. Clicking the chosen button again takes the feedback back.
4. While an answer is being written, **Stop** ends it. If you have scrolled up,
   **New answer** takes you back down.

**Expected result** For every answer you see whether it comes from the course
material, from the language model's general knowledge or from Moodle data,
and you can carry on with one click.

**Restrictions / notes**

- The administration or your teachers can switch the suggestions and
  follow-up questions off or add their own follow-up questions.
- A source without an address shows its name only. Moodle data has no quote.
- Teachers see feedback only in aggregate and without names.

---

### Quiz, hints in steps and practice (`feat15`)

**What does it do?** **Quiz me** is a guided flow with several questions.
**Hints only** first gives a hint, on request a second one, and only then the
solution.

**Steps — quiz**

1. Choose **Quiz me** in the answer style, or **Quiz me on this** under an
   answer.
2. Under "How many questions?" choose 3, 5 or 10 questions and click **Start
   quiz** (or **Not now**).
3. Answer each question in the input field. A bar above the input shows which
   question you are at.
4. **End** ends the quiz at any time; **Keep practising** starts again.

**Steps — hints in steps**

1. Choose the answer style **Hints only** and ask your question.
2. **Next hint** asks for a more concrete hint.
3. **Show solution** asks for the solution.

**Expected result** After each answer the tutor gives feedback; at the end of
a quiz it sums up which topics seemed secure and which did not.

**Restrictions / notes**

- There are no points; the tutor checks the answer.
- If your teachers fixed the style on "Hints only", no solution is offered.
- Where self-study quizzes are available in the course, **Practise as a
  self-study quiz** leads to creating a self-study quiz on the topic of the
  conversation.

---

### Explain this to me (`feat14`)

**Steps** Mark text in the content of a page with a tutor. **Explain this to
me** appears below it. A click opens the tutor and asks for an explanation of
the marked text. With the keyboard, Tab reaches the button after marking;
Escape hides it.

**Restrictions / notes** Very long text is shortened, and you are told so. The
button is not offered beside a running quiz.

---

### Asking the tutor from the search line (`feat09`)

**Steps** Type your question into the line "Ask, find, open" in the
navigation bar (or open it with Ctrl+K or Cmd+K) and press Tab, or choose the
line "Ask the tutor: …" and press Enter.

**Expected result** The tutor on the page opens and asks the question as if
you had typed it there. If the site asks you to confirm the privacy
guidelines first, the question waits in the input field until you have
confirmed and sent it. On pages without a tutor the line does not offer one.

---

### Continuing a conversation (`feat11`)

**Steps** Follow a link to continue a conversation or the last conversation
(for example on the "Today" page of the eLeDia.ai theme).

**Expected result** The page opens where the conversation continues, with the
tutor open, the chosen conversation loaded and the focus in the input field.
If the course is no longer accessible or no tutor is there any more, no link
is offered.

---

### Light and dark (`feat10`)

When no colour is set for the tutor, it follows the appearance of the page:
with a theme in dark mode (such as eLeDia.ai) the tutor is dark too. Under
Boost it stays light. When the site or the block sets colours of its own, the
tutor stays as configured in both modes.

---

### Privacy guidelines, long-term memory and deletion (`feat04`, `feat08`)

**What does it do?** The privacy guidelines say briefly what happens with your
data. There you switch long-term memory on or off and delete your tutor data.

**Steps**

1. In the tutor's header, open the three-dot menu and choose **Privacy
   guidelines**.
2. **Learn more** unfolds the full text and folds it again.
3. Under "Long-term memory (optional)" the checkbox allows the tutor to
   remember information across conversations.
4. Where offered, **See what the tutor has remembered about me** shows the
   stored memories by category and notes on your conversations with course and
   date. If nothing is stored, it says "Nothing is stored."
5. **Delete all my tutor data** deletes your tutor data.

![Dialog "Privacy guidelines": a short notice that AI answers can be wrong, what goes to the tutor service and that Moodle keeps the conversations, followed by "Learn more". Then the section "Long-term memory (optional)" with the unticked checkbox "Allow the tutor to remember information across conversations (long-term memory)", the section "Deleting your data" and the button "Delete all my tutor data".](screenshots/en/shot05-privacy-notice-en.png)

**Expected result** If you switch long-term memory off, the tutor asks first,
because everything remembered is erased at once and for good. **Look first**
shows what is stored; cancelling or closing keeps memory switched on. After
deleting all data the tutor reports the result, also if deletion at the tutor
service failed.

**Restrictions / notes** The text of the privacy guidelines may come from your
institution and differ from the image. Long-term memory is only available when
the site offers it.

---

### Providing and setting up the tutor in a course (`feat17`, `feat03`)

**What does it do?** Teachers add the tutor as a block and set it up on one
page: name and picture, welcome message, suggested questions, answer source
and answer style. Everything else the administration exposes is in the
collapsed **Expert mode**. A **Live preview** shows the tutor as learners see
it.

**Steps — adding the block**

1. Switch on **Edit mode** at the top right.
2. Click **Add a block** in the block drawer.
3. Choose **eLeDia.ai | AI Tutor**.

![Dialog "Add a block" with an alphabetical list of available blocks, including "eLeDia.ai | AI Tutor"; at the bottom the button "Cancel".](screenshots/en/shot06-add-block-en.png)

**Steps — setting up**

1. In the block's actions menu (three dots), choose the entry for configuring
   the block. The page "Settings" opens with the tabs **Settings**, **Tutor**,
   **Preview** and **MCP tokens**.
2. Enter the **Persona name** and upload a **Conversation avatar** if you
   like.
3. Write the **Welcome message**.
4. Under **Suggested questions**, enter up to six questions: each with a
   **label** (the button text) and a **text sent** (without it, the label is
   sent).
5. Check **Answer source** and choose a **Knowledge base** of course
   categories and courses if needed.
6. Set **Default answer style** and **Allow style change**.
7. Click **Save changes**.

![Page "eLeDia.ai | AI Tutor | Settings (Klimawandel verstehen)" with the tabs "Settings", "Tutor", "Preview" and "MCP tokens", below it "Edit block instance" with a short explanation, the link "Help for eLeDia.ai Tutor", the field "Persona name" with "Climate Tutor" and the field "Conversation avatar". On the right the floating "Live preview" with the tutor "Climate Tutor", its welcome message and the questions "Greenhouse effect" and "Weather and climate".](screenshots/en/shot08-instance-settings-en.png)

![Fields "Welcome message" with "Hello! I am the Climate Tutor. I answer your questions about the materials of this course." and "Suggested questions" with an explanation; question 1 with label "Greenhouse effect" and text sent "What is the greenhouse effect?", question 2 with "Weather and climate" and "How do weather and climate differ?", questions 3 to 6 empty. On the right the live preview with the same values.](screenshots/en/shot11-instance-greeting-en.png)

![Lower part of the setup: "Answer source" with the note that the course has no ingested knowledge base, so only general knowledge is available, "Knowledge base" with "No selection" and a search field, "Default answer style" and "Allow style change" on "Use site default", the collapsed "Expert mode" and the buttons "Save changes" and "Cancel". The live preview is collapsed at the bottom right.](screenshots/en/shot09-instance-knowledge-base-en.png)

**Steps — expert mode**

1. Click **Expert mode** to unfold it (or press Enter).
2. Read the warning. It is followed by, among others, **Block settings**
   (**Block title**, **Pass course context**, **Daily message limit**,
   **Import / export this tutor…**), **Persona & system prompt** (Role, Tone,
   Audience, Custom instructions), colours and appearance, **Tutor
   customization** (among others **Display mode**, **Chat window width**,
   **Conversation history**, **Lock during quizzes**), icon and intent of the
   suggested questions, **Offers under the answer**, dashboard mode, **Launcher
   button** and **Logo & avatar**.
3. Empty fields follow the site settings.

![Unfolded "Expert mode": the warning "These values can change the appearance and behaviour of the tutor considerably. …", below it "Block settings" with "Block title" "eLeDia.ai | AI Tutor", "Pass course context" "Yes", "Daily message limit" "-1" and the button "Import / export this tutor…", then "Persona & system prompt" with the empty fields "Role", "Tone", "Audience" and "Custom instructions", and the start of "Accent colours".](screenshots/en/shot10-instance-expert-mode-en.png)

**Expected result** The live preview shows changes before you save, including
the line "Refers to". Nothing can be sent from the preview. After saving,
learners see the tutor like this in the course.

**Restrictions / notes**

- Each field only appears when the administration has exposed it for block
  instances.
- **Daily message limit**: -1 = site default, 0 = unlimited, otherwise
  messages per person and day.
- The **Live preview** can be moved and collapsed with the dash at its top
  right.
- Without ingested course material, **Answer source** shows only a note
  instead of a choice.

---

### Lock during quizzes (`feat07`)

**What does it do?** The tutor can refuse messages while a person has a quiz
attempt open; instead of an answer it names the quiz.

**Steps** In the expert mode of the setup, set **Lock during quizzes**:

- **Use site default** — whatever the tutor's site settings say.
- **As set in the chat engine** — the AI Chat Engine's site setting "Lock the
  chat during quizzes".
- **Lock** / **Do not lock** — for this tutor, regardless of the site.

**Expected result** Every open attempt counts, in every course. Preview
attempts and quizzes the person can no longer reach do not count. On the pages
of a running attempt the tutor only appears when **Do not lock** applies
explicitly. In quizzes with browser security (full screen pop-up with some
JavaScript security) and in Safe Exam Browser it never appears.

**Restrictions / notes** People with the permission to use the chat during
quizzes (teachers by default) are exempt.

---

### AI analysis in the course (`feat18`, `feat06`)

**What does it do?** The page **AI analysis** shows for a course, without
names, what the tutor achieves and where material is missing: **Metrics**,
**Feedback**, **Topics** and an **AI interpretation**.

**Steps**

1. In the course, open **More → AI analysis**.
2. Under **Period**, choose the last 7, 30 or 90 days.
3. Under **AI interpretation**, click **Generate analysis** to let the AI sum
   up what learners struggle with and suggest actions.
4. **Questions word for word in the course insights** leads to the suite's
   course insights.

![Page "eLeDia.ai | AI Tutor | AI analysis" in the course "Klimawandel verstehen": an explaining sentence, the selector "Period" with "Last 30 days", the link "Questions word for word in the course insights", the sections "Metrics" and "Topics" with the note that fewer than 5 different persons were involved and therefore no values are shown, "Feedback" with "Nobody has given feedback on an answer in this period yet." and "AI interpretation" with the button "Generate analysis".](screenshots/en/shot12-ai-analysis-en.png)

**Expected result** The sections show values as soon as enough different
persons are involved. Topics with little course material carry a note that
sources are missing, with a link to add them.

**Restrictions / notes** Each section only shows values when at least 5
different persons are behind them. Teachers with the permission for the
tutor's analysis or for the suite's course insights see the page.

---

### Tutor metrics (`feat12`)

**Steps** As an administrator, open *Site administration > Reports > Tutor
metrics*. Choose **Scope** (Whole site or a course with a tutor) and
**Period**.

![Page "Tutor metrics" under "Reports" in the site administration: an explaining sentence, the selectors "Scope" with "Whole site" and "Period" with "Last 30 days", the note that fewer than 5 different persons used the tutor and therefore no values are shown, and the sentence about deleting data older than 90 days.](screenshots/en/shot13-tutor-metrics-en.png)

**Expected result** Without names, the page shows among other things active
askers, the share of source-based answers, questions per conversation, the
error and refusal rate and the response time, and how often the tutor was
opened and its offers used. The page sets no target values.

**Restrictions / notes** If fewer than 5 different persons used the tutor in
the period, the page shows no values. Data older than the retention period of
the AI suite core is missing.

---

### Tutor profiles and site settings (`feat03`)

**What does it do?** The administration decides how the tutor presents itself
site-wide and what teachers may change per block. Templates bundle colours,
persona and welcome message.

**Steps**

1. In the tutor's configuration, open the tab **Tutors**.
2. Under **Templates**, apply a template to the site with the tick, export it
   or duplicate it. The plus creates a tutor, the upward arrow imports one.
3. Under **Block instances**, choose a template for each tutor block and click
   **Apply**; a block can also be exported and imported there.
4. Under **Settings → Design** you set colours, fonts, message bubbles,
   launcher button, footer and logo and avatar.

![Tab "Tutors" of the configuration: heading "Tutors" with buttons for creating and importing, below it "Templates" with five cards "eLeDia (default)", "Forest (green)", "Midnight (dark)", "High contrast" and "HAL 9000", each marked "PRESET", with a description of the tone (in German for four of them) and buttons to apply, export and duplicate.](screenshots/en/shot17-tutor-presets-en.png)

**Expected result** New tutor blocks use the site settings. A block only
differs in values that are exposed for block instances.

**Restrictions / notes**

- Welcome message, persona, suggested questions, launcher label and footer
  can be provided in several languages; each person sees their own language.
  The filter "Multi-language content" must be switched on. Example:
  `<span lang="de" class="multilang">Hallo!</span><span lang="en" class="multilang">Hello!</span>`
- **Chat window width**: standard, wide or extra wide; on small screens the
  window never gets wider than the screen.

---

### Proactive hints (pilot) (`feat16`)

A voluntary pilot, off by default. The administration switches it on under
**Conversation & display → Proactive hints (pilot)** and sets the lead time,
hints per person and week and the sending window. Teachers then switch it on
in the expert mode of their tutor (**Proactive hints in this course
(pilot)**).

Learners then get a Moodle notification when an assignment or quiz is due
soon and they have not submitted anything, or when nobody has replied to their
own forum question for 48 hours. The link **Ask the tutor about it** opens the
course with the tutor open and a prepared question in the input field;
nothing is sent until you send it. The hints can be turned off in the
notification preferences under **Hints from the tutor (pilot)**.

---

### Moodle App (`feat01`, `feat19`)

Because third-party blocks do not appear in the Moodle App as they do on the
web, the tutor provides a page of its own (`/blocks/elediaai_tutor/view.php`,
in a course with `?courseid=<course ID>`). Login, enrolment, permissions and
limits apply as on the web. With the site setting **Dashboard variant in the
app**, the tutor's entry in the app's main menu shows the welcome message and
suggested questions as on the Dashboard.

---

### No operation of their own (`feat02`, `feat05`)

- `feat02`: The tutor queries Moodle on behalf of the logged-in person and only
  sees what this person may see. There is nothing to operate.
- `feat05`: The block's technical name is `block_elediaai_tutor`. Nothing
  changes for users.

---

## Accessibility

The tutor can be operated by keyboard; menus close with Escape. New answers
are announced to screen readers, AI answers as "AI-generated answer". Reduced
motion is respected, and focus states are visible.
