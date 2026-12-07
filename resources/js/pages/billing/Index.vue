<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CalendarDays, Check, Clock, Info, ReceiptText } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import DeckViewer from '@/components/DeckViewer.vue';
import PageHeader from '@/components/PageHeader.vue';
import { goal } from '@/lib/metrika';
import { plural } from '@/lib/plural';

/* «1 генерация», «3 генерации», «10 генераций» */
const generationsWord = (n: number) =>
    plural(n, ['генерация', 'генерации', 'генераций']);

/* В карточках тарифов — понятным словом: «3 презентации» */
const presentationsWord = (n: number) =>
    plural(n, ['презентация', 'презентации', 'презентаций']);

type Package = {
    key: string;
    title: string;
    credits: number;
    amount: string;
    /* Цена без скидки — показываем зачёркнутой, пока скидка идёт */
    oldAmount: string | null;
    perCredit: string;
    note: string;
    popular: boolean;
    monthly: boolean;
    features: string[];
    description: string;
};

type Payment = {
    id: number;
    amount: string;
    amountValue: number;
    credits: number;
    status: string;
    statusLabel: string;
    date: string | null;
    receipt: string | null;
};

const props = defineProps<{
    packages: Package[];
    discount: { percent: number; until: string } | null;
    credits: number;
    trialAvailable: boolean;
    plan: {
        key: string;
        title: string;
        until: string | null;
        left: number;
        autoRenew: boolean;
        card: string | null;
        canRenew: boolean;
    } | null;
    /* Подписки продлеваются сами (автоплатежи включены) */
    recurring: boolean;
    history: Payment[];
    /** Пробная презентация, ради которой пришли: откроется после оплаты */
    unlockFor: {
        id: number;
        title: string;
        url: string;
        unlocked: boolean;
        previewUrl: string | null;
        theme: string;
        palette: string;
    } | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Тарифы', href: '/billing' }],
    },
});

const sending = ref<string | null>(null);

/* Автопродление: отключается сразу, без уговоров */
const toggling = ref(false);

function setAutoRenew(enabled: boolean) {
    toggling.value = true;
    router.post(
        '/billing/auto-renew',
        { enabled },
        { preserveScroll: true, onFinish: () => (toggling.value = false) },
    );
}

/* Два месячных тарифа — большими карточками рядом, разовая покупка —
   ссылкой под ними: «Не нужна подписка? Купить 1 презентацию за 199 ₽» */
const monthly = computed(() => props.packages.filter((p) => p.monthly));
const oneOff = computed(() => props.packages.filter((p) => !p.monthly));

/*
   Цель Метрики «оплачен пакет».

   Из Юкассы человек возвращается на эту страницу, но деньги зачисляет
   не он, а уведомление от провайдера — оно приходит на сервер своим
   запросом и обычно успевает раньше, но не обязано. Поэтому смотрим на
   последний платёж в истории: оплачен — засчитываем цель, ещё в
   ожидании — ненадолго перезапрашиваем историю.

   Ключ в localStorage защищает от повторного счёта: перезагрузка
   страницы или возврат на неё не должны давать вторую конверсию.
*/
const PAID_POLL_MS = 4000;
const PAID_POLL_LIMIT = 15;
const FRESH_MS = 30 * 60 * 1000;

let paidTimer: number | undefined;
let paidTries = 0;

function isFresh(iso: string | null): boolean {
    return !!iso && Date.now() - new Date(iso).getTime() < FRESH_MS;
}

function checkPayment() {
    const last = props.history[0];

    if (!last || !isFresh(last.date)) {
        window.clearInterval(paidTimer);

        return;
    }

    if (last.status === 'paid') {
        window.clearInterval(paidTimer);

        const key = `ym-goal-payment-${last.id}`;

        try {
            if (localStorage.getItem(key)) {
                backToPresentation();

                return;
            }
            localStorage.setItem(key, '1');
        } catch {
            // Приватный режим — цель засчитаем, защиты от повтора не будет
        }

        goal('payment_success', {
            order_price: last.amountValue,
            currency: 'RUB',
            credits: last.credits,
        });

        backToPresentation();

        return;
    }

    if (last.status !== 'pending' || paidTries >= PAID_POLL_LIMIT) {
        window.clearInterval(paidTimer);

        return;
    }

    paidTries += 1;
    router.reload({ only: ['history', 'credits', 'unlockFor'] });
}

