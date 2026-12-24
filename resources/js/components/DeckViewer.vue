<script setup lang="ts">
import {
    ChevronLeft,
    ChevronRight,
    LayoutGrid,
    Maximize,
    X,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';

const props = withDefaults(
    defineProps<{
        /** Адрес, по которому отдаётся вёрстка слайдов */
        src?: string;
        /** Готовая вёрстка вместо адреса: в редакторе черновик
            приходит ответом на POST, ссылки на него нет */
        html?: string;
        /* Оформление. Не передали — оставляем то, что проставил сервер:
           в редакторе тему не переключают */
        theme?: string;
        palette?: string;
        /* Имя style занято самим Vue под инлайновые стили */
        deckStyle?: string;
        /** Лента миниатюр слева */
        rail?: boolean;
        /** Стрелки и счётчик под слайдом */
        controls?: boolean;
        /** Своя рамка со скруглением. В редакторе просмотр вставлен
            в колонку, у которой рамка уже есть */
        framed?: boolean;
        /** Номер показанного слайда — для связи с внешним списком */
        active?: number;
        /** Разрешать перестроение под узкий экран */
        feed?: boolean;
        /** Пробная версия: текст нельзя скопировать */
        locked?: boolean;
        /** Кнопка «На весь экран» рядом со стрелками */
        presentable?: boolean;
        /** Текст, с которым сейчас работает панель оформления: подсвечен,
            и три точки у него не пропадают */
        activeField?: { slide: number; path: string } | null;
        /** Редактор: тексты с data-edit правятся прямо на слайде */
        editable?: boolean;
        /** Миниатюры начинаются вровень с верхом слайда, а не от края
            (демо шаблона): слайд стоит по центру, лента — с ним вровень */
        alignRail?: boolean;
    }>(),
    {
        rail: true,
        controls: true,
        framed: true,
        feed: true,
        locked: false,
        presentable: false,
        editable: false,
        alignRail: false,
    },
);

const emit = defineEmits<{
    'update:active': [number];
    /* Показ на весь экран начался — для цели Метрики */
    present: [];
    /* Текст поправили прямо на слайде: номер слайда в структуре и путь поля */
    edit: [{ slide: number; path: string; value: string }];
    /* Миниатюру перетащили: номера в показанной ленте (без скрытых) */
    reorder: [{ from: number; to: number }];
    /* «+ Слайд» внизу ленты: новый слайд после текущего */
    addSlide: [];
    /* Нажали на график — данные правят в таблице */
    chart: [number];
    /* Нажали на список источников — правят в окне */
    sources: [number];
    /* Нажали на картинку слайда или «+ Картинка»: замена, удаление */
    image: [number];
    /* Кнопка меню слайда в углу: номер слайда и где кнопка на экране */
    menu: [{ slide: number; left: number; top: number; bottom: number }];
    /* Три точки у текста: панель оформления. computed — как текст
       выглядит сейчас, чтобы кнопки показывали правду */
    format: [
        {
            slide: number;
            path: string;
            left: number;
            top: number;
            bottom: number;
            computed: {
                bold: boolean;
                italic: boolean;
                underline: boolean;
                strike: boolean;
                align: string;
                color: string;
            };
        },
    ];
    /* Кнопка ИИ рядом с карандашом: править этот слайд просьбой */
    ai: [{ slide: number; left: number; top: number; bottom: number }];
    /* Пункт убрали или добавили кнопкой на слайде */
    items: [
        {
            slide: number;
            list: 'bullets' | 'stats';
            action: 'add' | 'remove' | 'move';
            index: number;
            /** Сколько пунктов вмещает вёрстка слайда (data-max) */
            max: number;
            /** Куда перетащили пункт (для move) */
            to?: number;
        },
    ];
}>();

/* Выделение гасит CSS в самой вёрстке; здесь закрываем остальные
   пути: копирование, контекстное меню и перетаскивание картинок */
function guard(event: Event): void {
    // В редакторе текст правят на слайде — выделение там нужно
    if (props.locked && !props.editable) event.preventDefault();
}

/*
   На узком экране деление «лента миниатюр слева + сцена» не работает:
   ленте нужно 120px, и слайду остаётся полоска, на которой ничего не
   прочесть. Там слайд занимает всю ширину, а лента переезжает в
   панель, которая выдвигается снизу по кнопке «Слайды».

   Порог 640px — та же граница, что у остальной вёрстки (sm в Tailwind).
   Слушаем медиазапрос, а не ширину окна: он срабатывает ровно на
   переходе через границу, а не на каждом пикселе перетаскивания.
*/
const COMPACT_BELOW = '(max-width: 639px)';

const narrow = ref(false);
const compact = computed(() => props.feed && props.rail && narrow.value);

/** Панель с миниатюрами открыта (только в узком режиме) */
const sheet = ref(false);

let media: MediaQueryList | null = null;

function onMediaChange(event: MediaQueryListEvent) {
    narrow.value = event.matches;
}

/*
   Слайды приходят готовой вёрсткой — той же, что уходит в печать.
   Класть её прямо в страницу нельзя: у неё свои h1, h2 и .slide,
   они бы смешались со стилями сайта. Shadow DOM изолирует стили
   в обе стороны, поэтому iframe здесь не нужен.

   Корней два: сцена и лента миниатюр. Второй обязателен — узлы,
   созданные в обычной разметке, стилей слайдов не видят и остаются
   пустыми рамками.
*/
const stageHost = ref<HTMLDivElement | null>(null);
const railHost = ref<HTMLDivElement | null>(null);
/* Ширина миниатюры: под неё подгоняем «+ Слайд» */
const thumbPx = ref(0);
const thumbH = ref(0);
const stage = ref<HTMLDivElement | null>(null);
const root = ref<HTMLDivElement | null>(null);

/*
   Показ на весь экран — для выступления. Просмотрщик разворачивается
   на весь экран браузерным Fullscreen API, а где его нет (iPhone
   умеет так только с видео) — растягивается поверх страницы. Слайд
   занимает всё место, лента и кнопки прячутся. Листают стрелками,
   пробелом и щелчком: правее трети слайда — вперёд, левее — назад.
   Выход — Esc или крестик в углу.
*/
const presenting = ref(false);

/*
   Safari до 16.4 знает полноэкранный режим только под приставкой
   webkit — без неё кнопка там просто растягивала просмотр по окну.
*/
type WebkitDocument = Document & {
    webkitFullscreenElement?: Element | null;
    webkitExitFullscreen?: () => Promise<void> | void;
};
type WebkitElement = HTMLElement & {
    webkitRequestFullscreen?: () => Promise<void> | void;
};

const fullscreenElement = () =>
    document.fullscreenElement ??
    (document as WebkitDocument).webkitFullscreenElement ??
    null;

async function enterFullscreen(element: HTMLElement | null) {
    const el = element as WebkitElement | null;

    if (el?.requestFullscreen) return el.requestFullscreen();
    if (el?.webkitRequestFullscreen) return el.webkitRequestFullscreen();
}

async function exitFullscreen() {
    const doc = document as WebkitDocument;

    if (document.exitFullscreen) return document.exitFullscreen();
    if (doc.webkitExitFullscreen) return doc.webkitExitFullscreen();
}

async function present() {
    if (presenting.value || failed.value) return;

    presenting.value = true;
    sheet.value = false;
    emit('present');

    try {
        await enterFullscreen(root.value);
    } catch {
        // Браузер отказал — остаёмся в режиме поверх страницы
    }

    await nextTick();
    fit();
}

async function stopPresenting() {
    if (!presenting.value) return;

    presenting.value = false;

    if (stageHost.value) stageHost.value.style.transform = '';

    if (fullscreenElement()) {
        await Promise.resolve(exitFullscreen()).catch(() => undefined);
    }

    await nextTick();
    fit();
}

/* Esc в настоящем полноэкранном режиме обрабатывает сам браузер:
   узнаём о выходе по событию */
function onFullscreenChange() {
    if (!fullscreenElement() && presenting.value) {
        presenting.value = false;
        nextTick(fit);
    } else {
        nextTick(fit);
    }
}

/*
   Свайп в показе: на телефоне слайды листают пальцем. Слайд едет за
   пальцем, а отпустили — либо следующий (сдвиг заметный и в основном
   по горизонтали), либо возвращается на место. Клик, который браузер
   пришлёт вслед за свайпом, гасим — иначе слайд перелистнётся дважды.
*/
const SWIPE_MIN = 40;

let touchX = 0;
let touchY = 0;
let touchDx = 0;
let swiping = false;
let swallowClick = false;

function onTouchStart(event: TouchEvent) {
    if (!presenting.value || event.touches.length !== 1) return;

    touchX = event.touches[0].clientX;
    touchY = event.touches[0].clientY;
    touchDx = 0;
    swiping = true;

    if (stageHost.value) stageHost.value.style.transition = 'none';
}

function onTouchMove(event: TouchEvent) {
    if (!swiping || !stageHost.value) return;

    const dx = event.touches[0].clientX - touchX;
    const dy = event.touches[0].clientY - touchY;

    if (Math.abs(dx) < Math.abs(dy)) return;

    // У краёв ленты — упругое сопротивление: дальше листать некуда
    const edge =
        (dx > 0 && index.value === 0) ||
        (dx < 0 && index.value === total.value - 1);

    touchDx = dx;
    stageHost.value.style.transform = `translateX(${edge ? dx / 4 : dx}px)`;
}

function onTouchEnd(event: TouchEvent) {
    if (!swiping) return;

    swiping = false;

    const dy = (event.changedTouches[0]?.clientY ?? touchY) - touchY;
    const host = stageHost.value;
    const step = touchDx < 0 ? 1 : -1;
    const next = index.value + step;
    const turn =
        Math.abs(touchDx) >= SWIPE_MIN &&
        Math.abs(touchDx) >= Math.abs(dy) * 1.3 &&
        next >= 0 &&
        next < total.value;

    if (Math.abs(touchDx) >= SWIPE_MIN) {
        swallowClick = true;
        window.setTimeout(() => (swallowClick = false), 400);
    }

    if (!host) return;

    if (!turn) {
        // Не дотянули — слайд возвращается на место
        host.style.transition = 'transform .25s ease';
        host.style.transform = '';

        return;
    }

    // Новый слайд въезжает с той стороны, куда тянули
    show(next);
    host.style.transition = 'none';
    host.style.transform = `translateX(${step * 35}%)`;
    void host.offsetWidth; // зафиксировать стартовое положение до анимации

    requestAnimationFrame(() => {
        host.style.transition = 'transform .28s ease-out';
        host.style.transform = '';
    });
}

function onStageClick(event: MouseEvent) {
    if (!presenting.value || !stage.value) return;

    if (swallowClick) {
        swallowClick = false;

        return;
    }

    // Ссылки на слайде источников должны открываться, а не листать
    const link = event
        .composedPath()
        .some((node) => node instanceof HTMLAnchorElement);

    if (link) return;

    const box = stage.value.getBoundingClientRect();

    show(index.value + (event.clientX - box.left < box.width / 3 ? -1 : 1));
}

defineExpose({ present });

const total = ref(0);
const index = ref(0);
const loading = ref(true);
const failed = ref(false);

let stageShadow: ShadowRoot | null = null;
let railShadow: ShadowRoot | null = null;
let deck: HTMLElement | null = null;
let slides: HTMLElement[] = [];
let thumbs: HTMLElement[] = [];

/* Последняя разметка: смена режима — это пересборка из неё, без сети */
let markup: string | null = null;

/** Размер слайда в пикселях при 96 dpi */
let slideWidth = 1280;
let slideHeight = 720;

/** Ширина миниатюры в колонке слева */
const THUMB_WIDTH = 104;

/**
 * В выдвижной панели миниатюры крупнее: там вся ширина экрана, и
 * 104px превращали сетку в россыпь марок, по которым не узнать слайд.
 * Считаем так, чтобы в ряд помещалось ровно две штуки.
 */
function thumbWidth(): number {
    if (!compact.value) return THUMB_WIDTH;

    // поля панели, зазор и номера слева от двух миниатюр
    const available = window.innerWidth - 16 - 8 - 2 * 18;

    return Math.max(120, Math.min(260, Math.floor(available / 2)));
}

/** Свой корень на каждый узел: после пересборки узлы новые */
function rootFor(host: HTMLElement, current: ShadowRoot | null): ShadowRoot {
    if (current && current.host === host) return current;

    return host.shadowRoot ?? host.attachShadow({ mode: 'open' });
}

async function load() {
    if (!stageHost.value || !railHost.value) return;

    loading.value = true;
    failed.value = false;

    if (props.html !== undefined) {
        if (!props.html) {
            loading.value = true;

            return;
        }

        markup = props.html;

        // Человек печатает прямо на слайде: пересборка выбила бы курсор.
        // Новую вёрстку покажем, когда он уйдёт из поля
        // Открыта панель оформления — правку из неё показываем сразу
        if (typingOnSlide() && !props.activeField) {
            renderPending = true;
            loading.value = false;

            return;
        }
    } else {
        try {
            const response = await fetch(props.src ?? '', {
                headers: { Accept: 'text/html' },
            });

            if (!response.ok) throw new Error(String(response.status));

            markup = await response.text();
        } catch {
            failed.value = true;
            loading.value = false;

            return;
        }
    }

    render();
}

function render() {
    if (!stageHost.value || !railHost.value || markup === null) return;

    const parsed = new DOMParser().parseFromString(markup, 'text/html');

    stageShadow = rootFor(stageHost.value, stageShadow);
    railShadow = rootFor(railHost.value, railShadow);
    stageShadow.innerHTML = '';
    railShadow.innerHTML = '';

    /*
       @font-face внутри Shadow DOM браузеры игнорируют, поэтому шрифты
       переносим в документ. Они вшиты в base64, сеть не задействована.
    */
    const styles = Array.from(parsed.querySelectorAll('style'));
    const fonts = styles.shift();

    if (fonts && !document.getElementById('deck-fonts')) {
        const holder = document.createElement('style');
        holder.id = 'deck-fonts';
        holder.textContent = fonts.textContent ?? '';
        document.head.appendChild(holder);
    }

    const layout = `
        .deck--screen { display: contents; }
        .slide { display: none; flex: none; transform-origin: center center; }
        .slide.is-active { display: flex; }

        /* В колонке миниатюры идут одна под другой, в выдвижной
           панели — сеткой: там ширины хватает на две-три в ряд */
        .rail {
            display: flex; gap: 8px; padding: 8px;
            flex-direction: ${compact.value ? 'row' : 'column'};
            flex-wrap: ${compact.value ? 'wrap' : 'nowrap'};
            justify-content: ${compact.value ? 'center' : 'flex-start'};
        }
        /* Миниатюра — это кнопка, а у кнопок браузер сам ставит
           выравнивание по центру и свой шрифт. Внутри лежит клон
           слайда, и всё это наследуется: гасим. */
        .thumb {
            position: relative; flex: none; padding: 0; overflow: hidden;
            border-radius: 4px; cursor: pointer;
            border: 1px solid #E2DCD1; background: #fff;
            text-align: left; font: inherit; color: inherit;
        }
        /* Значения здесь именно значениями, а не токенами: лента живёт
           в теневом корне, куда переменные страницы не достают.
           Индиго — акцент интерфейса, тёплый серый — линейка. */
        .thumb { transition: border-color .15s, box-shadow .15s; }
        .thumb .slide { transition: filter .15s; }
        /* Наведение на миниатюру: синяя рамка и чуть светлее */
        .thumb:hover { border-color: rgba(43, 74, 203, .6); box-shadow: 0 0 0 1px rgba(43, 74, 203, .6); }
        .thumb:hover .slide { filter: brightness(1.06); }
        .thumb[aria-current="true"] { border-color: #2B4ACB; box-shadow: 0 0 0 1px #2B4ACB; }
        /* Номер слайда — слева от миниатюры, тихо: просто цифра */
        .thumb-row { display: flex; align-items: flex-start; gap: 4px; flex: none; }
        .thumb-num {
            width: 14px; flex: none; padding-top: 2px; text-align: right;
            font: 500 11px/1.2 system-ui, sans-serif; font-variant-numeric: tabular-nums;
            color: #8A8F98; user-select: none;
        }
        .thumb-row:has(.thumb[aria-current="true"]) .thumb-num { color: #2B4ACB; }
        .thumb .slide { display: flex; transform-origin: top left; pointer-events: none; }

        /* Правка на слайде: тонкая рамка при наведении, плотнее — когда
           печатают. Выделение текста здесь нужно даже в пробной версии */
        [contenteditable] {
            cursor: text; outline: none; border-radius: 2px;
            -webkit-user-select: text !important; user-select: text !important;
            transition: box-shadow .12s, background-color .12s;
        }
        /* Рамка видна и на светлом, и на тёмном слайде: яркое кольцо
           плюс полупрозрачный ореол и лёгкая подсветка фона */
        [contenteditable]:hover {
            box-shadow: 0 0 0 1.5px #4F6BF0, 0 0 0 4px rgba(79, 107, 240, .22);
            background-color: rgba(79, 107, 240, .06);
        }
        [contenteditable]:focus {
            box-shadow: 0 0 0 2px #4F6BF0, 0 0 0 5px rgba(79, 107, 240, .3);
            background-color: rgba(79, 107, 240, .08);
        }
        [contenteditable]:empty::before { content: '…'; opacity: .45; }
        [contenteditable][data-placeholder]:empty::before { content: attr(data-placeholder); }
        /* Подсказки для пустых строк видны только в правке */
        [data-placeholder]:empty:not([contenteditable]) { display: none; }

        /* Три точки у текста — снаружи слайда, слева от блока */
        .fx-handle {
            position: fixed; z-index: 20; display: none;
            width: 24px; height: 26px; padding: 0;
            align-items: center; justify-content: center;
            border: 1px solid rgba(19, 22, 26, .14); border-radius: 6px;
            background: #fff; color: #5F6874; cursor: pointer;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .15);
        }
        .fx-handle:hover { color: #2B4ACB; border-color: #4F6BF0; }
        /* Текст, который сейчас оформляют в панели */
        .fx-target {
            box-shadow: 0 0 0 2px #4F6BF0, 0 0 0 5px rgba(79, 107, 240, .3) !important;
            background-color: rgba(79, 107, 240, .08) !important;
        }
        .fx-handle svg { width: 16px; height: 16px; }

        /* Убрать и добавить пункт: появляются при наведении */
        .edit-remove, .edit-add { display: none; }
        .editing [data-item] { position: relative; }
        .editing [data-item]:hover > .edit-remove { display: flex; }
        /* «+ Пункт» виден всегда, пока правят: по наведению он
           пропадал и появлялся, а после пересборки слайда браузер
           не сразу замечал, что курсор всё ещё над ним */
        .editing .slide > .edit-add { display: block; opacity: .55; transition: opacity .12s; }
        .editing .slide:hover > .edit-add, .editing .slide > .edit-add:focus-visible { opacity: 1; }
        .editing .slide:hover > .edit-image-add { display: block; }
        .edit-image-add { display: none; }
        /* Карандаш меню слайда — всегда в левом верхнем углу. Важность
           нужна: на обложке у прямых детей слайда своё положение и ширина */
        .edit-slide-tools { display: none !important; }
        .editing .slide > .edit-slide-tools { display: flex !important; }
        .slide > .edit-slide-tools {
            position: absolute !important; top: 4mm !important; left: 4mm !important;
            right: auto !important; bottom: auto !important;
            width: auto !important; height: auto !important; margin: 0 !important;
            z-index: 7 !important; gap: 2mm; align-items: center;
        }
        .edit-slide-menu {
            display: flex; align-items: center; justify-content: center; gap: .8mm;
            padding: 1.6mm 1.8mm; border-radius: 2.4mm; cursor: pointer;
            border: 1px solid rgba(19, 22, 26, .12);
            background: rgba(255, 255, 255, .96); color: #13161A;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .18);
        }
        .edit-slide-menu svg { width: 4.6mm; height: 4.6mm; }
        .edit-slide-menu svg.chevron { width: 3.4mm; height: 3.4mm; opacity: .7; }
        /* То же для «+ Пункт» и «+ Картинка»: на обложке их не растянуть */
        .slide > .edit-add, .slide > .edit-image-add {
            position: absolute !important; width: auto !important;
            height: auto !important; margin: 0 !important; z-index: 6 !important;
        }
        /* Картинка на половину слайда: «+ Пункт» — под текстом, а не по
           центру слайда, где он наезжал на номер страницы и на картинку */
        .slide--image-right > .edit-add { left: 25% !important; }
        .slide--image-left > .edit-add { left: 75% !important; }
        .edit-slide-menu:hover { border-color: #4F6BF0; color: #2B4ACB; }
        .edit-image-add {
            position: absolute; top: 5mm; right: 5mm; z-index: 6;
            padding: 2mm 5mm; border-radius: 3mm; cursor: pointer;
            border: 1px dashed rgba(43, 74, 203, .8);
            background: rgba(255, 255, 255, .94); color: #2B4ACB;
            font: 600 10pt/1.2 system-ui, sans-serif;
            box-shadow: 0 1px 6px rgba(0, 0, 0, .15);
        }
        .edit-remove {
            position: absolute; top: 1mm; right: 1mm; z-index: 6;
            width: 6mm; height: 6mm; padding: 0; border: 0; border-radius: 50%;
            align-items: center; justify-content: center;
            background: #2B4ACB; color: #fff; cursor: pointer;
            font: 600 12pt/1 system-ui, sans-serif;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .25);
        }
        .edit-remove svg { display: block; width: 3.2mm; height: 3.2mm; }

        /* Ручка перетаскивания пункта: в левом верхнем углу при наведении */
        .edit-grip {
            display: none; position: absolute; top: 1mm; left: 1mm; z-index: 6;
            width: 6mm; height: 6mm; padding: 0; border-radius: 1.6mm;
            align-items: center; justify-content: center; cursor: grab;
            border: 1px solid rgba(19, 22, 26, .12);
            background: rgba(255, 255, 255, .96); color: #5F6874;
            box-shadow: 0 1px 4px rgba(0, 0, 0, .15);
        }
        .edit-grip:hover { color: #2B4ACB; border-color: #4F6BF0; }
        .edit-grip svg { display: block; width: 3.6mm; height: 3.6mm; }
        .editing [data-item]:hover > .edit-grip { display: flex; }
        .editing [data-item][data-dragging="true"] { opacity: .4; }
        /* Куда встанет пункт: синяя черта с той стороны, куда его вставят.
           Пункты в ряд — черта сбоку, столбиком — сверху или снизу */
        .editing [data-item][data-drop]::after {
            content: ''; position: absolute; z-index: 8; pointer-events: none;
            background: #2B4ACB; border-radius: 2px;
        }
        .editing [data-item][data-drop="left"]::after { top: 0; bottom: 0; left: 0; width: 1mm; }
        .editing [data-item][data-drop="right"]::after { top: 0; bottom: 0; right: 0; width: 1mm; }
        .editing [data-item][data-drop="top"]::after { left: 0; right: 0; top: 0; height: 1mm; }
        .editing [data-item][data-drop="bottom"]::after { left: 0; right: 0; bottom: 0; height: 1mm; }
        .edit-add {
            position: absolute; left: 50%; bottom: 5mm; z-index: 6;
            transform: translateX(-50%);
            padding: 2mm 5mm; border-radius: 3mm; cursor: pointer;
            border: 1px dashed rgba(43, 74, 203, .8);
            background: rgba(255, 255, 255, .94); color: #2B4ACB;
            font: 600 10pt/1.2 system-ui, sans-serif;
            box-shadow: 0 1px 6px rgba(0, 0, 0, .15);
        }

        /* График правят таблицей: весь блок — одна кнопка */
        .editable-chart { cursor: pointer; border-radius: 4px; transition: box-shadow .12s; }
        .editable-chart:hover {
            box-shadow: 0 0 0 1.5px #4F6BF0, 0 0 0 4px rgba(79, 107, 240, .22);
            background-color: rgba(79, 107, 240, .04);
        }

        /* Перетаскивание миниатюр: куда встанет слайд */
        .thumb[draggable="true"] { cursor: grab; }
        .thumb[data-dragging="true"] { opacity: .4; }
        .thumb[data-drop="before"] { box-shadow: 0 -3px 0 #2B4ACB; }
        .thumb[data-drop="after"] { box-shadow: 0 3px 0 #2B4ACB; }
    `;

    for (const root of [stageShadow, railShadow]) {
        styles.forEach((style) => root.appendChild(style.cloneNode(true)));

        const own = document.createElement('style');
        own.textContent = layout;
        root.appendChild(own);
    }

    // Обычно слайды лежат в контейнере .deck — он несёт атрибуты
    // оформления. Если его нет, берём тело документа: так просмотр
    // переживает и старую разметку из кэша.
    const source = parsed.querySelector('.deck') ?? parsed.body;

    if (!source || !source.querySelector('.slide')) {
        failed.value = true;
        loading.value = false;

        return;
    }

    deck = source.cloneNode(true) as HTMLElement;
    deck.classList.add('deck', 'deck--screen');
    applyLook(deck);
    stageShadow.appendChild(deck);

    slides = Array.from(deck.querySelectorAll<HTMLElement>('.slide'));
    total.value = slides.length;

    if (props.rail) {
        buildThumbs();
    } else {
        thumbs = [];
    }

    if (props.editable) {
        makeEditable(deck);
        pinActive();
    }

    show(Math.min(props.active ?? index.value, slides.length - 1));
    fit();

    loading.value = false;
}

/* ---------- Перетаскивание миниатюр ---------- */

let dragFrom: number | null = null;

function dragThumb(box: HTMLElement, i: number) {
    box.draggable = true;

    box.addEventListener('dragstart', (event) => {
        dragFrom = i;
        event.dataTransfer?.setData('text/plain', String(i));

        if (event.dataTransfer) event.dataTransfer.effectAllowed = 'move';

        box.dataset.dragging = 'true';
    });

    box.addEventListener('dragover', (event) => {
        if (dragFrom === null) return;

        event.preventDefault();
        thumbs.forEach((thumb) => delete thumb.dataset.drop);

        if (dragFrom !== i)
            box.dataset.drop = dragFrom < i ? 'after' : 'before';
    });

    box.addEventListener('drop', (event) => {
        event.preventDefault();

        const from = dragFrom;

        dragFrom = null;
        thumbs.forEach((thumb) => {
            delete thumb.dataset.drop;
            delete thumb.dataset.dragging;
        });

        if (from === null || from === i) return;

        // Показываем перенесённый слайд, когда придёт новая вёрстка
        index.value = i;
        emit('reorder', { from, to: i });
    });

    box.addEventListener('dragend', () => {
        dragFrom = null;
        thumbs.forEach((thumb) => {
            delete thumb.dataset.drop;
            delete thumb.dataset.dragging;
        });
    });
}

/* ---------- Пункты: убрать и добавить прямо на слайде ---------- */

/*
   У каждого пункта (data-item="bullets.2") — крестик в углу, у слайда
   со списком — «+ Пункт» внизу. Видны при наведении. Последний пункт
   не убрать, сверх того, что вмещает вёрстка (data-max), не добавить.
*/
function addItemControls(el: HTMLElement) {
    el.querySelectorAll<HTMLElement>('.slide').forEach((slide) => {
        // Меню слайда в левом верхнем углу: картинка и фон
        const menu = document.createElement('button');
        menu.type = 'button';
        menu.className = 'edit-slide-menu';
        menu.dataset.slideMenu = '';
        menu.title = 'Картинка и фон слайда';
        menu.setAttribute('aria-label', 'Картинка и фон слайда');
        // Карандаш (как lucide pencil)
        menu.innerHTML =
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.17 6.81a1 1 0 0 0-3.98-3.98L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z"/><path d="m15 5 4 4"/></svg>';
        const tools = document.createElement('div');
        tools.className = 'edit-slide-tools';
        tools.appendChild(menu);

        // Рядом — ИИ: просьба или готовая подсказка для этого слайда
        const ai = document.createElement('button');
        ai.type = 'button';
        ai.className = 'edit-slide-menu';
        ai.dataset.slideAi = '';
        ai.title = 'Править слайд через ИИ';
        ai.setAttribute('aria-label', 'Править слайд через ИИ');
        // Искры (Heroicons sparkles), того же цвета, что карандаш
        ai.innerHTML =
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456ZM16.894 20.567 16.5 21.75l-.394-1.183a2.25 2.25 0 0 0-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 0 0 1.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 0 0 1.423 1.423l1.183.394-1.183.394a2.25 2.25 0 0 0-1.423 1.423Z"/></svg>';
        tools.appendChild(ai);

        // Стрелка вниз у обеих кнопок: по клику — выпадающее меню
        for (const button of [menu, ai]) {
            button.insertAdjacentHTML(
                'beforeend',
                '<svg class="chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>',
            );
        }

        slide.appendChild(tools);

        // Слайд без картинки, но вёрстка её принимает — «+ Картинка»
        if (slide.dataset.canImage === '1') {
            const picture = document.createElement('button');
            picture.type = 'button';
            picture.className = 'edit-image-add';
            picture.dataset.imageAdd = '';
            picture.textContent = '+ Картинка';
            slide.appendChild(picture);
        }

        const list = slide.dataset.list;

        if (list !== 'bullets' && list !== 'stats') return;

        const items = slide.querySelectorAll<HTMLElement>(
            `[data-item^="${list}."]`,
        );
        const max = Number(slide.dataset.max ?? 6);
        const noun = list === 'stats' ? 'показатель' : 'пункт';

        if (items.length > 1) {
            items.forEach((item) => {
                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'edit-remove';
                remove.dataset.remove = item.dataset.item ?? '';
                remove.title = `Убрать ${noun}`;
                remove.setAttribute('aria-label', `Убрать ${noun}`);
                // Крестик картинкой, а не символом «×»: у символа своя
                // линия шрифта, и в кружке он съезжал вниз
                remove.innerHTML =
                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M7 7l10 10M17 7 7 17"/></svg>';
                item.appendChild(remove);

                // Ручка — перетащить пункт на другое место
                const grip = document.createElement('button');
                grip.type = 'button';
                grip.className = 'edit-grip';
                grip.draggable = true;
                grip.dataset.grip = item.dataset.item ?? '';
                grip.title = `Перетащите, чтобы поменять порядок`;
                grip.setAttribute('aria-label', `Перетащить ${noun}`);
                grip.innerHTML =
                    '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="6" r="1.6"/><circle cx="15" cy="6" r="1.6"/><circle cx="9" cy="12" r="1.6"/><circle cx="15" cy="12" r="1.6"/><circle cx="9" cy="18" r="1.6"/><circle cx="15" cy="18" r="1.6"/></svg>';
                item.appendChild(grip);
            });
        }

        if (items.length < max) {
            const add = document.createElement('button');
            add.type = 'button';
            add.className = 'edit-add';
            add.dataset.add = `${list}.${items.length}`;
            add.textContent = `+ ${noun[0].toUpperCase()}${noun.slice(1)}`;
            slide.appendChild(add);
        }
    });
}

/*
   Мгновенный отклик кнопок «×» и «+ Пункт»: правим DOM слайда сами,
   а точная вёрстка с сервера придёт следом и заменит его. Возвращает
   false, если менять нечего (последний пункт, вёрстка заполнена).
*/
function itemsOnSlide(
    slide: HTMLElement,
    list: string,
    action: 'add' | 'remove',
    index: number,
    max: number,
): boolean {
    const items = Array.from(
        slide.querySelectorAll<HTMLElement>(`[data-item^="${list}."]`),
    );

    if (action === 'remove') {
        if (items.length <= 1) return false;

        items[index]?.remove();
    } else {
        if (items.length >= max) return false;

        const last = items[items.length - 1];

        if (last) {
            const copy = last.cloneNode(true) as HTMLElement;
            copy.dataset.item = `${list}.${items.length}`;
            copy.querySelectorAll('.edit-remove').forEach((b) => b.remove());
            copy.querySelectorAll<HTMLElement>('[data-edit]').forEach(
                (field) => {
                    field.textContent = '';
                    field.dataset.edit = (field.dataset.edit ?? '').replace(
                        `${list}.${items.length - 1}.`,
                        `${list}.${items.length}.`,
                    );
                },
            );
            // Номер у копии — следующий; значок и точку оставляем как есть,
            // точную вёрстку пришлёт сервер
            const mark = copy.querySelector<HTMLElement>('.bullet-mark');

            if (
                mark &&
                !mark.querySelector('svg') &&
                /^\d+$/.test(mark.textContent?.trim() ?? '')
            ) {
                mark.textContent = String(items.length + 1);
            }

            last.after(copy);
        }
    }

    const count = items.length + (action === 'add' ? 1 : -1);
    const add = slide.querySelector<HTMLElement>(':scope > .edit-add');

    if (add) {
        add.dataset.add = `${list}.${count}`;
        add.hidden = count >= max;
    }

    return true;
}

/*
   Порядок пунктов — перетаскиванием за ручку. Бросить можно только
   на пункт того же слайда и того же списка. Сразу переставляем узел
   в DOM, точная вёрстка с номерами придёт с сервера следом.
*/
function dragItems(el: HTMLElement) {
    let from: HTMLElement | null = null;

    const clear = () => {
        el.querySelectorAll<HTMLElement>('[data-item]').forEach((item) => {
            delete item.dataset.drop;
            delete item.dataset.dragging;
        });
    };

    const targetOf = (event: Event): HTMLElement | null => {
        const target = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-item]',
        );

        if (!from || !target || target === from) return null;

        const [listA] = (from.dataset.item ?? '').split('.');
        const [listB] = (target.dataset.item ?? '').split('.');
        const same =
            listA === listB &&
            from.closest('.slide') === target.closest('.slide');

        return same ? target : null;
    };

    const indexOf = (item: HTMLElement) =>
        Number((item.dataset.item ?? '').split('.')[1] ?? 0);

    el.addEventListener('dragstart', (event) => {
        const grip = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-grip]',
        );

        if (!grip) return;

        from = grip.closest<HTMLElement>('[data-item]');

        if (!from || !event.dataTransfer) return;

        event.stopPropagation();
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', from.dataset.item ?? '');
        // Картинкой перетаскивания остаётся сама ручка: слайд уменьшен
        // через transform, и снимок пункта вышел бы в полный размер
        from.dataset.dragging = 'true';
    });

    el.addEventListener('dragover', (event) => {
        const target = targetOf(event);

        if (!target || !from) return;

        event.preventDefault();

        if (event.dataTransfer) event.dataTransfer.dropEffect = 'move';

        el.querySelectorAll<HTMLElement>('[data-drop]').forEach(
            (item) => delete item.dataset.drop,
        );
        // Пункты в ряд (этапы, карточки) или столбиком (список)
        const a = from.getBoundingClientRect();
        const b = target.getBoundingClientRect();
        const inRow = Math.abs(a.top - b.top) < b.height / 2;
        const after = indexOf(from) < indexOf(target);

        target.dataset.drop = inRow
            ? after
                ? 'right'
                : 'left'
            : after
              ? 'bottom'
              : 'top';
    });

    el.addEventListener('drop', (event) => {
        const target = targetOf(event);
        const source = from;

        from = null;
        clear();

        if (!target || !source) return;

        event.preventDefault();

        const slide = target.closest<HTMLElement>('.slide');
        const [list] = (source.dataset.item ?? '').split('.');
        const a = indexOf(source);
        const b = indexOf(target);

        if (!slide || (list !== 'bullets' && list !== 'stats')) return;

        if (a < b) target.after(source);
        else target.before(source);

        emit('items', {
            slide: Number(slide.dataset.n),
            list,
            action: 'move',
            index: a,
            to: b,
            max: Number(slide.dataset.max ?? 6),
        });
    });

    el.addEventListener('dragend', () => {
        from = null;
        clear();
    });
}

