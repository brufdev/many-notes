import { reloadWithLoading, type ReloadWithLoadingOptions } from '@/inertia/reloadWithLoading';
import { onMounted } from 'vue';

function isLoadedFromHistory(): boolean {
    const navigation = performance.getEntriesByType('navigation')[0];

    return navigation instanceof PerformanceNavigationTiming && navigation.type === 'back_forward';
}

let pendingHistoryReload = isLoadedFromHistory();

globalThis.addEventListener('popstate', () => {
    pendingHistoryReload = true;
});

export function useReloadOnPopstate(options?: ReloadWithLoadingOptions) {
    onMounted(() => {
        if (pendingHistoryReload) {
            pendingHistoryReload = false;
            reloadWithLoading(options);
        }
    });
}
