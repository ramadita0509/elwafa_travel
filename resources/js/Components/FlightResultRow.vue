<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatDate, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const lowSeats = computed(() => props.ticket.available_seats <= 5);
const flightNumbers = computed(() => [props.ticket.departure_flight_number, props.ticket.return_flight_number].filter(Boolean).join(' / '));
const chipDate = (date) => formatDate(date, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <article class="grid gap-4 rounded-2xl border border-ink-200 bg-white p-5 transition hover:shadow-[0_10px_30px_rgba(14,90,77,0.10)] md:grid-cols-[minmax(0,14.5rem)_minmax(0,1fr)_auto] md:items-center md:gap-6">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-[10px] bg-ink-150 text-[13px] font-extrabold text-brand-900">{{ ticket.airline.code }}</span>
            <div class="min-w-0">
                <Link :href="route('flight-tickets.show', ticket.id)" class="block truncate text-[15px] font-bold text-ink-900 hover:text-brand-700">{{ ticket.airline.name }}</Link>
                <p class="truncate text-xs text-ink-500">{{ flightNumbers }} · {{ ticket.cabin_class }}</p>
                <p class="truncate text-xs text-ink-500">PNR grup terkonfirmasi</p>
            </div>
        </div>

        <div class="min-w-0">
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-[22px] font-extrabold leading-tight">{{ ticket.departure_time }}</p>
                    <p class="text-xs font-semibold text-ink-500">{{ ticket.origin.code }}</p>
                </div>
                <div class="flex flex-1 flex-col items-center gap-1 text-[11px] text-ink-500">
                    <span>{{ ticket.trip_type.label }}</span>
                    <span class="h-0.5 w-full rounded bg-ink-300" />
                    <span>{{ ticket.transit ? `Transit ${ticket.transit}` : 'Langsung' }}</span>
                </div>
                <div class="text-end">
                    <p class="text-[22px] font-extrabold leading-tight">{{ ticket.arrival_time }}</p>
                    <p class="text-xs font-semibold text-ink-500">{{ ticket.destination.code }}</p>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-1.5 text-xs text-ink-600">
                <span class="rounded-md bg-ink-100 px-2 py-1">{{ chipDate(ticket.departure_date) }}</span>
                <span v-if="ticket.return_date" class="rounded-md bg-ink-100 px-2 py-1">Pulang {{ formatDate(ticket.return_date, { day: 'numeric', month: 'short', year: 'numeric' }) }}</span>
                <span v-if="ticket.baggage_kg" class="rounded-md bg-ink-100 px-2 py-1">Bagasi {{ ticket.baggage_kg }} kg</span>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-dashed border-ink-200 pt-4 md:flex-col md:items-end md:border-0 md:pt-0">
            <span
                class="order-first whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold md:order-none"
                :class="lowSeats ? 'bg-gold-100 text-gold-800' : 'bg-brand-100 text-brand-900'"
            >
                Sisa {{ ticket.available_seats }} seat
            </span>
            <p class="whitespace-nowrap text-xl font-extrabold text-brand-900">{{ formatRupiah(ticket.prices.adult) }}<span class="text-xs font-medium text-ink-500">/orang</span></p>
            <Link :href="route('flight-bookings.create', ticket.id)" class="rounded-[10px] bg-brand-700 px-6 py-2.5 text-sm font-bold text-white hover:bg-brand-900">Pilih</Link>
        </div>
    </article>
</template>
