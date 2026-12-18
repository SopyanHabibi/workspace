<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Bell, CheckCircle2, Clock } from 'lucide-vue-next';
import { computed, ref } from 'vue';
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

function label(n: NotifItem): string {
    if (n.is_overdue) return 'Overdue';
    if (n.is_today) return 'Due today';
    if (n.is_tomorrow) return 'Due tomorrow';
    return 'Due soon';
}

function labelStyle(n: NotifItem): string {
    if (n.is_overdue) return 'text-red-600 dark:text-red-400';
    if (n.is_today) return 'text-orange-600 dark:text-orange-400';
    return 'text-[#9A721C] dark:text-[#D4A843]';
}
</script>

<template>
    <header
        class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-slate-200/80 bg-[#FBF8F1]/90 px-6 text-[#0F1F42] backdrop-blur-md transition-[width,height,colors] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4 dark:border-white/10 dark:bg-[#0F1F42]/95 dark:text-[#FBF8F1]"
    >
        <div class="flex items-center gap-2">
            <SidebarTrigger
                class="-ml-1 text-[#0F1F42] hover:bg-[#D4A843]/15 dark:text-[#FBF8F1] dark:hover:bg-white/10"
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
                @click="showDropdown = !showDropdown"
                class="relative flex h-8 w-8 items-center justify-center rounded-lg text-[#0F1F42] transition-colors hover:bg-[#D4A843]/15 dark:text-slate-200 dark:hover:bg-white/10"
            >
                <Bell class="h-4 w-4" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -right-0.5 -top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-red-600 text-[10px] font-bold text-white"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </button>

            <!-- Dropdown -->
            <div
                v-if="showDropdown"
                class="absolute right-0 top-10 z-50 w-80 rounded-xl border border-slate-200/90 bg-white text-[#0F1F42] shadow-xl shadow-[#0F1F42]/10 dark:border-white/10 dark:bg-[#142548] dark:text-[#FBF8F1]"
            >
                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-white/10">
                    <h3 class="text-sm font-semibold">Notifications</h3>
                    <span class="text-xs text-slate-500 dark:text-slate-400">
                        {{ unreadCount }} pending
                    </span>
                </div>

                <div class="max-h-80 overflow-y-auto">
                    <p
                        v-if="notifications.length === 0"
                        class="px-4 py-6 text-center text-sm text-slate-500 dark:text-slate-400"
                    >
                        No pending deadlines. 🎉
                    </p>

                    <Link
                        v-for="n in notifications"
                        :key="n.id"
                        :href="`/tasks`"
                        @click="showDropdown = false"
                        class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-b-0 hover:bg-[#FBF8F1] dark:border-white/10 dark:hover:bg-white/5"
                    >
                        <div class="mt-0.5 shrink-0">
                            <Clock
                                v-if="!n.is_overdue"
                                class="h-4 w-4 text-[#B88B28] dark:text-[#D4A843]"
                            />
                            <CheckCircle2
                                v-else
                                class="h-4 w-4 text-red-600 dark:text-red-400"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-[#0F1F42] dark:text-[#FBF8F1]">
                                {{ n.title }}
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ n.project_name }}
                            </p>
                        </div>
                        <span class="shrink-0 text-xs font-medium" :class="labelStyle(n)">
                            {{ label(n) }}
                        </span>
                    </Link>
                </div>

                <div class="border-t border-slate-100 px-4 py-2 dark:border-white/10">
                    <Link
                        href="/tasks"
                        @click="showDropdown = false"
                        class="block text-center text-xs font-semibold text-[#B88B28] transition-colors hover:text-[#0F1F42] dark:text-[#D4A843] dark:hover:text-white"
                    >
                        View all tasks →
                    </Link>
                </div>
            </div>

            <!-- Overlay untuk close dropdown -->
            <div
                v-if="showDropdown"
                class="fixed inset-0 z-40"
                @click="showDropdown = false"
            />
        </div>
    </header>
</template>