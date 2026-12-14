{{--
    Иллюстрация слайда. $image['src'] — data URI, его готовит
    DeckRenderer::images(): картинка встроена в HTML, чтобы работать
    и в PDF (Chrome без доступа к сети), и в превью на сайте.
    Подпись обязательна: картинка выглядит как документ, а это
    фантазия нейросети.
--}}
@php($box = $image['box'] ?? null)
{{-- Рамка по пропорциям картинки (DeckRenderer::imageBox) — на обложке
     её нет: там картинка фоном на весь слайд --}}
{{-- data-image — в редакторе по клику открывается замена картинки --}}
<figure @class(['slide-image', 'slide-image--pending' => ! empty($image['pending'])]) aria-hidden="true" @if ($editable ?? false) data-image @endif
    @if ($box && ! in_array($image['side'] ?? null, ['cover', 'background'], true))
        style="top: {{ $box['top'] }}mm; left: {{ $box['left'] }}mm; width: {{ $box['width'] }}mm; height: {{ $box['height'] }}mm;"
    @endif
>
    <img src="{{ $image['src'] }}" alt="">
    {{-- Свою картинку (загрузил человек) нейросетевой не подписываем --}}
    @if (empty($image['pending']) && empty($image['own']))
        <figcaption class="slide-image-note">Иллюстрация создана нейросетью</figcaption>
    @endif
</figure>
