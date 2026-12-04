<script setup>
import { computed, ref, watch } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ContactFields from '@/Components/ContactFields.vue';
import CountStepper from '@/Components/CountStepper.vue';
import InputError from '@/Components/InputError.vue';
import PassengerFields from '@/Components/PassengerFields.vue';
import { formatDate, formatRupiah } from '@/format';

const props = defineProps({
    umrohPackage: Object,
    contact: Object,
    selectedRoomType: String,
});

const blankPilgrim = () => ({
    type: 'adult',
    title: 'Tuan',
    first_name: '',
    last_name: '',
    birth_date: '',
    passport_number: '',
    passport_expiry: '',
});

const roomTypes = props.umrohPackage.room_prices;
const pilgrimCount = ref(1);

const form = useForm({
    ...props.contact,
    notes: '',
    room_type: roomTypes.some((room) => room.value === props.selectedRoomType) ? props.selectedRoomType : roomTypes[0]?.value,
    passengers: [blankPilgrim()],
});

watch(pilgrimCount, (count) => {
    form.passengers = Array.from({ length: count }, (_, index) => form.passengers[index] ?? blankPilgrim());
});

const selectedRoom = computed(() => roomTypes.find((room) => room.value === form.room_type));
const total = computed(() => (selectedRoom.value?.price ?? 0) * pilgrimCount.value);

const submit = () => {
    form.post(route('umroh-bookings.store', props.umrohPackage.id), { preserveScroll: true });
};
</script>

<template>
    <AppLayout title="Daftar Umroh">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="route('umroh-packages.show', umrohPackage.id)" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Kembali ke detail paket</Link>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-stone-900">Daftar {{ umrohPackage.name }}</h1>

            <form class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]" @submit.prevent="submit">
                <div class="space-y-6">
                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Tipe kamar</h2>
                        <div class="mt-4 grid gap-3 sm:grid-cols-3">
                            <label
                                v-for="room in roomTypes"
                                :key="room.value"
                                class="cursor-pointer rounded-2xl p-4 ring-1 transition"
                                :class="form.room_type === room.value ? 'bg-brand-50 ring-2 ring-brand-500' : 'ring-stone-200 hover:ring-brand-300'"
                            >
                                <input v-model="form.room_type" type="radio" name="room_type" :value="room.value" class="sr-only" />
                                <p class="font-semibold text-stone-800">{{ room.label }}</p>
                                <p class="mt-1 font-extrabold text-brand-700">{{ formatRupiah(room.price) }}</p>
                                <p class="text-xs text-stone-500">per jamaah</p>
                            </label>
                        </div>
                        <InputError :message="form.errors.room_type" class="mt-3" />

                        <div class="mt-5 max-w-xs">
                            <CountStepper v-model="pilgrimCount" label="Jumlah jamaah" :min="1" :max="umrohPackage.available_seats" />
                        </div>
                        <InputError :message="form.errors.passengers" class="mt-3" />
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Data jamaah</h2>
                        <div class="mt-4 space-y-4">
                            <PassengerFields
                                v-for="(passenger, index) in form.passengers"
                                :key="index"
                                :passenger="passenger"
                                :index="index"
                                :heading="`Jamaah ${index + 1}`"
                                :errors="form.errors"
                            />
                        </div>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Kontak pemesan</h2>
                        <div class="mt-4">
                            <ContactFields :form="form" />
                        </div>
                    </section>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-stone-500">Ringkasan</p>
                    <p class="mt-2 font-bold text-stone-900">{{ umrohPackage.name }}</p>
                    <p class="text-sm text-stone-500">Berangkat {{ formatDate(umrohPackage.departure_date) }}</p>

                    <div class="mt-4 flex justify-between border-t border-stone-100 pt-4 text-sm">
                        <span>{{ pilgrimCount }} × {{ selectedRoom?.label }}</span>
                        <span>{{ formatRupiah(total) }}</span>
                    </div>
                    <div class="mt-4 flex items-end justify-between border-t border-stone-100 pt-4">
                        <span class="font-semibold">Total</span>
                        <span class="text-xl font-extrabold text-brand-700">{{ formatRupiah(total) }}</span>
                    </div>
                    <p class="mt-2 text-xs text-stone-500">Kode unik transfer ditambahkan setelah booking dibuat.</p>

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
