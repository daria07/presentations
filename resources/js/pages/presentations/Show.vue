<script setup lang="ts">
import {
    applyMarker,
    iconForNewBullet,
    markerForLayout,
    markerOf,
    moveItem,
    type Marker,
} from '@/lib/bulletIcon';
import Sparkles from '@/components/icons/AiSparkles.vue';
import PaperPlane from '@/components/icons/PaperPlane.vue';
import { useCompactSidebar } from '@/composables/useCompactSidebar';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import DeckViewer from '@/components/DeckViewer.vue';
import PresentationReview from '@/components/PresentationReview.vue';
import ChartEditor from '@/components/ChartEditor.vue';
import SlideTypePicker from '@/components/SlideTypePicker.vue';
import type { ChartData } from '@/components/ChartEditor.vue';
import TemplateCover from '@/components/TemplateCover.vue';
import type { TemplateCard } from '@/components/TemplateCover.vue';
import {
    Check,
    CheckCircle2,
    ChevronDown,
    ChevronLeft,
    Ellipsis,
    Download,
    ImageOff,
    ImageUp,
    Link2,
    Lock,
    Maximize,
    Mic,
    List,
    Palette,
    History,
    LayoutTemplate,
    Rows3,
    UserRound,
    Pencil,
    RotateCcw,
    AlignCenter,
    AlignLeft,
    AlignRight,
    Bold,
    Feather,
    Italic,
    Languages,
    Strikethrough,
    Underline,
    SpellCheck,
    Trash2,
    WandSparkles,
    ChartLine,
    AlignJustify,
    Equal,
    MessageCircleMore,
    Crosshair,
    Redo2,
    Undo2,
    X,
    MessageSquareText,
} from '@lucide/vue';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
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
import { Textarea } from '@/components/ui/textarea';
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
    bullets?: {
        title: string;
        text: string;
        icon?: string | null;
        icon_was?: string | null;
    }[];
    stats?: { value: string; label: string }[];
    quote?: { text: string; author: string } | null;
    chart?: ChartData | null;
    author?: string | null;
    eyebrow?: string | null;
    image?: SlideImage | null;
    /** Свой цвет фона слайда, #RRGGBB */
    background?: string | null;
    hidden?: boolean;
    /** Маркеры пунктов: значки, номера или точки */
    marker?: string | null;
    /** Текстовый слайд: абзац под заголовком */
    body?: string | null;
    /** Что докладчик говорит на этом слайде */
    notes?: string | null;
    [key: string]: unknown;
};

/* Картинка слайда: путь к файлу и что на ней (сцена для ИИ) */
type SlideImage = {
    path?: string | null;
    side?: string | null;
    scene?: string | null;
    format?: string | null;
    /** Загрузил сам человек — без подписи «создана нейросетью» */
    own?: boolean;
    failed?: boolean;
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
    /** Готова, после правки печатается новый PDF: страница как у готовой */
    reprinting?: boolean;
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
    /* Типы слайдов для меню слайда */
    layouts: { key: string; name: string }[];
    /* Цена самой дешёвой покупки с учётом скидки, без «₽» */
    entryPrice: string;
}>();

/* Слайдам — больше места: меню на этой странице свёрнуто до иконок */
useCompactSidebar();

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
/* Оформление до генерации — шаблоном: тема и гамма берутся из него.
   По умолчанию «Строгий», как и раньше */
/* Шаблон, выбранный на лендинге (/l/v3, блок «Шаблоны»): лендинг кладёт
   ключ в localStorage, здесь он выбран по умолчанию. После отправки
   ответов ключ стираем — следующая презентация снова начнётся со «Строгого» */
const PICKED_TEMPLATE = 'slaidusha:start-template';

function pickedTemplate(): string | null {
    try {
        const key = window.localStorage.getItem(PICKED_TEMPLATE);

        return props.templates.some((t) => t.key === key) ? key : null;
    } catch {
        return null;
    }
}

