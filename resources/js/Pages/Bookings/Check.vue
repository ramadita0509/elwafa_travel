<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import { formatDateShort, formatDateTime, formatRupiah } from '@/format';

defineProps({
    booking: Object,
});
</script>

<template>
    <AppLayout :title="`Status booking ${booking.code}`">
        <div class="mx-auto max-w-2xl px-6 py-10">
            <div class="rounded-2xl border border-ink-200 bg-white p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-ink-500">Kode booking</p>
                        <h1 class="font-mono text-2xl font-extrabold">{{ booking.code }}</h1>
                    </div>
                    <BookingStatusBadge :status="booking.status" />
                </div>

                <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
                    <div v-if="booking.product" class="sm:col-span-2">
                        <dt class="text-ink-500">Produk</dt>
                        <dd class="font-bold">{{ booking.product.title }}<template v-if="booking.product.departure_date"> · berangkat {{ formatDateShort(booking.product.departure_date) }}</template></dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">Penumpang</dt>
                        <dd class="font-bold">{{ booking.passenger_count }} orang</dd>
                    </div>
                    <div>
                        <dt class="text-ink-500">Total transfer</dt>
                        <dd class="font-bold text-brand-900">{{ formatRupiah(booking.amount_due) }}</dd>
                    </div>
                    <div v-if="booking.status.value === 'pending_payment'">
                        <dt class="text-ink-500">Batas bayar</dt>
                        <dd class="font-bold text-gold-800">{{ formatDateTime(booking.expires_at) }}</dd>
                    </div>
                    <div v-if="booking.paid_at">
                        <dt class="text-ink-500">Lunas pada</dt>
                        <dd class="font-bold">{{ formatDateTime(booking.paid_at) }}</dd>
                    </div>
                </dl>

                <div v-if="booking.status.value === 'pending_payment'" class="mt-6 rounded-xl border border-gold-200 bg-gold-50 p-4 text-sm text-gold-900">
                    Masuk ke akun yang dipakai saat memesan untuk melihat rekening tujuan dan mengunggah bukti transfer.
                    <Link :href="route('bookings.index')" class="mt-2 block font-bold text-brand-700">Masuk &amp; buka Pesanan Saya →</Link>
                </div>
            </div>
            <Link :href="route('home')" class="mt-4 inline-block text-sm font-semibold text-brand-700">← Kembali ke beranda</Link>
        </div>
    </AppLayout>
</template>
