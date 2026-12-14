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

use core_external\external_value;

/**
 * The hints a client may ask a turn to carry.
 *
 * A placement's interface knows things the shared endpoint cannot infer: which
 * answer style a learner picked, that a starter question is meant as an action
 * rather than a lookup, that a confirmation card was answered. They travel as
 * hints because that is what they are — a backend may honour or ignore any of
 * them, and a turn without them is a complete turn.
 *
 * What a client sends is a **wish**, never a decision. Every name and every
 * value is checked against the vocabulary below, and what survives is offered
 * to the placement, which has the final word — see
 * {@see \local_elediaai_chatengine\chat_service::send()}. That is the same rule
 * the mode already follows: a client that posts something it may not have is
 * not refused, it is simply not asked.
 *
 * The vocabulary is the single place both entry points read: the external
 * function builds its parameters from it, `stream.php` reads the same names,
 * and both sanitise through the same method, so the buffered and the streamed
 * path cannot come to accept different things.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hints {
    /**
     * The type a hint is read as, unless the vocabulary gives it another.
     *
     * A hint is a short identifier, never prose: the values are enumerated
     * below and anything else is dropped. The parameter type is therefore only
     * the first filter, not the check that matters. `stream.php` reads every
     * hint with it; a `PARAM_INT` hint arrives there as a string of digits and
     * is typed by {@see self::sanitise()}.
     *
     * @var string
     */
    public const PARAM_TYPE = PARAM_ALPHANUMEXT;

    /**
     * Every hint a client may ask for, with the values it may carry.
     *
     * The values mirror the backend contract (`rag_server_spec` A.1), not one
     * placement's interface: a name here is something a backend understands.
     *
     * Each entry is typed. `type` is the parameter type both entry points
     * declare it with (`PARAM_ALPHANUMEXT` unless stated); a `PARAM_INT` hint
     * carries a positive integer and has no value list. `placementonly` marks
     * a hint that reaches the backend only when the placement returns it from
     * `options()` -- the three added with feat10 (q08) are of that kind, so a
     * client cannot, say, name an activity the placement never checked. The
     * hints from before feat10 keep their rule: what the placement does not
     * answer for stays as the client asked.
     *
     * `wire` is the argument a backend receives the hint as; hints without it
     * are mapped by the adapters themselves, as they always were.
     *
     * @var array<string, array{values: string[], description: string, type?: string,
     *     placementonly?: bool, wire?: string}>
     */
    private const VOCABULARY = [
        'answerstyle' => [
            'values' => ['explain', 'hint', 'quiz'],
            'description' => 'Pedagogical answer style asked for; the placement decides whether to honour it',
        ],
        'intent' => [
            'values' => ['auto', 'action', 'knowledge'],
            'description' => 'Routing hint: action skips retrieval, knowledge skips Moodle tools, auto leaves it to the backend',
        ],
        'pendingdecision' => [
            'values' => ['confirm', 'decline'],
            'description' => 'Answers the write action a confirmation card offered',
        ],
        'activity' => [
            'values' => [],
            'type' => PARAM_INT,
            'description' => 'Course module id of the activity the turn is about; the placement checks it',
            'placementonly' => true,
            'wire' => 'activity_cmid',
        ],
        'followup' => [
            'values' => ['simpler', 'detail', 'example', 'quizme', 'regenerate'],
            'description' => 'Kind of follow-up the message asks for, from the answer actions',
            'placementonly' => true,
            'wire' => 'followup',
        ],
        'flow' => [
            'values' => ['quizstart', 'quizanswer', 'quizend', 'hint1', 'hint2', 'solution'],
            'description' => 'Step of a learning flow the message belongs to',
            'placementonly' => true,
            'wire' => 'flow',
        ],
    ];

    /**
     * The hint names, in the order both entry points declare them.
     *
     * New hints are only ever appended: the external functions receive their
     * parameters positionally, in this order.
     *
     * @return string[] The names.
     */
    public static function names(): array {
        return array_keys(self::VOCABULARY);
    }

    /**
     * The values a hint may carry.
     *
     * @param string $name The hint name.
     * @return string[] The accepted values; empty for an unknown hint and for
     *     a typed hint without a value list (`activity`).
     */
    public static function values(string $name): array {
        return self::VOCABULARY[$name]['values'] ?? [];
    }

    /**
     * The parameter type a hint is declared with.
     *
     * @param string $name The hint name.
     * @return string A PARAM_* type; {@see self::PARAM_TYPE} for an unknown hint.
     */
    public static function type(string $name): string {
        return self::VOCABULARY[$name]['type'] ?? self::PARAM_TYPE;
    }

    /**
     * The hints that reach the backend only when the placement returns them.
     *
     * @return string[] The names.
     */
    public static function placement_only(): array {
        return array_keys(array_filter(
            self::VOCABULARY,
            static fn(array $hint): bool => !empty($hint['placementonly'])
        ));
    }

    /**
     * The backend arguments for the hints that carry a wire name.
     *
     * For the adapters, so every backend receives the feat10 hints under the
     * same names (`rag_server_spec` A.1): `activity_cmid` (integer),
     * `followup` and `flow` (strings). Each is checked against the vocabulary
     * again -- the options a request carries are the placement's, and a
     * placement can be wrong.
     *
     * @param array $options The request's options, hint name => value.
     * @return array<string, int|string> Wire name => value, only valid hints.
     */
    public static function backend_arguments(array $options): array {
        $arguments = [];
        foreach (self::VOCABULARY as $name => $hint) {
            if (!isset($hint['wire']) || !array_key_exists($name, $options)) {
                continue;
            }
            $value = self::accept($name, $options[$name]);
            if ($value !== null) {
                $arguments[$hint['wire']] = $value;
            }
        }

        return $arguments;
    }

    /**
     * Keep what the vocabulary knows and drop the rest.
     *
     * Silently: a hint is optional by definition, so an older client sending a
     * name this release retired, or a newer one sending a value it does not
     * yet support, still gets its answer. Refusing the turn would trade a
     * missing nuance for no answer at all.
     *
     * @param array $requested Hint name => value, as the client asked.
     * @return array<string, int|string> The hints that survived, empty when none did.
     */
    public static function sanitise(array $requested): array {
        $accepted = [];
        foreach (array_keys(self::VOCABULARY) as $name) {
            $value = self::accept($name, $requested[$name] ?? null);
            if ($value !== null) {
                $accepted[$name] = $value;
            }
        }

        return $accepted;
    }

    /**
     * One hint's value as the vocabulary accepts it, or null.
     *
     * A `PARAM_INT` hint takes a positive integer, given as an int or as a
     * string of digits, and comes back as an int; anything else -- "12abc",
     * 0, a negative number -- is no value. Every other hint takes exactly one
     * of its listed strings.
     *
     * @param string $name The hint name.
     * @param mixed $value The value asked for.
     * @return int|string|null The accepted value, null when there is none.
     */
    private static function accept(string $name, mixed $value): int|string|null {
        if (!isset(self::VOCABULARY[$name])) {
            return null;
        }
        if (self::type($name) === PARAM_INT) {
            if (is_int($value)) {
                return $value > 0 ? $value : null;
            }
            if (is_string($value) && preg_match('~^[1-9][0-9]{0,9}$~', $value)) {
                return (int) $value;
            }
            return null;
        }

        return is_string($value) && in_array($value, self::VOCABULARY[$name]['values'], true) ? $value : null;
    }

    /**
     * The hints as external function parameters, all optional.
     *
     * Merged into an endpoint's own parameters. The default is the empty
     * string, or 0 for a `PARAM_INT` hint, which {@see self::sanitise()}
     * drops — so a placement that sends no hints reaches the backend with
     * exactly what it did before.
     *
     * @return array<string, external_value> Parameter name => definition.
     */
    public static function parameters(): array {
        $parameters = [];
        foreach (self::VOCABULARY as $name => $hint) {
            if (self::type($name) === PARAM_INT) {
                $parameters[$name] = new external_value(PARAM_INT, $hint['description'] . ' (0 for none)', VALUE_DEFAULT, 0);
                continue;
            }
            $parameters[$name] = new external_value(
                self::PARAM_TYPE,
                $hint['description'] . ' (' . implode('|', $hint['values']) . ')',
                VALUE_DEFAULT,
                ''
            );
        }

        return $parameters;
    }
}
