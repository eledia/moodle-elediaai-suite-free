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
 * AI feature registry.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\feature;

use core_component;

/**
 * Collects feature descriptors from every AI plugin that ships a
 * `<frankenstyle>\elediaai_core\feature_provider`.
 */
final class registry {
    /**
     * @var string[] Features that cannot be switched off.
     *
     * - `aitransparency`: die KI-Kennzeichnung ist eine Pflicht (EU AI Act, Art. 50).
     * - `theme` (theme_elediaai, seit 1.6.2): ein Theme wird in der
     *   Darstellung gewaehlt, nicht hier; ein Schalter auf seiner Kachel
     *   speicherte nur einen Wert, den niemand liest (#275).
     */
    private const ALWAYS_ON = ['aitransparency', 'theme'];

    /** Provider namespace segment plugins ship under. */
    private const PROVIDER_NAMESPACE = 'elediaai_core';

    /** Config bucket for per-feature admin toggles. */
    private const CONFIG_COMPONENT = 'local_elediaai_core';

    /** Purpose: tools that create course content, tasks and questions. */
    public const PURPOSE_CREATE = 'create';

    /** Purpose: tools that accompany learners while they learn. */
    public const PURPOSE_SUPPORT = 'support';

    /** Purpose: tools that assess submissions and give feedback. */
    public const PURPOSE_ASSESS = 'assess';

    /** Purpose: tools that prepare material and sources for the AI. */
    public const PURPOSE_MATERIAL = 'material';

    /** Purpose: tools for running the suite and accounting for its use. */
    public const PURPOSE_OPERATE = 'operate';

    /** @var descriptor[]|null Cached descriptors for the current request. */
    private static ?array $descriptors = null;

    /**
     * Static-only.
     */
    private function __construct() {
    }

    /**
     * Return every descriptor announced by AI suite plugins.
     *
     * @return descriptor[] Keyed by descriptor id.
     */
    public static function all(): array {
        if (self::$descriptors !== null) {
            return self::$descriptors;
        }

        $found = [];
        foreach (self::collect() as $descriptor) {
            self::keep_best($found, $descriptor);
        }

        uasort($found, static fn(descriptor $a, descriptor $b): int => strcasecmp($a->name, $b->name));
        self::$descriptors = $found;
        return self::$descriptors;
    }

    /**
     * Gather descriptors announced by suite providers.
     *
     * @return descriptor[]
     */
    private static function collect(): array {
        $providers = core_component::get_component_classes_in_namespace(null, self::PROVIDER_NAMESPACE);

        // Der Namensraum `elediaai_core` traegt inzwischen mehr als eine Sorte
        // Provider -- neben `feature_provider` auch `health_provider`. Ohne
        // diese Zeile meldet die Registry jede fremde Klasse darin als
        // kaputten Feature-Provider: eine Fehlermeldung ueber Code, der
        // voellig in Ordnung ist. Der Wegweiser filtert seit jeher so.
        //
        // Gefiltert wird hier und nicht in `collect_providers()`, weil dort
        // die Tests ihre Attrappen einspeisen -- anonyme Klassen, deren Name
        // auf nichts endet. Die Ausfallsicherheit soll pruefbar bleiben.
        $providers = array_filter(
            $providers,
            static fn(string $classname): bool => str_ends_with($classname, '\\feature_provider'),
            ARRAY_FILTER_USE_KEY
        );

        return self::collect_providers($providers);
    }

