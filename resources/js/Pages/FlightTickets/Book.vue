<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ContactFields from '@/Components/ContactFields.vue';
import CountStepper from '@/Components/CountStepper.vue';
import InputError from '@/Components/InputError.vue';
import FlightItinerary from '@/Components/FlightItinerary.vue';
import PassengerFields from '@/Components/PassengerFields.vue';
import TicketKindBadge from '@/Components/TicketKindBadge.vue';
import { formatDateShort, formatRupiah } from '@/format';

const props = defineProps({
    ticket: Object,
    contact: Object,
});

const typeLabels = { adult: 'Dewasa', child: 'Anak', infant: 'Bayi' };
const defaultTitles = { adult: 'Tuan', child: 'Master', infant: 'Master' };

const blankPassenger = (type) => ({
    type,
    title: defaultTitles[type],
    first_name: '',
    last_name: '',
    birth_date: '',
    passport_number: '',
    passport_expiry: '',
});

const counts = reactive({ adult: Math.min(props.ticket.min_pax ?? 1, props.ticket.available_seats), child: 0, infant: 0 });
const infantsAvailable = props.ticket.prices.infant !== null;

const form = useForm({
    ...props.contact,
    notes: '',
    passengers: Array.from({ length: counts.adult }, () => blankPassenger('adult')),
});

watch(counts, () => {
    form.passengers = ['adult', 'child', 'infant'].flatMap((type) => {
        const existing = form.passengers.filter((passenger) => passenger.type === type);

        return Array.from({ length: counts[type] }, (_, index) => existing[index] ?? blankPassenger(type));
    });
});

const seatCount = computed(() => counts.adult + counts.child);
const tooManySeats = computed(() => seatCount.value > props.ticket.available_seats);
const belowMinPax = computed(() => Boolean(props.ticket.min_pax) && counts.adult + counts.child + counts.infant < props.ticket.min_pax);

const total = computed(() => counts.adult * props.ticket.prices.adult
    + counts.child * props.ticket.prices.child
    + counts.infant * (props.ticket.prices.infant ?? 0));

const submit = () => {
    form.post(route('flight-bookings.store', props.ticket.slug), { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Pesan Tiket">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="route('flight-tickets.show', ticket.slug)" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Kembali ke detail tiket</Link>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <h1 class="text-2xl font-extrabold tracking-tight text-ink-900">
                    Pesan {{ ticket.group_region ? 'Tiket Group' : 'tiket pesawat' }} {{ ticket.origin.code }} → {{ ticket.destination.code }}
                </h1>
                <TicketKindBadge :ticket="ticket" />
            </div>
            <div v-if="ticket.group_region" class="mt-4 rounded-2xl bg-gold-50 p-4 text-sm text-ink-700 ring-1 ring-gold-200">
                <p class="font-bold text-ink-900">Anda memesan Tiket Group {{ ticket.group_region_name }}</p>
                <p class="mt-1">Harga khusus rombongan, minimal <strong>{{ ticket.min_pax }} pax</strong> dalam satu booking. Berlaku ketentuan grup: deposit 30% non-refundable, pelunasan 31 hari sebelum berangkat, tiket FIX DATE/NONREFUND.</p>
            </div>
            <div v-else class="mt-4 rounded-2xl bg-brand-50 p-4 text-sm text-ink-700 ring-1 ring-brand-100">
                <p class="font-bold text-ink-900">Tiket pesawat reguler</p>
                <p class="mt-1">Bisa dipesan mulai 1 penumpang. Butuh harga rombongan? Lihat menu <Link :href="route('catalog.group')" class="font-semibold text-brand-700 underline">Tiket Group</Link>.</p>
            </div>

            <form class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" @submit.prevent="submit">
                <div class="space-y-6">
                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Detail penerbangan</h2>
                        <FlightItinerary :ticket="ticket" class="mt-3" />
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Jumlah penumpang</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <CountStepper v-model="counts.adult" label="Dewasa" note="12+ tahun" :min="1" />
                            <CountStepper v-model="counts.child" label="Anak" note="2–11 tahun" />
                            <CountStepper v-if="infantsAvailable" v-model="counts.infant" label="Bayi" note="< 2 tahun" :max="counts.adult" />
                        </div>
                        <p v-if="!infantsAvailable" class="mt-3 text-xs text-ink-500">Untuk penumpang bayi, silakan hubungi admin kami.</p>
                        <p v-if="belowMinPax" class="mt-3 text-sm font-semibold text-red-600">Tiket group ini minimal {{ ticket.min_pax }} pax.</p>
                        <p v-if="tooManySeats" class="mt-3 text-sm font-semibold text-red-600">Sisa seat hanya {{ ticket.available_seats }}.</p>
                        <InputError :message="form.errors.passengers" class="mt-3" />
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Data perwakilan jamaah</h2>
                        <p class="mt-1 text-sm text-ink-500">
                            Cukup isi data 1 orang perwakilan untuk {{ form.passengers.length }} jamaah. Data jamaah lainnya dilengkapi bersama admin setelah booking.
                        </p>
                        <div class="mt-4">
                            <PassengerFields
                                :passenger="form.passengers[0]"
                                :index="0"
                                heading="Perwakilan (Dewasa)"
                                :errors="form.errors"
                                :require-birth-date="false"
                            />
                        </div>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Kontak pemesan</h2>
                        <p class="mt-1 text-sm text-ink-500">Kami menghubungi nomor ini untuk konfirmasi dan pengiriman e-tiket.</p>
                        <div class="mt-4">
                            <ContactFields :form="form" />
                        </div>
                    </section>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-ink-500">Ringkasan</p>
                    <TicketKindBadge :ticket="ticket" class="mt-2" />
                    <p class="mt-2 font-bold text-ink-900">{{ ticket.airline.name }} · {{ ticket.departure_flight_number }}</p>
                    <p class="text-sm text-ink-500">{{ formatDateShort(ticket.departure_date) }} · {{ ticket.trip_type.label }}</p>

                    <ul class="mt-4 space-y-2 border-t border-ink-100 pt-4 text-sm">
                        <li class="flex justify-between"><span>{{ counts.adult }} × Dewasa</span><span>{{ formatRupiah(counts.adult * ticket.prices.adult) }}</span></li>
                        <li v-if="counts.child" class="flex justify-between"><span>{{ counts.child }} × Anak</span><span>{{ formatRupiah(counts.child * ticket.prices.child) }}</span></li>
                        <li v-if="counts.infant" class="flex justify-between"><span>{{ counts.infant }} × Bayi</span><span>{{ formatRupiah(counts.infant * ticket.prices.infant) }}</span></li>
                    </ul>
                    <div class="mt-4 flex items-end justify-between border-t border-ink-100 pt-4">
                        <span class="font-semibold">Total</span>
                        <span class="text-xl font-extrabold text-brand-700">{{ formatRupiah(total) }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-500">Kode unik transfer ditambahkan setelah booking dibuat.</p>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-2xl bg-brand-700 py-3 font-bold text-white shadow-sm transition hover:bg-brand-800 disabled:opacity-50"
                        :disabled="form.processing || tooManySeats || belowMinPax"
                    >
                        {{ form.processing ? 'Memproses…' : 'Buat Booking' }}
                    </button>
                </aside>
            </form>
        </div>
    </AppLayout>
</template>
