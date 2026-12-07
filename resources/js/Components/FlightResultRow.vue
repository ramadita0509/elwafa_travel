<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AirlineLogo from '@/Components/AirlineLogo.vue';
import SoldOutStamp from '@/Components/SoldOutStamp.vue';
import TicketKindBadge from '@/Components/TicketKindBadge.vue';
import { formatDate, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const lowSeats = computed(() => props.ticket.available_seats <= 5);
const flightNumbers = computed(() => [props.ticket.departure_flight_number, props.ticket.return_flight_number].filter(Boolean).join(' / '));
const chipDate = (date) => formatDate(date, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <article
        class="relative grid gap-4 overflow-hidden rounded-2xl border border-ink-200 bg-white p-5 transition md:grid-cols-[minmax(0,14.5rem)_minmax(0,1fr)_auto] md:items-center md:gap-6"
        :class="[ticket.sold_out ? 'bg-ink-50' : 'hover:shadow-[0_10px_30px_rgba(7,31,74,0.10)]', { 'border-l-4 border-l-gold-500': ticket.group_region }]"
    >
        <SoldOutStamp v-if="ticket.sold_out" />
        <div class="flex min-w-0 items-center gap-3">
            <AirlineLogo :airline="ticket.airline" class="h-11 w-16 shrink-0" />
            <div class="min-w-0">
                <Link :href="route('flight-tickets.show', ticket.slug)" class="block truncate text-[15px] font-bold text-ink-900 hover:text-brand-700">{{ ticket.airline.name }}</Link>
                <p class="truncate text-xs text-ink-500">{{ flightNumbers }} · {{ ticket.cabin_class }}</p>
                <TicketKindBadge :ticket="ticket" class="mt-1" />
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
                :class="ticket.sold_out ? 'bg-red-100 text-red-700' : lowSeats ? 'bg-gold-100 text-gold-800' : 'bg-brand-100 text-brand-900'"
            >
                {{ ticket.sold_out ? 'Seat habis' : `Sisa ${ticket.available_seats} seat` }}
            </span>
            <p class="whitespace-nowrap text-xl font-extrabold text-brand-900">{{ formatRupiah(ticket.prices.adult) }}<span class="text-xs font-medium text-ink-500">/orang</span></p>
            <span v-if="ticket.sold_out" class="cursor-not-allowed rounded-[10px] bg-ink-200 px-6 py-2.5 text-sm font-bold text-ink-500" aria-disabled="true">Habis</span>
            <Link v-else :href="route('flight-bookings.create', ticket.slug)" class="rounded-[10px] bg-brand-700 px-6 py-2.5 text-sm font-bold text-white hover:bg-brand-900">Pilih</Link>
        </div>
    </article>
</template>
