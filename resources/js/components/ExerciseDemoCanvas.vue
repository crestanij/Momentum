<script setup lang="ts">
import { Button } from '@/components/ui/button';
import type { EquipmentType, ExercisePoseSpec, Point, PosePoints, PropType } from '@/data/exerciseGuidePoses';
import { Pause, Play } from '@lucide/vue';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps<{
    pose: ExercisePoseSpec;
    muscles: string;
    exerciseId: string;
}>();

const svgContent = ref('');
const phaseText = ref('');
const progressPct = ref(0);
const playing = ref(true);
const speed = ref<1 | 0.5>(1);
const isDark = ref(false);

let rafId: number | null = null;
let elapsed = 0;
let lastTime = 0;
let prevHeadY = 52;
let ponyOffset = 0;
let ponyVel = 0;
let themeObserver: MutationObserver | null = null;

function easeInOut(t: number): number {
    return t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
}

function lerp(a: number, b: number, t: number): number {
    return a + (b - a) * t;
}

function mix(p1: Point, p2: Point, t: number): Point {
    return [lerp(p1[0], p2[0], t), lerp(p1[1], p2[1], t)];
}

function interpPose(spec: ExercisePoseSpec, normT: number): { p: PosePoints; phase: string } {
    const kfs = spec.keyframes;
    let a = kfs[0];
    let b = kfs[kfs.length - 1];
    for (let i = 0; i < kfs.length - 1; i++) {
        if (normT >= kfs[i].t && normT <= kfs[i + 1].t) {
            a = kfs[i];
            b = kfs[i + 1];
            break;
        }
    }
    const span = Math.max(0.0001, b.t - a.t);
    const localT = easeInOut(Math.min(1, Math.max(0, (normT - a.t) / span)));

    const keys = Object.keys(a.p) as (keyof PosePoints)[];
    const p = {} as PosePoints;
    for (const k of keys) {
        p[k] = [lerp(a.p[k][0], b.p[k][0], localT), lerp(a.p[k][1], b.p[k][1], localT)];
    }
    return { p, phase: a.phase };
}

function organicLimb(p1: Point, p2: Point, r1: number, r2: number, bulge: number, fill: string, op = 1): string {
    const dx = p2[0] - p1[0];
    const dy = p2[1] - p1[1];
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len;
    const uy = dy / len;
    const nx = -uy;
    const ny = ux;
    const mx = (p1[0] + p2[0]) / 2;
    const my = (p1[1] + p2[1]) / 2;
    const rm = (r1 + r2) / 2 + bulge;

    const a1: Point = [p1[0] + nx * r1, p1[1] + ny * r1];
    const a2: Point = [p1[0] - nx * r1, p1[1] - ny * r1];
    const b1: Point = [p2[0] + nx * r2, p2[1] + ny * r2];
    const b2: Point = [p2[0] - nx * r2, p2[1] - ny * r2];
    const c1: Point = [mx + nx * rm, my + ny * rm];
    const c2: Point = [mx - nx * rm, my - ny * rm];

    const k1 = r1 * 0.78;
    const k2 = r2 * 0.78;
    const b1c: Point = [b1[0] + ux * k2, b1[1] + uy * k2];
    const b2c: Point = [b2[0] + ux * k2, b2[1] + uy * k2];
    const a2c: Point = [a2[0] - ux * k1, a2[1] - uy * k1];
    const a1c: Point = [a1[0] - ux * k1, a1[1] - uy * k1];

    return `<path d="M ${a1[0].toFixed(1)} ${a1[1].toFixed(1)} Q ${c1[0].toFixed(1)} ${c1[1].toFixed(1)}, ${b1[0].toFixed(1)} ${b1[1].toFixed(1)} C ${b1c[0].toFixed(1)} ${b1c[1].toFixed(1)}, ${b2c[0].toFixed(1)} ${b2c[1].toFixed(1)}, ${b2[0].toFixed(1)} ${b2[1].toFixed(1)} Q ${c2[0].toFixed(1)} ${c2[1].toFixed(1)}, ${a2[0].toFixed(1)} ${a2[1].toFixed(1)} C ${a2c[0].toFixed(1)} ${a2c[1].toFixed(1)}, ${a1c[0].toFixed(1)} ${a1c[1].toFixed(1)}, ${a1[0].toFixed(1)} ${a1[1].toFixed(1)} Z" fill="${fill}" fill-opacity="${op}" />`;
}

