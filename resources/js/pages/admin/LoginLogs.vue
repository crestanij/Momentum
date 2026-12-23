<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import AdminLayout from '@/layouts/admin/Layout.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import LoginLogController from '@actions/App/Http/Controllers/Admin/LoginLogController';
import { index as adminLoginLogsIndex } from '@routes/admin/login-logs/index';
import { index as adminUsersIndex } from '@routes/admin/users/index';
import { Head, Link, router } from '@inertiajs/vue3';
import { CheckCircle2, Globe, KeyRound, Search, ShieldAlert, Trash2, XCircle } from '@lucide/vue';
import { ref } from 'vue';

interface LoginAttemptRow {
    id: number;
    email: string;
    status: 'success' | 'failed' | 'throttled';
    auth_method: 'password' | 'cloudflare_access';
    failure_reason: string | null;
    ip_address: string | null;
    user_agent: string | null;
    device_summary: string;
    attempted_at: string | null;
    user: {
        id: number;
        name: string;
        email: string;
        is_admin: boolean;
    } | null;
}

const props = defineProps<{
    attempts: {
        data: LoginAttemptRow[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        status: 'all' | 'success' | 'failed' | 'throttled';
        search: string;
    };
    summary: {
        total_attempts: number;
        success_30d: number;
        failed_30d: number;
        unique_ips_30d: number;
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin', href: adminUsersIndex.url() },
    { title: 'Login Logs', href: adminLoginLogsIndex.url() },
];

const searchInput = ref(props.filters.search);
const clearOpen = ref(false);
const clearing = ref(false);

function applyFilters(nextStatus?: string) {
    router.get(
        adminLoginLogsIndex.url(),
        {
            status: nextStatus ?? props.filters.status,
            search: searchInput.value.trim() || undefined,
        },
        { preserveScroll: true, preserveState: true },
    );
}

function confirmClearLogs() {
    clearing.value = true;
    router.delete(LoginLogController.clear.url(), {
        preserveScroll: true,
        onSuccess: () => {
            clearOpen.value = false;
        },
        onFinish: () => {
            clearing.value = false;
        },
    });
}

function formatDateTime(iso: string | null): string {
    if (!iso) return '—';
    try {
        return new Date(iso).toLocaleString(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });
    } catch {
        return iso;
    }
}

function failureReasonLabel(reason: string | null): string {
    switch (reason) {
        case 'invalid_credentials':
            return 'Invalid credentials';
        case 'rate_limited':
            return 'Rate limited';
        case 'invite_only_unregistered':
            return 'Blocked (invite-only)';
        default:
            return reason ?? '';
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Admin · Login Logs" />

        <AdminLayout>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Login Attempts</h1>
                    <p class="text-sm text-muted-foreground">
                        Audit trail of all successful, failed, and rate-limited sign-in attempts.
                    </p>
                </div>

                <Button
                    variant="destructive"
                    class="min-h-11"
                    :disabled="summary.total_attempts === 0"
                    @click="clearOpen = true"
                >
                    <Trash2 class="mr-2 size-4" />
                    Clear Logs
                </Button>
            </div>

            <!-- Summary KPIs -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="flex items-center gap-1.5 text-xs">
                            <KeyRound class="size-3.5 text-muted-foreground" />
                            Total Logged
                        </CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.total_attempts }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="flex items-center gap-1.5 text-xs">
                            <CheckCircle2 class="size-3.5 text-emerald-500" />
                            Successful (30d)
                        </CardDescription>
                        <CardTitle class="text-2xl tabular-nums text-emerald-600 dark:text-emerald-400">
                            {{ summary.success_30d }}
                        </CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="flex items-center gap-1.5 text-xs">
                            <ShieldAlert class="size-3.5 text-rose-500" />
                            Failed / Throttled (30d)
                        </CardDescription>
                        <CardTitle class="text-2xl tabular-nums text-rose-600 dark:text-rose-400">
                            {{ summary.failed_30d }}
                        </CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="flex items-center gap-1.5 text-xs">
                            <Globe class="size-3.5 text-sky-500" />
                            Unique IPs (30d)
                        </CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.unique_ips_30d }}</CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <!-- Filters & Table -->
            <Card>
                <CardHeader class="gap-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <Button
                                v-for="opt in [
                                    { value: 'all', label: 'All' },
                                    { value: 'success', label: 'Success' },
                                    { value: 'failed', label: 'Failed' },
                                    { value: 'throttled', label: 'Rate Limited' },
                                ]"
                                :key="opt.value"
                                size="sm"
                                :variant="filters.status === opt.value ? 'default' : 'outline'"
                                class="min-h-9 text-xs"
                                @click="applyFilters(opt.value)"
                            >
                                {{ opt.label }}
                            </Button>
                        </div>

                        <form class="flex items-center gap-2" @submit.prevent="applyFilters()">
                            <div class="relative">
                                <Search class="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    v-model="searchInput"
                                    placeholder="Search email or IP..."
                                    class="h-10 w-56 pl-8"
                                />
                            </div>
                            <Button type="submit" variant="outline" size="sm" class="min-h-10">Filter</Button>
                        </form>
                    </div>
                </CardHeader>

                <CardContent>
                    <div v-if="attempts.data.length === 0" class="rounded-lg border border-dashed border-border p-8 text-center text-sm text-muted-foreground">
                        No login attempts recorded for this filter.
                    </div>

                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="border-b border-border text-xs uppercase tracking-wider text-muted-foreground">
                                <tr>
                                    <th class="py-2.5 pr-4">Time</th>
                                    <th class="py-2.5 pr-4">Email &amp; Account</th>
                                    <th class="py-2.5 pr-4">Outcome</th>
                                    <th class="py-2.5 pr-4">Method</th>
                                    <th class="py-2.5 pr-4">IP Address</th>
                                    <th class="py-2.5">Device / Browser</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border/60">
                                <tr v-for="row in attempts.data" :key="row.id" class="align-top">
                                    <td class="py-3 pr-4 whitespace-nowrap text-xs text-muted-foreground tabular-nums">
                                        {{ formatDateTime(row.attempted_at) }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <div class="font-medium">{{ row.email }}</div>
                                        <div v-if="row.user" class="text-xs text-muted-foreground">
                                            {{ row.user.name }}
                                            <span v-if="row.user.is_admin" class="ml-1 text-emerald-600 dark:text-emerald-400">· Admin</span>
                                        </div>
                                        <div v-else class="text-xs text-muted-foreground/75">Unmatched account</div>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <Badge
                                            v-if="row.status === 'success'"
                                            class="bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                                        >
                                            <CheckCircle2 class="mr-1 size-3" />
                                            Success
                                        </Badge>
                                        <Badge
                                            v-else-if="row.status === 'throttled'"
                                            class="bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                        >
                                            <ShieldAlert class="mr-1 size-3" />
                                            Rate Limited
                                        </Badge>
                                        <Badge v-else class="bg-rose-500/15 text-rose-700 dark:text-rose-300">
                                            <XCircle class="mr-1 size-3" />
                                            Failed
                                        </Badge>
                                        <div v-if="row.failure_reason" class="mt-1 text-xs text-muted-foreground">
                                            {{ failureReasonLabel(row.failure_reason) }}
                                        </div>
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap text-xs">
                                        <Badge variant="outline">
                                            {{ row.auth_method === 'cloudflare_access' ? 'Cloudflare Access' : 'Password' }}
                                        </Badge>
                                    </td>
                                    <td class="py-3 pr-4 whitespace-nowrap font-mono text-xs">
                                        {{ row.ip_address ?? '—' }}
                                    </td>
                                    <td class="py-3 text-xs">
                                        <span :title="row.user_agent ?? undefined" class="cursor-help">
                                            {{ row.device_summary }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="attempts.last_page > 1"
                        class="mt-4 flex items-center justify-between border-t border-border/60 pt-4 text-xs text-muted-foreground"
                    >
                        <span>Page {{ attempts.current_page }} of {{ attempts.last_page }} ({{ attempts.total }} total)</span>
                        <div class="flex items-center gap-2">
                            <Button v-if="attempts.prev_page_url" as-child variant="outline" size="sm">
                                <Link :href="attempts.prev_page_url" preserve-scroll>Previous</Link>
                            </Button>
                            <Button v-if="attempts.next_page_url" as-child variant="outline" size="sm">
                                <Link :href="attempts.next_page_url" preserve-scroll>Next</Link>
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Clear Logs Confirmation Dialog -->
            <Dialog :open="clearOpen" @update:open="clearOpen = $event">
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Clear all login logs?</DialogTitle>
                        <DialogDescription>
                            This will permanently delete all {{ summary.total_attempts }} recorded login attempt
                            {{ summary.total_attempts === 1 ? 'entry' : 'entries' }}. This action cannot be undone.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button type="button" variant="secondary" @click="clearOpen = false">Cancel</Button>
                        <Button type="button" variant="destructive" :disabled="clearing" @click="confirmClearLogs">
                            {{ clearing ? 'Clearing...' : 'Clear All Logs' }}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AdminLayout>
    </AppLayout>
</template>
