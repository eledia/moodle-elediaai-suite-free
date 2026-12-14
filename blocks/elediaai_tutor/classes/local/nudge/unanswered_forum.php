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

use core_availability\info_module;

/**
 * Occasion "Forum question unanswered" (task58, feat16.AC05).
 *
 * A discussion the person started at least 48 hours ago in which nobody
 * else has posted. Announcement forums do not count; the forum must be
 * visible to the person and the enrolment active.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unanswered_forum implements occasion {
    /** @var string The id. */
    public const ID = 'unanswered_forum';

    /** @var int How long a question waits before it counts as unanswered (feat16). */
    public const WAIT = 48 * HOURSECS;

    /**
     * The id of the occasion.
     *
     * @return string
     */
    public function id(): string {
        return self::ID;
    }

    /**
     * Persons whose own discussion has had no reply from anybody else for 48 hours.
     *
     * @param int $courseid The course.
     * @param int $since Discussions started before this time are left out.
     * @return candidate[]
     */
    public function detect(int $courseid, int $since): array {
        global $DB;

        $now = \core\di::get(\core\clock::class)->time();
        $rows = $DB->get_records_sql(
            "SELECT d.id, d.name, d.forum, p.userid
               FROM {forum_discussions} d
               JOIN {forum_posts} p ON p.id = d.firstpost
               JOIN {forum} f ON f.id = d.forum
              WHERE d.course = :course
                AND f.type <> :news
                AND p.userid > 0
                AND p.deleted = 0
                AND p.created >= :since
                AND p.created <= :cutoff
                AND NOT EXISTS (
                    SELECT 1
                      FROM {forum_posts} r
                     WHERE r.discussion = d.id
                       AND r.userid <> p.userid
                       AND r.deleted = 0
                )
           ORDER BY d.id",
            ['course' => $courseid, 'news' => 'news', 'since' => $since, 'cutoff' => $now - self::WAIT]
        );
        if (!$rows) {
            return [];
        }
        $modinfo = get_fast_modinfo($courseid, -1);
        $forums = $modinfo->get_instances_of('forum');
        $context = \core\context\course::instance($courseid);
        $out = [];
        foreach ($rows as $row) {
            $cm = $forums[$row->forum] ?? null;
            $userid = (int) $row->userid;
            if (!$cm || !$cm->visible || !is_enrolled($context, $userid, '', true)) {
                continue;
            }
            if (!info_module::is_user_visible($cm, $userid, false)) {
                continue;
            }
            $out[] = new candidate($userid, (int) $row->id, [
                'name' => nudger::plain($row->name, \core\context\module::instance($cm->id)),
                'url' => (new \moodle_url('/mod/forum/discuss.php', ['d' => $row->id]))->out(false),
            ]);
        }
        return $out;
    }

    /**
     * The question for the tutor: help with the forum question.
     *
     * @param int $courseid The course.
     * @param int $objectid The discussion.
     * @return string
     */
    public function question(int $courseid, int $objectid): string {
        global $DB;

        $name = $DB->get_field('forum_discussions', 'name', ['id' => $objectid, 'course' => $courseid]);
        if ($name === false) {
            return '';
        }
        return get_string(
            'nudge_unanswered_forum_question',
            'block_elediaai_tutor',
            nudger::plain($name, \core\context\course::instance($courseid))
        );
    }
}
