<script setup lang="ts">
import DeckViewer from '@/components/DeckViewer.vue';
import Field from '@/components/Field.vue';
import { Head, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    History,
    ImageOff,
    Pencil,
    Plus,
    RefreshCw,
    Sparkles,
    Trash2,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SelectNative } from '@/components/ui/select-native';
import { Textarea } from '@/components/ui/textarea';
import { slides as pluralSlides } from '@/lib/plural';

type Bullet = { title: string; text: string };
type Stat = { value: string; label: string };
type Quote = { text: string; author: string } | null;
type Source = { title: string; url: string };

/* Картинку рисует нейросеть при генерации; здесь её можно только убрать */
type SlideImage = {
    path?: string | null;
    side?: string;
    scene?: string;
    format?: string;
    failed?: boolean;
};

/* График (Chart на сервере). Значения из полей ввода — строки,
   сервер сам разберёт «12,5» и «1 200» */
type ChartSeries = { name: string; values: (number | string | null)[] };

type ChartData = {
    type: string;
    unit: string;
    labels: string[];
    series: ChartSeries[];
    source: string;
};

type Slide = {
    layout: string;
    heading: string;
    subheading: string | null;
    bullets: Bullet[];
    stats: Stat[];
    quote: Quote;
    notes: string | null;
    image?: SlideImage | null;
    sources?: Source[];
    /** Скрыт со страницы презентации: в просмотр и PDF не попадает */
    hidden?: boolean;
    /** Раскладка внутри вёрстки (LayoutVariants): только пункты и обложка */
    variant?: string | null;
    /** Маркеры пунктов без значков: номера или точки */
    marker?: string | null;
    chart?: ChartData | null;
};

const props = defineProps<{
    presentation: {
        id: number;
        title: string;
        subtitle: string | null;
        slides: Slide[];
        previewUrl: string;
        showUrl: string;
        /** Пробная версия: водяной знак и запрет копирования */
        locked: boolean;
    };
    layouts: { key: string; name: string }[];
    /** Правки через ИИ на эту презентацию: лимит по тарифу и сколько уже было */
    aiEdits: { limit: number; used: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Презентации', href: '/presentations' }],
    },
});

/*
   Работаем с копией: пока не сохранили, оригинал не трогаем.
   structuredClone тут не подходит — свойства Inertia обёрнуты
   в реактивные Proxy, а он такие объекты клонировать не умеет.
*/
const clone = <T>(value: T): T => JSON.parse(JSON.stringify(value)) as T;

const title = ref(props.presentation.title);
const subtitle = ref(props.presentation.subtitle ?? '');
const slides = ref<Slide[]>(clone(props.presentation.slides));

const active = ref(0);
const saving = ref(false);
const errors = ref<Record<string, string>>({});

/* ---------- Несохранённые правки ---------- */

/*
   Слепок последнего сохранённого состояния. Сравнение строк грубовато,
   но данные тут простые, а любая правка меняет строку — этого хватает,
   чтобы не выпустить человека с потерянной работой.
*/
const snapshot = ref('');

function currentState(): string {
    return JSON.stringify({
        title: title.value,
        subtitle: subtitle.value,
        slides: slides.value,
    });
}

const isDirty = computed(() => snapshot.value !== currentState());

const leaving = ref(false);

onMounted(() => (snapshot.value = currentState()));

// Закрытие вкладки браузер перехватывает сам, но только если
// на странице есть незавершённая работа
function warnBeforeUnload(event: BeforeUnloadEvent) {
    if (!isDirty.value) return;

    event.preventDefault();
    event.returnValue = '';
}

window.addEventListener('beforeunload', warnBeforeUnload);
onBeforeUnmount(() =>
    window.removeEventListener('beforeunload', warnBeforeUnload),
);

function done() {
    if (isDirty.value) {
        leaving.value = true;

        return;
    }

    router.visit(props.presentation.showUrl);
}

function saveAndLeave() {
    leaving.value = false;
    save(() => router.visit(props.presentation.showUrl));
}

function leaveWithoutSaving() {
    leaving.value = false;
    snapshot.value = currentState();
    router.visit(props.presentation.showUrl);
}

/* ---------- Живое превью ---------- */

/*
   Слайды рисует сервер тем же Blade, что идёт в печать, — так
   не появляется второй реализации вёрстки, которая рано или поздно
   разойдётся с первой. Черновик отправляется в теле запроса и
   до базы не доходит.
*/
const previewHtml = ref('');
const refreshing = ref(false);
// Почему черновик не нарисовался. Без подписи превью просто
// замирает на старом, и непонятно, что мешает
const previewError = ref<string | null>(null);

/* «slides.3.heading» → «Слайд 4: …», чтобы было видно, где искать */
function describeError(key: string, message: string): string {
    const index = /^slides\.(\d+)\./.exec(key)?.[1];

    return index === undefined
        ? message
        : `Слайд ${Number(index) + 1}: ${message}`;
}

let debounce: number | undefined;

function csrfToken(): string {
    const raw = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='));

    return raw ? decodeURIComponent(raw.split('=')[1]) : '';
}

