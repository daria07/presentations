<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { ChevronsUpDown, UserPlus } from '@lucide/vue';
import { computed } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import UserInfo from '@/components/UserInfo.vue';
import UserMenuContent from '@/components/UserMenuContent.vue';

const page = usePage();

/*
   Во время выхода Inertia успевает перерисовать боковое меню уже с
   пустым auth.user — раскладка меняется не мгновенно. Поэтому здесь
   не просто computed, а защита: без пользователя блок не рисуется.
*/
const user = computed(() => page.props.auth?.user ?? null);

/* Гость пробует без регистрации: профиля у него нет, есть приглашение */
const isGuest = computed(() => Boolean(page.props.auth?.isGuest));
const { isMobile, state } = useSidebar();
</script>

<template>
    <SidebarMenu v-if="user && isGuest">
        <SidebarMenuItem>
            <SidebarMenuButton
                size="lg"
                as-child
                class="bg-foreground text-background hover:bg-foreground/90 hover:text-background"
            >
                <Link href="/register">
                    <UserPlus class="size-4" />
                    <span class="font-medium">Зарегистрироваться</span>
                </Link>
            </SidebarMenuButton>
        </SidebarMenuItem>
    </SidebarMenu>

    <SidebarMenu v-else-if="user">
        <SidebarMenuItem>
            <DropdownMenu>
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        data-test="sidebar-menu-button"
                    >
                        <UserInfo :user="user" />
                        <ChevronsUpDown class="ml-auto size-4" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    :side="
                        isMobile
                            ? 'bottom'
                            : state === 'collapsed'
                              ? 'left'
                              : 'bottom'
                    "
                    align="end"
                    :side-offset="4"
                >
                    <UserMenuContent :user="user" />
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>
    </SidebarMenu>
</template>
