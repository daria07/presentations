<?php

namespace App\Services\Deck;

use App\Models\Presentation;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use RuntimeException;
use Spatie\Browsershot\Browsershot;
use Throwable;

/**
 * Собирает PDF из структуры слайдов: сначала Blade рисует HTML,
 * затем headless-браузер печатает его в PDF.
 *
 * Тот же HTML используется для превью на сайте — вёрстка одна,
 * расхождений между просмотром и файлом не будет.
 */
class DeckRenderer
{
    public function html(
        Presentation $presentation,
        ?string $theme = null,
        bool $forScreen = false,
        ?string $palette = null,
        bool $drafting = false,
        bool $editable = false,
    ): string {
        $outline = $presentation->outline ?? [];

        if (empty($outline['slides'])) {
            throw new RuntimeException('У презентации нет слайдов — сначала нужно собрать структуру.');
        }

        $themeKey = $this->themeKey($theme ?? $presentation->theme);
        $paletteKey = $this->paletteKey($palette ?? $presentation->palette);
        $theme = config('deck.themes')[$themeKey];

        return View::make('deck.deck', [
            'title' => $outline['title'] ?? $presentation->topic,
            // Скрытые слайды (источники, убранные человеком) не рисуем.
            // Номер в структуре помним: правка на слайде в редакторе
            // должна попасть в свой слайд, даже если перед ним скрытый
            'slides' => $this->images($presentation, array_values(array_filter(
                array_map(
                    fn ($slide, $n) => is_array($slide) ? [...$slide, '_n' => $n] : $slide,
                    $outline['slides'],
                    array_keys($outline['slides']),
                ),
                fn ($slide) => ! is_array($slide) || empty($slide['hidden']),
            )), $drafting),
            // Правка текста прямо на слайде: тексты помечены, куда
            // они относятся в структуре (data-edit). Только в редакторе
            'editable' => $editable,
            // Пометка для шаблонов слайдов: {!! $edit('bullets.1.title') !!}
            // В показе и PDF — пустая строка
            // Текст слайда: {!! $edit('bullets.1.title') !!} — оформление,
            // которое человек задал этому тексту (размер, цвет, начертание,
            // выравнивание), а в редакторе ещё и пометка для правки на месте.
            // Второй аргумент — собственный стиль элемента в шаблоне
            'fieldFor' => fn (array $slide) => fn (string $path, string $base = ''): string => self::field($slide, $path, $base, $editable),
            // Пункт или показатель целиком — у него в редакторе кнопка «убрать»
            'item' => $editable
                ? fn (string $list, int $index): string => ' data-item="'.e($list).'.'.$index.'"'
                : fn (string $list, int $index): string => '',
            'theme' => $theme,
            'themeKey' => $themeKey,
            'paletteKey' => $paletteKey,
            // Все гаммы и все темы разом: на экране переключение должно быть
            // мгновенным, без запроса к серверу и перерисовки
            'themeVars' => $this->cssVars(),
            // Шрифты тоже всех тем — иначе при смене темы текст на секунду
            // съезжает на системный, пока догружается нужная гарнитура
            'fontCss' => FontLoader::css($this->allFamilies()),
            'width' => config('deck.width'),
            'height' => config('deck.height'),
            // Файл стилей темы: разметка общая, характер разный
            'style' => $theme['style'],
            'styles' => $this->styleKeys(),
            // На экране слайды нужно уместить по ширине колонки,
            // в печати — оставить натуральный размер
            'forScreen' => $forScreen,
            // Пробная версия: водяной знак на каждом слайде и запрет
            // выделения текста — и на экране, и в PDF
            'locked' => $presentation->isLocked(),
        ])->render();
    }

    /**
     * Какой список на слайде пополняют и сокращают прямо на слайде
     * в редакторе: пункты, показатели или никакой.
     */
    public static function listOf(string $layout): string
    {
        return match ($layout) {
            'bullets', 'process', 'comparison', 'matrix', 'closing' => 'bullets',
            'stats', 'timeline' => 'stats',
            default => '',
        };
    }

