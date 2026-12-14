<div class="slide">
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
        @endif
    </div>
    <div class="body body--center">
        <div class="compare">
            @foreach (array_slice($slide['bullets'] ?? [], 0, 2) as $b)
                <div class="compare-col"{!! $item('bullets', $loop->index) !!}>
                    <div class="compare-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                    <div class="compare-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
