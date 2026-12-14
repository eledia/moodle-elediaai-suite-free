# eLeDia.ai Tutor (block_elediaai_tutor)

[Deutsche README](README.de.md)

[Documentation](docs/02-user-doc.md) · [Privacy](docs/privacy.md) · [Security](docs/security.md)

A polished, Moodle-native chatbot block that connects **server-side** to an
external RAG/Tutor MCP server. The block is a chat **frontend and secure
connector** only — it does not implement retrieval-augmented generation itself.

It pairs with [`webservice_elediamcp`](../../webservice/elediamcp), which turns
Moodle into an MCP server and provides the internal PHP API used here to mint
user-scoped MCP tokens. The **full grounded tutor** requires `local_elediaai_sources`
(to build the per-course knowledge base) and `webservice_elediamcp` (for the
MCP call-back): in grounded mode the block always mints a user-scoped token so
the RAG/Tutor backend can call back into Moodle as the learner — there is **no
off switch** for this. That "no off switch" refers to the block's grounded-mode
*provisioning*, not to an install-time requirement and not to whether a backend
*uses* the call-back (e.g. literag's `enable_mcp_tools`, decided backend-side).
When a course resolves to grounded but the connector or external service is
missing, the block shows managers a configuration error instead of silently
degrading. **Every turn carries a user-scoped Moodle MCP token**, grounded or
LLM-only: even a turn that retrieves nothing must tell the server who is asking,
so the backend can attribute it to a tenant and user. `webservice_elediamcp` is
therefore a **hard dependency** in `version.php` and must be installed first.
The conversation itself is run by `local_elediaai_chatengine` (also a hard
dependency), which in turn requires `local_elediaai_core`; core supplies the
shared suite shell and the hourly/daily token quota.

- **Release:** `1.2.1` (stable)
- **Moodle support:** 4.5 to 5.2 (minimum Moodle version: 4.5)
- **PHP support:** 8.3+
- **Required plugins:** `local_elediaai_core`, `local_elediaai_chatengine`,
  `webservice_elediamcp` (supplies the user-scoped Moodle MCP token that every
  turn carries)
- **Required for grounded answers:** `local_elediaai_sources` for the knowledge base
- **License:** GNU GPL v3 or later
- **Author:** Christopher Reimann · © 2026 eLeDia GmbH, Berlin

---

## Architecture

```text
 Browser (AMD chat.js)
   │  Moodle core/ajax  (authenticated, sesskey-protected)
   ▼
 local_elediaai_chatengine endpoints  ──►  block placement (scope, access, persona, mode)
   │                                            │
   │  webservice_elediamcp token (mandatory)     │  engine connection (MCP Streamable HTTP, tools/call)
   ▼                                            ▼
 user-scoped Moodle MCP token  ───────────►  External RAG / Tutor MCP server
                                                │
                                                ▼
                                       Moodle MCP server / other tools
```

**Secrets never reach the browser.** The Moodle MCP token, the agent's
authorization token and its URL all live server-side, in the chat engine's
configuration. The browser only ever talks to Moodle.

See the consolidated documentation:

- [User, teacher and admin documentation](docs/02-user-doc.md)
- [Privacy](docs/privacy.md)
- [Security notes](docs/security.md)

---

## Installation

The block runs on Moodle 4.5 to 5.2 with PHP 8.3 or newer
(`requires 2024100700`, `supported [405, 502]`, adr12), like the rest of the
tutor package. Release 1.2.0 required Moodle 5.2 (adr09, replaced by adr12).
The optional premium add-on
`local_elediaai_tutor_premium` is unchanged: it depends only on
`local_elediaai_core`, not on the block, and the block asks for it softly
(`classes/local/premium.php`), so it keeps its own 4.5+ metadata.

1. Copy this directory to `blocks/elediaai_tutor` in your Moodle tree (the path
   must be exactly `elediaai_tutor`).
2. Install `local_elediaai_core`, `local_elediaai_chatengine` and
   `webservice_elediamcp` **before** or together with this block — they are
   required, and Moodle refuses the install without them.
3. Visit **Site administration ▸ Notifications** to run the install.
4. Build the front-end (only needed if you change `amd/src`):
   ```bash
   cd /path/to/moodle
   npx grunt amd --root=blocks/elediaai_tutor
   ```
   A working `amd/build/chat.min.js` is committed, so the block runs out of the
   box without a build step.

## Required configuration

Since the tutor became a placement on the chat engine, the connection and the
limits are configured there, at **Site administration ▸ Plugins ▸ Local
plugins ▸ AI Chat Engine**:

| Setting | Required | Example |
|---|---|---|
| Agent MCP endpoint | ✅ | `https://rag.example.com/mcp` |
| Authentication method / token | if your agent needs it | `Bearer` + token |
| Callback web service | ✅ (mandatory) | one of the services configured in `webservice_elediamcp` |
| Callback token lifetime | ✅ (default ok) | `3600` |
| Stream answers | optional | needs an unbuffered web server — see below |

Which backend answers follows the destination configured in
`local_elediaai_sources` (AI Sources). The tutor's own settings — chat areas,
privacy text, designs, tutor profiles — are at **Site administration ▸
Plugins ▸ Blocks ▸ eLeDia.ai Tutor** and in the tutor's plugin shell.

Then add the **eLeDia.ai Tutor** block to a course or the Dashboard.

## Streaming answers: web server requirements

With **Stream answers** enabled (`streamingenabled`, a chat engine setting) the block
opens `blocks/elediaai_tutor/stream.php` and renders the answer while the RAG
server produces it. That only works if every layer between PHP and the browser
passes chunks straight through. Most stacks buffer by default and will hold the
whole answer back — the learner then waits, sees the complete reply at once, and
streaming appears broken although nothing errored.

The block degrades gracefully: if no fragment arrives within 10 seconds, it falls
back to the buffered path and still shows the full answer. So a misconfigured
server costs the live effect, not the feature.

### Verifying quickly

Drop this next to `index.php` in the document root and request it with
`curl -N`. The lines must arrive one second apart; if they appear all at once,
something in the chain is buffering.

```php
<?php
header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache');
while (ob_get_level() > 0) { ob_end_flush(); }
for ($i = 1; $i <= 5; $i++) {
    echo "event: token\ndata: {\"n\": $i}\n\n";
    @ob_flush(); flush(); sleep(1);
}
```

```bash
curl -sN https://moodle.example.com/ssetest.php | while read -r l; do date +%T.%2N; done
```

Remember to delete the file afterwards.

### Apache with PHP-FPM (mod_proxy_fcgi)

`mod_proxy_fcgi` collects the response from PHP-FPM before forwarding it. Declare
the FCGI worker with `flushpackets=on` in the vhost:

```apache
<Proxy "fcgi://localhost/" flushpackets=on>
</Proxy>
```

This is the setting that matters. Note that `X-Accel-Buffering: no`, which the
endpoint sends, is an **nginx** convention and has no effect on Apache.

### nginx

```nginx
location ~ \.php$ {
    fastcgi_buffering off;
    # or, honouring the header the endpoint already sends:
    fastcgi_pass_header X-Accel-Buffering;
}
```

### Anything in front

A CDN or reverse proxy (Cloudflare, Varnish, a load balancer) may buffer as well.
Exclude `blocks/elediaai_tutor/stream.php` from response buffering there, and
make sure the connection is not closed by an idle timeout below the configured
request timeout.

### PHP

`output_buffering` normally does not need changing — the endpoint flushes its own
buffers. If your stack still buffers after the web server is configured, set it
per directory rather than globally:

```ini
; public/.user.ini
output_buffering = 0
implicit_flush = 1
```

### Compression

Compression modules buffer to work at all. `text/event-stream` is not part of the
usual `mod_deflate` type list, so this rarely bites — if you added it, exclude it
again.

## Quick test commands

Paths below use the Moodle 5.2 layout where the code lives under `public/`. The PHPUnit suite passes on Moodle 5.2 /
PHP 8.4 / PHPUnit 11 and on Moodle 4.5 / PHPUnit 9; test metadata uses PHP
attributes (`#[CoversClass]`), the Moodle 5.x convention, and data providers
carry the `@dataProvider` annotation as well, which is what PHPUnit 9 reads.

```bash
# PHPUnit — initialise once (re-run after any version bump), then run the component suite.
php public/admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite block_elediaai_tutor_testsuite

# A single test file
vendor/bin/phpunit public/blocks/elediaai_tutor/tests/placement_test.php

# Behat — initialise once, then run this plugin's tagged scenarios (needs Selenium).
php public/admin/tool/behat/cli/init.php
vendor/bin/behat --config "$(php public/admin/tool/behat/cli/util.php --behatdir 2>/dev/null || echo behatdata/behatrun)/behat/behat.yml" --tags @block_elediaai_tutor

# Code style (requires moodlehq/moodle-cs installed via composer)
vendor/bin/phpcs --standard=moodle public/blocks/elediaai_tutor
```

> Note: the footer-branding tests assert the free-block behaviour only when the optional
> `local_elediaai_tutor_premium` add-on is **absent**; when it is installed they verify the
> unlocked behaviour instead, so the suite is green with or without the add-on.

## What it stores

The conversation turns (questions and answers) are stored in Moodle by
`local_elediaai_chatengine`, whose privacy provider exports and erases them.
The block itself keeps the confirmation on first use (only when that
is switched on), short redacted admin diagnostics and the long-term memory preference. A stateful
RAG/Tutor server keeps its own transcript according to its own policy. See
[docs/privacy.md](docs/privacy.md).


## Documentation

- [User, teacher and admin documentation](docs/02-user-doc.md) (German:
  [02-user-doc.de.md](docs/02-user-doc.de.md))
- [Privacy](docs/privacy.md) · [Security](docs/security.md) ·
  [Release notes](docs/releasenotes.md) · [Changes](CHANGES.md)
- Project status and developer documentation (German): [DevFlow](docs/00-master.md)
