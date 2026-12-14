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
 * Helpers for the upgrade steps of block_elediaai_tutor.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Retire the setting "Question analytics retention (days)" (ai_suite#251).
 *
 * No code ever read block_elediaai_tutor/analyticsretentiondays; recorded
 * questions are deleted after local_elediaai_core/turn_retentiondays by the
 * core's task prune_turns. An administrator who changed the tutor value wanted
 * a shorter retention, so the tutor value is handed to the core only if it is
 * positive, differs from the old default 180 and is shorter than what the core
 * keeps now. A missing core value counts as the core default 90, a core value
 * of 0 (keep indefinitely) as longer than any positive value. A longer period
 * is never handed over. The tutor setting is removed in every case. Safe to run
 * more than once.
 *
 * @return bool True if the value was handed to the core.
 */
function block_elediaai_tutor_retire_analytics_retention(): bool {
    $value = get_config('block_elediaai_tutor', 'analyticsretentiondays');
    $core = get_config('local_elediaai_core', 'turn_retentiondays');

    $adopted = false;
    if ($value !== false && $value !== '') {
        $days = (int) $value;
        $coredays = ($core === false || $core === '') ? 90 : max(0, (int) $core);
        $shorter = $coredays === 0 || $days < $coredays;
        if ($days > 0 && $days !== 180 && $shorter) {
            set_config('turn_retentiondays', $days, 'local_elediaai_core');
            $adopted = true;
        }
    }

    unset_config('analyticsretentiondays', 'block_elediaai_tutor');
    return $adopted;
}


/**
 * Create the anonymous usage table (task33) unless it exists (as install.xml has it).
 *
 * Used by the upgrade step 2026112909 and, again, by 2026120103 for sites coming from
 * 1.1.5 (2026120102), whose version lies above 2026112909 so the original step never runs.
 *
 * @return void
 */
function block_elediaai_tutor_create_usage_table(): void {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('block_elediaai_tutor_usage');
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('blockinstanceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('eventname', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
    $table->add_field('eventvalue', XMLDB_TYPE_CHAR, '32');
    $table->add_field('askerkey', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL);
    $table->add_field('daystart', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_index('courseid-daystart', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'daystart']);
    $table->add_index('eventname-daystart', XMLDB_INDEX_NOTUNIQUE, ['eventname', 'daystart']);
    if (!$dbman->table_exists($table)) {
        $dbman->create_table($table);
    }
}

/**
 * Create the feedback table (task45) unless it exists (as install.xml has it).
 *
 * Used by the upgrade step 2026113014 and, again, by 2026120103 for sites coming from
 * 1.1.5 (2026120102), whose version lies above 2026113014 so the original step never runs.
 *
 * @return void
 */
function block_elediaai_tutor_create_feedback_table(): void {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('block_elediaai_tutor_feedback');
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('blockinstanceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('threadid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('messageid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('rating', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL);
    $table->add_field('reason', XMLDB_TYPE_CHAR, '20');
    $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
    $table->add_index('userid-messageid', XMLDB_INDEX_UNIQUE, ['userid', 'messageid']);
    $table->add_index('courseid-timemodified', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timemodified']);
    $table->add_index('contextid', XMLDB_INDEX_NOTUNIQUE, ['contextid']);
    if (!$dbman->table_exists($table)) {
        $dbman->create_table($table);
    }
}

/**
 * Create the log of the pilot's hints (task58) unless it exists (as install.xml has it).
 *
 * Used by the upgrade step 2026113027 and, again, by 2026120103 for sites coming from
 * 1.1.5 (2026120102), whose version lies above 2026113027 so the original step never runs.
 *
 * @return void
 */
function block_elediaai_tutor_create_nudgelog_table(): void {
    global $DB;

    $dbman = $DB->get_manager();
    $table = new xmldb_table('block_elediaai_tutor_nudgelog');
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
    $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('blockinstanceid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('occasion', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL);
    $table->add_field('objectid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
    $table->add_field('clicked', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
    $table->add_index('userid-courseid-occasion-objectid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid', 'occasion', 'objectid']);
    $table->add_index('userid-timecreated', XMLDB_INDEX_NOTUNIQUE, ['userid', 'timecreated']);
    $table->add_index('courseid-timecreated', XMLDB_INDEX_NOTUNIQUE, ['courseid', 'timecreated']);
    if (!$dbman->table_exists($table)) {
        $dbman->create_table($table);
    }
}
