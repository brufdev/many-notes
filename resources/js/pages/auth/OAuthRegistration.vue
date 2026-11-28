<script setup lang="ts">
import OAuthRegistrationController from '@/actions/App/Http/Controllers/Auth/OAuthRegistrationController';
import Submit from '@/components/form/Submit.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';

defineOptions({ layout: GuestLayout });

defineProps<{
    email: string;
    provider: string;
}>();

const isProcessing = ref(false);
</script>

<template>
    <Head title="Create an account" />

    <div class="flex flex-col gap-2 text-center text-sm">
        <p>No account uses this email:</p>
        <p class="font-semibold break-all">{{ email }}</p>
        <p>Signed in with {{ provider }}.</p>
    </div>

    <div class="flex flex-col gap-2 inert:pointer-events-none" :inert="isProcessing">
        <Form
            v-slot="{ processing }"
            v-bind="OAuthRegistrationController.store.form()"
            class="flex flex-col"
            @start="isProcessing = true"
            @finish="isProcessing = false"
        >
            <Submit label="Create account" full-width :processing="processing" />
        </Form>
        <Form
            v-bind="OAuthRegistrationController.destroy.form()"
            class="flex flex-col"
            @start="isProcessing = true"
            @finish="isProcessing = false"
        >
            <SecondaryButton type="submit">Cancel</SecondaryButton>
        </Form>
    </div>
</template>
