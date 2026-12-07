<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FlightItinerary from '@/Components/FlightItinerary.vue';
import GroupTicketTerms from '@/Components/GroupTicketTerms.vue';
import TicketKindBadge from '@/Components/TicketKindBadge.vue';
import SoldOutStamp from '@/Components/SoldOutStamp.vue';
import { formatDate, formatDateShort, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const priceRows = computed(() => [
    { label: 'Dewasa', note: '12 tahun ke atas', price: props.ticket.prices.adult },
    { label: 'Anak', note: '2–11 tahun', price: props.ticket.prices.child },
    { label: 'Bayi', note: 'di bawah 2 tahun', price: props.ticket.prices.infant },
]);
</script>

<template>
    <AppLayout :title="`${ticket.airline.name} ${ticket.origin.code}–${ticket.destination.code}`">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="ticket.group_region ? route('catalog.group', { slug: ticket.group_region }) : route('flight-tickets.index')" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← {{ ticket.group_region ? `Semua Tiket Group ${ticket.group_region_name}` : 'Semua tiket pesawat' }}</Link>

            <div class="relative mt-4 grid gap-6 lg:grid-cols-[1fr_360px]">
                <SoldOutStamp v-if="ticket.sold_out" size="lg" />
                <div class="space-y-6">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 font-extrabold text-brand-800">{{ ticket.airline.code }}</span>
                            <div>
                                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900">
                                    {{ ticket.origin.city ?? ticket.origin.code }} → {{ ticket.destination.city ?? ticket.destination.code }}
                                </h1>
                                <p class="text-ink-500">{{ ticket.airline.name }} · {{ ticket.trip_type.label }} · {{ ticket.cabin_class }}</p>
                                <TicketKindBadge :ticket="ticket" class="mt-1.5" />
                            </div>
                        </div>

                        <FlightItinerary :ticket="ticket" class="mt-6" />

                        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-ink-500">Transit</dt>
                                <dd class="font-semibold">{{ ticket.transit ?? 'Langsung' }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-500">Bagasi</dt>
                                <dd class="font-semibold">{{ ticket.baggage_kg ? `${ticket.baggage_kg} kg` : '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-500">Kelas</dt>
                                <dd class="font-semibold">{{ ticket.cabin_class }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-500">Batas pelunasan</dt>
                                <dd class="font-semibold">{{ ticket.payment_deadline ? formatDateShort(ticket.payment_deadline) : '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-if="ticket.notes" class="rounded-3xl bg-gold-50 p-6 text-sm text-ink-700 ring-1 ring-gold-200">
                        <p class="font-bold text-ink-900">Catatan</p>
                        <p class="mt-2 whitespace-pre-line">{{ ticket.notes }}</p>
                    </div>

                    <GroupTicketTerms v-if="ticket.group_region" />
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-24">
                    <p v-if="ticket.min_pax" class="mb-3 rounded-xl bg-gold-50 px-3 py-2 text-sm font-semibold text-gold-800 ring-1 ring-gold-200">Tiket Group · minimal {{ ticket.min_pax }} pax</p>
                    <p class="text-sm font-semibold text-ink-500">Harga per orang</p>
                    <ul class="mt-3 divide-y divide-ink-100">
                        <li v-for="row in priceRows" :key="row.label" class="flex items-center justify-between py-3">
                            <div>
                                <p class="font-semibold text-ink-800">{{ row.label }}</p>
                                <p class="text-xs text-ink-500">{{ row.note }}</p>
                            </div>
                            <p class="font-extrabold" :class="row.price === null ? 'text-sm font-medium text-ink-400' : 'text-brand-700'">
                                {{ row.price === null ? 'Hubungi kami' : formatRupiah(row.price) }}
                            </p>
                        </li>
                    </ul>

                    <p class="mt-4 rounded-xl bg-ink-50 px-3 py-2 text-sm" :class="ticket.available_seats <= 5 ? 'font-semibold text-red-600' : 'text-ink-600'">
                        {{ ticket.sold_out ? 'Seat sudah habis' : `Sisa ${ticket.available_seats} seat` }}
                    </p>

                    <Link
                        v-if="ticket.is_bookable"
                        :href="route('flight-bookings.create', ticket.slug)"
                        class="mt-4 block rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800"
                    >
                        Pesan Sekarang
                    </Link>
                    <p v-else class="mt-4 rounded-2xl bg-ink-100 py-3 text-center font-semibold text-ink-500">{{ ticket.sold_out ? 'Sold out · tidak bisa dipesan' : 'Tidak tersedia' }}</p>
                    <p v-if="!$page.props.auth.user && ticket.is_bookable" class="mt-2 text-center text-xs text-ink-500">Anda akan diminta masuk atau daftar terlebih dahulu.</p>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