async function refreshPreview() {
    refreshing.value = true;

    try {
        const response = await fetch(props.presentation.previewUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({
                title: title.value,
                subtitle: subtitle.value || null,
                slides: slides.value,
            }),
        });

        if (response.ok) {
            previewHtml.value = await response.text();
            previewError.value = null;
        } else if (response.status === 422) {
            const body = await response.json().catch(() => null);
            const [key, messages] = Object.entries(
                (body?.errors ?? {}) as Record<string, string[]>,
            )[0] ?? ['', []];

            previewError.value = describeError(
                key,
                messages[0] ?? 'Не получилось обновить превью',
            );
        }
    } catch {
        // Превью не критично: не получилось — оставляем прежнее
    } finally {
        refreshing.value = false;
    }
}

function schedulePreview() {
    window.clearTimeout(debounce);
    debounce = window.setTimeout(refreshPreview, 500);
}

// Полсекунды после последнего нажатия — чтобы не дёргать сервер
// на каждую букву, но и не заставлять ждать
watch([title, subtitle, slides], schedulePreview, { deep: true });

void refreshPreview();

onBeforeUnmount(() => window.clearTimeout(debounce));

const layoutName = (key: string) =>
    props.layouts.find((l) => l.key === key)?.name ?? key;

/* Какие поля показывать — зависит от типа вёрстки */
const usesBullets = (layout: string) =>
    ['bullets', 'comparison', 'process', 'matrix', 'closing'].includes(layout);

const usesStats = (layout: string) =>
    ['stats', 'timeline', 'bignumber'].includes(layout);

const usesQuote = (layout: string) => layout === 'quote';

const usesSources = (layout: string) => layout === 'sources';

/*
   Раскладки — как в LayoutVariants на сервере. У пунктов раскладка
   рассчитана на число пунктов: если не помещается, сервер нарисует
   обычный список, поэтому такие варианты здесь неактивны. Слайду
   с картинкой на половину остаётся только список.
*/
type VariantOption = { key: string; name: string; fits?: [number, number] };

const BULLET_VARIANTS: VariantOption[] = [
    { key: 'list', name: 'Список' },
    { key: 'cards', name: 'Карточки', fits: [2, 6] },
    { key: 'columns', name: 'Колонки', fits: [2, 4] },
    { key: 'numbered', name: 'Два столбца с номерами', fits: [4, 6] },
    { key: 'lead', name: 'Главный пункт крупно', fits: [3, 5] },
];

const COVER_PHOTO_VARIANTS: VariantOption[] = [
    { key: 'photo', name: 'Фото на фоне, название слева' },
    { key: 'split', name: 'Пополам: название и фото' },
    { key: 'bottom', name: 'Фото на фоне, название внизу' },
    { key: 'center', name: 'Фото затемнено, название по центру' },
    { key: 'plain', name: 'Без фото, название слева' },
    { key: 'center-plain', name: 'Без фото, название по центру' },
];

const COVER_PLAIN_VARIANTS: VariantOption[] = [
    { key: 'plain', name: 'Название слева' },
    { key: 'center', name: 'Название по центру' },
];

const CLOSING_VARIANTS: VariantOption[] = [
    { key: 'dark', name: 'Тезисы в ряд' },
    { key: 'split', name: 'Вывод слева, тезисы списком' },
];

const variantOptions = (slide: Slide): VariantOption[] => {
    if (slide.layout === 'closing') {
        return CLOSING_VARIANTS;
    }

    if (slide.layout === 'title') {
        return hasImage(slide) ? COVER_PHOTO_VARIANTS : COVER_PLAIN_VARIANTS;
    }

    if (slide.layout === 'bullets' && !hasImage(slide)) {
        return BULLET_VARIANTS;
    }

    return [];
};

const variantFits = (slide: Slide, option: VariantOption) =>
    !option.fits ||
    (slide.bullets.length >= option.fits[0] &&
        slide.bullets.length <= option.fits[1]);

/* Текущая раскладка, как её нарисует сервер */
const currentVariant = (slide: Slide): string => {
    const options = variantOptions(slide);
    const found = options.find((o) => o.key === slide.variant);

    return found && variantFits(slide, found)
        ? found.key
        : (options[0]?.key ?? 'list');
};

/* ---------- Операции над слайдами ---------- */

function addSlide() {
    slides.value.splice(active.value + 1, 0, {
        layout: 'bullets',
        heading: 'Новый слайд',
        subheading: null,
        bullets: [{ title: '', text: '' }],
        stats: [],
        quote: null,
        notes: null,
    });
    active.value += 1;
}

function removeSlide(index: number) {
    if (slides.value.length === 1) return;

    slides.value.splice(index, 1);
    active.value = Math.max(0, Math.min(active.value, slides.value.length - 1));
}

function move(index: number, delta: number) {
    const target = index + delta;
    if (target < 0 || target >= slides.value.length) return;

    const [slide] = slides.value.splice(index, 1);
    slides.value.splice(target, 0, slide);
    active.value = target;
}

function addBullet(slide: Slide) {
    if (slide.bullets.length >= 6) return;
    slide.bullets.push({ title: '', text: '' });
}

