<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';

import AppearanceTabs from '@/components/AppearanceTabs.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { BACKGROUND_THEMES, useAppearance } from '@/composables/useAppearance';
import type { BreadcrumbItem } from '@/types';
import { appearance } from '@routes/index';

import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: appearance.url(),
    },
];

const { backgroundTheme, updateBackgroundTheme } = useAppearance();
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <SettingsLayout wide>
            <div class="space-y-8">
                <div class="space-y-4">
                    <HeadingSmall title="Color mode" description="Choose Light, Dark, or follow your device's system setting" />
                    <AppearanceTabs />
                </div>

                <div class="space-y-4">
                    <HeadingSmall
                        title="Background theme"
                        description="Apply ambient background artwork across all Momentum pages (previews adapt to your active Light/Dark mode)"
                    />

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <button
                            v-for="item in BACKGROUND_THEMES"
                            :key="item.value"
                            type="button"
                            class="group relative flex flex-col overflow-hidden rounded-xl border bg-card/85 text-left transition-all"
                            :class="
                                backgroundTheme === item.value
                                    ? 'border-emerald-500 ring-2 ring-emerald-500/30'
                                    : 'border-border hover:border-foreground/30'
                            "
                            @click="updateBackgroundTheme(item.value)"
                        >
                            <div class="relative h-20 w-full overflow-hidden border-b border-border/60 bg-background">
                                <div
                                    v-if="item.value !== 'none'"
                                    class="absolute inset-0"
                                    :class="`momentum-theme-${item.value}`"
                                />
                                <svg
                                    v-if="item.value === 'terracotta_sun'"
                                    class="absolute inset-0 h-full w-full opacity-35"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 600 320"
                                    preserveAspectRatio="xMidYMid slice"
                                >
                                    <path d="M-20,275 Q180,205 340,255 T620,215 L620,340 L-20,340 Z" fill="rgba(234,88,12,0.14)" />
                                    <path d="M-20,300 Q220,245 410,285 T620,255 L620,340 L-20,340 Z" fill="rgba(217,119,6,0.14)" />
                                    <circle cx="510" cy="68" r="46" fill="none" stroke="rgba(234,88,12,0.28)" stroke-width="1.5" />
                                </svg>
                                <span
                                    v-if="backgroundTheme === item.value"
                                    class="absolute top-2 right-2 z-10 inline-flex size-6 items-center justify-center rounded-full bg-emerald-500 text-neutral-950 shadow"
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
