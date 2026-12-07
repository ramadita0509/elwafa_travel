<script setup>
import { useId } from 'vue';

const model = defineModel({ type: [String, Number], default: '' });

defineProps({
    label: { type: String, default: 'Penumpang' },
    placeholder: { type: String, default: 'Semua' },
    hint: String,
    unit: { type: String, default: 'pax' },
    min: { type: Number, default: 1 },
    max: Number,
});

const id = useId();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-[13px] font-semibold text-ink-500">{{ label }}</label>
        <div class="rounded-xl border border-ink-300 bg-white px-3.5 py-3 transition focus-within:border-brand-700 focus-within:ring-2 focus-within:ring-brand-700/20 hover:border-brand-400">
            <div class="flex items-baseline gap-1.5">
                <input
                    :id="id"
                    v-model="model"
                    type="number"
                    inputmode="numeric"
                    :min="min"
                    :max="max"
                    :placeholder="placeholder"
                    class="w-full min-w-0 border-0 bg-transparent p-0 text-base font-bold text-ink-900 placeholder:text-ink-900 focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                >
                <span class="shrink-0 text-sm font-semibold text-ink-500">{{ unit }}</span>
            </div>
            <span class="block truncate text-[13px] text-ink-500">{{ hint }}</span>
        </div>
    </div>
</template>
