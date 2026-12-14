# eLeDia.ai | AI Tutor — User documentation

## Meta

This document describes **how learners, teachers and administrators work with
the eLeDia.ai Tutor (`block_elediaai_tutor`)**. It has two tasks: to explain
the product from the user's point of view and to document how the features
(`featXX` in `01-features.md`) are operated. It is the **source of truth for
the user experience**.

English version. The German version is `02-user-doc.de.md`; both say the same
and are changed together. At runtime the AI Suite's help page
(`/local/elediaai_core/doc.php?component=block_elediaai_tutor`) shows this file
for every language without a version of its own; it reads
`02-user-doc.<language>.md`, then the parent language, then
`02-user-doc.en.md` and only last `02-user-doc.md`. This Meta section does not
appear there. `02-user-doc.md` without a language code was a verbatim copy of
this file for the former `../help.php` (removed since release 1.3.1); it is no
longer verbatim, is only read as the last fallback and is not edited here (see
`q25`, `q30` and `q32` in `04-tasks.md`). Do not rename or move the files.

State: release 1.5.1 (`version.php` 2026121101). Interface checked on Moodle
5.2 with the Boost theme on 2026-12-09, the AI Course Author card (`feat21`)
on 2026-12-11. Structure, title and terms follow DevFlow revision `8968967`,
the suite's editorial guide (`docs/redaktionsleitfaden-benutzerdoku.md` in the
monorepo) and the glossary (`moodle-glossar`). The images are in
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
- Button and menu labels are written in "…" exactly as in the English
  interface (`lang/en`), also where they differ from the glossary.
- Update as soon as visible behaviour changes (otherwise not "done").
- Chapters, their names and their order follow the guide structure
  (DevFlow README); in the part "Using the features" the roles "For
  students", "For teachers" and "For administrators" group the feature
  sections (editorial guide).
- The sections "Target groups", "Requirements and setup", "Privacy",
  "Limitations" and "FAQ and troubleshooting" stay second-level headings: the
  manual and the public guide are built from this document.
- Because the help page shows everything after this Meta section, the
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

## Target groups

- **Students** ask the tutor questions about the course, have things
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
2. A teacher adds the block "eLeDia.ai | AI Tutor" to the course and sets it
   up: name, welcome message, suggested questions, answer source.
3. A learner opens the course, sees the tutor's card and clicks "Ask a
   question" or a suggested question.
4. The tutor answers in the sidebar; the learner asks follow-up questions,
   changes the answer style or lets the tutor quiz them.
5. The teacher sees in the "AI analysis", without names, how the tutor is
   used and where material is missing.

## Core concepts (user perspective)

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
- **Answer style:** "Explain", "Hints only" or "Quiz me".
- **Conversation:** your questions and the tutor's answers. Conversations are
  saved and can be reopened, renamed and deleted in the conversation history.
- **Tutor profile (template):** a saved presentation of the tutor with
  colours, persona and welcome message that the administration applies to the
  site or to individual blocks.

## Requirements and setup

**Requirements**

- Moodle 4.5 to 5.2. This guide was checked on Moodle 5.2.
- The AI suite add-ons: "eLeDia.ai | AI Chat Engine", the web service "Model
  Context Protocol" and the suite core "eLeDia.ai | AI Suite". For answers
  from course material also "eLeDia.ai | AI Sources" and a connected AI
  service. For the AI Course Author card (`feat21`) also "eLeDia.ai | AI Course
  Author".
- Learners need the permission to use the tutor; teachers the permission to
  add and set up the block. The standard roles have these permissions.

**Setup by the administration**

1. Open *Site administration > Plugins > Blocks > eLeDia.ai | AI Tutor:
   Manage tutors*. The tutor's own pages carry a shared tab bar at the top:
   "Health", "Settings", "Tutors", "Preview", with links to
   "LiteRAG", "AI Sources" and "MCP" when they are installed. (The
   menu entry *eLeDia.ai | AI Tutor* next to it opens the same settings as a
   plain Moodle settings page without the tab bar.)
2. Under "Settings", choose one of the areas "Design", "Conversation &
   display" or "Technical settings". Under "Conversation & display" you
   decide, among other things, whether "Enable global chat", "Enable course
   chat", "Site-wide floating tutor" and "Allow LLM-only mode" are enabled, and
   you maintain the "Privacy guidelines text".
3. Next to each value, "Allow override" decides whether teachers may change
   it for their tutor.
4. Under "Tutors" you apply a template to the site or to individual block
   instances (see "Tutor profiles and site settings" below).
5. The connection to the AI service, limits per person (such as messages per
   day) and the site-wide quiz lock are set in the AI Chat Engine settings
   (*Site administration > Plugins > Local plugins*). The note "Connection to
   the agent" under "Technical settings" points there.
