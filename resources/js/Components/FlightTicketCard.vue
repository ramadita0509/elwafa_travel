<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AirlineLogo from '@/Components/AirlineLogo.vue';
import { formatDate, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
});

const lowSeats = computed(() => props.ticket.available_seats <= 5);
const departureLabel = computed(() => formatDate(props.ticket.departure_date, { weekday: 'short', day: 'numeric', month: 'short' }));
const returnLabel = computed(() => props.ticket.return_date
    ? `Pulang ${formatDate(props.ticket.return_date, { day: 'numeric', month: 'short' })}`
    : 'Sekali jalan');
</script>

<template>
    <article class="group relative flex flex-col overflow-hidden rounded-2xl border border-ink-200 bg-white transition hover:-translate-y-0.5 hover:border-brand-200 hover:shadow-[0_12px_30px_rgba(7,31,74,0.12)]">
        <div class="flex items-center justify-between gap-3 px-4 pt-4">
            <AirlineLogo :airline="ticket.airline" class="h-8 w-24" />
            <span
                class="whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-bold"
                :class="lowSeats ? 'bg-gold-100 text-gold-800' : 'bg-brand-50 text-brand-800'"
            >
                Sisa {{ ticket.available_seats }} seat
            </span>
        </div>

        <div class="px-4 pt-4">
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-2xl font-extrabold leading-none">{{ ticket.origin.code }}</p>
                    <p class="mt-1 text-xs text-ink-500">{{ ticket.departure_time }}</p>
                </div>
                <div class="flex flex-1 flex-col items-center gap-1 text-[10px] font-semibold uppercase tracking-wide text-ink-400">
                    <span class="relative flex w-full items-center">
                        <span class="h-px flex-1 border-t border-dashed border-ink-300" />
                        <svg class="mx-1 size-4 rotate-90 text-gold-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" /></svg>
                        <span class="h-px flex-1 border-t border-dashed border-ink-300" />
                    </span>
                    <span>{{ ticket.transit ? `Transit ${ticket.transit}` : 'Langsung' }}</span>
                </div>
                <div class="text-end">
                    <p class="text-2xl font-extrabold leading-none">{{ ticket.destination.code }}</p>
                    <p class="mt-1 text-xs text-ink-500">{{ ticket.arrival_time }}</p>
                </div>
            </div>
            <p class="mt-2 truncate text-xs text-ink-500">
                {{ ticket.origin.city ?? ticket.origin.code }} → {{ ticket.destination.city ?? ticket.destination.code }}
            </p>
        </div>

        <dl class="mx-4 mt-3 grid grid-cols-2 gap-x-3 gap-y-1 rounded-xl bg-ink-50 px-3 py-2.5 text-xs">
            <div><dt class="sr-only">Berangkat</dt><dd class="font-bold text-ink-900">{{ departureLabel }}</dd></div>
            <div class="text-end"><dt class="sr-only">Pulang</dt><dd class="text-ink-600">{{ returnLabel }}</dd></div>
            <div><dt class="sr-only">Nomor penerbangan</dt><dd class="text-ink-600">{{ ticket.departure_flight_number }} · {{ ticket.cabin_class }}</dd></div>
            <div class="text-end"><dt class="sr-only">Bagasi</dt><dd class="text-ink-600">{{ ticket.baggage_kg ? `Bagasi ${ticket.baggage_kg} kg` : 'Tanpa bagasi' }}</dd></div>
        </dl>

        <div class="mt-auto flex items-center justify-between gap-3 px-4 pb-4 pt-4">
            <div>
                <p class="text-[11px] text-ink-500">Mulai / orang</p>
                <p class="text-lg font-extrabold text-brand-900">{{ formatRupiah(ticket.prices.adult) }}</p>
            </div>
            <Link :href="route('flight-bookings.create', ticket.slug)" class="rounded-[10px] bg-gold-500 px-4 py-2.5 text-sm font-extrabold text-white transition hover:bg-gold-600">Pesan</Link>
        </div>

        <Link :href="route('flight-tickets.show', ticket.slug)" class="absolute inset-x-0 top-0 h-[120px]" :aria-label="`Detail ${ticket.airline.name} ${ticket.origin.code} ke ${ticket.destination.code}`" />
    </article>
</template>
