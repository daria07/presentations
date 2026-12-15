<?php

namespace App\Services\Deck;

/**
 * Фоновые иллюстрации шаблонов: обложка и «Итог» (resources/deck-art/<стиль>-cover.webp,
 * <стиль>-closing.webp). Вёрстка самодостаточна — внешних ссылок в ней нет,
 * поэтому картинка встраивается в CSS строкой data: (как шрифты).
 */
class DeckArt
{
    /** @var array<string, string> */
    private static array $cache = [];

    public static function has(string $name): bool
    {
        return is_file(self::path($name));
    }

    /**
     * CSS-значение url(...) или none, если картинки нет.
     */
    public static function url(string $name): string
    {
        if (! self::has($name)) {
            return 'none';
        }

        return self::$cache[$name] ??= 'url("data:image/webp;base64,'.base64_encode((string) file_get_contents(self::path($name))).'")';
    }

    private static function path(string $name): string
    {
        return resource_path('deck-art/'.basename($name).'.webp');
    }
}
