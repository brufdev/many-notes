<script setup lang="ts">
const model = defineModel<boolean>({
    default: false,
});

defineProps<{
    name: string;
    label: string;
    description?: string;
    pending?: boolean;
}>();
</script>

<template>
    <label class="flex cursor-pointer items-center justify-between gap-4">
        <span class="flex min-w-0 flex-col gap-0.5">
            <span class="text-sm font-medium">{{ label }}</span>
            <span v-if="description" class="text-light-base-700 dark:text-base-400 text-xs">
                {{ description }}
            </span>
        </span>
        <input
            v-bind="$attrs"
            v-model="model"
            :name="name"
            type="checkbox"
            class="peer sr-only"
            :aria-disabled="pending"
            @click="event => pending && event.preventDefault()"
        />
        <div
            class="bg-light-base-600 dark:bg-base-500 peer after:bg-light-base-100 peer-checked:bg-primary-300 dark:peer-checked:bg-primary-600 peer-focus-visible:outline-primary-400 relative h-6 w-11 shrink-0 rounded-full peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 after:absolute after:start-[2px] after:top-[2px] after:h-5 after:w-5 after:rounded-full after:transition-all after:content-[''] peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full"
        ></div>
    </label>
</template>
