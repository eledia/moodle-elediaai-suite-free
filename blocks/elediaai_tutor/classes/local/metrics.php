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

use block_elediaai_tutor\chatengine\placement;
use local_elediaai_core\local\insights;
use local_elediaai_core\local\turn_recorder;

/**
 * The tutor metrics of plan §5 (task34, feat12.AC03 view, AC05).
 *
 * Read-only over four sources, none of them written here:
 *
 *  - the core's turn log (`local_elediaai_core_turn`, rows of this component):
 *    active askers, error and refusal rate, latency;
 *  - the core's insights ({@see insights::summary()}): share of grounded
 *    answers and follow-ups within 30 minutes -- read, not recomputed (q22);
 *    the core counts every chat surface of the suite in the course there, not
 *    only the tutor;
 *  - the chat engine's conversation store (`local_elediaai_chateng_thread` /
 *    `_msg` of this placement): questions per conversation and conversations
 *    that ended after the first answer;
 *  - the tutor's own usage measurement ({@see usage_meter}).
 *
 * Persons are counted on the core's pseudonym across the turn log and the
 * usage measurement; below {@see self::MIN_PERSONS} the view shows no values
 * (q16). A value is null where its source has no data in the period ("Keine
 * Daten").
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class metrics {
    /** @var int[] Selectable periods in days. */
    public const WINDOWS = [7, 30, 90];

    /** @var int Small-number protection: fewest different persons for values (q16). */
    public const MIN_PERSONS = 5;

    /** @var int Days of one "month" for active askers. */
    private const MONTH_DAYS = 30;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The metrics of one course.
     *
     * @param int $courseid The course.
     * @param int $days Period in days.
     * @return \stdClass See {@see self::compute()}.
     */
    public static function for_course(int $courseid, int $days): \stdClass {
        if ($courseid <= 0) {
            throw new \coding_exception('metrics::for_course() needs a course; use for_site() for the whole site');
        }
        return self::compute($courseid, $days);
    }

    /**
     * The metrics of the whole site (every course and the global chat).
     *
     * @param int $days Period in days.
     * @return \stdClass See {@see self::compute()}.
     */
    public static function for_site(int $days): \stdClass {
        return self::compute(0, $days);
    }

    /**
     * Compute every metric for a scope and period.
     *
     * @param int $courseid The course, 0 for the whole site.
     * @param int $days Period in days.
     * @return \stdClass courseid, days, since, retentiondays, persons, enough,
     *         askerspermonth, groundedpct, followuppct, questionsperconversation,
     *         abandonpct, errorpct, latencymedianms, latencyp95ms,
     *         feedbackcount, feedbackhelpfulpct (each int, float or null for
     *         "no data"), usage (action => count) and flows (flow => event => count).
     */
    private static function compute(int $courseid, int $days): \stdClass {
        $days = max(1, $days);
        $now = time();
        $since = $now - $days * DAYSECS;

        $out = new \stdClass();
        $out->courseid = $courseid;
        $out->days = $days;
        $out->since = $since;
        $out->retentiondays = insights::retention_days();

        $askers = array_unique(array_merge(
            self::turn_askerkeys($courseid, $since, $now, false),
            usage_meter::askerkeys($courseid, $since)
        ));
        $out->persons = count($askers);
        $out->enough = $out->persons >= self::MIN_PERSONS;

        $out->askerspermonth = self::askers_per_month($courseid, $since, $now);

        $summary = insights::summary($courseid, $days);
        $out->groundedpct = $summary->total > 0 ? (int) $summary->groundedpct : null;
        $out->followuppct = $summary->total > 0 ? (int) $summary->followuppct : null;

        [$conversations, $questions, $single] = self::conversations($courseid, $since);
        $out->questionsperconversation = $conversations > 0 ? round($questions / $conversations, 1) : null;
        $out->abandonpct = $conversations > 0 ? (int) round($single * 100 / $conversations) : null;

        [$turns, $failed, $durations] = self::turns($courseid, $since);
        $out->errorpct = $turns > 0 ? (int) round($failed * 100 / $turns) : null;
        $out->latencymedianms = self::percentile($durations, 50);
        $out->latencyp95ms = self::percentile($durations, 95);

        $out->usage = usage_meter::counts($courseid, $since);
        // Start, early end and completion per learning flow (feat15.AC09, task57).
        $out->flows = usage_meter::flow_counts($courseid, $since);

        // Feedback on answers (task45): counts only, for the teachers'
        // analysis to come (feat18, task54) under the same small-number rule.
        $feedback = feedback::aggregate($courseid, $since);
        $out->feedbackcount = $feedback->total;
        $out->feedbackhelpfulpct = $feedback->total > 0 ? (int) round($feedback->helpful * 100 / $feedback->total) : null;

        return $out;
    }

    /**
     * Nearest-rank percentile of a list of numbers.
     *
     * @param int[] $values The values, in any order.
     * @param int $percent 1 to 100.
     * @return int|null Null for an empty list.
     */
    public static function percentile(array $values, int $percent): ?int {
        if ($values === []) {
            return null;
        }
        sort($values, SORT_NUMERIC);
        $rank = (int) ceil(max(1, min(100, $percent)) / 100 * count($values));

        return (int) $values[max(1, $rank) - 1];
    }

    /**
     * Active askers per month: different persons with an answered question.
     *
     * Up to 30 days the period itself; longer periods are cut into 30-day
     * slices from now backwards and the slices averaged, so 90 days reads as
     * "per month" as well.
     *
     * @param int $courseid The course, 0 for the site.
     * @param int $since Start of the period.
     * @param int $now End of the period.
     * @return int|null Null when nobody asked.
     */
    private static function askers_per_month(int $courseid, int $since, int $now): ?int {
        $slices = [];
        for ($end = $now; $end > $since; $end -= self::MONTH_DAYS * DAYSECS) {
            $start = max($since, $end - self::MONTH_DAYS * DAYSECS);
            $slices[] = count(self::turn_askerkeys($courseid, $start, $end, true));
        }
        if (array_sum($slices) === 0) {
            return null;
        }

        return (int) round(array_sum($slices) / count($slices));
    }

    /**
     * Pseudonyms in the tutor's rows of the core's turn log.
     *
     * @param int $courseid The course, 0 for the site.
     * @param int $from Start (inclusive).
     * @param int $to End (inclusive).
     * @param bool $answered Only answered turns.
     * @return string[]
     */
    private static function turn_askerkeys(int $courseid, int $from, int $to, bool $answered): array {
        global $DB;

        [$where, $params] = self::turn_scope($courseid, $from, $to);
        if ($answered) {
            $where .= ' AND success = :success';
            $params['success'] = 1;
        }

        return array_values($DB->get_fieldset_sql(
            "SELECT DISTINCT askerkey FROM {" . turn_recorder::TABLE . "} WHERE {$where} AND askerkey <> :emptykey",
            $params + ['emptykey' => '']
        ));
    }

    /**
     * Turns of the tutor in the period: all, failed, and the durations of the answered ones.
     *
     * @param int $courseid The course, 0 for the site.
     * @param int $since Start of the period.
     * @return array{0: int, 1: int, 2: int[]}
     */
    private static function turns(int $courseid, int $since): array {
        global $DB;

        [$where, $params] = self::turn_scope($courseid, $since, time());
        $total = 0;
        $failed = 0;
        $durations = [];
        $rows = $DB->get_recordset_select(turn_recorder::TABLE, $where, $params, '', 'id, success, durationms');
        foreach ($rows as $row) {
            $total++;
            if ((int) $row->success === 1) {
                $durations[] = (int) $row->durationms;
            } else {
                $failed++;
            }
        }
        $rows->close();

        return [$total, $failed, $durations];
    }

    /**
     * WHERE clause for the tutor's chat turns in the core's turn log.
     *
     * @param int $courseid The course, 0 for the site.
     * @param int $from Start (inclusive).
     * @param int $to End (inclusive).
     * @return array{0: string, 1: array}
     */
    private static function turn_scope(int $courseid, int $from, int $to): array {
        $where = 'component = :component AND actionname = :action AND timecreated >= :from AND timecreated <= :to';
        $params = [
            'component' => placement::component(),
            'action' => insights::ACTION_CHAT,
            'from' => $from,
            'to' => $to,
        ];
        if ($courseid > 0) {
            $where .= ' AND courseid = :courseid';
            $params['courseid'] = $courseid;
        }

        return [$where, $params];
    }

    /**
     * Conversations of the tutor with a question in the period.
     *
     * Counted from the chat engine's store: questions are the user turns of the
     * period, a conversation that ended after the first answer is one with
     * exactly one question.
     *
     * @param int $courseid The course, 0 for the site.
     * @param int $since Start of the period.
     * @return array{0: int, 1: int, 2: int} Conversations, questions, conversations with one question.
     */
    private static function conversations(int $courseid, int $since): array {
        global $DB;

        $params = [
            'placement' => placement::component(),
            'role' => 'user',
            'since' => $since,
        ];
        $course = '';
        if ($courseid > 0) {
            $course = ' AND t.courseid = :courseid';
            $params['courseid'] = $courseid;
        }
        $rows = $DB->get_records_sql(
            "SELECT t.id, COUNT(m.id) AS questions
               FROM {local_elediaai_chateng_thread} t
               JOIN {local_elediaai_chateng_msg} m
                    ON m.threadid = t.id AND m.role = :role AND m.timecreated >= :since
              WHERE t.placement = :placement{$course}
           GROUP BY t.id",
            $params
        );
        $questions = 0;
        $single = 0;
        foreach ($rows as $row) {
            $questions += (int) $row->questions;
            if ((int) $row->questions === 1) {
                $single++;
            }
        }

        return [count($rows), $questions, $single];
    }
}
