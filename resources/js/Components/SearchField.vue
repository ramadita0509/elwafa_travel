<script setup>
import { computed, useId } from 'vue';

const model = defineModel({ type: [String, Number], default: '' });

const props = defineProps({
    label: String,
    options: { type: Array, default: () => [] },
    placeholder: String,
    hint: String,
});

const id = useId();
const selected = computed(() => props.options.find((option) => String(option.value) === String(model.value)));
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-[13px] font-semibold text-ink-500">{{ label }}</label>
        <div class="relative rounded-xl border border-ink-300 bg-white px-3.5 py-3 transition focus-within:border-brand-700 focus-within:ring-2 focus-within:ring-brand-700/20 hover:border-brand-400">
            <span class="block truncate text-base font-bold text-ink-900">{{ selected?.label ?? placeholder }}</span>
            <span class="block truncate text-[13px] text-ink-500">{{ selected?.hint ?? hint }}</span>
            <svg class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.2 7.2a.75.75 0 0 1 1.06 0L10 10.94l3.74-3.74a.75.75 0 1 1 1.06 1.06l-4.27 4.27a.75.75 0 0 1-1.06 0L5.2 8.26a.75.75 0 0 1 0-1.06z" clip-rule="evenodd" /></svg>
            <select :id="id" v-model="model" class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                <option v-if="placeholder" value="">{{ placeholder }}</option>
                <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
        </div>
    </div>
</template>