    /**
     * Gather descriptors from a discovered provider map.
     *
     * Kept separate from Moodle's component discovery so failure isolation can
     * be tested deterministically.
     *
     * @param array<string, mixed> $providers Provider class names and discovered paths.
     * @return descriptor[]
     */
    private static function collect_providers(array $providers): array {
        $out = [];
        foreach ($providers as $classname => $providerpath) {
            if (!self::provider_file_is_readable($providerpath)) {
                self::report_provider_problem(
                    $classname,
                    'the discovered provider file is not readable: ' . $providerpath
                );
                continue;
            }
            try {
                if (!class_exists($classname)) {
                    self::report_provider_problem($classname, 'the provider class could not be loaded');
                    continue;
                }
                if (!is_a($classname, feature_provider::class, true)) {
                    self::report_provider_problem(
                        $classname,
                        'the class does not implement ' . feature_provider::class
                    );
                    continue;
                }
                $descriptors = $classname::get_descriptors();
            } catch (\Throwable $e) {
                self::report_provider_problem($classname, 'provider loading failed: ' . $e->getMessage());
                continue;
            }
            foreach ($descriptors as $descriptor) {
                if ($descriptor instanceof descriptor) {
                    $out[] = $descriptor;
                    continue;
                }
                self::report_provider_problem(
                    $classname,
                    'get_descriptors() returned an invalid value of type ' . get_debug_type($descriptor)
                );
            }
        }
        return $out;
    }

    /**
     * Report a provider failure without exposing it in the normal UI.
     *
     * @param string $classname Provider class name.
     * @param string $reason Failure reason.
     * @return void
     */
    private static function report_provider_problem(string $classname, string $reason): void {
        debugging('AI feature provider ' . $classname . ': ' . $reason, DEBUG_DEVELOPER);
    }

    /**
     * Resolve duplicate ids in favour of a live tile over a roadmap stub.
     *
     * @param array<string, descriptor> $found
     * @param descriptor $descriptor
     * @return void
     */
    private static function keep_best(array &$found, descriptor $descriptor): void {
        $existing = $found[$descriptor->id] ?? null;
        if ($existing === null || ($existing->comingsoon && !$descriptor->comingsoon)) {
            $found[$descriptor->id] = $descriptor;
        }
    }




    /**
     * What a feature is for -- the group, and so the dashboard section, its
     * tile appears in.
     *
     * Until 27.11.2026 the dashboard grouped by audience. Students never see
     * the page, teachers and course designers overlapped, and "admin tools"
     * collected whatever fitted nowhere else. A purpose says what the tool
     * does, and that is what somebody scanning the page is looking for.
     *
     * @param string $featureid
     * @return string One of the `PURPOSE_*` constants.
     */
    public static function purpose(string $featureid): string {
        $declared = self::all()[$featureid]->purpose ?? null;
        if ($declared !== null && in_array($declared, self::purposes(), true)) {
            return $declared;
        }

        // Ein Plugin, das noch keinen Zweck nennt, landet bei "Inhalte
        // erstellen" -- und meldet sich, statt still eine Zuordnung zu
        // erfinden.
        if (isset(self::all()[$featureid])) {
            debugging(
                "Feature '{$featureid}' does not declare its purpose; falling back to 'create'. "
                    . 'Add purpose: registry::PURPOSE_* to its descriptor.',
                DEBUG_DEVELOPER
            );
        }

        return self::PURPOSE_CREATE;
    }

    /**
     * What sort of thing a feature is: a place you open, or a capability you
     * use inside a course.
     *
     * The dashboard used to decide this by accident. Its card rule read
     * `launchurl ?? feature.php`, so a feature that named a start page was
     * opened and one that did not was explained instead -- not because anyone
     * decided it, but because a field was empty. That made the page look
     * arbitrary to its readers, and it hid real omissions: a plugin that simply
     * forgot its `launchurl` silently became an explained one.
     *
     * The plugin says it now. The derivation below stays only so that an
     * un-migrated provider keeps working, and it reports itself.
     *
     * @param string $featureid
     * @return string One of the `descriptor::KIND_*` constants.
     */
    public static function kind(string $featureid): string {
        $descriptor = self::all()[$featureid] ?? null;
        $declared = $descriptor->kind ?? null;
        if ($declared !== null && in_array($declared, self::kinds(), true)) {
            return $declared;
        }

        if ($descriptor !== null) {
            debugging(
                "Feature '{$featureid}' does not declare its kind; deriving it from launchurl. "
                    . 'Add kind: descriptor::KIND_PAGE or descriptor::KIND_IN_COURSE to its descriptor.',
                DEBUG_DEVELOPER
            );
        }

        return ($descriptor?->launchurl ?? null) !== null
            ? descriptor::KIND_PAGE
            : descriptor::KIND_IN_COURSE;
    }

