import { Settings } from '@/types/settings';
import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useSettingStore = defineStore('setting', () => {
    const local_auth_enabled = ref<boolean | null>(null);
    const oauth_enabled = ref<boolean | null>(null);

    function setSettings(settings: Settings | null) {
        local_auth_enabled.value = settings?.local_auth_enabled ?? null;
        oauth_enabled.value = settings?.oauth_enabled ?? null;
    }

    return {
        local_auth_enabled,
        oauth_enabled,
        setSettings,
    };
});
