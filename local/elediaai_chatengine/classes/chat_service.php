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

namespace local_elediaai_chatengine;

use local_elediaai_chatengine\adapter\adapter;
use local_elediaai_chatengine\adapter\adapter_exception;
use local_elediaai_chatengine\adapter\backend_refusal;
use local_elediaai_chatengine\adapter\capabilities;
use local_elediaai_chatengine\adapter\chat_request;
use local_elediaai_chatengine\adapter\chat_response;
use local_elediaai_chatengine\adapter\ingestionapi_adapter;
use local_elediaai_chatengine\local\connection;
use local_elediaai_chatengine\local\course_scope;
use local_elediaai_chatengine\local\guard;
use local_elediaai_chatengine\local\guest_account;
use local_elediaai_chatengine\local\hints;
use local_elediaai_chatengine\local\markdown_renderer;
use local_elediaai_chatengine\local\message;
use local_elediaai_chatengine\local\mode;
use local_elediaai_chatengine\local\prompt_safety;
use local_elediaai_chatengine\local\quiz_lock;
use local_elediaai_chatengine\local\system_prompt;
use local_elediaai_chatengine\local\thread_store;
use local_elediaai_chatengine\local\token_provider;
use local_elediaai_chatengine\local\turn_abort;
use local_elediaai_chatengine\local\turn_aborted;
use local_elediaai_chatengine\local\usage;
use local_elediaai_chatengine\placement\conversation_titles;
use local_elediaai_chatengine\placement\placement;
use local_elediaai_chatengine\placement\registry;
use local_elediaai_chatengine\placement\user_request_framing;

