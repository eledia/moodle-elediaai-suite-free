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
 * The suggested questions: one line each, and the fields of the setup (task50, feat17.AC04, AC05).
 *
 * Stored is the line format, unchanged: one question per line, segments
 * separated by "|"; before the label an optional icon and/or intent may
 * appear, in any order:
 *  - "action | fa-icon | Label | Prompt" — intent, icon, label, prompt;
 *  - "fa-icon | Label | Prompt" — icon, short label, full prompt;
 *  - "Label | Prompt" — short label, full prompt;
 *  - "Prompt" — the prompt doubles as the label.
 * Intents: 'action' = Moodle tools only, 'knowledge' = retrieval only,
 * 'auto' = the server decides (default). Language blocks stay raw here; the
 * widget resolves them before it parses.
 *
 * The setup shows the first six questions as fields. Whatever does not fit
 * a field – a seventh line, a line the widget skips, language blocks that
 * span lines – stays as written in a free-text field of the expert mode, and
 * an unchanged question is written back byte for byte: saving the setup
 * without a change changes nothing.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class starters {
    /** @var int Questions the widget shows, and fields the setup offers. */
    public const SLOTS = 6;

    /** @var string[] Intents a line may name. */
    public const INTENTS = ['action', 'knowledge', 'auto'];

    /** @var string Pattern of an icon segment. */
    public const ICON_PATTERN = '/^fa-[a-z0-9-]+$/';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Every line the widget can show, in order.
     *
     * @param string $raw The stored lines.
     * @return array<int, array{icon: string, intent: string, label: string, prompt: string, raw: string}>
     *         The label keeps a second line written after "::"; raw is the trimmed line.
     */
    public static function parse(string $raw): array {
        $items = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $item = self::parse_line($line);
            if ($item !== null) {
                $items[] = $item;
            }
        }
        return $items;
    }

    /**
     * Split the stored lines into the fields of the setup and the rest.
     *
     * @param string $raw The stored lines.
     * @param int $slots Fields on offer.
     * @return array{items: array, rest: string} The first questions, and every other non-empty line as written.
     */
    public static function split(string $raw, int $slots = self::SLOTS): array {
        if (!self::splittable($raw)) {
            return ['items' => [], 'rest' => trim($raw)];
        }
        $items = [];
        $rest = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }
            $item = self::parse_line($line);
            if ($item !== null && count($items) < $slots) {
                $items[] = $item;
            } else {
                $rest[] = trim($line);
            }
        }
        return ['items' => $items, 'rest' => implode("\n", $rest)];
    }

    /**
     * Whether every line stands on its own.
     *
     * Language blocks of the "Multi-language content (v2)" filter may span
     * several lines; cut into fields, such a block would lose its other half.
     *
     * @param string $raw The stored lines.
     * @return bool
     */
    public static function splittable(string $raw): bool {
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $open = preg_match_all('/\{mlang\s+[^}]+\}/i', $line);
            $close = preg_match_all('/\{mlang\}/i', $line);
            $spanopen = preg_match_all('/<span\b[^>]*>/i', $line);
            $spanclose = preg_match_all('#</span>#i', $line);
            if ($open !== $close || $spanopen !== $spanclose) {
                return false;
            }
        }
        return true;
    }

    /**
     * Join questions and the rest into the stored lines.
     *
     * Empty questions are left out. A question unchanged since it was read
     * keeps its line byte for byte; a changed one is written as
     * "icon | intent | label | prompt", leaving out what it does not have.
     *
     * @param array $items Questions: icon, intent, label, prompt, optionally raw.
     * @param string $rest Further lines, as written.
     * @return string
     */
    public static function serialise(array $items, string $rest = ''): string {
        $lines = [];
        foreach ($items as $item) {
            $line = self::line($item);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        foreach (preg_split('/\R/', $rest) ?: [] as $line) {
            if (trim($line) !== '') {
                $lines[] = trim($line);
            }
        }
        return implode("\n", $lines);
    }

    /**
     * Whether two questions say the same: same icon, intent, label and prompt.
     *
     * No intent and "auto" are the same intent.
     *
     * @param array $a One question.
     * @param array $b The other question.
     * @return bool
     */
    public static function same(array $a, array $b): bool {
        $norm = static fn(array $i): array => [
            trim((string) ($i['icon'] ?? '')),
            in_array(trim((string) ($i['intent'] ?? '')), ['', 'auto'], true) ? '' : trim((string) $i['intent']),
            trim((string) ($i['label'] ?? '')),
            trim((string) ($i['prompt'] ?? '')) === '' ? trim((string) ($i['label'] ?? '')) : trim((string) $i['prompt']),
        ];
        return $norm($a) === $norm($b);
    }

    /**
     * One stored line for a question, '' for an empty one.
     *
     * @param array $item The question.
     * @return string
     */
    private static function line(array $item): string {
        $label = trim((string) ($item['label'] ?? ''));
        $prompt = trim((string) ($item['prompt'] ?? ''));
        if ($label === '' && $prompt === '') {
            return '';
        }
        $raw = trim((string) ($item['raw'] ?? ''));
        if ($raw !== '') {
            $read = self::parse_line($raw);
            if ($read !== null && self::same($read, $item)) {
                return $raw;
            }
        }
        if ($label === '') {
            $label = $prompt;
        }
        $parts = [];
        $icon = trim((string) ($item['icon'] ?? ''));
        if ($icon !== '') {
            $parts[] = $icon;
        }
        $intent = trim((string) ($item['intent'] ?? ''));
        if ($intent !== '' && $intent !== 'auto') {
            $parts[] = $intent;
        }
        $parts[] = $label;
        if ($prompt !== '' && $prompt !== $label) {
            $parts[] = $prompt;
        }
        return implode(' | ', $parts);
    }

    /**
     * Read one line, null for one the widget skips.
     *
     * @param string $line One line.
     * @return array{icon: string, intent: string, label: string, prompt: string, raw: string}|null
     */
    private static function parse_line(string $line): ?array {
        $line = trim($line);
        if ($line === '') {
            return null;
        }
        $parts = array_map('trim', explode('|', $line));
        $icon = '';
        $intent = '';
        while (count($parts) > 1) {
            if ($icon === '' && preg_match(self::ICON_PATTERN, $parts[0])) {
                $icon = array_shift($parts);
                continue;
            }
            if ($intent === '' && in_array($parts[0], self::INTENTS, true)) {
                $intent = array_shift($parts);
                continue;
            }
            break;
        }
        $label = $parts[0];
        $prompt = count($parts) > 1 ? implode(' | ', array_slice($parts, 1)) : $label;
        if ($label === '' || $prompt === '') {
            return null;
        }
        return ['icon' => $icon, 'intent' => $intent, 'label' => $label, 'prompt' => $prompt, 'raw' => $line];
    }
}
