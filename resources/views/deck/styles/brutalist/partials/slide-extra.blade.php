{{-- Декоративная фигура стиля на каждом слайде, кроме слайдов с картинкой:
     там она легла бы на фото. Не редактируется, в печати есть --}}
@unless (filled($slide['image']['src'] ?? null) && in_array($slide['layout'], ['bullets', 'quote', 'bignumber', 'text', 'title'], true))
    <span class="ds-ornament ds-ornament--brutalist" aria-hidden="true"></span>
@endunless
