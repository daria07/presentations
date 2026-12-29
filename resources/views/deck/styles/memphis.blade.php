/* Memphis: playful geometric composition */
.slide{padding:17mm 21mm 14mm;background:var(--paper)}
.slide .head{border:0;padding:0;margin:0 0 8mm}.slide .head:after{display:none}
.slide h1,.slide h2{font-family:var(--font-display);font-weight:900;letter-spacing:-.045em}
.slide h2{font-size:29pt;max-width:88%;display:inline-block;background:var(--accent);color:var(--accent-ink);padding:2mm 5mm;transform:rotate(-1deg)}
.slide .subheading{max-width:72%;font-weight:600}
.slide .pageno{left:auto;right:21mm;bottom:8mm;color:var(--accent);font-weight:900;font-size:14pt}
.slide .bullet,.slide .numbered-item,.slide .column,.slide .card,.slide .stat{border:1mm solid var(--ink);border-radius:0;background:var(--accent-soft);box-shadow:2mm 2mm 0 var(--accent);padding:4mm 5mm}
.slide .numbered-num,.slide .column-num{color:var(--accent);font-weight:900;font-size:22pt}
/* Номер в кружке — под размер кружка: 22pt в него не помещались */
.slide .bullet-mark{color:var(--accent);font-weight:900;font-size:10pt}
.slide .stat-value,.slide .bignum-value{font-family:var(--font-display);font-weight:900;color:var(--accent)}


/* Dedicated slide compositions: memphis */

.slide{padding:18mm 19mm 16mm}
.slide:before{content:"";position:absolute;right:13mm;top:13mm;width:24mm;height:24mm;border:3px solid var(--accent);transform:rotate(12deg);pointer-events:none}
.head h2{font-weight:900;letter-spacing:-.06em}
.pageno{background:var(--accent-soft);border:2px solid var(--ink);padding:1.5mm 3mm;color:var(--ink);font-weight:900}
.bullets,.numbered{display:grid;grid-template-columns:1fr 1fr;gap:4mm}
.bullet,.numbered-item,.card,.cell,.compare-col{border:2px solid var(--ink);background:var(--accent-soft);border-radius:0;padding:5mm}
.bullet:nth-child(even),.card:nth-child(even){background:#FAD7EA}
.bullet-mark,.numbered-num,.column-num{color:var(--accent);font-weight:900}
.columns{gap:3mm}.column{border:2px solid var(--ink);padding:5mm;background:#FAD7EA}
.process{gap:3mm}.step{border:2px solid var(--ink);background:var(--accent-soft);padding:5mm}
.quote-text{font-weight:900;letter-spacing:-.05em}
.sources{columns:2;column-gap:10mm}

/* Декоративная фигура: partials/slide-extra.blade.php, не редактируется */
.slide{position:relative;overflow:hidden}
.slide .ds-ornament{position:absolute;pointer-events:none;z-index:0}
.slide .head,
.slide .body,
.slide .cover-text{position:relative;z-index:1}
.ds-ornament--memphis{right:18mm;top:16mm;width:15mm;height:15mm;border:3px solid var(--accent);transform:rotate(45deg)}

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
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:5mm}.ds-time-item,.ds-process-card{padding:6mm 5mm;background:var(--accent-soft);border:2px solid var(--ink);transform:rotate(-1deg)}.ds-time-item:nth-child(even),.ds-process-card:nth-child(even){transform:rotate(1deg) translateY(4mm);background:var(--paper)}.ds-time-value,.ds-process-num{font:900 31pt/1 var(--font-display);color:var(--accent);margin-bottom:5mm}.ds-closing{grid-template-columns:1.15fr .85fr;gap:9mm;background:var(--accent-soft)}.ds-closing .ds-close-main{padding:8mm;background:var(--paper);border:2px solid var(--ink);transform:rotate(-1deg)}.ds-closing h1{font:900 35pt/1.02 var(--font-display);text-transform:uppercase}.ds-close-point{padding:4mm;background:var(--paper);border:2px solid var(--ink);margin-bottom:3mm;transform:rotate(1deg)}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'memphis', 'palette' => 'memphis', 'coverWidth' => '58%', 'cover' => 'padding-left: 17%;', 'closeWidth' => '50%'])
