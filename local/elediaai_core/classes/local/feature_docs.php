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

/**
 * The user documentation behind the book on a dashboard tile.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\local;

use core_component;
use local_elediaai_core\feature\descriptor;
use local_elediaai_core\feature\registry;
use moodle_url;

/**
 * Which documentation a tile has, and who may read it on `doc.php`.
 *
 * One rule for both places: the book on the tile (`feature_grid::doc_url()`)
 * and the page it leads to (`doc.php`) ask this class, so a tile never shows
 * a book that leads to an error and the page never shows a document to a
 * reader whom neither a visible tile nor the plugin's own rule admits.
 *
 * The file is the plugin's `docs/02-user-doc.<lang>.md` for the reader's
 * language, its parent language or English, else `docs/02-user-doc.md` (see
 * {@see self::languages()}). Its path is built only from the plugin directory
 * and a fixed name; nothing a visitor types becomes part of it. The language
 * comes from `current_language()` and is checked against a plain pattern all
 * the same.
 *
 * `doc.php` is the one help page of the suite. The plugins' own `help.php`
 * pages (tutor block, AI sources, LiteRAG, MCP, translation filter) are gone;
 * they link to {@see self::help_url()} and state who may read their
 * documentation through a {@see doc_access_provider}.
 *
 * A package may leave the file out -- the free package ships `docs/` only by
 * an allow list (`release/free-docs-include.txt`). Then the tile has no book.
 */
final class feature_docs {
    /** @var string Base name of a plugin's user documentation inside docs/. */
    public const BASENAME = '02-user-doc';

    /** @var string What a language code looks like: `de`, `de_du`, `pt_br`. */
    private const LANG_PATTERN = '~^[a-z]{2,3}(?:_[a-z0-9]+)*$~';

    /** @var string The suite's own plugin: its document describes the suite, not one tile. */
    private const SUITE = 'local_elediaai_core';

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * The languages whose file is looked for, best first.
     *
     * The language itself (`de_kids`), then its parent languages as the
     * language packs name them (`de_du`, `de`), then the part before the first
     * underscore for a language whose pack is not installed (`de`), then
     * English. A code that does not look like a language code is not used at
     * all; English is always last. The file without a language comes after all
     * of them and is not part of this list.
     *
     * @param string $lang Language code, e.g. `de` or `de_du`.
     * @return string[] Language codes, without duplicates.
     */
    public static function languages(string $lang): array {
        $order = [];
        $add = static function (string $code) use (&$order): void {
            if (preg_match(self::LANG_PATTERN, $code) && !in_array($code, $order, true)) {
                $order[] = $code;
            }
        };
        if (preg_match(self::LANG_PATTERN, $lang)) {
            $add($lang);
            // Parent languages of an installed pack. Bounded, because a pack
            // that names itself or a circle as parent must not stop the page.
            $parent = $lang;
            for ($depth = 0; $depth < 5; $depth++) {
                $parent = (string) get_parent_language($parent);
                if ($parent === '' || in_array($parent, $order, true) || !preg_match(self::LANG_PATTERN, $parent)) {
                    break;
                }
                $add($parent);
            }
            $add(explode('_', $lang, 2)[0]);
        }
        $add('en');
        return $order;
    }

    /**
     * The documentation file inside a plugin directory, for a language.
     *
     * `docs/02-user-doc.<lang>.md` for each language of
     * {@see self::languages()} in turn, then `docs/02-user-doc.md`, the file
     * without a language that DevFlow keeps valid for existing plugins.
     * Relative images in the file (`screenshots/de/...`) stay relative to the
     * file's folder, which is `docs/` for every language.
     *
     * @param string $plugindir Absolute plugin directory.
     * @param string|null $lang Language code, e.g. `de` or `de_du`; null for the current language.
     * @return string|null Absolute path, or null when there is none.
     */
    public static function file_in(string $plugindir, ?string $lang = null): ?string {
        $docs = rtrim($plugindir, '/\\') . DIRECTORY_SEPARATOR . 'docs' . DIRECTORY_SEPARATOR;
        $candidates = [];
        foreach (self::languages($lang ?? current_language()) as $code) {
            $candidates[] = self::BASENAME . '.' . $code . '.md';
        }
        $candidates[] = self::BASENAME . '.md';

        foreach ($candidates as $name) {
            if (is_file($docs . $name) && is_readable($docs . $name)) {
                return $docs . $name;
            }
        }
        return null;
    }

