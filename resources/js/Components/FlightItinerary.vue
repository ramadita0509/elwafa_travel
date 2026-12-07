<script setup>
import { computed } from 'vue';
import { formatDate } from '@/format';

const props = defineProps({
    ticket: Object,
});

const longDate = (date) => formatDate(date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const place = (airport) => `${airport.city ?? airport.name ?? airport.code} (${airport.code})`;
const minutes = (time) => {
    const [hours, mins] = (time ?? '00:00').split(':').map(Number);

    return hours * 60 + mins;
};
const nextDay = (departs, arrives) => minutes(arrives) < minutes(departs);

const legs = computed(() => {
    const t = props.ticket;
    const result = [{ label: 'Pergi', date: t.departure_date, flight: t.departure_flight_number, from: t.origin, to: t.destination, departs: t.departure_time, arrives: t.arrival_time }];

    if (t.return_date) {
        result.push({ label: 'Pulang', date: t.return_date, flight: t.return_flight_number, from: t.destination, to: t.origin, departs: t.return_departure_time, arrives: t.return_arrival_time });
    }

    return result;
});

/** The trip at a glance: one labelled row per leg, then the airline and baggage. */
const summary = computed(() => {
    const t = props.ticket;
    const rows = legs.value.map((leg) => ({
        label: leg.label,
        date: longDate(leg.date),
        detail: `${leg.departs || '-'} ${place(leg.from)} → ${leg.arrives || '-'} ${place(leg.to)}`,
        note: leg.departs && leg.arrives && nextDay(leg.departs, leg.arrives) ? 'Tiba keesokan harinya' : null,
    }));

    if (!t.return_date) {
        rows.push({ label: 'Pulang', date: null, detail: 'Tiket sekali jalan (tanpa penerbangan pulang)', note: null });
    }

    rows.push({
        label: 'Maskapai',
        date: null,
        detail: [t.airline.name, `Kelas ${t.cabin_class}`, t.baggage_kg ? `Bagasi ${t.baggage_kg} kg/penumpang` : null, t.transit ? `Transit di ${t.transit}` : 'Langsung tanpa transit'].filter(Boolean).join(' · '),
        note: null,
    });

    return rows;
});
</script>

<template>
    <div>
        <dl class="divide-y divide-ink-100 rounded-2xl bg-ink-50 px-4 text-sm ring-1 ring-ink-100">
            <div v-for="row in summary" :key="row.label" class="grid gap-x-4 gap-y-0.5 py-2.5 sm:grid-cols-[96px_1fr]">
                <dt class="font-bold text-ink-900">{{ row.label }}</dt>
                <dd class="text-ink-700">
                    <span v-if="row.date" class="block font-semibold text-ink-900">{{ row.date }}</span>
                    <span>{{ row.detail }}</span>
                    <span v-if="row.note" class="ms-1 font-semibold text-red-600">({{ row.note }})</span>
                </dd>
            </div>
        </dl>

        <div class="mt-4 space-y-4">
            <article v-for="leg in legs" :key="leg.label" class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-ink-200">
                <header
                    class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 text-white"
                    :class="leg.label === 'Pergi' ? 'bg-gradient-to-r from-brand-800 to-brand-600' : 'bg-gradient-to-r from-ink-800 to-ink-600'"
                >
                    <div class="flex items-center gap-2">
                        <span class="grid size-7 place-items-center rounded-full bg-white/15">
                            <svg class="size-4" :class="{ 'rotate-180': leg.label === 'Pulang' }" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" transform="rotate(90 12 12)" /></svg>
                        </span>
                        <span class="text-sm font-extrabold uppercase tracking-wide">{{ leg.label }}</span>
                        <span class="text-sm text-white/80">· {{ longDate(leg.date) }}</span>
                    </div>
                    <span class="rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-semibold">{{ ticket.airline.name }} · {{ leg.flight || '-' }}</span>
                </header>

                <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 py-5">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wide text-ink-400">Berangkat</p>
                        <p class="text-3xl font-extrabold leading-tight text-ink-900">{{ leg.departs || '-' }}</p>
                        <p class="text-base font-bold text-brand-700">{{ leg.from.code }}</p>
                        <p class="text-xs text-ink-500">{{ leg.from.city ?? '' }}<template v-if="leg.from.name"><br />{{ leg.from.name }}</template></p>
                    </div>

                    <div class="flex flex-col items-center text-center text-xs">
                        <div class="flex items-center gap-1">
                            <span class="size-2 rounded-full bg-brand-600"></span>
                            <span class="h-px w-8 border-t-2 border-dashed border-ink-300 sm:w-16"></span>
                            <svg class="size-5 text-brand-600" :class="{ '-scale-x-100': leg.label === 'Pulang' }" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" transform="rotate(90 12 12)" /></svg>
                            <span class="h-px w-8 border-t-2 border-dashed border-ink-300 sm:w-16"></span>
                            <span class="size-2 rounded-full border-2 border-brand-600 bg-white"></span>
                        </div>
                        <span
                            class="mt-2 rounded-full px-2.5 py-0.5 font-bold"
                            :class="ticket.transit ? 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'"
                        >{{ ticket.transit ? `Transit ${ticket.transit}` : 'Langsung' }}</span>
                    </div>

                    <div class="text-end">
                        <p class="text-[11px] font-bold uppercase tracking-wide text-ink-400">Tiba</p>
                        <p class="text-3xl font-extrabold leading-tight text-ink-900">
                            {{ leg.arrives || '-' }}<sup v-if="leg.departs && leg.arrives && nextDay(leg.departs, leg.arrives)" class="ms-0.5 text-xs font-bold text-red-600">+1</sup>
                        </p>
                        <p class="text-base font-bold text-brand-700">{{ leg.to.code }}</p>
                        <p class="text-xs text-ink-500">{{ leg.to.city ?? '' }}<template v-if="leg.to.name"><br />{{ leg.to.name }}</template></p>
                    </div>
                </div>

                <footer class="flex flex-wrap gap-x-4 gap-y-1 border-t border-dashed border-ink-200 bg-ink-50 px-4 py-2.5 text-xs text-ink-600">
                    <span>💺 Kelas <strong>{{ ticket.cabin_class }}</strong></span>
                    <span v-if="ticket.baggage_kg">🧳 Bagasi <strong>{{ ticket.baggage_kg }} kg</strong></span>
                    <span v-if="leg.departs && leg.arrives && nextDay(leg.departs, leg.arrives)" class="font-semibold text-red-600">Tiba keesokan harinya</span>
                </footer>
            </article>
        </div>

        <p class="mt-3 text-xs text-ink-500">Semua jam adalah waktu setempat. Jadwal dapat berubah sesuai kebijakan maskapai; perubahan akan diinformasikan oleh admin.</p>
    </div>
</template>