    /**
     * Свой цвет фона слайда (поле background, #RRGGBB). Подменяем цвета
     * гаммы на самом слайде: бумага и подложка обложки — выбранный цвет,
     * текст — тёмный или светлый, смотря что читается на этом фоне.
     */
    public static function withBackground(string $html, mixed $color): string
    {
        if (! is_string($color) || preg_match('/^#[0-9a-fA-F]{6}$/', $color) !== 1) {
            return $html;
        }

        $dark = self::lum($color) < 0.4;
        $ink = $dark ? '#FFFFFF' : '#13161A';
        $muted = $dark ? 'rgba(255,255,255,.74)' : 'rgba(19,22,26,.66)';
        $rule = $dark ? 'rgba(255,255,255,.22)' : 'rgba(19,22,26,.14)';
        $soft = $dark ? 'rgba(255,255,255,.08)' : 'rgba(19,22,26,.05)';

        $style = "--paper:{$color};--cover-bg:{$color};--ink:{$ink};--muted:{$muted};--rule:{$rule};"
            ."--accent-soft:{$soft};--cover-ink:{$ink};--cover-title:{$ink};background:{$color};";

        return preg_replace('/class="slide\b/', 'style="'.$style.'" class="slide', $html, 1) ?? $html;
    }

    /** Относительная яркость цвета, 0 — чёрный, 1 — белый */
    private static function lum(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $channels = [];

        foreach ([0, 2, 4] as $offset) {
            $c = hexdec(substr($hex, $offset, 2)) / 255;
            $channels[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** Размер текста относительно заданного темой */
    private const SIZES = ['sm' => 0.85, 'md' => 1.0, 'lg' => 1.2, 'xl' => 1.45];

    /**
     * Атрибуты текста слайда: data-edit в редакторе и style с
     * оформлением, которое задал человек.
     *
     * Оформление лежит рядом с текстом: у полей слайда — в slide.style,
     * у пункта — в bullets[i].style, у цитаты — в quote.style. Так при
     * перестановке и удалении пунктов оно едет вместе с ними.
     *
     * @param  array<string, mixed>  $slide
     */
    public static function field(array $slide, string $path, string $base = '', bool $editable = false): string
    {
        $style = self::fieldStyle($slide, $path);
        $css = trim($base).self::fieldCss($style);
        $attrs = $editable ? ' data-edit="'.e($path).'"' : '';

        // Размер — отдельной пометкой: его применяет withSizes, обернув текст
        $size = is_string($style['size'] ?? null) ? $style['size'] : '';

        if ($size !== 'md' && isset(self::SIZES[$size])) {
            $attrs .= ' data-fx-size="'.$size.'"';
        }

        return $attrs.($css !== '' ? ' style="'.e($css).'"' : '');
    }

    /**
     * Размер текста, заданный человеком, — шрифтом, а не масштабом.
     *
     * Размер элемента задаёт тема, и у каждого он свой: «на 20% крупнее»
     * можно сказать только относительно него. Поэтому текст оборачиваем
     * в span с font-size в em — em здесь и есть размер элемента по теме.
     * Внутри таких элементов только текст, без вложенных тегов.
     */
    public static function withSizes(string $html): string
    {
        return preg_replace_callback(
            '/(<(\w+)\b[^>]*\sdata-fx-size="(sm|lg|xl)"[^>]*>)(.*?)(<\/\2>)/s',
            fn (array $m): string => $m[1].'<span class="fx-size" style="font-size:'.self::SIZES[$m[3]].'em">'.$m[4].'</span>'.$m[5],
            $html,
        ) ?? $html;
    }

    /**
     * @param  array<string, mixed>  $slide
     * @return array<string, mixed>
     */
    public static function fieldStyle(array $slide, string $path): array
    {
        $parts = explode('.', $path);

        // heading → style.heading; quote.text → quote.style.text;
        // bullets.1.title → bullets.1.style.title
        $keys = match (count($parts)) {
            1 => ['style', $parts[0]],
            2 => [$parts[0], 'style', $parts[1]],
            3 => [$parts[0], (int) $parts[1], 'style', $parts[2]],
            default => null,
        };

        $node = $slide;

        foreach ($keys ?? [] as $key) {
            if (! is_array($node) || ! array_key_exists($key, $node)) {
                return [];
            }

            $node = $node[$key];
        }

        /** @var array<string, mixed> $style */
        $style = $keys !== null && is_array($node) ? $node : [];

        return $style;
    }

    /**
     * Оформление текста — в CSS. Значения уже проверены при сохранении,
     * но и здесь пропускаем только известные.
     *
     * @param  array<string, mixed>  $style
     */
    private static function fieldCss(array $style): string
    {
        $css = [];

        if (is_string($style['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $style['color']) === 1) {
            $css[] = 'color:'.$style['color'];
        }

        if (is_bool($style['bold'] ?? null)) {
            $css[] = 'font-weight:'.($style['bold'] ? '700' : '400');
        }

        if (is_bool($style['italic'] ?? null)) {
            $css[] = 'font-style:'.($style['italic'] ? 'italic' : 'normal');
        }

        $lines = array_keys(array_filter([
            'underline' => ($style['underline'] ?? false) === true,
            'line-through' => ($style['strike'] ?? false) === true,
        ]));

        if ($lines !== []) {
            $css[] = 'text-decoration:'.implode(' ', $lines);
        }

        if (in_array($style['align'] ?? null, ['left', 'center', 'right'], true)) {
            $css[] = 'text-align:'.$style['align'];
        }

        return $css === [] ? '' : implode(';', $css).';';
    }

    /** Сколько пунктов вмещает вёрстка: больше кнопка «+» не добавит */
    public static function listMax(string $layout): int
    {
        return match ($layout) {
            'comparison' => 2,
            'matrix', 'stats' => 4,
            'process' => 5,
            'timeline' => 4,
            default => 6,
        };
    }

    /**
     * Ключи файлов стилей — по одному на тему.
     *
     * @return array<int, string>
     */
    private function styleKeys(): array
    {
        return collect(config('deck.themes'))
            ->pluck('style')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Все семейства шрифтов, встречающиеся в темах.
     *
     * @return array<int, string>
     */
    private function allFamilies(): array
    {
        return collect(config('deck.themes'))
            ->flatMap(fn (array $t) => [$t['font_display'] ?? null, $t['font_body'] ?? null])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * CSS-переменные: цвета по гаммам, шрифты по темам.
     * Вёрстка обращается к ним через var(), поэтому смена гаммы или
     * темы — это смена атрибута на корне документа, без перерисовки.
     */
    private function cssVars(): string
    {
        $blocks = [];

        foreach (config('deck.palettes') as $key => $palette) {
            $vars = [];

            foreach ($palette as $name => $value) {
                if (in_array($name, ['name', 'note'], true)) {
                    continue;
                }

                $vars[] = '--'.str_replace('_', '-', $name).':'.$value;
            }

            // Заголовок на обложечном фоне. У светлых гамм cover_accent
            // светлее самой подложки и читается около 1.5:1 — тогда берём
            // cover_ink. Считаем здесь, чтобы вёрстка не знала о гаммах.
            $vars[] = '--cover-title:'.$this->onCover(
                $palette['cover_bg'],
                $palette['cover_accent'],
                $palette['cover_ink'],
            );

            $blocks[] = sprintf('[data-palette="%s"]{%s}', $key, implode(';', $vars));
        }

        foreach (config('deck.themes') as $key => $theme) {
            $blocks[] = sprintf(
                '[data-theme="%s"]{--font-display:"%s";--font-body:"%s"}',
                $key,
                $theme['font_display'],
                $theme['font_body'],
            );
        }

        return implode("\n", $blocks);
    }

    /**
     * Где лежат иллюстрации презентации на диске deck.disk.
     */
    public static function imageDir(Presentation $presentation): string
    {
        return config('deck.path')."/{$presentation->id}/images";
    }

    /**
     * Подставляет в слайды картинки как data URI.
     *
     * В структуре у слайда лежит только путь к файлу. Структура
     * приходит и из редактора, то есть от пользователя, поэтому путь
     * принимаем, только если он ведёт в папку картинок этой самой
     * презентации — иначе через него можно было бы вытащить в HTML
     * любой файл с диска. Нет файла или чужой путь — слайд просто
     * рисуется без картинки.
     *
     * $drafting — презентация ещё собирается: картинки, которые пока
     * рисуются, показываем заглушкой («рисуем…»), а обложку берём, как
     * только её нарисовала IllustrateCover, не дожидаясь остальных.
     * Так человек видит, как растёт его презентация.
     *
     * @param  array<int, mixed>  $slides
     * @return array<int, mixed>
     */
    private function images(Presentation $presentation, array $slides, bool $drafting = false): array
    {
        $disk = Storage::disk(config('deck.disk'));
        $dir = self::imageDir($presentation).'/';
        $cover = $drafting ? (string) ($presentation->cover_image['path'] ?? '') : '';

        return array_map(function ($slide) use ($disk, $dir, $drafting, $cover) {
            if (! is_array($slide) || ! is_array($slide['image'] ?? null)) {
                return $slide;
            }

            if ($cover !== '' && ($slide['image']['side'] ?? null) === 'cover' && blank($slide['image']['path'] ?? null)) {
                $slide['image']['path'] = $cover;
            }

            $path = (string) ($slide['image']['path'] ?? '');
            $file = substr($path, strlen($dir));

            $valid = str_starts_with($path, $dir)
                && preg_match('/^[a-z0-9-]+\.jpg$/', $file) === 1;

            if (! $valid || ! $disk->exists($path)) {
                if ($drafting && empty($slide['image']['failed']) && filled($slide['image']['scene'] ?? null)) {
                    $slide['image']['src'] = self::PLACEHOLDER;
                    $slide['image']['box'] = self::imageBox('', ($slide['image']['side'] ?? 'right') === 'left');
                    $slide['image']['pending'] = true;

                    return $slide;
                }

                unset($slide['image']);

                return $slide;
            }

            $bytes = (string) $disk->get($path);
            $slide['image']['src'] = 'data:image/jpeg;base64,'.base64_encode($bytes);
            $slide['image']['box'] = self::imageBox($bytes, ($slide['image']['side'] ?? 'right') === 'left');

            return $slide;
        }, $slides);
    }

    /**
     * Заглушка картинки, пока она рисуется: мягкий перелив и подпись.
     * SVG в data URI — работает в превью без запросов к серверу.
     */
    private const PLACEHOLDER = 'data:image/svg+xml;charset=utf-8,'
        .'%3Csvg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" preserveAspectRatio="xMidYMid slice"%3E'
        .'%3Cdefs%3E%3ClinearGradient id="g" x1="0" x2="1"%3E'
        .'%3Cstop offset="0" stop-color="%23e9e5dc"/%3E%3Cstop offset=".5" stop-color="%23f6f3ed"/%3E%3Cstop offset="1" stop-color="%23e9e5dc"/%3E'
        .'%3CanimateTransform attributeName="gradientTransform" type="translate" from="-1 0" to="1 0" dur="1.6s" repeatCount="indefinite"/%3E'
        .'%3C/linearGradient%3E%3C/defs%3E'
        .'%3Crect width="400" height="400" fill="url(%23g)"/%3E'
        .'%3Ctext x="200" y="206" text-anchor="middle" font-family="sans-serif" font-size="17" fill="%23968f80"%3E'
        .'%D0%A0%D0%B8%D1%81%D1%83%D0%B5%D0%BC%20%D0%B8%D0%BB%D0%BB%D1%8E%D1%81%D1%82%D1%80%D0%B0%D1%86%D0%B8%D1%8E%E2%80%A6'
        .'%3C/text%3E%3C/svg%3E';

    /** Поля вокруг картинки на половине слайда, мм */
    private const IMAGE_MARGIN = 12;

    /**
     * Рамка картинки на половине слайда — по пропорциям самой картинки.
     *
     * Картинка не обрезается: рамка повторяет её форму и вписывается
     * в отведённую половину (минус поля). Квадратная займёт половину
     * почти целиком, вытянутая — станет уже или ниже, по центру своей
     * половины. Иначе object-fit: cover срезал бы верх и низ, и у
     * растения пропадала крона, а у человека — голова.
     *
     * @return array{width: float, height: float, top: float, left: float}
     */
    private static function imageBox(string $bytes, bool $left): array
    {
        $slideW = (float) config('deck.width');
        $slideH = (float) config('deck.height');
        $m = self::IMAGE_MARGIN;

        $maxW = $slideW / 2 - $m;
        $maxH = $slideH - 2 * $m;

        $size = @getimagesizefromstring($bytes);
        $ratio = $size !== false && $size[1] > 0 ? $size[0] / $size[1] : 1.0;

        if ($ratio >= $maxW / $maxH) {
            [$w, $h] = [$maxW, $maxW / $ratio];
        } else {
            [$w, $h] = [$maxH * $ratio, $maxH];
        }

        // По центру своей половины: от середины слайда до внешнего поля
        $areaLeft = $left ? $m : $slideW / 2;

        return [
            'width' => round($w, 2),
            'height' => round($h, 2),
            'top' => round(($slideH - $h) / 2, 2),
            'left' => round($areaLeft + ($maxW - $w) / 2, 2),
        ];
    }

    /**
     * Печатает PDF и возвращает путь на диске.
     */
    public function pdf(Presentation $presentation, ?string $theme = null, ?string $palette = null): string
    {
        $disk = Storage::disk(config('deck.disk'));
        $relative = config('deck.path')."/{$presentation->id}-{$presentation->share_token}.pdf";

        // Browsershot умеет писать только в реальный путь, поэтому
        // печатаем во временный файл и уже его кладём на диск.
        // Расширение обязательно, иначе Chrome не поймёт формат — но
        // дописывать его к результату tempnam() нельзя: исходный файл
        // тогда останется в /tmp навсегда.
        $temp = tempnam(sys_get_temp_dir(), 'deck');
        $pdf = $temp.'.pdf';

        try {
            $this->browser($presentation, $theme, $palette)->savePdf($pdf);
            $disk->put($relative, file_get_contents($pdf));
        } catch (Throwable $e) {
            throw new RuntimeException('Не удалось напечатать PDF: '.$e->getMessage(), previous: $e);
        } finally {
            foreach ([$temp, $pdf] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }

        return $relative;
    }

    private function browser(Presentation $presentation, ?string $theme, ?string $palette = null): Browsershot
    {
        $shot = Browsershot::html($this->html($presentation, $theme, palette: $palette))
            ->showBackground()
            ->margins(0, 0, 0, 0)
            ->paperSize(config('deck.width'), config('deck.height'), 'mm')
            ->timeout(120);

        Chrome::harden($shot);

        return $shot;
    }

    /**
     * Имя темы, гарантированно существующее в конфиге.
     */
    private function themeKey(?string $name): string
    {
        $themes = config('deck.themes');

        return isset($themes[$name]) ? $name : config('deck.default_theme');
    }

    /**
     * Читаемый цвет на подложке обложки: предпочитаем акцент, но если
     * контраст ниже 4.5:1 — отступаем к основному цвету текста.
     */
    private function onCover(string $bg, string $preferred, string $fallback): string
    {
        return $this->contrast($bg, $preferred) >= 4.5 ? $preferred : $fallback;
    }

    /**
     * Коэффициент контраста по WCAG 2.1.
     */
    private function contrast(string $a, string $b): float
    {
        $la = $this->luminance($a);
        $lb = $this->luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $channels = [];

        foreach ([0, 2, 4] as $offset) {
            $c = hexdec(substr($hex, $offset, 2)) / 255;
            $channels[] = $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * Имя гаммы, гарантированно существующее в конфиге.
     */
    private function paletteKey(?string $name): string
    {
        $palettes = config('deck.palettes');

        return isset($palettes[$name]) ? $name : config('deck.default_palette');
    }
}
