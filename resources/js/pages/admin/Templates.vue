<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import DeckViewer from '@/components/DeckViewer.vue';
import PageHeader from '@/components/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { SelectNative } from '@/components/ui/select-native';

/*
   Галерея шаблонов: одна презентация во всех шаблонах рядом. По
   умолчанию — «злая» (StressDeck: все типы слайдов, длинные тексты,
   по шесть пунктов), можно взять любую готовую. Номер слайда общий:
   листаешь один просмотр — листаются все, удобно сравнивать.
*/
const props = defineProps<{
    templates: {
        key: string;
        name: string;
        note: string;
        theme: string;
        palette: string;
    }[];
    source: {
        presentation: number | null;
        title: string | null;
        stress: boolean;
    };
    recent: { id: number; title: string }[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Админка', href: '/admin' },
            { title: 'Шаблоны', href: '/admin/templates' },
        ],
    },
});

const slide = ref(0);

const previewUrl = (key: string) =>
    `/admin/templates/${key}/preview` +
    (props.source.presentation
        ? `?presentation=${props.source.presentation}`
        : '');

function pick(value: string | number | null) {
    router.get('/admin/templates', value ? { presentation: value } : {}, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Шаблоны" />

    <div class="mx-auto w-full max-w-[1600px] px-4 py-8">
        <PageHeader title="Шаблоны" dot>
            <template #meta>
                {{ templates.length }} шаблонов ·
                {{
                    source.stress
                        ? 'проверочная презентация: все типы слайдов, длинные тексты'
                        : source.title
                }}
            </template>
        </PageHeader>

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <SelectNative
                :model-value="source.presentation ?? ''"
                class="h-10 w-[420px] max-w-full"
                @update:model-value="pick"
            >
                <option value="">Проверочная («злые» данные)</option>
                <option v-for="p in recent" :key="p.id" :value="p.id">
                    #{{ p.id }} · {{ p.title }}
                </option>
            </SelectNative>
            <div class="flex items-center gap-2">
                <Button
                    variant="outline"
                    size="sm"
                    :disabled="slide === 0"
                    @click="slide = Math.max(0, slide - 1)"
                >
                    ← Слайд
                </Button>
                <span class="text-muted-foreground w-16 text-center text-sm">
                    № {{ slide + 1 }}
                </span>
                <Button variant="outline" size="sm" @click="slide++">
                    Слайд →
                </Button>
            </div>
            <span class="text-muted-foreground text-xs">
                Шаблон применяется к копии: сама презентация не меняется
            </span>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-2">
            <section v-for="t in templates" :key="t.key" class="space-y-2">
                <div class="flex items-baseline gap-2">
                    <h2 class="font-semibold">{{ t.name }}</h2>
                    <span class="text-muted-foreground text-xs">
                        {{ t.note }} · тема {{ t.theme }} · гамма
                        {{ t.palette }}
                    </span>
                </div>
                <DeckViewer
                    :key="previewUrl(t.key)"
                    :src="previewUrl(t.key)"
                    :rail="false"
                    :active="slide"
                    class="h-[380px] w-full"
                    @update:active="slide = $event"
                />
            </section>
        </div>
    </div>
</template>
