<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatDate, formatDateShort, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const lowSeats = computed(() => props.ticket.available_seats <= 5);
const returnLabel = computed(() => props.ticket.return_date
    ? `Pulang ${formatDate(props.ticket.return_date, { day: 'numeric', month: 'short' })}`
    : 'Sekali jalan');
</script>

<template>
    <article class="flex flex-col gap-3.5 rounded-2xl border border-ink-200 bg-white p-[18px] transition hover:-translate-y-0.5 hover:shadow-[0_10px_30px_rgba(14,90,77,0.12)]">
        <div class="flex items-center justify-between gap-2">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid size-10 shrink-0 place-items-center rounded-[10px] bg-ink-150 text-[13px] font-extrabold text-brand-900">{{ ticket.airline.code }}</span>
                <div class="min-w-0">
                    <Link :href="route('flight-tickets.show', ticket.id)" class="block truncate text-[15px] font-bold text-ink-900 hover:text-brand-700">{{ ticket.airline.name }}</Link>
                    <p class="truncate text-xs text-ink-500">{{ ticket.departure_flight_number }} · {{ ticket.trip_type.label }}</p>
                </div>
            </div>
            <span
                class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold"
                :class="lowSeats ? 'bg-gold-100 text-gold-800' : 'bg-brand-100 text-brand-900'"
            >
                Sisa {{ ticket.available_seats }} seat
            </span>
        </div>

        <div class="flex items-center gap-2.5">
            <div>
                <p class="text-[22px] font-extrabold">{{ ticket.departure_time }}</p>
                <p class="text-[13px] font-semibold text-ink-500">{{ ticket.origin.code }}</p>
            </div>
            <div class="flex flex-1 flex-col items-center gap-0.5 text-[11px] text-ink-500">
                <span>{{ ticket.cabin_class }}</span>
                <span class="h-0.5 w-full rounded bg-ink-300" />
                <span>{{ ticket.transit ? `Transit ${ticket.transit}` : 'Langsung' }}</span>
            </div>
            <div class="text-end">
                <p class="text-[22px] font-extrabold">{{ ticket.arrival_time }}</p>
                <p class="text-[13px] font-semibold text-ink-500">{{ ticket.destination.code }}</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5 text-xs text-ink-600">
            <span class="rounded-md bg-ink-100 px-2 py-1">{{ formatDateShort(ticket.departure_date) }}</span>
            <span class="rounded-md bg-ink-100 px-2 py-1">{{ returnLabel }}</span>
            <span v-if="ticket.baggage_kg" class="rounded-md bg-ink-100 px-2 py-1">Bagasi {{ ticket.baggage_kg }} kg</span>
        </div>

        <div class="mt-auto flex items-end justify-between border-t border-dashed border-ink-200 pt-3.5">
            <div>
                <p class="text-xs text-ink-500">Harga / orang</p>
                <p class="text-xl font-extrabold text-brand-900">{{ formatRupiah(ticket.prices.adult) }}</p>
            </div>
            <Link :href="route('flight-bookings.create', ticket.id)" class="rounded-[10px] bg-brand-700 px-[18px] py-[11px] text-sm font-bold text-white hover:bg-brand-900">Pesan</Link>
        </div>
    </article>
</template>
