{{-- Luxury Editorial: цифры как журнальная инфографика с тонкой сеткой. --}}
@php($stats = $slide['stats'] ?? [])
<div class="slide lux-stats">
    <aside class="lux-rail"><span>В цифрах</span><strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong><i></i></aside>
    <main class="lux-stats-main">
        <header class="lux-section-head"><div class="lux-overline"><span></span> Цифры</div><h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2></header>
        <div class="lux-stats-grid">
            @foreach ($stats as $n => $s)
                <article{!! $item('stats', $loop->index) !!}>
                    <span class="lux-stat-index">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <strong{!! $edit('stats.'.$loop->index.'.value') !!}>{{ $s['value'] }}</strong>
                    <p{!! $edit('stats.'.$loop->index.'.label') !!}>{{ $s['label'] }}</p>
                </article>
            @endforeach
        </div>
    </main>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
