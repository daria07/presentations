{{-- Luxury Editorial: журнальная типографика, благородные материалы, сдержанные акценты.
     Сохраняет базовую геометрию и data-edit разметку; пользовательские размеры
     текста и фон слайда не переопределяются. --}}

.slide {
    padding: 19mm 22mm 15mm;
    background-image: linear-gradient(135deg, rgba(194,167,125,.035), transparent 42%);
}

h1 {
    font-family: var(--font-display), Georgia, serif;
    font-size: 49pt;
    font-weight: 500;
    line-height: 1.02;
    letter-spacing: -.035em;
    max-width: 88%;
}

h2 {
    font-family: var(--font-display), Georgia, serif;
    font-size: 29pt;
    font-weight: 500;
    line-height: 1.12;
    letter-spacing: -.025em;
    max-width: 92%;
}

.eyebrow {
    color: var(--accent-ink);
    font-size: 8.5pt;
    font-weight: 700;
    letter-spacing: .2em;
    text-transform: uppercase;
}

.subheading {
    color: var(--muted);
    font-size: 13pt;
    line-height: 1.42;
    letter-spacing: .005em;
}

.head {
    border: 0;
    padding-bottom: 0;
    margin-bottom: 0;
}

.head::after {
    content: "";
    position: static;
    display: block;
    width: 23mm;
    height: .28mm;
    margin: 4.5mm 0 8.5mm;
    background: var(--accent);
}

.rule-accent {
    width: 23mm;
    height: .28mm;
    border-radius: 0;
}

.bullets { gap: 4.6mm; }
.bullet { gap: 4.2mm; }
.bullet-mark {
    width: 8mm;
    height: 8mm;
    flex: 0 0 8mm;
    border: .25mm solid var(--accent);
    border-radius: 50%;
    background: transparent;
    color: var(--accent-ink);
    font-family: var(--font-display), Georgia, serif;
    font-size: 12pt;
    font-weight: 500;
}
.bullet-mark--icon { background: var(--accent-soft); border: 0; }
.bullet-title {
    font-family: var(--font-display), Georgia, serif;
    font-size: 15pt;
    font-weight: 600;
    line-height: 1.2;
}
.bullet-text { font-size: 11.2pt; line-height: 1.48; color: var(--muted); }

.stat {
    border-top: .25mm solid var(--rule);
    border-radius: 0;
    padding-top: 4mm;
}
.stat-value {
    font-family: var(--font-display), Georgia, serif;
    color: var(--accent-ink);
    font-size: 36pt;
    font-weight: 500;
    letter-spacing: -.04em;
}
.stat-label { color: var(--muted); font-size: 10pt; line-height: 1.35; }

.tl-dot { border-radius: 50%; background: var(--accent); }
.tl-stem { width: .25mm; background: var(--rule); }
.tl-value {
    font-family: var(--font-display), Georgia, serif;
    font-size: 19pt;
    font-weight: 500;
}
.tl-label { color: var(--muted); font-size: 10pt; }

.step, .cell, .compare-col {
    border-radius: 0;
    box-shadow: none;
    border: .25mm solid var(--rule);
}
.cell { background: rgba(194,167,125,.075); }
.step { background: transparent; }
.step-icon {
    color: var(--accent-ink);
    background: var(--accent-soft);
    border-radius: 50%;
}
.step-num {
    color: var(--accent);
    font-family: var(--font-display), Georgia, serif;
    font-size: 13pt;
    letter-spacing: .08em;
}
.bignum-value {
    font-family: var(--font-display), Georgia, serif;
    color: var(--accent-ink);
    font-size: 126pt;
    font-weight: 500;
    letter-spacing: -.055em;
}
.quote-text {
    font-family: var(--font-display), Georgia, serif;
    font-size: 27pt;
    font-weight: 500;
    line-height: 1.22;
    letter-spacing: -.02em;
}
.quote-author { color: var(--muted); }

.slide.slide--image-right .slide-image,
.slide.slide--image-left .slide-image { border-radius: 0; }

.card {
    border: .25mm solid var(--rule);
    border-radius: 0;
    background: transparent;
    box-shadow: none;
}
.column { border-left-width: .25mm; }
.column-num {
    color: var(--accent);
    font-family: var(--font-display), Georgia, serif;
    font-size: 34pt;
    font-weight: 500;
}
.numbered-num {
    color: var(--accent);
    font-family: var(--font-display), Georgia, serif;
    font-weight: 500;
}
.lead-card {
    border-radius: 0;
    border-left: .8mm solid var(--accent);
}
.lead-card-bar { border-radius: 0; }

