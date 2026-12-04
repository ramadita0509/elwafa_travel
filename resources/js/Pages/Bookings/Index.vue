<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import { formatDateShort, formatDateTime, formatRupiah } from '@/format';

defineProps({
    bookings: Object,
});
</script>

<template>
    <AppLayout title="Booking Saya">
        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">Booking Saya</h1>

            <div v-if="bookings.data.length" class="mt-6 space-y-3">
                <Link
                    v-for="booking in bookings.data"
                    :key="booking.id"
                    :href="route('bookings.show', booking.code)"
                    class="flex flex-col gap-3 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:ring-brand-300 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-stone-500">{{ booking.code }}</span>
                            <BookingStatusBadge :status="booking.status" />
                        </div>
                        <p class="mt-1 font-bold text-stone-900">{{ booking.product?.title ?? 'Produk tidak tersedia' }}</p>
                        <p class="text-sm text-stone-500">
                            <template v-if="booking.product">Berangkat {{ formatDateShort(booking.product.departure_date) }} · </template>
                            {{ booking.adult_count + booking.child_count + booking.infant_count }} orang
                        </p>
                    </div>
                    <div class="sm:text-end">
                        <p class="text-lg font-extrabold text-brand-700">{{ formatRupiah(booking.amount_due) }}</p>
                        <p v-if="booking.status.value === 'pending_payment'" class="text-xs font-semibold text-gold-700">Bayar sebelum {{ formatDateTime(booking.expires_at) }}</p>
                    </div>
                </Link>
            </div>
            <div v-else class="mt-6 rounded-3xl border border-dashed border-stone-300 bg-white p-12 text-center">
                <p class="font-semibold text-stone-700">Belum ada booking.</p>
                <div class="mt-4 flex justify-center gap-3">
                    <Link :href="route('flight-tickets.index')" class="rounded-full bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Cari tiket</Link>
                    <Link :href="route('umroh-packages.index')" class="rounded-full px-4 py-2 text-sm font-semibold text-brand-700 ring-1 ring-brand-200">Lihat paket umroh</Link>
                </div>
            </div>

            <div class="mt-8">
                <Pagination :meta="bookings.meta" />
            </div>
        </div>
    </AppLayout>
</template>
