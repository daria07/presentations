@php($image = filled($slide['image']['src'] ?? null) ? $slide['image'] : null)
{{-- Картинка слева, справа на половину слайда или фоном на весь слайд --}}
@php($side = in_array($slide['image']['side'] ?? 'right', ['left', 'background'], true) ? $slide['image']['side'] : 'right')

<div @class(['slide', "slide--image-{$side}" => $image])>
    @if ($image)
        @include('deck.partials.image', ['image' => $image])
    @endif
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
    </div>
    <div class="body body--center">
        <div class="quote-mark">«</div>
        <div class="quote-text"{!! $edit('quote.text') !!}>{{ $slide['quote']['text'] ?? '' }}</div>
        @if (filled($slide['quote']['author'] ?? null))
            <div class="quote-author">— <span{!! $edit('quote.author') !!}>{{ $slide['quote']['author'] }}</span></div>
        @endif
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
