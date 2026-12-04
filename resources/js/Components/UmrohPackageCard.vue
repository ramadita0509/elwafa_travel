<script setup>
import { Link } from '@inertiajs/vue3';
import HotelStars from '@/Components/HotelStars.vue';
import { formatDate, formatRupiah } from '@/format';

defineProps({
    umrohPackage: Object,
});
</script>

<template>
    <Link
        :href="route('umroh-packages.show', umrohPackage.id)"
        class="group flex flex-col overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-gold-300"
    >
        <div class="relative bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950 px-5 pb-5 pt-6 text-white">
            <div class="absolute -right-6 -top-6 size-28 rounded-full bg-gold-400/20" />
            <p class="text-xs font-semibold uppercase tracking-widest text-gold-300">{{ umrohPackage.duration_days }} hari · {{ umrohPackage.airline.name }}</p>
            <h3 class="mt-2 text-lg font-bold leading-snug">{{ umrohPackage.name }}</h3>
            <p class="mt-1 text-sm text-brand-100">Berangkat {{ formatDate(umrohPackage.departure_date) }} dari {{ umrohPackage.departure_airport.city ?? umrohPackage.departure_airport.code }}</p>
        </div>

        <div class="flex flex-1 flex-col gap-3 p-5 text-sm">
            <div v-if="umrohPackage.hotel_makkah.name" class="flex items-center justify-between gap-2">
                <span class="text-stone-500">Makkah</span>
                <span class="flex items-center gap-1.5 text-end font-medium text-stone-700">{{ umrohPackage.hotel_makkah.name }} <HotelStars :count="umrohPackage.hotel_makkah.stars" /></span>
            </div>
            <div v-if="umrohPackage.hotel_madinah.name" class="flex items-center justify-between gap-2">
                <span class="text-stone-500">Madinah</span>
                <span class="flex items-center gap-1.5 text-end font-medium text-stone-700">{{ umrohPackage.hotel_madinah.name }} <HotelStars :count="umrohPackage.hotel_madinah.stars" /></span>
            </div>

            <div class="mt-auto flex items-end justify-between border-t border-dashed border-stone-200 pt-4">
                <p :class="umrohPackage.available_seats <= 5 ? 'font-semibold text-red-600' : 'text-stone-500'">Sisa {{ umrohPackage.available_seats }} kursi</p>
                <div class="text-end">
                    <p class="text-xs text-stone-500">mulai</p>
                    <p class="text-lg font-extrabold text-brand-700">{{ formatRupiah(umrohPackage.starting_price) }}</p>
                </div>
            </div>
        </div>
    </Link>
</template>
