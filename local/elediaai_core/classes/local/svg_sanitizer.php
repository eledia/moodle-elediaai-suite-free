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
 * Cleaning of SVG diagrams from a language model.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local;

use DOMDocument;
use DOMElement;
use DOMNode;
use InvalidArgumentException;

/**
 * Turns SVG from a model into an SVG that is safe to serve from the course files (#315).
 *
 * Moodle has no SVG sanitizer, and `PARAM_CLEANHTML` turns inline SVG into text. The
 * graphic therefore becomes a file, and this class decides what may be in it. It works
 * as an allow list and builds a NEW document: only elements and attributes that are
 * known to be harmless are copied, everything else is dropped. A browser opening an
 * SVG file directly runs scripts in it, so nothing is repaired -- when the root is not
 * an `svg`, the file is too large or contains a DOCTYPE or entity, it is refused.
 */
final class svg_sanitizer {
    /** @var int Largest accepted input in bytes. */
    public const MAX_BYTES = 100000;

    /** @var int Most elements that survive; a diagram needs a few dozen. */
    public const MAX_ELEMENTS = 600;

    /** @var int Deepest nesting. */
    public const MAX_DEPTH = 12;

    /** @var string The SVG namespace. */
    private const NS = 'http://www.w3.org/2000/svg';

