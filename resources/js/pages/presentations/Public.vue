<script setup lang="ts">
/*
   Показ по публичной ссылке (/p/…): ссылку открывают на компьютере
   у проектора — и сразу выступают. Слайды во всё окно, листание
   стрелками, пробелом, PageUp/PageDown (их шлют пульты-кликеры)
   и щелчком. Развернуть на весь экран сам браузер без действия
   человека не даёт, поэтому — кнопка и клавиша F.
*/
import { Head } from '@inertiajs/vue3';
import { Download, Maximize } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref } from 'vue';
import DeckViewer from '@/components/DeckViewer.vue';

const props = defineProps<{
    title: string;
    slidesUrl: string;
    pdfUrl: string;
    theme: string;
    palette: string;
    deckStyle: string;
}>();

const viewer = ref<InstanceType<typeof DeckViewer> | null>(null);

/* Подсказка про F — несколько секунд при открытии, потом прячется */
const hint = ref(true);
let hintTimer: number | undefined;

function present() {
    hint.value = false;
    void viewer.value?.present();
}

function onKey(event: KeyboardEvent) {
    if (
        event.key === 'f' ||
        event.key === 'F' ||
        event.key === 'а' ||
        event.key === 'А'
    ) {
        event.preventDefault();
        present();
    }
}

onMounted(() => {
    document.addEventListener('keydown', onKey);
    hintTimer = window.setTimeout(() => (hint.value = false), 6000);
});

onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    window.clearTimeout(hintTimer);
});
</script>

<template>
    <Head :title="props.title">
        <meta name="robots" content="noindex" />
    </Head>

    <div class="flex h-dvh flex-col bg-neutral-900 text-white">
        <header class="flex flex-none items-center gap-3 px-4 py-2.5">
            <p class="min-w-0 flex-1 truncate text-sm text-white/80">
                {{ props.title }}
            </p>
            <a
                :href="props.pdfUrl"
                target="_blank"
                rel="noopener"
                class="flex h-9 flex-none items-center gap-2 rounded-lg px-3 text-sm text-white/80 transition-colors hover:bg-white/10 hover:text-white"
            >
                <Download class="size-4" />
                <span class="hidden sm:inline">Скачать PDF</span>
            </a>
            <button
                type="button"
                class="flex h-9 flex-none cursor-pointer items-center gap-2 rounded-lg bg-white px-3 text-sm font-medium text-neutral-900 transition-colors hover:bg-white/90"
                @click="present"
            >
                <Maximize class="size-4" />
                На весь экран
            </button>
        </header>

        <div class="relative min-h-0 flex-1 px-2 pb-2">
            <DeckViewer
                ref="viewer"
                :src="props.slidesUrl"
                :theme="props.theme"
                :palette="props.palette"
                :deck-style="props.deckStyle"
                :rail="false"
                :framed="false"
                :feed="false"
                class="h-full w-full"
            />

            <Transition
                enter-from-class="opacity-0"
                leave-to-class="opacity-0"
                enter-active-class="transition-opacity duration-300"
                leave-active-class="transition-opacity duration-500"
            >
                <p
                    v-if="hint"
                    class="pointer-events-none absolute top-4 left-1/2 -translate-x-1/2 rounded-lg bg-black/70 px-4 py-2 text-sm text-white"
                >
                    Нажмите F — показ на весь экран. Листайте стрелками
                </p>
            </Transition>
        </div>
    </div>
</template>
