import type { LucideIcon } from '@lucide/vue';

export interface Auth {
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash?: {
        status?: string | null;
    };
    cloudflareAccessEnabled?: boolean;
    [key: string]: unknown;
}

export type Appearance = 'light' | 'dark' | 'system';
export type BackgroundTheme =
    | 'none'
    | 'emerald_aura'
    | 'midnight_aurora'
    | 'solar_flare'
    | 'deep_ocean'
    | 'kinetic_grid'
    | 'carbon_weave'
    | 'sakura_dusk'
    | 'volcanic_forge'
    | 'arctic_mist'
    | 'sunlit_meadow'
    | 'terracotta_sun'
    | 'nordic_blueprint'
    | 'botanical_linen'
    | 'lavender_paper'
    | 'soft_lagoon'
    | 'horizon_tide'
    | 'coral_cove'
    | 'gallery_mesh'
    | 'kinetic_triad'
    | 'sunlit_wash'
    | 'apricot_horizon'
    | 'velvet_sunset';

export interface User {
    id: number;
    name: string;
    email: string;
    is_admin: boolean;
    appearance?: Appearance;
    theme?: BackgroundTheme;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export type ExerciseType = 'reps' | 'timed_hold' | 'stretch';
export type Laterality = 'bilateral' | 'unilateral';
export type Side = 'both' | 'left' | 'right';

export interface SidePbSummary {
    kind: 'reps' | 'duration';
    bodyweight_pb?: { reps?: number; duration_seconds?: number; date?: string | null } | null;
    weighted_e1rm_pb?: { e1rm: number; reps: number; weight_kg: number; date?: string | null } | null;
    overall_duration_pb?: { duration_seconds: number; weight_kg: number; date?: string | null } | null;
    per_weight_pbs: Record<string, { weight_kg: number; value: number; date?: string | null }>;
    headline_label: string | null;
    headline_date?: string | null;
}

export type ExercisePbs = Partial<Record<Side, SidePbSummary>>;

export interface ExerciseSummary {
    id: number;
    name: string;
    type: ExerciseType;
    laterality: Laterality;
    default_weight_kg: number;
    target_duration_seconds?: number | null;
    notes?: string | null;
    is_archived?: boolean;
    logs_count?: number;
    pbs?: ExercisePbs;
}

export interface LoggedSet {
    id: number;
    side: Side;
    set_number: number;
    reps: number | null;
    duration_seconds: number | null;
    weight_kg: number;
    is_pb: boolean;
    notes?: string | null;
    logged_at?: string;
    program_name?: string | null;
}

export type BreadcrumbItemType = BreadcrumbItem;
