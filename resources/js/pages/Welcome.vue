<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    CalendarDays,
    Check,
    Image,
    Mic,
    Pencil,
    Search,
    Wand2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CookieNotice from '@/components/CookieNotice.vue';
import SlideCard from '@/components/landing/SlideCard.vue';
import Wordmark from '@/components/Wordmark.vue';
import { goal } from '@/lib/metrika';
import { login, register } from '@/routes';

type Theme = {
    key: string;
    name: string;
    note: string;
    style: string;
    font: string;
    fontBody: string;
};

type Palette = {
    key: string;
    name: string;
    note: string;
    paper: string;
    ink: string;
    muted: string;
    rule: string;
    accent: string;
    accentInk: string;
    accentSoft: string;
    cover: string;
    coverInk: string;
    coverAccent: string;
};

type Package = {
    key: string;
    title: string;
    credits: number;
    amount: string;
    perCredit: string;
    note: string;
    popular: boolean;
    monthly: boolean;
    features: string[];
    description: string;
};

const props = defineProps<{
    themes: Theme[];
    palettes: Palette[];
    packages: Package[];
    /** Сколько слайдов в пробной версии */
    freeSlides: number;
    /* Подписки продлеваются сами */
    recurring: boolean;
}>();

/* ── Поле на первом экране: тема или текст → пробная без регистрации ── */
const draft = ref('');
const sending = ref(false);

const examples = [
    'Пётр I и его реформы — для 8 класса',
    'Как работает фотосинтез',
    'Итоги квартала: продажи, клиенты, планы',
];

function tryIt() {
    goal('landing_try');
    sending.value = true;
    router.post(
        '/try',
        { text: draft.value.trim() },
        { onFinish: () => (sending.value = false) },
    );
}

/* Месячные тарифы — карточками, разовая покупка — ссылкой под ними */
const monthly = computed(() => props.packages.filter((p) => p.monthly));
const oneOff = computed(() => props.packages.find((p) => !p.monthly));

/* «Купить 1 презентацию», «3 презентации», «10 презентаций» */
function buyWord(n: number): string {
    return presentationsWord(n).replace(/я$/, 'ю');
}

/* «1 презентация», «3 презентации», «10 презентаций» */
function presentationsWord(n: number): string {
    const mod10 = n % 10;
    const mod100 = n % 100;

    if (mod10 === 1 && mod100 !== 11) return 'презентация';
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14))
        return 'презентации';

    return 'презентаций';
}

/* Гаммы и темы приходят из того же конфига, что и продукт,
   поэтому лендинг не может отстать от него по составу */
const palette = ref<Palette>(props.palettes[0]);
const theme = ref<Theme>(props.themes[0]);

/* Контраст по WCAG: на светлой обложке акцентный тон не годится
   для мелкой надписи — там же, где в шаблоне, отступаем к основному
   цвету текста. Считаем на месте, чтобы новая гамма починилась сама */
function luminance(hex: string): number {
    const channels = [1, 3, 5].map((i) => {
        const value = parseInt(hex.slice(i, i + 2), 16) / 255;

        return value <= 0.03928
            ? value / 12.92
            : ((value + 0.055) / 1.055) ** 2.4;
    });

    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

function contrast(a: string, b: string): number {
    const x = luminance(a);
    const y = luminance(b);

    return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05);
}

const vars = computed(() => ({
    '--p-paper': palette.value.paper,
    '--p-ink': palette.value.ink,
    '--p-muted': palette.value.muted,
    '--p-rule': palette.value.rule,
    '--p-accent': palette.value.accent,
    '--p-accent-ink': palette.value.accentInk,
    '--p-accent-soft': palette.value.accentSoft,
    '--p-cover': palette.value.cover,
    '--p-cover-ink': palette.value.coverInk,
    '--p-cover-accent': palette.value.coverAccent,
    '--p-cover-title':
        contrast(palette.value.cover, palette.value.coverAccent) >= 4.5
            ? palette.value.coverAccent
            : palette.value.coverInk,
    '--t-display': `"${theme.value.font}", sans-serif`,
    '--t-body': `"${theme.value.fontBody}", sans-serif`,
}));

