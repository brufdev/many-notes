<script setup lang="ts">
import NotificationMenu from '@/components/menu/NotificationMenu.vue';
import UserMenu from '@/components/menu/UserMenu.vue';
import { edit as editSettings } from '@/routes/admin/settings';
import { index as usersIndex } from '@/routes/admin/users';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const tabs = [
    { label: 'Settings', component: 'admin/Settings', href: editSettings.url() },
    { label: 'Users', component: 'admin/Users', href: usersIndex.url() },
];
</script>

<template>
    <Teleport defer to="#app-header">
        <div class="flex items-center gap-3"></div>

        <div class="flex items-center gap-3">
            <NotificationMenu />

            <UserMenu />
        </div>
    </Teleport>

    <div class="flex min-w-0 flex-1 flex-col">
        <div class="mx-auto w-full max-w-4xl px-4 pt-4">
            <div class="text-lg font-semibold">Admin</div>
            <nav
                class="border-light-base-300 dark:border-base-500 flex gap-4 border-b"
                aria-label="Admin"
            >
                <Link
                    v-for="tab in tabs"
                    :key="tab.component"
                    :href="tab.href"
                    :aria-current="page.component === tab.component ? 'page' : undefined"
                    :class="[
                        '-mb-px border-b-2 py-2 text-sm font-medium',
                        page.component === tab.component
                            ? 'border-primary-400 dark:border-primary-500'
                            : 'hover:border-light-base-600 dark:hover:border-base-400 border-transparent',
                    ]"
                >
                    {{ tab.label }}
                </Link>
            </nav>
        </div>
        <div class="mb-4 flex-grow overflow-y-auto">
            <div class="mx-auto w-full max-w-4xl px-4">
                <slot />
            </div>
        </div>
    </div>
</template>
