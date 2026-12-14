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

/**
 * Moodle App content callbacks (see db/mobile.php).
 *
 * Each handler returns an Ionic template that hosts the standalone chat page
 * (view.php) in a core-iframe. The page itself enforces login, enrolment,
 * capability, the consent gate and all limits — these callbacks only build the
 * URL, so nothing here can leak data the page would not serve.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mobile {
    /** @var string Website setting "Dashboard variant in the app" (task62, feat19.AC05; q21: off by default). */
    public const HERO_SETTING = 'mobileherohome';

    /** @var string Parameter of view.php that asks for the dashboard variant. */
    public const HERO_PARAM = 'hero';

    /**
     * Whether the tutor page shows the dashboard variant (task62, feat19.AC05).
     *
     * Only when it is asked for (`hero=1`, which the app's main-menu entry
     * adds), only without a course, and only while the website switch is on;
     * otherwise the page stays what it was. Whether the dashboard variant
     * itself is allowed (`dashboardenabled`) the widget still decides.
     *
     * @param bool $requested Whether the page was called with hero=1.
     * @param int $courseid The course of the page, 0 without one.
     * @return bool
     */
    public static function page_hero(bool $requested, int $courseid): bool {
        return $requested && $courseid <= 0
            && (int) get_config('block_elediaai_tutor', self::HERO_SETTING) === 1;
    }

    /**
     * Course options entry: course-scoped chat.
     *
     * @param array $args App arguments (courseid, appversion
     *                    etc. as provided by the delegate).
     * @return array Remote add-on content response.
     */
    public static function mobile_course_view(array $args): array {
        $courseid = (int) ($args['courseid'] ?? 0);

        if (\block_elediaai_tutor\local\suite_switch::is_off()) {
            return self::notice_response(get_string('feature_disabled', 'local_elediaai_core'));
        }

        // Per-course opt-in: the teacher decides by adding the tutor block to
        // the course. Courses without it get a notice instead of the chat.
        if ($courseid <= 0 || !\block_elediaai_tutor\local\widget::course_has_tutor($courseid)) {
            return self::notice_response(get_string('notenabledincourse', 'block_elediaai_tutor'));
        }

        return self::iframe_response($courseid);
    }

    /**
     * Main menu entry: global chat.
     *
     * @param array $args App arguments.
     * @return array Remote add-on content response.
     */
    public static function mobile_global_view(array $args): array {
        if (\block_elediaai_tutor\local\suite_switch::is_off()) {
            return self::notice_response(get_string('feature_disabled', 'local_elediaai_core'));
        }
        return self::iframe_response(0);
    }

    /**
     * Build a card with a notice instead of the chat.
     *
     * @param string $message The notice, plain text.
     * @return array{templates: array, javascript: string, otherdata: array}
     */
    private static function notice_response(string $message): array {
        $notice = '<ion-card><ion-card-content>' . s($message) . '</ion-card-content></ion-card>';
        return [
            'templates' => [['id' => 'main', 'html' => $notice]],
            'javascript' => '',
            'otherdata' => [],
        ];
    }

    /**
     * Build the core-iframe template response for the standalone page.
     *
     * @param int $courseid Course id, or 0 for global chat.
     * @return array{templates: array, javascript: string, otherdata: array}
     */
    private static function iframe_response(int $courseid): array {
        $params = ['embedded' => 1];
        if ($courseid > 0) {
            $params['courseid'] = $courseid;
        } else if ((int) get_config('block_elediaai_tutor', self::HERO_SETTING) === 1) {
            // The main-menu entry shows the dashboard variant while the website
            // asks for it (task62, feat19.AC05); the course entry never does.
            $params[self::HERO_PARAM] = 1;
        }
        $url = new \moodle_url('/blocks/elediaai_tutor/view.php', $params);

        // Core-iframe auto-logins same-site URLs inside the app.
        $html = '<core-iframe src="' . s($url->out(false)) . '"></core-iframe>';

        return [
            'templates' => [
                ['id' => 'main', 'html' => $html],
            ],
            'javascript' => '',
            'otherdata' => [],
        ];
    }
}
