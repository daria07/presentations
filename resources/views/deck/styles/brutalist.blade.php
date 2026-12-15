/* Brutalist: poster blocks, hard edges */
.slide{padding:15mm 18mm 14mm;background:var(--paper)}
.slide .head{border:0;padding:0;margin:0 0 8mm}.slide .head:after{display:none}
.slide h1,.slide h2{font-family:var(--font-display);font-weight:900;letter-spacing:-.07em;text-transform:uppercase}
.slide h2{font-size:30pt;max-width:90%;background:var(--accent);color:var(--ink);padding:3mm 5mm;display:inline-block}
.slide .subheading{font-weight:700;color:var(--ink);max-width:72%}
.slide .pageno{left:auto;right:18mm;bottom:8mm;background:var(--ink);color:var(--accent);padding:2mm 4mm;font-weight:900}
.slide .bullet,.slide .numbered-item,.slide .column,.slide .card,.slide .stat{border:1mm solid var(--ink);border-radius:0;box-shadow:none;background:var(--paper);padding:5mm}
.slide .bullet-mark,.slide .numbered-num,.slide .column-num{background:var(--accent);color:var(--ink);font-weight:900;padding:1mm 3mm}
.slide .stat-value,.slide .bignum-value{font-family:var(--font-display);font-weight:900;color:var(--ink);background:var(--accent);display:inline-block;padding:2mm 4mm}


/* Dedicated slide compositions: brutalist */

.slide{padding:17mm 18mm 15mm;border:3px solid var(--ink)}
.head h2{font-weight:900;text-transform:uppercase;letter-spacing:-.075em;line-height:.98}
.head{border-bottom:4px solid var(--ink);padding-bottom:5mm}
.pageno{background:var(--accent);color:var(--ink);padding:2mm 4mm;font-weight:900}
.bullets,.numbered{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
.bullet,.numbered-item,.card,.cell,.compare-col{border:2px solid var(--ink);border-radius:0;background:transparent;padding:5mm}
.bullet-mark,.numbered-num,.column-num{background:var(--accent);color:var(--ink);font-weight:900}
.columns{gap:2mm}.column{border:2px solid var(--ink);padding:5mm}
.process{gap:2mm}.step{border:2px solid var(--ink);padding:5mm;background:var(--accent-soft)}
.quote-text{font-weight:900;text-transform:uppercase;letter-spacing:-.06em}
.sources{columns:2;column-gap:8mm}

/* Декоративная фигура: partials/slide-extra.blade.php, не редактируется */
.slide{position:relative;overflow:hidden}
.slide .ds-ornament{position:absolute;pointer-events:none;z-index:0}
.slide .head,
.slide .body,
.slide .cover-text{position:relative;z-index:1}
.ds-ornament--brutalist{right:18mm;top:16mm;width:22mm;height:22mm;background:var(--accent);border:3px solid var(--ink);transform:rotate(8deg)}

/* Колонки: общая вёрстка убирает у первой колонки отступ слева (у неё
   нет своей рамки). Здесь у каждой колонки рамка или подложка — отступы
   нужны всем, иначе текст прилипает к краю */
.columns .column, .columns .column:first-child, .columns .column:last-child,
.columns:not(:has(> .column:nth-child(4))) .column,
.columns:not(:has(> .column:nth-child(4))) .column:first-child,
.columns:not(:has(> .column:nth-child(4))) .column:last-child { padding: 5mm; }

/* Текстовый слайд — по центру: без боковой черты и отступа у заголовка,
   заголовок во всю ширину (иначе переносился по словам в узкий столбик) */
.text-slide .head { border-left: 0; padding-left: 0; align-self: stretch; }
.text-slide h2 { max-width: 100%; }

/* Пункты в карточках: длинные слова переносятся, а не вылезают за рамку;
   рядом с картинкой на половину слайда — одна колонка, двум там тесно */
.bullet, .card, .column, .step { min-width: 0; overflow-wrap: anywhere; }
.slide--image-right .bullets, .slide--image-left .bullets,
.slide--image-right .numbered, .slide--image-left .numbered { grid-template-columns: minmax(0, 1fr); }

/* Фон: мелкая точечная сетка, как на плакатной бумаге */
.slide:not(.slide--cover) {
    background-image: radial-gradient(color-mix(in srgb, var(--ink) 28%, transparent) .55px, transparent .7px);
    background-size: 5mm 5mm;
}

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
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:4mm}.ds-time-item,.ds-process-card{background:var(--accent);border:2px solid var(--ink);padding:6mm 5mm;box-shadow:4px 4px 0 var(--ink)}.ds-time-value,.ds-process-num{font:900 34pt/1 var(--font-display);margin-bottom:5mm}.ds-process-title{font:900 15pt/1.15 var(--font-display)}.ds-closing{display:flex;flex-direction:column;justify-content:center;gap:9mm;background:var(--accent)}.ds-closing h1{font:900 39pt/.98 var(--font-display);text-transform:uppercase}.ds-close-points{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4mm}.ds-close-point{border:2px solid var(--ink);background:var(--paper);padding:4mm;box-shadow:3px 3px 0 var(--ink)}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'brutalist', 'palette' => 'brutalist', 'coverWidth' => '52%', 'cover' => 'justify-content: flex-start; padding-top: 26mm;', 'closeWidth' => '60%'])
