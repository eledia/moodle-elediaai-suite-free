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

/**
 * Puts the analysis Markdown into the shape the page expects, before rendering.
 *
 * The prompt asks for `###` headings and bullet lists with blank lines. Models
 * mostly do that, but not always: some wrap the whole answer in a code fence,
 * some use `#` or `##`, some leave out the blank line before a list. Moodle's
 * `FORMAT_MARKDOWN` is classic Markdown and needs that blank line, otherwise
 * the bullets end up as dashes inside a paragraph (seen on /test, 11.12.2026).
 *
 * Only the shape is touched, never the words: heading levels are fitted to
 * the page (the card title is an h2, so the analysis starts at h3), a blank
 * line goes before every heading and every list that follows other text, and
 * a fence around the whole answer is removed. Code inside fences stays as it is.
 *
 * @package     block_elediaai_tutor
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class copilot_markdown {
    /** @var int Highest heading level allowed in the analysis (the card title is h2). */
    private const TOP_LEVEL = 3;

    /** @var int Lowest heading level allowed. */
    private const BOTTOM_LEVEL = 4;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Tidy the analysis Markdown.
     *
     * @param string $markdown Raw model output.
     * @return string
     */
    public static function tidy(string $markdown): string {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $markdown));
        $text = self::unwrap_fence($text);

        $out = [];
        $infence = false;
        foreach (explode("\n", $text) as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line)) {
                $infence = !$infence;
                $out[] = $line;
                continue;
            }
            if ($infence) {
                $out[] = $line;
                continue;
            }

            $previous = $out === [] ? '' : end($out);
            if (preg_match('/^\s{0,3}(#{1,6})\s+(.*?)\s*#*\s*$/u', $line, $m)) {
                $level = min(self::BOTTOM_LEVEL, max(self::TOP_LEVEL, strlen($m[1])));
                if (trim($previous) !== '') {
                    $out[] = '';
                }
                $out[] = str_repeat('#', $level) . ' ' . $m[2];
                $out[] = '';
                continue;
            }

            if (self::is_list_item($line) && trim($previous) !== '' && !self::belongs_to_list($previous, $line)) {
                $out[] = '';
            }
            if (trim($line) === '' && $out !== [] && trim($previous) === '') {
                // Keine doppelten Leerzeilen, sie entstehen sonst hinter Ueberschriften.
                continue;
            }
            $out[] = $line;
        }

        return trim(implode("\n", $out));
    }

    /**
     * Remove a code fence that wraps the whole answer (```markdown ... ```).
     *
     * @param string $text Trimmed text.
     * @return string
     */
    private static function unwrap_fence(string $text): string {
        if (preg_match('/^```[a-zA-Z]*\n(.*)\n```$/s', $text, $m) && !str_contains($m[1], '```')) {
            return trim($m[1]);
        }
        return $text;
    }

    /**
     * Whether a line starts a top-level list that may interrupt the text before it.
     *
     * @param string $line
     * @return bool
     */
    private static function is_list_item(string $line): bool {
        // Eine Nummerierung nur ab 1, wie in CommonMark: "am\n3. Oktober" bleibt ein Satz.
        return (bool) preg_match('/^(?:[-*+]|1[.)])\s+\S/u', $line);
    }

    /**
     * Whether a line is part of a list already (an item or an indented continuation).
     *
     * A list item that follows another item of the same list must not get a
     * blank line: that would turn a tight list into a loose one. A bullet that
     * follows a numbered line is a new list, though, and needs it.
     *
     * @param string $previous The line before.
     * @param string $line The list item.
     * @return bool
     */
    private static function belongs_to_list(string $previous, string $line): bool {
        if (preg_match('/^\s{2,}\S/u', $previous)) {
            return true;
        }
        $kind = preg_match('/^\d/', $line) ? '\d{1,3}[.)]' : '[-*+]';
        return (bool) preg_match('/^' . $kind . '\s+\S/u', $previous);
    }
}
