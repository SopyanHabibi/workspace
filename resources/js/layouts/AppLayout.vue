<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const isNavigating = ref(false);

const unsubStart = router.on('start', (event) => {
    const targetUrl = event.detail.visit.url;
    if (targetUrl.pathname === window.location.pathname && targetUrl.hash) {
        return;
    }
    isNavigating.value = true;
});

const unsubFinish = router.on('finish', () => {
    isNavigating.value = false;
});

const unsubError = router.on('error', () => {
    isNavigating.value = false;
});

onBeforeUnmount(() => {
    unsubStart();
    unsubFinish();
    unsubError();
});
</script>

<template>
    <div
        v-if="isNavigating"
        class="fixed inset-x-0 top-0 z-[70] h-0.5 overflow-hidden bg-[#0F1F42]/30"
    >
        <div class="skeleton-shimmer h-full w-full" />
    </div>

    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>
</template>