/* ---------- Правка текста прямо на слайде ---------- */

let renderPending = false;

function typingOnSlide(): boolean {
    const focused = stageShadow?.activeElement as HTMLElement | null;

    return !!focused?.dataset?.edit;
}

/*
   Тексты, помеченные сервером (data-edit="bullets.1.title"), становятся
   редактируемыми. Каждая буква уходит в черновик редактора — поле формы
   и список слайдов обновляются сразу, а вёрстка с сервера ждёт, пока
   человек не уйдёт из текста.
*/
function setEditable(el: HTMLElement, on: boolean) {
    // Кнопки «убрать» и «+ пункт» видны только в правке, не в показе
    el.classList.toggle('editing', on);

    el.querySelectorAll<HTMLElement>('[data-edit]').forEach((field) => {
        if (on) {
            field.setAttribute('contenteditable', 'plaintext-only');
            field.setAttribute('spellcheck', 'true');
        } else {
            field.removeAttribute('contenteditable');
        }
    });
}

/* В показе на весь экран слайды только листают — править нечего */
watch(presenting, (on) => {
    if (props.editable && deck) setEditable(deck, !on);
});

/* ---------- Три точки у текста: оформление блока ---------- */

function toHex(rgb: string): string {
    const m = rgb.match(/\d+/g);

    if (!m || m.length < 3) return '#000000';

    return (
        '#' +
        m
            .slice(0, 3)
            .map((n) => Number(n).toString(16).padStart(2, '0'))
            .join('')
    );
}

