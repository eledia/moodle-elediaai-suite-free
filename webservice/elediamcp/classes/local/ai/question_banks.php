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

namespace webservice_elediamcp\local\ai;

use context_course;
use core_question\local\bank\question_bank_helper;
use webservice_elediamcp\local\security;

/**
 * The question banks a person may search and use for the question tools (#246).
 *
 * Which banks count depends on the site setting security::questions_scope(); the
 * Moodle question capabilities are checked on every bank in either case, so the
 * setting never widens what a person may see.
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class question_banks {
    /** @var string Capability that unlocks the question tools in a course. */
    public const TOOL_CAPABILITY = 'webservice/elediamcp:usequestiontools';

    /**
     * Require the question tool capability in the course.
     *
     * @param int $courseid Course id.
     * @param int $userid User id.
     * @return void
     */
    public static function require_tool_capability(int $courseid, int $userid): void {
        require_capability(self::TOOL_CAPABILITY, context_course::instance($courseid), $userid);
    }

    /**
     * The question banks a person may view for a course, with their categories.
     *
     * @param int $courseid Target course.
     * @param int $userid User id.
     * @return array<int, array{cmid: int, name: string, course_id: int, contextid: int, categories: array}>
     *     Keyed by context id. cmid is 0 for the course context of Moodle 4.5.
     */
    public static function viewable(int $courseid, int $userid): array {
        global $DB;

        $banks = [];
        $incourse = security::questions_scope() === security::QUESTIONS_SCOPE_ALL ? [] : [$courseid];

        if (method_exists(question_bank_helper::class, 'get_activity_instances_with_shareable_questions')) {
            foreach (question_bank_helper::get_activity_instances_with_shareable_questions($incourse, [], [], true) as $bank) {
                $context = $bank->cminfo->context;
                if (!self::may_view($context, $userid)) {
                    continue;
                }
                $categories = [];
                foreach ($bank->questioncategories as $category) {
                    $categories[(int) $category->id] = [
                        'id' => (int) $category->id,
                        'name' => format_string($category->name, true, ['context' => $context]),
                    ];
                }
                $banks[(int) $context->id] = [
                    'cmid' => (int) $bank->cminfo->id,
                    'name' => (string) $bank->get_formatted()->name,
                    'course_id' => (int) $bank->cminfo->course,
                    'contextid' => (int) $context->id,
                    'categories' => $categories,
                ];
            }
            return $banks;
        }

        // Moodle 4.5: questions live in the contexts of the course (and above), not in bank modules.
        $context = context_course::instance($courseid);
        if (self::may_view($context, $userid)) {
            $categories = [];
            $records = $DB->get_records_select(
                'question_categories',
                'contextid = :c AND parent <> 0',
                ['c' => $context->id],
                'name'
            );
            foreach ($records as $record) {
                $categories[(int) $record->id] = [
                    'id' => (int) $record->id,
                    'name' => format_string($record->name, true, ['context' => $context]),
                ];
            }
            $banks[(int) $context->id] = [
                'cmid' => 0,
                'name' => format_string(get_course($courseid)->shortname, true, ['context' => $context]),
                'course_id' => $courseid,
                'contextid' => (int) $context->id,
                'categories' => $categories,
            ];
        }
        return $banks;
    }

    /**
     * Whether the person may view questions in a context.
     *
     * @param \context $context Bank context (module or course).
     * @param int $userid User id.
     * @return bool
     */
    public static function may_view(\context $context, int $userid): bool {
        return has_capability('moodle/question:viewall', $context, $userid)
            || has_capability('moodle/question:viewmine', $context, $userid);
    }

    /**
     * Whether the person may view every question in a context, not only their own.
     *
     * @param \context $context Bank context.
     * @param int $userid User id.
     * @return bool
     */
    public static function may_view_all(\context $context, int $userid): bool {
        return has_capability('moodle/question:viewall', $context, $userid);
    }

    /**
     * Whether the person may add a question to a quiz, given the context of the question.
     *
     * @param \context $context Context of the question's bank.
     * @param int $userid User id.
     * @param int $ownerid Id of the user who created the question.
     * @return bool
     */
    public static function may_use(\context $context, int $userid, int $ownerid): bool {
        return has_capability('moodle/question:useall', $context, $userid)
            || ($ownerid === $userid && has_capability('moodle/question:usemine', $context, $userid));
    }

    /**
     * Categories of a bank selected by id, with all their subcategories.
     *
     * @param int $categoryid Category id.
     * @return int[] The category and its descendants.
     */
    public static function with_descendants(int $categoryid): array {
        global $DB;
        $ids = [$categoryid];
        $queue = [$categoryid];
        while ($queue) {
            [$sql, $params] = $DB->get_in_or_equal($queue, SQL_PARAMS_NAMED);
            $queue = [];
            foreach ($DB->get_fieldset_select('question_categories', 'id', 'parent ' . $sql, $params) as $child) {
                if (!in_array((int) $child, $ids, true)) {
                    $ids[] = (int) $child;
                    $queue[] = (int) $child;
                }
            }
        }
        return $ids;
    }
}