.chart-bar { rx: 0; }
.chart .chart-line { stroke-width: 1; }

/* Обложки: редакционная иерархия, без вмешательства в пользовательские размеры. */
.slide--cover h1 {
    font-size: 54pt;
    line-height: 1.01;
    max-width: 82%;
}
.slide--cover .eyebrow { color: var(--cover-accent); }
.slide--cover .subheading { color: var(--cover-ink); opacity: .78; }
.slide--cover .rule-accent { background: var(--cover-accent); }

/* Итоговые слайды — глубокий винный фон и тёплый светлый текст. */
.slide--closing-split {
    background: var(--cover-bg);
    color: var(--cover-ink);
}
.slide--closing-split h2 { color: var(--cover-ink); }
.slide--closing-split .subheading { color: var(--cover-ink); opacity: .78; }
.slide--closing-split .eyebrow { color: var(--cover-accent); }
.slide--closing-split .bullet-text { color: var(--cover-ink); opacity: .78; }

.slide--closing-split {
    background: var(--cover-bg);
    color: var(--cover-ink);
}
.slide--closing-split .closing-panel h1 { color: var(--cover-ink); }
.slide--closing-split .closing-panel .subheading { color: var(--cover-ink); opacity: .78; }
.slide--closing-split .closing-panel .eyebrow { color: var(--cover-accent); }
.slide--closing-split .closing-num {
    color: var(--cover-accent);
    font-family: var(--font-display), Georgia, serif;
}
.slide--closing-split .bullet-title { color: var(--cover-ink); }
.slide--closing-split .bullet-text { color: var(--cover-ink); opacity: .78; }

/* -------------------------------------------------------------------------
   Luxury Editorial — самостоятельные композиции слайдов.
   Подключаются только если существует styles/luxury/slides/<layout>.blade.php.
   ------------------------------------------------------------------------- */
.lux-cover {
    padding: 13mm 18mm 10mm;
    background: var(--paper);
    color: var(--ink);
    justify-content: space-between;
}
.lux-cover-meta, .lux-cover-footer, .lux-closing-top, .lux-closing-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: var(--muted);
    font: 600 7.5pt/1.2 var(--font-body), sans-serif;
    letter-spacing: .16em;
}
.lux-cover-meta { border-bottom: .25mm solid var(--rule); padding-bottom: 4mm; }
.lux-cover-index { color: var(--accent-ink); }
.lux-cover-index i, .lux-art-caption i { display: inline-block; width: 9mm; height: .25mm; margin: 0 2mm 1mm; background: var(--accent); }
.lux-cover-main { display: grid; grid-template-columns: 1.08fr .92fr; gap: 12mm; align-items: center; min-height: 132mm; }
.lux-cover-copy { position: relative; z-index: 2; padding: 7mm 0 8mm; }
.lux-overline { display: flex; align-items: center; gap: 3mm; color: var(--accent-ink); font: 700 7.5pt/1.2 var(--font-body), sans-serif; letter-spacing: .17em; text-transform: uppercase; }
.lux-overline > span { width: 8mm; height: .5mm; background: var(--accent); flex: none; }
.lux-cover h1 { max-width: 100%; margin-top: 9mm; color: var(--ink); font: 500 43pt/1.02 var(--font-display), Georgia, serif; letter-spacing: -.035em; overflow-wrap: anywhere; }
.lux-cover-subtitle { max-width: 88%; margin-top: 7mm; color: var(--muted); font: 400 13pt/1.42 var(--font-body), sans-serif; }
.lux-author { margin-top: 10mm; color: var(--accent-ink); font: 600 9pt/1.4 var(--font-body), sans-serif; }
.lux-cover-art { position: relative; height: 118mm; background: var(--accent-soft); overflow: hidden; }
.lux-cover-art .slide-image { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; border: 0; }
.lux-cover-art .slide-image img { width: 100%; height: 100%; object-fit: cover; }
.lux-abstract-art { position: absolute; inset: 0; overflow: hidden; background: var(--accent-soft); }
.lux-abstract-art span { position: absolute; width: 84mm; height: 84mm; border: 1px solid var(--accent); border-radius: 50%; right: -12mm; top: 14mm; }
.lux-abstract-art i { position: absolute; width: 58mm; height: 100mm; right: 24mm; top: 8mm; background: var(--cover-bg); transform: rotate(28deg); opacity: .94; }
.lux-abstract-art b { position: absolute; width: 34mm; height: 34mm; left: 13mm; bottom: 12mm; border: 1px solid var(--accent-ink); transform: rotate(45deg); }
.lux-art-caption { position: absolute; left: 5mm; bottom: 4mm; z-index: 3; color: var(--cover-ink); font: 600 6.5pt/1.2 var(--font-body), sans-serif; letter-spacing: .14em; }
.lux-cover-footer { border-top: .25mm solid var(--rule); padding-top: 4mm; }
.lux-cover .pageno, .lux-bullets .pageno, .lux-stats .pageno, .lux-closing .pageno { color: var(--muted); }

