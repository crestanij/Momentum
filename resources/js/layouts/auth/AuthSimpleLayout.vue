<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { useAppearance } from '@/composables/useAppearance';
import { home } from '@routes/index';
import { Link } from '@inertiajs/vue3';
import { Layers, Moon, Sparkles, Sun } from '@lucide/vue';
import { computed } from 'vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const { appearance, artStyle, isConceptA, updateAppearance, updateArtStyle } = useAppearance();

const isDarkResolved = computed(() => {
    if (appearance.value === 'dark') return true;
    if (appearance.value === 'light') return false;
    if (typeof window !== 'undefined') {
        return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }
    return false;
});

function toggleColorMode() {
    updateAppearance(isDarkResolved.value ? 'light' : 'dark');
}

function toggleArtStyle() {
    updateArtStyle(isConceptA.value ? 'classic' : 'concept_a');
}
</script>

<template>
    <div
        class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden p-6 md:p-10"
        :class="isConceptA ? 'bg-neutral-50 dark:bg-neutral-950' : 'bg-background'"
    >
        <!-- Precision Kinetic Glass Artwork Backdrop (Concept A) -->
        <template v-if="isConceptA">
            <img
                src="/images/login-kinetic-glass.jpg"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-left md:object-center transition-opacity duration-500"
                :class="isDarkResolved ? 'opacity-85' : 'opacity-30'"
            />
            <div
                aria-hidden="true"
                class="pointer-events-none absolute inset-0 transition-colors duration-300"
                :class="
                    isDarkResolved
                        ? 'bg-gradient-to-br from-neutral-950/65 via-neutral-950/50 to-neutral-950/85'
                        : 'bg-gradient-to-br from-white/80 via-neutral-50/70 to-emerald-50/75 backdrop-blur-[2px]'
                "
            />
        </template>

        <!-- Discreet Guest Quick-Switch Controls (Color Mode & Artwork Style) -->
        <div class="fixed top-4 right-4 z-20 flex items-center gap-1.5">
            <button
                type="button"
                @click="toggleArtStyle"
                :title="isConceptA ? 'Switch to Classic artwork' : 'Switch to Concept A artwork'"
                class="inline-flex h-9 items-center gap-1.5 rounded-full border px-3 text-xs font-medium backdrop-blur-md transition-colors"
                :class="
                    isConceptA
                        ? 'border-emerald-500/30 bg-background/75 text-foreground hover:bg-background/90'
                        : 'border-border bg-card/85 text-muted-foreground hover:text-foreground'
                "
            >
                <Sparkles v-if="isConceptA" class="size-3.5 text-emerald-500" />
                <Layers v-else class="size-3.5" />
                <span>{{ isConceptA ? 'Concept A' : 'Classic' }}</span>
            </button>
            <button
                type="button"
                @click="toggleColorMode"
                :title="isDarkResolved ? 'Switch to Light mode' : 'Switch to Dark mode'"
                class="inline-flex size-9 items-center justify-center rounded-full border border-border bg-background/75 text-foreground backdrop-blur-md transition-colors hover:bg-background/95"
            >
                <Sun v-if="isDarkResolved" class="size-4 text-amber-400" />
                <Moon v-else class="size-4" />
            </button>
        </div>

        <!-- Centered Auth Card -->
        <div class="relative z-10 w-full max-w-sm">
            <div
                class="flex flex-col gap-7 transition-all duration-300"
                :class="
                    isConceptA
                        ? 'rounded-2xl border border-neutral-200/80 bg-white/88 p-6 shadow-[0_24px_70px_-16px_rgba(0,0,0,0.16)] backdrop-blur-xl sm:p-8 dark:border-white/12 dark:bg-neutral-950/78 dark:shadow-[0_24px_80px_-16px_rgba(16,185,129,0.22)]'
                        : ''
                "
            >
                <div class="flex flex-col items-center gap-4">
                    <Link :href="home.url()" class="flex flex-col items-center gap-2 font-medium">
                        <template v-if="isConceptA">
                            <AppLogo variant="concept_a" />
                        </template>
                        <template v-else>
                            <div class="mb-1 flex h-9 w-9 items-center justify-center rounded-md">
                                <AppLogoIcon variant="classic" class="size-9 fill-current text-[var(--foreground)] dark:text-white" />
                            </div>
                        </template>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-1.5 text-center">
                        <h1 class="text-xl font-semibold tracking-tight">{{ title }}</h1>
                        <p class="text-center text-sm text-muted-foreground">{{ description }}</p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
