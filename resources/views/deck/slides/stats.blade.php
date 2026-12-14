<div class="slide">
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
        @endif
    </div>
    <div class="body body--center">
        <div class="stats">
            @foreach ($slide['stats'] ?? [] as $s)
                <div class="stat"{!! $item('stats', $loop->index) !!}>
                    <div class="stat-value"{!! $edit('stats.'.$loop->index.'.value') !!}>{{ $s['value'] }}</div>
                    <div class="stat-label"{!! $edit('stats.'.$loop->index.'.label') !!}>{{ $s['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
