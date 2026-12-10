<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import DeckViewer from '@/components/DeckViewer.vue';
import PresentationReview from '@/components/PresentationReview.vue';
import ChartEditor from '@/components/ChartEditor.vue';
import type { ChartData } from '@/components/ChartEditor.vue';
import TemplateCover from '@/components/TemplateCover.vue';
import type { TemplateCard } from '@/components/TemplateCover.vue';
import {
    Check,
    CheckCircle2,
    ChevronLeft,
    Ellipsis,
    Download,
    Link2,
    Lock,
    Maximize,
    Mic,
    Pencil,
    RotateCcw,
    Sparkles,
    Trash2,
    Redo2,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { goal } from '@/lib/metrika';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { SelectNative } from '@/components/ui/select-native';
import { Spinner } from '@/components/ui/spinner';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { slides } from '@/lib/plural';

type Question = {
    key: string | null;
    question: string;
    options: string[];
    answer: string | null;
};

type Theme = {
    key: string;
    name: string;
    note: string;
    style: string;
    font: string;
};

type Palette = {
    key: string;
    name: string;
    note: string;
    accent: string;
    cover: string;
    paper: string;
};

/* Слайд структуры — ровно настолько, насколько его правят на странице */
type OutlineSlide = {
    layout: string;
    heading: string;
    subheading?: string | null;
    bullets?: { title: string; text: string; icon?: string | null }[];
    stats?: { value: string; label: string }[];
    quote?: { text: string; author: string } | null;
    chart?: ChartData | null;
    author?: string | null;
    eyebrow?: string | null;
    hidden?: boolean;
    [key: string]: unknown;
};

type Outline = {
    title?: string;
    subtitle?: string | null;
    slides?: OutlineSlide[];
};

/* Шаг генерации на экране ожидания — его считает сервер */
type Step = { label: string; state: 'done' | 'current' | 'todo' };

type Presentation = {
    id: number;
    title: string;
    topic: string;
    status: string;
    statusLabel: string;
    slideCount: number;
    questions: Question[] | null;
    isPending: boolean;
    /* Слайды, пока презентация собирается: картинки появляются по одной */
    draftPreviewUrl?: string | null;
    isReady: boolean;
    /** null — слайда с источниками нет; иначе показан ли он */
    sourcesSlide: boolean | null;
    steps: Step[] | null;
    error: string | null;
    shareUrl: string | null;
    previewUrl: string | null;
    downloadUrl: string | null;
    speechUrl: string | null;
    editUrl: string | null;
    reviewUrl: string | null;
    rating: number | null;
    review: string | null;
    theme: string;
    palette: string;
    /** Шаблон (config/deck.php → templates); null — оформление собрано вручную */
    template: string | null;
    /** Пробная версия: водяной знак, действия закрыты до оплаты */
    locked: boolean;
    outline: Outline | null;
    /** Сколько шагов можно отменить — по истории версий */
    undoCount: number;
    /** Сколько отменённых шагов можно вернуть */
    redoCount: number;
};

const props = defineProps<{
    presentation: Presentation;
    themes: Theme[];
    palettes: Palette[];
    templates: TemplateCard[];
    /* Правки через ИИ на эту презентацию: лимит по тарифу и сколько было */
    aiEdits: { limit: number; used: number };
    /* Цена самой дешёвой покупки с учётом скидки, без «₽» */
    entryPrice: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Презентации', href: '/presentations' }],
    },
});

const current = ref<Presentation>(props.presentation);

/* ---------- Ответы на уточняющие вопросы ---------- */

const answers = ref<Record<string, string>>({});

/*
   Вопрос про список источников — наш, а не модели, и ответ на него
   почти всегда «нет». Ставим его заранее, чтобы не задерживать
   человека: передумает — нажмёт «Да».
*/
watch(
    () => current.value.questions,
    (questions) => {
        const q = questions?.find((item) => item.key === 'sources');

        if (q && !answers.value.sources && q.options.length) {
            answers.value.sources = q.options[0];
        }
    },
    { immediate: true },
);
const theme = ref(
    props.presentation.theme ?? props.themes[0]?.key ?? 'precise',
);
const palette = ref(
    props.presentation.palette ?? props.palettes[0]?.key ?? 'fog',
);
const sending = ref(false);
const formError = ref<string | null>(null);

const allAnswered = computed(() =>
    (current.value.questions ?? []).every(
        (q, i) => answers.value[q.key ?? String(i)],
    ),
);

function submitAnswers() {
    sending.value = true;
    formError.value = null;

    router.post(
        `/presentations/${current.value.id}/answers`,
        {
            answers: answers.value,
            theme: theme.value,
            palette: palette.value,
        },
        {
            onError: (errors) => {
                formError.value =
                    Object.values(errors)[0] ??
                    'Не получилось отправить. Попробуйте ещё раз.';
            },
            onFinish: () => (sending.value = false),
        },
    );
}

/* ---------- Опрос статуса, пока идёт генерация ---------- */

/*
   Ограничение по времени обязательно: если воркер не запущен или
   упал молча, без него человек будет бесконечно смотреть на
   крутящийся индикатор и не поймёт, что случилось.

   Но считаем не всё время целиком, а время без движения: с поиском
   источников и картинками генерация идёт 4–5 минут, и общий лимит
   в 4 минуты объявлял «затянулось» живой задаче. Пока шаги меняются,
   работа идёт. Зависла — это когда один шаг стоит дольше, чем задаче
   вообще позволено работать (5 минут у воркера плюс запас).
*/
const POLL_INTERVAL = 2500;
const POLL_LIMIT_MS = 4 * 60 * 1000;
const STEP_LIMIT_MS = 6 * 60 * 1000;

let timer: number | undefined;
let progressAt = Date.now();
let progressKey = '';

/** Что считается движением: смена статуса или текущего шага */
const progressOf = (p: Presentation) =>
    p.status + '|' + (p.steps ?? []).map((step) => step.state).join(',');

const stalled = ref(false);
const offline = ref(false);

function stopPolling() {
    window.clearInterval(timer);
    timer = undefined;
}

function startPolling() {
    if (timer) return;

    progressAt = Date.now();
    progressKey = progressOf(current.value);
    stalled.value = false;
    timer = window.setInterval(poll, POLL_INTERVAL);
}

