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
 * Shared feature-card grid renderer for the AI Suite dashboards.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_elediaai_core\output;

use html_writer;
use local_elediaai_core\feature\descriptor;
use local_elediaai_core\feature\registry;
use local_elediaai_core\local\feature_docs;
use local_elediaai_core\local\feature_switch;
use local_elediaai_core\output\lucide_icon;
use moodle_url;

/**
 * Renders feature descriptors as the `lh-plugin-card` grid used by the
 * suite-wide Overview and feature-registry surfaces.
 */
class feature_grid {
    /** @var string Drawn when a feature names an icon the sprite does not have. */
    private const ICON_FALLBACK = 'cube';

    /** @var string Modifier of a card whose feature is switched off. */
    public const CARD_OFF = 'lh-ai-suite-card--off';

    /** @var string Modifier of a card that opens a tool (see opens_tool()). */
    public const CARD_OPENS = 'lh-ai-suite-card--opens';

    /** @var string Lucide name of the arrow behind a title that opens a tool. */
    private const ARROW_ICON = 'arrow-right';

    /** @var string Lucide name of the book that leads to a plugin's documentation. */
    private const DOC_ICON = 'book';

    /** @var array<string, \stdClass|null> Release and version per component, once per request. */
    private static array $versions = [];

    /**
     * CSS for the suite-wide feature-card grid and its search box.
     *
     * @return string Raw CSS (without a wrapping <style> tag).
     */
    public static function styles(): string {
        return '
.lh-ai-suite-controls {
    align-items: center;
    display: flex;
    flex-wrap: wrap;
    gap: .5rem;
    margin: 0 0 .75rem;
}
.lh-ai-suite-controls__label {
    font-size: var(--font-size-small);
    font-weight: 700;
    margin: 0;
}
.lh-ai-suite-controls__input {
    background: var(--eai-surface);
    border: 1px solid var(--lh-border);
    border-radius: var(--eai-radius);
    color: var(--eai-fg);
    flex: 1 1 18rem;
    max-width: 32rem;
    padding: .4rem .7rem;
}
/* Der Knopf steht unmittelbar neben dem Eingabefeld. Gemessen am 06.09.2026:
   unter Boost traegt er Bootstraps 8px, das Feld die 10px der Suite -- zwei
   Radien nebeneinander sieht man. Unter theme_elediaai stimmten sie schon
   ueberein; diese Regel macht das themenunabhaengig. */
.lh-ai-suite-controls .btn {
    border-radius: var(--eai-radius);
}
.lh-ai-suite-controls__input:focus-visible {
    border-color: var(--eai-accent);
    outline: 2px solid var(--eai-accent);
    outline-offset: 1px;
}
/* Uniform, calm icon tiles (round, soft grey, slate glyph) — the group is
   carried by the section heading, so the
   grid reads clean instead of a patchwork of pastel colours. */
.lh-plugin-card__icon {
    align-items: center;
    background: var(--eai-bg);
    border-radius: 50%;
    color: var(--eai-fg-dim);
    display: inline-flex;
    height: 3rem;
    justify-content: center;
    width: 3rem;
}
.lh-plugin-card__icon .lucide {
    height: 1.5rem;
    width: 1.5rem;
}
/* Die Kachel-Illustrationen.
   Die Zeichnungen bringen keine Farben mit -- sie tragen Klassen, und die
   werden hier bedient. Deshalb folgt dasselbe Bild der Palette von
   theme_elediaai, bleibt unter Boost lesbar und funktioniert im dunklen
   Farbmodus, ohne dass jemand eine zweite Fassung zeichnet. Das geht nur,
   weil render_image() die SVG inline stellt: in einem <img> waere sie ein
   eigenes Dokument und saehe weder currentColor noch die --eai-Token. */
.eai-ill {
    display: block;
    height: 100%;
    max-width: 100%;
    width: 100%;
}
.eai-ill__line,
.eai-ill__hair,
.eai-ill__track,
.eai-ill__check,
.eai-ill__fill-stroke {
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.eai-ill__line {
    stroke: currentColor;
    stroke-width: 2;
    opacity: .5;
}
.eai-ill__hair {
    stroke: currentColor;
    stroke-width: 2;
    opacity: .26;
}
.eai-ill__track {
    stroke: currentColor;
    stroke-width: 2;
    opacity: .3;
    stroke-dasharray: 5 4;
}
.eai-ill__wash {
    fill: currentColor;
    opacity: .05;
    stroke: none;
}
.eai-ill__fill {
    fill: var(--eai-accent);
    stroke: none;
}
.eai-ill__fill-stroke {
    stroke: var(--eai-accent);
    stroke-width: 2.5;
}
/* Der Haken und die Zeilen, die auf der Akzentflaeche liegen: sie muessen
   gegen den Akzent stehen, nicht gegen den Kachelgrund. */
.eai-ill__check {
    stroke: var(--eai-accent-ink);
    stroke-width: 2.2;
}
.eai-ill__on-fill {
    fill: none;
    stroke: var(--eai-accent-ink);
    stroke-width: 2;
    stroke-linecap: round;
    opacity: .85;
}
/* Feste Hoehe statt Seitenverhaeltnis: bei 16:7 wuchs die Flaeche auf einer
   breiten Kachel auf 174px und nahm mehr Raum ein als der Text, den sie
   begleitet. Die Zeichnung passt sich ein, statt gestreckt zu werden. */
.lh-ai-suite-card__image {
    align-items: center;
    /* Aus currentColor gemischt, nicht als fester Schwarzschleier: so dreht
       sich die Flaeche mit, wenn die Karte hell oder dunkel wird, statt auf
       dunklem Grund unsichtbar zu sein. Die erste Zeile ist der Rueckfall
       fuer Browser ohne color-mix. */
    background: rgba(0, 0, 0, .035);
    background: color-mix(in srgb, currentColor 5%, transparent);
    border-radius: var(--eai-radius);
    display: flex;
    height: 6.5rem;
    justify-content: center;
    margin: 0 0 .85rem;
    overflow: hidden;
    padding: .5rem .75rem;
    transition: background-color .15s ease;
}
/* Das Symbol steht in derselben Flaeche wie eine Zeichnung, nur groesser als
   die alte Kachel -- es soll die Flaeche fuellen, nicht darin verloren gehen. */
.lh-ai-suite-card__placeholder {
    align-items: center;
    background: var(--eai-accent-wash);
    border-radius: 50%;
    color: var(--eai-accent-text);
    display: inline-flex;
    height: 3.4rem;
    justify-content: center;
    width: 3.4rem;
}
.lh-ai-suite-card__placeholder .lucide {
    height: 1.7rem;
    width: 1.7rem;
}
/* Die Fusszeile: der Schalter links, die Symbolaktionen rechts in einer
   eigenen Gruppe. Die Gruppe schiebt sich mit margin-left: auto nach rechts,
   damit die Symbole auch dort stehen, wo die Karte keinen Schalter hat --
   sonst saesse das Zahnrad einer Lehrkraft-Ansicht links und das einer
   Admin-Ansicht rechts. */
.lh-ai-suite-card .lh-plugin-card__actions {
    align-items: center;
    display: flex;
    gap: .5rem;
    justify-content: space-between;
    margin-top: auto;
    min-height: 48px;
    width: 100%;
}
.lh-ai-suite-card__tools {
    align-items: center;
    display: flex;
    gap: .25rem;
    margin-left: auto;
}
/* Eine Kachel, die ein Werkzeug oeffnet, ist als Ganze der Link.
   Der Titel traegt ihn -- damit hat er einen echten Namen -- und ein ::after
   legt sich ueber die Karte, so dass jede Stelle klickt, auch das Bild.
   Kacheln ohne Ziel tragen die Klasse --opens nicht und keinen Link: bis zum
   27.11.2026 war jede Kachel klickbar, und rund die Haelfte lud dabei nur die
   Uebersicht neu. Eine Flaeche, die auf den Zeiger antwortet und dann nichts
   tut, ist schlechter als eine, die ruhig bleibt. */
.lh-ai-suite-card {
    position: relative;
}
.lh-ai-suite-card__link {
    color: inherit;
    text-decoration: none;
    transition: color .15s ease;
}
.lh-ai-suite-card--opens .lh-ai-suite-card__link::after {
    content: "";
    inset: 0;
    position: absolute;
}
.lh-ai-suite-card__link:hover {
    color: inherit;
    text-decoration: none;
}
/* Der Pfeil sagt vor dem Klick, dass die Kachel irgendwohin fuehrt. Er steht
   im Link (damit er mit dem Titel die Farbe wechselt) und ist fuer
   Hilfstechnik stumm: der Name des Links ist der Name des Werkzeugs. */
.lh-ai-suite-card__arrow {
    display: none;
}
.lh-ai-suite-card--opens .lh-ai-suite-card__arrow {
    display: inline-block;
    height: .85em;
    margin-left: .3em;
    transition: transform .15s ease;
    vertical-align: -.05em;
    width: .85em;
}
.lh-ai-suite-card--opens:hover .lh-ai-suite-card__link,
.lh-ai-suite-card--opens .lh-ai-suite-card__link:focus-visible {
    color: var(--eai-accent-text);
}
.lh-ai-suite-card--opens:hover .lh-ai-suite-card__arrow,
.lh-ai-suite-card--opens .lh-ai-suite-card__link:focus-visible .lh-ai-suite-card__arrow {
    transform: translateX(3px);
}
/* Der Fokusring gehoert um die Karte, nicht um die Ueberschrift: geklickt
   wird die Karte, also muss man am Ring sehen, was man trifft. */
.lh-ai-suite-card--opens:has(.lh-ai-suite-card__link:focus-visible) {
    outline: 2px solid var(--eai-accent);
    outline-offset: 2px;
}
.lh-ai-suite-card__link:focus-visible {
    outline: none;
}
.lh-ai-suite-card--opens:hover {
    border-color: var(--eai-accent);
}
.lh-ai-suite-card--opens:hover .lh-ai-suite-card__image {
    background: var(--eai-accent-wash);
}
/* Eine Symbolaktion der Kachel (Buch, Zahnrad): eine feste,
   runde Trefferflaeche von 40px, die ueber der Klickflaeche der Karte liegt.
   Ohne eigene Farbregel erbte sie die Linkfarbe des Wirtsthemes und stand
   unter Boost blau in einer orangen Karte. Der Rahmen des Kunden gehoert
   ihm; die Flaeche darin uns. */
.lh-ai-suite-card__action {
    align-items: center;
    border-radius: 50%;
    color: var(--eai-accent);
    display: inline-flex;
    flex: 0 0 auto;
    height: 2.5rem;
    justify-content: center;
    position: relative;
    text-decoration: none;
    transition: background-color .15s ease, color .15s ease;
    width: 2.5rem;
    z-index: 1;
}
.lh-ai-suite-card__action .lucide {
    height: 1.25rem;
    transition: transform .2s ease;
    width: 1.25rem;
}
.lh-ai-suite-card__action:hover,
.lh-ai-suite-card__action:focus-visible {
    background: var(--eai-accent-wash);
    color: var(--eai-accent-hover);
    text-decoration: none;
}
.lh-ai-suite-card__action:focus-visible {
    outline: 2px solid var(--eai-accent);
    outline-offset: 2px;
}
/* Das Zahnrad dreht an: eine Bewegung, die nur dieses Symbol hat und die
   sagt, dass hier etwas eingestellt wird. */
.lh-ai-suite-card__settings:hover .lucide,
.lh-ai-suite-card__settings:focus-visible .lucide {
    transform: rotate(60deg);
}
/* Das Buch hebt sich ein wenig an, als naehme man es aus dem Regal. */
.lh-ai-suite-card__doc:hover .lucide,
.lh-ai-suite-card__doc:focus-visible .lucide {
    transform: translateY(-2px);
}
.lh-ai-suite-section__title {
    color: var(--eai-fg);
    font-size: var(--font-size-h2);
    margin: 2rem 0 .25rem;
}
.lh-ai-suite-grid + .lh-ai-suite-section__title {
    border-top: 1px solid var(--eai-line);
    padding-top: 2rem;
}
.lh-ai-suite-section__intro {
    color: var(--eai-muted);
    margin: 0 0 1.25rem;
    max-width: 60ch;
}
.lh-ai-suite-card__where {
    align-items: start;
    color: var(--eai-muted);
    display: flex;
    font-size: var(--font-size-small);
    gap: .4rem;
    margin: 0 0 .25rem;
}
.lh-ai-suite-card__where svg {
    flex: none;
    height: 1em;
    margin-top: .15em;
    width: 1em;
}
/* Release und Version, nur fuer die Administration: eine leise Zeile unter
   der Zielgruppe, keine Marke. Tabellarische Ziffern, damit zwei Karten
   nebeneinander vergleichbar bleiben. */
.lh-ai-suite-card__version {
    color: var(--eai-muted);
    font-size: var(--font-size-caption);
    font-variant-numeric: tabular-nums;
    line-height: 1.2;
    margin-top: .2rem;
}
/* Abgeschaltet (nur fuer die Administration sichtbar). Gedaempft, aber nicht
   durch Deckkraft auf dem Text: halbtransparente Schrift faellt unter 4,5:1.
   Gedaempft werden die Flaeche und das Bild; Titel und Text lesen den
   gedaempften Ton, der den Kontrast haelt. Der gestrichelte Rand sagt es
   ein zweites Mal, ohne Farbe. */
.lh-ai-suite-card.lh-ai-suite-card--off {
    background: var(--eai-bg);
    border-style: dashed;
}
.lh-ai-suite-card--off .lh-ai-suite-card__image {
    filter: grayscale(1);
    opacity: .55;
}
.lh-ai-suite-card--off .lh-plugin-card__title,
.lh-ai-suite-card--off .lh-plugin-card__body {
    color: var(--eai-muted);
}
/* Der Schalter. Er liegt wie das Zahnrad ueber der Klickflaeche der Karte. */
.lh-ai-suite-switch {
    margin: 0;
    position: relative;
    z-index: 1;
}
.lh-ai-suite-switch__button {
    align-items: center;
    background: transparent;
    border: 0;
    border-radius: var(--eai-radius-pill);
    color: var(--eai-fg);
    cursor: pointer;
    display: inline-flex;
    font-size: var(--font-size-small);
    font-weight: 700;
    gap: .5rem;
    min-height: 44px;
    padding: 0 .35rem;
}
.lh-ai-suite-switch__button:focus-visible {
    outline: 2px solid var(--eai-accent);
    outline-offset: 2px;
}
.lh-ai-suite-switch__button[aria-busy="true"] {
    cursor: progress;
}
.lh-ai-suite-switch__track {
    background: var(--eai-surface);
    border: 2px solid var(--eai-muted);
    border-radius: var(--eai-radius-pill);
    display: inline-block;
    flex: none;
    height: 1.5rem;
    position: relative;
    transition: background-color 120ms ease, border-color 120ms ease, box-shadow 120ms ease;
    width: 2.75rem;
}
.lh-ai-suite-switch__track::after {
    background: var(--eai-muted);
    border-radius: 50%;
    content: "";
    height: 1rem;
    left: .15rem;
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    transition: left 120ms ease, background-color 120ms ease, transform 120ms ease;
    width: 1rem;
}
/* Unter dem Zeiger deutet der Knopf an, wohin ein Klick ihn schiebt: an
   rueckt er nach links, aus nach rechts. Der Ring um die Bahn sagt, dass der
   Schalter gemeint ist und nicht die Karte darunter. Die erste box-shadow-
   Zeile ist der Rueckfall fuer Browser ohne color-mix. */
.lh-ai-suite-switch__button:hover .lh-ai-suite-switch__track,
.lh-ai-suite-switch__button:focus-visible .lh-ai-suite-switch__track {
    box-shadow: 0 0 0 4px var(--eai-accent-wash);
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--eai-accent) 22%, transparent);
}
.lh-ai-suite-switch__button[aria-checked="false"]:hover .lh-ai-suite-switch__track::after,
.lh-ai-suite-switch__button[aria-checked="false"]:focus-visible .lh-ai-suite-switch__track::after {
    transform: translate(3px, -50%);
}
.lh-ai-suite-switch__button[aria-checked="true"]:hover .lh-ai-suite-switch__track::after,
.lh-ai-suite-switch__button[aria-checked="true"]:focus-visible .lh-ai-suite-switch__track::after {
    transform: translate(-3px, -50%);
}
.lh-ai-suite-switch__button[aria-checked="true"] .lh-ai-suite-switch__track {
    background: var(--eai-accent-strong);
    border-color: var(--eai-accent-strong);
}
.lh-ai-suite-switch__button[aria-checked="true"] .lh-ai-suite-switch__track::after {
    background: var(--eai-accent-ink);
    left: 1.4rem;
}
.lh-ai-suite-switch__button[aria-checked="true"] .lh-ai-suite-switch__state--off,
.lh-ai-suite-switch__button[aria-checked="false"] .lh-ai-suite-switch__state--on {
    display: none;
}
/* Ohne Bewegung bleibt, was die Farbe sagt: Ring, Akzentflaeche, Titelton.
   Knopf, Pfeil, Zahnrad und Buch stehen still. */
@media (prefers-reduced-motion: reduce) {
    .lh-ai-suite-switch__track,
    .lh-ai-suite-switch__track::after,
    .lh-ai-suite-card__arrow,
    .lh-ai-suite-card__action .lucide {
        transition: none;
    }
    .lh-ai-suite-switch__button:hover .lh-ai-suite-switch__track::after,
    .lh-ai-suite-switch__button:focus-visible .lh-ai-suite-switch__track::after {
        transform: translateY(-50%);
    }
    .lh-ai-suite-card--opens:hover .lh-ai-suite-card__arrow,
    .lh-ai-suite-card--opens .lh-ai-suite-card__link:focus-visible .lh-ai-suite-card__arrow,
    .lh-ai-suite-card__settings:hover .lucide,
    .lh-ai-suite-card__settings:focus-visible .lucide,
    .lh-ai-suite-card__doc:hover .lucide,
    .lh-ai-suite-card__doc:focus-visible .lucide {
        transform: none;
    }
}
';
    }

    /**
     * Render the grid.
     *
     * @param \local_elediaai_core\feature\descriptor[] $features Features to display, keyed by id.
     * @param array $options {
     *     showsettingsgear?: bool   Show the settings gear-link for users with
     *                               moodle/site:config (default true).
     *     showadmincontrols?: bool  Show release, version and the on/off switch
     *                               for users with moodle/site:config (default true).
     *     switchurl?: moodle_url    Where the switch form posts to (default: the
     *                               dashboard). Pass the page's own URL, filters
     *                               included, so the redirect keeps them.
     *     matching?: string[]       Ids that pass the current filter; the rest
     *                               is rendered hidden.
     *     groupbypurpose?: bool     One section per purpose (default true);
     *                               false draws a single grid without headings.
     * }
     * @return string HTML.
     */
    public static function render(array $features, array $options = []): string {
        $showsettingsgear = $options['showsettingsgear'] ?? true;
        // Versions and switches are the administration's business. Asked once
        // here, not per card; null means "draw the card as everybody sees it".
        $switchurl = ($options['showadmincontrols'] ?? true) && feature_switch::can_switch()
            ? ($options['switchurl'] ?? new moodle_url('/local/elediaai_core/index.php'))
            : null;
        $grouped = $options['groupbypurpose'] ?? true;
        // Ids that pass the current filter. Everything else is rendered but
        // hidden: the page ships every tile so the browser can widen the
        // filter again without a round trip, while a reader without
        // JavaScript -- or someone opening a bookmarked, filtered link --
        // still sees exactly the selection the address asks for.
        $matching = $options['matching'] ?? null;
        $cansiteconfig = $showsettingsgear
            && has_capability('moodle/site:config', \core\context\system::instance());

        if (!$grouped) {
            return self::render_grid($features, $cansiteconfig, $matching, $switchurl);
        }

        // Ein Abschnitt je Zweck, in der Reihenfolge von registry::purposes()
        // (Entscheidung des Product Owners, 27.11.2026). Vorher teilte die
        // Seite nach "oeffnen / im Kurs" und filterte zusaetzlich nach
        // Zielgruppe -- zwei Achsen, von denen keine sagte, wozu ein Werkzeug
        // da ist. Ob eine Kachel oeffnet oder sagt, wo man sie findet, steht
        // weiter auf der Kachel selbst (Nutzungshinweis).
        $bypurpose = array_fill_keys(registry::purposes(), []);
        foreach ($features as $id => $feature) {
            $bypurpose[registry::purpose($id)][$id] = $feature;
        }

        $html = '';
        foreach ($bypurpose as $purpose => $group) {
            if (empty($group)) {
                continue;
            }
            // A section whose every tile is filtered away folds up with them,
            // heading and all -- otherwise the page keeps a promise ("Material
            // and sources") under which nothing stands.
            $empty = $matching !== null
                && array_intersect(array_keys($group), $matching) === [];
            $html .= html_writer::start_tag('section', [
                'class' => 'lh-ai-suite-section',
                'data-region' => 'feature-section',
                'data-purpose' => $purpose,
                'aria-labelledby' => 'lh-ai-suite-section-' . $purpose,
                'hidden' => $empty ? 'hidden' : null,
            ]);
            $html .= html_writer::tag(
                'h2',
                get_string('dashboard_purpose_' . $purpose, 'local_elediaai_core'),
                ['class' => 'lh-ai-suite-section__title', 'id' => 'lh-ai-suite-section-' . $purpose]
            );
            $html .= html_writer::tag(
                'p',
                get_string('dashboard_purpose_' . $purpose . '_intro', 'local_elediaai_core'),
                ['class' => 'lh-ai-suite-section__intro']
            );
            $html .= self::render_grid($group, $cansiteconfig, $matching, $switchurl);
            $html .= html_writer::end_tag('section');
        }

        return $html;
    }

    /**
     * One grid of cards, without a heading of its own.
     *
     * @param \local_elediaai_core\feature\descriptor[] $features
     * @param bool $cansiteconfig
     * @param string[]|null $matching Ids that pass the filter, null for all.
     * @param moodle_url|null $switchurl Target of the switch form, null without admin controls.
     * @return string HTML.
     */
    private static function render_grid(
        array $features,
        bool $cansiteconfig,
        ?array $matching = null,
        ?moodle_url $switchurl = null
    ): string {
        $html = html_writer::start_tag('div', [
            'class' => 'lh-plugin-grid lh-plugin-grid--cols-3 lh-ai-suite-grid',
            'role' => 'list',
        ]);

        foreach ($features as $id => $feature) {
            $hidden = $matching !== null && !in_array($id, $matching, true);
            $html .= self::render_card($feature, $cansiteconfig, $hidden, $switchurl);
        }

        $html .= html_writer::end_tag('div');

        return $html;
    }

    /**
     * The search box above the grid.
     *
     * The audience pills that stood next to it are gone since 27.11.2026: the
     * page is divided by purpose now, and the sections already are the
     * groups. A second grouping as a filter would only cut across them.
     *
     * Server-side, over GET. Twenty-two tiles would filter fine in the
     * browser, but a link that survives being bookmarked and works without
     * JavaScript is worth more than the animation -- and the guide's handbook
     * search next door already works exactly this way.
     *
     * @param moodle_url $baseurl Page the form submits to.
     * @param string $query Current search phrase.
     * @return string HTML.
     */
    public static function render_controls(moodle_url $baseurl, string $query = ''): string {
        $html = html_writer::start_tag('form', [
            'class' => 'lh-ai-suite-controls',
            'method' => 'get',
            'action' => $baseurl->out_omit_querystring(),
            'role' => 'search',
            'data-region' => 'feature-search-form',
        ]);

        $html .= html_writer::tag(
            'label',
            get_string('dashboard_search_label', 'local_elediaai_core'),
            ['for' => 'lh-ai-suite-q', 'class' => 'lh-ai-suite-controls__label']
        );
        $html .= html_writer::empty_tag('input', [
            'type' => 'search',
            'id' => 'lh-ai-suite-q',
            'name' => 'q',
            'value' => $query,
            'class' => 'lh-ai-suite-controls__input',
            'placeholder' => get_string('dashboard_search_placeholder', 'local_elediaai_core'),
            'data-region' => 'feature-search',
            'autocomplete' => 'off',
        ]);
        // The button is the no-JavaScript path and nothing else. Where the
        // module runs it removes it: a control that only repeats what typing
        // has already done invites the reader to wonder what it does
        // differently.
        $html .= html_writer::tag(
            'button',
            get_string('dashboard_search_button', 'local_elediaai_core'),
            ['type' => 'submit', 'class' => 'btn btn-secondary', 'data-region' => 'feature-search-submit']
        );
        $html .= html_writer::end_tag('form');

        return $html;
    }

    /**
     * Release and version of the plugin the feature belongs to.
     *
     * One quiet line in the card's meta area, for the administration only --
     * the inventory that used to stand under the grid answered the same
     * question one table away from the tile it was about. Values as Moodle
     * installed them (`release`, `versiondb`), not as the files on disk say.
     *
     * @param descriptor $feature
     * @return string HTML, or '' when the component is not installed.
     */
    private static function render_version(descriptor $feature): string {
        $component = $feature->component;
        if (!array_key_exists($component, self::$versions)) {
            $info = \core_plugin_manager::instance()->get_plugin_info($component);
            self::$versions[$component] = $info === null || empty($info->versiondb)
                ? null
                : (object) ['release' => (string) ($info->release ?? ''), 'version' => (string) $info->versiondb];
        }
        $v = self::$versions[$component];
        if ($v === null) {
            return '';
        }

        $visible = $v->release !== '' ? $v->release . ' · ' . $v->version : $v->version;
        $label = get_string('feature_version', 'local_elediaai_core', (object) [
            'component' => $component,
            'release' => $v->release !== '' ? $v->release : '—',
            'version' => $v->version,
        ]);

        return html_writer::tag(
            'div',
            html_writer::span(s($visible), '', ['aria-hidden' => 'true'])
                . html_writer::span(s($label), 'sr-only'),
            [
                'class' => 'lh-ai-suite-card__version',
                'title' => $label,
                'data-region' => 'feature-version',
            ]
        );
    }

    /**
     * The on/off switch of a card.
     *
     * A real form, so it works without JavaScript: it posts the state it
     * would switch to, and `index.php` writes it and comes back to the same
     * filtered view. The module `local_elediaai_core/feature_switch` catches
     * the submit and does the same through the external function, without
     * leaving the page.
     *
     * The button carries `role="switch"` and `aria-checked`; its name is the
     * feature's, in a visually hidden span, and does not change with the
     * state -- that is what `aria-checked` is for. "On"/"Off" next to the
     * track is for the eye and hidden from assistive technology, which hears
     * the state already.
     *
     * @param descriptor $feature
     * @param bool $enabled Current state.
     * @param moodle_url $switchurl Where the form posts to.
     * @return string HTML.
     */
    private static function render_switch(descriptor $feature, bool $enabled, moodle_url $switchurl): string {
        $label = get_string('feature_switch_label', 'local_elediaai_core', $feature->name);

        $html = html_writer::start_tag('form', [
            'class' => 'lh-ai-suite-switch',
            'method' => 'post',
            'action' => $switchurl->out(false),
            'data-region' => 'feature-switch-form',
        ]);
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
        $html .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'feature', 'value' => $feature->id]);
        $html .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => 'enabled',
            'value' => $enabled ? '0' : '1',
            'data-region' => 'feature-switch-target',
        ]);
        $html .= html_writer::tag(
            'button',
            html_writer::span('', 'lh-ai-suite-switch__track', ['aria-hidden' => 'true'])
                . html_writer::span(
                    s(get_string('feature_switch_on', 'local_elediaai_core')),
                    'lh-ai-suite-switch__state lh-ai-suite-switch__state--on',
                    ['aria-hidden' => 'true']
                )
                . html_writer::span(
                    s(get_string('feature_switch_off', 'local_elediaai_core')),
                    'lh-ai-suite-switch__state lh-ai-suite-switch__state--off',
                    ['aria-hidden' => 'true']
                )
                . html_writer::span(s($label), 'sr-only'),
            [
                'type' => 'submit',
                'class' => 'lh-ai-suite-switch__button',
                'role' => 'switch',
                'aria-checked' => $enabled ? 'true' : 'false',
                'title' => $label,
                'data-region' => 'feature-switch',
            ]
        );
        $html .= html_writer::end_tag('form');

        return $html;
    }

    /**
     * The tool a card opens, whether or not the feature is switched on.
     *
     * Only a real destination counts. A `launchurl` that is the feature's own
     * `configurl` is the settings page under a second name -- the gear already
     * leads there, and a title doing the same is a second control for one
     * target. An install tile leads to its install page. A feature outside
     * the licence (`registry::is_locked`) opens nothing: its pages would turn
     * the visitor away.
     *
     * Kept apart from the on/off state because the switch changes that on the
     * page without a reload, and the module needs to know where the title
     * would lead once the feature is on again.
     *
     * Until 27.11.2026 a card without such a destination led back to the
     * dashboard -- a click that only reloaded the page it was made on.
     *
     * @param descriptor $feature
     * @return moodle_url|null Null when the card opens nothing.
     */
    public static function tool_url(descriptor $feature): ?moodle_url {
        if (registry::is_locked($feature)) {
            return null;
        }
        if ($feature->installrequired) {
            return $feature->installurl;
        }
        $launch = $feature->launchurl;
        if ($launch === null) {
            return null;
        }
        if ($feature->configurl !== null && $launch->compare($feature->configurl, URL_MATCH_EXACT)) {
            return null;
        }
        return $launch;
    }

    /**
     * Whether the card opens a tool, and so whether its title is a link.
     *
     * The one rule for the title: it is a link exactly when it opens a tool.
     * A switched-off feature opens nothing -- its pages throw
     * `require_enabled()`.
     *
     * @param descriptor $feature
     * @return bool
     */
    public static function opens_tool(descriptor $feature): bool {
        return self::tool_url($feature) !== null && registry::is_enabled($feature->id);
    }

    /**
     * Where the book on the card leads: the plugin's user documentation.
     *
     * Null when the plugin ships no `docs/02-user-doc*.md` -- the free package
     * leaves out what its allow list does not name -- and for placeholders,
     * whose component stands in for a plugin that is not installed. The rule
     * lives in {@see feature_docs}, together with the access rule of the page
     * it leads to, so a book never leads to an error.
     *
     * Independent of the switch, the licence and the reader's role: reading
     * about a feature is something everybody who sees its tile may do.
     *
     * @param descriptor $feature
     * @return moodle_url|null
     */
    public static function doc_url(descriptor $feature): ?moodle_url {
        return feature_docs::url($feature);
    }

    /**
     * The feature's illustration, inlined, or nothing when it ships none.
     *
     * Inlined rather than served through an `<img>` tag, and that is not a
     * preference. An SVG loaded via `<img>` is an isolated document: it sees
     * neither `currentColor` nor the page's custom properties, so a drawing
     * referenced that way cannot follow the theme. Measured, not assumed --
     * the same file renders black in an `<img>` and in the page's colour when
     * inlined. Inlining is what lets one drawing work on eLeDia.ai's palette
     * and on Boost's, in light and in dark.
     *
     * Decorative on purpose: `aria-hidden` and no title, because the card
     * carries the feature's name as a heading right beneath it. A screen
     * reader announcing the name twice is worse than not describing a picture
     * that only sets a mood.
     *
     * @param descriptor $feature The feature.
     * @return string
     */
    /**
     * The marks in the tile's top right corner, or nothing when it has none.
     *
     * Two different questions share the corner: is the tool finished
     * (maturity), and will it ever reach a customer (distribution). A tile can
     * carry both, so they sit in one row instead of on top of each other.
     *
     * @param descriptor $feature
     * @return string
     */
    private static function render_marks(descriptor $feature): string {
        $marks = self::render_distribution($feature) . self::render_maturity($feature);
        if ($marks === '') {
            return '';
        }

        return html_writer::tag('span', $marks, ['class' => 'lh-ai-suite-card__marks']);
    }

    /**
     * The mark on a tool that stays on eLeDia's own sites.
     *
     * Said by the plugin itself (`descriptor::DISTRIBUTION_INTERNAL`), not
     * looked up in a table here: the core knows no plugins. Shown as text and
     * not only as a tooltip, because "you will not get this" is the one thing
     * about the tile a visitor must not miss.
     *
     * @param descriptor $feature
     * @return string
     */
    private static function render_distribution(descriptor $feature): string {
        if (!$feature->is_internal()) {
            return '';
        }

        return html_writer::tag('span', s(get_string('feature_distribution_internal', 'local_elediaai_core')), [
            'class' => 'lh-ai-suite-card__distribution',
            'title' => get_string('feature_distribution_internal_help', 'local_elediaai_core'),
        ]);
    }

    /**
     * The quiet mark on a feature that does not call itself finished.
     *
     * Only the unfinished ones carry it. Sixteen of twenty tiles do, which
     * makes it closer to a texture than to a signal -- so it is deliberately
     * low-contrast rather than alarm-coloured, and the four released tools
     * stand out by having nothing.
     *
     * The state is the plugin's own `$plugin->maturity`; nothing is declared
     * twice, and a plugin that arrives later brings its answer with it.
     *
     * @param descriptor $feature
     * @return string
     */
    private static function render_maturity(descriptor $feature): string {
        if (registry::is_released($feature->component)) {
            return '';
        }

        $maturity = registry::maturity($feature->component);
        $key = $maturity !== null && $maturity < MATURITY_BETA
            ? 'feature_maturity_alpha'
            : 'feature_maturity_beta';

        return html_writer::tag('span', s(get_string($key, 'local_elediaai_core')), [
            'class' => 'lh-ai-suite-card__maturity',
            'title' => get_string($key . '_help', 'local_elediaai_core'),
        ]);
    }

    /**
     * The feature's illustration, inlined, or nothing when it ships none.
     *
     * Inlined rather than served through an `<img>` tag, and that is not a
     * preference. An SVG loaded via `<img>` is an isolated document: it sees
     * neither `currentColor` nor the page's custom properties, so a drawing
     * referenced that way cannot follow the theme. Measured, not assumed --
     * the same file renders black in an `<img>` and in the page's colour when
     * inlined. Inlining is what lets one drawing work on eLeDia.ai's palette
     * and on Boost's, in light and in dark.
     *
     * Decorative on purpose: `aria-hidden` and no title, because the card
     * carries the feature's name as a heading right beneath it. A screen
     * reader announcing the name twice is worse than not describing a picture
     * that only sets a mood.
     *
     * @param descriptor $feature The feature.
     * @return string
     */
    private static function render_image(descriptor $feature): string {
        if ($feature->imagename === null) {
            return self::render_image_fallback($feature);
        }

        // Only a plain file name, and only from the providing component's own
        // pix directory. The value comes from a provider rather than from a
        // request, but a descriptor is the one place a plugin outside this
        // repository writes into, and a name is cheaper to check than to trust.
        if (!preg_match('/^[a-z0-9_-]+$/', $feature->imagename)) {
            debugging(
                'AI feature ' . $feature->id . ' asks for the illustration "'
                    . $feature->imagename . '", which is not a plain file name.',
                DEBUG_DEVELOPER
            );
            return self::render_image_fallback($feature);
        }

        $dir = \core_component::get_component_directory($feature->component);
        if ($dir === null) {
            return self::render_image_fallback($feature);
        }

        $path = $dir . '/pix/' . $feature->imagename . '.svg';
        if (!is_readable($path)) {
            debugging(
                'AI feature ' . $feature->id . ' names the illustration "'
                    . $feature->imagename . '", which is not readable at ' . $path . '.',
                DEBUG_DEVELOPER
            );
            return '';
        }

        $svg = file_get_contents($path);
        if ($svg === false || !str_contains($svg, '<svg')) {
            return '';
        }

        // The drawings ship with this suite and are reviewed with it; what is
        // stripped here is the one thing a stray editor export adds that has
        // no business inside a page.
        $svg = preg_replace('/<\?xml[^>]*\?>/', '', $svg);
        $svg = preg_replace('/<!DOCTYPE[^>]*>/', '', $svg);

        return html_writer::div(
            trim((string) $svg),
            'lh-ai-suite-card__image',
            ['aria-hidden' => 'true']
        );
    }

    /**
     * The same area, filled with the feature's icon, for a feature with no drawing.
     *
     * Without this a card that ships no illustration has a different shape
     * from its neighbours -- title at the top, a hole where the picture is on
     * every other card. One tile in that state makes the whole grid look
     * unfinished, and the reader blames the feature rather than the missing
     * file.
     *
     * @param descriptor $feature The feature.
     * @return string
     */
    private static function render_image_fallback(descriptor $feature): string {
        return html_writer::div(
            html_writer::div(
                self::render_icon($feature),
                'lh-ai-suite-card__placeholder ' . registry::icon_modifier($feature->id)
            ),
            'lh-ai-suite-card__image lh-ai-suite-card__image--placeholder',
            ['aria-hidden' => 'true']
        );
    }

    /**
     * The feature's icon, never an empty tile.
     *
     * `lucide_icon::render()` answers an unknown name with the empty string,
     * which used to paint a bare grey circle on the dashboard -- twice, as it
     * happens, because two plugins named icons the sprite does not carry. A
     * placeholder is a poor icon; an empty circle is a bug that nobody reports
     * because it looks deliberate.
     *
     * @param descriptor $feature The feature.
     * @return string
     */
    private static function render_icon(descriptor $feature): string {
        $svg = lucide_icon::render($feature->icon);
        if ($svg !== '') {
            return $svg;
        }

        debugging(
            'AI feature ' . $feature->id . ' (' . $feature->component . ') asks for the icon "'
                . $feature->icon . '", which the shared sprite does not contain.',
            DEBUG_DEVELOPER
        );
        return lucide_icon::render(self::ICON_FALLBACK);
    }

    /**
     * The card's title: a link when the card opens a tool, plain text otherwise.
     *
     * A switchable card with a destination always gets the `<a>`, carrying
     * the destination in `data-href-on`. Switched off it has no `href` -- an
     * `<a>` without one is no link, is not focusable and is not announced as
     * one -- so `local_elediaai_core/feature_switch` only has to set or remove
     * `href` and the card's `--opens` modifier. Whatever the module draws
     * after a switch is exactly what this method draws after a reload.
     *
     * @param descriptor $feature
     * @param moodle_url|null $toolurl The card's destination, see tool_url().
     * @param bool $opens Whether the card opens it now, see opens_tool().
     * @param bool $switchable Whether the card carries a switch.
     * @return string HTML.
     */
    private static function render_title(
        descriptor $feature,
        ?moodle_url $toolurl,
        bool $opens,
        bool $switchable
    ): string {
        $name = s($feature->name);
        if ($toolurl === null || (!$opens && !$switchable)) {
            return $name;
        }

        $attributes = ['class' => 'lh-ai-suite-card__link'];
        if ($opens) {
            $attributes['href'] = $toolurl->out(false);
        }
        if ($switchable) {
            $attributes['data-href-on'] = $toolurl->out(false);
        }

        return html_writer::tag(
            'a',
            $name . lucide_icon::render(self::ARROW_ICON, 'lh-ai-suite-card__arrow'),
            $attributes
        );
    }

    /**
     * One feature card.
     *
     * @param descriptor $feature The feature to draw.
     * @param bool $cansiteconfig Whether the visitor may open settings.
     * @param bool $hidden Whether the current filter excludes the card.
     * @param moodle_url|null $switchurl Target of the switch form; null draws no admin controls.
     * @return string
     */
    private static function render_card(
        descriptor $feature,
        bool $cansiteconfig,
        bool $hidden = false,
        ?moodle_url $switchurl = null
    ): string {
        $cardclasses = 'lh-plugin-card lh-ai-suite-card';
        // Installed, but not part of the licence (#29): shown, dimmed like a
        // placeholder, and without a link into a page that would turn the
        // visitor away (tool_url()).
        $locked = registry::is_locked($feature);
        if ($feature->comingsoon || $feature->installrequired || $locked) {
            $cardclasses .= ' lh-plugin-card--locked';
        }

        // Abgeschaltet (27.11.2026): nur die Administration bekommt so eine
        // Karte zu sehen (registry::dashboard()). Sie bleibt an ihrem Platz,
        // gedaempft, und fuehrt nicht in die Funktion -- deren Seiten werfen
        // bei abgeschalteter Funktion require_enabled() eine Ausnahme.
        $switchable = $switchurl !== null && feature_switch::has_switch($feature);
        $off = !registry::is_enabled($feature->id);
        if ($off) {
            $cardclasses .= ' ' . self::CARD_OFF;
        }
        $toolurl = self::tool_url($feature);
        $opens = self::opens_tool($feature);
        if ($opens) {
            $cardclasses .= ' ' . self::CARD_OPENS;
        }

        $card = html_writer::start_tag('article', [
            'class' => $cardclasses,
            'role' => 'listitem',
            'data-feature-id' => s($feature->id),
            // The value the browser filters on. It carries exactly what
            // registry::narrow() reads, so the live filter and the server-side
            // one cannot drift into two different answers.
            'data-search' => registry::search_haystack($feature),
            'data-feature-name' => $switchable ? $feature->name : null,
            'hidden' => $hidden ? 'hidden' : null,
        ]);
        $card .= self::render_image($feature);
        $card .= html_writer::start_tag('div', ['class' => 'lh-plugin-card__top']);
        $card .= html_writer::start_tag('div', ['class' => 'lh-plugin-card__meta']);
        // Die Zeile erscheint nur, wenn sie etwas sagt.
        //
        // Bis zum 06.09.2026 trug sie jede Kachel. Nachgezaehlt auf der
        // gerenderten Seite: 21 Kacheln, 21 Zeilen, zwei verschiedene Werte --
        // 14 mal "Verfuegbar" und 7 mal "Im Kurs", und beide jeweils konstant
        // innerhalb ihres Abschnitts. Die Seite ist nach genau dieser Grenze
        // geteilt und die Ueberschriften sagen es bereits ("Werkzeuge, die Sie
        // oeffnen" / "In Ihren Kursen verfuegbar"); wo etwas zu finden ist,
        // steht ausserdem im Nutzungshinweis darunter. Eine Angabe, die auf
        // allen Nachbarn dieselbe ist, unterscheidet nichts -- sie kostet nur
        // eine Zeile ueber jedem Titel.
        //
        // "Installierbar" und "In Vorbereitung" bleiben: die stehen auf
        // wenigen Kacheln und genau das ist ihr Wert.
        //
        // Seit 1.6.0 teilt die Seite nach Zweck, nicht mehr nach dieser
        // Grenze. Die Zeile kommt trotzdem nicht zurueck: wo etwas zu finden
        // ist, sagt der Nutzungshinweis der Kachel.
        $kicker = null;
        if ($locked) {
            $kicker = get_string('feature_status_locked', 'local_elediaai_core');
        } else if ($feature->installrequired) {
            $kicker = get_string('feature_status_install', 'local_elediaai_core');
        } else if ($feature->comingsoon) {
            $kicker = get_string('feature_status_coming', 'local_elediaai_core');
        }
        if ($kicker !== null) {
            $card .= html_writer::tag(
                'div',
                s($kicker),
                ['class' => 'lh-plugin-card__kicker lh-eyebrow lh-eyebrow--upper']
            );
        }
        // Steht auf jeder schaltbaren Karte im Dokument und ist versteckt,
        // solange die Funktion laeuft: das Modul blendet ihn um, ohne den
        // Satz ein zweites Mal formulieren zu muessen.
        if ($switchable || $off) {
            $card .= html_writer::tag(
                'div',
                s(get_string('feature_status_off', 'local_elediaai_core')),
                [
                    'class' => 'lh-plugin-card__kicker lh-eyebrow lh-eyebrow--upper',
                    'data-region' => 'feature-off',
                    'hidden' => $off ? null : 'hidden',
                ]
            );
        }
        $card .= html_writer::tag(
            'h2',
            self::render_title($feature, $toolurl, $opens, $switchable),
            ['class' => 'lh-plugin-card__title']
        );
        if ($switchurl !== null) {
            $card .= self::render_version($feature);
        }
        $card .= self::render_marks($feature);
        $card .= html_writer::end_tag('div');
        $card .= html_writer::end_tag('div');

        $card .= html_writer::tag('p', s($feature->description), ['class' => 'lh-plugin-card__body']);
        if ($locked) {
            $card .= html_writer::tag(
                'p',
                lucide_icon::render('lock') . html_writer::span(s(get_string('feature_locked_hint', 'local_elediaai_core'))),
                ['class' => 'lh-ai-suite-card__where']
            );
        }

        // The answer on the card, not one click away: the question a course
        // capability raises is "where do I find this", and it is short enough
        // to answer here.
        if ($feature->usagehint !== null && trim($feature->usagehint) !== '') {
            $card .= html_writer::tag(
                'p',
                lucide_icon::render('compass') . html_writer::span(s($feature->usagehint)),
                ['class' => 'lh-ai-suite-card__where']
            );
        }

        // Fusszeile: der Schalter links, die Symbolaktionen rechts in einer
        // eigenen Gruppe (lh-ai-suite-card__tools). Jede Symbolaktion traegt
        // lh-ai-suite-card__action -- die runde Trefferflaeche und ihr
        // Hover-Zustand haengen an dieser Klasse, nicht am einzelnen Symbol.
        $tools = '';
        // Das Buch zuerst: Lesen darf jede und jeder, die die Kachel sieht --
        // auch auf abgeschalteten und gesperrten Kacheln, denn gerade dort
        // ist die Frage "was waere das?" offen. Das Zahnrad folgt dahinter.
        $docurl = self::doc_url($feature);
        if ($docurl !== null) {
            $doclabel = feature_docs::title($feature->component);
            $tools .= html_writer::link(
                $docurl,
                lucide_icon::render(self::DOC_ICON)
                    . html_writer::tag('span', s($doclabel), ['class' => 'accesshide']),
                [
                    'class' => 'lh-ai-suite-card__action lh-ai-suite-card__doc',
                    'aria-label' => $doclabel,
                    'title' => $doclabel,
                ]
            );
        }
        if ($cansiteconfig && $feature->configurl !== null) {
            $tools .= html_writer::link(
                $feature->configurl,
                lucide_icon::render('gear')
                    . html_writer::tag('span', s(get_string('feature_settings', 'local_elediaai_core')), [
                        'class' => 'accesshide',
                    ]),
                [
                    'class' => 'lh-ai-suite-card__action lh-ai-suite-card__settings',
                    'aria-label' => get_string('feature_settings', 'local_elediaai_core'),
                    'title' => get_string('feature_settings', 'local_elediaai_core'),
                ]
            );
        }

        $actions = html_writer::start_tag('div', ['class' => 'lh-plugin-card__actions']);
        if ($switchable) {
            $actions .= self::render_switch($feature, !$off, $switchurl);
        }
        if ($tools !== '') {
            $actions .= html_writer::div($tools, 'lh-ai-suite-card__tools');
        }
        $actions .= html_writer::end_tag('div');

        $card .= $actions;
        $card .= html_writer::end_tag('article');

        return $card;
    }
}
