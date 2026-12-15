<!DOCTYPE html>
<html lang="ru" data-palette="{{ $paletteKey }}" data-theme="{{ $themeKey }}" data-style="{{ $style }}">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
{!! $fontCss !!}
</style>

{{-- Палитры всех тем сразу. Переключение на экране — это смена
     data-theme на <html>, без перерисовки и без запроса к серверу. --}}
<style>
{!! $themeVars !!}
</style>
<style>
    @page {
        size: {{ $width }}mm {{ $height }}mm;
        margin: 0;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }

    html, body {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        font-family: var(--font-body), -apple-system, sans-serif;
        color: var(--ink);
    }

    .slide {
        width: {{ $width }}mm;
        height: {{ $height }}mm;
        page-break-after: always;
        position: relative;
        overflow: hidden;
        background: var(--paper);
        padding: 20mm 24mm 16mm;
        display: flex;
        flex-direction: column;
        /* Шрифт и цвет повторяют то, что задано на body: в просмотрщике
           слайды живут в Shadow DOM, где никакого body нет, и текст без
           своего цвета унаследовал бы цвет страницы приложения */
        font-family: var(--font-body), -apple-system, sans-serif;
        color: var(--ink);
    }
    .slide:last-child { page-break-after: auto; }

    .slide--cover {
        background: var(--cover-bg);
        color: var(--cover-ink);
        justify-content: center;
    }

    /* ---------- типографика ---------- */

    h1 {
        font-family: var(--font-display), sans-serif;
        font-weight: 800;
        font-size: 46pt;
        line-height: 1.06;
        letter-spacing: -0.02em;
        max-width: 84%;
        text-wrap: balance;
    }

    h2 {
        font-family: var(--font-display), sans-serif;
        font-weight: 700;
        font-size: 27pt;
        line-height: 1.12;
        letter-spacing: -0.015em;
        max-width: 82%;
        text-wrap: balance;
    }

    .subheading {
        font-size: 13pt;
        color: var(--muted);
        margin-top: 4mm;
        max-width: 70%;
        line-height: 1.45;
    }

    .slide--cover .subheading { color: color-mix(in srgb, var(--cover-ink) 72%, var(--cover-bg)); }

    /* Авторство на обложке: тише подзаголовка, с отступом */
    .cover-author {
        font-size: 11.5pt;
        margin-top: 10mm;
        letter-spacing: .02em;
        line-height: 1.4;
        color: color-mix(in srgb, var(--cover-ink) 62%, var(--cover-bg));
    }
    .slide--cover-photo .cover-author,
    .slide--cover-bottom .cover-author,
    .slide--cover-center-photo .cover-author {
        color: rgba(255, 255, 255, .8);
        text-shadow: 0 1px 10px rgba(0, 0, 0, .5);
    }

    .head {
        border-bottom: 0.5mm solid var(--rule);
        padding-bottom: 6mm;
        margin-bottom: 9mm;
        flex: none;
        position: relative;
    }

    /* Короткий цветной отрезок поверх линейки — связывает слайды
       между собой, не перетягивая внимание на себя */
    .head::after {
        content: "";
        position: absolute;
        left: 0;
        bottom: -0.5mm;
        width: 16mm;
        height: 0.5mm;
        background: var(--accent);
    }

    /*
       Текст читается сверху вниз, поэтому содержательная часть начинается
       сразу под заголовком, а свободное место остаётся снизу. Слайды с
       одним цельным объектом — цифрами, таймлайном, цитатой — наоборот
       выигрывают от центрирования.
    */
    .body { flex: 1; display: flex; flex-direction: column; justify-content: flex-start; }
    .body--center { justify-content: center; }

    /* ---------- метки и номера ---------- */

    .eyebrow {
        font-family: var(--font-display), sans-serif;
        font-size: 9pt;
        font-weight: 700;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 5mm;
    }
    .slide--cover .eyebrow { color: var(--cover-title); }

    .pageno {
        position: absolute;
        right: 24mm;
        bottom: 9mm;
        font-size: 9pt;
        color: var(--muted);
        font-variant-numeric: tabular-nums;
    }

    .rule-accent {
        width: 22mm;
        height: 1.2mm;
        background: var(--accent);
        border-radius: 1mm;
    }
    /* Линейка декоративна, ей хватает и приглушённого акцента;
       текст рядом — нет, поэтому надзаголовок красим по контрасту */
    .slide--cover .rule-accent { background: var(--cover-accent); }

    /* ---------- bullets ---------- */

    .bullets { display: flex; flex-direction: column; gap: 8mm; padding-top: 2mm; }

    /*
       Высота слайда фиксирована, а число пунктов и длина описаний — нет.
       Четыре пункта с двухстрочными описаниями переливались за нижнее
       поле, и номер страницы ложился на текст. Поэтому плотность списка
       зависит от его длины: чем больше пунктов, тем плотнее.

       Считаем по :has, а не по классу от бэкенда: правило должно
       работать и в редакторе, где пункты добавляют руками.
    */
    .bullets:has(> .bullet:nth-child(4)) { gap: 5mm; }
    .bullets:has(> .bullet:nth-child(5)) { gap: 3.4mm; }

    .bullet { display: flex; gap: 6mm; align-items: flex-start; }

    /* Колонка с заголовком и текстом пункта занимает всю оставшуюся
       ширину. Без этого она сжималась по самому длинному заголовку, а
       max-width у текста (82%) считался от этой узкой колонки: короткий
       пункт переносился через каждые два слова посреди пустого слайда */
    .bullet > :last-child { flex: 1; min-width: 0; }

    .bullet-mark {
        flex: none;
        width: 7mm; height: 7mm;
        border-radius: 50%;
        background: var(--accent-soft);
        color: var(--accent);
        font-family: var(--font-display), sans-serif;
        font-size: 9.5pt;
        font-weight: 700;
        display: flex; align-items: center; justify-content: center;
        margin-top: 0.8mm;
    }

    /* Маркер-точка вместо номера у равноправных пунктов. !important —
       потому что темы и крупный список задают .bullet-mark размеры
       под номер в кружке, и с точкой они спорить не должны */
    .bullet-mark.bullet-mark--dot {
        width: 2.6mm !important;
        height: 2.6mm !important;
        border: 0 !important;
        border-radius: 50%;
        background: var(--accent) !important;
        margin-top: 2.4mm !important;
        margin-left: 2.2mm;
        margin-right: 1mm;
    }
    /* В крупном списке и в узких колонках с картинкой — по строке заголовка */
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-mark--dot { margin-top: 3.1mm !important; }
    /* В карточке — короткая черта над заголовком, а не точка */
    .card .bullet-mark.bullet-mark--dot {
        width: 10mm !important;
        height: 1.1mm !important;
        border-radius: 0.55mm;
        margin: 0 0 5mm !important;
    }

    /* Иконка вместо номера: кружок тот же, содержимое другое */
    .bullet-mark--icon {
        background: transparent;
        color: var(--accent);
        width: 8mm;
        height: 8mm;
        margin-top: 0;
    }

    .step-icon {
        color: var(--accent);
        margin-bottom: 4mm;
    }

    .cell-icon {
        color: var(--accent);
        margin-bottom: 3.5mm;
    }

    .bullet-title {
        font-family: var(--font-display), sans-serif;
        font-size: 13.5pt;
        font-weight: 700;
        margin-bottom: 1.5mm;
    }

    .bullet-text {
        font-size: 12pt;
        line-height: 1.5;
        color: var(--muted);
        max-width: 82%;
    }

    /*
       Список из двух-трёх пунктов на слайде без картинки: мелкий
       кегль оставлял пустой половину слайда. Здесь пунктов мало,
       поэтому их можно сделать крупнее и разнести — слайд заполнен,
       а читается легче. Селектор длинный нарочно: правила тем для
       .bullet-title и .bullets проще, и иначе перебили бы эти.
    */
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) {
        gap: 10mm;
        padding-top: 3mm;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet { gap: 7mm; }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-title {
        font-size: 17pt;
        line-height: 1.25;
        margin-bottom: 2.5mm;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-text {
        font-size: 14pt;
        line-height: 1.45;
        max-width: 92%;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-mark {
        width: 11mm;
        height: 11mm;
        font-size: 13pt;
        margin-top: 0;
    }

    /* ---------- раскладки пунктов (LayoutVariants) ----------

       Тот же заголовок и те же пункты, другая композиция — чтобы
       десять слайдов со списками не выглядели одним слайдом. Классы
       свои (cards, columns…), а не .bullets/.bullet: темы настраивают
       .bullet под строку списка, и в карточке эти правила мешали бы.
       Шрифты заголовка и текста пункта общие (.bullet-title/-text),
       поэтому характер темы сохраняется. */

    /* Карточки сеткой */
    .cards {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6mm;
        padding-top: 1mm;
    }
    .cards--three { grid-template-columns: 1fr 1fr 1fr; }
    .card {
        display: flex;
        flex-direction: column;
        padding: 7mm 7mm 8mm;
        border-radius: 3mm;
        background: var(--accent-soft);
        min-width: 0;
    }
    .card .bullet-mark { margin: 0 0 5mm; }
    .card .bullet-text { max-width: none; }
    /* До четырёх карточек — места хватает: текст крупнее */
    .cards:not(:has(> .card:nth-child(5))) .bullet-title { font-size: 15pt; line-height: 1.25; margin-bottom: 2mm; }
    .cards:not(:has(> .card:nth-child(5))) .bullet-text { font-size: 12.5pt; line-height: 1.45; }

    /* Шесть карточек в два ряда: компактнее */
    .cards:has(> .card:nth-child(5)) { gap: 4.5mm; }
    .cards:has(> .card:nth-child(5)) .card { padding: 5.5mm 6mm 6mm; }
    .cards:has(> .card:nth-child(5)) .bullet-mark { margin-bottom: 3.5mm; }

    /* Карточки, колонки и два столбца — цельный блок: ставим его по
       центру свободного места, а не прижимаем к заголовку, иначе
       под ним остаётся пустая половина слайда */
    .slide--bullets-cards .body,
    .slide--bullets-columns .body,
    .slide--bullets-numbered .body { justify-content: center; padding-bottom: 6mm; }

    /* Колонки в один ряд */
    .columns { display: flex; gap: 0; padding-top: 3mm; }
    .column {
        flex: 1;
        min-width: 0;
        padding: 0 8mm;
        border-left: 0.4mm solid var(--rule);
    }
    .column:first-child { padding-left: 0; border-left: 0; }
    .column:last-child { padding-right: 0; }
    .column-num {
        font-family: var(--font-display), sans-serif;
        font-size: 34pt;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.02em;
        color: var(--accent);
        margin-bottom: 7mm;
        font-variant-numeric: tabular-nums;
    }
    .column .bullet-title { margin-bottom: 2.5mm; }
    .column .bullet-text { max-width: none; }

    /* Две-три колонки — места много: номера и текст крупнее */
    .columns:not(:has(> .column:nth-child(4))) .column-num { font-size: 44pt; margin-bottom: 8mm; }
    .columns:not(:has(> .column:nth-child(4))) .bullet-title { font-size: 16pt; line-height: 1.25; }
    .columns:not(:has(> .column:nth-child(4))) .bullet-text { font-size: 13.5pt; line-height: 1.45; }
    .columns:not(:has(> .column:nth-child(4))) .column { padding: 0 10mm; }
    .columns:not(:has(> .column:nth-child(4))) .column:first-child { padding-left: 0; }
    .columns:not(:has(> .column:nth-child(4))) .column:last-child { padding-right: 0; }

    /* Два столбца с крупными номерами */
    .numbered {
        display: grid;
        grid-template-columns: 1fr 1fr;
        column-gap: 14mm;
        row-gap: 8mm;
        padding-top: 2mm;
    }
    .numbered:has(> :nth-child(5)) { row-gap: 5.5mm; }
    .numbered-item { display: flex; gap: 5mm; align-items: flex-start; min-width: 0; }
    .numbered-item > :last-child { flex: 1; min-width: 0; }
    .numbered-num {
        flex: none;
        width: 11mm;
        font-family: var(--font-display), sans-serif;
        font-size: 26pt;
        font-weight: 800;
        line-height: 0.95;
        color: var(--accent);
        font-variant-numeric: tabular-nums;
    }
    .numbered .bullet-text { max-width: none; }

    /* Главный пункт плашкой слева, остальные — справа */
    .slide--bullets-lead { padding-top: 16mm; padding-bottom: 16mm; }
    .lead { flex: 1; display: flex; gap: 14mm; min-height: 0; }
    .lead-main { flex: 0 0 46%; display: flex; flex-direction: column; gap: 9mm; min-width: 0; }
    .lead-head h2 { max-width: 100%; font-size: 24pt; }
    .lead-head .subheading { max-width: 100%; }
    .lead-card {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        padding: 9mm;
        border-radius: 3mm;
        background: var(--cover-bg);
        color: var(--cover-ink);
    }
    /* Сверху значок пункта или короткая черта, текст снизу —
       плашка не выглядит пустой */
    .lead-card-icon { margin-bottom: auto; color: var(--cover-title); }
    .lead-card-bar {
        margin-bottom: auto;
        width: 14mm;
        height: 1.2mm;
        border-radius: 0.6mm;
        background: var(--cover-title);
    }
    .lead-card-title {
        font-family: var(--font-display), sans-serif;
        font-size: 17pt;
        font-weight: 700;
        line-height: 1.2;
        color: var(--cover-title);
        margin-bottom: 3mm;
    }
    .lead-card-text {
        font-size: 12pt;
        line-height: 1.5;
        color: color-mix(in srgb, var(--cover-ink) 85%, var(--cover-bg));
    }
    .lead-rest {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 8mm;
        padding-bottom: 6mm;
    }
    .lead-rest:has(> :nth-child(4)) { gap: 5mm; }
    .lead-item { display: flex; gap: 5mm; align-items: flex-start; }
    .lead-item > :last-child { flex: 1; min-width: 0; }
    .lead-item .bullet-text { max-width: none; }

    /* ---------- chart: график (Chart::svg) ----------

       Холст графика растягивается на всё место под заголовком и
       вписывается в него с сохранением пропорций. Цвета — из гаммы:
       первый ряд — акцент, второй — цвет обложки, третий — светлый
       акцент. Доли кольца — те же цвета и их светлые оттенки. */

    .chart-body { min-height: 0; gap: 3mm; }
    .chart-wrap { flex: 1; min-height: 0; display: flex; }
    .chart-wrap svg { width: 100%; height: 100%; overflow: visible; }

    .chart-meta {
        flex: none;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 8mm;
        font-size: 10pt;
        color: var(--muted);
    }
    .chart-legend-row { display: flex; gap: 7mm; flex-wrap: wrap; }
    .chart-legend-item { display: inline-flex; align-items: center; gap: 2.2mm; color: var(--ink); font-weight: 600; }
    .chart-swatch { width: 3.4mm; height: 3.4mm; border-radius: 0.8mm; display: inline-block; }

    .chart-source { flex: none; font-size: 8.5pt; color: var(--muted); }
    .chart-empty { font-size: 13pt; color: var(--muted); }

    .chart text { font-family: var(--font-body), sans-serif; fill: var(--muted); }
    .chart .chart-value { font-family: var(--font-display), sans-serif; font-weight: 700; fill: var(--ink); }
    .chart .chart-label, .chart .chart-legend { fill: var(--ink); }
    .chart .chart-share { font-family: var(--font-display), sans-serif; font-weight: 800; fill: var(--ink); }
    .chart .chart-tick, .chart .chart-muted { fill: var(--muted); }

    .chart-grid { stroke: var(--rule); stroke-width: 0.25; }
    .chart-axis { stroke: var(--muted); stroke-width: 0.35; opacity: .6; }
    .chart-bar { rx: 0.8px; }
    .chart .chart-line { fill: none; stroke-width: 1.1; stroke-linejoin: round; stroke-linecap: round; }
    .chart-dot { stroke: var(--paper); stroke-width: 0.7; }
    .chart-area { fill: var(--accent); opacity: .1; }
    .chart-slice { stroke: var(--paper); stroke-width: 0.8; }
    .chart-slice[fill="none"] { stroke-width: 18; }

    .chart-s0, .chart-swatch--s0 { fill: var(--accent); stroke: var(--accent); background: var(--accent); }
    .chart-s1, .chart-swatch--s1 { fill: var(--cover-bg); stroke: var(--cover-bg); background: var(--cover-bg); }
    .chart-s2, .chart-swatch--s2 {
        fill: color-mix(in srgb, var(--accent) 45%, var(--paper));
        stroke: color-mix(in srgb, var(--accent) 45%, var(--paper));
        background: color-mix(in srgb, var(--accent) 45%, var(--paper));
    }
    .chart-bar.chart-s0, .chart-bar.chart-s1, .chart-bar.chart-s2 { stroke: none; }
    .chart-dot.chart-s0, .chart-dot.chart-s1, .chart-dot.chart-s2 { stroke: var(--paper); }

    .chart-p0 { fill: var(--accent); }
    .chart-p1 { fill: var(--cover-bg); }
    .chart-p2 { fill: color-mix(in srgb, var(--accent) 55%, var(--paper)); }
    .chart-p3 { fill: color-mix(in srgb, var(--cover-bg) 50%, var(--paper)); }
    .chart-p4 { fill: color-mix(in srgb, var(--accent) 25%, var(--paper)); }
    .chart-p5 { fill: var(--muted); }
    circle.chart-slice { stroke: var(--accent); }

    /* ---------- stats ---------- */

    .stats { display: flex; gap: 8mm; }

    .stat {
        flex: 1;
        border-top: 1mm solid var(--accent);
        padding-top: 6mm;
    }

    .stat-value {
        font-family: var(--font-display), sans-serif;
        font-size: 38pt;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
    }

    .stat-label {
        font-size: 11.5pt;
        color: var(--muted);
        margin-top: 3mm;
        line-height: 1.4;
    }

    /* ---------- timeline ---------- */

    .timeline {
        display: flex;
        position: relative;
        padding: 14mm 0 6mm;
        align-items: flex-start;
    }

    /* Основная линия — в цвете акцента, приглушённая */
    .timeline::before {
        content: "";
        position: absolute;
        top: 15.8mm;
        left: 5%;
        right: 5%;
        height: 0.5mm;
        background: var(--accent);
        opacity: .22;
    }

    .tl-item {
        flex: 1;
        text-align: center;
        position: relative;
        padding: 0 4mm;
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .tl-dot {
        width: 5mm;
        height: 5mm;
        border-radius: 50%;
        background: var(--accent);
        flex: none;
        box-shadow: 0 0 0 2mm var(--paper);
    }

    /* Ножка от точки к году — связывает линию с подписью */
    .tl-stem {
        width: 0.5mm;
        height: 9mm;
        background: var(--accent);
        opacity: .3;
        margin-bottom: 5mm;
    }

    .tl-value {
        font-family: var(--font-display), sans-serif;
        font-size: 26pt;
        font-weight: 800;
        line-height: 1;
        letter-spacing: -0.02em;
        font-variant-numeric: tabular-nums;
    }

    .tl-label {
        font-size: 11.5pt;
        color: var(--muted);
        margin-top: 4mm;
        line-height: 1.45;
        max-width: 46mm;
    }

    /* ---------- comparison ---------- */

    .compare { display: flex; gap: 10mm; align-items: stretch; }

    /* Минимальная высота не даёт коротким текстам выглядеть обрубками */
    .compare-col {
        flex: 1;
        min-height: 52mm;
        padding: 10mm;
        border-radius: 3mm;
        background: var(--accent-soft);
        display: flex;
        flex-direction: column;
    }
    .compare-col + .compare-col {
        background: var(--cover-bg);
        color: var(--cover-ink);
    }

    .compare-title {
        font-family: var(--font-display), sans-serif;
        font-size: 13pt;
        font-weight: 700;
        margin-bottom: 4mm;
        /* Мелкий текст красим только в accent_ink: чистый accent у ярких
           гамм даёт около 3:1 к бумаге — годится для крупного и для
           линий, но не для подписи в 13 пунктов */
        color: var(--accent-ink, var(--accent));
    }
    .compare-col + .compare-col .compare-title { color: var(--cover-title); }

    .compare-text { font-size: 12pt; line-height: 1.5; }
    .compare-col .compare-text { color: var(--ink); }
    .compare-col + .compare-col .compare-text { color: color-mix(in srgb, var(--cover-ink) 85%, var(--cover-bg)); }


    /* ---------- process: этапы со стрелками ---------- */

    .process { display: flex; align-items: stretch; gap: 0; }

    .step {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 9mm 7mm;
        background: var(--accent-soft);
        border-radius: 2.5mm;
        position: relative;
    }

    /* Стрелка между этапами — треугольник из границ, без картинок */
    .step + .step { margin-left: 7mm; }

    .step + .step::before {
        content: "";
        position: absolute;
        left: -5.6mm;
        top: 50%;
        transform: translateY(-50%);
        width: 0;
        height: 0;
        border-top: 2.4mm solid transparent;
        border-bottom: 2.4mm solid transparent;
        border-left: 3.2mm solid var(--accent);
        opacity: .5;
    }

    .step-num {
        font-family: var(--font-display), sans-serif;
        font-size: 10pt;
        font-weight: 700;
        color: var(--accent);
        letter-spacing: .1em;
        margin-bottom: 4mm;
        font-variant-numeric: tabular-nums;
    }

    .step-title {
        font-family: var(--font-display), sans-serif;
        font-size: 13pt;
        font-weight: 700;
        margin-bottom: 3mm;
    }

    .step-text { font-size: 11pt; line-height: 1.45; color: var(--muted); }

    /* ---------- matrix: четыре поля по двум осям ---------- */

    .matrix {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 6mm;
    }

    .cell {
        padding: 9mm;
        border-radius: 2.5mm;
        border: 0.4mm solid var(--rule);
        display: flex;
        flex-direction: column;
        min-height: 40mm;
    }

    /* По диагонали заливаем — сетка читается как матрица, а не как список */
    .cell:nth-child(1), .cell:nth-child(4) {
        background: var(--accent-soft);
        border-color: transparent;
    }

    .cell-title {
        font-family: var(--font-display), sans-serif;
        font-size: 12.5pt;
        font-weight: 700;
        margin-bottom: 3mm;
    }
    .cell:nth-child(1) .cell-title, .cell:nth-child(4) .cell-title {
        color: var(--accent-ink, var(--accent));
    }

    .cell-text { font-size: 11pt; line-height: 1.45; color: var(--muted); }

    /* ---------- bignumber: одно число во весь слайд ---------- */

    .bignum {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }

    .bignum-value {
        font-family: var(--font-display), sans-serif;
        font-size: 120pt;
        font-weight: 800;
        line-height: .88;
        letter-spacing: -.045em;
        color: var(--accent);
        font-variant-numeric: tabular-nums;
    }

    /* Длинные значения — ступенью мельче (класс ставит шаблон по длине).
       Двойной класс перебивает кегль из файла темы. При переносе строки
       не должны наезжать друг на друга, поэтому интерлиньяж нормальный */
    .bignum-value.bignum-value--md { font-size: 84pt; line-height: .95; }
    .bignum-value.bignum-value--sm { font-size: 54pt; line-height: 1; letter-spacing: -.03em; }
    .bignum-value.bignum-value--xs { font-size: 40pt; line-height: 1.05; letter-spacing: -.02em; }

    .bignum-label {
        font-family: var(--font-display), sans-serif;
        font-size: 19pt;
        font-weight: 700;
        margin-top: 6mm;
        max-width: 70%;
    }

    .bignum-note {
        font-size: 12.5pt;
        line-height: 1.5;
        color: var(--muted);
        margin-top: 4mm;
        max-width: 62%;
    }

    /* ---------- фоновый мотив ---------- */

    /* ---------- иллюстрации ---------- */

    /* Селекторы с .slide.slide--…: темы задают .slide свои поля, и при
       равной специфичности они, подключённые позже, перебивали бы
       отступ под картинку.

       Все размеры здесь — в миллиметрах от ширины слайда, а не в
       процентах: процент у padding считается от ширины родителя, а
       на сайте родитель слайда — окно просмотра или крошечная
       миниатюра. Из-за этого текст на экране заезжал под картинку,
       а миниатюра выглядела не так, как слайд. */

    /*
       Картинка на половину слайда, но не в край: с полями сверху,
       снизу и снаружи, со скруглением — как фотография, положенная
       на слайд. Текст на другой половине, с просветом до картинки.
    */
    .slide-image {
        position: absolute;
        margin: 0;
        overflow: hidden;
    }
    .slide-image img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .slide-image-note {
        position: absolute;
        right: 3mm;
        bottom: 3mm;
        padding: 0.8mm 2.2mm;
        border-radius: 1mm;
        background: rgba(0, 0, 0, .45);
        color: rgba(255, 255, 255, .85);
        font-size: 6.5pt;
        letter-spacing: .02em;
    }

    /* Положение и размер рамки задаются на самой картинке — по её
       пропорциям, чтобы ничего не обрезать (DeckRenderer::imageBox).
       Здесь — запасной вариант, если пропорции неизвестны */
    /* Картинка фоном на обычном слайде: на весь слайд под текстом, как
       есть — без затемнения и подложки. Часто это свой фон человека
       (фирменный шаблон), и искажать его нельзя */
    .slide.slide--image-background { isolation: isolate; }
    .slide.slide--image-background .slide-image { inset: 0; z-index: -1; }

    .slide.slide--image-right .slide-image,
    .slide.slide--image-left .slide-image {
        top: 12mm;
        bottom: 12mm;
        width: {{ $width / 2 - 12 }}mm;
        border-radius: 4mm;
    }
    .slide.slide--image-right .slide-image { left: {{ $width / 2 }}mm; }
    .slide.slide--image-left .slide-image { left: 12mm; }

    /* Текстовая колонка: от края слайда до картинки с просветом 14 мм */
    .slide.slide--image-right { padding-right: {{ $width / 2 + 14 }}mm; }
    .slide.slide--image-left { padding-left: {{ $width / 2 + 14 }}mm; }

    /* В половине слайда заголовку и подзаголовку нужна вся ширина колонки */
    .slide.slide--image-right h2, .slide.slide--image-left h2,
    .slide.slide--image-right .subheading, .slide.slide--image-left .subheading { max-width: 100%; }
    .slide.slide--image-right h2, .slide.slide--image-left h2 { font-size: 22pt; overflow-wrap: break-word; }

    /* Номер страницы — в текстовой колонке, а не поверх картинки */
    .slide.slide--image-right .pageno { right: {{ $width / 2 + 14 }}mm; }

    /* Фоновый мотив и украшения не спорят с картинкой */
    .slide.slide--image-right::before, .slide.slide--image-right::after,
    .slide.slide--image-left::before, .slide.slide--image-left::after { display: none; }

    /* Пункты в узкой колонке: плотнее и мельче */
    .slide.slide--image-right .bullets, .slide.slide--image-left .bullets { gap: 5mm; }
    .slide.slide--image-right .bullet, .slide.slide--image-left .bullet { min-width: 0; }
    .slide.slide--image-right .bignum-value, .slide.slide--image-left .bignum-value { font-size: 64pt; }
    .slide.slide--image-right .bignum-value.bignum-value--md, .slide.slide--image-left .bignum-value.bignum-value--md { font-size: 46pt; }
    .slide.slide--image-right .bignum-value.bignum-value--sm, .slide.slide--image-left .bignum-value.bignum-value--sm { font-size: 34pt; }
    .slide.slide--image-right .bignum-value.bignum-value--xs, .slide.slide--image-left .bignum-value.bignum-value--xs { font-size: 26pt; }
    .slide.slide--image-right .quote-text, .slide.slide--image-left .quote-text { font-size: 17pt; max-width: 100%; }

    /*
       Обложка с фото: картинка во весь слайд, затемнение слева, где
       название. Белый текст поверх тёмного градиента читается при любой
       картинке и любой гамме.
    */
    .slide.slide--cover-photo { color: #fff; }
    .slide.slide--cover-photo .slide-image { inset: 0; width: 100%; border-radius: 0; }
    .slide.slide--cover-photo .slide-image::after {
        content: "";
        position: absolute;
        inset: 0;
        /* Плотно на всю ширину заголовка (до 62%) и только потом светлеет:
           раньше к середине названия затемнение было уже слабым, и пёстрый
           фон проступал сквозь буквы */
        background: linear-gradient(90deg, rgba(10, 12, 16, .88) 0%, rgba(10, 12, 16, .8) 45%, rgba(10, 12, 16, .45) 66%, rgba(10, 12, 16, .06) 88%);
    }
    .slide.slide--cover-photo .slide-image-note { z-index: 1; }
    .slide.slide--cover-photo > :not(.slide-image) { position: relative; z-index: 1; }
    /* Мягкая тень — страховка, если светлый кусок фото всё же под буквами */
    .slide.slide--cover-photo h1 { max-width: 62%; color: #fff; text-shadow: 0 2px 18px rgba(0, 0, 0, .45); }
    .slide.slide--cover-photo .subheading { max-width: 55%; color: rgba(255, 255, 255, .86); text-shadow: 0 1px 10px rgba(0, 0, 0, .5); }

    /*
       Обложка пополам: название на цветной подложке слева, фото
       справа в край. Фото кадрируем со смещением вправо: картинки
       обложки рисуются с героем справа, под название слева.
    */
    .slide.slide--cover-split { padding-right: {{ $width * 0.46 + 14 }}mm; }
    .slide.slide--cover-split .slide-image {
        top: 0; bottom: 0; right: 0; left: auto;
        width: {{ $width * 0.46 }}mm;
        height: 100%;
        border-radius: 0;
    }
    .slide.slide--cover-split .slide-image img { object-position: 88% 50%; }
    .slide.slide--cover-split h1 { max-width: 100%; font-size: 36pt; overflow-wrap: break-word; }
    .slide.slide--cover-split .subheading { max-width: 100%; }
    .slide.slide--cover-split h1 { color: var(--cover-ink); }
    .slide.slide--cover-split .slide-image-note { z-index: 1; }

    /*
       Обложка-плакат: фото во весь слайд, название внизу на затемнении
       снизу вверх — сюжет картинки остаётся открытым сверху.
    */
    .slide.slide--cover-bottom { color: #fff; justify-content: flex-end; padding-bottom: 20mm; }
    .slide.slide--cover-bottom .slide-image { inset: 0; width: 100%; height: 100%; border-radius: 0; }
    .slide.slide--cover-bottom .slide-image::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(0deg, rgba(10, 12, 16, .9) 0%, rgba(10, 12, 16, .72) 30%, rgba(10, 12, 16, .25) 58%, rgba(10, 12, 16, 0) 78%);
    }
    .slide.slide--cover-bottom .slide-image-note { z-index: 1; top: 3mm; bottom: auto; }
    .slide.slide--cover-bottom > :not(.slide-image) { position: relative; z-index: 1; }
    .slide.slide--cover-bottom h1 { max-width: 86%; color: #fff; text-shadow: 0 2px 18px rgba(0, 0, 0, .45); }
    .slide.slide--cover-bottom .subheading { max-width: 70%; color: rgba(255, 255, 255, .86); text-shadow: 0 1px 10px rgba(0, 0, 0, .5); }

    /* Черта над названием — только у классической обложки (фото с
       названием слева и обложки без фото слева); в остальных её нет */
    .slide.slide--cover-split .rule-accent,
    .slide.slide--cover-bottom .rule-accent,
    .slide.slide--cover-center .rule-accent { display: none; }

    /*
       Обложка-плакат по центру: фото во весь слайд, затемнено целиком
       и плотнее к краям, название по центру белым. Затемнение сильное —
       текст ложится и на сюжет картинки, и он не должен проступать
       сквозь буквы.
    */
    .slide.slide--cover-center-photo { color: #fff; }
    .slide.slide--cover-center-photo .slide-image { inset: 0; width: 100%; height: 100%; border-radius: 0; }
    .slide.slide--cover-center-photo .slide-image::after {
        content: "";
        position: absolute;
        inset: 0;
        background:
            radial-gradient(ellipse 70% 65% at 50% 50%, rgba(10, 12, 16, .62) 0%, rgba(10, 12, 16, .78) 100%);
    }
    .slide.slide--cover-center-photo .slide-image-note { z-index: 1; }
    .slide.slide--cover-center-photo > :not(.slide-image) { position: relative; z-index: 1; }
    .slide.slide--cover-center-photo h1 { color: #fff; text-shadow: 0 2px 18px rgba(0, 0, 0, .45); }
    .slide.slide--cover-center-photo .subheading { color: rgba(255, 255, 255, .88); text-shadow: 0 1px 10px rgba(0, 0, 0, .5); }

    /* Черта под заголовками слайдов — тоже прячем, но место под ней
       оставляем: в темах она задаёт отступ от заголовка до текста */
    .slide.slide--no-rule .head::after { opacity: 0; }
    .slide.slide--no-rule .head { border-bottom-color: transparent; }

    /* Обложка без картинки, название по центру */
    .slide.slide--cover-center { text-align: center; align-items: center; }
    .slide.slide--cover-center .cover-text { display: flex; flex-direction: column; align-items: center; }
    .slide.slide--cover-center h1 { max-width: 88%; }
    .slide.slide--cover-center .subheading { max-width: 72%; }

    /*
       Итог списком: фон как у обложки (тёмный), слева вывод крупно,
       справа — тезисы с крупными номерами и тонкими линиями, колонки
       разделены вертикальной линией. От первого вида итога отличается
       подачей текста, а не цветом.
       Поля слайда у этой раскладки свои, поэтому .slide.slide--… —
       иначе поля темы перебили бы ноль.
    */
    .slide.slide--closing-split {
        padding: 0;
        flex-direction: row;
        background: var(--cover-bg);
        color: var(--cover-ink);
    }
    .closing-panel {
        flex: 0 0 44%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 20mm 14mm 20mm 24mm;
        border-right: 0.35mm solid color-mix(in srgb, var(--cover-ink) 22%, var(--cover-bg));
        margin: 18mm 0;
    }
    .closing-panel .eyebrow { color: var(--cover-title); }
    .closing-panel h1 { font-size: 30pt; max-width: 100%; color: var(--cover-ink); }
    .closing-panel .subheading {
        max-width: 100%;
        font-size: 13pt;
        margin-top: 6mm;
        color: color-mix(in srgb, var(--cover-ink) 72%, var(--cover-bg));
    }
    .closing-points {
        flex: 1;
        min-width: 0;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 18mm 22mm 18mm 16mm;
    }
    .closing-point {
        display: flex;
        gap: 6mm;
        align-items: flex-start;
        padding: 6mm 0;
        border-top: 0.35mm solid color-mix(in srgb, var(--cover-ink) 18%, var(--cover-bg));
    }
    .closing-point:first-child { border-top: 0; padding-top: 0; }
    .closing-point > :last-child { flex: 1; min-width: 0; }
    .closing-point .bullet-title { font-size: 14.5pt; margin-bottom: 2mm; color: var(--cover-ink); }
    .closing-point .bullet-text {
        max-width: none;
        font-size: 12.5pt;
        line-height: 1.45;
        color: color-mix(in srgb, var(--cover-ink) 72%, var(--cover-bg));
    }
    .closing-num {
        flex: none;
        width: 14mm;
        font-family: var(--font-display), sans-serif;
        font-size: 24pt;
        font-weight: 800;
        line-height: 1;
        color: var(--cover-title);
        font-variant-numeric: tabular-nums;
    }

    /* ---------- декоративная геометрия обложки ---------- */

    /* Дуга в углу: намёк на объём, который не спорит с текстом */
    .slide--bare::after,
    .slide--bare::before { display: none; }

    .slide--cover::after {
        content: "";
        position: absolute;
        right: -30mm;
        bottom: -46mm;
        width: 130mm;
        height: 130mm;
        border-radius: 50%;
        border: 1mm solid var(--cover-accent);
        opacity: .16;
    }

    .slide--cover::before {
        content: "";
        position: absolute;
        right: 14mm;
        bottom: 22mm;
        width: 34mm;
        height: 34mm;
        border-radius: 50%;
        background: var(--cover-accent);
        opacity: .1;
    }

    /* ---------- text: заголовок и абзац по центру ---------- */

    .slide--text { justify-content: center; }
    .text-slide {
        flex: 1; display: flex; flex-direction: column;
        align-items: center; justify-content: center; text-align: center;
        padding: 0 8%;
    }
    .text-slide h2 { max-width: 100%; }
    /* Заголовок по центру: без линейки во всю ширину, черта темы — под ним
       по центру, обычным блоком (её размер и цвет задаёт тема) */
    .text-slide .head { border-bottom: 0; padding-bottom: 0; margin-bottom: 7mm; }
    .text-slide .head::after { position: static; display: block; margin: 7mm auto 0; }
    .text-body {
        font-size: 15pt; line-height: 1.55; color: var(--ink);
        max-width: 100%; white-space: pre-line; text-wrap: pretty;
    }
    .text-body--long { font-size: 13pt; }
    .slide.slide--image-right .text-slide, .slide.slide--image-left .text-slide { padding: 0; }
    .slide.slide--image-right .text-body, .slide.slide--image-left .text-body { font-size: 13pt; }
    .slide.slide--image-right .text-body--long, .slide.slide--image-left .text-body--long { font-size: 11.5pt; }

    /* ---------- quote ---------- */


    .quote-mark {
        font-family: Georgia, serif;
        font-size: 80pt;
        line-height: 0.6;
        color: var(--accent);
        opacity: .28;
        margin-bottom: 2mm;
    }

    .quote-text {
        font-family: var(--font-display), sans-serif;
        font-size: 22pt;
        font-weight: 500;
        line-height: 1.32;
        letter-spacing: -0.01em;
        max-width: 84%;
    }

    .quote-author {
        font-size: 12pt;
        color: var(--muted);
        margin-top: 7mm;
    }

    /* ---------- источники ---------- */

    .sources {
        list-style: none;
        display: grid;
        gap: 4.5mm;
        max-width: 84%;
    }
    /* Больше пяти в один столбец не влезают по высоте */
    .sources--two {
        grid-template-columns: 1fr 1fr;
        column-gap: 12mm;
        max-width: 100%;
    }
    .source { display: flex; gap: 4mm; align-items: baseline; min-width: 0; }
    .source-mark {
        flex: none;
        width: 6mm;
        font-family: var(--font-display), sans-serif;
        font-weight: 700;
        font-size: 11pt;
        color: var(--accent);
        font-variant-numeric: tabular-nums;
    }
    .source-body { min-width: 0; }
    .source-title {
        font-size: 12.5pt;
        line-height: 1.3;
        font-weight: 600;
        color: var(--ink);
        text-decoration: underline;
        text-decoration-color: color-mix(in srgb, var(--accent) 55%, transparent);
        text-underline-offset: 0.6mm;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    .source-host { font-size: 9.5pt; color: var(--muted); margin-top: 1mm; }
    /* ---------- пробная версия ---------- */

    /* Водяной знак — слой поверх всего слайда, клики проходят насквозь.
       Текст повторяется по диагонали, поэтому его не закрыть кадрированием.
       Селектор с запасом по весу: обложка с фото ставит своим детям
       position: relative, и знак съехал бы в поток */
    .slide.slide > .watermark.watermark {
        position: absolute;
        inset: 0;
        z-index: 50;
        pointer-events: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='360' height='200'%3E%3Ctext x='180' y='110' text-anchor='middle' transform='rotate(-24 180 100)' font-family='Arial, sans-serif' font-size='22' font-weight='700' fill='%23808080' fill-opacity='0.28'%3Eslaidusha.ru · пробная версия%3C/text%3E%3C/svg%3E");
        background-repeat: repeat;
        background-size: 92mm auto;
    }
    .slide:has(> .watermark), .slide:has(> .watermark) * {
        -webkit-user-select: none;
        user-select: none;
    }
</style>

{{-- Характер шаблона: типографика, композиция, форма элементов.
     Подключаем все наборы сразу, каждый под своим data-style — тогда
     смена темы на экране меняет и цвета, и типографику, не трогая сервер. --}}
@foreach ($styles as $styleKey)
<style>
{{-- :where() не добавляет веса селекторам внутри, поэтому правила
     шаблона спорят с базовой вёрсткой ровно так же, как раньше.
     Без него .compare-col из шаблона перебивал .compare-col + .compare-col
     из базы — и вторая колонка теряла тёмный фон. --}}
:where([data-style="{{ $styleKey }}"]) {
@include('deck.styles.'.$styleKey)
}
</style>
@endforeach

{{-- Экранный просмотр собирается на стороне приложения: слайды
     переносятся в Shadow DOM страницы, а лента миниатюр, стрелки и
     полный экран — обычный интерфейс. Здесь остаётся только вёрстка. --}}
</head>
<body>
{{-- Черта под заголовками вторит черте над названием на обложке.
     У обложек без черты (пополам, внизу, по центру) убираем и её —
     иначе слайды спорят с обложкой по оформлению. --}}
@php($first = $slides[0] ?? null)
@php($noRule = is_array($first) && ($first['layout'] ?? null) === 'title' && in_array(\App\Services\Deck\LayoutVariants::cover($first, filled($first['image']['src'] ?? null)), ['split', 'bottom', 'center'], true))
<div class="deck" data-palette="{{ $paletteKey }}" data-theme="{{ $themeKey }}" data-style="{{ $style }}">
@foreach ($slides as $i => $slide)
    {{-- Своя разметка слайда у дизайн-системы (styles/<стиль>/slides/),
         иначе общая. Правила для своей разметки — styles/README.md --}}
    @php($slideHtml = view()->first(
        ['deck.styles.'.$style.'.slides.'.$slide['layout'], 'deck.slides.'.$slide['layout'], 'deck.slides.bullets'],
        ['slide' => $slide, 'index' => $i, 'total' => count($slides), 'deckTitle' => $title, 'edit' => $fieldFor($slide), 'item' => $item, 'editable' => $editable]
    )->render())
    @if ($editable)
        {{-- data-list — какой список на слайде пополняет кнопка «+» --}}
        @php($slideHtml = preg_replace('/<div class="slide\b/', '<div data-n="'.(int) ($slide['_n'] ?? $i).'" data-list="'.\App\Services\Deck\DeckRenderer::listOf((string) $slide['layout']).'" data-max="'.\App\Services\Deck\DeckRenderer::listMax((string) $slide['layout']).'" data-can-image="'.(in_array($slide['layout'], ['bullets', 'quote', 'bignumber', 'title', 'text'], true) && blank($slide['image']['src'] ?? null) ? '1' : '').'" class="slide', $slideHtml, 1) ?? $slideHtml)
    @endif
    {{-- Общие элементы дизайн-системы на каждом слайде (боковая колонка,
         номер раздела): styles/<стиль>/partials/slide-extra.blade.php.
         Кладём последним ребёнком слайда, как и водяной знак --}}
    @if (view()->exists('deck.styles.'.$style.'.partials.slide-extra'))
        @php($slideHtml = \Illuminate\Support\Str::replaceLast('</div>', view('deck.styles.'.$style.'.partials.slide-extra', ['slide' => $slide, 'index' => $i, 'total' => count($slides), 'html' => $slideHtml])->render().'</div>', $slideHtml))
    @endif
    {{-- Свой цвет фона слайда: цвета текста подстраиваются под него --}}
    @php($slideHtml = \App\Services\Deck\DeckRenderer::withBackground($slideHtml, $slide['background'] ?? null))
    {{-- Размер текста, заданный человеком --}}
    @php($slideHtml = \App\Services\Deck\DeckRenderer::withSizes($slideHtml))
    @if ($noRule)
        @php($slideHtml = preg_replace('/class="slide\b/', 'class="slide slide--no-rule', $slideHtml, 1) ?? $slideHtml)
    @endif
    {{-- Знак кладём последним ребёнком слайда, перед его закрывающим
         тегом: так он переезжает вместе со слайдом в просмотрщик --}}
    {!! $locked ? \Illuminate\Support\Str::replaceLast('</div>', '<div class="watermark" aria-hidden="true"></div></div>', $slideHtml) : $slideHtml !!}
@endforeach
</div>
</body>
</html>
