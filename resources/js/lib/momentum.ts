import type { ExercisePbs, ExerciseType, Side } from '@/types';

export function formatDuration(seconds: number | null | undefined): string {
    const s = Math.max(0, Math.round(seconds ?? 0));
    const mins = Math.floor(s / 60);
    const rem = s % 60;
    return `${mins}:${rem.toString().padStart(2, '0')}`;
}

export function formatWeight(weightKg: number | null | undefined): string {
    const w = Number(weightKg ?? 0);
    if (w <= 0) return 'BW';
    return Number.isInteger(w) ? `${w}kg` : `${w.toFixed(1)}kg`;
}

export function exerciseTypeLabel(type: ExerciseType): string {
    switch (type) {
        case 'reps':
            return 'Reps';
        case 'timed_hold':
            return 'Timed Hold';
        case 'stretch':
            return 'Stretch';
    }
}

export function isTimedType(type: ExerciseType): boolean {
    return type === 'timed_hold' || type === 'stretch';
}

export function weightKey(weightKg: number): string {
    const val = Math.max(0, Number(weightKg) || 0);
    return val.toFixed(2).replace(/\.?0+$/, '') || '0';
}

export function epleyE1rm(weightKg: number, reps: number): number {
    if (weightKg <= 0 || reps <= 0) return 0;
    if (reps === 1) return Number(weightKg.toFixed(2));
    return Number((weightKg * (1 + reps / 30)).toFixed(2));
}

export function getSidePbLabel(pbs: ExercisePbs | undefined, side: Side): string | null {
    return pbs?.[side]?.headline_label ?? null;
}

export function formatPbDate(isoDate: string | null | undefined): string | null {
    if (!isoDate) return null;
    const parts = isoDate.split('-').map(Number);
    if (parts.length !== 3 || parts.some((n) => Number.isNaN(n))) {
        return isoDate;
    }
    const [y, m, d] = parts;
    const date = new Date(Date.UTC(y, m - 1, d));
    return date.toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });
}

export function localTodayIso(): string {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function shiftIsoDate(isoDate: string, days: number): string {
    const [y, m, d] = isoDate.split('-').map(Number);
    const shifted = new Date(Date.UTC(y, m - 1, d + days));
    return shifted.toISOString().slice(0, 10);
}

export const ISO_WEEKDAYS: { value: number; short: string; full: string }[] = [
    { value: 1, short: 'Mon', full: 'Monday' },
    { value: 2, short: 'Tue', full: 'Tuesday' },
    { value: 3, short: 'Wed', full: 'Wednesday' },
    { value: 4, short: 'Thu', full: 'Thursday' },
    { value: 5, short: 'Fri', full: 'Friday' },
    { value: 6, short: 'Sat', full: 'Saturday' },
    { value: 7, short: 'Sun', full: 'Sunday' },
];
