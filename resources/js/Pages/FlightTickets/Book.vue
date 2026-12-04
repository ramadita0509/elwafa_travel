<script setup>
import { computed, reactive, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ContactFields from '@/Components/ContactFields.vue';
import CountStepper from '@/Components/CountStepper.vue';
import InputError from '@/Components/InputError.vue';
import PassengerFields from '@/Components/PassengerFields.vue';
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

const counts = reactive({ adult: 1, child: 0, infant: 0 });
const infantsAvailable = props.ticket.prices.infant !== null;

const form = useForm({
    ...props.contact,
    notes: '',
    passengers: [blankPassenger('adult')],
});

watch(counts, () => {
    form.passengers = ['adult', 'child', 'infant'].flatMap((type) => {
        const existing = form.passengers.filter((passenger) => passenger.type === type);

        return Array.from({ length: counts[type] }, (_, index) => existing[index] ?? blankPassenger(type));
    });
});

const seatCount = computed(() => counts.adult + counts.child);
const tooManySeats = computed(() => seatCount.value > props.ticket.available_seats);

const total = computed(() => counts.adult * props.ticket.prices.adult
    + counts.child * props.ticket.prices.child
    + counts.infant * (props.ticket.prices.infant ?? 0));

const headingFor = (passenger, index) => {
    const sameTypeBefore = form.passengers.slice(0, index).filter((p) => p.type === passenger.type).length;

    return `${typeLabels[passenger.type]} ${sameTypeBefore + 1}`;
};

const submit = () => {
    form.post(route('flight-bookings.store', props.ticket.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Pesan Tiket">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="route('flight-tickets.show', ticket.id)" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Kembali ke detail tiket</Link>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-stone-900">Pesan tiket {{ ticket.origin.code }} → {{ ticket.destination.code }}</h1>

            <form class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" @submit.prevent="submit">
                <div class="space-y-6">
                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Jumlah penumpang</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <CountStepper v-model="counts.adult" label="Dewasa" note="12+ tahun" :min="1" />
                            <CountStepper v-model="counts.child" label="Anak" note="2–11 tahun" />
                            <CountStepper v-if="infantsAvailable" v-model="counts.infant" label="Bayi" note="< 2 tahun" :max="counts.adult" />
                        </div>
                        <p v-if="!infantsAvailable" class="mt-3 text-xs text-stone-500">Untuk penumpang bayi, silakan hubungi admin kami.</p>
                        <p v-if="tooManySeats" class="mt-3 text-sm font-semibold text-red-600">Sisa seat hanya {{ ticket.available_seats }}.</p>
                        <InputError :message="form.errors.passengers" class="mt-3" />
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Data penumpang</h2>
                        <div class="mt-4 space-y-4">
                            <PassengerFields
                                v-for="(passenger, index) in form.passengers"
                                :key="`${passenger.type}-${index}`"
                                :passenger="passenger"
                                :index="index"
                                :heading="headingFor(passenger, index)"
                                :errors="form.errors"
                                :require-birth-date="passenger.type !== 'adult'"
                            />
                        </div>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Kontak pemesan</h2>
                        <p class="mt-1 text-sm text-stone-500">Kami menghubungi nomor ini untuk konfirmasi dan pengiriman e-tiket.</p>
                        <div class="mt-4">
                            <ContactFields :form="form" />
                        </div>
                    </section>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-stone-500">Ringkasan</p>
                    <p class="mt-2 font-bold text-stone-900">{{ ticket.airline.name }} · {{ ticket.departure_flight_number }}</p>
                    <p class="text-sm text-stone-500">{{ formatDateShort(ticket.departure_date) }} · {{ ticket.trip_type.label }}</p>

                    <ul class="mt-4 space-y-2 border-t border-stone-100 pt-4 text-sm">
                        <li class="flex justify-between"><span>{{ counts.adult }} × Dewasa</span><span>{{ formatRupiah(counts.adult * ticket.prices.adult) }}</span></li>
                        <li v-if="counts.child" class="flex justify-between"><span>{{ counts.child }} × Anak</span><span>{{ formatRupiah(counts.child * ticket.prices.child) }}</span></li>
                        <li v-if="counts.infant" class="flex justify-between"><span>{{ counts.infant }} × Bayi</span><span>{{ formatRupiah(counts.infant * ticket.prices.infant) }}</span></li>
                    </ul>
                    <div class="mt-4 flex items-end justify-between border-t border-stone-100 pt-4">
                        <span class="font-semibold">Total</span>
                        <span class="text-xl font-extrabold text-brand-700">{{ formatRupiah(total) }}</span>
                    </div>
                    <p class="mt-2 text-xs text-stone-500">Kode unik transfer ditambahkan setelah booking dibuat.</p>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-2xl bg-brand-700 py-3 font-bold text-white shadow-sm transition hover:bg-brand-800 disabled:opacity-50"
                        :disabled="form.processing || tooManySeats"
                    >
                        {{ form.processing ? 'Memproses…' : 'Buat Booking' }}
                    </button>
                </aside>
            </form>
        </div>
    </AppLayout>
</template>
