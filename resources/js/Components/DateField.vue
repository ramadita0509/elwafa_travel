<script setup>
import { computed, useId } from 'vue';
import { formatDate } from '@/format';

const model = defineModel({ type: String, default: '' });

const props = defineProps({
    label: String,
    placeholder: { type: String, default: 'Pilih tanggal' },
    hint: String,
    min: String,
    max: String,
});

const id = useId();
const display = computed(() => (model.value ? formatDate(model.value, { day: 'numeric', month: 'short', year: 'numeric' }) : props.placeholder));
const weekday = computed(() => (model.value ? formatDate(model.value, { weekday: 'long' }) : props.hint));

const openPicker = (event) => event.target.showPicker?.();
</script>

<template>
    <div class="flex flex-col gap-1.5">
        <label :for="id" class="text-[13px] font-semibold text-ink-500">{{ label }}</label>
        <div class="relative rounded-xl border border-ink-300 bg-white px-3.5 py-3 transition focus-within:border-brand-700 focus-within:ring-2 focus-within:ring-brand-700/20 hover:border-brand-400">
            <span class="block truncate text-base font-bold text-ink-900">{{ display }}</span>
            <span class="block truncate text-[13px] text-ink-500">{{ weekday }}</span>
            <svg class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-ink-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M16 3v4M8 3v4M3 10h18" /></svg>
            <input :id="id" v-model="model" type="date" :min="min" :max="max" class="absolute inset-0 h-full w-full cursor-pointer border-0 opacity-0" @click="openPicker">
        </div>
    </div>
</template>
