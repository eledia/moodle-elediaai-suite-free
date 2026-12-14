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

namespace block_elediaai_tutor\local;

use local_elediaai_chatengine\local\connection;
use local_elediaai_chatengine\local\token_provider;

/**
 * Builds the chat widget (shell HTML + AMD init) for any host page.
 *
 * The same widget is rendered in two places: inside the block (which passes
 * its per-instance configuration) and on the standalone page
 * blocks/elediaai_tutor/view.php used for Moodle App embedding (which uses the
 * site defaults). Keeping the assembly here means both stay in lockstep and
 * the block class stays thin.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class widget {
    /** @var string Configuration problem: no usable backend. */
    public const PROBLEM_BACKEND = 'backend_unavailable';

    /** @var string Configuration problem: grounded mode without the MCP connector. */
    public const PROBLEM_CONNECTOR = 'connector_missing';

    /** @var string Configuration problem: grounded mode without an external service. */
    public const PROBLEM_SERVICE = 'service_not_configured';

    /**
     * Detect a fatal configuration problem, returning an admin-facing message.
     *
     * The connector requirement is mode-aware. A grounded answer calls back into
     * Moodle with a user-scoped MCP token, so grounded mode requires the
     * webservice_elediamcp connector and a configured external service. LLM-only
     * mode never calls back, so it needs neither — only the RAG/Tutor server URL,
     * which every mode talks to. UNAVAILABLE is not a config error (handled by
     * render()'s own branch).
     *
     * @param int $courseid The course the widget is shown in (0 for global chat).
     * @param array $instance Per-instance config (its 'ragmode' is honoured).
     * @return string|null Null when configuration is healthy.
     */
    public static function config_error(int $courseid, array $instance = []): ?string {
        return match (self::config_problem($courseid, $instance)) {
            null => null,
            self::PROBLEM_BACKEND => get_string('error_backend_unavailable', 'local_elediaai_chatengine'),
            self::PROBLEM_CONNECTOR => get_string('error_connector_missing', 'block_elediaai_tutor'),
            self::PROBLEM_SERVICE => get_string('error_service_not_configured', 'block_elediaai_tutor'),
        };
    }

    /**
     * The configuration problem behind {@see self::config_error()}, as a code.
     *
     * @param int $courseid The course the widget is shown in (0 for global chat).
     * @param array $instance Per-instance config (its 'ragmode' is honoured).
     * @return string|null One of the PROBLEM_* constants, null when healthy.
     */
    public static function config_problem(int $courseid, array $instance = []): ?string {
        // A usable backend is required in every mode. Which one it is, and
        // whether it is reachable, is the engine's answer now - the block used
        // to keep its own endpoint setting and could disagree with it.
        if (!\local_elediaai_chatengine\backend_resolver::is_available()) {
            return self::PROBLEM_BACKEND;
        }
        // Only grounded mode calls back into Moodle, so only it requires the
        // connector + a selected external service. (Whether the chosen service
        // actually exists is verified at call time by token_provider.)
        // The whole instance, not only its mode: whether there is anything to
        // ground on depends on the knowledge base too (#171). With the mode
        // alone, an empty course showed the model-only banner although its
        // knowledge base pointed at an indexed one -- and the turn, which gets
        // the whole instance, answered from it.
        $blockconfig = (object) (['ragmode' => (string) ($instance['ragmode'] ?? chat_mode::MODE_GROUNDED)] + $instance);
        if (chat_mode::resolve($courseid, $blockconfig) === chat_mode::MODE_GROUNDED) {
            if (!token_provider::is_connector_available()) {
                return self::PROBLEM_CONNECTOR;
            }
            if ((int) connection::get('mcpserviceid', 0) <= 0) {
                return self::PROBLEM_SERVICE;
            }
        }
        return null;
    }

    /**
     * Log a configuration error shown to someone who can fix it (task32).
     *
     * Called where the notice replaces the widget -- the block and the tutor
     * page -- because {@see self::render()} is never reached with a broken
     * configuration. Only for people with `block/elediaai_tutor:manage` in the
     * context: learners see a neutral notice, and their page views are not a
     * configuration report. At most once per person, course and day, so a
     * busy course page does not flood the log.
     *
     * @param \context $context The context the notice is shown in.
     * @param int $courseid The course, 0 for global chat.
     * @param array $instance Per-instance config (its 'ragmode' is honoured).
     * @return bool Whether an entry was written.
     */
    public static function report_config_error(\context $context, int $courseid, array $instance = []): bool {
        global $USER;

        $problem = self::config_problem($courseid, $instance);
        $canfix = isloggedin() && !isguestuser() && has_capability('block/elediaai_tutor:manage', $context);
        if ($problem === null || !$canfix) {
            return false;
        }
        $cache = \cache::make('block_elediaai_tutor', 'configerrorseen');
        // Moodle runs PHP in the server timezone, so this is the server's day.
        $key = (int) $USER->id . '_' . max(0, $courseid) . '_' . date('Ymd');
        if ($cache->get($key)) {
            return false;
        }
        $cache->set($key, 1);
        \block_elediaai_tutor\event\configuration_error::create([
            'context' => $context,
            'other' => ['problem' => $problem],
        ])->trigger();

        return true;
    }

    /**
     * The string holding the built-in dashboard starters for an audience.
     *
     * The teacher and manager lists lean on tools only the premium MCP add-on
     * provides (course author, grading queue, forum, course creation). Without
     * it they offered actions the tutor could only apologise for; the free
     * lists use what the free catalogue answers.
     *
     * @param string $audience One of the user_audience constants.
     * @return string The string identifier.
     */
    public static function default_starters_key(string $audience): string {
        $key = 'default_promptstarters_' . $audience;
        $premium = '\\webservice_elediamcp\\local\\premium';
        $full = class_exists($premium) && $premium::has_mcp_tools();
        if ($audience !== user_audience::STUDENT && !$full) {
            $key .= '_free';
        }
        return $key;
    }

    /**
     * Whether a course has opted into the tutor.
     *
     * The opt-in signal is the teacher adding the tutor block to the course —
     * the same decision that controls the web UI. The standalone page and the
     * Moodle App course entry honour it, so the tutor never appears in courses
     * whose teachers did not choose it.
     *
     * @param int $courseid The course id.
     * @return bool
     */
    public static function course_has_tutor(int $courseid): bool {
        global $DB;
        $coursecontext = \core\context\course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return false;
        }

        // Anywhere inside the course counts, not only the course page itself: a
        // teacher who places the tutor in an activity has opted that course in
        // just as deliberately. Matching the course context alone left such an
        // instance unable to chat ("notenabledincourse"), because the block
        // hangs off the module context.
        $like = $DB->sql_like('ctx.path', ':path');
        $sql = "SELECT 1
                  FROM {block_instances} bi
                  JOIN {context} ctx ON ctx.id = bi.parentcontextid
                 WHERE bi.blockname = :blockname
                       AND (ctx.id = :coursectx OR {$like})";
        return $DB->record_exists_sql($sql, [
            'blockname' => 'elediaai_tutor',
            'coursectx' => $coursecontext->id,
            'path' => $DB->sql_like_escape($coursecontext->path) . '/%',
        ]);
    }

    /**
     * The block instance that opts a course into the tutor.
     *
     * The site-wide launcher shows on pages of the course that have no block of
     * their own, and it is that instance's tutor -- its name, logo, launcher
     * style and settings (#207). With several instances the one on the course
     * page itself wins, then the oldest; a block inside an activity counts
     * when there is no other.
     *
     * @param int $courseid Course id (the site course for the front page).
     * @return \stdClass|null The block_instances record, or null when the course has none.
     */
    public static function unlocking_instance(int $courseid): ?\stdClass {
        global $DB;
        $coursecontext = \core\context\course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext) {
            return null;
        }
        $like = $DB->sql_like('ctx.path', ':path');
        $sql = "SELECT bi.*
                  FROM {block_instances} bi
                  JOIN {context} ctx ON ctx.id = bi.parentcontextid
                 WHERE bi.blockname = :blockname
                       AND (ctx.id = :coursectx OR {$like})
              ORDER BY CASE WHEN ctx.id = :coursectx2 THEN 0 ELSE 1 END, bi.id";
        $records = $DB->get_records_sql($sql, [
            'blockname' => 'elediaai_tutor',
            'coursectx' => $coursecontext->id,
            'coursectx2' => $coursecontext->id,
            'path' => $DB->sql_like_escape($coursecontext->path) . '/%',
        ], 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Render the chat shell and queue its AMD initialisation.
     *
     * The caller is responsible for require_login and the use-capability check;
     * this method only assembles the (non-secret) widget.
     *
     * @param \context $context Context the AJAX calls will run against.
     * @param int $courseid Course id passed to the RAG server, 0 for global chat.
     * @param array $instance Per-instance config as a registry-key => value map
     *                        (plus 'instanceid' and the structural 'ragmode').
     *                        Empty values fall back to the site settings.
     * @return string The widget HTML.
     */
    /**
     * The admin custom CSS, scoped to the widget classes and returned at most
     * once per request (it is global, so emitting it per instance would
     * duplicate identical rules on pages with several blocks).
     *
     * @return string The custom CSS, or '' (also '' on subsequent calls).
     */
    private static function custom_css_once(): string {
        static $emitted = false;
        if ($emitted) {
            return '';
        }
        $css = security::custom_css();
        if ($css === '') {
            return '';
        }
        $emitted = true;
        return $css;
    }

    /**
     * The page "KI-Auswertung" for the tutor's menu, or '' (task53).
     *
     * Only in a course, only for those who may see the page, and never in
     * the preview or on the dashboard.
     *
     * @param int $courseid The course the tutor runs in, the site course outside one.
     * @param bool $hidden Dashboard or preview.
     * @return string
     */
    private static function evaluation_url(int $courseid, bool $hidden): string {
        if ($hidden || $courseid <= 0 || $courseid === SITEID) {
            return '';
        }
        $coursecontext = \core\context\course::instance($courseid, IGNORE_MISSING);
        if (!$coursecontext || !evaluation::can_view($coursecontext)) {
            return '';
        }
        return evaluation::url($courseid)->out(false);
    }

    /**
     * Return a component string when installed, otherwise use a stable fallback.
     *
     * @param string $identifier String identifier.
     * @param string $fallback Fallback text.
     * @return string
     */
    private static function string_or_fallback(string $identifier, string $fallback): string {
        return get_string_manager()->string_exists($identifier, 'block_elediaai_tutor')
            ? get_string($identifier, 'block_elediaai_tutor')
            : $fallback;
    }

    /**
     * The mark a hint's link carries to the course page: `elediaai-tutor-<blockinstanceid>-prefill` (task59).
     *
     * @param int $blockinstanceid The tutor instance.
     * @return string Without `#`.
     */
    public static function prefill_fragment(int $blockinstanceid): string {
        return resume::FRAGMENT . '-' . max(0, $blockinstanceid) . '-prefill';
    }

    /**
     * Keep a prepared question for one tutor instance, once, in the session (task59).
     *
     * @param int $blockinstanceid The tutor instance.
     * @param string $question The question.
     * @return void
     */
    public static function keep_prefill(int $blockinstanceid, string $question): void {
        global $SESSION;
        if (!isset($SESSION->block_elediaai_tutor_prefill) || !is_array($SESSION->block_elediaai_tutor_prefill)) {
            $SESSION->block_elediaai_tutor_prefill = [];
        }
        $SESSION->block_elediaai_tutor_prefill[$blockinstanceid] = $question;
    }

    /**
     * Take the prepared question of a tutor instance out of the session: handed over once, then gone (task59).
     *
     * @param int $blockinstanceid The tutor instance.
     * @return string '' when there is none.
     */
    public static function take_prefill(int $blockinstanceid): string {
        global $SESSION;
        if ($blockinstanceid <= 0 || empty($SESSION->block_elediaai_tutor_prefill[$blockinstanceid])) {
            return '';
        }
        $question = (string) $SESSION->block_elediaai_tutor_prefill[$blockinstanceid];
        unset($SESSION->block_elediaai_tutor_prefill[$blockinstanceid]);
        return $question;
    }

    /**
     * Render the tutor widget for a given context.
     *
     * @param \context $context The context the widget is shown in.
     * @param int $courseid Course id for course-scoped chat, or 0 for global.
     * @param array $instance Optional per-instance config overrides.
     * @return string The widget HTML.
     */
    public static function render(\context $context, int $courseid, array $instance = []): string {
        global $CFG, $OUTPUT, $PAGE, $USER;

        // Inert mode: a non-interactive render for the settings live preview. The
        // chat module is not booted and the composer is disabled, so the preview is
        // visually faithful but never talks to the backend.
        $preview = !empty($instance['preview']);

        // Dashboard hero mode: only when the block flagged a /my/ page AND the
        // registry toggle allows it. The hero replaces the welcome bubble with a
        // prominent greeting and always renders inline, so it forces 'embedded'.
        // The hero is a personal, course-independent surface: it always chats
        // globally, even when the instance is wired to a course (a fixed course
        // id on the dashboard would otherwise fail the course-block gate).
        $dashboard = !empty($instance['dashboard'])
            && (int) registry::effective('dashboardenabled', $instance) === 1;
        if ($dashboard) {
            $courseid = 0;
        }

        // Resolve the answer mode (grounded / LLM-only / unavailable). When the
        // tutor cannot answer here (no knowledge base and LLM-only disallowed),
        // show a friendly notice and skip the chat UI entirely.
        // The whole instance, not only its mode: whether there is anything to
        // ground on depends on the knowledge base too (#171). With the mode
        // alone, an empty course showed the model-only banner although its
        // knowledge base pointed at an indexed one -- and the turn, which gets
        // the whole instance, answered from it.
        $blockconfig = (object) (['ragmode' => (string) ($instance['ragmode'] ?? chat_mode::MODE_GROUNDED)] + $instance);
        $mode = chat_mode::resolve($courseid, $blockconfig);
        if ($mode === chat_mode::MODE_UNAVAILABLE) {
            $isadmin = has_capability('moodle/site:config', \core\context\system::instance());
            $message = get_string('llmonly_unavailable', 'block_elediaai_tutor');
            if ($isadmin && chat_mode::course_is_released_not_indexed($courseid)) {
                $message = get_string('course_not_indexed_admin', 'block_elediaai_tutor');
            }
            return $OUTPUT->render_from_template('block_elediaai_tutor/unavailable', [
                'isadmin' => $isadmin,
                'message' => $message,
            ]);
        }

        // Behaviour settings resolved instance-over-site through the registry.
        // The hero keeps the chrome minimal: no history browser (the composer
        // and the chips are the whole surface).
        $displaymode = $dashboard ? 'embedded' : (string) registry::effective('displaymode', $instance);
        $historyenabled = ((int) registry::effective('historyenabled', $instance) === 1)
            && has_capability('block/elediaai_tutor:viewhistory', $context)
            && !$dashboard;
        $welcome = registry::effective_text('welcomemessage', $instance, $context);
        // The card introduces the tutor with the welcome as set, not with the built-in one (task60).
        $welcomeset = $welcome;
        if (trim($welcome) === '') {
            // On the dashboard the hero greeting carries the opening, so an
            // unset welcome stays empty instead of the built-in default.
            $welcome = $dashboard ? '' : get_string('default_welcome', 'block_elediaai_tutor');
        }
        $persona = registry::effective_text('persona', $instance, $context);
        if (trim($persona) === '') {
            $persona = get_string('default_persona', 'block_elediaai_tutor');
        }

        // Pedagogical answer style: default plus whether learners may switch.
        // The hero hides the style chips entirely (slim surface); the default
        // style still applies server-side.
        $answerstyle = (string) registry::effective('answerstyle', $instance);
        if (!in_array($answerstyle, ['explain', 'hint', 'quiz'], true)) {
            $answerstyle = 'explain';
        }
        $allowstylechange = (int) registry::effective('allowstylechange', $instance) === 1 && !$dashboard;

        $uniqid = 'elediaai_tutor_' . uniqid();
        // Die Karte des Kursautors (ai_suite#205, feat21): nur wo es fuer diese
        // Person Auftraege geben kann; sonst fragt der Browser nie danach.
        $coursejobs = !$preview && course_jobs::available((int) $USER->id);
        $acknowledgement = consent::is_required();
        $consented = consent::is_satisfied((int) $USER->id);

        // Resolve institutional branding (per-instance overrides over the site
        // defaults). Two logos: the tutor logo (header + launcher) and the
        // conversation avatar (per-message). Each: instance upload ?: site
        // upload ?: (avatar) the logo ?: the built-in eLeDia mark.
        $brand = branding::resolve($instance, $context);
        $defaultlogo = $OUTPUT->image_url('logo', 'block_elediaai_tutor')->out(false);
        // The preview may show images of the form that are not saved yet
        // (task51): a URL replaces the instance's file, '' removes it.
        $unsaved = $preview ? (array) ($instance['previewfiles'] ?? []) : [];
        $logourl = ($unsaved['logo'] ?? branding::instance_file_url($context, branding::INSTANCE_LOGO_FILEAREA))
            ?: branding::site_logo_url() ?: $defaultlogo;
        $avatarurl = ($unsaved['avatar'] ?? branding::instance_file_url($context, branding::INSTANCE_AVATAR_FILEAREA))
            ?: branding::site_avatar_url() ?: $logourl;
        // The block resolves a full design from its own per-instance settings.
        // Those are handed to the engine as overrides rather than replaced by a
        // chat design, so a block branded before designs existed is untouched
        // by them - and a design still shows through wherever the block sets
        // nothing itself.
        $resolvedtokens = \local_elediaai_chatengine\local\design::resolve(
            (int) ($instance['chatdesign'] ?? -1),
            $brand['tokens'] ?? []
        );
        $brandstyle = \local_elediaai_chatengine\local\design::css_variables($resolvedtokens);
        // Ohne eingestellte Farben folgt der Tutor der Seite, hell wie dunkel (#275).
        $followsuite = branding::follows_suite($resolvedtokens);

        // Institution-specific privacy guidelines (admin setting). When set, the
        // formatted text replaces the built-in informational sections of the
        // privacy dialogue; filters (e.g. multilang) apply at render time.
        $privacytext = (string) get_config('block_elediaai_tutor', 'privacyguidelinestext');
        $privacyhtml = trim(strip_tags($privacytext)) !== ''
            ? format_text($privacytext, FORMAT_HTML, ['context' => $context])
            : '';

        // Dashboard extras: greeting headline and the briefing chip. Empty
        // settings fall back to built-in lang strings (default_welcome pattern).
        $dashboardgreeting = '';
        $dashboardgreetinghtml = '';
        $briefing = false;
        $briefingprompt = '';
        if ($dashboard) {
            if ((int) registry::effective('dashboardgreetingenabled', $instance) === 1) {
                $dashboardgreeting = trim(registry::effective_text('dashboardgreeting', $instance, $context));
                if ($dashboardgreeting === '') {
                    $dashboardgreeting = get_string('default_dashboardgreeting', 'block_elediaai_tutor');
                }
                // Personal touch: admins may greet by first name ("…, {firstname}?").
                $firstname = (string) ($USER->firstname ?? '');
                // Two forms of the same sentence. The plain one is what an
                // assistive reader and the page title get; the marked-up one
                // lets the design set the name apart from the greeting around
                // it. Both halves are escaped before they are joined, so the
                // marked-up form carries no markup but its own.
                $dashboardgreetinghtml = str_replace(
                    '{firstname}',
                    \html_writer::span(s($firstname), 'elediaai-chat-hero-name'),
                    s($dashboardgreeting)
                );
                $dashboardgreeting = str_replace('{firstname}', $firstname, $dashboardgreeting);
            }
            if ((int) registry::effective('briefingenabled', $instance) === 1) {
                $briefingprompt = trim(registry::effective_text('briefingprompt', $instance, $context));
                if ($briefingprompt === '') {
                    $briefingprompt = get_string('default_briefingprompt', 'block_elediaai_tutor');
                }
                $briefing = $briefingprompt !== '';
            }
        }

        // Prompt starters. Off the dashboard: the instance's list, falling back
        // to the site's (resolved by the registry).
        // On the dashboard every audience has its own list and the base list
        // does not count (#172): students read promptstarters_student,
        // teachers promptstarters_teacher, managers promptstarters_manager and
        // then the teacher list. Where that is empty the built-in pills for
        // the audience apply. Before, students got the base list -- which on
        // The test instance held admin tiles, so learners saw "Create a course". Which
        // list shows is cosmetic only: every prompt still runs under the
        // user's real capabilities server-side.
        $audience = user_audience::STUDENT;
        if ($dashboard) {
            $audience = user_audience::resolve((int) $USER->id);
            $chain = match ($audience) {
                user_audience::MANAGER => ['promptstarters_manager', 'promptstarters_teacher'],
                user_audience::STUDENT => ['promptstarters_student'],
                default => ['promptstarters_teacher'],
            };
            $startersraw = '';
            foreach ($chain as $starterskey) {
                $startersraw = registry::effective_text($starterskey, $instance, $context);
                if (trim($startersraw) !== '') {
                    break;
                }
            }
            if (trim($startersraw) === '') {
                $startersraw = get_string(self::default_starters_key($audience), 'block_elediaai_tutor');
            }
        } else {
            $startersraw = registry::effective_text('promptstarters', $instance, $context);
        }
        $starters = self::parse_starters($startersraw);

        // In its block region the tutor is a card instead of a lone start
        // button (task60, feat19.AC01): only where an inline button would
        // stand. The floating styles and the embedded display stay as they
        // are, the dashboard keeps its hero and the preview its look.
        $card = !empty($instance[block_card::IN_BLOCK]) && !$preview && !$dashboard
            && $displaymode !== 'embedded' && !branding::is_floating($brand['launcherstyle'])
            ? block_card::export(
                format_string($persona),
                $welcomeset,
                $avatarurl === $defaultlogo ? '' : $avatarurl,
                $starters
            )
            : null;

        // The mode switch in the composer (task37): each style with the one
        // sentence that says what the backend does in it.
        $styles = [];
        foreach (['explain', 'hint', 'quiz'] as $style) {
            $styles[] = [
                'key' => $style,
                'label' => get_string('answerstyle_' . $style, 'block_elediaai_tutor'),
                'description' => get_string('answerstyle_' . $style . '_desc', 'block_elediaai_tutor'),
                'active' => $style === $answerstyle,
            ];
        }
        $stylelocked = !$allowstylechange && $answerstyle !== 'explain' && !$dashboard;

        // The activity the page shows, only once proven the way the turn
        // proves it: the line over the composer names what travels, nothing
        // else (task46, feat20.AC05). Read without empty(): moodle_page has
        // no __isset(), so empty($PAGE->cm) was always true and the activity
        // never left the page.
        $pagecm = $PAGE->cm;
        $cmid = \block_elediaai_tutor\chatengine\placement::visible_activity(
            $courseid,
            (int) $USER->id,
            $pagecm ? (int) $pagecm->id : 0
        );
        $contextline = context_line::subject(
            $courseid,
            $cmid,
            (int) $USER->id,
            $mode,
            (string) registry::effective('coursescope', $instance)
        );

        $templatecontext = [
            'uniqid' => $uniqid,
            'instanceid' => (int) ($instance['instanceid'] ?? 0),
            'displaymode' => $displaymode,
            'embedded' => $displaymode === 'embedded',
            'preview' => $preview,
            'persona' => format_string($persona),
            'logourl' => $logourl,
            'avatarurl' => $avatarurl,
            'welcome' => format_text($welcome, FORMAT_MOODLE, ['context' => $context, 'filter' => false]),
            'historyenabled' => $historyenabled,
            // The head's menu "More actions" (task36, feat13.AC01): history,
            // privacy, the memory view where the backend offers one, and
            // "Enlarge" only with the premium feature. None on the dashboard:
            // there the page is the chat, and privacy sits under the greeting.
            'hasmenu' => !$dashboard,
            'memoryview' => !$dashboard && ltm::is_viewable(),
            // The menu item "Export conversation" (task48); the browser adds the conversation.
            'exporturl' => $dashboard || $preview ? '' : (new \moodle_url('/blocks/elediaai_tutor/export.php', [
                'contextid' => $context->id,
                'sesskey' => sesskey(),
            ]))->out(false),
            // The menu item "KI-Auswertung" (task53, feat18.AC01): for those who
            // may see the course's evaluation; not on the dashboard, not in the preview.
            'evaluationurl' => self::evaluation_url($courseid, $dashboard || $preview),
            'showexpand' => premium::has_feature(premium::FEATURE_CHAT_EXPAND),
            'expandlabel' => self::string_or_fallback('expandchat', 'Enlarge chat'),
            'collapselabel' => self::string_or_fallback('collapsechat', 'Shrink chat'),
            'launchlabel' => $brand['launchlabel'],
            'launcherstyle' => $brand['launcherstyle'],
            // Floating at all (portalled, round on phones) and, within that,
            // whether the button shows its label (#234).
            'launchfab' => branding::is_floating($brand['launcherstyle']),
            'launchfabicononly' => $brand['launcherstyle'] === branding::LAUNCHER_FAB,
            'launchfablabel' => $brand['launcherstyle'] === branding::LAUNCHER_FABLABEL,
            'launchcompact' => $brand['launcherstyle'] === 'compact',
            // The card in place of the start button (task60); false where the button stays.
            'card' => $card ?? false,
            'stylechoice' => $allowstylechange,
            'styles' => $styles,
            'stylelocked' => $stylelocked,
            'hasmodeswitch' => $allowstylechange || $stylelocked,
            'currentlabel' => get_string('answerstyle_' . $answerstyle, 'block_elediaai_tutor'),
            'lockedlabel' => get_string('answerstyle_' . $answerstyle, 'block_elediaai_tutor'),
            'consented' => $consented,
            'acknowledgement' => $acknowledgement,
            'starters' => $starters,
            'hasstarters' => !empty($starters),
            'dashboardmode' => $dashboard,
            // The engine scrolls the page instead of an inner box when the
            // layout has no scrollbar of its own.
            'pagescroll' => $dashboard,
            'autoloadhistory' => $historyenabled,
            // The AI notice once at the chat, when the site chose that style (#42).
            'ainoticeonce' => method_exists('\\local_aitransparency\\marker', 'chat_notice')
                ? (string) \local_aitransparency\marker::chat_notice()
                : '',
            'dashboardgreeting' => format_string($dashboardgreeting),
            'dashboardgreetinghtml' => $dashboardgreetinghtml,
            'briefing' => $briefing,
            'briefinglabel' => get_string('briefing_button', 'block_elediaai_tutor'),
            'briefingsubtitle' => get_string('briefing_button_sub', 'block_elediaai_tutor'),
            'showchips' => !empty($starters) || $briefing,
            'llmonly' => $mode === chat_mode::MODE_LLMONLY,
            // Branding: CSS-variable overrides applied inline on the root AND the
            // panel. The panel re-declares the --eac-* tokens on itself (it is
            // portalled out of the root in overlay modes), so an inline style is
            // what reliably wins for both elements.
            'brandvars' => $brandstyle,
            // Im Dashboard traegt die Seite selbst eine Fusszeile. Die des Blocks
            // wuerde direkt darueber stehen und dieselbe Rolle doppelt besetzen;
            // in den ueberlagernden Modi gibt es keine andere, dort bleibt sie.
            'showfooter' => $brand['footertext'] !== '' && !$dashboard,
            'footertext' => $brand['footertext'],
            'customcss' => self::custom_css_once(),
            'followsuite' => $followsuite,
            // Fuer die Zeile des Kerns (#275): antwortet dieser Tutor aus einem Kurs?
            'groundedhere' => $mode === chat_mode::MODE_GROUNDED && $courseid > 0,
            // The line "Refers to: ..." over the composer (task46, feat14.AC10).
            'contextline' => get_string('contextline', 'block_elediaai_tutor', $contextline),
            // The place of the course author's card (ai_suite#205, feat21).
            'coursejobs' => $coursejobs,
        ];

        // Non-secret JS config. This can be large (institution privacy HTML,
        // brand variables), so it is embedded as a JSON data-island in the
        // template rather than passed through js_call_amd, whose argument
        // string Moodle caps at 1024 chars.
        $jsconfig = [
            'uniqid' => $uniqid,
            // The chat engine addresses a placement by component and instance;
            // for the tutor the instance is the course scope, 0 site-wide.
            'component' => 'block_elediaai_tutor',
            'instanceid' => $courseid,
            'prefix' => \local_elediaai_chatengine\output\chat_panel::CSS_PREFIX,
            'contextid' => $context->id,
            'courseid' => $courseid,
            // The block instance for the usage measurement (task33), 0 on a
            // surface without one; the server checks it against contextid.
            'blockinstanceid' => (int) ($instance['instanceid'] ?? 0),
            // The activity the page shows, sent as the hint `activity` with
            // every turn; proven here for the context line (task46) and again
            // by the placement before the backend sees it (feat20.AC05,
            // task35). 0 off an activity page.
            'cmid' => $cmid,
            'displaymode' => $displaymode,
            'historyenabled' => $historyenabled,
            // The user's time zone (IANA name), so the history view groups
            // by the days the person sees, not the browser's (task41).
            'timezone' => \core_date::get_user_timezone(),
            'streaming' => connection::streaming_enabled(),
            'maxlength' => connection::max_message_length(),
            'persona' => format_string($persona),
            // The system behind the answers, for data-ai-system (#52); the
            // persona is a display name the instance may change.
            'aisystem' => get_string('pluginname', 'block_elediaai_tutor'),
            'avatarurl' => $avatarurl,
            'ltmenabled' => ltm::is_enabled((int) $USER->id),
            // The view of the stored memory, offered with the opt-in (#238).
            'memoryview' => ltm::is_viewable(),
            'candelete' => has_capability('block/elediaai_tutor:deleteownhistory', $context),
            'answerstyle' => $answerstyle,
            'allowstylechange' => $allowstylechange,
            'consented' => $consented,
            'acknowledgement' => $acknowledgement,
            'privacyhtml' => $privacyhtml,
            'ragmode' => $mode,
            'dashboardmode' => $dashboard,
            // The engine scrolls the page instead of an inner box when the
            // layout has no scrollbar of its own.
            'pagescroll' => $dashboard,
            'autoloadhistory' => $historyenabled,
            // Plain text; the briefing chip sends this through the normal
            // composer path, so the server treats it like any typed message.
            'briefingprompt' => $briefing ? $briefingprompt : '',
            // Floating launcher is portalled to <body> by the JS so the block
            // drawer can't hide it.
            'launchfab' => branding::is_floating($brand['launcherstyle']),
            'editing' => $PAGE->user_is_editing(),
            // Brand variables so JS-created modals (portalled to <body>) can be
            // themed too — see TutorChat.applyBrand().
            'brandvars' => $brandstyle,
            'followsuite' => $followsuite,
            // The offer "Explain this to me" for text marked on the page
            // (task47): not beside a running quiz attempt, even where the
            // tutor stays open.
            'explain' => !$preview && exam_guard::offers_explain($PAGE, $instance),
            // The offer "Practise as a self-study quiz" (task57, feat15.AC07, AC08): only
            // where that plugin is installed, on in the course and usable by
            // the person; not in the hero and not in the preview.
            'selfstudy' => !$preview && !$dashboard && selfstudy_handoff::available($courseid, (int) $USER->id),
            // What the newest answer offers (task76): the answer actions in
            // their order and the follow-up questions per answer style, both
            // empty when switched off. chat/answer.js renders nothing of what
            // is not listed here; the placement drops a hint `followup` of an
            // action that is off. The self-study offer above is independent.
            'followupactions' => followups::actions($instance),
            'followupquestions' => followups::questions($instance, $context),
            // The question a hint of the pilot prepared (task59, feat16.AC07):
            // handed over once and forgotten; chat/prefill.js puts it into the
            // field without sending it.
            'prefill' => $preview ? '' : self::take_prefill((int) ($instance['instanceid'] ?? 0)),
            // Whether the block looks after the person's course generation jobs
            // (ai_suite#205, feat21, chat/course_jobs.js). False: not one request.
            'coursejobs' => $coursejobs,
        ];
        // JSON_HEX_TAG keeps any HTML in privacyhtml from closing the <script>.
        $templatecontext['configjson'] = json_encode(
            $jsconfig,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        // Inert settings preview: seed a short, representative conversation so the design
        // tokens that only appear on specific elements — the learner bubble, a grounded
        // answer with sources and code, and an error state — all have something to render
        // against. Built from the same message template the chat JS uses.
        if ($preview) {
            $samples = [
                [
                    'isuser' => true,
                    'sendername' => get_string('senderyou', 'block_elediaai_tutor'),
                    'text' => get_string('preview_learner_msg', 'block_elediaai_tutor'),
                ],
                [
                    'isassistant' => true,
                    'sendername' => format_string($persona),
                    'avatarurl' => $avatarurl,
                    'html' => get_string('preview_bot_msg', 'block_elediaai_tutor'),
                    'showgrounding' => true,
                    'grounded' => true,
                    'hassources' => true,
                    'sources' => [[
                        'num' => 1,
                        'title' => get_string('preview_source_title', 'block_elediaai_tutor'),
                        'hasurl' => false,
                        'snippet' => get_string('preview_source_snippet', 'block_elediaai_tutor'),
                    ]],
                    'copylabel' => get_string('copy', 'block_elediaai_tutor'),
                ],
                [
                    'isassistant' => true,
                    'sendername' => format_string($persona),
                    'avatarurl' => $avatarurl,
                    'failuretext' => get_string('preview_error_msg', 'block_elediaai_tutor'),
                    'failed' => true,
                    'copylabel' => get_string('copy', 'block_elediaai_tutor'),
                    'retrylabel' => get_string('retry', 'block_elediaai_tutor'),
                ],
            ];
            $previewmessages = '';
            foreach ($samples as $sample) {
                // The same bubble the live chat renders. A second copy for the
                // preview would drift, and a preview that lies about the look
                // is worse than none.
                $sample['prefix'] = \local_elediaai_chatengine\output\chat_panel::CSS_PREFIX;
                $previewmessages .= $OUTPUT->render_from_template(
                    'local_elediaai_chatengine/message',
                    $sample
                );
            }
            $templatecontext['previewmessages'] = $previewmessages;
        }

        // Moodle 4.5 ships Bootstrap 4, which opens a dropdown on data-toggle
        // and aligns it with dropdown-menu-right; from 5.0 it is Bootstrap 5
        // (data-bs-toggle, dropdown-menu-end). The menus pick their spelling
        // from this flag, so the markup on 5.x stays exactly as it was.
        $templatecontext['bootstrap4'] = (int)$CFG->branch < 500;

        $html = $OUTPUT->render_from_template('block_elediaai_tutor/launcher', $templatecontext);

        // Pass only the element id; the JS reads the rest from the data-island. The
        // settings preview is inert — it boots no chat module (preview.php renders
        // it anew with the form's values instead, task51).
        if (!$preview) {
            $PAGE->requires->js_call_amd('block_elediaai_tutor/chat', 'init', [$uniqid]);
            if ($jsconfig['explain']) {
                $PAGE->requires->js_call_amd('block_elediaai_tutor/explain', 'init', [$uniqid]);
            }
        }

        return $html;
    }

    /**
     * Turn configured prompt starters into chip descriptors.
     *
     * The line format is read by {@see starters::parse()}, the same parser the
     * setup uses for its fields (task50). A label may carry a second line,
     * written after "::": "Create course::Add a new course". The separator is
     * a double colon rather than another "|" because the prompt already owns
     * every "|" after the label. At most six chips.
     *
     * @param string $raw The raw multi-line setting value, already in the user's language.
     * @return array<int,array{label: string, prompt: string, hasicon: bool, iconsvg: string, intent: string}>
     */
    private static function parse_starters(string $raw): array {
        $chips = [];
        foreach (starters::parse($raw) as $item) {
            $label = $item['label'];
            $subtitle = '';
            if (str_contains($label, '::')) {
                [$label, $subtitle] = array_map('trim', explode('::', $label, 2));
            }
            if ($label === '') {
                continue;
            }
            $iconsvg = $item['icon'] !== '' ? icon::render($item['icon']) : '';
            $chips[] = [
                'label' => format_string($label),
                'subtitle' => $subtitle === '' ? '' : format_string($subtitle),
                'hassubtitle' => $subtitle !== '',
                'prompt' => format_string($item['prompt']),
                'hasicon' => $iconsvg !== '',
                'iconsvg' => $iconsvg,
                'intent' => $item['intent'] === 'auto' ? '' : $item['intent'],
            ];
            if (count($chips) >= starters::SLOTS) {
                break;
            }
        }
        return $chips;
    }
}
