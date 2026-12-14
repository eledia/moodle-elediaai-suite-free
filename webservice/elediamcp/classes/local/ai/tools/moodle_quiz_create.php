<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace webservice_elediamcp\local\ai\tools;

use context_course;
use moodle_url;
use stdClass;
use Throwable;
use webservice_elediamcp\local\ai\ai_tool;
use webservice_elediamcp\local\ai\question_banks;
use webservice_elediamcp\local\ai\tool_exception;

/**
 * Teacher and manager tool: create a quiz from existing questions (#246).
 *
 * One tool, two steps like the other write tools: without confirm it shows what would be
 * created, with confirm=true it creates the quiz and adds the questions in one go. If adding
 * a question fails, the new quiz is removed again, so there is never a half-built quiz.
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class moodle_quiz_create implements ai_tool {
    /** @var int Most questions in one quiz created by this tool. */
    private const MAX_QUESTIONS = 100;

    /** @var string[] Behaviours the tool accepts. */
    private const BEHAVIOURS = ['deferredfeedback', 'immediatefeedback', 'interactive', 'adaptive'];

    /**
     * Return the MCP tool name.
     *
     * @return string
     */
    public static function name(): string {
        return 'moodle_quiz_create';
    }

    /**
     * Return the human-readable tool title.
     *
     * @return string
     */
    public static function title(): string {
        return 'Create a quiz from existing questions';
    }

    /**
     * Return the tool description shown to MCP clients.
     *
     * @return string
     */
    public static function description(): string {
        return 'For teachers and managers: creates a quiz in a course section and fills it with EXISTING questions '
            . 'whose ids come from moodle_questions_search. It does not generate questions (use moodle_generate_questions '
            . 'for that) and it is not one of the personal practice quizzes for learners (moodle_selfstudy_*) nor for '
            . 'taking quizzes (moodle_quiz_*). The first call returns a preview with course, section, quiz name and '
            . 'the questions; call again with confirm=true to create. Questions you may not use are refused with the reason.';
    }

    /**
     * Return the input schema.
     *
     * @return array<string, mixed>
     */
    public static function input_schema(): array {
        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['course_id', 'name', 'question_ids'],
            'properties' => [
                'course_id' => ['type' => 'integer', 'minimum' => 1],
                'section' => [
                    'type' => 'integer',
                    'minimum' => 0,
                    'default' => 0,
                    'description' => 'Section number, 0 is the top section.',
                ],
                'name' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 255],
                'intro' => ['type' => 'string', 'description' => 'Description shown with the quiz (HTML allowed).'],
                'question_ids' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => self::MAX_QUESTIONS,
                    'items' => ['type' => 'integer', 'minimum' => 1],
                    'description' => 'Question ids from moodle_questions_search, in the order they should appear.',
                ],
                'points' => [
                    'type' => 'array',
                    'items' => ['type' => 'number', 'minimum' => 0],
                    'description' => 'Optional points per question, same length and order as question_ids. '
                        . 'Default is the default mark of each question.',
                ],
                'attempts' => ['type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => '0 means unlimited attempts.'],
                'behaviour' => [
                    'type' => 'string',
                    'enum' => self::BEHAVIOURS,
                    'default' => 'deferredfeedback',
                    'description' => 'How questions behave. immediatefeedback or interactive show feedback '
                        . 'right after each answer.',
                ],
                'questions_per_page' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 50, 'default' => 1],
                'shuffle_answers' => ['type' => 'boolean', 'default' => true],
                'time_limit_minutes' => ['type' => 'integer', 'minimum' => 0, 'maximum' => 1440, 'default' => 0],
                'visible' => ['type' => 'boolean', 'default' => true],
                'confirm' => ['type' => 'boolean', 'default' => false, 'description' => 'Must be true to create the quiz.'],
            ],
        ];
    }

    /**
     * Return the output schema.
     *
     * @return array<string, mixed>
     */
    public static function output_schema(): array {
        return [
            'type' => 'object',
            'required' => ['created', 'requires_confirmation', 'summary'],
            'properties' => [
                'created' => ['type' => 'boolean'],
                'requires_confirmation' => ['type' => 'boolean'],
                'quiz' => ['type' => ['object', 'null']],
                'preview' => [
                    'type' => 'object',
                    'properties' => [
                        'course_id' => ['type' => 'integer'],
                        'course_fullname' => ['type' => 'string'],
                        'section' => ['type' => 'integer'],
                        'section_name' => ['type' => 'string'],
                        'name' => ['type' => 'string'],
                        'visible' => ['type' => 'boolean'],
                        'question_count' => ['type' => 'integer'],
                        'total_points' => ['type' => 'number'],
                        'questions' => ['type' => 'array', 'items' => ['type' => 'object']],
                        'card_summary' => card_summary::schema(),
                    ],
                ],
                'summary' => ['type' => 'string'],
            ],
        ];
    }

    /**
     * Return MCP tool annotations.
     *
     * @return array<string, mixed>
     */
    public static function annotations(): array {
        return [
            'title' => self::title(),
            'readOnlyHint' => false,
            'destructiveHint' => false,
            'idempotentHint' => false,
            'openWorldHint' => false,
        ];
    }

    /**
     * Execute the tool.
     *
     * @param array<string, mixed> $arguments Tool arguments.
     * @param stdClass $user Authenticated Moodle user.
     * @return array<string, mixed>
     */
    public static function execute(array $arguments, stdClass $user): array {
        global $CFG, $DB, $PAGE;

        $courseid = (int) ($arguments['course_id'] ?? 0);
        if ($courseid <= 0 || $courseid === (int) SITEID || !$DB->record_exists('course', ['id' => $courseid])) {
            throw new tool_exception('course_id of a course is required.');
        }
        $course = get_course($courseid);
        $coursecontext = context_course::instance($courseid);
        question_banks::require_tool_capability($courseid, (int) $user->id);
        require_capability('moodle/course:manageactivities', $coursecontext, $user->id);
        require_capability('mod/quiz:addinstance', $coursecontext, $user->id);

        $module = $DB->get_record('modules', ['name' => 'quiz']);
        if ($module === false || empty($module->visible)) {
            throw new tool_exception('The quiz module is disabled on this site.');
        }

        $section = max(0, (int) ($arguments['section'] ?? 0));
        $modinfo = get_fast_modinfo($course);
        $sectioninfo = $modinfo->get_section_info($section);
        if ($sectioninfo === null) {
            $maxsection = count($modinfo->get_section_info_all()) - 1;
            throw new tool_exception(
                'Section ' . $section . ' does not exist in this course. Valid sections: 0..' . $maxsection . '.',
                ['section' => $section, 'max_section' => $maxsection]
            );
        }

        $name = trim((string) ($arguments['name'] ?? ''));
        if ($name === '') {
            throw new tool_exception('name is required.');
        }
        $questions = self::check_questions($arguments, $courseid, $user);

        $visible = array_key_exists('visible', $arguments) ? (bool) $arguments['visible'] : true;
        $total = array_sum(array_column($questions, 'points'));
        $preview = [
            'course_id' => $courseid,
            'course_fullname' => format_string($course->fullname, true, ['context' => $coursecontext]),
            'section' => $section,
            'section_name' => get_section_name($course, $sectioninfo),
            'name' => $name,
            'visible' => $visible,
            'question_count' => count($questions),
            'total_points' => $total,
            'questions' => array_map(static fn(array $q): array => [
                'id' => $q['id'],
                'name' => $q['name'],
                'type' => $q['type'],
                'points' => $q['points'],
            ], $questions),
        ];

        if (empty($arguments['confirm'])) {
            return [
                'created' => false,
                'requires_confirmation' => true,
                'quiz' => null,
                'preview' => $preview + card_summary::only('cardsummary_quiz_create', (object) [
                    'name' => $name,
                    'count' => count($questions),
                    'course' => $preview['course_fullname'],
                    'section' => $preview['section_name'],
                ]),
                'summary' => 'Ready to create quiz "' . $name . '" with ' . count($questions) . ' question(s) in section '
                    . $section . ' of ' . $preview['course_fullname'] . '. Call again with confirm=true to create.',
            ];
        }

        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $PAGE->set_context($coursecontext);
        $moduleinfo = self::build_moduleinfo($arguments, $course, $section, $name, $visible);

        try {
            $created = create_module($moduleinfo);
        } catch (Throwable $ex) {
            throw new tool_exception('Quiz creation failed: ' . $ex->getMessage(), $preview);
        }
        $cmid = (int) $created->coursemodule;

        try {
            $quiz = $DB->get_record('quiz', ['id' => (int) $created->instance], '*', MUST_EXIST);
            $quiz->cmid = $cmid;
            foreach ($questions as $question) {
                if (quiz_add_quiz_question($question['id'], $quiz, 0, $question['points']) === false) {
                    throw new \moodle_exception('Question ' . $question['id'] . ' is already in the quiz.');
                }
            }
            \mod_quiz\quiz_settings::create((int) $quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        } catch (Throwable $ex) {
            // Never leave a half-built quiz behind.
            try {
                // The function course_delete_module() is deprecated since Moodle 5.2; older versions have no cmactions::delete().
                if (method_exists(\core_courseformat\local\cmactions::class, 'delete')) {
                    \core_courseformat\formatactions::cm((int) $course->id)->delete($cmid);
                } else {
                    course_delete_module($cmid);
                }
            } catch (Throwable $cleanup) {
                debugging('moodle_quiz_create could not remove the quiz again: ' . $cleanup->getMessage(), DEBUG_DEVELOPER);
            }
            throw new tool_exception('Adding the questions failed, no quiz was created: ' . $ex->getMessage(), $preview);
        }

        $url = (new moodle_url('/mod/quiz/view.php', ['id' => $cmid]))->out(false);
        return [
            'created' => true,
            'requires_confirmation' => false,
            'quiz' => [
                'cmid' => $cmid,
                'instance_id' => (int) $created->instance,
                'name' => $name,
                'course_id' => $courseid,
                'section' => $section,
                'visible' => $visible,
                'question_count' => count($questions),
                'total_points' => (float) $DB->get_field('quiz', 'sumgrades', ['id' => (int) $created->instance]),
                'url' => $url,
            ],
            'preview' => $preview,
            'summary' => 'Created quiz "' . $name . '" with ' . count($questions) . ' question(s) in section ' . $section
                . ' of ' . $preview['course_fullname'] . '. Link: ' . $url . ' - share this link with the user.',
        ];
    }

    /**
     * Check the question ids: every question must exist, be ready, lie in a bank the person may use, and appear once.
     *
     * @param array<string, mixed> $arguments Tool arguments.
     * @param int $courseid Target course.
     * @param stdClass $user User.
     * @return array<int, array{id: int, name: string, type: string, points: float}> In the order given.
     */
    private static function check_questions(array $arguments, int $courseid, stdClass $user): array {
        global $DB;

        $ids = $arguments['question_ids'] ?? null;
        if (!is_array($ids) || $ids === []) {
            throw new tool_exception('question_ids is required: ids from moodle_questions_search.');
        }
        if (count($ids) > self::MAX_QUESTIONS) {
            throw new tool_exception('At most ' . self::MAX_QUESTIONS . ' questions per quiz.');
        }
        $ids = array_map('intval', array_values($ids));
        if (count(array_unique($ids)) !== count($ids)) {
            throw new tool_exception('question_ids contains a question more than once.');
        }
        $points = $arguments['points'] ?? null;
        if ($points !== null && (!is_array($points) || count($points) !== count($ids))) {
            throw new tool_exception('points must have the same length as question_ids.');
        }

        $banks = question_banks::viewable($courseid, (int) $user->id);
        $result = [];
        $problems = [];
        $entries = [];
        foreach ($ids as $position => $id) {
            $row = $DB->get_record_sql(
                "SELECT q.id, q.name, q.qtype, q.defaultmark, qbe.id AS entryid, qbe.ownerid, qc.contextid
                   FROM {question} q
                   JOIN {question_versions} qv ON qv.questionid = q.id
                   JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                   JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                  WHERE q.id = :id",
                ['id' => $id]
            );
            if ($row === false) {
                $problems[] = ['id' => $id, 'reason' => 'not found'];
                continue;
            }
            if ($row->qtype === 'random') {
                $problems[] = ['id' => $id, 'reason' => 'random questions are not supported'];
                continue;
            }
            $latest = $DB->get_field_sql(
                "SELECT MAX(version) FROM {question_versions} WHERE questionbankentryid = :e AND status = :s",
                ['e' => $row->entryid, 's' => 'ready']
            );
            if ($latest === null || $latest === false) {
                $problems[] = ['id' => $id, 'reason' => 'no ready version (draft)'];
                continue;
            }
            $context = \context::instance_by_id((int) $row->contextid, IGNORE_MISSING);
            if (!$context || !isset($banks[(int) $row->contextid])) {
                $problems[] = ['id' => $id, 'reason' => 'not in a question bank you may use for this course'];
                continue;
            }
            if (!question_banks::may_use($context, (int) $user->id, (int) $row->ownerid)) {
                $problems[] = ['id' => $id, 'reason' => 'you may not use this question (moodle/question:useall)'];
                continue;
            }
            if (isset($entries[(int) $row->entryid])) {
                $problems[] = ['id' => $id, 'reason' => 'same question as id ' . $entries[(int) $row->entryid]];
                continue;
            }
            $entries[(int) $row->entryid] = $id;
            $mark = $points === null ? (float) $row->defaultmark : (float) $points[$position];
            $result[] = [
                'id' => $id,
                'name' => format_string($row->name, true, ['context' => $context]),
                'type' => (string) $row->qtype,
                'points' => $mark,
            ];
        }
        if ($problems !== []) {
            throw new tool_exception(
                'These questions cannot be added: ' . implode('; ', array_map(
                    static fn(array $p): string => $p['id'] . ' (' . $p['reason'] . ')',
                    $problems
                )),
                ['rejected' => $problems]
            );
        }
        return $result;
    }

    /**
     * Module data for create_module(), with Moodle's defaults for a quiz.
     *
     * @param array<string, mixed> $arguments Tool arguments.
     * @param stdClass $course Course.
     * @param int $section Section number.
     * @param string $name Quiz name.
     * @param bool $visible Visible to students.
     * @return stdClass
     */
    private static function build_moduleinfo(
        array $arguments,
        stdClass $course,
        int $section,
        string $name,
        bool $visible
    ): stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');

        $behaviour = (string) ($arguments['behaviour'] ?? 'deferredfeedback');
        if (!in_array($behaviour, self::BEHAVIOURS, true)) {
            throw new tool_exception('behaviour must be one of: ' . implode(', ', self::BEHAVIOURS) . '.');
        }

        $info = new stdClass();
        $info->modulename = 'quiz';
        $info->course = (int) $course->id;
        $info->section = $section;
        $info->visible = $visible ? 1 : 0;
        $info->visibleoncoursepage = 1;
        $info->name = $name;
        $info->introeditor = ['text' => trim((string) ($arguments['intro'] ?? '')), 'format' => FORMAT_HTML, 'itemid' => 0];
        $info->cmidnumber = '';
        $info->showdescription = 0;

        $info->timeopen = 0;
        $info->timeclose = 0;
        $info->timelimit = max(0, (int) ($arguments['time_limit_minutes'] ?? 0)) * MINSECS;
        $info->overduehandling = 'autosubmit';
        $info->graceperiod = 0;
        $info->attempts = max(0, (int) ($arguments['attempts'] ?? 0));
        $info->grademethod = QUIZ_GRADEHIGHEST;
        $info->preferredbehaviour = $behaviour;
        $info->canredoquestions = 0;
        $info->attemptonlast = 0;
        $info->questionsperpage = max(0, min(50, (int) ($arguments['questions_per_page'] ?? 1)));
        $info->navmethod = QUIZ_NAVMETHOD_FREE;
        $info->shuffleanswers = array_key_exists('shuffle_answers', $arguments) ? (int) (bool) $arguments['shuffle_answers'] : 1;
        $info->grade = 10;
        $info->sumgrades = 0;
        $info->decimalpoints = 2;
        $info->questiondecimalpoints = -1;
        foreach (['during' => 0, 'immediately' => 1, 'open' => 1, 'closed' => 1] as $when => $overall) {
            foreach (
                ['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback', 'rightanswer'] as $what
            ) {
                $info->{$what . $when} = 1;
            }
            $info->{'overallfeedback' . $when} = $overall;
        }
        $info->showuserpicture = 0;
        $info->showblocks = 0;
        $info->quizpassword = '';
        $info->subnet = '';
        $info->browsersecurity = '-';
        $info->delay1 = 0;
        $info->delay2 = 0;
        $info->completion = 0;
        return $info;
    }
}
