# Model Context Protocol — User documentation

## Meta

This guide describes how administrators set up the plugin and how users connect
an MCP client to Moodle and use the tools. It is the English version; the German
version `02-user-doc.de.md` has the same chapters and feature sections in the
same order.

- The file is read at runtime: by the suite's help page "Help for Model Context
  Protocol" and by the tool `moodle_plugin_docs`. Chapters and sections should
  therefore also make sense on their own.
- The older `02-user-doc.md` without a language code (English) stays unchanged.
  This version covers all of its content; open questions about it are listed in
  `04-tasks.md` (q09, q10).
- The part "Using the features" is not grouped by role: tokens, sign-in and tools
  are open to all users with the required capabilities, not only to students or
  teachers. Who a section applies to is stated under "Requirements".
- Images: the guide contains three images from `screenshots/en/`; the inventory
  and alt texts are in `screenshots.md`.

---

# Using the product — overview

The eLeDia MCP plugin lets approved MCP clients and AI agents connect to Moodle
through a curated tool catalogue. Every request runs as the authenticated Moodle
user and follows Moodle's normal capability, enrolment and visibility checks.

## Target groups

- **Administrators** set up access: they choose the MCP external services, define
  token and CORS rules and request limits, enable sign-in with OAuth if needed and
  can block the endpoint at once with the emergency disable.
- **Teachers** use tools for their courses in their MCP client, for example
  reading and grading submissions, creating courses and activities or setting
  learning objectives. Write steps always go through a preview and confirmation.
- **Students** ask their MCP client about their courses, dates, grades and
  quizzes and only get what they would be allowed to see in Moodle themselves.

## Main use cases

- Connect an MCP client, for example Claude Desktop, to Moodle without building
  an interface of your own.
- Supply the suite's tutor and other AI agents with current data from Moodle:
  courses, dates, grades, quizzes.
- Give teachers write helpers (message, course, activity, grade) where the person
  sees and confirms every step beforehand.
- Let a client sign in with OAuth instead of handing out tokens by hand.
- Let the client look up how a feature of an installed plugin is used.

## Typical workflow

1. Administrators activate the MCP service and set the rules for tokens and
   requests on the MCP configuration page.
2. You create a token for your MCP client under **Preferences → MCP tokens** and
   copy it immediately – or your client signs you in with OAuth.
3. You enter the server URL and token in your MCP client, for example with the
   Claude Desktop configuration from the token page.
4. You ask your question in the client or choose a workflow prompt. The client
   calls the matching tools; Moodle answers with what your user account may see.
5. If something in Moodle is to be changed, the tool shows a preview first.
   Moodle only changes something after your confirmation.
6. You revoke a token you no longer need on the same page.

## Core concepts (user perspective)

- **MCP client:** the application you work with, such as a desktop assistant or
  the suite's tutor. It talks to Moodle over the Model Context Protocol.
- **Tool:** a Moodle function the client can call, for example "list my courses"
  or "grade a submission". Which tools a client sees depends on the edition, the
  settings and your capabilities.
- **Token:** a client's access to your user account. It acts on your behalf and is
  as secret as a password.
- **MCP external service:** the external service set up in Moodle for which tokens
  are issued. Only services the administration releases for MCP can be chosen.
- **Preview and confirmation:** write tools change nothing on the first call but
  show what would happen. Only the second call with confirmation (`confirm=true`)
  changes Moodle.
- **Free and premium tools:** without the premium add-on, the free baseline tools
  are available; the premium add-on unlocks the full catalogue.
- **Workflow prompt:** a prepared instruction for the client, such as **Weekly
  overview**, that uses several tools in a sensible order.

## Requirements and setup

- Moodle 4.5 to 5.2 and the plugin "eLeDia.ai | AI Suite" (required dependency).
- Web services must be enabled in Moodle, and so must the protocol "Model Context
  Protocol" under "Site administration" → "Server" → "Web services" → "Manage
  protocols".