let pinActive: () => void = () => undefined;
let onPageScroll: () => void = () => undefined;

/* capture — чтобы ловить прокрутку любого контейнера, а не только окна:
   страница может прокручиваться внутри обёртки макета */
const pageScroll = () => onPageScroll();

watch(
    () => props.activeField,
    () => pinActive(),
    { deep: true },
);

function addFormatHandle(el: HTMLElement) {
    if (!stageShadow) return;

    const handle = document.createElement('button');
    handle.type = 'button';
    handle.className = 'fx-handle';
    handle.dataset.fxHandle = '';
    handle.title = 'Оформление текста';
    handle.setAttribute('aria-label', 'Оформление текста');
    handle.innerHTML =
        '<svg viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>';
    stageShadow.appendChild(handle);

    let field: HTMLElement | null = null;
    let hideTimer: number | undefined;

    const hide = () => {
        // Панель оформления открыта — точки остаются у её текста
        if (props.activeField) return pinActive();

        handle.style.display = 'none';
        field = null;
    };

    const hideSoon = () => {
        window.clearTimeout(hideTimer);
        hideTimer = window.setTimeout(hide, 450);
    };

    const place = (target: HTMLElement) => {
        const box = target.getBoundingClientRect();

        handle.style.display = 'flex';
        handle.style.left = `${box.left - 30}px`;
        handle.style.top = `${box.top + Math.min(box.height, 40) / 2 - 13}px`;
    };

    /* Подсветить текст панели и поставить точки рядом — после каждой
       пересборки вёрстки заново: узлы новые */
    pinActive = () => {
        el.querySelectorAll('.fx-target').forEach((node) =>
            node.classList.remove('fx-target'),
        );

        const active = props.activeField;

        if (!active) {
            handle.style.display = 'none';

            return;
        }

        const target = el.querySelector<HTMLElement>(
            `.slide[data-n="${active.slide}"] [data-edit="${CSS.escape(active.path)}"]`,
        );

        if (!target) return;

        target.classList.add('fx-target');
        field = target;
        place(target);
    };

    el.addEventListener('mouseover', (event) => {
        if (presenting.value) return;

        const target = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-edit]',
        );

        // Пока открыта панель оформления, точки стоят у её текста
        if (props.activeField) return;

        // Ушли с текста на пустое место слайда — точки прячем
        if (!target) return hideSoon();

        window.clearTimeout(hideTimer);
        field = target;
        place(target);
    });

    el.addEventListener('mouseleave', hideSoon);
    handle.addEventListener('mouseenter', () => window.clearTimeout(hideTimer));
    handle.addEventListener('mouseleave', hideSoon);
    // Прокрутили страницу — точки стоят там, где был текст: прячем, а у
    // текста открытой панели оформления — переставляем следом за ним
    onPageScroll = () => {
        if (props.activeField) pinActive();
        else hide();
    };

    handle.addEventListener('click', (event) => {
        event.stopPropagation();

        const slide = field?.closest<HTMLElement>('.slide')?.dataset.n;
        const path = field?.dataset.edit;

        if (!field || slide === undefined || !path) return;

        // Курсор из текста убираем: пока он там, просмотр не пересобирается,
        // и оформление из панели не было бы видно
        (stageShadow?.activeElement as HTMLElement | null)?.blur?.();

        const box = field.getBoundingClientRect();
        const css = getComputedStyle(field);
        const lines = css.textDecorationLine;

        emit('format', {
            slide: Number(slide),
            path,
            left: box.left,
            top: box.top,
            bottom: box.bottom,
            computed: {
                bold: Number(css.fontWeight) >= 600,
                italic: css.fontStyle === 'italic',
                underline: lines.includes('underline'),
                strike: lines.includes('line-through'),
                align: css.textAlign,
                color: toHex(css.color),
            },
        });
    });
}

