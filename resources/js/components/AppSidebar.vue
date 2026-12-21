<script setup lang="ts">
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { Link, router, usePage } from "@inertiajs/vue3";
import {
    CalendarDays,
    FileStack,
    FolderKanban,
    LayoutDashboard,
    ListTodo,
    NotebookPen,
    Settings,
    Inbox,
    LogOut,
} from "lucide-vue-next";
import { computed } from "vue";

const page = usePage();
interface SidebarUser {
    name: string;
    username: string | null;
    avatar_url: string;
}

const user = computed(() => {
    const auth = page.props.auth as unknown as { user?: SidebarUser };
    return auth?.user;
});
const currentPath = computed(() => page.url);

function isActive(href: string): boolean {
    if (href === "/dashboard") return currentPath.value === "/dashboard";
    return currentPath.value.startsWith(href);
}

const menuItems = [
    { title: "Dashboard", href: "/dashboard", icon: LayoutDashboard },
    { title: "Projects", href: "/projects", icon: FolderKanban },
    { title: "All Tasks", href: "/tasks", icon: ListTodo },
    { title: "Notes", href: "/notes", icon: NotebookPen },
    { title: "Calendar", href: "/calendar", icon: CalendarDays },
    { title: "Documents", href: "/documents", icon: FileStack },
    { title: "Work Inbox", href: "/inbox", icon: Inbox },
];
</script>

<template>
    <Sidebar
        collapsible="icon"
        class="border-r border-white/10 bg-[#0B1730] text-slate-200 [&_[data-sidebar=sidebar]]:bg-[#0B1730] [&_[data-sidebar=sidebar]]:text-slate-200"
    >
        <!-- SidebarHeader -->
        <SidebarHeader
            class="relative border-b border-white/10 bg-[#0B1730] px-4 py-3 group-data-[collapsible=icon]:px-2 group-data-[collapsible=icon]:py-3"
        >
            <Link
                href="/dashboard"
                class="group flex w-full items-center gap-2.5 group-data-[collapsible=icon]:justify-center"
            >
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md border border-[#D4A843]/70 bg-[#142548] font-serif text-sm font-bold text-[#D4A843] transition-transform duration-300 group-hover:scale-105"
                >
                    S
                </div>
                <span
                    class="text-base font-semibold tracking-tight text-white group-data-[collapsible=icon]:hidden"
                >
                    StudySync
                </span>
            </Link>
        </SidebarHeader>

        <SidebarContent class="bg-[#0B1730] px-2 py-2">
            <SidebarGroup>
                <SidebarGroupLabel
                    class="px-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#D4A843]/80 group-data-[collapsible=icon]:hidden"
                >
                    Workspace
                </SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <div
                            class="flex items-center gap-2.5 rounded-md border border-white/10 bg-[#0F1F42]/80 px-2.5 py-2 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:border-transparent group-data-[collapsible=icon]:bg-transparent group-data-[collapsible=icon]:px-1"
                        >
                            <img
                                v-if="user?.avatar_url"
                                :src="user.avatar_url"
                                :alt="user?.name ?? 'User'"
                                class="h-6 w-6 shrink-0 rounded-full border border-[#D4A843]/50 object-cover"
                            />
                            <div
                                v-else
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-[#D4A843]/50 bg-[#142548] text-[11px] font-semibold text-[#D4A843]"
                            >
                                {{
                                    (user?.name ?? "S").charAt(0).toUpperCase()
                                }}
                            </div>
                            <span
                                class="truncate text-sm text-slate-200 group-data-[collapsible=icon]:hidden"
                            >
                                {{ user?.name ?? "My Workspace" }}
                            </span>
                        </div>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup class="mt-2">
                <SidebarGroupLabel
                    class="px-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-[#D4A843]/80 group-data-[collapsible=icon]:hidden"
                >
                    Menu
                </SidebarGroupLabel>
                <SidebarMenu class="space-y-1">
                    <SidebarMenuItem v-for="item in menuItems" :key="item.href">
                        <Link
                            :href="item.href"
                            class="flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-all duration-200 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-2"
                            :class="
                                isActive(item.href)
                                    ? 'border border-[#D4A843]/35 bg-[#D4A843]/15 font-medium text-[#E0B756] shadow-sm'
                                    : 'border border-transparent text-slate-300 hover:bg-[#0F1F42] hover:text-white'
                            "
                        >
                            <component
                                :is="item.icon"
                                class="h-4 w-4 shrink-0"
                                :class="
                                    isActive(item.href)
                                        ? 'text-[#D4A843]'
                                        : 'text-slate-400'
                                "
                            />
                            <span
                                class="truncate group-data-[collapsible=icon]:hidden"
                            >
                                {{ item.title }}
                            </span>
                        </Link>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <!-- SidebarFooter -->
        <SidebarFooter
            class="border-t border-white/10 bg-[#0B1730] px-2 py-2.5"
        >
            <SidebarMenu>
                <SidebarMenuItem>
                    <Link
                        href="/settings"
                        class="flex w-full items-center gap-2.5 rounded-md px-2.5 py-2 text-sm transition-all duration-200 group-data-[collapsible=icon]:justify-center group-data-[collapsible=icon]:px-2"
                        :class="
                            isActive('/settings')
                                ? 'border border-[#D4A843]/35 bg-[#D4A843]/15 font-medium text-[#E0B756]'
                                : 'border border-transparent text-slate-300 hover:bg-[#0F1F42] hover:text-white'
                        "
                    >
                        <Settings
                            class="h-4 w-4 shrink-0"
                            :class="
                                isActive('/settings')
                                    ? 'text-[#D4A843]'
                                    : 'text-slate-400'
                            "
                        />
                        <span
                            class="truncate group-data-[collapsible=icon]:hidden"
                        >
                            Settings
                        </span>
                    </Link>
                </SidebarMenuItem>
                <SidebarMenuItem>
                    <Link
                        href="/logout"
                        method="post"
                        as="button"
                        @click="router.flushAll()"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-sm text-sidebar-foreground transition-colors text-slate-300 hover:bg-red-500/10 hover:text-red-400"
                    >
                        <LogOut class="h-4 w-4 shrink-0" />
                        <span class="group-data-[collapsible=icon]:hidden"
                            >Log out</span
                        >
                    </Link>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>
</template>
