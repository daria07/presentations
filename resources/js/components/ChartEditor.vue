<script setup lang="ts">
import Field from '@/components/Field.vue';
import { Plus, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SelectNative } from '@/components/ui/select-native';

/* График (Chart на сервере). Значения из полей ввода — строки,
   сервер сам разберёт «12,5» и «1 200» */
export type ChartSeries = { name: string; values: (number | string | null)[] };

export type ChartData = {
    type: string;
    unit: string;
    labels: string[];
    series: ChartSeries[];
    source: string;
};

/* Правка графика таблицей: в редакторе и на странице презентации */
const chart = defineModel<ChartData>({ required: true });

const CHART_TYPES = [
    { key: 'column', name: 'Столбцы' },
    { key: 'bar', name: 'Горизонтальные полосы' },
    { key: 'line', name: 'Линия' },
    { key: 'donut', name: 'Кольцо (доли целого)' },
];

const MAX_LABELS = 8;
const MAX_SERIES = 3;

function addRow() {
    if (chart.value.labels.length >= MAX_LABELS) return;
    chart.value.labels.push('');
    chart.value.series.forEach((s) => s.values.push(null));
}

function removeRow(row: number) {
    chart.value.labels.splice(row, 1);
    chart.value.series.forEach((s) => s.values.splice(row, 1));
}

function addSeries() {
    if (
        chart.value.series.length >= MAX_SERIES ||
        chart.value.type === 'donut'
    ) {
        return;
    }

    chart.value.series.push({
        name: '',
        values: chart.value.labels.map(() => null),
    });
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex gap-2">
            <Field label="Вид графика" class="flex-1">
                <SelectNative v-model="chart.type">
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
                <Input v-model="chart.unit" placeholder="%, млн ₽" />
            </Field>
        </div>

        <div class="space-y-2">
            <Label>Данные</Label>
            <p
                v-if="chart.type === 'donut'"
                class="text-muted-foreground text-xs"
            >
                Кольцо показывает доли одного целого: один ряд, до шести частей.
            </p>

            <!-- Заголовки рядов -->
            <div v-if="chart.type !== 'donut'" class="flex gap-2">
                <div class="w-32 flex-none" />
                <div
                    v-for="(series, ci) in chart.series"
                    :key="ci"
                    class="flex min-w-0 flex-1 items-center gap-1"
                >
                    <Input
                        v-model="series.name"
                        :placeholder="`Ряд ${ci + 1}`"
                        class="h-9 text-xs"
                    />
                    <Button
                        v-if="chart.series.length > 1"
                        variant="ghost"
                        size="icon-sm"
                        aria-label="Убрать ряд"
                        @click="chart.series.splice(ci, 1)"
                    >
                        <Trash2 class="size-3.5" />
                    </Button>
                </div>
                <div class="w-8 flex-none" />
            </div>

            <!-- Строки: подпись и значения рядов -->
            <div
                v-for="(label, ri) in chart.labels"
                :key="ri"
                class="flex gap-2"
            >
                <Input
                    v-model="chart.labels[ri]"
                    placeholder="Подпись"
                    class="h-9 w-32 flex-none"
                />
                <Input
                    v-for="(series, ci) in chart.series.slice(
                        0,
                        chart.type === 'donut' ? 1 : undefined,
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
                    :disabled="chart.labels.length <= 2"
                    @click="removeRow(ri)"
                >
                    <Trash2 class="size-3.5" />
                </Button>
            </div>

            <div class="flex gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="chart.labels.length >= MAX_LABELS"
                    @click="addRow"
                >
                    <Plus class="size-4" />
                    Строка
                </Button>
                <Button
                    v-if="chart.type !== 'donut'"
                    variant="outline"
                    size="sm"
                    :disabled="chart.series.length >= MAX_SERIES"
                    @click="addSeries"
                >
                    <Plus class="size-4" />
                    Ряд для сравнения
                </Button>
            </div>
        </div>

        <Field label="Источник данных">
            <Input
                v-model="chart.source"
                placeholder="Росстат, отчёт компании за 2024 год"
            />
        </Field>
    </div>
</template>
