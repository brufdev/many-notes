<script setup lang="ts">
import DemoEndedModal from '@/components/modal/DemoEndedModal.vue';
import ModalManager from '@/components/modal/ModalManager.vue';
import DemoBanner from '@/components/ui/DemoBanner.vue';
import Toast from '@/components/toast/Toast.vue';
import Spinner from '@/icons/Spinner.vue';
import { useDemoCountdown } from '@/composables/useDemoCountdown';
import { useModalManager } from '@/composables/useModalManager';
import { useToast } from '@/composables/useToast';
import { useLayoutStore } from '@/stores/layout';
import { useNotificationStore } from '@/stores/notification';
import { useSettingStore } from '@/stores/setting';
import { hydrateStoresFromPageProps } from '@/inertia/hydrateStores';
import { AppNotification } from '@/types';
import { usePage } from '@inertiajs/vue3';
import { useEcho, useEchoNotification } from '@laravel/echo-vue';
import { computed, ref, watch } from 'vue';
import AppLayout from './AppLayout.vue';

const page = usePage();
const layoutStore = useLayoutStore();
const notificationStore = useNotificationStore();
const settingStore = useSettingStore();
const { createToast } = useToast();
const { openModal } = useModalManager();

watch(
    () => page.props.app,
    () => hydrateStoresFromPageProps(page.props),
    { immediate: true }
);

watch(
    () => page.flash,
    flash => {
        if (flash.status) {
            createToast(flash.status, 'success');
        }

        if (flash.error) {
            createToast(flash.error, 'error');
        }
    },
    { immediate: true }
);

const isDemoBannerClosed = ref(false);
const { label: demoEndsIn, hasEnded: hasDemoEnded } = useDemoCountdown(
    settingStore.demo?.ends_in ?? null
);

watch(
    hasDemoEnded,
    hasEnded => {
        if (hasEnded) {
            openModal(DemoEndedModal, { title: 'Your demo has ended', persistent: true });
        }
    },
    { immediate: true }
);

const userId = computed(() => page.props.app?.user?.id ?? 0);

useEchoNotification<{ data: AppNotification }>(`User.${userId.value}`, ({ data }) => {
    notificationStore.addNotification(data);
});

useEcho<{ data: { notification_id: string } }>(
    `User.${userId.value}`,
    'NotificationDeletedEvent',
    ({ data }) => {
        notificationStore.removeNotification(data.notification_id);
    }
);
</script>

<template>
    <AppLayout>
        <DemoBanner
            v-if="(demoEndsIn || settingStore.demo?.sponsor) && !isDemoBannerClosed"
            :ends-in="demoEndsIn"
            :sponsor="settingStore.demo?.sponsor ?? null"
            @close="isDemoBannerClosed = true"
        />

        <header
            class="bg-light-base-200 dark:bg-base-800 text-light-base-950 dark:text-base-50 border-light-base-300 dark:border-base-500 border-b print:hidden"
        >
            <div id="app-header" class="flex justify-between px-4 py-5"></div>
        </header>

        <main class="bg-light-base-50 dark:bg-base-900 relative flex flex-1 overflow-hidden">
            <slot />
        </main>

        <div
            v-if="layoutStore.isAppLoading"
            class="bg-light-base-50 dark:bg-base-900 fixed inset-0 z-40 opacity-50"
        >
            <div class="flex h-full items-center justify-center">
                <Spinner class="h-5 w-5 animate-spin" />
            </div>
        </div>

        <ModalManager />

        <Toast />
    </AppLayout>
</template>
