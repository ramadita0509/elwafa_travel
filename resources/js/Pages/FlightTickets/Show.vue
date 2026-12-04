<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatDate, formatDateShort, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const legs = computed(() => {
    const t = props.ticket;
    const result = [{
        label: 'Pergi',
        date: t.departure_date,
        flight: t.departure_flight_number,
        from: t.origin,
        to: t.destination,
        departs: t.departure_time,
        arrives: t.arrival_time,
    }];

    if (t.return_date) {
        result.push({
            label: 'Pulang',
            date: t.return_date,
            flight: t.return_flight_number,
            from: t.destination,
            to: t.origin,
            departs: t.return_departure_time,
            arrives: t.return_arrival_time,
        });
    }

    return result;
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
            <Link :href="route('flight-tickets.index')" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Semua tiket</Link>

            <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_360px]">
                <div class="space-y-6">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="grid size-12 place-items-center rounded-2xl bg-brand-50 font-extrabold text-brand-800">{{ ticket.airline.code }}</span>
                            <div>
                                <h1 class="text-2xl font-extrabold tracking-tight text-stone-900">
                                    {{ ticket.origin.city ?? ticket.origin.code }} → {{ ticket.destination.city ?? ticket.destination.code }}
                                </h1>
                                <p class="text-stone-500">{{ ticket.airline.name }} · {{ ticket.trip_type.label }} · {{ ticket.cabin_class }}</p>
                            </div>
                        </div>

                        <div class="mt-6 space-y-4">
                            <div v-for="leg in legs" :key="leg.label" class="rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-100">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                    <span class="rounded-full bg-brand-700 px-2.5 py-0.5 text-xs font-bold text-white">{{ leg.label }}</span>
                                    <span class="font-semibold text-stone-700">{{ formatDate(leg.date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                                    <span class="text-stone-500">{{ leg.flight }}</span>
                                </div>
                                <div class="mt-4 flex items-center gap-4">
                                    <div>
                                        <p class="text-2xl font-extrabold">{{ leg.departs }}</p>
                                        <p class="text-sm text-stone-500">{{ leg.from.code }} · {{ leg.from.name ?? leg.from.city }}</p>
                                    </div>
                                    <div class="h-px flex-1 border-t border-dashed border-stone-300" />
                                    <div class="text-end">
                                        <p class="text-2xl font-extrabold">{{ leg.arrives }}</p>
                                        <p class="text-sm text-stone-500">{{ leg.to.code }} · {{ leg.to.name ?? leg.to.city }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <dl class="mt-6 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            <div>
                                <dt class="text-stone-500">Transit</dt>
                                <dd class="font-semibold">{{ ticket.transit ?? 'Langsung' }}</dd>
                            </div>
                            <div>
                                <dt class="text-stone-500">Bagasi</dt>
                                <dd class="font-semibold">{{ ticket.baggage_kg ? `${ticket.baggage_kg} kg` : '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-stone-500">Kelas</dt>
                                <dd class="font-semibold">{{ ticket.cabin_class }}</dd>
                            </div>
                            <div>
                                <dt class="text-stone-500">Batas pelunasan</dt>
                                <dd class="font-semibold">{{ ticket.payment_deadline ? formatDateShort(ticket.payment_deadline) : '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div v-if="ticket.notes" class="rounded-3xl bg-gold-50 p-6 text-sm text-stone-700 ring-1 ring-gold-200">
                        <p class="font-bold text-stone-900">Catatan</p>
                        <p class="mt-2 whitespace-pre-line">{{ ticket.notes }}</p>
                    </div>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-stone-500">Harga per orang</p>
                    <ul class="mt-3 divide-y divide-stone-100">
                        <li v-for="row in priceRows" :key="row.label" class="flex items-center justify-between py-3">
                            <div>
                                <p class="font-semibold text-stone-800">{{ row.label }}</p>
                                <p class="text-xs text-stone-500">{{ row.note }}</p>
                            </div>
                            <p class="font-extrabold" :class="row.price === null ? 'text-sm font-medium text-stone-400' : 'text-brand-700'">
                                {{ row.price === null ? 'Hubungi kami' : formatRupiah(row.price) }}
                            </p>
                        </li>
                    </ul>

                    <p class="mt-4 rounded-xl bg-stone-50 px-3 py-2 text-sm" :class="ticket.available_seats <= 5 ? 'font-semibold text-red-600' : 'text-stone-600'">
                        Sisa {{ ticket.available_seats }} seat
                    </p>

                    <Link
                        v-if="ticket.is_bookable"
                        :href="route('flight-bookings.create', ticket.id)"
                        class="mt-4 block rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800"
                    >
                        Pesan Sekarang
                    </Link>
                    <p v-else class="mt-4 rounded-2xl bg-stone-100 py-3 text-center font-semibold text-stone-500">Tidak tersedia</p>
                    <p v-if="!$page.props.auth.user && ticket.is_bookable" class="mt-2 text-center text-xs text-stone-500">Anda akan diminta masuk atau daftar terlebih dahulu.</p>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
