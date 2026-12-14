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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_elediaai_core\local;

use core\di;
use core\http_client;
use GuzzleHttp\Exception\ConnectException;

/**
 * A time limit for one AI call and, after a timeout, exactly one more try (#216, follows #184).
 *
 * The core AI providers send through `\core\di::get(http_client::class)`. For one attempt the client in the
 * container is swapped for one with a time limit and put back in `finally`; nothing else sees the swapped client.
 * `aiprovider_eledia` honours the limit of the client and reports a timeout with error code {@see self::TIMEOUT_CODE}.
 *
 * Only a timeout earns a second try. An HTTP error, a quota refusal or a missing provider would fail the same
 * way again.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class ai_call_policy {
    /** @var int Error code of an AI response that ended in a timeout (set by `aiprovider_eledia`). */
    public const TIMEOUT_CODE = 504;

    /** @var int Time limit for establishing the connection in seconds. */
    public const CONNECT_TIMEOUT = 10;

    /** @var int Attempts in total: the first one and one retry after a timeout. */
    public const MAX_ATTEMPTS = 2;

    /**
     * A whole-number setting inside its range, otherwise the default.
     *
     * @param string $component Plugin component.
     * @param string $name Setting name.
     * @param int $default Value for an empty, invalid or out-of-range setting.
     * @param int $min Lowest accepted value.
     * @param int $max Highest accepted value.
     * @return int
     */
    public static function bounded_setting(string $component, string $name, int $default, int $min, int $max): int {
        $value = trim((string) get_config($component, $name));
        if ($value === '' || !ctype_digit($value)) {
            return $default;
        }
        $seconds = (int) $value;
        return ($seconds < $min || $seconds > $max) ? $default : $seconds;
    }

    /**
     * Run the attempt with a time limit, and once more if the first one timed out.
     *
     * A timeout shows up either as an exception or, with `aiprovider_eledia`, as a failed response with the code
     * {@see self::TIMEOUT_CODE}. After the last attempt the response is returned as it is, so the caller reports it.
     *
     * @param callable $attempt Performs one AI call and returns its result.
     * @param int $timeout Time limit per attempt in seconds.
     * @return mixed The result of the last attempt.
     * @throws \Throwable The exception of the last attempt.
     */
    public static function run(callable $attempt, int $timeout): mixed {
        for ($try = 1;; $try++) {
            try {
                $result = self::with_timeout($attempt, $timeout);
            } catch (\Throwable $e) {
                if ($try >= self::MAX_ATTEMPTS || !self::is_timeout($e)) {
                    throw $e;
                }
                debugging('AI request timed out, trying once more: ' . $e->getMessage(), DEBUG_DEVELOPER);
                continue;
            }
            if ($try < self::MAX_ATTEMPTS && self::is_timeout_response($result)) {
                debugging('AI request timed out, trying once more', DEBUG_DEVELOPER);
                continue;
            }
            return $result;
        }
    }

    /**
     * Run the attempt while the container hands out a client with a time limit.
     *
     * @param callable $attempt
     * @param int $timeout Time limit in seconds.
     * @return mixed The attempt's result.
     */
    public static function with_timeout(callable $attempt, int $timeout): mixed {
        $original = di::get(http_client::class);
        di::set(http_client::class, self::make_client($timeout));
        try {
            return $attempt();
        } finally {
            di::set(http_client::class, $original);
        }
    }

    /**
     * A core HTTP client with a time limit for the whole request and for the connection.
     *
     * @param int $timeout Time limit in seconds.
     * @return http_client
     */
    public static function make_client(int $timeout): http_client {
        return new http_client([
            'timeout' => $timeout,
            'connect_timeout' => min(self::CONNECT_TIMEOUT, $timeout),
        ]);
    }

    /**
     * Whether the result is a failed AI response that ended in a timeout.
     *
     * @param mixed $result Result of an attempt.
     * @return bool
     */
    public static function is_timeout_response(mixed $result): bool {
        return $result instanceof \core_ai\aiactions\responses\response_base
            && !$result->get_success()
            && (int) $result->get_errorcode() === self::TIMEOUT_CODE;
    }

    /**
     * Whether the exception, or one in its chain, is a timeout of the HTTP request.
     *
     * Guzzle reports cURL error 28 as a `ConnectException`, also when the time ran out while waiting for the
     * answer. A `ConnectException` for a refused connection or an unknown host is not a timeout.
     *
     * @param \Throwable $e
     * @return bool
     */
    public static function is_timeout(\Throwable $e): bool {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if (preg_match('/cURL error 28\b/i', $current->getMessage())) {
                return true;
            }
            if ($current instanceof ConnectException) {
                $context = $current->getHandlerContext();
                if ((int) ($context['errno'] ?? 0) === 28 || stripos($current->getMessage(), 'timed out') !== false) {
                    return true;
                }
            }
        }
        return false;
    }
}
