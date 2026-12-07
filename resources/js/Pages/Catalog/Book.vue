<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ContactFields from '@/Components/ContactFields.vue';
import CountStepper from '@/Components/CountStepper.vue';
import InputError from '@/Components/InputError.vue';
import PassengerFields from '@/Components/PassengerFields.vue';
import { formatRupiah } from '@/format';

const props = defineProps({
    product: Object,
    typeLabel: String,
    pax: Number,
    maxPax: Number,
    contact: Object,
});

const blankPassenger = () => ({ type: 'adult', title: '', first_name: '', last_name: '', birth_date: '', passport_number: '', passport_expiry: '' });

const paxCount = ref(props.pax);
const form = useForm({
    ...props.contact,
    notes: '',
    passengers: [{ ...blankPassenger(), title: 'Tuan' }, ...Array.from({ length: props.pax - 1 }, blankPassenger)],
});

watch(paxCount, (count) => {
    form.passengers = Array.from({ length: count }, (_, index) => form.passengers[index] ?? blankPassenger());
});

const pricePerPax = computed(() => [...props.product.tier_prices].reverse().find((tier) => paxCount.value >= tier.pax)?.price ?? props.product.price_per_pax);
const total = computed(() => pricePerPax.value * paxCount.value);
const personLabel = props.product.type === 'visa' ? 'aplikan' : 'jamaah';

const submit = () => {
    form.post(route('catalog-bookings.store', props.product.slug), { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="`Pesan ${product.title}`">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="route('catalog.show', product.slug)" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Kembali ke detail produk</Link>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-ink-900">Pesan {{ product.title }}</h1>

            <form class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" @submit.prevent="submit">
                <div class="space-y-6">
                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Jumlah {{ personLabel }}</h2>
                        <div class="mt-4 max-w-xs">
                            <CountStepper v-model="paxCount" label="Pax" :note="`Minimal ${product.min_pax} pax`" :min="product.min_pax" :max="maxPax" />
                        </div>
                        <InputError :message="form.errors.passengers" class="mt-3" />
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Data perwakilan (PIC)</h2>
                        <p class="mt-1 text-sm text-ink-500">
                            Cukup isi data 1 orang perwakilan untuk {{ paxCount }} {{ personLabel }}. Data {{ personLabel }} lainnya dilengkapi bersama admin setelah booking.
                        </p>
                        <div class="mt-4">
                            <PassengerFields :passenger="form.passengers[0]" :index="0" heading="Perwakilan (Dewasa)" :errors="form.errors" :require-birth-date="false" />
                        </div>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Kontak pemesan</h2>
                        <p class="mt-1 text-sm text-ink-500">Kami menghubungi nomor ini untuk konfirmasi pesanan.</p>
                        <div class="mt-4">
                            <ContactFields :form="form" />
                        </div>
                    </section>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-ink-500">Ringkasan</p>
                    <p class="mt-2 font-bold text-ink-900">{{ product.title }}</p>
                    <p class="text-sm text-ink-500">{{ typeLabel }} · {{ product.region_name }}</p>

                    <ul class="mt-4 space-y-2 border-t border-ink-100 pt-4 text-sm">
                        <li class="flex justify-between"><span>{{ paxCount }} × {{ formatRupiah(pricePerPax) }}</span><span>{{ formatRupiah(total) }}</span></li>
                    </ul>
                    <div class="mt-4 flex items-end justify-between border-t border-ink-100 pt-4">
                        <span class="font-semibold">Total</span>
                        <span class="text-xl font-extrabold text-brand-700">{{ formatRupiah(total) }}</span>
                    </div>
                    <p class="mt-2 text-xs text-ink-500">Kode unik transfer ditambahkan setelah booking dibuat. Admin mengonfirmasi setelah bukti transfer diunggah.</p>

                    <button
                        type="submit"
                        class="mt-5 w-full rounded-2xl bg-brand-700 py-3 font-bold text-white shadow-sm transition hover:bg-brand-800 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Memproses…' : 'Buat Booking' }}
                    </button>
                </aside>
            </form>
        </div>
    </AppLayout>
</template>