6. For the tutor to answer from course material, ingest the course through AI
   Sources.

![Tutor configuration in the site administration with the tabs "Health", "Settings", "Tutors", "Preview", "LiteRAG", "AI Sources" and "MCP"; "Settings" and the area "Conversation & display" are selected, with the jump links "Enable chat" to "Privacy", including "Proactive hints (pilot)". Visible are the ticked values "Enable global chat", "Enable course chat", "Site-wide floating tutor" and "Allow LLM-only mode", each with default "Yes" and an explanation.](screenshots/en/shot16-configuration-conversation-en.png)

**Setup by teachers** is described under "Providing and setting up the tutor
in a course" (`feat17`).

## Privacy

- Your message and the course context go to the tutor service; Moodle keeps
  your conversations so that you can continue them. AI answers can be wrong.
  These notes are always available in the three-dot menu in the tutor's
  header under "Privacy guidelines".
- The browser only talks to Moodle. Access keys and addresses of the AI
  service stay on the server.
- The tutor only sees what the person asking may see in Moodle.
- **Long-term memory** is disabled by default and only used after you opt in.
- "Delete all my tutor data" removes your conversations, the
  pseudonymised questions, your acknowledgement, the message count and the
  tutor's access key for you. Where the tutor service supports remote
  deletion, your transcripts are deleted there too; otherwise contact your
  administration. The record that AI answers were given to you and the site's
  usage accounting are kept and anonymised or removed after the period your
  administration has set.
- Confirming the privacy guidelines before first use is not required by
  default. The administration can enable it with "Require confirmation on
  first use".
- Teachers see feedback and analyses only in aggregate and without names; if
  fewer than 5 different persons contributed, the analysis shows no values.
- Details for operations are in `privacy.md`.

## Limitations

- The tutor does not replace a teacher. AI answers can be wrong; check
  important statements against the course material.
- Answers from course material are only possible when the course has been
  ingested. Otherwise the tutor answers from the language model's general
  knowledge (if the site allows it) or is not available.
- A page holds at most one tutor block. If a course already has one, "Add a
  block" does not offer the tutor there again.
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
"General knowledge (LLM only)". Teachers see this in the setup under "Answer
source". Ingest the course through AI Sources or choose a "Knowledge base".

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
"Health" area in the tutor's configuration and the connection in the AI Chat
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

# Using the features

Per feature: how you work with it. The images show the English interface with
the Boost theme; course content and your institution's texts may differ.

---

## For students

### Opening the tutor in a course and asking (`feat01`, `feat19`)

**What does it do?** In a course the tutor is a card in the block drawer:
picture or icon, name, one sentence introducing it, up to two suggested
questions and "Ask a question". A click opens the tutor as a sidebar at the
right edge.

**When do I use it?** When you have a question about the course while
learning.

**How to use it**

1. Open the course. If the block drawer is closed, open it with the button at
   the top right.
2. On the tutor's card, click "Ask a question" or one of the suggested
   questions.
3. Type your question into the field "Ask a question…" and press Enter or
   click the send icon. **Shift+Enter** adds a new line.
4. Read the answer and ask a follow-up question if needed.
5. "Close" (X) in the header closes the tutor.

