<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace local_elediaai_chatengine\local;

use local_elediaai_chatengine\adapter\adapter_exception;
use local_elediaai_chatengine\adapter\backend_refusal;
use local_elediaai_chatengine\local\http\curl_transport;
use local_elediaai_chatengine\local\http\transport;
use moodle_url;

/**
 * Server-side client for the external RAG/Tutor MCP server.
 *
 * Speaks MCP over Streamable HTTP: a single JSON-RPC 2.0 {@code tools/call}
 * request is POSTed to the configured endpoint, and the response is accepted as
 * either a plain JSON body or a {@code text/event-stream} (SSE) body, per the
 * MCP Streamable HTTP transport. The client normalises the tool result into a
 * predictable shape — answer markdown, an optional server conversation id and a
 * list of sources/citations — regardless of whether the server returns
 * structured content or a text payload.
 *
 * This class never has any knowledge of the Moodle user beyond the values it is
 * handed; the user-scoped Moodle MCP token is provisioned elsewhere
 * ({@see token_provider}) and passed in as a tool argument. The token and any
 * configured RAG authorization header are sent server-to-server only and are
 * never returned to the caller or logged.
 *
 * @package    local_elediaai_chatengine
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mcp_client {
    /** @var string MCP protocol version advertised on requests. */
    private const MCP_PROTOCOL_VERSION = '2025-06-18';

    /** @var int cURL's error number for a timeout (CURLE_OPERATION_TIMEDOUT). */
    private const CURLE_OPERATION_TIMEDOUT = 28;

    /** @var int Most outline sections a confirmation card lists. */
    private const MAX_OUTLINE_SECTIONS = 50;

    /** @var int Longest model name or provider taken from an answer (#259). */
    public const MAX_MODEL_FIELD = 100;

    /** @var moodle_url Validated RAG endpoint. */
    private moodle_url $endpoint;

    /** @var string[] Additional HTTP headers, including authorization when configured. */
    private array $authheaders;

    /** @var transport HTTP transport. */
    private transport $transport;

    /** @var int Request timeout in seconds. */
    private int $timeout;

    /** @var string|null The X-Request-ID of the last chat request sent, null before the first. */
    private ?string $lastrequestid = null;

    /**
     * Constructor.
     *
     * @param moodle_url $endpoint Validated RAG MCP endpoint.
     * @param string[]|null $authheaders Additional HTTP headers to send.
     * @param transport $transport HTTP transport.
     * @param int $timeout Request timeout in seconds.
     */
    public function __construct(moodle_url $endpoint, ?array $authheaders, transport $transport, int $timeout) {
        $this->endpoint = $endpoint;
        $this->authheaders = $authheaders ?? [];
        $this->transport = $transport;
        $this->timeout = $timeout;
    }

    /**
     * Build a client for the external RAG agent from the engine's settings.
     *
     * Only the ingestion-API backend is reached this way. LiteRAG runs in this
     * site and is dispatched in-process, so it never needs a transport, an
     * endpoint or a credential.
     *
     * @param transport|null $transport Optional transport override (tests).
     * @return self
     * @throws \moodle_exception When the configured agent URL is missing or invalid.
     */
    public static function for_agent(?transport $transport = null): self {
        global $CFG;

        $endpoint = connection::validated_agent_url();
        $authheaders = connection::agent_auth_headers();

        // A developer container reaches the host through a name the host itself
        // does not answer to; sending the site's own host header keeps virtual
        // host routing intact.
        $endpointparts = parse_url($endpoint->out(false));
        $wwwrootparts = parse_url($CFG->wwwroot);
        if (($endpointparts['host'] ?? '') === 'host.docker.internal' && !empty($wwwrootparts['host'])) {
            $host = $wwwrootparts['host'];
            if (!empty($wwwrootparts['port'])) {
                $host .= ':' . $wwwrootparts['port'];
            }
            $authheaders[] = 'Host: ' . $host;
        }

        return new self(
            $endpoint,
            $authheaders,
            $transport ?? new curl_transport(connection::allow_private_network()),
            connection::request_timeout()
        );
    }

    /**
     * Send a chat turn to the RAG/Tutor server.
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $moodletoken User-scoped Moodle MCP token (server-to-server only).
     * @param string $usermessage The validated user message.
     * @param string|null $courseid Optional course context id.
     * @param string|null $conversationid Optional existing conversation id.
     * @param string $toolname Chat tool name to invoke.
     * @param bool|null $ltmenabled The user's long-term memory consent, or null
     *                              to omit the flag entirely (server without
     *                              memory support; strict schemas stay happy).
     * @param string|null $answerstyle Pedagogical answer style (explain|hint|quiz),
     *                                 or null/empty to omit (server default: explain).
     * @param string|null $userlang The user's Moodle language code (e.g. "de"),
     *                              or null/empty to omit.
     * @param bool|null $ragenabled Whether the agent may use its retrieval/
     *                              knowledge-base tool. When false the agent
     *                              answers from the model alone (LLM-only). Null
     *                              omits the flag (server default: enabled).
     * @param bool|null $moodletoolsenabled Whether the server may call back into
     *                                      this Moodle through webservice_elediamcp
     *                                      for this turn. When false the server must
     *                                      not use any moodle_* tool. Null omits the
     *                                      flag (server default: permitted).
     * @param array|null $persona Structured persona (any of name/role/tone/
     *                            audience/instructions); empty/null sends none.
     * @param string|null $systempromptid Which base prompt the server should answer
     *                                    inside ('tutor'|'aichat'|'elli'); null omits
     *                                    the argument (server default: tutor).
     * @param string|null $intent Optional routing hint ('auto'|'action'|'knowledge'):
     *                            'action' asks the server to skip knowledge-base
     *                            retrieval (Moodle tools + LLM only); null/empty
     *                            omits the argument (server default: auto).
     * @param string|null $pendingdecision Answer to a confirmation card ('confirm'|'decline'), or null.
     * @param callable|null $ondelta Streaming callback, or null for a buffered call.
     * @param string|null $searchcourseids The search scope, comma-separated course ids.
     * @param array $hintarguments Further optional hints, wire name => value, as
     *                             {@see hints::backend_arguments()} builds them
     *                             (feat10: activity_cmid, followup, flow).
     * @return array{
     *     answer: string, conversation_id: ?string, sources: array, topic: ?string,
     *     answer_origin: string, confirmation: ?array, iserror: bool,
     *     prompttokens: ?int, completiontokens: ?int, modelname: string, modelprovider: string,
     *     backgroundprompttokens: ?int, backgroundcompletiontokens: ?int, requestid: ?string,
     *     embeddingtokens: ?int, backgroundembeddingtokens: ?int
     * }
     * @throws adapter_exception On transport or protocol failure.
     */
    public function chat(
        string $systemurl,
        string $moodletoken,
        string $usermessage,
        ?string $courseid,
        ?string $conversationid,
        string $toolname,
        ?bool $ltmenabled = null,
        ?string $answerstyle = null,
        ?string $userlang = null,
        ?bool $ragenabled = null,
        ?bool $moodletoolsenabled = null,
        ?array $persona = null,
        ?string $systempromptid = null,
        ?string $intent = null,
        ?string $pendingdecision = null,
        ?callable $ondelta = null,
        ?string $searchcourseids = null,
        array $hintarguments = []
    ): array {
        $arguments = [
            'system_url' => $systemurl,
            'user_message' => $usermessage,
        ];
        // Explicit resolution of a pending write action (confirmation-card
        // buttons); replaces the typed-"Ja" heuristic on the server.
        if ($pendingdecision !== null && in_array($pendingdecision, ['confirm', 'decline'], true)) {
            $arguments['pending_decision'] = $pendingdecision;
        }
        if ($moodletoken !== '') {
            $arguments['moodle_token'] = $moodletoken;
        }
        if ($courseid !== null && $courseid !== '') {
            $arguments['course_id'] = $courseid;
        }
        if ($searchcourseids !== null && $searchcourseids !== '') {
            $arguments['search_course_ids'] = $searchcourseids;
        }
        if ($conversationid !== null && $conversationid !== '') {
            $arguments['conversation_id'] = $conversationid;
        }
        if ($ltmenabled !== null) {
            $arguments['ltm_enabled'] = $ltmenabled;
        }
        if ($answerstyle !== null && $answerstyle !== '') {
            $arguments['answer_style'] = $answerstyle;
        }
        if ($userlang !== null && $userlang !== '') {
            $arguments['user_lang'] = $userlang;
        }
        if ($ragenabled !== null) {
            $arguments['rag_enabled'] = $ragenabled;
        }
        // Whether the server may call back into this Moodle at all. Sent even
        // when true, unlike the defaults above: this one is a lock, and a lock
        // that is only visible in its closed position leaves the reader of a
        // trace guessing whether it was open or simply not implemented yet.
        // Absent still means "permitted" for a server that predates it.
        if ($moodletoolsenabled !== null) {
            $arguments['moodle_tools_enabled'] = $moodletoolsenabled;
        }
        // Structured persona (name/role/tone/audience/instructions) — only the
        // populated sub-fields are sent; the server uses them as system-prompt
        // guidance inside the base prompt named below. See docs/rag_server_spec.md A.1.
        if (!empty($persona)) {
            $arguments['persona'] = $persona;
        }
        // Which base prompt the server answers inside. 'tutor' is what every
        // server did before the argument existed, so it is left off the wire:
        // an older server sees the request it has always seen.
        if ($systempromptid !== null && $systempromptid !== '' && $systempromptid !== 'tutor') {
            $arguments['system_prompt_id'] = $systempromptid;
        }
        if ($intent !== null && $intent !== '' && $intent !== 'auto') {
            $arguments['intent'] = $intent;
        }
        // The optional hints of feat10 (activity_cmid, followup, flow), already
        // checked and named by hints::backend_arguments(). A server that does
        // not read them answers as before (rag_server_spec A.1).
        foreach ($hintarguments as $name => $value) {
            if (!array_key_exists($name, $arguments)) {
                $arguments[$name] = $value;
            }
        }

        $result = $this->call_tool($toolname, $arguments, $ondelta);
        // The id of exactly this request: a retry is a new request with a new
        // id, and the answer that is kept has to carry the id it came with
        // (rag_server_spec A.8, B.1).
        return self::normalise_tool_result($result) + ['requestid' => $this->lastrequestid];
    }

    /**
     * The X-Request-ID of the last chat request this client sent.
     *
     * Set before the request leaves, so it is also known when the request
     * ends early: a turn the person stopped (feat10) is kept and can be rated
     * like any other answer (ai_suite#192).
     *
     * @return string|null 32 lowercase hex characters, or null before the first chat request.
     */
    public function last_request_id(): ?string {
        return $this->lastrequestid;
    }

    /**
     * A fresh request id: 32 lowercase hex characters (rag_server_spec B.1).
     *
     * The agent uses an id in exactly this format verbatim as the trace id of
     * the turn, which is what lets a rating find the answer it is about later.
     *
     * @return string
     */
    public static function new_request_id(): string {
        return bin2hex(random_bytes(16));
    }

    /**
     * Load history for a conversation via the configured history tool.
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $moodletoken User-scoped Moodle MCP token.
     * @param string $conversationid Conversation id to load.
     * @param string $toolname History tool name to invoke.
     * @return array List of {role, content, sources} message arrays.
     * @throws adapter_exception On transport or protocol failure.
     */
    public function get_history(
        string $systemurl,
        string $moodletoken,
        string $conversationid,
        string $toolname
    ): array {
        $arguments = [
            'system_url' => $systemurl,
            'conversation_id' => $conversationid,
        ];
        if ($moodletoken !== '') {
            $arguments['moodle_token'] = $moodletoken;
        }

        $result = $this->call_tool($toolname, $arguments);

        $structured = $result['structuredContent'] ?? null;
        $messages = [];
        if (is_array($structured) && isset($structured['messages']) && is_array($structured['messages'])) {
            $messages = $structured['messages'];
        } else {
            // Fall back to parsing a JSON text payload.
            $decoded = json_decode(self::collect_text($result), true);
            if (is_array($decoded) && isset($decoded['messages']) && is_array($decoded['messages'])) {
                $messages = $decoded['messages'];
            }
        }

        $clean = [];
        foreach ($messages as $message) {
            if (!is_array($message)) {
                continue;
            }
            $role = (string) ($message['role'] ?? 'assistant');
            $content = (string) ($message['content'] ?? ($message['text'] ?? ''));
            if ($content === '') {
                continue;
            }
            // Per-message sources (same aliases/shape as live answers), so resumed
            // conversations render the same citation cards. Absent ⇒ none.
            $sources = [];
            foreach (['sources', 'citations', 'documents', 'references'] as $key) {
                if (isset($message[$key]) && is_array($message[$key])) {
                    $sources = self::normalise_sources($message[$key]);
                    break;
                }
            }
            $clean[] = [
                'role' => $role === 'user' ? 'user' : 'assistant',
                'content' => $content,
                'sources' => $sources,
            ];
        }
        return $clean;
    }

    /**
     * Record the user's long-term memory consent on the RAG server.
     *
     * Sent immediately when the user toggles the opt-in. Per the integration
     * contract, enabled=false also instructs the server to erase any memory it
     * has already stored for the user (consent revocation = erasure).
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $moodletoken User-scoped Moodle MCP token.
     * @param bool $enabled The user's consent state.
     * @param string $toolname Memory opt-in tool name to invoke.
     * @return void
     * @throws adapter_exception On transport or protocol failure.
     */
    public function set_memory_optin(
        string $systemurl,
        string $moodletoken,
        bool $enabled,
        string $toolname
    ): void {
        $this->call_tool($toolname, [
            'system_url' => $systemurl,
            'moodle_token' => $moodletoken,
            'enabled' => $enabled,
        ]);
    }

    /**
     * Re-derive canonical topic labels for a batch of logged questions.
     *
     * A SITE-LEVEL service operation: the moodle_token belongs to the tutor's
     * auto-provisioned maintenance account ({@see service_user}) — never to a
     * real person — and exists so the server can authenticate the call exactly
     * like every other tool, with no shared transport secret required. The
     * supplied existing labels form the registry the server should classify
     * into.
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $courseid The course the questions belong to.
     * @param string[] $existinglabels Current topic labels for the course.
     * @param array $questions List of ['id' => int, 'text' => string] entries.
     * @param string $toolname Recluster tool name to invoke.
     * @param string|null $moodletoken Maintenance-account MCP token, if available.
     * @return array<int,string> Map of question id => topic label.
     * @throws adapter_exception On transport or protocol failure.
     */
    public function recluster_questions(
        string $systemurl,
        string $courseid,
        array $existinglabels,
        array $questions,
        string $toolname,
        ?string $moodletoken = null
    ): array {
        $args = [
            'system_url' => $systemurl,
            'course_id' => $courseid,
            'existing_labels' => array_values($existinglabels),
            'questions' => array_values($questions),
        ];
        if ($moodletoken !== null && $moodletoken !== '') {
            $args['moodle_token'] = $moodletoken;
        }
        $result = $this->call_tool($toolname, $args);

        $structured = $result['structuredContent'] ?? null;
        $topics = null;
        if (is_array($structured) && isset($structured['topics']) && is_array($structured['topics'])) {
            $topics = $structured['topics'];
        } else {
            $decoded = json_decode(self::collect_text($result), true);
            if (is_array($decoded) && isset($decoded['topics']) && is_array($decoded['topics'])) {
                $topics = $decoded['topics'];
            }
        }
        if ($topics === null) {
            throw new adapter_exception('error_backend_bad_response', 'recluster: no topics in result');
        }

        $map = [];
        foreach ($topics as $entry) {
            if (!is_array($entry) || !isset($entry['id'])) {
                continue;
            }
            $topic = \core_text::substr(trim((string) ($entry['topic'] ?? '')), 0, 100);
            if ($topic !== '') {
                $map[(int) $entry['id']] = $topic;
            }
        }
        return $map;
    }

    /**
     * Ask the RAG server to delete ALL data it holds for the authenticated user.
     *
     * Covers every conversation/transcript and any long-term memory — complete
     * by definition, even for conversations Moodle no longer has pointers to.
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $moodletoken User-scoped Moodle MCP token.
     * @param string $toolname User-level delete tool name to invoke.
     * @return void
     * @throws adapter_exception On transport or protocol failure.
     */
    public function delete_user_data(
        string $systemurl,
        string $moodletoken,
        string $toolname
    ): void {
        $this->call_tool($toolname, [
            'system_url' => $systemurl,
            'moodle_token' => $moodletoken,
        ]);
    }

    /**
     * Ask the RAG server to delete a conversation it owns.
     *
     * Best-effort: throws {@see adapter_exception} on transport/protocol failure so
     * the caller can log it, but the caller should still remove its local record.
     *
     * @param string $systemurl This Moodle site's wwwroot.
     * @param string $moodletoken User-scoped Moodle MCP token.
     * @param string $conversationid Conversation id to delete.
     * @param string $toolname Delete tool name to invoke.
     * @return void
     * @throws adapter_exception On transport or protocol failure.
     */
    public function delete_conversation(
        string $systemurl,
        string $moodletoken,
        string $conversationid,
        string $toolname
    ): void {
        $this->call_tool($toolname, [
            'system_url' => $systemurl,
            'moodle_token' => $moodletoken,
            'conversation_id' => $conversationid,
        ]);
    }

    /**
     * Execute a single MCP tools/call request and return the JSON-RPC result.
     *
     * @param string $toolname Tool name.
     * @param array $arguments Tool arguments.
     * @param callable|null $ondelta Streaming callback, or null for a buffered call.
     * @return array The {@code result} member of the JSON-RPC response.
     * @throws adapter_exception On any transport or protocol error.
     */
    public function call_tool(string $toolname, array $arguments, ?callable $ondelta = null): array {
        $payload = [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/call',
            'params' => [
                'name' => $toolname,
                'arguments' => $arguments,
            ],
        ];

        // Only advertise SSE when the caller can actually render fragments.
        // Without it the server replies with a single JSON body (spec B.2.1),
        // which is exactly the behaviour with streaming switched off.
        $headers = [
            'Content-Type: application/json',
            'Accept: ' . ($ondelta !== null ? 'application/json, text/event-stream' : 'application/json'),
            'MCP-Protocol-Version: ' . self::MCP_PROTOCOL_VERSION,
        ];
        // Every tutor_chat request is named by an id of its own (ai_suite#192,
        // rag_server_spec B.1), kept with the answer so a rating can name it.
        if ($toolname === connection::TOOLS['chat']) {
            $this->lastrequestid = self::new_request_id();
            $headers[] = 'X-Request-ID: ' . $this->lastrequestid;
        }
        $headers = array_merge($headers, $this->authheaders);

        $body = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $url = $this->endpoint->out(false);

        if ($ondelta !== null) {
            // Parse what has arrived so far after every chunk, so fragments reach
            // the learner while the answer is still being generated. Frames may
            // be split across chunks, hence re-parsing the accumulated buffer and
            // only reporting deltas not seen yet.
            $seen = 0;
            $buffer = '';
            $response = $this->transport->post_streaming(
                $url,
                $headers,
                (string) $body,
                $this->timeout,
                function (string $chunk) use (&$buffer, &$seen, $ondelta): void {
                    $buffer .= $chunk;
                    $index = 0;
                    $this->parse_sse($buffer, function (string $delta) use (&$index, &$seen, $ondelta): void {
                        $index++;
                        if ($index > $seen) {
                            $seen = $index;
                            $ondelta($delta);
                        }
                    });
                }
            );
        } else {
            $response = $this->transport->post($url, $headers, (string) $body, $this->timeout);
        }

        if ($response['error'] !== '') {
            // cURL reports a timeout as error 28. It gets its own message: the
            // learner can shorten the question, and an administrator knows
            // which setting to raise (#39).
            if ((int) ($response['errno'] ?? 0) === self::CURLE_OPERATION_TIMEDOUT) {
                throw new adapter_exception(
                    'error_backend_timeout',
                    'transport: ' . $response['error'],
                    0,
                    $this->timeout
                );
            }
            throw new adapter_exception('error_backend_unavailable', 'transport: ' . $response['error']);
        }

        $status = (int) $response['status'];
        if ($status < 200 || $status >= 300) {
            // The agent documents its failures in the body (rag_server_spec,
            // error catalogue). A refusal written for the learner is passed
            // on; a protocol error stays generic for the learner and keeps
            // its message for the administrator.
            $envelope = $this->try_decode_envelope($response);
            $refusal = is_array($envelope['result'] ?? null)
                ? backend_refusal::from_result($envelope['result'], $status, self::retry_after_header($response))
                : null;
            if ($refusal !== null) {
                throw $refusal;
            }
            throw new adapter_exception(
                'error_backend_unavailable',
                'http status ' . $status . self::protocol_error_detail($envelope),
                $status
            );
        }

        $envelope = $this->decode_envelope($response);
        if (isset($envelope['error'])) {
            throw new adapter_exception(
                'error_backend_unavailable',
                'jsonrpc error' . self::protocol_error_detail($envelope)
            );
        }
        if (!isset($envelope['result']) || !is_array($envelope['result'])) {
            throw new adapter_exception('error_backend_bad_response', 'missing result');
        }

        // A failure during a stream arrives with status 200 already sent: the
        // same body comes as `event: error` instead, with the real status in
        // `error.http_status`.
        $refusal = backend_refusal::from_result($envelope['result'], $status);
        if ($refusal !== null) {
            throw $refusal;
        }

        return $envelope['result'];
    }

    /**
     * Decode a response body when it holds a JSON-RPC message, else null.
     *
     * For error responses, whose body may be anything from the documented
     * envelope to a proxy's HTML page.
     *
     * @param array $response Transport response.
     * @return array|null The envelope, or null.
     */
    private function try_decode_envelope(array $response): ?array {
        try {
            return $this->decode_envelope($response);
        } catch (adapter_exception $e) {
            return null;
        }
    }

    /**
     * The JSON-RPC error of an envelope as debug detail.
     *
     * The message is the agent's own and safe to show an administrator
     * (no token, see the spec's table A); a learner never sees debug info.
     *
     * @param array|null $envelope The decoded envelope, or null.
     * @return string ' (code: message)', or ''.
     */
    private static function protocol_error_detail(?array $envelope): string {
        if (!is_array($envelope['error'] ?? null)) {
            return '';
        }
        $code = is_scalar($envelope['error']['code'] ?? null) ? (string) $envelope['error']['code'] : '?';
        $message = is_string($envelope['error']['message'] ?? null)
            ? \core_text::substr(clean_param($envelope['error']['message'], PARAM_TEXT), 0, 200)
            : '';
        return ' (' . $code . ($message !== '' ? ': ' . $message : '') . ')';
    }

    /**
     * Seconds named by a `Retry-After` header.
     *
     * Only the delay-seconds form; the HTTP-date form is not used by the agent.
     *
     * @param array $response Transport response.
     * @return int 0 when absent.
     */
    private static function retry_after_header(array $response): int {
        foreach ($response['headers'] ?? [] as $name => $value) {
            if (strtolower((string) $name) === 'retry-after' && is_numeric(trim((string) $value))) {
                return max(0, (int) trim((string) $value));
            }
        }
        return 0;
    }

    /**
     * Decode the response body, accepting either JSON or an SSE event stream.
     *
     * @param array $response Transport response.
     * @param callable(string): void|null $ondelta Called per streamed answer fragment.
     * @return array Decoded JSON-RPC envelope.
     * @throws adapter_exception When no decodable JSON-RPC message is present.
     */
    private function decode_envelope(array $response, ?callable $ondelta = null): array {
        $body = trim($response['body']);
        if ($body === '') {
            throw new adapter_exception('error_backend_bad_response', 'empty body');
        }

        $contenttype = '';
        foreach ($response['headers'] as $name => $value) {
            if (strtolower((string) $name) === 'content-type') {
                $contenttype = strtolower((string) $value);
                break;
            }
        }

        $isstream = str_contains($contenttype, 'text/event-stream')
            || (str_starts_with($body, 'event:') || str_starts_with($body, 'data:'));

        if ($isstream) {
            $envelope = $this->parse_sse($body, $ondelta);
            if ($envelope !== null) {
                return $envelope;
            }
            throw new adapter_exception('error_backend_bad_response', 'no json-rpc frame in sse stream');
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            throw new adapter_exception('error_backend_bad_response', 'invalid json');
        }
        return $decoded;
    }

    /**
     * Extract the last JSON-RPC frame from an SSE body.
     *
     * Walks {@code data:} lines (concatenating multi-line data per the SSE spec)
     * and returns the final frame that parses as a JSON-RPC message — that is the
     * response to our request once any intermediate streaming events have passed.
     *
     * @param string $body Raw SSE body.
     * @return array|null Decoded envelope, or null when none found.
     */
    private function parse_sse(string $body, ?callable $ondelta = null): ?array {
        $found = null;
        $datalines = [];
        $event = '';
        $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
        $lines[] = ''; // Sentinel to flush the final event.

        foreach ($lines as $line) {
            if ($line === '') {
                if ($datalines !== []) {
                    $payload = implode("\n", $datalines);
                    $datalines = [];
                    $decoded = json_decode($payload, true);
                    if (is_array($decoded) && (isset($decoded['result']) || isset($decoded['error']))) {
                        $found = $decoded;
                    } else if (
                        $ondelta !== null && $event === 'token'
                        && is_array($decoded) && isset($decoded['delta']) && is_string($decoded['delta'])
                    ) {
                        // Incremental answer fragment (B.2.1). Only reported when
                        // the caller asked for it; the final frame stays
                        // authoritative either way.
                        $ondelta($decoded['delta']);
                    }
                }
                $event = '';
                continue;
            }
            if (str_starts_with($line, 'event:')) {
                $event = trim(substr($line, 6));
                continue;
            }
            if (str_starts_with($line, 'data:')) {
                $datalines[] = ltrim(substr($line, 5), ' ');
            }
        }
        return $found;
    }

    /**
     * Normalise an MCP tool result into the block's answer shape.
     *
     * Prefers {@code structuredContent} when the server provides it, otherwise
     * inspects the text content (treating it as JSON when it parses, else as
     * markdown). Recognises a range of common key names for the answer body,
     * conversation id and sources so the block works with differently-shaped
     * RAG servers without configuration.
     *
     * @param array $result The JSON-RPC result.
     * @return array{
     *     answer: string, conversation_id: ?string, sources: array, topic: ?string,
     *     answer_origin: string, confirmation: ?array, iserror: bool,
     *     prompttokens: ?int, completiontokens: ?int, modelname: string, modelprovider: string,
     *     backgroundprompttokens: ?int, backgroundcompletiontokens: ?int,
     *     embeddingtokens: ?int, backgroundembeddingtokens: ?int
     * }
     */
    public static function normalise_tool_result(array $result): array {
        $iserror = !empty($result['isError']);
        $structured = is_array($result['structuredContent'] ?? null) ? $result['structuredContent'] : null;
        $text = self::collect_text($result);

        $payload = $structured;
        if ($payload === null && $text !== '') {
            $decoded = json_decode($text, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        $answer = '';
        $conversationid = null;
        $sources = [];
        $topic = null;
        $answerorigin = 'general';
        $confirmation = null;
        $prompttokens = null;
        $completiontokens = null;
        $backgroundprompttokens = null;
        $backgroundcompletiontokens = null;
        $embeddingtokens = null;
        $backgroundembeddingtokens = null;
        $model = ['name' => '', 'provider' => ''];

        if (is_array($payload)) {
            foreach (['answer', 'text', 'message', 'response', 'content', 'output'] as $key) {
                if (isset($payload[$key]) && is_string($payload[$key]) && $payload[$key] !== '') {
                    $answer = $payload[$key];
                    break;
                }
            }
            foreach (['conversation_id', 'conversationId', 'session_id', 'sessionId', 'thread_id'] as $key) {
                if (!empty($payload[$key]) && is_scalar($payload[$key])) {
                    $conversationid = (string) $payload[$key];
                    break;
                }
            }
            foreach (['sources', 'citations', 'documents', 'references'] as $key) {
                if (isset($payload[$key]) && is_array($payload[$key])) {
                    $sources = self::normalise_sources($payload[$key]);
                    if (!empty($sources)) {
                        $answerorigin = 'rag';
                    }
                    break;
                }
            }
            if (!empty($payload['answer_origin']) && is_string($payload['answer_origin'])) {
                $candidate = clean_param($payload['answer_origin'], PARAM_ALPHA);
                if (in_array($candidate, ['rag', 'mcp', 'general'], true)) {
                    $answerorigin = $candidate;
                }
            }
            // Canonical topic label for analytics clustering (see the spec).
            foreach (['topic', 'subject'] as $key) {
                if (!empty($payload[$key]) && is_string($payload[$key])) {
                    $topic = \core_text::substr(trim($payload[$key]), 0, 100);
                    break;
                }
            }
            if (is_array($payload['confirmation'] ?? null) && !empty($payload['confirmation']['required'])) {
                $confirmation = [
                    'required' => true,
                    'yeslabel' => clean_param((string) ($payload['confirmation']['yeslabel'] ?? 'Ja'), PARAM_TEXT),
                    'nolabel' => clean_param((string) ($payload['confirmation']['nolabel'] ?? 'Nein'), PARAM_TEXT),
                    'yesmessage' => clean_param((string) ($payload['confirmation']['yesmessage'] ?? 'Ja'), PARAM_TEXT),
                    'nomessage' => clean_param((string) ($payload['confirmation']['nomessage'] ?? 'Nein'), PARAM_TEXT),
                    // Generic-card fields (tool annotations + preview facts).
                    'summary' => clean_param((string) ($payload['confirmation']['summary'] ?? ''), PARAM_TEXT),
                    'destructive' => !empty($payload['confirmation']['destructive']),
                    'tooltitle' => clean_param((string) ($payload['confirmation']['tooltitle'] ?? ''), PARAM_TEXT),
                    // What the person is agreeing to, when it is a course outline (#79).
                    'outline' => self::normalise_outline($payload['confirmation']['outline'] ?? null),
                ];
            }
            $usage = is_array($payload['usage'] ?? null) ? $payload['usage'] : $payload;
            $prompttokens = self::first_int($usage, ['prompt_tokens', 'prompttokens', 'input_tokens', 'inputtokens']);
            $completiontokens = self::first_int($usage, ['completion_tokens', 'completiontokens', 'output_tokens', 'outputtokens']);
            // Tokens sent to an embedding model, reported apart from the prompt
            // (ai_suite#225, rag_server_spec A.1): the fields do not overlap.
            $embeddingtokens = self::first_int($usage, ['embedding_tokens']);
            $model = self::normalise_model($payload['model'] ?? null);
            // Tokens of model calls the server made after earlier answers
            // (ai_suite#225, rag_server_spec A.1 "Reporting background token
            // usage"). Its own field, never mixed into the turn's usage.
            if (is_array($payload['background_usage'] ?? null)) {
                $backgroundprompttokens = self::first_int($payload['background_usage'], ['prompt_tokens']);
                $backgroundcompletiontokens = self::first_int($payload['background_usage'], ['completion_tokens']);
                $backgroundembeddingtokens = self::first_int($payload['background_usage'], ['embedding_tokens']);
            }
        }

        if ($answer === '') {
            // No structured/JSON answer: fall back to the raw text content.
            $answer = $text;
        }
        if ($answer === '' && $iserror) {
            $answer = get_string('error_tool_error', 'local_elediaai_chatengine');
        }

        // MCP tool answers are not retrieval-grounded citations. Some MCP
        // servers still return helper references; keep them out of the Tutor UI.
        if ($answerorigin !== 'rag') {
            $sources = [];
        }

        return [
            'answer' => $answer,
            'conversation_id' => $conversationid,
            'sources' => $sources,
            'topic' => $topic,
            'answer_origin' => $answerorigin,
            'confirmation' => $confirmation,
            'iserror' => $iserror,
            'prompttokens' => $prompttokens,
            'completiontokens' => $completiontokens,
            'modelname' => $model['name'],
            'modelprovider' => $model['provider'],
            'backgroundprompttokens' => $backgroundprompttokens,
            'backgroundcompletiontokens' => $backgroundcompletiontokens,
            'embeddingtokens' => $embeddingtokens,
            'backgroundembeddingtokens' => $backgroundembeddingtokens,
        ];
    }

    /**
     * The model the backend says wrote the answer, as plain bounded text (#259).
     *
     * It lands in the provenance record, which is written once and shown on a
     * verification page any signed-in person may open, so whatever arrives is
     * reduced to one line of text and shortened. Anything that is not the documented object -- or a bare
     * string, which some servers send as the model name -- is ignored rather
     * than failing the turn: the field is optional and the site has a fallback.
     *
     * @param mixed $model The raw `model` value.
     * @return array{name: string, provider: string} Both '' when nothing usable was sent.
     */
    private static function normalise_model($model): array {
        if (is_string($model)) {
            $model = ['name' => $model];
        }
        if (!is_array($model)) {
            return ['name' => '', 'provider' => ''];
        }
        $text = static function ($value): string {
            if (!is_string($value)) {
                return '';
            }
            $value = clean_param($value, PARAM_TEXT);
            $value = trim((string) preg_replace('/[\s\p{Cc}]+/u', ' ', $value));
            return \core_text::substr($value, 0, self::MAX_MODEL_FIELD);
        };
        return ['name' => $text($model['name'] ?? null), 'provider' => $text($model['provider'] ?? null)];
    }

    /**
     * A confirmation's course outline, as plain text and bounded.
     *
     * It comes from the backend and lands in the chat window, so every string
     * is reduced to text and shortened, and the list is capped -- a card that
     * scrolls for pages is not one anybody reads before agreeing.
     *
     * @param mixed $outline The raw `confirmation.outline`.
     * @return array{title: string, sections: array<int, array{title: string, summary: string}>}|null
     */
    private static function normalise_outline($outline): ?array {
        if (!is_array($outline) || !is_array($outline['sections'] ?? null)) {
            return null;
        }
        $text = static fn($value, int $max): string => is_string($value)
            ? \core_text::substr(trim(clean_param($value, PARAM_TEXT)), 0, $max)
            : '';

        $sections = [];
        foreach ($outline['sections'] as $section) {
            if (!is_array($section)) {
                continue;
            }
            $title = $text($section['title'] ?? null, 255);
            if ($title === '') {
                continue;
            }
            $sections[] = ['title' => $title, 'summary' => $text($section['summary'] ?? null, 500)];
            if (count($sections) >= self::MAX_OUTLINE_SECTIONS) {
                break;
            }
        }

        return $sections === [] ? null : [
            'title' => $text($outline['title'] ?? null, 255),
            'sections' => $sections,
        ];
    }

    /**
     * Return the first integer-ish value found in a payload.
     *
     * @param array $payload
     * @param string[] $keys
     * @return int|null
     */
    private static function first_int(array $payload, array $keys): ?int {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && is_numeric($payload[$key])) {
                return max(0, (int) $payload[$key]);
            }
        }
        return null;
    }

    /**
     * Concatenate the text parts of an MCP content array.
     *
     * @param array $result The JSON-RPC result.
     * @return string
     */
    private static function collect_text(array $result): string {
        $parts = [];
        $content = $result['content'] ?? [];
        if (is_array($content)) {
            foreach ($content as $item) {
                if (is_array($item) && ($item['type'] ?? '') === 'text' && isset($item['text'])) {
                    $parts[] = (string) $item['text'];
                }
            }
        }
        return trim(implode("\n\n", $parts));
    }

    /**
     * Normalise a heterogeneous sources array into {title, url, snippet} rows.
     *
     * @param array $raw Raw sources from the RAG server.
     * @return array<int,array{title: string,url: string,snippet: string}>
     */
    private static function normalise_sources(array $raw): array {
        $sources = [];
        foreach ($raw as $item) {
            if (is_string($item)) {
                $sources[] = ['title' => $item, 'url' => '', 'snippet' => ''];
                continue;
            }
            if (!is_array($item)) {
                continue;
            }
            $title = (string) ($item['title'] ?? ($item['name'] ?? ($item['source'] ?? '')));
            $url = clean_param((string) ($item['url'] ?? ($item['link'] ?? ($item['uri'] ?? ''))), PARAM_URL);
            $snippet = (string) ($item['snippet'] ?? ($item['text'] ?? ($item['excerpt'] ?? '')));
            if ($title === '' && $url === '' && $snippet === '') {
                continue;
            }
            if ($title === '') {
                $title = $url !== '' ? $url : get_string('source', 'local_elediaai_chatengine');
            }
            $sources[] = ['title' => $title, 'url' => $url, 'snippet' => $snippet];
        }
        return $sources;
    }
}
