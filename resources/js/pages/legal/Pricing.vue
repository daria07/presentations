<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { plural } from '@/lib/plural';
import Layout from './Layout.vue';

/* «1 презентация», «3 презентации», «10 презентаций» */
const presentationsWord = (n: number) =>
    plural(n, ['презентация', 'презентации', 'презентаций']);

/**
 * Открытая страница тарифов.
 *
 * Нужна платёжному провайдеру: цены, состав услуги, порядок оплаты и
 * возврата, реквизиты продавца должны открываться по прямой ссылке без
 * входа в аккаунт. Цены приходят из config/billing.php — того же файла,
 * откуда их берёт кабинет, поэтому разойтись они не могут.
 */
defineProps<{
    legal: {
        name: string;
        status: string;
        inn: string;
        email: string;
        site: string;
        updated_at: string;
        storage_days: number;
    };
    recurring: boolean;
    packages: {
        key: string;
        title: string;
        credits: number;
        note: string;
        popular: boolean;
        monthly: boolean;
        description: string;
        price: string;
        perCredit: string;
    }[];
}>();
</script>

<template>
    <Layout title="Тарифы">
        <p>
            Оплата в «Слайдуше» — подписка на месяц или разовая покупка. Одна
            генерация равна одной созданной презентации: сервис собирает
            структуру, тексты и оформление, отдаёт готовый PDF и открывает
            редактор, в котором слайды можно править и перепечатывать сколько
            угодно раз.
        </p>
        <p>
            Подписка «Стандарт» или «Профессиональный» действует 30 дней с
            оплаты.
            <template v-if="recurring">
                Подписка продлевается автоматически: в конце месяца мы спишем
                оплату за следующий с карты, которой вы платили, а за день до
                этого пришлём письмо. Отключить автопродление можно в любой
                момент на странице тарифов — подписка доработает оплаченный
                месяц.
            </template>
            <template v-else>
                Оплата за один месяц, без автопродления: повторно мы ничего не
                списываем, следующий месяц вы оплачиваете сами.
            </template>
            Генерации подписки действуют в течение месяца, неиспользованные не
            переносятся на следующий месяц. Разовые генерации не сгорают.
        </p>

        <div class="not-prose mt-8 grid gap-4 sm:grid-cols-3">
            <div
                v-for="pack in packages"
                :key="pack.key"
                class="flex flex-col rounded-[15px] border px-6 pt-6 pb-5"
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
                </div>

                <p
                    v-if="pack.description"
                    class="text-muted-foreground mt-1.5 mb-0 text-sm"
                >
                    {{ pack.description }}
                </p>
                <p class="text-action-ink mt-2 mb-0 text-sm font-semibold">
                    {{ pack.monthly ? 'Подписка на месяц' : 'Разовая покупка' }}
                </p>

                <p class="mt-4 flex items-baseline gap-[7px]">
                    <span
                        class="text-[40px] leading-none font-bold tracking-[-0.03em] tabular-nums"
                    >
                        {{ pack.price }}
                    </span>
                    <span class="text-muted-foreground text-xl font-semibold"
                        >₽<template v-if="pack.monthly">
                            / месяц</template
                        ></span
                    >
                </p>

                <p class="text-muted-foreground mt-3 mb-0 flex-1 text-[15px]">
                    {{ pack.credits }} {{ presentationsWord(pack.credits) }}
                    <template v-if="pack.monthly">в месяц</template> ·
                    {{ pack.perCredit }} ₽ за презентацию
                </p>
            </div>
        </div>

        <h2>Что входит в стоимость</h2>
        <ul>
            <li>Создание презентации по вашему тексту нейросетью.</li>
            <li>Выбор оформления: тема и цветовая гамма.</li>
            <li>
                Редактирование слайдов и повторная печать файла — без
                дополнительной платы, генерация списывается один раз.
            </li>
            <li>Готовый PDF и публичная ссылка на просмотр.</li>
            <li>Речь для выступающего отдельным PDF.</li>
        </ul>

        <h2>Оплата</h2>
        <p>
            Оплата банковской картой на сайте {{ legal.site }} через платёжного
            провайдера. Реквизиты карты вводятся на стороне провайдера и
            Исполнителю не передаются. Подписка включается, а генерации
            зачисляются на счёт сразу после подтверждения платежа.
        </p>
        <p>
            Цены указаны в рублях, окончательные. Пробная презентация —
            бесплатно: до 8 слайдов, с водяным знаком, без скачивания PDF.
            Полную версию пробной презентации можно открыть за одну оплаченную
            генерацию.
        </p>
        <p>
            Чек по налогу на профессиональный доход мы формируем в приложении
            «Мой налог» и выкладываем в ваш личный кабинет, в историю платежей,
            — не позднее 9-го числа месяца, следующего за месяцем оплаты. Нужен
            раньше или письмом — напишите на
            <a :href="`mailto:${legal.email}`">{{ legal.email }}</a
            >.
        </p>

        <h2>Возврат</h2>
        <p>
            Если презентация не собралась по нашей вине, списанная генерация
            возвращается на счёт автоматически. Неиспользованные генерации можно
            вернуть деньгами — напишите на
            <a :href="`mailto:${legal.email}`">{{ legal.email }}</a
            >, возврат делается на ту же карту в срок до 10 рабочих дней.
        </p>

        <h2>Продавец</h2>
        <dl>
            <dt>Наименование</dt>
            <dd>{{ legal.name }}</dd>
            <dt>Статус</dt>
            <dd>{{ legal.status }}</dd>
            <dt>ИНН</dt>
            <dd>{{ legal.inn }}</dd>
            <dt>Почта</dt>
            <dd>
                <a :href="`mailto:${legal.email}`">{{ legal.email }}</a>
            </dd>
            <dt>Сайт</dt>
            <dd>{{ legal.site }}</dd>
        </dl>

        <p class="mt-8">
            Полные условия — в
            <Link href="/offer">публичной оферте</Link>. Порядок обработки
            данных описан в
            <Link href="/privacy">политике конфиденциальности</Link>.
        </p>
    </Layout>
</template>
