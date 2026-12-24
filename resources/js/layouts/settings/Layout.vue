<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { type NavItem } from '@/types';
import { appearance } from '@routes/index';
import { edit as passwordEdit } from '@routes/password/index';
import { edit as profileEdit } from '@routes/profile/index';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: profileEdit.url(),
    },
    {
        title: 'Password',
        href: passwordEdit.url(),
    },
    {
        title: 'Appearance',
        href: appearance.url(),
    },
];

const props = withDefaults(
    defineProps<{
        wide?: boolean;
    }>(),
    {
        wide: false,
    },
);

const page = usePage();
const currentPath = computed(() => page.url.split('?')[0]);
</script>

<template>
    <div class="px-4 py-6">
        <Heading title="Settings" description="Manage your profile and account settings" />

        <div class="flex flex-col space-y-8 md:space-y-0 lg:flex-row lg:space-x-12 lg:space-y-0">
            <aside class="w-full max-w-xl lg:w-48">
                <nav class="flex flex-col space-x-0 space-y-1">
                    <Button
                        v-for="item in sidebarNavItems"
                        :key="item.href"
                        variant="ghost"
                        :class="['w-full justify-start', { 'bg-muted': currentPath === item.href }]"
                        as-child
                    >
                        <Link :href="item.href">
                            {{ item.title }}
                        </Link>
                    </Button>
                </nav>
            </aside>

            <Separator class="my-6 md:hidden" />

            <div class="flex-1" :class="props.wide ? 'max-w-4xl' : 'md:max-w-2xl'">
                <section class="space-y-12" :class="props.wide ? 'max-w-4xl' : 'max-w-xl'">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
