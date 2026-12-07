<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { formatDateShort, formatDateTime, formatRupiah } from '@/format';

const props = defineProps({
    booking: Object,
    invoice: Object,
    isVoided: Boolean,
    backUrl: String,
    downloadUrl: String,
});

const page = usePage();
const company = computed(() => page.props.company ?? {});
const passengerCount = computed(() => props.booking
    ? props.booking.adult_count + props.booking.child_count + props.booking.infant_count
    : 0);

const printInvoice = () => window.print();
const terms = [
    'Deposit 30% (NONREFUNDABLE & NONTRANSFERABLE to other PNR or switch DATE)',
    'Deposit will be NONREFUNDABLE & NONTRANSFERABLE to other PNR or switch DATE',
    'Deadline Submit FULL PAYMENT as per original total seats confirmed 31D before departure',
    'Deposit Time limit extension will be not allowed',
    'CHD Fare not applicable',
    'INF Fare will be 20% from FIT market fare available',
    'Group materialization 80% apply from total seats confirm held for 31days before departure',
    'Materialization penalty will be applied as per deposit payment finalized',
    'Ticket conditions FIX DATE/FIX FLIGHT/NONREBOOK/NONREROUTE/NONREFUND',
];
</script>

<template>
    <div class="min-h-screen bg-slate-100 px-4 py-8 text-slate-800 print:bg-white print:p-0">
        <Head :title="`Invoice ${invoice.number}`" />

        <main class="mx-auto max-w-4xl">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <a :href="backUrl" class="text-sm font-semibold text-brand-700 hover:text-brand-900">
                    ← Kembali
                </a>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50"
                        @click="printInvoice"
                    >
                        Cetak
                    </button>
                    <a
                        :href="downloadUrl"
                        class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-bold text-white hover:bg-brand-900"
                    >
                        Unduh PDF
                    </a>
                </div>
            </div>

            <article class="overflow-hidden border border-slate-200 bg-white shadow-sm print:border-0 print:shadow-none">
                <header class="flex flex-wrap items-start justify-between gap-5 border-b border-slate-200 px-6 py-6 sm:px-8">
                    <div class="space-y-1">
                        <img
                            src="/images/brand/elwafa-logo.png"
                            alt="El Wafa Travel"
                            class="h-16 w-auto max-w-[220px] object-contain object-left"
                        />
                    </div>
                    <div class="text-right">
                        <span
                            class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-extrabold uppercase tracking-wide"
                            :class="isVoided ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                        >
                            <span class="size-2 rounded-full" :class="isVoided ? 'bg-rose-500' : 'bg-emerald-500'"></span>
                            {{ isVoided ? 'Invoice di-void' : booking ? 'Pembayaran Lunas' : 'Invoice diterbitkan' }}
                        </span>
                        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">No. Invoice</p>
                        <p class="font-mono text-lg font-extrabold text-slate-900">{{ invoice.number }}</p>
                        <p v-if="booking" class="mt-1 text-xs text-slate-500">Kode booking: {{ booking.code }}</p>
                        <p v-if="booking?.pnr" class="mt-1 text-xs font-bold text-brand-800">Kode PNR: {{ booking.pnr }}</p>
                    </div>
                </header>

                <div v-if="isVoided" class="border-b border-rose-200 bg-rose-50 px-6 py-3 text-sm font-semibold text-rose-800 sm:px-8">
                    Invoice ini telah di-void dan tetap disimpan untuk riwayat.
                </div>

                <section class="px-6 pt-6 sm:px-8">
                    <h1 class="text-base font-bold text-slate-900">Detail Kontak</h1>
                    <div class="mt-3 grid gap-4 rounded-lg border border-slate-200 p-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs text-slate-500">Nama</p>
                            <p class="mt-1 text-sm font-semibold">{{ invoice.billing_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Alamat Email</p>
                            <p class="mt-1 break-all text-sm font-semibold">{{ invoice.billing_email || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Nomor Telepon</p>
                            <p class="mt-1 text-sm font-semibold">{{ invoice.billing_phone || '—' }}</p>
                        </div>
                    </div>
                </section>

                <section class="px-6 pt-7 sm:px-8">
                    <h2 class="text-base font-bold text-slate-900">{{ booking ? 'Detail Pembayaran' : 'Rincian Invoice' }}</h2>
                    <div class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                        <div class="grid gap-4 border-b border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-slate-500">{{ booking ? 'Waktu Pembayaran' : 'Tanggal Terbit' }}</p>
                                <p class="mt-1 font-semibold">{{ formatDateTime(booking?.paid_at || invoice.issued_at) }}</p>
                            </div>
                            <div v-if="booking">
                                <p class="text-xs text-slate-500">Metode Pembayaran</p>
                                <p class="mt-1 font-semibold">Transfer bank</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto px-4">
                            <table class="w-full min-w-[600px] text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-xs font-bold text-slate-500">
                                        <th class="py-3 pr-4">No.</th>
                                        <th class="py-3 pr-4">Deskripsi</th>
                                        <th class="py-3 pr-4 text-right">Jumlah</th>
                                        <th class="py-3 pr-4 text-right">Harga satuan</th>
                                        <th class="py-3 text-right">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, index) in invoice.items" :key="index" class="border-b border-slate-200 align-top">
                                        <td class="py-4 pr-4">{{ index + 1 }}</td>
                                        <td class="py-4 pr-4">
                                            <p class="font-bold text-slate-900">{{ item.description }}</p>
                                            <p v-if="booking?.product" class="mt-1 text-xs text-slate-600">{{ booking.product.subtitle }}</p>
                                            <div v-if="index === 0 && booking?.product?.type === 'flight_ticket'" class="mt-2 space-y-1 text-xs text-slate-600">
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
                                            <p v-else-if="index === 0 && booking?.product?.departure_date" class="text-xs text-slate-600">
                                                Berangkat {{ formatDateShort(booking.product.departure_date) }}
                                            </p>
                                            <p v-if="index === 0 && booking" class="mt-1 text-xs text-slate-600">
                                                {{ passengerCount }} penumpang
                                            </p>
                                        </td>
                                        <td class="py-4 pr-4 text-right">{{ item.quantity }}</td>
                                        <td class="py-4 pr-4 text-right">{{ formatRupiah(item.unit_price) }}</td>
                                        <td class="py-4 text-right font-semibold">{{ formatRupiah(item.quantity * item.unit_price) }}</td>
                                    </tr>
                                    <tr v-if="booking?.unique_code" class="border-b border-slate-200">
                                        <td colspan="4" class="py-3 pr-4 text-right text-slate-600">Kode unik transfer</td>
                                        <td class="py-3 text-right font-semibold">{{ formatRupiah(booking.unique_code) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4" class="py-4 pr-4 text-right font-extrabold text-slate-900">Total Invoice</td>
                                        <td class="py-4 text-right text-lg font-extrabold text-orange-600">{{ formatRupiah(invoice.amount) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>

                <section v-if="invoice.notes" class="px-6 pt-6 sm:px-8">
                    <h2 class="text-sm font-bold text-slate-900">Catatan invoice</h2>
                    <p class="mt-2 whitespace-pre-line rounded-lg border border-slate-200 p-4 text-sm text-slate-700">{{ invoice.notes }}</p>
                </section>

                <section v-if="booking?.passengers?.length" class="px-6 pt-6 sm:px-8">
                    <h2 class="text-sm font-bold text-slate-900">Daftar Penumpang</h2>
                    <ul class="mt-2 divide-y divide-slate-200 rounded-lg border border-slate-200 text-sm">
                        <li v-for="passenger in booking.passengers" :key="passenger.id" class="flex justify-between gap-4 px-4 py-2.5">
                            <span class="font-semibold">{{ passenger.full_name }}</span>
                            <span class="text-slate-500">{{ passenger.type.label }}</span>
                        </li>
                    </ul>
                </section>

                <section class="px-6 pt-6 sm:px-8">
                    <h2 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Syarat &amp; Ketentuan</h2>
                    <ul class="mt-2 list-disc space-y-0.5 ps-4 text-[11px] leading-relaxed text-slate-500">
                        <li v-for="(rule, index) in terms" :key="index">{{ rule }}</li>
                    </ul>
                </section>

                <footer class="mt-7 border-t border-slate-200 bg-slate-50 px-6 py-5 text-xs text-slate-600 sm:px-8">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <p class="text-slate-500">Nama Perusahaan</p>
                            <p class="mt-1 font-semibold text-slate-800">Elwafa Travel</p>
                        </div>
                        <div>
                            <p class="text-slate-500">Nomor Telepon / Email</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ company.whatsapp || company.email || '—' }}</p>
                        </div>
                        <div v-if="company.email && company.whatsapp">
                            <p class="text-slate-500">Email</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ company.email }}</p>
                        </div>
                        <div class="sm:col-span-3">
                            <p class="text-slate-500">Alamat</p>
                            <p class="mt-1 font-semibold text-slate-800">{{ company.address || '—' }}</p>
                        </div>
                    </div>
                    <p class="mt-5 border-t border-slate-200 pt-3 text-center">
                        Invoice ini diterbitkan secara elektronik oleh Elwafa Travel.
                    </p>
                </footer>
            </article>
        </main>
    </div>
</template>
