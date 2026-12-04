<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import HotelStars from '@/Components/HotelStars.vue';
import { formatDate, formatDateShort, formatRupiah } from '@/format';

defineProps({
    umrohPackage: Object,
});
</script>

<template>
    <AppLayout :title="umrohPackage.name">
        <section class="bg-gradient-to-br from-brand-800 via-brand-900 to-brand-950">
            <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
                <Link :href="route('umroh-packages.index')" class="text-sm font-semibold text-gold-300 hover:text-gold-200">← Semua paket</Link>
                <p class="mt-4 text-xs font-semibold uppercase tracking-widest text-gold-300">{{ umrohPackage.code }}</p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">{{ umrohPackage.name }}</h1>
                <p class="mt-2 text-brand-100">
                    {{ umrohPackage.duration_days }} hari · {{ formatDate(umrohPackage.departure_date) }} – {{ formatDate(umrohPackage.return_date) }}
                </p>
            </div>
        </section>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
                <div class="space-y-6">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-for="hotel in [{ city: 'Makkah', ...umrohPackage.hotel_makkah }, { city: 'Madinah', ...umrohPackage.hotel_madinah }]" :key="hotel.city" class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                            <p class="text-xs font-semibold uppercase tracking-wide text-stone-500">Hotel {{ hotel.city }}</p>
                            <p class="mt-1 font-bold text-stone-900">{{ hotel.name ?? 'Akan diinformasikan' }}</p>
                            <HotelStars :count="hotel.stars" class="mt-1" />
                        </div>
                    </div>

                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Perjalanan</h2>
                        <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                            <div>
                                <dt class="text-stone-500">Maskapai</dt>
                                <dd class="font-semibold">{{ umrohPackage.airline.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-stone-500">Berangkat dari</dt>
                                <dd class="font-semibold">{{ umrohPackage.departure_airport.city ?? umrohPackage.departure_airport.code }} ({{ umrohPackage.departure_airport.code }})</dd>
                            </div>
                            <div v-if="umrohPackage.route">
                                <dt class="text-stone-500">Rute</dt>
                                <dd class="font-semibold">{{ umrohPackage.route }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-if="umrohPackage.includes.length || umrohPackage.excludes.length" class="grid gap-4 sm:grid-cols-2">
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                            <h2 class="font-bold text-stone-900">Termasuk</h2>
                            <ul class="mt-3 space-y-2 text-sm">
                                <li v-for="item in umrohPackage.includes" :key="item" class="flex gap-2"><span class="text-brand-600">✓</span>{{ item }}</li>
                            </ul>
                        </div>
                        <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                            <h2 class="font-bold text-stone-900">Tidak termasuk</h2>
                            <ul class="mt-3 space-y-2 text-sm">
                                <li v-for="item in umrohPackage.excludes" :key="item" class="flex gap-2"><span class="text-red-500">✕</span>{{ item }}</li>
                            </ul>
                        </div>
                    </div>

                    <div v-if="umrohPackage.notes" class="rounded-3xl bg-gold-50 p-6 text-sm text-stone-700 ring-1 ring-gold-200">
                        <p class="font-bold text-stone-900">Catatan</p>
                        <p class="mt-2 whitespace-pre-line">{{ umrohPackage.notes }}</p>
                    </div>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-stone-500">Harga per jamaah</p>
                    <ul class="mt-3 space-y-2">
                        <li v-for="room in umrohPackage.room_prices" :key="room.value">
                            <Link
                                v-if="umrohPackage.is_bookable"
                                :href="route('umroh-bookings.create', { umrohPackage: umrohPackage.id, kamar: room.value })"
                                class="flex items-center justify-between rounded-2xl px-4 py-3 ring-1 ring-stone-200 transition hover:bg-brand-50 hover:ring-brand-300"
                            >
                                <span class="font-semibold text-stone-800">{{ room.label }}</span>
                                <span class="font-extrabold text-brand-700">{{ formatRupiah(room.price) }}</span>
                            </Link>
                            <div v-else class="flex items-center justify-between rounded-2xl px-4 py-3 ring-1 ring-stone-200">
                                <span class="font-semibold text-stone-800">{{ room.label }}</span>
                                <span class="font-extrabold text-stone-500">{{ formatRupiah(room.price) }}</span>
                            </div>
                        </li>
                    </ul>

                    <dl class="mt-4 space-y-1 rounded-xl bg-stone-50 px-3 py-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-stone-500">Sisa kursi</dt>
                            <dd :class="umrohPackage.available_seats <= 5 ? 'font-semibold text-red-600' : 'font-semibold'">{{ umrohPackage.available_seats }}</dd>
                        </div>
                        <div v-if="umrohPackage.down_payment" class="flex justify-between">
                            <dt class="text-stone-500">Uang muka</dt>
                            <dd class="font-semibold">{{ formatRupiah(umrohPackage.down_payment) }}</dd>
                        </div>
                        <div v-if="umrohPackage.payment_deadline" class="flex justify-between">
                            <dt class="text-stone-500">Batas pelunasan</dt>
                            <dd class="font-semibold">{{ formatDateShort(umrohPackage.payment_deadline) }}</dd>
                        </div>
                    </dl>

                    <Link
                        v-if="umrohPackage.is_bookable"
                        :href="route('umroh-bookings.create', umrohPackage.id)"
                        class="mt-4 block rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800"
                    >
                        Daftar Sekarang
                    </Link>
                    <p v-else class="mt-4 rounded-2xl bg-stone-100 py-3 text-center font-semibold text-stone-500">Tidak tersedia</p>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
