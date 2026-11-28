<script setup lang="ts">
import { destroy, index, store } from '@/actions/App/Http/Controllers/LinkedAccountController';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useRequest } from '@/composables/useRequest';
import Spinner from '@/icons/Spinner.vue';
import Trash from '@/icons/Trash.vue';
import { useSettingStore } from '@/stores/setting';
import { useUserStore } from '@/stores/user';
import { LinkedAccount, OAuthProviderOption } from '@/types';
import { formatElapsedTime, formatExtendedDate } from '@/utils/time';
import { computed, onMounted, ref } from 'vue';
import RequestConfirmationModal from './RequestConfirmationModal.vue';

const settingStore = useSettingStore();
const userStore = useUserStore();
const { closeModal, openModal } = useModalManager();

const linkedAccounts = ref<LinkedAccount[]>([]);
const providers = ref<OAuthProviderOption[]>([]);
const isLoaded = ref(false);
const isRedirecting = ref(false);

const listRequest = useRequest({});
const linkRequest = useRequest<{ provider: string }>({ provider: '' });

const unlinkHint = computed(() => {
    if (!settingStore.local_auth_enabled) {
        return "You can't unlink your last account.";
    }

    return userStore.hasPassword
        ? 'Log in with your password to unlink.'
        : 'Set a password to unlink.';
});

onMounted(() => {
    listRequest.get<{ linked_accounts: LinkedAccount[]; providers: OAuthProviderOption[] }>(
        index.url(),
        {
            onFailure: () => closeModal(),
            onSuccess: payload => {
                linkedAccounts.value = payload.linked_accounts;
                providers.value = payload.providers;
                isLoaded.value = true;
            },
        }
    );
});

const linkAccount = (provider: string) => {
    linkRequest.provider = provider;
    linkRequest.post<{ url: string }>(store.url(), {
        onSuccess: payload => {
            isRedirecting.value = true;
            globalThis.location.assign(payload.url);
        },
    });
};

const unlinkAccount = (linkedAccount: LinkedAccount) => {
    openModal(RequestConfirmationModal, {
        title: 'Unlink account',
        url: destroy.url({ socialAccount: linkedAccount.id }),
        method: 'delete',
        content: 'Are you sure you want to unlink this account?',
        successMessage: 'Account unlinked',
    });
};
</script>

<template>
    <div v-if="!isLoaded" class="flex justify-center py-4">
        <Spinner class="h-5 w-5 animate-spin" />
    </div>
    <div
        v-else
        class="flex flex-col gap-6 inert:pointer-events-none"
        :inert="linkRequest.processing || isRedirecting"
    >
        <p v-if="linkedAccounts.length === 0">No linked accounts</p>
        <ul v-else>
            <li
                v-for="linkedAccount in linkedAccounts"
                :key="linkedAccount.id"
                class="border-light-base-300 dark:border-base-500 flex items-center gap-3 border-b py-3 first:pt-0 last:border-b-0"
            >
                <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                    <span class="font-semibold">{{ linkedAccount.provider }}</span>
                    <span
                        v-if="linkedAccount.email"
                        class="text-light-base-700 dark:text-base-400 truncate text-xs"
                        :title="linkedAccount.email"
                    >
                        {{ linkedAccount.email }}
                    </span>
                    <span
                        v-if="linkedAccount.last_used_at"
                        class="text-light-base-700 dark:text-base-400 text-xs"
                        :title="formatExtendedDate(linkedAccount.last_used_at)"
                    >
                        Last used {{ formatElapsedTime(linkedAccount.last_used_at) }} ago
                    </span>
                    <span
                        v-if="!linkedAccount.can_unlink"
                        class="text-light-base-700 dark:text-base-400 text-xs"
                    >
                        {{ unlinkHint }}
                    </span>
                </div>
                <button
                    v-if="linkedAccount.can_unlink"
                    type="button"
                    title="Unlink"
                    @click="unlinkAccount(linkedAccount)"
                >
                    <Trash class="h-4 w-4" />
                </button>
            </li>
        </ul>
        <div v-if="providers.length > 0" class="flex flex-col gap-3">
            <span class="text-sm">Link an account</span>
            <div class="flex flex-wrap gap-2 pb-1">
                <SecondaryButton
                    v-for="provider in providers"
                    :key="provider.value"
                    @click="linkAccount(provider.value)"
                >
                    {{ provider.name }}
                </SecondaryButton>
            </div>
        </div>
    </div>
</template>