function sculptedSportsBra(sh: Point, braBot: Point, fill: string): string {
    const dx = braBot[0] - sh[0];
    const dy = braBot[1] - sh[1];
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len;
    const uy = dy / len;
    const fx = uy;
    const fy = -ux;
    const bx = -fx;
    const by = -fy;

    const shBack: Point = [sh[0] + bx * 5.4, sh[1] + by * 5.4];
    const shFront: Point = [sh[0] + fx * 4.8, sh[1] + fy * 4.8];
    const shTop: Point = [sh[0] - ux * 3.6, sh[1] - uy * 3.6];
    const botBack: Point = [braBot[0] + bx * 4.7, braBot[1] + by * 4.7];
    const botFront: Point = [braBot[0] + fx * 5.1, braBot[1] + fy * 5.1];

    const midU = len * 0.56;
    const bustApex: Point = [sh[0] + ux * midU + fx * 12.6, sh[1] + uy * midU + fy * 12.6];
    const upperChest: Point = [sh[0] + ux * (len * 0.24) + fx * 8.0, sh[1] + uy * (len * 0.24) + fy * 8.0];
    const backMid: Point = [sh[0] + ux * (len * 0.5) + bx * 5.6, sh[1] + uy * (len * 0.5) + by * 5.6];

    const strapTop: Point = [sh[0] - ux * 2.2 + bx * 1.0, sh[1] - uy * 2.2 + by * 1.0];
    const strapEnd: Point = [sh[0] + ux * (len * 0.45) + fx * 3.4, sh[1] + uy * (len * 0.45) + fy * 3.4];

    return `
        <path d="M ${shBack[0].toFixed(1)} ${shBack[1].toFixed(1)} Q ${backMid[0].toFixed(1)} ${backMid[1].toFixed(1)}, ${botBack[0].toFixed(1)} ${botBack[1].toFixed(1)} L ${botFront[0].toFixed(1)} ${botFront[1].toFixed(1)} Q ${bustApex[0].toFixed(1)} ${bustApex[1].toFixed(1)}, ${upperChest[0].toFixed(1)} ${upperChest[1].toFixed(1)} Q ${(shFront[0] + fx).toFixed(1)} ${(shFront[1] + fy).toFixed(1)}, ${shFront[0].toFixed(1)} ${shFront[1].toFixed(1)} Q ${shTop[0].toFixed(1)} ${shTop[1].toFixed(1)}, ${shBack[0].toFixed(1)} ${shBack[1].toFixed(1)} Z" fill="${fill}" />
        <line x1="${strapTop[0].toFixed(1)}" y1="${strapTop[1].toFixed(1)}" x2="${strapEnd[0].toFixed(1)}" y2="${strapEnd[1].toFixed(1)}" stroke="#F3C6C6" stroke-width="1.25" stroke-opacity="0.7" stroke-linecap="round" />
        <line x1="${botBack[0].toFixed(1)}" y1="${botBack[1].toFixed(1)}" x2="${botFront[0].toFixed(1)}" y2="${botFront[1].toFixed(1)}" stroke="#F3C6C6" stroke-width="1.4" stroke-opacity="0.78" stroke-linecap="round" />
    `;
}

