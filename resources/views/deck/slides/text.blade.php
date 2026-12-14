@php($image = filled($slide['image']['src'] ?? null) ? $slide['image'] : null)
{{-- Текстовый слайд: заголовок и абзац по центру. Картинка слева,
     справа на половину слайда или фоном — как у пунктов и цитаты --}}
@php($side = in_array($slide['image']['side'] ?? 'right', ['left', 'background'], true) ? $slide['image']['side'] : 'right')
@php($body = (string) ($slide['body'] ?? ''))

<div @class(['slide', 'slide--text', "slide--image-{$side}" => $image])>
    @if ($image)
        @include('deck.partials.image', ['image' => $image])
    @endif
    <div class="text-slide">
        {{-- Тот же .head, что у остальных слайдов: черта под заголовком
             берётся из темы и прячется вместе с остальными (slide--no-rule) --}}
        <div class="head">
            <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        </div>
        {{-- Абзацы — по пустой строке; переносы внутри абзаца сохраняются --}}
        <div @class(['text-body', 'text-body--long' => mb_strlen($body) > 420]) data-placeholder="Текст слайда"{!! $edit('body') !!}>{{ $body }}</div>
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
