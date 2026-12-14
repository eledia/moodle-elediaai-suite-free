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

use local_elediaai_chatengine\local\course_scope;

/**
 * The line over the composer that says what the tutor refers to (task46, feat14.AC10, feat20.AC05).
 *
 * Drei Orte, drei Antworten:
 * - Kurs: „Bezieht sich auf: <Kurs>“.
 * - Aktivitätsseite: „Bezieht sich auf: <Aktivität> in <Kurs>“ – nur wenn die
 *   Aktivität auch mit dem Durchgang geht, also mit derselben Prüfung wie
 *   {@see \block_elediaai_tutor\chatengine\placement::visible_activity()}.
 * - Ohne Kurs (Dashboard, websiteweiter Tutor): die Wissensbasis der Instanz,
 *   so weit die Person sie sehen darf, ohne eingestellte Wissensbasis „Ihre
 *   Kurse“; antwortet der Tutor ohne Wissensbasis, „Allgemeinwissen“.
 *
 * Alle Namen über `format_string()` mit ihrem Kontext.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class context_line {
    /** @var int Course names named on a surface without a course before "and N more". */
    public const NAMES = 2;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The text of the line, without "Refers to:".
     *
     * @param int $courseid The tutor's course, 0 without one.
     * @param int $cmid The activity of the page, 0 off an activity page.
     * @param int $userid The person looking.
     * @param string $mode The resolved answer mode ({@see chat_mode}).
     * @param string $configured The instance's knowledge base (`coursescope`).
     * @return string Plain text, already formatted.
     */
    public static function subject(int $courseid, int $cmid, int $userid, string $mode, string $configured = ''): string {
        if ($courseid > 0) {
            return self::course_subject($courseid, $cmid, $userid);
        }
        if ($mode !== chat_mode::MODE_GROUNDED) {
            return get_string('contextline_general', 'block_elediaai_tutor');
        }
        if (trim($configured) === '') {
            return get_string('contextline_mycourses', 'block_elediaai_tutor');
        }
        $argument = course_scope::for_turn(0, $userid, $configured)->as_argument();
        $ids = $argument === null ? [] : array_map('intval', explode(',', $argument));
        if ($ids === []) {
            // Nothing of the knowledge base is open to this person: the turn
            // goes out without one (course_scope::for_wish_alone()).
            return get_string('contextline_general', 'block_elediaai_tutor');
        }

        return self::names($ids);
    }

    /**
     * The course, and the activity where it travels with the turn.
     *
     * @param int $courseid The course.
     * @param int $cmid The activity of the page, 0 for none.
     * @param int $userid The person looking.
     * @return string
     */
    private static function course_subject(int $courseid, int $cmid, int $userid): string {
        $course = get_course($courseid);
        $coursename = format_string($course->fullname, true, ['context' => \core\context\course::instance($courseid)]);
        $cmid = \block_elediaai_tutor\chatengine\placement::visible_activity($courseid, $userid, $cmid);
        if ($cmid <= 0) {
            return $coursename;
        }
        $cm = get_fast_modinfo($courseid, $userid)->get_cm($cmid);

        return get_string('contextline_activity', 'block_elediaai_tutor', (object) [
            'activity' => $cm->get_formatted_name(),
            'course' => $coursename,
        ]);
    }

    /**
     * The first course names of a knowledge base, and how many more there are.
     *
     * @param int[] $ids Course ids the person may search, as the turn names them.
     * @return string
     */
    private static function names(array $ids): string {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $courses = $DB->get_records_select('course', "id {$insql}", $params, 'id ASC', 'id, fullname');
        $names = [];
        foreach ($courses as $course) {
            $names[] = format_string($course->fullname, true, ['context' => \core\context\course::instance((int) $course->id)]);
        }
        // Alphabetically, so the same knowledge base reads the same for everybody.
        \core_collator::asort($names);
        $names = array_values($names);
        $shown = implode(', ', array_slice($names, 0, self::NAMES));
        $more = count($names) - self::NAMES;
        if ($more <= 0) {
            return $shown;
        }

        return get_string('contextline_more', 'block_elediaai_tutor', (object) ['names' => $shown, 'count' => $more]);
    }
}
