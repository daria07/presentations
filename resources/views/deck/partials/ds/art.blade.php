{{-- Фоновые иллюстрации дизайн-системы: обложка без фото и «Итог».
     Подключается в конце styles/<стиль>.blade.php (внутри :where([data-style])).
     Только со своей гаммой шаблона: сменили гамму — иллюстрация в чужих
     цветах ни к чему, слайды рисуются как обычно.
     $design — стиль, $palette — гамма шаблона,
     $coverWidth / $closeWidth — ширина текста (свободная часть картинки),
     $cover / $close — свои правила для слайда (положение текста).
     Наборы стилей в вёрстку попадают все сразу, а картинки — только
     у стиля самой презентации ($style), иначе файл тяжелеет на полмегабайта. --}}
@use(App\Services\Deck\DeckArt)
@php
    $on = '&:where([data-palette="'.$palette.'"])';
@endphp
@if ($design === ($style ?? null) && DeckArt::has($design.'-cover'))
{!! $on !!} .slide.slide--cover-art {
    background: var(--paper) {!! DeckArt::url($design.'-cover') !!} center / cover no-repeat;
    color: var(--ink);
    {!! $cover ?? '' !!}
}
{!! $on !!} .slide.slide--cover-art > .ds-ornament { display: none; }
{!! $on !!} .slide.slide--cover-art .cover-text { position: relative; z-index: 1; width: {{ $coverWidth }}; }
{!! $on !!} .slide.slide--cover-art h1 { max-width: 100%; color: var(--ink); }
{!! $on !!} .slide.slide--cover-art .subheading { max-width: 100%; color: var(--muted); }
{!! $on !!} .slide.slide--cover-art .cover-author { color: var(--muted); }
{!! $on !!} .slide.slide--cover-art .rule-accent { background: var(--accent); }
@endif
@if ($design === ($style ?? null) && DeckArt::has($design.'-closing'))
{{-- «Итог»: правая часть занята картинкой — вывод и тезисы друг под другом слева --}}
{!! $on !!} .slide.ds-closing {
    background: var(--paper) {!! DeckArt::url($design.'-closing') !!} center / cover no-repeat;
    {{-- display не задаём: просмотрщик прячет неактивные слайды через
         .slide { display: none }, а правило сильнее этого показало бы
         «Итог» рядом с каждым слайдом. Слайд и так колонка (flex) --}}
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    gap: 6mm;
    {!! $close ?? '' !!}
}
{!! $on !!} .slide.ds-closing > .ds-ornament { display: none; }
{!! $on !!} .slide.ds-closing .ds-close-main,
{!! $on !!} .slide.ds-closing .ds-close-points { width: {{ $closeWidth }}; max-width: none; }
{!! $on !!} .slide.ds-closing h1 { font-size: 30pt; }
{!! $on !!} .slide.ds-closing .ds-close-points { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 3mm; }
{!! $on !!} .slide.ds-closing .ds-close-point { margin: 0; }
{!! $on !!} .slide.ds-closing .bullet-text { font-size: 10pt; }
@endif