/*
   Оплатили, чтобы открыть пробную презентацию: сервер открыл её сам
   вместе с зачислением генераций, осталось вернуть человека к ней.
   Цель Метрики к этому моменту уже засчитана.
*/
function backToPresentation() {
    if (props.unlockFor?.unlocked) {
        router.visit(props.unlockFor.url);
    }
}

onMounted(() => {
    checkPayment();

    if (props.history[0]?.status === 'pending') {
        paidTimer = window.setInterval(checkPayment, PAID_POLL_MS);
    }
});

onBeforeUnmount(() => window.clearInterval(paidTimer));

function buy(key: string) {
    sending.value = key;
    router.post(
        '/billing/checkout',
        { package: key, presentation: props.unlockFor?.id ?? null },
        {
            onFinish: () => (sending.value = null),
        },
    );
}

function formatUntil(iso: string): string {
    return new Date(iso).toLocaleString('ru-RU', {
        day: 'numeric',
        month: 'long',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatDate(iso: string | null): string {
    if (!iso) return '';

    return new Date(iso).toLocaleDateString('ru-RU', {
        day: 'numeric',
        month: 'long',
    });
}
</script>

<template>
    <Head title="Тарифы" />

    <!-- Поле содержимого как на остальных страницах: 38/56 из макета,
         без собственного ограничения по ширине — три карточки должны
         разойтись по всему полотну, а не жаться в колонку по центру -->
    <div class="w-full px-6 py-9 lg:px-14">
        <PageHeader title="Тарифы" dot>
            <template #meta>
                <template v-if="trialAvailable && credits < 1">
                    У вас есть пробная презентация: до 8 слайдов, с водяным
                    знаком. В тарифах — полная версия с PDF и ссылкой.
                </template>
                <template v-else>
                    Осталось генераций:
                    <strong class="text-foreground font-bold tabular-nums">
                        {{ credits }}
                    </strong>
                    <template v-if="plan">
                        · тариф «{{ plan.title }}» до
                        {{ formatDate(plan.until) }}
                    </template>
                </template>
            </template>

            <template v-if="history.length" #actions>
                <a
                    href="#history"
                    class="border-rule bg-card text-muted-foreground hover:border-action hover:text-action flex cursor-pointer items-center gap-2 rounded-[10px] border px-3.5 py-2.5 text-sm font-semibold transition-colors"
                >
                    <ReceiptText class="size-4" />
                    История платежей
                </a>
            </template>
        </PageHeader>

        <!-- Подписка: до какого числа, сколько осталось, автопродление -->
        <div
            v-if="plan"
            class="border-rule bg-panel mb-6 flex max-w-[1060px] flex-col gap-3 rounded-[13px] border px-[18px] py-4 sm:flex-row sm:items-center"
        >
            <div class="flex-1 text-[15px] leading-relaxed">
                <p class="font-semibold">
                    Подписка «{{ plan.title }}» — осталось {{ plan.left }}
                    {{ generationsWord(plan.left) }} до
                    {{ formatDate(plan.until) }}
                </p>
                <p class="text-muted-foreground text-sm">
                    <template v-if="plan.autoRenew">
                        Продлится автоматически {{ formatDate(plan.until) }} —
                        спишем с {{ plan.card }}. За день пришлём письмо.
                    </template>
                    <template v-else>
                        Автопродление отключено: после
                        {{ formatDate(plan.until) }} подписка закончится.
                    </template>
                </p>
            </div>
            <button
                v-if="plan.autoRenew"
                type="button"
                class="border-input hover:border-action hover:text-action cursor-pointer rounded-[11px] border px-4 py-2.5 text-sm font-semibold transition-colors disabled:opacity-60"
                :disabled="toggling"
                @click="setAutoRenew(false)"
            >
                Отключить автопродление
            </button>
            <button
                v-else-if="plan.canRenew"
                type="button"
                class="border-input hover:border-action hover:text-action cursor-pointer rounded-[11px] border px-4 py-2.5 text-sm font-semibold transition-colors disabled:opacity-60"
                :disabled="toggling"
                @click="setAutoRenew(true)"
            >
                Включить автопродление
            </button>
        </div>

        <!-- Пришли с готовой пробной: над тарифами — она сама. Оплата
             продолжает ту же презентацию, а не продаёт «генерации» -->
        <div
            v-if="unlockFor && !unlockFor.unlocked && unlockFor.previewUrl"
            class="border-rule bg-panel mb-6 flex flex-col gap-5 rounded-[13px] border p-4 sm:p-5 lg:flex-row lg:items-center"
        >
            <DeckViewer
                :src="unlockFor.previewUrl"
                :rail="false"
                locked
                class="h-[220px] w-full flex-none sm:h-[280px] lg:w-[460px]"
            />
            <div class="space-y-2">
                <p class="text-xl font-bold">Ваша презентация готова</p>
                <p class="text-lg">Уберите водяной знак и скачайте</p>
                <p class="text-muted-foreground text-[15px] leading-relaxed">
                    После оплаты «{{ unlockFor.title }}» откроется сама — без
                    водяного знака, с PDF, ссылкой для показа и речью
                    докладчика.
                </p>
            </div>
        </div>

        <div
            v-else-if="unlockFor && !unlockFor.unlocked"
            class="border-rule bg-panel mb-5 rounded-[13px] border px-[18px] py-3.5 text-[15px]"
        >
            После оплаты полная версия «{{ unlockFor.title }}» откроется сама —
            без водяного знака, с PDF и ссылкой. На это уйдёт одна генерация.
        </div>

        <div
            v-if="discount"
            class="border-action bg-action-soft text-action-ink mb-5 rounded-[13px] border px-[18px] py-3.5 text-[15px] font-semibold"
        >
            Ваша скидка {{ discount.percent }}% на одну покупку — действует до
            {{ formatUntil(discount.until) }}
        </div>

        <!-- Размеры из макета: скругление 15, поля 26/28/24, промежуток 20.
             Ходовой тариф отличается белой подложкой, синей рамкой и тенью:
             это единственное место на странице, где акцент уместен -->
        <div class="grid max-w-[1060px] gap-5 sm:grid-cols-2">
            <div
                v-for="pack in monthly"
                :key="pack.key"
                class="hover:border-action flex flex-col rounded-[15px] border px-7 pt-[26px] pb-6 transition-colors"
                :class="
                    pack.popular
                        ? 'border-action bg-card shadow-[0_10px_30px_rgba(43,74,203,.1)]'
                        : 'border-rule bg-panel'
                "
            >
                <div
                    class="flex min-h-[26px] flex-wrap items-center gap-x-2.5 gap-y-1.5"
                >
                    <span class="text-[19px] font-bold tracking-[-0.01em]">
                        {{ pack.title }}
                    </span>
                    <span
                        v-if="pack.popular"
                        class="bg-action-soft text-action-ink rounded-full px-2.5 py-1 text-[12.5px] font-bold"
                    >
                        Самый выгодный
                    </span>
                    <span
                        v-if="plan?.key === pack.key"
                        class="border-rule text-muted-foreground rounded-full border px-2.5 py-0.5 text-[12.5px] font-semibold"
                    >
                        Ваш тариф
                    </span>
                </div>

                <p
                    v-if="pack.description"
                    class="text-muted-foreground mt-1.5 text-[14.5px] leading-snug"
                >
                    {{ pack.description }}
                </p>

                <!-- Сразу под названием: это подписка на месяц, а не разовая покупка -->
                <p
                    class="text-action-ink mt-2 flex items-center gap-1.5 text-sm font-semibold"
                >
                    <CalendarDays class="size-4" />
                    Подписка на месяц
                </p>

                <p class="mt-[14px] flex flex-wrap items-baseline gap-[7px]">
                    <span
                        class="text-[44px] leading-none font-bold tracking-[-0.03em] tabular-nums"
                    >
                        {{ pack.amount }}
                    </span>
                    <span class="text-muted-foreground text-xl font-semibold"
                        >₽ / месяц</span
                    >
                    <s
                        v-if="pack.oldAmount"
                        class="text-muted-foreground ml-1 text-lg tabular-nums"
                    >
                        {{ pack.oldAmount }} ₽
                    </s>
                </p>

                <div class="bg-rule mt-5 mb-4 h-px" />

                <ul class="flex flex-col gap-2.5 text-[15.5px]">
                    <li
                        v-for="(feature, i) in pack.features"
                        :key="feature"
                        class="flex items-center gap-[9px]"
                        :class="i === 0 ? 'text-xl font-bold' : ''"
                    >
                        <Check class="text-action size-[17px] flex-none" />
                        <span>{{ feature }}</span>
                    </li>
                </ul>

                <!-- Условия — прямо на карточке: никаких сюрпризов -->
                <p
                    class="text-muted-foreground mt-[18px] flex-1 text-[14px] leading-[1.45]"
                >
                    {{ pack.note }}
                </p>

                <button
                    type="button"
                    class="mt-4 cursor-pointer rounded-[11px] border p-3.5 text-center text-base font-semibold transition-colors disabled:cursor-default disabled:opacity-60"
                    :class="
                        pack.popular
                            ? 'bg-foreground text-background hover:bg-action border-transparent shadow-[0_6px_16px_rgba(21,22,26,.2)]'
                            : 'bg-card border-input hover:border-action hover:text-action'
                    "
                    :disabled="sending !== null"
                    @click="buy(pack.key)"
                >
                    {{
                        sending === pack.key
                            ? 'Переходим…'
                            : plan?.key === pack.key
                              ? 'Продлить на месяц'
                              : 'Оформить подписку'
                    }}
                </button>
                <p class="text-muted-foreground mt-2 text-center text-xs">
                    {{
                        recurring
                            ? 'Продлевается автоматически каждый месяц. Отключить можно в любой момент'
                            : 'Оплата за один месяц, без автопродления — продлеваете сами'
                    }}
                </p>
            </div>
        </div>

        <!-- Разовая покупка — скромной ссылкой под тарифами -->
        <p
            v-for="pack in oneOff"
            :key="pack.key"
            class="text-muted-foreground mt-5 text-[15px]"
        >
            {{ pack.note }}
            <button
                type="button"
                class="text-action cursor-pointer font-semibold underline-offset-2 hover:underline disabled:opacity-60"
                :disabled="sending !== null"
                @click="buy(pack.key)"
            >
                {{
                    sending === pack.key
                        ? 'переходим…'
                        : `Купить ${pack.credits} ${presentationsWord(pack.credits).replace(/я$/, 'ю')} за ${pack.amount} ₽`
                }}
            </button>
        </p>

        <!-- Две сноски в ряд, как в макете: до 1060px, дальше не тянутся —
             строка в 14.5px шире этого читается тяжело -->
        <div class="mt-[26px] flex max-w-[1060px] flex-col gap-3.5 sm:flex-row">
            <p
                class="border-rule bg-panel flex flex-1 gap-3 rounded-[13px] border px-[18px] py-4 text-[14.5px] leading-[1.5]"
            >
                <Clock class="text-action mt-0.5 size-[18px] flex-none" />
                <span>
                    Генерации подписки действуют месяц и не переносятся на
                    следующий, разовые не сгорают. Если презентация не собралась
                    по нашей вине, генерация возвращается автоматически.
                </span>
            </p>

            <p
                class="border-rule bg-panel flex flex-1 gap-3 rounded-[13px] border px-[18px] py-4 text-[14.5px] leading-[1.5]"
            >
                <Info class="text-action mt-0.5 size-[18px] flex-none" />
                <span>
                    Оплата означает принятие
                    <a
                        href="/offer"
                        target="_blank"
                        class="underline underline-offset-2"
                    >
                        условий оферты</a
                    >. Чек появится в истории платежей ниже, неиспользованные
                    генерации можно вернуть.
                </span>
            </p>
        </div>

        <template v-if="history.length">
            <h2
                id="history"
                class="border-rule mt-14 border-b pb-4 text-lg font-bold"
            >
                История платежей
            </h2>

            <ul class="divide-rule max-w-[1060px] divide-y">
                <li
                    v-for="item in history"
                    :key="item.id"
                    class="flex items-baseline gap-4 py-4 text-sm"
                >
                    <span class="flex-1">
                        {{ item.credits }} {{ generationsWord(item.credits) }}
                        <span class="text-muted-foreground">
                            · {{ formatDate(item.date) }}
                        </span>
                    </span>

                    <span
                        class="flex items-center gap-1.5"
                        :class="
                            item.status === 'paid'
                                ? 'text-action-ink'
                                : 'text-muted-foreground'
                        "
                    >
                        <Check v-if="item.status === 'paid'" class="size-3.5" />
                        {{ item.statusLabel }}
                    </span>

                    <!-- Чек появляется не сразу: его выбивают вручную
                         в «Мой налог». Пока его нет — ничего не обещаем
                         в этой строке, условие есть в сноске выше -->
                    <a
                        v-if="item.receipt"
                        :href="item.receipt"
                        target="_blank"
                        rel="noopener"
                        class="text-action w-14 text-sm hover:underline"
                    >
                        Чек
                    </a>
                    <span v-else class="w-14" />

                    <span class="w-20 text-right font-medium tabular-nums">
                        {{ item.amount }} ₽
                    </span>
                </li>
            </ul>
        </template>
    </div>
</template>