.lux-bullets, .lux-stats { padding: 15mm 19mm 13mm 17mm; background: var(--paper); color: var(--ink); }
.lux-rail { position: absolute; left: 17mm; top: 17mm; bottom: 15mm; width: 15mm; display: flex; flex-direction: column; align-items: flex-start; color: var(--muted); }
.lux-rail > span { writing-mode: vertical-rl; transform: rotate(180deg); font: 700 6.5pt/1 var(--font-body), sans-serif; letter-spacing: .18em; }
.lux-rail strong { margin-top: auto; color: var(--accent); font: 500 26pt/1 var(--font-display), Georgia, serif; }
.lux-rail i { width: 9mm; height: .4mm; margin: 3mm 0; background: var(--accent); }
.lux-rail small { font: 600 5.5pt/1.5 var(--font-body), sans-serif; letter-spacing: .12em; }
.lux-bullets-main, .lux-stats-main { margin-left: 25mm; height: 100%; display: flex; flex-direction: column; min-width: 0; }
.lux-section-head { flex: none; border-bottom: .3mm solid var(--rule); padding-bottom: 6mm; }
.lux-section-head h2 { max-width: 90%; margin-top: 4mm; color: var(--ink); font: 500 27pt/1.08 var(--font-display), Georgia, serif; letter-spacing: -.025em; overflow-wrap: anywhere; }
.lux-deck-subtitle { margin-top: 3mm; max-width: 78%; color: var(--muted); font: 400 10pt/1.4 var(--font-body), sans-serif; }
.lux-list { flex: 1; display: flex; flex-direction: column; justify-content: space-evenly; min-height: 0; padding: 2mm 0; }
.lux-list-item { display: grid; grid-template-columns: 13mm 1fr; gap: 3mm; padding: 3mm 0; border-bottom: .25mm solid var(--rule); min-height: 0; }
.lux-list-item:last-child { border-bottom: 0; }
.lux-list-no { color: var(--accent); font: 500 17pt/1 var(--font-display), Georgia, serif; }
.lux-list-no--dot { width: 2.2mm; height: 2.2mm; margin-top: 1.6mm; border-radius: 50%; background: var(--accent); }
.lux-list-copy h3 { color: var(--ink); font: 700 12pt/1.2 var(--font-body), sans-serif; }
.lux-list-copy p { margin-top: 1.5mm; color: var(--muted); font: 400 9.5pt/1.35 var(--font-body), sans-serif; }
.lux-side-note { position: absolute; right: 6mm; top: 50%; writing-mode: vertical-rl; color: var(--muted); font: 600 6pt/1 var(--font-body), sans-serif; letter-spacing: .17em; opacity: .8; }
.lux-bullets--image .slide-image { position: absolute; right: 19mm; top: 15mm; width: 68mm; height: 46mm; margin: 0; opacity: .18; z-index: 0; }
.lux-bullets--image .slide-image img { width: 100%; height: 100%; object-fit: cover; }
.lux-bullets--image .lux-bullets-main { position: relative; z-index: 1; }

.lux-stats-main .lux-section-head { margin-bottom: 5mm; }
.lux-stats-grid { flex: 1; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); align-items: stretch; }
.lux-stats-grid article { display: flex; flex-direction: column; justify-content: center; padding: 5mm 6mm; border-left: .25mm solid var(--rule); min-width: 0; }
.lux-stats-grid article:first-child { border-left: 0; padding-left: 0; }
.lux-stat-index { color: var(--accent); font: 600 7pt/1 var(--font-body), sans-serif; letter-spacing: .12em; }
.lux-stats-grid strong { margin-top: 7mm; color: var(--accent-ink); font: 500 37pt/.98 var(--font-display), Georgia, serif; letter-spacing: -.04em; overflow-wrap: anywhere; }
.lux-stats-grid p { margin-top: 4mm; color: var(--muted); font: 400 9.5pt/1.35 var(--font-body), sans-serif; }

