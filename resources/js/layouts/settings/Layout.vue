<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: editProfile(),
    },
    {
        title: 'Security',
        href: editSecurity(),
    },
    {
        title: 'Appearance',
        href: editAppearance(),
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="min-h-screen bg-[#FBF8F1] px-4 py-6 text-[#111D35] sm:px-6 sm:py-8">
        <div class="mx-auto max-w-6xl space-y-6">
            <div class="border-b border-slate-200/80 pb-4">
                <div class="mb-1.5 flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.18em] text-[#B88B28]">
                    <span class="h-[1px] w-5 bg-[#B88B28]"></span>
                    Preferensi Akun
                </div>
                <Heading
                    title="Settings"
                    description="Manage your profile and account settings"
                    class="[&_h2]:font-serif [&_h2]:text-2xl [&_h2]:font-semibold [&_h2]:text-[#0F1F42] [&_p]:text-slate-500"
                />
            </div>

            <div class="flex flex-col gap-6 lg:flex-row lg:items-start lg:gap-10">
                <aside class="w-full shrink-0 lg:w-52">
                    <nav
                        class="flex flex-row gap-1.5 overflow-x-auto rounded-xl border border-slate-200/80 bg-white p-1.5 shadow-sm lg:flex-col"
                        aria-label="Settings"
                    >
                        <Button
                            v-for="item in sidebarNavItems"
                            :key="toUrl(item.href)"
                            variant="ghost"
                            :class="[
                                'h-10 w-auto shrink-0 justify-start gap-2.5 rounded-lg px-3.5 text-sm font-medium transition-all lg:w-full',
                                isCurrentOrParentUrl(item.href)
                                    ? 'bg-[#0F1F42] text-[#D4A843] shadow-xs hover:bg-[#162B5A] hover:text-[#E0B756]'
                                    : 'text-slate-600 hover:bg-[#FBF8F1] hover:text-[#0F1F42]',
                            ]"
                            as-child
                        >
                            <Link :href="item.href">
                                <component
                                    :is="item.icon"
                                    v-if="item.icon"
                                    class="h-4 w-4 shrink-0"
                                />
                                {{ item.title }}
                            </Link>
                        </Button>
                    </nav>
                </aside>

                <Separator class="bg-slate-200/80 lg:hidden" />

                <div class="min-w-0 flex-1 pb-8">
                    <section class="max-w-2xl space-y-6">
                        <slot />
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>