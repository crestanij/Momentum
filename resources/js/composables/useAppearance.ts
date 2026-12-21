import type { Appearance, ArtStyle, SharedData } from '@/types';
import AppearanceController from '@actions/App/Http/Controllers/Settings/AppearanceController';
import { router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const APPEARANCE_STORAGE_KEY = 'appearance';
const ART_STYLE_STORAGE_KEY = 'momentum_art_style';

const appearance = ref<Appearance>('system');
const artStyle = ref<ArtStyle>('concept_a');

let mediaListenerRegistered = false;

function isValidAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
}

function isValidArtStyle(value: unknown): value is ArtStyle {
    return value === 'classic' || value === 'concept_a';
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

export function updateArtStyleClass(value: ArtStyle) {
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('art-concept-a', value === 'concept_a');

    const iconHref = value === 'classic' ? '/icons/classic-icon-192.png' : '/icons/icon-192.png';
    const iconLink = document.querySelector<HTMLLinkElement>('link[rel="icon"]');
    if (iconLink && iconLink.getAttribute('href') !== iconHref) {
        iconLink.setAttribute('href', iconHref);
    }
    const appleLink = document.querySelector<HTMLLinkElement>('link[rel="apple-touch-icon"]');
    if (appleLink && appleLink.getAttribute('href') !== iconHref) {
        appleLink.setAttribute('href', iconHref);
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

    const savedArtStyle = localStorage.getItem(ART_STYLE_STORAGE_KEY);
    const resolvedArtStyle: ArtStyle = isValidArtStyle(savedArtStyle) ? savedArtStyle : 'concept_a';
    artStyle.value = resolvedArtStyle;
    updateArtStyleClass(resolvedArtStyle);

    if (!mediaListenerRegistered) {
        mediaListenerRegistered = true;
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', handleSystemThemeChange);
    }
}

export function syncAppearanceFromUser(user?: { appearance?: unknown; art_style?: unknown } | null) {
    if (!user || typeof window === 'undefined') return;

    if (isValidAppearance(user.appearance) && user.appearance !== appearance.value) {
        appearance.value = user.appearance;
        localStorage.setItem(APPEARANCE_STORAGE_KEY, user.appearance);
        updateTheme(user.appearance);
    }

    if (isValidArtStyle(user.art_style) && user.art_style !== artStyle.value) {
        artStyle.value = user.art_style;
        localStorage.setItem(ART_STYLE_STORAGE_KEY, user.art_style);
        updateArtStyleClass(user.art_style);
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

    const isConceptA = computed(() => artStyle.value === 'concept_a');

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

    function updateArtStyle(value: ArtStyle) {
        artStyle.value = value;
        localStorage.setItem(ART_STYLE_STORAGE_KEY, value);
        updateArtStyleClass(value);

        if (page?.props?.auth?.user) {
            router.patch(
                AppearanceController.update.url(),
                { art_style: value },
                { preserveScroll: true, preserveState: true },
            );
        }
    }

    return {
        appearance,
        artStyle,
        isConceptA,
        updateAppearance,
        updateArtStyle,
    };
}