function addSource(slide: Slide) {
    slide.sources ??= [];
    if (slide.sources.length >= 12) return;
    slide.sources.push({ title: '', url: '' });
}

function addStat(slide: Slide) {
    if (slide.stats.length >= 4) return;
    slide.stats.push({ value: '', label: '' });
}

/* ---------- График ---------- */

const CHART_TYPES = [
    { key: 'column', name: 'Столбцы' },
    { key: 'bar', name: 'Горизонтальные полосы' },
    { key: 'line', name: 'Линия' },
    { key: 'donut', name: 'Кольцо (доли целого)' },
];

const CHART_MAX_LABELS = 8;
const CHART_MAX_SERIES = 3;

const usesChart = (layout: string) => layout === 'chart';

/*
   Слайд переключили на «График» — даём заготовку. Если на слайде
   были числа (stats), берём их: подписи — в подписи, значения — в ряд.
*/
function ensureChart(slide: Slide) {
    if (slide.chart) return;

    const stats = slide.stats.filter((s) => s.value || s.label);

    slide.chart =
        stats.length >= 2
            ? {
                  type: 'column',
                  unit: '',
                  labels: stats.map((s) => s.label),
                  series: [{ name: '', values: stats.map((s) => s.value) }],
                  source: '',
              }
            : {
                  type: 'column',
                  unit: '',
                  labels: ['2023', '2024', '2025'],
                  series: [{ name: '', values: [null, null, null] }],
                  source: '',
              };
}

function addChartRow(chart: ChartData) {
    if (chart.labels.length >= CHART_MAX_LABELS) return;
    chart.labels.push('');
    chart.series.forEach((s) => s.values.push(null));
}

function removeChartRow(chart: ChartData, row: number) {
    chart.labels.splice(row, 1);
    chart.series.forEach((s) => s.values.splice(row, 1));
}

function addChartSeries(chart: ChartData) {
    if (chart.series.length >= CHART_MAX_SERIES || chart.type === 'donut') {
        return;
    }

    chart.series.push({ name: '', values: chart.labels.map(() => null) });
}

watch(
    () => slides.value[active.value]?.layout,
    (layout) => {
        const slide = slides.value[active.value];

        if (slide && layout && usesChart(layout)) {
            ensureChart(slide);
        }
    },
    { immediate: true },
);

/* ---------- Иллюстрации ---------- */

/*
   Убранную картинку держим до сохранения, чтобы её можно было
   вернуть: файл на сервере удаляется только при сохранении.
   Ключ — сам слайд, а не номер: слайды двигаются и удаляются.
*/
const removedImages = ref(new WeakMap<Slide, SlideImage>());

const hasImage = (slide: Slide) =>
    Boolean(slide.image?.path) && !slide.image?.failed;

function removeImage(slide: Slide) {
    if (!slide.image) return;

    removedImages.value.set(slide, slide.image);
    slide.image = null;
}

function restoreImage(slide: Slide) {
    const image = removedImages.value.get(slide);
    if (!image) return;

    slide.image = image;
    removedImages.value.delete(slide);
}

/* ---------- Правка через ИИ ---------- */

/*
   Просьба уходит вместе с текущим черновиком: человек мог что-то
   поменять и не сохранить. Ответ — предложение: подставляем его в
   черновик, превью обновляется само, а сохранить или отменить решает
   человек. До решения держим прежний черновик (aiBackup).
*/
const aiInstruction = ref('');
const aiScope = ref<'deck' | 'slide'>('deck');
const aiPending = ref(false);
const aiError = ref<string | null>(null);
const aiLeft = ref(Math.max(0, props.aiEdits.limit - props.aiEdits.used));
const aiBackup = ref<string | null>(null);
let aiTimer: number | undefined;

const AI_POLL_MS = 2500;
const AI_POLL_LIMIT_MS = 4 * 60 * 1000;

async function askAi() {
    const instruction = aiInstruction.value.trim();

    if (!instruction || aiPending.value || aiLeft.value < 1) return;

    aiPending.value = true;
    aiError.value = null;

    try {
        const response = await fetch(
            `/presentations/${props.presentation.id}/ai-edits`,
            {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    instruction,
                    slide: aiScope.value === 'slide' ? active.value : null,
                    title: title.value,
                    subtitle: subtitle.value || null,
                    slides: slides.value,
                }),
            },
        );

        const body = await response.json().catch(() => null);

        if (!response.ok) {
            aiError.value =
                body?.message ?? 'Не получилось отправить. Попробуйте ещё раз.';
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
                `/presentations/${props.presentation.id}/ai-edits/${id}`,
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

            if (body.status === 'failed' || !body.result) {
                aiError.value = body.error ?? 'Не получилось внести правку.';

                return;
            }

            applyAi(body.result);
        } catch {
            pollAi(id, startedAt);
        }
    }, AI_POLL_MS);
}

function applyAi(result: {
    title: string;
    subtitle: string | null;
    slides: Slide[];
}) {
    // Отменить можно до самого первого предложения ИИ, а не до последнего
    aiBackup.value ??= currentState();

    title.value = result.title || title.value;
    subtitle.value = result.subtitle ?? '';
    slides.value = result.slides;
    active.value = Math.min(active.value, slides.value.length - 1);
    aiInstruction.value = '';
}

