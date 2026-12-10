@use(App\Services\Deck\Chart)

{{-- График. Данные ещё раз проходят Chart::normalize: они приходят
     и из редактора, а там их правит человек. Нечего рисовать — честно
     пишем об этом, а не показываем пустые оси. --}}
@php($chart = Chart::normalize($slide['chart'] ?? null))
@php($legend = $chart && $chart['type'] !== 'donut' && count($chart['series']) > 1)
@php($unit = $chart && $chart['type'] !== 'donut' && ! in_array($chart['unit'], ['', '%'], true) ? $chart['unit'] : null)

<div class="slide slide--chart">
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
        @endif
    </div>
    <div class="body chart-body">
        @if ($chart)
            @if ($legend || $unit)
                <div class="chart-meta">
                    <span class="chart-unit">{{ $unit }}</span>
                    @if ($legend)
                        <span class="chart-legend-row">
                            @foreach ($chart['series'] as $s => $series)
                                <span class="chart-legend-item">
                                    <i class="chart-swatch chart-swatch--s{{ $s }}"></i>{{ $series['name'] !== '' ? $series['name'] : 'Ряд '.($s + 1) }}
                                </span>
                            @endforeach
                        </span>
                    @endif
                </div>
            @endif
            <div class="chart-wrap">{!! Chart::svg($chart) !!}</div>
            @if ($chart['source'] !== '')
                <p class="chart-source">Источник: {{ $chart['source'] }}</p>
            @endif
        @else
            <p class="chart-empty">Нет данных для графика — добавьте подписи и значения в редакторе.</p>
        @endif
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
