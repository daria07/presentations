<script setup lang="ts">
/*
   Выбор типа нового слайда: схема-миниатюра и подпись. Схемы — не
   скриншоты, а условные рисунки раскладок: они не зависят от темы
   и не устаревают, когда меняется вёрстка.
*/
defineProps<{
    types: { key: string; name: string }[];
    /** Текущий тип слайда — при смене типа он отмечен */
    current?: string | null;
}>();

const emit = defineEmits<{ pick: [layout: string] }>();

/* Подсказка под названием: для чего тип */
const HINTS: Record<string, string> = {
    title: 'Обложка или новый раздел',
    bullets: 'Три-четыре пункта',
    text: 'Заголовок и абзац по центру',
    stats: 'Несколько чисел с подписями',
    bignumber: 'Одно главное число',
    timeline: 'События по годам',
    process: 'Шаги по порядку',
    comparison: 'Две стороны рядом',
    matrix: 'Четыре клетки',
    chart: 'Данные графиком',
    quote: 'Цитата с автором',
    closing: 'Вывод и тезисы',
    sources: 'Список ссылок',
};
</script>

<template>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        <button
            v-for="t in types"
            :key="t.key"
            type="button"
            :aria-pressed="current === t.key"
            :class="current === t.key && 'border-action! bg-action/5'"
            class="group hover:border-action focus-visible:border-action border-border flex cursor-pointer flex-col gap-2 rounded-xl border p-2 text-left transition-colors outline-none"
            @click="emit('pick', t.key)"
        >
            <svg
                viewBox="0 0 160 90"
                class="bg-muted/60 text-muted-foreground group-hover:text-action w-full rounded-lg transition-colors"
                fill="currentColor"
                aria-hidden="true"
            >
                <!-- Заголовок у всех, кроме обложки, цитаты, цифры, итога и текста -->
                <g
                    v-if="
                        ![
                            'title',
                            'quote',
                            'bignumber',
                            'closing',
                            'text',
                        ].includes(t.key)
                    "
                >
                    <rect x="12" y="10" width="70" height="7" rx="2" />
                    <rect
                        x="12"
                        y="21"
                        width="46"
                        height="3"
                        rx="1.5"
                        opacity=".45"
                    />
                </g>

                <template v-if="t.key === 'title'">
                    <rect x="12" y="34" width="96" height="10" rx="3" />
                    <rect
                        x="12"
                        y="50"
                        width="64"
                        height="4"
                        rx="2"
                        opacity=".45"
                    />
                    <rect
                        x="12"
                        y="70"
                        width="30"
                        height="3"
                        rx="1.5"
                        opacity=".35"
                    />
                </template>

                <template v-else-if="t.key === 'text'">
                    <rect x="40" y="18" width="80" height="8" rx="2" />
                    <rect x="72" y="32" width="16" height="2" rx="1" />
                    <rect
                        v-for="i in 4"
                        :key="i"
                        :x="i === 4 ? 50 : 28"
                        :y="40 + i * 8"
                        :width="i === 4 ? 60 : 104"
                        height="4"
                        rx="2"
                        opacity=".45"
                    />
                </template>

                <template v-else-if="t.key === 'bullets'">
                    <g v-for="i in 3" :key="i">
                        <circle :cx="16" :cy="28 + i * 14" r="3" />
                        <rect
                            x="24"
                            :y="25 + i * 14"
                            width="34"
                            height="4"
                            rx="2"
                        />
                        <rect
                            x="62"
                            :y="25 + i * 14"
                            width="70"
                            height="4"
                            rx="2"
                            opacity=".4"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'stats'">
                    <g v-for="i in 3" :key="i">
                        <rect
                            :x="12 + (i - 1) * 47"
                            y="38"
                            width="30"
                            height="14"
                            rx="2"
                        />
                        <rect
                            :x="12 + (i - 1) * 47"
                            y="58"
                            width="40"
                            height="3"
                            rx="1.5"
                            opacity=".4"
                        />
                        <rect
                            :x="12 + (i - 1) * 47"
                            y="64"
                            width="32"
                            height="3"
                            rx="1.5"
                            opacity=".4"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'bignumber'">
                    <rect x="12" y="18" width="70" height="34" rx="4" />
                    <rect
                        x="12"
                        y="60"
                        width="90"
                        height="4"
                        rx="2"
                        opacity=".45"
                    />
                    <rect
                        x="12"
                        y="68"
                        width="64"
                        height="4"
                        rx="2"
                        opacity=".45"
                    />
                </template>

                <template v-else-if="t.key === 'timeline'">
                    <rect
                        x="12"
                        y="49"
                        width="136"
                        height="2"
                        rx="1"
                        opacity=".5"
                    />
                    <g v-for="i in 4" :key="i">
                        <circle :cx="20 + (i - 1) * 40" cy="50" r="4" />
                        <rect
                            :x="12 + (i - 1) * 40"
                            y="36"
                            width="18"
                            height="5"
                            rx="2"
                        />
                        <rect
                            :x="12 + (i - 1) * 40"
                            y="60"
                            width="30"
                            height="3"
                            rx="1.5"
                            opacity=".4"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'process'">
                    <g v-for="i in 3" :key="i">
                        <rect
                            :x="12 + (i - 1) * 48"
                            y="36"
                            width="40"
                            height="36"
                            rx="3"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                        />
                        <rect
                            :x="17 + (i - 1) * 48"
                            y="42"
                            width="10"
                            height="4"
                            rx="2"
                        />
                        <rect
                            :x="17 + (i - 1) * 48"
                            y="52"
                            width="26"
                            height="3"
                            rx="1.5"
                            opacity=".45"
                        />
                        <path
                            v-if="i < 3"
                            :d="`M${54 + (i - 1) * 48} 50 l4 4 -4 4z`"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'comparison'">
                    <rect
                        x="12"
                        y="32"
                        width="64"
                        height="44"
                        rx="3"
                        opacity=".25"
                    />
                    <rect x="84" y="32" width="64" height="44" rx="3" />
                    <rect x="18" y="40" width="30" height="4" rx="2" />
                    <rect
                        x="90"
                        y="40"
                        width="30"
                        height="4"
                        rx="2"
                        fill="white"
                        opacity=".8"
                    />
                </template>

                <template v-else-if="t.key === 'matrix'">
                    <g v-for="i in 4" :key="i">
                        <rect
                            :x="12 + ((i - 1) % 2) * 70"
                            :y="31 + Math.floor((i - 1) / 2) * 25"
                            width="64"
                            height="21"
                            rx="3"
                            opacity=".3"
                        />
                        <rect
                            :x="18 + ((i - 1) % 2) * 70"
                            :y="37 + Math.floor((i - 1) / 2) * 25"
                            width="26"
                            height="4"
                            rx="2"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'chart'">
                    <rect x="12" y="78" width="136" height="1.5" opacity=".5" />
                    <rect x="22" y="58" width="16" height="20" rx="2" />
                    <rect x="50" y="46" width="16" height="32" rx="2" />
                    <rect x="78" y="52" width="16" height="26" rx="2" />
                    <rect x="106" y="36" width="16" height="42" rx="2" />
                </template>

                <template v-else-if="t.key === 'quote'">
                    <text
                        x="12"
                        y="38"
                        font-size="30"
                        font-family="Georgia, serif"
                    >
                        «
                    </text>
                    <rect x="34" y="28" width="110" height="5" rx="2.5" />
                    <rect x="34" y="38" width="96" height="5" rx="2.5" />
                    <rect x="34" y="48" width="70" height="5" rx="2.5" />
                    <rect
                        x="34"
                        y="64"
                        width="40"
                        height="3"
                        rx="1.5"
                        opacity=".45"
                    />
                </template>

                <template v-else-if="t.key === 'sources'">
                    <g v-for="i in 4" :key="i">
                        <rect
                            x="12"
                            :y="26 + i * 11"
                            width="5"
                            height="4"
                            rx="1"
                            opacity=".45"
                        />
                        <rect
                            x="22"
                            :y="26 + i * 11"
                            :width="60 + ((i * 23) % 50)"
                            height="4"
                            rx="2"
                        />
                    </g>
                </template>

                <template v-else-if="t.key === 'closing'">
                    <rect
                        x="0"
                        y="0"
                        width="160"
                        height="90"
                        rx="8"
                        opacity=".85"
                    />
                    <rect
                        x="12"
                        y="20"
                        width="70"
                        height="8"
                        rx="2"
                        fill="white"
                    />
                    <g v-for="i in 3" :key="i">
                        <rect
                            :x="12 + (i - 1) * 47"
                            y="52"
                            width="24"
                            height="4"
                            rx="2"
                            fill="white"
                        />
                        <rect
                            :x="12 + (i - 1) * 47"
                            y="60"
                            width="40"
                            height="3"
                            rx="1.5"
                            fill="white"
                            opacity=".6"
                        />
                    </g>
                </template>
            </svg>
            <span class="px-1">
                <span class="block text-sm font-medium">{{ t.name }}</span>
                <span
                    v-if="HINTS[t.key]"
                    class="text-muted-foreground block text-xs"
                >
                    {{ HINTS[t.key] }}
                </span>
            </span>
        </button>
    </div>
</template>
