<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuBadge,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
}>();

const { isCurrentUrl } = useCurrentUrl();

/*
   На телефоне меню выезжает поверх страницы. После перехода оно
   остаётся открытым и закрывает собой то, ради чего человек нажимал,
   поэтому закрываем сами. На широком экране меню — часть раскладки,
   и закрывать его не нужно.
*/
const { isMobile, setOpenMobile } = useSidebar();

function close() {
    if (isMobile.value) setOpenMobile(false);
}
</script>

<template>
    <SidebarGroup class="px-4 py-0 group-data-[collapsible=icon]:px-3">
        <!-- Разрядка и верхний регистр — как в макете -->
        <SidebarGroupLabel
            class="h-auto px-1.5 pt-5 pb-2.5 text-xs font-semibold tracking-[0.1em] uppercase"
        >
            Работа
        </SidebarGroupLabel>
        <SidebarMenu>
            <SidebarMenuItem v-for="item in items" :key="item.title">
                <!-- Выбранный пункт — белая пилюля с синей иконкой.
                     Поверхность даёт токен --sidebar-accent, форму от
                     полотна отделяет мягкая тень: обводка поверх неё
                     читалась вторым контуром и утяжеляла пункт.
                     На наведении — та же белая подложка, но не в
                     полную силу, чтобы выбранный пункт оставался
                     заметно плотнее соседей -->
                <SidebarMenuButton
                    as-child
                    :is-active="isCurrentUrl(item.href)"
                    :tooltip="item.title"
                    class="hover:bg-sidebar-accent/90 data-[active=true]:[&>svg]:text-accent-foreground h-auto gap-[11px] rounded-[10px] px-3 py-[11px] text-base group-data-[collapsible=icon]:size-10! group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:p-0! data-[active=true]:font-semibold data-[active=true]:shadow-[0_1px_2px_rgba(21,22,26,.06)] group-data-[collapsible=icon]:[&>span]:hidden [&>svg]:size-[18px]"
                >
                    <Link :href="item.href" @click="close">
                        <component :is="item.icon" />
                        <span>{{ item.title }}</span>
                    </Link>
                </SidebarMenuButton>
                <!-- Пункт выше обычного, поэтому число — по центру его высоты -->
                <SidebarMenuBadge
                    v-if="item.badge"
                    class="top-1/2 right-2 -translate-y-1/2 rounded-full bg-red-500 text-white peer-hover/menu-button:text-white peer-data-[active=true]/menu-button:text-white"
                >
                    {{ item.badge > 99 ? '99+' : item.badge }}
                </SidebarMenuBadge>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
