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

use local_elediaai_core\local\insights;
use local_elediaai_core\local\pseudonym;

/**
 * Pseudonymous usage measurement of the tutor (task33, feat12.AC03, AC04).
 *
 * Counts what learners do with the tutor beside asking: opening it, taking a
 * suggested question, following a source, choosing an answer style. One row
 * per action, without a user id and without a time finer than the day (q16):
 * the person is stored only as the salted pseudonym of the suite core, the same
 * key the core's turn log uses. That lets the metrics count persons for the
 * small-number protection and join both sources on one key, without anybody
 * being able to see who clicked what.
 *
 * Rows rather than daily counters: the small-number check needs distinct
 * persons, and inserts never contend for a lock (adr08).
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class usage_meter {
    /** @var string The table. */
    public const TABLE = 'block_elediaai_tutor_usage';

    /**
     * @var string[] What is counted: opening the tutor, a suggested question,
     *      a source, an answer style; an action at an answer (value: copy,
     *      simpler, detail, example, quizme, regenerate) and a fixed follow-up
     *      question (value: the answer style), task44; feedback on an answer
     *      (value: helpful or unhelpful, counted by the server), task45; text
     *      handed over with "Explain this to me" (value: cut when it was
     *      shortened), task47; a conversation exported (counted by the
     *      server, export.php), task48; a learning flow started, ended early
     *      or completed (value: the flow, quiz or hints), feat15, task55;
     *      the link of a proactive hint followed for the first time (value:
     *      the occasion, counted by the server, open.php), feat16, task59;
     *      a suggested question chosen on the block card, feat19, task60.
     *      Anything not listed is discarded.
     */
    public const EVENTS = [
        'open', 'starter', 'source', 'style', 'action', 'followup', 'feedback', 'explain', 'export',
        'flowstart', 'flowabort', 'flowend', 'nudgeclick', 'cardquestion',
    ];

    /** @var string[] The learning flows counted per flow (feat15.AC09): the quiz (task55) and the hints (task56). */
    public const FLOWS = ['quiz', 'hints'];

    /** @var string[] The events counted per flow: started, ended early, completed. */
    public const FLOW_EVENTS = ['flowstart', 'flowabort', 'flowend'];

    /** @var int Longest stored value; matches the column. */
    private const VALUE_LENGTH = 32;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Count one action.
     *
     * @param string $event One of {@see self::EVENTS}; anything else is discarded.
     * @param int $courseid The course, 0 for the global chat.
     * @param int $blockinstanceid The block instance, 0 without one.
     * @param int $userid Who acted; stored only as the core's pseudonym.
     * @param string $value Optional short value (e.g. the answer style).
     * @return bool Whether a row was written.
     */
    public static function record(string $event, int $courseid, int $blockinstanceid, int $userid, string $value = ''): bool {
        global $DB;

        if (!in_array($event, self::EVENTS, true)) {
            return false;
        }
        $askerkey = pseudonym::for_user($userid);
        if ($askerkey === '') {
            return false;
        }
        // A short token, never free text: whatever does not fit the pattern
        // is dropped rather than stored.
        $value = clean_param($value, PARAM_ALPHANUMEXT);
        $value = \core_text::substr($value, 0, self::VALUE_LENGTH);

        $DB->insert_record(self::TABLE, (object) [
            'courseid' => max(0, $courseid),
            'blockinstanceid' => max(0, $blockinstanceid),
            'eventname' => $event,
            'eventvalue' => $value !== '' ? $value : null,
            'askerkey' => $askerkey,
            'daystart' => self::daystart(time()),
        ]);

        return true;
    }

    /**
     * Counts per action since a point in time.
     *
     * @param int $courseid The course; 0 counts every course and the global chat.
     * @param int $since Timestamp; rows of earlier days are left out.
     * @return array<string, int> Every action of {@see self::EVENTS}, 0 when none.
     */
    public static function counts(int $courseid, int $since): array {
        global $DB;

        [$where, $params] = self::scope($courseid, $since);
        $rows = $DB->get_records_sql(
            "SELECT eventname, COUNT(1) AS total
               FROM {" . self::TABLE . "}
              WHERE {$where}
           GROUP BY eventname",
            $params
        );
        $counts = array_fill_keys(self::EVENTS, 0);
        foreach ($rows as $row) {
            if (array_key_exists($row->eventname, $counts)) {
                $counts[$row->eventname] = (int) $row->total;
            }
        }

        return $counts;
    }

    /**
     * Start, early end and completion of each learning flow since a point in time (feat15.AC09).
     *
     * @param int $courseid The course; 0 counts every course and the global chat.
     * @param int $since Timestamp; rows of earlier days are left out.
     * @return array<string, array<string, int>> Flow => event => count, every
     *     flow of {@see self::FLOWS} and event of {@see self::FLOW_EVENTS}, 0 when none.
     */
    public static function flow_counts(int $courseid, int $since): array {
        global $DB;

        [$where, $params] = self::scope($courseid, $since);
        [$insql, $inparams] = $DB->get_in_or_equal(self::FLOW_EVENTS, SQL_PARAMS_NAMED, 'flowevent');
        $rows = $DB->get_recordset_sql(
            "SELECT eventname, eventvalue, COUNT(1) AS total
               FROM {" . self::TABLE . "}
              WHERE {$where} AND eventname {$insql}
           GROUP BY eventname, eventvalue",
            $params + $inparams
        );
        $counts = array_fill_keys(self::FLOWS, array_fill_keys(self::FLOW_EVENTS, 0));
        foreach ($rows as $row) {
            if (isset($counts[(string) $row->eventvalue][$row->eventname])) {
                $counts[(string) $row->eventvalue][$row->eventname] = (int) $row->total;
            }
        }
        $rows->close();

        return $counts;
    }

    /**
     * How many different persons acted since a point in time.
     *
     * @param int $courseid The course; 0 counts every course and the global chat.
     * @param int $since Timestamp.
     * @return int
     */
    public static function distinct_askers(int $courseid, int $since): int {
        global $DB;

        [$where, $params] = self::scope($courseid, $since);

        return (int) $DB->get_field_sql(
            "SELECT COUNT(DISTINCT askerkey) FROM {" . self::TABLE . "} WHERE {$where}",
            $params
        );
    }

    /**
     * The pseudonyms that acted since a point in time.
     *
     * For the metrics, which count persons across this table and the core's
     * turn log on the same key. Never shown anywhere.
     *
     * @param int $courseid The course; 0 counts every course and the global chat.
     * @param int $since Timestamp.
     * @return string[]
     */
    public static function askerkeys(int $courseid, int $since): array {
        global $DB;

        [$where, $params] = self::scope($courseid, $since);

        return array_values($DB->get_fieldset_sql(
            "SELECT DISTINCT askerkey FROM {" . self::TABLE . "} WHERE {$where}",
            $params
        ));
    }

    /**
     * Delete rows older than the core's turn retention.
     *
     * Same period as the turn log (q16), so metrics from both sources cover the
     * same time; 0 keeps everything, as in the core.
     *
     * @return int Rows removed.
     */
    public static function prune(): int {
        global $DB;

        $days = insights::retention_days();
        if ($days <= 0) {
            return 0;
        }
        $cutoff = self::daystart(time() - $days * DAYSECS);
        $count = $DB->count_records_select(self::TABLE, 'daystart < :cutoff', ['cutoff' => $cutoff]);
        if ($count > 0) {
            $DB->delete_records_select(self::TABLE, 'daystart < :cutoff', ['cutoff' => $cutoff]);
        }

        return $count;
    }

    /**
     * Midnight of a timestamp's day, server time.
     *
     * @param int $time Timestamp.
     * @return int
     */
    public static function daystart(int $time): int {
        return usergetmidnight($time, \core_date::get_server_timezone());
    }

    /**
     * WHERE clause for a course and period.
     *
     * @param int $courseid The course; 0 for all.
     * @param int $since Timestamp; compared by day.
     * @return array{0: string, 1: array}
     */
    private static function scope(int $courseid, int $since): array {
        $where = 'daystart >= :since';
        $params = ['since' => self::daystart($since)];
        if ($courseid > 0) {
            $where .= ' AND courseid = :courseid';
            $params['courseid'] = $courseid;
        }

        return [$where, $params];
    }
}
