<script setup lang="ts">
import NotificationMenu from '@/components/menu/NotificationMenu.vue';
import UserMenu from '@/components/menu/UserMenu.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { UserListItem } from '@/types';
import { formatExtendedDate } from '@/utils/time';
import { Head } from '@inertiajs/vue3';

defineOptions({ layout: AuthLayout });

defineProps<{
    users: UserListItem[];
}>();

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
                    <span v-if="roleLabels[user.role]" class="shrink-0 text-xs">
                        {{ roleLabels[user.role] }}
                    </span>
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
            </li>
        </ul>
    </div>
</template>
