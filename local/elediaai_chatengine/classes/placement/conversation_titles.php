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

namespace local_elediaai_chatengine\placement;

/**
 * Opt-in: the placement names a new conversation after its first question.
 *
 * Without it a conversation has no title until somebody sets one through
 * `local_elediaai_chatengine_set_conversation_title`, and a title that is
 * cleared is simply gone. A placement that implements it is asked once, when a
 * conversation receives its first turn, and again when a title is cleared: the
 * conversation then falls back to the default for its first question instead
 * of to nothing.
 *
 * A separate interface rather than a method on {@see placement}, for the same
 * reason as {@see user_request_framing}: a placement that says nothing keeps
 * working unchanged, including one outside this repository (feat10, adr07).
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface conversation_titles {
    /**
     * The title a conversation gets from its first question.
     *
     * The result is stored as plain text and cut to 255 characters by the
     * engine ({@see \local_elediaai_chatengine\local\thread_store::set_title()});
     * an empty string or null leaves the conversation without a title.
     *
     * @param int $instanceid The placement's instance id, as the engine passes it.
     * @param string $firstmessage The first question of the conversation, as typed.
     * @return string|null The title, or null for none.
     */
    public function default_title(int $instanceid, string $firstmessage): ?string;
}