function sculptedHips(legTop: Point, hip: Point, fill: string): string {
    const dx = hip[0] - legTop[0];
    const dy = hip[1] - legTop[1];
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len;
    const uy = dy / len;
    const fx = uy;
    const fy = -ux;
    const bx = -fx;
    const by = -fy;

    const tBack: Point = [legTop[0] + bx * 4.9, legTop[1] + by * 4.9];
    const tFront: Point = [legTop[0] + fx * 4.9, legTop[1] + fy * 4.9];
    const hBack: Point = [hip[0] + bx * 8.4, hip[1] + by * 8.4];
    const hFront: Point = [hip[0] + fx * 6.4, hip[1] + fy * 6.4];
    const hBot: Point = [hip[0] + ux * 5.2 + bx * 0.8, hip[1] + uy * 5.2 + by * 0.8];
    const gluteCurve: Point = [legTop[0] + ux * (len * 0.65) + bx * 10.2, legTop[1] + uy * (len * 0.65) + by * 10.2];

    return `
        <path d="M ${tBack[0].toFixed(1)} ${tBack[1].toFixed(1)} Q ${gluteCurve[0].toFixed(1)} ${gluteCurve[1].toFixed(1)}, ${hBack[0].toFixed(1)} ${hBack[1].toFixed(1)} Q ${hBot[0].toFixed(1)} ${hBot[1].toFixed(1)}, ${hFront[0].toFixed(1)} ${hFront[1].toFixed(1)} L ${tFront[0].toFixed(1)} ${tFront[1].toFixed(1)} Z" fill="${fill}" />
        <line x1="${tBack[0].toFixed(1)}" y1="${tBack[1].toFixed(1)}" x2="${tFront[0].toFixed(1)}" y2="${tFront[1].toFixed(1)}" stroke="#F3C6C6" stroke-width="1.35" stroke-opacity="0.72" stroke-linecap="round" />
    `;
}

function renderSneaker(ankle: Point, toe: Point, isBack = false): string {
    const dx = toe[0] - ankle[0];
    const dy = toe[1] - ankle[1];
    const len = Math.hypot(dx, dy) || 1;
    const ux = dx / len;
    const uy = dy / len;
    const nx = -uy;
    const ny = ux;
    const upSign = ny < 0 ? 1 : -1;
    const upX = nx * upSign;
    const upY = ny * upSign;

    const heel: Point = [ankle[0] - ux * 4, ankle[1] - uy * 4];
    const topAnkle: Point = [ankle[0] + upX * 3.5, ankle[1] + upY * 3.5];
    const heelTab: Point = [heel[0] + upX * 4.1, heel[1] + upY * 4.1];
    const toeTop: Point = [toe[0] + upX * 2.5, toe[1] + upY * 2.5];
    const toeBot: Point = [toe[0] - upX * 2.8, toe[1] - upY * 2.8];
    const heelBot: Point = [heel[0] - upX * 3.0, heel[1] - upY * 3.0];

    const upper = `M ${heelBot[0].toFixed(1)} ${heelBot[1].toFixed(1)} L ${heelTab[0].toFixed(1)} ${heelTab[1].toFixed(1)} L ${topAnkle[0].toFixed(1)} ${topAnkle[1].toFixed(1)} Q ${((topAnkle[0] + toeTop[0]) / 2 + upX * 1.5).toFixed(1)} ${((topAnkle[1] + toeTop[1]) / 2 + upY * 1.5).toFixed(1)}, ${toeTop[0].toFixed(1)} ${toeTop[1].toFixed(1)} Q ${(toe[0] + ux * 2.6).toFixed(1)} ${(toe[1] + uy * 2.6).toFixed(1)}, ${toeBot[0].toFixed(1)} ${toeBot[1].toFixed(1)} L ${heelBot[0].toFixed(1)} ${heelBot[1].toFixed(1)} Z`;

    const lace1 = mix(topAnkle, toeTop, 0.34);
    const lace2 = mix(topAnkle, toeTop, 0.56);

    return `
        <g opacity="${isBack ? 0.65 : 1}">
            <path d="${upper}" fill="#FAF5F0" />
            <line x1="${heelBot[0].toFixed(1)}" y1="${heelBot[1].toFixed(1)}" x2="${toeBot[0].toFixed(1)}" y2="${toeBot[1].toFixed(1)}" stroke="#DFD2C5" stroke-width="2.5" stroke-linecap="round" />
            <line x1="${lerp(heel[0], toe[0], 0.34).toFixed(1)}" y1="${lerp(heel[1], toe[1], 0.34).toFixed(1)}" x2="${lerp(heel[0], toe[0], 0.72).toFixed(1)}" y2="${lerp(heel[1], toe[1], 0.72).toFixed(1)}" stroke="#D98A8C" stroke-width="1.5" stroke-linecap="round" />
            <circle cx="${lace1[0].toFixed(1)}" cy="${lace1[1].toFixed(1)}" r="0.75" fill="#C9A8A8" />
            <circle cx="${lace2[0].toFixed(1)}" cy="${lace2[1].toFixed(1)}" r="0.75" fill="#C9A8A8" />
        </g>
    `;
}