function cancelAi() {
    if (!aiBackup.value) return;

    const before = JSON.parse(aiBackup.value) as {
        title: string;
        subtitle: string;
        slides: Slide[];
    };

    title.value = before.title;
    subtitle.value = before.subtitle;
    slides.value = before.slides;
    active.value = Math.min(active.value, slides.value.length - 1);
    aiBackup.value = null;
}

onBeforeUnmount(() => window.clearTimeout(aiTimer));

/* ---------- История версий ---------- */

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

async function openHistory() {
    historyOpen.value = true;
    versions.value = null;

    try {
        const response = await fetch(
            `/presentations/${props.presentation.id}/versions`,
            { headers: { Accept: 'application/json' } },
        );
        versions.value = (await response.json()).versions;
    } catch {
        versions.value = [];
    }
}

const formatTime = (iso: string | null) =>
    iso
        ? new Date(iso).toLocaleString('ru-RU', {
              day: 'numeric',
              month: 'long',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '';

function restore(version: Version) {
    restoring.value = version.id;

    router.post(
        `/presentations/${props.presentation.id}/versions/${version.id}/restore`,
        {},
        {
            preserveScroll: true,
            // Сервер возвращает на эту же страницу уже с прежней версией:
            // без preserveState редактор собирается заново из неё
            preserveState: false,
            onSuccess: () => (historyOpen.value = false),
            onFinish: () => (restoring.value = null),
        },
    );
}

/* ---------- Сохранение ---------- */

function save(then?: () => void) {
    saving.value = true;
    errors.value = {};

    router.put(
        `/presentations/${props.presentation.id}/outline`,
        {
            title: title.value,
            subtitle: subtitle.value || null,
            slides: slides.value,
            // В истории версий такая правка подписана «До правки ИИ»
            fromAi: aiBackup.value !== null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                snapshot.value = currentState();
                aiBackup.value = null;
                // Файлы убранных картинок сервер уже удалил
                removedImages.value = new WeakMap();
                refreshPreview();
                then?.();
            },
            onError: (e) => (errors.value = e),
            onFinish: () => (saving.value = false),
        },
    );
}

/*
   Ниже 1024px три колонки рядом не помещаются: списку нужно 224px,
   правке — поля во всю ширину, просмотру — хотя бы треть экрана.

   Поэтому там главное — просмотр: он показывает результат, ради
   которого всё и затевалось. Список слайдов живёт в самом просмотре
   (кнопка с сеткой открывает миниатюры), а правка выезжает поверх
   экрана по кнопке и занимает его целиком.
*/
const NARROW = '(max-width: 1023px)';

const narrow = ref(false);
const editing = ref(false);

let media: MediaQueryList | null = null;

function onNarrowChange(event: MediaQueryListEvent) {
    narrow.value = event.matches;

    // Вернулись на широкий экран — накладка больше не нужна,
    // правка и так видна колонкой
    if (!event.matches) editing.value = false;
}

onMounted(() => {
    media = window.matchMedia(NARROW);
    narrow.value = media.matches;
    media.addEventListener('change', onNarrowChange);
});

onBeforeUnmount(() => media?.removeEventListener('change', onNarrowChange));
</script>

<template>
    <Head :title="`Правка — ${title}`" />

    <div class="flex h-[calc(100vh-4rem)] flex-col">
        <!-- Шапка редактора -->
        <div
            class="border-rule flex flex-none flex-wrap items-center gap-x-4 gap-y-2 border-b px-4 py-3"
        >
            <!-- Прозрачное поле, а не Input: это заголовок страницы,
                 который можно править, а не элемент формы.
                 На телефоне занимает всю строку: в одном ряду с тремя
                 кнопками от него оставалось полтора слова -->
            <!--
                textarea, а не input: заголовок бывает длинным, и в
                однострочном поле он уезжает за край, а прочитать его
                можно только прокруткой. field-sizing-content растит
                поле по содержимому, перенос по словам.

                Enter перехватываем: это название, а не текст, и
                переносы строк в нём не нужны — но строка должна
                переноситься сама, по ширине.
            -->
            <textarea
                v-model="title"
                rows="1"
                class="focus-visible:ring-ring/50 order-1 field-sizing-content w-full min-w-0 resize-none rounded-md bg-transparent px-1 text-lg leading-snug font-bold outline-none focus-visible:ring-[3px] sm:w-auto sm:flex-1"
                placeholder="Название презентации"
                @keydown.enter.prevent
            />

            <!-- Полную фразу читать некогда и негде: на узком экране
                 о несохранённом говорит точка у кнопки «Сохранить» -->
            <span
                v-if="isDirty"
                class="text-muted-foreground order-2 hidden flex-none text-sm sm:inline"
            >
                Есть несохранённые правки
            </span>

            <div class="order-3 ml-auto flex flex-none items-center gap-2">
                <Button
                    variant="ghost"
                    size="sm"
                    title="История версий"
                    @click="openHistory"
                >
                    <History class="size-4" />
                    <span class="hidden sm:inline">История</span>
                </Button>

                <Button variant="ghost" size="sm" @click="done">
                    Выйти
                    <span class="hidden sm:inline">из редактора</span>
                </Button>

                <Button
                    size="sm"
                    :disabled="saving || !isDirty"
                    @click="save()"
                >
                    <span
                        v-if="isDirty && !saving"
                        class="bg-background size-1.5 rounded-full sm:hidden"
                        aria-hidden="true"
                    />
                    {{ saving ? 'Сохраняем…' : 'Сохранить' }}
                </Button>
            </div>
        </div>

        <!-- Действия над слайдом на узком экране: сам список живёт
             в просмотре, кнопкой с сеткой. Выше 1024px всё это есть
             в колонках, и панель не нужна -->
        <div class="border-rule flex flex-none gap-2 border-b p-2 lg:hidden">
            <Button
                variant="outline"
                size="sm"
                class="flex-1"
                @click="editing = true"
            >
                <Pencil class="size-4" />
                Править слайд
            </Button>

            <Button variant="ghost" size="sm" @click="addSlide">
                <Plus class="size-4" />
                Слайд
            </Button>
        </div>

        <!-- Правка через ИИ: просьба словами, результат — в черновик -->
        <div class="border-rule flex-none border-b px-3 py-2.5 sm:px-4">
            <div
                v-if="aiBackup"
                class="bg-action/10 mb-2 flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg px-3 py-2 text-sm"
            >
                <Sparkles class="text-action size-4 flex-none" />
                <span class="min-w-0 flex-1">
                    ИИ поправил презентацию — посмотрите результат в превью.
                    Пока не сохраните, правку можно отменить.
                </span>
                <Button size="sm" :disabled="saving" @click="save()">
                    Сохранить
                </Button>
                <Button variant="outline" size="sm" @click="cancelAi">
                    <Undo2 class="size-4" />
                    Отменить правку
                </Button>
            </div>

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
                    <option value="slide">Слайд {{ active + 1 }}</option>
                </SelectNative>
                <Button
                    type="submit"
                    size="sm"
                    class="h-9"
                    :disabled="aiPending || aiLeft < 1 || !aiInstruction.trim()"
                >
                    {{ aiPending ? 'ИИ правит…' : 'Изменить' }}
                </Button>
                <span class="text-muted-foreground w-full text-xs sm:w-auto">
                    Осталось {{ aiLeft }} из {{ aiEdits.limit }}
                </span>
            </form>
            <p v-if="aiError" class="text-destructive mt-1.5 text-sm">
                {{ aiError }}
            </p>
        </div>

        <p
            v-if="Object.keys(errors).length"
            class="text-destructive border-rule flex-none border-b px-4 py-2 text-sm"
        >
            {{ Object.values(errors)[0] }}
        </p>

        <div class="flex min-h-0 flex-1">
            <!-- Список слайдов -->
            <aside
                class="border-rule hidden w-56 flex-none overflow-y-auto p-2 lg:block lg:border-r"
            >
                <button
                    v-for="(slide, i) in slides"
                    :key="i"
                    type="button"
                    class="mb-1 w-full cursor-pointer rounded-lg px-3 py-2.5 text-left transition-colors"
                    :class="
                        active === i ? 'bg-secondary' : 'hover:bg-secondary/60'
                    "
                    @click="active = i"
                >
                    <p class="truncate text-sm font-medium">
                        {{ slide.heading || 'Без заголовка' }}
                    </p>
                    <p class="text-muted-foreground mt-0.5 text-xs">
                        {{ i + 1 }} · {{ layoutName(slide.layout) }}
                        <template v-if="slide.hidden"> · скрыт</template>
                    </p>
                </button>

                <Button
                    variant="ghost"
                    size="sm"
                    class="mt-1 w-full"
                    @click="addSlide"
                >
                    <Plus class="size-4" />
                    Слайд
                </Button>
            </aside>

            <!-- Правка выбранного слайда -->
            <!--
                Один и тот же узел: на широком экране — колонка,
                на узком — накладка во весь экран. Так поля правки
                существуют в единственном экземпляре: две копии
                разошлись бы при первой же правке одной из них.
            -->
            <section
                v-if="slides[active]"
                class="bg-background hidden min-w-0 flex-1 overflow-y-auto p-4 sm:p-6 lg:block"
                :class="
                    editing &&
                    'max-lg:fixed max-lg:inset-0 max-lg:z-50 max-lg:block'
                "
            >
                <div class="mx-auto max-w-xl space-y-6">
                    <!-- Закрыть накладку. На широком экране закрывать
                         нечего: правка там и так колонка -->
                    <div
                        v-if="editing"
                        class="bg-background border-rule sticky -top-4 z-10 -mx-4 mb-2 flex items-center justify-between border-b px-4 py-3 sm:-top-6 lg:hidden"
                    >
                        <p class="text-sm font-semibold">
                            Слайд {{ active + 1 }} из {{ slides.length }}
                        </p>
                        <Button size="sm" @click="editing = false">
                            Готово
                        </Button>
                    </div>

                    <Field label="Тип слайда">
                        <div class="flex items-center gap-2">
                            <SelectNative
                                v-model="slides[active].layout"
                                class="flex-1"
                            >
                                <option
                                    v-for="l in layouts"
                                    :key="l.key"
                                    :value="l.key"
                                >
                                    {{ l.name }}
                                </option>
                            </SelectNative>

                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Выше"
                                :disabled="active === 0"
                                @click="move(active, -1)"
                            >
                                <ArrowUp class="size-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Ниже"
                                :disabled="active === slides.length - 1"
                                @click="move(active, 1)"
                            >
                                <ArrowDown class="size-4" />
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                class="hover:text-destructive"
                                aria-label="Удалить слайд"
                                :disabled="slides.length === 1"
                                @click="removeSlide(active)"
                            >
                                <Trash2 class="size-4" />
                            </Button>
                        </div>
                    </Field>

                    <Field
                        v-if="variantOptions(slides[active]).length"
                        label="Раскладка"
                    >
                        <SelectNative
                            :model-value="currentVariant(slides[active])"
                            @update:model-value="
                                slides[active].variant = String($event)
                            "
                        >
                            <option
                                v-for="o in variantOptions(slides[active])"
                                :key="o.key"
                                :value="o.key"
                                :disabled="!variantFits(slides[active], o)"
                            >
                                {{ o.name
                                }}{{
                                    !variantFits(slides[active], o) && o.fits
                                        ? ` — нужно ${o.fits[0]}–${o.fits[1]} пунктов`
                                        : ''
                                }}
                            </option>
                        </SelectNative>
                    </Field>

                    <Field
                        v-if="
                            slides[active].layout === 'bullets' &&
                            !['numbered', 'columns'].includes(
                                currentVariant(slides[active]),
                            )
                        "
                        label="Маркеры пунктов"
                    >
                        <SelectNative
                            :model-value="slides[active].marker ?? 'number'"
                            @update:model-value="
                                slides[active].marker = String($event)
                            "
                        >
                            <option value="number">Номера</option>
                            <option value="dot">Точки</option>
                        </SelectNative>
                    </Field>

                    <Field label="Заголовок">
                        <Input v-model="slides[active].heading" />
                    </Field>

                    <Field label="Подзаголовок">
                        <Input
                            v-model="slides[active].subheading"
                            placeholder="Необязательно"
                        />
                    </Field>

                    <!-- Иллюстрация. Убрать можно, нарисовать новую — нет:
                         это делается только при генерации -->
                    <div
                        v-if="
                            hasImage(slides[active]) ||
                            removedImages.has(slides[active])
                        "
                        class="border-rule flex items-center justify-between gap-3 rounded-lg border p-3"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-medium">Иллюстрация</p>
                            <p class="text-muted-foreground mt-0.5 text-xs">
                                <template v-if="!hasImage(slides[active])">
                                    Убрана — пропадёт после сохранения
                                </template>
                                <template
                                    v-else-if="
                                        slides[active].image?.side === 'cover'
                                    "
                                >
                                    Фото на фоне обложки
                                </template>
                                <template v-else>
                                    Занимает половину слайда
                                </template>
                            </p>
                        </div>

                        <Button
                            v-if="hasImage(slides[active])"
                            variant="outline"
                            size="sm"
                            class="flex-none"
                            @click="removeImage(slides[active])"
                        >
                            <ImageOff class="size-4" />
                            Убрать картинку
                        </Button>
                        <Button
                            v-else
                            variant="ghost"
                            size="sm"
                            class="flex-none"
                            @click="restoreImage(slides[active])"
                        >
                            <Undo2 class="size-4" />
                            Вернуть
                        </Button>
                    </div>

                    <!-- Пункты -->
                    <div
                        v-if="usesBullets(slides[active].layout)"
                        class="space-y-3"
                    >
                        <Label>Пункты</Label>

                        <div
                            v-for="(bullet, bi) in slides[active].bullets"
                            :key="bi"
                            class="border-rule space-y-2 rounded-lg border p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="bullet.title"
                                    placeholder="Коротко"
                                    class="h-10 flex-1 font-medium"
                                />
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Убрать пункт"
                                    @click="
                                        slides[active].bullets.splice(bi, 1)
                                    "
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>
                            <Textarea
                                v-model="bullet.text"
                                rows="2"
                                placeholder="Одно предложение до 120 знаков"
                                class="min-h-16 resize-none"
                            />
                        </div>

                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="slides[active].bullets.length >= 6"
                            @click="addBullet(slides[active])"
                        >
                            <Plus class="size-4" />
                            Пункт
                        </Button>
                    </div>

                    <!-- Числа -->
                    <div
                        v-if="usesStats(slides[active].layout)"
                        class="space-y-3"
                    >
                        <Label>Числа</Label>

                        <div
                            v-for="(stat, si) in slides[active].stats"
                            :key="si"
                            class="flex gap-2"
                        >
                            <Input
                                v-model="stat.value"
                                placeholder="1682"
                                class="h-10 w-28 font-medium tabular-nums"
                            />
                            <Input
                                v-model="stat.label"
                                placeholder="Что это значит"
                                class="h-10 flex-1"
                            />
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                aria-label="Убрать"
                                @click="slides[active].stats.splice(si, 1)"
                            >
                                <Trash2 class="size-3.5" />
                            </Button>
                        </div>

                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="slides[active].stats.length >= 4"
                            @click="addStat(slides[active])"
                        >
                            <Plus class="size-4" />
                            Число
                        </Button>
                    </div>

                    <!-- График: вид, единица, таблица значений, источник -->
                    <div
                        v-if="
                            usesChart(slides[active].layout) &&
                            slides[active].chart
                        "
                        class="space-y-4"
                    >
                        <div class="flex gap-2">
                            <Field label="Вид графика" class="flex-1">
                                <SelectNative
                                    v-model="slides[active].chart!.type"
                                >
                                    <option
                                        v-for="t in CHART_TYPES"
                                        :key="t.key"
                                        :value="t.key"
                                    >
                                        {{ t.name }}
                                    </option>
                                </SelectNative>
                            </Field>
                            <Field label="Единица" class="w-32">
                                <Input
                                    v-model="slides[active].chart!.unit"
                                    placeholder="%, млн ₽"
                                />
                            </Field>
                        </div>

                        <div class="space-y-2">
                            <Label>Данные</Label>
                            <p
                                v-if="slides[active].chart!.type === 'donut'"
                                class="text-muted-foreground text-xs"
                            >
                                Кольцо показывает доли одного целого: один ряд,
                                до шести частей.
                            </p>

                            <!-- Заголовки рядов -->
                            <div
                                v-if="slides[active].chart!.type !== 'donut'"
                                class="flex gap-2"
                            >
                                <div class="w-32 flex-none" />
                                <div
                                    v-for="(series, ci) in slides[active].chart!
                                        .series"
                                    :key="ci"
                                    class="flex min-w-0 flex-1 items-center gap-1"
                                >
                                    <Input
                                        v-model="series.name"
                                        :placeholder="`Ряд ${ci + 1}`"
                                        class="h-9 text-xs"
                                    />
                                    <Button
                                        v-if="
                                            slides[active].chart!.series
                                                .length > 1
                                        "
                                        variant="ghost"
                                        size="icon-sm"
                                        aria-label="Убрать ряд"
                                        @click="
                                            slides[active].chart!.series.splice(
                                                ci,
                                                1,
                                            )
                                        "
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                                <div class="w-8 flex-none" />
                            </div>

                            <!-- Строки: подпись и значения рядов -->
                            <div
                                v-for="(label, ri) in slides[active].chart!
                                    .labels"
                                :key="ri"
                                class="flex gap-2"
                            >
                                <Input
                                    v-model="slides[active].chart!.labels[ri]"
                                    placeholder="Подпись"
                                    class="h-9 w-32 flex-none"
                                />
                                <Input
                                    v-for="(series, ci) in slides[
                                        active
                                    ].chart!.series.slice(
                                        0,
                                        slides[active].chart!.type === 'donut'
                                            ? 1
                                            : undefined,
                                    )"
                                    :key="ci"
                                    v-model="series.values[ri]"
                                    inputmode="decimal"
                                    placeholder="0"
                                    class="h-9 min-w-0 flex-1 tabular-nums"
                                />
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Убрать строку"
                                    :disabled="
                                        slides[active].chart!.labels.length <= 2
                                    "
                                    @click="
                                        removeChartRow(
                                            slides[active].chart!,
                                            ri,
                                        )
                                    "
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>

                            <div class="flex gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="
                                        slides[active].chart!.labels.length >=
                                        CHART_MAX_LABELS
                                    "
                                    @click="addChartRow(slides[active].chart!)"
                                >
                                    <Plus class="size-4" />
                                    Строка
                                </Button>
                                <Button
                                    v-if="
                                        slides[active].chart!.type !== 'donut'
                                    "
                                    variant="outline"
                                    size="sm"
                                    :disabled="
                                        slides[active].chart!.series.length >=
                                        CHART_MAX_SERIES
                                    "
                                    @click="
                                        addChartSeries(slides[active].chart!)
                                    "
                                >
                                    <Plus class="size-4" />
                                    Ряд для сравнения
                                </Button>
                            </div>
                        </div>

                        <Field label="Источник данных">
                            <Input
                                v-model="slides[active].chart!.source"
                                placeholder="Росстат, отчёт компании за 2024 год"
                            />
                        </Field>
                    </div>

                    <!-- Цитата -->
                    <div
                        v-if="usesQuote(slides[active].layout)"
                        class="space-y-3"
                    >
                        <Label>Цитата</Label>
                        <Textarea
                            :model-value="slides[active].quote?.text ?? ''"
                            rows="3"
                            class="resize-none"
                            @input="
                                slides[active].quote = {
                                    text: ($event.target as HTMLTextAreaElement)
                                        .value,
                                    author: slides[active].quote?.author ?? '',
                                }
                            "
                        />
                        <Input
                            :model-value="slides[active].quote?.author ?? ''"
                            placeholder="Автор"
                            @input="
                                slides[active].quote = {
                                    text: slides[active].quote?.text ?? '',
                                    author: ($event.target as HTMLInputElement)
                                        .value,
                                }
                            "
                        />
                    </div>

                    <!-- Источники: на слайде название ссылкой и сайт -->
                    <div
                        v-if="usesSources(slides[active].layout)"
                        class="space-y-3"
                    >
                        <Label>Источники</Label>

                        <div
                            v-for="(source, si) in slides[active].sources ?? []"
                            :key="si"
                            class="border-rule space-y-2 rounded-lg border p-3"
                        >
                            <div class="flex gap-2">
                                <Input
                                    v-model="source.title"
                                    placeholder="Название страницы"
                                    class="h-10 flex-1 font-medium"
                                />
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    aria-label="Убрать источник"
                                    @click="
                                        slides[active].sources?.splice(si, 1)
                                    "
                                >
                                    <Trash2 class="size-3.5" />
                                </Button>
                            </div>
                            <Input
                                v-model="source.url"
                                type="url"
                                placeholder="https://"
                                class="h-10"
                            />
                        </div>

                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="
                                (slides[active].sources?.length ?? 0) >= 12
                            "
                            @click="addSource(slides[active])"
                        >
                            <Plus class="size-4" />
                            Источник
                        </Button>
                    </div>

                    <!-- Речь докладчика собирается из этого поля, поэтому
                         его пишут, а не подписывают: даём высоту под
                         несколько предложений и счётчик под ограничение -->
                    <Field
                        label="Заметка для выступающего"
                        :counter="`${(slides[active].notes ?? '').length} / 1500`"
                    >
                        <Textarea
                            v-model="slides[active].notes"
                            rows="8"
                            placeholder="Не попадёт на слайд — это текст для выступления"
                            class="min-h-32"
                        />
                    </Field>
                </div>
            </section>

            <!-- Превью -->
            <!-- Ниже 1024px — главная область: ради результата сюда
                 и приходят. На 1024–1279 места нет, скрыт. С 1280px —
                 боковая колонка рядом с правкой -->
            <aside
                class="border-rule flex min-w-0 flex-1 flex-col lg:hidden xl:flex xl:w-[38%] xl:flex-none xl:border-l"
            >
                <div
                    class="border-rule text-muted-foreground flex flex-none items-center justify-between border-b px-4 py-2 text-xs"
                >
                    <span
                        v-if="previewError && !refreshing"
                        class="text-destructive min-w-0 truncate"
                        :title="previewError"
                    >
                        {{ previewError }}
                    </span>
                    <span v-else>{{
                        refreshing ? 'Обновляем…' : 'Превью'
                    }}</span>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Обновить превью"
                        :disabled="refreshing"
                        @click="refreshPreview"
                    >
                        <RefreshCw
                            class="size-3.5"
                            :class="refreshing && 'animate-spin'"
                        />
                    </Button>
                </div>
                <!-- Тот же просмотрщик, что и на странице презентации:
                     слайд вписывается в колонку, а не торчит за край,
                     и следит за выбранным в списке слайдом -->
                <!-- Лента миниатюр включается только на узком экране:
                     там она и есть список слайдов, кнопка с сеткой
                     открывает её поверх просмотра. На широком список
                     стоит отдельной колонкой слева -->
                <DeckViewer
                    v-model:active="active"
                    :html="previewHtml"
                    :rail="narrow"
                    :framed="false"
                    :locked="presentation.locked"
                    class="min-h-0 w-full flex-1"
                />
            </aside>
        </div>

        <Dialog v-model:open="historyOpen">
            <DialogContent class="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>История версий</DialogTitle>
                    <DialogDescription>
                        Версии сохраняются перед каждой правкой. Вернуть можно
                        любую — текущая тоже останется в истории.
                        <template v-if="isDirty">
                            Несохранённые правки при этом пропадут.
                        </template>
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
                    Пока нет прежних версий: они появятся после первого
                    сохранения.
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
                            <p class="text-muted-foreground truncate text-xs">
                                {{ formatTime(v.at) }} ·
                                {{ pluralSlides(v.slides) }} · {{ v.title }}
                            </p>
                        </div>
                        <Button
                            variant="outline"
                            size="sm"
                            :disabled="restoring !== null"
                            @click="restore(v)"
                        >
                            {{ restoring === v.id ? 'Возвращаем…' : 'Вернуть' }}
                        </Button>
                    </li>
                </ul>
            </DialogContent>
        </Dialog>

        <Dialog :open="leaving" @update:open="leaving = false">
            <DialogContent class="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Сохранить правки?</DialogTitle>
                    <DialogDescription>
                        Вы что-то поменяли, но не сохранили. Если выйти сейчас,
                        изменения пропадут.
                    </DialogDescription>
                </DialogHeader>

                <!-- Три кнопки в ширину окна не всегда помещаются: переносим
                     строку, а «Выйти без сохранения» прижимаем влево -->
                <DialogFooter class="gap-2 sm:flex-wrap">
                    <Button
                        variant="ghost"
                        class="sm:mr-auto"
                        @click="leaveWithoutSaving"
                    >
                        Выйти без сохранения
                    </Button>
                    <Button variant="outline" @click="leaving = false">
                        Остаться
                    </Button>
                    <Button :disabled="saving" @click="saveAndLeave">
                        Сохранить и выйти
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