/**
 * Runs one chat turn, from the placement's request to a render-ready answer.
 *
 * The single path every surface takes. What is decided here — whether the mode
 * is permitted, what the backend is told, what is recorded, what is billed —
 * is decided once, which is the whole reason for extracting the engine. A
 * placement supplies context and asks; it does not orchestrate.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chat_service {
    /** @var string The MCP server's confirmation gate, present when webservice_elediamcp is installed (#168). */
    private const CONFIRMATION_GATE = '\\webservice_elediamcp\\local\\confirmation_gate';

    /** @var string The marker of local_aitransparency, a soft dependency. */
    private const MARKER = '\\local_aitransparency\\marker';

    /**
     * Process one turn.
     *
     * @param string $component The placement's frankenstyle component.
     * @param int $instanceid The placement's own instance id, or 0 for site-wide.
     * @param int $userid The acting user id, or 0 for an unauthenticated visitor.
     * @param string $rawmessage The message as typed.
     * @param int|null $threadid Continue this conversation, or null for the current one.
     * @param string|null $guestkey Guest identifier when userid is 0.
     * @param array $options Extra backend hints from the caller, merged over the placement's.
     *        Server-side and trusted, unlike $clienthints.
     * @param callable|null $ondelta Called per streamed fragment as (string $text, bool $reset).
     * @param int|null $backenduserid The account the backend acts for - the one a callback token
     *        is issued for and the one the quota is booked against. Defaults to $userid. A guest
     *        turn ($userid 0) is always carried by the technical guest account
     *        ({@see \local_elediaai_chatengine\local\guest_account}); leave it null there; any
     *        other account is refused (ai_suite#366).
     * @param array $clienthints Hints the client asked the turn to carry, as a name => value map.
     *        Checked against {@see \local_elediaai_chatengine\local\hints} and then offered to
     *        the placement, which has the final word on every hint it answers for. Nothing here
     *        can widen what the turn is allowed to do; the mode, the backend and the tool
     *        permission are decided elsewhere and are not asked for.
     * @param bool $newthread Start a fresh conversation for this turn instead of continuing the
     *        caller's most recent one. Only meaningful when $threadid is null: a turn that names
     *        a conversation is asking for that one. The previous conversation is kept.
     * @param string $turnkey The key the panel sent this turn with, so that the person can
     *        stop it ({@see \local_elediaai_chatengine\local\turn_abort}, feat10). '' for a
     *        turn that cannot be stopped: it then runs exactly as before.
     * @return array{
     *     threadid: int, answerhtml: string, answermarkdown: string, sources: array,
     *     origin: string, confirmation: ?array, iserror: bool, aigenerated: bool, messageid: int,
     *     aborted: bool
     * }
     *     `messageid` is the stored row id of the answer (local_elediaai_chateng_msg.id),
     *     the same id load_history reports for it later; 0 when no answer was stored
     *     (a backend error). `aborted` is true when the person stopped the answer: what
     *     was stored is the text received up to then.
     * @throws \moodle_exception On access, validation, quota or backend failure.
     */
    public static function send(
        string $component,
        int $instanceid,
        int $userid,
        string $rawmessage,
        ?int $threadid = null,
        ?string $guestkey = null,
        array $options = [],
        ?callable $ondelta = null,
        ?int $backenduserid = null,
        array $clienthints = [],
        bool $newthread = false,
        string $turnkey = ''
    ): array {
        $logged = false;
        try {
            return self::run_turn(
                $component,
                $instanceid,
                $userid,
                $rawmessage,
                $threadid,
                $guestkey,
                $options,
                $ondelta,
                $backenduserid,
                $clienthints,
                $newthread,
                $turnkey,
                $logged
            );
        } catch (\moodle_exception $e) {
            // A turn that never got an answer left no trace at all: no row
            // in the turn log, no error code, and the only evidence of a
            // customer's "Ungueltiger Kontext" was her screenshot (#37). It
            // is recorded now -- once, and not when the failure came after
            // the turn was already logged.
            if (!$logged) {
                self::record_rejection($component, $instanceid, $userid, $e);
            }
            throw $e;
        }
    }

    /**
     * Record a turn that was refused, in the suite's turn log.
     *
     * For the engine's own refusals and for a placement endpoint that refuses
     * before it hands the turn to the engine -- the tutor proves the surface
     * it was sent from first, and that is where #37 failed. The same fields as
     * an answered turn, with `success` off and the error code; neither the
     * question nor an answer is kept.
     *
     * Never allowed to mask the refusal it records: a failure to write the
     * log is reported to developers and swallowed.
     *
     * @param string $component The placement's frankenstyle component.
     * @param int $instanceid The placement instance, 0 for a site-wide surface.
     * @param int $userid Who asked; stored only as a pseudonym.
     * @param \moodle_exception $e Why it was refused.
     * @param \context|null $context Where it happened, when the caller knows; else
     *        the placement is asked, and failing that the system context is used.
     * @return void
     */
    public static function record_rejection(
        string $component,
        int $instanceid,
        int $userid,
        \moodle_exception $e,
        ?\context $context = null
    ): void {
        $recorder = '\\local_elediaai_core\\local\\turn_recorder';
        if (!class_exists($recorder)) {
            return;
        }

        try {
            if ($context === null) {
                try {
                    $context = registry::require_placement($component)->context($instanceid);
                } catch (\Throwable $ignored) {
                    $context = \context_system::instance();
                }
            }

            // The backend's own code says more than the engine's wrapper
            // around it: "tenant_not_found", not "error_backend_refused".
            $errorcode = $e instanceof backend_refusal
                ? 'backend:' . $e->backend_code()
                : $e->module . ':' . $e->errorcode;

            call_user_func([$recorder, 'record'], ...[
                'component' => $component,
                'actionname' => 'chat_turn',
                'contextid' => (int) $context->id,
                'userid' => $userid,
                // Not the question. A refused turn may have been refused
                // precisely because it must not be processed -- no consent,
                // no access -- and the code, place and time are what a
                // diagnosis needs.
                'prompt' => '',
                'response' => '',
                'success' => false,
                'errorcode' => $errorcode,
                'instanceid' => $instanceid,
            ]);
        } catch (\Throwable $failure) {
            debugging(
                'local_elediaai_chatengine: refused turn could not be logged: ' . $failure->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }

    /**
     * Run one turn; {@see send()} without the record of a refusal.
     *
     * @param string $component See {@see send()}.
     * @param int $instanceid See {@see send()}.
     * @param int $userid See {@see send()}.
     * @param string $rawmessage See {@see send()}.
     * @param int|null $threadid See {@see send()}.
     * @param string|null $guestkey See {@see send()}.
     * @param array $options See {@see send()}.
     * @param callable|null $ondelta See {@see send()}.
     * @param int|null $backenduserid See {@see send()}.
     * @param array $clienthints See {@see send()}.
     * @param bool $newthread See {@see send()}.
     * @param string $turnkey See {@see send()}.
     * @param bool $logged Set once the turn is in the turn log.
     * @return array See {@see send()}.
     * @throws \moodle_exception On access, validation, quota or backend failure.
     */
    private static function run_turn(
        string $component,
        int $instanceid,
        int $userid,
        string $rawmessage,
        ?int $threadid,
        ?string $guestkey,
        array $options,
        ?callable $ondelta,
        ?int $backenduserid,
        array $clienthints,
        bool $newthread,
        string $turnkey,
        bool &$logged
    ): array {
        // Who holds the conversation and who the backend acts for are two
        // different questions. They coincide for a logged-in learner and come
        // apart for a guest: the visitor owns the thread (by guest key), the
        // backend acts for the technical guest account, which gets the
        // callback token and the quota (ai_suite#366).
        $guestturn = $userid <= 0;
        $backenduserid = $guestturn ? self::guest_backend_user($backenduserid, $guestkey) : ($backenduserid ?? $userid);
        $placement = registry::require_placement($component);
        $placement->require_access($instanceid, $userid);
        $placement->require_send($instanceid, $userid);
        // Before the rate limit, the quota and the backend: a turn refused
        // because a quiz is open costs nothing and reaches no agent -- and
        // with it none of the Moodle tools the agent would call (#237).
        quiz_lock::enforce($placement, $instanceid, $userid);

        $message = guard::validate_message($rawmessage);
        guard::enforce_rate_limit($userid, $guestkey);
        $dailylimit = $placement->daily_limit($instanceid) ?? connection::daily_message_limit();
        usage::assert_within_limit($backenduserid, $dailylimit);

        $adapter = backend_resolver::require_active();
        $capabilities = $adapter->capabilities();
        $turnmode = self::resolve_mode($placement->mode($instanceid), $capabilities);

        $context = $placement->context($instanceid);
        $persona = $placement->persona($instanceid);

        // Which courses this person may be answered from. Resolved here rather
        // than left to the backend: the enrolment is a Moodle fact, and the
        // backend filters on what it is handed (operator decision 20.09.2026,
        // spec A.1 "Entitlement").
        //
        // It does not touch the mode. Nothing entitled means no course material
        // -- it does not mean no retrieval: the backend also holds a corpus that
        // has nothing to do with enrolments (the Moodle documentation), and
        // rag_enabled: false would shut that off too. It would also relabel an
        // answer read out of Moodle through a tool as the model's own. The
        // first version of this did exactly that, and the history tests said so.
        $scope = course_scope::for_turn(
            $placement->courseid($instanceid),
            $userid,
            $placement->knowledge_scope($instanceid)
        );
        if ($turnmode === mode::GROUNDED && $scope->is_exhausted()) {
            // A knowledge base was configured and this person may see none of
            // it. Sending no argument would tell the server "all the courses
            // this learner is in" -- the opposite of the setting. The one way
            // to say "nothing" is to stop asking for retrieval.
            $turnmode = mode::UNGROUNDED;
        }
        if ($guestturn && $turnmode === mode::GROUNDED && $scope->state !== course_scope::STATE_NAMED) {
            // A guest turn only ever searches the courses named for it (the
            // surface's own). Without a name the backend would fall back to
            // the enrolments of the account it acts for -- the account every
            // guest shares (#366). Same answer as for an exhausted scope.
            $turnmode = mode::UNGROUNDED;
        }
        $thread = self::open_thread(
            $placement,
            $component,
            $instanceid,
            $userid,
            $guestkey,
            $threadid,
            $adapter,
            $turnmode,
            $persona->hash(),
            $context,
            $newthread
        );

        $history = thread_store::messages((int) $thread->id, connection::history_limit());
        // A placement that names conversations does so on the first turn, from
        // the first question (feat10). Only a thread without a title and
        // without turns: a title somebody set is never overwritten.
        if ($history === [] && $thread->title === null && $placement instanceof conversation_titles) {
            thread_store::set_title((int) $thread->id, $placement->default_title($instanceid, $message));
        }
        $hints = self::resolve_hints($placement, $instanceid, $userid, $clienthints, $options);
        if ($guestturn) {
            // Long-term memory is per account, and every guest shares this
            // one: what one guest said would be remembered for the next. The
            // flag is left out, which the contract reads as "no memory, read
            // or write" (rag_server_spec A.1), whatever a placement offered.
            unset($hints['ltmenabled']);
        }

        // A turn the person may stop (feat10): the fragments pass a watch that
        // ends the turn on request, and what arrived until then is kept. A
        // turn without a key takes exactly the path it took before.
        $turnkey = turn_abort::normalise($turnkey);
        $received = '';
        $aborted = false;
        if ($turnkey !== '' && $ondelta !== null) {
            $ondelta = turn_abort::watch($ondelta, $userid, $turnkey, $received);
        }
        $onabort = $turnkey === '' ? null : static function (
            ?string $requestid = null
        ) use (
            &$received,
            &$aborted
        ): chat_response {
            $aborted = true;
            // No origin: what the backend would have said about the answer
            // never arrived, and a guess is worse than no claim. The request
            // id did go out with the request: a stopped answer may be rated
            // like any other (ai_suite#192).
            return new chat_response(answer: $received, origin: '', requestid: $requestid);
        };

        // Whether this message agrees to what the last answer previewed is
        // decided here, from what the person actually sent -- a click on the
        // confirmation card or a message that is nothing but an agreement --
        // and not by the agent's model (#168). The MCP server then lets a
        // write through only with that approval. Keyed by the account the
        // backend acts for, because that is who the tool calls run as. Not
        // for a guest turn: it has no tools, and an approval kept for the
        // shared guest account would be one guest agreeing for another.
        if (!$guestturn && class_exists(self::CONFIRMATION_GATE)) {
            call_user_func(
                [self::CONFIRMATION_GATE, 'user_turn'],
                $backenduserid,
                $message,
                (string) ($hints['pendingdecision'] ?? '')
            );
        }

        $request = new chat_request(
            // Only placements that opt in frame the message as the person's request;
            // every other placement keeps the default frame word for word.
            usermessage: $placement instanceof user_request_framing
                ? prompt_safety::frame_user_request($message)
                : prompt_safety::frame_user_input($message),
            question: $message,
            history: $history,
            persona: $persona,
            // The placement says what kind of conversation this is; the backend
            // owns the prompt it answers inside. Normalised here so a placement
            // that returns something outside the contract degrades to the tutor
            // prompt rather than sending a value no server has to accept.
            systempromptid: system_prompt::normalise($placement->system_prompt_id()),
            mode: $turnmode,
            userid: $backenduserid,
            contextid: (int) $context->id,
            courseid: (int) $thread->courseid,
            coursescope: $scope,
            convkey: $thread->convkey !== null ? (string) $thread->convkey : null,
            // MCP abgeschaltet: ohne Werkzeuge, statt dass der Agent in die
            // 503 des Endpunkts laeuft. Das Token bleibt -- es weist die
            // Person beim Backend aus. Ein Gastzug hat nie Werkzeuge: das
            // Token gehoert dem gemeinsamen Gastkonto, nicht dem Gast (#366).
            allowtools: !$guestturn && $placement->allow_tools($instanceid) && $capabilities->supportstools
                && !token_provider::is_mcp_switched_off(),
            language: current_language(),
            options: $hints,
            ondelta: $capabilities->supportsstreaming ? $ondelta : null,
        );

        $turnstarted = time();
        $booked = null;
        $response = self::dispatch(
            $adapter,
            $request,
            $component,
            $message,
            $backenduserid,
            $ondelta,
            $booked,
            $onabort
        );
        // The buffered path cannot be interrupted: the wish is looked at once
        // the answer is back, before it is stored. The whole answer is kept,
        // marked, because the person never saw it.
        if ($turnkey !== '') {
            $aborted = $aborted || turn_abort::is_requested($userid, $turnkey);
            turn_abort::clear($userid, $turnkey);
        }

        // A backend that returned citations for an ungrounded turn must not
        // make the interface claim the answer was grounded, and the audit trail
        // must not record it as such either.
        if ($turnmode === mode::UNGROUNDED) {
            $response = $response->without_sources();
        }

        // Eine Fehlermeldung ist keine Antwort. Sie landete bisher als
        // Assistentenbeitrag im Verlauf, reiste mit der naechsten Frage als
        // Kontext zum Modell, bekam eine Kennzeichnung als KI-Ausgabe und einen
        // Nachweis im Transparenzregister -- fuer einen Satz, den kein Modell
        // geschrieben hat. Gespeichert wird nur die Frage; das Turn-Protokoll
        // haelt den Fehlschlag mit Code fest.
        $messageid = self::record_turn($thread, $message, $response->iserror ? null : $response, $aborted);
        $turnid = self::record_in_turn_log(
            $component,
            $instanceid,
            $userid,
            $adapter,
            $message,
            $response,
            (int) $context->id,
            $turnstarted,
            $booked,
            in_array((string) ($hints['pendingdecision'] ?? ''), hints::values('pendingdecision'), true)
        );
        $logged = true;
        // What the backend used after earlier answers of this person
        // (ai_suite#225): into the quota counters and a turn-log row of its
        // own, never into this turn's row.
        self::book_background($component, $backenduserid, $adapter, $response);
        // Der Simulator erzeugt keinen Text mit einem Modell; seine Antworten
        // tragen schon den Hinweis "Simulation" und sind keine KI-Ausgabe.
        $generated = !$response->iserror && $adapter::id() !== 'simulator';
        $provenanceuuid = !$generated ? null : self::audit(
            $component,
            $adapter,
            $response,
            $backenduserid,
            (int) $context->id,
            $turnid
        );
        usage::increment($backenduserid);

        // Which preview the card stands for (#168): a click on it later must
        // approve that one and not a second write the model previewed alongside.
        $confirmation = $guestturn ? null : $response->confirmation;
        if (!$guestturn && class_exists(self::CONFIRMATION_GATE)) {
            call_user_func([self::CONFIRMATION_GATE, 'answer_shown'], $backenduserid, $confirmation);
            // The card names the tool by its English catalogue title; the
            // person reads it in their own language. After answer_shown(),
            // which matches on the original.
            $label = is_array($confirmation) ? (string) ($confirmation['tooltitle'] ?? '') : '';
            $translated = $label !== '' ? call_user_func([self::CONFIRMATION_GATE, 'display_title'], $label) : null;
            if ($translated !== null) {
                $confirmation['tooltitle'] = $translated;
            }
        }

        return [
            'threadid' => (int) $thread->id,
            'answerhtml' => self::render_marked($response->answer, $context, $provenanceuuid),
            'answermarkdown' => $response->answer,
            'sources' => $response->sources,
            'origin' => $response->origin,
            'confirmation' => $confirmation,
            'iserror' => $response->iserror,
            // Art. 50 Abs. 2: the panel marks the turn for machines as well as
            // for readers (#52). The same rule as the provenance record above.
            'aigenerated' => $generated,
            // The answer's stable id (feat10): the row it was stored under, so
            // a fresh, a streamed and a restored answer carry the same one.
            'messageid' => $messageid,
            // Stopped by the person (feat10): stored with what had arrived.
            'aborted' => $aborted,
        ];
    }

    /**
     * The answer, rendered and marked as AI output.
     *
     * Art. 50 has two halves and they are different duties: the reader has to be
     * able to tell (Abs. 1 -- a visible sentence), and a machine has to be able
     * to detect it (Abs. 2 -- the IPTC vocabulary term plus a resolvable
     * record). Both come from `local_aitransparency`, and both are skipped when
     * there is no provenance record: a marker that points nowhere is worse than
     * none, because it looks like evidence.
     *
     * @param string $answer The answer as Markdown.
     * @param \context $context Rendering context.
     * @param string|null $uuid Provenance UUID, or null when unrecorded.
     * @param adapter $adapter The backend that answered.
     * @return string
     */
    private static function render_marked(
        string $answer,
        \context $context,
        ?string $uuid
    ): string {
        $html = markdown_renderer::render($answer, $context);
        if ($uuid === null || !class_exists(self::MARKER)) {
            return $html;
        }

        // Der Eintrag blieb auf "pending", und die Pruefseite meldete "noch nicht
        // gekennzeichnet" fuer eine Antwort, die es war.
        \local_aitransparency\provenance::set_mark_state($uuid, 'marked');
        return self::mark_html($html, $uuid);
    }

    /**
     * Rendered answer HTML with the AI marking and the notice of its record.
     *
     * The one place the chat marks an answer: a fresh answer comes through
     * {@see render_marked()}, a restored one through
     * {@see \local_elediaai_chatengine\external\load_history} (#339), and both
     * have to look the same -- the tutor builds its link behind "Herkunft
     * prüfen" from this notice. Touches no record; the caller vouches that
     * the UUID belongs to this answer.
     *
     * @param string $html The answer, rendered and sanitised.
     * @param string $uuid The provenance record's UUID.
     * @return string The HTML unchanged when local_aitransparency is missing.
     */
    public static function mark_html(string $html, string $uuid): string {
        $markerclass = self::MARKER;
        if (!class_exists($markerclass)) {
            return $html;
        }

        $wrapped = call_user_func([$markerclass, 'wrap_text'], $html, $uuid);
        // Ohne Namen in Klammern. Hier stand die Kennung des Backends, und das
        // war zweimal falsch: einmal als rohe Kennung („ingestionapi"), und
        // einmal in der Sache -- dieser Dienst fuellt die Vektordatenbank und
        // reicht die Frage weiter, erzeugt den Text aber nicht. Welches Modell
        // ihn geschrieben hat, erfaehrt die Suite nicht. Einen Dienst zu
        // nennen, der es nicht war, ist schlechter als keinen zu nennen.
        // How it looks is the site's choice for chats (#42); "once" shows the
        // sentence at the panel and the compact mark under each answer.
        $style = null;
        if (method_exists($markerclass, 'style')) {
            $style = call_user_func([$markerclass, 'style'], 'chat');
            if ($style === 'once') {
                $style = 'compact';
            }
        }
        return $wrapped . call_user_func([$markerclass, 'notice'], $uuid, null, $style);
    }

    /**
     * The hints this turn actually carries.
     *
     * Three layers, and the order is the point. What the client asked for is
     * checked against the engine's vocabulary first, so an unknown name or an
     * invented value never reaches a backend. The placement is then offered
     * what survived and answers with the hints it stands behind - an instance
     * that locked its answer style overrules the wish here, which is why the
     * lock cannot be lifted by editing a request. Whatever the placement does
     * not answer for stays as the client asked: the decision on a confirmation
     * card belongs to the panel that showed it, and no placement should have to
     * repeat it to keep it. The caller's own hints come last: code on this side
     * of the wire has already decided.
     *
     * The hints marked placement-only in the vocabulary (feat10: `activity`,
     * `followup`, `flow`) are the exception to "stays as the client asked":
     * they reach the backend only when the placement returns them.
     *
     * @param placement $placement The placement being addressed.
     * @param int $instanceid The instance id.
     * @param int $userid The acting user id.
     * @param array $clienthints Hints the client asked for, unchecked.
     * @param array $options Hints the calling code supplied server-side.
     * @return array Hint name => value.
     */
    private static function resolve_hints(
        placement $placement,
        int $instanceid,
        int $userid,
        array $clienthints,
        array $options
    ): array {
        $wished = hints::sanitise($clienthints);
        // The hints added with feat10 (activity, followup, flow) travel only
        // when the placement returns them: an activity id in particular is
        // only worth passing on once the placement has checked it.
        $passthrough = array_diff_key($wished, array_flip(hints::placement_only()));

        return array_merge($passthrough, $placement->options($instanceid, $userid, $wished), $options);
    }

    /**
     * The account a guest turn is carried by, after checking what binds it to the guest.
     *
     * Every guest shares the technical guest account (#366), so the account
     * cannot tell guests apart; the guest key does. A key short enough to be
     * guessed, or none, would let two visitors meet in one conversation, so
     * the turn is refused. So is a placement that names a different account:
     * a real person's account here would hand that person's data to a guest,
     * and the site guest has no token to give.
     *
     * @param int|null $requested The account the caller asked for, normally null.
     * @param string|null $guestkey The guest's session key.
     * @return int The guest account's id.
     * @throws \coding_exception When the key is unusable or another account was asked for.
     */
    private static function guest_backend_user(?int $requested, ?string $guestkey): int {
        if (!guest_account::is_usable_key($guestkey)) {
            throw new \coding_exception('A guest turn needs an unguessable guest key.');
        }
        $guestaccountid = guest_account::id();
        if ($requested !== null && $requested !== $guestaccountid) {
            throw new \coding_exception('A guest turn is carried by the guest account and by no other.');
        }

        return $guestaccountid;
    }

    /**
     * The mode this turn actually runs in.
     *
     * A mode the backend does not report is refused rather than downgraded.
     * Downgrading would answer the question in a way the placement did not ask
     * for and nobody would be told; refusing is visible and can be fixed.
     *
     * @param string $requested The placement's configured mode.
     * @param capabilities $capabilities The backend's report.
     * @return string The mode to use.
     * @throws \moodle_exception When the backend cannot answer in that mode.
     */
    private static function resolve_mode(string $requested, capabilities $capabilities): string {
        $requested = mode::normalise($requested);
        if ($requested === mode::UNGROUNDED && !$capabilities->supportsungrounded) {
            throw new \moodle_exception('error_mode_unsupported', 'local_elediaai_chatengine');
        }

        return $requested;
    }

    /**
     * Resume the requested conversation, open the current one, or start a new one.
     *
     * Three answers, because "no conversation id" carries two different
     * questions. A panel that was simply reopened wants to carry on where it
     * left off, and gets the current thread. A panel whose user pressed "new
     * conversation" wants the opposite, and would silently be handed the old
     * thread back if that wish were not stated: the log looks empty, the
     * backend is told the whole previous history, and no new conversation ever
     * appears in the list.
     *
     * @param placement $placement The placement.
     * @param string $component The placement component.
     * @param int $instanceid The instance id.
     * @param int $userid The acting user id.
     * @param string|null $guestkey Guest identifier when userid is 0.
     * @param int|null $threadid An explicitly requested conversation, or null.
     * @param adapter $adapter The active backend.
     * @param string $turnmode The resolved mode.
     * @param string $personahash Fingerprint of the effective persona.
     * @param \context $context The placement context.
     * @param bool $newthread Start a fresh conversation instead of resuming the current one.
     * @return \stdClass The thread record.
     * @throws \moodle_exception When a requested conversation is not the caller's, or not this placement's (#308).
     */
    private static function open_thread(
        placement $placement,
        string $component,
        int $instanceid,
        int $userid,
        ?string $guestkey,
        ?int $threadid,
        adapter $adapter,
        string $turnmode,
        string $personahash,
        \context $context,
        bool $newthread = false
    ): \stdClass {
        if ($threadid !== null) {
            $thread = thread_store::owned_in($threadid, $component, $instanceid, $userid, $guestkey);
            if ($thread === null) {
                throw new \moodle_exception('error_thread_not_found', 'local_elediaai_chatengine');
            }
            return $thread;
        }

        if ($newthread) {
            return thread_store::create(
                $component,
                $instanceid,
                (int) $context->id,
                $placement->courseid($instanceid),
                $userid,
                $guestkey,
                $adapter::id(),
                $turnmode,
                $personahash
            );
        }

        return thread_store::open(
            $component,
            $instanceid,
            (int) $context->id,
            $placement->courseid($instanceid),
            $userid,
            $guestkey,
            $adapter::id(),
            $turnmode,
            $personahash
        );
    }

    /**
     * Ask the backend, once, with a single retry for a rejected credential.
     *
     * The other single retry: a backend that answers `conversation_not_found`
     * is asked again without the conversation id, as its spec prescribes.
     *
     * The retry exists only for 401/403: a cached callback token may have been
     * revoked, and a fresh one cures it. Every other failure — a timeout, a
     * 5xx, an unreadable answer — is not cured by retrying, and retrying would
     * send the same turn to the backend a second time.
     *
     * The whole call including the retry is wrapped in the shared quota
     * manager, so a retried turn stays one billable answer. The backend's own
     * measured token counts are handed over where it reports them: no local
     * estimate can see the backend's system prompt, its tool loop or its
     * reranking, so an estimate is wrong in one direction only.
     *
     * @param adapter $adapter The active backend.
     * @param chat_request $request The assembled request.
     * @param string $component The placement component, for the quota ledger.
     * @param string $message The plain user message, for the quota estimate.
     * @param int $userid The acting user id.
     * @param callable|null $ondelta Streaming callback, to reset on retry.
     * @param array|null $booked Filled with the token counts the credit ledger
     *                           actually booked, and whether they are estimated.
     * @param callable|null $onabort Builds the answer of a turn the person stopped
     *                           ({@see turn_aborted}); null when the turn cannot be stopped.
     *                           Inside the quota wrapper on purpose: a stopped turn is
     *                           booked like a sent one (feat10).
     * @return chat_response The answer.
     * @throws \moodle_exception When the backend fails.
     */
    private static function dispatch(
        adapter $adapter,
        chat_request $request,
        string $component,
        string $message,
        int $userid,
        ?callable $ondelta,
        ?array &$booked = null,
        ?callable $onabort = null
    ): chat_response {
        $attempt = static function () use ($adapter, $request, $userid, $ondelta): chat_response {
            try {
                return $adapter->chat($request);
            } catch (backend_refusal $e) {
                // The backend has forgotten the conversation (expired, or
                // deleted on its side). Its spec asks for a new one; the
                // history kept here still travels with the turn, so the learner
                // loses nothing and does not have to start over by hand. The
                // new conversation id replaces the old one with the answer.
                if ($e->backend_code() !== backend_refusal::CONVERSATION_NOT_FOUND || $request->convkey === null) {
                    throw $e;
                }
                if ($ondelta !== null) {
                    $ondelta('', true);
                }
                return $adapter->chat($request->without_convkey());
            } catch (adapter_exception $e) {
                if (!$e->is_auth_failure() || $userid <= 0) {
                    throw $e;
                }
                token_provider::forget_cached_token($userid);
                // The first attempt may already have streamed fragments; tell
                // the caller to discard them so the retry does not append its
                // answer to a half-rendered one.
                if ($ondelta !== null) {
                    $ondelta('', true);
                }
                return $adapter->chat($request);
            }
        };
        $call = $onabort === null ? $attempt : static function () use ($attempt, $onabort): chat_response {
            try {
                return $attempt();
            } catch (turn_aborted $e) {
                return $onabort($e->requestid);
            }
        };

        $manager = '\\local_elediaai_core\\quota_aware_ai_manager';
        if (!class_exists($manager)) {
            return $call();
        }

        return $manager::process_callback(
            $userid,
            $component,
            $message,
            $call,
            // Input is prompt plus embeddings (ai_suite#225): the agent reports
            // them apart, the quota counts them as before.
            static fn(chat_response $response): array => [
                'prompttokens' => $response->input_tokens(),
                'completiontokens' => $response->completiontokens,
            ],
            $booked,
        );
    }

    /**
     * Write the turn to the shared store.
     *
     * @param \stdClass $thread The thread record.
     * @param string $message The plain user message.
     * @param chat_response|null $response The backend's answer, null when the turn failed.
     * @param bool $aborted Whether the person stopped the answer (feat10).
     * @return int The id of the stored answer, 0 when none was stored.
     */
    private static function record_turn(
        \stdClass $thread,
        string $message,
        ?chat_response $response,
        bool $aborted = false
    ): int {
        $threadid = (int) $thread->id;
        $messageid = 0;

        thread_store::add_message($threadid, message::ROLE_USER, $message);
        if ($response !== null) {
            $messageid = thread_store::add_message(
                $threadid,
                message::ROLE_ASSISTANT,
                $response->answer,
                $response->sources,
                $response->origin,
                $aborted,
                // The id of the request whose answer is kept (ai_suite#192):
                // after a retry that is the second request's, not the first's.
                $response->requestid
            );
        }
        if ($response !== null && $response->convkey !== null && $response->convkey !== (string) $thread->convkey) {
            thread_store::set_convkey($threadid, $response->convkey);
        }
        thread_store::touch($threadid, $message);

        // Twice the history limit, so the store keeps a little more than travels
        // with a request and a reader still sees the turn before the one that
        // was quoted.
        thread_store::trim($threadid, connection::history_limit() * 2);

        return $messageid;
    }

    /**
     * Put the turn into the suite's turn log -- what was asked and answered,
     * on what it was grounded, and not by whom.
     *
     * The engine does not go through `core_ai`, so nothing records its turns on
     * its behalf. It used to write into Moodle's own `ai_action_register` by
     * rebuilding a private core method; since the suite keeps its own turn log
     * it writes there instead, and three fields the engine has always carried
     * finally arrive somewhere: `origin` (grounded, general or read out of
     * Moodle through a tool), `topic`, and the primary citation. Those are
     * exactly what the course report needs to say which questions the material
     * failed to answer -- the analytics that consumed them fell silent on
     * 27.08.2026 when the block became a placement, and nobody noticed.
     *
     * The prompt, the answer and the place are recorded; the person is not.
     * That is the operator's decision of 05.09.2026, enforced where the row is
     * written rather than where it is displayed. What the log does carry is a
     * salted pseudonym, so the report can tell five askers from one and an
     * erasure request stays answerable -- see
     * `local_elediaai_core\local\pseudonym`.
     *
     * Separate from {@see audit()}, which feeds `local_aitransparency`. That
     * register is the mirror image -- it keeps the person and hashes the
     * content -- because it answers the Art. 50 question about one output.
     *
     * @param string $component The placement's frankenstyle component.
     * @param int $instanceid The placement instance, 0 for a site-wide surface.
     * @param int $userid Who asked; stored only as a pseudonym.
     * @param adapter $adapter The backend that answered.
     * @param string $message What was asked.
     * @param chat_response $response What came back.
     * @param int $contextid Where the turn happened.
     * @param int $turnstarted When it was dispatched.
     * @param array|null $booked What the credit chokepoint booked, if anything.
     * @param bool $decision Whether the turn answers a confirmation card.
     * @return int|null The turn log row id, null when not recorded.
     */
    private static function record_in_turn_log(
        string $component,
        int $instanceid,
        int $userid,
        adapter $adapter,
        string $message,
        chat_response $response,
        int $contextid,
        int $turnstarted,
        ?array $booked = null,
        bool $decision = false
    ): ?int {
        $recorder = '\\local_elediaai_core\\local\\turn_recorder';
        if (!class_exists($recorder)) {
            return null;
        }

        // The first entry, sources[0], is the primary citation; the rest are ordered behind it.
        $primary = $response->sources[0] ?? null;
        $sourcetitle = null;
        $cmid = null;
        if (is_array($primary)) {
            $sourcetitle = isset($primary['title']) ? (string) $primary['title'] : null;
            $cmid = isset($primary['cmid']) ? (int) $primary['cmid'] : null;
        }

        $model = self::model_of($adapter, $response);

        return call_user_func([$recorder, 'record'], ...[
            'component' => $component,
            // Ein Klick auf die Bestaetigungskarte ("Ja, ausfuehren") ist ein
            // Entscheidungszug, keine Frage (ai_suite#210). Er bleibt im
            // Protokoll und zaehlt fuers Kontingent, aber als eigene Aktion:
            // die Fragenstatistik und der Recluster lesen nur chat_turn, und
            // eine Bestaetigung als Frage zwang der Agent in ein Inhaltslabel.
            // Der Wert entspricht insights::ACTION_DECISION; hier als
            // Literal, wie der Recorder selbst nur ueber seinen Namen
            // angesprochen wird.
            'actionname' => $decision ? 'chat_decision' : 'chat_turn',
            'contextid' => $contextid,
            'userid' => $userid,
            'prompt' => $message,
            'response' => $response->answer,
            'success' => !$response->iserror,
            'errorcode' => $response->iserror ? 'backend_error' : null,
            // Nicht die rohen Werte der Antwort: die sind leer, sobald das
            // Backend kein usage-Feld schickt, waehrend der Engpass eine
            // Schaetzung auf das Guthaben gebucht hat. Das Protokoll haelt
            // dieselbe Zahl fest wie die Abrechnung, und die Kennzeichnung
            // sagt, welche der beiden es ist.
            'prompttokens' => (int) ($booked['prompttokens'] ?? $response->input_tokens()),
            'completiontokens' => (int) ($booked['completiontokens'] ?? $response->completiontokens),
            'tokensestimated' => (bool) ($booked['estimated'] ?? false),
            'instanceid' => $instanceid,
            'origin' => $response->origin,
            'topic' => $response->topic,
            'sourcetitle' => $sourcetitle,
            'cmid' => $cmid,
            'provider' => $adapter::id(),
            // Dieselbe Angabe wie im Herkunftsnachweis (#259), damit Protokoll
            // und Pruefseite nicht zwei Modelle fuer eine Antwort nennen.
            'model' => $model !== '' ? $model : null,
            'timestarted' => $turnstarted,
        ]);
    }

    /**
     * Book the tokens of the backend's background runs (ai_suite#225).
     *
     * A server may summarise a conversation or update a learner's long-term
     * memory after an answer has left; those tokens cannot be in that turn's
     * `usage`. It reports them, summed per person, with the next result as
     * `background_usage` (rag_server_spec A.1). They go into the person's
     * quota counters (hour, day, month) and into a turn-log row of their own
     * with `actionname = background`: no prompt, no answer, no course -- the
     * runs may belong to another conversation or course -- and the component
     * of the turn that carried them. The turn's own row stays the cost of
     * the turn.
     *
     * Embedding tokens (`embedding_tokens`, reported apart from the prompt)
     * are booked as input with the prompt tokens, as for the turn itself
     * ({@see chat_response::background_input_tokens()}).
     *
     * Nothing is booked when the field is absent or all numbers are zero,
     * and for a turn without a person to book against. Never allowed to fail
     * the turn: a failure is reported to developers and swallowed.
     *
     * @param string $component The placement's frankenstyle component.
     * @param int $userid The account the backend acted for, as for the turn's quota.
     * @param adapter $adapter The backend that answered.
     * @param chat_response $response The answer carrying the report.
     * @return void
     */
    private static function book_background(
        string $component,
        int $userid,
        adapter $adapter,
        chat_response $response
    ): void {
        $prompttokens = $response->background_input_tokens();
        $completiontokens = max(0, (int) $response->backgroundcompletiontokens);
        if ($userid <= 0 || ($prompttokens === 0 && $completiontokens === 0)) {
            return;
        }

        try {
            $quota = '\\local_elediaai_core\\local\\quota_manager';
            if (class_exists($quota)) {
                // Booked, but not counted as a request: the person did not ask
                // for these runs (ai_suite#225). Needs core 1.14.6, which
                // version.php requires.
                call_user_func(
                    [$quota, 'record_usage'],
                    $userid,
                    $prompttokens,
                    $completiontokens,
                    $component,
                    countrequest: false
                );
            }
            $recorder = '\\local_elediaai_core\\local\\turn_recorder';
            if (class_exists($recorder)) {
                call_user_func([$recorder, 'record'], ...[
                    'component' => $component,
                    'actionname' => 'background',
                    // No course: when the tokens are reported, which course the
                    // runs belonged to is not reliably known.
                    'contextid' => (int) \context_system::instance()->id,
                    'userid' => $userid,
                    'prompt' => '',
                    'response' => '',
                    'success' => true,
                    'prompttokens' => $prompttokens,
                    'completiontokens' => $completiontokens,
                    'tokensestimated' => false,
                    'provider' => $adapter::id(),
                ]);
            }
        } catch (\Throwable $e) {
            debugging(
                'local_elediaai_chatengine: background usage could not be booked: ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
        }
    }

    /**
     * The model behind an answer, as one readable line (#259).
     *
     * What the backend reported wins: it knows which model wrote this answer,
     * an administrator only knows which one it usually is. Without a report
     * the RAG agent's configured fallback stands in. Nothing known stays
     * empty -- a guessed model in a provenance record would be worse than a
     * missing one.
     *
     * @param adapter $adapter The backend that answered.
     * @param chat_response $response The answer.
     * @return string For example „gpt-oss-120b (IONOS)", or ''.
     */
    public static function model_of(adapter $adapter, chat_response $response): string {
        $reported = $response->reported_model();
        if ($reported !== '') {
            return $reported;
        }
        if ($adapter::id() === ingestionapi_adapter::id()) {
            return connection::agent_model();
        }
        return '';
    }

    /**
     * Record the answer in the AI transparency trail, when it is installed.
     *
     * Never allowed to break a chat turn: the trail documents what happened,
     * and a documentation failure that swallowed the answer would be worse
     * than the gap it was trying to avoid.
     *
     * @param string $component The placement component.
     * @param adapter $adapter The backend that answered.
     * @param chat_response $response The answer.
     * @param int $userid The acting user id.
     * @param int $contextid The context id.
     * @return void
     */
    private static function audit(
        string $component,
        adapter $adapter,
        chat_response $response,
        int $userid,
        int $contextid,
        ?int $turnid = null
    ): ?string {
        if (!class_exists('\\local_aitransparency\\provenance')) {
            return null;
        }

        try {
            return \local_aitransparency\provenance::record(new \local_aitransparency\record_request(
                component: $component,
                actionname: 'generate_text',
                // The backend id, which is what actually answered. For LiteRAG
                // that is a plugin; for the RAG agent it is a service outside
                // this site, so the id is the only name it has here.
                provider: $adapter::id(),
                // Which model wrote the text (#259): what the backend reported,
                // else what the site configured for it, else nothing. Written
                // once; a later change of the setting leaves this record alone.
                model: self::model_of($adapter, $response),
                userid: $userid,
                contextid: $contextid,
                assettype: 'text',
                content: $response->answer,
                turnid: $turnid,
            ));
        } catch (\Throwable $e) {
            debugging(
                'local_elediaai_chatengine: provenance record failed: ' . $e->getMessage(),
                DEBUG_DEVELOPER
            );
            return null;
        }
    }
}