    /** @var string[] Elements that are copied. Text content is kept only in the text elements. */
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'title', 'desc', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'path', 'text', 'tspan', 'marker', 'lineargradient', 'radialgradient', 'stop', 'use',
    ];

    /** @var string[] Elements that may hold text. */
    private const TEXT_ELEMENTS = ['text', 'tspan', 'title', 'desc'];

    /** @var string[] Attributes that are copied (lower case, as the browser reads them). */
    private const ATTRIBUTES = [
        'id', 'class', 'x', 'y', 'cx', 'cy', 'r', 'rx', 'ry', 'x1', 'y1', 'x2', 'y2', 'width', 'height',
        'd', 'points', 'transform', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-dasharray', 'opacity', 'fill-opacity', 'stroke-opacity', 'fill-rule', 'font-family',
        'font-size', 'font-weight', 'font-style', 'text-anchor', 'dominant-baseline', 'dx', 'dy',
        'viewbox', 'preserveaspectratio', 'marker-start', 'marker-mid', 'marker-end', 'markerwidth',
        'markerheight', 'refx', 'refy', 'orient', 'markerunits', 'offset', 'stop-color', 'stop-opacity',
        'gradientunits', 'gradienttransform', 'x', 'y', 'href', 'xlink:href',
    ];

    /**
     * Clean one SVG.
     *
     * @param string $svg Raw SVG source from the model.
     * @return string Clean SVG source, with namespace and viewBox.
     * @throws InvalidArgumentException With the reason, when the graphic cannot be used.
     */
    public static function clean(string $svg): string {
        $svg = trim($svg);
        if ($svg === '') {
            throw new InvalidArgumentException('empty');
        }
        if (strlen($svg) > self::MAX_BYTES) {
            throw new InvalidArgumentException('too large');
        }
        // A DOCTYPE or an entity declaration is how XML bombs and external reads start. Nothing legitimate needs them.
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) {
            throw new InvalidArgumentException('doctype or entity');
        }

        $source = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $source->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $source->documentElement;
        if (!$loaded || $root === null || strtolower($root->localName) !== 'svg') {
            throw new InvalidArgumentException('not an svg document');
        }

        $target = new DOMDocument('1.0', 'UTF-8');
        $count = 0;
        $out = self::copy_element($root, $target, 0, $count);
        $out->setAttribute('xmlns', self::NS);
        if (!$out->hasAttribute('viewBox')) {
            $w = (float) $out->getAttribute('width');
            $h = (float) $out->getAttribute('height');
            if ($w <= 0 || $h <= 0) {
                throw new InvalidArgumentException('no size');
            }
            $out->setAttribute('viewBox', '0 0 ' . self::number($w) . ' ' . self::number($h));
        }
        // A diagram scales with its box: fixed pixel size would not fit a narrow page.
        $out->removeAttribute('width');
        $out->removeAttribute('height');
        $target->appendChild($out);

        $clean = $target->saveXML($out);
        if ($clean === false || strlen($clean) > self::MAX_BYTES) {
            throw new InvalidArgumentException('too large');
        }
        return $clean;
    }

    /**
     * Make a cleaned SVG fit for display: every simple shape must lie inside the viewBox, and the graphic gets a white
     * background so that it stays readable on dark themes (#315).
     *
     * Shapes with a transform on themselves or an ancestor and paths are not measured. A drawing that spills out of its
     * box is refused, because the page would show it cut off.
     *
     * @param string $clean Output of {@see self::clean()}.
     * @return string The SVG with a background rectangle as first child.
     * @throws InvalidArgumentException When a shape lies outside the viewBox.
     */
    public static function fit(string $clean): string {
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($clean, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->documentElement;
        if (!$loaded || $root === null) {
            throw new InvalidArgumentException('not an svg document');
        }
        $box = preg_split('/[\s,]+/', trim($root->getAttribute('viewBox')));
        if (count($box) !== 4) {
            throw new InvalidArgumentException('bad viewBox');
        }
        [$bx, $by, $bw, $bh] = array_map('floatval', $box);
        if ($bw <= 0 || $bh <= 0) {
            throw new InvalidArgumentException('bad viewBox');
        }
        $tolerance = 1.0;
        $inside = static function (float $x1, float $y1, float $x2, float $y2) use ($bx, $by, $bw, $bh, $tolerance): bool {
            return $x1 >= $bx - $tolerance && $y1 >= $by - $tolerance
                && $x2 <= $bx + $bw + $tolerance && $y2 <= $by + $bh + $tolerance;
        };
        $num = static fn(DOMElement $e, string $a): float => (float) $e->getAttribute($a);
        foreach ($doc->getElementsByTagName('*') as $element) {
            $skip = false;
            for ($n = $element; $n instanceof DOMElement; $n = $n->parentNode) {
                if ($n->hasAttribute('transform')) {
                    $skip = true;
                    break;
                }
                if (in_array($n->localName, ['defs', 'marker', 'symbol'], true)) {
                    $skip = true;
                    break;
                }
            }
            if ($skip) {
                continue;
            }
            $ok = true;
            switch ($element->localName) {
                case 'rect':
                    $x = $num($element, 'x');
                    $y = $num($element, 'y');
                    $ok = $inside($x, $y, $x + $num($element, 'width'), $y + $num($element, 'height'));
                    break;
                case 'circle':
                    $r = $num($element, 'r');
                    $ok = $inside(
                        $num($element, 'cx') - $r,
                        $num($element, 'cy') - $r,
                        $num($element, 'cx') + $r,
                        $num($element, 'cy') + $r
                    );
                    break;
                case 'ellipse':
                    $rx = $num($element, 'rx');
                    $ry = $num($element, 'ry');
                    $ok = $inside(
                        $num($element, 'cx') - $rx,
                        $num($element, 'cy') - $ry,
                        $num($element, 'cx') + $rx,
                        $num($element, 'cy') + $ry
                    );
                    break;
                case 'line':
                    $ok = $inside(
                        min($num($element, 'x1'), $num($element, 'x2')),
                        min($num($element, 'y1'), $num($element, 'y2')),
                        max($num($element, 'x1'), $num($element, 'x2')),
                        max($num($element, 'y1'), $num($element, 'y2'))
                    );
                    break;
                case 'text':
                    if ($element->hasAttribute('x') && $element->hasAttribute('y')) {
                        $ok = $inside($num($element, 'x'), $num($element, 'y'), $num($element, 'x'), $num($element, 'y'));
                    }
                    break;
            }
            if (!$ok) {
                throw new InvalidArgumentException('outside viewbox');
            }
        }
        self::default_paint($doc);
        $background = $doc->createElementNS(self::NS, 'rect');
        $background->setAttribute('x', self::number($bx));
        $background->setAttribute('y', self::number($by));
        $background->setAttribute('width', self::number($bw));
        $background->setAttribute('height', self::number($bh));
        $background->setAttribute('fill', '#ffffff');
        $root->insertBefore($background, $root->firstChild);
        $result = $doc->saveXML($root);
        if ($result === false || strlen($result) > self::MAX_BYTES) {
            throw new InvalidArgumentException('too large');
        }
        return $result;
    }

    /**
     * Give shapes a visible paint where the model left it out. An SVG shape without `fill` is black, which turns a box
     * with a black label into a black square and a line path into a filled blob (#315).
     *
     * @param DOMDocument $doc The cleaned document.
     */
    private static function default_paint(DOMDocument $doc): void {
        foreach ($doc->getElementsByTagName('*') as $element) {
            for ($n = $element->parentNode; $n instanceof DOMElement; $n = $n->parentNode) {
                if (in_array($n->localName, ['defs', 'marker', 'symbol'], true)) {
                    continue 2;
                }
            }
            switch ($element->localName) {
                case 'rect':
                case 'circle':
                case 'ellipse':
                case 'polygon':
                    if (!$element->hasAttribute('fill')) {
                        $element->setAttribute('fill', '#eef3fb');
                    }
                    if (!$element->hasAttribute('stroke')) {
                        $element->setAttribute('stroke', '#334155');
                    }
                    break;
                case 'path':
                case 'polyline':
                case 'line':
                    if (!$element->hasAttribute('stroke')) {
                        $element->setAttribute('stroke', '#334155');
                        if (!$element->hasAttribute('stroke-width')) {
                            $element->setAttribute('stroke-width', '2');
                        }
                    }
                    if ($element->localName !== 'line' && !$element->hasAttribute('fill')) {
                        $element->setAttribute('fill', 'none');
                    }
                    break;
                case 'text':
                case 'tspan':
                    if (!$element->hasAttribute('fill')) {
                        $element->setAttribute('fill', '#111827');
                    }
                    break;
            }
        }
    }

    /**
     * Copy one element with its allowed attributes and children.
     *
     * @param DOMElement $from Source element.
     * @param DOMDocument $doc Target document.
     * @param int $depth Nesting depth.
     * @param int $count Running element count.
     * @return DOMElement The copy.
     * @throws InvalidArgumentException When a limit is exceeded.
     */
    private static function copy_element(DOMElement $from, DOMDocument $doc, int $depth, int &$count): DOMElement {
        if ($depth > self::MAX_DEPTH || ++$count > self::MAX_ELEMENTS) {
            throw new InvalidArgumentException('too complex');
        }
        $name = strtolower($from->localName);
        // Camel-case names the browser expects for SVG.
        $names = ['lineargradient' => 'linearGradient', 'radialgradient' => 'radialGradient'];
        $copy = $doc->createElement($names[$name] ?? $name);

        foreach ($from->attributes as $attribute) {
            $attrname = strtolower($attribute->nodeName);
            if (!in_array($attrname, self::ATTRIBUTES, true) || !self::value_allowed($attrname, $attribute->nodeValue)) {
                continue;
            }
            $camel = ['viewbox' => 'viewBox', 'preserveaspectratio' => 'preserveAspectRatio',
                'markerwidth' => 'markerWidth', 'markerheight' => 'markerHeight', 'refx' => 'refX', 'refy' => 'refY',
                'markerunits' => 'markerUnits', 'gradientunits' => 'gradientUnits',
                'gradienttransform' => 'gradientTransform'];
            $copy->setAttribute($camel[$attrname] ?? $attrname, $attribute->nodeValue);
        }

        foreach ($from->childNodes as $child) {
            if ($child instanceof DOMElement) {
                if (in_array(strtolower($child->localName), self::ELEMENTS, true)) {
                    $copy->appendChild(self::copy_element($child, $doc, $depth + 1, $count));
                }
            } else if ($child->nodeType === XML_TEXT_NODE && in_array($name, self::TEXT_ELEMENTS, true)) {
                $copy->appendChild($doc->createTextNode(self::text($child)));
            }
        }
        return $copy;
    }

    /**
     * Whether an attribute value is harmless.
     *
     * @param string $attribute Lower-case attribute name.
     * @param string $value Value.
     * @return bool
     */
    private static function value_allowed(string $attribute, string $value): bool {
        $lower = strtolower(preg_replace('/[\s\x00-\x1f]+/', '', $value));
        if (preg_match('/javascript:|data:|vbscript:|expression\(|@import|&#/', $lower)) {
            return false;
        }
        if ($attribute === 'href' || $attribute === 'xlink:href') {
            // Only a reference inside the graphic itself.
            return preg_match('/^#[a-z0-9_-]+$/', $lower) === 1;
        }
        // A functional reference (fill, marker, gradient) may only point at an id in the same file.
        if (str_contains($lower, 'url(')) {
            return preg_match('/^url\(#[a-z0-9_-]+\)(none|[a-z#0-9]*)?$/', $lower) === 1;
        }
        return true;
    }

    /**
     * Text content: the characters, nothing that looks like markup.
     *
     * @param DOMNode $node Text node.
     * @return string
     */
    private static function text(DOMNode $node): string {
        return \core_text::substr(trim(preg_replace('/\s+/', ' ', (string) $node->nodeValue)), 0, 300);
    }

    /**
     * A number without trailing zeros.
     *
     * @param float $value Number.
     * @return string
     */
    private static function number(float $value): string {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