    /**
     * The documentation file of a component for the current language.
     *
     * @param string $component Frankenstyle name.
     * @param string|null $lang Language code; null for the current language.
     * @return string|null Absolute path, or null when the plugin or its file is missing.
     */
    public static function file(string $component, ?string $lang = null): ?string {
        if (clean_param($component, PARAM_COMPONENT) !== $component || $component === '') {
            return null;
        }
        $dir = core_component::get_component_directory($component);
        if ($dir === null || !is_dir($dir)) {
            return null;
        }
        return self::file_in($dir, $lang);
    }

    /**
     * Where the book on a tile leads, or null when the tile gets none.
     *
     * A placeholder ("coming soon", "installable") gets none: its component is
     * the suite core standing in for a plugin that is not there, and the
     * suite's document is not the missing plugin's.
     *
     * @param descriptor $feature
     * @return moodle_url|null
     */
    public static function url(descriptor $feature): ?moodle_url {
        if (registry::is_placeholder($feature) || self::file($feature->component) === null) {
            return null;
        }
        return self::help_url($feature->component);
    }

    /**
     * The name of the documentation: "Documentation: <name>".
     *
     * The tile's name when the plugin announces one tile. A plugin with
     * several tiles has one document for all of them, so it is named after
     * the plugin; the suite core is always named after itself, because its
     * document describes the suite and not the one tile that may be left of
     * its announcements. The same text is the book's accessible name and the
     * page's title -- one target, one name.
     *
     * @param string $component Frankenstyle name.
     * @return string
     */
    public static function title(string $component): string {
        return get_string('feature_docs', 'local_elediaai_core', self::name($component));
    }

    /**
     * The name the documentation of a component goes by.
     *
     * Counted over the whole catalogue, not over what the reader sees, so the
     * name does not change from one reader to the next.
     *
     * @param string $component Frankenstyle name.
     * @return string
     */
    public static function name(string $component): string {
        $own = array_values(array_filter(
            registry::all(),
            static fn(descriptor $d): bool => $d->component === $component
        ));
        if ($component !== self::SUITE && count($own) === 1) {
            return $own[0]->name;
        }
        if (get_string_manager()->string_exists('pluginname', $component)) {
            return get_string('pluginname', $component);
        }
        return $own[0]->name ?? $component;
    }

    /**
     * The tiles of a component the current user sees on the dashboard.
     *
     * The same source as `index.php` (`registry::dashboard()`), without
     * placeholders -- they carry no book.
     *
     * @param string $component Frankenstyle name.
     * @return descriptor[] Keyed by id.
     */
    public static function visible_features(string $component): array {
        if (!launcher_access::can_use()) {
            return [];
        }
        return array_filter(
            registry::dashboard(),
            static fn(descriptor $d): bool => $d->component === $component && !registry::is_placeholder($d)
        );
    }

    /**
     * Whether the current user may read the documentation of a component.
     *
     * @param string $component Frankenstyle name, as the visitor sent it.
     * @param \stdClass|null $course The course the reader came from, or null.
     * @return bool
     */
    public static function can_read(string $component, ?\stdClass $course = null): bool {
        return self::access($component, $course) !== null;
    }

    /**
     * The file `doc.php` shows, or an exception.
     *
     * See {@see self::context()} for who may read it. Every refusal is the
     * same exception, so the page does not tell an unknown plugin from a
     * hidden one.
     *
     * @param string $component Frankenstyle name, as the visitor sent it.
     * @param \stdClass|null $course The course the reader came from, or null.
     * @return string Absolute path of the documentation file.
     * @throws \moodle_exception When the documentation is not available to the user.
     */
    public static function resolve(string $component, ?\stdClass $course = null): string {
        return self::access_or_exception($component, $course)['file'];
    }

