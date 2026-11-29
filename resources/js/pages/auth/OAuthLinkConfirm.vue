<script setup lang="ts">
import OAuthLinkConfirmationController from '@/actions/App/Http/Controllers/Auth/OAuthLinkConfirmationController';
import Submit from '@/components/form/Submit.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({ layout: GuestLayout });

defineProps<{
    token: string;
    provider: string;
    identity: string;
    account: { name: string; email: string };
}>();

const isProcessing = ref(false);
</script>

<template>
    <Head title="Link account" />

    <div class="flex flex-col gap-2 text-center text-sm">
        <p>Link this {{ provider }} account:</p>
        <p class="font-semibold break-all">{{ identity }}</p>
        <p>to this account:</p>
        <p class="font-semibold break-words">{{ account.name }}</p>
        <p class="break-all">{{ account.email }}</p>
    </div>

    <div class="flex flex-col gap-2 inert:pointer-events-none" :inert="isProcessing">
        <Form
            v-slot="{ processing }"
            v-bind="OAuthLinkConfirmationController.store.form({ token })"
            class="flex flex-col"
            @start="isProcessing = true"
            @finish="isProcessing = false"
        >
            <Submit label="Link account" full-width :processing="processing" />
        </Form>
        <Form
            v-bind="OAuthLinkConfirmationController.destroy.form({ token })"
            class="flex flex-col"
            @start="isProcessing = true"
            @finish="isProcessing = false"
        >
            <SecondaryButton type="submit">Cancel</SecondaryButton>
        </Form>
    </div>
</template>
