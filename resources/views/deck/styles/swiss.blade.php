{{-- Swiss Editorial: международный типографический стиль.
     Строгая модульная сетка, крупная гротескная типографика,
     сигнальный красный и минимум декоративных элементов. --}}

.slide { padding: 18mm 22mm 14mm; }

h1 {
    font-family: var(--font-display), Arial, sans-serif;
    font-size: 51pt;
    font-weight: 700;
    line-height: .99;
    letter-spacing: -.055em;
    max-width: 90%;
}

h2 {
    font-family: var(--font-display), Arial, sans-serif;
    font-size: 30pt;
    font-weight: 700;
    line-height: 1.04;
    letter-spacing: -.04em;
    max-width: 92%;
}

.eyebrow {
    color: var(--accent);
    font-family: var(--font-body), Arial, sans-serif;
    font-size: 8pt;
    font-weight: 700;
    letter-spacing: .12em;
    text-transform: uppercase;
}

.subheading {
    color: var(--muted);
    font-size: 12pt;
    line-height: 1.38;
    max-width: 78%;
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
    width: 14mm;
    height: .9mm;
    margin: 4mm 0 8mm;
    background: var(--accent);
}
.rule-accent { width: 14mm; height: .9mm; border-radius: 0; }

.pageno {
    font-family: var(--font-body), Arial, sans-serif;
    font-size: 8pt;
    font-weight: 600;
    letter-spacing: .04em;
}

.bullets { gap: 5mm; }
.bullet { gap: 5mm; }
.bullet-mark {
    width: 8mm;
    height: 8mm;
    flex: 0 0 8mm;
    border: 0;
    border-radius: 0;
    background: var(--accent);
    color: #FFFFFF;
    font-family: var(--font-body), Arial, sans-serif;
    font-size: 9pt;
    font-weight: 700;
}
.bullet-mark--dot {
    width: 2mm !important;
    height: 2mm !important;
    flex: 0 0 2mm !important;
    border-radius: 0 !important;
    background: var(--accent) !important;
    margin: 2.8mm 2mm 0 2mm !important;
}
.bullet-title { font-size: 14pt; font-weight: 700; line-height: 1.16; }
.bullet-text { color: var(--muted); font-size: 10.8pt; line-height: 1.4; }

.stat { border-top: .55mm solid var(--ink); border-radius: 0; padding-top: 3.5mm; }
.stat-value {
    color: var(--ink);
    font-family: var(--font-display), Arial, sans-serif;
    font-size: 43pt;
    font-weight: 700;
    letter-spacing: -.055em;
}
.stat-label { color: var(--muted); font-size: 9.5pt; line-height: 1.3; }

.tl-dot { width: 3mm; height: 3mm; border-radius: 0; background: var(--accent); }
.tl-stem { width: .35mm; background: var(--ink); }
.tl-value { font-size: 16pt; font-weight: 700; letter-spacing: -.025em; }
.tl-label { color: var(--muted); font-size: 9.5pt; }

.step, .cell, .compare-col {
    border-radius: 0;
    box-shadow: none;
    border: .3mm solid var(--rule);
    background: transparent;
}
.step-icon, .cell-icon { color: var(--accent); border-radius: 0; background: transparent; }
.step-num { color: var(--accent); font-size: 10pt; font-weight: 700; letter-spacing: .08em; }
.cell { padding: 5mm; }

.card {
    border: 0;
    border-radius: 0;
    border-top: .65mm solid var(--ink);
    background: transparent;
    box-shadow: none;
}
.column { border-left: .3mm solid var(--rule); }
.column-num { color: var(--accent); font-size: 34pt; font-weight: 700; letter-spacing: -.06em; }
.numbered-num { color: var(--accent); font-weight: 700; }
.lead-card { border-radius: 0; border-left: 1.2mm solid var(--accent); }
.lead-card-bar { border-radius: 0; }

.bignum-value {
    color: var(--accent);
    font-family: var(--font-display), Arial, sans-serif;
    font-size: 132pt;
    font-weight: 700;
    letter-spacing: -.075em;
}
.quote-text {
    font-family: var(--font-display), Arial, sans-serif;
    font-size: 25pt;
    font-weight: 600;
    line-height: 1.15;
    letter-spacing: -.025em;
}

.chart-bar { rx: 0; }
.chart .chart-line { stroke-width: 1.4; }
.slide.slide--image-right .slide-image,
.slide.slide--image-left .slide-image { border-radius: 0; }

/* Обложка без фото: у неё нет своего класса раскладки (только
   .slide--cover), а фон — сигнальный красный палитры. Серый автор и
   красная надпись на нём пропали бы, поэтому цвета оставляем базовые */
.slide--cover h1 { max-width: 86%; }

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
.ds-timeline-list,.ds-process-grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:3mm}.ds-time-item,.ds-process-card{border-top:4px solid var(--ink);padding:5mm 4mm;background:var(--paper)}.ds-time-value,.ds-process-num{font:800 34pt/1 var(--font-display);color:var(--accent);margin-bottom:5mm}.ds-process-title{font:700 15pt/1.2 var(--font-body)}.ds-closing{grid-template-columns:1.1fr .9fr;gap:10mm}.ds-closing .ds-close-main{border-left:5px solid var(--accent);padding-left:8mm}.ds-closing h1{font:800 34pt/1.08 var(--font-display)}.ds-close-points{display:grid;grid-template-columns:1fr 1fr;gap:3mm}.ds-close-point{border-top:2px solid var(--ink);padding:4mm}

/* Текстовый слайд: заголовок во всю ширину и по центру — ограничение
   ширины заголовка в стиле (.head { max-width }) сдвигало его влево */
.text-slide .head, .text-slide h2 { max-width: 100%; margin-left: auto; margin-right: auto; }

/* Фоновые иллюстрации шаблона: обложка и «Итог» */
@include('deck.partials.ds.art', ['design' => 'swiss', 'palette' => 'swiss', 'coverWidth' => '46%', 'cover' => 'padding-left: 10%;', 'closeWidth' => '44%', 'close' => 'padding-left: 10%;'])
