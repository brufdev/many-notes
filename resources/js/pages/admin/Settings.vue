<script setup lang="ts">
import { update } from '@/actions/App/Http/Controllers/Admin/SettingController';
import AdminPage from '@/components/admin/AdminPage.vue';
import CheckboxToggle from '@/components/form/CheckboxToggle.vue';
import { useReloadOnPopstate } from '@/composables/useReloadOnPopstate';
import { getStatusMessage } from '@/composables/useRequest';
import { useToast } from '@/composables/useToast';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { AdminEditableSettings } from '@/types/settings';
import { Head, router, usePage } from '@inertiajs/vue3';
import { useEcho, useSocketId } from '@laravel/echo-vue';
import { reactive } from 'vue';

defineOptions({ layout: AuthLayout });

defineProps<{
    settings: AdminEditableSettings;
}>();

const { createToast } = useToast();
const socketId = useSocketId();
const reviewSettings = usePage().flash.review_settings === true;

const saving = reactive<Record<keyof AdminEditableSettings, boolean>>({
    registration: false,
    auto_update_check: false,
});

const fail = (status?: number) => {
    createToast(getStatusMessage(status), 'error');

    return false;
};

const save = (name: keyof AdminEditableSettings, value: boolean) => {
    saving[name] = true;
    router
        .optimistic<{ settings: AdminEditableSettings }>(props => ({
            settings: { ...props.settings, [name]: value },
        }))
        .patch(
            update.url(),
            { [name]: value },
            {
                headers: socketId.value ? { 'X-Socket-Id': socketId.value } : {},
                preserveScroll: true,
                onError: () => fail(),
                onHttpException: response => fail(response.status),
                onNetworkError: () => fail(),
                onFinish: () => {
                    saving[name] = false;
                },
            }
        );
};

useEcho('Admin', 'SettingUpdatedEvent', () => {
    router.reload({ only: ['settings'] });
});

useReloadOnPopstate({ only: ['settings'] });
</script>

<template>
    <Head title="Settings" />

    <AdminPage>
        <div
            v-if="reviewSettings"
            class="border-primary-400 dark:border-primary-500 bg-primary-400/10 dark:bg-primary-500/10 mt-4 rounded-md border px-3 py-2 text-sm"
        >
            <p class="font-semibold">Registration is now disabled</p>
            <p>Review the settings below.</p>
        </div>
        <div class="divide-light-base-300 dark:divide-base-500 flex flex-col divide-y">
            <div class="py-4">
                <CheckboxToggle
                    :model-value="settings.registration"
                    name="registration"
                    :pending="saving.registration"
                    label="Registration"
                    description="Anyone can create an account"
                    @update:model-value="value => save('registration', value)"
                />
            </div>
            <div class="py-4">
                <CheckboxToggle
                    :model-value="settings.auto_update_check"
                    name="auto_update_check"
                    :pending="saving.auto_update_check"
                    label="Automatic update check"
                    description="Look for new versions daily"
                    @update:model-value="value => save('auto_update_check', value)"
                />
            </div>
        </div>
    </AdminPage>
</template>
