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
 * eLeDia.ai feature provider for local_literag.
 *
 * @package    local_literag
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_literag\elediaai_core;

use local_elediaai_core\feature\descriptor;
use local_elediaai_core\feature\registry;
use local_elediaai_core\feature\feature_provider as feature_provider_contract;
use moodle_url;

/**
 * Announces this plugin to the AI Suite dashboard.
 *
 * The suite is only a soft dependency: without local_elediaai_core the
 * descriptor class is absent, the registry that would load this file does not
 * exist either, and get_descriptors() degrades to an empty result.
 */
final class feature_provider implements feature_provider_contract {
    #[\Override]
    public static function get_descriptors(): array {
        if (!class_exists(descriptor::class)) {
            return [];
        }

        return [
            new descriptor(
                id: 'literag',
                kind: descriptor::KIND_PAGE,
                component: 'local_literag',
                name: get_string('suite_feature_name', 'local_literag'),
                description: get_string('suite_feature_desc', 'local_literag'),
                // Keine eigene Werkzeugseite: LiteRAG arbeitet im Hintergrund.
                // Bis 1.1.8 stand hier die Hilfeseite -- die Kachel oeffnete
                // dann ein Handbuch, als waere es das Werkzeug. Die Hilfe
                // bekommt ein eigenes Doku-Symbol auf der Kachel.
                launchurl: null,
                icon: 'server',
                purpose: registry::PURPOSE_MATERIAL,
                imagename: 'feature_literag',
                capability: 'local/literag:manage',
                configurl: new moodle_url('/admin/settings.php', ['section' => 'local_literag']),
                usagehint: get_string('suite_feature_usage', 'local_literag'),
                detaildescription: get_string('suite_feature_detail', 'local_literag'),
                keyfeatures: [
                    get_string('suite_feature_key_1', 'local_literag'),
                    get_string('suite_feature_key_2', 'local_literag'),
                    get_string('suite_feature_key_3', 'local_literag'),
                ],
            ),
        ];
    }
}
