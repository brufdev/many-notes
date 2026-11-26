import { AdminEditableSettings, Settings } from '@/types/settings';
import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useSettingStore = defineStore('setting', () => {
    const local_auth_enabled = ref<boolean | null>(null);
    const oauth_enabled = ref<boolean | null>(null);
    const registration = ref<boolean | null>(null);
    const auto_update_check = ref<boolean | null>(null);

    function setSettings(settings: Settings | null) {
        local_auth_enabled.value = settings?.local_auth_enabled ?? null;
        oauth_enabled.value = settings?.oauth_enabled ?? null;
        registration.value = settings?.registration ?? null;
        auto_update_check.value = settings?.auto_update_check ?? null;
    }

    function updateSettings(settings: AdminEditableSettings) {
        registration.value = settings.registration;
        auto_update_check.value = settings.auto_update_check;
    }

    return {
        local_auth_enabled,
        oauth_enabled,
        registration,
        auto_update_check,
        setSettings,
        updateSettings,
    };
});
