@use(App\Services\Deck\LayoutVariants)

{{-- Обложка без украшений: заголовок и без того занимает её целиком,
     а узор и круги начинали спорить с длинным названием.
     Класс slide--bare гасит декоративные ::before и ::after. --}}
{{-- Шаблон «без фото» прячет картинку обложки, даже если она нарисована --}}
@php($image = filled($slide['image']['src'] ?? null) && ! LayoutVariants::hidesCoverPhoto($slide) ? $slide['image'] : null)

{{-- Раскладка обложки (LayoutVariants::cover):
     с картинкой — photo (фото во весь слайд, затемнение слева, под
     названием), split (пополам: название на цветной подложке, фото
     справа в край), bottom (фото во весь слайд, название внизу),
     center (фото сильно затемнено, название по центру);
     без картинки — plain (название слева) или center (по центру).
     Старые презентации без поля variant выглядят как раньше. --}}
@php($variant = LayoutVariants::cover($slide, (bool) $image))

{{-- slide--cover-art — обложка без фото: у дизайн-систем на ней фоновая иллюстрация (DeckArt) --}}
<div @class([
    'slide', 'slide--cover', 'slide--bare',
    'slide--cover-photo' => $image && $variant === 'photo',
    'slide--cover-split' => $image && $variant === 'split',
    'slide--cover-bottom' => $image && $variant === 'bottom',
    'slide--cover-center' => $variant === 'center',
    'slide--cover-center-photo' => $image && $variant === 'center',
    'slide--cover-art' => ! $image,
])>
    @if ($image)
        @include('deck.partials.image', ['image' => $image])
    @endif
    <div class="cover-text">
        <div class="rule-accent" style="margin-bottom: 12mm;"></div>
        <h1{!! $edit('heading') !!}>{{ $slide['heading'] }}</h1>
        {{-- В редакторе пустые строки тоже видны — подсказкой: иначе
             их не добавить, нажав на слайд --}}
        @if (filled($slide['subheading'] ?? null) || $editable)
            <p class="subheading" data-placeholder="Подзаголовок"{!! $edit('subheading', 'font-size: 15pt; margin-top: 7mm;') !!}>{{ $slide['subheading'] ?? '' }}</p>
        @endif
        {{-- Авторство: кто выступает, класс или должность, дата. Только
             если его указали (полем в редакторе или просьбой к ИИ) —
             пустой подсказкой на обложке не маячит --}}
        @if (filled($slide['author'] ?? null))
            <p class="cover-author"{!! $edit('author') !!}>{{ $slide['author'] }}</p>
        @endif
    </div>
</div>
