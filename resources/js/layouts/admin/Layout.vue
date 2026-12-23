<script setup lang="ts">
import { index as adminAboutIndex } from '@routes/admin/about/index';
import { index as adminLegacyImportIndex } from '@routes/admin/legacy-import/index';
import { index as adminLoginLogsIndex } from '@routes/admin/login-logs/index';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { Link, usePage } from '@inertiajs/vue3';
import { FileSpreadsheet, Info, KeyRound, ShieldCheck, Users } from '@lucide/vue';
import { computed } from 'vue';

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);

const adminSections = [
    {
        title: 'Users',
        href: adminUsersIndex.url(),
        icon: Users,
    },
    {
        title: 'Login Logs',
        href: adminLoginLogsIndex.url(),
        icon: KeyRound,
    },
    {
        title: 'Legacy Import',
        href: adminLegacyImportIndex.url(),
        icon: FileSpreadsheet,
    },
    {
        title: 'About',
        href: adminAboutIndex.url(),
        icon: Info,
    },
];

function isSectionActive(href: string): boolean {
    return currentPath.value === href || currentPath.value.startsWith(`${href}/`);
}
</script>

<template>
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
        <!-- Unified Admin Sub-Navigation -->
        <div class="flex flex-col gap-3 border-b border-border/70 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-2.5">
                <div class="flex size-9 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600 dark:text-emerald-400">
                    <ShieldCheck class="size-5" />
                </div>
                <div>
                    <p class="text-sm font-semibold leading-tight">Admin Area</p>
                    <p class="text-xs text-muted-foreground">System management, audit logs, imports, and release info</p>
                </div>
            </div>

            <nav aria-label="Admin sections" class="flex flex-wrap items-center gap-1.5">
                <Link
                    v-for="item in adminSections"
                    :key="item.href"
                    :href="item.href"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        isSectionActive(item.href)
                            ? 'border-emerald-500/40 bg-emerald-500/12 text-emerald-700 dark:text-emerald-300'
                            : 'border-transparent text-muted-foreground hover:border-border hover:bg-muted/60 hover:text-foreground'
                    "
                >
                    <component :is="item.icon" class="size-4" />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
        </div>

        <slot />
    </div>
</template>
