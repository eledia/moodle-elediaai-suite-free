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
 * Hand a conversation over to the self-study quizzes (feat15.AC07, AC08, task57).
 *
 * A soft integration: local_elediaai_selfstudy is no dependency of the block.
 * The offer "Practise as a self-study quiz" exists only where that plugin is
 * installed, switched on in the course and the person may use it there; the
 * handover opens its existing creation page with the topic of the
 * conversation filled in (`create.php?courseid=&mode=topic&topic=`). Nothing
 * of the conversation is judged or passed on beyond that topic, and the
 * self-study quizzes keep their own approval, quota and ownership.
 *
 * @package     block_elediaai_tutor
 * @author      Christopher Reimann <christopher.reimann@eledia.de>
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class selfstudy_handoff {
    /** @var string The plugin the conversation is handed over to. */
    public const COMPONENT = 'local_elediaai_selfstudy';

    /** @var int Longest topic handed over (the creation page's field). */
    public const TOPIC_LENGTH = 255;

    /**
     * Static helper only.
     */
    private function __construct() {
    }

    /**
     * Whether the offer may be shown to a person in a course.
     *
     * @param int $courseid The course; 0 and the site course never have one.
     * @param int $userid The person.
     * @return bool
     */
    public static function available(int $courseid, int $userid): bool {
        if ($courseid <= 0 || $courseid === (int) SITEID) {
            return false;
        }
        [, $name] = \core_component::normalize_component(self::COMPONENT);
        $installed = \core_plugin_manager::instance()->get_installed_plugins('local');
        $settings = '\\local_elediaai_selfstudy\\local\\course_settings';
        if (!array_key_exists($name, $installed) || !class_exists($settings)) {
            return false;
        }
        if (!$settings::is_enabled($courseid)) {
            return false;
        }

        return has_capability('local/elediaai_selfstudy:use', \core\context\course::instance($courseid), $userid);
    }

    /**
     * The creation page of the self-study quizzes with the topic filled in.
     *
     * @param int $courseid The course.
     * @param string $topic The topic; cut to {@see self::TOPIC_LENGTH} characters.
     * @return \moodle_url
     */
    public static function url(int $courseid, string $topic): \moodle_url {
        return new \moodle_url('/local/elediaai_selfstudy/create.php', [
            'courseid' => $courseid,
            'mode' => 'topic',
            'topic' => self::cut($topic),
        ]);
    }

    /**
     * The topic of a conversation: its title, otherwise its last question.
     *
     * @param \stdClass $thread The conversation as {@see thread_store::owned()} returns it.
     * @return string Whitespace collapsed, at most {@see self::TOPIC_LENGTH} characters; '' without either.
     */
    public static function topic(\stdClass $thread): string {
        $topic = self::cut((string) ($thread->title ?? ''));
        if ($topic !== '') {
            return $topic;
        }
        $questions = array_filter(
            thread_store::messages((int) $thread->id),
            static fn(message $turn): bool => $turn->role === message::ROLE_USER && trim($turn->content) !== ''
        );
        $last = end($questions);

        return $last ? self::cut($last->content) : '';
    }

    /**
     * Collapse whitespace and cut to the field's length.
     *
     * @param string $text The text.
     * @return string
     */
    private static function cut(string $text): string {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        return \core_text::substr($text, 0, self::TOPIC_LENGTH);
    }
}
