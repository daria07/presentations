{{-- Модная: крупный гротеск, скругления 4 мм, мягкие тени.
     Unbounded очень широкий, поэтому заголовки короче по строке. --}}
    .slide { padding: 20mm 24mm 16mm; }

    h1 {
        font-size: 52pt;
        font-weight: 800;
        line-height: 1.02;
        letter-spacing: -0.02em;
        max-width: 74%;
    }

    h2 {
        font-size: 32pt;
        font-weight: 800;
        line-height: 1.1;
        letter-spacing: -0.015em;
        max-width: 80%;
    }

    .eyebrow {
        font-size: 9pt;
        letter-spacing: .22em;
        text-transform: uppercase;
        color: var(--accent-ink);
    }

    .subheading { font-size: 14.4pt; }

    .head { border-bottom: 0; padding-bottom: 0; margin-bottom: 0; }
    .head::after {
        content: "";
        /* В базовой вёрстке черта лежит абсолютно под линейкой заголовка.
           Здесь линейки нет, черта становится обычным блоком — без сброса
           position её отступы игнорируются и она наезжает на заголовок. */
        position: static;
        display: block;
        width: 15.2mm;
        height: 1.27mm;
        border-radius: 0.64mm;
        background: var(--accent);
        margin: 5mm 0 9.3mm;
    }

    .rule-accent { width: 20.3mm; height: 1.27mm; border-radius: 0.64mm; }

    .bullets { gap: 4.7mm; }

    /* У этой темы пункт — карточка со своими отступами, поэтому
       четыре штуки стоят дороже, чем строки списка у остальных:
       поджимаем и зазор, и внутренние отступы, и интерлиньяж */
    .bullets:has(> .bullet:nth-child(4)) { gap: 2.2mm; }
    .bullets:has(> .bullet:nth-child(5)) { gap: 1.5mm; }
    .bullets:has(> .bullet:nth-child(4)) .bullet { padding: 2.8mm 5mm; }
    .bullets:has(> .bullet:nth-child(4)) .bullet-text { line-height: 1.38; }

    /* Пункт — карточка с тенью, а не строка списка */
    .bullet {
        gap: 5mm;
        align-items: flex-start;
        background: var(--paper);
        border-radius: 3.8mm;
        box-shadow: 0 2.1mm 6.4mm rgba(16, 19, 25, .08);
        padding: 4.2mm 5.5mm;
    }

    .bullet-mark {
        width: 10.2mm;
        height: 10.2mm;
        border-radius: 5.1mm;
        background: var(--accent);
        color: var(--paper);
        font-size: 11.4pt;
        font-weight: 700;
    }

    .bullet-mark--icon { background: var(--accent); color: var(--paper); }

    .bullet-title { font-size: 13.2pt; font-weight: 700; line-height: 1.25; }
    .bullet-text { font-size: 11.4pt; line-height: 1.45; }

    .stat {
        border-top: 1.27mm solid var(--accent);
        border-radius: 0;
    }
    .stat-value { font-size: 30pt; font-weight: 800; letter-spacing: -0.03em; }

    .tl-stem { width: 0.64mm; }
    .tl-value { font-size: 17pt; font-weight: 800; }

    .step, .cell, .compare-col {
        border-radius: 3.8mm;
        box-shadow: 0 2.1mm 6.4mm rgba(16, 19, 25, .08);
    }

    .cell { background: var(--accent-soft); }

    /* Кружок только у иконки, и с явным размером — иначе фон
       растянется на всю ширину карточки */
    .step-icon {
        width: 12mm;
        height: 12mm;
        border-radius: 6mm;
        background: var(--accent);
        color: var(--paper);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 4mm;
    }

    .step-num {
        color: var(--accent-ink);
        font-size: 10.2pt;
        letter-spacing: .14em;
    }

    .bignum-value { font-size: 140pt; font-weight: 800; letter-spacing: -0.05em; }
    .quote-text { font-size: 24pt; font-weight: 700; letter-spacing: -0.01em; }

    /* Раскладки пунктов: карточки с тенью и крупные скругления */
    .card {
        border-radius: 3.8mm;
        background: var(--paper);
        box-shadow: 0 2.1mm 6.4mm rgba(16, 19, 25, .08);
    }
    .lead-card { border-radius: 3.8mm; }
    .column-num { font-size: 36pt; }
    .numbered-num { font-size: 28pt; }
    /* График: скруглённые столбцы, жирные линии */
    .chart-bar { rx: 1.6px; }
    .chart .chart-line { stroke-width: 1.5; }

    /* Крупный список из 2–3 пунктов: здесь пункт — карточка со своими
       полями, поэтому зазоры и кегль скромнее, чем в базе, — иначе
       три длинных пункта под заголовком в три строки не помещаются */
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) {
        gap: 4.5mm;
        padding-top: 1mm;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet {
        padding: 5mm 6.5mm;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-title {
        font-size: 15.5pt;
        margin-bottom: 1.8mm;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-text {
        font-size: 13pt;
        line-height: 1.4;
    }
    .slide:not(.slide--image-right):not(.slide--image-left) .bullets:not(:has(> .bullet:nth-child(4))) .bullet-mark--dot { margin-top: 2.5mm !important; }
