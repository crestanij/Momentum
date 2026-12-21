<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItemType, SharedData } from '@/types';
import { today } from '@routes/index';
import { index as exercisesIndex } from '@routes/exercises/index';
import { index as historyIndex } from '@routes/history/index';
import { index as insightsIndex } from '@routes/insights/index';
import { index as programsIndex } from '@routes/programs/index';
import { index as statsIndex } from '@routes/stats/index';
import { Link, usePage } from '@inertiajs/vue3';
import { BarChart3, CalendarClock, CheckCircle2, Dumbbell, History, Lightbulb, Sparkles } from '@lucide/vue';
import { computed } from 'vue';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const { isConceptA } = useAppearance();
const page = usePage<SharedData>();
const flashStatus = computed(() => page.props.flash?.status);

const mobileNav = [
    { title: 'Today', href: today.url(), icon: Sparkles },
    { title: 'Plan', href: programsIndex.url(), icon: CalendarClock },
    { title: 'Stats', href: statsIndex.url(), icon: BarChart3 },
    { title: 'History', href: historyIndex.url(), icon: History },
    { title: 'Insights', href: insightsIndex.url(), icon: Lightbulb },
    { title: 'Library', href: exercisesIndex.url(), icon: Dumbbell },
];

const isCurrent = (href: string) => {
    if (href === '/' || href === '/today') {
        return page.url === '/' || page.url.startsWith('/today');
    }
    return page.url.startsWith(href);
};
</script>

<template>
    <AppShell variant="sidebar">
        <AppSidebar />
        <AppContent variant="sidebar" class="relative min-h-dvh pb-24 md:pb-8">
            <div
                v-if="isConceptA"
                aria-hidden="true"
                class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-[radial-gradient(ellipse_65%_70%_at_80%_-10%,rgba(16,185,129,0.09),transparent_70%)] dark:bg-[radial-gradient(ellipse_65%_70%_at_80%_-10%,rgba(16,185,129,0.13),transparent_70%)]"
            />
            <AppSidebarHeader :breadcrumbs="breadcrumbs" />

            <div
                v-if="flashStatus"
                class="relative z-10 mx-4 mt-3 flex items-center gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-3.5 py-2.5 text-sm font-medium text-emerald-700 dark:text-emerald-300 md:mx-6"
            >
                <CheckCircle2 class="size-4 shrink-0" />
                <span>{{ flashStatus }}</span>
            </div>

            <div class="relative z-10 flex flex-1 flex-col">
                <slot />
            </div>
        </AppContent>

        <!-- Android / Mobile thumb-friendly bottom navigation -->
        <nav
            aria-label="Mobile Navigation"
            class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-background/95 backdrop-blur-md md:hidden pb-[env(safe-area-inset-bottom)]"
            :class="isConceptA ? 'bg-background/88 backdrop-blur-xl' : ''"
        >
            <div class="grid grid-cols-6 gap-0.5 px-1 py-1">
                <Link
                    v-for="item in mobileNav"
                    :key="item.title"
                    :href="item.href"
                    class="flex min-h-11 min-w-11 flex-col items-center justify-center gap-0.5 rounded-lg px-1 py-1.5 text-[10px] font-medium transition-colors"
                    :class="
                        isCurrent(item.href)
                            ? 'bg-emerald-500/12 text-emerald-600 dark:text-emerald-400'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    <span class="truncate">{{ item.title }}</span>
                    <span
                        v-if="isConceptA && isCurrent(item.href)"
                        class="mt-0.5 h-1 w-1 rounded-full bg-emerald-500"
                    />
                </Link>
            </div>
        </nav>
    </AppShell>
</template>
