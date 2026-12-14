@use(App\Services\Deck\Icons)

{{-- Маркеры этапов (поле marker): icon — только иконка, number — только
     номер, none — ни того ни другого. Без поля (старые презентации) —
     номер и иконка дополнением, если модель её подобрала --}}
@php($marker = $slide['marker'] ?? null)

<div class="slide">
    <div class="head">
        <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
        @if (filled($slide['subheading'] ?? null))
            <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
        @endif
    </div>
    <div class="body body--center">
        <div class="process">
            @foreach (array_slice($slide['bullets'] ?? [], 0, 5) as $n => $b)
                <div class="step"{!! $item('bullets', $loop->index) !!}>
                    @php($hasIcon = Icons::has($b['icon'] ?? null))
                    @if ($hasIcon && $marker !== 'none')
                        <div class="step-icon">{!! Icons::svg($b['icon'], '7mm') !!}</div>
                    @endif

                    @if ($marker === null || $marker === 'number' || ($marker === 'icon' && ! $hasIcon))
                        <div class="step-num">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</div>
                    @endif
                    <div class="step-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                    <div class="step-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                </div>
            @endforeach
        </div>
    </div>
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
