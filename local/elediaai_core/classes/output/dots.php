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

/**
 * The dots: a plain row of states.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\output;

use coding_exception;
use core\output\named_templatable;
use core\output\renderable;
use core\output\renderer_base;
use local_elediaai_core\local\course_path;
use local_elediaai_core\local\course_path\chapter;

/**
 * One dot per step, without links: the progress row of a chapter card or chapter head.
 */
final class dots implements named_templatable, renderable {
    /** @var string Chapter card. */
    public const SIZE_SMALL = 'small';

    /** @var string Chapter head. */
    public const SIZE_MEDIUM = 'medium';

    /** @var string[] States in order. */
    private array $states;

    /**
     * Constructor.
     *
     * @param string[] $states One state per dot (`open`, `here`, `done`).
     * @param bool $tracked Whether the states mean anything; without, every dot is open.
     * @param string $size One of the SIZE_ constants.
     * @param string $label Accessible name; '' to derive "2 of 6 steps completed" or "6 steps".
     */
    public function __construct(
        array $states,
        /** @var bool Whether the states are shown. */
        private readonly bool $tracked = true,
        /** @var string Size. */
        private readonly string $size = self::SIZE_SMALL,
        /** @var string Accessible name. */
        private readonly string $label = '',
    ) {
        if (!in_array($size, [self::SIZE_SMALL, self::SIZE_MEDIUM], true)) {
            throw new coding_exception('Unknown dots size: ' . $size);
        }
        $this->states = array_values(array_map(
            fn(string $state): string => $this->tracked ? $state : course_path::OPEN,
            $states
        ));
    }

    /**
     * The dots of one chapter.
     *
     * Der Name zaehlt wie die Kapitelkarte: erledigt von verfolgt. Ein
     * Schritt ohne Abschlussverfolgung steht als offener Punkt da, zaehlt aber
     * nicht mit.
     *
     * @param chapter $chapter The chapter.
     * @param bool $tracked Whether the path is tracked ({@see course_path::is_tracked()}).
     * @param string $size One of the SIZE_ constants.
     * @return self
     */
    public static function from_chapter(chapter $chapter, bool $tracked, string $size = self::SIZE_SMALL): self {
        $states = array_map(static fn($step): string => $step->state, $chapter->steps);
        $label = $tracked && $chapter->tracked > 0
            ? get_string('path_dots_progress', 'local_elediaai_core', (object) [
                'done' => $chapter->done,
                'total' => $chapter->tracked,
            ])
            : self::count_label($chapter->total);
        return new self($states, $tracked, $size, $label);
    }

    /**
     * "6 steps", with the singular.
     *
     * @param int $count Number of steps.
     * @return string
     */
    private static function count_label(int $count): string {
        return $count === 1
            ? get_string('path_steps_one', 'local_elediaai_core')
            : get_string('path_steps', 'local_elediaai_core', $count);
    }

    /**
     * The accessible name of the row.
     *
     * @return string
     */
    public function label(): string {
        if ($this->label !== '') {
            return $this->label;
        }
        if (!$this->tracked) {
            return self::count_label(count($this->states));
        }
        return get_string('path_dots_progress', 'local_elediaai_core', (object) [
            'done' => count(array_keys($this->states, course_path::DONE, true)),
            'total' => count($this->states),
        ]);
    }

    /**
     * Template context.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'size' => $this->size,
            'label' => $this->label(),
            'hasdots' => $this->states !== [],
            'dots' => array_map(static fn(string $state): array => ['state' => $state], $this->states),
        ];
    }

    /**
     * Template name.
     *
     * @param renderer_base $renderer Renderer.
     * @return string
     */
    public function get_template_name(renderer_base $renderer): string {
        return 'local_elediaai_core/dots';
    }
}
