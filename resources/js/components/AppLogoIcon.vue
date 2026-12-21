<script setup lang="ts">
import { useId, type HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
    framed?: boolean;
}

withDefaults(defineProps<Props>(), {
    framed: false,
});

const uid = useId();
const bgGradId = `momentum-bg-${uid}`;
const emGradId = `momentum-em-${uid}`;
const amGradId = `momentum-am-${uid}`;
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" fill="none" :class="className" v-bind="$attrs">
        <defs>
            <linearGradient :id="bgGradId" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#181A20" />
                <stop offset="100%" stop-color="#090A0D" />
            </linearGradient>
            <linearGradient :id="emGradId" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#34D399" />
                <stop offset="100%" stop-color="#059669" />
            </linearGradient>
            <linearGradient :id="amGradId" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#FBBF24" />
                <stop offset="100%" stop-color="#D97706" />
            </linearGradient>
        </defs>

        <rect v-if="framed" width="512" height="512" rx="116" :fill="`url(#${bgGradId})`" />
        <rect v-if="framed" x="4" y="4" width="504" height="504" rx="112" stroke="#ffffff" stroke-opacity="0.12" stroke-width="4" />

        <!-- Subtle recessed tracks -->
        <circle cx="256" cy="256" r="184" stroke="#10B981" stroke-opacity="0.18" stroke-width="26" />
        <circle cx="256" cy="256" r="142" stroke="#F59E0B" stroke-opacity="0.18" stroke-width="23" />

        <!-- Active emerald & amber arcs -->
        <circle
            cx="256"
            cy="256"
            r="184"
            :stroke="`url(#${emGradId})`"
            stroke-width="26"
            stroke-linecap="round"
            stroke-dasharray="810 1200"
            transform="rotate(-95 256 256)"
        />
        <circle
            cx="256"
            cy="256"
            r="142"
            :stroke="`url(#${amGradId})`"
            stroke-width="23"
            stroke-linecap="round"
            stroke-dasharray="496 1000"
            transform="rotate(-72 256 256)"
        />

        <!-- Forward-leaning architectural M -->
        <g transform="translate(256 256) skewX(-11) translate(-256 -256)">
            <polygon
                points="186,316 186,196 218,196 256,256 294,196 326,196 326,316 296,316 296,240 264,292 248,292 216,240 216,316"
                :fill="framed ? '#F8FAFC' : 'currentColor'"
            />
        </g>
    </svg>
</template>
