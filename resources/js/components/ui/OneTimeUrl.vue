<script setup lang="ts">
import ModelInput from '@/components/form/ModelInput.vue';
import PrimaryButton from '@/components/ui/PrimaryButton.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useToast } from '@/composables/useToast';

const props = defineProps<{
    url: string;
}>();

const { closeModal } = useModalManager();
const { createToast } = useToast();
const canCopy = !!navigator.clipboard;

const copyUrl = async () => {
    await navigator.clipboard.writeText(props.url);
    createToast('Link copied', 'success');
};

const selectUrl = (event: FocusEvent) => {
    (event.target as HTMLInputElement).select();
};
</script>

<template>
    <div class="flex flex-col gap-4">
        <ModelInput
            :model-value="url"
            name="url"
            type="text"
            aria-label="Link URL"
            readonly
            @focus="selectUrl"
        />
        <div class="text-sm">
            <slot />
        </div>
        <div class="flex justify-end gap-2 py-1">
            <SecondaryButton @click="closeModal">Close</SecondaryButton>
            <PrimaryButton v-if="canCopy" @click="copyUrl">Copy</PrimaryButton>
        </div>
    </div>
</template>
