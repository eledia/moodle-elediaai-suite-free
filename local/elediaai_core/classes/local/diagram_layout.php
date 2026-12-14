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
 * Draws a structure diagram (kind, nodes, order) as SVG, without Moodle and without a browser.
 *
 * The language model describes the structure, this class does the geometry (#317). The same input gives the
 * same SVG. Arrows always end at the edge of the target box. A structure that does not fit is rejected.
 *
 * @package    local_elediaai_core
 * @copyright  2026 eLeDia GmbH
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace local_elediaai_core\local;

use InvalidArgumentException;

/**
 * Layout of flow, inout, cycle, hierarchy, compare and timeline diagrams.
 */
final class diagram_layout {
    /** @var string[] Kinds this version draws. */
    public const KINDS = ['flow', 'inout', 'cycle', 'hierarchy', 'compare', 'timeline'];

    /** @var int Longest label in characters; longer ones are cut. */
    public const MAX_LABEL = 40;

    /** @var int Most lines a label may wrap to. */
    private const MAX_LINES = 3;

    /** @var float Estimated glyph width as a fraction of the font size. */
    private const GLYPH = 0.55;

    /** @var int[] Font sizes tried in turn. */
    private const FONT_SIZES = [13, 12, 11];

    /** @var int Outer margin. */
    private const MARGIN = 12;

    /** @var int Arrowhead length. */
    private const HEAD = 9;

    /** @var string[][] Fill and stroke colour per role. */
    private const COLOURS = [
        'node' => ['#eef3fb', '#334155'],
        'in' => ['#e6f4ea', '#2f6f44'],
        'out' => ['#fdf0e1', '#9a5b13'],
        'process' => ['#dbe7fb', '#1e3a8a'],
        'ink' => ['#334155', '#cbd5e1'],
        'body' => ['#ffffff', '#ffffff'],
    ];

    /**
     * Draw a diagram.
     *
     * @param array $spec `kind`, `nodes` (each `label`, for inout also `role`) and optional `title`; the order of the nodes
     *     is the order of the arrows in flow and cycle.
     * @return string The SVG document.
     * @throws InvalidArgumentException When the structure is unknown, too large or does not fit.
     */
    public static function svg(array $spec): string {
        $kind = (string) ($spec['kind'] ?? '');
        if (!in_array($kind, self::KINDS, true)) {
            throw new InvalidArgumentException('unknown diagram kind');
        }
        $nodes = $kind === 'compare' ? self::columns($spec['columns'] ?? null) : self::nodes($spec['nodes'] ?? null);
        foreach (self::FONT_SIZES as $size) {
            try {
                return self::$kind($nodes, $size);
            } catch (InvalidArgumentException $e) {
                if ($e->getMessage() !== 'label does not fit') {
                    throw $e;
                }
            }
        }
        throw new InvalidArgumentException('label does not fit');
    }

    /**
     * Characters of a string (UTF-8), without depending on mbstring.
     *
     * @param string $text Text.
     * @return string[]
     */
    private static function chars(string $text): array {
        return preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Length in characters.
     *
     * @param string $text Text.
     * @return int
     */
    private static function len(string $text): int {
        return count(self::chars($text));
    }

    /**
     * Normalise the node list.
     *
     * @param mixed $raw The `nodes` entry.
     * @return array[] Each with `label` and `role`.
     */
    private static function nodes(mixed $raw): array {
        if (!is_array($raw) || !array_is_list($raw)) {
            throw new InvalidArgumentException('nodes missing');
        }
        $out = [];
        foreach ($raw as $node) {
            $label = is_array($node) ? (string) ($node['label'] ?? '') : (is_string($node) ? $node : '');
            $label = trim((string) preg_replace('/\s+/u', ' ', strip_tags($label)));
            if ($label === '') {
                throw new InvalidArgumentException('empty label');
            }
            if (self::len($label) > self::MAX_LABEL) {
                $label = rtrim(implode('', array_slice(self::chars($label), 0, self::MAX_LABEL - 1))) . '…';
            }
            $role = is_array($node) ? (string) ($node['role'] ?? '') : '';
            $id = is_array($node) ? trim((string) ($node['id'] ?? '')) : '';
            $parent = is_array($node) ? trim((string) ($node['parent'] ?? '')) : '';
            $out[] = ['label' => $label, 'role' => $role, 'id' => $id, 'parent' => $parent];
        }
        return $out;
    }

    /**
     * Normalise the two columns of a comparison.
     *
     * @param mixed $raw The `columns` entry: two objects with `title` and `items`.
     * @return array[] Each with `label` (title) and `items`.
     */
    private static function columns(mixed $raw): array {
        if (!is_array($raw) || !array_is_list($raw) || count($raw) !== 2) {
            throw new InvalidArgumentException('compare needs two columns');
        }
        $out = [];
        foreach ($raw as $column) {
            $title = self::clean_label(is_array($column) ? (string) ($column['title'] ?? '') : '');
            $items = is_array($column) && is_array($column['items'] ?? null) ? array_values($column['items']) : [];
            if ($title === '' || count($items) < 1 || count($items) > 4) {
                throw new InvalidArgumentException('compare needs a title and 1 to 4 items per column');
            }
            $clean = [];
            foreach ($items as $item) {
                $text = self::clean_label(is_string($item) ? $item : '');
                if ($text === '') {
                    throw new InvalidArgumentException('empty label');
                }
                $clean[] = $text;
            }
            $out[] = ['label' => $title, 'items' => $clean];
        }
        return $out;
    }

    /**
     * A label without markup, whitespace collapsed and cut to the longest allowed length.
     *
     * @param string $label Raw label.
     * @return string
     */
    private static function clean_label(string $label): string {
        $label = trim((string) preg_replace('/\s+/u', ' ', strip_tags($label)));
        if (self::len($label) > self::MAX_LABEL) {
            $label = rtrim(implode('', array_slice(self::chars($label), 0, self::MAX_LABEL - 1))) . '…';
        }
        return $label;
    }

    /**
     * Wrap a label into lines that fit a box of the given width.
     *
     * @param string $label The label.
     * @param float $width Box width.
     * @param int $size Font size.
     * @return string[] Lines.
     */
    private static function wrap(string $label, float $width, int $size): array {
        $limit = (int) floor(($width - 10) / (self::GLYPH * $size));
        if ($limit < 4) {
            throw new InvalidArgumentException('label does not fit');
        }
        $lines = [];
        $current = '';
        $words = [];
        foreach (explode(' ', $label) as $word) {
            if (self::len($word) <= $limit) {
                $words[] = $word;
            } else if ($size === min(self::FONT_SIZES)) {
                // At the smallest font a word that still does not fit is cut with hyphens instead of losing the diagram.
                $chars = self::chars($word);
                while (count($chars) > $limit) {
                    $words[] = implode('', array_splice($chars, 0, $limit - 1)) . '-';
                }
                $words[] = implode('', $chars);
            } else {
                throw new InvalidArgumentException('label does not fit');
            }
        }
        foreach ($words as $word) {
            $try = $current === '' ? $word : $current . ' ' . $word;
            if (self::len($try) <= $limit) {
                $current = $try;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        $lines[] = $current;
        if (count($lines) > self::MAX_LINES) {
            throw new InvalidArgumentException('label does not fit');
        }
        return $lines;
    }

    /**
     * Height of a box that holds the most lines of all labels.
     *
     * @param array[] $wrapped Lines per node.
     * @param int $size Font size.
     * @return float
     */
    private static function box_height(array $wrapped, int $size): float {
        $most = max(array_map('count', $wrapped));
        return (float) ($most * ($size + 3) + 14);
    }

    /**
     * One box with its centred label.
     *
     * @param float $x Left.
     * @param float $y Top.
     * @param float $w Width.
     * @param float $h Height.
     * @param string[] $lines Label lines.
     * @param string $role Colour role.
     * @param int $size Font size.
     * @return string
     */
    private static function box(float $x, float $y, float $w, float $h, array $lines, string $role, int $size): string {
        [$fill, $stroke] = self::COLOURS[$role] ?? self::COLOURS['node'];
        $out = '<rect x="' . self::n($x) . '" y="' . self::n($y) . '" width="' . self::n($w) . '" height="' . self::n($h)
            . '" rx="6" fill="' . $fill . '" stroke="' . $stroke . '" stroke-width="2"/>';
        return $out . self::lines($x + $w / 2, $y, $h, $lines, $size);
    }

    /**
     * Centred text lines in a band.
     *
     * @param float $cx Centre x.
     * @param float $y Top of the band.
     * @param float $h Height of the band.
     * @param string[] $lines Lines.
     * @param int $size Font size.
     * @return string
     */
    private static function lines(float $cx, float $y, float $h, array $lines, int $size): string {
        $step = $size + 3;
        $top = $y + ($h - count($lines) * $step) / 2 + $size - 1;
        $out = '';
        foreach ($lines as $i => $line) {
            $out .= '<text x="' . self::n($cx) . '" y="' . self::n($top + $i * $step) . '" text-anchor="middle"'
                . ' font-family="sans-serif" font-size="' . $size . '" fill="#111827">'
                . htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</text>';
        }
        return $out;
    }

    /**
     * An arrow from one point to another, the head ending exactly at the second point.
     *
     * @param float $x1 Start x.
     * @param float $y1 Start y.
     * @param float $x2 Tip x.
     * @param float $y2 Tip y.
     * @return string
     */
    private static function arrow(float $x1, float $y1, float $x2, float $y2): string {
        $length = hypot($x2 - $x1, $y2 - $y1);
        if ($length < self::HEAD + 6) {
            throw new InvalidArgumentException('arrow too short');
        }
        $ux = ($x2 - $x1) / $length;
        $uy = ($y2 - $y1) / $length;
        $bx = $x2 - $ux * self::HEAD;
        $by = $y2 - $uy * self::HEAD;
        $half = self::HEAD * 0.45;
        $points = self::n($x2) . ',' . self::n($y2) . ' ' . self::n($bx - $uy * $half) . ',' . self::n($by + $ux * $half)
            . ' ' . self::n($bx + $uy * $half) . ',' . self::n($by - $ux * $half);
        return '<line x1="' . self::n($x1) . '" y1="' . self::n($y1) . '" x2="' . self::n($bx) . '" y2="' . self::n($by)
            . '" stroke="#334155" stroke-width="2"/><polygon points="' . $points . '" fill="#334155" stroke="#334155"'
            . ' stroke-width="1"/>';
    }

    /**
     * Number for an attribute: at most one decimal, no locale.
     *
     * @param float $value Value.
     * @return string
     */
    private static function n(float $value): string {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    /**
     * Wrap the parts into a document.
     *
     * @param float $width viewBox width.
     * @param float $height viewBox height.
     * @param string $body Elements.
     * @return string
     */
    private static function document(float $width, float $height, string $body): string {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . self::n($width) . ' ' . self::n($height) . '">'
            . $body . '</svg>';
    }

    /**
     * Boxes in rows of up to three, rows alternate in direction so every arrow is a straight line.
     *
     * @param array[] $nodes Nodes in order, 2 to 8.
     * @param int $size Font size.
     * @return string
     */
    private static function flow(array $nodes, int $size): string {
        $count = count($nodes);
        if ($count < 2 || $count > 8) {
            throw new InvalidArgumentException('flow needs 2 to 8 nodes');
        }
        $cols = min($count, 3);
        $gap = 26.0;
        $width = 420.0;
        $w = min(130.0, ($width - 2 * self::MARGIN - ($cols - 1) * $gap) / $cols);
        $wrapped = array_map(fn($node) => self::wrap($node['label'], $w, $size), $nodes);
        $h = self::box_height($wrapped, $size);
        $rows = (int) ceil($count / $cols);
        $rowgap = 30.0;
        $x0 = ($width - ($cols * $w + ($cols - 1) * $gap)) / 2;
        $pos = [];
        foreach ($nodes as $i => $node) {
            $row = intdiv($i, $cols);
            $j = $i % $cols;
            $col = $row % 2 === 0 ? $j : $cols - 1 - $j;
            $pos[$i] = [$x0 + $col * ($w + $gap), self::MARGIN + $row * ($h + $rowgap), $col];
        }
        $body = '';
        for ($i = 0; $i < $count - 1; $i++) {
            [$x, $y, $col] = $pos[$i];
            [$nx, $ny, $ncol] = $pos[$i + 1];
            if ($ny === $y) {
                $right = $ncol > $col;
                $body .= self::arrow($right ? $x + $w : $x, $y + $h / 2, $right ? $nx : $nx + $w, $ny + $h / 2);
            } else {
                $body .= self::arrow($x + $w / 2, $y + $h, $nx + $w / 2, $ny);
            }
        }
        foreach ($nodes as $i => $node) {
            $body .= self::box($pos[$i][0], $pos[$i][1], $w, $h, $wrapped[$i], 'node', $size);
        }
        return self::document($width, 2 * self::MARGIN + $rows * $h + ($rows - 1) * $rowgap, $body);
    }

    /**
     * Inputs on the left, one process box, outputs on the right.
     *
     * @param array[] $nodes Nodes with role `in`, `process` (exactly one) and `out`.
     * @param int $size Font size.
     * @return string
     */
    private static function inout(array $nodes, int $size): string {
        $in = $out = $process = [];
        foreach ($nodes as $node) {
            match ($node['role']) {
                'in' => $in[] = $node,
                'out' => $out[] = $node,
                'process' => $process[] = $node,
                default => throw new InvalidArgumentException('inout needs a role per node'),
            };
        }
        if (count($process) !== 1 || count($in) < 1 || count($out) < 1 || count($in) > 4 || count($out) > 4) {
            throw new InvalidArgumentException('inout needs one process, 1 to 4 inputs and 1 to 4 outputs');
        }
        $w = 140.0;
        $gap = 38.0;
        $width = 2 * self::MARGIN + 3 * $w + 2 * $gap;
        $all = [...$in, ...$process, ...$out];
        $wrapped = array_map(fn($node) => self::wrap($node['label'], $w, $size), $all);
        $h = self::box_height($wrapped, $size);
        $slot = $h + 14;
        $height = 2 * self::MARGIN + max(count($in), count($out)) * $slot - 14;
        $body = '';
        $xin = self::MARGIN;
        $xprocess = $xin + $w + $gap;
        $xout = $xprocess + $w + $gap;
        $draw = function (array $items, float $x, array $lines, string $role) use ($height, $w, $h, $size, $gap, $xprocess, &$body) {
            $total = count($items) * ($h + 14) - 14;
            $top = ($height - $total) / 2;
            foreach ($items as $i => $unused) {
                $y = $top + $i * ($h + 14);
                $body .= self::box($x, $y, $w, $h, $lines[$i], $role, $size);
                $cy = $y + $h / 2;
                $body .= $role === 'in'
                    ? self::arrow($x + $w, $cy, $xprocess, $cy)
                    : self::arrow($xprocess + $w, $cy, $x, $cy);
            }
        };
        // The process box spans the full height, so every horizontal arrow meets it.
        $body .= self::box($xprocess, self::MARGIN, $w, $height - 2 * self::MARGIN, $wrapped[count($in)], 'process', $size);
        $draw($in, $xin, array_slice($wrapped, 0, count($in)), 'in');
        $draw($out, $xout, array_slice($wrapped, count($in) + 1), 'out');
        return self::document($width, $height, $body);
    }

    /**
     * Boxes on an ellipse, arrows clockwise from the top.
     *
     * @param array[] $nodes Nodes in order, 3 to 6.
     * @param int $size Font size.
     * @return string
     */
    private static function cycle(array $nodes, int $size): string {
        $count = count($nodes);
        if ($count < 3 || $count > 6) {
            throw new InvalidArgumentException('cycle needs 3 to 6 nodes');
        }
        $w = $count > 4 ? 128.0 : 132.0;
        $wrapped = array_map(fn($node) => self::wrap($node['label'], $w, $size), $nodes);
        $h = self::box_height($wrapped, $size);
        $width = 500.0;
        $height = 340.0;
        $cx = $width / 2;
        $cy = $height / 2;
        $rx = $cx - self::MARGIN - $w / 2;
        $ry = $cy - self::MARGIN - $h / 2;
        $centres = [];
        for ($i = 0; $i < $count; $i++) {
            $angle = -M_PI / 2 + 2 * M_PI * $i / $count;
            $centres[$i] = [$cx + $rx * cos($angle), $cy + $ry * sin($angle)];
        }
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                if (abs($centres[$i][0] - $centres[$j][0]) < $w + 4 && abs($centres[$i][1] - $centres[$j][1]) < $h + 4) {
                    throw new InvalidArgumentException('label does not fit');
                }
            }
        }
        $body = '';
        for ($i = 0; $i < $count; $i++) {
            [$ax, $ay] = $centres[$i];
            [$bx, $by] = $centres[($i + 1) % $count];
            $dx = $bx - $ax;
            $dy = $by - $ay;
            $s = min($dx != 0 ? ($w / 2 + 3) / abs($dx) : INF, $dy != 0 ? ($h / 2 + 3) / abs($dy) : INF);
            $body .= self::arrow($ax + $dx * $s, $ay + $dy * $s, $bx - $dx * $s, $by - $dy * $s);
        }
        foreach ($nodes as $i => $node) {
            $body .= self::box($centres[$i][0] - $w / 2, $centres[$i][1] - $h / 2, $w, $h, $wrapped[$i], 'node', $size);
        }
        return self::document($width, $height, $body);
    }

    /**
     * A tree of up to eight nodes in at most three levels and five leaves, parents centred over their children.
     *
     * @param array[] $nodes Nodes with `id` and `parent` (empty for the one root).
     * @param int $size Font size.
     * @return string
     */
    private static function hierarchy(array $nodes, int $size): string {
        $count = count($nodes);
        if ($count < 2 || $count > 8) {
            throw new InvalidArgumentException('hierarchy needs 2 to 8 nodes');
        }
        $byid = [];
        foreach ($nodes as $i => $node) {
            if ($node['id'] === '' || isset($byid[$node['id']])) {
                throw new InvalidArgumentException('hierarchy needs a unique id per node');
            }
            $byid[$node['id']] = $i;
        }
        $children = [];
        $root = null;
        foreach ($nodes as $i => $node) {
            if ($node['parent'] === '') {
                if ($root !== null) {
                    throw new InvalidArgumentException('hierarchy needs exactly one root');
                }
                $root = $i;
            } else if (!isset($byid[$node['parent']]) || $node['parent'] === $node['id']) {
                throw new InvalidArgumentException('hierarchy has an unknown parent');
            } else {
                $children[$byid[$node['parent']]][] = $i;
            }
        }
        if ($root === null) {
            throw new InvalidArgumentException('hierarchy needs exactly one root');
        }
        $w = 116.0;
        $slot = 128.0;
        $wrapped = array_map(fn($node) => self::wrap($node['label'], $w, $size), $nodes);
        $h = self::box_height($wrapped, $size);
        $levelgap = 34.0;
        $pos = [];
        $leaf = 0;
        $maxlevel = 0;
        $seen = [];
        $place = function (int $i, int $level) use (&$place, &$pos, &$leaf, &$maxlevel, &$seen, $children, $slot): float {
            if (isset($seen[$i]) || $level > 2) {
                throw new InvalidArgumentException('hierarchy has more than three levels or a cycle');
            }
            $seen[$i] = true;
            $maxlevel = max($maxlevel, $level);
            if (empty($children[$i])) {
                $x = self::MARGIN + $slot * ($leaf + 0.5);
                $leaf++;
            } else {
                $xs = array_map(fn($c) => $place($c, $level + 1), $children[$i]);
                $x = (min($xs) + max($xs)) / 2;
            }
            $pos[$i] = [$x, $level];
            return $x;
        };
        $place($root, 0);
        if (count($seen) !== $count) {
            throw new InvalidArgumentException('hierarchy has nodes that do not hang on the root');
        }
        if ($leaf > 5) {
            throw new InvalidArgumentException('hierarchy has too many leaves');
        }
        $width = max(2 * self::MARGIN + $leaf * $slot, 2 * self::MARGIN + 3 * $slot);
        $shift = ($width - (2 * self::MARGIN + $leaf * $slot)) / 2;
        $top = fn(int $level): float => self::MARGIN + $level * ($h + $levelgap);
        $body = '';
        foreach ($children as $parent => $kids) {
            $px = $pos[$parent][0] + $shift;
            $py = $top($pos[$parent][1]) + $h;
            $mid = $py + $levelgap / 2;
            $body .= self::stroke($px, $py, $px, $mid);
            foreach ($kids as $kid) {
                $kx = $pos[$kid][0] + $shift;
                $body .= self::stroke($px, $mid, $kx, $mid) . self::stroke($kx, $mid, $kx, $top($pos[$kid][1]));
            }
        }
        foreach ($nodes as $i => $node) {
            $role = $pos[$i][1] === 0 ? 'process' : 'node';
            $body .= self::box($pos[$i][0] + $shift - $w / 2, $top($pos[$i][1]), $w, $h, $wrapped[$i], $role, $size);
        }
        return self::document($width, 2 * self::MARGIN + ($maxlevel + 1) * $h + $maxlevel * $levelgap, $body);
    }

    /**
     * Two columns with a header each and up to four items.
     *
     * @param array[] $columns Columns with `label` (title) and `items`.
     * @param int $size Font size.
     * @return string
     */
    private static function compare(array $columns, int $size): string {
        $w = 216.0;
        $gap = 24.0;
        $width = 2 * self::MARGIN + 2 * $w + $gap;
        $titles = array_map(fn($c) => self::wrap($c['label'], $w, $size), $columns);
        $headh = self::box_height($titles, $size);
        $step = $size + 3;
        $items = [];
        $bodyh = 0.0;
        foreach ($columns as $c => $column) {
            $total = 10.0;
            foreach ($column['items'] as $text) {
                $lines = self::wrap($text, $w, $size);
                $items[$c][] = $lines;
                $total += count($lines) * $step + 8;
            }
            $bodyh = max($bodyh, $total);
        }
        $body = '';
        foreach ($columns as $c => $column) {
            $x = self::MARGIN + $c * ($w + $gap);
            [$hfill, $hstroke] = self::COLOURS[$c === 0 ? 'in' : 'out'];
            $body .= '<rect x="' . self::n($x) . '" y="' . self::n(self::MARGIN + $headh) . '" width="' . self::n($w)
                . '" height="' . self::n($bodyh) . '" rx="6" fill="' . self::COLOURS['body'][0] . '" stroke="' . $hstroke . '" stroke-width="2"/>';
            $y = self::MARGIN + $headh + 5;
            foreach ($items[$c] as $i => $lines) {
                $itemh = count($lines) * $step + 8;
                if ($i > 0) {
                    $body .= '<line x1="' . self::n($x + 10) . '" y1="' . self::n($y - 4) . '" x2="' . self::n($x + $w - 10)
                        . '" y2="' . self::n($y - 4) . '" stroke="' . self::COLOURS['ink'][1] . '" stroke-width="1"/>';
                }
                $body .= self::lines($x + $w / 2, $y, $itemh, $lines, $size);
                $y += $itemh;
            }
            $body .= self::box($x, self::MARGIN, $w, $headh, $titles[$c], $c === 0 ? 'in' : 'out', $size);
        }
        return self::document($width, 2 * self::MARGIN + $headh + $bodyh, $body);
    }

    /**
     * Events on a horizontal axis, labels alternating above and below.
     *
     * @param array[] $nodes Events in order, 2 to 6.
     * @param int $size Font size.
     * @return string
     */
    private static function timeline(array $nodes, int $size): string {
        $count = count($nodes);
        if ($count < 2 || $count > 6) {
            throw new InvalidArgumentException('timeline needs 2 to 6 events');
        }
        $width = 520.0;
        $slot = ($width - 2 * self::MARGIN) / $count;
        $w = min(2 * $slot - 10, 160.0);
        $wrapped = array_map(fn($node) => self::wrap($node['label'], $w, $size), $nodes);
        $h = self::box_height($wrapped, $size);
        $arm = 22.0;
        $axis = self::MARGIN + $h + $arm;
        $height = $axis + $arm + $h + self::MARGIN;
        $body = self::stroke(self::MARGIN, $axis, $width - self::MARGIN, $axis);
        foreach ($nodes as $i => $node) {
            $x = self::MARGIN + $slot * ($i + 0.5);
            $above = $i % 2 === 0;
            $boxy = $above ? self::MARGIN : $axis + $arm;
            $boxx = max(self::MARGIN, min($width - self::MARGIN - $w, $x - $w / 2));
            $body .= self::stroke($x, $above ? $boxy + $h : $axis, $x, $above ? $axis : $boxy);
            $body .= '<circle cx="' . self::n($x) . '" cy="' . self::n($axis) . '" r="5" fill="' . self::COLOURS['ink'][0] . '"'
                . ' stroke="' . self::COLOURS['ink'][0] . '" stroke-width="1"/>';
            $body .= self::box($boxx, $boxy, $w, $h, $wrapped[$i], 'node', $size);
        }
        return self::document($width, $height, $body);
    }

    /**
     * A plain line.
     *
     * @param float $x1 Start x.
     * @param float $y1 Start y.
     * @param float $x2 End x.
     * @param float $y2 End y.
     * @return string
     */
    private static function stroke(float $x1, float $y1, float $x2, float $y2): string {
        return '<line x1="' . self::n($x1) . '" y1="' . self::n($y1) . '" x2="' . self::n($x2) . '" y2="' . self::n($y2)
            . '" stroke="#334155" stroke-width="2"/>';
    }
}
