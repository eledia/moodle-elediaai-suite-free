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
 * Occasion "Due soon" (task58, feat16.AC03, AC04).
 *
 * An assignment whose due date lies within the lead time and the person has
 * not submitted anything; a quiz that closes within the lead time and the
 * person has no finished attempt. Only visible activities the person can see
 * and work on (mod/assign:submit, mod/quiz:attempt), only active enrolments.
 * Group submissions count for every member of the group. User and group
 * overrides of the dates are not read in the pilot.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deadline_approaching implements occasion {
    /** @var string The id. */
    public const ID = 'deadline_approaching';

    /**
     * The id of the occasion.
     *
     * @return string
     */
    public function id(): string {
        return self::ID;
    }

    /**
     * Persons with an activity due within the lead time and nothing handed in.
     *
     * @param int $courseid The course.
     * @param int $since Not used: a due date lies ahead by definition.
     * @return candidate[]
     */
    public function detect(int $courseid, int $since): array {
        global $DB;

        $now = \core\di::get(\core\clock::class)->time();
        $until = $now + nudger::lead_days() * DAYSECS;
        $modinfo = get_fast_modinfo($courseid, -1);
        $candidates = [];

        $assigns = $DB->get_records_select(
            'assign',
            'course = :course AND duedate > :now AND duedate <= :until',
            ['course' => $courseid, 'now' => $now, 'until' => $until]
        );
        foreach ($assigns as $assign) {
            $cm = $modinfo->get_instances_of('assign')[$assign->id] ?? null;
            if (!$cm) {
                continue;
            }
            $done = $this->assign_submitted((int) $assign->id, !empty($assign->teamsubmission));
            $candidates = array_merge(
                $candidates,
                $this->for_activity($cm, 'mod/assign:submit', $done, (int) $assign->duedate)
            );
        }

        $quizzes = $DB->get_records_select(
            'quiz',
            'course = :course AND timeclose > :now AND timeclose <= :until',
            ['course' => $courseid, 'now' => $now, 'until' => $until]
        );
        foreach ($quizzes as $quiz) {
            $cm = $modinfo->get_instances_of('quiz')[$quiz->id] ?? null;
            if (!$cm) {
                continue;
            }
            $done = $DB->get_fieldset_select(
                'quiz_attempts',
                'DISTINCT userid',
                'quiz = :quiz AND state = :state AND preview = 0',
                ['quiz' => $quiz->id, 'state' => 'finished']
            );
            $candidates = array_merge(
                $candidates,
                $this->for_activity($cm, 'mod/quiz:attempt', array_map('intval', $done), (int) $quiz->timeclose)
            );
        }

        return $candidates;
    }

    /**
     * The question for the tutor: how to get started with the activity.
     *
     * @param int $courseid The course.
     * @param int $objectid The course module.
     * @return string
     */
    public function question(int $courseid, int $objectid): string {
        $cm = get_fast_modinfo($courseid, -1)->get_cms()[$objectid] ?? null;
        if (!$cm) {
            return '';
        }
        $name = nudger::plain($cm->name, \core\context\module::instance($cm->id));
        return get_string('nudge_deadline_approaching_question', 'block_elediaai_tutor', $name);
    }

    /**
     * Who submitted to an assignment, group submissions resolved to their members.
     *
     * @param int $assignid The assignment.
     * @param bool $team Whether it takes group submissions.
     * @return int[] User ids.
     */
    private function assign_submitted(int $assignid, bool $team): array {
        global $DB;

        $params = ['assign' => $assignid, 'status' => 'submitted'];
        $done = $DB->get_fieldset_select(
            'assign_submission',
            'DISTINCT userid',
            'assignment = :assign AND status = :status AND latest = 1 AND userid > 0',
            $params
        );
        if ($team) {
            $members = $DB->get_fieldset_sql(
                'SELECT DISTINCT gm.userid
                   FROM {assign_submission} s
                   JOIN {groups_members} gm ON gm.groupid = s.groupid
                  WHERE s.assignment = :assign AND s.status = :status AND s.latest = 1 AND s.userid = 0',
                $params
            );
            $done = array_merge($done, $members);
        }
        return array_map('intval', $done);
    }

    /**
     * The candidates of one activity: may work on it, can see it, not done.
     *
     * @param \cm_info $cm The activity.
     * @param string $capability The capability to work on it.
     * @param int[] $done Who has submitted or finished.
     * @param int $time The due date.
     * @return candidate[]
     */
    private function for_activity(\cm_info $cm, string $capability, array $done, int $time): array {
        if (!$cm->visible || $cm->deletioninprogress) {
            return [];
        }
        $context = \core\context\module::instance($cm->id);
        $users = get_enrolled_users($context, $capability, 0, 'u.id', null, 0, 0, true);
        $out = [];
        foreach ($users as $user) {
            $userid = (int) $user->id;
            if (in_array($userid, $done, true) || !info_module::is_user_visible($cm, $userid, false)) {
                continue;
            }
            $out[] = new candidate($userid, (int) $cm->id, [
                'name' => nudger::plain($cm->name, $context),
                'url' => $cm->url ? $cm->url->out(false) : '',
                'time' => $time,
            ]);
        }
        return $out;
    }
}