    /**
     * Every kind a feature may declare.
     *
     * @return string[]
     */
    public static function kinds(): array {
        return [
            descriptor::KIND_PAGE,
            descriptor::KIND_IN_COURSE,
        ];
    }

    /**
     * Every purpose a feature may declare, in the order of the dashboard
     * sections.
     *
     * @return string[]
     */
    public static function purposes(): array {
        return [
            self::PURPOSE_CREATE,
            self::PURPOSE_SUPPORT,
            self::PURPOSE_ASSESS,
            self::PURPOSE_MATERIAL,
            self::PURPOSE_OPERATE,
        ];
    }

    /**
     * Return the localised purpose label for a feature.
     *
     * @param string $featureid
     * @return string
     */
    public static function purpose_label(string $featureid): string {
        return get_string('feature_purpose_' . self::purpose($featureid), self::CONFIG_COMPONENT);
    }

    /**
     * Return the stable icon colour modifier for a feature purpose.
     *
     * @param string $featureid
     * @return string
     */
    public static function icon_modifier(string $featureid): string {
        return 'lh-plugin-card__icon--lhai-' . self::purpose($featureid);
    }

    /**
     * Return source/credit rows for a feature detail page.
     *
     * @param string $featureid
     * @return array<int, array<string, string>>
     */
    public static function origins(string $featureid): array {
        // Wessen Arbeit hier weitergefuehrt wird, weiss nur das Plugin selbst.
        // Hier stand eine Tabelle mit zwei Feature-IDs -- die dritte Fassung
        // desselben Fehlers, nach Name, Icon und Zielgruppe. Ein Fork, der
        // seine Herkunft nennen wollte, musste dafuer eine fremde Datei
        // aendern; und ein Plugin, das die Suite nicht kennt, konnte seine
        // Urheber ueberhaupt nicht nennen. Das ist bei Lizenzangaben mehr als
        // eine Unschoenheit.
        $declared = self::all()[$featureid]->origin ?? null;
        if (is_array($declared) && isset($declared['title'], $declared['authors'])) {
            return [$declared + ['url' => '', 'note' => '']];
        }

        return [[
            'title' => get_string('feature_origin_eledia_title', self::CONFIG_COMPONENT),
            'authors' => 'eLeDia GmbH',
            'url' => 'https://eledia.de',
            'note' => get_string('feature_origin_eledia_note', self::CONFIG_COMPONENT),
        ]];
    }

    /**
     * Whether Moodle's discovered provider path is safe to autoload.
     *
     * @param mixed $providerpath Path returned by core_component.
     * @return bool
     */
    public static function provider_file_is_readable($providerpath): bool {
        return !is_string($providerpath) || $providerpath === '' || is_readable($providerpath);
    }

    /**
     * Subset of descriptors the current user may actually see.
     *
     * @param \context|null $context Context for the capability check.
     * @return descriptor[] Keyed by descriptor id.
     */
    public static function visible(?\context $context = null): array {
        return self::filter($context, false);
    }

    /**
     * What the launcher shows: the visible features plus the locked ones.
     *
     * A premium feature this site is not licensed for used to vanish from
     * the launcher. Nobody asks for what they cannot see, and on a customer's
     * test system a switched-off grant was taken for a missing plugin. The launcher keeps such a tile and draws it
     * locked -- see {@see is_locked()}. Every other consumer keeps asking
     * {@see visible()}, where a locked feature is still absent: it cannot be
     * used, only seen.
     *
     * @param \context|null $context Context for the capability checks.
     * @return descriptor[] Keyed by descriptor id.
     */
    public static function launcher(?\context $context = null): array {
        return self::filter($context, true);
    }

