<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import CopyButton from '@/Components/CopyButton.vue';
import InputError from '@/Components/InputError.vue';
import { formatDate, formatDateShort, formatDateTime, formatRupiah } from '@/format';

const props = defineProps({
    booking: Object,
    bankAccounts: Array,
});

const now = ref(Date.now());
const ticker = setInterval(() => (now.value = Date.now()), 1000);
onBeforeUnmount(() => clearInterval(ticker));

const timeLeft = computed(() => {
    if (!props.booking.expires_at) {
        return null;
    }

    const seconds = Math.max(0, Math.floor((new Date(props.booking.expires_at) - now.value) / 1000));
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);

    return { seconds, label: `${hours} jam ${String(minutes).padStart(2, '0')} menit ${String(seconds % 60).padStart(2, '0')} detik` };
});

const latestRejection = computed(() => props.booking.payment_proofs.find((proof) => proof.status.value === 'rejected'));

const amountWithoutCode = computed(() => formatRupiah(props.booking.amount_due).slice(0, -3));
const amountCode = computed(() => formatRupiah(props.booking.amount_due).slice(-3));

const proofForm = useForm({
    receipt: null,
    sender_bank: '',
    sender_name: props.booking.contact_name,
});

const preview = ref(null);

const pickReceipt = (event) => {
    const file = event.target.files[0] ?? null;
    proofForm.receipt = file;
    preview.value = file ? URL.createObjectURL(file) : null;
};

const submitProof = () => {
    proofForm.post(route('payment-proofs.store', props.booking.code), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            proofForm.reset('receipt');
            preview.value = null;
        },
    });
};

const cancelBooking = () => {
    if (confirm(`Batalkan booking ${props.booking.code}? Seat akan dilepas.`)) {
        router.post(route('bookings.cancel', props.booking.code), {}, { preserveScroll: true });
    }
};

const inputClass = 'mt-1 block w-full rounded-xl border-stone-200 text-sm focus:border-brand-500 focus:ring-brand-500';
</script>

