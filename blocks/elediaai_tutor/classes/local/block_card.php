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
 * The block as a card: who the tutor is and where to begin (task60, feat19.AC01, AC02).
 *
 * In a block region the tutor no longer shows a lone start button but a card:
 * the tutor's picture (an uploaded avatar or logo, otherwise a neutral symbol
 * from the icon kit), its name, one sentence that introduces it, at most two
 * of its suggested questions and "Ask a question". The sentence is the first
 * sentence of the welcome message when that has at most 140 characters,
 * otherwise a standard sentence (q21): the setup gets no new required field.
 *
 * Only the inline start buttons become the card (pill, solid, compact). The
 * floating styles stay as they are (feat19 non-goal, feat03.AC05/AC06), and
 * the embedded display shows the conversation itself.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @link        https://eledia.de
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class block_card {
    /** @var string Internal instance key: the widget is rendered by the block in its region. */
    public const IN_BLOCK = 'inblockregion';

    /** @var int How many suggested questions the card shows. */
    public const QUESTIONS = 2;

    /** @var int The longest sentence the card takes from the welcome message. */
    public const INTRO_MAX = 140;

    /** @var string The icon-kit symbol shown when the tutor has no picture. */
    public const SYMBOL = 'graduation-cap';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The sentence that introduces the tutor: the first one of its welcome message.
     *
     * @param string $welcome The welcome message as set (instance over site), already in the user's language; may hold HTML.
     * @return string Plain text; the standard sentence when the welcome is empty or its first sentence is too long.
     */
    public static function intro(string $welcome): string {
        $text = html_entity_decode(preg_replace('/<[^>]*>/', ' ', $welcome), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (preg_match('/^(.+?[.!?…])(?=\s|$)/u', $text, $match)) {
            $text = $match[1];
        }
        if ($text === '' || \core_text::strlen($text) > self::INTRO_MAX) {
            return get_string('card_intro_default', 'block_elediaai_tutor');
        }
        return $text;
    }

    /**
     * The template context of the card.
     *
     * @param string $name The tutor's name, formatted.
     * @param string $welcome The welcome message as set, '' when none is set.
     * @param string $imageurl An uploaded avatar or logo, '' when the tutor has none.
     * @param array $starters The suggested questions as the widget parsed them (label, prompt, intent).
     * @return array Context for templates/block_card.mustache.
     */
    public static function export(string $name, string $welcome, string $imageurl, array $starters): array {
        $questions = [];
        foreach (array_slice(array_values($starters), 0, self::QUESTIONS) as $starter) {
            $questions[] = [
                'label' => $starter['label'],
                'prompt' => $starter['prompt'],
                'intent' => $starter['intent'] ?? '',
            ];
        }
        return [
            'name' => $name,
            'intro' => self::intro($welcome),
            'imageurl' => $imageurl,
            'symbol' => $imageurl === '' ? icon::render(self::SYMBOL) : '',
            'questions' => $questions,
            'hasquestions' => $questions !== [],
        ];
    }
}
