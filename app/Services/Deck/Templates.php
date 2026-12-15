<?php

namespace App\Services\Deck;

/**
 * Шаблоны презентаций (config/deck.php → templates).
 *
 * Шаблон задаёт тему и гамму, а ещё то, что без него LayoutVariants
 * выбирает случайно: вид обложки и итога, раскладки пунктов, маркеры.
 * У каждого шаблона своя обложка — так шаблоны различимы с первого
 * слайда.
 */
final class Templates
{
    /** Обложки без фото: картинку обложки для них не рисуем */
    private const PLAIN_COVERS = ['plain', 'center-plain'];

    /**
     * Шаблон по ключу; null — шаблона нет (старые презентации или
     * человек собрал оформление сам).
     *
     * @return array<string, mixed>|null
     */
    public static function find(?string $key): ?array
    {
        $templates = config('deck.templates', []);

        return $key !== null && is_array($templates[$key] ?? null) ? $templates[$key] : null;
    }

    /** @return list<string> */
    public static function keys(): array
    {
        $templates = config('deck.templates', []);

        return is_array($templates) ? array_map('strval', array_keys($templates)) : [];
    }

    /**
     * Рисовать ли фото на обложке. Без шаблона — да, как всегда.
     */
    public static function coverPhoto(?string $key): bool
    {
        $template = self::find($key);

        return $template === null || ! in_array($template['cover'] ?? null, self::PLAIN_COVERS, true);
    }

    /**
     * Вид обложки в терминах LayoutVariants: plain | center | photo | split | bottom.
     */
    /**
     * @param  array<string, mixed>  $template
     */
    public static function coverVariant(array $template): string
    {
        $cover = (string) ($template['cover'] ?? 'photo');

        return $cover === 'center-plain' ? 'center' : $cover;
    }

    /**
     * Для интерфейса: галерея шаблонов с тем, что нужно для мини-обложки.
     *
     * @return list<array<string, mixed>>
     */
    public static function forUi(): array
    {
        $themes = config('deck.themes');
        $palettes = config('deck.palettes');
        $list = [];

        foreach (config('deck.templates', []) as $key => $t) {
            $theme = $themes[$t['theme']] ?? null;
            $palette = $palettes[$t['palette']] ?? null;

            if ($theme === null || $palette === null) {
                continue;
            }

            $list[] = [
                'key' => $key,
                'name' => $t['name'],
                'note' => $t['note'],
                'theme' => $t['theme'],
                'palette' => $t['palette'],
                'cover' => $t['cover'],
                'font' => $theme['font_display'],
                'coverBg' => $palette['cover_bg'],
                'coverInk' => $palette['cover_ink'],
                'coverAccent' => $palette['cover_accent'],
                'accent' => $palette['accent'],
                'paper' => $palette['paper'],
                'preview' => self::preview((string) $key),
                // Раздел галереи: simple — «Простые», design — «Дизайнерские»
                'group' => ($t['group'] ?? null) === 'design' ? 'design' : 'simple',
            ];
        }

        return $list;
    }

    /**
     * Картинка-превью шаблона для галереи (public/images/templates/<ключ>.webp):
     * обложка и пара слайдов. Нет файла — галерея рисует мини-обложку сама.
     * Время файла в адресе — чтобы новая картинка не застревала в кэше.
     */
    private static function preview(string $key): ?string
    {
        $file = public_path('images/templates/'.$key.'.webp');

        return is_file($file) ? '/images/templates/'.$key.'.webp?v='.filemtime($file) : null;
    }
}
