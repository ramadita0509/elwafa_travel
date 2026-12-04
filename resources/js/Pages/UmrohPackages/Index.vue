<script setup>
import { router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import UmrohPackageCard from '@/Components/UmrohPackageCard.vue';

const props = defineProps({
    packages: Object,
    filters: Object,
    months: Array,
});

const filterByMonth = (month) => {
    const { month: _previous, ...otherFilters } = props.filters;

    router.get(route('umroh-packages.index'), month ? { ...otherFilters, month } : otherFilters, { preserveState: true, preserveScroll: true });
};

const chipClass = (active) => active
    ? 'bg-gold-400 text-brand-950'
    : 'bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/20';
</script>

<template>
    <AppLayout title="Paket Umroh">
        <section class="bg-brand-950">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <h1 class="text-3xl font-extrabold tracking-tight text-white">Paket Umroh</h1>
                <p class="mt-1 text-brand-100/80">Harga per jamaah sesuai tipe kamar. Pilih bulan keberangkatan:</p>
                <div class="mt-5 flex flex-wrap gap-2">
                    <button type="button" class="rounded-full px-4 py-1.5 text-sm font-semibold transition" :class="chipClass(!props.filters.month)" @click="filterByMonth(null)">Semua</button>
                    <button
                        v-for="month in months"
                        :key="month.value"
                        type="button"
                        class="rounded-full px-4 py-1.5 text-sm font-semibold transition"
                        :class="chipClass(props.filters.month === month.value)"
                        @click="filterByMonth(month.value)"
                    >
                        {{ month.label }}
                    </button>
                </div>
            </div>
        </section>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div v-if="packages.data.length" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <UmrohPackageCard v-for="item in packages.data" :key="item.id" :umroh-package="item" />
            </div>
            <div v-else class="rounded-3xl border border-dashed border-ink-300 bg-white p-12 text-center">
                <p class="font-semibold text-ink-700">Belum ada paket untuk bulan ini.</p>
            </div>

            <div class="mt-10">
                <Pagination :meta="packages.meta" />
            </div>
        </div>
    </AppLayout>
</template>