function makeEditable(el: HTMLElement) {
    setEditable(el, !presenting.value);
    addFormatHandle(el);

    addItemControls(el);

    el.querySelectorAll<HTMLElement>('.chart-body').forEach((body) => {
        body.classList.add('editable-chart');
        body.title = 'Нажмите, чтобы поправить данные графика';
    });

    // Источники правят в окне, как данные графика
    el.querySelectorAll<HTMLElement>('ol.sources').forEach((list) => {
        list.classList.add('editable-chart');
        list.title = 'Нажмите, чтобы поправить источники';
    });

    dragItems(el);

    el.addEventListener('click', (event) => {
        if (presenting.value) return;

        const menuButton = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-slide-menu], [data-slide-ai]',
        );
        const menuOf = menuButton?.closest<HTMLElement>('.slide')?.dataset.n;

        if (menuButton && menuOf !== undefined) {
            event.stopPropagation();

            const box = menuButton.getBoundingClientRect();

            const at = {
                slide: Number(menuOf),
                left: box.left,
                top: box.top,
                bottom: box.bottom,
            };

            if (menuButton.dataset.slideAi !== undefined) emit('ai', at);
            else emit('menu', at);

            return;
        }

        const picture = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-image-add]',
        );
        const pictureOf = picture?.closest<HTMLElement>('.slide')?.dataset.n;

        if (picture && pictureOf !== undefined) {
            event.stopPropagation();
            emit('image', Number(pictureOf));

            return;
        }

        const control = (event.target as HTMLElement).closest?.<HTMLElement>(
            '[data-remove], [data-add]',
        );
        const owner = control?.closest<HTMLElement>('.slide')?.dataset.n;

        if (control && owner !== undefined) {
            event.stopPropagation();

            const [list, index] = (
                control.dataset.remove ??
                control.dataset.add ??
                ''
            ).split('.');

            if (list === 'bullets' || list === 'stats') {
                const slideEl = control.closest<HTMLElement>('.slide');
                const max = Number(slideEl?.dataset.max ?? 6);
                const action = control.dataset.remove ? 'remove' : 'add';

                // Сразу показываем результат на слайде, не дожидаясь
                // вёрстки с сервера: иначе клик казался потерянным
                if (
                    slideEl &&
                    !itemsOnSlide(
                        slideEl,
                        list,
                        action,
                        Number(index ?? 0),
                        max,
                    )
                ) {
                    return;
                }

                emit('items', {
                    slide: Number(owner),
                    list,
                    action,
                    index: Number(index ?? 0),
                    max,
                });
            }

            return;
        }

        const sources = (event.target as HTMLElement).closest?.('ol.sources');
        const sourcesOf = sources?.closest<HTMLElement>('.slide')?.dataset.n;

        if (sources && sourcesOf !== undefined) {
            // В правке ссылка не уводит со страницы — открывает окно
            event.preventDefault();
            emit('sources', Number(sourcesOf));

            return;
        }

        const body = (event.target as HTMLElement).closest?.('.chart-body');
        const slide = body?.closest<HTMLElement>('.slide')?.dataset.n;

        if (body && slide !== undefined) emit('chart', Number(slide));
    });

    el.addEventListener('input', (event) => {
        const field = event.target as HTMLElement;
        const path = field.dataset?.edit;
        const slide = field.closest<HTMLElement>('.slide')?.dataset.n;

        if (!path || slide === undefined) return;

        emit('edit', {
            slide: Number(slide),
            path,
            // Переносы строк живут только в тексте текстового слайда
            value:
                path === 'body'
                    ? (field.innerText ?? '').replace(/\n{3,}/g, '\n\n')
                    : (field.innerText ?? '').replace(/\s*\n\s*/g, ' '),
        });
    });

    el.addEventListener('keydown', (event) => {
        const field = event.target as HTMLElement;

        if (!field.dataset?.edit) return;

        // Перенос строки нужен только в тексте текстового слайда (body),
        // и там Enter — новая строка. В остальном Enter и Esc — готово
        const multiline = field.dataset.edit === 'body';

        if (event.key === 'Escape' || (event.key === 'Enter' && !multiline)) {
            event.preventDefault();
            field.blur();
        }
    });

    el.addEventListener('focusout', () => {
        // Фокус мог перейти в соседний текст того же слайда — тогда ждём дальше
        window.setTimeout(() => {
            if (renderPending && !typingOnSlide()) {
                renderPending = false;
                render();
            }
        }, 0);
    });
}

