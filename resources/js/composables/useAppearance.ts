import type { Appearance, BackgroundTheme, SharedData } from '@/types';
import AppearanceController from '@actions/App/Http/Controllers/Settings/AppearanceController';
import { router, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

const APPEARANCE_STORAGE_KEY = 'appearance';
const THEME_STORAGE_KEY = 'momentum_theme';

export interface BackgroundThemeOption {
    value: BackgroundTheme;
    label: string;
    description: string;
}

export const BACKGROUND_THEMES: BackgroundThemeOption[] = [
    {
        value: 'none',
        label: 'Clean Canvas',
        description: 'Minimal solid surface with no background artwork.',
    },
    {
        value: 'emerald_aura',
        label: 'Emerald Aura',
        description: 'Signature Momentum radial emerald glow across all pages.',
    },
    {
        value: 'midnight_aurora',
        label: 'Midnight Aurora',
        description: 'Layered emerald, cyan, and indigo ambient gradient mesh.',
    },
];

const appearance = ref<Appearance>('system');
const backgroundTheme = ref<BackgroundTheme>('emerald_aura');
let mediaListenerRegistered = false;

function isValidAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
}

function isValidBackgroundTheme(value: unknown): value is BackgroundTheme {
    return value === 'none' || value === 'emerald_aura' || value === 'midnight_aurora';
}

export function updateTheme(value: Appearance) {
    if (typeof window === 'undefined') return;
    if (value === 'system') {
        const systemTheme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.classList.toggle('dark', systemTheme === 'dark');
    } else {
        document.documentElement.classList.toggle('dark', value === 'dark');
    }
}

const handleSystemThemeChange = () => {
    const saved = localStorage.getItem(APPEARANCE_STORAGE_KEY);
    updateTheme(isValidAppearance(saved) ? saved : 'system');
};

export function initializeTheme() {
    if (typeof window === 'undefined') return;

    const savedAppearance = localStorage.getItem(APPEARANCE_STORAGE_KEY);
    const resolvedAppearance: Appearance = isValidAppearance(savedAppearance) ? savedAppearance : 'system';
    appearance.value = resolvedAppearance;
    updateTheme(resolvedAppearance);

    const savedBg = localStorage.getItem(THEME_STORAGE_KEY);
    if (isValidBackgroundTheme(savedBg)) {
        backgroundTheme.value = savedBg;
    }

    if (!mediaListenerRegistered) {
        mediaListenerRegistered = true;
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', handleSystemThemeChange);
    }
}

export function syncAppearanceFromUser(user?: { appearance?: unknown; theme?: unknown } | null) {
    if (!user || typeof window === 'undefined') return;

    if (isValidAppearance(user.appearance) && user.appearance !== appearance.value) {
        appearance.value = user.appearance;
        localStorage.setItem(APPEARANCE_STORAGE_KEY, user.appearance);
        updateTheme(user.appearance);
    }

    if (isValidBackgroundTheme(user.theme) && user.theme !== backgroundTheme.value) {
        backgroundTheme.value = user.theme;
        localStorage.setItem(THEME_STORAGE_KEY, user.theme);
    }
}

export function useAppearance() {
    let page: ReturnType<typeof usePage<SharedData>> | null = null;
    try {
        page = usePage<SharedData>();
    } catch {
        page = null;
    }

    onMounted(() => {
        initializeTheme();
        syncAppearanceFromUser(page?.props?.auth?.user);
    });

    function updateAppearance(value: Appearance) {
        appearance.value = value;
        localStorage.setItem(APPEARANCE_STORAGE_KEY, value);
        updateTheme(value);

        if (page?.props?.auth?.user) {
            router.patch(
                AppearanceController.update.url(),
                { appearance: value },
                { preserveScroll: true, preserveState: true },
            );
        }
    }

    function updateBackgroundTheme(value: BackgroundTheme) {
        backgroundTheme.value = value;
        localStorage.setItem(THEME_STORAGE_KEY, value);

        if (page?.props?.auth?.user) {
            router.patch(
                AppearanceController.update.url(),
                { theme: value },
                { preserveScroll: true, preserveState: true },
            );
        }
    }

    return {
        appearance,
        backgroundTheme,
        updateAppearance,
        updateBackgroundTheme,
    };
}
