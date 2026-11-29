<script setup lang="ts">
import { store } from '@/actions/App/Http/Controllers/Admin/OAuthLinkTokenController';
import OneTimeUrl from '@/components/ui/OneTimeUrl.vue';
import SecondaryButton from '@/components/ui/SecondaryButton.vue';
import { useRequest } from '@/composables/useRequest';
import { reloadWithLoading } from '@/inertia/reloadWithLoading';
import { OAuthProviderOption } from '@/types';
import { computed, ref } from 'vue';

const props = defineProps<{
    userId: number;
    userName: string;
    providers: OAuthProviderOption[];
}>();

const request = useRequest<{ provider: string; lifetime: number }>({
    provider: '',
    lifetime: 15,
});

const lifetimes = [
    { value: 15, label: '15 minutes' },
    { value: 60, label: '1 hour' },
    { value: 1440, label: '24 hours' },
];

const url = ref('');
const lifetimeLabel = computed(
    () => lifetimes.find(lifetime => lifetime.value === request.lifetime)?.label
);

const createLink = (provider: string) => {
    request.provider = provider;
    request.post<{ url: string }>(store.url({ user: props.userId }), {
        onSuccess: payload => {
            url.value = payload.url;
            reloadWithLoading({ only: ['users'] });
        },
    });
};
</script>

<template>
    <div
        v-if="url === ''"
        class="flex flex-col gap-3 inert:pointer-events-none"
        :inert="request.processing"
    >
        <label class="flex flex-col gap-2 text-base font-medium">
            <span>Valid for</span>
            <select
                v-model="request.lifetime"
                name="lifetime"
                class="bg-light-base-50 dark:bg-base-900 text-light-base-900 dark:text-base-100 border-light-base-300 dark:border-base-500 focus:border-light-base-600 dark:focus:border-base-400 block w-full rounded-lg border py-1.5 pl-2 focus:ring-0 focus:outline focus:outline-0"
            >
                <option v-for="lifetime in lifetimes" :key="lifetime.value" :value="lifetime.value">
                    {{ lifetime.label }}
                </option>
            </select>
        </label>
        <span class="text-sm">Choose a provider for {{ userName }}</span>
        <div class="flex flex-wrap gap-2 pb-1">
            <SecondaryButton
                v-for="provider in providers"
                :key="provider.value"
                @click="createLink(provider.value)"
            >
                {{ provider.name }}
            </SecondaryButton>
        </div>
    </div>
    <OneTimeUrl v-else :url="url">
        <p>Send it to {{ userName }}. Works once, for {{ lifetimeLabel }}.</p>
    </OneTimeUrl>
</template>
