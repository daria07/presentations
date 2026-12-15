{{-- Общая композиция «Этапы» дизайн-систем: разметка одна,
     вид задаёт CSS стиля (.ds-*). Подключается из styles/<стиль>/slides/process.blade.php
     с $design — именем стиля. Корень начинается с class="slide — так сервер
     находит его, чтобы пометить слайд для правки на месте --}}
@use(App\Services\Deck\Icons)
@php($marker = $slide['marker'] ?? null)
<div class="slide ds-process ds-process--{{ $design }}" data-design="{{ $design }}">
<div class="head"><h2{!! $edit('heading') !!}>{{ $slide['heading'] }}</h2>@if (filled($slide['subheading'] ?? null))<p class="subheading"{!! $edit('subheading') !!}>{{ $slide['subheading'] }}</p>@endif</div>
<div class="body body--center"><div class="ds-process-grid">@foreach (array_slice($slide['bullets'] ?? [], 0, 6) as $n => $b)<div class="ds-process-card"{!! $item('bullets', $loop->index) !!}><div class="ds-process-num">{{ str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) }}</div>@php($hasIcon = Icons::has($b['icon'] ?? null))@if ($hasIcon && $marker !== 'none')<div class="ds-process-icon">{!! Icons::svg($b['icon'], '6mm') !!}</div>@endif<div class="ds-process-title"{!! $edit('bullets.'.$loop->index.'.title') !!}>{{ $b['title'] }}</div><div class="ds-process-text"{!! $edit('bullets.'.$loop->index.'.text') !!}>{{ $b['text'] }}</div></div>@endforeach</div></div>
<div class="pageno">{{ $index + 1 }} / {{ $total }}</div></div>