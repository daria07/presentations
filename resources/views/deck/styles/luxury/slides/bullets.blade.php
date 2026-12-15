{{-- Luxury Editorial: асимметричная композиция. Слева — вертикальный
     номер/рубрика, справа — крупный заголовок и редакционный список. --}}
@php($image = filled($slide['image']['src'] ?? null) ? $slide['image'] : null)
@php($bullets = $slide['bullets'] ?? [])
{{-- С картинкой (слева, справа, фоном) и со значками у пунктов —
     общая разметка: в своей композиции им нет места. Номера и точки —
     здесь, маркер из меню слайда работает --}}
@php($dots = ($slide['marker'] ?? null) === 'dot')
@if ($image || ($slide['marker'] ?? null) === 'icon')
    @include('deck.slides.bullets')
@else
<div class="slide lux-bullets">
    <aside class="lux-rail"><span>Раздел</span><strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong><i></i></aside>
    <main class="lux-bullets-main">
        <header class="lux-section-head">
            <div class="lux-overline"><span></span> Главное</div>
            <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
            @if (filled($slide['subheading'] ?? null))
                <p class="lux-deck-subtitle"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
            @endif
        </header>
        <div class="lux-list">
            @foreach ($bullets as $n => $b)
                <article class="lux-list-item"{!! $item('bullets', $loop->index) !!}>
                    @if ($dots)
                        <span class="lux-list-no lux-list-no--dot" aria-hidden="true"></span>
                    @else
                        <span class="lux-list-no">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    @endif
                    <div class="lux-list-copy">
                        <h3{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</h3>
                        <p{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</p>
                    </div>
                </article>
            @endforeach
        </div>
    </main>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
@endif