async function poll() {
    if (Date.now() - progressAt > STEP_LIMIT_MS) {
        stopPolling();
        stalled.value = true;

        return;
    }

    let fresh: Presentation;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/status`,
            {
                headers: { Accept: 'application/json' },
            },
        );

        if (!response.ok) return;

        fresh = await response.json();
        offline.value = false;
    } catch {
        // Сеть отвалилась — молчим и пробуем на следующем тике
        offline.value = true;

        return;
    }

    const changed = fresh.status !== current.value.status;
    current.value = fresh;

    const key = progressOf(fresh);

    if (key !== progressKey) {
        progressKey = key;
        progressAt = Date.now();
    }

    // Статус стал конечным — перезагружаем страницу целиком,
    // чтобы подтянуть готовые данные, и прекращаем опрос
    if (changed && !fresh.isPending) {
        stopPolling();

        // Цель Метрики: человек получил готовую презентацию. Именно
        // здесь, а не в момент отправки формы — иначе в цель попадут
        // и неудачные генерации
        if (fresh.isReady) {
            goal('presentation_ready', { slides: fresh.slideCount });
        }

        router.reload();
    }
}

/*
   Inertia не пересоздаёт компонент при переходе на ту же страницу,
   поэтому локальную копию нужно синхронизировать руками. Без этого
   после отправки ответов экран так и остаётся на вопросах.
*/
watch(
    () => props.presentation,
    (fresh) => {
        current.value = fresh;

        if (fresh.isPending) {
            startPolling();
        } else {
            stopPolling();
        }
    },
);

onMounted(() => {
    if (current.value.isPending) {
        startPolling();
    }
});

onBeforeUnmount(stopPolling);

/* ---------- Смена оформления у готовой презентации ---------- */

const switching = ref<string | null>(null);

/*
   Экран перекрашивается мгновенно, а PDF на сервере печатается заново
   и занимает до минуты. Пока он не готов, «Ссылка» и «Скачать PDF»
   отдали бы файл в прежнем оформлении — честнее подождать.
*/
const reprinting = ref(false);

/*
   Номер последнего запроса на смену оформления. Клики идут быстрее,
   чем печатается PDF, поэтому циклов опроса может крутиться несколько.
   Ответ устаревшего цикла вернул бы прежнюю гамму поверх новой — такой
   цикл просто выходит, не трогая экран.
*/
let lookRequest = 0;

async function waitForFile() {
    const request = ++lookRequest;

    reprinting.value = true;

    const startedAt = Date.now();

    while (Date.now() - startedAt < POLL_LIMIT_MS) {
        await new Promise((resolve) => setTimeout(resolve, POLL_INTERVAL));

        try {
            const response = await fetch(
                `/presentations/${current.value.id}/status`,
                { headers: { Accept: 'application/json' } },
            );

            if (!response.ok) continue;

            const fresh = await response.json();

            if (request !== lookRequest) return;

            if (!fresh.isPending) {
                // Забираем свежие ссылки, оформление на экране не трогаем:
                // человек уже видит то, что выбрал, и обе оси выбирает он
                current.value = {
                    ...fresh,
                    theme: current.value.theme,
                    palette: current.value.palette,
                };
                // Шаблон и источники меняют структуру на сервере —
                // подтягиваем её в правку на странице
                syncDraft(fresh.outline);
                break;
            }
        } catch {
            // Сеть моргнула — пробуем на следующем круге
        }
    }

    if (request === lookRequest) {
        reprinting.value = false;
    }
}

/** Файл оформления, соответствующий теме */
function styleOf(themeKey: string): string {
    return props.themes.find((t) => t.key === themeKey)?.style ?? 'precise';
}

/*
   Просмотрщик перекрашивается сам: он следит за темой и гаммой и меняет
   атрибуты на контейнерах со слайдами. Ни запроса, ни перерисовки.
   На сервер уходим отдельно и молча — там перепечатывается PDF, чтобы
   скачанный файл совпадал с тем, что человек видит.

   Обе оси сохраняются одной ручкой: печать всё равно одна.

   Отправку придерживаем: оформление выбирают перебором, щёлкая гаммы
   одну за другой. Слать запрос на каждый клик — это десяток лишних
   перепечаток, каждая со своим запуском Chrome на сервере, и упор
   в ограничение частоты на ровном месте. Ждём, пока человек
   остановится, и сохраняем то, на чём он остановился.
*/
const LOOK_SAVE_DELAY = 900;

let lookTimer: number | undefined;

// Уходим со страницы — отложенное сохранение уже некуда применять
onBeforeUnmount(() => window.clearTimeout(lookTimer));

function switchLook(next: { theme?: string; palette?: string }) {
    const themeKey = next.theme ?? current.value.theme;
    const paletteKey = next.palette ?? current.value.palette;

    if (
        themeKey === current.value.theme &&
        paletteKey === current.value.palette
    ) {
        return;
    }

    current.value = { ...current.value, theme: themeKey, palette: paletteKey };
    switching.value = themeKey + paletteKey;

    window.clearTimeout(lookTimer);
    lookTimer = window.setTimeout(
        () => saveLook(themeKey, paletteKey),
        LOOK_SAVE_DELAY,
    );
}

function saveLook(themeKey: string, paletteKey: string) {
    // XSRF-токен Laravel кладёт в cookie; в заголовок он идёт
    // раскодированным, иначе проверка не сойдётся
    const token = decodeURIComponent(
        document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

    fetch(`/presentations/${current.value.id}/theme`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ theme: themeKey, palette: paletteKey }),
    })
        .catch(() => {
            // Не сохранилось — экран уже перекрашен, но файл останется
            // прежним. Честнее перезагрузить и показать правду.
            router.reload();
        })
        .then(() => waitForFile())
        .finally(() => {
            switching.value = null;
        });
}

/* ---------- Шаблон у готовой презентации ---------- */

/*
   Шаблон меняет не только цвета, но и раскладки слайдов, поэтому
   сервер перекладывает слайды и перепечатывает файл — как со списком
   источников: ждём файл и забираем свежий просмотр.
*/
const templatesOpen = ref(false);

const currentTemplate = computed(
    () => props.templates.find((t) => t.key === current.value.template) ?? null,
);

function applyTemplate(t: TemplateCard) {
    templatesOpen.value = false;

    if (t.key === current.value.template) return;

    current.value = {
        ...current.value,
        template: t.key,
        theme: t.theme,
        palette: t.palette,
    };

    const token = decodeURIComponent(
        document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

    fetch(`/presentations/${current.value.id}/template`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ template: t.key }),
    })
        .then(() => waitForFile())
        .catch(() => router.reload());
}

/* ---------- Слайд с источниками ---------- */

/*
   Слайд не удаляется, а скрывается: передумал — вернул галочку.
   Как и смена оформления, это перепечатка PDF, поэтому дальше тот же
   путь: ждём файл, а потом забираем свежий просмотр уже без слайда.
*/
function toggleSources(visible: boolean) {
    if (current.value.sourcesSlide === visible) return;

    current.value = { ...current.value, sourcesSlide: visible };

    const token = decodeURIComponent(
        document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );

    fetch(`/presentations/${current.value.id}/sources`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ visible }),
    })
        .then(() => waitForFile())
        .catch(() => router.reload());
}

/* ---------- Пробная версия ---------- */

/*
   В пробной версии действия видны там же, где обычно, но закрыты
   замком: человек должен видеть, что именно он получит после оплаты.
   Порядок и подписи — как в открытом ряду.
*/
const lockedActions = [
    { label: 'На весь экран', icon: Maximize, primary: false },
    { label: 'Ссылка', icon: Link2, primary: false },
    { label: 'Речь докладчика', icon: Mic, primary: false },
    { label: 'Скачать PDF', icon: Download, primary: true },
];

const unlocking = ref(false);

/* ---------- Показ на весь экран ---------- */

const viewer = ref<InstanceType<typeof DeckViewer> | null>(null);

function present() {
    viewer.value?.present();
}

function onPresent() {
    goal('presentation_present');
}

/* Купленные генерации есть — закрытые действия открывают полную
   версию сразу, а не отправляют к тарифам */
const page = usePage();
const hasCredits = computed(() => Number(page.props.auth?.credits ?? 0) > 0);

/* Пробует без регистрации: закрытые действия ведут на регистрацию
   (сервер отправит туда и с /billing, и с /edit), а потом — обратно */
const isGuest = computed(() => Boolean(page.props.auth?.isGuest));

/* ---------- Правка прямо на странице ---------- */

/*
   Большинство не замечает кнопку «Редактировать», поэтому править
   можно и здесь: текст — прямо на слайде, порядок — перетаскиванием
   миниатюр, остальное — просьбой к ИИ над слайдами.

   Сохраняется само, через пару секунд тишины: файл после каждого
   сохранения перепечатывается, и печатать его на каждую букву нельзя.
   «Отменить» — шаг назад: сначала несохранённое, потом по истории
   версий на сервере, раз за разом.
*/
const clone = <T>(value: T): T => JSON.parse(JSON.stringify(value)) as T;

const canEdit = computed(
    () =>
        current.value.isReady &&
        !isGuest.value &&
        !!current.value.editUrl &&
        !!current.value.outline?.slides?.length,
);

const draft = ref<Outline | null>(null);
const previewHtml = ref('');
const dirty = ref(false);
const saveState = ref<'idle' | 'saving' | 'saved' | 'error'>('idle');
const saveError = ref<string | null>(null);
const undoCount = ref(props.presentation.undoCount ?? 0);
const redoCount = ref(props.presentation.redoCount ?? 0);
const undoing = ref(false);

/* Сохранённое состояние: к нему откатывает первое «Отменить» */
let saved = '';
/* Номер правки: ответ на устаревшее сохранение не сбрасывает новые */
let revision = 0;
let previewTimer: number | undefined;
let saveTimer: number | undefined;

const SAVE_DELAY = 2000;

function xsrf(): string {
    return decodeURIComponent(
        document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
    );
}

function syncDraft(outline: Outline | null) {
    if (!outline?.slides || dirty.value) return;

    const next = JSON.stringify(outline);

    if (draft.value && next === JSON.stringify(draft.value)) return;

    draft.value = clone(outline);
    saved = next;
    void refreshPreview();
}

async function refreshPreview() {
    if (!draft.value || !current.value.previewUrl) return;

    try {
        const response = await fetch(current.value.previewUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': xsrf(),
            },
            body: JSON.stringify({
                title: draft.value.title ?? current.value.title,
                subtitle: draft.value.subtitle ?? null,
                slides: draft.value.slides,
            }),
        });

        if (response.ok) previewHtml.value = await response.text();
    } catch {
        // Превью не обновилось — на экране остаётся прежнее
    }
}

function changed(now = false) {
    dirty.value = true;
    revision++;
    saveState.value = 'idle';

    window.clearTimeout(previewTimer);
    previewTimer = window.setTimeout(refreshPreview, now ? 0 : 500);

    window.clearTimeout(saveTimer);
    saveTimer = window.setTimeout(() => save(), SAVE_DELAY);
}

async function save(fromAi = false, keepalive = false) {
    if (!draft.value) return;

    window.clearTimeout(saveTimer);

    const sentRevision = revision;
    const sent = JSON.stringify(draft.value);
    const body = {
        title: draft.value.title ?? current.value.title,
        subtitle: draft.value.subtitle ?? null,
        slides: draft.value.slides,
        fromAi,
    };

    saveState.value = 'saving';
    saveError.value = null;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/outline`,
            {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
                // Вкладку закрывают — запрос должен пережить страницу
                keepalive,
            },
        );
        const result = await response.json().catch(() => null);

        if (!response.ok) {
            saveState.value = 'error';
            saveError.value =
                result?.message ?? 'Не получилось сохранить правку.';

            return;
        }

        undoCount.value = result?.undoCount ?? undoCount.value + 1;
        // Новая правка обнуляет «Вернуть» — сервер сделал то же
        redoCount.value = 0;
        saved = sent;

        // Пока шло сохранение, могли поправить ещё — те ждут своей очереди
        if (sentRevision === revision) dirty.value = false;

        saveState.value = 'saved';
        void waitForFile();
    } catch {
        saveState.value = 'error';
        saveError.value = 'Нет связи — правка пока не сохранена.';
    }
}

