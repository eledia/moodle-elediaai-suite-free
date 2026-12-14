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

namespace block_elediaai_tutor\local\nudge;

use block_elediaai_tutor\local\registry;
use block_elediaai_tutor\local\security;
use block_elediaai_tutor\local\suite_switch;
use core\context\block;
use core\context\course;
use stdClass;

/**
 * The voluntary pilot of proactive hints (task58, feat16).
 *
 * Off site-wide by default (`nudgepilot`); with the pilot on, teachers switch
 * it on per tutor instance (registry key `nudging`, off by default). The
 * scheduled task {@see \block_elediaai_tutor\task\send_nudges} calls
 * {@see self::run()} every hour; it only acts on working days within the
 * sending window. For every course with a switched-on instance each occasion
 * ({@see self::occasions()}) names its candidates, then the limits apply:
 * the same occasion never twice, at most `nudgeweeklycap` hints per person
 * over all courses and at most one per course and occasion within seven days,
 * and nobody who turned the hints off in the notification preferences. The
 * text comes from language strings in the person's language -- no AI, nothing
 * from a conversation --, goes out through message_send() (which honours the
 * preferences per channel), is logged without text and fires `nudge_sent`.
 *
 * The current time always comes from \core\clock.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class nudger {
    /** @var string The log. */
    public const TABLE = 'block_elediaai_tutor_nudgelog';

    /** @var string The message provider (db/messages.php). */
    public const PROVIDER = 'nudge';

    /** @var string Registry key of the switch per instance. */
    public const INSTANCE_KEY = 'nudging';

    /** @var string Site setting: the pilot on or off. */
    public const CONFIG_PILOT = 'nudgepilot';

    /** @var int Default lead time for due dates, in days. */
    public const DEFAULT_LEAD_DAYS = 2;

    /** @var int Default hints per person and week over all courses. */
    public const DEFAULT_WEEKLY_CAP = 3;

    /** @var int Default first hour of the sending window, server time. */
    public const DEFAULT_WINDOW_START = 8;

    /** @var int Default hour the sending window ends, server time (exclusive). */
    public const DEFAULT_WINDOW_END = 18;

    /** @var int How far back occasions look for their objects, in days. */
    public const LOOKBACK_DAYS = 14;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The occasions of the pilot, by id.
     *
     * @return array<string, occasion>
     */
    public static function occasions(): array {
        $out = [];
        foreach ([new deadline_approaching(), new unanswered_forum()] as $occasion) {
            $out[$occasion->id()] = $occasion;
        }
        return $out;
    }

    /**
     * Whether the pilot is on site-wide.
     *
     * @return bool
     */
    public static function pilot_on(): bool {
        return (int) get_config('block_elediaai_tutor', self::CONFIG_PILOT) === 1;
    }

    /**
     * The lead time for due dates, 1 to 7 days.
     *
     * @return int
     */
    public static function lead_days(): int {
        return self::setting('nudgeleaddays', self::DEFAULT_LEAD_DAYS, 1, 7);
    }

    /**
     * Hints per person and week over all courses.
     *
     * @return int
     */
    public static function weekly_cap(): int {
        return self::setting('nudgeweeklycap', self::DEFAULT_WEEKLY_CAP, 0, 7);
    }

    /**
     * Whether a point in time lies within the sending window: a working day, start <= hour < end, server time.
     *
     * @param int $time Timestamp.
     * @return bool
     */
    public static function in_window(int $time): bool {
        $local = (new \DateTimeImmutable('@' . $time))->setTimezone(\core_date::get_server_timezone_object());
        if ((int) $local->format('N') > 5) {
            return false;
        }
        $hour = (int) $local->format('G');
        $start = self::setting('nudgewindowstart', self::DEFAULT_WINDOW_START, 0, 23);
        $end = self::setting('nudgewindowend', self::DEFAULT_WINDOW_END, 1, 24);
        return $hour >= $start && $hour < $end;
    }

    /**
     * Whether an instance's configuration has the pilot switched on (with the pilot on and the key offered).
     *
     * @param stdClass|null $config The instance configuration.
     * @return bool
     */
    public static function instance_on(?stdClass $config): bool {
        return $config !== null
            && registry::is_available(self::INSTANCE_KEY)
            && registry::is_exposed(self::INSTANCE_KEY)
            && (int) ($config->{self::INSTANCE_KEY} ?? 0) === 1;
    }

    /**
     * Send the hints that are due now.
     *
     * @return int Hints sent.
     */
    public static function run(): int {
        if (!self::pilot_on() || suite_switch::is_off() || !security::course_chat_enabled()) {
            return 0;
        }
        $now = \core\di::get(\core\clock::class)->time();
        if (!self::in_window($now)) {
            return 0;
        }
        $sent = 0;
        $since = $now - self::LOOKBACK_DAYS * DAYSECS;
        foreach (self::instances() as $courseid => $blockinstanceid) {
            $course = get_course($courseid);
            foreach (self::occasions() as $occasion) {
                foreach ($occasion->detect($courseid, $since) as $candidate) {
                    if (self::allowed($candidate, $courseid, $blockinstanceid, $occasion->id(), $now)) {
                        $sent += (int) self::send($candidate, $course, $blockinstanceid, $occasion->id(), $now);
                    }
                }
            }
        }
        return $sent;
    }

    /**
     * The link of a hint: into the tutor, with the question put into the field (task59).
     *
     * @param int $logid The log entry.
     * @return \moodle_url
     */
    public static function link(int $logid): \moodle_url {
        return new \moodle_url('/blocks/elediaai_tutor/open.php', ['nudge' => $logid]);
    }

    /**
     * Whether a person has not turned the hints off in their notification preferences.
     *
     * message_send() honours the channels itself; this keeps a person who
     * turned off every channel out of the log, the limits and the counts.
     *
     * @param int $userid The person.
     * @return bool
     */
    public static function wanted(int $userid): bool {
        $name = 'message_provider_block_elediaai_tutor_' . self::PROVIDER . '_enabled';
        return get_user_preferences($name, null, $userid) !== 'none';
    }

    /**
     * Text of a name for a plain text message and an input field: filtered, without markup, not escaped.
     *
     * @param string $raw The stored name.
     * @param \context $context Its context.
     * @return string
     */
    public static function plain(string $raw, \context $context): string {
        $text = format_string($raw, true, ['context' => $context, 'escape' => false]);
        return trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Delete a person's log (privacy, deletion of one's own tutor data).
     *
     * @param int $userid The person.
     * @return int Rows removed.
     */
    public static function delete_for_user(int $userid): int {
        global $DB;
        $count = $DB->count_records(self::TABLE, ['userid' => $userid]);
        if ($count > 0) {
            $DB->delete_records(self::TABLE, ['userid' => $userid]);
        }
        return $count;
    }

    /**
     * Hints sent and links followed per occasion in a course since a point in time, without names (task59, feat16.AC09).
     *
     * @param int $courseid The course.
     * @param int $since Timestamp.
     * @return \stdClass persons (different recipients), total (hints), occasions
     *     (occasion id => {sent, clicked}, every occasion of {@see self::occasions()}).
     */
    public static function counts(int $courseid, int $since): \stdClass {
        global $DB;

        $params = ['courseid' => $courseid, 'since' => $since];
        $where = 'courseid = :courseid AND timecreated >= :since';
        $out = (object) [
            'persons' => (int) $DB->get_field_sql(
                'SELECT COUNT(DISTINCT userid) FROM {' . self::TABLE . '} WHERE ' . $where,
                $params
            ),
            'total' => 0,
            'occasions' => [],
        ];
        foreach (array_keys(self::occasions()) as $id) {
            $out->occasions[$id] = (object) ['sent' => 0, 'clicked' => 0];
        }
        $rows = $DB->get_records_sql(
            'SELECT occasion, COUNT(1) AS sent, SUM(clicked) AS clicked
               FROM {' . self::TABLE . '}
              WHERE ' . $where . '
           GROUP BY occasion',
            $params
        );
        foreach ($rows as $row) {
            if (isset($out->occasions[$row->occasion])) {
                $out->occasions[$row->occasion]->sent = (int) $row->sent;
                $out->occasions[$row->occasion]->clicked = (int) $row->clicked;
                $out->total += (int) $row->sent;
            }
        }
        return $out;
    }

    /**
     * Follow the link of a hint: mark it clicked once and return the question for the tutor (task59).
     *
     * Only the recipient may follow it. The question is rebuilt from the
     * occasion in the current language; '' when the object is gone.
     *
     * @param int $logid The log entry.
     * @param int $userid Who follows the link.
     * @return \stdClass|null The log entry with `question`, null when it is not theirs.
     */
    public static function follow(int $logid, int $userid): ?\stdClass {
        global $DB;

        $log = $DB->get_record(self::TABLE, ['id' => $logid]);
        if (!$log || (int) $log->userid !== $userid) {
            return null;
        }
        if (!(int) $log->clicked) {
            $DB->set_field(self::TABLE, 'clicked', 1, ['id' => $log->id]);
            \block_elediaai_tutor\local\usage_meter::record(
                'nudgeclick',
                (int) $log->courseid,
                (int) $log->blockinstanceid,
                $userid,
                (string) $log->occasion
            );
        }
        $occasion = self::occasions()[$log->occasion] ?? null;
        $log->question = $occasion ? $occasion->question((int) $log->courseid, (int) $log->objectid) : '';
        return $log;
    }

    /**
     * The courses with a switched-on instance: course id => the first such block instance.
     *
     * @return array<int, int>
     */
    private static function instances(): array {
        global $DB;

        $rows = $DB->get_records_sql(
            'SELECT bi.id, bi.configdata, ctx.instanceid AS courseid
               FROM {block_instances} bi
               JOIN {context} ctx ON ctx.id = bi.parentcontextid AND ctx.contextlevel = :level
              WHERE bi.blockname = :blockname AND ctx.instanceid <> :siteid
           ORDER BY ctx.instanceid, bi.id',
            ['level' => CONTEXT_COURSE, 'blockname' => 'elediaai_tutor', 'siteid' => SITEID]
        );
        $out = [];
        foreach ($rows as $row) {
            $courseid = (int) $row->courseid;
            if (isset($out[$courseid])) {
                continue;
            }
            $config = $row->configdata ? unserialize_object(base64_decode($row->configdata)) : null;
            if (self::instance_on(is_object($config) ? $config : null)) {
                $out[$courseid] = (int) $row->id;
            }
        }
        return $out;
    }

    /**
     * The filters before a hint: the person, the tutor, the preferences and the limits.
     *
     * @param candidate $candidate The candidate.
     * @param int $courseid The course.
     * @param int $blockinstanceid The instance the link leads to.
     * @param string $occasion The occasion.
     * @param int $now The current time.
     * @return bool
     */
    private static function allowed(candidate $candidate, int $courseid, int $blockinstanceid, string $occasion, int $now): bool {
        global $DB;

        $userid = $candidate->userid;
        $week = $now - WEEKSECS;
        $same = ['userid' => $userid, 'courseid' => $courseid, 'occasion' => $occasion];
        // The same occasion never twice.
        if ($DB->record_exists(self::TABLE, $same + ['objectid' => $candidate->objectid])) {
            return false;
        }
        // At most one per course and occasion within seven days.
        $where = 'userid = :userid AND courseid = :courseid AND occasion = :occasion AND timecreated > :week';
        if ($DB->record_exists_select(self::TABLE, $where, $same + ['week' => $week])) {
            return false;
        }
        // At most the weekly limit per person over all courses.
        $thisweek = $DB->count_records_select(
            self::TABLE,
            'userid = :userid AND timecreated > :week',
            ['userid' => $userid, 'week' => $week]
        );
        if ($thisweek >= self::weekly_cap()) {
            return false;
        }
        $user = \core_user::get_user($userid);
        if (!$user || $user->deleted || $user->suspended || !\core_user::is_real_user($userid)) {
            return false;
        }
        if (!self::wanted($userid)) {
            return false;
        }
        return has_capability('block/elediaai_tutor:use', block::instance($blockinstanceid), $userid);
    }

    /**
     * Log, send and record one hint.
     *
     * @param candidate $candidate The candidate.
     * @param stdClass $course The course.
     * @param int $blockinstanceid The instance the link leads to.
     * @param string $occasion The occasion.
     * @param int $now The current time.
     * @return bool Whether it was sent.
     */
    private static function send(candidate $candidate, stdClass $course, int $blockinstanceid, string $occasion, int $now): bool {
        global $DB;

        $logid = (int) $DB->insert_record(self::TABLE, (object) [
            'userid' => $candidate->userid,
            'courseid' => (int) $course->id,
            'blockinstanceid' => $blockinstanceid,
            'occasion' => $occasion,
            'objectid' => $candidate->objectid,
            'timecreated' => $now,
            'clicked' => 0,
        ]);
        $user = \core_user::get_user($candidate->userid);
        $message = self::message($user, $course, $occasion, $candidate, self::link($logid));
        if (!message_send($message)) {
            $DB->delete_records(self::TABLE, ['id' => $logid]);
            return false;
        }
        \block_elediaai_tutor\event\nudge_sent::create([
            'context' => course::instance((int) $course->id),
            'objectid' => $logid,
            'userid' => 0,
            'relateduserid' => $candidate->userid,
            'other' => ['occasion' => $occasion, 'blockinstanceid' => $blockinstanceid],
        ])->trigger();
        return true;
    }

    /**
     * The message of a hint, from the language strings in the person's language.
     *
     * @param stdClass $user The person.
     * @param stdClass $course The course.
     * @param string $occasion The occasion.
     * @param candidate $candidate The candidate.
     * @param \moodle_url $link The link into the tutor.
     * @return \core\message\message
     */
    public static function message(
        stdClass $user,
        stdClass $course,
        string $occasion,
        candidate $candidate,
        \moodle_url $link
    ): \core\message\message {
        $previous = force_current_language((string) ($user->lang ?? ''));
        try {
            $component = 'block_elediaai_tutor';
            $a = (object) [
                'name' => (string) ($candidate->params['name'] ?? ''),
                'course' => self::plain((string) $course->fullname, course::instance((int) $course->id)),
                'date' => isset($candidate->params['time'])
                    ? userdate((int) $candidate->params['time'], get_string('strftimedatetime', 'langconfig'), $user->timezone)
                    : '',
            ];
            $subject = get_string('nudge_' . $occasion . '_subject', $component, $a);
            $body = get_string('nudge_' . $occasion . '_body', $component, $a);
            $asklabel = get_string('nudge_ask', $component);
            $openlabel = get_string('nudge_open_' . $occasion, $component);
            $footer = get_string('nudge_footer', $component, get_string('messageprovider:' . self::PROVIDER, $component));
            $prefslabel = get_string('nudge_preferences', $component);
            $prefs = (new \moodle_url('/message/notificationpreferences.php'))->out(false);
        } finally {
            force_current_language($previous);
        }
        $url = (string) ($candidate->params['url'] ?? '');
        $tutor = $link->out(false);

        $text = $body . "\n\n" . $asklabel . ': ' . $tutor . "\n";
        if ($url !== '') {
            $text .= $openlabel . ': ' . $url . "\n";
        }
        $text .= "\n" . $footer . "\n" . $prefslabel . ': ' . $prefs;

        $links = [\html_writer::link($tutor, s($asklabel))];
        if ($url !== '') {
            $links[] = \html_writer::link($url, s($openlabel));
        }
        $html = \html_writer::tag('p', s($body))
            . \html_writer::tag('p', implode(' · ', $links))
            . \html_writer::tag('p', s($footer) . ' ' . \html_writer::link($prefs, s($prefslabel)));

        $message = new \core\message\message();
        $message->component = $component;
        $message->name = self::PROVIDER;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $subject;
        $message->fullmessage = $text;
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = $html;
        $message->smallmessage = $subject;
        $message->notification = 1;
        $message->contexturl = $tutor;
        $message->contexturlname = $asklabel;
        $message->courseid = (int) $course->id;
        return $message;
    }

    /**
     * A whole-number site setting within bounds, the default when unset.
     *
     * @param string $name The setting.
     * @param int $default Its default.
     * @param int $min Lowest value.
     * @param int $max Highest value.
     * @return int
     */
    private static function setting(string $name, int $default, int $min, int $max): int {
        $value = get_config('block_elediaai_tutor', $name);
        if ($value === false || $value === '' || !is_numeric($value)) {
            return $default;
        }
        return max($min, min($max, (int) $value));
    }
}