![Course page "Understanding climate change" as seen by a learner, with the sections "General" (forum "Announcements"), "Basics", "Discussion" and "In depth" and the block drawer open. It holds the tutor's card with an icon, the name "eLeDia.ai Tutor", the sentence "I answer your questions about this course and help you learn." and the button "Ask a question".](screenshots/en/shot07-course-with-block-en.png)

**Expected result** The sidebar shows the tutor's name and picture, the
welcome message, the line "Refers to: <course>" above the input and the answer
style. A suggested question is sent at once; "Ask a question" opens the
tutor with an empty field.

![Course page "Understanding climate change" as seen by a learner, with the tutor sidebar "eLeDia.ai Tutor" open. At the top the note "General knowledge mode — answers are not based on your course materials.", below it the welcome message "Hi! I am your eLeDia.ai Tutor. Ask me about your courses, assignments or anything you are studying." At the bottom "Refers to: Understanding climate change", the answer style "Explain", the hint "Shift+Enter for a new line", the input field "Ask a question…" and "Powered by eLeDia.ai". The header has icons for new conversation, more actions and close.](screenshots/en/shot01-chat-opened-en.png)

**Limitations / notes**

- There is exactly one way in per tutor on a page: where a tutor block is on
  the page, no floating button appears beside it. On pages without a block
  (such as the profile or activities) the site-wide tutor offers a floating
  button in the lower corner, if the administration has enabled it.
- On an activity page the line above the input names the activity and the
  course; the activity then goes along with every question as context.
- From 80 % of the maximum message length a counter shows the characters left;
  a message that is too long cannot be sent.
- The suggested questions on the card only appear when teachers or the
  administration have added some.

---

### Header, menu and answer style (`feat13`)

**What does it do?** The tutor's header shows only "New conversation" (plus)
and "Close" (X) directly. Everything else is in the three-dot menu:
"Conversation history", "Privacy guidelines", "Export conversation" and
"Enlarge chat". The answer style is a switch above the input field.

**When do I use it?** When you want to start a new conversation, reach
further actions or decide how the tutor answers.

**How to use it**

1. Click the three dots in the header to open the menu. Use the arrow keys to
   choose an entry; Escape closes the menu.
2. Click the answer style above the input field (for example "Explain") and
   choose:
   - "Explain" — Short, accurate explanations of what you ask.
   - "Hints only" — Guiding questions or a first step instead of the
     solution; the hints get more concrete if you get stuck.
   - "Quiz me" — Practice questions on the topic: your answer is checked, and
     the difficulty adapts.
3. "New conversation" (plus) starts an empty conversation.

![Tutor sidebar in the course "Understanding climate change" as seen by a learner, with the three-dot menu open: "Conversation history", "Privacy guidelines", "Export conversation" (greyed out because no conversation is open yet) and "Enlarge chat".](screenshots/en/shot14-more-actions-en.png)

![Tutor sidebar with the answer style switch open: "Explain" is ticked, below it "Hints only" and "Quiz me", each with one explaining sentence.](screenshots/en/shot15-answer-style-en.png)

**Expected result** The chosen style applies from your next message. "Export
conversation" downloads the open conversation as a Markdown file with the
date, the questions and answers, their origin and sources, and the notice
that the answers were generated by AI.

**Limitations / notes**

- If the tutor block fixes a style, the switch shows it with the note "Set by
  your teachers" and cannot be changed.
- "Export conversation" is greyed out as long as no conversation is open.
- "Enlarge chat" is only available with the suite's premium add-on.
- Teachers also see "AI analysis" in the menu (see "AI analysis in the
  course").

---

### Conversation history, renaming and deleting (`feat01`, `feat13`, `feat20`)

**What does it do?** The conversation history shows your saved conversations
as a view of its own inside the tutor, grouped into "Today", "Yesterday",
"Last 7 days" and "Older", each with title and date. A conversation's
title is its first question, cut to 60 characters.

**When do I use it?** When you want to continue, find, rename or delete an
earlier conversation.

**How to use it**

1. Open the three-dot menu and choose "Conversation history".
2. Click a conversation to continue it.
3. "Search conversations" filters the list. If nothing matches, "Reset
   search" shows all conversations again.
4. The pencil renames a conversation: Enter saves, Escape cancels. An empty
   title brings back the first question.
5. The bin deletes a conversation.
6. "Back" returns to the open conversation.

![Tutor sidebar in the course "Understanding climate change" showing the conversation history: at the top "Back" and "Conversation history", the empty search field "Search conversations", below it under "Today" the conversations "How do weather and climate differ?" (highlighted as the open conversation) and "What is the greenhouse effect?" with date and time, each with a pencil and a bin.](screenshots/en/shot04-conversation-history-en.png)

**Expected result** A deleted conversation disappears from the list; if it
was the open conversation, the tutor starts empty.

**Limitations / notes**

- The history only appears when it is enabled for the site or the block.
- Course conversations only appear in their course, general conversations only
  in the general tutor. If you lose access to a course, its conversations are
  no longer available through the tutor.

---

### Answers with origin, actions and feedback (`feat14`, `feat20`)

**What does it do?** Right under every answer a quiet line says what it rests
on, such as "AI · general knowledge of the language model", "AI · from 2
course sources" or "AI · with Moodle data". Below it are icons to copy and for
"Helpful" and "Not helpful". Under the newest answer suggestions follow:
the actions "Simpler", "More detail", "Example", "Quiz me on this" and
"Answer again" in one line, and follow-up questions below. To keep the
answer in front, only some suggestions are shown at first; whatever does not
fit is under "More suggestions".

**When do I use it?** When you want to check what an answer rests on, carry
on with it or say whether it helped you.

**How to use it**

1. For answers from course sources, click "Check origin". The sources appear
   as cards with the kind of source, the activity's name, a verbatim quote and
   "Open", which leads to the activity.
2. Click a suggestion or a follow-up question. The tutor sends the matching
   request in your name; the earlier answer stays.
3. Rate an answer with "Helpful" or "Not helpful". With "Not helpful" you
   can pick a reason: Wrong, Unclear, Does not fit the question, Source missing
   or wrong, Other. Clicking the chosen button again takes the feedback back.
4. While an answer is being written, "Stop" ends it. If you have scrolled up,
   "New answer" takes you back down.

![Course page "Understanding climate change" with the enlarged chat of the tutor "eLeDia.ai Tutor" as seen by a learner. At the top the end of an answer to the question about the tasks of the greenhouse gases worksheet: "These three tasks are the ones set by the worksheet you are working on. [S1]" Below it the origin line "AI · from 1 course source · Check origin" and the icons for copying, "Helpful" and "Not helpful". Then the unfolded source card "Course source" with the title "Worksheet: Greenhouse gases", a quote with the three tasks and "Open", followed by the note "This content was generated by an AI." with "View provenance record". Below it the suggestions "Simpler", "More detail", "Example", "Quiz me on this" and "Answer again", the follow-up questions "Can you give me an everyday example?" and "What is the most important point here?" and "More suggestions". At the bottom "Refers to: Understanding climate change", the answer style "Explain" and the input field.](screenshots/en/shot02-answer-with-origin-en.png)

**Expected result** For every answer you see whether it comes from the course
material, from the language model's general knowledge or from Moodle data,
and you can carry on with one click.

**Limitations / notes**

- The administration or your teachers can disable the suggestions and
  follow-up questions or add their own follow-up questions.
- A source without an address shows its name only. Moodle data has no quote.
- Teachers see feedback only in aggregate and without names.

---

### Quiz, hints in steps and practice (`feat15`)

**What does it do?** "Quiz me" is a guided flow with several questions.
"Hints only" first gives a hint, on request a second one, and only then the
solution.

**When do I use it?** When you want to test your knowledge or solve a task
yourself instead of reading the solution.

**How to use it — quiz**

1. Choose "Quiz me" in the answer style, or "Quiz me on this" under an
   answer.
2. Under "How many questions?" choose 3, 5 or 10 questions and click "Start
   quiz" (or "Not now").
3. Answer each question in the input field. A bar above the input shows which
   question you are at.
4. "End" ends the quiz at any time; "Keep practising" starts again.

![Enlarged tutor chat in the course "Understanding climate change" during a quiz. At the top the tutor's feedback on the learner's answer: "You correctly identified three key greenhouse gases and their major sources:", followed by carbon dioxide, methane and nitrous oxide with their sources, each ticked, and "All three are important contributors to the enhanced greenhouse effect."; then "Question 2: Explain, in your own words, why the natural greenhouse effect is essential for life on Earth." Below it the origin line "AI · from 1 course source · Check origin", the icons for copying and feedback and the suggestions "Simpler" to "Answer again". Above the input the bar "Question 2 of 3" with a progress bar filled two thirds and the button "End"; the answer style is "Quiz me".](screenshots/en/shot03-follow-up-question-en.png)

**How to use it — hints in steps**

1. Choose the answer style "Hints only" and ask your question.
2. "Next hint" asks for a more concrete hint.
3. "Show solution" asks for the solution.

**Expected result** After each answer the tutor gives feedback; at the end of
a quiz it sums up which topics seemed secure and which did not.

**Limitations / notes**

- There are no points; the tutor checks the answer.
- If your teachers fixed the style on "Hints only", no solution is offered.
- Where self-study quizzes are available in the course, "Practise as a
  self-study quiz" leads to creating a self-study quiz on the topic of the
  conversation.

---

### Explain this to me (`feat14`)

**What does it do?** The tutor explains text that you mark on a page.

**When do I use it?** When you do not understand a passage in the content
while reading.

**How to use it** Mark text in the content of a page with a tutor. "Explain this to
me" appears below it. With the keyboard, Tab reaches the button after
marking; Escape hides it.

**Expected result** A click opens the tutor and asks for an explanation of
the marked text.

**Limitations / notes** Very long text is shortened, and you are told so. The
button is not offered beside a running quiz.

---

### Asking the tutor from the search line (`feat09`)

**What does it do?** You ask the tutor a question straight from the search
line in the navigation bar.

**When do I use it?** When you have a question and do not want to open the
tutor first.

**How to use it** Type your question into the line "Ask, find, open" in the
navigation bar (or open it with Ctrl+K or Cmd+K) and press Tab, or choose the
line "Ask the tutor: …" and press Enter.

**Expected result** The tutor on the page opens and asks the question as if
you had typed it there. If the site asks you to confirm the privacy
guidelines first, the question waits in the input field until you have
confirmed and sent it.

**Limitations / notes** On pages without a tutor the line does not offer one.

---

### Continuing a conversation (`feat11`)

**What does it do?** A link takes you back into a conversation, where it
continues.

**When do I use it?** When you want to continue a conversation with the tutor
later.

**How to use it** Follow a link "Continue the conversation" or "Continue the
last conversation" (for example on the "Today" page of the eLeDia.ai theme).

**Expected result** The page opens where the conversation continues, with the
tutor open, the chosen conversation loaded and the focus in the input field.

**Limitations / notes** If the course is no longer accessible or no tutor is
there any more, no link is offered.

---

### Light and dark (`feat10`)

**What does it do?** When no colour is set for the tutor, it follows the
appearance of the page.

**When do I use it?** When you use a theme in dark mode.

**How to use it** Not applicable: the tutor follows the appearance of the page by
itself; there is nothing to operate.

**Expected result** With a theme in dark mode (such as eLeDia.ai) the tutor is
dark too. Under Boost it stays light.

**Limitations / notes** When the site or the block sets colours of its own,
the tutor stays as configured in both modes.

---

### Privacy guidelines, long-term memory and deletion (`feat04`, `feat08`)

**What does it do?** The privacy guidelines say briefly what happens with your
data. There you enable or disable long-term memory and delete your tutor data.

**When do I use it?** When you want to know what happens with your data,
when you want to use or stop long-term memory, or delete your tutor data.

**How to use it**

1. In the tutor's header, open the three-dot menu and choose "Privacy
   guidelines".
2. "Learn more" unfolds the full text and folds it again.
3. Under "Long-term memory (optional)" the checkbox allows the tutor to
   remember information across conversations.
4. Where offered, "See what the tutor has remembered about me" shows the
   stored memories by category and notes on your conversations with course and
   date. If nothing is stored, it says "Nothing is stored."
5. "Delete all my tutor data" deletes your tutor data.

![Dialog "Privacy guidelines" over the course page: a short notice that AI answers can be wrong, what goes to the tutor service and that Moodle keeps the conversations, followed by "Learn more". Then the section "Long-term memory (optional)" with the unticked checkbox "Allow the tutor to remember information across conversations (long-term memory)", the section "Deleting your data" with an explanation of what is deleted and what is kept, and the button "Delete all my tutor data".](screenshots/en/shot05-privacy-notice-en.png)

**Expected result** If you disable long-term memory, the tutor asks first,
because everything remembered is erased at once and for good. Where the view
from step 4 is offered, "Look first" there shows what is stored. Cancelling
or closing keeps memory enabled. After
deleting all data the tutor reports the result, also if deletion at the tutor
service failed.

**Limitations / notes** The text of the privacy guidelines may come from your
institution and differ from the image. Long-term memory is only available when
the site offers it.

---

### Moodle App (`feat01`, `feat19`)

**What does it do?** Because third-party blocks do not appear in the Moodle
App as they do on the web, the tutor provides a page of its own
(`/blocks/elediaai_tutor/view.php`, in a course with `?courseid=<course ID>`).

**When do I use it?** When you use the tutor in the Moodle App.

**How to use it** Ask on the tutor's page as on the web (see "Opening the tutor in a
course and asking"). With the site setting "Dashboard variant in the app",
the tutor's entry in the app's main menu shows the welcome message and
suggested questions as on the Dashboard.

**Expected result** The tutor answers in the app as on the web.

**Limitations / notes** Login, enrolment, permissions and limits apply as on
the web.

---

### Accessibility (`feat13`, `feat14`)

**What does it do?** The tutor can be operated by keyboard and is marked up
for screen readers.

**When do I use it?** When you work with a keyboard, a screen reader or
reduced motion.

**How to use it** The tutor can be operated by keyboard; menus close with Escape.

**Expected result** New answers are announced to screen readers, AI answers as
"AI-generated answer".

**Limitations / notes** Reduced motion is respected, and focus states are
visible.

---

## For teachers

### Providing and setting up the tutor in a course (`feat17`, `feat03`)

**What does it do?** Teachers add the tutor as a block and set it up on one
page: name and picture, welcome message, suggested questions, answer source
and answer style. Everything else the administration exposes is in the
collapsed "Expert mode". A "Live preview" shows the tutor as learners see
it.

**When do I use it?** When you want to offer your learners a tutor in the
course or change how it presents itself and what it answers from.

**How to use it — adding the block**

1. Enable "Edit mode" at the top right.
2. Click "Add a block" in the block drawer.
3. Choose "eLeDia.ai | AI Tutor".

![Dialog "Add a block" in the course "Renewable energy" with edit mode on: an alphabetical, scrollable list of available blocks from "Accessibility review" to "Private files", including "eLeDia.ai | AI Tutor"; at the bottom the button "Cancel".](screenshots/en/shot06-add-block-en.png)

**How to use it — setting up**

1. In the block's actions menu (three dots), choose "Configure eLeDia.ai | AI
   Tutor block". The page "Settings" opens with the tabs "Settings", "Tutor",
   "Preview" and "MCP tokens".
2. Enter the "Persona name" and upload a "Conversation avatar" if you
   like.
3. Write the "Welcome message".
4. Under "Suggested questions", enter up to six questions: each with a
   "label" (the button text) and a "text sent" (without it, the label is
   sent).
5. Check "Answer source" and choose a "Knowledge base" of course
   categories and courses if needed.
6. Set "Default answer style" and "Allow style change".
7. Click "Save changes".

![Page "eLeDia.ai | AI Tutor | Settings (Understanding climate change)" under "Courses / Natural Sciences / CLIMATE-101" with the tabs "Settings", "Tutor", "Preview" and "MCP tokens", below it "Edit block instance" with a short explanation, the link "Help for eLeDia.ai Tutor", the field "Persona name" with "Climate Tutor" and the field "Conversation avatar" with a file drop area and the accepted image formats.](screenshots/en/shot08-instance-settings-en.png)

![Fields "Welcome message" with "Hello! I am the Climate Tutor. I answer your questions about the materials of this course." and "Suggested questions" with an explanation; question 1 with label "Greenhouse effect" and text sent "What is the greenhouse effect?", question 2 with "Weather and climate" and "How do weather and climate differ?" (the texts sent cut off in the field), questions 3 to 6 empty. On the right the floating "Live preview" with the tutor "Climate Tutor", the general knowledge mode note, the welcome message, the questions "Greenhouse effect" and "Weather and climate", "Refers to: Understanding climate change" and the answer style "Explain".](screenshots/en/shot11-instance-greeting-en.png)

![Lower part of the setup: empty fields from "Question 4: text sent" to question 6, "Answer source" with the note "General knowledge (LLM only) — this course has no ingested knowledge base, so grounded answers are not available. Mark the course for ingestion to enable them.", "Knowledge base" with "No selection" and a search field, "Default answer style" and "Allow style change" on "Use site default", the collapsed "Expert mode" and the buttons "Save changes" and "Cancel". At the bottom right the collapsed "Live preview".](screenshots/en/shot09-instance-knowledge-base-en.png)

**How to use it — expert mode**

1. Click "Expert mode" to unfold it (or press Enter).
2. Read the warning. It is followed by, among others, "Block settings"
   ("Block title", "Pass course context", "Daily message limit",
   "Import / export this tutor…"), "Persona & system prompt" (Role, Tone,
   Audience, Custom instructions), colours and appearance, "Tutor
   customization" (among others "Display mode", "Chat window width",
   "Conversation history", "Lock during quizzes"), icon and intent of the
   suggested questions, "Offers under the answer", dashboard mode, "Launcher
   button" and "Logo & avatar".
3. Empty fields follow the site settings.

![Unfolded "Expert mode": the warning "These values can change the appearance and behaviour of the tutor considerably. Empty fields follow the site settings. …", below it "Block settings" with "Block title" "eLeDia.ai | AI Tutor", "Pass course context" "Yes", "Daily message limit" "-1" and the button "Import / export this tutor…", then "Persona & system prompt" with the empty fields "Role", "Tone", "Audience" and "Custom instructions", and the start of "Accent colours" with the colour picker for "Accent colour".](screenshots/en/shot10-instance-expert-mode-en.png)

**Expected result** The live preview shows changes before you save, including
the line "Refers to". Nothing can be sent from the preview. After saving,
learners see the tutor like this in the course.

**Limitations / notes**

- Each field only appears when the administration has exposed it for block
  instances.
- "Daily message limit": -1 = site default, 0 = unlimited, otherwise
  messages per person and day.
- The "Live preview" can be moved and collapsed with the dash at its top
  right.
- Without ingested course material, "Answer source" shows only a note
  instead of a choice.

---

### Lock during quizzes (`feat07`)

**What does it do?** The tutor can refuse messages while a person has a quiz
attempt open; instead of an answer it names the quiz.

**When do I use it?** When the tutor should not help during a quiz, or may
explicitly help.

**How to use it** In the expert mode of the setup, set "Lock during quizzes":

- "Use site default" — whatever the tutor's site settings say.
- "As set in the chat engine" — the AI Chat Engine's site setting "Lock the
  chat during quizzes".
- "Lock" / "Do not lock" — for this tutor, regardless of the site.

**Expected result** Every open attempt counts, in every course. Preview
attempts and quizzes the person can no longer reach do not count. On the pages
of a running attempt the tutor only appears when "Do not lock" applies
explicitly. In quizzes with browser security (full screen pop-up with some
JavaScript security) and in Safe Exam Browser it never appears.

**Limitations / notes** People with the permission to use the chat during
quizzes (teachers by default) are exempt.

---

### AI analysis in the course (`feat18`, `feat06`)

**What does it do?** The page "AI analysis" shows for a course, without
names, what the tutor achieves and where material is missing: "Metrics",
"Feedback", "Topics" and an "AI interpretation".

**When do I use it?** When you want to know how learners use the tutor and
where your course material has gaps.

**How to use it**

1. In the course, open "More" → "AI analysis", or choose "AI analysis" in
   the tutor's menu (three dots).
2. Under "Period", choose the last 7, 30 or 90 days.
3. Under "AI interpretation", click "Generate analysis" to let the AI sum
   up what learners struggle with and suggest actions.
4. "Questions word for word in the course insights" leads to the suite's
   course insights.

![Page "eLeDia.ai | AI Tutor | AI analysis" in the course "Understanding climate change": an explaining sentence, the selector "Period" with "Last 30 days", the link "Questions word for word in the course insights", then the sections "Metrics" and "Topics" with the note that fewer than 5 different persons were involved and therefore no values are shown, between them "Feedback" with "Nobody has given feedback on an answer in this period yet." and finally "AI interpretation" with an explaining sentence and the button "Generate analysis".](screenshots/en/shot12-ai-analysis-en.png)

**Expected result** The sections show values as soon as enough different
persons are involved. Topics with little course material carry a note that
sources are missing, with a link to add them. The AI interpretation usually takes 10 to 30
seconds and is marked as AI-generated. Afterwards it says when it was
generated ("Generated on …"), and the button is called "Generate again".

**Limitations / notes** Each section only shows values when at least 5
different persons are behind them. Teachers with the permission for the
tutor's analysis or for the suite's course insights see the page. The AI interpretation is only generated once at
least 5 different persons have asked questions in the last 30 days. If you
have not yet accepted Moodle's AI usage policy, Moodle asks you first.

---

### Creating a course with the AI Course Author from the chat (`feat21`)

**What does it do?** When you ask the tutor for a course in the conversation,
the tutor passes the job on to the AI Course Author; the outline is then
created in the background. The tutor shows the state of your newest job as an
"AI Course Author" card at the end of the conversation: while the outline is
being created, when it is waiting for your confirmation, while the course is
being written and when it is ready or could not be created.

**When do I use it?** When you have asked the tutor for a course and want to
check, confirm or discard the outline.

**Requirements** "eLeDia.ai | AI Course Author" is installed, enabled and
unlocked on the site, and you may create a course with it. Otherwise no card
appears.

**How to use it**

1. Open the tutor. If an outline is waiting for your confirmation, the card is
   there without asking, as the last entry in the conversation: the course
   title, the state "The outline is waiting for your confirmation", a
   sentence on what confirming does, and the target.

   ![Course page "Understanding climate change" with the tutor sidebar "eLeDia.ai Tutor" open. Below the welcome message, the last entry in the conversation is the card "AI Course Author" with the title "Weather and climate in everyday life", the state "The outline is waiting for your confirmation", the sentence "Confirming writes the contents of 3 sections with one AI call per section and adds them to the existing course "Understanding climate change".", "Target: Understanding climate change", the collapsed "Show outline and learning objectives", the buttons "Yes, create course" and "Discard" and the note "Nothing is created before you confirm." Below it the tutor's input.](screenshots/en/shot18-course-author-card-en.png)

2. Click "Show outline and learning objectives" to see the sections and the
   learning objectives with their level.
3. To have the outline changed, describe in the field "Comment on the
   outline" what should be different (up to 1000 characters; the counter
   below the field says how many are left) and click "Have outline revised".
   The card then says "The outline is being revised …" and updates itself.
   The new outline comes with the AI's own account of the changes (it does not
   have to match the list) and a list of what actually changed.
