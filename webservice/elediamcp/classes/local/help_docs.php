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

namespace webservice_elediamcp\local;

use core_component;
use core_text;
use local_elediaai_core\local\feature_docs;
use local_elediaai_core\output\help_document;

/**
 * Finds and reads the user documentation of installed plugins (#266).
 *
 * Only two kinds of files are ever read: docs/02-user-doc.<language>.md and
 * docs/02-user-doc.md inside a plugin directory. The names are fixed here;
 * nothing the caller sends becomes part of a path except a language code that
 * matches a strict pattern and a component name that must be an installed
 * plugin. A plugin appears as soon as it has any of these files; a plugin
 * without any does not (#342).
 *
 * Reading, cleaning and cutting out a section is done by
 * {@see help_document}; this class adds the list of documents, the outline and
 * the search.
 *
 * @package     webservice_elediamcp
 * @copyright   2026 eLeDia GmbH, Berlin
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class help_docs {
    /** @var string Base file name inside docs/. */
    private const BASE = '02-user-doc';

    /** @var string[]|null Request cache: component => plugin directory. */
    private static ?array $sources = null;

    /** @var array<string, array<int, array{level: int, title: string, body: string}>> Request cache of parsed documents. */
    private static array $parsed = [];

    /** @var string[] Words that carry no meaning in a search. */
    private const FILLER = [
        'aus', 'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'und', 'oder', 'mit', 'von',
        'ich', 'wie', 'was', 'wo', 'kann', 'man', 'mich', 'mir', 'ist', 'sind', 'wird', 'für', 'fuer', 'bei', 'zu', 'zum',
        'zur', 'im', 'in', 'am', 'an', 'auf', 'es', 'sie', 'wir', 'the', 'and', 'for', 'how', 'can', 'do', 'does', 'what',
        'with', 'from', 'into', 'are', 'is', 'to', 'of', 'on', 'my', 'me', 'it', 'this', 'that', 'use', 'nutzen',
        'muss', 'soll', 'will', 'möchte', 'moechte', 'bitte',
    ];

    /**
     * Replace the plugin list (PHPUnit only).
     *
     * @param array<string, string>|null $sources component => plugin directory, null to reset.
     */
    public static function set_test_sources(?array $sources): void {
        self::$sources = $sources;
        self::$parsed = [];
    }

    /**
     * Installed plugins that ship any version of the user documentation.
     *
     * A version is docs/02-user-doc.<language>.md (the DevFlow name) or the file without a language,
     * docs/02-user-doc.md, which DevFlow keeps valid for existing plugins.
     *
     * @return array<string, string> component => absolute path of one of its files (the one without a
     *     language when there is one, else English, else the first language), sorted by component.
     */
    public static function documents(): array {
        $documents = [];
        foreach (self::plugin_dirs() as $component => $dir) {
            $versions = self::versions_in($dir);
            if ($versions === []) {
                continue;
            }
            $documents[$component] = $versions[''] ?? $versions['en'] ?? reset($versions);
        }
        ksort($documents);
        return $documents;
    }

    /**
     * Whether a string has the shape of a language code.
     *
     * @param string $lang Candidate.
     * @return bool
     */
    public static function is_language_code(string $lang): bool {
        return (bool) preg_match('~^[a-z]{2,3}(?:_[a-z0-9]{2,8})?$~', $lang);
    }

    /**
     * The file to read for a plugin in a language.
     *
     * Order as on the help page of the core ({@see feature_docs::languages()}): the language of the person, its
     * parent languages, the part before the underscore, English, then the file without a language. When the
     * plugin has none of these, any language it has comes last (the first in alphabetical order). The English
     * step, the file without a language and that last step are the fallback; without it only the first group
     * counts.
     *
     * @param string $component Installed plugin, for example local_literag.
     * @param string $lang Language of the person.
     * @param bool $fallback Use another version when there is none in the language of the person.
     * @return array{path: string, language: string, base: bool, exact: bool}|null Null when the plugin has no
     *     document, or none in the language and no fallback is wanted. language is the code of the file and ''
     *     for the file without a language (then base is true); exact says the file is in the language of the person.
     */
    public static function resolve(string $component, string $lang, bool $fallback): ?array {
        $dirs = self::plugin_dirs();
        if (!isset($dirs[$component])) {
            return null;
        }
        $versions = self::versions_in($dirs[$component]);
        if ($versions === []) {
            return null;
        }
        $order = feature_docs::languages($lang);
        $own = $order;
        if (explode('_', $lang, 2)[0] !== 'en' && end($own) === 'en') {
            // English is only the person's own language for an English person; for everyone else it is the fallback.
            array_pop($own);
        }
        foreach ($order as $code) {
            if (!isset($versions[$code])) {
                continue;
            }
            $exact = in_array($code, $own, true);
            if ($exact || $fallback) {
                return ['path' => $versions[$code], 'language' => $code, 'base' => false, 'exact' => $exact];
            }
        }
        if (!$fallback) {
            return null;
        }
        if (isset($versions[''])) {
            return ['path' => $versions[''], 'language' => '', 'base' => true, 'exact' => false];
        }
        $codes = array_keys($versions);
        sort($codes);
        return ['path' => $versions[$codes[0]], 'language' => $codes[0], 'base' => false, 'exact' => false];
    }

    /**
     * Outline of a document: its level 2 and 3 headings.
     *
     * @param string $path Document.
     * @return array<int, array{level: int, title: string}>
     */
    public static function outline(string $path): array {
        $outline = [];
        foreach (self::sections($path) as $section) {
            if ($section['level'] > 1 && $section['title'] !== 'Meta') {
                $outline[] = ['level' => $section['level'], 'title' => $section['title']];
            }
        }
        return $outline;
    }

    /**
     * Title of a document (its level 1 heading), or the component name when it has none.
     *
     * @param string $path Document.
     * @param string $fallback Value when there is no level 1 heading.
     * @return string
     */
    public static function title(string $path, string $fallback): string {
        foreach (self::sections($path) as $section) {
            if ($section['level'] === 1) {
                return $section['title'];
            }
        }
        return $fallback;
    }

    /**
     * Text of one section, ready to read (meta block and links to repository files removed).
     *
     * The heading must be one from {@see outline()}; anything else gives ''.
     *
     * @param string $path Document.
     * @param string $heading Heading text, matched exactly (case does not matter).
     * @return string
     */
    public static function section_text(string $path, string $heading): string {
        $wanted = core_text::strtolower(trim($heading));
        foreach (self::outline($path) as $entry) {
            if (core_text::strtolower($entry['title']) === $wanted) {
                return help_document::section($path, $entry['title'], $entry['level']);
            }
        }
        return '';
    }

    /**
     * The exact heading for a heading typed by the caller, or null.
     *
     * @param string $path Document.
     * @param string $heading Heading text.
     * @return string|null
     */
    public static function match_heading(string $path, string $heading): ?string {
        $wanted = core_text::strtolower(trim($heading));
        foreach (self::outline($path) as $entry) {
            if (core_text::strtolower($entry['title']) === $wanted) {
                return $entry['title'];
            }
        }
        return null;
    }

    /**
     * Search the sections of one document.
     *
     * Words are matched case-insensitively; a word in a heading counts more than a word in the text.
     * Every word of the query must occur in the heading or the text of a section.
     *
     * @param string $path Document.
     * @param string[] $words Search words, already lower case.
     * @return array<int, array{heading: string, score: int, excerpt: string}>
     */
    public static function search(string $path, array $words): array {
        $hits = [];
        foreach (self::sections($path) as $section) {
            if ($section['level'] < 2 || $section['title'] === 'Meta') {
                continue;
            }
            $heading = core_text::strtolower($section['title']);
            $body = help_document::clean($section['body']);
            $text = core_text::strtolower($body);
            $score = 0;
            $matched = 0;
            foreach ($words as $word) {
                $inheading = self::occurrences($heading, $word);
                $inbody = self::occurrences($text, $word);
                if ($inheading + $inbody === 0) {
                    continue;
                }
                $matched++;
                $score += 5 * min(2, $inheading) + min(5, $inbody);
            }
            if ($matched === 0) {
                continue;
            }
            $hits[] = [
                'heading' => $section['title'],
                'score' => $score,
                'matched' => $matched,
                'excerpt' => self::excerpt($body, $text, $words),
            ];
        }
        return $hits;
    }

    /**
     * Split a query into search words.
     *
     * @param string $query Query typed by the caller.
     * @return string[] Lower case words of at least two characters, at most eight, without duplicates.
     */
    public static function words(string $query): array {
        $all = preg_split('~[^\p{L}\p{N}]+~u', core_text::strtolower($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $all = array_values(array_unique(array_filter(
            $all,
            static fn(string $word): bool => core_text::strlen($word) >= 2
        )));
        // Filler words of a spoken question ("how do I ...") match everywhere and keep real hits out.
        $words = array_values(array_filter($all, static fn(string $word): bool => !in_array($word, self::FILLER, true)));
        return array_slice($words === [] ? $all : $words, 0, 8);
    }

    /**
     * How often a word occurs in a lower-case text.
     *
     * Words of up to three letters ("ki", "pdf") only count as whole words, otherwise they match inside other words.
     *
     * @param string $text Lower-case text.
     * @param string $word Lower-case word.
     * @return int
     */
    private static function occurrences(string $text, string $word): int {
        if (core_text::strlen($word) > 3) {
            return substr_count($text, $word);
        }
        return (int) preg_match_all('~(?<![\p{L}\p{N}])' . preg_quote($word, '~') . '(?![\p{L}\p{N}])~u', $text);
    }

    /**
     * The installed plugin with documentation that a name stands for.
     *
     * Accepts the component in any case and a short name such as "elediamcp" when exactly one component contains it.
     *
     * @param string $name Name given by the caller.
     * @return array{0: ?string, 1: string[]} The component, or null with up to five candidates.
     */
    public static function match_plugin(string $name): array {
        $name = core_text::strtolower(trim($name));
        $documents = array_keys(self::documents());
        if (in_array($name, $documents, true)) {
            return [$name, []];
        }
        $candidates = array_values(array_filter(
            $documents,
            static fn(string $component): bool => $name !== '' && str_contains($component, $name)
        ));
        if (count($candidates) === 1) {
            return [$candidates[0], []];
        }
        return [null, array_slice($candidates, 0, 5)];
    }

    /**
     * A short piece of text around the first match.
     *
     * @param string $body Section text.
     * @param string $lower Same text in lower case.
     * @param string[] $words Search words.
     * @return string
     */
    private static function excerpt(string $body, string $lower, array $words): string {
        $plain = trim((string) preg_replace('~\s+~u', ' ', (string) preg_replace('~[#>*`|]+~u', ' ', $body)));
        $plainlower = core_text::strtolower($plain);
        $at = null;
        foreach ($words as $word) {
            $pos = core_text::strpos($plainlower, $word);
            if ($pos !== false && ($at === null || $pos < $at)) {
                $at = $pos;
            }
        }
        $start = max(0, ($at ?? 0) - 60);
        $piece = core_text::substr($plain, $start, 280);
        return ($start > 0 ? '… ' : '') . trim($piece) . (core_text::strlen($plain) > $start + 280 ? ' …' : '');
    }

    /**
     * Parse a document into sections (heading level, title, own text up to the next heading).
     *
     * Headings inside code fences are text, not headings.
     *
     * @param string $path Document.
     * @return array<int, array{level: int, title: string, body: string}>
     */
    private static function sections(string $path): array {
        if (isset(self::$parsed[$path])) {
            return self::$parsed[$path];
        }
        $sections = [];
        $text = is_readable($path) ? file_get_contents($path) : false;
        if ($text !== false) {
            $current = null;
            $fenced = false;
            foreach (preg_split('~\R~u', $text) ?: [] as $line) {
                if (preg_match('#^\s*(```|~~~)#', $line)) {
                    $fenced = !$fenced;
                }
                if (!$fenced && preg_match('~^(#{1,3})\s+(.+?)\s*#*\s*$~u', $line, $match)) {
                    if ($current !== null) {
                        $sections[] = $current;
                    }
                    $current = ['level' => strlen($match[1]), 'title' => trim($match[2]), 'body' => ''];
                    continue;
                }
                if ($current !== null) {
                    $current['body'] .= $line . "\n";
                }
            }
            if ($current !== null) {
                $sections[] = $current;
            }
        }
        self::$parsed[$path] = $sections;
        return $sections;
    }

    /**
     * Installed plugins: component => plugin directory.
     *
     * @return array<string, string>
     */
    private static function plugin_dirs(): array {
        if (self::$sources === null) {
            $found = [];
            foreach (core_component::get_plugin_types() as $type => $unused) {
                foreach (core_component::get_plugin_list($type) as $name => $dir) {
                    $found[$type . '_' . $name] = (string) $dir;
                }
            }
            self::$sources = $found;
        }
        return self::$sources;
    }

    /**
     * The versions of the user documentation a plugin ships.
     *
     * @param string $plugindir Plugin directory.
     * @return array<string, string> language code => absolute path; '' is the file without a language.
     */
    private static function versions_in(string $plugindir): array {
        $versions = [];
        $path = self::file_in($plugindir, self::BASE . '.md');
        if ($path !== null) {
            $versions[''] = $path;
        }
        $docs = realpath($plugindir . '/docs');
        $names = $docs === false ? false : scandir($docs);
        foreach ($names ?: [] as $name) {
            if (!preg_match('~^' . preg_quote(self::BASE, '~') . '\.([a-z0-9_]+)\.md$~', $name, $match)) {
                continue;
            }
            if (!self::is_language_code($match[1])) {
                continue;
            }
            $path = self::file_in($plugindir, $name);
            if ($path !== null) {
                $versions[$match[1]] = $path;
            }
        }
        return $versions;
    }

    /**
     * Path of a fixed file name inside a plugin's docs folder, if it is a regular file there.
     *
     * @param string $plugindir Plugin directory.
     * @param string $file Fixed file name.
     * @return string|null
     */
    private static function file_in(string $plugindir, string $file): ?string {
        $docs = realpath($plugindir . '/docs');
        if ($docs === false) {
            return null;
        }
        $path = realpath($docs . '/' . $file);
        if ($path === false || !is_file($path) || !is_readable($path) || dirname($path) !== $docs) {
            return null;
        }
        return $path;
    }
}