    /**
     * What the suite dashboard shows: the launcher's tiles, plus -- for an
     * administrator -- the features that are switched off.
     *
     * Since 27.11.2026 the switches sit on the tiles themselves. A tile that
     * vanished the moment it was switched off would take its own switch with
     * it, and the only way back would be the settings page. So whoever holds
     * `moodle/site:config` keeps a switched-off feature in its place, drawn
     * dimmed. Everyone else sees exactly what {@see launcher()} returns: for
     * them a switched-off feature is gone, as before.
     *
     * Placeholders are never switched and stay out unless the site shows
     * them; the capability and licence rules of {@see filter()} apply
     * unchanged. {@see launcher()} and {@see visible()} are not affected --
     * the navbar launcher still appears only while visible() has something.
     *
     * @param \context|null $context Context for the capability checks.
     * @return descriptor[] Keyed by descriptor id, in catalogue order.
     */
    public static function dashboard(?\context $context = null): array {
        $withdisabled = has_capability('moodle/site:config', \core\context\system::instance());
        return self::filter($context, true, $withdisabled);
    }

    /**
     * Whether the feature is installed but not part of this site's licence.
     *
     * @param descriptor $descriptor The feature.
     * @return bool
     */
    public static function is_locked(descriptor $descriptor): bool {
        return !policy::is_allowed($descriptor);
    }

    /**
     * Whether the descriptor stands in for a feature that is not installed.
     *
     * The core announces such placeholders ("coming soon", "installable") so
     * a demo shows the whole range. On a customer system they announce tools
     * the customer neither has nor ordered (#31); they are only shown when
     * `local_elediaai_core/showplaceholders` is on.
     *
     * @param descriptor $descriptor The feature.
     * @return bool
     */
    public static function is_placeholder(descriptor $descriptor): bool {
        return $descriptor->comingsoon || $descriptor->installrequired;
    }

    /**
     * The shared filter behind {@see visible()}, {@see launcher()} and {@see dashboard()}.
     *
     * @param \context|null $context Context for the capability checks.
     * @param bool $withlocked Keep premium features the licence does not cover.
     * @param bool $withdisabled Keep features switched off in the suite settings.
     * @return descriptor[] Keyed by descriptor id.
     */
    private static function filter(?\context $context, bool $withlocked, bool $withdisabled = false): array {
        $context ??= \core\context\system::instance();
        $showplaceholders = (bool) get_config('local_elediaai_core', 'showplaceholders');
        $out = [];
        foreach (self::all() as $descriptor) {
            if (!self::is_enabled($descriptor->id) && (!$withdisabled || self::is_placeholder($descriptor))) {
                continue;
            }
            if (!$showplaceholders && self::is_placeholder($descriptor)) {
                continue;
            }
            if (!$withlocked && self::is_locked($descriptor)) {
                continue;
            }
            // Das Audit hat eine eigene Zugangsregel, und sie hat das letzte
            // Wort -- in beide Richtungen. Vorher fiel ein "nein" von
            // can_view() in die normale Capability-Pruefung durch, und
            // moodle/ai:viewaiusagereport sagte dann ja: im Modus "nur
            // Administration" sah eine Managerin die Kachel, und audit.php
            // wies sie ab. Auf Moodle 4.5 kam dazu eine Debugging-Meldung je
            // Seitenaufruf, weil es die Capability dort nicht gibt.
            if ($descriptor->id === 'audit') {
                // Hier has_access(), nicht can_view(): der Schalter ist oben
                // schon entschieden, und can_view() sagt bei "aus" immer nein --
                // die gedaempfte Kachel samt ihrem Schalter verschwaende sonst
                // auch fuer die Administration.
                if (\local_elediaai_core\local\audit_config::has_access($context)) {
                    $out[$descriptor->id] = $descriptor;
                }
                continue;
            }
            if ($descriptor->capability !== null && !self::may_use($descriptor, $context)) {
                continue;
            }
            $out[$descriptor->id] = $descriptor;
        }
        return $out;
    }

