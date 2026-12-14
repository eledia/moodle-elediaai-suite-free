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
 * Upgrade steps for the AI chat engine.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Perform the upgrade.
 *
 * @param int $oldversion The currently installed version.
 * @return bool Always true.
 */
function xmldb_local_elediaai_chatengine_upgrade(int $oldversion): bool {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026082702) {
        // The block_elediaai_chat plugin was removed rather than converted: its placement
        // is now the tutor block in its ungrounded configuration. The other
        // three chat plugins drop their own conversation tables in their own
        // upgrade steps, but a deleted plugin has no upgrade step left to run,
        // and Moodle cannot read a schema from a directory that is gone. The
        // successor therefore clears the remains, or they stay in the database
        // for good.
        foreach (['block_elediaai_chat_msg', 'block_elediaai_chat_thread'] as $tablename) {
            $table = new xmldb_table($tablename);
            if ($dbman->table_exists($table)) {
                $dbman->drop_table($table);
            }
        }
        // Its settings would otherwise linger in the config table, where an
        // administrator would keep finding a plugin that no longer exists.
        $DB->delete_records('config_plugins', ['plugin' => 'block_elediaai_chat']);

        upgrade_plugin_savepoint(true, 2026082702, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026082800) {
        // Named chat designs, so one look can be defined once and pointed at
        // from every chat surface. Nothing is applied by default: a site that
        // defines no design, and an instance that picks none, keep the built-in
        // look they had before this existed.
        $table = new xmldb_table('local_elediaai_chateng_design');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
            $table->add_field('shortname', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL);
            $table->add_field('description', XMLDB_TYPE_TEXT);
            $table->add_field('tokens', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('shortname', XMLDB_KEY_UNIQUE, ['shortname']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026082800, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026083102) {
        // Where an answer came from, kept with the turn. The citations were
        // already stored, but the origin was not, so a reloaded conversation
        // could not tell a grounded answer from an ungrounded one — and an
        // answer read out of Moodle through the connector carries no citations
        // at all, which made it indistinguishable from the model talking to
        // itself. Existing turns stay null: the origin they had was never
        // recorded and must not be guessed after the fact.
        $table = new xmldb_table('local_elediaai_chateng_msg');
        $field = new xmldb_field('origin', XMLDB_TYPE_CHAR, '16', null, null, null, null, 'sources');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026083102, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026101400) {
        // The default request timeout went from 30 to 120 seconds (#38). A
        // site still on the old default never chose 30 -- it inherited it --
        // so it follows the new default. A value an administrator entered on
        // purpose stays as it is, even when it is shorter.
        if ((string) get_config('local_elediaai_chatengine', 'requesttimeout') === '30') {
            set_config('requesttimeout', 120, 'local_elediaai_chatengine');
        }

        upgrade_plugin_savepoint(true, 2026101400, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026101401) {
        // The tool names are fixed in code now (#54). What the old name settings
        // still say is whether a site used an optional tool at all: a name
        // meant yes, an empty field meant no. That answer is carried over, so
        // the upgrade switches nothing on or off by itself. Where no old value
        // exists, the defaults of the new switches apply.
        foreach (array_keys(\local_elediaai_chatengine\local\connection::OPTIONAL_TOOL_DEFAULTS) as $key) {
            $legacy = get_config('local_elediaai_chatengine', 'tool_' . $key);
            if ($legacy !== false && get_config('local_elediaai_chatengine', 'enabletool_' . $key) === false) {
                set_config('enabletool_' . $key, trim((string) $legacy) !== '' ? 1 : 0, 'local_elediaai_chatengine');
            }
        }
        foreach (array_keys(\local_elediaai_chatengine\local\connection::TOOLS) as $key) {
            unset_config('tool_' . $key, 'local_elediaai_chatengine');
        }

        upgrade_plugin_savepoint(true, 2026101401, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026112600) {
        // Deleting a conversation from the history used to empty it only, and
        // every such thread stayed in the list as an empty row (#256). Those
        // remains go: no turn, no backend conversation id. A thread used
        // within the last day is left alone -- it may have been opened by a
        // turn that is still waiting for its answer, and that turn is only
        // written once the answer is there. The scenario activity keeps a row
        // of its own for every thread, so its threads are not touched here.
        \local_elediaai_chatengine\local\thread_store::delete_empty(time() - DAYSECS, ['mod_elli']);

        upgrade_plugin_savepoint(true, 2026112600, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026112904) {
        // An answer the person stopped while it was being produced is kept
        // with the text received up to then, and marked (feat10, task02). Every
        // turn recorded before this was a complete one, so 0 is the truth for
        // all of them.
        $table = new xmldb_table('local_elediaai_chateng_msg');
        $field = new xmldb_field('aborted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'origin');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026112904, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026120101) {
        // 1.8.0 joins two lines that grew apart after 1.6.9: 1.6.10-1.6.12 on
        // 52 and 1.7.x on the tutor branch. A site on 1.6.11 (2026113010) or
        // 1.6.12 (2026120100) is already past the step above and never got
        // the stop marker; the same field, guarded, closes that path. On 1.7.x
        // the field is there and nothing happens.
        $table = new xmldb_table('local_elediaai_chateng_msg');
        $field = new xmldb_field('aborted', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0', 'origin');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026120101, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026120901) {
        // 2026120901, not 2026120900: 1.8.4 (#339) took that number on 52, and
        // a site on 1.8.4 has to run this step.
        //
        // Every tutor_chat request is sent with an id of its own, and the
        // answer keeps it, so a learner's rating can name the answer at the
        // agent (ai_suite#192). Answers stored before this have no id: they
        // can still be rated locally, the rating just does not reach the agent.
        $table = new xmldb_table('local_elediaai_chateng_msg');
        $field = new xmldb_field('requestid', XMLDB_TYPE_CHAR, '32', null, null, null, null, 'aborted');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026120901, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026120902) {
        // 1.10.0 books the agent's background usage (ai_suite#225) into the
        // existing quota counters and turn log. No table changes: the step
        // only marks the version, so the chain ends where version.php does.
        upgrade_plugin_savepoint(true, 2026120902, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026120904) {
        // 1.10.2 books background usage without counting it as a request
        // (ai_suite#225, needs core 1.14.6). No table changes; the step marks
        // the version, as 1.10.1 (2026120903) should have, so the chain ends
        // where version.php does.
        upgrade_plugin_savepoint(true, 2026120904, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026121000) {
        // 1.10.3 gives the documentation a reading rule on the core's help
        // page (needs core 1.14.7). No table changes; the step marks the
        // version, so the chain ends where version.php does.
        upgrade_plugin_savepoint(true, 2026121000, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026121001) {
        // 1.11.0 reads embedding_tokens in usage and background_usage
        // (ai_suite#225) and books them as input with the prompt tokens. No
        // table changes; the step marks the version, so the chain ends where
        // version.php does.
        upgrade_plugin_savepoint(true, 2026121001, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026121100) {
        // 1.11.1 renders a bullet list written right under a numbered line as
        // a list (markdown_renderer). No table changes; the step marks the
        // version, so the chain ends where version.php does.
        upgrade_plugin_savepoint(true, 2026121100, 'local', 'elediaai_chatengine');
    }

    if ($oldversion < 2026121400) {
        // 1.11.2 carries guest turns by a technical guest account instead of
        // the site guest, for whom no callback token can be issued
        // (ai_suite#366). Created here for existing sites; idempotent.
        \local_elediaai_chatengine\local\guest_account::get_or_create();
        upgrade_plugin_savepoint(true, 2026121400, 'local', 'elediaai_chatengine');
    }

    return true;
}
