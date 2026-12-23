<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem, useSidebar } from '@/components/ui/sidebar';
import type { NavItem, SharedData } from '@/types';
import { today } from '@routes/index';
import { index as adminLegacyImportIndex } from '@routes/admin/legacy-import/index';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { index as exercisesIndex } from '@routes/exercises/index';
import { index as historyIndex } from '@routes/history/index';
import { index as insightsIndex } from '@routes/insights/index';
import { index as programsIndex } from '@routes/programs/index';
import { index as statsIndex } from '@routes/stats/index';
import { Link, usePage } from '@inertiajs/vue3';
import { BarChart3, CalendarClock, Dumbbell, FileSpreadsheet, History, Lightbulb, ShieldCheck, Sparkles } from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const isAdmin = computed(() => Boolean(page.props.auth?.user?.is_admin));
const { isMobile, setOpenMobile } = useSidebar();

const closeMobileNav = () => {
    if (isMobile.value) {
        setOpenMobile(false);
    }
};

const adminNavItems: NavItem[] = [
    {
        title: 'Users',
        href: adminUsersIndex.url(),
        icon: ShieldCheck,
    },
    {
        title: 'Legacy Import',
        href: adminLegacyImportIndex.url(),
        icon: FileSpreadsheet,
    },
];

const mainNavItems: NavItem[] = [
    {
        title: 'Today',
        href: today.url(),
        icon: Sparkles,
    },
    {
        title: 'Programmes',
        href: programsIndex.url(),
        icon: CalendarClock,
    },
    {
        title: 'Exercises',
        href: exercisesIndex.url(),
        icon: Dumbbell,
    },
    {
        title: 'Stats',
        href: statsIndex.url(),
        icon: BarChart3,
    },
    {
        title: 'History',
        href: historyIndex.url(),
        icon: History,
    },
    {
        title: 'Insights',
        href: insightsIndex.url(),
        icon: Lightbulb,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="today.url()" @click="closeMobileNav">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
            <NavMain v-if="isAdmin" :items="adminNavItems" label="Admin" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
