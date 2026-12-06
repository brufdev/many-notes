<script setup lang="ts">
import BaseButton from '@/components/ui/BaseButton.vue';
import DemoSponsor from '@/components/ui/DemoSponsor.vue';
import XMark from '@/icons/XMark.vue';
import { DemoSponsor as Sponsor } from '@/types/settings';

defineProps<{
    endsIn: string | null;
    sponsor: Sponsor | null;
}>();

defineEmits<{
    close: [];
}>();
</script>

<template>
    <div
        class="bg-light-base-300 dark:bg-base-700 text-light-base-950 dark:text-base-50 relative px-10 py-1.5 text-center text-sm print:hidden"
    >
        <p>
            <template v-if="endsIn">Ends in {{ endsIn }}</template>
            <template v-if="endsIn && sponsor"> - </template>
            <DemoSponsor v-if="sponsor" :sponsor="sponsor" label="Hosted by" />
        </p>
        <BaseButton
            class="absolute top-1/2 right-2 -translate-y-1/2 px-1"
            aria-label="Close"
            @click="$emit('close')"
        >
            <XMark class="h-4 w-4" aria-hidden="true" />
        </BaseButton>
    </div>
</template>