function applyLook(el: HTMLElement) {
    if (props.theme) el.dataset.theme = props.theme;
    if (props.palette) el.dataset.palette = props.palette;
    if (props.deckStyle) el.dataset.style = props.deckStyle;
}

/** Миниатюра — клон настоящего слайда, уменьшенный трансформацией */
function buildThumbs() {
    if (!railShadow) return;

    const rail = document.createElement('div');
    rail.className = 'rail deck';

    /*
       Оформление ленте достаётся от вёрстки сервера, как и сцене.
       Раньше бралось только из пропсов: где их не передают (просмотр
       в админке), у миниатюр не было гаммы — обложка и итог выходили
       белыми, а у матрицы пропадала заливка.
    */
    for (const key of ['theme', 'palette', 'style'] as const) {
        const value = deck?.dataset[key];

        if (value) rail.dataset[key] = value;
    }

    applyLook(rail);

    const width = thumbWidth();
    const scale = width / slideWidth;
    thumbs = [];
    thumbPx.value = width;
    thumbH.value = Math.round(slideHeight * scale);

    slides.forEach((slide, i) => {
        /*
           В правке миниатюры перетаскивают. Кнопку Safari и Firefox
           тащить не дают (draggable у <button> там не работает), поэтому
           в правке это блок с ролью кнопки — нажимается и с клавиатуры
        */
        const box = document.createElement(props.editable ? 'div' : 'button');
        box.className = 'thumb';

        if (box instanceof HTMLButtonElement) {
            box.type = 'button';
        } else {
            box.setAttribute('role', 'button');
            box.tabIndex = 0;
            box.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    box.click();
                }
            });
        }
        box.style.width = `${width}px`;
        box.style.height = `${Math.round(slideHeight * scale)}px`;
        box.setAttribute('aria-label', `Слайд ${i + 1}`);

        const clone = slide.cloneNode(true) as HTMLElement;
        clone.classList.remove('is-active');
        // Миниатюра — кнопка выбора слайда. Ссылки из слайда
        // источников внутри неё уводили бы со страницы
        clone.querySelectorAll('a').forEach((a) => a.removeAttribute('href'));
        clone.style.transform = `scale(${scale})`;
        box.appendChild(clone);

        box.addEventListener('click', () => {
            show(i);
            sheet.value = false;
        });

        if (props.editable) dragThumb(box, i);
        const row = document.createElement('div');
        row.className = 'thumb-row';

        const num = document.createElement('span');
        num.className = 'thumb-num';
        num.textContent = String(i + 1);

        row.append(num, box);
        rail.appendChild(row);
        thumbs.push(box);
    });

    railShadow.appendChild(rail);
}