function renderStudioBackdrop(): string {
    const light = !isDark.value;
    const wallOpacity = light ? 0.08 : 0.06;
    const beamOpacity = light ? 0.1 : 0.06;
    return `
        <polygon points="185,0 320,0 320,145 95,192" fill="url(#guide-studio-beam)" opacity="${beamOpacity}" />
        <path d="M 30 192 L 30 78 A 34 34 0 0 1 98 78 L 98 192" fill="currentColor" fill-opacity="${wallOpacity * 0.45}" stroke="currentColor" stroke-opacity="${wallOpacity * 1.4}" stroke-width="1.2" />
        <line x1="42" y1="88" x2="72" y2="58" stroke="currentColor" stroke-opacity="${wallOpacity * 1.2}" stroke-width="2" stroke-linecap="round" />
        <line x1="0" y1="184" x2="320" y2="184" stroke="currentColor" stroke-opacity="${wallOpacity}" stroke-width="1" />
        <g opacity="${wallOpacity * 1.6}" fill="currentColor">
            <path d="M 284 192 L 287 175 L 299 175 L 302 192 Z" />
            <path d="M 293 175 Q 283 160 278 152 Q 288 158 293 170 Z" />
            <path d="M 293 175 Q 294 154 297 144 Q 300 156 294 172 Z" />
            <path d="M 294 175 Q 304 162 310 156 Q 304 166 295 174 Z" />
        </g>
    `;
}

function renderDynamicShadows(p: PosePoints): string {
    let out = '';
    if (p.fAnkle[1] > 175) {
        out += `<ellipse cx="${((p.fAnkle[0] + p.fToe[0]) / 2).toFixed(1)}" cy="192" rx="16" ry="2.6" fill="currentColor" fill-opacity="0.16" />`;
    }
    if (p.bAnkle[1] > 175) {
        out += `<ellipse cx="${((p.bAnkle[0] + p.bToe[0]) / 2).toFixed(1)}" cy="192" rx="14" ry="2.3" fill="currentColor" fill-opacity="0.12" />`;
    }
    if (props.exerciseId === 'bulgarian-split-squat' || props.exerciseId === 'lunge') {
        const dist = Math.max(0, 192 - p.bKnee[1]);
        const op = Math.max(0.03, 0.18 - dist * 0.003);
        const rx = Math.max(8, 18 - dist * 0.15);
        out += `<ellipse cx="${p.bKnee[0].toFixed(1)}" cy="192" rx="${rx.toFixed(1)}" ry="2.2" fill="currentColor" fill-opacity="${op.toFixed(2)}" />`;
    }
    if (props.pose.supine || props.pose.prone) {
        const dist = Math.max(0, 192 - p.hip[1]);
        const op = Math.max(0.04, 0.16 - dist * 0.0025);
        out += `<ellipse cx="${p.hip[0].toFixed(1)}" cy="192" rx="28" ry="2.6" fill="currentColor" fill-opacity="${op.toFixed(2)}" />`;
    }
    return out;
}

