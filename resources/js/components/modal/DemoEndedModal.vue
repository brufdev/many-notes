<script setup lang="ts">
import Submit from '@/components/form/Submit.vue';
import { login, logout } from '@/routes';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

const processing = ref(false);

const handleSubmit = () => {
    router.post(
        logout.url(),
        {},
        {
            onStart: () => (processing.value = true),
            // Expired session
            onHttpException: () => {
                window.location.assign(login.url());

                return false;
            },
            onFinish: () => (processing.value = false),
        }
    );
};
</script>

<template>
    <form
        class="flex flex-col gap-6 inert:pointer-events-none"
        :inert="processing"
        @submit.prevent="handleSubmit"
    >
        <p>You can start a new demo from the login page.</p>
        <div class="flex justify-end py-1">
            <Submit label="Back to login" autofocus :processing="processing" />
        </div>
    </form>
</template>