/* Текст поправили прямо на слайде. Путь — как в структуре */
function editOnSlide(change: { slide: number; path: string; value: string }) {
    const slide = draft.value?.slides?.[change.slide];

    if (!slide) return;

    const [field, n, key] = change.path.split('.');

    if (field === 'heading') slide.heading = change.value;
    else if (field === 'subheading') slide.subheading = change.value || null;
    else if (field === 'author') slide.author = change.value || null;
    else if (field === 'eyebrow') slide.eyebrow = change.value;
    else if (field === 'bullets' && (key === 'title' || key === 'text')) {
        const bullet = slide.bullets?.[Number(n)];

        if (bullet) bullet[key] = change.value;
    } else if (field === 'stats' && (key === 'value' || key === 'label')) {
        const stat = slide.stats?.[Number(n)];

        if (stat) stat[key] = change.value;
    } else if (field === 'quote' && (n === 'text' || n === 'author')) {
        slide.quote = {
            text: slide.quote?.text ?? '',
            author: slide.quote?.author ?? '',
            [n]: change.value,
        };
    } else {
        return;
    }

    // Обложка — это и название презентации
    if (change.slide === 0 && field === 'heading' && draft.value) {
        draft.value.title = change.value;
    }

    changed();
}

/* Номера в просмотре — без скрытых слайдов; в структуре — со скрытыми */
const visible = computed(() =>
    (draft.value?.slides ?? []).flatMap((slide, i) =>
        slide.hidden ? [] : [i],
    ),
);

const viewIndex = ref(0);

function reorder({ from, to }: { from: number; to: number }) {
    const list = draft.value?.slides;
    const a = visible.value[from];
    const b = visible.value[to];

    if (!list || a === undefined || b === undefined) return;

    const [slide] = list.splice(a, 1);
    list.splice(b, 0, slide);
    viewIndex.value = to;

    changed(true);
}

async function undo() {
    if (undoing.value || !draft.value) return;

    // Сначала — то, что ещё не успело сохраниться
    if (dirty.value && saved) {
        window.clearTimeout(saveTimer);
        draft.value = JSON.parse(saved) as Outline;
        dirty.value = false;
        saveState.value = 'idle';
        void refreshPreview();

        return;
    }

    if (undoCount.value > 0) await step('undo');
}

async function redo() {
    // Пока есть несохранённое, возвращать нечего: правка обнулит шаги
    if (undoing.value || dirty.value || redoCount.value < 1) return;

    await step('redo');
}