function renderProps(prop: PropType): string {
    let out = `<line x1="16" y1="192" x2="304" y2="192" stroke="currentColor" stroke-opacity="0.2" stroke-width="1.6" stroke-linecap="round" />`;
    if (prop === 'tib-bench') {
        out += `
            <ellipse cx="128" cy="192" rx="58" ry="2.5" fill="currentColor" fill-opacity="0.08" />
            <rect x="66" y="131" width="124" height="10" rx="3.5" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-opacity="0.3" stroke-width="1.3" />
            <line x1="78" y1="141" x2="78" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
            <line x1="178" y1="141" x2="178" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="3" />
        `;
    } else if (prop === 'bench') {
        out += `
            <ellipse cx="96" cy="192" rx="30" ry="2.2" fill="currentColor" fill-opacity="0.08" />
            <rect x="68" y="145" width="56" height="9" rx="3" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-opacity="0.3" stroke-width="1.3" />
            <line x1="76" y1="154" x2="76" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="2.8" />
            <line x1="116" y1="154" x2="116" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="2.8" />
        `;
    } else if (prop === 'chair') {
        out += `
            <ellipse cx="116" cy="192" rx="28" ry="2.2" fill="currentColor" fill-opacity="0.08" />
            <rect x="92" y="146" width="48" height="8" rx="2.5" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-opacity="0.3" stroke-width="1.3" />
            <line x1="96" y1="92" x2="96" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="3.2" stroke-linecap="round" />
            <line x1="136" y1="154" x2="136" y2="192" stroke="currentColor" stroke-opacity="0.3" stroke-width="2.8" />
        `;
    } else if (prop === 'step') {
        out += `
            <ellipse cx="186" cy="192" rx="32" ry="2.4" fill="currentColor" fill-opacity="0.08" />
            <rect x="160" y="162" width="56" height="30" rx="3" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-opacity="0.3" stroke-width="1.3" />
        `;
    } else if (prop === 'wall') {
        out += `<rect x="92" y="28" width="10" height="164" rx="2" fill="currentColor" fill-opacity="0.14" stroke="currentColor" stroke-opacity="0.3" stroke-width="1.3" />`;
    } else if (prop === 'bar') {
        out += `
            <line x1="108" y1="34" x2="212" y2="34" stroke="currentColor" stroke-opacity="0.45" stroke-width="4" stroke-linecap="round" />
            <line x1="116" y1="12" x2="116" y2="34" stroke="currentColor" stroke-opacity="0.3" stroke-width="2.5" />
            <line x1="204" y1="12" x2="204" y2="34" stroke="currentColor" stroke-opacity="0.3" stroke-width="2.5" />
        `;
    } else if (prop === 'mat') {
        out += `<rect x="46" y="187" width="224" height="5" rx="2.5" fill="#D98A8C" fill-opacity="0.26" />`;
    }
    return out;
}

function renderEquip(equip: EquipmentType, p: PosePoints): string {
    if (equip === 'dumbbell') {
        const w = p.fWrist;
        return `
            <rect x="${(w[0] - 8.5).toFixed(1)}" y="${(w[1] - 2.8).toFixed(1)}" width="17" height="5.6" rx="2" fill="#52525B" />
            <rect x="${(w[0] - 11).toFixed(1)}" y="${(w[1] - 5.2).toFixed(1)}" width="4" height="10.4" rx="1.4" fill="#D98A8C" />
            <rect x="${(w[0] + 7).toFixed(1)}" y="${(w[1] - 5.2).toFixed(1)}" width="4" height="10.4" rx="1.4" fill="#D98A8C" />
        `;
    }
    if (equip === 'barbell') {
        const w = p.fWrist;
        return `
            <circle cx="${w[0].toFixed(1)}" cy="${w[1].toFixed(1)}" r="14" fill="url(#guide-grad-rose)" fill-opacity="0.88" stroke="#8B4A53" stroke-width="1.6" />
            <circle cx="${w[0].toFixed(1)}" cy="${w[1].toFixed(1)}" r="3.5" fill="#52525B" />
        `;
    }
    if (equip === 'kettlebell') {
        const w = p.fWrist;
        return `
            <path d="M ${(w[0] - 5).toFixed(1)} ${(w[1] + 9).toFixed(1)} C ${(w[0] - 6).toFixed(1)} ${(w[1] - 4).toFixed(1)}, ${(w[0] + 6).toFixed(1)} ${(w[1] - 4).toFixed(1)}, ${(w[0] + 5).toFixed(1)} ${(w[1] + 9).toFixed(1)}" fill="none" stroke="#52525B" stroke-width="2.4" stroke-linecap="round" />
            <circle cx="${w[0].toFixed(1)}" cy="${(w[1] + 16).toFixed(1)}" r="8.5" fill="url(#guide-grad-rose)" stroke="#8B4A53" stroke-width="1.2" />
        `;
    }
    if (equip === 'kettlebell-foot') {
        const hookX = lerp(p.fAnkle[0], p.fToe[0], 0.56);
        const hookY = lerp(p.fAnkle[1], p.fToe[1], 0.56);
        const bellX = hookX;
        const bellY = hookY + 23;
        return `
            <path d="M ${(hookX - 5.6).toFixed(1)} ${(hookY + 13).toFixed(1)} C ${(hookX - 6.8).toFixed(1)} ${(hookY - 4).toFixed(1)}, ${(hookX + 6.8).toFixed(1)} ${(hookY - 4).toFixed(1)}, ${(hookX + 5.6).toFixed(1)} ${(hookY + 13).toFixed(1)}" fill="none" stroke="#52525B" stroke-width="2.6" stroke-linecap="round" />
            <circle cx="${bellX.toFixed(1)}" cy="${bellY.toFixed(1)}" r="10" fill="url(#guide-grad-rose)" stroke="#8B4A53" stroke-width="1.2" />
            <line x1="${(bellX - 5).toFixed(1)}" y1="${(bellY + 9).toFixed(1)}" x2="${(bellX + 5).toFixed(1)}" y2="${(bellY + 9).toFixed(1)}" stroke="#52525B" stroke-width="2" stroke-linecap="round" />
        `;
    }
    return '';
}