    /**
     * The context the documentation is read in, or an exception.
     *
     * Allowed is a component that is a valid Frankenstyle name of an
     * installed plugin with a documentation file, and one of two rules:
     *
     * - The plugin's own rule, when it ships
     *   `<component>\elediaai_core\doc_access_provider` (see
     *   {@see doc_access_provider}). That is what its own `help.php` used to
     *   check -- in a course too, where the context is the course's.
     * - Without a course: the reader sees at least one of the plugin's tiles
     *   on the dashboard -- the rule of the book on the tile.
     *
     * Neither rule lets anybody read what neither page let them read before.
     *
     * @param string $component Frankenstyle name, as the visitor sent it.
     * @param \stdClass|null $course The course the reader came from, or null.
     * @return \core\context
     * @throws \moodle_exception When the documentation is not available to the user.
     */
    public static function context(string $component, ?\stdClass $course = null): \core\context {
        return self::access_or_exception($component, $course)['context'];
    }

    /**
     * Where the documentation of a component is read: `doc.php`.
     *
     * The one help page of the suite. Plugins link here instead of keeping a
     * `help.php` of their own.
     *
     * @param string $component Frankenstyle name.
     * @param int|null $courseid The course the reader is in, for a course-level reader.
     * @return moodle_url
     */
    public static function help_url(string $component, ?int $courseid = null): moodle_url {
        $params = ['component' => $component];
        if ($courseid !== null && $courseid > 0 && $courseid != SITEID) {
            $params['id'] = $courseid;
        }
        return new moodle_url('/local/elediaai_core/doc.php', $params);
    }

    /**
     * The language a documentation file is written in, as far as its name says.
     *
     * @param string $file Path of a file from {@see self::file_in()}.
     * @return string Language code, or '' for the file without a language.
     */
    public static function language_of(string $file): string {
        $name = basename($file);
        if (preg_match('~^' . preg_quote(self::BASENAME, '~') . '\.([a-z0-9_]+)\.md$~', $name, $match)) {
            return $match[1];
        }
        return '';
    }

    /**
     * File and context, or an exception.
     *
     * @param string $component
     * @param \stdClass|null $course
     * @return array{file: string, context: \core\context}
     * @throws \moodle_exception
     */
    private static function access_or_exception(string $component, ?\stdClass $course): array {
        $access = self::access($component, $course);
        if ($access === null) {
            throw new \moodle_exception('feature_docs_unavailable', 'local_elediaai_core');
        }
        return $access;
    }

    /**
     * The shared check behind resolve(), context() and can_read().
     *
     * @param string $component
     * @param \stdClass|null $course
     * @return array{file: string, context: \core\context}|null
     */
    private static function access(string $component, ?\stdClass $course): ?array {
        if ($component === '' || clean_param($component, PARAM_COMPONENT) !== $component) {
            return null;
        }
        if ($course !== null && (int) $course->id === (int) SITEID) {
            $course = null;
        }
        $file = self::file($component);
        if ($file === null) {
            return null;
        }

        $context = self::provider_context($component, $course);
        if ($context === null && $course === null && self::visible_features($component) !== []) {
            $context = \core\context\system::instance();
        }
        return $context === null ? null : ['file' => $file, 'context' => $context];
    }

    /**
     * What the plugin's own rule says, or null.
     *
     * The class name is built from a component that {@see self::file()} has
     * already found installed; a provider that fails counts as a refusal.
     *
     * @param string $component
     * @param \stdClass|null $course
     * @return \core\context|null
     */
    private static function provider_context(string $component, ?\stdClass $course): ?\core\context {
        $class = '\\' . $component . '\\elediaai_core\\doc_access_provider';
        if (!class_exists($class) || !is_a($class, doc_access_provider::class, true)) {
            return null;
        }
        try {
            return $class::context($course);
        } catch (\Throwable $e) {
            debugging('Documentation access rule of ' . $component . ' failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return null;
        }
    }
}
