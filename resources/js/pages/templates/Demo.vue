<script setup lang="ts">
/*
   Демо шаблона (/templates/{ключ}): живые слайды демо-презентации в
   выбранном шаблоне. Сюда ведут карточки шаблонов на лендинге — сначала
   посмотреть, потом собрать свою. Кнопка «Выбрать этот шаблон» запоминает шаблон
   (его выберет шаг вопросов, см. Show.vue) и ведёт на пробную /try,
   сохраняя метки рекламы из адреса.
*/
import { Head } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';
import { onBeforeUnmount, onMounted } from 'vue';
import AppLogoMark from '@/components/AppLogoMark.vue';
import DeckViewer from '@/components/DeckViewer.vue';

const props = defineProps<{
    /** Открыто в окне на лендинге (?embed=1): без «назад» и логотипа */
    embed: boolean;
    template: { key: string; name: string; note: string };
    slidesUrl: string;
    theme: string;
    palette: string;
    deckStyle: string;
}>();

function build() {
    try {
        window.localStorage.setItem(
            'slaidusha:start-template',
            props.template.key,
        );
    } catch {
        // приватный режим без хранилища — шаблон выберут на шаге вопросов
    }

    // Метки рекламы из адреса — дальше на /try; embed — только для окна
    const query = new URLSearchParams(window.location.search);
    query.delete('embed');
    const rest = query.toString();
    const url = '/try' + (rest ? '?' + rest : '');

    // В окне на лендинге уходим со всей страницы, а не внутри окна
    (window.top ?? window).location.href = url;
}

/* В окне на лендинге Esc закрывает окно: фокус внутри страницы,
   поэтому просим лендинг (тот же сайт) закрыть его */
function onKey(event: KeyboardEvent) {
    if (props.embed && event.key === 'Escape' && window.parent !== window) {
        window.parent.postMessage('tpl-modal-close', window.location.origin);
    }
}

onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));

function back() {
    if (window.history.length > 1) window.history.back();
    else window.location.href = '/';
}
</script>

<template>
    <Head :title="`Шаблон «${props.template.name}» — Слайдуша`">
        <meta
            name="description"
            :content="`Как выглядит презентация в шаблоне «${props.template.name}»: ${props.template.note}`"
        />
    </Head>

    <!-- Высота окна задана жёстко (h-dvh): просмотру нужна определённая высота,
         как на странице показа по ссылке. В окне на лендинге — только слайды
         и кнопка; отдельной страницей — ещё шапка с «назад» и названием -->
    <div class="flex h-dvh flex-col bg-[#f4e7ce] text-[#29251f]">
        <header
            v-if="!props.embed"
            class="flex flex-none items-center gap-4 px-4 py-3 sm:px-6"
        >
            <button
                type="button"
                class="flex size-9 flex-none cursor-pointer items-center justify-center rounded-lg text-[#70472f] transition-colors hover:bg-[#70472f]/10"
                aria-label="Назад"
                @click="back"
            >
                <ArrowLeft class="size-5" />
            </button>
            <a href="/" class="flex flex-none items-center gap-2">
                <AppLogoMark class="size-6" />
                <span class="hidden font-semibold sm:inline">Слайдуша</span>
            </a>
            <h1
                class="min-w-0 flex-1 truncate text-base font-semibold sm:text-lg"
            >
                Шаблон «{{ props.template.name }}»
            </h1>
        </header>

        <div
            class="relative min-h-0 flex-1 px-2 sm:px-6"
            :class="props.embed ? 'pt-16' : ''"
        >
            <!-- Без рамки, фона и кнопки «на весь экран»: только слайды,
                 миниатюры и стрелки на фоне окна. Фон ленты миниатюр снимаем
                 только с 640px: уже — она выдвижная панель, ей фон нужен -->
            <DeckViewer
                :src="props.slidesUrl"
                :theme="props.theme"
                :palette="props.palette"
                :deck-style="props.deckStyle"
                :framed="false"
                align-rail
                class="h-full w-full bg-transparent! sm:[&>div]:bg-transparent!"
            />
        </div>

        <footer class="flex flex-none justify-center px-4 py-4 sm:py-5">
            <button
                type="button"
                class="h-12 cursor-pointer rounded-lg bg-[#70472f] px-6 text-base font-semibold text-[#fbf5ea] shadow-[0_6px_14px_rgba(112,71,47,0.3)] transition-colors hover:bg-[#5c3624]"
                @click="build"
            >
                Выбрать этот шаблон
            </button>
        </footer>
    </div>
</template>
