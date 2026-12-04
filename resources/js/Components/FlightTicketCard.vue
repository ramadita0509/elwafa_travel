<script setup>
import { Link } from '@inertiajs/vue3';
import { formatDateShort, formatRupiah } from '@/format';

defineProps({
    ticket: Object,
});
</script>

<template>
    <Link
        :href="route('flight-tickets.show', ticket.id)"
        class="group flex flex-col rounded-3xl bg-white p-5 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-lg hover:ring-brand-300"
    >
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="grid size-9 place-items-center rounded-xl bg-brand-50 text-xs font-extrabold text-brand-800">{{ ticket.airline.code }}</span>
                <div class="text-sm">
                    <p class="font-semibold text-stone-800">{{ ticket.airline.name }}</p>
                    <p class="text-stone-500">{{ ticket.departure_flight_number }}</p>
                </div>
            </div>
            <span class="rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-stone-600">{{ ticket.trip_type.label }}</span>
        </div>

        <div class="mt-5 flex items-center gap-3">
            <div>
                <p class="text-2xl font-extrabold text-stone-900">{{ ticket.origin.code }}</p>
                <p class="text-xs text-stone-500">{{ ticket.departure_time }} · {{ ticket.origin.city ?? '' }}</p>
            </div>
            <div class="flex flex-1 flex-col items-center text-xs text-stone-400">
                <span>{{ ticket.transit ? `Transit ${ticket.transit}` : 'Langsung' }}</span>
                <span class="relative mt-1 h-px w-full bg-stone-200">
                    <svg class="absolute -top-2 left-1/2 size-4 -translate-x-1/2 text-brand-600" viewBox="0 0 24 24" fill="currentColor"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z" transform="rotate(90 12 12)" /></svg>
                </span>
            </div>
            <div class="text-end">
                <p class="text-2xl font-extrabold text-stone-900">{{ ticket.destination.code }}</p>
                <p class="text-xs text-stone-500">{{ ticket.arrival_time }} · {{ ticket.destination.city ?? '' }}</p>
            </div>
        </div>

        <div class="mt-5 flex items-end justify-between border-t border-dashed border-stone-200 pt-4">
            <div class="text-sm">
                <p class="font-semibold text-stone-700">{{ formatDateShort(ticket.departure_date) }}</p>
                <p :class="ticket.available_seats <= 5 ? 'font-semibold text-red-600' : 'text-stone-500'">Sisa {{ ticket.available_seats }} seat</p>
            </div>
            <div class="text-end">
                <p class="text-xs text-stone-500">mulai</p>
                <p class="text-lg font-extrabold text-brand-700">{{ formatRupiah(ticket.prices.adult) }}</p>
            </div>
        </div>
    </Link>
</template>
