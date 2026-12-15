{{-- «Премиум»: боковая колонка с номером раздела на каждом слайде, как у
     своих композиций пунктов и цифр. Номер в углу (.pageno) там, где есть
     колонка, прячет стиль.

     Не нужна на обложке и итоге — у них своя композиция и свой номер —
     и там, где колонка уже есть. На слайде с фото во весь фон колонке
     места нет. Картинка в данных бывает и у слайда, который её не
     показывает (сменили тип со «пунктов» на «этапы») — такую не считаем. --}}
@php($side = in_array($slide['layout'], ['bullets', 'quote', 'bignumber', 'text'], true) && filled($slide['image']['src'] ?? null)
    ? ($slide['image']['side'] ?? 'right')
    : null)
@unless (in_array($slide['layout'], ['title', 'closing'], true) || $side === 'background' || str_contains($html, 'class="lux-rail"'))
    <aside class="lux-rail lux-rail--auto" aria-hidden="true"><span>Раздел</span><strong>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</strong><i></i></aside>
@endunless