/* Шаг по истории на сервере: назад или вперёд */
async function step(direction: 'undo' | 'redo') {
    undoing.value = true;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/${direction}`,
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
            },
        );
        const result = await response.json().catch(() => null);

        if (!response.ok) {
            if (direction === 'undo') undoCount.value = 0;
            else redoCount.value = 0;

            return;
        }

        undoCount.value = result.undoCount;
        redoCount.value = result.redoCount;
        draft.value = clone(result.outline as Outline);
        saved = JSON.stringify(draft.value);
        current.value = {
            ...current.value,
            theme: result.theme ?? current.value.theme,
            palette: result.palette ?? current.value.palette,
            template: result.template,
        };
        saveState.value = 'idle';

        await refreshPreview();
        void waitForFile();
    } finally {
        undoing.value = false;
    }
}

/* ---------- Данные графика: таблица в окне ---------- */

const chartSlide = ref<number | null>(null);
const chartDraft = ref<ChartData | null>(null);

function openChart(slide: number) {
    const chart = draft.value?.slides?.[slide]?.chart;

    if (!chart) return;

    chartDraft.value = clone(chart);
    chartSlide.value = slide;
}

function applyChart() {
    const slide =
        chartSlide.value === null
            ? null
            : draft.value?.slides?.[chartSlide.value];

    if (slide && chartDraft.value) {
        slide.chart = clone(chartDraft.value);
        changed(true);
    }

    chartSlide.value = null;
}

const canUndo = computed(() => dirty.value || undoCount.value > 0);
const canRedo = computed(() => !dirty.value && redoCount.value > 0);

/* ⌘Z — отменить, ⇧⌘Z или Ctrl+Y — вернуть, как везде.
   В полях ввода у них своя отмена — туда не лезем */
function undoKey(event: KeyboardEvent) {
    if (!canEdit.value || !(event.metaKey || event.ctrlKey)) return;

    const key = event.key.toLowerCase();
    const isRedo = (key === 'z' && event.shiftKey) || key === 'y';

    if (key !== 'z' && key !== 'y') return;

    const target = (event.composedPath()[0] ?? event.target) as HTMLElement;

    if (
        target?.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target?.tagName ?? '')
    ) {
        return;
    }

    event.preventDefault();
    void (isRedo ? redo() : undo());
}

/* Уходят со страницы с несохранённым — сохраняем сразу */
function flush(event?: Event) {
    if (dirty.value) void save(false, event?.type === 'pagehide');
}

onMounted(() => {
    if (canEdit.value) syncDraft(current.value.outline);

    document.addEventListener('keydown', undoKey);
    window.addEventListener('pagehide', flush);
});

onBeforeUnmount(() => {
    flush();
    window.clearTimeout(previewTimer);
    window.clearTimeout(saveTimer);
    document.removeEventListener('keydown', undoKey);
    window.removeEventListener('pagehide', flush);
});

/* Страница перечиталась (готова после генерации) — берём свежую структуру */
watch(canEdit, (can) => {
    if (can) syncDraft(current.value.outline);
});

/* ---------- Просьба к ИИ над слайдами ---------- */

const aiInstruction = ref('');
const aiScope = ref<'deck' | 'slide'>('deck');
const aiPending = ref(false);
const aiError = ref<string | null>(null);
const aiDone = ref(false);
/* Что из просьбы ИИ сделать не смог: «картинки он не меняет» */
const aiNote = ref<string | null>(null);
const aiLeft = ref(
    Math.max(0, (props.aiEdits?.limit ?? 0) - (props.aiEdits?.used ?? 0)),
);
const aiLimit = computed(() => props.aiEdits?.limit ?? 0);
let aiTimer: number | undefined;

const AI_POLL_MS = 2500;
const AI_POLL_LIMIT_MS = 4 * 60 * 1000;

onBeforeUnmount(() => window.clearTimeout(aiTimer));

async function askAi() {
    const instruction = aiInstruction.value.trim();

    if (!draft.value || !instruction || aiPending.value || aiLeft.value < 1) {
        return;
    }

    aiPending.value = true;
    aiError.value = null;
    aiDone.value = false;
    aiNote.value = null;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/ai-edits`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    instruction,
                    slide:
                        aiScope.value === 'slide'
                            ? (visible.value[viewIndex.value] ?? 0)
                            : null,
                    title: draft.value.title ?? current.value.title,
                    subtitle: draft.value.subtitle ?? null,
                    slides: draft.value.slides,
                }),
            },
        );
        const body = await response.json().catch(() => null);

        if (!response.ok) {
            // Ограничение частоты отвечает по-английски — переводим
            aiError.value =
                body?.message === 'Too Many Attempts.'
                    ? 'Слишком много запросов подряд — подождите минуту.'
                    : (body?.message ??
                      'Не получилось отправить. Попробуйте ещё раз.');
            aiPending.value = false;

            return;
        }

        aiLeft.value = body.left;
        pollAi(body.id, Date.now());
    } catch {
        aiError.value = 'Нет связи. Попробуйте ещё раз.';
        aiPending.value = false;
    }
}

function pollAi(id: number, startedAt: number) {
    aiTimer = window.setTimeout(async () => {
        try {
            const response = await fetch(
                `/presentations/${current.value.id}/ai-edits/${id}`,
                { headers: { Accept: 'application/json' } },
            );
            const body = await response.json();

            if (body.status === 'pending') {
                if (Date.now() - startedAt > AI_POLL_LIMIT_MS) {
                    aiError.value =
                        'Правка затянулась. Обновите страницу через минуту.';
                    aiPending.value = false;

                    return;
                }

                return pollAi(id, startedAt);
            }

            aiLeft.value = body.left;
            aiPending.value = false;

            if (body.status === 'failed' || !body.result || !draft.value) {
                aiError.value = body.error ?? 'Не получилось внести правку.';

                return;
            }

            // Правка ИИ сохраняется сразу: не понравилась — «Отменить»
            draft.value = {
                ...draft.value,
                title: body.result.title || draft.value.title,
                slides: body.result.slides,
            };
            aiInstruction.value = '';
            aiDone.value = true;
            aiNote.value = body.result.note ?? null;
            revision++;
            dirty.value = true;
            await refreshPreview();
            await save(true);
        } catch {
            pollAi(id, startedAt);
        }
    }, AI_POLL_MS);
}

function unlock() {
    unlocking.value = true;
    router.post(
        `/presentations/${current.value.id}/unlock`,
        {},
        { onFinish: () => (unlocking.value = false) },
    );
}

/* ---------- Удаление ---------- */

const deleting = ref(false);

/* Диалог удаления один на две раскладки: на широком экране его
   открывает корзина в ряду кнопок, на узком — пункт меню */
const removing = ref(false);

function destroy() {
    deleting.value = true;
    router.delete(`/presentations/${current.value.id}`, {
        onFinish: () => (deleting.value = false),
    });
}

/* ---------- Публичная ссылка ---------- */

const copied = ref(false);
const copyFailed = ref(false);

/*
   navigator.clipboard существует только в защищённом контексте:
   по http его нет вообще. Поэтому запасной путь через скрытое поле
   и execCommand — он старый, но работает везде.
*/
async function copyToClipboard(text: string): Promise<boolean> {
    if (navigator.clipboard && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);

            return true;
        } catch {
            // Пользователь мог не дать разрешение — пробуем иначе
        }
    }

    const field = document.createElement('textarea');
    field.value = text;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();

    let ok = false;

    try {
        ok = document.execCommand('copy');
    } catch {
        ok = false;
    }

    document.body.removeChild(field);

    return ok;
}

async function copyShare() {
    if (!current.value.shareUrl) return;

    const ok = await copyToClipboard(current.value.shareUrl);

    if (ok) {
        copied.value = true;
        copyFailed.value = false;
        window.setTimeout(() => (copied.value = false), 2000);

        return;
    }

    // Скопировать не вышло — показываем ссылку, чтобы взять руками
    copyFailed.value = true;
}
</script>

