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
 * Who may read the chat engine's documentation on the suite's help page.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_chatengine\elediaai_core;

use local_elediaai_core\local\doc_access_provider as doc_access_provider_contract;

/**
 * The rule of the engine's only page: `moodle/site:config` in the system context.
 *
 * The engine has no tile and no page of its own except its settings page,
 * which Moodle shows to whoever holds `moodle/site:config` (`$hassiteconfig`
 * in settings.php). Teachers and learners meet the engine only inside a
 * placement (AI chat, tutor, Elli), and those carry their own documentation.
 * The engine has no course pages, so a course changes nothing.
 */
final class doc_access_provider implements doc_access_provider_contract {
    /** @var string The right behind the engine's settings page. */
    public const CAPABILITY = 'moodle/site:config';

    /**
     * The context the current user may read the documentation in, or null.
     *
     * @param \stdClass|null $course Ignored; the documentation is a site page.
     * @return \core\context|null
     */
    public static function context(?\stdClass $course): ?\core\context {
        $context = \core\context\system::instance();
        return has_capability(self::CAPABILITY, $context) ? $context : null;
    }
}
