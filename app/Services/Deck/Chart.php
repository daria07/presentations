<?php

namespace App\Services\Deck;

/**
 * График на слайде: данные и вёрстка в SVG.
 *
 * Рисуем сами, без библиотек и без JavaScript: тот же HTML печатается
 * в PDF, и график должен выглядеть одинаково в просмотре, в миниатюре
 * и в файле. Цвета — переменные гаммы (var(--accent) и т. д.), поэтому
 * график перекрашивается вместе с презентацией без перерисовки.
 *
 * Четыре основных вида — те, что встречаются в презентациях почти
 * всегда:
 * - column — вертикальные столбцы: сравнить значения по категориям
 *   или по годам;
 * - bar — горизонтальные полосы: то же, когда подписи длинные
 *   (страны, компании, отрасли);
 * - line — линия: как величина менялась во времени;
 * - donut — кольцо: из чего складывается целое, доли.
 *
 * Данные приходят от модели и из редактора, то есть от человека,
 * поэтому перед рисованием всегда проходят normalize(): числа из строк
 * («12,5 %», «1 200»), длины рядов под число подписей, пределы.
 */
final class Chart
{
    public const TYPES = ['column', 'bar', 'line', 'donut'];

    public const MAX_LABELS = 8;

    public const MAX_SERIES = 3;

    /** Больше долей в кольце не различить по цвету */
    public const MAX_SLICES = 6;

    /** Размер холста в единицах SVG ≈ миллиметрах слайда */
    private const W = 290;

    private const H = 100;

    /**
     * Приводит данные графика к предсказуемому виду.
     * null — рисовать нечего (меньше двух подписей или ни одного ряда
     * хотя бы с двумя числами).
     *
     * @return array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}|null
     */
    public static function normalize(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }

        $type = in_array($raw['type'] ?? null, self::TYPES, true) ? (string) $raw['type'] : 'column';

        $labels = [];

        foreach (is_array($raw['labels'] ?? null) ? $raw['labels'] : [] as $label) {
            $labels[] = mb_substr(trim(is_scalar($label) ? (string) $label : ''), 0, 40);
        }

        $labels = array_slice($labels, 0, self::MAX_LABELS);

        $series = [];

        foreach (is_array($raw['series'] ?? null) ? $raw['series'] : [] as $s) {
            if (! is_array($s)) {
                continue;
            }

            $values = [];

            foreach (array_slice(is_array($s['values'] ?? null) ? array_values($s['values']) : [], 0, count($labels)) as $v) {
                $values[] = self::number($v);
            }

            $values = array_pad($values, count($labels), null);

            if (count(array_filter($values, fn ($v) => $v !== null)) < 2) {
                continue;
            }

            $series[] = [
                'name' => mb_substr(trim(is_scalar($s['name'] ?? null) ? (string) $s['name'] : ''), 0, 40),
                'values' => $values,
            ];
        }

        $series = array_slice($series, 0, $type === 'donut' ? 1 : self::MAX_SERIES);

        if (count($labels) < 2 || $series === []) {
            return null;
        }

        // Кольцо: только неотрицательные доли, лишние сворачиваем в «Другое»
        if ($type === 'donut') {
            $values = array_map(fn ($v) => $v !== null && $v > 0 ? $v : 0.0, $series[0]['values']);

            if (count($labels) > self::MAX_SLICES) {
                $rest = array_sum(array_slice($values, self::MAX_SLICES - 1));
                $labels = [...array_slice($labels, 0, self::MAX_SLICES - 1), 'Другое'];
                $values = [...array_slice($values, 0, self::MAX_SLICES - 1), $rest];
            }

            if (array_sum($values) <= 0) {
                return null;
            }

            $series = [['name' => $series[0]['name'], 'values' => $values]];
        }

