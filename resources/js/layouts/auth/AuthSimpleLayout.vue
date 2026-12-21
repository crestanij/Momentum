<script setup lang="ts">
import AppLogo from '@/components/AppLogo.vue';
import { useAppearance } from '@/composables/useAppearance';
import { home } from '@routes/index';
import { Link } from '@inertiajs/vue3';

defineProps<{
    title?: string;
    description?: string;
}>();

useAppearance();
</script>

<template>
    <div class="relative flex min-h-svh flex-col items-center justify-center overflow-hidden bg-neutral-50 p-6 md:p-10 dark:bg-neutral-950">
        <!-- Precision Kinetic Glass Artwork Backdrop -->
        <img
            src="/images/login-kinetic-glass.jpg"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full select-none object-cover object-left opacity-30 transition-opacity duration-500 md:object-center dark:opacity-85"
        />
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-white/80 via-neutral-50/70 to-emerald-50/75 backdrop-blur-[2px] transition-colors duration-300 dark:from-neutral-950/65 dark:via-neutral-950/50 dark:to-neutral-950/85 dark:backdrop-blur-none"
        />

        <!-- Centered Auth Card -->
        <div class="relative z-10 w-full max-w-sm">
            <div
                class="flex flex-col gap-7 rounded-2xl border border-neutral-200/80 bg-white/88 p-6 shadow-[0_24px_70px_-16px_rgba(0,0,0,0.16)] backdrop-blur-xl sm:p-8 dark:border-white/12 dark:bg-neutral-950/78 dark:shadow-[0_24px_80px_-16px_rgba(16,185,129,0.22)]"
            >
                <div class="flex flex-col items-center gap-4">
                    <Link :href="home.url()" class="flex flex-col items-center gap-2 font-medium">
                        <AppLogo />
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
