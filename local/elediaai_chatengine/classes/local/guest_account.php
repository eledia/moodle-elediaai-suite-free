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

namespace local_elediaai_chatengine\local;

/**
 * The technical account that carries guest turns to the backend (ai_suite#366).
 *
 * A visitor at a guest link has no Moodle account, but every backend turn
 * needs a callback token, and both the MCP server and LiteRAG refuse one for
 * the site guest (`core_user::require_active_user()`). Rather than weaken
 * those checks, guest turns are carried by this dedicated account -- the same
 * pattern as {@see service_user}: webservice-only auth (no interactive login),
 * no role assignments, no enrolments.
 *
 * All guests share it. That is only safe because the engine keeps everything
 * that would tell one guest from another on the Moodle side and never lets
 * the shared identity carry it: the conversation is bound to the guest's
 * session key, and a guest turn goes out without tools, without long-term
 * memory and with an explicit course scope ({@see \local_elediaai_chatengine\chat_service}).
 * Nothing may ever enrol this account or give it a role; it would widen what
 * every guest is answered from.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class guest_account {
    /** @var string Fixed username of the guest account. */
    public const USERNAME = 'elediaai_guest_service';

    /**
     * Shortest guest key a guest turn is accepted with.
     *
     * The key is the only thing that tells one guest's conversation from
     * another's, so it has to be unguessable. mod_elli issues 40 random
     * characters per browser session.
     */
    public const MIN_GUESTKEY_LENGTH = 32;

    /**
     * The id of the guest account, creating it on first use.
     *
     * @return int The user id.
     */
    public static function id(): int {
        return (int) self::get_or_create()->id;
    }

    /**
     * Fetch the guest account, creating it on first use.
     *
     * Idempotent: install, upgrade and the first guest turn may all call it.
     *
     * @return \stdClass The user record.
     */
    public static function get_or_create(): \stdClass {
        global $CFG;

        $existing = self::find();
        if ($existing) {
            return $existing;
        }

        require_once($CFG->dirroot . '/user/lib.php');
        $host = parse_url($CFG->wwwroot, PHP_URL_HOST) ?: 'localhost';
        $record = (object) [
            'username' => self::USERNAME,
            // Webservice-only auth: the account can never log in interactively.
            // Not "nologin": LiteRAG's token check refuses that auth outright.
            'auth' => 'webservice',
            'firstname' => 'eLeDia.ai Gastzugang',
            'lastname' => 'Service',
            'email' => self::USERNAME . '@' . $host,
            'confirmed' => 1,
            'policyagreed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ];

        try {
            $userid = user_create_user($record, false, true);
        } catch (\Throwable $e) {
            // Lost a race against a concurrent run: use the winner's account.
            $existing = self::find();
            if ($existing) {
                return $existing;
            }
            throw $e;
        }

        return \core_user::get_user($userid, '*', MUST_EXIST);
    }

    /**
     * Whether a guest key is fit to bind a conversation to.
     *
     * @param string|null $guestkey The key.
     * @return bool
     */
    public static function is_usable_key(?string $guestkey): bool {
        return $guestkey !== null && strlen(trim($guestkey)) >= self::MIN_GUESTKEY_LENGTH;
    }

    /**
     * The account, if it exists.
     *
     * @return \stdClass|null
     */
    private static function find(): ?\stdClass {
        global $CFG, $DB;

        $record = $DB->get_record('user', [
            'username' => self::USERNAME,
            'mnethostid' => $CFG->mnet_localhost_id,
            'deleted' => 0,
        ]);

        return $record ?: null;
    }
}
