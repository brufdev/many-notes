<script setup lang="ts">
import { update } from '@/actions/App/Http/Controllers/ProfileController';
import ModelInput from '@/components/form/ModelInput.vue';
import Submit from '@/components/form/Submit.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useRequest } from '@/composables/useRequest';
import { useToast } from '@/composables/useToast';
import { useSettingStore } from '@/stores/setting';
import { useUserStore } from '@/stores/user';
import { User } from '@/types';

const userStore = useUserStore();
const settingStore = useSettingStore();
const { closeModal } = useModalManager();
const { createToast } = useToast();

const form = useRequest<{ name: string; email: string }>({
    name: userStore.name ?? '',
    email: userStore.email ?? '',
});

const handleSubmit = () => {
    form.patch(update.url(), {
        onFailure: () => closeModal(),
        onSuccess: (response: { user: User }) => {
            closeModal();
            createToast('Profile updated', 'success');
            userStore.setUser(response.user);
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
        <ModelInput
            v-model="form.name"
            name="name"
            type="text"
            placeholder="Name"
            :error="form.errors.name"
            :readonly="settingStore.isDemo"
            required
            :autofocus="!settingStore.isDemo"
        />
        <ModelInput
            v-model="form.email"
            name="email"
            type="email"
            placeholder="Email"
            :error="form.errors.email"
            :readonly="settingStore.isDemo"
            required
        />
        <div class="flex items-center justify-end gap-2 py-1">
            <p v-if="settingStore.isDemo" class="text-warning-600 mr-auto text-sm font-medium">
                Disabled in the demo
            </p>
            <SecondaryButton @click="closeModal">
                {{ settingStore.isDemo ? 'Close' : 'Cancel' }}
            </SecondaryButton>
            <Submit v-if="!settingStore.isDemo" label="Save" :processing="form.processing" />
        </div>
    </form>
</template>
