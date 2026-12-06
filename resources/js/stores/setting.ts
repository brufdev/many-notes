import { DemoSettings, Settings } from '@/types/settings';
import { defineStore } from 'pinia';
import { computed, ref } from 'vue';

export const useSettingStore = defineStore('setting', () => {
    const local_auth_enabled = ref<boolean | null>(null);
    const oauth_enabled = ref<boolean | null>(null);
    const demo = ref<DemoSettings | null>(null);
    const isDemo = computed(() => demo.value !== null);

    function setSettings(settings: Settings | null) {
        local_auth_enabled.value = settings?.local_auth_enabled ?? null;
        oauth_enabled.value = settings?.oauth_enabled ?? null;
        demo.value = settings?.demo ?? null;
    }

    return {
        local_auth_enabled,
        oauth_enabled,
        demo,
        isDemo,
        setSettings,
    };
});
