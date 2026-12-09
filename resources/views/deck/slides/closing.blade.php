@use(App\Services\Deck\LayoutVariants)

{{-- Итоговый слайд в двух видах (LayoutVariants::closing):
     dark — как обложка: тёмный фон, вывод крупно, тезисы в ряд;
     split — на том же фоне: слева вывод, справа тезисы списком
     с номерами, между колонками тонкая линия. Без тезисов — dark. --}}
@php($bullets = $slide['bullets'] ?? [])
@php($variant = LayoutVariants::closing($slide))

@if ($variant === 'split')
    <div class="slide slide--closing-split">
        <div class="closing-panel">
            <div class="eyebrow">Итог</div>
            <h1>{{ $slide['heading'] }}</h1>
            @if (filled($slide['subheading'] ?? null))
                <p class="subheading">{{ $slide['subheading'] }}</p>
            @endif
        </div>
        <div class="closing-points">
            @foreach ($bullets as $n => $b)
                <div class="closing-point">
                    <div class="closing-num">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</div>
                    <div>
                        <div class="bullet-title">{{ $b['title'] }}</div>
                        <div class="bullet-text">{{ $b['text'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    {{-- Без узора и кругов — как и титульный слайд, иначе обложки
         расходятся по оформлению. --}}
    <div class="slide slide--cover slide--bare">
        <div class="eyebrow">Итог</div>
        <h1 style="font-size: 38pt;">{{ $slide['heading'] }}</h1>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading" style="font-size: 14pt; margin-top: 7mm;">{{ $slide['subheading'] }}</p>
        @endif
        @if ($bullets !== [])
            <div style="display:flex; gap:10mm; margin-top:12mm;">
                @foreach ($bullets as $b)
                    <div style="flex:1;">
                        <div style="font-weight:700; font-size:12.5pt; margin-bottom:2mm;">{{ $b['title'] }}</div>
                        <div style="font-size:11pt; line-height:1.45; color:rgba(255,255,255,.7);">{{ $b['text'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endif
