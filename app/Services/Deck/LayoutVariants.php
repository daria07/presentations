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
    public const COVERS_PHOTO = ['photo', 'split', 'bottom'];

    public const COVERS_PLAIN = ['plain', 'center'];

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
        return array_values(array_unique([...self::BULLETS, ...self::COVERS_PHOTO, ...self::COVERS_PLAIN]));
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
        $allowed = $hasImage ? self::COVERS_PHOTO : self::COVERS_PLAIN;

        return in_array($variant, $allowed, true) ? $variant : $allowed[0];
    }

    /**
     * Проставляет раскладки слайдам с пунктами (без картинки) и обложке.
     * Вызывается после Illustrations::plan: картинка решает, есть ли
     * у слайда место для чего-то кроме списка.
     *
     * $seed — номер презентации: у двух презентаций с одинаковой
     * структурой раскладки разные, у одной и той же — всегда те же.
     *
     * @param  array<int, array<string, mixed>>  $slides
     * @return array<int, array<string, mixed>>
     */
    public static function assign(array $slides, int $seed): array
    {
        $used = array_fill_keys(self::BULLETS, 0);
        $previous = null;

        foreach ($slides as $i => $slide) {
            $layout = $slide['layout'] ?? null;
            $hasImage = filled($slide['image'] ?? null);

            if ($layout === 'title') {
                $options = $hasImage ? self::COVERS_PHOTO : self::COVERS_PLAIN;

                // Длинное название в половину слайда не помещается
                if (mb_strlen((string) ($slide['heading'] ?? '')) > 70) {
                    $options = array_values(array_diff($options, ['split']));
                }

                $slides[$i]['variant'] = $options[self::hash($seed, $i) % count($options)];

                continue;
            }

            if ($layout !== 'bullets' || $hasImage) {
                continue;
            }

            $bullets = $slide['bullets'] ?? [];
            $options = self::eligible(is_array($bullets) ? $bullets : []);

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
