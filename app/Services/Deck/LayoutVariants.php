<?php

namespace App\Services\Deck;

/**
 * Раскладки внутри одной вёрстки: те же заголовок и пункты, другая
 * композиция. Без них десять слайдов со списками выглядели одним
 * слайдом, а все обложки — одной обложкой.
 *
 * Раскладку выбираем при генерации и кладём в слайд полем variant —
 * так она не меняется при каждой перерисовке и переживает правки в
 * редакторе. Выбор — по содержанию (сколько пунктов, насколько длинные)
 * и так, чтобы одна раскладка не шла подряд и не повторялась чаще
 * других. Модель о раскладках не знает: это наша забота, не её.
 *
 * При рисовании раскладку ещё раз сверяем с содержанием: в редакторе
 * пункты добавляют и удаляют, и шесть пунктов в один ряд колонок уже
 * не поместятся — тогда рисуем обычный список.
 */
final class LayoutVariants
{
    /** Раскладки пунктов. list — обычный список, как было всегда */
    public const BULLETS = ['list', 'cards', 'columns', 'numbered', 'lead'];

    /** Обложки с картинкой и без */
    public const COVERS_PHOTO = ['photo', 'split', 'bottom', 'center'];

    public const COVERS_PLAIN = ['plain', 'center'];

    /**
     * Обложки шаблонов «без фото»: фото на обложке есть (нарисовано
     * или осталось от другого шаблона), но не показывается. plain —
     * название слева, center-plain — по центру.
     */
    public const COVERS_HIDE_PHOTO = ['plain', 'center-plain'];

    /** Итоговый слайд: тезисы в ряд или списком рядом с выводом (фон всегда как у обложки) */
    public const CLOSINGS = ['dark', 'split'];

    /** Сколько пунктов помещается в раскладку — при рисовании */
    private const FITS = [
        'cards' => [2, 6],
        'columns' => [2, 4],
        'numbered' => [4, 6],
        'lead' => [3, 5],
    ];

    /**
     * Все допустимые значения поля variant — для проверки правок.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_values(array_unique([...self::BULLETS, ...self::COVERS_PHOTO, ...self::COVERS_PLAIN, ...self::COVERS_HIDE_PHOTO, ...self::CLOSINGS]));
    }

    /**
     * Раскладка слайда с пунктами для рисования.
     *
     * @param  array<string, mixed>  $slide
     */
    public static function bullets(array $slide): string
    {
        $variant = $slide['variant'] ?? null;
        $bullets = $slide['bullets'] ?? [];
        $count = is_array($bullets) ? count($bullets) : 0;

        if (! is_string($variant) || ! isset(self::FITS[$variant])) {
            return 'list';
        }

        [$min, $max] = self::FITS[$variant];

        return $count >= $min && $count <= $max ? $variant : 'list';
    }

    /**
     * Раскладка обложки для рисования.
     *
     * @param  array<string, mixed>  $slide
     */
    public static function cover(array $slide, bool $hasImage): string
    {
        $variant = $slide['variant'] ?? null;

        // Обложка без фото, даже если фото есть
        if (in_array($variant, self::COVERS_HIDE_PHOTO, true)) {
            return $variant === 'plain' ? 'plain' : 'center';
        }

        $allowed = $hasImage ? self::COVERS_PHOTO : self::COVERS_PLAIN;

        return in_array($variant, $allowed, true) ? $variant : $allowed[0];
    }

    /**
     * Прятать ли фото обложки: шаблон или человек выбрали обложку без фото.
     *
     * @param  array<string, mixed>  $slide
     */
    public static function hidesCoverPhoto(array $slide): bool
    {
        return in_array($slide['variant'] ?? null, self::COVERS_HIDE_PHOTO, true);
    }

    /**
     * Вид итогового слайда для рисования. Списком — только с тезисами:
     * без них правая половина пустая.
     *
     * @param  array<string, mixed>  $slide
     */
    public static function closing(array $slide): string
    {
        $bullets = $slide['bullets'] ?? [];

        return ($slide['variant'] ?? null) === 'split' && is_array($bullets) && $bullets !== []
            ? 'split'
            : 'dark';
    }

