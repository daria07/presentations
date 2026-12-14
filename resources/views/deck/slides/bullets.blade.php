@use(App\Services\Deck\Icons)
@use(App\Services\Deck\LayoutVariants)

@php($image = filled($slide['image']['src'] ?? null) ? $slide['image'] : null)
{{-- Картинка слева, справа на половину слайда или фоном на весь слайд --}}
@php($side = in_array($slide['image']['side'] ?? 'right', ['left', 'background'], true) ? $slide['image']['side'] : 'right')
@php($bullets = $slide['bullets'] ?? [])
{{-- Раскладка пунктов (LayoutVariants). С картинкой на половину слайда
     места хватает только на обычный список, поэтому там она не действует.
     Старые презентации без поля variant остаются списком. --}}
@php($variant = $image && $side !== 'background' ? 'list' : LayoutVariants::bullets($slide))

{{-- Значок пункта: иконка, если модель подобрала подходящую; иначе —
     номер или точка, по полю marker (LayoutVariants::assign). Номер —
     по умолчанию, точка — на каждом третьем слайде с пунктами, значки —
     реже всего: так в презентации нет ни сплошных столбиков цифр,
     ни сплошных картинок. Старые презентации без поля — с номерами. --}}
@php($dots = ($slide['marker'] ?? null) === 'dot')
@php($mark = function (array $b, int $n, string $extra = '') use ($dots) {
    $class = trim('bullet-mark '.$extra);

    return match (true) {
        Icons::has($b['icon'] ?? null) => '<div class="'.$class.' bullet-mark--icon">'.Icons::svg($b['icon'], '4.4mm').'</div>',
        $dots => '<div class="'.$class.' bullet-mark--dot" aria-hidden="true"></div>',
        default => '<div class="'.$class.'">'.($n + 1).'</div>',
    };
})

<div @class(['slide', "slide--image-{$side}" => $image, "slide--bullets-{$variant}"])>
    @if ($image)
        @include('deck.partials.image', ['image' => $image])
    @endif

    @if ($variant === 'lead' && count($bullets) > 1)
        {{-- Главный пункт — плашкой слева, остальные списком справа --}}
        <div class="lead">
            <div class="lead-main">
                <div class="lead-head">
                    <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
                    @if (filled($slide['subheading'] ?? null))
                        <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
                    @endif
                </div>
                <div class="lead-card"{!! $item('bullets', 0) !!}>
                    @if (Icons::has($bullets[0]['icon'] ?? null))
                        <div class="lead-card-icon">{!! Icons::svg($bullets[0]['icon'], '9mm') !!}</div>
                    @else
                        <div class="lead-card-bar"></div>
                    @endif
                    <div class="lead-card-title"{!! $edit('bullets.0.title') !!}>{{ $bullets[0]['title'] }}</div>
                    <div class="lead-card-text"{!! $edit('bullets.0.text') !!}>{{ $bullets[0]['text'] }}</div>
                </div>
            </div>
            <div class="lead-rest">
                @foreach (array_slice($bullets, 1) as $n => $b)
                    <div class="lead-item"{!! $item('bullets', $loop->index + 1) !!}>
                        {!! $mark($b, $n + 1) !!}
                        <div>
                            <div class="bullet-title"{!! $edit('bullets.'.($loop->index + 1).'.title') !!}>{{ $b['title'] }}</div>
                            <div class="bullet-text"{!! $edit('bullets.'.($loop->index + 1).'.text') !!}>{{ $b['text'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        <div class="head">
            <h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>
            @if (filled($slide['subheading'] ?? null))
                <p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>
            @endif
        </div>
        <div class="body">
            @switch($variant)
                @case('cards')
                    {{-- Карточки сеткой: 2 в ряд для 2 и 4 пунктов, 3 — для остальных --}}
                    <div @class(['cards', 'cards--three' => ! in_array(count($bullets), [2, 4], true)])>
                        @foreach ($bullets as $n => $b)
                            <div class="card"{!! $item('bullets', $loop->index) !!}>
                                {!! $mark($b, $n) !!}
                                <div class="bullet-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                                <div class="bullet-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                            </div>
                        @endforeach
                    </div>
                    @break

                @case('columns')
                    {{-- Колонки в один ряд с крупным номером сверху --}}
                    <div class="columns">
                        @foreach ($bullets as $n => $b)
                            <div class="column"{!! $item('bullets', $loop->index) !!}>
                                <div class="column-num">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</div>
                                <div class="bullet-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                                <div class="bullet-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                            </div>
                        @endforeach
                    </div>
                    @break

                @case('numbered')
                    {{-- Два столбца пунктов с крупными номерами --}}
                    <div class="numbered">
                        @foreach ($bullets as $n => $b)
                            <div class="numbered-item"{!! $item('bullets', $loop->index) !!}>
                                <div class="numbered-num">{{ $n + 1 }}</div>
                                <div>
                                    <div class="bullet-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                                    <div class="bullet-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @break

                @default
                    <div class="bullets">
                        @foreach ($bullets as $n => $b)
                            <div class="bullet"{!! $item('bullets', $loop->index) !!}>
                                {!! $mark($b, $n) !!}
                                <div>
                                    <div class="bullet-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div>
                                    <div class="bullet-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
            @endswitch
        </div>
    @endif
    <div class="pageno">{{ $index + 1 }} / {{ $total }}</div>
</div>
