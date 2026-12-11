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
        /** Редактор: тексты с data-edit правятся прямо на слайде */
        editable?: boolean;
    }>(),
    {
        rail: true,
        controls: true,
        framed: true,
        feed: true,
        locked: false,
        presentable: false,
        editable: false,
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
    /* Нажали на график — данные правят в таблице */
    chart: [number];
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

    const available = window.innerWidth - 16 - 8; // поля панели и зазор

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
        if (typingOnSlide()) {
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
        .thumb[aria-current="true"] { border-color: #2B4ACB; box-shadow: 0 0 0 1px #2B4ACB; }
        .thumb .slide { display: flex; transform-origin: top left; pointer-events: none; }

        /* Правка на слайде: тонкая рамка при наведении, плотнее — когда
           печатают. Выделение текста здесь нужно даже в пробной версии */
        [contenteditable] {
            cursor: text; outline: none; border-radius: 2px;
            -webkit-user-select: text !important; user-select: text !important;
            transition: box-shadow .12s;
        }
        [contenteditable]:hover { box-shadow: 0 0 0 1px rgba(43, 74, 203, .45); }
        [contenteditable]:focus { box-shadow: 0 0 0 2px #2B4ACB; }
        [contenteditable]:empty::before { content: '…'; opacity: .45; }
        [contenteditable][data-placeholder]:empty::before { content: attr(data-placeholder); }
        /* Подсказки для пустых строк видны только в правке */
        [data-placeholder]:empty:not([contenteditable]) { display: none; }

        /* График правят таблицей: весь блок — одна кнопка */
        .editable-chart { cursor: pointer; border-radius: 4px; transition: box-shadow .12s; }
        .editable-chart:hover { box-shadow: 0 0 0 1px rgba(43, 74, 203, .45); }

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

    if (props.editable) makeEditable(deck);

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

function makeEditable(el: HTMLElement) {
    setEditable(el, !presenting.value);

    el.querySelectorAll<HTMLElement>('.chart-body').forEach((body) => {
        body.classList.add('editable-chart');
        body.title = 'Нажмите, чтобы поправить данные графика';
    });

    el.addEventListener('click', (event) => {
        if (presenting.value) return;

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
            value: (field.innerText ?? '').replace(/\s*\n\s*/g, ' '),
        });
    });

    el.addEventListener('keydown', (event) => {
        const field = event.target as HTMLElement;

        if (!field.dataset?.edit) return;

        // Перенос строки в тексте слайда не нужен: Enter и Esc — готово
        if (event.key === 'Enter' || event.key === 'Escape') {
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

    slides.forEach((slide, i) => {
        const box = document.createElement('button');
        box.type = 'button';
        box.className = 'thumb';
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
        rail.appendChild(box);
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
    document.addEventListener('keydown', keys);
    document.addEventListener('fullscreenchange', onFullscreenChange);
    document.addEventListener('webkitfullscreenchange', onFullscreenChange);
});

onBeforeUnmount(() => {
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
                    ? 'bg-card fixed inset-x-0 bottom-0 z-50 max-h-[70vh] overflow-y-auto rounded-t-2xl border-t shadow-2xl'
                    : 'bg-muted/70 border-rule w-[120px] flex-none overflow-y-auto border-r'
            "
            :style="
                compact
                    ? { paddingBottom: 'env(safe-area-inset-bottom, 0px)' }
                    : undefined
            "
        >
            <div
                v-if="compact"
                class="bg-card border-rule sticky top-0 flex items-center justify-between border-b px-4 py-3"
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

            <div ref="railHost" />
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