<template>
    <Head :title="current.title" />

    <!-- Ширину ограничивают сами экраны: тексту узкая колонка нужна,
         просмотру слайдов — нет -->
    <div class="w-full px-4 py-8">
        <!--
            Возврат к списку. Хлебные крошки в шапке есть, но они мелкие
            и на телефоне их не видно совсем — отсюда человек уходит
            либо кнопкой браузера, либо никак.
        -->
        <Link
            href="/presentations"
            class="text-muted-foreground hover:text-foreground mb-4 inline-flex items-center gap-1.5 text-sm transition-colors"
        >
            <ChevronLeft class="size-4" />
            Все презентации
        </Link>

        <!-- Ждём: готовим вопросы или генерируем -->
        <div
            v-if="current.isPending"
            class="mx-auto flex w-full max-w-3xl flex-col items-center gap-5 text-center"
            :class="current.draftPreviewUrl ? 'py-8' : 'py-24'"
        >
            <template v-if="stalled">
                <p class="text-lg font-medium">Что-то затянулось</p>
                <p
                    class="text-muted-foreground max-w-md text-sm leading-relaxed"
                >
                    Обычно всё занимает меньше пяти минут. Похоже, задача
                    потерялась — можно запустить её заново, генерация при этом
                    не спишется.
                </p>
                <div class="flex gap-2">
                    <Button
                        variant="outline"
                        @click="
                            router.post(`/presentations/${current.id}/retry`)
                        "
                    >
                        <RotateCcw class="size-4" />
                        Запустить заново
                    </Button>
                    <Button variant="ghost" as-child>
                        <Link href="/presentations">К списку</Link>
                    </Button>
                </div>
            </template>

            <template v-else>
                <!-- Пока есть шаги, крутится тот, что идёт сейчас:
                     второй большой индикатор над списком лишний -->
                <Spinner v-if="!current.steps?.length" class="size-7" />
                <div class="space-y-1">
                    <p class="text-lg font-medium">
                        {{ current.statusLabel }}…
                    </p>
                    <p
                        v-if="current.status === 'draft'"
                        class="text-muted-foreground text-sm"
                    >
                        Читаем тему и подбираем вопросы
                    </p>
                </div>

                <!-- Шаги вместо подписей по кругу: картинки рисуются
                     ещё полминуты после структуры, и без списка это
                     время выглядит как зависание -->
                <ol
                    v-if="current.status !== 'draft' && current.steps?.length"
                    class="w-fit space-y-2.5 text-left text-sm"
                    aria-live="polite"
                >
                    <li
                        v-for="step in current.steps"
                        :key="step.label"
                        class="flex items-center gap-2.5 transition-colors"
                        :class="{
                            'text-muted-foreground': step.state === 'done',
                            'font-medium': step.state === 'current',
                            'text-muted-foreground/50': step.state === 'todo',
                        }"
                    >
                        <span
                            class="flex size-4 flex-none items-center justify-center"
                        >
                            <Check
                                v-if="step.state === 'done'"
                                class="size-4 text-emerald-600"
                            />
                            <Spinner
                                v-else-if="step.state === 'current'"
                                class="size-4"
                            />
                            <span
                                v-else
                                class="size-1.5 rounded-full bg-current"
                            />
                        </span>
                        {{ step.label }}
                    </li>
                </ol>

                <p class="text-muted-foreground max-w-md text-sm">
                    {{ current.topic }}
                </p>

                <!-- Текст готов — показываем слайды сразу, а картинки
                     появляются в них по мере готовности: ожидание
                     превращается в «презентация растёт на глазах» -->
                <DeckViewer
                    v-if="current.draftPreviewUrl"
                    :src="current.draftPreviewUrl"
                    :theme="current.theme"
                    :palette="current.palette"
                    :deck-style="styleOf(current.theme)"
                    :locked="current.locked"
                    class="h-[260px] w-full text-left sm:h-[420px]"
                />

                <!-- Два коротких предложения вместо плашки: человеку
                     здесь нужно разрешение уйти и причина ждать,
                     а не абзац, который он не станет читать. -->
                <!-- Гостю письмо не придёт — почты у него нет -->
                <p
                    v-if="current.status !== 'draft' && isGuest"
                    class="text-muted-foreground max-w-sm text-sm leading-relaxed"
                >
                    Обычно это пару минут. Не закрывайте страницу — презентация
                    появится здесь.
                </p>
                <p
                    v-else-if="current.status !== 'draft'"
                    class="text-muted-foreground max-w-sm text-sm leading-relaxed"
                >
                    Обычно это меньше пяти минут. Страницу можно закрыть —
                    пришлём письмо, когда будет готово, и презентация появится в
                    <Link
                        href="/presentations"
                        class="underline underline-offset-2"
                        >списке</Link
                    >.
                </p>
                <p v-if="offline" class="text-muted-foreground text-xs">
                    Связь пропала — ждём восстановления
                </p>
            </template>
        </div>

        <!-- Уточняющие вопросы -->
        <div
            v-else-if="current.questions?.length"
            class="mx-auto w-full max-w-3xl space-y-8"
        >
            <div class="border-rule border-b pb-6">
                <h1 class="text-3xl font-extrabold">Уточним детали</h1>
                <p class="text-muted-foreground mt-1.5 leading-relaxed">
                    Пара ответов — и структура получится точнее.
                </p>
            </div>

            <div class="space-y-7">
                <div
                    v-for="(q, i) in current.questions"
                    :key="q.key ?? i"
                    class="space-y-3"
                >
                    <p class="font-medium">{{ q.question }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="option in q.options"
                            :key="option"
                            type="button"
                            class="border-border cursor-pointer rounded-lg border px-4 py-2 text-left text-sm transition-colors"
                            :class="
                                answers[q.key ?? String(i)] === option
                                    ? 'border-action bg-action text-white'
                                    : 'hover:border-foreground/40'
                            "
                            @click="answers[q.key ?? String(i)] = option"
                        >
                            {{ option }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="space-y-4 border-t pt-6">
                <div class="space-y-2">
                    <p class="font-medium">Тема</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="t in themes"
                            :key="t.key"
                            type="button"
                            class="border-border cursor-pointer rounded-lg border px-4 py-2.5 text-left text-sm transition-colors"
                            :class="
                                theme === t.key
                                    ? 'border-foreground'
                                    : 'hover:border-foreground/40'
                            "
                            @click="theme = t.key"
                        >
                            {{ t.name }}
                            <span class="text-muted-foreground block text-xs">
                                {{ t.note }}
                            </span>
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <p class="font-medium">Цветовая гамма</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="p in palettes"
                            :key="p.key"
                            type="button"
                            :title="p.note"
                            class="border-border flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-sm transition-colors"
                            :class="
                                palette === p.key
                                    ? 'border-foreground'
                                    : 'hover:border-foreground/40'
                            "
                            @click="palette = p.key"
                        >
                            <span class="flex gap-1">
                                <span
                                    class="size-4 rounded-full"
                                    :style="{ background: p.cover }"
                                />
                                <span
                                    class="size-4 rounded-full"
                                    :style="{ background: p.accent }"
                                />
                            </span>
                            {{ p.name }}
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-4 border-t pt-6">
                <p v-if="formError" class="text-destructive flex-1 text-sm">
                    {{ formError }}
                </p>
                <Button
                    size="lg"
                    :disabled="!allAnswered || sending"
                    @click="submitAnswers"
                >
                    {{ sending ? 'Отправляем…' : 'Собрать презентацию' }}
                </Button>
            </div>
        </div>

        <!-- Готово -->
        <!-- Поля по бокам только на широких экранах: на телефоне
             они съели бы и без того узкую колонку -->
        <div v-else-if="current.isReady" class="space-y-6 lg:px-16">
            <!-- Кнопки строкой выше заголовка: их подписи меняются
                 («Скачать PDF» → «Обновляем файл…»), и в одной строке
                 с заголовком они отбирали бы у него ширину -->
            <div class="space-y-3">
                <div
                    v-if="current.locked"
                    class="hidden flex-wrap justify-end gap-2 sm:flex"
                >
                    <Button
                        v-if="current.editUrl"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link :href="current.editUrl">
                            <Pencil class="size-4" />
                            Редактировать
                        </Link>
                    </Button>

                    <!-- Закрытые действия: видны, но ведут к тарифам -->
                    <TooltipProvider :delay-duration="150">
                        <Tooltip
                            v-for="action in lockedActions"
                            :key="action.label"
                        >
                            <TooltipTrigger as-child>
                                <!-- Есть купленные генерации — открываем
                                     полную версию сразу, без тарифов -->
                                <Button
                                    v-if="hasCredits"
                                    :variant="
                                        action.primary ? 'default' : 'outline'
                                    "
                                    size="sm"
                                    class="relative opacity-50 transition-opacity hover:opacity-80"
                                    :disabled="unlocking"
                                    @click="unlock"
                                >
                                    <component
                                        :is="action.icon"
                                        class="size-4"
                                    />
                                    {{ action.label }}
                                    <span
                                        class="bg-foreground text-background pointer-events-none absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full"
                                    >
                                        <Lock class="size-2.5" />
                                    </span>
                                </Button>
                                <Button
                                    v-else
                                    :variant="
                                        action.primary ? 'default' : 'outline'
                                    "
                                    size="sm"
                                    class="relative opacity-50 transition-opacity hover:opacity-80"
                                    as-child
                                >
                                    <Link :href="`/billing?for=${current.id}`">
                                        <component
                                            :is="action.icon"
                                            class="size-4"
                                        />
                                        {{ action.label }}
                                        <span
                                            class="bg-foreground text-background pointer-events-none absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full"
                                        >
                                            <Lock class="size-2.5" />
                                        </span>
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                {{
                                    isGuest
                                        ? 'Зарегистрируйтесь — это бесплатно'
                                        : hasCredits
                                          ? 'Открыть полную версию за 1 генерацию'
                                          : `Открыть за ${props.entryPrice} ₽`
                                }}
                            </TooltipContent>
                        </Tooltip>
                    </TooltipProvider>

                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Удалить презентацию"
                        @click="removing = true"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>

                <div v-else class="hidden flex-wrap justify-end gap-2 sm:flex">
                    <Button
                        v-if="current.editUrl"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link :href="current.editUrl">
                            <Pencil class="size-4" />
                            Редактировать
                        </Link>
                    </Button>
                    <!-- Для выступления: слайды на весь экран прямо здесь,
                         без скачивания и чужих смотрелок PDF -->
                    <Button variant="outline" size="sm" @click="present">
                        <Maximize class="size-4" />
                        На весь экран
                    </Button>
                    <!-- Пока файл печатается, по ссылке ещё прошлое
                         оформление: дать её сейчас значит отправить
                         человека смотреть старую версию -->
                    <Button
                        variant="outline"
                        size="sm"
                        :disabled="reprinting"
                        :title="reprinting ? 'Файл ещё печатается' : undefined"
                        @click="copyShare"
                    >
                        <Link2 class="size-4" />
                        {{ copied ? 'Скопировано' : 'Ссылка' }}
                    </Button>
                    <!-- Речь печатается на лету, поэтому ссылка ведёт
                         прямо на маршрут: пара секунд ожидания браузера.
                         Открываем во вкладке — читать, а не складывать -->
                    <Button
                        v-if="current.speechUrl"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <a
                            :href="current.speechUrl"
                            target="_blank"
                            rel="noopener"
                        >
                            <Mic class="size-4" />
                            Речь докладчика
                        </a>
                    </Button>
                    <Button
                        size="sm"
                        as-child
                        :class="reprinting && 'pointer-events-none opacity-50'"
                        :title="reprinting ? 'Файл ещё печатается' : undefined"
                    >
                        <a :href="current.downloadUrl!">
                            <Download class="size-4" />
                            {{ reprinting ? 'Обновляем файл…' : 'Скачать PDF' }}
                        </a>
                    </Button>

                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Удалить презентацию"
                        @click="removing = true"
                    >
                        <Trash2 class="size-4" />
                    </Button>
                </div>

                <!--
                    На узком экране те же действия — списком в меню.
                    В ряд они не помещаются: пять подписей переносятся
                    в три строки и занимают пол-экрана выше заголовка.
                -->
                <DropdownMenu>
                    <DropdownMenuTrigger as-child>
                        <Button
                            variant="outline"
                            class="w-full justify-between sm:hidden"
                        >
                            Действия
                            <Ellipsis class="size-5" />
                        </Button>
                    </DropdownMenuTrigger>

                    <DropdownMenuContent
                        align="end"
                        class="w-[calc(100vw-2rem)] max-w-xs sm:hidden"
                    >
                        <template v-if="current.locked">
                            <DropdownMenuItem v-if="current.editUrl" as-child>
                                <Link :href="current.editUrl">
                                    <Pencil class="size-4" />
                                    Редактировать
                                </Link>
                            </DropdownMenuItem>

                            <template v-if="hasCredits">
                                <DropdownMenuItem
                                    v-for="action in lockedActions"
                                    :key="action.label"
                                    class="text-muted-foreground"
                                    :disabled="unlocking"
                                    @select="unlock"
                                >
                                    <component
                                        :is="action.icon"
                                        class="size-4"
                                    />
                                    {{ action.label }}
                                    <Lock class="ml-auto size-3.5" />
                                </DropdownMenuItem>
                            </template>
                            <template v-else>
                                <DropdownMenuItem
                                    v-for="action in lockedActions"
                                    :key="action.label"
                                    class="text-muted-foreground"
                                    as-child
                                >
                                    <Link :href="`/billing?for=${current.id}`">
                                        <component
                                            :is="action.icon"
                                            class="size-4"
                                        />
                                        {{ action.label }}
                                        <Lock class="ml-auto size-3.5" />
                                    </Link>
                                </DropdownMenuItem>
                            </template>
                        </template>

                        <template v-else>
                            <DropdownMenuItem v-if="current.editUrl" as-child>
                                <Link :href="current.editUrl">
                                    <Pencil class="size-4" />
                                    Редактировать
                                </Link>
                            </DropdownMenuItem>

                            <DropdownMenuItem @select="present">
                                <Maximize class="size-4" />
                                На весь экран
                            </DropdownMenuItem>

                            <DropdownMenuItem
                                :disabled="reprinting"
                                @select="copyShare"
                            >
                                <Link2 class="size-4" />
                                {{
                                    copied
                                        ? 'Скопировано'
                                        : 'Скопировать ссылку'
                                }}
                            </DropdownMenuItem>

                            <DropdownMenuItem v-if="current.speechUrl" as-child>
                                <a
                                    :href="current.speechUrl"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <Mic class="size-4" />
                                    Речь докладчика
                                </a>
                            </DropdownMenuItem>

                            <DropdownMenuItem :disabled="reprinting" as-child>
                                <a :href="current.downloadUrl!">
                                    <Download class="size-4" />
                                    {{
                                        reprinting
                                            ? 'Обновляем файл…'
                                            : 'Скачать PDF'
                                    }}
                                </a>
                            </DropdownMenuItem>
                        </template>

                        <DropdownMenuSeparator />

                        <DropdownMenuItem
                            variant="destructive"
                            @select="removing = true"
                        >
                            <Trash2 class="size-4" />
                            Удалить
                        </DropdownMenuItem>
                    </DropdownMenuContent>
                </DropdownMenu>

                <Dialog
                    :open="chartSlide !== null"
                    @update:open="!$event && (chartSlide = null)"
                >
                    <DialogContent
                        class="max-h-[90vh] overflow-y-auto sm:max-w-xl"
                    >
                        <DialogHeader>
                            <DialogTitle>Данные графика</DialogTitle>
                            <DialogDescription>
                                Подписи, значения и источник. График на слайде
                                перерисуется после «Применить».
                            </DialogDescription>
                        </DialogHeader>
                        <ChartEditor v-if="chartDraft" v-model="chartDraft" />
                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="outline">Отмена</Button>
                            </DialogClose>
                            <Button @click="applyChart">Применить</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                <Dialog v-model:open="templatesOpen">
                    <DialogContent class="sm:max-w-3xl">
                        <DialogHeader>
                            <DialogTitle>Шаблоны</DialogTitle>
                            <DialogDescription>
                                Шаблон меняет оформление и раскладку слайдов.
                                Текст и картинки остаются как есть.
                            </DialogDescription>
                        </DialogHeader>
                        <div
                            class="grid max-h-[70vh] grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3"
                        >
                            <button
                                v-for="t in templates"
                                :key="t.key"
                                type="button"
                                class="cursor-pointer rounded-lg border-2 p-1.5 text-left transition-colors"
                                :class="
                                    current.template === t.key
                                        ? 'border-foreground'
                                        : 'hover:border-foreground/30 border-transparent'
                                "
                                @click="applyTemplate(t)"
                            >
                                <TemplateCover :template="t" />
                                <span
                                    class="mt-1.5 block px-0.5 text-sm font-medium"
                                >
                                    {{ t.name }}
                                </span>
                                <span
                                    class="text-muted-foreground block px-0.5 text-xs"
                                >
                                    {{ t.note }}
                                </span>
                            </button>
                        </div>
                    </DialogContent>
                </Dialog>

                <Dialog v-model:open="removing">
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Удалить презентацию?</DialogTitle>
                            <DialogDescription>
                                Файл и публичная ссылка перестанут работать.
                                Отменить это действие нельзя.
                            </DialogDescription>
                        </DialogHeader>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button variant="outline">Оставить</Button>
                            </DialogClose>
                            <Button
                                variant="destructive"
                                :disabled="deleting"
                                @click="destroy"
                            >
                                Удалить
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                <div class="space-y-1">
                    <p
                        class="text-muted-foreground flex items-center gap-1.5 text-sm"
                    >
                        <CheckCircle2 class="size-4" />
                        Готово · {{ slides(current.slideCount) }}
                    </p>
                    <h1 class="text-2xl font-extrabold">{{ current.title }}</h1>
                    <!-- Рядом с «Готово»: именно здесь человек решает,
                         нести ли это дальше как есть -->
                    <p class="text-muted-foreground max-w-prose pt-1 text-sm">
                        Собрано нейросетью — проверьте факты, числа и имена
                        перед выступлением.
                    </p>
                </div>
            </div>

            <!-- Гость: презентация готова — сохранить её можно, зарегистрировавшись -->
            <div
                v-if="current.locked && isGuest"
                class="border-brand/30 bg-brand/5 flex flex-col gap-3 rounded-lg border px-4 py-4 sm:flex-row sm:items-center"
            >
                <div class="flex-1 space-y-1">
                    <p class="font-medium">
                        Сохраните презентацию, чтобы не потерять
                    </p>
                    <p class="text-muted-foreground text-sm leading-relaxed">
                        Зарегистрируйтесь — и сможете скачать её, редактировать
                        и показать по ссылке. Это бесплатно и займёт минуту.
                    </p>
                </div>
                <Button class="flex-none" as-child>
                    <Link href="/register">Сохранить презентацию</Link>
                </Button>
            </div>

            <!-- Пробная версия: что закрыто и как открыть -->
            <div
                v-else-if="current.locked"
                class="border-rule bg-secondary flex flex-col gap-3 rounded-lg border px-4 py-3 sm:flex-row sm:items-center"
            >
                <Lock
                    class="text-muted-foreground hidden size-4 flex-none sm:block"
                />
                <p class="text-muted-foreground flex-1 text-sm leading-relaxed">
                    Это пробная версия: слайды с водяным знаком, а показ на весь
                    экран, скачивание, ссылка и речь докладчика закрыты. Полная
                    версия стоит одну генерацию.
                </p>
                <Button
                    size="sm"
                    class="flex-none"
                    :disabled="unlocking"
                    @click="unlock"
                >
                    Открыть полную версию
                </Button>
            </div>

            <div
                v-if="copyFailed"
                class="border-rule bg-secondary flex items-center gap-3 rounded-lg border px-4 py-3"
            >
                <p class="text-muted-foreground flex-none text-sm">Ссылка:</p>
                <input
                    :value="current.shareUrl"
                    readonly
                    class="w-full flex-1 bg-transparent font-mono text-base outline-none sm:text-sm"
                    @focus="($event.target as HTMLInputElement).select()"
                />
            </div>

            <!-- Правка прямо здесь: просьба к ИИ и «Отменить».
                 Текст правят на слайде, порядок — перетаскиванием миниатюр -->
            <div
                v-if="canEdit"
                class="border-rule bg-card space-y-2 rounded-xl border p-3"
            >
                <form
                    class="flex flex-wrap items-center gap-2"
                    @submit.prevent="askAi"
                >
                    <Sparkles
                        class="text-action hidden size-4 flex-none sm:block"
                    />
                    <Input
                        v-model="aiInstruction"
                        :disabled="aiPending || aiLeft < 1"
                        maxlength="1000"
                        :placeholder="
                            aiLeft < 1
                                ? 'Правки через ИИ для этой презентации закончились'
                                : 'Попросите ИИ: «сделай короче», «добавь слайд про риски»'
                        "
                        class="h-9 min-w-0 flex-1 basis-60"
                    />
                    <SelectNative
                        v-model="aiScope"
                        :disabled="aiPending"
                        class="h-9 w-auto"
                    >
                        <option value="deck">Вся презентация</option>
                        <option value="slide">Этот слайд</option>
                    </SelectNative>
                    <Button
                        type="submit"
                        size="sm"
                        class="h-9"
                        :disabled="
                            aiPending || aiLeft < 1 || !aiInstruction.trim()
                        "
                    >
                        <Spinner v-if="aiPending" />
                        {{ aiPending ? 'ИИ правит…' : 'Изменить' }}
                    </Button>
                    <TooltipProvider :delay-duration="200">
                        <div class="flex gap-1">
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="size-9"
                                        aria-label="Отменить"
                                        :disabled="!canUndo || undoing"
                                        @click="undo"
                                    >
                                        <Undo2 class="size-4" />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Отменить · ⌘Z</TooltipContent>
                            </Tooltip>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="size-9"
                                        aria-label="Вернуть"
                                        :disabled="!canRedo || undoing"
                                        @click="redo"
                                    >
                                        <Redo2 class="size-4" />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>Вернуть · ⇧⌘Z</TooltipContent>
                            </Tooltip>
                        </div>
                    </TooltipProvider>
                </form>

                <div
                    class="text-muted-foreground flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
                >
                    <span>
                        Нажмите на текст на слайде, чтобы поправить, или
                        перетащите миниатюру
                    </span>
                    <span class="ml-auto">
                        ИИ-правок осталось {{ aiLeft }} из {{ aiLimit }}
                    </span>
                    <span v-if="saveState === 'saving'">· Сохраняем…</span>
                    <span v-else-if="saveState === 'saved' && !dirty"
                        >· Сохранено</span
                    >
                </div>

                <p v-if="aiError" class="text-destructive text-sm">
                    {{ aiError }}
                </p>
                <p v-else-if="saveError" class="text-destructive text-sm">
                    {{ saveError }}
                </p>
                <p v-else-if="aiDone" class="text-sm">
                    Готово — ИИ поправил презентацию. Не понравилось — отмените
                    стрелкой.
                    <span v-if="aiNote" class="text-muted-foreground">
                        {{ aiNote }}
                    </span>
                </p>
            </div>

            <!-- Просмотр и оформление рядом: слева слайды с лентой
                 миниатюр, справа выбор темы и гаммы -->
            <div class="flex flex-col gap-5 lg:flex-row">
                <DeckViewer
                    v-if="canEdit"
                    ref="viewer"
                    :html="previewHtml"
                    :theme="current.theme"
                    :palette="current.palette"
                    :deck-style="styleOf(current.theme)"
                    :locked="current.locked"
                    :presentable="!current.locked"
                    editable
                    @present="onPresent"
                    @edit="editOnSlide"
                    @reorder="reorder"
                    @chart="openChart"
                    @update:active="viewIndex = $event"
                    class="h-[300px] w-full min-w-0 sm:h-[440px] lg:h-[560px] lg:flex-1"
                />
                <DeckViewer
                    v-else
                    ref="viewer"
                    :src="current.previewUrl!"
                    :theme="current.theme"
                    :palette="current.palette"
                    :deck-style="styleOf(current.theme)"
                    :locked="current.locked"
                    :presentable="!current.locked"
                    @present="onPresent"
                    class="h-[300px] w-full min-w-0 sm:h-[440px] lg:h-[560px] lg:flex-1"
                />

                <!-- Оформление меняется бесплатно: структура уже готова,
                     перепечатывается только файл -->
                <aside class="flex w-full flex-none flex-col gap-6 lg:w-56">
                    <div v-if="templates.length" class="space-y-2">
                        <p
                            class="text-muted-foreground text-xs tracking-wide uppercase"
                        >
                            Шаблон
                        </p>
                        <button
                            type="button"
                            class="border-border hover:border-foreground/40 w-full cursor-pointer rounded-lg border px-2.5 py-2 text-left transition-colors"
                            @click="templatesOpen = true"
                        >
                            <span class="block text-sm font-medium">
                                {{
                                    currentTemplate
                                        ? currentTemplate.name
                                        : 'Выбрать шаблон'
                                }}
                            </span>
                            <span
                                class="text-muted-foreground mt-0.5 block text-xs"
                            >
                                Все шаблоны →
                            </span>
                        </button>
                    </div>

                    <div class="space-y-2">
                        <p
                            class="text-muted-foreground text-xs tracking-wide uppercase"
                        >
                            Тема
                        </p>
                        <div class="flex flex-col gap-1.5">
                            <button
                                v-for="t in themes"
                                :key="t.key"
                                type="button"
                                class="border-border cursor-pointer rounded-lg border px-3 py-2 text-left text-sm transition-colors"
                                :class="
                                    current.theme === t.key
                                        ? 'border-foreground'
                                        : 'hover:border-foreground/40'
                                "
                                @click="switchLook({ theme: t.key })"
                            >
                                {{ t.name }}
                                <span
                                    class="text-muted-foreground block text-xs"
                                >
                                    {{ t.note }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p
                            class="text-muted-foreground text-xs tracking-wide uppercase"
                        >
                            Цветовая гамма
                        </p>
                        <div class="grid grid-cols-2 gap-1.5">
                            <button
                                v-for="p in palettes"
                                :key="p.key"
                                type="button"
                                :title="p.note"
                                class="border-border flex cursor-pointer items-center gap-2 rounded-lg border px-2.5 py-2 text-sm transition-colors"
                                :class="
                                    current.palette === p.key
                                        ? 'border-foreground'
                                        : 'hover:border-foreground/40'
                                "
                                @click="switchLook({ palette: p.key })"
                            >
                                <span class="flex gap-0.5">
                                    <span
                                        class="size-3 rounded-full"
                                        :style="{ background: p.cover }"
                                    />
                                    <span
                                        class="size-3 rounded-full"
                                        :style="{ background: p.accent }"
                                    />
                                </span>
                                <span class="truncate">{{ p.name }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Источники нужны не всем: в школьном докладе или на
                         работе их иногда просят убрать. Скрываем, а не
                         удаляем — вернуть можно той же галочкой -->
                    <div v-if="current.sourcesSlide !== null" class="space-y-2">
                        <p
                            class="text-muted-foreground text-xs tracking-wide uppercase"
                        >
                            Слайды
                        </p>
                        <div class="flex items-start gap-2.5">
                            <Checkbox
                                id="sources-slide"
                                class="mt-0.5"
                                :model-value="current.sourcesSlide"
                                :disabled="reprinting"
                                @update:model-value="
                                    toggleSources($event === true)
                                "
                            />
                            <label
                                for="sources-slide"
                                class="cursor-pointer text-sm leading-snug"
                            >
                                Слайд с источниками
                                <span
                                    class="text-muted-foreground block text-xs"
                                >
                                    Без галочки его не будет ни в просмотре, ни
                                    в PDF
                                </span>
                            </label>
                        </div>
                    </div>
                </aside>
            </div>

            <PresentationReview
                v-if="current.reviewUrl"
                :url="current.reviewUrl"
                :rating="current.rating"
                :review="current.review"
            />
        </div>

        <!-- Ошибка или неожиданное состояние -->
        <div
            v-else
            class="mx-auto w-full max-w-3xl space-y-5 py-16 text-center"
        >
            <div class="space-y-1">
                <p class="text-lg font-medium">Не получилось</p>
                <p class="text-muted-foreground mx-auto max-w-md text-sm">
                    {{
                        current.error ??
                        'Что-то пошло не так во время генерации.'
                    }}
                </p>
                <p class="text-muted-foreground/70 text-xs">
                    Состояние: {{ current.statusLabel }}
                </p>
            </div>
            <!-- На телефоне три кнопки в ряд не влезают: «Попробовать
                 снова» — главное действие, отдельной строкой во всю
                 ширину, остальные две под ним -->
            <div
                class="mx-auto flex w-full max-w-xs flex-col gap-2 sm:max-w-none sm:flex-row sm:justify-center"
            >
                <Button
                    v-if="current.status === 'failed'"
                    variant="outline"
                    class="w-full sm:w-auto"
                    @click="router.post(`/presentations/${current.id}/retry`)"
                >
                    <RotateCcw class="size-4" />
                    Попробовать снова
                </Button>
                <div class="flex justify-center gap-2">
                    <Button variant="ghost" as-child>
                        <Link href="/presentations">К списку</Link>
                    </Button>
                    <Button
                        variant="ghost"
                        class="text-muted-foreground"
                        :disabled="deleting"
                        @click="destroy"
                    >
                        <Trash2 class="size-4" />
                        Удалить
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>
