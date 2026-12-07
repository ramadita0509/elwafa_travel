<script setup>
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import DateField from '@/Components/DateField.vue';
import PaxField from '@/Components/PaxField.vue';
import SearchField from '@/Components/SearchField.vue';
import { toIsoDate } from '@/format';

const props = defineProps({
    searchUrl: { type: String, default: null },
    group: { type: Boolean, default: false },
    options: Object,
    filters: { type: Object, default: () => ({}) },
});

/** A month chosen elsewhere (the home page chips) opens as that month's date range. */
const monthRange = (month) => {
    if (!month) {
        return [null, null];
    }

    const [year, monthNumber] = month.split('-').map(Number);

    return [toIsoDate(new Date(year, monthNumber - 1, 1)), toIsoDate(new Date(year, monthNumber, 0))];
};

const [monthStart, monthEnd] = monthRange(props.filters.month);
const today = toIsoDate(new Date());

const form = reactive({
    origin: props.filters.origin ?? '',
    destination: props.filters.destination ?? '',
    date_from: props.filters.date_from ?? monthStart ?? '',
    date_to: props.filters.date_to ?? monthEnd ?? '',
    passengers: props.filters.passengers ? Number(props.filters.passengers) : (props.group ? '' : 1),
});

const airports = (list) => list.map((airport) => ({ value: airport.code, label: airport.label }));
/** Matches StoreBookingRequest::MAX_PASSENGERS, the most a search accepts. */
const maxPassengers = 200;
const lastDeparture = computed(() => props.options.last_departure ?? undefined);

const setDateFrom = (value) => {
    form.date_from = value;

    if (form.date_to && value && form.date_to < value) {
        form.date_to = value;
    }
};

const nextMonths = (months) => {
    const start = new Date();
    const end = new Date(start.getFullYear(), start.getMonth() + months, start.getDate());

    form.date_from = toIsoDate(start);
    form.date_to = toIsoDate(end);
};

const search = () => {
    const passengers = Math.min(Math.max(parseInt(form.passengers, 10) || 0, 0), maxPassengers);
    form.passengers = passengers || (props.group ? '' : 1);

    const query = Object.fromEntries(Object.entries(form).filter(([key, value]) => value && !(key === 'passengers' && value === 1)));

    router.get(props.searchUrl ?? route('flight-tickets.index'), query);
};
</script>

<template>
    <form @submit.prevent="search">
        <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[repeat(5,minmax(0,1fr))_auto]">
            <SearchField v-model="form.origin" label="Dari" :options="airports(options.origins)" placeholder="Semua kota" hint="Bandara asal" />
            <SearchField v-model="form.destination" label="Ke" :options="airports(options.destinations)" placeholder="Semua tujuan" hint="Bandara tujuan" />
            <DateField :model-value="form.date_from" label="Berangkat dari tanggal" placeholder="Hari ini" hint="Tanggal paling awal" :min="today" :max="lastDeparture" @update:model-value="setDateFrom" />
            <DateField v-model="form.date_to" label="Sampai tanggal" placeholder="Semua tanggal" hint="Tanggal paling akhir" :min="form.date_from || today" :max="lastDeparture" />
            <PaxField
                v-model="form.passengers"
                label="Penumpang"
                :unit="group ? 'pax' : 'orang'"
                :placeholder="group ? 'Semua' : '1'"
                :hint="group ? 'Tulis jumlah rombongan' : 'Dewasa & anak'"
                :max="maxPassengers"
            />
            <button type="submit" class="flex h-16 items-center justify-center gap-2 rounded-xl bg-brand-700 px-6 text-base font-bold text-white transition hover:bg-brand-900 sm:col-span-2 lg:col-span-1">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                Cari Tiket
            </button>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2 text-[13px]">
            <span class="font-semibold text-ink-500">Rentang cepat:</span>
            <button v-for="months in [1, 3, 6]" :key="months" type="button" class="rounded-full border border-ink-200 bg-white px-3 py-1 font-semibold text-ink-700 hover:border-brand-400 hover:text-brand-700" @click="nextMonths(months)">
                {{ months }} bulan ke depan
            </button>
            <button v-if="form.date_from || form.date_to" type="button" class="px-2 py-1 font-semibold text-ink-500 hover:text-brand-700" @click="form.date_from = ''; form.date_to = ''">
                Semua tanggal
            </button>
        </div>
    </form>
</template>
