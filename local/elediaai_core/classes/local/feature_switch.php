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
 * Switching a feature on or off from the dashboard.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\local;

use local_elediaai_core\feature\registry;

/**
 * The one rule behind the switch on a dashboard tile.
 *
 * Two doors lead here -- the form post in `index.php` for a browser without
 * JavaScript, and the external function `local_elediaai_core_set_feature_enabled`
 * for the module -- and both must refuse the same things. Written once, so the
 * two cannot drift into two different answers.
 *
 * The value is the same config the settings page writes
 * (`local_elediaai_core/feature_<id>_enabled`). The settings page logs its
 * changes in Moodle's config log; this does too, so a switch flipped on a tile
 * is as traceable as one flipped in the admin tree.
 */
final class feature_switch {
    /** @var string Who may switch features. */
    public const CAPABILITY = 'moodle/site:config';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Whether the current user may switch features at all.
     *
     * @return bool
     */
    public static function can_switch(): bool {
        return has_capability(self::CAPABILITY, \core\context\system::instance());
    }

    /**
     * Whether a tile for this feature carries a switch.
     *
     * Not for the AI marking (a legal duty, {@see registry::is_switchable()})
     * and not for a placeholder: there is nothing installed to switch.
     *
     * @param \local_elediaai_core\feature\descriptor $descriptor
     * @return bool
     */
    public static function has_switch(\local_elediaai_core\feature\descriptor $descriptor): bool {
        return registry::is_switchable($descriptor->id) && !registry::is_placeholder($descriptor);
    }

    /**
     * Switch a feature on or off, after checking everything.
     *
     * @param string $featureid Feature id as sent by the client.
     * @param bool $enabled The state asked for.
     * @return bool The state now stored.
     * @throws \required_capability_exception Without `moodle/site:config`.
     * @throws \moodle_exception For an unknown feature, or one without a switch.
     */
    public static function set(string $featureid, bool $enabled): bool {
        require_capability(self::CAPABILITY, \core\context\system::instance());

        $all = registry::all();
        if ($featureid === '' || !isset($all[$featureid])) {
            throw new \moodle_exception('feature_notfound', 'local_elediaai_core');
        }
        if (!self::has_switch($all[$featureid])) {
            throw new \moodle_exception('feature_notswitchable', 'local_elediaai_core');
        }

        $name = 'feature_' . $featureid . '_enabled';
        $old = get_config('local_elediaai_core', $name);
        $new = $enabled ? '1' : '0';
        if ($old === false || (string) $old !== $new) {
            registry::set_enabled($featureid, $enabled);
            add_to_config_log($name, $old === false ? null : (string) $old, $new, 'local_elediaai_core');
        }

        return registry::is_enabled($featureid);
    }
}
