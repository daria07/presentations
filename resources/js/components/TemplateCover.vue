<script setup lang="ts">
/**
 * Мини-обложка шаблона для галереи: цвета гаммы, шрифт темы и
 * композиция обложки шаблона (Templates::forUi). Фото — условное,
 * градиентом из цветов гаммы: настоящей картинки у шаблона нет,
 * а показать надо, где она будет и как ляжет название.
 *
 * У шаблона с картинкой-превью (preview: обложка и пара слайдов,
 * нарисованы дизайнером) показываем её. Мини-обложка — того же
 * формата, чтобы карточки в сетке были одной высоты.
 */
import { computed } from 'vue';

export type TemplateCard = {
    key: string;
    name: string;
    note: string;
    theme: string;
    palette: string;
    cover: string;
    font: string;
    coverBg: string;
    coverInk: string;
    coverAccent: string;
    accent: string;
    paper: string;
    preview?: string | null;
    /** Раздел галереи: simple — «Простые», design — «Дизайнерские» */
    group?: 'simple' | 'design';
};

const props = defineProps<{ template: TemplateCard }>();

const t = computed(() => props.template);

/* Условное фото: небо, «горизонт» и солнце из цветов гаммы */
const photo = computed(
    () =>
        `radial-gradient(circle at 70% 38%, ${t.value.paper}cc 0 9%, transparent 10%),` +
        `linear-gradient(180deg, ${t.value.coverAccent} 0%, ${t.value.accent} 58%, ${t.value.coverBg} 100%)`,
);

const hasPhoto = computed(() =>
    ['photo', 'split', 'bottom', 'center'].includes(t.value.cover),
);
const centered = computed(() =>
    ['center', 'center-plain'].includes(t.value.cover),
);
const ruled = computed(() => ['photo', 'plain'].includes(t.value.cover));
</script>

<template>
    <img
        v-if="t.preview"
        :src="t.preview"
        alt=""
        loading="lazy"
        class="bg-muted aspect-[7/6] w-full rounded-md object-cover object-top"
    />
    <div
        v-else
        class="relative aspect-[7/6] w-full overflow-hidden rounded-md"
        :style="{ background: t.coverBg, color: t.coverInk }"
    >
        <!-- Фото: на весь слайд, справа или правой половиной -->
        <div
            v-if="hasPhoto"
            class="absolute inset-y-0 right-0"
            :class="t.cover === 'split' ? 'w-[46%]' : 'w-full'"
            :style="{ background: photo }"
        />
        <!-- Затемнение под названием, как на настоящей обложке -->
        <div
            v-if="t.cover === 'photo'"
            class="absolute inset-0"
            style="
                background: linear-gradient(
                    90deg,
                    rgba(10, 12, 16, 0.88) 0%,
                    rgba(10, 12, 16, 0.75) 45%,
                    rgba(10, 12, 16, 0.05) 85%
                );
            "
        />
        <div
            v-if="t.cover === 'bottom'"
            class="absolute inset-0"
            style="
                background: linear-gradient(
                    0deg,
                    rgba(10, 12, 16, 0.9) 0%,
                    rgba(10, 12, 16, 0.3) 55%,
                    transparent 80%
                );
            "
        />
        <div
            v-if="t.cover === 'center'"
            class="absolute inset-0"
            style="background: rgba(10, 12, 16, 0.68)"
        />

        <div
            class="absolute inset-0 flex flex-col p-[7%]"
            :class="[
                centered
                    ? 'items-center justify-center text-center'
                    : 'justify-center',
                t.cover === 'bottom' ? 'justify-end!' : '',
                t.cover === 'split' ? 'pr-[52%]' : '',
            ]"
            :style="{
                color: hasPhoto && t.cover !== 'split' ? '#fff' : t.coverInk,
            }"
        >
            <span
                v-if="ruled"
                class="mb-[6%] block h-[2px] w-[14%] rounded"
                :style="{ background: t.coverAccent }"
            />
            <span
                class="block leading-[1.05] font-bold"
                :class="t.cover === 'split' ? 'text-[11px]' : 'text-[13px]'"
                :style="{ fontFamily: `'${t.font}', sans-serif` }"
            >
                Название<br />презентации
            </span>
            <span
                class="mt-[5%] block h-[3px] w-[38%] rounded opacity-50"
                :style="{ background: 'currentColor' }"
            />
        </div>
    </div>
</template>
