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
 * A person's wish to stop an answer that is still being produced (feat10, task02).
 *
 * Two requests are involved and they never meet: the one producing the answer
 * (the stream or the buffered call) and the one asking to stop it
 * (`local_elediaai_chatengine_abort_turn`). They meet in the application cache,
 * under a key made of the person and a turn key the panel chose for the turn.
 * The person is part of the key, so a turn key that leaked does not let anybody
 * else stop the turn: their wish is filed under their own name.
 *
 * The producing request looks at the wish while fragments arrive, at most every
 * {@see self::CHECK_INTERVAL} seconds, and once more before it stores the turn.
 * PHP itself only notices that the browser has gone when it writes to it; a
 * proxy that buffers the stream hides even that, which is why the wish is filed
 * here and not left to `connection_aborted()`.
 *
 * @package    local_elediaai_chatengine
 * @copyright  2026 Christopher Reimann, eLeDia GmbH <christopher.reimann@eledia.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class turn_abort {
    /** @var string The cache the wishes are filed in. */
    private const CACHE = 'abortedturns';

    /** @var int The longest turn key accepted. */
    public const MAX_LENGTH = 40;

    /** @var float Seconds between two looks at the wish while an answer streams. */
    public const CHECK_INTERVAL = 0.25;

    /**
     * A turn key as the engine accepts it, or '' for none.
     *
     * The panel picks the key; anything outside letters, digits, '-' and '_'
     * or longer than {@see self::MAX_LENGTH} is treated as no key at all, so
     * the turn runs exactly as a turn without one.
     *
     * @param string $turnkey The key as received.
     * @return string The key, or ''.
     */
    public static function normalise(string $turnkey): string {
        $turnkey = trim($turnkey);
        if ($turnkey === '' || \core_text::strlen($turnkey) > self::MAX_LENGTH) {
            return '';
        }
        return clean_param($turnkey, PARAM_ALPHANUMEXT) === $turnkey ? $turnkey : '';
    }

    /**
     * File the wish to stop a turn.
     *
     * @param int $userid Whose turn.
     * @param string $turnkey The turn key the panel sent the turn with.
     * @return void
     */
    public static function request(int $userid, string $turnkey): void {
        $turnkey = self::normalise($turnkey);
        if ($turnkey === '') {
            return;
        }
        \cache::make('local_elediaai_chatengine', self::CACHE)->set(self::key($userid, $turnkey), 1);
    }

    /**
     * Whether somebody asked to stop this turn.
     *
     * @param int $userid Whose turn.
     * @param string $turnkey The turn key.
     * @return bool
     */
    public static function is_requested(int $userid, string $turnkey): bool {
        $turnkey = self::normalise($turnkey);
        if ($turnkey === '') {
            return false;
        }
        return (bool) \cache::make('local_elediaai_chatengine', self::CACHE)->get(self::key($userid, $turnkey));
    }

    /**
     * Forget the wish, once the turn is stored.
     *
     * @param int $userid Whose turn.
     * @param string $turnkey The turn key.
     * @return void
     */
    public static function clear(int $userid, string $turnkey): void {
        $turnkey = self::normalise($turnkey);
        if ($turnkey === '') {
            return;
        }
        \cache::make('local_elediaai_chatengine', self::CACHE)->delete(self::key($userid, $turnkey));
    }

    /**
     * Wrap a fragment callback so that it stops the turn on request.
     *
     * The wrapper forwards every fragment and keeps the text forwarded so far
     * in `$received`, which is what an aborted turn stores. Before it forwards
     * one it looks, at most every {@see self::CHECK_INTERVAL} seconds, whether
     * the person asked to stop or the browser has gone; then it throws
     * {@see turn_aborted}. Thrown from inside the transport, that ends the
     * connection to the backend too (see `curl_transport::post_streaming()`).
     *
     * A reset (a retried attempt) empties `$received`, as it empties the panel.
     *
     * @param callable $ondelta The callback to protect, called as (string $text, bool $reset).
     * @param int $userid Whose turn.
     * @param string $turnkey The turn key.
     * @param string $received Filled with the text forwarded so far.
     * @return \Closure The wrapper, with the same signature.
     */
    public static function watch(callable $ondelta, int $userid, string $turnkey, string &$received): \Closure {
        $lastlook = 0.0;
        return static function (
            string $delta,
            bool $reset = false
        ) use (
            $ondelta,
            $userid,
            $turnkey,
            &$received,
            &$lastlook
        ): void {
            $now = microtime(true);
            if ($now - $lastlook >= self::CHECK_INTERVAL) {
                $lastlook = $now;
                if (connection_aborted() || self::is_requested($userid, $turnkey)) {
                    throw new turn_aborted();
                }
            }
            if ($reset) {
                $received = '';
            } else {
                $received .= $delta;
            }
            $ondelta($delta, $reset);
        };
    }

    /**
     * The cache key for one person's turn.
     *
     * Hashed, because a turn key may contain '-', which a simple key may not.
     *
     * @param int $userid Whose turn.
     * @param string $turnkey The turn key.
     * @return string
     */
    private static function key(int $userid, string $turnkey): string {
        return $userid . '_' . sha1($turnkey);
    }
}