4. "Earlier versions" lists the outlines so far. "Choose this version" makes
   one of them the current outline again, without a new AI call.
5. Click "Yes, create course" or "Discard".
6. When the course is ready, "Open course" opens it. "Close notice" hides a
   finished card.

**Expected result** After "Yes, create course" the card shows "The course is
being written …" with the progress in per cent and finally "The course is
ready" with "Open course". After "Discard" it says "The outline was
discarded. No course was created." If the course could not be created, the
card gives the reason. Nothing is created before you confirm.

**Limitations / notes**

- The card only shows your newest job. A job is only started in the
  conversation, not on the card.
- Revising needs the AI Course Author 1.10.0 or later. The number of
  revisions per job is limited; at the limit the field and "Have outline
  revised" disappear, and you can still confirm, discard or choose an earlier
  version. Earlier versions can only be chosen while the outline waits for
  your confirmation. If a revision does not work, the card says so and the
  outline stays as it was.
- The card stays the last entry in the conversation, also after a new message
  and after "New conversation".
- While the tutor is in view, the card updates the state by itself, for at
  most 30 minutes. After that it says "The status is no longer updated
  automatically.", and "Check again" asks for the state once more. While the
  tab is in the background, nothing is asked.
- If the AI Course Author refuses your decision, for example because you may
  not write into the target course, the card shows its message; the job stays
  unchanged.