<template>
    <AppLayout :title="`Booking ${booking.code}`">
        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <Link :href="route('bookings.index')" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Booking Saya</Link>

            <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="font-mono text-2xl font-extrabold tracking-tight text-stone-900">{{ booking.code }}</h1>
                        <CopyButton :value="booking.code" />
                    </div>
                    <p class="mt-1 font-semibold text-stone-700">{{ booking.product?.title }}</p>
                    <p v-if="booking.product" class="text-sm text-stone-500">{{ booking.product.subtitle }} · Berangkat {{ formatDateShort(booking.product.departure_date) }}</p>
                </div>
                <BookingStatusBadge :status="booking.status" class="text-sm" />
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                <div class="space-y-6">
                    <!-- Payment instructions -->
                    <section v-if="booking.accepts_payment_proof" class="overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-stone-200">
                        <div class="bg-gold-50 px-6 py-4 ring-1 ring-gold-200">
                            <p class="text-sm font-semibold text-gold-800">Selesaikan pembayaran dalam</p>
                            <p class="text-xl font-extrabold text-stone-900">{{ timeLeft?.seconds ? timeLeft.label : 'Waktu habis' }}</p>
                            <p class="text-xs text-stone-500">Batas: {{ formatDateTime(booking.expires_at) }}. Lewat dari ini, seat dilepas otomatis.</p>
                        </div>

                        <div class="p-6">
                            <div v-if="latestRejection" class="mb-5 rounded-2xl bg-red-50 p-4 text-sm text-red-800 ring-1 ring-red-200">
                                <p class="font-bold">Bukti transfer sebelumnya ditolak</p>
                                <p class="mt-1">{{ latestRejection.rejection_reason }}</p>
                            </div>

                            <p class="text-sm text-stone-500">Transfer tepat sebesar</p>
                            <div class="mt-1 flex items-center gap-3">
                                <p class="text-3xl font-extrabold tracking-tight text-stone-900">{{ amountWithoutCode }}<span class="rounded-md bg-gold-200 px-0.5 text-gold-900">{{ amountCode }}</span></p>
                                <CopyButton :value="booking.amount_due" />
                            </div>
                            <p class="mt-1 text-xs text-stone-500">3 digit terakhir adalah kode unik ({{ booking.unique_code }}) agar transfer Anda mudah kami cocokkan.</p>

                            <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                                <li v-for="account in bankAccounts" :key="account.id" class="rounded-2xl bg-stone-50 p-4 ring-1 ring-stone-100">
                                    <p class="text-xs font-bold uppercase tracking-wide text-stone-500">{{ account.bank_name }}</p>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <p class="font-mono text-lg font-bold text-stone-900">{{ account.account_number }}</p>
                                        <CopyButton :value="account.account_number" />
                                    </div>
                                    <p class="text-sm text-stone-600">a.n. {{ account.account_name }}</p>
                                </li>
                            </ul>
                            <p v-if="!bankAccounts.length" class="mt-5 text-sm text-stone-500">Nomor rekening akan dikirim admin melalui WhatsApp.</p>
                        </div>

                        <form class="border-t border-stone-100 p-6" @submit.prevent="submitProof">
                            <h2 class="font-bold text-stone-900">Unggah bukti transfer</h2>
                            <div class="mt-4 grid gap-4 sm:grid-cols-[180px_1fr]">
                                <label class="flex aspect-[3/4] cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border-2 border-dashed border-stone-300 bg-stone-50 text-center text-xs text-stone-500 hover:border-brand-400">
                                    <img v-if="preview" :src="preview" alt="Pratinjau bukti transfer" class="h-full w-full object-cover" />
                                    <template v-else>
                                        <span class="text-2xl">＋</span>
                                        <span class="mt-1 px-3">Pilih foto/screenshot<br />JPG, PNG, WEBP · maks 5 MB</span>
                                    </template>
                                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickReceipt" />
                                </label>
                                <div class="space-y-3">
                                    <InputError :message="proofForm.errors.receipt" />
                                    <label class="block text-xs font-semibold text-stone-600">
                                        Bank pengirim
                                        <input v-model="proofForm.sender_bank" type="text" :class="inputClass" placeholder="Mis. BCA" required />
                                        <InputError :message="proofForm.errors.sender_bank" class="mt-1" />
                                    </label>
                                    <label class="block text-xs font-semibold text-stone-600">
                                        Nama pemilik rekening pengirim
                                        <input v-model="proofForm.sender_name" type="text" :class="inputClass" required />
                                        <InputError :message="proofForm.errors.sender_name" class="mt-1" />
                                    </label>
                                    <progress v-if="proofForm.progress" :value="proofForm.progress.percentage" max="100" class="w-full" />
                                    <button
                                        type="submit"
                                        class="w-full rounded-2xl bg-brand-700 py-3 font-bold text-white shadow-sm transition hover:bg-brand-800 disabled:opacity-50"
                                        :disabled="proofForm.processing || !proofForm.receipt"
                                    >
                                        {{ proofForm.processing ? 'Mengunggah…' : 'Kirim Bukti Transfer' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </section>

                    <section v-else-if="booking.status.value === 'waiting_verification'" class="rounded-3xl bg-sky-50 p-6 ring-1 ring-sky-200">
                        <p class="font-bold text-sky-900">Bukti transfer sedang diverifikasi</p>
                        <p class="mt-1 text-sm text-sky-800">Admin kami akan mengecek mutasi rekening dan mengonfirmasi booking Anda. Seat tetap kami tahan selama proses ini.</p>
                    </section>

                    <section v-else-if="booking.status.value === 'paid'" class="rounded-3xl bg-brand-50 p-6 ring-1 ring-brand-200">
                        <p class="font-bold text-brand-900">Pembayaran lunas</p>
                        <p class="mt-1 text-sm text-brand-800">Terima kasih! Dikonfirmasi pada {{ formatDateTime(booking.paid_at) }}. Tim kami akan menghubungi Anda untuk dokumen perjalanan.</p>
                    </section>

                    <section v-else class="rounded-3xl bg-stone-100 p-6 ring-1 ring-stone-200">
                        <p class="font-bold text-stone-800">Booking {{ booking.status.label.toLowerCase() }}</p>
                        <p class="mt-1 text-sm text-stone-600">Seat sudah dilepas. Silakan buat booking baru jika masih ingin berangkat.</p>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Penumpang</h2>
                        <ul class="mt-3 divide-y divide-stone-100">
                            <li v-for="passenger in booking.passengers" :key="passenger.id" class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                <div>
                                    <p class="font-semibold text-stone-800">{{ passenger.full_name }}</p>
                                    <p class="text-stone-500">
                                        {{ passenger.type.label }}
                                        <template v-if="passenger.birth_date"> · lahir {{ formatDate(passenger.birth_date) }}</template>
                                    </p>
                                </div>
                                <p class="text-stone-500">{{ passenger.passport_number ? `Paspor ${passenger.passport_number}` : 'Paspor belum diisi' }}</p>
                            </li>
                        </ul>
                    </section>

                    <section v-if="booking.payment_proofs.length" class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
                        <h2 class="font-bold text-stone-900">Riwayat bukti transfer</h2>
                        <ul class="mt-3 divide-y divide-stone-100 text-sm">
                            <li v-for="proof in booking.payment_proofs" :key="proof.id" class="flex flex-wrap justify-between gap-2 py-3">
                                <div>
                                    <p class="font-semibold text-stone-800">{{ proof.sender_bank }} · {{ proof.sender_name }}</p>
                                    <p class="text-stone-500">{{ formatDateTime(proof.uploaded_at) }}</p>
                                    <p v-if="proof.rejection_reason" class="text-red-700">{{ proof.rejection_reason }}</p>
                                </div>
                                <span class="font-semibold" :class="{ 'text-gold-700': proof.status.value === 'pending', 'text-brand-700': proof.status.value === 'approved', 'text-red-700': proof.status.value === 'rejected' }">{{ proof.status.label }}</span>
                            </li>
                        </ul>
                    </section>
                </div>

                <aside class="h-fit space-y-4 lg:sticky lg:top-24">
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 text-sm">
                        <p class="font-semibold text-stone-500">Rincian harga</p>
                        <dl class="mt-3 space-y-2">
                            <div v-if="booking.room_type" class="flex justify-between"><dt>Kamar</dt><dd class="font-semibold">{{ booking.room_type }}</dd></div>
                            <div class="flex justify-between"><dt>Harga</dt><dd>{{ formatRupiah(booking.total_price) }}</dd></div>
                            <div class="flex justify-between"><dt>Kode unik</dt><dd>{{ formatRupiah(booking.unique_code) }}</dd></div>
                            <div class="flex justify-between border-t border-stone-100 pt-2 text-base"><dt class="font-semibold">Total transfer</dt><dd class="font-extrabold text-brand-700">{{ formatRupiah(booking.amount_due) }}</dd></div>
                        </dl>
                    </div>
                    <div class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-stone-200 text-sm">
                        <p class="font-semibold text-stone-500">Kontak</p>
                        <p class="mt-2 font-semibold text-stone-800">{{ booking.contact_name }}</p>
                        <p class="text-stone-600">{{ booking.contact_phone }}</p>
                        <p v-if="booking.contact_email" class="text-stone-600">{{ booking.contact_email }}</p>
                    </div>
                    <button
                        v-if="booking.can_cancel"
                        type="button"
                        class="w-full rounded-2xl py-3 text-sm font-semibold text-red-700 ring-1 ring-red-200 hover:bg-red-50"
                        @click="cancelBooking"
                    >
                        Batalkan booking
                    </button>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
