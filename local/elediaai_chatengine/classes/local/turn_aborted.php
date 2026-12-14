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
 * Signal that the person stopped the answer being produced (feat10, task02).
 *
 * Thrown by the fragment callback {@see turn_abort::watch()} returns and caught
 * where the engine calls the backend, which then keeps what arrived so far as
 * an aborted answer. Never meant to reach a caller: it is control flow across
 * the transport, not an error to report, which is why it is no
 * `moodle_exception`.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class turn_aborted extends \RuntimeException {
    /**
     * Constructor.
     *
     * @param string|null $requestid The X-Request-ID of the request that was stopped, when the
     *        backend sent one (ai_suite#192): the stopped answer is kept and may be rated.
     * @param \Throwable|null $previous The signal this one carries on, if any.
     */
    public function __construct(
        /** @var string|null The X-Request-ID of the stopped request, or null. */
        public readonly ?string $requestid = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct('The person stopped the answer.', 0, $previous);
    }
}