function renderFrame(normT: number, dtSec: number): void {
    const spec = props.pose;
    const { p, phase } = interpPose(spec, normT);
    phaseText.value = phase;
    progressPct.value = normT * 100;

    // Spring-damped secondary motion for blonde ponytail
    const headVelY = (p.head[1] - prevHeadY) / Math.max(0.008, dtSec);
    prevHeadY = p.head[1];
    const targetOffset = Math.max(-9, Math.min(9, -headVelY * 0.14));
    const force = (targetOffset - ponyOffset) * 85 - ponyVel * 11;
    ponyVel += force * Math.min(0.05, dtSec);
    ponyOffset += ponyVel * Math.min(0.05, dtSec);

    const skin = '#ECC0A2';
    const skinBack = '#D3A384';
    const setFront = 'url(#guide-grad-rose)';
    const setBack = '#9B5B63';
    const sock = '#FFF7ED';
    const light = !isDark.value;

    let out = `
        <defs>
            <linearGradient id="guide-grad-rose" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#DF9295" />
                <stop offset="100%" stop-color="#A85B66" />
            </linearGradient>
            <linearGradient id="guide-grad-blonde" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#F7DF9C" />
                <stop offset="55%" stop-color="#E4BD6C" />
                <stop offset="100%" stop-color="#C99A48" />
            </linearGradient>
            <linearGradient id="guide-studio-beam" x1="1" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="${light ? '#FDE68A' : '#F472B6'}" />
                <stop offset="100%" stop-color="${light ? '#FDE68A' : '#F472B6'}" stop-opacity="0" />
            </linearGradient>
            <radialGradient id="guide-spot-studio" cx="52%" cy="48%" r="50%">
                <stop offset="0%" stop-color="${light ? '#FDA4AF' : '#F472B6'}" stop-opacity="${light ? '0.11' : '0.14'}" />
                <stop offset="100%" stop-color="#F472B6" stop-opacity="0" />
            </radialGradient>
        </defs>
        <rect x="0" y="0" width="320" height="212" fill="url(#guide-spot-studio)" />
    `;

    out += renderStudioBackdrop();
    out += renderProps(spec.prop);
    out += renderDynamicShadows(p);

    // Back limbs
    const bSockTop = mix(p.bKnee, p.bAnkle, 0.74);
    out += organicLimb(p.hip, p.bKnee, 6.2, 4.1, 0.8, setBack, 0.88);
    out += organicLimb(p.bKnee, bSockTop, 4.0, 2.8, 0.7, setBack, 0.88);
    out += organicLimb(bSockTop, p.bAnkle, 2.9, 2.5, 0, sock, 0.82);
    out += renderSneaker(p.bAnkle, p.bToe, true);
    out += organicLimb(p.sh, p.bElbow, 3.3, 2.5, 0.25, skinBack, 0.92);
    out += organicLimb(p.bElbow, p.bWrist, 2.4, 1.9, 0.2, skinBack, 0.92);

    // Torso
    const braBot = mix(p.sh, p.waist, 0.66);
    const legTop = mix(p.waist, p.hip, 0.16);
    out += organicLimb(braBot, legTop, 4.9, 5.0, -0.3, skin);
    out += sculptedSportsBra(p.sh, braBot, setFront);
    out += sculptedHips(legTop, p.hip, setFront);
    out += organicLimb(p.neck, p.sh, 2.9, 3.4, 0, skin);

    // Head & Spring-Damped Blonde Ponytail
    const sway = Math.max(-10, Math.min(10, ponyOffset));
    const ponyAnchor: Point = spec.supine
        ? [p.head[0] - 9.4, p.head[1] - 1]
        : [p.head[0] - 8.2, p.head[1] - 5.2];
    const ponyMid: Point = spec.supine
        ? [ponyAnchor[0] - 11, ponyAnchor[1] + 2 + sway * 0.25]
        : [ponyAnchor[0] - 13, ponyAnchor[1] + 5 + sway * 0.55];
    const ponyTip: Point = spec.supine
        ? [ponyAnchor[0] - 22, ponyAnchor[1] + 6 + sway * 0.35]
        : [ponyAnchor[0] - 16, ponyAnchor[1] + 24 + sway];

    out += `
        <path d="M ${ponyAnchor[0].toFixed(1)} ${(ponyAnchor[1] + 1).toFixed(1)} Q ${(ponyMid[0] - 1).toFixed(1)} ${(ponyMid[1] + 2).toFixed(1)}, ${(ponyTip[0] + 2).toFixed(1)} ${(ponyTip[1] + 1).toFixed(1)} Q ${(ponyMid[0] + 5).toFixed(1)} ${(ponyMid[1] + 7).toFixed(1)}, ${ponyAnchor[0].toFixed(1)} ${(ponyAnchor[1] + 4.5).toFixed(1)} Z" fill="#C79B4B" />
        <path d="M ${ponyAnchor[0].toFixed(1)} ${(ponyAnchor[1] - 1).toFixed(1)} Q ${(ponyMid[0] - 4).toFixed(1)} ${(ponyMid[1] - 4).toFixed(1)}, ${ponyTip[0].toFixed(1)} ${ponyTip[1].toFixed(1)} Q ${(ponyMid[0] + 4).toFixed(1)} ${(ponyMid[1] + 5).toFixed(1)}, ${ponyAnchor[0].toFixed(1)} ${(ponyAnchor[1] + 3.5).toFixed(1)} Z" fill="url(#guide-grad-blonde)" />
        <circle cx="${ponyAnchor[0].toFixed(1)}" cy="${(ponyAnchor[1] + 1.2).toFixed(1)}" r="2.5" fill="#E8A598" stroke="#A85B66" stroke-width="0.6" />
        <circle cx="${p.head[0].toFixed(1)}" cy="${p.head[1].toFixed(1)}" r="9.6" fill="${skin}" />
    `;
    if (!spec.supine) {
        out += `
            <path d="M ${(p.head[0] - 9.3).toFixed(1)} ${(p.head[1] + 1.5).toFixed(1)} A 9.6 9.6 0 0 1 ${(p.head[0] + 8.3).toFixed(1)} ${(p.head[1] - 5.0).toFixed(1)} Q ${(p.head[0] - 0.5).toFixed(1)} ${(p.head[1] - 3.0).toFixed(1)}, ${(p.head[0] - 9.3).toFixed(1)} ${(p.head[1] + 1.5).toFixed(1)} Z" fill="url(#guide-grad-blonde)" />
            <path d="M ${(p.head[0] - 6).toFixed(1)} ${(p.head[1] - 5).toFixed(1)} Q ${(p.head[0] + 0.5).toFixed(1)} ${(p.head[1] - 8.8).toFixed(1)}, ${(p.head[0] + 5).toFixed(1)} ${(p.head[1] - 6.3).toFixed(1)}" fill="none" stroke="#FFF4CC" stroke-width="1.2" stroke-opacity="0.72" stroke-linecap="round" />
        `;
    } else {
        out += `
            <path d="M ${(p.head[0] - 9.3).toFixed(1)} ${(p.head[1] - 1).toFixed(1)} A 9.6 9.6 0 0 1 ${(p.head[0] - 1).toFixed(1)} ${(p.head[1] - 9.4).toFixed(1)} L ${(p.head[0] - 3.5).toFixed(1)} ${(p.head[1] + 7).toFixed(1)} Z" fill="url(#guide-grad-blonde)" />
        `;
    }

    // Front leg
    const fSockTop = mix(p.fKnee, p.fAnkle, 0.72);
    out += organicLimb(p.hip, p.fKnee, 6.8, 4.3, 1.1, setFront);
    out += organicLimb(p.fKnee, fSockTop, 4.2, 2.9, 1.0, setFront);

    // Crew sock with ribbed stripe + Sneaker
    out += organicLimb(fSockTop, p.fAnkle, 3.0, 2.6, 0, sock);
    const sockStripe = mix(fSockTop, p.fAnkle, 0.28);
    out += `<circle cx="${sockStripe[0].toFixed(1)}" cy="${sockStripe[1].toFixed(1)}" r="2.6" fill="none" stroke="#D98A8C" stroke-width="0.85" stroke-opacity="0.65" />`;
    out += renderSneaker(p.fAnkle, p.fToe, false);

    // Front arm
    out += organicLimb(p.sh, p.fElbow, 3.5, 2.6, 0.35, skin);
    out += organicLimb(p.fElbow, p.fWrist, 2.5, 2.0, 0.25, skin);

    out += renderEquip(spec.equip, p);
    svgContent.value = out;
}