    /**
     * Проставляет раскладки слайдам с пунктами (без картинки) и обложке.
     * Вызывается после Illustrations::plan.
     *
     * $seed — номер презентации: у двух презентаций с одинаковой
     * структурой раскладки разные, у одной и той же — всегда те же.
     *
     * $template — шаблон (Templates::find): задаёт обложку, итог,
     * допустимые раскладки и маркеры. $charts = false — виды графиков
     * не трогать (смена шаблона у готовой презентации).
     *
     * @param  array<int, array<string, mixed>>  $slides
     * @param  array<string, mixed>|null  $template
     * @return array<int, array<string, mixed>>
     */
    public static function assign(array $slides, int $seed, ?array $template = null, bool $charts = true): array
    {
        $allowed = is_array($template['bullets'] ?? null) ? $template['bullets'] : self::BULLETS;
        $dotsFirst = ($template['marker'] ?? null) === 'dot';

        $used = array_fill_keys(self::BULLETS, 0);
        $previous = null;
        $listCount = 0;

        foreach ($slides as $i => $slide) {
            $layout = $slide['layout'] ?? null;
            $hasImage = filled($slide['image'] ?? null);

            if ($layout === 'title' && $template !== null) {
                // Шаблон задаёт обложку. Фото не нарисовалось — рисуем
                // её без фото, но в том же духе: по центру или слева
                $cover = Templates::coverVariant($template);

                $slides[$i]['variant'] = match (true) {
                    ($template['cover'] ?? null) === 'center-plain' => 'center-plain',
                    $cover === 'plain' => 'plain',
                    ! $hasImage => $cover === 'center' ? 'center' : 'plain',
                    default => $cover,
                };

                continue;
            }

            if ($layout === 'title') {
                $options = $hasImage ? self::COVERS_PHOTO : self::COVERS_PLAIN;

                // Длинное название в половину слайда не помещается
                if (mb_strlen((string) ($slide['heading'] ?? '')) > 70) {
                    $options = array_values(array_diff($options, ['split']));
                }

                $slides[$i]['variant'] = $options[self::hash($seed, $i) % count($options)];

                continue;
            }

            if ($layout === 'chart' && ! $charts) {
                continue;
            }

            if ($layout === 'chart' && is_array($slide['chart'] ?? null)) {
                $slides[$i]['chart'] = self::chartType($slide['chart'], $seed, $i);

                continue;
            }

            if ($layout === 'closing') {
                $slides[$i]['variant'] = in_array($template['closing'] ?? null, self::CLOSINGS, true)
                    ? $template['closing']
                    : self::CLOSINGS[self::hash($seed, $i) % count(self::CLOSINGS)];

                continue;
            }

            // Слайду с картинкой раскладку тоже даём — про запас: пока
            // картинка есть, он рисуется списком, а если она не
            // нарисовалась или её убрали в редакторе, слайд не
            // превращается в ещё один одинаковый список
            if ($layout !== 'bullets') {
                continue;
            }

            // Маркеры пунктов: по умолчанию номера, каждый третий слайд
            // с пунктами — точки (значки ставит модель, и их ещё меньше)
            // (у шаблона «с точками» — наоборот: точки, каждый третий — номера)
            $third = ($listCount + $seed) % 3 === 2;
            $slides[$i]['marker'] = $third !== $dotsFirst ? 'dot' : 'number';
            $listCount++;

            $bullets = $slide['bullets'] ?? [];
            $options = array_values(array_intersect(
                self::eligible(is_array($bullets) ? $bullets : []),
                [...$allowed, 'list'],
            ));

            // Не повторяем раскладку предыдущего списка, если есть из чего выбрать
            if (count($options) > 1 && $previous !== null) {
                $options = array_values(array_diff($options, [$previous]));
            }

            // Реже всего встречавшиеся — вперёд; среди них решает номер презентации
            usort($options, fn (string $a, string $b) => [$used[$a], self::hash($seed, $i, $a)]
                <=> [$used[$b], self::hash($seed, $i, $b)]);

            $variant = $options[0];
            $slides[$i]['variant'] = $variant;
            $used[$variant]++;
            $previous = $variant;
        }

        return $slides;
    }

    /**
     * Вид графика. Модель почти всегда выбирает столбцы, и графики во
     * всех презентациях выходят на одно лицо. Где вид — дело вкуса,
     * выбираем сами, по номеру презентации:
     * - ряд по времени (годы, кварталы, месяцы) от четырёх точек —
     *   столбцы или линия;
     * - один ряд по категориям — вертикальные столбцы или полосы.
     * Кольцо (доли целого) и полосы с длинными подписями не трогаем:
     * там вид следует из смысла.
     *
     * @param  array<string, mixed>  $chart
     * @return array<string, mixed>
     */
    private static function chartType(array $chart, int $seed, int $index): array
    {
        $type = $chart['type'] ?? null;
        $labels = is_array($chart['labels'] ?? null) ? $chart['labels'] : [];
        $series = is_array($chart['series'] ?? null) ? $chart['series'] : [];

        if (! in_array($type, ['column', 'line'], true) || count($labels) < 3) {
            return $chart;
        }

        $period = '/^(\d{4}|\d{4}[–-]\d{2,4}|[IVX]+|Q[1-4]|[1-4]\s?кв\.?.*|янв|фев|мар|апр|мая|май|июн|июл|авг|сен|окт|ноя|дек)/iu';
        $timeline = array_filter($labels, fn ($l) => is_string($l) && preg_match($period, trim($l)) === 1) === $labels;

        $options = match (true) {
            $timeline && count($labels) >= 4 => ['column', 'line'],
            ! $timeline && $type === 'column' && count($series) === 1 => ['column', 'bar'],
            default => [$type],
        };

        $chart['type'] = $options[self::hash($seed, $index, 'chart') % count($options)];

        return $chart;
    }

    /**
     * Раскладки, в которые пункты помещаются по числу и длине текста.
     *
     * @param  array<int, mixed>  $bullets
     * @return array<int, string>
     */
    public static function eligible(array $bullets): array
    {
        $count = count($bullets);
        $lengths = array_map(
            fn ($b) => is_array($b) ? mb_strlen((string) ($b['text'] ?? '')) + mb_strlen((string) ($b['title'] ?? '')) : 0,
            array_values($bullets),
        );
        $longest = $lengths === [] ? 0 : max($lengths);
        $restLongest = count($lengths) > 1 ? max(array_slice($lengths, 1)) : 0;

        $options = ['list'];

        if ($count >= 3 && $count <= 6 && $longest <= ($count <= 4 ? 220 : 140)) {
            $options[] = 'cards';
        }

        if ($count >= 2 && $count <= 4 && $longest <= ($count <= 3 ? 260 : 190)) {
            $options[] = 'columns';
        }

        if ($count >= 4 && $count <= 6 && $longest <= 170) {
            $options[] = 'numbered';
        }

        // С тремя пунктами справа от плашки остаются два — пусто
        if ($count >= 4 && $count <= 5 && ($lengths[0] ?? 0) <= 280 && $restLongest <= 180) {
            $options[] = 'lead';
        }

        return $options;
    }

    private static function hash(int $seed, int $index, string $salt = ''): int
    {
        return crc32($seed.':'.$index.':'.$salt);
    }
}
