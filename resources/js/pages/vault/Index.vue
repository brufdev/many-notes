<script setup lang="ts">
import { destroy } from '@/actions/App/Http/Controllers/VaultController';
import Menu from '@/components/menu/Menu.vue';
import MenuItem from '@/components/menu/MenuItem.vue';
import NotificationMenu from '@/components/menu/NotificationMenu.vue';
import UserMenu from '@/components/menu/UserMenu.vue';
import RequestConfirmationModal from '@/components/modal/RequestConfirmationModal.vue';
import VaultCreateModal from '@/components/modal/VaultCreateModal.vue';
import VaultEditModal from '@/components/modal/VaultEditModal.vue';
import VaultImportModal from '@/components/modal/VaultImportModal.vue';
import { useDownload } from '@/composables/useDownload';
import { useModalManager } from '@/composables/useModalManager';
import { useToast } from '@/composables/useToast';
import ArrowDownTray from '@/icons/ArrowDownTray.vue';
import ArrowUpTray from '@/icons/ArrowUpTray.vue';
import EllipsisVertical from '@/icons/EllipsisVertical.vue';
import PencilSquare from '@/icons/PencilSquare.vue';
import Plus from '@/icons/Plus.vue';
import Trash from '@/icons/Trash.vue';
import UserGroup from '@/icons/UserGroup.vue';
import { reloadWithLoading } from '@/inertia/reloadWithLoading';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { exportMethod } from '@/routes/vaults';
import { VaultListItem } from '@/types/vault';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useEcho } from '@laravel/echo-vue';
import { computed, watch } from 'vue';

defineOptions({ layout: AuthLayout });

defineProps<{
    visibleVaults: VaultListItem[];
}>();

const page = usePage();
const { openModal } = useModalManager();
const { createToast } = useToast();
const { error, download } = useDownload();

const userId = computed(() => page.props.app?.user?.id);

watch(error, message => {
    if (typeof message === 'string' && message.trim().length > 0) {
        createToast(message, 'error');
    }
});

const formatDate = (date: string): string => {
    return new Date(date).toLocaleString('en-US', {
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    });
};

const openDeleteVaultConfirmation = (vaultId: number) => {
    openModal(RequestConfirmationModal, {
        title: 'Delete vault',
        url: destroy.url({ vault: vaultId }),
        method: 'delete',
        content: 'Are you sure you want to delete this vault?',
        successMessage: 'Vault deleted',
        onSuccess: () => {
            reloadWithLoading({ only: ['visibleVaults'] });
        },
    });
};

useEcho(`User.${userId.value}`, 'VaultListUpdatedEvent', () => {
    reloadWithLoading({ only: ['visibleVaults'] });
});
</script>

<template>
    <Head title="Vaults" />

    <Teleport defer to="#app-header">
        <div class="flex items-center gap-3"></div>

        <div class="flex items-center gap-3">
            <NotificationMenu />

            <UserMenu />
        </div>
    </Teleport>

    <div class="flex min-w-0 flex-1 flex-col">
        <div class="mx-auto flex w-full max-w-4xl items-center justify-between p-4">
            <div class="text-lg font-semibold">My vaults</div>
            <div class="flex items-center gap-3">
                <button
                    type="button"
                    title="Import vault"
                    @click="
                        openModal(VaultImportModal, {
                            title: 'Import vault',
                        })
                    "
                >
                    <ArrowUpTray class="h-5 w-5" />
                </button>

                <button
                    type="button"
                    title="Create vault"
                    @click="
                        openModal(VaultCreateModal, {
                            title: 'Create vault',
                        })
                    "
                >
                    <Plus class="h-5 w-5" />
                </button>
            </div>
        </div>
        <div class="mb-4 flex-grow overflow-y-auto">
            <div class="mx-auto flex w-full max-w-4xl flex-col px-4">
                <template v-if="visibleVaults">
                    <div
                        v-for="vault in visibleVaults"
                        :key="vault.id"
                        class="border-light-base-300 dark:border-base-500 items-center border-b pt-3 pb-4 last:border-b-0"
                    >
                        <div class="flex w-full items-center justify-between">
                            <Link
                                class="hover:text-primary-600 dark:hover:text-primary-300 flex flex-grow flex-col gap-2"
                                :href="'/vaults/' + vault.id"
                                :title="vault.name"
                            >
                                <span class="flex-grow truncate">
                                    {{ vault.name }}
                                </span>
                                <span
                                    class="text-light-base-700 dark:text-base-200 truncate text-xs"
                                >
                                    Updated on {{ formatDate(vault.updated_at) }}
                                </span>
                            </Link>
                            <div class="flex items-center justify-center gap-2">
                                <span
                                    v-if="vault.accepted_collaborators_count > 0"
                                    title="This vault has collaborators"
                                >
                                    <UserGroup class="h-[1.1rem] w-[1.1rem]" />
                                </span>

                                <Menu type="dropdown">
                                    <template #trigger>
                                        <EllipsisVertical class="h-5 w-5" />
                                    </template>

                                    <template #default="{ closeMenu }">
                                        <div class="min-w-[10rem]">
                                            <MenuItem
                                                v-if="vault.created_by === userId"
                                                label="Edit"
                                                :icon="PencilSquare"
                                                @click="
                                                    closeMenu();
                                                    openModal(VaultEditModal, {
                                                        title: 'Edit vault',
                                                        id: vault.id,
                                                        name: vault.name,
                                                        onSuccess: () => {
                                                            reloadWithLoading({
                                                                only: ['visibleVaults'],
                                                            });
                                                        },
                                                    });
                                                "
                                            />
                                            <MenuItem
                                                label="Export"
                                                :icon="ArrowDownTray"
                                                @click="
                                                    closeMenu();
                                                    download(
                                                        exportMethod.url({
                                                            vault: vault.id,
                                                        })
                                                    );
                                                "
                                            />
                                            <MenuItem
                                                v-if="vault.created_by === userId"
                                                label="Delete"
                                                :icon="Trash"
                                                @click="
                                                    closeMenu();
                                                    openDeleteVaultConfirmation(vault.id);
                                                "
                                            />
                                        </div>
                                    </template>
                                </Menu>
                            </div>
                        </div>
                    </div>
                </template>
                <div v-else class="items-center pt-3 pb-4">
                    <p>You have no vaults yet.</p>
                </div>
            </div>
        </div>
    </div>
</template>