function resetAnimation(): void {
    elapsed = 0;
    prevHeadY = props.pose.keyframes[0]?.p.head[1] ?? 52;
    ponyOffset = 0;
    ponyVel = 0;
    renderFrame(0, 0.016);
}

function togglePlay(): void {
    playing.value = !playing.value;
    lastTime = performance.now();
}

function toggleSpeed(): void {
    speed.value = speed.value === 1 ? 0.5 : 1;
}

function tick(now: number): void {
    const dtMs = Math.min(50, Math.max(0, now - lastTime));
    lastTime = now;
    if (playing.value) {
        elapsed = (elapsed + dtMs * speed.value) % props.pose.duration;
        renderFrame(elapsed / props.pose.duration, dtMs / 1000);
    }
    rafId = requestAnimationFrame(tick);
}

watch(
    () => props.exerciseId,
    () => {
        resetAnimation();
    },
);

onMounted(() => {
    const syncDark = () => {
        isDark.value = document.documentElement.classList.contains('dark');
        renderFrame(elapsed / props.pose.duration, 0.016);
    };
    syncDark();

    themeObserver = new MutationObserver(syncDark);
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
        playing.value = false;
    }

    resetAnimation();
    lastTime = performance.now();
    rafId = requestAnimationFrame(tick);
});

