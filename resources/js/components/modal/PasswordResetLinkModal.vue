<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Admin/PasswordResetTokenController';
import OneTimeUrl from '@/components/ui/OneTimeUrl.vue';
import PrimaryButton from '@/components/ui/PrimaryButton.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useRequest } from '@/composables/useRequest';
import { ref } from 'vue';

const props = defineProps<{
    userId: number;
    userName: string;
    userEmail: string;
}>();

const { closeModal } = useModalManager();
const request = useRequest({});
const url = ref('');
const hasCapitals = props.userEmail !== props.userEmail.toLowerCase();

const createLink = () => {
    request.post<{ url: string }>(store.url({ user: props.userId }), {
        onFailure: () => closeModal(),
        onSuccess: payload => {
            url.value = payload.url;
        },
    });
};
</script>

<template>
    <div v-if="hasCapitals" class="flex flex-col gap-6">
        <p>Make their email lowercase first.</p>
        <div class="flex justify-end gap-2 py-1">
            <SecondaryButton autofocus @click="closeModal">Close</SecondaryButton>
        </div>
    </div>
    <div
        v-else-if="url === ''"
        class="flex flex-col gap-6 inert:pointer-events-none"
        :inert="request.processing"
    >
        <p>Create a password reset link for {{ userName }}?</p>
        <div class="flex justify-end gap-2 py-1">
            <SecondaryButton @click="closeModal">Cancel</SecondaryButton>
            <PrimaryButton autofocus @click="createLink">Create link</PrimaryButton>
        </div>
    </div>
    <OneTimeUrl v-else :url="url">
        <p>Send it to {{ userName }}. Works once, for 60 minutes.</p>
        <p class="break-all">Their email: {{ userEmail }}</p>
        <p>They must be logged out to use it.</p>
    </OneTimeUrl>
</template>
