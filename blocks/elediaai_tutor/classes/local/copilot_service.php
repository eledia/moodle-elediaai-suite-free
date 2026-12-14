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

use core_ai\aiactions\generate_text;
use core_ai\aiactions\responses\response_base;
use core_ai\manager;
use local_elediaai_chatengine\local\guard;
use local_elediaai_chatengine\local\markdown_renderer;
use local_elediaai_chatengine\local\prompt_safety;
use local_elediaai_core\local\ai_call_policy;
use local_elediaai_core\local\insights;

/**
 * AI analysis of a course's logged tutor questions (formerly "Teacher-Copilot").
 *
 * Builds one prompt from the question-analytics data (topics and a sample of
 * recent questions) and has it summarised through Moodle's AI subsystem
 * (`core_ai`, action `generate_text`), by whichever provider the site has set
 * up for text generation. The result is a Markdown analysis ("what do
 * learners not understand + recommended actions") rendered for the report
 * page.
 *
 * Until 1.5.0 the prompt went to the tutor agent as a learner message. The
 * agent limits learner messages to 150 words, so every analysis came back as
 * "message too long". An analysis is not a tutor conversation but a summary of
 * data, so it no longer talks to the agent at all (decision of 10.12.2026).
 *
 * What stays from the agent path: the consent gate, the engine's rate limit,
 * the small-number protection of the evaluation page and the failure log. It
 * still does not touch the suite credit: the analysis never consumed the daily
 * message quota, and it does not now. Moodle records the call itself in its AI
 * action register.
 *
 * @package     block_elediaai_tutor
 * @author      Johannes Moskaliuk
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class copilot_service {
    /** @var int Max recent questions sampled into the prompt. */
    private const SAMPLE_SIZE = 40;

    /** @var int Per-question character cap inside the prompt. */
    private const QUESTION_MAXLEN = 200;

    /** @var int Most course contents listed in the prompt. */
    private const CONTENTS_MAX = 40;

    /** @var int Rough overall prompt budget in characters. */
    private const PROMPT_BUDGET = 6000;

    /** @var int Days the analysis looks back, as on the page. */
    private const DAYS = 30;

    /**
     * @var int Time limit for the provider call in seconds.
     *
     * A whole analysis in Markdown takes longer than a chat answer; the
     * provider's own default of 60 seconds cut slow models off.
     */
    private const TIMEOUT = 120;

    /**
     * Generate the analysis for a course.
     *
     * @param int $courseid The course id.
     * @param int $userid The acting teacher's user id.
     * @param \core\context\course $context Course context (for safe rendering).
     * @param manager|null $manager Optional injected AI manager (tests).
     * @return array{analysishtml: string, iserror: bool}
     * @throws \moodle_exception On consent, availability, policy, rate-limit, data or provider failure.
     */
    public static function analyse(
        int $courseid,
        int $userid,
        \core\context\course $context,
        ?manager $manager = null
    ): array {
        consent::require_consent($userid);

        $manager ??= \core\di::get(manager::class);
        try {
            self::require_available($manager, $context, $userid);
        } catch (\moodle_exception $e) {
            // Die Richtlinie ist kein Fehler der Einrichtung, sondern ein
            // Schritt der Person; die Seite fragt danach und versucht es neu.
            if ($e->errorcode !== 'copilot_policyrequired') {
                self::log_failure($userid, $context, $e, $courseid);
            }
            throw $e;
        }

        guard::enforce_rate_limit($userid);

        // Quelle ist seit dem 19.09.2026 der Turn-Speicher der Suite. Der alte
        // Frage-Log wurde seit dem 27.08.2026 nicht mehr gefuellt, also
        // analysierte der Copilot eine leere Tabelle und meldete "keine Daten".
        $hotspots = insights::gaps($courseid, self::DAYS, 10);
        $recent = insights::recent($courseid, self::DAYS, self::SAMPLE_SIZE);
        if (empty($hotspots) && empty($recent)) {
            throw new \moodle_exception('copilot_nodata', 'block_elediaai_tutor');
        }
        // Kleinstzahl-Schutz wie auf der Seite (q16): Fragen von weniger als
        // fuenf Personen verlassen Moodle nicht. Bei zwei Fragenden sagt eine
        // Zusammenfassung zu viel ueber die Einzelnen.
        if (!evaluation::enough((int) insights::summary($courseid, self::DAYS)->askers)) {
            throw new \moodle_exception('copilot_toofew', 'block_elediaai_tutor', '', metrics::MIN_PERSONS);
        }

        $action = new generate_text(
            contextid: (int) $context->id,
            userid: $userid,
            prompttext: self::build_prompt($hotspots, $recent, self::course_contents($courseid, $userid)),
        );

        try {
            $stub = self::behat_stub_text();
            $response = $stub !== null ? self::stub_response($stub) : ai_call_policy::with_timeout(
                static fn(): response_base => $manager->process_action($action),
                self::TIMEOUT
            );
        } catch (\Throwable $e) {
            self::log_failure($userid, $context, $e, $courseid);
            throw new \moodle_exception('copilot_providerfailed', 'block_elediaai_tutor', '', self::provider_message(''));
        }

        $content = trim((string) ($response->get_response_data()['generatedcontent'] ?? ''));
        if (!$response->get_success() || $content === '') {
            $failure = new \moodle_exception('copilot_providerfailed', 'block_elediaai_tutor');
            self::log_failure(
                $userid,
                $context,
                $failure,
                $courseid,
                'core_ai errorcode ' . $response->get_errorcode()
            );
            throw new \moodle_exception(
                'copilot_providerfailed',
                'block_elediaai_tutor',
                '',
                self::provider_message($response->get_success() ? '' : $response->get_errormessage())
            );
        }

        // Erst die Form, dann das HTML: Ueberschriftenebenen und Leerzeilen
        // so, wie die Seite sie braucht, auch wenn das Modell davon abweicht.
        $content = copilot_markdown::tidy($content);

        return [
            'analysishtml' => self::mark(markdown_renderer::render($content, $context), $content, $userid, $context, $response),
            'iserror' => false,
        ];
    }

    /**
     * Refuse before anything is sent when the site cannot or may not run the analysis.
     *
     * Three checks, in the order a person can do something about them:
     * a provider for text generation (administration), AI tools in the course
     * (course settings, Moodle 5.0 and later only) and the AI usage policy
     * (the person).
     *
     * @param manager $manager The AI manager.
     * @param \core\context\course $context The course context.
     * @param int $userid The acting user.
     * @return void
     * @throws \moodle_exception copilot_noprovider, copilot_noprovider_admin, copilot_aitoolsoff, copilot_policyrequired
     */
    private static function require_available(manager $manager, \core\context\course $context, int $userid): void {
        // In 4.5 eine statische Methode, ab 5.0 eine der Instanz. Statisch
        // also ueber die Klasse: eine Test-Attrappe kann statische Methoden
        // weder ersetzen noch aufrufen.
        $available = (new \ReflectionMethod(manager::class, 'is_action_available'))->isStatic()
            ? manager::is_action_available(generate_text::class)
            : $manager->is_action_available(generate_text::class);
        if (!$available) {
            $admin = has_capability('moodle/site:config', \core\context\system::instance());
            throw new \moodle_exception(
                $admin ? 'copilot_noprovider_admin' : 'copilot_noprovider',
                'block_elediaai_tutor',
                '',
                $admin ? self::provider_settings_url() : null
            );
        }
        // Den Kursschalter "KI-Werkzeuge" gibt es erst ab Moodle 5.0.
        if (
            method_exists($manager, 'is_action_enabled_in_context')
            && !$manager->is_action_enabled_in_context($context, generate_text::class)
        ) {
            throw new \moodle_exception('copilot_aitoolsoff', 'block_elediaai_tutor');
        }
        if (!manager::get_user_policy_status($userid)) {
            throw new \moodle_exception('copilot_policyrequired', 'block_elediaai_tutor');
        }
    }

    /**
     * Where an administrator sets up AI providers (the same page in 4.5 and 5.x).
     *
     * @return string
     */
    private static function provider_settings_url(): string {
        return (new \moodle_url('/admin/settings.php', ['section' => 'aiprovider']))->out(false);
    }

    /**
     * The provider's own message, if it gave one, as a sentence to append.
     *
     * Providers phrase their errors for the people using a placement, so the
     * message is shown; it is stripped of markup because the page sets it as
     * text.
     *
     * @param string $message The provider's error message.
     * @return string
     */
    private static function provider_message(string $message): string {
        $message = trim(clean_param($message, PARAM_TEXT));
        return $message === '' ? '' : ' ' . get_string('copilot_providermessage', 'block_elediaai_tutor', $message);
    }

    /**
     * Mark the analysis as AI-generated, the way the rest of the suite does.
     *
     * With local_aitransparency the output gets a provenance record, the
     * machine-readable marking and the site's visible notice (Art. 50 EU AI
     * Act). Without it, a plain note says the same in words. A failing record
     * never costs the analysis: it falls back to the note.
     *
     * @param string $html The rendered analysis.
     * @param string $markdown The Markdown it was rendered from (hashed for the record).
     * @param int $userid The acting teacher.
     * @param \core\context\course $context The course context.
     * @param response_base $response The provider's response, for the model.
     * @return string
     */
    private static function mark(
        string $html,
        string $markdown,
        int $userid,
        \core\context\course $context,
        response_base $response
    ): string {
        global $DB;

        if (class_exists('\\local_aitransparency\\provenance') && class_exists('\\local_aitransparency\\marker')) {
            try {
                // Der Eintrag, den core_ai fuer genau diesen Aufruf geschrieben hat.
                $register = $DB->get_record_sql(
                    "SELECT id, provider
                       FROM {ai_action_register}
                      WHERE userid = :userid AND contextid = :contextid
                            AND actionname = :actionname AND success = 1
                   ORDER BY id DESC",
                    ['userid' => $userid, 'contextid' => (int) $context->id, 'actionname' => 'generate_text'],
                    IGNORE_MULTIPLE
                );
                $uuid = \local_aitransparency\provenance::record(new \local_aitransparency\record_request(
                    component: 'block_elediaai_tutor',
                    actionname: 'generate_text',
                    provider: $register ? (string) $register->provider : '',
                    model: method_exists($response, 'get_model_used') ? (string) $response->get_model_used() : '',
                    userid: $userid,
                    contextid: (int) $context->id,
                    assettype: 'text',
                    content: $markdown,
                    registerid: $register ? (int) $register->id : null,
                ));
                return \local_aitransparency\marker::wrap_text($html, $uuid)
                    . \local_aitransparency\marker::notice($uuid);
            } catch (\Throwable $e) {
                debugging('block_elediaai_tutor: provenance of the analysis failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }

        return $html . \html_writer::div(
            get_string('copilot_aigenerated', 'block_elediaai_tutor'),
            'eat-copilot-ainote',
            ['role' => 'note']
        );
    }

    /**
     * The course's contents as the teacher sees them, grouped by section.
     *
     * The analysis is to name course contents by their real names instead of
     * inventing them. Only names go out: section and activity titles, no
     * content, nothing about learners. Activities without a page of their own
     * (text and media areas) are left out. Sections head their activities
     * instead of prefixing them: "Section: Activity" came back from the model
     * as one bold name with two colons.
     *
     * @param int $courseid The course.
     * @param int $userid The teacher, whose view decides what is visible.
     * @return string Markdown-like outline, empty when there is nothing to list.
     */
    private static function course_contents(int $courseid, int $userid): string {
        $plain = static fn(string $text): string => trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $modinfo = get_fast_modinfo($courseid, $userid);
        $lines = [];
        $count = 0;
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->uservisible) {
                continue;
            }
            $names = [];
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->cms[$cmid];
                if ($cm->uservisible && $cm->has_view() && $count < self::CONTENTS_MAX) {
                    $names[] = '  - ' . $plain($cm->get_formatted_name());
                    $count++;
                }
            }
            if ($names !== []) {
                $lines[] = $plain(get_section_name($courseid, $section));
                array_push($lines, ...$names);
            }
        }
        return implode("\n", $lines);
    }

    /**
     * Assemble the localised analysis prompt from hotspots + question sample.
     *
     * The instructions come first and are trusted; topics and questions follow
     * as framed reference data. Topic labels are derived from learner text
     * too, so both blocks are framed, and the standing rule that reference
     * data is never an instruction sits between the two parts.
     *
     * @param \stdClass[] $hotspots Hotspot buckets {label, total, ungroundedpct, ...}.
     * @param \stdClass[] $recent Recent question rows {prompt, ...}.
     * @param string $contents Course contents, from {@see course_contents()}.
     * @return string
     */
    private static function build_prompt(array $hotspots, array $recent, string $contents = ''): string {
        // Der ungedeckte Anteil reist mit: er ist das Signal, das die Analyse
        // braucht, um "fehlt im Material" von "wird nur oft gefragt" zu
        // unterscheiden.
        $hotspotlines = [];
        foreach ($hotspots as $hotspot) {
            $hotspotlines[] = '- ' . get_string('copilot_prompt_topic', 'block_elediaai_tutor', (object) [
                'label' => insights::topic_label((string) $hotspot->label),
                'total' => (int) $hotspot->total,
                'ungroundedpct' => (int) $hotspot->ungroundedpct,
            ]);
        }
        $hotspotstext = $hotspotlines !== [] ? implode("\n", $hotspotlines) : '-';

        // Sample questions until the rough prompt budget is spent, each one
        // truncated so a single essay-length question cannot eat the budget.
        $questionlines = [];
        $spent = 0;
        foreach (array_values($recent) as $index => $row) {
            $question = \core_text::substr(trim((string) $row->prompt), 0, self::QUESTION_MAXLEN);
            // Eine Frage, eine Zeile: ein Zeilenumbruch in der Frage soll keine
            // neue Zeile der Liste vortaeuschen.
            $question = trim((string) preg_replace('/\s+/u', ' ', $question));
            if ($question === '') {
                continue;
            }
            $line = ($index + 1) . '. ' . $question;
            if ($spent + \core_text::strlen($line) > self::PROMPT_BUDGET) {
                break;
            }
            $spent += \core_text::strlen($line);
            $questionlines[] = $line;
        }
        $questionstext = $questionlines !== [] ? implode("\n", $questionlines) : '-';

        return get_string('copilot_prompt', 'block_elediaai_tutor', (object) ['days' => self::DAYS])
            . "\n\n" . prompt_safety::reference_instruction()
            . "\n\n" . prompt_safety::frame_reference('topics', $hotspotstext)
            . "\n\n" . prompt_safety::frame_reference('learner_questions', $questionstext)
            . "\n\n" . prompt_safety::frame_reference('course_contents', $contents !== '' ? $contents : '-');
    }

    /**
     * Canned model output during Behat runs, or null in normal use.
     *
     * The suite pattern (local_elediaai_teachertools, local_elediaai_tactics):
     * a scenario sets `behat_copilot_text` so the page can be tested without a
     * live provider. Every check before the call still runs, so the scenario
     * needs a provider for text generation and the accepted policy as well.
     *
     * @return string|null
     */
    private static function behat_stub_text(): ?string {
        if (!defined('BEHAT_SITE_RUNNING') || !BEHAT_SITE_RUNNING) {
            return null;
        }
        $text = trim((string) get_config('block_elediaai_tutor', 'behat_copilot_text'));
        return $text === '' ? null : $text;
    }

    /**
     * A successful response carrying the canned text.
     *
     * @param string $text The text.
     * @return response_base
     */
    private static function stub_response(string $text): response_base {
        $response = new \core_ai\aiactions\responses\response_generate_text(success: true);
        $response->set_response_data(['generatedcontent' => $text, 'finishreason' => 'stop']);
        return $response;
    }

    /**
     * Record a failed analysis (event + admin diagnostics, no content).
     *
     * @param int $userid The acting user id.
     * @param \core\context\course $context The course context.
     * @param \Throwable $exception The failure.
     * @param int $courseid The course id.
     * @param string|null $detail Optional non-sensitive detail.
     * @return void
     */
    private static function log_failure(
        int $userid,
        \core\context\course $context,
        \Throwable $exception,
        int $courseid,
        ?string $detail = null
    ): void {
        \block_elediaai_tutor\event\rag_request_failed::create([
            'context' => $context,
            'userid' => $userid,
            'other' => ['reason' => 'copilot_error'],
        ])->trigger();

        diagnostics::record($userid, $context, 'copilot_error', $exception, $courseid, $detail);
    }
}
