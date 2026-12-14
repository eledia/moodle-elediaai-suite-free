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

namespace block_elediaai_tutor\event;

use core\event\base;

/**
 * Event fired when the connector provisions a user-scoped Moodle MCP token.
 *
 * Deprecated (q22, task32): the token is provisioned by the chat engine, which
 * logs \local_elediaai_chatengine\event\token_provisioned. The block no
 * longer triggers this event; the class stays so existing log entries can
 * still be read.
 *
 * Records only the owning user and target service id; the token value is never
 * included. The MCP plugin records its own token_created audit event in
 * addition to this.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class token_provisioned extends base {
    /**
     * Initialise event data.
     *
     * @return void
     */
    protected function init(): void {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Return the localised event name.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('event_token_provisioned', 'block_elediaai_tutor');
    }

    /**
     * Return a human-readable description of the event.
     *
     * @return string
     */
    public function get_description(): string {
        $serviceid = (int) ($this->other['serviceid'] ?? 0);
        return "A Moodle MCP token was provisioned for the user with id '{$this->relateduserid}' "
            . "on service id $serviceid via the eLeDia.ai Tutor connector.";
    }

    /**
     * The block's own token event is superseded by the chat engine's.
     *
     * @return bool
     */
    public static function is_deprecated(): bool {
        return true;
    }

    /**
     * Validate the event data before dispatch.
     *
     * @return void
     */
    protected function validate_data(): void {
        parent::validate_data();
        if (empty($this->relateduserid)) {
            throw new \coding_exception('token_provisioned event requires relateduserid');
        }
    }
}
