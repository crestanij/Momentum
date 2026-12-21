<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Check, Layers, Sparkles } from '@lucide/vue';

import AppearanceTabs from '@/components/AppearanceTabs.vue';
import AppLogo from '@/components/AppLogo.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import { useAppearance } from '@/composables/useAppearance';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { ArtStyle, BreadcrumbItem } from '@/types';

const breadcrumbItems: BreadcrumbItem[] = [
    {
        title: 'Appearance settings',
        href: '/settings/appearance',
    },
];

const { artStyle, updateArtStyle } = useAppearance();

const styleOptions: Array<{
    value: ArtStyle;
    title: string;
    subtitle: string;
    highlights: string[];
}> = [
    {
        value: 'classic',
        title: 'Current (Classic)',
        subtitle: 'Original minimal identity and flat neutral surfaces.',
        highlights: ['Original monochrome M-arc icon', 'Plain centered login screen', 'Standard flat cards & timer'],
    },
    {
        value: 'concept_a',
        title: 'Concept A (Kinetic)',
        subtitle: 'Dual-ring emerald & amber identity with kinetic glass polish.',
        highlights: [
            'Concept A dual-ring M & wordmark',
            'Precision Kinetic Glass login backdrop',
            'Ambient radial glow & frosted timer dial',
        ],
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbItems">
        <Head title="Appearance settings" />

        <SettingsLayout>
            <div class="space-y-8">
                <div class="space-y-4">
                    <HeadingSmall title="Color mode" description="Choose between Light, Dark, or System color theme" />
                    <AppearanceTabs />
                </div>

                <div class="space-y-4 border-t border-border pt-6">
                    <HeadingSmall
                        title="Artwork &amp; visual style"
                        description="Switch between the original Momentum artwork and Concept A visual polish"
                    />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <button
                            v-for="option in styleOptions"
                            :key="option.value"
                            type="button"
                            @click="updateArtStyle(option.value)"
                            class="group relative flex flex-col items-start gap-3 rounded-xl border p-4 text-left transition-all"
                            :class="
                                artStyle === option.value
                                    ? 'border-emerald-500 bg-emerald-500/8 ring-1 ring-emerald-500/40'
                                    : 'border-border bg-card hover:border-foreground/25'
                            "
                        >
                            <!-- Mini Visual Preview -->
                            <div
                                class="relative flex h-24 w-full items-center justify-between overflow-hidden rounded-lg border border-border/70 px-3.5"
                                :class="
                                    option.value === 'concept_a'
                                        ? 'bg-neutral-950 text-white'
                                        : 'bg-background text-foreground'
                                "
                            >
                                <img
                                    v-if="option.value === 'concept_a'"
                                    src="/images/login-kinetic-glass.jpg"
                                    alt=""
                                    aria-hidden="true"
                                    class="pointer-events-none absolute inset-0 h-full w-full object-cover opacity-45"
                                />
                                <div
                                    v-if="option.value === 'concept_a'"
                                    aria-hidden="true"
                                    class="pointer-events-none absolute inset-0 bg-gradient-to-r from-neutral-950/90 via-neutral-950/60 to-transparent"
                                />
                                <div class="relative z-10">
                                    <AppLogo :variant="option.value" :compact="true" />
                                </div>
                                <span
                                    v-if="artStyle === option.value"
                                    class="relative z-10 inline-flex size-6 items-center justify-center rounded-full bg-emerald-500 text-neutral-950 shadow"
                                >
                                    <Check class="size-3.5 stroke-[2.75]" />
                                </span>
                            </div>

                            <div class="space-y-1">
                                <div class="flex items-center gap-1.5 font-semibold text-foreground">
                                    <Sparkles v-if="option.value === 'concept_a'" class="size-4 text-emerald-500" />
                                    <Layers v-else class="size-4 text-muted-foreground" />
                                    <span>{{ option.title }}</span>
                                </div>
                                <p class="text-xs text-muted-foreground">{{ option.subtitle }}</p>
                            </div>

                            <ul class="space-y-1 text-xs text-muted-foreground">
                                <li v-for="item in option.highlights" :key="item" class="flex items-center gap-1.5">
                                    <span
                                        class="inline-block size-1.5 rounded-full"
                                        :class="option.value === 'concept_a' ? 'bg-emerald-500' : 'bg-muted-foreground/60'"
                                    />
                                    <span>{{ item }}</span>
                                </li>
                            </ul>
                        </button>
                    </div>
                </div>
            </div>
        </SettingsLayout>
    </AppLayout>
</template>
