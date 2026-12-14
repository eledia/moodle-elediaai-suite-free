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

use moodle_url;
use stdClass;

/**
 * Wo ein gespeichertes Tutor-Gespraech weitergeht (#297).
 *
 * Ein Gespraech haengt nicht an einer Blockinstanz, sondern am **Bereich**:
 * `instanceid` ist die Kurs-ID (die Website-Startseite als ihr Kurs), 0 fuer
 * den kurslosen Chat auf dem Dashboard, auf der eigenen Chat-Seite und in der
 * App; `contextid` ist der Kurs- oder Systemkontext
 * ({@see \block_elediaai_tutor\chatengine\placement}). Jeder Tutor desselben
 * Bereichs zeigt dieselben Gespraeche in seinem Verlauf und macht beim Oeffnen
 * im zuletzt benutzten weiter -- das kann ein anderes sein als das gemeinte.
 * Deshalb traegt jedes Ziel eine Sprungmarke `#elediaai-tutor-<bereich>-<gespraech>`,
 * die der Tutor beim Start auswertet (`amd/src/chat.js`): er laedt genau dieses
 * Gespraech, oeffnet sich und setzt den Fokus ins Eingabefeld. Ohne
 * JavaScript kommt man wenigstens auf der richtigen Seite an. Die Marke
 * kollidiert nicht mit Moodles Ankern (`#section-3`, `#module-12`).
 *
 * Ziele, in dieser Reihenfolge:
 * 1. Kursgespraech und auf der Kursseite steht ein Tutor-Block dieses Kurses:
 *    die Kursseite.
 * 2. Sonst die eigene Chat-Seite `view.php` mit `resume=1` -- ohne die
 *    Verwaltungshuelle, auch fuer Administratoren. Steht auf dem Dashboard ein
 *    Tutor des kurslosen Bereichs, oeffnet das Dashboard ihn an Ort und Stelle
 *    (Ereignis `block_elediaai_tutor:open`); der Link bleibt das Ziel ohne
 *    JavaScript.
 * 3. Kein erreichbarer Ort (Kurs nicht zugaenglich, Tutor abgeschaltet, Recht
 *    fehlt, im Kurs kein Tutor mehr): null.
 *
 * Nur eigene Gespraeche: wer nicht Besitzerin ist, bekommt null.
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class resume {
    /** @var string Die Platzierung des Tutors in der Chat-Engine. */
    public const PLACEMENT = 'block_elediaai_tutor';

    /** @var string Anfang der Sprungmarke, gefolgt von `-<bereich>-<gespraech>`. */
    public const FRAGMENT = 'elediaai-tutor';

    /** @var string Parameter von view.php: ein Gespraech fortsetzen, nicht die Vorschau der Verwaltung. */
    public const PARAM = 'resume';

    /** @var string Ziel ist die Seite, auf der der Tutor-Block steht. */
    public const KIND_PAGE = 'page';

    /** @var string Ziel ist die eigene Chat-Seite. */
    public const KIND_STANDALONE = 'standalone';

    /**
     * Die Sprungmarke fuer ein Gespraech, ohne `#`.
     *
     * @param int $scope Der Bereich (Kurs-ID, 0 kurslos).
     * @param int $threadid Das Gespraech.
     * @return string
     */
    public static function fragment(int $scope, int $threadid): string {
        return self::FRAGMENT . '-' . max(0, $scope) . '-' . max(0, $threadid);
    }

    /**
     * Wo die Person ihr Gespraech fortsetzen kann.
     *
     * @param stdClass $thread Datensatz aus `local_elediaai_chateng_thread`
     *     (mindestens id, placement, instanceid, userid).
     * @param int $userid Die Person, fuer die das Ziel gilt.
     * @return array{url: moodle_url, kind: string, scope: int, threadid: int}|null
     */
    public static function target(stdClass $thread, int $userid): ?array {
        global $DB;

        if ((string) ($thread->placement ?? '') !== self::PLACEMENT || (int) ($thread->userid ?? 0) !== $userid) {
            return null;
        }
        if ($userid <= 0 || isguestuser($userid)) {
            return null;
        }
        if (suite_switch::is_off()) {
            return null;
        }

        $scope = max(0, (int) $thread->instanceid);
        $threadid = (int) $thread->id;
        $fragment = self::fragment($scope, $threadid);

        if ($scope === 0) {
            if (!security::global_chat_enabled()) {
                return null;
            }
            if (!has_capability('block/elediaai_tutor:use', \core\context\system::instance(), $userid)) {
                return null;
            }
            return [
                'url' => new moodle_url('/blocks/elediaai_tutor/view.php', [self::PARAM => 1], $fragment),
                'kind' => self::KIND_STANDALONE,
                'scope' => 0,
                'threadid' => $threadid,
            ];
        }

        $course = $DB->get_record('course', ['id' => $scope]);
        if (!$course || !security::course_chat_enabled()) {
            return null;
        }
        $context = \core\context\course::instance($scope);
        if (!can_access_course($course, $userid)) {
            return null;
        }
        if (!has_capability('block/elediaai_tutor:use', $context, $userid)) {
            return null;
        }
        if (!widget::course_has_tutor($scope)) {
            return null;
        }

        $issite = $scope === (int) SITEID;
        $pagetype = $issite ? 'site-index' : 'course-view-' . $course->format;
        if (self::page_has_tutor($context, $pagetype, $userid)) {
            $url = $issite
                ? new moodle_url('/', ['redirect' => 0], $fragment)
                : new moodle_url('/course/view.php', ['id' => $scope], $fragment);
            return ['url' => $url, 'kind' => self::KIND_PAGE, 'scope' => $scope, 'threadid' => $threadid];
        }
        // Die eigene Chat-Seite fuehrt die Startseite als kurslosen Chat
        // (view.php nimmt SITEID als 0); ein Gespraech der Startseite ginge
        // dort im falschen Bereich weiter.
        if ($issite) {
            return null;
        }
        return [
            'url' => new moodle_url('/blocks/elediaai_tutor/view.php', ['courseid' => $scope, self::PARAM => 1], $fragment),
            'kind' => self::KIND_STANDALONE,
            'scope' => $scope,
            'threadid' => $threadid,
        ];
    }

    /**
     * Ob auf einer Kursseite ein Tutor-Block steht, der im Bereich dieses Kurses chattet.
     *
     * Dieselben Bedingungen wie `block_manager::load_blocks()` fuer die Seite:
     * Seitentyp-Muster, keine Unterseite, Block nicht verborgen und nicht
     * abgeschaltet. Nur Bloecke im Kurskontext selbst zaehlen -- ein Block, der
     * aus einem uebergeordneten Kontext auf die Kursseite reicht, chattet
     * kurslos (`resolve_course_id()` liest den Kurs aus dem Blockkontext), und
     * einer mit `passcoursecontext = 0` ebenso.
     *
     * @param \context $context Der Kurskontext.
     * @param string $pagetype Seitentyp der Kursseite (`course-view-topics`, `site-index`).
     * @param int $userid Die Person; ein Verbot im Blockkontext gilt.
     * @return bool
     */
    public static function page_has_tutor(\context $context, string $pagetype, int $userid): bool {
        global $CFG, $DB;

        require_once($CFG->libdir . '/blocklib.php');
        [$patternsql, $params] = $DB->get_in_or_equal(matching_page_type_patterns($pagetype), SQL_PARAMS_NAMED, 'pt');
        $params += [
            'blockname' => 'elediaai_tutor',
            'contextid' => $context->id,
            'poscontextid' => $context->id,
            'pospagetype' => $pagetype,
            'possubpage' => '',
        ];
        $sql = "SELECT bi.id, bi.configdata
                  FROM {block_instances} bi
                  JOIN {block} b ON b.name = bi.blockname
             LEFT JOIN {block_positions} bp ON bp.blockinstanceid = bi.id
                       AND bp.contextid = :poscontextid
                       AND bp.pagetype = :pospagetype
                       AND bp.subpage = :possubpage
                 WHERE bi.blockname = :blockname
                       AND bi.parentcontextid = :contextid
                       AND bi.pagetypepattern $patternsql
                       AND (bi.subpagepattern IS NULL OR bi.subpagepattern = '')
                       AND b.visible = 1
                       AND (bp.visible = 1 OR bp.visible IS NULL)
              ORDER BY bi.id";
        foreach ($DB->get_records_sql($sql, $params) as $record) {
            $config = $record->configdata ? unserialize_object(base64_decode($record->configdata)) : null;
            if (isset($config->passcoursecontext) && $config->passcoursecontext !== '' && (int) $config->passcoursecontext !== 1) {
                continue;
            }
            if (has_capability('block/elediaai_tutor:use', \core\context\block::instance((int) $record->id), $userid)) {
                return true;
            }
        }
        return false;
    }
}
