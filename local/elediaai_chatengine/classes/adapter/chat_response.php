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

namespace local_elediaai_chatengine\adapter;

/**
 * What a backend returned for one turn.
 *
 * Token counts are the backend's own measurement where it reports one. They
 * are passed to the quota manager rather than estimated locally, because a
 * local estimate cannot see the backend's system prompt, its tool loop or its
 * reranking and would book a number that is wrong in one direction only.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class chat_response {
    /** @var string The answer came from retrieved course material. */
    public const ORIGIN_GROUNDED = 'grounded';

    /** @var string The answer came from the model's own knowledge. */
    public const ORIGIN_GENERAL = 'general';

    /**
     * @var string The answer was built from Moodle's own data through the
     * connector's tools. Distinct from grounded, which means retrieval over the
     * indexed course material: a learner should be able to tell "I looked this
     * up in your course" from "I read it out of Moodle for you".
     */
    public const ORIGIN_MCP = 'mcp';

    /**
     * Constructor.
     *
     * @param string $answer The answer as Markdown.
     * @param string|null $convkey Conversation id to resume with, or null for a stateless backend.
     * @param array $sources Ordered citations; sources[0] is the primary one.
     * @param string $origin One of the ORIGIN_* constants.
     * @param string|null $topic Canonical topic label, when the backend supplies one.
     * @param array|null $confirmation Pending write action the user must confirm, or null.
     * @param bool $iserror Whether the backend answered but reported a tool-level error.
     * @param int|null $prompttokens Measured prompt tokens, or null when not reported.
     * @param int|null $completiontokens Measured completion tokens, or null when not reported.
     * @param string $modelname The model that wrote the answer, as the backend reported it, or ''.
     * @param string $modelprovider Who runs that model, as the backend reported it, or ''.
     * @param string|null $requestid The X-Request-ID of the request that produced this answer
     *        (ai_suite#192), or null for a backend that is not asked over HTTP.
     * @param int|null $backgroundprompttokens Prompt tokens of the backend's background runs
     *        reported with this answer (ai_suite#225), or null when not reported.
     * @param int|null $backgroundcompletiontokens Completion tokens of those runs, or null.
     * @param int|null $embeddingtokens Tokens the backend sent to an embedding model for this
     *        turn, reported apart from the prompt (ai_suite#225), or null when not reported.
     * @param int|null $backgroundembeddingtokens Embedding tokens of the background runs, or null.
     */
    public function __construct(
        /** @var string The answer as Markdown. */
        public readonly string $answer,
        /** @var string|null Conversation id to resume with. */
        public readonly ?string $convkey = null,
        /** @var array Ordered citations. */
        public readonly array $sources = [],
        /** @var string Where the answer came from. */
        public readonly string $origin = self::ORIGIN_GENERAL,
        /** @var string|null Canonical topic label. */
        public readonly ?string $topic = null,
        /** @var array|null Pending write action. */
        public readonly ?array $confirmation = null,
        /** @var bool Whether the backend reported a tool-level error. */
        public readonly bool $iserror = false,
        /** @var int|null Measured prompt tokens. */
        public readonly ?int $prompttokens = null,
        /** @var int|null Measured completion tokens. */
        public readonly ?int $completiontokens = null,
        /** @var string The model that wrote the answer, as reported; '' when not reported. */
        public readonly string $modelname = '',
        /** @var string Who runs that model, as reported; '' when not reported. */
        public readonly string $modelprovider = '',
        /** @var string|null The X-Request-ID of the request that produced the answer. */
        public readonly ?string $requestid = null,
        /** @var int|null Prompt tokens of background runs reported with this answer. */
        public readonly ?int $backgroundprompttokens = null,
        /** @var int|null Completion tokens of background runs reported with this answer. */
        public readonly ?int $backgroundcompletiontokens = null,
        /** @var int|null Embedding tokens of this turn, not part of the prompt tokens. */
        public readonly ?int $embeddingtokens = null,
        /** @var int|null Embedding tokens of background runs, not part of their prompt tokens. */
        public readonly ?int $backgroundembeddingtokens = null,
    ) {
    }

    /**
     * The turn's input tokens as Moodle books them: prompt plus embeddings.
     *
     * The backend reports embedding tokens apart from the prompt (ai_suite#225,
     * rag_server_spec A.1); the three fields do not overlap. The suite's quota
     * and turn log know input and output only, and until the agent split them
     * the embeddings were part of the prompt. Booking them as input keeps the
     * person's quota and the log where they were, instead of letting both drop
     * by the embeddings the moment the agent reports them apart.
     *
     * Null when the prompt itself was not reported: the turn is then booked on
     * the core's estimate, and an embedding figure on its own is not a measured
     * input.
     *
     * @return int|null
     */
    public function input_tokens(): ?int {
        if ($this->prompttokens === null) {
            return null;
        }
        return max(0, $this->prompttokens) + max(0, (int) $this->embeddingtokens);
    }

    /**
     * The background runs' input tokens as Moodle books them: prompt plus embeddings.
     *
     * Same rule as {@see input_tokens()}; a background report has no estimate
     * to fall back on, so a missing number counts as 0.
     *
     * @return int
     */
    public function background_input_tokens(): int {
        return max(0, (int) $this->backgroundprompttokens) + max(0, (int) $this->backgroundembeddingtokens);
    }

    /**
     * The reported model as one readable line, or '' when none was reported.
     *
     * @return string For example „gpt-oss-120b (IONOS)".
     */
    public function reported_model(): string {
        return self::model_label($this->modelname, $this->modelprovider);
    }

    /**
     * Model and provider as one readable line.
     *
     * The provenance record has a single model field and is written once, so
     * the line is composed here rather than by each reader. The name comes
     * first because it is what the question „which model?" asks for; the
     * provider follows in brackets. Either half may be missing.
     *
     * @param string $name The model name, or ''.
     * @param string $provider The provider, or ''.
     * @return string The line, or '' when both halves are empty.
     */
    public static function model_label(string $name, string $provider): string {
        $name = trim($name);
        $provider = trim($provider);
        if ($name !== '' && $provider !== '') {
            return $name . ' (' . $provider . ')';
        }
        return $name !== '' ? $name : $provider;
    }

    /**
     * The same response with its citations dropped.
     *
     * Used when the turn ran ungrounded: a backend that returns sources anyway
     * must not make the interface show a grounded badge, and the question
     * analytics must not record the turn as grounded either.
     *
     * An answer read out of Moodle through the connector's tools keeps its
     * origin: it never rested on course sources, and an ungrounded surface
     * (the dashboard tutor) is exactly where such answers come from. Forcing
     * it to "general" made a looked-up fact appear as the model's own
     * knowledge.
     *
     * @return self
     */
    public function without_sources(): self {
        return new self(
            $this->answer,
            $this->convkey,
            [],
            $this->origin === self::ORIGIN_MCP ? self::ORIGIN_MCP : self::ORIGIN_GENERAL,
            $this->topic,
            $this->confirmation,
            $this->iserror,
            $this->prompttokens,
            $this->completiontokens,
            $this->modelname,
            $this->modelprovider,
            $this->requestid,
            $this->backgroundprompttokens,
            $this->backgroundcompletiontokens,
            $this->embeddingtokens,
            $this->backgroundembeddingtokens,
        );
    }
}
