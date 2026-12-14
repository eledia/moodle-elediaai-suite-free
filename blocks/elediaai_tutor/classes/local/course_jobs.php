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

namespace block_elediaai_tutor\local;

/**
 * Whether the tutor may look after the person's course generation jobs (ai_suite#205, feat21).
 *
 * Der Agent kann zwischen zwei Nachrichten nichts tun. Deshalb fragt der Block
 * selbst beim Kursautor (`local_elediaai_coursegen`) nach, ob eine Gliederung
 * fertig ist, und zeigt die Karte. Das darf er nur, wenn es dort fuer diese
 * Person etwas abzuholen geben kann -- sonst setzt der Browser keinen einzigen
 * Request ab.
 *
 * Eine weiche Verbindung wie die zu den Selbstlern-Quizzen: Der Kursautor ist
 * keine Abhaengigkeit des Blocks (das Tutor-Paket fuer Kunden enthaelt ihn
 * nicht, und er verlangt Moodle 5.0). Gefragt wird in derselben Reihenfolge wie
 * seine externen Funktionen (`job_function::require_user()`): installiert in
 * der Version mit den Funktionen, Schalter der Suite an, Freischaltung
 * `coursegen`, `access::may_start()`. Die Funktionen pruefen bei jedem Aufruf
 * selbst noch einmal; diese Klasse entscheidet nur, ob der Browser fragt.
 *
 * @package    block_elediaai_tutor
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_jobs {
    /** @var string The course author. */
    public const COMPONENT = 'local_elediaai_coursegen';

    /** @var int First version with the three functions for the block (1.4.0, ai_suite#205). */
    public const MIN_VERSION = 2026120201;

    /** @var string Feature id of the course author in the suite registry and the licence. */
    public const FEATURE = 'coursegen';

    /** @var int Seconds the answer of access::may_start() is kept in the session. */
    public const CACHE_TTL = 600;

    /** @var string Key in $SESSION. */
    private const SESSION_KEY = 'block_elediaai_tutor_coursejobs';

    /**
     * Static helper only.
     */
    private function __construct() {
    }

    /**
     * Whether the browser may ask the course author about this person's jobs.
     *
     * @param int $userid The person.
     * @return bool
     */
    public static function available(int $userid): bool {
        if ($userid <= 0 || isguestuser($userid)) {
            return false;
        }
        if (!self::installed()) {
            return false;
        }
        $switch = '\\local_elediaai_coursegen\\local\\suite_switch';
        if (!class_exists($switch) || $switch::is_off()) {
            return false;
        }
        $policy = '\\local_elediaai_core\\feature\\policy';
        if (!class_exists($policy) || !$policy::allows_feature(self::FEATURE)) {
            return false;
        }
        return self::may_start($userid);
    }

    /**
     * Whether the course author is installed in a version that has the functions for the block.
     *
     * The installed version counts, not the one on disk: before the upgrade
     * the functions are not registered yet.
     *
     * @return bool
     */
    public static function installed(): bool {
        $info = \core_plugin_manager::instance()->get_plugin_info(self::COMPONENT);
        if ($info === null || empty($info->versiondb)) {
            return false;
        }
        return (int) $info->versiondb >= self::MIN_VERSION;
    }

    /**
     * Whether the person may start a course generation, kept in the session for a while.
     *
     * `access::may_start()` looks through every course category and, failing
     * that, through the courses -- on every page that shows the tutor, also
     * for learners. The answer only decides whether the browser asks; the
     * functions check again on every call. A changed role shows within
     * {@see self::CACHE_TTL} seconds or after signing in again.
     *
     * @param int $userid The person.
     * @return bool
     */
    private static function may_start(int $userid): bool {
        global $SESSION;
        $access = '\\local_elediaai_coursegen\\local\\access';
        if (!class_exists($access)) {
            return false;
        }
        $cached = $SESSION->{self::SESSION_KEY} ?? null;
        $mine = is_array($cached) && (int) ($cached['userid'] ?? 0) === $userid;
        if ($mine && time() - (int) ($cached['time'] ?? 0) < self::CACHE_TTL) {
            return !empty($cached['allowed']);
        }
        $allowed = (bool) $access::may_start($userid);
        $SESSION->{self::SESSION_KEY} = ['userid' => $userid, 'time' => time(), 'allowed' => $allowed];
        return $allowed;
    }

    /**
     * Forget the cached answer. For tests, and after a change of roles in the same session.
     *
     * @return void
     */
    public static function reset_cache(): void {
        global $SESSION;
        unset($SESSION->{self::SESSION_KEY});
    }
}
