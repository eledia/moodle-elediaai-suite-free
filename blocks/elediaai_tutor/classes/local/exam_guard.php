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

use moodle_page;

/**
 * Keeps the tutor off the pages of a running quiz attempt (ai_suite#304).
 *
 * Bis 1.0.31 erschien der schwebende Startknopf auch im gesicherten
 * Testfenster: die Seite bot waehrend eines gesicherten Tests KI-Hilfe an.
 * Die Regel ist die engste, die den Betrieb nicht bricht:
 *
 * - Layout `secure` (Test mit Browsersicherheit "Vollbild-Popup mit
 *   JavaScript-Sicherheit") und Safe Exam Browser: nie.
 * - Seiten eines laufenden Versuchs (`mod-quiz-attempt`, `mod-quiz-summary`):
 *   nur, wenn der Tutor ausdruecklich so eingestellt ist, dass ein offener
 *   Test ihn nicht sperrt (Einstellung "Waehrend eines Tests", `quizlock`
 *   = `off`, am Block oder als Vorgabe des Tutors). "Wie die Chat-Engine"
 *   genuegt nicht: deren Sperre ist ab Werk aus, und das ist keine
 *   Entscheidung fuer KI-Hilfe neben der Testfrage.
 *
 * Der Tutor wird dort gar nicht erst gezeichnet -- kein Knopf, kein Panel,
 * kein JavaScript. Die Sperre der Antworten waehrend eines Tests bleibt
 * davon unberuehrt Sache der Chat-Engine (`quiz_lock`, #237).
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class exam_guard {
    /** @var string[] Page types of a running attempt. */
    public const ATTEMPT_PAGETYPES = ['mod-quiz-attempt', 'mod-quiz-summary'];

    /**
     * Whether the tutor must not render on this page.
     *
     * @param moodle_page $page The page.
     * @param array $instance Per-instance settings of the tutor that would render, keyed by registry key.
     * @return bool
     */
    public static function blocks_page(moodle_page $page, array $instance = []): bool {
        if ((string) $page->pagelayout === 'secure' || self::is_safe_exam_browser()) {
            return true;
        }
        if (!in_array((string) $page->pagetype, self::ATTEMPT_PAGETYPES, true)) {
            return false;
        }
        return (string) registry::effective('quizlock', $instance) !== 'off';
    }

    /**
     * Whether marked text may be handed to the tutor on this page ("Explain this to me", task47).
     *
     * Nie auf den Seiten eines laufenden Versuchs, auch nicht, wenn der Tutor
     * dort ausdruecklich offen bleibt (`quizlock` = `off`): „Erklär mir das“
     * neben einer Testfrage gäbe ihren Text mit einem Klick an die KI. Wo der
     * Tutor gar nicht gezeichnet wird ({@see blocks_page()}), gibt es auch
     * kein Angebot.
     *
     * @param moodle_page $page The page.
     * @param array $instance Per-instance settings of the tutor, keyed by registry key.
     * @return bool
     */
    public static function offers_explain(moodle_page $page, array $instance = []): bool {
        if (self::blocks_page($page, $instance)) {
            return false;
        }
        return !in_array((string) $page->pagetype, self::ATTEMPT_PAGETYPES, true);
    }

    /**
     * Whether the request comes from Safe Exam Browser.
     *
     * SEB sendet je nach Konfiguration seine Pruefsummen als Kopfzeilen und
     * nennt sich immer im User-Agent. Beides genuegt: wer in SEB sitzt,
     * schreibt einen Test. Der User-Agent wird gelesen wie in
     * `quizaccess_seb\seb_access_manager::is_using_seb()`.
     *
     * @return bool
     */
    public static function is_safe_exam_browser(): bool {
        if (!empty($_SERVER['HTTP_X_SAFEEXAMBROWSER_CONFIGKEYHASH']) || !empty($_SERVER['HTTP_X_SAFEEXAMBROWSER_REQUESTHASH'])) {
            return true;
        }
        $agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return str_contains($agent, 'SEB');
    }
}