function show(next: number) {
    if (!slides.length) return;

    index.value = Math.max(0, Math.min(slides.length - 1, next));

    slides.forEach((slide, i) =>
        slide.classList.toggle('is-active', i === index.value),
    );
    thumbs.forEach((thumb, i) =>
        thumb.setAttribute(
            'aria-current',
            i === index.value ? 'true' : 'false',
        ),
    );

    thumbs[index.value]?.scrollIntoView({ block: 'nearest' });

    if (index.value !== props.active) emit('update:active', index.value);
}

/** Слайд не резиновый: подгоняем масштабом по меньшей стороне */
function fit() {
    if (!stage.value || !slides.length) return;

    // Снизу оставляем полосу под кнопки листания, иначе слайд
    // наезжает на них на невысоком окне
    const box = stage.value.getBoundingClientRect();
    const reserve = presenting.value ? 0 : props.controls ? 72 : 24;
    const scale = Math.min(
        (box.width - (presenting.value ? 0 : 32)) / slideWidth,
        (box.height - reserve) / slideHeight,
    );

    slides.forEach((slide) => {
        slide.style.transform = `scale(${Math.max(scale, 0.05)})`;
    });

    // Лента вровень со слайдом: верх слайда — по центру поля над кнопками
    // (у поля снизу pb-12), у ленты свой отступ 8px
    if (props.alignRail && railHost.value) {
        const field = box.height - (props.controls ? 48 : 24);
        const top = (field - slideHeight * Math.max(scale, 0.05)) / 2;
        railHost.value.style.paddingTop =
            presenting.value || compact.value
                ? ''
                : `${Math.max(0, Math.round(top - 8))}px`;
    }
}

