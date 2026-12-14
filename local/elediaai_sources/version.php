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
 * Plugin version and other metadata.
 *
 * @package    local_elediaai_sources
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026120900;
$plugin->requires  = 2024100700;
$plugin->supported = [405, 502];
$plugin->component = 'local_elediaai_sources';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.6.12';

// Die Design-Token der Suite (--eai-*, --font-size-*) stehen in
// local_elediaai_core; dieses Plugin liest sie ohne Rueckfallwert. Ohne Core
// gaebe es keine Skala, also ist die Abhaengigkeit echt und nicht kosmetisch
// (adr05, task22).
$plugin->dependencies = [
    // Der Feature-Schalter registry::require_enabled() (K2) kam mit 2026092800,
    // das Aufloesen relativer Bildpfade auf der Hilfeseite mit 2026112501.
    // 2026120901: Kern 1.14.7, die Hilfe liegt auf doc.php des Kerns
    // (feature_docs::help_url(), doc_access_provider), help.php ist weg.
    'local_elediaai_core' => 2026120901,
];
