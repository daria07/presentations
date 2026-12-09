<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import SupportChat from '@/components/SupportChat.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

/* Чат — для зарегистрированных: гостю писать в него рано */
const page = usePage();
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <!-- Снизу место под плавающую кнопку чата, чтобы она не закрывала
             низ страницы (пагинацию, последние кнопки) -->
        <AppContent
            variant="sidebar"
            :class="
                page.props.auth?.isGuest
                    ? 'min-w-0 overflow-x-clip'
                    : 'min-w-0 overflow-x-clip pb-24'
            "
        >
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />
            <slot />
        </AppContent>
        <Toaster />
        <SupportChat v-if="!page.props.auth?.isGuest" />
    </AppShell>
</template>