function keys(event: KeyboardEvent) {
    // В редакторе рядом живут поля ввода: стрелки там двигают курсор,
    // а не слайды
    // Из Shadow DOM событие приходит с узлом-хозяином в target:
    // настоящий источник — первый в composedPath
    const target = (event.composedPath()[0] ??
        event.target) as HTMLElement | null;

    if (
        target?.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target?.tagName ?? '')
    ) {
        return;
    }

    const step: Record<string, number> = {
        ArrowRight: 1,
        ArrowDown: 1,
        PageDown: 1,
        ArrowLeft: -1,
        ArrowUp: -1,
        PageUp: -1,
    };

    if (presenting.value) {
        if (event.key === 'Escape') return void stopPresenting();

        if ([' ', 'Enter'].includes(event.key)) {
            event.preventDefault();

            return show(index.value + 1);
        }
    }

    if (event.key === 'Home') return show(0);
    if (event.key === 'End') return show(slides.length - 1);
    if (step[event.key] === undefined) return;

    event.preventDefault();
    show(index.value + step[event.key]);
}

/* Смена оформления — это атрибуты на контейнерах, без перезагрузки */
watch(
    () => [props.theme, props.palette, props.deckStyle],
    () => {
        if (deck) applyLook(deck);

        const rail = railShadow?.querySelector<HTMLElement>('.rail');

        if (rail) applyLook(rail);
    },
);

watch(() => [props.src, props.html], load);

/* Внешний список выбрал другой слайд — показываем его */
watch(
    () => props.active,
    (next) => {
        if (next !== undefined && next !== index.value) show(next);
    },
);

/* Смена режима — это другая раскладка миниатюр, то есть пересборка.
   Разметка уже в памяти, в сеть не ходим */
watch(compact, () => {
    sheet.value = false;
    render();
});