- At least one MCP external service is needed. If none is configured yet, the
  MCP configuration page shows the button "Activate MCP service". It enables web
  services and the protocol if needed and creates the default service.
- Administrators reach the MCP configuration page through "Manage protocols" →
  "Settings" in the row "Model Context Protocol" or through the link "Model
  Context Protocol settings" in the header of the plugin pages.
- Capabilities: "Use MCP web service" (access to the endpoint) and "Create and
  revoke own MCP tokens" (token page) are granted to all authenticated users by
  default. "Find existing questions and build quizzes from them with MCP tools" is
  granted only to the manager role by default.
- For Claude Desktop and other clients that only support stdio, the client
  computer needs Node.js.

## Privacy

- Every tool only returns what the authenticated person may see in Moodle
  themselves. The answers go to the MCP client that holds the token. What the
  client does with them, for example whether it passes them on to an AI provider,
  is decided by the client, not by this plugin.
- The plugin does not store conversations. It caches the answers of individual
  tools for one minute at most.
- For each token the plugin stores the label, service, times and status, but not
  the token value itself. Moodle logs every tool call with its name, duration and
  error status, without input values and without response content.
- Details on storage locations, retention and deletion are in `privacy.md`.

## Limitations

- The plugin does not extend capabilities: what your user account may not do in
  Moodle, the client cannot do either.
- Which tools are available depends on the edition, the settings, the installed
  suite plugins and your capabilities. Without the premium add-on there are only
  the free baseline tools.
- The plugin does not offer resources in the sense of the Model Context Protocol,
  and the server does not keep sessions.
- A quiz that needs the browser (for example with a password or Safe Exam
  Browser) cannot be taken in the client; the tool then points to the quiz in
  Moodle.
- The plugin itself does not call any AI service. Only the AI generation tools
  generate content, through the AI provider of the Moodle site.

## FAQ and troubleshooting

**I don't see an area for creating a token.**
If it says "No MCP service has been configured on this site yet.", the
administration has to activate the MCP service. If it says that you are not
permitted to use any of the services, contact your administrator.

**I did not copy the token.**
Moodle only shows the token value once. Revoke the token and create a new one.

**The client reports "Rate limit exceeded".**
The client has sent too many requests in a short time. Wait for the time given;
the limits are set by the administration.

**The client reports that the MCP web service is temporarily disabled.**
The administration has switched on the emergency disable. Until it is lifted, the
endpoint answers no request.

**The client reports that a tool belongs to the premium edition.**
The tool is only available with the premium add-on, which is not active on this
site.

**A tool or prompt is missing in the client.**
The tool is not released for your token, belongs to the premium catalogue or
needs a suite plugin that is not installed. The server hides prompts when one of
their tools is missing.

---

# Using the features

### Configuring MCP (`feat06`, `feat07`, `feat08`, `feat10`)

**What does it do?**
Administrators use the MCP configuration page to choose which external services
may issue MCP tokens, define token and CORS policy, set request limits and decide
whether premium MCP tools are available through the optional premium add-on.

**When do I use it?**
During setup and whenever it changes who may connect to Moodle and how.

**Requirements**
Access to site administration.

**How to use it**

1. Open the MCP configuration page (see "Requirements and setup").
2. Check under "Edition and tool access" which edition is active and which tools
   it unlocks.

   ![MCP configuration page, section "Edition and tool access": status "Premium active" with 27 free tools and 27 premium tools, followed by the list of premium tools; at the bottom edge the section "Services and tokens" begins with the selection "MCP external services".](screenshots/en/shot01-edition-tool-access-en.png)

3. Under "Services and tokens", choose in "MCP external services" the services
   that may issue MCP tokens.
4. Under "Security and limits", set the allowed CORS origins, the request limits
   and the other limits.
5. Decide under "Tool catalogue" whether raw Moodle web service functions are
   exposed as well, and save.

**Expected result**
Moodle reports "MCP configuration saved." Users can only create tokens for the
chosen services, and the endpoint applies the new rules.

