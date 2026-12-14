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

namespace local_elediaai_sources\local;

/**
 * Der Ein/Aus-Schalter der KI-Suite fuer diese Funktion (local_elediaai_core).
 *
 * Eine Stelle fuer alle Einstiege: Seiten, Dienste, Hooks und Aufgaben fragen
 * hier, ob die Administration die Funktion abgeschaltet hat. Ohne Kern-Plugin
 * gibt es keinen Schalter, die Funktion ist dann nie abgeschaltet.
 *
 * @package    local_elediaai_sources
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class suite_switch {
    /** @var string Feature-ID dieser Funktion in der Suite-Registry. */
    public const FEATURE = 'sources';

    /**
     * Ob die Administration die Funktion abgeschaltet hat. Ohne Kern-Plugin: nie.
     *
     * @return bool
     */
    public static function is_off(): bool {
        $registry = '\\local_elediaai_core\\feature\\registry';
        return class_exists($registry) && !$registry::is_enabled(self::FEATURE);
    }

    /**
     * Bricht ab, wenn die Funktion abgeschaltet ist.
     *
     * @return void
     * @throws \moodle_exception feature_disabled (local_elediaai_core)
     */
    public static function require_on(): void {
        if (self::is_off()) {
            throw new \moodle_exception('feature_disabled', 'local_elediaai_core');
        }
    }
}