onMounted(() => {
    media = window.matchMedia(COMPACT_BELOW);
    narrow.value = media.matches;
    media.addEventListener('change', onMediaChange);

    load();
    window.addEventListener('resize', fit);
    document.addEventListener('scroll', pageScroll, {
        capture: true,
        passive: true,
    });

    // Колонка меняет ширину и без изменения окна: открыли чат, свернули
    // меню. Тогда слайд нужно вписать заново, иначе он вылезает за край
    if (root.value && 'ResizeObserver' in window) {
        resizer = new ResizeObserver(() => fit());
        resizer.observe(root.value);
    }
    document.addEventListener('keydown', keys);
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);
});

let resizer: ResizeObserver | null = null;

onBeforeUnmount(() => {
    resizer?.disconnect();
    document.removeEventListener('scroll', pageScroll, { capture: true });
    media?.removeEventListener('change', onMediaChange);
    window.removeEventListener('resize', fit);
    document.removeEventListener('keydown', keys);
    document.removeEventListener('fullscreenchange', onFullscreenChange);
    document.removeEventListener('webkitfullscreenchange', onFullscreenChange);
});
</script>

<template>
    <div
        ref="root"
        class="flex overflow-hidden"
        :class="[
            presenting
                ? 'fixed inset-0 z-[100] bg-black'
                : ['bg-muted/40', framed && 'border-border rounded-xl border'],
            locked && 'select-none',
        ]"
        @copy="guard"
        @cut="guard"
        @contextmenu="guard"
        @dragstart="guard"
        @selectstart="guard"
    >
        <!--
            Лента миниатюр: свой изолированный корень со стилями слайдов.
            Узел один на оба режима — колонку слева и выдвижную панель.
            Если бы их было два, у каждого был бы свой теневой корень,
            и миниатюры пришлось бы строить дважды.
        -->
        <div
            v-show="rail && !presenting && (!compact || sheet)"
            :class="
                compact
                    ? 'bg-card fixed inset-x-0 bottom-0 z-50 flex max-h-[70vh] flex-col overflow-hidden rounded-t-2xl border-t shadow-2xl'
                    : 'bg-muted/70 border-rule flex w-[140px] flex-none flex-col overflow-hidden border-r'
            "
            :style="
                compact
                    ? { paddingBottom: 'env(safe-area-inset-bottom, 0px)' }
                    : undefined
            "
        >
            <div
                v-if="compact"
                class="bg-card border-rule flex flex-none items-center justify-between border-b px-4 py-3"
            >
                <p class="text-sm font-semibold">Слайды</p>
                <button
                    type="button"
                    class="text-muted-foreground hover:text-foreground cursor-pointer text-sm"
                    @click="sheet = false"
                >
                    Закрыть
                </button>
            </div>

            <!-- Миниатюры прокручиваются, «+ Слайд» под ними закреплён -->
            <div class="min-h-0 flex-1 overflow-y-auto">
                <div ref="railHost" />
            </div>

            <div
                v-if="editable && !presenting"
                class="border-rule flex-none border-t p-2"
            >
                <!-- Ширина и отступ — как у миниатюр: номер 14px + зазор 4px -->
                <button
                    type="button"
                    :style="
                        !compact && thumbPx
                            ? {
                                  width: thumbPx + 'px',
                                  height: thumbH + 'px',
                                  marginLeft: '18px',
                              }
                            : undefined
                    "
                    class="border-action/50 text-action hover:bg-action/10 hover:border-action flex w-full cursor-pointer items-center justify-center rounded-lg border border-dashed px-3 py-2 text-center text-xs leading-snug font-semibold transition-colors"
                    title="Новый слайд после текущего"
                    @click="emit('addSlide')"
                >
                    <span>+ Добавить<br />слайд</span>
                </button>
            </div>
        </div>

        <!-- Затемнение под панелью: отдельным узлом, чтобы нажатие мимо
             миниатюр закрывало её, а не проваливалось на слайд -->
        <div
            v-if="compact && sheet"
            class="fixed inset-0 z-40 bg-black/40"
            @click="sheet = false"
        />

        <!-- Сцена -->
        <div
            ref="stage"
            class="relative min-w-0 flex-1"
            :class="presenting && 'cursor-pointer touch-pan-y'"
            @click="onStageClick"
            @touchstart.passive="onTouchStart"
            @touchmove.passive="onTouchMove"
            @touchend="onTouchEnd"
            @touchcancel="onTouchEnd"
        >
            <div
                ref="stageHost"
                class="absolute inset-0 flex items-center justify-center"
                :class="presenting ? '' : controls ? 'pb-12' : 'p-3'"
            />

            <!-- Во время показа — только счётчик и выход, неярко,
                 чтобы не мешать слайду -->
            <template v-if="presenting">
                <button
                    type="button"
                    class="absolute top-3 right-3 flex size-9 cursor-pointer items-center justify-center rounded-full bg-black/40 text-white/70 transition-colors hover:bg-black/70 hover:text-white"
                    aria-label="Выйти из показа"
                    title="Выйти (Esc)"
                    @click.stop="stopPresenting"
                >
                    <X class="size-5" />
                </button>
                <p
                    class="pointer-events-none absolute right-4 bottom-3 rounded bg-black/40 px-2 py-0.5 text-xs text-white/70 tabular-nums"
                >
                    {{ index + 1 }} / {{ total }}
                </p>
            </template>

            <p
                v-if="failed"
                class="text-muted-foreground absolute inset-0 flex items-center justify-center text-sm"
            >
                Не удалось загрузить слайды
            </p>

            <!-- Управление в пустом поле под слайдом -->
            <div
                v-else-if="controls && !loading && !presenting"
                class="absolute bottom-4 left-1/2 flex -translate-x-1/2 items-center gap-3 whitespace-nowrap"
            >
                <button
                    type="button"
                    class="border-border bg-background/80 text-foreground flex size-8 cursor-pointer items-center justify-center rounded-md border transition-colors disabled:cursor-default disabled:opacity-40"
                    :disabled="index === 0"
                    aria-label="Предыдущий слайд"
                    @click="show(index - 1)"
                >
                    <ChevronLeft class="size-4" />
                </button>

                <!-- В узком режиме счётчик заодно открывает панель
                     с миниатюрами: отдельной кнопке рядом места нет -->
                <!-- whitespace-nowrap обязателен: на 343px ряду не
                     хватает ширины, и дробь ломается на две строки -->
                <button
                    v-if="compact"
                    type="button"
                    class="border-border bg-background/80 text-muted-foreground hover:text-foreground flex h-8 flex-none cursor-pointer items-center gap-1.5 rounded-md border px-2.5 text-sm leading-none whitespace-nowrap tabular-nums"
                    aria-label="Все слайды"
                    @click="sheet = true"
                >
                    <LayoutGrid class="size-3.5 flex-none" />
                    {{ index + 1 }} / {{ total }}
                </button>

                <p
                    v-else
                    class="text-muted-foreground w-14 text-center text-sm tabular-nums"
                >
                    {{ index + 1 }} / {{ total }}
                </p>

                <button
                    type="button"
                    class="border-border bg-background/80 text-foreground flex size-8 cursor-pointer items-center justify-center rounded-md border transition-colors disabled:cursor-default disabled:opacity-40"
                    :disabled="index === total - 1"
                    aria-label="Следующий слайд"
                    @click="show(index + 1)"
                >
                    <ChevronRight class="size-4" />
                </button>

                <button
                    v-if="presentable"
                    type="button"
                    class="border-border bg-background/80 text-foreground flex size-8 cursor-pointer items-center justify-center rounded-md border transition-colors"
                    aria-label="На весь экран"
                    title="На весь экран"
                    @click="present"
                >
                    <Maximize class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
