<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, CheckCircle2, Clock } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import GlobalSearch from '@/components/GlobalSearch.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

withDefaults(
    defineProps<{ breadcrumbs?: BreadcrumbItem[] }>(),
    { breadcrumbs: () => [] },
);

interface NotifItem {
    id: number;
    title: string;
    project_name: string;
    due_at: string;
    is_overdue: boolean;
    is_today: boolean;
    is_tomorrow: boolean;
}

const page = usePage();
const notifications = computed(() => (page.props.notifications as NotifItem[]) ?? []);
const unreadCount = computed(() => notifications.value.length);

const showDropdown = ref(false);
const bellBtnRef = ref<HTMLElement | null>(null);
const dropdownStyle = ref<Record<string, string>>({});

function updatePosition() {
    if (!bellBtnRef.value) return;
    const rect = bellBtnRef.value.getBoundingClientRect();
    const width = 320; // w-80
    const right = Math.max(16, window.innerWidth - rect.right);
    const top = rect.bottom + 8;

    dropdownStyle.value = {
        top: `${top}px`,
        right: `${right}px`,
        width: `${Math.min(width, window.innerWidth - 32)}px`,
    };
}

function toggleDropdown() {
    if (!showDropdown.value) {
        updatePosition();
        showDropdown.value = true;
    } else {
        showDropdown.value = false;
    }
}

function handleKeydown(e: KeyboardEvent) {
    if (e.key === 'Escape') showDropdown.value = false;
}

function handleResizeOrScroll() {
    if (showDropdown.value) updatePosition();
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('resize', handleResizeOrScroll);
    window.addEventListener('scroll', handleResizeOrScroll, true);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
    window.removeEventListener('resize', handleResizeOrScroll);
    window.removeEventListener('scroll', handleResizeOrScroll, true);
});

function label(n: NotifItem): string {
    if (n.is_overdue) return 'Overdue';
    if (n.is_today) return 'Due today';
    if (n.is_tomorrow) return 'Due tomorrow';
    return 'Due soon';
}

function labelStyle(n: NotifItem): string {
    if (n.is_overdue) return 'text-rose-600';
    if (n.is_today) return 'text-amber-700';
    return 'text-[#9A721C]';
}
</script>

<template>
    <header
    data-no-transition
    data-no-motion
    class="ss-header-static sticky top-0 z-40 flex h-14 shrink-0 items-center justify-between gap-2 border-b border-white/10 bg-[#0B1730] px-6 text-[#FBF8F1] backdrop-blur-md md:px-4"
>
        <div class="flex items-center gap-2">
            <SidebarTrigger
                class="-ml-1 text-white"
            />
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <!-- Tengah: Global Search -->
        <div class="flex flex-1 justify-center px-4">
            <GlobalSearch />
        </div>

        <!-- Bell notification -->
        <div class="relative">
            <button
                ref="bellBtnRef"
                type="button"
                @click="toggleDropdown"
                class="relative flex h-9 w-9 items-center justify-center rounded-lg border border-transparent text-white transition-all hover:border-[#D4A843]/50 hover:bg-[#D4A843]/15 active:scale-95"
            >
                <Bell class="h-4 w-4" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </button>
        </div>
    </header>

    <!-- Overlay & Dropdown di-teleport ke body agar bebas dari stacking context header -->
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="showDropdown"
                class="fixed inset-0 z-[80]"
                @click="showDropdown = false"
            />
        </Transition>

        <Transition
            enter-active-class="transition duration-200 ease-[cubic-bezier(0.22,1,0.36,1)]"
            enter-from-class="opacity-0 -translate-y-2 scale-[0.97]"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-1.5 scale-[0.98]"
        >
            <div
                v-if="showDropdown"
                :style="dropdownStyle"
                class="fixed z-[90] overflow-hidden rounded-xl border border-slate-200/90 bg-white text-[#0F1F42] shadow-2xl shadow-[#0F1F42]/15"
            >
                <div class="flex items-center justify-between border-b border-slate-100 bg-[#FBF8F1]/70 px-4 py-3">
                    <h3 class="font-serif text-sm font-semibold text-[#0F1F42]">
                        Notifications
                    </h3>
                    <span class="rounded-full bg-[#D4A843]/15 px-2 py-0.5 text-[11px] font-semibold text-[#9A721C]">
                        {{ unreadCount }} pending
                    </span>
                </div>

                <div class="max-h-80 overflow-y-auto">
                    <p
                        v-if="notifications.length === 0"
                        class="px-4 py-6 text-center text-sm text-slate-500"
                    >
                        No pending deadlines. 🎉
                    </p>

                    <Link
                        v-for="n in notifications"
                        :key="n.id"
                        href="/tasks"
                        @click="showDropdown = false"
                        class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-b-0 hover:bg-[#FBF8F1]"
                    >
                        <div class="mt-0.5 shrink-0">
                            <Clock
                                v-if="!n.is_overdue"
                                class="h-4 w-4 text-[#B88B28]"
                            />
                            <CheckCircle2
                                v-else
                                class="h-4 w-4 text-rose-600"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-[#0F1F42]">
                                {{ n.title }}
                            </p>
                            <p class="truncate text-xs text-slate-500">
                                {{ n.project_name }}
                            </p>
                        </div>
                        <span class="shrink-0 text-xs font-semibold" :class="labelStyle(n)">
                            {{ label(n) }}
                        </span>
                    </Link>
                </div>

                <div class="border-t border-slate-100 bg-[#FBF8F1]/60 px-4 py-2.5">
                    <Link
                        href="/tasks"
                        @click="showDropdown = false"
                        class="block text-center text-xs font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42]"
                    >
                        View all tasks →
                    </Link>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.ss-header-static,
.ss-header-static * {
    animation: none !important;
    transition-property: background-color, border-color, color, fill, stroke, opacity !important;
}
</style>