**Limitations / notes**

- "Emergency disable" answers every request at the endpoint with an error; only
  use it temporarily during a security incident.
- Raw Moodle web service functions require the premium add-on and widen the tool
  scope considerably; the page recommends them only for controlled tests.

### Creating and revoking tokens (`feat07`)

**What does it do?**
MCP clients authenticate with Moodle tokens. On the page **Preferences → MCP
tokens** you create tokens for your clients, see your existing tokens and revoke
them.

**When do I use it?**
When you connect a new MCP client or want to take access away from a client.

**Requirements**
The capability "Create and revoke own MCP tokens" and at least one MCP external
service you are permitted to use.

**How to use it**

1. In the user menu, open "Preferences" and there, under "Miscellaneous", the
   entry "MCP tokens".
2. Under "Create token", enter a "Label" that lets you recognise the token later,
   and choose the "Service".
3. Check "Expires". A new token expires after 90 days unless you choose another
   date.
4. Create the token and copy the value shown immediately.
5. To revoke, choose "Revoke" next to the token in the list "Existing tokens" and
   confirm the question.

![Page "MCP tokens" in the preferences: list "Existing tokens" with one active token "Claude Desktop" for the service "MCP Service", followed by the form "Create token" with the fields "Label", "Service" and "Expires" and the button "Create token".](screenshots/en/shot02-mcp-tokens-en.png)

**Expected result**
The new token appears with the status "Active" in the list "Existing tokens". A
revoked token has the status "Revoked"; any application using it loses access
immediately.

**Limitations / notes**
Treat every token like a password. Create one token per client, revoke tokens
that are no longer needed and prefer the `Authorization: Bearer` header over
token values in URLs.

**Common mistakes**

- Not copying the token value immediately: Moodle only shows it once.
- Using one token for several clients: a revocation then disconnects all of them
  at once.

### Connecting Claude Desktop (`feat07`)

**What does it do?**
The MCP page shows a ready-to-use Claude Desktop configuration snippet after a
token is created.

**When do I use it?**
When you connect Claude Desktop or another MCP client that only supports stdio to
Moodle.

**Requirements**
Node.js on the client computer.

**How to use it**

1. Create a token (see "Creating and revoking tokens"). Copy the token
   immediately; Moodle only shows the token value once.
2. Copy the snippet under "Connect an MCP client (Claude Desktop)" into the file
   `claude_desktop_config.json`. Where it is located is shown on the page under
   "Configuration file location".
3. Then restart Claude Desktop completely.

**Expected result**
Claude Desktop is connected to Moodle and can call the tools released for your
token.

**Limitations / notes**
If the snippet still contains a placeholder instead of your token, replace it with
a token you have created.

### Signing in with OAuth (optional) (`feat11`)

**What does it do?**
When the administrator enables the OAuth 2.1 flow, a compliant MCP client can
connect without you copying a token by hand.

**When do I use it?**
When your MCP client offers sign-in with OAuth.

**Requirements**
The administration has enabled "Enable OAuth 2.1 (Authorization Code + PKCE)".

**How to use it**

1. The client sends you to a Moodle sign-in page.
2. After you sign in, it shows a short consent screen naming the application.
3. If you approve with "Connect", Moodle hands the client a token bound to your
   account, and the client is connected. "Cancel" declines.

