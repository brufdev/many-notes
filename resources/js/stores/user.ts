import { User } from '@/types';
import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useUserStore = defineStore('user', () => {
    const name = ref<string | null>(null);
    const email = ref<string | null>(null);
    const hasPassword = ref(false);

    function setUser(user: User | null) {
        name.value = user?.name ?? null;
        email.value = user?.email ?? null;
        hasPassword.value = user?.has_password ?? false;
    }

    return { name, email, hasPassword, setUser };
});