.lux-closing { padding: 14mm 19mm 12mm; background: var(--cover-bg); color: var(--cover-ink); justify-content: space-between; }
.lux-closing-top, .lux-closing-bottom { color: var(--cover-accent); }
.lux-closing-top { padding-bottom: 4mm; border-bottom: .25mm solid color-mix(in srgb, var(--cover-ink) 35%, transparent); }
.lux-closing-grid { flex: 1; display: grid; grid-template-columns: 1.08fr .92fr; gap: 14mm; align-items: center; min-height: 0; }
.lux-closing-statement { min-width: 0; }
.lux-closing-statement .lux-overline { color: var(--cover-accent); }
.lux-closing-statement .lux-overline > span { background: var(--cover-accent); }
.lux-closing-statement h1 { margin-top: 7mm; max-width: 100%; color: var(--cover-ink); font: 500 35pt/1.04 var(--font-display), Georgia, serif; letter-spacing: -.03em; overflow-wrap: anywhere; }
.lux-closing-statement > p { margin-top: 5mm; color: var(--cover-ink); opacity: .76; font: 400 11pt/1.4 var(--font-body), sans-serif; }
.lux-closing-points { border-left: .3mm solid color-mix(in srgb, var(--cover-ink) 35%, transparent); padding-left: 9mm; }
.lux-closing-points article { display: grid; grid-template-columns: 9mm 1fr; gap: 3mm; padding: 4mm 0; border-bottom: .25mm solid color-mix(in srgb, var(--cover-ink) 25%, transparent); }
.lux-closing-points article:last-child { border-bottom: 0; }
.lux-closing-points article > span { color: var(--cover-accent); font: 500 13pt/1 var(--font-display), Georgia, serif; }
.lux-closing-points h3 { color: var(--cover-ink); font: 700 10.5pt/1.2 var(--font-body), sans-serif; }
.lux-closing-points p { margin-top: 1.5mm; color: var(--cover-ink); opacity: .75; font: 400 8.5pt/1.35 var(--font-body), sans-serif; }
.lux-closing-bottom { padding-top: 4mm; border-top: .25mm solid color-mix(in srgb, var(--cover-ink) 35%, transparent); }

@media print {
    .lux-cover, .lux-bullets, .lux-stats, .lux-closing { break-inside: avoid; page-break-inside: avoid; }
}
.lux-cover-footer, .lux-closing-bottom { padding-right: 20mm; }

/* Боковая колонка с номером раздела на остальных слайдах (partials/slide-extra):
   содержимое сдвигается вправо, как в своих композициях пунктов и цифр.
   Картинка слева — колонка уходит к правому краю, текст сжимается справа */
.slide:not(.slide--image-left):has(> .lux-rail--auto) { padding-left: 44mm; }
.slide.slide--image-left > .lux-rail--auto { left: auto; right: 12mm; align-items: flex-end; }
.slide.slide--image-left:has(> .lux-rail--auto) { padding-right: 34mm; }

/* Номер слайда — в колонке; маленький в углу там лишний. Итог —
   со своим номером вверху */
.slide:has(> .lux-rail) > .pageno, .lux-closing > .pageno { display: none; }

/* Этапы, хронология и итог: свои композиции (partials/ds/*) */
.slide.ds-timeline{padding:22mm 20mm 18mm}
.slide.ds-process{padding:22mm 20mm 18mm}
.slide.ds-closing{padding:20mm}
.slide .ds-timeline-list,.slide .ds-process-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));align-items:stretch;min-width:0}
.slide .ds-time-item,.slide .ds-process-card{min-width:0;overflow-wrap:anywhere;box-sizing:border-box}
.slide .ds-time-label,.slide .ds-process-text,.slide .ds-close-point{overflow-wrap:anywhere}
.slide .ds-closing{display:grid;align-items:center;min-width:0}
.slide .ds-close-points{min-width:0;max-width:100%}
.slide .ds-close-num{font:700 10pt/1 var(--font-body);color:var(--accent);margin-bottom:2mm}
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:7mm}.ds-time-item,.ds-process-card{border-top:1px solid var(--accent);padding:7mm 5mm 4mm 0}.ds-time-value,.ds-process-num{font:400 34pt/1 var(--font-display);color:var(--accent);margin-bottom:6mm}.ds-process-title{font:600 16pt/1.2 var(--font-display)}.ds-closing{grid-template-columns:1.35fr .65fr;gap:14mm}.ds-closing .ds-close-main{border-left:2px solid var(--accent);padding-left:9mm}.ds-closing h1{font:400 38pt/1.08 var(--font-display)}.ds-close-point{border-bottom:1px solid var(--rule);padding:4mm 0}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'luxury', 'palette' => 'champagne', 'coverWidth' => '52%', 'closeWidth' => '54%'])
