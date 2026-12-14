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
 * Upgrade helper: start pages that pointed at the removed tutor home.
 *
 * @package    block_elediaai_tutor
 * @copyright  2026 eLeDia GmbH, Berlin
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace block_elediaai_tutor\local;

/**
 * Resets start pages that still point at the removed page /blocks/elediaai_tutor/home.php.
 *
 * Bis 1.0.35 bot der Block seine Startseite ("AI-Home") ueber den Hook
 * extend_default_homepage als Auswahl unter "Startseite fuer Nutzer" an.
 * Moodle speichert eine solche Auswahl als lokale URL, in der Website-
 * Einstellung defaulthomepage wie in der Nutzereinstellung
 * user_home_page_preference. Seit 1.1.0 gibt es die Seite nicht mehr
 * (ai_suite#305); wer sie gewaehlt hatte, landete nach dem Anmelden auf
 * einer 404. Die Website faellt auf das Dashboard zurueck, die Einstellung
 * einzelner Nutzer wird geloescht, sodass fuer sie wieder die Vorgabe der
 * Website gilt. Was auf etwas anderes zeigt, bleibt, wie es ist.
 */
final class homepage_cleanup {
    /** @var string The local URL Moodle stored for the removed start page. */
    public const URL = '/blocks/elediaai_tutor/home.php';

    /** @var string The user preference Moodle keeps a personal start page in. */
    private const PREFERENCE = 'user_home_page_preference';

    /**
     * Reset the site default and every user preference that points at the removed page.
     *
     * @return array{site: bool, users: int} Whether the site default was reset, and for how many users.
     */
    public static function run(): array {
        global $CFG, $DB;

        $site = false;
        if (isset($CFG->defaulthomepage) && self::points_at_home((string) $CFG->defaulthomepage)) {
            set_config('defaulthomepage', HOMEPAGE_MY);
            $site = true;
        }

        $select = 'name = :name AND ' . $DB->sql_like('value', ':prefix');
        $records = $DB->get_records_select('user_preferences', $select, [
            'name' => self::PREFERENCE,
            'prefix' => $DB->sql_like_escape(self::URL) . '%',
        ], '', 'id, userid, value');

        $users = 0;
        foreach ($records as $record) {
            if (!self::points_at_home((string) $record->value)) {
                continue;
            }
            $DB->delete_records('user_preferences', ['id' => $record->id]);
            mark_user_preferences_changed((int) $record->userid);
            $users++;
        }

        return ['site' => $site, 'users' => $users];
    }

    /**
     * Whether a stored start page is the removed page, with or without a query string.
     *
     * @param string $value Stored value.
     * @return bool
     */
    private static function points_at_home(string $value): bool {
        return $value === self::URL || str_starts_with($value, self::URL . '?');
    }
}
