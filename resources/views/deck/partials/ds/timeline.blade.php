{{-- Общая композиция «Хронология» дизайн-систем: разметка одна,
     вид задаёт CSS стиля (.ds-*). Подключается из styles/<стиль>/slides/timeline.blade.php
     с $design — именем стиля. Корень начинается с class="slide — так сервер
     находит его, чтобы пометить слайд для правки на месте --}}
<div class="slide ds-timeline ds-timeline--{{ $design }}" data-design="{{ $design }}">
<div class="head"><h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>@if (filled($slide['subheading'] ?? null))<p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>@endif</div>
<div class="body body--center"><div class="ds-timeline-list">@foreach (array_slice($slide['stats'] ?? [], 0, 6) as $s)<div class="ds-time-item"{!! $item('stats', $loop->index) !!}><div class="ds-time-value"{!! $edit('stats.'.$loop->index.'.value') !!}>{{ $s['value'] }}</div><div class="ds-time-label"{!! $edit('stats.'.$loop->index.'.label') !!}>{{ $s['label'] }}</div></div>@endforeach</div></div>
<div class="pageno">{{ $index + 1 }} / {{ $total }}</div></div>