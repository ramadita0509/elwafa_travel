<script setup>
import { reactive } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    options: Object,
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    origin: props.filters.origin ?? '',
    destination: props.filters.destination ?? '',
    month: props.filters.month ?? '',
    airline: props.filters.airline ?? '',
});

const search = () => {
    const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value));

    router.get(route('flight-tickets.index'), query, { preserveState: true });
};

const selectClass = 'mt-1 block w-full rounded-xl border-stone-200 bg-stone-50 text-sm font-medium text-stone-800 focus:border-brand-500 focus:ring-brand-500';
</script>

<template>
    <form class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_1fr_auto] lg:items-end" @submit.prevent="search">
        <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">
            Dari
            <select v-model="form.origin" :class="selectClass">
                <option value="">Semua kota</option>
                <option v-for="option in options.origins" :key="option.code" :value="option.code">{{ option.label }}</option>
            </select>
        </label>
        <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">
            Ke
            <select v-model="form.destination" :class="selectClass">
                <option value="">Semua tujuan</option>
                <option v-for="option in options.destinations" :key="option.code" :value="option.code">{{ option.label }}</option>
            </select>
        </label>
        <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">
            Bulan berangkat
            <select v-model="form.month" :class="selectClass">
                <option value="">Semua bulan</option>
                <option v-for="option in options.months" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
        </label>
        <label class="text-xs font-semibold uppercase tracking-wide text-stone-500">
            Maskapai
            <select v-model="form.airline" :class="selectClass">
                <option value="">Semua maskapai</option>
                <option v-for="option in options.airlines" :key="option.code" :value="option.code">{{ option.label }}</option>
            </select>
        </label>
        <button type="submit" class="h-[42px] rounded-xl bg-gold-400 px-6 text-sm font-bold text-brand-950 shadow-sm transition hover:bg-gold-300 sm:col-span-2 lg:col-span-1">
            Cari Tiket
        </button>
    </form>
</template>