const startTemplate = ref(
    (typeof window !== 'undefined' ? pickedTemplate() : null) ??
        props.templates.find((t) => t.key === 'precise')?.key ??
        props.templates[0]?.key ??
        null,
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
            ...(() => {
                const t = props.templates.find(
                    (x) => x.key === startTemplate.value,
                );

                return t
                    ? { template: t.key, theme: t.theme, palette: t.palette }
                    : {};
            })(),
        },
        {
            onSuccess: () => {
                try {
                    window.localStorage.removeItem(PICKED_TEMPLATE);
                } catch {
                    // приватный режим без хранилища — нечего стирать
                }
            },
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

    // Открыли страницу, пока печатается файл после правки: слайды уже
    // показываем, а «Скачать» и «Поделиться» придерживаем до нового файла
    if (current.value.reprinting) void waitForFile();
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

            if (!fresh.isPending && !fresh.reprinting) {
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
        .then(() => {
            // У дизайн-системы может быть своя разметка слайдов, а не
            // только CSS: забираем вёрстку заново уже в новой теме
            void refreshPreview();

            return waitForFile();
        })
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

/* Галерея шаблонов разделами: простые (старые темы) и дизайнерские */
const TEMPLATE_GROUPS = [
    { key: 'simple', name: 'Простые' },
    { key: 'design', name: 'Дизайнерские' },
] as const;

const templateGroups = computed(() =>
    TEMPLATE_GROUPS.map((g) => ({
        ...g,
        items: props.templates.filter((t) => (t.group ?? 'simple') === g.key),
    })).filter((g) => g.items.length > 0),
);

const currentTemplate = computed(
    () => props.templates.find((t) => t.key === current.value.template) ?? null,
);

/* Пока шаблон применяется и вёрстка не пришла — лоадер на слайдах:
   иначе видны старые слайды в новом шрифте, и кажется, что шаблон
   сработал наполовину */
const templating = ref(false);

async function applyTemplate(t: TemplateCard) {
    templatesOpen.value = false;

    if (t.key === current.value.template) return;

    templating.value = true;

    // Несохранённое — сначала на сервер: шаблон перекладывает сохранённое
    if (dirty.value) await save();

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
        .then(async (response) => {
            const body = await response.json().catch(() => null);

            // Сервер переложил слайды под шаблон — берём структуру сразу
            // и перерисовываем: у шаблона может быть своя разметка
            if (body?.outline?.slides) {
                draft.value = clone(body.outline as Outline);
                saved = JSON.stringify(draft.value);
            }

            await refreshPreview();
            templating.value = false;
            // Файл перепечатывается в фоне — ссылки на него обновятся сами
            void waitForFile();
        })
        .catch(() => router.reload())
        .finally(() => {
            templating.value = false;
        });
}

/* «Вернуть цвета шаблона»: гамму поменяли вручную после шаблона */
const paletteChanged = computed(
    () =>
        !!currentTemplate.value &&
        current.value.palette !== currentTemplate.value.palette,
);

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

/* ---------- Речь докладчика под слайдом ---------- */

/*
   Заметки докладчика к текущему слайду — полем под слайдом. Показывать
   ли поле — выбор человека в этом браузере, а не свойство презентации:
   в файл и в показ заметки не попадают в любом случае.
*/
const NOTES_KEY = 'slaidusha:speaker-notes';
const notesOpen = ref(false);

onMounted(() => {
    try {
        notesOpen.value = window.localStorage.getItem(NOTES_KEY) === '1';
    } catch {
        // Хранилище недоступно (приватный режим) — просто не помним выбор
    }
});

function toggleNotes(on: boolean) {
    notesOpen.value = on;

    try {
        window.localStorage.setItem(NOTES_KEY, on ? '1' : '0');
    } catch {
        // См. выше
    }
}

const notesSlide = computed(() => {
    const index = visible.value[viewIndex.value];

    return index === undefined ? null : (draft.value?.slides?.[index] ?? null);
});

function setNotes(value: string) {
    if (!notesSlide.value) return;

    notesSlide.value.notes = value === '' ? null : value;
    changed();
}

/* Примерно сколько говорить: 130 слов в минуту — спокойный темп доклада */
const wordsIn = (text: string | null | undefined) =>
    String(text ?? '')
        .split(/\s+/)
        .filter(Boolean).length;

function speakTime(words: number): string {
    if (!words) return '';

    const seconds = Math.max(5, Math.round(((words / 130) * 60) / 5) * 5);

    if (seconds < 60) return `≈ ${seconds} сек`;

    const minutes = Math.round(seconds / 60);

    return `≈ ${minutes} мин`;
}

const notesTime = computed(() => speakTime(wordsIn(notesSlide.value?.notes)));

/* Весь доклад: речь всех видимых слайдов */
const notesTotal = computed(() =>
    speakTime(
        visible.value.reduce(
            (sum, i) => sum + wordsIn(draft.value?.slides?.[i]?.notes),
            0,
        ),
    ),
);

/* «Написать с ИИ»: пустое поле — пишет, заполненное — переписывает
   по пожеланию. Обычная ИИ-правка этого слайда: тот же лимит и чат */
const notesWish = ref('');

function writeNotes() {
    const index = visible.value[viewIndex.value];

    if (index === undefined) return;

    const wish = notesWish.value.trim();
    const empty = !String(notesSlide.value?.notes ?? '').trim();
    const instruction = empty
        ? `Речь докладчика: напиши, что сказать на этом слайде${wish ? `. Пожелание: ${wish}` : ''}`
        : `Речь докладчика: перепиши${wish ? ` — ${wish}` : ''}`;

    notesWish.value = '';
    void askAi(instruction, index);
}

/* ---------- Пробная версия ---------- */

/*
   В пробной версии действия видны там же, где обычно, но закрыты
   замком: человек должен видеть, что именно он получит после оплаты.
   Порядок и подписи — как в открытом ряду.
*/
const lockedActions = [
    { label: 'На весь экран', icon: Maximize, primary: false },
    { label: 'Поделиться', icon: Link2, primary: false },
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
   TODO(старый редактор): кнопки «Редактировать» на страницу /edit скрыты —
   всё правится прямо здесь. Пробежаться по TODO с этой пометкой: если
   старый редактор так и не понадобится, удалить его совсем — Edit.vue,
   маршрут presentations.edit, PresentationController::edit и editUrl
   (на editUrl пока держится canEdit ниже — заменить на свой флаг).
*/
const SHOW_OLD_EDITOR = false;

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

/* Номер последнего запроса превью: при частых кликах ответы приходят
   вразнобой, и старый не должен затереть свежий */
let previewSeq = 0;

async function refreshPreview() {
    if (!draft.value || !current.value.previewUrl) return;

    const seq = ++previewSeq;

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

        const html = response.ok ? await response.text() : null;

        if (html !== null && seq === previewSeq) previewHtml.value = html;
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

async function save(
    fromAi = false,
    keepalive = false,
    aiEdit: number | null = null,
) {
    if (!draft.value) return;

    window.clearTimeout(saveTimer);

    const sentRevision = revision;
    const sent = JSON.stringify(draft.value);
    const body = {
        title: draft.value.title ?? current.value.title,
        subtitle: draft.value.subtitle ?? null,
        slides: draft.value.slides,
        fromAi,
        // Правка из чата: сервер запомнит версию «до неё» для «Вернуть как было»
        aiEdit,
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

/* Пункт или показатель убрали или добавили кнопкой на слайде */
function onItems(change: {
    slide: number;
    list: 'bullets' | 'stats';
    action: 'add' | 'remove' | 'move';
    index: number;
    max?: number;
    to?: number;
}) {
    const slide = draft.value?.slides?.[change.slide];

    if (!slide) return;

    if (change.action === 'move') {
        if (change.list === 'bullets') {
            moveItem(slide.bullets, change.index, change.to ?? change.index);
        } else {
            moveItem(slide.stats, change.index, change.to ?? change.index);
        }

        changed(true);

        return;
    }

    if (change.list === 'bullets') {
        const list = (slide.bullets ??= []);

        if (change.action === 'remove' && list.length > 1) {
            list.splice(change.index, 1);
        } else if (change.action === 'add' && list.length < (change.max ?? 6)) {
            list.push({
                title: '',
                text: '',
                icon: iconForNewBullet(list, slide.marker ?? null),
            });
        }
    } else {
        const list = (slide.stats ??= []);

        if (change.action === 'remove' && list.length > 1) {
            list.splice(change.index, 1);
        } else if (
            change.action === 'add' &&
            list.length < Math.min(change.max ?? 4, 4)
        ) {
            list.push({ value: '', label: '' });
        }
    }

    changed(true);
}

/* ---------- Картинка слайда: своя, нарисовать ИИ, убрать ---------- */

const imageSlide = ref<number | null>(null);
const imageScene = ref('');
const imageBusy = ref<'upload' | 'draw' | 'edit' | null>(null);
/* Что поменять на нынешней картинке: «сделай вечер», «убери людей» */
const imageRequest = ref('');
const imageError = ref<string | null>(null);
const imageInput = ref<HTMLInputElement | null>(null);
let imageTimer: number | undefined;

onBeforeUnmount(() => window.clearTimeout(imageTimer));

const imageTarget = computed(() =>
    imageSlide.value === null
        ? null
        : (draft.value?.slides?.[imageSlide.value] ?? null),
);

const imageHas = computed(() => !!imageTarget.value?.image?.path);

/* Расположение, выбранное в меню слайда до того, как картинка появилась */
const imagePendingSide = ref<string | null>(null);

function openImage(slide: number, side: string | null = null) {
    imagePendingSide.value = side;
    imageSlide.value = slide;
    imageScene.value = '';
    imageRequest.value = '';
    imageError.value = null;
}

/* Куда встаёт картинка: на обложке — фоном, на остальных — справа */
function sideOf(slide: OutlineSlide): string {
    return (
        imagePendingSide.value ??
        slide.image?.side ??
        (slide.layout === 'title' ? 'cover' : 'right')
    );
}

function putImage(index: number, image: SlideImage) {
    const slide = draft.value?.slides?.[index];

    if (!slide) return;

    slide.image = { ...image, side: image.side ?? sideOf(slide) };
    imagePendingSide.value = null;

    // На обложке картинку брали под выбранную раскладку
    if (slide.layout === 'title') {
        const variant = String(slide.variant ?? '');

        if (pendingCover.value) slide.variant = pendingCover.value;
        else if (variant === 'plain' || variant === 'center-plain')
            slide.variant = 'photo';

        pendingCover.value = null;
    }
    changed(true);
}

/* ---------- Меню слайда: расположение картинки и фон ---------- */

const IMAGE_LAYOUTS = ['bullets', 'quote', 'bignumber', 'text'];

const POSITIONS = [
    { key: 'none', label: 'Без картинки' },
    { key: 'left', label: 'Слева' },
    { key: 'right', label: 'Справа' },
    { key: 'background', label: 'Фоном' },
] as const;

const slideMenu = ref<{ slide: number; left: number; top: number } | null>(
    null,
);
const slideMenuEl = ref<HTMLElement | null>(null);

const menuSlide = computed(() =>
    slideMenu.value === null
        ? null
        : (draft.value?.slides?.[slideMenu.value.slide] ?? null),
);

/* Обложка: раскладки LayoutVariants::COVERS_PHOTO и «без фото» */
const COVER_POSITIONS = [
    { key: 'plain', label: 'Без картинки' },
    { key: 'photo', label: 'Фото фоном, текст слева' },
    { key: 'split', label: 'Пополам' },
    { key: 'bottom', label: 'Фото фоном, текст внизу' },
    { key: 'center', label: 'Фото фоном, текст по центру' },
] as const;

const COVER_PHOTO = ['photo', 'split', 'bottom', 'center'];

const coverPosition = computed(() => {
    const slide = menuSlide.value;
    const variant = String(slide?.variant ?? '');

    if (
        !slide?.image?.path ||
        variant === 'plain' ||
        variant === 'center-plain'
    ) {
        return 'plain';
    }

    return COVER_PHOTO.includes(variant) ? variant : 'photo';
});

/* Раскладка обложки, выбранная до того, как появилась картинка */
const pendingCover = ref<string | null>(null);

function setCover(key: string) {
    const index = slideMenu.value?.slide;
    const slide = menuSlide.value;

    if (index === undefined || !slide) return;

    // Без картинки — прячем фото, но не удаляем: можно вернуть кликом
    if (key === 'plain') {
        slide.variant = 'plain';
        changed(true);

        return;
    }

    if (!slide.image?.path) {
        pendingCover.value = key;
        closeSlideMenu();
        openImage(index, 'cover');

        return;
    }

    slide.variant = key;
    changed(true);
}

/* Где сейчас картинка: на половине слайда, фоном или её нет */
const menuPosition = computed(() => {
    const slide = menuSlide.value;

    if (!slide?.image?.path) return 'none';

    return slide.image.side === 'left' || slide.image.side === 'background'
        ? slide.image.side
        : 'right';
});

const MENU_WIDTH = 320;

function openSlideMenu(at: {
    slide: number;
    left: number;
    top: number;
    bottom: number;
}) {
    // Повторный клик по той же кнопке — закрыть
    if (slideMenu.value?.slide === at.slide) return closeSlideMenu();

    fxBar.value = null;
    aiMenu.value = null;
    slideMenu.value = {
        slide: at.slide,
        left: Math.max(
            8,
            Math.min(at.left, window.innerWidth - MENU_WIDTH - 8),
        ),
        top: at.bottom + 8,
    };
}

function closeSlideMenu() {
    slideMenu.value = null;
}

/*
   Всплывающие панели слайда (меню, ИИ, оформление) вешаем в <body>
   через Teleport — только в браузере, после монтирования. Страница
   приходит отрисованной с сервера, и Teleport при «оживлении» ищет
   в <body> свои метки, которых там нет: Vue ломался на insertBefore,
   и кнопки переставали работать до перезагрузки.
*/
const clientReady = ref(false);

onMounted(() => (clientReady.value = true));

/* ---------- Оформление текста: панель по трём точкам ---------- */

type FxStyle = {
    size?: string;
    color?: string;
    bold?: boolean;
    italic?: boolean;
    underline?: boolean;
    strike?: boolean;
    align?: string;
};

type FxComputed = {
    bold: boolean;
    italic: boolean;
    underline: boolean;
    strike: boolean;
    align: string;
    color: string;
};

const FX_SIZES = [
    { key: 'sm', label: 'Мелкий' },
    { key: 'md', label: 'Обычный' },
    { key: 'lg', label: 'Крупный' },
    { key: 'xl', label: 'Очень крупный' },
];

const fxBar = ref<{
    slide: number;
    path: string;
    left: number;
    top: number;
    bottom: number;
    computed: FxComputed;
} | null>(null);
const fxBarEl = ref<HTMLElement | null>(null);

function openFx(at: {
    slide: number;
    path: string;
    left: number;
    top: number;
    bottom: number;
    computed: FxComputed;
}) {
    if (fxBar.value?.slide === at.slide && fxBar.value.path === at.path) {
        return closeFx();
    }

    closeSlideMenu();
    closeAiMenu();
    fxBar.value = {
        ...at,
        left: Math.max(8, Math.min(at.left, window.innerWidth - 560 - 8)),
        top: Math.max(8, at.top - 60),
    };
}

function closeFx() {
    fxBar.value = null;
}

/*
   Где лежит оформление текста: у полей слайда — slide.style.heading,
   у цитаты — quote.style.text, у пункта — bullets[1].style.title.
   create — завести пустые объекты, если их ещё нет.
*/
function fxOf(create = false): FxStyle | null {
    const bar = fxBar.value;
    const slide = bar ? draft.value?.slides?.[bar.slide] : null;

    if (!bar || !slide) return null;

    const parts = bar.path.split('.');
    const field = parts[parts.length - 1];
    let owner: Record<string, unknown> | null = null;

    if (parts.length === 1) owner = slide;
    else if (parts.length === 2)
        owner = (slide[parts[0]] as Record<string, unknown> | null) ?? null;
    else {
        const list = slide[parts[0]] as Record<string, unknown>[] | undefined;
        owner = list?.[Number(parts[1])] ?? null;
    }

    if (!owner) return null;

    /*
       Пустой объект PHP сохраняет как пустой массив: с сервера приходит
       style: [] или {subheading: []}. Свойства, записанные в массив,
       JSON потом молча выбрасывает — оформление терялось при отправке.
       Поэтому всё, что не простой объект, заменяем на объект.
    */
    const isObject = (value: unknown): value is Record<string, unknown> =>
        typeof value === 'object' && value !== null && !Array.isArray(value);

    if (!create) {
        const styles = isObject(owner.style) ? owner.style : null;
        const own = styles?.[field];

        return isObject(own) ? (own as FxStyle) : null;
    }

    if (!isObject(owner.style)) owner.style = {};

    const ensured = owner.style as Record<string, unknown>;

    if (!isObject(ensured[field])) ensured[field] = {};

    return ensured[field] as FxStyle;
}

const fx = computed<FxStyle>(() => fxOf() ?? {});

function fxActive(key: 'bold' | 'italic' | 'underline' | 'strike'): boolean {
    return fx.value[key] ?? fxBar.value?.computed[key] ?? false;
}

const fxAlign = computed(() => {
    const align = fx.value.align ?? fxBar.value?.computed.align ?? 'left';

    return align === 'start' ? 'left' : align === 'end' ? 'right' : align;
});

function setFx(key: keyof FxStyle, value: string | boolean | null) {
    const style = fxOf(true);

    if (!style) return;

    if (value === null) delete style[key];
    else (style as Record<string, string | boolean>)[key] = value;

    // Пустое оформление не храним вовсе — иначе на сервере оно станет []
    pruneFx();
    changed(true);
}

/* Убирает пустые записи оформления у текущего текста */
function pruneFx() {
    const bar = fxBar.value;
    const slide = bar ? draft.value?.slides?.[bar.slide] : null;

    if (!bar || !slide) return;

    const parts = bar.path.split('.');
    const owner = (
        parts.length === 1
            ? slide
            : parts.length === 2
              ? slide[parts[0]]
              : (slide[parts[0]] as unknown[] | undefined)?.[Number(parts[1])]
    ) as Record<string, unknown> | null | undefined;
    const styles = owner?.style as Record<string, object> | undefined;

    if (!owner || !styles || Array.isArray(styles)) return;

    for (const [name, value] of Object.entries(styles)) {
        if (!value || Object.keys(value).length === 0) delete styles[name];
    }

    if (Object.keys(styles).length === 0) delete owner.style;
}

function toggleFx(key: 'bold' | 'italic' | 'underline' | 'strike') {
    setFx(key, !fxActive(key));
}

/* ---------- ИИ на слайде: своя просьба или готовая подсказка ---------- */

const aiMenu = ref<{ slide: number; left: number; top: number } | null>(null);
const aiMenuEl = ref<HTMLElement | null>(null);
const aiMenuText = ref('');

/* Готовые просьбы: правят только этот слайд, тратят одну ИИ-правку */
const AI_WRITING = [
    {
        label: 'Улучшить текст',
        icon: Feather,
        text: 'Улучши текст слайда: яснее и живее, тот же смысл и объём',
    },
    {
        label: 'Исправить ошибки',
        icon: SpellCheck,
        text: 'Исправь орфографию, пунктуацию и грамматику на слайде, больше ничего не меняй',
    },
    {
        label: 'Перевести',
        icon: Languages,
        text: 'Переведи слайд на английский язык',
        fill: true,
    },
    {
        label: 'Длиннее',
        icon: AlignJustify,
        text: 'Сделай текст слайда подробнее: раскрой пункты, добавь пояснения',
    },
    {
        label: 'Короче',
        icon: Equal,
        text: 'Сделай текст слайда короче: только главное',
    },
    {
        label: 'Проще',
        icon: MessageCircleMore,
        text: 'Перепиши слайд проще и понятнее, без сложных слов',
    },
    {
        label: 'Конкретнее',
        icon: Crosshair,
        text: 'Сделай слайд конкретнее: факты, примеры и числа вместо общих слов',
    },
] as const;

const AI_VISUAL = [
    {
        label: 'Нагляднее',
        icon: WandSparkles,
        text: 'Сделай слайд нагляднее: короткие формулировки, подходящая раскладка — карточки, шаги или числа, значки у пунктов',
    },
    { label: 'Добавить картинку', icon: ImageUp, image: true },
    {
        label: 'Добавить график',
        icon: ChartLine,
        text: 'Преврати слайд в график, если в нём есть числа или ряд значений; чисел нет — не выдумывай и объясни в note',
    },
] as const;

function openAiMenu(at: {
    slide: number;
    left: number;
    top: number;
    bottom: number;
}) {
    if (aiMenu.value?.slide === at.slide) return closeAiMenu();

    closeSlideMenu();
    fxBar.value = null;
    aiMenuText.value = '';
    aiMenu.value = {
        slide: at.slide,
        left: Math.max(8, Math.min(at.left, window.innerWidth - 440 - 8)),
        top: at.bottom + 8,
    };
}

function closeAiMenu() {
    aiMenu.value = null;
}

function aiOnSlide(text: string) {
    const index = aiMenu.value?.slide;

    if (index === undefined || !text.trim()) return;

    closeAiMenu();
    void askAi(text, index);
}

/* Картинка уже есть — кнопка ведёт к её правке через ИИ, а не к новой */
const aiMenuHasImage = computed(() => {
    const index = aiMenu.value?.slide;

    return index !== undefined && !!draft.value?.slides?.[index]?.image?.path;
});

function aiQuick(item: { text?: string; image?: boolean; fill?: boolean }) {
    const index = aiMenu.value?.slide;

    if (index === undefined) return;

    if (item.image) {
        closeAiMenu();
        openImage(index);

        return;
    }

    // «Перевести» — подставляем в поле: язык человек поправит сам
    if (item.fill) {
        aiMenuText.value = item.text ?? '';

        return;
    }

    aiOnSlide(item.text ?? '');
}

function setPosition(key: string) {
    const index = slideMenu.value?.slide;
    const slide = menuSlide.value;

    if (index === undefined || !slide) return;

    if (key === 'none') {
        if (slide.image) {
            slide.image = null;
            changed(true);
        }

        return;
    }

    // Картинки ещё нет — сначала её нужно взять: загрузить или нарисовать
    if (!slide.image?.path) {
        closeSlideMenu();
        openImage(index, key);

        return;
    }

    slide.image = { ...slide.image, side: key };
    changed(true);
}

function editImageFromMenu() {
    const index = slideMenu.value?.slide;

    closeSlideMenu();

    if (index !== undefined) openImage(index);
}

function removeImageFromMenu() {
    const slide = menuSlide.value;

    if (!slide?.image) return;

    slide.image = null;
    changed(true);
}

/* Маркеры пунктов: значки, номера, точки. В раскладках «колонки» и
   «нумерованные карточки» маркеров нет — там выбор не показываем.
   В «Процессе» номер этапа есть всегда, а в «Матрице» номеров нет —
   там значки только включают и выключают */
const MARKERS: { key: Marker; label: string }[] = [
    { key: 'icon', label: 'Иконки' },
    { key: 'number', label: 'Номера' },
    { key: 'dot', label: 'Точки' },
];

const ICON_TOGGLE: { key: Marker; label: string }[] = [
    { key: 'icon', label: 'Иконки' },
    { key: 'number', label: 'Без иконок' },
];

/* Этапы процесса: иконка, номер или ничего */
const PROCESS_MARKERS: { key: Marker; label: string }[] = [
    { key: 'icon', label: 'Иконки' },
    { key: 'number', label: 'Номера' },
    { key: 'none', label: 'Пусто' },
];

const menuMarkers = computed(() => {
    const layout = menuSlide.value?.layout;

    if (layout === 'bullets') return MARKERS;

    return layout === 'process' ? PROCESS_MARKERS : ICON_TOGGLE;
});

const menuHasMarkers = computed(() => {
    const slide = menuSlide.value;

    if (!slide || !(slide.bullets ?? []).length) return false;

    if (slide.layout === 'process' || slide.layout === 'matrix') return true;

    if (slide.layout !== 'bullets') return false;

    // С картинкой на половину слайда пункты всегда идут списком
    const half = !!slide.image?.path && slide.image.side !== 'background';

    return (
        half || !['numbered', 'columns'].includes(String(slide.variant ?? ''))
    );
});

const menuMarker = computed(() =>
    menuSlide.value ? markerOf(menuSlide.value) : 'number',
);

function setMarker(kind: Marker) {
    const slide = menuSlide.value;

    if (!slide || menuMarker.value === kind) return;

    applyMarker(slide, kind);
    changed(true);
}

/* ---------- Тип слайда, раскладка пунктов, удаление ---------- */

/* Источники собираются сами — в такой тип слайд не переводим */
const slideTypes = computed(() =>
    props.layouts.filter((l) => l.key !== 'sources'),
);

const BULLET_LIKE = ['bullets', 'process', 'matrix', 'comparison', 'closing'];
const STAT_LIKE = ['stats', 'timeline', 'bignumber'];

/*
   Сменить тип слайда. Данные переносим, чтобы слайд не оказался
   пустым: пункты ↔ числа, цитата — из первого пункта, график — из
   чисел. Прежние поля не стираем: вернули тип — всё на месте.
*/
function setLayout(slide: OutlineSlide | null | undefined, layout: string) {
    if (!slide || slide.layout === layout) return;

    const bullets = (slide.bullets ?? []).filter((b) => b.title || b.text);
    const stats = (slide.stats ?? []).filter((s) => s.value || s.label);

    // Абзацы текстового слайда — в пункты, по одному на абзац
    const paragraphs = String(slide.body ?? '')
        .split(/\n\s*\n/)
        .map((p) => p.trim())
        .filter(Boolean);

    if (BULLET_LIKE.includes(layout) && !bullets.length) {
        slide.bullets = stats.length
            ? stats.map((s) => ({ title: s.value, text: s.label }))
            : paragraphs.length
              ? paragraphs.slice(0, 6).map((p) => ({ title: '', text: p }))
              : [{ title: '', text: '' }];
    }

    // В текст — пункты абзацами («Заголовок. Текст»), иначе подзаголовок
    if (layout === 'text' && !String(slide.body ?? '').trim()) {
        slide.body =
            bullets
                .map((b) => [b.title, b.text].filter(Boolean).join('. '))
                .join('\n\n') ||
            stats.map((s) => `${s.value} — ${s.label}`).join('\n') ||
            slide.subheading ||
            '';
    }

    if (STAT_LIKE.includes(layout) && !stats.length) {
        slide.stats = bullets.length
            ? bullets
                  .slice(0, 4)
                  .map((b) => ({ value: b.title, label: b.text }))
            : [{ value: '', label: '' }];
    }

    if (layout === 'quote' && !slide.quote?.text) {
        slide.quote = {
            text: bullets[0]?.text || slide.subheading || slide.heading,
            author: '',
        };
    }

    if (layout === 'chart' && !slide.chart) {
        const numbers = (slide.stats ?? []).filter((s) => s.value || s.label);

        slide.chart = {
            type: 'column',
            unit: '',
            labels:
                numbers.length >= 2
                    ? numbers.map((s) => s.label)
                    : ['2023', '2024', '2025'],
            series: [
                {
                    name: '',
                    values:
                        numbers.length >= 2
                            ? numbers.map((s) => s.value)
                            : [null, null, null],
                },
            ],
            source: '',
        } as ChartData;
    }

    slide.layout = layout;
    slide.marker = markerForLayout(slide.marker, layout);
    // Раскладка прежнего типа новому не подходит
    slide.variant = null;
    changed(true);
}

/* Раскладки пунктов — как в LayoutVariants; не по числу пунктов — неактивны */
const BULLET_VARIANTS = [
    { key: 'list', name: 'Список' },
    { key: 'cards', name: 'Карточки', fits: [2, 6] },
    { key: 'columns', name: 'Колонки', fits: [2, 4] },
    { key: 'numbered', name: 'Два столбца с номерами', fits: [4, 6] },
    { key: 'lead', name: 'Главный пункт крупно', fits: [3, 5] },
] as const;

const CLOSING_VARIANTS = [
    { key: 'dark', name: 'Тезисы в ряд' },
    { key: 'split', name: 'Вывод слева, тезисы списком' },
] as const;

type VariantChoice = { key: string; name: string; fits?: readonly number[] };

const menuVariants = computed((): VariantChoice[] => {
    const slide = menuSlide.value;

    if (slide?.layout === 'closing') return [...CLOSING_VARIANTS];

    // С картинкой на половину слайда пункты всегда идут списком
    const half = !!slide?.image?.path && slide.image.side !== 'background';

    return slide?.layout === 'bullets' && !half ? [...BULLET_VARIANTS] : [];
});

const variantFits = (v: VariantChoice) => {
    const count = menuSlide.value?.bullets?.length ?? 0;

    return !v.fits || (count >= v.fits[0] && count <= v.fits[1]);
};

const menuVariant = computed(() => {
    const found = menuVariants.value.find(
        (v) => v.key === String(menuSlide.value?.variant ?? ''),
    );

    return found && variantFits(found) ? found.key : menuVariants.value[0]?.key;
});

function setVariant(key: string) {
    const slide = menuSlide.value;

    if (!slide || menuVariant.value === key) return;

    slide.variant = key;
    changed(true);
}

/*
   Окно выбора типа со схемами: для нового слайда («Добавить слайд»)
   и для смены типа из меню слайда (тогда в нём номер слайда)
*/
const newSlideOpen = ref(false);
const typeFor = ref<number | null>(null);

function openTypePicker() {
    typeFor.value = slideMenu.value?.slide ?? null;
    closeSlideMenu();
    newSlideOpen.value = true;
}

function openNewSlide() {
    typeFor.value = null;
    newSlideOpen.value = true;
}

const typeCurrent = computed(() =>
    typeFor.value === null
        ? null
        : (draft.value?.slides?.[typeFor.value]?.layout ?? null),
);

function pickType(layout: string) {
    if (typeFor.value === null) {
        addSlide(layout);

        return;
    }

    setLayout(draft.value?.slides?.[typeFor.value], layout);
    newSlideOpen.value = false;
}

/* Сколько пустых пунктов или чисел дать новому слайду каждого типа */
const NEW_BULLETS: Record<string, number> = {
    bullets: 3,
    process: 3,
    comparison: 2,
    matrix: 4,
    closing: 3,
};
const NEW_STATS: Record<string, number> = {
    stats: 3,
    timeline: 4,
    bignumber: 1,
};

/* Новый слайд выбранного типа сразу после текущего; текст правят на месте */
function addSlide(layout: string) {
    const list = draft.value?.slides;

    newSlideOpen.value = false;

    if (!list) return;

    const at = (visible.value[viewIndex.value] ?? list.length - 1) + 1;
    const empty = <T>(n: number, item: () => T): T[] =>
        Array.from({ length: n }, item);

    list.splice(at, 0, {
        layout,
        heading: layout === 'title' ? 'Новый раздел' : 'Новый слайд',
        subheading: null,
        bullets: empty(NEW_BULLETS[layout] ?? 0, () => ({
            title: '',
            text: '',
        })),
        stats: empty(NEW_STATS[layout] ?? 0, () => ({ value: '', label: '' })),
        // Автора на слайде видно, только когда он заполнен — иначе вписать негде
        quote: layout === 'quote' ? { text: '', author: 'Автор цитаты' } : null,
        ...(layout === 'text' ? { body: '' } : {}),
        chart:
            layout === 'chart'
                ? ({
                      type: 'column',
                      unit: '',
                      labels: ['2023', '2024', '2025'],
                      series: [{ name: '', values: [null, null, null] }],
                      source: '',
                  } as ChartData)
                : null,
        notes: null,
        ...(layout === 'bullets' ? { marker: 'number' } : {}),
    });
    viewIndex.value = visible.value.indexOf(at);
    changed(true);
}

/* Удалить слайд. Последний видимый не удаляем; ошибся — «Отменить» */
const canDeleteSlide = computed(() => visible.value.length > 1);

function deleteSlide() {
    const index = slideMenu.value?.slide;
    const list = draft.value?.slides;

    if (index === undefined || !list || !canDeleteSlide.value) return;

    closeSlideMenu();
    list.splice(index, 1);
    viewIndex.value = Math.min(viewIndex.value, visible.value.length - 1);
    changed(true);
}

/* Строка авторства на обложке: пустая — строки на слайде нет */
const authorInput = ref<HTMLInputElement | null>(null);
const authorOpen = ref(false);

watch(slideMenu, () => {
    authorOpen.value = !!menuSlide.value?.author;
});

async function addAuthor() {
    authorOpen.value = true;
    await nextTick();
    authorInput.value?.focus();
}

function setAuthor(value: string) {
    const slide = menuSlide.value;

    if (!slide) return;

    slide.author = value.trim() === '' ? null : value;
    changed();
}

function removeAuthor() {
    const slide = menuSlide.value;

    if (!slide) return;

    slide.author = null;
    authorOpen.value = false;
    changed(true);
}

function setBackground(color: string | null) {
    const slide = menuSlide.value;

    if (!slide) return;

    slide.background = color;
    changed();
}

/* Закрываем по клику мимо меню, Esc и прокрутке страницы */
function onMenuOutside(event: PointerEvent) {
    const path = event.composedPath();

    // Нажали на саму кнопку меню — открыть или закрыть решит её клик
    const onToggle = path.some(
        (node) =>
            node instanceof HTMLElement &&
            (node.dataset.slideMenu !== undefined ||
                node.dataset.slideAi !== undefined ||
                node.dataset.fxHandle !== undefined),
    );

    if (onToggle) return;

    if (
        slideMenu.value &&
        slideMenuEl.value &&
        !path.includes(slideMenuEl.value)
    ) {
        closeSlideMenu();
    }

    if (aiMenu.value && aiMenuEl.value && !path.includes(aiMenuEl.value)) {
        closeAiMenu();
    }

    if (fxBar.value && fxBarEl.value && !path.includes(fxBarEl.value)) {
        closeFx();
    }
}

/* Всплывающие меню привязаны к месту на экране: прокрутили — закрываем.
   Прокрутку внутри самих меню и чата не считаем */
function closeMenusOnScroll(event: Event) {
    const target = event.target as Node | null;
    const inside = [
        slideMenuEl.value,
        aiMenuEl.value,
        fxBarEl.value,
        chatList.value,
    ].some((el) => el && target && el.contains(target));

    if (inside) return;

    closeSlideMenu();
    closeAiMenu();
    closeFx();
}

function onMenuKey(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        closeSlideMenu();
        closeAiMenu();
        closeFx();
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onMenuOutside, true);
    document.addEventListener('keydown', onMenuKey);
    // Прокрутка любого контейнера (capture): страница может прокручиваться
    // не окном, а обёрткой макета — тогда window о ней не узнаёт
    document.addEventListener('scroll', closeMenusOnScroll, {
        capture: true,
        passive: true,
    });
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onMenuOutside, true);
    document.removeEventListener('keydown', onMenuKey);
    document.removeEventListener('scroll', closeMenusOnScroll, {
        capture: true,
    });
});

function removeImageOnSlide() {
    const slide = imageTarget.value;

    if (!slide) return;

    slide.image = null;
    imageSlide.value = null;
    changed(true);
}

async function uploadImage(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    const index = imageSlide.value;

    input.value = '';

    if (!file || index === null) return;

    imageBusy.value = 'upload';
    imageError.value = null;

    const form = new FormData();
    form.append('image', file);
    form.append('slide', String(index));

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/images`,
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: form,
            },
        );
        const body = await response.json().catch(() => null);

        if (!response.ok) {
            imageError.value =
                body?.errors?.image?.[0] ??
                body?.message ??
                'Не получилось загрузить картинку.';

            return;
        }

        const slide = draft.value?.slides?.[index];

        putImage(index, {
            path: body.path,
            side: slide ? sideOf(slide) : null,
            own: true,
        });
        imageSlide.value = null;
    } catch {
        imageError.value = 'Нет связи. Попробуйте ещё раз.';
    } finally {
        imageBusy.value = null;
    }
}

/*
   ИИ и картинка: draw — нарисовать новую, edit — поправить нынешнюю
   по просьбе. И то и другое — одна ИИ-правка из того же лимита
*/
async function drawImage(mode: 'draw' | 'edit' = 'draw') {
    const index = imageSlide.value;
    const slide = imageTarget.value;

    if (index === null || !slide || aiLeft.value < 1) return;

    if (mode === 'edit' && !imageRequest.value.trim()) {
        imageError.value = 'Напишите, что поменять на картинке.';

        return;
    }

    imageBusy.value = mode;
    imageError.value = null;

    try {
        // Правят картинку, сохранённую на сервере: несохранённое — сначала туда
        if (mode === 'edit' && dirty.value) await save();

        const response = await fetch(
            `/presentations/${current.value.id}/ai-images`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': xsrf(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    slide: index,
                    mode,
                    request: mode === 'edit' ? imageRequest.value.trim() : null,
                    scene:
                        mode === 'edit'
                            ? null
                            : imageScene.value.trim() || null,
                    // Без описания — по прежней сцене, а её нет — по заголовку
                    previous: slide.image?.own
                        ? null
                        : (slide.image?.scene ?? null),
                    heading: slide.heading,
                    side: sideOf(slide),
                    format: slide.image?.format ?? null,
                }),
            },
        );
        const body = await response.json().catch(() => null);

        if (!response.ok) {
            imageError.value =
                body?.message === 'Too Many Attempts.'
                    ? 'Слишком много запросов подряд — подождите минуту.'
                    : (body?.message ?? 'Не получилось отправить.');
            imageBusy.value = null;

            return;
        }

        aiLeft.value = body.left;
        chatOpen.value = true;
        void loadChat();
        pollImage(body.id, index, Date.now());
    } catch {
        imageError.value = 'Нет связи. Попробуйте ещё раз.';
        imageBusy.value = null;
    }
}

/* Рисуется до минуты-двух: окно можно закрыть, картинка встанет сама */
function pollImage(id: number, index: number, startedAt: number) {
    imageTimer = window.setTimeout(async () => {
        try {
            const response = await fetch(
                `/presentations/${current.value.id}/ai-edits/${id}`,
                { headers: { Accept: 'application/json' } },
            );
            const body = await response.json();

            if (body.status === 'pending') {
                if (Date.now() - startedAt > AI_POLL_LIMIT_MS) {
                    imageError.value =
                        'Картинка рисуется дольше обычного. Обновите страницу через минуту.';
                    imageBusy.value = null;

                    return;
                }

                return pollImage(id, index, startedAt);
            }

            aiLeft.value = body.left;
            imageBusy.value = null;

            if (body.status !== 'done' || !body.result?.image) {
                imageError.value = body.error ?? 'Не получилось нарисовать.';

                return;
            }

            putImage(index, body.result.image as SlideImage);
            await save(true, false, id);
            void loadChat();

            if (imageSlide.value === index) imageSlide.value = null;
        } catch {
            pollImage(id, index, startedAt);
        }
    }, AI_POLL_MS);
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

        await applyState(result);
    } finally {
        undoing.value = false;
    }
}

/* Состояние с сервера после шага по истории или возврата версии */
async function applyState(result: {
    outline: unknown;
    theme?: string | null;
    palette?: string | null;
    template?: string | null;
    undoCount: number;
    redoCount: number;
}) {
    undoCount.value = result.undoCount;
    redoCount.value = result.redoCount;
    draft.value = clone(result.outline as Outline);
    saved = JSON.stringify(draft.value);
    dirty.value = false;
    current.value = {
        ...current.value,
        theme: result.theme ?? current.value.theme,
        palette: result.palette ?? current.value.palette,
        template: result.template ?? null,
    };
    saveState.value = 'idle';
    viewIndex.value = Math.min(viewIndex.value, visible.value.length - 1);

    await refreshPreview();
    void waitForFile();
}

/* ---------- История версий: список с возвратом к любой ---------- */

type Version = {
    id: number;
    label: string;
    at: string | null;
    title: string;
    slides: number;
};

const historyOpen = ref(false);
const versions = ref<Version[] | null>(null);
const restoring = ref<number | null>(null);
const historyError = ref<string | null>(null);

async function openHistory() {
    historyOpen.value = true;
    historyError.value = null;
    versions.value = null;

    // Несохранённое — сначала в сохранение: тогда оно тоже в истории
    if (dirty.value) await save();

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/versions`,
            { headers: { Accept: 'application/json' } },
        );
        versions.value = (await response.json()).versions;
    } catch {
        versions.value = [];
    }
}

const versionTime = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('ru-RU', {
              day: 'numeric',
              month: 'long',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

async function restoreVersion(version: Version) {
    if (restoring.value !== null) return;

    restoring.value = version.id;
    historyError.value = null;

    try {
        if (dirty.value) await save();

        const response = await fetch(
            `/presentations/${current.value.id}/versions/${version.id}/restore`,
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

        if (!response.ok || !result?.outline) {
            historyError.value =
                result?.message ??
                'Не получилось вернуть версию. Попробуйте ещё раз.';

            return;
        }

        await applyState(result);
        historyOpen.value = false;
    } finally {
        restoring.value = null;
    }
}

/* ---------- Источники: список в окне ---------- */

type Source = { title: string; url: string };

const sourcesSlide = ref<number | null>(null);
const sourcesDraft = ref<Source[]>([]);
const sourcesError = ref<string | null>(null);
const SOURCES_MAX = 12;

function openSources(slide: number) {
    const list = (draft.value?.slides?.[slide]?.sources ?? []) as Source[];

    sourcesDraft.value = list.length
        ? list.map((s) => ({ title: s.title ?? '', url: s.url ?? '' }))
        : [{ title: '', url: '' }];
    sourcesError.value = null;
    sourcesSlide.value = slide;
}

function openSourcesFromMenu() {
    const index = slideMenu.value?.slide;

    closeSlideMenu();

    if (index !== undefined) openSources(index);
}

/* Ссылка обязательна и только http(s): так проверяет и сервер */
function applySources() {
    const slide =
        sourcesSlide.value === null
            ? null
            : draft.value?.slides?.[sourcesSlide.value];

    if (!slide) return;

    const list = sourcesDraft.value
        .map((s) => ({ title: s.title.trim(), url: s.url.trim() }))
        .filter((s) => s.title || s.url);

    if (list.some((s) => !/^https?:\/\/\S+\.\S+/i.test(s.url))) {
        sourcesError.value =
            'Ссылка должна начинаться с http:// или https://, например https://ru.wikipedia.org/…';

        return;
    }

    slide.sources = list;
    sourcesSlide.value = null;
    changed(true);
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
// Просьба про картинку — сначала ответ ИИ, потом рисование: до 6 минут
const AI_POLL_LIMIT_MS = 7 * 60 * 1000;

onBeforeUnmount(() => window.clearTimeout(aiTimer));

/*
   text и slide — когда просьба пришла из меню ИИ на самом слайде:
   там своё поле и подсказки, и правится только этот слайд
*/
async function askAi(text?: string, slideIndex?: number) {
    const instruction = (text ?? aiInstruction.value).trim();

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
                        slideIndex ??
                        (aiScope.value === 'slide'
                            ? (visible.value[viewIndex.value] ?? 0)
                            : null),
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
        chatOpen.value = true;
        void loadChat();
        pollAi(body.id, Date.now());
    } catch {
        aiError.value = 'Нет связи. Попробуйте ещё раз.';
        aiPending.value = false;
    }
}

/* Результат правки — на слайды и сразу в сохранение: не понравился — «Отменить» */
async function applyAiResult(
    id: number,
    result: {
        title?: string;
        slides?: OutlineSlide[];
        note?: string | null;
        image?: SlideImage;
    },
    slide: number | null = null,
) {
    if (!draft.value) return;

    // Просьбу про картинку ИИ передал художнику — в ответе новая картинка
    if (result.image) {
        if (slide === null) return;

        putImage(slide, result.image);
        aiDone.value = true;
        await save(true, false, id);
        void loadChat();

        return;
    }

    if (!result.slides) return;

    draft.value = {
        ...draft.value,
        title: result.title || draft.value.title,
        slides: result.slides,
    };
    aiDone.value = true;
    aiNote.value = result.note ?? null;
    revision++;
    dirty.value = true;
    await refreshPreview();
    await save(true, false, id);
    void loadChat();
}

/* «Применить» в чате: ИИ закончил, когда страница была закрыта */
const applying = ref<number | null>(null);

async function applyFromChat(message: { id: number; slide: number | null }) {
    if (applying.value !== null) return;

    applying.value = message.id;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/ai-edits/${message.id}`,
            { headers: { Accept: 'application/json' } },
        );
        const body = await response.json();

        if (body.status !== 'done' || !body.result) return;

        if (body.result.image && message.slide !== null) {
            putImage(message.slide, body.result.image as SlideImage);
            await save(true, false, message.id);
            void loadChat();
        } else {
            await applyAiResult(message.id, body.result);
        }
    } finally {
        applying.value = null;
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

            aiInstruction.value = '';
            await applyAiResult(id, body.result, body.slide ?? null);
        } catch {
            pollAi(id, startedAt);
        }
    }, AI_POLL_MS);
}

/* ---------- Чат с ИИ: переписка, ответы, «Вернуть как было» ---------- */

type ChatMessage = {
    id: number;
    instruction: string;
    slide: number | null;
    status: 'pending' | 'done' | 'failed';
    reply: string | null;
    error: string | null;
    at: string | null;
    canRevert: boolean;
    /** Результат уже на слайдах. Нет — страницу закрыли, пока ИИ думал */
    applied: boolean;
    /** Можно применить сейчас: свежая и ещё не на слайдах */
    canApply: boolean;
};

const chatOpen = ref(false);
const chatMessages = ref<ChatMessage[]>([]);
const chatText = ref('');
const chatScope = ref<'deck' | 'slide'>('deck');
const chatList = ref<HTMLElement | null>(null);
const reverting = ref<number | null>(null);

async function loadChat() {
    try {
        const response = await fetch(
            `/presentations/${current.value.id}/ai-edits`,
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) return;

        const body = await response.json();

        chatMessages.value = body.messages;
        aiLeft.value = body.left;

        // Правка ещё в работе, а страницу перезагрузили — продолжаем ждать
        // её здесь: иначе готовый результат так и не встанет на слайды
        const waiting = chatMessages.value.findLast(
            (m) =>
                m.status === 'pending' &&
                !m.instruction.startsWith('Картинка:'),
        );

        if (waiting && !aiPending.value) {
            aiPending.value = true;
            pollAi(waiting.id, Date.now());
        }

        // Новое сообщение — прокручиваем к нему
        await nextTick();
        chatList.value?.scrollTo({ top: chatList.value.scrollHeight });
    } catch {
        // Не загрузилась переписка — покажем прежнюю
    }
}

watch(chatOpen, (open) => {
    if (open) void loadChat();
});

/* Пока ИИ работает, переписку обновляем: видно «в работе» → ответ */
let chatTimer: number | undefined;

watch(
    () => aiPending.value || imageBusy.value === 'draw',
    (busy) => {
        window.clearInterval(chatTimer);

        if (busy && chatOpen.value) {
            chatTimer = window.setInterval(() => void loadChat(), 3000);
        }
    },
);

onBeforeUnmount(() => window.clearInterval(chatTimer));

function sendChat() {
    const text = chatText.value.trim();

    if (!text) return;

    chatText.value = '';
    void askAi(
        text,
        chatScope.value === 'slide'
            ? (visible.value[viewIndex.value] ?? 0)
            : undefined,
    );
}

async function revertAi(message: ChatMessage) {
    if (reverting.value !== null) return;

    reverting.value = message.id;

    try {
        const response = await fetch(
            `/presentations/${current.value.id}/ai-edits/${message.id}/revert`,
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
            aiError.value = result?.message ?? 'Не получилось вернуть.';

            return;
        }

        draft.value = clone(result.outline as Outline);
        saved = JSON.stringify(draft.value);
        dirty.value = false;
        undoCount.value = result.undoCount;
        redoCount.value = result.redoCount;

        await refreshPreview();
        void waitForFile();
        void loadChat();
    } finally {
        reverting.value = null;
    }
}

async function clearChat() {
    await fetch(`/presentations/${current.value.id}/ai-edits/clear`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
    }).catch(() => null);

    void loadChat();
}

const chatTime = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('ru-RU', {
              day: 'numeric',
              month: 'short',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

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
    <!-- Открыт чат с ИИ — справа ему место, слайды сдвигаются -->
    <div
        class="w-full px-4 py-8 transition-[padding]"
        :class="chatOpen && 'lg:pr-[416px]'"
    >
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

            <div class="space-y-2 border-t pt-6">
                <p class="font-medium">Шаблон</p>
                <template v-for="g in templateGroups" :key="g.key">
                    <p class="text-muted-foreground pt-2 text-sm">
                        {{ g.name }}
                    </p>
                    <div class="grid gap-2 sm:grid-cols-3">
                        <button
                            v-for="t in g.items"
                            :key="t.key"
                            type="button"
                            class="border-border cursor-pointer rounded-lg border p-2 pb-2.5 text-left text-sm transition-colors"
                            :class="
                                startTemplate === t.key
                                    ? 'border-foreground'
                                    : 'hover:border-foreground/40'
                            "
                            @click="startTemplate = t.key"
                        >
                            <TemplateCover :template="t" class="mb-2" />
                            {{ t.name }}
                            <span class="text-muted-foreground block text-xs">
                                {{ t.note }}
                            </span>
                        </button>
                    </div>
                </template>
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
                        v-if="SHOW_OLD_EDITOR && current.editUrl"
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
                        v-if="canEdit"
                        variant="outline"
                        size="sm"
                        :class="chatOpen && 'border-action text-action'"
                        @click="chatOpen = !chatOpen"
                    >
                        <Sparkles class="size-4" />
                        Чат с ИИ
                    </Button>
                    <Button
                        v-if="SHOW_OLD_EDITOR && current.editUrl"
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
                        {{ copied ? 'Скопировано' : 'Поделиться' }}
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
                            <DropdownMenuItem
                                v-if="SHOW_OLD_EDITOR && current.editUrl"
                                as-child
                            >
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
                            <DropdownMenuItem
                                v-if="SHOW_OLD_EDITOR && current.editUrl"
                                as-child
                            >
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

                <!-- Чат с ИИ: справа во всю высоту окна -->
                <Teleport v-if="clientReady" to="body">
                    <aside
                        v-if="chatOpen && canEdit"
                        class="bg-background border-border fixed top-0 right-0 bottom-0 z-40 flex w-full flex-col border-l shadow-xl sm:w-[400px]"
                    >
                        <header
                            class="border-border flex flex-none items-center gap-2 border-b px-4 py-3"
                        >
                            <Sparkles class="text-action size-5" />
                            <h2 class="flex-1 text-base font-semibold">
                                Чат с ИИ
                            </h2>
                            <Button
                                v-if="chatMessages.length"
                                variant="ghost"
                                size="sm"
                                @click="clearChat"
                            >
                                <RotateCcw class="size-4" />
                                Очистить
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Закрыть"
                                @click="chatOpen = false"
                            >
                                <X class="size-4" />
                            </Button>
                        </header>

                        <div
                            ref="chatList"
                            class="flex-1 space-y-4 overflow-y-auto px-4 py-4"
                        >
                            <div
                                v-if="!chatMessages.length"
                                class="text-muted-foreground flex h-full flex-col items-center justify-center gap-2 text-center text-sm"
                            >
                                <MessageSquareText class="size-8 opacity-40" />
                                <p>
                                    Попросите поправить презентацию или один
                                    слайд: «сделай короче», «добавь слайд про
                                    риски», «перепиши проще».
                                </p>
                            </div>

                            <div
                                v-for="m in chatMessages"
                                :key="m.id"
                                class="space-y-2"
                            >
                                <!-- Просьба человека -->
                                <div class="flex justify-end">
                                    <div
                                        class="bg-secondary max-w-[85%] rounded-2xl rounded-br-md px-3 py-2 text-sm"
                                    >
                                        <p class="whitespace-pre-wrap">
                                            {{ m.instruction }}
                                        </p>
                                        <p
                                            class="text-muted-foreground mt-1 text-right text-[11px]"
                                        >
                                            {{
                                                m.slide !== null
                                                    ? 'Слайд ' +
                                                      (m.slide + 1) +
                                                      ' · '
                                                    : ''
                                            }}{{ chatTime(m.at) }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Ответ ИИ -->
                                <div class="flex items-start gap-2">
                                    <Sparkles
                                        class="text-action mt-1 size-4 flex-none"
                                    />
                                    <div class="min-w-0 flex-1 text-sm">
                                        <p
                                            v-if="m.status === 'pending'"
                                            class="text-muted-foreground flex items-center gap-2"
                                        >
                                            <Spinner />
                                            Правлю…
                                        </p>
                                        <p
                                            v-else-if="m.status === 'failed'"
                                            class="text-destructive"
                                        >
                                            {{
                                                m.error ??
                                                'Не получилось внести правку.'
                                            }}
                                        </p>
                                        <template v-else>
                                            <p class="whitespace-pre-wrap">
                                                {{ m.reply ?? 'Готово.' }}
                                            </p>
                                            <!-- ИИ закончил, когда страница была закрыта: результат ждёт -->
                                            <Button
                                                v-if="m.canApply"
                                                variant="ghost"
                                                size="sm"
                                                class="text-action mt-1 -ml-2 h-7"
                                                :disabled="
                                                    applying !== null ||
                                                    aiPending
                                                "
                                                @click="applyFromChat(m)"
                                            >
                                                <Check class="size-3.5" />
                                                {{
                                                    applying === m.id
                                                        ? 'Применяем…'
                                                        : 'Применить правку'
                                                }}
                                            </Button>
                                            <Button
                                                v-if="m.canRevert"
                                                variant="ghost"
                                                size="sm"
                                                class="text-action mt-1 -ml-2 h-7"
                                                :disabled="reverting !== null"
                                                @click="revertAi(m)"
                                            >
                                                <Undo2 class="size-3.5" />
                                                {{
                                                    reverting === m.id
                                                        ? 'Возвращаем…'
                                                        : 'Вернуть как было'
                                                }}
                                            </Button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <form
                            class="border-border flex-none space-y-2 border-t p-3"
                            @submit.prevent="sendChat"
                        >
                            <div
                                class="border-input focus-within:ring-ring/50 rounded-xl border p-2 transition-[box-shadow] focus-within:ring-[3px]"
                            >
                                <textarea
                                    v-model="chatText"
                                    rows="3"
                                    maxlength="1000"
                                    :disabled="aiLeft < 1"
                                    :placeholder="
                                        aiLeft < 1
                                            ? 'Правки через ИИ для этой презентации закончились'
                                            : 'Что поправить в презентации?'
                                    "
                                    class="w-full resize-none bg-transparent px-1 text-sm outline-none"
                                    @keydown.enter.exact.prevent="sendChat"
                                />
                                <div class="flex items-center gap-2">
                                    <SelectNative
                                        v-model="chatScope"
                                        class="h-8 w-auto py-0 pr-8 pl-3 text-sm font-normal sm:text-sm"
                                    >
                                        <option value="deck">
                                            Вся презентация
                                        </option>
                                        <option value="slide">
                                            Этот слайд
                                        </option>
                                    </SelectNative>
                                    <span
                                        class="text-muted-foreground flex-1 text-right text-xs"
                                    >
                                        Осталось {{ aiLeft }} из {{ aiLimit }}
                                    </span>
                                    <Button
                                        type="submit"
                                        size="icon-sm"
                                        class="rounded-full"
                                        aria-label="Отправить"
                                        :disabled="
                                            !chatText.trim() ||
                                            aiPending ||
                                            aiLeft < 1
                                        "
                                    >
                                        <PaperPlane class="size-4" />
                                    </Button>
                                </div>
                            </div>
                        </form>
                    </aside>
                </Teleport>

                <!-- Панель оформления текста: размер, цвет, начертание, выравнивание -->
                <Teleport v-if="clientReady" to="body">
                    <div
                        v-if="fxBar"
                        ref="fxBarEl"
                        class="bg-popover text-popover-foreground border-border fixed z-50 flex items-center gap-1 rounded-2xl border px-2 py-1.5 shadow-xl"
                        :style="{
                            left: fxBar.left + 'px',
                            top: fxBar.top + 'px',
                        }"
                    >
                        <SelectNative
                            :model-value="fx.size ?? 'md'"
                            class="h-9 w-auto border-0 shadow-none"
                            aria-label="Размер текста"
                            @update:model-value="
                                setFx(
                                    'size',
                                    $event === 'md' ? null : String($event),
                                )
                            "
                        >
                            <option
                                v-for="sz in FX_SIZES"
                                :key="sz.key"
                                :value="sz.key"
                            >
                                {{ sz.label }}
                            </option>
                        </SelectNative>

                        <span class="bg-border mx-1 h-6 w-px" />

                        <label
                            class="hover:bg-secondary flex size-9 cursor-pointer flex-col items-center justify-center rounded-lg"
                            title="Цвет текста"
                        >
                            <span class="text-base leading-none font-bold"
                                >A</span
                            >
                            <span
                                class="border-border mt-0.5 h-1.5 w-5 rounded-sm border"
                                :style="{
                                    background:
                                        fx.color ?? fxBar.computed.color,
                                }"
                            />
                            <input
                                type="color"
                                class="sr-only"
                                :value="fx.color ?? fxBar.computed.color"
                                @input="
                                    setFx(
                                        'color',
                                        ($event.target as HTMLInputElement)
                                            .value,
                                    )
                                "
                            />
                        </label>
                        <Button
                            v-if="fx.color"
                            variant="ghost"
                            size="icon-sm"
                            title="Цвет как в теме"
                            aria-label="Цвет как в теме"
                            @click="setFx('color', null)"
                        >
                            <RotateCcw class="size-3.5" />
                        </Button>

                        <span class="bg-border mx-1 h-6 w-px" />

                        <Button
                            v-for="b in [
                                { key: 'bold', icon: Bold, label: 'Жирный' },
                                {
                                    key: 'italic',
                                    icon: Italic,
                                    label: 'Курсив',
                                },
                                {
                                    key: 'underline',
                                    icon: Underline,
                                    label: 'Подчёркнутый',
                                },
                                {
                                    key: 'strike',
                                    icon: Strikethrough,
                                    label: 'Зачёркнутый',
                                },
                            ] as const"
                            :key="b.key"
                            variant="ghost"
                            size="icon"
                            class="size-9"
                            :class="
                                fxActive(b.key) && 'bg-action/10 text-action'
                            "
                            :title="b.label"
                            :aria-label="b.label"
                            :aria-pressed="fxActive(b.key)"
                            @click="toggleFx(b.key)"
                        >
                            <component :is="b.icon" class="size-4" />
                        </Button>

                        <span class="bg-border mx-1 h-6 w-px" />

                        <Button
                            v-for="a in [
                                {
                                    key: 'left',
                                    icon: AlignLeft,
                                    label: 'По левому краю',
                                },
                                {
                                    key: 'center',
                                    icon: AlignCenter,
                                    label: 'По центру',
                                },
                                {
                                    key: 'right',
                                    icon: AlignRight,
                                    label: 'По правому краю',
                                },
                            ] as const"
                            :key="a.key"
                            variant="ghost"
                            size="icon"
                            class="size-9"
                            :class="
                                fxAlign === a.key && 'bg-action/10 text-action'
                            "
                            :title="a.label"
                            :aria-label="a.label"
                            :aria-pressed="fxAlign === a.key"
                            @click="setFx('align', a.key)"
                        >
                            <component :is="a.icon" class="size-4" />
                        </Button>
                    </div>
                </Teleport>

                <!-- ИИ на слайде: своя просьба и готовые подсказки -->
                <Teleport v-if="clientReady" to="body">
                    <div
                        v-if="aiMenu"
                        ref="aiMenuEl"
                        class="bg-popover text-popover-foreground border-border fixed z-50 w-[440px] max-w-[calc(100vw-16px)] space-y-3 rounded-2xl border p-4 shadow-xl"
                        :style="{
                            left: aiMenu.left + 'px',
                            top: aiMenu.top + 'px',
                        }"
                    >
                        <p class="text-muted-foreground text-sm">
                            Править этот слайд
                        </p>
                        <form
                            class="border-input focus-within:ring-ring/50 rounded-xl border p-2 transition-[box-shadow] focus-within:ring-[3px]"
                            @submit.prevent="aiOnSlide(aiMenuText)"
                        >
                            <textarea
                                v-model="aiMenuText"
                                rows="2"
                                maxlength="1000"
                                autofocus
                                placeholder="Что поменять на слайде?"
                                class="w-full resize-none bg-transparent px-1 text-base outline-none"
                                @keydown.enter.exact.prevent="
                                    aiOnSlide(aiMenuText)
                                "
                            />
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-muted-foreground px-1 text-xs"
                                >
                                    ИИ-правок осталось {{ aiLeft }} из
                                    {{ aiLimit }}
                                </span>
                                <Button
                                    type="submit"
                                    size="icon-sm"
                                    class="rounded-full"
                                    aria-label="Отправить"
                                    :disabled="
                                        !aiMenuText.trim() ||
                                        aiPending ||
                                        aiLeft < 1
                                    "
                                >
                                    <PaperPlane class="size-4" />
                                </Button>
                            </div>
                        </form>

                        <p class="text-muted-foreground pt-1 text-sm">Текст</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="item in AI_WRITING"
                                :key="item.label"
                                type="button"
                                class="bg-secondary hover:bg-secondary/70 flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium transition-colors disabled:cursor-default disabled:opacity-50"
                                :disabled="aiPending || aiLeft < 1"
                                @click="aiQuick(item)"
                            >
                                <component :is="item.icon" class="size-4" />
                                {{ item.label }}
                            </button>
                        </div>

                        <p class="text-muted-foreground pt-1 text-sm">
                            Картинки и графики
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="item in AI_VISUAL"
                                :key="item.label"
                                type="button"
                                class="bg-secondary hover:bg-secondary/70 flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium transition-colors disabled:cursor-default disabled:opacity-50"
                                :disabled="aiPending || aiLeft < 1"
                                @click="aiQuick(item)"
                            >
                                <component :is="item.icon" class="size-4" />
                                {{
                                    'image' in item && aiMenuHasImage
                                        ? 'Изменить картинку'
                                        : item.label
                                }}
                            </button>
                        </div>

                        <!-- Переход в чат: там вся переписка и «Вернуть как было» -->
                        <button
                            type="button"
                            class="text-action border-border flex w-full cursor-pointer items-center justify-center gap-1.5 border-t pt-3 text-sm font-medium hover:underline"
                            @click="
                                closeAiMenu();
                                chatOpen = true;
                            "
                        >
                            <MessageSquareText class="size-4" />
                            Открыть чат с историей правок
                        </button>
                    </div>
                </Teleport>

                <!-- Меню слайда: расположение картинки, замена, фон -->
                <Teleport v-if="clientReady" to="body">
                    <div
                        v-if="slideMenu && menuSlide"
                        ref="slideMenuEl"
                        class="bg-popover text-popover-foreground border-border fixed z-50 w-80 space-y-4 rounded-2xl border p-4 shadow-xl"
                        :style="{
                            left: slideMenu.left + 'px',
                            top: slideMenu.top + 'px',
                        }"
                    >
                        <!-- Тип слайда: пункты, числа, цитата, график… -->
                        <div class="flex items-center gap-3">
                            <LayoutTemplate
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-none text-sm">Тип</span>
                            <!-- Выбор типа — в окне со схемами, как у нового слайда -->
                            <button
                                type="button"
                                class="border-input bg-card hover:border-action/50 flex h-9 min-w-0 flex-1 cursor-pointer items-center gap-2 rounded-lg border pr-3 pl-3.5 text-left text-[15px] font-medium transition-colors"
                                @click="openTypePicker"
                            >
                                <span class="min-w-0 flex-1 truncate">
                                    {{
                                        props.layouts.find(
                                            (l) => l.key === menuSlide!.layout,
                                        )?.name ?? menuSlide.layout
                                    }}
                                </span>
                                <ChevronDown
                                    class="text-muted-foreground size-4 flex-none"
                                />
                            </button>
                        </div>

                        <div
                            v-if="menuSlide.layout === 'title'"
                            class="grid grid-cols-5 gap-1.5"
                        >
                            <button
                                v-for="pos in COVER_POSITIONS"
                                :key="pos.key"
                                type="button"
                                :title="pos.label"
                                :aria-label="pos.label"
                                :aria-pressed="coverPosition === pos.key"
                                class="flex h-11 cursor-pointer items-center justify-center rounded-full border transition-colors"
                                :class="
                                    coverPosition === pos.key
                                        ? 'border-action bg-action/10 text-action'
                                        : 'border-border hover:border-action/50 text-muted-foreground'
                                "
                                @click="setCover(pos.key)"
                            >
                                <svg
                                    width="30"
                                    height="21"
                                    viewBox="0 0 34 24"
                                    fill="none"
                                >
                                    <rect
                                        v-if="pos.key === 'split'"
                                        x="17"
                                        y="1"
                                        width="16"
                                        height="22"
                                        rx="3"
                                        fill="currentColor"
                                        fill-opacity="0.45"
                                    />
                                    <rect
                                        v-else-if="pos.key !== 'plain'"
                                        x="1"
                                        y="1"
                                        width="32"
                                        height="22"
                                        rx="3"
                                        fill="currentColor"
                                        fill-opacity="0.35"
                                    />
                                    <rect
                                        x="1"
                                        y="1"
                                        width="32"
                                        height="22"
                                        rx="3"
                                        stroke="currentColor"
                                        stroke-width="2"
                                    />
                                    <!-- Где стоит название -->
                                    <rect
                                        :x="pos.key === 'center' ? 11 : 5"
                                        :y="
                                            pos.key === 'bottom'
                                                ? 16
                                                : pos.key === 'center'
                                                  ? 10.5
                                                  : 9
                                        "
                                        :width="pos.key === 'center' ? 12 : 10"
                                        height="3"
                                        rx="1.5"
                                        fill="currentColor"
                                    />
                                </svg>
                            </button>
                        </div>

                        <div
                            v-if="IMAGE_LAYOUTS.includes(menuSlide.layout)"
                            class="grid grid-cols-4 gap-2"
                        >
                            <button
                                v-for="pos in POSITIONS"
                                :key="pos.key"
                                type="button"
                                :title="pos.label"
                                :aria-label="pos.label"
                                :aria-pressed="menuPosition === pos.key"
                                class="flex h-12 cursor-pointer items-center justify-center rounded-full border transition-colors"
                                :class="
                                    menuPosition === pos.key
                                        ? 'border-action bg-action/10 text-action'
                                        : 'border-border hover:border-action/50 text-muted-foreground'
                                "
                                @click="setPosition(pos.key)"
                            >
                                <svg
                                    width="34"
                                    height="24"
                                    viewBox="0 0 34 24"
                                    fill="none"
                                >
                                    <rect
                                        x="1"
                                        y="1"
                                        width="32"
                                        height="22"
                                        rx="3"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        :fill="
                                            pos.key === 'background'
                                                ? 'currentColor'
                                                : 'none'
                                        "
                                        :fill-opacity="
                                            pos.key === 'background' ? 0.35 : 0
                                        "
                                    />
                                    <rect
                                        v-if="
                                            pos.key === 'left' ||
                                            pos.key === 'right'
                                        "
                                        :x="pos.key === 'left' ? 1 : 17"
                                        y="1"
                                        width="16"
                                        height="22"
                                        rx="3"
                                        fill="currentColor"
                                        fill-opacity="0.45"
                                    />
                                </svg>
                            </button>
                        </div>

                        <div
                            v-if="
                                IMAGE_LAYOUTS.includes(menuSlide.layout) ||
                                menuSlide.layout === 'title'
                            "
                            class="flex items-center gap-3"
                        >
                            <ImageUp
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-1 text-sm">Картинка</span>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-action"
                                @click="editImageFromMenu"
                            >
                                {{
                                    menuSlide.image?.path
                                        ? 'Изменить'
                                        : 'Добавить'
                                }}
                            </Button>
                            <Button
                                v-if="menuSlide.image?.path"
                                variant="ghost"
                                size="icon-sm"
                                class="text-destructive"
                                aria-label="Убрать картинку"
                                title="Убрать картинку"
                                @click="removeImageFromMenu"
                            >
                                <ImageOff class="size-4" />
                            </Button>
                        </div>

                        <!-- Источники: список в окне -->
                        <div
                            v-if="menuSlide.layout === 'sources'"
                            class="flex items-center gap-3"
                        >
                            <Link2
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-1 text-sm">
                                Источники
                                <span class="text-muted-foreground">
                                    ·
                                    {{
                                        ((menuSlide.sources ?? []) as Source[])
                                            .length
                                    }}
                                </span>
                            </span>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-action"
                                @click="openSourcesFromMenu"
                            >
                                Изменить
                            </Button>
                        </div>

                        <!-- Автор на обложке: имя, класс, дата -->
                        <div
                            v-if="menuSlide.layout === 'title'"
                            class="flex items-center gap-3"
                        >
                            <UserRound
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <template v-if="authorOpen">
                                <input
                                    ref="authorInput"
                                    :value="String(menuSlide.author ?? '')"
                                    maxlength="120"
                                    placeholder="Введите имя автора"
                                    class="border-input focus-visible:ring-ring/50 h-9 min-w-0 flex-1 rounded-full border bg-transparent px-3 text-sm outline-none focus-visible:ring-[3px]"
                                    @input="
                                        setAuthor(
                                            ($event.target as HTMLInputElement)
                                                .value,
                                        )
                                    "
                                    @keydown.enter="closeSlideMenu"
                                />
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-muted-foreground"
                                    aria-label="Убрать автора"
                                    title="Убрать автора"
                                    @click="removeAuthor"
                                >
                                    <X class="size-4" />
                                </Button>
                            </template>
                            <template v-else>
                                <span class="flex-1 text-sm">Автор</span>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    class="text-action"
                                    @click="addAuthor"
                                >
                                    Добавить автора
                                </Button>
                            </template>
                        </div>

                        <!-- Раскладка пунктов: список, карточки, колонки… -->
                        <div
                            v-if="menuVariants.length"
                            class="flex items-center gap-3"
                        >
                            <Rows3
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-none text-sm">Раскладка</span>
                            <SelectNative
                                :model-value="menuVariant"
                                class="h-9 min-w-0 flex-1"
                                @update:model-value="setVariant(String($event))"
                            >
                                <option
                                    v-for="v in menuVariants"
                                    :key="v.key"
                                    :value="v.key"
                                    :disabled="!variantFits(v)"
                                >
                                    {{ v.name
                                    }}{{
                                        !variantFits(v) && v.fits
                                            ? ` — нужно ${v.fits[0]}–${v.fits[1]} пунктов`
                                            : ''
                                    }}
                                </option>
                            </SelectNative>
                        </div>

                        <div
                            v-if="menuHasMarkers"
                            class="flex items-center gap-3"
                        >
                            <List
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-1 text-sm">Маркеры</span>
                            <div
                                class="border-border flex rounded-full border p-0.5"
                            >
                                <button
                                    v-for="m in menuMarkers"
                                    :key="m.key"
                                    type="button"
                                    :aria-pressed="menuMarker === m.key"
                                    class="cursor-pointer rounded-full px-2.5 py-1 text-xs whitespace-nowrap transition-colors"
                                    :class="
                                        menuMarker === m.key
                                            ? 'bg-action/10 text-action font-medium'
                                            : 'text-muted-foreground hover:text-foreground'
                                    "
                                    @click="setMarker(m.key)"
                                >
                                    {{ m.label }}
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <Palette
                                class="text-muted-foreground size-4 flex-none"
                            />
                            <span class="flex-1 text-sm">Фон слайда</span>
                            <label
                                class="border-border hover:border-action/50 flex h-9 cursor-pointer items-center gap-2 rounded-full border px-3 text-sm"
                            >
                                <span
                                    class="border-border size-5 rounded-full border"
                                    :style="{
                                        background:
                                            menuSlide.background ??
                                            'transparent',
                                    }"
                                />
                                {{
                                    menuSlide.background
                                        ? menuSlide.background.toUpperCase()
                                        : 'Как в теме'
                                }}
                                <input
                                    type="color"
                                    class="sr-only"
                                    :value="menuSlide.background ?? '#ffffff'"
                                    @input="
                                        setBackground(
                                            ($event.target as HTMLInputElement)
                                                .value,
                                        )
                                    "
                                />
                            </label>
                            <Button
                                v-if="menuSlide.background"
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Фон как в теме"
                                title="Фон как в теме"
                                @click="setBackground(null)"
                            >
                                <RotateCcw class="size-4" />
                            </Button>
                        </div>

                        <!-- Удалить слайд: ошибся — «Отменить» -->
                        <div class="border-border -mx-4 border-t px-4 pt-3">
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-destructive hover:text-destructive -ml-2"
                                :disabled="!canDeleteSlide"
                                @click="deleteSlide"
                            >
                                <Trash2 class="size-4" />
                                Удалить слайд
                            </Button>
                        </div>
                    </div>
                </Teleport>

                <Dialog v-model:open="newSlideOpen">
                    <DialogContent
                        class="max-h-[90vh] overflow-y-auto sm:max-w-2xl"
                    >
                        <DialogHeader>
                            <DialogTitle>
                                {{
                                    typeFor === null
                                        ? 'Новый слайд'
                                        : 'Тип слайда'
                                }}
                            </DialogTitle>
                            <DialogDescription>
                                {{
                                    typeFor === null
                                        ? 'Встанет после текущего. Текст впишете прямо на слайде.'
                                        : 'Текст перенесём в новый тип. Вернёте прежний — всё будет на месте.'
                                }}
                            </DialogDescription>
                        </DialogHeader>
                        <!-- Источники собираются сами: в окне они видны,
                             только когда это и есть слайд источников -->
                        <SlideTypePicker
                            :types="
                                typeCurrent === 'sources'
                                    ? props.layouts
                                    : slideTypes
                            "
                            :current="typeCurrent"
                            @pick="pickType"
                        />
                    </DialogContent>
                </Dialog>

                <Dialog v-model:open="historyOpen">
                    <DialogContent class="sm:max-w-lg">
                        <DialogHeader>
                            <DialogTitle>История версий</DialogTitle>
                            <DialogDescription>
                                Версии сохраняются перед каждой правкой. Вернуть
                                можно любую — текущая тоже останется в истории.
                            </DialogDescription>
                        </DialogHeader>

                        <p
                            v-if="versions === null"
                            class="text-muted-foreground py-6 text-center text-sm"
                        >
                            Загружаем…
                        </p>
                        <p
                            v-else-if="!versions.length"
                            class="text-muted-foreground py-6 text-center text-sm"
                        >
                            Пока нет прежних версий: они появятся после первой
                            правки.
                        </p>
                        <ul v-else class="-mx-2 max-h-[60vh] overflow-y-auto">
                            <li
                                v-for="v in versions"
                                :key="v.id"
                                class="hover:bg-secondary/60 flex items-center gap-3 rounded-lg px-2 py-2"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium">
                                        {{ v.label }}
                                    </p>
                                    <p
                                        class="text-muted-foreground truncate text-xs"
                                    >
                                        {{ versionTime(v.at) }} ·
                                        {{ slides(v.slides) }} · {{ v.title }}
                                    </p>
                                </div>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="restoring !== null"
                                    @click="restoreVersion(v)"
                                >
                                    {{
                                        restoring === v.id
                                            ? 'Возвращаем…'
                                            : 'Вернуть'
                                    }}
                                </Button>
                            </li>
                        </ul>
                        <p v-if="historyError" class="text-destructive text-sm">
                            {{ historyError }}
                        </p>
                    </DialogContent>
                </Dialog>

                <Dialog
                    :open="imageSlide !== null"
                    @update:open="!$event && (imageSlide = null)"
                >
                    <DialogContent class="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>
                                {{
                                    imageHas
                                        ? 'Картинка слайда'
                                        : 'Добавить картинку'
                                }}
                            </DialogTitle>
                            <DialogDescription>
                                Загрузите свою, попросите ИИ поправить эту или
                                нарисовать новую в стиле презентации. Не
                                понравится — отмените стрелкой.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="space-y-4">
                            <input
                                ref="imageInput"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                class="hidden"
                                @change="uploadImage"
                            />
                            <Button
                                variant="outline"
                                class="w-full"
                                :disabled="imageBusy !== null"
                                @click="imageInput?.click()"
                            >
                                <Spinner v-if="imageBusy === 'upload'" />
                                <ImageUp v-else class="size-4" />
                                Загрузить свою картинку
                            </Button>
                            <p
                                class="text-muted-foreground -mt-2 text-center text-xs"
                            >
                                JPG, PNG или WebP до 10 МБ
                            </p>

                            <!-- Поправить нынешнюю картинку: та же ИИ-правка -->
                            <div
                                v-if="imageHas"
                                class="border-rule space-y-2 border-t pt-4"
                            >
                                <p class="text-sm font-medium">
                                    Изменить эту картинку через ИИ
                                </p>
                                <Input
                                    v-model="imageRequest"
                                    maxlength="500"
                                    :disabled="imageBusy !== null"
                                    placeholder="Что поменять: «сделай вечер», «убери людей»"
                                    @keydown.enter.prevent="drawImage('edit')"
                                />
                                <p class="text-muted-foreground text-xs">
                                    Остальное на картинке останется как было.
                                    Это одна ИИ-правка: осталось {{ aiLeft }} из
                                    {{ aiLimit }}.
                                </p>
                                <Button
                                    class="w-full"
                                    :disabled="
                                        imageBusy !== null ||
                                        aiLeft < 1 ||
                                        !imageRequest.trim()
                                    "
                                    @click="drawImage('edit')"
                                >
                                    <Spinner v-if="imageBusy === 'edit'" />
                                    <Sparkles v-else class="size-4" />
                                    {{
                                        imageBusy === 'edit'
                                            ? 'Меняем… до минуты'
                                            : 'Изменить картинку'
                                    }}
                                </Button>
                            </div>

                            <div class="border-rule space-y-2 border-t pt-4">
                                <p class="text-sm font-medium">
                                    {{
                                        imageHas
                                            ? 'Или нарисовать новую'
                                            : 'Нарисовать ИИ'
                                    }}
                                </p>
                                <Input
                                    v-model="imageScene"
                                    maxlength="500"
                                    :disabled="imageBusy !== null"
                                    placeholder="Что нарисовать: «маяк на скале на закате»"
                                />
                                <p class="text-muted-foreground text-xs">
                                    Пусто — нарисуем заново по теме слайда. Это
                                    одна ИИ-правка: осталось {{ aiLeft }} из
                                    {{ aiLimit }}.
                                </p>
                                <Button
                                    class="w-full"
                                    :disabled="imageBusy !== null || aiLeft < 1"
                                    @click="drawImage('draw')"
                                >
                                    <Spinner v-if="imageBusy === 'draw'" />
                                    <Sparkles v-else class="size-4" />
                                    {{
                                        imageBusy === 'draw'
                                            ? 'Рисуем… до минуты'
                                            : 'Нарисовать'
                                    }}
                                </Button>
                            </div>

                            <p
                                v-if="imageError"
                                class="text-destructive text-sm"
                            >
                                {{ imageError }}
                            </p>
                        </div>

                        <DialogFooter v-if="imageHas">
                            <Button
                                variant="ghost"
                                class="text-destructive"
                                :disabled="imageBusy !== null"
                                @click="removeImageOnSlide"
                            >
                                <ImageOff class="size-4" />
                                Убрать картинку
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                <Dialog
                    :open="sourcesSlide !== null"
                    @update:open="!$event && (sourcesSlide = null)"
                >
                    <DialogContent
                        class="max-h-[90vh] overflow-y-auto sm:max-w-xl"
                    >
                        <DialogHeader>
                            <DialogTitle>Источники</DialogTitle>
                            <DialogDescription>
                                Название и ссылка. Без названия на слайде будет
                                адрес сайта.
                            </DialogDescription>
                        </DialogHeader>

                        <ol class="space-y-3">
                            <li
                                v-for="(s, i) in sourcesDraft"
                                :key="i"
                                class="flex items-start gap-2"
                            >
                                <span
                                    class="text-muted-foreground w-5 flex-none pt-2.5 text-right text-sm tabular-nums"
                                >
                                    {{ i + 1 }}
                                </span>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <Input
                                        v-model="s.title"
                                        maxlength="200"
                                        placeholder="Название"
                                    />
                                    <Input
                                        v-model="s.url"
                                        maxlength="500"
                                        type="url"
                                        inputmode="url"
                                        placeholder="https://…"
                                    />
                                </div>
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    class="text-muted-foreground hover:text-destructive mt-1.5"
                                    aria-label="Убрать источник"
                                    title="Убрать источник"
                                    @click="sourcesDraft.splice(i, 1)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </li>
                        </ol>

                        <Button
                            v-if="sourcesDraft.length < SOURCES_MAX"
                            variant="ghost"
                            size="sm"
                            class="text-action self-start"
                            @click="sourcesDraft.push({ title: '', url: '' })"
                        >
                            + Источник
                        </Button>

                        <p v-if="sourcesError" class="text-destructive text-sm">
                            {{ sourcesError }}
                        </p>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button variant="outline">Отмена</Button>
                            </DialogClose>
                            <Button @click="applySources">Применить</Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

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
                        <div class="max-h-[70vh] space-y-4 overflow-y-auto">
                            <section
                                v-for="g in templateGroups"
                                :key="g.key"
                                class="space-y-2"
                            >
                                <p
                                    class="text-muted-foreground px-0.5 text-sm font-medium"
                                >
                                    {{ g.name }}
                                </p>
                                <div
                                    class="grid grid-cols-2 gap-3 sm:grid-cols-3"
                                >
                                    <button
                                        v-for="t in g.items"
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
                            </section>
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
                    @submit.prevent="askAi()"
                >
                    <Sparkles
                        class="text-action hidden size-4 flex-none sm:block"
                    />
                    <!-- Отправка — самолётиком внутри поля, как в других окнах ИИ -->
                    <div class="relative min-w-0 flex-1 basis-60">
                        <Input
                            v-model="aiInstruction"
                            :disabled="aiPending || aiLeft < 1"
                            maxlength="1000"
                            :placeholder="
                                aiLeft < 1
                                    ? 'Правки через ИИ для этой презентации закончились'
                                    : 'Попросите ИИ: «сделай короче», «добавь слайд про риски»'
                            "
                            class="h-9 w-full pr-14"
                        />
                        <Button
                            type="submit"
                            size="icon-sm"
                            variant="ghost"
                            class="border-input absolute inset-y-px right-px h-auto w-11 rounded-l-none rounded-r-[calc(var(--radius-md)-1px)] border-l transition-colors disabled:opacity-100"
                            :class="
                                aiInstruction.trim() && !aiPending && aiLeft > 0
                                    ? 'bg-foreground text-background hover:bg-foreground/85 hover:text-background'
                                    : 'bg-secondary text-muted-foreground'
                            "
                            :aria-label="aiPending ? 'ИИ правит…' : 'Отправить'"
                            :title="aiPending ? 'ИИ правит…' : 'Отправить'"
                            :disabled="
                                aiPending || aiLeft < 1 || !aiInstruction.trim()
                            "
                        >
                            <Spinner v-if="aiPending" />
                            <PaperPlane v-else class="size-4" />
                        </Button>
                    </div>
                    <SelectNative
                        v-model="aiScope"
                        :disabled="aiPending"
                        class="h-9 w-auto"
                    >
                        <option value="deck">Вся презентация</option>
                        <option value="slide">Этот слайд</option>
                    </SelectNative>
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
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="size-9"
                                        aria-label="История версий"
                                        :disabled="undoing"
                                        @click="openHistory"
                                    >
                                        <History class="size-4" />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>История версий</TooltipContent>
                            </Tooltip>
                            <Tooltip>
                                <TooltipTrigger as-child>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="icon"
                                        class="size-9"
                                        :class="
                                            chatOpen &&
                                            'border-action text-action'
                                        "
                                        aria-label="Чат с ИИ"
                                        @click="chatOpen = !chatOpen"
                                    >
                                        <MessageSquareText class="size-4" />
                                    </Button>
                                </TooltipTrigger>
                                <TooltipContent>
                                    Чат с ИИ и история правок
                                </TooltipContent>
                            </Tooltip>
                        </div>
                    </TooltipProvider>
                </form>

                <div
                    class="text-muted-foreground flex flex-wrap items-center gap-x-3 gap-y-1 text-xs"
                >
                    <span>
                        Нажмите на текст на слайде, чтобы поправить. Измените
                        порядок слайдов — перетаскиванием миниатюр слева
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
            <!-- Открыт чат — колонке оформления справа места нет: она уходит
                 под слайды, а слайды занимают всю ширину -->
            <div
                class="flex flex-col gap-5"
                :class="!chatOpen && 'lg:flex-row'"
            >
                <!-- Слайд и под ним, по галочке, речь докладчика -->
                <div
                    v-if="canEdit"
                    class="relative flex w-full min-w-0 flex-col gap-3"
                    :class="!chatOpen && 'lg:flex-1'"
                >
                    <!-- Шаблон применяется: слайды перерисовываются -->
                    <div
                        v-if="templating"
                        class="bg-background/70 absolute inset-x-0 top-0 z-20 flex h-[300px] flex-col items-center justify-center gap-2 rounded-2xl backdrop-blur-[2px] sm:h-[440px] lg:h-[560px]"
                    >
                        <Spinner class="size-6" />
                        <span class="text-muted-foreground text-sm">
                            Применяем шаблон…
                        </span>
                    </div>
                    <DeckViewer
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
                        @add-slide="openNewSlide"
                        @chart="openChart"
                        @sources="openSources"
                        @items="onItems"
                        @image="openImage($event)"
                        @menu="openSlideMenu"
                        @ai="openAiMenu"
                        @format="openFx"
                        :active-field="
                            fxBar
                                ? { slide: fxBar.slide, path: fxBar.path }
                                : null
                        "
                        :active="viewIndex"
                        @update:active="viewIndex = $event"
                        class="h-[300px] w-full min-w-0 sm:h-[440px] lg:h-[560px]"
                    />

                    <div
                        v-if="notesOpen && notesSlide"
                        class="bg-card border-border rounded-2xl border p-4"
                    >
                        <div class="mb-2 flex items-center gap-2">
                            <Mic class="text-muted-foreground size-4" />
                            <span class="text-sm font-medium">
                                Речь докладчика · слайд {{ viewIndex + 1 }}
                            </span>
                            <span
                                v-if="notesTime"
                                class="text-muted-foreground ml-auto text-xs"
                            >
                                {{ notesTime }}
                            </span>
                        </div>
                        <Textarea
                            :model-value="notesSlide.notes ?? ''"
                            rows="4"
                            maxlength="1500"
                            class="resize-y"
                            :disabled="aiPending"
                            placeholder="Что сказать на этом слайде. На самом слайде этого текста нет"
                            @update:model-value="setNotes(String($event))"
                        />
                        <!-- ИИ пишет или переписывает речь: одна ИИ-правка -->
                        <div class="mt-2 flex items-center gap-2">
                            <input
                                v-model="notesWish"
                                maxlength="200"
                                :disabled="aiPending || aiLeft < 1"
                                :placeholder="
                                    notesSlide.notes
                                        ? 'Как переписать: короче, проще'
                                        : 'Пожелание, если есть: с примером'
                                "
                                class="border-input focus-visible:ring-ring/50 h-9 min-w-0 flex-1 rounded-lg border bg-transparent px-3 text-sm outline-none focus-visible:ring-[3px]"
                                @keydown.enter.prevent="writeNotes"
                            />
                            <Button
                                variant="outline"
                                size="sm"
                                class="text-action h-9 flex-none"
                                :disabled="aiPending || aiLeft < 1"
                                @click="writeNotes"
                            >
                                <Spinner v-if="aiPending" />
                                <Sparkles v-else class="size-4" />
                                {{
                                    notesSlide.notes
                                        ? 'Переписать с ИИ'
                                        : 'Написать с ИИ'
                                }}
                            </Button>
                        </div>
                        <p class="text-muted-foreground mt-1.5 text-xs">
                            Одна ИИ-правка: осталось {{ aiLeft }} из
                            {{ aiLimit }}
                        </p>
                    </div>
                </div>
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
                    class="h-[300px] w-full min-w-0 sm:h-[440px] lg:h-[560px]"
                    :class="!chatOpen && 'lg:flex-1'"
                />

                <!-- Оформление меняется бесплатно: структура уже готова,
                     перепечатывается только файл -->
                <aside
                    class="flex w-full flex-none flex-col gap-6"
                    :class="
                        chatOpen
                            ? 'sm:grid sm:grid-cols-2 sm:items-start xl:grid-cols-4'
                            : 'lg:w-56'
                    "
                >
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
                        <div class="flex items-center justify-between">
                            <p
                                class="text-muted-foreground text-xs tracking-wide uppercase"
                            >
                                Цветовая гамма
                            </p>
                            <button
                                v-if="paletteChanged"
                                type="button"
                                class="text-muted-foreground hover:text-foreground cursor-pointer rounded p-0.5"
                                title="Вернуть цвета шаблона"
                                aria-label="Вернуть цвета шаблона"
                                @click="
                                    switchLook({
                                        palette: currentTemplate!.palette,
                                    })
                                "
                            >
                                <RotateCcw class="size-3.5" />
                            </button>
                        </div>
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
                    <div
                        v-if="current.sourcesSlide !== null || canEdit"
                        class="space-y-2"
                    >
                        <p
                            class="text-muted-foreground text-xs tracking-wide uppercase"
                        >
                            Слайды
                        </p>
                        <div
                            v-if="current.sourcesSlide !== null"
                            class="flex items-start gap-2.5"
                        >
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
                        <div v-if="canEdit" class="flex items-start gap-2.5">
                            <Checkbox
                                id="speaker-notes"
                                class="mt-0.5"
                                :model-value="notesOpen"
                                @update:model-value="
                                    toggleNotes($event === true)
                                "
                            />
                            <label
                                for="speaker-notes"
                                class="cursor-pointer text-sm leading-snug"
                            >
                                Речь докладчика
                                <span
                                    class="text-muted-foreground block text-xs"
                                >
                                    Текст к каждому слайду — полем под слайдом
                                    <template v-if="notesTotal">
                                        · {{ notesTotal }} на всю презентацию
                                    </template>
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
