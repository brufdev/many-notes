<script setup lang="ts">
import OAuthLinkController from '@/actions/App/Http/Controllers/Auth/OAuthLinkController';
import Submit from '@/components/form/Submit.vue';
import TextLink from '@/components/form/TextLink.vue';
import GuestLayout from '@/layouts/GuestLayout.vue';
import { Form, Head } from '@inertiajs/vue3';

defineOptions({ layout: GuestLayout });

defineProps<{
    token: string;
    account: { name: string; email: string; provider: string } | null;
}>();
</script>

<template>
    <Head title="Link account" />

    <template v-if="account">
        <div class="flex flex-col gap-2 text-center text-sm">
            <p>Link {{ account.provider }} to this account:</p>
            <p class="font-semibold break-words">{{ account.name }}</p>
            <p class="break-all">{{ account.email }}</p>
        </div>

        <Form
            v-slot="{ processing }"
            v-bind="OAuthLinkController.store.form({ token })"
            class="flex flex-col inert:pointer-events-none"
            disable-while-processing
        >
            <Submit
                :label="`Continue with ${account.provider}`"
                full-width
                :processing="processing"
            />
        </Form>
    </template>

    <div v-else class="flex flex-col gap-4 text-center text-sm">
        <p>Link expired. Ask for a new one.</p>
        <p><TextLink href="/" label="Go to Many Notes" /></p>
    </div>
</template>