onBeforeUnmount(() => {
    if (rafId !== null) {
        cancelAnimationFrame(rafId);
    }
    themeObserver?.disconnect();
});
</script>

<template>
    <div class="flex flex-col gap-2.5">
        <div class="relative overflow-hidden rounded-xl border border-border bg-card text-foreground">
            <svg
                viewBox="0 0 320 212"
                class="block h-auto w-full select-none"
                role="img"
                :aria-label="`${muscles} exercise demonstration`"
                v-html="svgContent"
            />

            <div class="pointer-events-none absolute top-2.5 right-2.5 left-2.5 flex items-center justify-between gap-2">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border border-border bg-background/85 px-2.5 py-0.5 text-xs font-medium text-foreground backdrop-blur-xs"
                >
                    <span class="inline-block size-1.5 rounded-full" style="background: #d98a8c" />
                    <span>{{ phaseText }}</span>
                </span>
                <span
                    class="rounded-full border border-border bg-background/85 px-2.5 py-0.5 text-xs text-muted-foreground backdrop-blur-xs"
                >
                    {{ muscles }}
                </span>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-1.5">
                <Button type="button" variant="outline" size="sm" class="min-h-9" @click="togglePlay">
                    <Pause v-if="playing" class="mr-1.5 size-3.5" />
                    <Play v-else class="mr-1.5 size-3.5" />
                    {{ playing ? 'Pause' : 'Play' }}
                </Button>
                <Button type="button" variant="outline" size="sm" class="min-h-9 font-mono tabular-nums" @click="toggleSpeed">
                    {{ speed === 1 ? '1.0×' : '0.5×' }}
                </Button>
            </div>
            <div class="h-1.5 max-w-40 flex-1 overflow-hidden rounded-full bg-muted">
                <div class="h-full rounded-full transition-none" :style="{ width: `${progressPct.toFixed(1)}%`, background: '#d98a8c' }" />
            </div>
        </div>
    </div>
</template>
