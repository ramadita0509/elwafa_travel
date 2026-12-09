<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FlightResultRow from '@/Components/FlightResultRow.vue';
import FlightSearchForm from '@/Components/FlightSearchForm.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDate, formatRupiahShort } from '@/format';

const props = defineProps({
    tickets: Object,
    filters: Object,
    searchOptions: Object,
    facets: Object,
    group: { type: Object, default: null },
});

const listUrl = computed(() => props.group
    ? route('catalog.group', props.group.region ? { slug: props.group.region } : {})
    : route('flight-tickets.index'));
const regionUrl = (slug) => route('catalog.group', slug ? { slug } : {});

const BASE_FILTERS = ['origin', 'destination', 'month', 'date_from', 'date_to', 'passengers'];
const STOPS = [
    { value: 'direct', label: 'Langsung' },
    { value: 'transit', label: 'Transit' },
];
const TRIP_TYPES = [
    { value: '', label: 'Semua' },
    { value: 'round_trip', label: 'Pulang pergi' },
    { value: 'one_way', label: 'Sekali jalan' },
];
const SORTS = [
    { value: 'cheapest', label: 'Termurah' },
    { value: 'earliest', label: 'Paling awal' },
    { value: 'seats', label: 'Sisa seat terbanyak' },
];

const page = usePage();
const hasRoute = computed(() => Boolean(props.filters.origin || props.filters.destination));
const editingSearch = ref(!hasRoute.value);
const showingFilters = ref(false);

const airportLabel = (list, code, fallback) => list.find((airport) => airport.code === code)?.label ?? code ?? fallback;
const originLabel = computed(() => airportLabel(props.searchOptions.origins, props.filters.origin, 'Semua kota'));
const destinationLabel = computed(() => airportLabel(props.searchOptions.destinations, props.filters.destination, 'Semua tujuan'));

const shortDate = (date) => formatDate(date, { day: 'numeric', month: 'short', year: 'numeric' });
const periodLabel = computed(() => {
    const { date_from: from, date_to: to, month } = props.filters;

    if (from || to) {
        return `${from ? shortDate(from) : 'Hari ini'} – ${to ? shortDate(to) : 'seterusnya'}`;
    }

    return props.searchOptions.months.find((option) => option.value === month)?.label ?? 'Semua tanggal';
});
const tripTypeLabel = computed(() => TRIP_TYPES.find((type) => type.value === (props.filters.trip_type ?? ''))?.label.replace('Semua', 'Semua tipe'));