    /**
     * Whether the current user holds the feature's capability.
     *
     * A capability used inside a course is granted in the course, not on the
     * site: a teacher who may select sources in one course does not have that
     * right in the system context. For such a feature the overview asks
     * whether any course grants it. A capability Moodle does not know -- its
     * plugin's code is present but not installed -- counts as not held rather
     * than raising a debugging notice on every page.
     *
     * @param descriptor $descriptor The feature.
     * @param \context $context Context for the check.
     * @return bool
     */
    private static function may_use(descriptor $descriptor, \context $context): bool {
        if (!get_capability_info($descriptor->capability)) {
            return false;
        }
        if (has_capability($descriptor->capability, $context)) {
            return true;
        }
        if ($context->contextlevel !== CONTEXT_SYSTEM || self::kind($descriptor->id) !== descriptor::KIND_IN_COURSE) {
            return false;
        }
        return !empty(get_user_capability_course($descriptor->capability, null, true, '', '', 1));
    }

    /**
     * Narrow a set of features by a search phrase.
     *
     * Searched is everything the plugin says about itself and a reader could
     * plausibly type: the name, the one-liner, the longer explanation, the
     * key features and -- for a course capability -- the sentence saying
     * where to find it -- and the name of the group it belongs to. Somebody
     * looking for "Aufgabe" should land on the feedback activity even though
     * its name does not contain the word, and "Quellen" finds every tool in
     * the group "Material und Quellen".
     *
     * All words must match, none of them case-sensitively. That is the same
     * rule the guide's handbook search uses, and two different rules on one
     * site would be worse than either.
     *
     * @param descriptor[] $features Features to narrow, keyed by id.
     * @param string $query Search phrase; empty means no narrowing.
     * @return descriptor[] Keyed by id, order preserved.
     */
    public static function narrow(array $features, string $query = ''): array {
        $words = preg_split('/\s+/u', \core_text::strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY);
        if (!$words) {
            return $features;
        }

        return array_filter($features, static function (descriptor $d) use ($words): bool {
            $haystack = self::search_haystack($d);
            foreach ($words as $word) {
                if (!str_contains($haystack, $word)) {
                    return false;
                }
            }
            return true;
        });
    }

    /**
     * Everything a feature can be found by, lowercased.
     *
     * Its own method because two places need to agree on it: this class, which
     * narrows server-side, and the dashboard's cards, which carry the same text
     * so the browser can narrow again without asking. Were the two lists to
     * drift apart, typing a word would quietly hide a tile that a reload then
     * brought back.
     *
     * @param descriptor $feature The feature.
     * @return string The searchable text.
     */
    public static function search_haystack(descriptor $feature): string {
        return \core_text::strtolower(implode(' ', array_filter([
            $feature->name,
            $feature->description,
            (string) $feature->detaildescription,
            (string) $feature->usagehint,
            implode(' ', array_map('strval', $feature->keyfeatures)),
            self::purpose_label($feature->id),
        ])));
    }

    /**
     * Whether the admin toggle for a feature is on. Defaults to true.
     *
     * @param string $featureid
     * @return bool
     */
    public static function is_enabled(string $featureid): bool {
        if (!self::is_switchable($featureid)) {
            return true;
        }
        $value = get_config(self::CONFIG_COMPONENT, 'feature_' . $featureid . '_enabled');
        return $value === false || (int) $value === 1;
    }

    /**
     * Whether the admin may switch the feature off.
     *
     * The AI marking is a legal duty (EU AI Act, Art. 50), not a feature a
     * site chooses; a switch for it would only suggest otherwise.
     *
     * @param string $featureid
     * @return bool
     */
    public static function is_switchable(string $featureid): bool {
        return !in_array($featureid, self::ALWAYS_ON, true);
    }

    /**
     * Refuse the request when the feature is switched off.
     *
     * Entry points of a feature call this so that switching it off takes the
     * feature away, not only its dashboard tile.
     *
     * @param string $featureid
     * @return void
     * @throws \moodle_exception When the feature is switched off.
     */
    public static function require_enabled(string $featureid): void {
        if (!self::is_enabled($featureid)) {
            throw new \moodle_exception('feature_disabled', self::CONFIG_COMPONENT);
        }
    }

