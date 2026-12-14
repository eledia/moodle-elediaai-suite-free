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
 * External functions of the AI Suite core.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_elediaai_core_set_feature_enabled' => [
        'classname' => 'local_elediaai_core\external\set_feature_enabled',
        'description' => 'Switch a suite feature on or off from its dashboard tile.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'moodle/site:config',
    ],
    // Die Zeile (#275): laedt beim Oeffnen einmal, was die Person finden kann.
    'local_elediaai_core_palette_index' => [
        'classname' => 'local_elediaai_core\external\palette_index',
        'description' => 'What the line can find for the current person: own courses, the steps of the page\'s course, actions.',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