const combos = computed(() => props.palettes.length * props.themes.length);

const steps = [
    {
        title: 'Дайте тему или текст',
        text: 'Одной строкой — «Пётр I и его реформы для восьмого класса». Или вставьте готовую статью, реферат, конспект.',
    },
    {
        title: 'Ответьте на два-три вопроса',
        text: 'Кто аудитория, какой угол важнее, насколько глубоко копать. Варианты готовы — нужен один клик.',
    },
    {
        title: 'Заберите готовую презентацию',
        text: 'Сверстанные слайды с картинками и списком источников. Смотрите в браузере, скачивайте PDF, отправляйте ссылкой.',
    },
];

const layouts = [
    'Титульный',
    'Пункты',
    'Числа',
    'Крупная цифра',
    'Хронология',
    'Этапы',
    'Сравнение',
    'Матрица',
    'Цитата',
    'Финальный',
    'Источники',
];

const audiences = [
    {
        title: 'Учителям',
        text: 'Урок по новой теме — за время перемены. Материал под возраст класса, без воды и без ночной вёрстки.',
    },
    {
        title: 'Студентам',
        text: 'Защита, семинар, курсовая. Структура выстроена, факты на местах, оформление не стыдно показать.',
    },
    {
        title: 'На работу',
        text: 'Отчёт, питч, планёрка. Черновик, от которого можно отталкиваться, вместо пустого первого слайда.',
    },
];
</script>

