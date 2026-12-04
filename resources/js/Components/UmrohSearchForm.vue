<script setup>
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import SearchField from '@/Components/SearchField.vue';

const props = defineProps({
    options: Object,
    filters: { type: Object, default: () => ({}) },
});

const form = reactive({
    origin: props.filters.origin ?? '',
    month: props.filters.month ?? '',
    pilgrims: props.filters.pilgrims ? Number(props.filters.pilgrims) : 1,
});

const origins = computed(() => props.options.origins.map((airport) => ({ value: airport.code, label: airport.label })));
const months = computed(() => props.options.months.map((month) => ({ value: month.value, label: month.label, hint: `${month.count} paket` })));
const pilgrimOptions = Array.from({ length: 9 }, (_, index) => ({ value: index + 1, label: `${index + 1} orang`, hint: 'Pilih kamar saat pesan' }));

const search = () => {
    const query = Object.fromEntries(Object.entries(form).filter(([key, value]) => value && !(key === 'pilgrims' && value === 1)));

    router.get(route('umroh-packages.index'), query);
};
</script>

<template>
    <form class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[repeat(3,minmax(0,1fr))_auto]" @submit.prevent="search">
        <SearchField v-model="form.origin" label="Berangkat dari" :options="origins" placeholder="Semua bandara" hint="Bandara keberangkatan" />
        <SearchField v-model="form.month" label="Bulan keberangkatan" :options="months" placeholder="Semua bulan" hint="Semua program" />
        <SearchField v-model="form.pilgrims" label="Jamaah" :options="pilgrimOptions" />
        <button type="submit" class="flex h-16 items-center justify-center gap-2 rounded-xl bg-brand-700 px-6 text-base font-bold text-white transition hover:bg-brand-900 sm:col-span-2 lg:col-span-1">
            Cari Paket
        </button>
    </form>
</template>
