<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { today } from '@routes/index';
import { index as insightsIndex } from '@routes/insights/index';
import { index as statsIndex } from '@routes/stats/index';
import { Head, Link } from '@inertiajs/vue3';
import { AlertTriangle, BarChart3, Dumbbell, Flame, Lightbulb, Scale, Sparkles, TrendingUp, Trophy } from '@lucide/vue';

interface InsightCard {
    id: string;
    category: 'imbalance_volume' | 'imbalance_strength' | 'monthly_comparison' | 'pb_readiness' | 'progression' | 'neglected';
    severity: 'positive' | 'info' | 'warning';
    title: string;
    detail: string;
    exercise_id?: number;
}

defineProps<{
    summary: {
        total_sets_30d: number;
        pbs_30d: number;
        active_days_30d: number;
        program_adherence_14d: number | null;
    };
    insights: InsightCard[];
}>();

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Insights', href: insightsIndex.url() }];

function categoryLabel(cat: InsightCard['category']): string {
    switch (cat) {
        case 'imbalance_volume':
            return 'L/R Balance - Volume';
        case 'imbalance_strength':
            return 'L/R Balance - Strength';
        case 'monthly_comparison':
            return 'Monthly Comparison';
        case 'pb_readiness':
            return 'PB Radar';
        case 'progression':
            return 'Progression';
        case 'neglected':
            return 'Library Check';
    }
}

function categoryIcon(cat: InsightCard['category']) {
    switch (cat) {
        case 'imbalance_volume':
            return Scale;
        case 'imbalance_strength':
            return Dumbbell;
        case 'monthly_comparison':
            return TrendingUp;
        case 'pb_readiness':
            return Trophy;
        case 'progression':
            return Flame;
        case 'neglected':
            return AlertTriangle;
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Training Insights" />

        <div class="mx-auto flex w-full max-w-5xl flex-col gap-5 p-4 md:p-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">Training Insights</h1>
                <p class="text-sm text-muted-foreground">
                    Live analysis of unilateral volume &amp; strength balance, monthly comparison, PB readiness, and programme progression.
                </p>
            </div>

            <!-- 30-Day Summary KPIs -->
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Sets Logged (30d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.total_sets_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Personal Bests (30d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums text-amber-600 dark:text-amber-400">{{ summary.pbs_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Active Days (30d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">{{ summary.active_days_30d }}</CardTitle>
                    </CardHeader>
                </Card>
                <Card>
                    <CardHeader class="pb-1">
                        <CardDescription class="text-xs">Programme Adherence (14d)</CardDescription>
                        <CardTitle class="text-2xl tabular-nums">
                            {{ summary.program_adherence_14d !== null ? `${summary.program_adherence_14d}%` : '—' }}
                        </CardTitle>
                    </CardHeader>
                </Card>
            </div>

            <!-- Insights Feed -->
            <div v-if="insights.length === 0" class="rounded-xl border border-dashed border-border p-10 text-center">
                <Lightbulb class="mx-auto size-10 text-muted-foreground/60" />
                <h2 class="mt-3 text-base font-semibold">Keep logging to unlock insights</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    As you log sets across days and sides, Momentum will highlight Left/Right volume &amp; strength balance, monthly comparison, and PB readiness here.
                </p>
                <Button as-child class="mt-4 min-h-11">
                    <Link :href="today.url()">
                        <Sparkles class="mr-2 size-4" />
                        Go to Today
                    </Link>
                </Button>
            </div>

            <div v-else class="grid gap-3 md:grid-cols-2">
                <Card
                    v-for="item in insights"
                    :key="item.id"
                    :class="
                        item.severity === 'warning'
                            ? 'border-amber-500/50 bg-amber-500/5'
                            : item.severity === 'positive'
                              ? 'border-emerald-500/40 bg-emerald-500/5'
                              : ''
                    "
                >
                    <CardHeader class="pb-2">
                        <div class="flex items-center justify-between gap-2">
                            <Badge
                                :variant="item.severity === 'info' ? 'secondary' : 'default'"
                                :class="
                                    item.severity === 'warning'
                                        ? 'bg-amber-500 text-neutral-950'
                                        : item.severity === 'positive'
                                          ? 'bg-emerald-600 text-white'
                                          : ''
                                "
                            >
                                <component :is="categoryIcon(item.category)" class="mr-1 size-3" />
                                {{ categoryLabel(item.category) }}
                            </Badge>
                        </div>
                        <CardTitle class="mt-2 text-base">{{ item.title }}</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p class="text-sm text-muted-foreground">{{ item.detail }}</p>
                        <Button v-if="item.exercise_id" variant="outline" size="sm" as-child class="min-h-10">
                            <Link :href="statsIndex.url({ query: { exercise_id: item.exercise_id } })">
                                <BarChart3 class="mr-1.5 size-3.5" />
                                Inspect in Stats
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    </AppLayout>
</template>