        return [
            'type' => $type,
            'unit' => mb_substr(trim(is_scalar($raw['unit'] ?? null) ? (string) $raw['unit'] : ''), 0, 20),
            'labels' => $labels,
            'series' => $series,
            'source' => mb_substr(trim(is_scalar($raw['source'] ?? null) ? (string) $raw['source'] : ''), 0, 200),
        ];
    }

    /**
     * Число из того, что прислали: 12, «12,5», «1 200», «34%», «−7».
     */
    public static function number(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return is_finite((float) $value) ? (float) $value : null;
        }

        if (! is_string($value)) {
            return null;
        }

        $clean = str_replace(["\u{00A0}", "\u{202F}", ' ', '−', '–', ','], ['', '', '', '-', '-', '.'], $value);

        if (preg_match('/-?\d+(?:\.\d+)?/', $clean, $m) !== 1) {
            return null;
        }

        return (float) $m[0];
    }

    /**
     * SVG графика. Данные уже нормализованы.
     *
     * @param  array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}  $chart
     */
    public static function svg(array $chart): string
    {
        $body = match ($chart['type']) {
            'bar' => self::bar($chart),
            'line' => self::line($chart),
            'donut' => self::donut($chart),
            default => self::column($chart),
        };

        return sprintf(
            '<svg class="chart chart--%s" viewBox="0 0 %d %d" preserveAspectRatio="xMinYMid meet" role="img" xmlns="http://www.w3.org/2000/svg">%s</svg>',
            $chart['type'],
            self::W,
            self::H,
            $body,
        );
    }

    // ---------------------------------------------------------------
    // Виды графиков
    // ---------------------------------------------------------------

    /** @param  array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}  $chart */
    private static function column(array $chart): string
    {
        $n = count($chart['labels']);
        $m = count($chart['series']);
        [$lo, $hi, $step] = self::scale($chart['series']);

        $left = 18;
        $top = 7;
        $bottom = 12;
        $plotW = self::W - $left - 2;
        $plotH = self::H - $top - $bottom;
        $y = fn (float $v) => $top + ($hi - $v) / ($hi - $lo) * $plotH;

        $out = self::gridY($lo, $hi, $step, $left, self::W - 2, $y, $chart['unit']);

        $groupW = $plotW / $n;
        $inner = $groupW * ($m === 1 ? 0.56 : 0.74);
        $barW = $inner / $m;
        $showValues = $n * $m <= 18;
        $valueSize = $barW < 10 ? 3.3 : 4.0;

        foreach ($chart['labels'] as $i => $label) {
            $gx = $left + $i * $groupW + ($groupW - $inner) / 2;

            foreach ($chart['series'] as $s => $series) {
                $v = $series['values'][$i];

                if ($v === null) {
                    continue;
                }

                $x = $gx + $s * $barW;
                $y0 = $y(0.0);
                $yv = $y($v);
                $out .= sprintf(
                    '<rect class="chart-bar chart-s%d" x="%s" y="%s" width="%s" height="%s"/>',
                    $s, self::f($x + 0.4), self::f(min($y0, $yv)), self::f(max($barW - 0.8, 0.6)), self::f(max(abs($y0 - $yv), 0.3)),
                );

                if ($showValues) {
                    $out .= self::text(
                        $x + $barW / 2,
                        $v >= 0 ? $yv - 1.6 : $yv + 4.2,
                        self::format($v, $chart['unit'], true),
                        'chart-value',
                        'middle',
                        $valueSize,
                    );
                }
            }

            $out .= self::wrapped($left + ($i + 0.5) * $groupW, self::H - $bottom + 5.2, $label, $groupW - 2, 3.8, 'chart-label', 'middle');
        }

        return $out.self::baseline($left, self::W - 2, $y(0.0));
    }

    /** @param  array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}  $chart */
    private static function bar(array $chart): string
    {
        $n = count($chart['labels']);
        $m = count($chart['series']);
        [$lo, $hi] = self::scale($chart['series'], headroom: false);

        // Колонка подписей — по самой длинной, но не шире трети холста
        // (длинные — в две строки, но не уже самого длинного слова)
        $chars = 0;

        foreach ($chart['labels'] as $l) {
            $words = preg_split('/\s+/u', $l) ?: [];
            $word = max(array_map(fn ($w) => mb_strlen($w), $words ?: ['']));
            $chars = max($chars, mb_strlen($l) > 22 ? max($word, (int) ceil(mb_strlen($l) / 2)) : mb_strlen($l));
        }

        $labelW = max(30.0, min(100.0, $chars * 3.8 * 0.55 + 5));

        $left = $labelW + 3;
        $right = 24;
        $top = 2;
        $plotW = self::W - $left - $right;
        $plotH = self::H - $top - 2;
        $x = fn (float $v) => $left + ($v - $lo) / ($hi - $lo) * $plotW;

        $rowH = $plotH / $n;
        $inner = $rowH * ($m === 1 ? 0.62 : 0.78);
        $barH = $inner / $m;

        $out = '';

        foreach ($chart['labels'] as $i => $label) {
            $ry = $top + $i * $rowH;
            $out .= self::wrapped($labelW, $ry + $rowH / 2 + 1.3, $label, $labelW - 2, 3.8, 'chart-label', 'end', true);

            foreach ($chart['series'] as $s => $series) {
                $v = $series['values'][$i];

                if ($v === null) {
                    continue;
                }

                $by = $ry + ($rowH - $inner) / 2 + $s * $barH;
                $x0 = $x(0.0);
                $xv = $x($v);
                $out .= sprintf(
                    '<rect class="chart-bar chart-s%d" x="%s" y="%s" width="%s" height="%s"/>',
                    $s, self::f(min($x0, $xv)), self::f($by + 0.3), self::f(max(abs($xv - $x0), 0.3)), self::f(max($barH - 0.6, 0.6)),
                );
                $out .= self::text(
                    max($x0, $xv) + 2,
                    $by + $barH / 2 + 1.25,
                    self::format($v, $chart['unit'], true),
                    'chart-value',
                    'start',
                    $barH < 5 ? 3.3 : 4.0,
                );
            }
        }

        return $out.sprintf(
            '<line class="chart-axis" x1="%1$s" y1="%2$s" x2="%1$s" y2="%3$s"/>',
            self::f($x(0.0)), self::f($top), self::f(self::H - 2),
        );
    }

    /** @param  array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}  $chart */
    private static function line(array $chart): string
    {
        $n = count($chart['labels']);
        $m = count($chart['series']);
        [$lo, $hi, $step] = self::scale($chart['series'], zero: false);

        $left = 18;
        $right = 8;
        $top = 8;
        $bottom = 12;
        $plotW = self::W - $left - $right;
        $plotH = self::H - $top - $bottom;
        $y = fn (float $v) => $top + ($hi - $v) / ($hi - $lo) * $plotH;
        $xAt = fn (int $i) => $left + 4 + $i * ($plotW - 8) / max($n - 1, 1);

        $out = self::gridY($lo, $hi, $step, $left, self::W - $right, $y, $chart['unit']);

        foreach ($chart['labels'] as $i => $label) {
            $out .= self::wrapped($xAt($i), self::H - $bottom + 5.2, $label, ($plotW - 8) / max($n - 1, 1) - 1, 3.8, 'chart-label', 'middle');
        }

        foreach ($chart['series'] as $s => $series) {
            $points = [];

            foreach ($series['values'] as $i => $v) {
                if ($v !== null) {
                    $points[] = [$xAt($i), $y($v), $v];
                }
            }

            $path = implode(' ', array_map(fn ($p) => self::f($p[0]).','.self::f($p[1]), $points));

            // Одна линия — с мягкой заливкой под ней: читается как «объём»
            if ($m === 1 && count($points) >= 2) {
                $base = self::f($y(max($lo, min(0.0, $hi))));
                $out .= sprintf(
                    '<polygon class="chart-area" points="%s,%s %s %s,%s"/>',
                    self::f($points[0][0]), $base, $path, self::f($points[count($points) - 1][0]), $base,
                );
            }

            $out .= sprintf('<polyline class="chart-line chart-s%d" points="%s"/>', $s, $path);

            foreach ($points as $k => [$px, $py, $v]) {
                $out .= sprintf('<circle class="chart-dot chart-s%d" cx="%s" cy="%s" r="1.5"/>', $s, self::f($px), self::f($py));

                // Подписи значений — только у одной линии: у нескольких
                // они налезают друг на друга, там читают по сетке
                if ($m === 1 && $n <= 10) {
                    $out .= self::text($px, $py - 3.2, self::format($v, $chart['unit'], true), 'chart-value', 'middle', 3.8);
                }
            }
        }

        return $out;
    }

    /** @param  array{type: string, unit: string, labels: list<string>, series: list<array{name: string, values: list<float|null>}>, source: string}  $chart */
    private static function donut(array $chart): string
    {
        $values = array_map(fn ($v) => (float) $v, $chart['series'][0]['values']);
        $total = array_sum($values);
        $cx = 50.0;
        $cy = self::H / 2;
        $outer = 46.0;
        $inner = 28.0;

        $out = '';
        $angle = -M_PI / 2;

        foreach ($values as $i => $v) {
            if ($v <= 0) {
                continue;
            }

            $share = $v / $total;

            if ($share >= 0.9999) {
                // Одна доля — целое кольцо: дугу в 360° SVG не нарисует
                $out .= sprintf(
                    '<circle class="chart-slice chart-p%d" cx="%s" cy="%s" r="%s" fill="none" stroke-width="%s"/>',
                    $i, self::f($cx), self::f($cy), self::f(($outer + $inner) / 2), self::f($outer - $inner),
                );

                break;
            }

            $end = $angle + $share * 2 * M_PI;
            $large = $share > 0.5 ? 1 : 0;
            $out .= sprintf(
                '<path class="chart-slice chart-p%d" d="M%s %s A%s %s 0 %d 1 %s %s L%s %s A%s %s 0 %d 0 %s %s Z"/>',
                $i,
                self::f($cx + $outer * cos($angle)), self::f($cy + $outer * sin($angle)),
                self::f($outer), self::f($outer), $large,
                self::f($cx + $outer * cos($end)), self::f($cy + $outer * sin($end)),
                self::f($cx + $inner * cos($end)), self::f($cy + $inner * sin($end)),
                self::f($inner), self::f($inner), $large,
                self::f($cx + $inner * cos($angle)), self::f($cy + $inner * sin($angle)),
            );
            $angle = $end;
        }

        // Легенда справа: цвет, подпись, значение и доля в процентах.
        // Числа ставим сразу за самой длинной подписью, а не у края
        // холста: иначе между названием и его долей пустая полоса
        $count = count($values);
        $rowH = min(15.0, (self::H - 4) / $count);
        $ly = $cy - $rowH * $count / 2;
        $lx = 116.0;
        $size = 4.4;
        $longest = max([0, ...array_map(fn ($l) => mb_strlen($l), $chart['labels'])]);
        $labelW = min(96.0, $longest * $size * 0.55 + 2);
        $shareX = min(self::W - 2, $lx + 8 + $labelW + ($chart['unit'] === '%' ? 22 : 54));
        $valueX = $shareX - 24;

        foreach ($chart['labels'] as $i => $label) {
            $ry = $ly + $i * $rowH + $rowH / 2;
            $percent = $values[$i] / $total * 100;
            $out .= sprintf(
                '<rect class="chart-key chart-p%d" x="%s" y="%s" width="4.6" height="4.6" rx="0.9"/>',
                $i, self::f($lx), self::f($ry - 3.4),
            );
            $out .= self::text($lx + 8, $ry + 0.5, self::fit($label, $labelW, $size), 'chart-legend', 'start', $size);
            $out .= self::text($shareX, $ry + 0.7, self::format($percent, '%', true), 'chart-share', 'end', 5.2);

            if ($chart['unit'] !== '%') {
                $out .= self::text($valueX, $ry + 0.5, self::format($values[$i], $chart['unit']), 'chart-muted', 'end', 3.6);
            }
        }

        return $out;
    }

    // ---------------------------------------------------------------
    // Оси, подписи, числа
    // ---------------------------------------------------------------

    /**
     * Шкала: низ, верх и шаг делений — «круглые» числа.
     *
     * @param  list<array{name: string, values: list<float|null>}>  $series
     * @return array{0: float, 1: float, 2: float}
     */
    private static function scale(array $series, bool $zero = true, bool $headroom = true): array
    {
        $values = array_values(array_filter(
            array_merge(...array_map(fn ($s) => $s['values'], $series)),
            fn ($v) => $v !== null,
        ));

        // normalize() гарантирует хотя бы два числа; страховка для анализатора
        if ($values === []) {
            $values = [0.0, 1.0];
        }

        $min = min($values);
        $max = max($values);

        // Столбцы и полосы — всегда от нуля, иначе они врут о пропорциях.
        // Линии можно начать выше нуля, чтобы был виден сам рост.
        if ($zero || $min >= 0 && $min < ($max - $min) * 1.5) {
            $min = min(0.0, $min);
        }

        $max = max($max, 0.0) === 0.0 && $min < 0 ? 0.0 : $max;

        if ($max === $min) {
            $max = $min + (abs($min) ?: 1);
        }

        $step = self::nice(($max - $min) / 4);
        $lo = floor($min / $step) * $step;
        $hi = ceil($max / $step) * $step;

        // Запас под подписи значений: сверху — если есть столбцы вверх,
        // снизу — если вниз. Когда все значения отрицательные, верх —
        // ровно ноль: лишнее деление «2» над нулём только путает
        // У полос подпись стоит справа от конца, под неё есть поле —
        // лишнее деление там только сжимает полосы и оставляет пустую треть
        if ($headroom && $max > 0 && $hi - $max < $step * 0.15) {
            $hi += $step;
        }

        if ($headroom && $min < 0 && $min - $lo < $step * 0.15) {
            $lo -= $step;
        }

        return [$lo, $hi, $step];
    }

    private static function nice(float $raw): float
    {
        $exp = 10 ** floor(log10($raw));
        $f = $raw / $exp;

        return match (true) {
            $f <= 1 => 1,
            $f <= 2 => 2,
            $f <= 2.5 => 2.5,
            $f <= 5 => 5,
            default => 10,
        } * $exp;
    }

    private static function gridY(float $lo, float $hi, float $step, float $x1, float $x2, \Closure $y, string $unit): string
    {
        $out = '';

        for ($v = $lo; $v <= $hi + $step / 2; $v += $step) {
            $gy = $y($v);
            $out .= sprintf('<line class="chart-grid" x1="%s" y1="%s" x2="%s" y2="%s"/>', self::f($x1), self::f($gy), self::f($x2), self::f($gy));
            $out .= self::text($x1 - 2.5, $gy + 1.2, self::format($v, $unit === '%' ? '%' : ''), 'chart-tick', 'end', 3.4);
        }

        return $out;
    }

    private static function baseline(float $x1, float $x2, float $y): string
    {
        return sprintf('<line class="chart-axis" x1="%1$s" y1="%2$s" x2="%3$s" y2="%2$s"/>', self::f($x1), self::f($y), self::f($x2));
    }

    /**
     * Число по-русски: пробел между разрядами, запятая, единица.
     * $compact — без единицы, кроме процента: единица подписана у оси.
     */
    public static function format(float $v, string $unit, bool $compact = false): string
    {
        $abs = abs($v);
        // Знаков после запятой — сколько нужно: 0,9, а не 0,90;
        // 0,25 — двумя знаками, раз так прислали
        $decimals = match (true) {
            fmod($v, 1.0) === 0.0 => 0,
            round($v, 1) === round($v, 2) || $abs >= 10 => 1,
            default => 2,
        };
        $s = number_format($v, $decimals, ',', "\u{00A0}");
        $s = str_replace('-', '−', $s);

        if ($unit === '%') {
            return $s.'%';
        }

        return $compact || $unit === '' ? $s : $s."\u{00A0}".$unit;
    }

    private static function text(float $x, float $y, string $text, string $class, string $anchor, float $size): string
    {
        return sprintf(
            '<text class="%s" x="%s" y="%s" text-anchor="%s" font-size="%s">%s</text>',
            $class, self::f($x), self::f($y), $anchor, self::f($size), e($text),
        );
    }

    /**
     * Подпись в одну-две строки по ширине: SVG сам текст не переносит.
     * Ширину знака считаем грубо — 0,55 кегля, этого хватает.
     */
    private static function wrapped(float $x, float $y, string $text, float $width, float $size, string $class, string $anchor, bool $centerVertically = false): string
    {
        $perLine = max(4, (int) floor($width / ($size * 0.55)));
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', $text) ?: [] as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if (mb_strlen($candidate) <= $perLine || $line === '') {
                $line = $candidate;
            } else {
                $lines[] = $line;
                $line = $word;
            }
        }

        $lines[] = $line;

        if (count($lines) > 2) {
            $lines = [$lines[0], implode(' ', array_slice($lines, 1))];
        }

        $lines = array_map(fn ($l) => self::fit($l, $width, $size), $lines);
        $lineH = $size * 1.2;
        $y0 = $centerVertically ? $y - (count($lines) - 1) * $lineH / 2 : $y;

        $spans = '';

        foreach ($lines as $k => $l) {
            $spans .= sprintf('<tspan x="%s" y="%s">%s</tspan>', self::f($x), self::f($y0 + $k * $lineH), e($l));
        }

        return sprintf(
            '<text class="%s" text-anchor="%s" font-size="%s">%s</text>',
            $class, $anchor, self::f($size), $spans,
        );
    }

    /** Обрезает строку с многоточием, если она шире места */
    private static function fit(string $text, float $width, float $size): string
    {
        $max = max(3, (int) floor($width / ($size * 0.55)));

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)).'…' : $text;
    }

    private static function f(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
