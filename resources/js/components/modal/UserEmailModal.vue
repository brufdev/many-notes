<script setup lang="ts">
import { update } from '@/actions/App/Http/Controllers/Admin/UserController';
import ModelInput from '@/components/form/ModelInput.vue';
import Submit from '@/components/form/Submit.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useRequest } from '@/composables/useRequest';
import { useToast } from '@/composables/useToast';
import { reloadWithLoading } from '@/inertia/reloadWithLoading';

const props = defineProps<{
    userId: number;
    userEmail: string;
}>();

const { closeModal } = useModalManager();
const { createToast } = useToast();
const form = useRequest<{ email: string }>({ email: props.userEmail });

const fillPlaceholder = () => {
    const suffix = Math.random().toString(36).slice(2, 10);

    form.email = `user-${props.userId}-${suffix}@many-notes.invalid`;
};

const handleSubmit = () => {
    form.patch(update.url({ user: props.userId }), {
        onFailure: () => closeModal(),
        onSuccess: () => {
            closeModal();
            createToast('Email updated', 'success');
            reloadWithLoading({ only: ['users', 'app'] });
        },
    });
};
</script>

<template>
    <form
        class="flex flex-col gap-6 inert:pointer-events-none"
        autocomplete="off"
        novalidate
        :inert="form.processing"
        @submit.prevent="handleSubmit"
    >
        <div class="flex flex-col items-start gap-2">
            <ModelInput
                v-model="form.email"
                class="w-full"
                name="email"
                type="email"
                placeholder="Email"
                aria-label="Email"
                :error="form.errors.email"
                required
                autofocus
            />
            <button
                type="button"
                class="text-primary-400 dark:text-primary-500 hover:text-primary-300 dark:hover:text-primary-600 text-sm"
                @click="fillPlaceholder"
            >
                Use a placeholder email
            </button>
        </div>
        <div class="flex justify-end gap-2 py-1">
            <SecondaryButton @click="closeModal">Cancel</SecondaryButton>
            <Submit label="Save" :processing="form.processing" />
        </div>
    </form>
</template>
