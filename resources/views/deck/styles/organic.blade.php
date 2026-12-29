/* Organic: warm natural editorial */
.slide{padding:18mm 22mm 15mm;background:var(--paper)}
.slide .head{border:0;padding:0;margin:0 0 8mm}.slide .head:after{display:none}
.slide h1,.slide h2{font-family:var(--font-display);font-weight:600;letter-spacing:-.035em}
.slide h2{font-size:29pt;max-width:86%}.slide .subheading{max-width:72%;font-size:12pt}
.slide .pageno{left:auto;right:22mm;bottom:9mm;color:var(--accent);font-family:var(--font-display);font-size:12pt}
.slide .bullet,.slide .numbered-item,.slide .column,.slide .card,.slide .stat{border:0;border-radius:4mm;background:var(--accent-soft);box-shadow:none;padding:5mm}
.slide .numbered-num,.slide .column-num{color:var(--accent);font-family:var(--font-display);font-size:22pt}
/* Номер в кружке: кружок залит акцентом, поэтому цифра светлая и под размер
   кружка. Раньше цифра была цветом акцента в 22pt — на заливке её не было видно */
.slide .bullet-mark{color:var(--paper);font-family:var(--font-display);font-size:10pt}
.slide .stat-value,.slide .bignum-value{font-family:var(--font-display);font-weight:600;color:var(--accent)}


/* Dedicated slide compositions: organic */

.slide{padding:19mm 21mm 17mm}
.head{max-width:80%}.head h2{font-weight:600;letter-spacing:-.045em}
.pageno{color:var(--accent);font-weight:700}
.bullets{display:grid;grid-template-columns:1fr 1fr;gap:4mm 8mm}
.bullet,.card,.cell,.compare-col{background:var(--accent-soft);border:0;border-radius:5mm;padding:6mm}
.bullet-mark{background:var(--accent);color:white;border-radius:50%}
.columns{gap:4mm}.column{background:var(--accent-soft);border-radius:20mm 20mm 5mm 5mm;padding:8mm 6mm}
.process{gap:4mm}.step{background:var(--accent-soft);border-radius:5mm;padding:6mm}
.timeline{border-top:2px solid var(--accent)}
.quote-text{font-weight:500;letter-spacing:-.035em}
.sources{columns:2;column-gap:12mm}

/* Декоративная фигура: partials/slide-extra.blade.php, не редактируется */
.slide{position:relative;overflow:hidden}
.slide .ds-ornament{position:absolute;pointer-events:none;z-index:0}
.slide .head,
.slide .body,
.slide .cover-text{position:relative;z-index:1}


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
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:5mm;align-items:center}.ds-time-item,.ds-process-card{padding:7mm 6mm;background:var(--accent-soft);border-radius:22mm 5mm 22mm 5mm}.ds-time-item:nth-child(even),.ds-process-card:nth-child(even){transform:translateY(5mm);background:var(--paper);border:1px solid var(--rule)}.ds-time-value,.ds-process-num{font:500 31pt/1 var(--font-display);color:var(--accent);margin-bottom:5mm}.ds-closing{grid-template-columns:1fr .85fr;gap:10mm}.ds-closing .ds-close-main{padding:9mm;background:var(--accent-soft);border-radius:28mm 5mm 28mm 5mm}.ds-closing h1{font:500 35pt/1.08 var(--font-display)}.ds-close-point{padding:4mm;background:var(--paper);border:1px solid var(--rule);border-radius:12mm 3mm;margin-bottom:3mm}.ds-close-point:last-child{margin-bottom:0}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'organic', 'palette' => 'organic', 'coverWidth' => '52%', 'closeWidth' => '54%'])
