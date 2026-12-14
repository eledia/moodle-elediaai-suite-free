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

namespace local_elediaai_sources\local;

/**
 * Stellt einen schon eingereihten Auftrag zurueck, solange die Funktion aus ist.
 *
 * Ein eingereihter Ad-hoc-Auftrag ist eine Zusage: eine geaenderte Aktivitaet
 * soll in den Index, eine ausgeschlossene oder ein geloeschter Unterinhalt aus
 * ihm heraus. Die Observer reihen deshalb auch bei abgeschalteter Funktion ein.
 * Still zu enden hiesse, die Zusage zu verwerfen -- nach dem Wiedereinschalten
 * wuesste niemand mehr davon. Statt dessen wird derselbe Auftrag mit denselben
 * Daten spaeter erneut eingereiht. Ein Fehlschlag ist das nicht: der Auftrag
 * wirft nicht und zaehlt keinen Versuch.
 *
 * Je Modul bzw. Kurs bleibt hoechstens ein Auftrag stehen: die Observer reihen
 * mit Dublettenpruefung ein (gleiche Klasse und gleiche Daten), und
 * {@see self::defer()} reiht nicht neu ein, wenn schon ein gleicher Auftrag wartet.
 *
 * @package    local_elediaai_sources
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deferral {
    /** @var int Wie lange ein zurueckgestellter Auftrag wartet, bis er wieder nachsieht. */
    public const DELAY = 6 * HOURSECS;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Ob das aktive Ziel nur abgeschaltet ist (LiteRAG in der Funktionsliste aus).
     *
     * Dann gilt es als "nicht eingerichtet", und ein Auftrag, der jetzt liefe,
     * kaeme nicht an: eine Aufnahme endete mit "nicht eingerichtet", ein
     * Entfernen (abgewaehlter Kurs, ausgeschlossene Aktivitaet) vergaesse den
     * Stand, ohne dass im Ziel etwas geloescht wurde. Solche Auftraege werden
     * zurueckgestellt wie bei abgeschalteten KI-Quellen.
     *
     * @return bool
     */
    public static function destination_paused(): bool {
        return \local_elediaai_sources\sink\sink_manager::active() instanceof \local_elediaai_sources\sink\literag_sink
            && \local_elediaai_sources\sink\literag_sink::is_paused();
    }

    /**
     * Den Auftrag mit denselben Daten spaeter erneut einreihen.
     *
     * Die Dublettenpruefung des Kerns (`queue_adhoc_task($task, true)`) taugt
     * hier nicht: der laufende Auftrag steht bis zu seinem Ende noch in der
     * Tabelle und wuerde sich selbst als Dublette finden. Gesucht wird deshalb
     * ein gleicher Auftrag ausser dem laufenden; steht einer da (etwa weil ein
     * Observer inzwischen dasselbe Modul eingereiht hat), genuegt er.
     *
     * @param \core\task\adhoc_task $task Der laufende Auftrag.
     * @return bool True, wenn eine Kopie eingereiht wurde; false, wenn schon eine wartet.
     */
    public static function defer(\core\task\adhoc_task $task): bool {
        $class = get_class($task);
        $copy = new $class();
        $copy->set_custom_data($task->get_custom_data());
        if ($task->get_userid()) {
            $copy->set_userid((int) $task->get_userid());
        }
        $copy->set_next_run_time(time() + self::DELAY);

        $prefix = '  [local_elediaai_sources] ' . get_string('feature_disabled', 'local_elediaai_core');
        if (self::another_waiting($copy, (int) $task->get_id())) {
            mtrace($prefix . ' Task deferred: an identical task is already queued.');
            return false;
        }
        \core\task\manager::queue_adhoc_task($copy);
        mtrace($prefix . ' Task deferred, next check in ' . (self::DELAY / HOURSECS) . ' h.');
        return true;
    }

    /**
     * Ob ausser dem laufenden Auftrag schon ein gleicher wartet.
     *
     * Gleich heisst wie im Kern: Klasse, Komponente, Daten und Person.
     *
     * @param \core\task\adhoc_task $copy Die geplante Kopie.
     * @param int $runningid Id des laufenden Auftrags (0, wenn er nicht aus der Tabelle kam).
     * @return bool
     */
    private static function another_waiting(\core\task\adhoc_task $copy, int $runningid): bool {
        global $DB;

        $record = \core\task\manager::record_from_adhoc_task($copy);
        $sql = 'classname = :classname AND component = :component AND id <> :running AND '
            . $DB->sql_compare_text('customdata', \core_text::strlen($record->customdata) + 1) . ' = :customdata';
        $params = [
            'classname' => $record->classname,
            'component' => $record->component,
            'running' => $runningid,
            'customdata' => $record->customdata,
        ];
        if ($record->userid) {
            $sql .= ' AND userid = :userid';
            $params['userid'] = $record->userid;
        }
        return $DB->record_exists_select('task_adhoc', $sql, $params);
    }
}
