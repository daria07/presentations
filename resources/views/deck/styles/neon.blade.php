/* Neon: dark tech canvas with luminous accent */
.slide{padding:17mm 21mm 14mm;background:var(--paper)}
.slide .head{border:0;padding:0;margin:0 0 8mm}.slide .head:after{display:none}
.slide h1,.slide h2{font-family:var(--font-display);font-weight:700;letter-spacing:-.04em}
.slide h2{font-size:29pt;max-width:88%;color:var(--ink)}.slide .subheading{max-width:70%;color:var(--muted)}
.slide .pageno{left:auto;right:21mm;bottom:8mm;color:var(--accent);font-weight:800}
.slide .bullet,.slide .numbered-item,.slide .column,.slide .card,.slide .stat{border:1px solid var(--rule);border-left:1.2mm solid var(--accent);border-radius:2mm;background:var(--accent-soft);box-shadow:none;padding:4mm 5mm}
.slide .bullet-mark,.slide .numbered-num,.slide .column-num{color:var(--accent);font-weight:800}
.slide .stat-value,.slide .bignum-value{font-family:var(--font-display);font-weight:800;color:var(--accent)}


/* Dedicated slide compositions: neon */

.slide{padding:18mm 20mm 16mm;background-image:linear-gradient(rgba(25,230,255,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(25,230,255,.035) 1px,transparent 1px);background-size:12mm 12mm}
.head{border-left:2px solid var(--accent);padding-left:6mm}
.head h2{font-weight:700;letter-spacing:-.045em}
.pageno{color:var(--accent);font-weight:800}
.bullets,.numbered{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
.bullet,.numbered-item,.card,.cell,.compare-col{background:rgba(17,29,53,.88);border:1px solid var(--rule);border-radius:2mm;padding:5mm}
.bullet-mark,.numbered-num,.column-num{color:var(--accent)}
.columns{gap:3mm}.column{border:1px solid var(--rule);background:var(--accent-soft);padding:5mm}
.process{gap:3mm}.step{border:1px solid var(--accent);background:var(--accent-soft);padding:5mm}
.quote-text{color:var(--accent);font-weight:700}
.sources{columns:2;column-gap:12mm}

/* Декоративная фигура: partials/slide-extra.blade.php, не редактируется */
.slide{position:relative;overflow:hidden}
.slide .ds-ornament{position:absolute;pointer-events:none;z-index:0}
.slide .head,
.slide .body,
.slide .cover-text{position:relative;z-index:1}
.ds-ornament--neon{right:18mm;top:16mm;width:18mm;height:18mm;border:1px solid var(--accent);border-radius:50%;box-shadow:0 0 12px var(--accent),inset 0 0 8px var(--accent)}

/* Колонки: общая вёрстка убирает у первой колонки отступ слева (у неё
   нет своей рамки). Здесь у каждой колонки рамка или подложка — отступы
   нужны всем, иначе текст прилипает к краю */
.columns .column, .columns .column:first-child, .columns .column:last-child,
.columns:not(:has(> .column:nth-child(4))) .column,
.columns:not(:has(> .column:nth-child(4))) .column:first-child,
.columns:not(:has(> .column:nth-child(4))) .column:last-child { padding: 4mm 5mm; }

/* Текстовый слайд — по центру: без боковой черты и отступа у заголовка,
   заголовок во всю ширину (иначе переносился по словам в узкий столбик) */
.text-slide .head { border-left: 0; padding-left: 0; align-self: stretch; }
.text-slide h2 { max-width: 100%; }

/* Пункты в карточках: длинные слова переносятся, а не вылезают за рамку;
   рядом с картинкой на половину слайда — одна колонка, двум там тесно */
.bullet, .card, .column, .step { min-width: 0; overflow-wrap: anywhere; }
.slide--image-right .bullets, .slide--image-left .bullets,
.slide--image-right .numbered, .slide--image-left .numbered { grid-template-columns: minmax(0, 1fr); }

/* График: второй цвет в общей вёрстке — цвет обложки, на тёмном фоне его
   не видно. Здесь все доли и ряды светлые */
.chart-s1, .chart-swatch--s1 { fill: var(--ink); stroke: var(--ink); background: var(--ink); }
.chart-p1 { fill: var(--accent-ink); }
.chart-p3 { fill: color-mix(in srgb, var(--ink) 60%, var(--paper)); }
.chart-p5 { fill: color-mix(in srgb, var(--accent) 35%, var(--paper)); }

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
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:4mm}.ds-time-item,.ds-process-card{padding:6mm 5mm;background:var(--accent-soft);border:1px solid var(--accent);box-shadow:inset 0 0 12px var(--accent-soft)}.ds-time-value,.ds-process-num{font:700 30pt/1 var(--font-display);color:var(--accent);text-shadow:0 0 8px var(--accent);margin-bottom:5mm}.ds-closing{grid-template-columns:1.15fr .85fr;gap:9mm}.ds-closing .ds-close-main{padding:8mm;border:1px solid var(--accent);background:var(--accent-soft);box-shadow:inset 0 0 18px var(--accent-soft)}.ds-closing h1{font:700 35pt/1.05 var(--font-display)}.ds-close-point{padding:4mm;border-left:3px solid var(--accent);background:var(--accent-soft);margin-bottom:3mm}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'neon', 'palette' => 'cyber', 'coverWidth' => '58%', 'cover' => 'justify-content: flex-start; padding-top: 24mm;', 'closeWidth' => '54%', 'close' => 'justify-content: flex-start; padding-top: 18mm;'])