const whatsappUrl = computed(() => {
    const digits = (page.props.company?.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');

    return digits ? `https://wa.me/${digits}` : null;
});

/** Reload the results with some filters changed; empty values drop out of the URL. */
const apply = (changes) => {
    const query = Object.fromEntries(
        Object.entries({ ...props.filters, ...changes })
            .filter(([, value]) => value !== null && value !== undefined && value !== '' && !(Array.isArray(value) && value.length === 0)),
    );

    router.get(listUrl.value, query, { preserveScroll: true, preserveState: true, only: ['tickets', 'filters', 'facets'] });
};

const resetFilters = () => {
    router.get(listUrl.value, Object.fromEntries(BASE_FILTERS.filter((key) => props.filters[key]).map((key) => [key, props.filters[key]])), { preserveScroll: true });
};

/**
 * A checkbox group where nothing chosen means everything is shown: every box reads as ticked,
 * and the last ticked box cannot be cleared.
 */
const checkboxGroup = (key, allValues) => {
    const selected = computed(() => props.filters[key] ?? []);
    const isChecked = (value) => selected.value.length === 0 || selected.value.includes(value);
    const isLastChecked = (value) => isChecked(value) && (selected.value.length === 1 || allValues.value.length === 1);
    const toggle = (value) => {
        const current = selected.value.length ? selected.value : allValues.value;
        const next = current.includes(value) ? current.filter((item) => item !== value) : [...current, value];

        apply({ [key]: next.length === allValues.value.length ? [] : next, page: null });
    };

    return { isChecked, isLastChecked, toggle };
};

const airlineCodes = computed(() => props.facets.airlines.map((airline) => airline.code));
const airlineFilter = checkboxGroup('airlines', airlineCodes);
const stopFilter = checkboxGroup('stops', computed(() => STOPS.map((stop) => stop.value)));

const PRICE_STEP = 100_000;
const priceMin = computed(() => Math.floor(props.facets.price.min / PRICE_STEP) * PRICE_STEP);
const priceMax = computed(() => Math.ceil(props.facets.price.max / PRICE_STEP) * PRICE_STEP);
const maxPrice = ref(Number(props.filters.max_price ?? priceMax.value));
watch(() => [props.filters.max_price, priceMax.value], () => {
    maxPrice.value = Number(props.filters.max_price ?? priceMax.value);
});
const applyMaxPrice = () => apply({ max_price: maxPrice.value >= priceMax.value ? null : maxPrice.value, page: null });

const hasSidebarFilters = computed(() => ['airlines', 'stops', 'trip_type', 'max_price'].some((key) => {
    const value = props.filters[key];

    return Array.isArray(value) ? value.length > 0 : Boolean(value);
}));

const currentSort = computed(() => props.filters.sort ?? 'cheapest');
const stripLabel = (date) => formatDate(date, { weekday: 'short', day: 'numeric', month: 'short' });
</script>

<template>
    <AppLayout :title="group ? group.title : 'Tiket Pesawat Grup'">
        <section class="bg-brand-950 text-white">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-5 sm:px-6 lg:px-8">
                <p v-if="group" class="w-full text-xs font-bold uppercase tracking-[0.2em] text-gold-300">{{ group.title }}</p>
                    <h1 class="flex flex-wrap items-center gap-3 text-xl font-extrabold sm:text-2xl">
                        <span :class="filters.origin ? 'text-white' : 'text-gold-300'">{{ originLabel }}</span>
                        <svg class="size-5 text-gold-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        <span :class="filters.destination ? 'text-white' : 'text-gold-300'">{{ destinationLabel }}</span>
                    </h1>
                <p class="text-sm text-brand-200">{{ periodLabel }} · {{ filters.passengers ?? (group ? 'Semua' : 1) }} {{ group ? 'pax' : 'penumpang' }} · {{ tripTypeLabel }}</p>
                <button type="button" class="ms-auto rounded-[10px] border border-white/40 px-4 py-2 text-sm font-bold hover:bg-white/10" :aria-expanded="editingSearch" @click="editingSearch = !editingSearch">
                    {{ editingSearch ? 'Tutup' : 'Ubah pencarian' }}
                </button>
            </div>
        </section>

        <section v-if="editingSearch" class="border-b border-ink-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                <FlightSearchForm :options="searchOptions" :filters="filters" :search-url="listUrl" :group="!!group" />
            </div>
        </section>

        <nav v-if="group" class="border-b border-ink-200 bg-white" aria-label="Wilayah tiket group">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-2 px-4 py-3 sm:px-6 lg:px-8">
                <span class="me-1 text-sm font-semibold text-ink-500">Wilayah:</span>
                <Link
                    v-for="option in [{ slug: null, name: 'Semua' }, ...group.regions]"
                    :key="option.slug ?? 'all'"
                    :href="regionUrl(option.slug)"
                    :data="Object.fromEntries(Object.entries(filters).filter(([key, value]) => ['origin', 'date_from', 'date_to', 'passengers'].includes(key) && value))"
                    class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 transition"
                    :class="group.region === option.slug ? 'bg-brand-700 text-white ring-brand-700' : 'text-ink-700 ring-ink-200 hover:ring-brand-300'"
                >{{ option.name }}</Link>
            </div>
        </nav>

        <nav v-if="facets.dates.length" class="border-b border-ink-200 bg-white" aria-label="Tanggal keberangkatan">
            <div class="mx-auto flex max-w-7xl overflow-x-auto px-4 sm:px-6 lg:px-8">
                <button
                    type="button"
                    class="min-w-32 shrink-0 border-b-2 px-4 py-2.5 text-center"
                    :class="!filters.date ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-700 hover:text-brand-700'"
                    @click="apply({ date: null, page: null })"
                >
                    <span class="block text-sm font-bold">Semua tanggal</span>
                    <span class="block text-xs text-ink-500">{{ facets.total }} jadwal</span>
                </button>
                <button
                    v-for="day in facets.dates"
                    :key="day.date"
                    type="button"
                    class="min-w-32 shrink-0 border-b-2 px-4 py-2.5 text-center"
                    :class="filters.date === day.date ? 'border-brand-700 text-brand-700' : 'border-transparent text-ink-700 hover:text-brand-700'"
                    @click="apply({ date: day.date, page: null })"
                >
                    <span class="block text-sm font-bold">{{ stripLabel(day.date) }}</span>
                    <span class="block text-xs text-ink-500">{{ formatRupiahShort(day.lowest_price) }}</span>
                </button>
            </div>
        </nav>

        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[15rem_minmax(0,1fr)] lg:px-8">
            <aside :class="showingFilters ? 'block' : 'hidden lg:block'">
                <div class="space-y-6 rounded-2xl border border-ink-200 bg-white p-5 lg:sticky lg:top-24">
                    <div class="flex items-center justify-between">
                        <h2 class="font-bold">Filter</h2>
                        <button v-if="hasSidebarFilters" type="button" class="text-xs font-bold text-brand-700 hover:text-brand-900" @click="resetFilters">Reset</button>
                    </div>

                    <fieldset v-if="facets.airlines.length">
                        <legend class="mb-2 text-sm font-bold">Maskapai</legend>
                        <label v-for="airline in facets.airlines" :key="airline.code" class="flex items-center gap-2.5 py-1.5 text-sm">
                            <input
                                type="checkbox"
                                class="size-4 rounded border-ink-300 text-brand-700 focus:ring-brand-700"
                                :checked="airlineFilter.isChecked(airline.code)"
                                :disabled="airlineFilter.isLastChecked(airline.code)"
                                @change="airlineFilter.toggle(airline.code)"
                            >
                            <span class="flex-1">{{ airline.name }}</span>
                            <span class="text-xs text-ink-500">{{ airline.count }}</span>
                        </label>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-bold">Tipe perjalanan</legend>
                        <label v-for="tripType in TRIP_TYPES" :key="tripType.value" class="flex items-center gap-2.5 py-1.5 text-sm">
                            <input
                                type="radio"
                                name="trip_type"
                                class="size-4 border-ink-300 text-brand-700 focus:ring-brand-700"
                                :checked="(filters.trip_type ?? '') === tripType.value"
                                @change="apply({ trip_type: tripType.value, page: null })"
                            >
                            {{ tripType.label }}
                        </label>
                    </fieldset>

                    <fieldset>
                        <legend class="mb-2 text-sm font-bold">Transit</legend>
                        <label v-for="stop in STOPS" :key="stop.value" class="flex items-center gap-2.5 py-1.5 text-sm">
                            <input
                                type="checkbox"
                                class="size-4 rounded border-ink-300 text-brand-700 focus:ring-brand-700"
                                :checked="stopFilter.isChecked(stop.value)"
                                :disabled="stopFilter.isLastChecked(stop.value)"
                                @change="stopFilter.toggle(stop.value)"
                            >
                            {{ stop.label }}
                        </label>
                    </fieldset>

                    <fieldset v-if="priceMax > priceMin">
                        <legend class="mb-2 flex w-full justify-between text-sm font-bold">
                            Harga maksimal
                        </legend>
                        <p class="mb-2 text-sm font-semibold text-brand-900">{{ formatRupiahShort(maxPrice) }}</p>
                        <input
                            v-model.number="maxPrice"
                            type="range"
                            class="w-full accent-brand-700"
                            :min="priceMin"
                            :max="priceMax"
                            :step="PRICE_STEP"
                            aria-label="Harga maksimal per orang"
                            @change="applyMaxPrice"
                        >
                        <div class="flex justify-between text-xs text-ink-500">
                            <span>{{ formatRupiahShort(priceMin) }}</span>
                            <span>{{ formatRupiahShort(priceMax) }}</span>
                        </div>
                    </fieldset>
                </div>
            </aside>

            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm text-ink-600"><span class="font-bold text-ink-900">{{ tickets.meta.total }} jadwal</span> tersedia · {{ filters.date ? shortDate(filters.date) : periodLabel }}</p>
                    <button type="button" class="rounded-full border border-ink-200 bg-white px-3.5 py-1.5 text-[13px] font-semibold lg:hidden" :aria-expanded="showingFilters" @click="showingFilters = !showingFilters">
                        {{ showingFilters ? 'Sembunyikan filter' : 'Filter' }}
                    </button>
                    <div class="ms-auto flex flex-wrap gap-2" role="group" aria-label="Urutkan">
                        <button
                            v-for="sort in SORTS"
                            :key="sort.value"
                            type="button"
                            class="rounded-full border px-3.5 py-1.5 text-[13px] font-semibold"
                            :class="currentSort === sort.value ? 'border-brand-700 bg-brand-100 text-brand-900' : 'border-ink-200 bg-white text-ink-700 hover:border-brand-400'"
                            :aria-pressed="currentSort === sort.value"
                            @click="apply({ sort: sort.value === 'cheapest' ? null : sort.value, page: null })"
                        >
                            {{ sort.label }}
                        </button>
                    </div>
                </div>

                <div v-if="tickets.data.length" class="mt-4 space-y-3">
                    <FlightResultRow v-for="ticket in tickets.data" :key="ticket.id" :ticket="ticket" />
                </div>
                <div v-else class="mt-4 rounded-2xl border border-dashed border-ink-300 bg-white p-12 text-center">
                    <p class="font-semibold text-ink-700">Tidak ada jadwal yang cocok.</p>
                    <p class="mt-1 text-sm text-ink-500">Coba perluas rentang tanggal atau kurangi filter.</p>
                </div>

                <div class="mt-6">
                    <Pagination :meta="tickets.meta" />
                </div>

                <div class="mt-6 flex items-start gap-3 rounded-xl border border-gold-200 bg-gold-50 px-4 py-3 text-sm text-ink-700">
                    <svg class="mt-0.5 size-4 shrink-0 text-gold-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9" /><path d="M12 8v4M12 16h.01" /></svg>
                    <p>
                        Tidak menemukan jadwal yang cocok?
                        <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="font-bold text-brand-700 hover:text-brand-900">Hubungi kami via WhatsApp</a>
                        <template v-else>Hubungi kami</template>,
                        kami bantu carikan seat dari PNR grup lain.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