    /**
     * Whether a component still offers something after the admin toggles.
     *
     * Fuer Stellen, die eine Funktion nur ueber ihre Komponente kennen: die
     * Placement-Registry der Chat-Engine, der Werkzeugkatalog von elediamcp,
     * die Uebergaben der Aktivitaetensuche. Eine Komponente ohne eigene
     * schaltbare Funktion gilt als eingeschaltet -- sonst sperrte ein fehlender
     * Provider, was nie einen Schalter hatte. Platzhalter zaehlen nicht mit: sie
     * stehen fuer etwas, das nicht installiert ist.
     *
     * @param string $component Frankenstyle component name.
     * @return bool False only when every switchable feature of it is off.
     */
    public static function is_component_enabled(string $component): bool {
        $switchable = 0;
        foreach (self::all() as $descriptor) {
            if (
                $descriptor->component !== $component
                || self::is_placeholder($descriptor)
                || !self::is_switchable($descriptor->id)
            ) {
                continue;
            }
            if (self::is_enabled($descriptor->id)) {
                return true;
            }
            $switchable++;
        }
        return $switchable === 0;
    }

    /**
     * Refuse the request when every feature of the component is switched off.
     *
     * @param string $component Frankenstyle component name.
     * @return void
     * @throws \moodle_exception When the component's features are switched off.
     */
    public static function require_component_enabled(string $component): void {
        if (!self::is_component_enabled($component)) {
            throw new \moodle_exception('feature_disabled', self::CONFIG_COMPONENT);
        }
    }

    /**
     * Persist the enabled flag for a feature.
     *
     * @param string $featureid
     * @param bool $enabled
     * @return void
     */
    public static function set_enabled(string $featureid, bool $enabled): void {
        set_config('feature_' . $featureid . '_enabled', $enabled ? 1 : 0, self::CONFIG_COMPONENT);
    }

    /**
     * Clear the in-process caches. For tests after mutating providers.
     *
     * @return void
     */
    public static function reset_cache(): void {
        self::$descriptors = null;
        self::$maturities = [];
        policy::reset_cache();
    }

    /** @var array<string, int|null> Declared maturity per component, once per request. */
    private static array $maturities = [];

    /**
     * The maturity a plugin declares for itself, or null if it declares none.
     *
     * Read out of the plugin's own version.php, because Moodle keeps it
     * nowhere else: `core_plugin_manager` drops the value while loading a
     * plugin from disk, and asking its plugininfo for `maturity` raises
     * „Invalid plugin property accessed". The constant is only used by the
     * update checker, for plugins in the directory -- not for installed ones.
     *
     * Reading the file is what the core does too ({@see \core\plugininfo\base
     * ::load_disk_version()}); the result is kept for the request so a grid of
     * twenty tiles includes twenty files once, not twenty times.
     *
     * @param string $component Frankenstyle component name.
     * @return int|null One of the MATURITY_* constants, or null.
     */
    public static function maturity(string $component): ?int {
        if (array_key_exists($component, self::$maturities)) {
            return self::$maturities[$component];
        }

        self::$maturities[$component] = null;
        $dir = \core_component::get_component_directory($component);
        if ($dir === null || !is_readable($dir . '/version.php')) {
            return null;
        }

        // Dieselben zwei Namen, die auch der Kern beim Einlesen bedient: alte
        // Aktivitaetsmodule schreiben in $module statt in $plugin.
        $plugin = new \stdClass();
        $module = $plugin;
        include($dir . '/version.php');
        $wert = $plugin->maturity ?? ($module->maturity ?? null);
        if (is_int($wert)) {
            self::$maturities[$component] = $wert;
        }

        return self::$maturities[$component];
    }

    /**
     * Whether this component calls itself finished.
     *
     * A plugin that declares nothing counts as released: the suite must not
     * put a caution on somebody else's plugin because it stayed silent.
     *
     * @param string $component Frankenstyle component name.
     * @return bool
     */
    public static function is_released(string $component): bool {
        $maturity = self::maturity($component);

        return $maturity === null || $maturity >= MATURITY_STABLE;
    }
}