- If the tutor itself shows a card for the same outline in the conversation,
  its buttons cannot be used. A note says that the outline is handled in the
  AI Course Author card at the end of the conversation.

---

### Proactive hints (pilot) (`feat16`)

**What does it do?** A voluntary pilot, disabled by default. Learners get a Moodle
notification when an assignment or quiz is due soon and they have not
submitted anything, or when nobody has replied to their own forum question for
48 hours.

**When do I use it?** When the tutor should remind learners of what is due and
of unanswered forum questions.

**How to use it**

1. The administration enables the pilot under "Conversation & display" →
   "Proactive hints (pilot)" and sets the lead time, hints per person and week
   and the sending window.
2. Teachers then enable it in the expert mode of their tutor ("Proactive
   hints in this course (pilot)").

**Expected result** Learners then get the notifications. The link "Ask the
tutor about it" opens the course with the tutor open and a prepared question
in the input field; nothing is sent until you send it.

**Limitations / notes** The hints can be turned off in the notification
preferences under "Hints from the tutor (pilot)".

---

## For administrators

### Tutor metrics (`feat12`)

**What does it do?** The page "Tutor metrics" shows without names how the
tutor is used on the site or in a course.

**When do I use it?** When you as an administrator want an overview of how
the tutor is used.

**How to use it** As an administrator, open *Site administration > Reports > Tutor
metrics*. Choose "Scope" (Whole site or a course with a tutor) and
"Period".

![Page "Tutor metrics" under the tab "Reports" in the site administration: the sentence "How the tutor is used, counted without names. The view sets no target values.", the selectors "Scope" with "Whole site" and "Period" with "Last 30 days", the note that fewer than 5 different persons used the tutor and therefore no values are shown, and the sentence about deleting data older than 90 days.](screenshots/en/shot13-tutor-metrics-en.png)

**Expected result** Without names, the page shows among other things active
askers, the share of source-based answers, questions per conversation, the
error and refusal rate and the response time, and how often the tutor was
opened and its offers used. The page sets no target values.

**Limitations / notes** If fewer than 5 different persons used the tutor in
the period, the page shows no values. Data older than the retention period of
the AI suite core is missing.

---

### Tutor profiles and site settings (`feat03`)

**What does it do?** The administration decides how the tutor presents itself
site-wide and what teachers may change per block. Templates bundle colours,
persona and welcome message.

**When do I use it?** When you want to set how the tutor presents itself for
the whole site or for individual blocks.

**How to use it**

1. In the tutor's configuration, open the tab "Tutors".
2. Under "Templates", apply a template to the site with the tick, export it
   or duplicate it. The plus creates a tutor, the upward arrow imports one.
3. Under "Block instances", choose a template for each tutor block and click
   "Apply"; a block can also be exported and imported there.
4. Under "Settings" → "Design" you set colours, fonts, message bubbles,
   launcher button, footer and logo and avatar.

![Tab "Tutors" of the configuration: heading "Tutors" with buttons for creating and importing, below it "Templates" with five cards "eLeDia (default)", "Forest (green)", "Midnight (dark)", "High contrast" and "HAL 9000", each with a colour preview, marked "PRESET", with a description of the tone (in German for the first four) and buttons to apply, export and duplicate.](screenshots/en/shot17-tutor-presets-en.png)

**Expected result** New tutor blocks use the site settings. A block only
differs in values that are exposed for block instances.

**Limitations / notes**

- Welcome message, persona, suggested questions, launcher label and footer
  can be provided in several languages; each person sees their own language.
  The filter "Multi-language content" must be enabled. Example:
  `<span lang="de" class="multilang">Hallo!</span><span lang="en" class="multilang">Hello!</span>`
- "Chat window width": standard, wide or extra wide; on small screens the
  window never gets wider than the screen.

---

### No operation of their own (`feat02`, `feat05`)

**What does it do?**

- `feat02`: The tutor queries Moodle on behalf of the logged-in person and only
  sees what this person may see.
- `feat05`: The block's technical name is `block_elediaai_tutor`.

**When do I use it?** Not applicable: both take effect by themselves whenever
the tutor is used.

**How to use it** Not applicable: there is nothing to operate.

**Expected result** The tutor only answers from what you may see. Nothing
changes for users because of the technical name.

**Limitations / notes** Not applicable: neither has limits of its own; the
limits in the chapter "Limitations" apply.
