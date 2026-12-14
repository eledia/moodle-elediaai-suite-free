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

/**
 * What the newest answer offers: the answer actions and the follow-up questions (task76).
 *
 * Two things a site and, where the administration exposes them, a block
 * instance switch independently, all through {@see registry::effective()}:
 *
 * - the answer actions ("Simpler", "More detail", "Example", "Quiz me on this",
 *   "Answer again"): on or off as a whole (`followupactions`) and each on its
 *   own (`followupaction_<kind>`);
 * - the suggested follow-up questions: on or off (`followupquestions`), and
 *   per answer style an own list (`followupquestions_<style>`, one question
 *   per line) that replaces the built-in questions when it is filled.
 *
 * Every default is "on" and every list empty, so a site that sets nothing
 * offers exactly what it offered before. What is switched off is not
 * rendered, and the placement drops the hint `followup` of an action that is
 * off ({@see \block_elediaai_tutor\chatengine\placement::options()}).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class followups {
    /** @var string[] The answer actions, in their order; the engine's vocabulary of the hint `followup`. */
    public const ACTIONS = ['simpler', 'detail', 'example', 'quizme', 'regenerate'];

    /** @var string[] The answer styles that have follow-up questions of their own. */
    public const STYLES = ['explain', 'hint', 'quiz'];

    /** @var int Built-in follow-up questions per answer style (q17). */
    public const BUILTIN_PER_STYLE = 3;

    /** @var int At most this many own follow-up questions per answer style are offered. */
    public const MAX_PER_STYLE = 6;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The answer actions offered here, in their order.
     *
     * @param array $instance Per-instance values keyed by registry key.
     * @return string[] Kinds of {@see self::ACTIONS}; empty when the actions are off.
     */
    public static function actions(array $instance = []): array {
        if ((int) registry::effective('followupactions', $instance) !== 1) {
            return [];
        }
        return array_values(array_filter(
            self::ACTIONS,
            static fn(string $kind): bool => (int) registry::effective('followupaction_' . $kind, $instance) === 1
        ));
    }

    /**
     * Whether one answer action is offered here.
     *
     * @param string $kind The kind, as the hint `followup` names it.
     * @param array $instance Per-instance values keyed by registry key.
     * @return bool False for a kind that is off or unknown.
     */
    public static function action_enabled(string $kind, array $instance = []): bool {
        return in_array($kind, self::actions($instance), true);
    }

    /**
     * Whether the follow-up questions are offered here.
     *
     * @param array $instance Per-instance values keyed by registry key.
     * @return bool
     */
    public static function questions_enabled(array $instance = []): bool {
        return (int) registry::effective('followupquestions', $instance) === 1;
    }

    /**
     * The follow-up questions of every answer style, in the user's language.
     *
     * An own list replaces the built-in questions of its style; an empty one
     * leaves them. Plain text: the panel puts it into the button with
     * textContent and sends it as the person's message.
     *
     * @param array $instance Per-instance values keyed by registry key.
     * @param \context|null $context Context the questions are shown in; system when null.
     * @return array<string, string[]> Style => questions; empty when the questions are off.
     */
    public static function questions(array $instance = [], ?\context $context = null): array {
        if (!self::questions_enabled($instance)) {
            return [];
        }
        $out = [];
        foreach (self::STYLES as $style) {
            $own = self::parse(registry::effective_text('followupquestions_' . $style, $instance, $context));
            $out[$style] = $own !== [] ? $own : self::builtin($style);
        }
        return $out;
    }

    /**
     * The built-in follow-up questions of one answer style.
     *
     * @param string $style One of {@see self::STYLES}.
     * @return string[]
     */
    public static function builtin(string $style): array {
        $questions = [];
        for ($i = 1; $i <= self::BUILTIN_PER_STYLE; $i++) {
            $questions[] = get_string('followups_' . $style . '_' . $i, 'block_elediaai_tutor');
        }
        return $questions;
    }

    /**
     * Own follow-up questions from their lines: one per line, blank lines skipped.
     *
     * The same convention as the suggested questions' text area; tags are
     * removed (the site setting is not cleaned on save), duplicates kept
     * once, at most {@see self::MAX_PER_STYLE}.
     *
     * @param string $raw The lines, already in the user's language.
     * @return string[]
     */
    public static function parse(string $raw): array {
        $questions = [];
        foreach (preg_split('/\R/u', $raw) ?: [] as $line) {
            $question = trim(clean_param($line, PARAM_NOTAGS));
            if ($question === '' || in_array($question, $questions, true)) {
                continue;
            }
            $questions[] = $question;
            if (count($questions) >= self::MAX_PER_STYLE) {
                break;
            }
        }
        return $questions;
    }
}
