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

namespace block_elediaai_tutor\local;

use local_elediaai_chatengine\local\message;
use local_elediaai_chatengine\local\thread_store;

/**
 * One tutor conversation as a Markdown file (task48, feat14.AC13).
 *
 * Aus dem, was gespeichert ist – keine neue KI-Anfrage: Überschrift mit dem
 * Titel, Datum des Exports und des Gesprächsbeginns, der Hinweis, dass die
 * Antworten KI-erzeugt sind, dann alle Fragen und Antworten in ihrer
 * Reihenfolge. Jede Antwort trägt ihre Herkunftszeile („KI · aus 2
 * Kursquellen“, dieselben Wörter wie im Fenster) und ihre Quellen mit Titel
 * und Adresse. Nur das eigene Gespräch der Person im Tutor; alles andere wird
 * gleich abgelehnt, ohne zu verraten, ob es das Gespräch gibt.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class conversation_export {
    /** @var string The placement whose conversations this exports. */
    public const PLACEMENT = 'block_elediaai_tutor';

    /** @var int Longest file name, without the extension. */
    private const FILENAME_LENGTH = 100;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The person's own tutor conversation, or an exception.
     *
     * @param int $threadid The conversation.
     * @param int $userid The person asking for it.
     * @return \stdClass The thread record.
     * @throws \moodle_exception export_notyours for anything but an own tutor conversation.
     */
    public static function thread(int $threadid, int $userid): \stdClass {
        $thread = $userid > 0 ? thread_store::owned($threadid, $userid) : null;
        if ($thread === null || (string) $thread->placement !== self::PLACEMENT) {
            throw new \moodle_exception('export_notyours', 'block_elediaai_tutor');
        }
        return $thread;
    }

    /**
     * The conversation as Markdown.
     *
     * @param int $threadid The conversation.
     * @param int $userid The person exporting it; must own it.
     * @return string Markdown, UTF-8.
     * @throws \moodle_exception export_notyours when it is not their tutor conversation.
     */
    public static function markdown(int $threadid, int $userid): string {
        $thread = self::thread($threadid, $userid);
        $format = get_string('strftimedatetime', 'langconfig');
        $title = self::title($thread);

        $lines = [];
        $lines[] = '# ' . ($title === ''
            ? get_string('export_heading_plain', 'block_elediaai_tutor')
            : get_string('export_heading', 'block_elediaai_tutor', self::inline($title)));
        $lines[] = '';
        $lines[] = get_string('export_meta', 'block_elediaai_tutor', (object) [
            'exported' => userdate(time(), $format),
            'started' => userdate((int) $thread->timecreated, $format),
        ]);
        $lines[] = '';
        $lines[] = '> ' . get_string('export_ainotice', 'block_elediaai_tutor', get_string('pluginname', 'block_elediaai_tutor'));

        foreach (thread_store::messages($threadid) as $turn) {
            if ($turn->role === message::ROLE_USER) {
                $lines[] = '';
                $lines[] = '## ' . get_string('export_question', 'block_elediaai_tutor') . ' · '
                    . userdate($turn->timecreated, $format);
                $lines[] = '';
                $lines[] = trim($turn->content);
            } else if ($turn->role === message::ROLE_ASSISTANT) {
                array_push($lines, ...self::answer($turn, $format));
            }
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * The lines of one answer: text, origin with the AI mark, sources.
     *
     * @param message $turn The answer.
     * @param string $format Date format.
     * @return string[]
     */
    private static function answer(message $turn, string $format): array {
        $heading = get_string('export_answer', 'block_elediaai_tutor') . ' · ' . userdate($turn->timecreated, $format);
        $lines = ['', '## ' . $heading, ''];
        $lines[] = trim($turn->content);
        if ($turn->aborted) {
            $lines[] = '';
            $lines[] = '*' . get_string('export_aborted', 'block_elediaai_tutor') . '*';
        }

        $sources = array_values(array_filter($turn->sources, 'is_array'));
        $origin = self::origin($turn->origin, count($sources));
        $lines[] = '';
        $lines[] = '*' . get_string('origin_ai', 'block_elediaai_tutor') . ($origin === '' ? '' : ' · ' . $origin) . '*';
        if ($sources !== []) {
            $lines[] = '';
            $lines[] = get_string('export_sources', 'block_elediaai_tutor') . ':';
            $lines[] = '';
            foreach ($sources as $index => $source) {
                $name = self::inline(trim((string) ($source['title'] ?? '')));
                if ($name === '') {
                    $name = get_string('export_source_untitled', 'block_elediaai_tutor');
                }
                $url = clean_param(trim((string) ($source['url'] ?? '')), PARAM_URL);
                $lines[] = ($index + 1) . '. ' . ($url === '' ? $name : '[' . $name . '](<' . $url . '>)');
            }
        }

        return $lines;
    }

    /**
     * The origin in the words of the answer footer (chat/answer.js originLabel()).
     *
     * @param string $origin grounded, general, mcp or '' for older turns.
     * @param int $count Number of sources.
     * @return string Empty when the origin is unknown.
     */
    public static function origin(string $origin, int $count): string {
        if ($origin === 'mcp') {
            return get_string('origin_mcp', 'block_elediaai_tutor');
        }
        if ($origin === 'general') {
            return get_string('origin_general', 'block_elediaai_tutor');
        }
        if ($origin === 'grounded' || $count > 0) {
            if ($count === 0) {
                return get_string('origin_grounded_none', 'block_elediaai_tutor');
            }
            return $count === 1
                ? get_string('origin_grounded_one', 'block_elediaai_tutor')
                : get_string('origin_grounded', 'block_elediaai_tutor', $count);
        }
        return '';
    }

    /**
     * A telling file name: "Tutor conversation <title> <date>.md".
     *
     * @param \stdClass $thread The thread record.
     * @return string
     */
    public static function filename(\stdClass $thread): string {
        $name = get_string('export_filename', 'block_elediaai_tutor', (object) [
            'title' => self::title($thread),
            'date' => userdate(time(), '%Y-%m-%d'),
        ]);
        $name = trim((string) preg_replace('/\s+/u', ' ', clean_param($name, PARAM_FILE)));
        if (\core_text::strlen($name) > self::FILENAME_LENGTH) {
            $name = rtrim(\core_text::substr($name, 0, self::FILENAME_LENGTH));
        }
        return $name . '.md';
    }

    /**
     * The conversation's title, or its first question where it has none.
     *
     * @param \stdClass $thread The thread record.
     * @return string Plain text on one line, possibly empty.
     */
    private static function title(\stdClass $thread): string {
        $title = trim((string) ($thread->title ?? ''));
        if ($title === '') {
            $title = thread_store::first_question((int) $thread->id);
        }
        return trim((string) preg_replace('/\s+/u', ' ', $title));
    }

    /**
     * Text for a heading or link label: one line, brackets escaped.
     *
     * @param string $text Plain text.
     * @return string
     */
    private static function inline(string $text): string {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        return str_replace(['\\', '[', ']'], ['\\\\', '\\[', '\\]'], $text);
    }
}
