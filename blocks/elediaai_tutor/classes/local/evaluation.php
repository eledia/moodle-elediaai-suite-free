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

/**
 * The page "KI-Auswertung" of a course (feat18, task53).
 *
 * One page per course for teachers: the course's metrics, the feedback on
 * answers, the topics of the questions and the AI analysis. It reads only
 * {@see metrics}, {@see feedback} and the core's insights -- no second
 * source of numbers (task53 step 3).
 *
 * Who may see it: holders of block/elediaai_tutor:viewreports or of the
 * core's local/elediaai_core:viewcourseinsights in the course (feat18.AC06).
 * Every entrance -- the tutor's menu, the course navigation and the core's
 * course insights -- links {@see self::url()}.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class evaluation {
    /** @var string The page. */
    public const PATH = '/blocks/elediaai_tutor/report.php';

    /** @var int The period shown when none is chosen. */
    public const DEFAULT_DAYS = 30;

    /** @var int Days the topics and their gaps are counted over (q20). */
    public const GAP_DAYS = 30;

    /** @var int A gap needs at least this many questions on the topic (q20). */
    public const GAP_MIN_QUESTIONS = 5;

    /** @var int A gap has less than this share of answers from the course material, in percent (q20). */
    public const GAP_MAX_GROUNDED_PCT = 50;

    /** @var int Topics listed at most. */
    public const TOPIC_LIMIT = 50;

    /** @var string[] Either capability opens the page. */
    public const CAPABILITIES = ['block/elediaai_tutor:viewreports', 'local/elediaai_core:viewcourseinsights'];

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Whether the current user may see the page of a course.
     *
     * @param \core\context\course $context The course context.
     * @return bool
     */
    public static function can_view(\core\context\course $context): bool {
        return has_any_capability(self::CAPABILITIES, $context);
    }

    /**
     * Refuse the page without either capability, before any data is read.
     *
     * @param \core\context\course $context The course context.
     * @return void
     * @throws \required_capability_exception Without either capability.
     */
    public static function require_view(\core\context\course $context): void {
        if (!self::can_view($context)) {
            throw new \required_capability_exception($context, self::CAPABILITIES[0], 'nopermissions', '');
        }
    }

    /**
     * A period the page offers: one of {@see metrics::WINDOWS}, otherwise the default.
     *
     * @param int $days Requested days.
     * @return int
     */
    public static function window(int $days): int {
        return in_array($days, metrics::WINDOWS, true) ? $days : self::DEFAULT_DAYS;
    }

    /**
     * The page of a course.
     *
     * @param int $courseid The course.
     * @param int|null $days Period, or null for the default.
     * @return \moodle_url
     */
    public static function url(int $courseid, ?int $days = null): \moodle_url {
        $params = ['courseid' => $courseid];
        if ($days !== null && self::window($days) !== self::DEFAULT_DAYS) {
            $params['days'] = self::window($days);
        }
        return new \moodle_url(self::PATH, $params);
    }

    /**
     * Whether enough different persons are behind a value to show it (q16).
     *
     * @param int $persons Different persons in the period.
     * @return bool
     */
    public static function enough(int $persons): bool {
        return $persons >= metrics::MIN_PERSONS;
    }

    /**
     * Whether a topic is a gap: asked often, answered mostly without course material (q20).
     *
     * At least {@see self::GAP_MIN_QUESTIONS} questions in {@see self::GAP_DAYS}
     * days and less than {@see self::GAP_MAX_GROUNDED_PCT} percent of them
     * answered from the course material. Compared on the counts, not on a
     * rounded share, so 2 of 4 is not a gap and 2 of 5 is.
     *
     * @param int $total Questions on the topic.
     * @param int $grounded Of them answered from the course material.
     * @return bool
     */
    public static function is_gap(int $total, int $grounded): bool {
        return $total >= self::GAP_MIN_QUESTIONS && $grounded * 100 < $total * self::GAP_MAX_GROUNDED_PCT;
    }

    /**
     * The topics of a course's questions of the last 30 days, with the gaps marked (task54, feat18.AC03).
     *
     * Read from the core's insights ({@see insights::gaps()}: topics with at
     * least three questions and at least one answer without course material),
     * worst share first; the persons behind them from {@see insights::summary()}.
     *
     * @param int $courseid The course.
     * @return \stdClass persons (different askers in the period), topics (list of
     *         {label, total, grounded, groundedpct, gap}).
     */
    public static function topics(int $courseid): \stdClass {
        $out = (object) [
            'persons' => insights::summary($courseid, self::GAP_DAYS)->askers,
            'topics' => [],
        ];
        foreach (insights::gaps($courseid, self::GAP_DAYS, self::TOPIC_LIMIT) as $row) {
            $total = (int) $row->total;
            $grounded = $total - (int) $row->ungrounded;
            $out->topics[] = (object) [
                'label' => insights::topic_label((string) $row->label),
                'total' => $total,
                'grounded' => $grounded,
                'groundedpct' => 100 - (int) $row->ungroundedpct,
                'gap' => self::is_gap($total, $grounded),
            ];
        }
        return $out;
    }

    /**
     * Where the current user adds sources for a course, or null (task54, feat18.AC03).
     *
     * The knowledge base of the course in local_elediaai_sources (which
     * activities are read) for those who may choose them there; otherwise
     * the field "Knowledge base" on the setup page of the course's tutor for
     * those who may set it up; otherwise nothing to jump to.
     *
     * @param int $courseid The course.
     * @return \moodle_url|null
     */
    public static function knowledge_base_url(int $courseid): ?\moodle_url {
        $context = \core\context\course::instance($courseid);
        $sourcesswitch = '\\local_elediaai_sources\\local\\suite_switch';
        if (
            \core_component::get_component_directory('local_elediaai_sources') !== null
            && (!class_exists($sourcesswitch) || !$sourcesswitch::is_off())
            && has_capability('local/elediaai_sources:selectactivities', $context)
        ) {
            return new \moodle_url('/local/elediaai_sources/activities.php', ['id' => $courseid]);
        }
        $block = widget::unlocking_instance($courseid);
        if ($block !== null && has_capability('block/elediaai_tutor:manage', \core\context\block::instance((int) $block->id))) {
            return new \moodle_url('/blocks/elediaai_tutor/edit_instance.php', ['blockid' => $block->id], 'id_config_coursescope');
        }
        return null;
    }
}
