@use(App\Services\Deck\LayoutVariants)

{{-- Итоговый слайд в двух видах (LayoutVariants::closing):
     dark — как обложка: тёмный фон, вывод крупно, тезисы в ряд;
     split — на том же фоне: слева вывод, справа тезисы списком
     с номерами, между колонками тонкая линия. Без тезисов — dark. --}}
@php($bullets = $slide['bullets'] ?? [])
@php($variant = LayoutVariants::closing($slide))
{{-- Надпись над выводом: не задана — «Итог», стёрли — без неё --}}
@php($eyebrow = $slide['eyebrow'] ?? 'Итог')

@if ($variant === 'split')
    <div class="slide slide--closing-split">
        <div class="closing-panel">
            @if ($eyebrow !== '' || $editable)
                <div class="eyebrow" data-placeholder="Надпись"{!! $edit('eyebrow') !!}>{{ $eyebrow }}</div>
            @endif
            <h1{!! $edit('heading') !!}>{{ $slide['heading'] }}</h1>
            @if (filled($slide['subheading'] ?? null))
                <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
            @endif
        </div>
        <div class="closing-points">
            @foreach ($bullets as $n => $b)
                <div class="closing-point"{!! $item('bullets', $loop->index) !!}>
                    <div class="closing-num">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</div>
                    <div>
                        <div class="bullet-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                        <div class="bullet-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    {{-- Без узора и кругов — как и титульный слайд, иначе обложки
         расходятся по оформлению. --}}
    <div class="slide slide--cover slide--bare">
        @if ($eyebrow !== '' || $editable)
            <div class="eyebrow" data-placeholder="Надпись"{!! $edit('eyebrow') !!}>{{ $eyebrow }}</div>
        @endif
        <h1{!! $edit('heading', 'font-size: 38pt;') !!}>{{ $slide['heading'] }}</h1>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading', 'font-size: 14pt; margin-top: 7mm;') !!}>{{ $slide['subheading'] }}</p>
        @endif
        {{-- Цвет текста тезисов — от цвета текста обложки, а не белый:
             у светлых обложек (жёлтый «Брутализм») белый текст пропадал --}}
        @if ($bullets !== [])
            <div style="display:flex; gap:10mm; margin-top:12mm;">
                @foreach ($bullets as $b)
                    <div style="flex:1;"{!! $item('bullets', $loop->index) !!}>
                        <div{!! $edit('bullets.'.$loop->index.'.title', 'font-weight:700; font-size:12.5pt; margin-bottom:2mm;') !!}>{{ $b['title'] }}</div>
                        <div{!! $edit('bullets.'.$loop->index.'.text', 'font-size:11pt; line-height:1.45; color:color-mix(in srgb, var(--cover-ink) 72%, transparent);') !!}>{{ $b['text'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endif