![Consent screen of the OAuth sign-in: the application "Claude" would like to connect to the signed-in person's account; below, the list of what it may access, a note that the password stays with the platform, and the buttons "Connect" and "Cancel". On the left, the welcome image of the sign-in page.](screenshots/en/shot03-oauth-consent-en.png)

**Expected result**
Approving creates an ordinary MCP token, so you stay in control: open
**Preferences → MCP tokens** at any time to see the token (labelled with the
application name) and revoke it, which immediately disconnects that client.

**Limitations / notes**
Only sign-in-capable Moodle accounts can approve — guests cannot.
If OAuth is disabled, connect with a manually created token as described above.

### Using free and premium tools (`feat02`, `feat03`, `feat10`, `feat14`)

**What does it do?**
Without the premium add-on, MCP exposes the free baseline tools for identity,
course discovery, course content, resources, announcements, calendar,
assignments, grades, progress, quiz information, course search, content search and
user creation where the Moodle user has the required capability.

With the premium add-on feature "Full MCP tool catalogue", the full MCP catalogue
is available,
including additional communication, forum, submission, course creation and raw
Moodle web service tools when enabled by policy. Premium write tools include
course creation, course updates, manual course enrolment and activity creation
(page, text and media area, URL, book, assignment); they use a preview step and
only change Moodle after a second call with `confirm=true`.

Teachers can also set and extend learning objectives in course, section and
activity descriptions. With "Components for Learning" (C4L) installed, the
objectives appear in its "Learning outcomes" box. When competencies are enabled
on the site, matching competencies can be searched and linked to the course and
its activities.

**When do I use it?**
Whenever you want to find out something about your courses in the MCP client or
have something changed in Moodle.

**How to use it**

1. Ask your question or give your instruction in the connected MCP client.
2. The client calls the matching tools.
3. For a write tool, check the preview and confirm it if everything is right.

**Expected result**
Read tools return an answer directly. Write tools only change Moodle after your
confirmation.

**Limitations / notes**

- Every tool checks the capabilities of the user account; if one is missing, it
  reports an error.
- The tools for existing questions and quizzes need the capability "Find existing
  questions and build quizzes from them with MCP tools", which only the manager
  role has by default.

### Reading the plugin documentation (`feat02`)

**What does it do?**
The free tool `moodle_plugin_docs` lets an AI client look up how a feature is
used. It reads the user documentation of the plugins installed on the site, in
the language of the person where the plugin ships that language; otherwise it
returns another version (English first, then the file without a language, then
any language the plugin has) and says which one it is, and the AI client may
translate it.

**When do I use it?**
When you ask in the client how a feature of an installed plugin is used.

**How to use it**

1. Ask in the MCP client how a feature is used.
2. The tool lists the plugins with their headings and searches headings and text;
   the client retrieves the matching section.

**Expected result**
The tool returns one section at a time, never a whole document.

**Limitations / notes**
Administrators can disable the fallback ("Documentation in other languages" on the
configuration page) so that only documentation in the exact language of the
person is returned.

### Workflow prompts (`feat12`)

**What does it do?**
MCP clients can show guided slash commands such as **Weekly overview**, **Course
health check**, **Grading session**, **Summarise course materials** and **Create
a course from a document**.

**When do I use it?**
When you do not want to describe a recurring workflow step by step.

**How to use it**

1. Choose the prompt in the MCP client.
2. Selecting a prompt returns instructions to the client, which then calls the
   required tools.

**Expected result**
The client works through the workflow. Write tools still require the normal
explicit preview/confirmation step.

**Limitations / notes**
The server hides a prompt when one of its required tools is not available to the
token. The document for the course-creation prompt stays on the client and is
never uploaded to this web service.

### AI generation tools (eLeDia.ai suite) (`feat05`)

**What does it do?**
On sites where the eLeDia.ai suite is installed, two additional premium tools
appear automatically: `moodle_generate_h5p` (requires "eLeDia.ai | AI H5P
Author") generates interactive H5P content and publishes it to the content bank
or as a course activity, and `moodle_generate_questions` (requires "eLeDia.ai |
AI Questions") generates quiz questions into a question bank of the course.

**When do I use it?**
When you want to have H5P content or questions for a course generated from the
MCP client.

**Requirements**
The premium add-on and the relevant suite plugin.

**How to use it**

1. Describe in the MCP client what should be generated.
2. Check the preview and confirm it.

**Expected result**
Both run the generation server-side through the Moodle site's configured AI
provider ("Site administration" → "AI") and use the same preview and `confirm=true`
flow as the other write tools.

**Limitations / notes**
Without the relevant suite plugins, the tools do not appear.
