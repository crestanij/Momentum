<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';

import AppearanceTabs from '@/components/AppearanceTabs.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { BACKGROUND_THEMES, useAppearance } from '@/composables/useAppearance';
import type { BackgroundTheme, BreadcrumbItem } from '@/types';

import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: '/settings/appearance',
    },
];

const { backgroundTheme, updateBackgroundTheme } = useAppearance();

function previewBackgroundClass(value: BackgroundTheme): string {
    switch (value) {
        case 'emerald_aura':
            return 'bg-neutral-950 bg-[radial-gradient(circle_at_50%_45%,rgba(16,185,129,0.42),transparent_68%)]';
        case 'midnight_aurora':
            return 'bg-neutral-950 bg-[radial-gradient(circle_at_20%_25%,rgba(16,185,129,0.38),transparent_55%),radial-gradient(circle_at_85%_70%,rgba(99,102,241,0.42),transparent_55%),radial-gradient(circle_at_50%_95%,rgba(6,182,212,0.28),transparent_50%)]';
        case 'none':
        default:
            return 'bg-muted/80';
    }
}
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <SettingsLayout>
            <div class="space-y-8">
                <div class="space-y-4">
                    <HeadingSmall title="Color mode" description="Choose Light, Dark, or follow your device's system setting" />
                    <AppearanceTabs />
                </div>

                <div class="space-y-4">
                    <HeadingSmall
                        title="Background theme"
                        description="Apply ambient background artwork across all Momentum pages"
                    />

                    <div class="grid gap-3 sm:grid-cols-3">
                        <button
                            v-for="item in BACKGROUND_THEMES"
                            :key="item.value"
                            type="button"
                            class="group relative flex flex-col overflow-hidden rounded-xl border text-left transition-all"
                            :class="
                                backgroundTheme === item.value
                                    ? 'border-emerald-500 ring-2 ring-emerald-500/30'
                                    : 'border-border hover:border-foreground/30'
                            "
                            @click="updateBackgroundTheme(item.value)"
                        >
                            <div class="relative h-20 w-full border-b border-border/60" :class="previewBackgroundClass(item.value)">
                                <span
                                    v-if="backgroundTheme === item.value"
                                    class="absolute top-2 right-2 inline-flex size-6 items-center justify-center rounded-full bg-emerald-500 text-neutral-950 shadow"
                                >
                                    <Check class="size-3.5" />
                                </span>
                            </div>
                            <div class="p-3">
                                <div class="text-sm font-semibold">{{ item.label }}</div>
                                <p class="mt-0.5 text-xs text-muted-foreground">{{ item.description }}</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
