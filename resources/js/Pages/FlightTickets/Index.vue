<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import FlightSearchForm from '@/Components/FlightSearchForm.vue';
import FlightTicketCard from '@/Components/FlightTicketCard.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({
    tickets: Object,
    filters: Object,
    searchOptions: Object,
});
</script>

<template>
    <AppLayout title="Tiket Pesawat Grup">
        <section class="bg-brand-950">
            <div class="mx-auto max-w-7xl px-4 pb-20 pt-10 sm:px-6 lg:px-8">
                <h1 class="text-3xl font-extrabold tracking-tight text-white">Tiket Pesawat Grup</h1>
                <p class="mt-1 text-brand-100/80">Seat dari blok PNR grup, harga per orang sudah termasuk pajak.</p>
            </div>
        </section>

        <div class="mx-auto -mt-12 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white p-5 shadow-lg ring-1 ring-stone-200">
                <FlightSearchForm :options="searchOptions" :filters="filters" />
            </div>

            <p class="mt-8 text-sm text-stone-500">{{ tickets.meta.total }} tiket ditemukan</p>

            <div v-if="tickets.data.length" class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <FlightTicketCard v-for="ticket in tickets.data" :key="ticket.id" :ticket="ticket" />
            </div>
            <div v-else class="mt-4 rounded-3xl border border-dashed border-stone-300 bg-white p-12 text-center">
                <p class="font-semibold text-stone-700">Tidak ada tiket yang cocok.</p>
                <p class="mt-1 text-sm text-stone-500">Coba ubah kota atau bulan keberangkatan.</p>
            </div>

            <div class="mt-10">
                <Pagination :meta="tickets.meta" />
            </div>
        </div>
    </AppLayout>
</template>
