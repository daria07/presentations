@use(App\Services\Deck\Icons)

<div class="slide">
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
        @endif
    </div>
    <div class="body body--center">
        <div class="matrix">
            @foreach (array_slice($slide['bullets'] ?? [], 0, 4) as $b)
                <div class="cell"{!! $item('bullets', $loop->index) !!}>
                    @if (Icons::has($b['icon'] ?? null))
                        <div class="cell-icon">{!! Icons::svg($b['icon'], '6mm') !!}</div>
                    @endif

                    <div class="cell-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                    <div class="cell-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
