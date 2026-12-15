{{-- Luxury Editorial: обложка как разворот журнала — узкая колонка метаданных,
     крупный заголовок и изображение в отдельном вертикальном поле. --}}
@use(App\Services\Deck\LayoutVariants)
@php($image = filled($slide['image']['src'] ?? null) ? $slide['image'] : null)
{{-- Своя композиция — для раскладки «пополам» с фото. Без фото — общая
     обложка с фоновой иллюстрацией шаблона (DeckArt), иначе — тоже общая --}}
@if (! in_array(LayoutVariants::cover($slide, $image !== null), ['split'], true))
    @include('deck.slides.title')
@else
<div class="slide lux-cover">
    <div class="lux-cover-meta">
        <span class="lux-kicker">Презентация</span>
        <span class="lux-cover-index">{{ date('Y') }}</span>
    </div>
    <div class="lux-cover-main">
        <div class="lux-cover-copy">
            <div class="lux-overline"><span></span> Ключевые идеи</div>
            <h1{!! $edit('heading') !!}>{{ $slide['heading'] }}</h1>
            @if (filled($slide['subheading'] ?? null) || $editable)
                <p class="lux-cover-subtitle" data-placeholder="Подзаголовок"{!! $edit('subheading') !!}>{{ $slide['subheading'] ?? '' }}</p>
            @endif
            @if (filled($slide['author'] ?? null))
                <p class="lux-author"{!! $edit('author') !!}>{{ $slide['author'] }}</p>
            @endif
        </div>
        <div class="lux-cover-art">
            @if ($image)
                @include('deck.partials.image', ['image' => $image])
            @else
                <div class="lux-abstract-art" aria-hidden="true"><span></span><i></i><b></b></div>
            @endif
        </div>
    </div>
    <div class="lux-cover-footer"></div>
</div>
@endif
