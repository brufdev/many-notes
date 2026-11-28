<script setup lang="ts">
import Menu from '@/components/menu/Menu.vue';
import MenuDivider from '@/components/menu/MenuDivider.vue';
import MenuItem from '@/components/menu/MenuItem.vue';
import AboutModal from '@/components/modal/AboutModal.vue';
import HelpModal from '@/components/modal/HelpModal.vue';
import LinkedAccountsModal from '@/components/modal/LinkedAccountsModal.vue';
import PasswordEditModal from '@/components/modal/PasswordEditModal.vue';
import ProfileEditModal from '@/components/modal/ProfileEditModal.vue';
import SettingEditModal from '@/components/modal/SettingEditModal.vue';
import Avatar from '@/components/ui/Avatar.vue';
import { useModalManager } from '@/composables/useModalManager';
import { useTheme } from '@/composables/useTheme';
import { useTiptapPreferences } from '@/composables/useTiptapPreferences';
import ArrowUpTray from '@/icons/ArrowUpTray.vue';
import CircleStack from '@/icons/CircleStack.vue';
import Cog6Tooth from '@/icons/Cog6Tooth.vue';
import InformationCircle from '@/icons/InformationCircle.vue';
import Link from '@/icons/Link.vue';
import Lock from '@/icons/Lock.vue';
import MessageCircleQuestionMark from '@/icons/MessageCircleQuestionMark.vue';
import Moon from '@/icons/Moon.vue';
import Spellcheck from '@/icons/Spellcheck.vue';
import User from '@/icons/User.vue';
import UserGroup from '@/icons/UserGroup.vue';
import { index as usersIndex } from '@/routes/admin/users';
import { logout } from '@/routes/index';
import { index } from '@/routes/vaults';
import { useSettingStore } from '@/stores/setting';
import { useUserStore } from '@/stores/user';
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const { isDark, toggleTheme } = useTheme();
const { openModal } = useModalManager();
const settingStore = useSettingStore();
const userStore = useUserStore();
const { isSpellcheckEnabled, toggleSpellcheck } = useTiptapPreferences();

const user = computed(() => page.props.app?.user);
const metadata = computed(() => page.props.app?.metadata);

const avatarName = computed(() => {
    const words = (userStore.name ?? '').split(' ');
    let avatarName = words[0].charAt(0).toUpperCase();

    if (words.length > 1) {
        avatarName += words[words.length - 1].charAt(0).toUpperCase();
    }

    return avatarName;
});
</script>

<template>
    <Menu type="dropdown">
        <template #trigger>
            <User class="h-5 w-5" />

            <span
                v-if="metadata?.update_available"
                class="bg-success-600 absolute top-0 right-0.5 block h-2 w-2 rounded-full"
            ></span>
        </template>

        <template #default="{ closeMenu }">
            <div class="w-[15rem]">
                <div class="flex items-center gap-3 px-2.5 pt-2.5 pb-3">
                    <Avatar
                        :class="
                            user?.role !== 'USER'
                                ? 'bg-primary-300 dark:bg-primary-600 text-light-base-50!'
                                : ''
                        "
                    >
                        {{ avatarName }}
                    </Avatar>
                    <span class="flex min-w-0 flex-col gap-0.5">
                        <span class="flex items-center gap-2.5">
                            <span
                                class="text-light-base-950/80 dark:text-base-50 truncate font-semibold"
                                :title="userStore.name ?? ''"
                            >
                                {{ userStore.name }}
                            </span>
                        </span>
                        <span
                            class="truncate text-xs text-gray-600 dark:text-gray-400"
                            :title="userStore.email ?? ''"
                        >
                            {{ userStore.email }}
                        </span>
                    </span>
                </div>

                <MenuDivider />

                <MenuItem
                    label="Profile"
                    :icon="User"
                    @click="
                        closeMenu();
                        openModal(ProfileEditModal, { title: 'Profile' });
                    "
                />

                <template v-if="settingStore.local_auth_enabled">
                    <MenuItem
                        label="Password"
                        :icon="Lock"
                        @click="
                            closeMenu();
                            openModal(PasswordEditModal, { title: 'Password' });
                        "
                    />
                </template>

                <template v-if="settingStore.oauth_enabled">
                    <MenuItem
                        label="Linked accounts"
                        :icon="Link"
                        @click="
                            closeMenu();
                            openModal(LinkedAccountsModal, { title: 'Linked accounts' });
                        "
                    />
                </template>

                <MenuItem label="Vaults" :icon="CircleStack" :href="index.url()" />

                <MenuItem
                    v-if="user?.role !== 'USER'"
                    label="Users"
                    :icon="UserGroup"
                    :href="usersIndex.url()"
                />

                <MenuItem
                    label="Settings"
                    :icon="Cog6Tooth"
                    @click="
                        closeMenu();
                        openModal(SettingEditModal, { title: 'Settings' });
                    "
                />

                <MenuDivider />

                <MenuItem @click="toggleTheme">
                    <span class="flex w-full items-center justify-between">
                        <span class="flex items-center gap-2">
                            <Moon class="h-4 w-4" />
                            Dark mode
                        </span>
                        <span
                            class="relative inline-flex h-5 w-10 items-center rounded-full transition-colors"
                            :class="
                                isDark
                                    ? 'bg-primary-300 dark:bg-primary-600'
                                    : 'bg-gray-300 dark:bg-gray-700'
                            "
                        >
                            <span
                                class="absolute h-4.5 w-4.5 transform rounded-full border border-gray-300 bg-white transition-all"
                                :class="
                                    isDark
                                        ? 'translate-x-5 border-white rtl:-translate-x-5'
                                        : 'translate-x-0 rtl:translate-x-0 dark:border-gray-600'
                                "
                            ></span>
                        </span>
                    </span>
                </MenuItem>

                <MenuItem @click="toggleSpellcheck">
                    <span class="flex w-full items-center justify-between">
                        <span class="flex items-center gap-2">
                            <Spellcheck class="h-4 w-4" />
                            Spellcheck
                        </span>
                        <span
                            class="relative inline-flex h-5 w-10 items-center rounded-full transition-colors"
                            :class="
                                isSpellcheckEnabled
                                    ? 'bg-primary-300 dark:bg-primary-600'
                                    : 'bg-gray-300 dark:bg-gray-700'
                            "
                        >
                            <span
                                class="absolute h-4.5 w-4.5 transform rounded-full border border-gray-300 bg-white transition-all"
                                :class="
                                    isSpellcheckEnabled
                                        ? 'translate-x-5 border-white rtl:-translate-x-5'
                                        : 'translate-x-0 rtl:translate-x-0 dark:border-gray-600'
                                "
                            ></span>
                        </span>
                    </span>
                </MenuItem>

                <MenuDivider />

                <MenuItem
                    label="Help"
                    :icon="MessageCircleQuestionMark"
                    @click="
                        closeMenu();
                        openModal(HelpModal, { title: 'Help' });
                    "
                />

                <MenuItem
                    :class="
                        metadata?.update_available ? 'text-success-600 dark:text-success-500' : ''
                    "
                    label="About"
                    :icon="InformationCircle"
                    @click="
                        closeMenu();
                        openModal(AboutModal, { title: 'About' });
                    "
                />

                <MenuDivider />

                <MenuItem
                    class="text-red-500 hover:bg-red-200/50 dark:text-red-400 dark:hover:bg-red-950/40"
                    label="Logout"
                    :icon="ArrowUpTray"
                    icon-class="rotate-90"
                    :href="logout.url()"
                    method="post"
                />
            </div>
        </template>
    </Menu>
</template>
