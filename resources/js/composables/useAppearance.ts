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
    {
        value: 'solar_flare',
        label: 'Solar Flare',
        description: 'Warm amber, burnt orange, and crimson radial heat-bloom.',
    },
    {
        value: 'deep_ocean',
        label: 'Deep Ocean',
        description: 'Layered teal, cerulean, and abyssal navy light caustics.',
    },
    {
        value: 'kinetic_grid',
        label: 'Kinetic Grid',
        description: 'Architectural hairline grid fading into an emerald horizon glow.',
    },
    {
        value: 'carbon_weave',
        label: 'Carbon Weave',
        description: 'Tactile micro-diagonal weave texture with restrained metallic sheen.',
    },
    {
        value: 'sakura_dusk',
        label: 'Sakura Dusk',
        description: 'Soft rose-quartz, warm plum, and twilight lavender clouds.',
    },
    {
        value: 'volcanic_forge',
        label: 'Volcanic Forge',
        description: 'Grounded basalt canvas with warm ember-copper glow at the base.',
    },
    {
        value: 'arctic_mist',
        label: 'Arctic Mist',
        description: 'Glacial ice-blue, silver, and pale mint atmospheric mist bands.',
    },
    {
        value: 'sunlit_meadow',
        label: 'Sunlit Meadow',
        description: 'Botanical sage green, morning sunlight gold, and soft light washes.',
    },
    {
        value: 'terracotta_sun',
        label: 'Terracotta Sun',
        description: 'Mediterranean clay, apricot sun-bloom, and layered warm dune curves.',
    },
    {
        value: 'nordic_blueprint',
        label: 'Nordic Blueprint',
        description: 'Dual-scale architectural cobalt drafting grid with a soft sky wash.',
    },
    {
        value: 'botanical_linen',
        label: 'Botanical Linen',
        description: 'Cross-hatched linen paper weave paired with fresh sage washes.',
    },
    {
        value: 'lavender_paper',
        label: 'Lavender Paper',
        description: 'Calm periwinkle and lilac blooms over a subtle dot-journal grid.',
    },
    {
        value: 'soft_lagoon',
        label: 'Soft Lagoon',
        description: 'Airy seafoam and sky-blue clouds melting into warm coastal sand.',
    },
    {
        value: 'horizon_tide',
        label: 'Horizon Tide',
        description: 'Smooth vertical wash from daylight sky through seafoam to warm sand.',
    },
    {
        value: 'coral_cove',
        label: 'Coral Cove',
        description: 'Turquoise and sky-blue mist balanced with warm sand and coral warmth.',
    },
    {
        value: 'gallery_mesh',
        label: 'Gallery Mesh',
        description: 'Balanced tri-corner soft mesh of warm ochre, deep cobalt, and emerald.',
    },
    {
        value: 'kinetic_triad',
        label: 'Kinetic Triad',
        description: 'Three diffused ambient pools of cobalt, ochre, and emerald.',
    },
    {
        value: 'sunlit_wash',
        label: 'Sunlit Wash',
        description: 'Honey-gold upper sun bloom drifting smoothly through peach into rose.',
    },
    {
        value: 'apricot_horizon',
        label: 'Apricot Horizon',
        description: 'Warm rose-peach horizon rising smoothly into sunlit honey-gold mist.',
    },
    {
        value: 'velvet_sunset',
        label: 'Velvet Sunset',
        description: 'Four-corner plush ambient blend of honey gold, coral rose, and peach.',
    },
];

const VALID_THEME_SET = new Set<string>(BACKGROUND_THEMES.map((t) => t.value));

const appearance = ref<Appearance>('system');
const backgroundTheme = ref<BackgroundTheme>('emerald_aura');
let mediaListenerRegistered = false;

function isValidAppearance(value: unknown): value is Appearance {
    return value === 'light' || value === 'dark' || value === 'system';
}

function isValidBackgroundTheme(value: unknown): value is BackgroundTheme {
    return typeof value === 'string' && VALID_THEME_SET.has(value);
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
