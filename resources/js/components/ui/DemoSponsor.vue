<script setup lang="ts">
import { DemoSponsor } from '@/types/settings';
import { computed } from 'vue';

const props = defineProps<{
    sponsor: DemoSponsor;
    label: string;
    showLogo?: boolean;
}>();

const linkAttributes = computed(() =>
    props.sponsor.url
        ? { href: props.sponsor.url, target: '_blank', rel: 'sponsored noopener' }
        : {}
);
</script>

<template>
    <span class="inline-flex items-center gap-1.5">
        <img v-if="showLogo && sponsor.logo" :src="sponsor.logo" alt="" class="h-4 w-auto" />
        <span>
            {{ label }}
            <component
                :is="sponsor.url ? 'a' : 'span'"
                v-bind="linkAttributes"
                class="font-semibold"
                :class="{ 'hover:underline': sponsor.url }"
            >
                {{ sponsor.name }}
            </component>
        </span>
    </span>
</template>
