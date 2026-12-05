<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import BookingStatusBadge from '@/Components/BookingStatusBadge.vue';
import CopyButton from '@/Components/CopyButton.vue';
import InputError from '@/Components/InputError.vue';
import { formatDate, formatDateShort, formatDateTime, formatRupiah } from '@/format';

const props = defineProps({
    booking: Object,
    bankAccounts: Array,
});

const page = usePage();
const whatsappUrl = computed(() => {
    const digits = (page.props.company?.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');

    return digits ? `https://wa.me/${digits}?text=${encodeURIComponent(`Halo admin, saya butuh bantuan untuk booking ${props.booking.code}.`)}` : null;
});

const now = ref(Date.now());
const ticker = setInterval(() => (now.value = Date.now()), 1000);
onBeforeUnmount(() => clearInterval(ticker));

const timeLeft = computed(() => {
    if (!props.booking.expires_at) {
        return null;
    }

    const seconds = Math.max(0, Math.floor((new Date(props.booking.expires_at) - now.value) / 1000));
    const pad = (value) => String(value).padStart(2, '0');

    return { seconds, label: `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor((seconds % 3600) / 60))}:${pad(seconds % 60)}` };
});

const deadlineLabel = computed(() => {
    if (!props.booking.expires_at) {
        return null;
    }

    const deadline = new Date(props.booking.expires_at);

    return `${deadline.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short', year: 'numeric' })} · ${deadline.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', timeZoneName: 'short' })}`;
});

const steps = computed(() => {
    const paid = props.booking.status.value === 'paid';

    return [
        { label: 'Data penumpang', done: true },
        { label: 'Pembayaran', done: paid, current: !paid },
        { label: 'Konfirmasi', done: paid, current: false },
    ];
});

const latestRejection = computed(() => props.booking.payment_proofs.find((proof) => proof.status.value === 'rejected'));
const passengerCount = computed(() => props.booking.adult_count + props.booking.child_count + props.booking.infant_count);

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

const inputClass = 'mt-1.5 block w-full rounded-[10px] border-ink-300 text-sm placeholder:text-ink-400 focus:border-brand-700 focus:ring-brand-700';
</script>

<template>
    <AppLayout :title="`Booking ${booking.code}`">
        <div class="mx-auto max-w-[680px] px-4 py-8 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('bookings.index')" class="text-sm font-semibold text-brand-700 hover:text-brand-900">← Pesanan Saya</Link>
                <ol class="flex items-center gap-4 text-xs font-semibold text-ink-500" aria-label="Tahap pemesanan">
                    <li v-for="(step, index) in steps" :key="step.label" class="flex items-center gap-1.5" :aria-current="step.current ? 'step' : undefined">
                        <span
                            class="grid size-5 place-items-center rounded-full text-[11px] font-bold"
                            :class="step.done ? 'bg-brand-100 text-brand-700' : step.current ? 'bg-brand-700 text-white' : 'ring-1 ring-ink-300 text-ink-500'"
                        >
                            <svg v-if="step.done" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7" /></svg>
                            <template v-else>{{ index + 1 }}</template>
                        </span>
                        <span :class="step.current ? 'text-brand-900' : ''">{{ step.label }}</span>
                    </li>
                </ol>
            </div>

            <div class="mt-4 space-y-4">
                <!-- Booking code and deadline -->
                <section class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-ink-200 bg-white p-5">
                    <div>
                        <p class="text-xs text-ink-500">Kode booking</p>
                        <div class="flex items-center gap-2">
                            <h1 class="text-2xl font-extrabold tracking-wide text-ink-900">{{ booking.code }}</h1>
                            <CopyButton :value="booking.code" />
                        </div>
                        <BookingStatusBadge :status="booking.status" class="mt-1" />
                    </div>
                    <div v-if="booking.accepts_payment_proof && deadlineLabel" class="text-end">
                        <p class="text-xs text-ink-500">Bayar sebelum</p>
                        <p class="text-[15px] font-extrabold text-ink-900">{{ deadlineLabel }}</p>
                        <p class="text-xs font-semibold text-gold-800">{{ timeLeft?.seconds ? `Sisa waktu ${timeLeft.label}` : 'Waktu pembayaran habis' }}</p>
                    </div>
                    <div v-else-if="booking.status.value === 'paid'" class="text-end">
                        <p class="text-xs text-ink-500">Lunas pada</p>
                        <p class="text-[15px] font-extrabold text-ink-900">{{ formatDateTime(booking.paid_at) }}</p>
                    </div>
                </section>

                <!-- Airline PNR, handed over once the booking is paid -->
                <section v-if="booking.pnr" class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-brand-950 via-brand-800 to-brand-700 p-5 text-white">
                    <div class="absolute -bottom-16 -right-10 size-48 rounded-full bg-gold-500/30 blur-3xl" aria-hidden="true"></div>
                    <div class="relative flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.14em] text-gold-300">Kode PNR maskapai</p>
                            <p class="mt-1 font-mono text-[32px] font-extrabold leading-none tracking-[0.2em]">{{ booking.pnr }}</p>
                        </div>
                        <CopyButton :value="booking.pnr" label="Salin PNR" on-dark />
                    </div>
                    <p class="relative mt-4 border-t border-white/15 pt-3 text-sm leading-relaxed text-white/85">
                        Tunjukkan kode PNR ini beserta paspor/KTP saat check-in di bandara untuk mendapatkan boarding pass.
                    </p>
                </section>

                <template v-if="booking.accepts_payment_proof">
                    <div v-if="latestRejection" class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <p class="font-bold">Bukti transfer sebelumnya ditolak</p>
                        <p class="mt-1">{{ latestRejection.rejection_reason }}</p>
                    </div>

                    <!-- Step 1: transfer -->
                    <section class="rounded-2xl border border-ink-200 bg-white p-5">
                        <h2 class="font-bold text-ink-900">1. Transfer ke salah satu rekening</h2>
                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-brand-900 px-5 py-4 text-white">
                            <div>
                                <p class="text-xs text-brand-200">Jumlah transfer (tepat sampai 3 digit terakhir)</p>
                                <p class="text-[28px] font-extrabold tracking-tight">{{ amountWithoutCode }}<span class="text-gold-300">{{ amountCode }}</span></p>
                            </div>
                            <CopyButton :value="booking.amount_due" label="Salin nominal" on-dark />
                        </div>
                        <p class="mt-2 text-xs text-ink-500">3 digit unik membantu admin mencocokkan transfer Anda lebih cepat.</p>

                        <ul v-if="bankAccounts.length" class="mt-4 grid gap-3 sm:grid-cols-2">
                            <li v-for="account in bankAccounts" :key="account.id" class="flex items-center justify-between gap-3 rounded-xl border border-ink-200 p-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-ink-900">Bank {{ account.bank_name }}</p>
                                    <p class="text-lg font-extrabold tracking-wide text-ink-900">{{ account.account_number }}</p>
                                    <p class="truncate text-xs text-ink-500">a.n. {{ account.account_name }}</p>
                                </div>
                                <CopyButton :value="account.account_number" />
                            </li>
                        </ul>
                        <p v-else class="mt-4 rounded-xl border border-ink-200 p-4 text-sm text-ink-600">Nomor rekening akan dikirim admin melalui WhatsApp.</p>
                    </section>

                    <!-- Step 2: upload receipt -->
                    <form class="rounded-2xl border border-ink-200 bg-white p-5" @submit.prevent="submitProof">
                        <h2 class="font-bold text-ink-900">2. Upload bukti transfer</h2>
                        <label class="mt-4 flex min-h-36 cursor-pointer flex-col items-center justify-center gap-1 overflow-hidden rounded-xl border-2 border-dashed border-ink-300 bg-ink-50 p-6 text-center transition hover:border-brand-400">
                            <img v-if="preview" :src="preview" alt="Pratinjau bukti transfer" class="max-h-64 rounded-lg object-contain" />
                            <template v-else>
                                <svg class="size-6 text-brand-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12" /></svg>
                                <span class="mt-1 text-sm font-bold text-ink-900">Pilih foto / screenshot bukti transfer</span>
                                <span class="text-xs text-ink-500">JPG, PNG atau WEBP, maksimal 5 MB</span>
                            </template>
                            <span v-if="preview" class="text-xs font-semibold text-brand-700">Ganti file</span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickReceipt" />
                        </label>
                        <InputError :message="proofForm.errors.receipt" class="mt-2" />

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <label class="block text-xs font-semibold text-ink-700">
                                Transfer dari bank
                                <input v-model="proofForm.sender_bank" type="text" :class="inputClass" placeholder="Mis. BCA" required />
                                <InputError :message="proofForm.errors.sender_bank" class="mt-1" />
                            </label>
                            <label class="block text-xs font-semibold text-ink-700">
                                Nama pemilik rekening
                                <input v-model="proofForm.sender_name" type="text" :class="inputClass" placeholder="Nama di rekening pengirim" required />
                                <InputError :message="proofForm.errors.sender_name" class="mt-1" />
                            </label>
                        </div>
                        <progress v-if="proofForm.progress" :value="proofForm.progress.percentage" max="100" class="mt-3 w-full" />
                        <button
                            type="submit"
                            class="mt-4 w-full rounded-[10px] bg-brand-700 py-3 text-sm font-bold text-white transition hover:bg-brand-900 disabled:opacity-50"
                            :disabled="proofForm.processing || !proofForm.receipt"
                        >
                            {{ proofForm.processing ? 'Mengunggah…' : 'Kirim bukti transfer' }}
                        </button>
                    </form>
                </template>

                <section v-else-if="booking.status.value === 'waiting_verification'" class="rounded-2xl border border-gold-200 bg-gold-50 p-5">
                    <p class="font-bold text-ink-900">Bukti transfer sedang diverifikasi</p>
                    <p class="mt-1 text-sm text-ink-700">Admin kami akan mengecek mutasi rekening dan mengonfirmasi booking Anda. Seat tetap kami tahan selama proses ini.</p>
                </section>

                <section v-else-if="booking.status.value === 'paid'" class="rounded-2xl border border-brand-200 bg-brand-50 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-brand-900">Pembayaran lunas</p>
                            <p v-if="booking.invoice_voided_at" class="mt-0.5 text-xs font-bold text-rose-700">Invoice telah dibatalkan</p>
                            <p v-else-if="booking.invoice_number" class="mt-0.5 font-mono text-xs font-bold text-brand-700">No. Invoice: {{ booking.invoice_number }}</p>
                            <p class="mt-1 text-sm text-brand-800">Terima kasih! Tim kami akan menghubungi Anda untuk dokumen perjalanan.</p>
                        </div>
                        <Link
                            v-if="booking.invoice_number && !booking.invoice_voided_at"
                            :href="route('bookings.invoice', booking.code)"
                            class="inline-flex items-center rounded-[10px] bg-brand-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-brand-900"
                        >
                            Lihat &amp; Cetak Invoice
                        </Link>
                    </div>
                </section>

                <section v-else class="rounded-2xl border border-ink-200 bg-ink-100 p-5">
                    <p class="font-bold text-ink-800">Booking {{ booking.status.label.toLowerCase() }}</p>
                    <p class="mt-1 text-sm text-ink-600">Seat sudah dilepas. Silakan buat booking baru jika masih ingin berangkat.</p>
                </section>

                <!-- Booking details -->
                <section class="rounded-2xl border border-ink-200 bg-white p-5 text-sm">
                    <h2 class="font-bold text-ink-900">Detail booking</h2>
                    <div v-if="booking.product" class="mt-3">
                        <p class="font-semibold text-ink-900">{{ booking.product.title }}</p>
                        <p class="text-ink-500">{{ booking.product.subtitle }}</p>
                        <div v-if="booking.product.type === 'flight_ticket'" class="mt-2 space-y-1 text-ink-600">
                            <p>
                                Pergi · {{ booking.product.departure_flight_number }} · {{ formatDateShort(booking.product.departure_date) }}
                            </p>
                            <p>
                                Berangkat {{ booking.product.departure_time }} · Perkiraan tiba {{ booking.product.arrival_time }}
                            </p>
                            <p>Transit: {{ booking.product.transit || 'Langsung' }}</p>
                            <template v-if="booking.product.return_date">
                                <p class="pt-1">
                                    Pulang · {{ booking.product.return_flight_number }} · {{ formatDateShort(booking.product.return_date) }}
                                </p>
                                <p>
                                    Berangkat {{ booking.product.return_departure_time || '—' }} ·
                                    Perkiraan tiba {{ booking.product.return_arrival_time || '—' }}
                                </p>
                            </template>
                        </div>
                        <p v-else-if="booking.product.departure_date" class="text-ink-500">
                            Berangkat {{ formatDateShort(booking.product.departure_date) }}
                        </p>
                    </div>

                    <p class="mt-4 text-xs font-bold uppercase tracking-wide text-ink-500">Penumpang ({{ passengerCount }})</p>
                    <ul class="mt-1 divide-y divide-ink-100">
                        <li v-for="passenger in booking.passengers" :key="passenger.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                            <div>
                                <p class="font-semibold text-ink-800">{{ passenger.full_name }}</p>
                                <p class="text-ink-500">
                                    {{ passenger.type.label }}
                                    <template v-if="passenger.birth_date"> · lahir {{ formatDate(passenger.birth_date) }}</template>
                                </p>
                            </div>
                            <p class="text-ink-500">{{ passenger.passport_number ? `Paspor ${passenger.passport_number}` : 'Paspor belum diisi' }}</p>
                        </li>
                    </ul>

                    <dl class="mt-3 space-y-1.5 border-t border-ink-100 pt-3">
                        <div v-if="booking.room_type" class="flex justify-between"><dt class="text-ink-500">Kamar</dt><dd class="font-semibold">{{ booking.room_type }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-500">Harga</dt><dd>{{ formatRupiah(booking.total_price) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-500">Kode unik</dt><dd>{{ formatRupiah(booking.unique_code) }}</dd></div>
                        <div class="flex justify-between text-base"><dt class="font-semibold">Total transfer</dt><dd class="font-extrabold text-brand-700">{{ formatRupiah(booking.amount_due) }}</dd></div>
                    </dl>

                    <p class="mt-4 text-xs font-bold uppercase tracking-wide text-ink-500">Kontak pemesan</p>
                    <p class="mt-1 text-ink-800">{{ booking.contact_name }} · {{ booking.contact_phone }}<template v-if="booking.contact_email"> · {{ booking.contact_email }}</template></p>
                </section>

                <section v-if="booking.payment_proofs.length" class="rounded-2xl border border-ink-200 bg-white p-5">
                    <h2 class="font-bold text-ink-900">Riwayat bukti transfer</h2>
                    <ul class="mt-2 divide-y divide-ink-100 text-sm">
                        <li v-for="proof in booking.payment_proofs" :key="proof.id" class="flex flex-wrap justify-between gap-2 py-3">
                            <div>
                                <p class="font-semibold text-ink-800">{{ proof.sender_bank }} · {{ proof.sender_name }}</p>
                                <p class="text-ink-500">{{ formatDateTime(proof.uploaded_at) }}</p>
                                <p v-if="proof.rejection_reason" class="text-red-700">{{ proof.rejection_reason }}</p>
                            </div>
                            <span class="font-semibold" :class="{ 'text-gold-800': proof.status.value === 'pending', 'text-brand-700': proof.status.value === 'approved', 'text-red-700': proof.status.value === 'rejected' }">{{ proof.status.label }}</span>
                        </li>
                    </ul>
                </section>

                <div class="flex flex-wrap items-center justify-between gap-3 text-xs">
                    <button v-if="booking.can_cancel" type="button" class="font-semibold text-red-700 hover:text-red-900" @click="cancelBooking">Batalkan booking</button>
                    <span v-else />
                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="font-bold text-brand-700 hover:text-brand-900">Butuh bantuan? Chat admin</a>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