<template>
    <!-- Тот же заголовок, что отдаёт сервер (HomeController::TITLE) -->
    <Head title="Нейросеть для презентаций: тема → готовые слайды" />

    <div class="landing bg-paper text-foreground min-h-screen">
        <!-- ── Шапка ── -->
        <header class="border-rule border-b">
            <div
                class="mx-auto flex h-16 max-w-5xl items-center justify-between px-6"
            >
                <Link href="/" class="text-lg">
                    <Wordmark />
                </Link>

                <nav class="flex items-center gap-1 text-sm">
                    <a
                        href="#pricing"
                        class="hover:bg-secondary hidden rounded-md px-4 py-2 transition-colors sm:block"
                    >
                        Тарифы
                    </a>
                    <template v-if="$page.props.auth.user">
                        <Link
                            href="/presentations"
                            class="hover:bg-secondary rounded-md px-4 py-2 font-medium transition-colors"
                        >
                            Мои презентации
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="hover:bg-secondary rounded-md px-4 py-2 transition-colors"
                        >
                            Войти
                        </Link>
                        <Link
                            :href="register()"
                            class="bg-foreground text-background rounded-md px-4 py-2 font-medium transition-opacity hover:opacity-90"
                        >
                            Регистрация
                        </Link>
                    </template>
                </nav>
            </div>
        </header>

        <!-- ── Первый экран ── -->
        <section class="mx-auto max-w-5xl px-6 pt-20 pb-16 md:pt-28">
            <p
                class="text-brand-ink font-display mb-6 text-xs font-bold tracking-[0.18em] uppercase"
            >
                Презентации на русском
            </p>

            <h1
                class="max-w-[15ch] text-5xl leading-[1.02] font-extrabold md:text-7xl"
            >
                Презентация из одной строки
            </h1>

            <p
                class="text-muted-foreground mt-7 max-w-[52ch] text-lg leading-relaxed"
            >
                Напишите тему — получите сверстанные слайды с иллюстрациями,
                фактами из настоящих источников и списком литературы в конце.
                Есть готовый текст? Вставьте его, и мы разложим по слайдам,
                ничего не дописывая от себя.
            </p>

            <!-- Поле ввода как обещание продукта -->
            <div class="mt-10 max-w-2xl">
                <!-- Большое поле: тема или готовый текст уходят в /try,
                     а оттуда — в форму новой презентации, без регистрации -->
                <form
                    class="border-rule rounded-xl border bg-white/70 p-3 shadow-[0_1px_2px_rgba(23,21,15,.04),0_12px_28px_-20px_rgba(23,21,15,.35)]"
                    @submit.prevent="tryIt"
                >
                    <textarea
                        v-model="draft"
                        rows="4"
                        maxlength="60000"
                        placeholder="Вставьте текст или напишите тему — например, «Пётр I и его реформы для 8 класса»"
                        aria-label="Тема или текст презентации"
                        class="placeholder:text-muted-foreground block w-full resize-none bg-transparent px-2 py-1 text-base leading-relaxed outline-none"
                    />
                    <div
                        class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <p class="text-muted-foreground px-2 text-xs">
                            Без регистрации · бесплатно
                        </p>
                        <button
                            type="submit"
                            :disabled="sending"
                            class="bg-brand flex flex-none cursor-pointer items-center justify-center gap-2 rounded-lg px-5 py-3 text-sm font-medium text-white transition-opacity hover:opacity-90 disabled:opacity-60"
                        >
                            Создать презентацию
                            <ArrowRight class="size-4" />
                        </button>
                    </div>
                </form>

                <!-- Примеры: подставляются в поле одним нажатием -->
                <div class="mt-3 flex flex-wrap gap-2">
                    <button
                        v-for="example in examples"
                        :key="example"
                        type="button"
                        class="border-rule hover:bg-secondary cursor-pointer rounded-full border bg-white/60 px-3 py-1.5 text-left text-sm transition-colors"
                        @click="draft = example"
                    >
                        {{ example }}
                    </button>
                </div>

                <p class="text-muted-foreground mt-3 text-sm">
                    Пробная презентация бесплатно и без регистрации — до
                    {{ freeSlides }} слайдов, с водяным знаком. Полная — от
                    {{ packages[0]?.amount }} ₽.
                </p>
            </div>
        </section>

        <!-- ── Оформление: живая примерочная ── -->
        <section id="themes" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <div class="mb-8 max-w-[56ch]">
                    <h2 class="text-2xl font-bold md:text-3xl">
                        Так выглядит результат
                    </h2>
                    <p class="text-muted-foreground mt-3 leading-relaxed">
                        {{ palettes.length }} цветовых гамм и
                        {{ themes.length }} темы оформления —
                        {{ combos }} сочетаний. На обложке и на двух-трёх
                        слайдах — иллюстрации, нарисованные под тему, в конце —
                        список источников. Переключайте гамму и тему прямо
                        здесь: в сервисе всё работает так же, без перезагрузки.
                    </p>
                </div>

                <!-- Переключатели: те же ключи, что и в продукте -->
                <div class="mb-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="text-muted-foreground w-14 shrink-0 text-xs tracking-wide uppercase"
                        >
                            Гамма
                        </span>
                        <button
                            v-for="p in palettes"
                            :key="p.key"
                            type="button"
                            :title="p.note"
                            :aria-pressed="palette.key === p.key"
                            class="flex cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs transition-colors"
                            :class="
                                palette.key === p.key
                                    ? 'border-foreground'
                                    : 'border-rule hover:border-foreground/40'
                            "
                            @click="palette = p"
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
                            {{ p.name }}
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="text-muted-foreground w-14 shrink-0 text-xs tracking-wide uppercase"
                        >
                            Тема
                        </span>
                        <button
                            v-for="t in themes"
                            :key="t.key"
                            type="button"
                            :title="t.note"
                            :aria-pressed="theme.key === t.key"
                            class="cursor-pointer rounded-lg border px-2.5 py-1.5 text-xs transition-colors"
                            :class="
                                theme.key === t.key
                                    ? 'border-foreground'
                                    : 'border-rule hover:border-foreground/40'
                            "
                            @click="theme = t"
                        >
                            {{ t.name }}
                            <span class="text-muted-foreground"
                                >· {{ t.font }}</span
                            >
                        </button>
                    </div>
                </div>

                <!-- Переменные ставим на обёртку — карточки их наследуют,
                     ровно как слайды наследуют их от <html> в шаблоне -->
                <div
                    :style="vars"
                    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <SlideCard
                        variant="photo"
                        src="/landing/cover.webp"
                        heading="Пётр I: реформы и их цена"
                        sub="Как модернизация изменила страну"
                    />

                    <SlideCard
                        heading="Коллегии вместо приказов"
                        image="right"
                        src="/landing/slide-1.webp"
                    >
                        <div class="space-y-2.5">
                            <div v-for="n in 3" :key="n" class="flex gap-2">
                                <span
                                    class="flex size-4 flex-none items-center justify-center rounded-full text-[9px] font-bold"
                                    :style="{
                                        background: 'var(--p-accent-soft)',
                                        color: 'var(--p-accent-ink)',
                                    }"
                                >
                                    {{ n }}
                                </span>
                                <div class="flex-1 space-y-1">
                                    <div
                                        class="h-1.5 w-3/5 rounded-full"
                                        :style="{
                                            background: 'var(--p-muted)',
                                        }"
                                    />
                                    <div
                                        class="h-1.5 w-full rounded-full"
                                        :style="{ background: 'var(--p-rule)' }"
                                    />
                                </div>
                            </div>
                        </div>
                    </SlideCard>

                    <SlideCard heading="Ключевые даты правления">
                        <div class="flex items-start gap-3">
                            <div
                                v-for="y in ['1682', '1703', '1721']"
                                :key="y"
                                class="flex-1"
                            >
                                <div
                                    class="mb-2 h-1 w-full rounded-full"
                                    :style="{ background: 'var(--p-accent)' }"
                                />
                                <p
                                    class="text-base font-extrabold tabular-nums"
                                    :style="{
                                        fontFamily: 'var(--t-display)',
                                        color: 'var(--p-accent-ink)',
                                    }"
                                >
                                    {{ y }}
                                </p>
                            </div>
                        </div>
                    </SlideCard>

                    <SlideCard
                        heading="Заводы Урала"
                        image="left"
                        src="/landing/slide-2.webp"
                    >
                        <p
                            class="text-3xl leading-none font-extrabold tabular-nums"
                            :style="{
                                fontFamily: 'var(--t-display)',
                                color: 'var(--p-accent)',
                            }"
                        >
                            200+
                        </p>
                        <p class="mt-1.5 text-[10px] opacity-70">
                            мануфактур к концу правления
                        </p>
                    </SlideCard>

                    <SlideCard heading="Армия: старая и новая">
                        <div class="grid grid-cols-2 gap-2">
                            <div
                                v-for="n in 2"
                                :key="n"
                                class="rounded p-2"
                                :style="{
                                    background:
                                        n === 1
                                            ? 'var(--p-accent-soft)'
                                            : 'var(--p-cover)',
                                }"
                            >
                                <div
                                    class="mb-1.5 h-1.5 w-1/2 rounded-full"
                                    :style="{
                                        background:
                                            n === 1
                                                ? 'var(--p-accent-ink)'
                                                : 'var(--p-cover-title)',
                                    }"
                                />
                                <div
                                    class="h-1 w-full rounded-full opacity-40"
                                    :style="{
                                        background:
                                            n === 1
                                                ? 'var(--p-muted)'
                                                : 'var(--p-cover-ink)',
                                    }"
                                />
                            </div>
                        </div>
                    </SlideCard>

                    <SlideCard heading="Источники">
                        <ol class="space-y-1.5 text-[9px] leading-snug">
                            <li
                                v-for="(src, n) in [
                                    ['История России. 8 класс', 'prosv.ru'],
                                    [
                                        'Пётр I — Большая российская энциклопедия',
                                        'bigenc.ru',
                                    ],
                                    ['Реформы Петра Великого', 'histrf.ru'],
                                ]"
                                :key="n"
                                class="flex gap-1.5"
                            >
                                <span
                                    class="font-bold"
                                    :style="{ color: 'var(--p-accent)' }"
                                    >{{ n + 1 }}</span
                                >
                                <span>
                                    <span class="underline">{{ src[0] }}</span>
                                    <span class="block opacity-60">{{
                                        src[1]
                                    }}</span>
                                </span>
                            </li>
                        </ol>
                    </SlideCard>
                </div>

                <p class="text-muted-foreground mt-5 text-sm">
                    <span class="text-foreground font-medium">{{
                        palette.name
                    }}</span>
                    — {{ palette.note }}.
                    <span class="text-foreground font-medium">{{
                        theme.name
                    }}</span>
                    — {{ theme.note.toLowerCase() }}.
                </p>
            </div>
        </section>

        <!-- ── Десять типов слайдов ── -->
        <section id="slides" class="border-rule border-t">
            <div
                class="mx-auto grid max-w-5xl gap-10 px-6 py-16 md:grid-cols-[1fr_1.1fr]"
            >
                <div>
                    <h2 class="text-2xl font-bold md:text-3xl">
                        Слайды не похожи друг на друга
                    </h2>
                    <p class="text-muted-foreground mt-3 leading-relaxed">
                        Каждый слайд получает свой тип вёрстки по смыслу: даты
                        становятся хронологией, сравнение — двумя колонками,
                        цифры — крупными акцентами. Не десять одинаковых списков
                        подряд.
                    </p>
                </div>

                <ul class="flex flex-wrap content-start gap-2">
                    <li
                        v-for="name in layouts"
                        :key="name"
                        class="border-rule rounded-full border px-3 py-1.5 text-sm"
                    >
                        {{ name }}
                    </li>
                </ul>
            </div>
        </section>

        <!-- ── Источники и картинки ── -->
        <section id="sources" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <div class="mb-10 max-w-[60ch]">
                    <h2 class="text-2xl font-bold md:text-3xl">
                        Факты из источников, картинки под тему
                    </h2>
                    <p class="text-muted-foreground mt-3 leading-relaxed">
                        Нейросеть в чате пишет по памяти и легко придумывает
                        даты. Здесь перед тем как писать, мы ищем материал по
                        теме и опираемся на него.
                    </p>
                </div>

                <div class="grid gap-10 md:grid-cols-3">
                    <div>
                        <Search class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">
                            Поиск под вашу аудиторию
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Для школьного доклада — материалы школьного уровня,
                            для семинара — вузовские. Назвали учебник или автора
                            — опираемся на него. Пиратские сайты и рекламные
                            блоги в выдачу не попадают.
                        </p>
                    </div>
                    <div>
                        <BookOpen class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">
                            Список литературы в конце
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Последний слайд — источники с настоящими ссылками:
                            их можно открыть и проверить, а преподаватель видит,
                            откуда взяты факты. Не нужен — снимите галочку, и
                            слайд исчезнет из просмотра и из файла.
                        </p>
                    </div>
                    <div>
                        <Image class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">
                            Иллюстрации к каждой презентации
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Обложка во весь слайд и ещё две-три картинки внутри
                            — нарисованы под тему и в стиле выбранного
                            оформления. Не стоковые фото, которые уже видели в
                            чужих презентациях.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Как это работает ── -->
        <section id="how" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <h2 class="mb-12 text-2xl font-bold md:text-3xl">
                    Как это работает
                </h2>

                <ol class="grid gap-10 md:grid-cols-3">
                    <li v-for="(step, i) in steps" :key="step.title">
                        <p
                            class="font-display text-brand mb-4 text-sm font-bold tabular-nums"
                        >
                            {{ String(i + 1).padStart(2, '0') }}
                        </p>
                        <h3 class="mb-2 text-lg font-bold">{{ step.title }}</h3>
                        <p class="text-muted-foreground leading-relaxed">
                            {{ step.text }}
                        </p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ── Что есть внутри ── -->
        <section id="inside" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <h2 class="mb-10 text-2xl font-bold md:text-3xl">
                    Что ещё есть внутри
                </h2>

                <div class="grid gap-10 md:grid-cols-3">
                    <div>
                        <Wand2 class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">
                            Просмотр без перезагрузки
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Слайды листаются прямо на странице, миниатюры слева.
                            Меняете гамму или тему — оформление перекрашивается
                            мгновенно, а PDF тем временем перепечатывается сам.
                            Смена оформления бесплатна, а готовой презентацией
                            можно поделиться ссылкой.
                        </p>
                    </div>
                    <div>
                        <Pencil class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">Правка структуры</h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Заголовки, пункты, порядок слайдов, тип вёрстки —
                            всё редактируется руками. Превью рядом обновляется
                            на ходу, пока вы печатаете.
                        </p>
                    </div>
                    <div>
                        <Mic class="text-brand mb-4 size-5" />
                        <h3 class="mb-2 text-lg font-bold">Речь докладчика</h3>
                        <p class="text-muted-foreground leading-relaxed">
                            К каждому слайду пишется, что сказать вслух.
                            Отдельный файл на A4 с оценкой времени — распечатать
                            и держать в руках. Входит в генерацию, отдельно
                            платить не надо.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Отличие от чата ── -->
        <section id="why" class="border-rule border-t">
            <div
                class="mx-auto grid max-w-5xl gap-10 px-6 py-16 md:grid-cols-[1fr_1.1fr]"
            >
                <h2 class="text-2xl font-bold md:text-3xl">
                    Чем это отличается от чата с нейросетью
                </h2>

                <div class="space-y-6">
                    <div>
                        <h3 class="mb-1.5 font-bold">
                            На выходе файл, а не текст
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Чат выдаёт список пунктов, который вы потом полчаса
                            раскладываете по слайдам. Здесь вёрстка уже сделана.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-bold">
                            Уточнения до, а не после
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Вопросы про аудиторию и глубину задаются заранее —
                            не приходится переписывать всё, потому что
                            получилось слишком сложно для восьмиклассников.
                        </p>
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-bold">
                            Оформление можно перебрать потом
                        </h3>
                        <p class="text-muted-foreground leading-relaxed">
                            Текст и вёрстка разделены, поэтому смена гаммы не
                            переписывает слайды заново. В чате пришлось бы
                            просить всё сначала — и получить другой текст.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Для кого ── -->
        <section id="for-whom" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <h2 class="mb-12 text-2xl font-bold md:text-3xl">
                    Кому пригодится
                </h2>

                <div class="grid gap-10 md:grid-cols-3">
                    <div v-for="item in audiences" :key="item.title">
                        <h3 class="mb-2 text-lg font-bold">{{ item.title }}</h3>
                        <p class="text-muted-foreground leading-relaxed">
                            {{ item.text }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ── Тарифы ── -->
        <section id="pricing" class="border-rule scroll-mt-4 border-t">
            <div class="mx-auto max-w-5xl px-6 py-16">
                <div class="mb-10 max-w-[56ch]">
                    <h2 class="text-2xl font-bold md:text-3xl">Тарифы</h2>
                    <p class="text-muted-foreground mt-3 leading-relaxed">
                        Выберите тариф на месяц или купите одну презентацию.
                    </p>
                </div>

                <div class="grid max-w-3xl gap-4 sm:grid-cols-2">
                    <div
                        v-for="pack in monthly"
                        :key="pack.key"
                        class="flex flex-col rounded-xl border p-6"
                        :class="
                            pack.popular
                                ? 'border-brand bg-white/70 shadow-[0_10px_30px_rgba(43,74,203,.1)]'
                                : 'border-rule'
                        "
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold">{{ pack.title }}</p>
                            <span
                                v-if="pack.popular"
                                class="bg-brand rounded-full px-2 py-0.5 text-[11px] font-medium text-white"
                            >
                                Самый выгодный
                            </span>
                        </div>
                        <p
                            v-if="pack.description"
                            class="text-muted-foreground mt-1 text-sm leading-snug"
                        >
                            {{ pack.description }}
                        </p>
                        <!-- Видно сразу: подписка на месяц, а не разовая покупка -->
                        <p
                            class="text-brand mt-1.5 flex items-center gap-1.5 text-sm font-semibold"
                        >
                            <CalendarDays class="size-4" />
                            Подписка на месяц
                        </p>
                        <p class="mt-3 text-3xl font-extrabold tabular-nums">
                            {{ pack.amount }} ₽
                            <span
                                class="text-muted-foreground text-base font-semibold"
                                >/ месяц</span
                            >
                        </p>
                        <ul
                            class="text-muted-foreground mt-5 space-y-2 text-sm"
                        >
                            <!-- Первая строка — сколько презентаций: главное в тарифе -->
                            <li
                                v-for="(feature, i) in pack.features"
                                :key="feature"
                                class="flex gap-2"
                                :class="i === 0 ? 'text-base font-bold' : ''"
                            >
                                <Check class="mt-0.5 size-4 flex-none" />
                                {{ feature }}
                            </li>
                        </ul>
                        <p
                            v-if="pack.note"
                            class="text-muted-foreground mt-auto pt-5 text-xs"
                        >
                            {{ pack.note }}
                            {{
                                recurring
                                    ? 'Продлевается автоматически, отключить можно в любой момент.'
                                    : 'Без автопродления.'
                            }}
                        </p>
                    </div>
                </div>

                <!-- Разовая покупка — небольшой ссылкой под тарифами -->
                <p v-if="oneOff" class="text-muted-foreground mt-6 text-[15px]">
                    {{ oneOff.note }}
                    <Link
                        :href="register()"
                        class="text-brand font-semibold underline-offset-2 hover:underline"
                    >
                        Купить {{ oneOff.credits }}
                        {{ buyWord(oneOff.credits) }} за {{ oneOff.amount }} ₽
                    </Link>
                </p>
            </div>
        </section>

        <!-- ── Призыв ── -->
        <section id="start" class="border-rule border-t">
            <div class="mx-auto max-w-5xl px-6 py-24 text-center">
                <h2
                    class="mx-auto max-w-[18ch] text-3xl font-extrabold md:text-5xl"
                >
                    Попробуйте на своей теме
                </h2>
                <p
                    class="text-muted-foreground mx-auto mt-5 max-w-[46ch] text-lg"
                >
                    Пробная версия бесплатна: до {{ freeSlides }} слайдов, с
                    водяным знаком. Понравится — откроете полную за одну
                    генерацию.
                </p>
                <a
                    href="/try"
                    class="bg-foreground text-background mt-9 inline-flex items-center gap-2 rounded-lg px-7 py-3.5 font-medium transition-opacity hover:opacity-90"
                >
                    Создать презентацию
                    <ArrowRight class="size-4" />
                </a>
            </div>
        </section>

        <footer class="border-rule border-t">
            <div
                class="text-muted-foreground mx-auto flex max-w-5xl flex-col gap-3 px-6 py-8 text-sm sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-foreground"><Wordmark /></p>
                <p class="flex flex-wrap gap-4">
                    <Link href="/pricing" class="hover:underline"
                        >Условия оплаты</Link
                    >
                    <Link href="/offer" class="hover:underline">Оферта</Link>
                    <Link href="/privacy" class="hover:underline"
                        >Конфиденциальность</Link
                    >
                    <Link href="/consent" class="hover:underline"
                        >Согласие на обработку</Link
                    >
                    <span>{{ new Date().getFullYear() }}</span>
                </p>
            </div>
        </footer>

        <CookieNotice />
    </div>
</template>
