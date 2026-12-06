import { computed, onMounted, onUnmounted, ref } from 'vue';

export function formatDemoMinutes(minutes: number) {
    if (minutes < 60) {
        return `${minutes} min`;
    }

    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    return rest === 0 ? `${hours} h` : `${hours} h ${rest} min`;
}

export function useDemoCountdown(endsIn: number | null) {
    const endsAt = endsIn === null ? null : Date.now() + endsIn * 1000;
    const now = ref(Date.now());
    let timer: ReturnType<typeof setInterval> | undefined;

    onMounted(() => {
        timer = setInterval(() => (now.value = Date.now()), 1000);
    });

    onUnmounted(() => clearInterval(timer));

    const secondsLeft = computed(() =>
        endsAt === null ? null : Math.max(0, Math.ceil((endsAt - now.value) / 1000))
    );

    const label = computed(() => {
        if (secondsLeft.value === null) {
            return null;
        }

        return secondsLeft.value < 60
            ? 'under 1 min'
            : formatDemoMinutes(Math.ceil(secondsLeft.value / 60));
    });

    const hasEnded = computed(() => secondsLeft.value === 0);

    return { label, hasEnded };
}
