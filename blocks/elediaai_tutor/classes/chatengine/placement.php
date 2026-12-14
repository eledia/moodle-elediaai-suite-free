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

namespace block_elediaai_tutor\chatengine;

use block_elediaai_tutor\external\helper;
use block_elediaai_tutor\local\branding;
use block_elediaai_tutor\local\chat_mode;
use block_elediaai_tutor\local\consent;
use block_elediaai_tutor\local\followups;
use block_elediaai_tutor\local\ltm;
use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\security;
use block_elediaai_tutor\local\suite_switch;
use local_elediaai_chatengine\local\connection;
use local_elediaai_chatengine\local\hints;
use local_elediaai_chatengine\local\mode;
use local_elediaai_chatengine\local\persona;
use local_elediaai_chatengine\local\system_prompt;
use local_elediaai_chatengine\placement\conversation_titles;
use local_elediaai_chatengine\placement\placement as placement_contract;
use local_elediaai_chatengine\placement\quiz_lock_policy;
use local_elediaai_chatengine\placement\user_request_framing;

/**
 * The tutor block as a chat engine placement.
 *
 * The instance id here is the **course** a conversation belongs to, 0 for the
 * site-wide chat. That is the scope the tutor has always kept its
 * conversations under, and keeping it means a learner's course chat and their
 * global chat stay separate threads — which they would not if the block
 * instance were the key, since one block can serve both.
 *
 * Everything this class answers is the block's own: which course scope is
 * being addressed, whether this person may chat there, the persona a teacher
 * configured, and whether the course has material to ground an answer in. The
 * conversation, the backend and the safety framing belong to the engine.
 *
 * It opts into the request frame ({@see user_request_framing}): the tutor acts
 * on requests with tools — create an activity, list what is due — so a
 * person's message has to count as their request, within their Moodle rights.
 *
 * It answers the quiz lock per instance ({@see quiz_lock_policy}, #237): the
 * block's `quizlock` setting, or the engine's site setting when it says
 * nothing.
 *
 * It names a conversation after its first question ({@see conversation_titles},
 * feat20.AC03): cut to 60 characters at a word boundary.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class placement implements conversation_titles, placement_contract, quiz_lock_policy, user_request_framing {
    /** @var \context|null The surface this request's turn was sent from. */
    private static ?\context $surface = null;

    /** @var int The longest default title, ellipsis included (feat20.AC03). */
    public const TITLE_LENGTH = 60;

    #[\Override]
    public static function component(): string {
        return 'block_elediaai_tutor';
    }

    /**
     * Name the surface a turn was sent from, for the rest of this request.
     *
     * The tutor is configured per block instance, but a conversation belongs to
     * the **course** — the standalone page answers for any course through
     * `view.php?courseid=`, so there is no block instance to key a thread on.
     * One instance id cannot be both, which is why the surface travels beside
     * it rather than inside it. Without one, a turn falls back to the site
     * defaults, which is what the shared endpoint has always produced.
     *
     * The context is client-named and therefore proven here before it is
     * believed: {@see helper::resolve_scoped_context()} refuses a context that
     * does not belong to this scope, and the capability is required on the
     * instance itself, so a prohibition set on one block still bites when the
     * conversation is keyed on the course.
     *
     * Static because the engine builds its own placement — the caller has no
     * instance to hand this to. Request-scoped, and callers clear it in a
     * `finally`, so nothing leaks into a second turn.
     *
     * @param int $contextid The context the client says it is chatting from.
     * @param int $courseid The authoritative course id, or 0 for global chat.
     * @return \context The proven surface.
     * @throws \moodle_exception When the context does not belong to this scope.
     */
    public static function use_surface(int $contextid, int $courseid): \context {
        $context = helper::resolve_scoped_context($contextid, $courseid);
        require_capability('block/elediaai_tutor:use', $context);
        self::$surface = $context;

        return $context;
    }

    /**
     * Forget the surface again.
     *
     * @return void
     */
    public static function forget_surface(): void {
        self::$surface = null;
    }

    /**
     * The instance configuration a turn in this scope runs with.
     *
     * The surface when one was proven, otherwise the scope's own context —
     * which is a course or the system and therefore carries no instance
     * configuration, so the site defaults apply.
     *
     * @param int $instanceid The course id, or 0.
     * @return \stdClass The instance configuration, possibly empty.
     */
    private function instance_config(int $instanceid): \stdClass {
        return helper::block_config(self::$surface ?? $this->context($instanceid));
    }

    /**
     * The context a conversation in this scope happens in.
     *
     * @param int $instanceid The course id, or 0 for the site-wide chat.
     * @return \context The course or system context.
     */
    #[\Override]
    public function context(int $instanceid): \context {
        return $instanceid > 0
            ? \core\context\course::instance($instanceid)
            : \core\context\system::instance();
    }

    #[\Override]
    public function courseid(int $instanceid): int {
        return max(0, $instanceid);
    }

    /**
     * Apply every gate the tutor has always applied to a turn.
     *
     * The order matters and is the old one: the scope has to be enabled at all,
     * the person has to be logged in and enrolled where they claim to be, and
     * only then does the capability decide. A capability check on a scope the
     * site has switched off would answer the wrong question.
     *
     * @param int $instanceid The course id, or 0 for the site-wide chat.
     * @param int $userid The acting user id.
     * @return void
     * @throws \moodle_exception When any gate rejects the turn.
     */
    #[\Override]
    public function require_access(int $instanceid, int $userid): void {
        require_login();
        suite_switch::require_on();

        $courseid = $this->courseid($instanceid);
        if ($courseid > 0) {
            if (!security::course_chat_enabled()) {
                throw new \moodle_exception('error_course_chat_disabled', 'block_elediaai_tutor');
            }
        } else if (!security::global_chat_enabled()) {
            throw new \moodle_exception('error_global_chat_disabled', 'block_elediaai_tutor');
        }
        helper::require_scope_login($courseid);

        $context = $this->context($instanceid);
        require_capability('block/elediaai_tutor:use', $context);
        // A fixed-course block may sit outside the scoped course's context tree,
        // so the capability is re-checked in that course: a CAP_PROHIBIT there
        // must not be bypassable through a block placed somewhere else.
        helper::require_course_capability('block/elediaai_tutor:use', $courseid);
    }

    /**
     * No message leaves this site before the guidelines were acknowledged.
     *
     * Documented acknowledgement, enforced server-side rather than by the
     * interface that shows the checkbox. Deliberately not part of
     * require_access(): the panel has to be able to load an empty transcript
     * in order to show the consent form at all.
     *
     * @param int $instanceid The course id, or 0.
     * @param int $userid The acting user id.
     * @return void
     * @throws \moodle_exception When the guidelines were not acknowledged.
     */
    #[\Override]
    public function require_send(int $instanceid, int $userid): void {
        // A turn runs with the configuration of the block it was sent from:
        // persona, answer style, knowledge base and the instance's daily limit.
        // The tutor's own endpoints prove that block first (use_surface());
        // the engine's generic send endpoint does not, and a turn through it
        // would fall back to the site defaults and skip the instance's limit.
        if (self::$surface === null) {
            throw new \moodle_exception('error_invalid_context', 'block_elediaai_tutor');
        }
        consent::require_consent($userid);
    }

    #[\Override]
    public function persona(int $instanceid): persona {
        // The block the turn was sent from, so a language filter switched on for
        // one course only resolves the persona there too; without one the
        // course, or the system for a site placement. The instance id is the
        // course id, never a block id: until 1.0.31 it was read as one
        // (context_block::instance($instanceid)), which found no block or,
        // worse, an unrelated block that happened to carry that id (#304).
        $context = self::$surface ?? $this->context($instanceid);
        $fields = branding::persona((array) $this->instance_config($instanceid), $context);

        return new persona(
            name: (string) ($fields['name'] ?? ''),
            role: (string) ($fields['role'] ?? ''),
            tone: (string) ($fields['tone'] ?? ''),
            audience: (string) ($fields['audience'] ?? ''),
            instructions: (string) ($fields['instructions'] ?? ''),
        );
    }

    /**
     * The tutor is the surface the base prompt was written for.
     *
     * This is also what a server assumes when the argument is absent, so the
     * block's turns reach an older server exactly as they did before.
     *
     * @return string
     */
    #[\Override]
    public function system_prompt_id(): string {
        return system_prompt::TUTOR;
    }

    /**
     * Grounded unless this scope has no indexed material to ground in.
     *
     * The site gate and the course's ingestion state decide together, exactly
     * as before. A scope where neither grounding nor model-only answering is
     * permitted is refused rather than answered some other way.
     *
     * @param int $instanceid The course id, or 0 for the site-wide chat.
     * @return string A mode constant.
     * @throws \moodle_exception When the tutor cannot answer in this scope at all.
     */
    #[\Override]
    public function mode(int $instanceid): string {
        $blockconfig = $this->instance_config($instanceid);
        $resolved = chat_mode::resolve($this->courseid($instanceid), $blockconfig);

        if ($resolved === chat_mode::MODE_UNAVAILABLE) {
            throw new \moodle_exception('llmonly_unavailable', 'block_elediaai_tutor');
        }

        return $resolved === chat_mode::MODE_LLMONLY ? mode::UNGROUNDED : mode::GROUNDED;
    }

    /**
     * The knowledge base configured for this block, site value or instance.
     *
     * `registry::effective()` does the inheriting: an instance that chose
     * nothing falls back to the site setting, which is what an empty selection
     * means in that form -- a multiple select has no third state for "use the
     * site value", and "nothing at all" is not a useful wish.
     *
     * @param int $instanceid The course id, or 0.
     * @return string The stored selection, or ''.
     */
    #[\Override]
    public function knowledge_scope(int $instanceid): string {
        return (string) registry::effective('coursescope', (array) $this->instance_config($instanceid));
    }

    /**
     * The backend may act in Moodle on this learner's behalf.
     *
     * The tutor is the surface where that is the point: looking something up,
     * opening an activity, reporting a deadline.
     *
     * @param int $instanceid The course id, or 0.
     * @return bool Always true.
     */
    #[\Override]
    public function allow_tools(int $instanceid): bool {
        return true;
    }

    /**
     * A tutor conversation is the learner's own scratch paper.
     *
     * Nothing is ever handed in here, so there is nothing to protect from
     * being thrown away.
     *
     * @param int $instanceid The course id, or 0.
     * @param int $userid The person asking.
     * @return bool Always true.
     */
    #[\Override]
    public function may_clear(int $instanceid, int $userid): bool {
        return true;
    }

    /**
     * The instance's own daily budget, when a teacher set one.
     *
     * The stored convention is unchanged: an unset value or -1 means "use the
     * site setting", 0 means unlimited on this instance, anything above is a
     * count of messages per day.
     *
     * @param int $instanceid The course id, or 0.
     * @return int|null Messages per day, or null for the site setting.
     */
    #[\Override]
    public function daily_limit(int $instanceid): ?int {
        $blockconfig = $this->instance_config($instanceid);
        if (!isset($blockconfig->dailylimit) || (int) $blockconfig->dailylimit < 0) {
            return null;
        }

        return (int) $blockconfig->dailylimit;
    }

    /**
     * Whether an open quiz attempt closes this tutor.
     *
     * Read from the block the turn was sent from, like the daily limit, so the
     * site-wide launcher follows the instance that unlocked it (#207). An
     * instance that chose nothing falls back to the tutor's site value, and
     * that one by default to the engine's setting.
     *
     * @param int $instanceid The course id, or 0.
     * @return bool|null True to lock, false not to, null for the engine's setting.
     */
    #[\Override]
    public function quiz_lock(int $instanceid): ?bool {
        return match ((string) registry::effective('quizlock', (array) $this->instance_config($instanceid))) {
            'on' => true,
            'off' => false,
            default => null,
        };
    }

    /**
     * The hints the tutor adds to a turn.
     *
     * The style chips are the learner's, so the panel sends the one they
     * picked. It is still resolved here rather than believed: a teacher who
     * locked the style on this instance decides it, whatever the client asked
     * for, and an unknown style falls back to the instance default instead of
     * travelling on. The memory flag is only sent when the administrator has
     * declared the backend memory-capable, so a backend without memory never
     * receives a field it does not know.
     *
     * @param int $instanceid The course id, or 0.
     * @param int $userid The acting user id.
     * @param array $clienthints Hint name => value, as the panel asked for it.
     * @return array Hint name => value.
     */
    #[\Override]
    public function options(int $instanceid, int $userid, array $clienthints = []): array {
        $blockconfig = $this->instance_config($instanceid);
        $requested = (string) ($clienthints['answerstyle'] ?? '');

        $hintlocked = self::hint_locked($blockconfig);
        $options = ['answerstyle' => $hintlocked ? 'hint' : self::effective_answer_style($blockconfig, $requested)];
        // Memory capability is declared by naming the opt-in tool. That setting
        // moved to the engine with the tool catalogue, and this call was left
        // pointing at the block's removed one - so every turn died here before
        // it could reach a backend.
        if (connection::tool_name('memoryoptin') !== '') {
            $options['ltmenabled'] = ltm::is_enabled($userid);
        }
        // The activity the page shows travels only once proven (feat20.AC05,
        // task35): a module of this conversation's course that this person can
        // see. Anything else is dropped, so a client cannot name an activity
        // of another course or a hidden one.
        $activity = self::visible_activity($this->courseid($instanceid), $userid, (int) ($clienthints['activity'] ?? 0));
        if ($activity > 0) {
            $options['activity'] = $activity;
        }
        // A follow-up action of the newest answer names its kind (feat14,
        // task44). The engine has checked the value against its vocabulary;
        // the tutor stands behind every kind its actions send - but only
        // behind the actions it offers here (task76): a kind switched off for
        // this instance or site is dropped like an unknown value, so the
        // switch holds even against a client that sends the hint anyway.
        $followup = (string) ($clienthints['followup'] ?? '');
        if (
            $followup !== '' && in_array($followup, hints::values('followup'), true)
            && followups::action_enabled($followup, (array) $blockconfig)
        ) {
            $options['followup'] = $followup;
        }
        // The step of a learning flow (feat15, task55): only a value of the
        // engine's vocabulary travels. It is a signal beside the visible
        // message, which carries the request itself.
        // A style locked on "Hints only" gives no solution, whatever the
        // client asks (feat15.AC06, task56): the step is dropped here.
        $flow = (string) ($clienthints['flow'] ?? '');
        if ($flow === 'solution' && $hintlocked) {
            $flow = '';
        }
        if ($flow !== '' && in_array($flow, hints::values('flow'), true)) {
            $options['flow'] = $flow;
        }

        return $options;
    }

    /**
     * The course module a turn may name as its context, or 0.
     *
     * @param int $courseid The conversation's course, 0 site-wide.
     * @param int $userid The person sending the turn.
     * @param int $cmid The course module the client named.
     * @return int The module id when it belongs to the course and is visible
     *     to the person; 0 otherwise, also without a course.
     */
    public static function visible_activity(int $courseid, int $userid, int $cmid): int {
        if ($courseid <= 0 || $cmid <= 0) {
            return 0;
        }
        try {
            $cm = get_fast_modinfo($courseid, $userid)->get_cm($cmid);
        } catch (\moodle_exception $e) {
            // Not a module of this course.
            return 0;
        }

        return $cm->uservisible ? (int) $cm->id : 0;
    }

    /**
     * The title a conversation gets from its first question (feat20.AC03).
     *
     * Whitespace collapsed to single spaces; up to 60 characters it stays as
     * typed, longer it is cut at the last word boundary that leaves room for
     * "…" -- or hard, when the first word alone is that long.
     *
     * @param int $instanceid The course scope, unused: the title is the question's.
     * @param string $firstmessage The first question, as typed.
     * @return string|null The title, null for a question without text.
     */
    #[\Override]
    public function default_title(int $instanceid, string $firstmessage): ?string {
        $text = trim((string) preg_replace('/\s+/u', ' ', $firstmessage));
        if ($text === '') {
            return null;
        }
        if (\core_text::strlen($text) <= self::TITLE_LENGTH) {
            return $text;
        }
        $cut = \core_text::substr($text, 0, self::TITLE_LENGTH - 1);
        $space = \core_text::strrpos($cut, ' ');
        if ($space !== false && $space > 0) {
            $cut = \core_text::substr($cut, 0, $space);
        }

        return rtrim($cut, " \t.,;:!?-") . '…';
    }

    /**
     * Whether the instance locks the answer style on "Hints only" (q18).
     *
     * The teachers' didactic decision: then the tutor offers no solution, and
     * a turn that asks for one loses the step `solution` and keeps the style
     * `hint`. Read like the panel reads it (instance over site value,
     * registry::effective()), so a lock set for the whole site counts too.
     *
     * @param \stdClass $blockconfig The block instance configuration.
     * @return bool
     */
    public static function hint_locked(\stdClass $blockconfig): bool {
        $config = (array) $blockconfig;
        return (int) registry::effective('allowstylechange', $config) !== 1
            && (string) registry::effective('answerstyle', $config) === 'hint';
    }

    /**
     * The answer style a turn actually runs with.
     *
     * @param \stdClass $blockconfig The block instance configuration.
     * @param string $requested The style the client asked for, or ''.
     * @return string One of explain, hint or quiz.
     */
    public static function effective_answer_style(\stdClass $blockconfig, string $requested): string {
        $styles = ['explain', 'hint', 'quiz'];

        $default = (string) ($blockconfig->answerstyle ?? 'explain');
        if (!in_array($default, $styles, true)) {
            $default = 'explain';
        }

        $allowchange = !isset($blockconfig->allowstylechange) || (int) $blockconfig->allowstylechange === 1;
        if ($allowchange && in_array($requested, $styles, true)) {
            return $requested;
        }

        return $default;
    }
}
