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

use block_elediaai_tutor\local\metrics;
use block_elediaai_tutor\local\usage_meter;
use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;

/**
 * The tutor metrics view (task34, feat12.AC03 view, AC05).
 *
 * Shows the metrics of {@see metrics} as a table: a value, or "Keine Daten"
 * where its source has none. Below the small-number threshold the view shows
 * no values at all (q16); with nobody in the period every metric reads
 * "Keine Daten". Never a name, never an id.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class metrics_page implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \stdClass $metrics The result of metrics::for_course() or for_site().
     * @param string $scopelabel Name of the scope shown (course or whole site).
     * @param string $filtershtml The rendered scope and period selectors.
     */
    public function __construct(
        /** @var \stdClass The metrics. */
        private readonly \stdClass $metrics,
        /** @var string Name of the scope. */
        private readonly string $scopelabel,
        /** @var string Rendered selectors. */
        private readonly string $filtershtml
    ) {
    }

    /**
     * Data for templates/metrics.mustache.
     *
     * @param renderer_base $output The renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $m = $this->metrics;
        $nobody = (int) $m->persons === 0;
        $hidden = !$nobody && !$m->enough;

        $rows = [];
        if (!$hidden) {
            $rows = [
                $this->row('askerspermonth', $m->askerspermonth, 'count'),
                $this->row('groundedpct', $m->groundedpct, 'percent'),
                $this->row('followuppct', $m->followuppct, 'percent'),
                $this->row('questionsperconversation', $m->questionsperconversation, 'decimal'),
                $this->row('abandonpct', $m->abandonpct, 'percent'),
                $this->row('errorpct', $m->errorpct, 'percent'),
                $this->row('latencymedian', $m->latencymedianms, 'ms'),
                $this->row('latencyp95', $m->latencyp95ms, 'ms'),
                $this->row('feedbackcount', $nobody ? null : $m->feedbackcount, 'count'),
                $this->row('feedbackhelpfulpct', $m->feedbackhelpfulpct, 'percent'),
            ];
        }
        $usage = [];
        if (!$hidden) {
            foreach (array_diff(usage_meter::EVENTS, usage_meter::FLOW_EVENTS) as $event) {
                $count = (int) ($m->usage[$event] ?? 0);
                $usage[] = $this->row('usage_' . $event, $nobody ? null : $count, 'count', $event);
            }
            // The learning flows one row per flow and event (feat15.AC09, task57).
            foreach (usage_meter::FLOWS as $flow) {
                foreach (usage_meter::FLOW_EVENTS as $event) {
                    $count = (int) ($m->flows[$flow][$event] ?? 0);
                    $usage[] = $this->row("usage_{$event}_{$flow}", $nobody ? null : $count, 'count', "{$event}-{$flow}");
                }
            }
        }

        $retention = (int) $m->retentiondays > 0
            ? get_string('metrics_retention', 'block_elediaai_tutor', (int) $m->retentiondays)
            : get_string('metrics_retention_none', 'block_elediaai_tutor');

        return [
            'scopelabel' => $this->scopelabel,
            'windowlabel' => get_string('metrics_window', 'block_elediaai_tutor', (int) $m->days),
            'filters' => $this->filtershtml,
            'hidden' => $hidden,
            'smallnumber' => get_string('metrics_smallnumber', 'block_elediaai_tutor', metrics::MIN_PERSONS),
            'rows' => $rows,
            'usage' => $usage,
            'hasrows' => $rows !== [],
            'retention' => $retention,
        ];
    }

    /**
     * One table row.
     *
     * @param string $key Metric key; the label is the string metrics_<key>.
     * @param int|float|null $value The value, null for "no data".
     * @param string $format count, percent, decimal or ms.
     * @param string|null $id Value of data-metric, the key by default.
     * @return array
     */
    private function row(string $key, int|float|null $value, string $format, ?string $id = null): array {
        return [
            'key' => $id ?? $key,
            'label' => get_string('metrics_' . $key, 'block_elediaai_tutor'),
            'value' => self::value_text($value, $format),
            'nodata' => $value === null,
        ];
    }

    /**
     * A metric value as text, "Keine Daten" for null.
     *
     * Shared with the teachers' page "KI-Auswertung" (task53), so both read
     * the same values the same way.
     *
     * @param int|float|null $value The value, null for "no data".
     * @param string $format count, percent, decimal or ms.
     * @return string
     */
    public static function value_text(int|float|null $value, string $format): string {
        if ($value === null) {
            return get_string('metrics_nodata', 'block_elediaai_tutor');
        }
        return match ($format) {
            'percent' => get_string('metrics_percent', 'block_elediaai_tutor', (int) $value),
            'decimal' => format_float((float) $value, 1),
            'ms' => get_string('metrics_ms', 'block_elediaai_tutor', (int) $value),
            default => (string) (int) $value,
        };
    }
}
