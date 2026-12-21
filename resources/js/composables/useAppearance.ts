import type { Appearance, SharedData } from '@/types';
import AppearanceController from '@actions/App/Http/Controllers/Settings/AppearanceController';
import { router, usePage } from '@inertiajs/vue3';
import { onMounted, ref } from 'vue';

const APPEARANCE_STORAGE_KEY = 'appearance';

const appearance = ref<Appearance>('system');
let mediaListenerRegistered = false;

function isValidAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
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

    if (!mediaListenerRegistered) {
        mediaListenerRegistered = true;
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', handleSystemThemeChange);
    }
}

export function syncAppearanceFromUser(user?: { appearance?: unknown } | null) {
    if (!user || typeof window === 'undefined') return;

    if (isValidAppearance(user.appearance) && user.appearance !== appearance.value) {
        appearance.value = user.appearance;
        localStorage.setItem(APPEARANCE_STORAGE_KEY, user.appearance);
        updateTheme(user.appearance);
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

    return {
        appearance,
        updateAppearance,
    };
}
