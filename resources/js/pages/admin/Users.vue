<script setup lang="ts">
import { destroy } from '@/actions/App/Http/Controllers/Admin/OAuthLinkTokenController';
import Menu from '@/components/menu/Menu.vue';
import MenuItem from '@/components/menu/MenuItem.vue';
import NotificationMenu from '@/components/menu/NotificationMenu.vue';
import UserMenu from '@/components/menu/UserMenu.vue';
import OAuthLinkModal from '@/components/modal/OAuthLinkModal.vue';
import PasswordResetLinkModal from '@/components/modal/PasswordResetLinkModal.vue';
import RequestConfirmationModal from '@/components/modal/RequestConfirmationModal.vue';
import UserEmailModal from '@/components/modal/UserEmailModal.vue';
import { useModalManager } from '@/composables/useModalManager';
import EllipsisVertical from '@/icons/EllipsisVertical.vue';
import Link from '@/icons/Link.vue';
import Lock from '@/icons/Lock.vue';
import PencilSquare from '@/icons/PencilSquare.vue';
import Trash from '@/icons/Trash.vue';
import { reloadWithLoading } from '@/inertia/reloadWithLoading';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useSettingStore } from '@/stores/setting';
import { OAuthProviderOption, PendingLink, UserListItem } from '@/types';
import { formatExtendedDate } from '@/utils/time';
import { Head } from '@inertiajs/vue3';

defineOptions({ layout: AuthLayout });

defineProps<{
    users: UserListItem[];
    providers: OAuthProviderOption[];
}>();

const { openModal } = useModalManager();
const settingStore = useSettingStore();

const roleLabels: Record<string, string> = {
    ADMIN: 'Admin',
    SUPER_ADMIN: 'Super admin',
};

const passwordLabel = (user: UserListItem): string => {
    if (!user.has_password) {
        return 'No password';
    }

    return user.password_verified_at ? 'Password verified' : 'Password not verified';
};

const openEditEmail = (user: UserListItem) => {
    openModal(UserEmailModal, {
        title: 'Edit email',
        userId: user.id,
        userEmail: user.email,
    });
};

const openPasswordResetLink = (user: UserListItem) => {
    openModal(PasswordResetLinkModal, {
        title: 'Password reset link',
        userId: user.id,
        userName: user.name,
        userEmail: user.email,
    });
};

const openLinkAccount = (user: UserListItem, providers: OAuthProviderOption[]) => {
    openModal(OAuthLinkModal, {
        title: 'Link account',
        userId: user.id,
        userName: user.name,
        providers,
    });
};

const openCancelLinkConfirmation = (user: UserListItem, pendingLink: PendingLink) => {
    openModal(RequestConfirmationModal, {
        title: 'Cancel link',
        url: destroy.url({ user: user.id, oauthLinkToken: pendingLink.id }),
        method: 'delete',
        content: `Cancel the ${pendingLink.provider} link for ${user.name}?`,
        successMessage: 'Link cancelled',
        onSuccess: () => {
            reloadWithLoading({ only: ['users'] });
        },
    });
};
</script>

<template>
    <Head title="Users" />

    <Teleport defer to="#app-header">
        <div class="flex items-center gap-3"></div>

        <div class="flex items-center gap-3">
            <NotificationMenu />

            <UserMenu />
        </div>
    </Teleport>

    <div class="flex min-w-0 flex-1 flex-col">
        <div class="p-4 text-lg font-semibold">Users</div>
        <ul class="mb-4 flex flex-grow flex-col overflow-y-auto px-4">
            <li
                v-for="user in users"
                :key="user.id"
                class="border-light-base-300 dark:border-base-500 flex flex-col gap-1 border-b pt-3 pb-4 last:border-b-0"
            >
                <div class="flex items-center justify-between gap-3">
                    <span class="truncate font-semibold" :title="user.name">{{ user.name }}</span>
                    <div class="flex shrink-0 items-center gap-2">
                        <span v-if="roleLabels[user.role]" class="text-xs">
                            {{ roleLabels[user.role] }}
                        </span>
                        <Menu v-if="user.can_manage" type="dropdown">
                            <template #trigger>
                                <EllipsisVertical class="h-5 w-5" />
                            </template>

                            <template #default="{ closeMenu }">
                                <div class="min-w-[10rem] whitespace-nowrap">
                                    <MenuItem
                                        label="Edit email"
                                        :icon="PencilSquare"
                                        @click="
                                            closeMenu();
                                            openEditEmail(user);
                                        "
                                    />
                                    <MenuItem
                                        v-if="settingStore.local_auth_enabled"
                                        label="Password reset link"
                                        :icon="Lock"
                                        @click="
                                            closeMenu();
                                            openPasswordResetLink(user);
                                        "
                                    />
                                    <MenuItem
                                        v-if="providers.length > 0"
                                        label="Link account"
                                        :icon="Link"
                                        @click="
                                            closeMenu();
                                            openLinkAccount(user, providers);
                                        "
                                    />
                                    <MenuItem
                                        v-for="pendingLink in user.pending_links"
                                        :key="pendingLink.id"
                                        :label="`Cancel ${pendingLink.provider} link`"
                                        :icon="Trash"
                                        @click="
                                            closeMenu();
                                            openCancelLinkConfirmation(user, pendingLink);
                                        "
                                    />
                                </div>
                            </template>
                        </Menu>
                    </div>
                </div>
                <span class="truncate text-sm" :title="user.email">{{ user.email }}</span>
                <div
                    class="text-light-base-700 dark:text-base-400 flex flex-wrap justify-between gap-x-3 gap-y-1 text-xs"
                >
                    <span>
                        {{
                            user.linked_providers.length > 0
                                ? user.linked_providers.join(', ')
                                : 'No linked accounts'
                        }}
                    </span>
                    <span
                        :title="
                            user.password_verified_at
                                ? formatExtendedDate(user.password_verified_at)
                                : undefined
                        "
                    >
                        {{ passwordLabel(user) }}
                    </span>
                </div>
                <span
                    v-for="pendingLink in user.pending_links"
                    :key="pendingLink.id"
                    class="text-light-base-700 dark:text-base-400 text-xs"
                >
                    {{ pendingLink.provider }} link expires
                    {{ formatExtendedDate(pendingLink.expires_at) }}
                </span>
            </li>
        </ul>
    </div>
</template>
