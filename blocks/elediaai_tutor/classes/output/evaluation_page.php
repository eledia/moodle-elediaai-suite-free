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

namespace block_elediaai_tutor\output;

use block_elediaai_tutor\local\evaluation;
use block_elediaai_tutor\local\feedback;
use block_elediaai_tutor\local\metrics;
use block_elediaai_tutor\local\nudge\nudger;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;

/**
 * The page "KI-Auswertung" of a course (feat18, task53).
 *
 * Four sections: the course's metrics, the feedback on answers, the topics
 * of the questions with their gaps and the AI analysis; with the pilot of
 * proactive hints a fifth with the hints per occasion (task59). Numbers come from
 * {@see metrics}, {@see feedback::aggregate()} and the core's insights (through
 * {@see evaluation::topics()}) only. Each section has its own small-number
 * protection on the persons behind its values (task54, q16) and its own
 * empty state. Never a name, never an id.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class evaluation_page implements renderable, templatable {
    /** @var array<string, string> The metrics shown, key => format. */
    public const FIGURES = [
        'askerspermonth' => 'count',
        'groundedpct' => 'percent',
        'followuppct' => 'percent',
        'questionsperconversation' => 'decimal',
        'abandonpct' => 'percent',
        'errorpct' => 'percent',
        'latencymedian' => 'ms',
    ];

    /**
     * Constructor.
     *
     * @param int $courseid The course.
     * @param int $days The period in days.
     * @param string $filtershtml The rendered period selector.
     * @param string $insightsurl The core's course insights, '' when not offered.
     */
    public function __construct(
        /** @var int The course. */
        private readonly int $courseid,
        /** @var int The period. */
        private readonly int $days,
        /** @var string Rendered period selector. */
        private readonly string $filtershtml,
        /** @var string Link to the course insights. */
        private readonly string $insightsurl
    ) {
    }

    /**
     * Data for templates/evaluation_page.mustache.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'courseid' => $this->courseid,
            'filters' => $this->filtershtml,
            'windowlabel' => get_string('metrics_window', 'block_elediaai_tutor', $this->days),
            'insightsurl' => $this->insightsurl,
            'metrics' => $this->metrics_section(),
            'feedback' => $this->feedback_section(),
            'topics' => $this->topics_section(),
            'nudges' => $this->nudges_section(),
        ];
    }

    /**
     * The course's metrics; small-number protection on the tutor's persons (task34).
     *
     * @return array
     */
    private function metrics_section(): array {
        $m = metrics::for_course($this->courseid, $this->days);
        $state = $this->state((int) $m->persons, (int) $m->persons) + [
            'smallnumbertext' => get_string('metrics_smallnumber', 'block_elediaai_tutor', metrics::MIN_PERSONS),
        ];
        $figures = [];
        if ($state['hasvalues']) {
            foreach (self::FIGURES as $key => $format) {
                $value = match ($key) {
                    'latencymedian' => $m->latencymedianms,
                    default => $m->{$key},
                };
                $figures[] = [
                    'key' => $key,
                    'label' => get_string('metrics_' . $key, 'block_elediaai_tutor'),
                    'value' => metrics_page::value_text($value, $format),
                    'nodata' => $value === null,
                ];
            }
        }
        return $state + ['figures' => $figures];
    }

    /**
     * The feedback on answers (task54, feat18.AC02): share helpful, reasons,
     * per day, the questions rated "not helpful" -- protected on the persons
     * who gave feedback (q16).
     *
     * @return array
     */
    private function feedback_section(): array {
        $aggregate = feedback::aggregate($this->courseid, time() - $this->days * DAYSECS, true);
        $state = $this->state((int) $aggregate->total, (int) $aggregate->persons) + [
            'smallnumbertext' => get_string(
                'evaluation_smallnumber_feedback',
                'block_elediaai_tutor',
                metrics::MIN_PERSONS
            ),
        ];
        if (!$state['hasvalues']) {
            return $state;
        }

        $reasons = [];
        foreach (feedback::REASONS as $reason) {
            if ($aggregate->reasons[$reason] > 0) {
                $reasons[] = [
                    'key' => $reason,
                    'label' => get_string('feedback_reason_' . $reason, 'block_elediaai_tutor'),
                    'count' => $aggregate->reasons[$reason],
                ];
            }
        }
        if ($aggregate->withoutreason > 0) {
            $reasons[] = [
                'key' => 'none',
                'label' => get_string('evaluation_feedback_reason_none', 'block_elediaai_tutor'),
                'count' => $aggregate->withoutreason,
            ];
        }

        $perday = [];
        $format = get_string('strftimedatefullshort', 'langconfig');
        foreach ($aggregate->perday as $midnight => $day) {
            $perday[] = [
                'day' => userdate((int) $midnight, $format, \core_date::get_server_timezone()),
                'helpful' => $day->helpful,
                'unhelpful' => $day->unhelpful,
            ];
        }

        $questions = [];
        foreach ($aggregate->questions as $question) {
            $questions[] = [
                'question' => $question->question,
                'reason' => $question->reason === null
                    ? ''
                    : get_string('feedback_reason_' . $question->reason, 'block_elediaai_tutor'),
            ];
        }

        return $state + [
            'total' => $aggregate->total,
            'helpfulpct' => metrics_page::value_text($aggregate->helpfulpct, 'percent'),
            'unhelpful' => $aggregate->unhelpful,
            'reasons' => $reasons,
            'hasreasons' => $reasons !== [],
            'perday' => $perday,
            'questions' => $questions,
            'hasquestions' => $questions !== [],
        ];
    }

    /**
     * The topics of the questions with their gaps (task54, feat18.AC03),
     * protected on the persons who asked in the 30 days (q16).
     *
     * @return array
     */
    private function topics_section(): array {
        $data = evaluation::topics($this->courseid);
        $state = $this->state((int) $data->persons, (int) $data->persons) + [
            'smallnumbertext' => get_string('evaluation_smallnumber_topics', 'block_elediaai_tutor', metrics::MIN_PERSONS),
        ];
        $out = $state + ['topics' => [], 'gaps' => [], 'hastopics' => false, 'hasgaps' => false];
        if (!$state['hasvalues']) {
            return $out;
        }
        $knowledgebase = evaluation::knowledge_base_url($this->courseid);
        foreach ($data->topics as $topic) {
            $out['topics'][] = [
                'label' => $topic->label,
                'total' => $topic->total,
                'groundedpct' => get_string('metrics_percent', 'block_elediaai_tutor', $topic->groundedpct),
                'gap' => $topic->gap,
            ];
            if ($topic->gap) {
                $out['gaps'][] = [
                    'hint' => get_string('evaluation_gap', 'block_elediaai_tutor', $topic->label),
                    'actionlabel' => get_string('evaluation_gap_action', 'block_elediaai_tutor', $topic->label),
                    'knowledgeurl' => $knowledgebase ? $knowledgebase->out(false) : '',
                ];
            }
        }
        $out['hastopics'] = $out['topics'] !== [];
        $out['hasgaps'] = $out['gaps'] !== [];
        return $out;
    }

    /**
     * The proactive hints of the pilot (task59, feat16.AC09): per occasion the
     * hints sent and the links followed, protected on the persons who received
     * hints (q16). Left out while the pilot is off and nothing was sent.
     *
     * @return array|null Null when the section is not shown.
     */
    private function nudges_section(): ?array {
        $counts = nudger::counts($this->courseid, time() - $this->days * DAYSECS);
        if (!nudger::pilot_on() && $counts->total === 0) {
            return null;
        }
        $state = $this->state($counts->total, $counts->persons) + [
            'smallnumbertext' => get_string('evaluation_smallnumber_nudges', 'block_elediaai_tutor', metrics::MIN_PERSONS),
        ];
        $occasions = [];
        if ($state['hasvalues']) {
            foreach ($counts->occasions as $id => $row) {
                $occasions[] = [
                    'key' => $id,
                    'label' => get_string('nudge_occasion_' . $id, 'block_elediaai_tutor'),
                    'sent' => $row->sent,
                    'clicked' => $row->clicked,
                ];
            }
        }
        return $state + ['occasions' => $occasions];
    }

    /**
     * Whether a section shows values, nothing yet, or the small-number notice (q16).
     *
     * @param int $count Entries in the period (0: the empty state).
     * @param int $persons Different persons behind them.
     * @return array{hasvalues: bool, nodata: bool, smallnumber: bool}
     */
    private function state(int $count, int $persons): array {
        $enough = evaluation::enough($persons);
        return [
            'nodata' => $count === 0,
            'smallnumber' => $count > 0 && !$enough,
            'hasvalues' => $count > 0 && $enough,
        ];
    }
}
