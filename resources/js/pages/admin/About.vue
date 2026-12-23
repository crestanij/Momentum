<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { index as adminAboutIndex } from '@routes/admin/about/index';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { Head } from '@inertiajs/vue3';
import { Database, GitCommitHorizontal, Info, Lock, Server, ShieldCheck } from '@lucide/vue';

defineProps<{
    about: {
        app_name: string;
        version: string;
        build_sha: string | null;
        build_date: string | null;
        environment: string;
        php_version: string;
        laravel_version: string;
        sqlite_version: string | null;
        invite_only: boolean;
        cloudflare_access_enabled: boolean;
        counts: {
            users: number;
            exercises: number;
            programs: number;
            workout_logs: number;
        };
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminUsersIndex.url() },
    { title: 'About', href: adminAboutIndex.url() },
];

function formatBuildDate(iso: string | null): string {
    if (!iso) return 'Local / Dev build';
    try {
        return new Date(iso).toLocaleString();
    } catch {
        return iso;
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Admin · About" />

        <AdminLayout>
            <div>
                <h1 class="text-2xl font-bold tracking-tight">About {{ about.app_name }}</h1>
                <p class="text-sm text-muted-foreground">
                    Release version, build metadata, and runtime environment overview.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <!-- Release & Version Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Info class="size-4 text-emerald-500" />
                            Release Information
                        </CardTitle>
                        <CardDescription>Semantic version tracked in the repository</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="text-muted-foreground">Version</span>
                            <Badge class="bg-emerald-500/15 font-mono text-sm font-semibold text-emerald-700 dark:text-emerald-300">
                                v{{ about.version }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="flex items-center gap-1.5 text-muted-foreground">
                                <GitCommitHorizontal class="size-3.5" />
                                Build Commit
                            </span>
                            <span class="font-mono text-xs">{{ about.build_sha ?? 'dev' }}</span>
                        </div>
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="text-muted-foreground">Build Date</span>
                            <span class="text-xs">{{ formatBuildDate(about.build_date) }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Environment</span>
                            <Badge variant="outline" class="capitalize">{{ about.environment }}</Badge>
                        </div>
                    </CardContent>
                </Card>

                <!-- Security & Access Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <ShieldCheck class="size-4 text-sky-500" />
                            Access &amp; Security
                        </CardTitle>
                        <CardDescription>Current registration and edge authentication mode</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="flex items-center gap-1.5 text-muted-foreground">
                                <Lock class="size-3.5" />
                                Registration Mode
                            </span>
                            <Badge :variant="about.invite_only ? 'secondary' : 'outline'">
                                {{ about.invite_only ? 'Invite-Only' : 'Initial Setup Open' }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="text-muted-foreground">Cloudflare Access SSO</span>
                            <Badge :variant="about.cloudflare_access_enabled ? 'default' : 'outline'">
                                {{ about.cloudflare_access_enabled ? 'Enabled' : 'Disabled' }}
                            </Badge>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">Healthcheck</span>
                            <span class="font-mono text-xs text-emerald-600 dark:text-emerald-400">GET /up</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Runtime Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Server class="size-4 text-amber-500" />
                            Runtime Stack
                        </CardTitle>
                        <CardDescription>Backend engine and database versions</CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="text-muted-foreground">PHP</span>
                            <span class="font-mono text-xs">{{ about.php_version }}</span>
                        </div>
                        <div class="flex items-center justify-between border-b border-border/60 pb-2">
                            <span class="text-muted-foreground">Laravel</span>
                            <span class="font-mono text-xs">{{ about.laravel_version }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-muted-foreground">SQLite (WAL)</span>
                            <span class="font-mono text-xs">{{ about.sqlite_version ?? '—' }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Data Footprint Card -->
                <Card>
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Database class="size-4 text-purple-500" />
                            Instance Footprint
                        </CardTitle>
                        <CardDescription>Total records stored across all accounts</CardDescription>
                    </CardHeader>
                    <CardContent class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg border border-border/70 p-3">
                            <div class="text-xs text-muted-foreground">Users</div>
                            <div class="mt-0.5 text-xl font-bold tabular-nums">{{ about.counts.users }}</div>
                        </div>
                        <div class="rounded-lg border border-border/70 p-3">
                            <div class="text-xs text-muted-foreground">Exercises</div>
                            <div class="mt-0.5 text-xl font-bold tabular-nums">{{ about.counts.exercises }}</div>
                        </div>
                        <div class="rounded-lg border border-border/70 p-3">
                            <div class="text-xs text-muted-foreground">Programmes</div>
                            <div class="mt-0.5 text-xl font-bold tabular-nums">{{ about.counts.programs }}</div>
                        </div>
                        <div class="rounded-lg border border-border/70 p-3">
                            <div class="text-xs text-muted-foreground">Logged Sets</div>
                            <div class="mt-0.5 text-xl font-bold tabular-nums">{{ about.counts.workout_logs }}</div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AdminLayout>
    </AppLayout>
</template>
