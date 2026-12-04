<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import { formatDateShort, formatDateTime, formatRupiah } from '@/format';

const props = defineProps({
    booking: Object,
    backUrl: String,
    downloadUrl: String,
});

const company = computed(() => usePage().props.company ?? {});
const passengerCount = computed(() => props.booking.adult_count + props.booking.child_count + props.booking.infant_count);

const printInvoice = () => window.print();
</script>

<template>
    <div class="min-h-screen bg-slate-100 px-4 py-8 text-slate-800 print:bg-white print:p-0">
        <Head :title="`Invoice ${booking.invoice_number || booking.code}`" />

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
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-extrabold uppercase tracking-wide text-emerald-700">
                            <span class="size-2 rounded-full bg-emerald-500"></span>
                            Pembayaran Lunas
                        </span>
                        <p class="mt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">No. Invoice</p>
                        <p class="font-mono text-lg font-extrabold text-slate-900">{{ booking.invoice_number || booking.code }}</p>
                        <p class="mt-1 text-xs text-slate-500">Kode booking: {{ booking.code }}</p>
                        <p v-if="booking.pnr" class="mt-1 text-xs font-bold text-brand-800">Kode PNR: {{ booking.pnr }}</p>
                    </div>
                </header>

                <section class="px-6 pt-6 sm:px-8">
                    <h1 class="text-base font-bold text-slate-900">Detail Kontak</h1>
                    <div class="mt-3 grid gap-4 rounded-lg border border-slate-200 p-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs text-slate-500">Nama</p>
                            <p class="mt-1 text-sm font-semibold">{{ booking.contact_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Alamat Email</p>
                            <p class="mt-1 break-all text-sm font-semibold">{{ booking.contact_email || '—' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-slate-500">Nomor Telepon</p>
                            <p class="mt-1 text-sm font-semibold">{{ booking.contact_phone }}</p>
                        </div>
                    </div>
                </section>

                <section class="px-6 pt-7 sm:px-8">
                    <h2 class="text-base font-bold text-slate-900">Detail Pembayaran</h2>
                    <div class="mt-3 overflow-hidden rounded-lg border border-slate-200">
                        <div class="grid gap-4 border-b border-dashed border-slate-300 bg-slate-50 px-4 py-3 text-sm sm:grid-cols-2">
                            <div>
                                <p class="text-xs text-slate-500">Waktu Pembayaran</p>
                                <p class="mt-1 font-semibold">{{ formatDateTime(booking.paid_at) }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Metode Pembayaran</p>
                                <p class="mt-1 font-semibold">Transfer bank</p>
                            </div>
                        </div>

                        <div class="overflow-x-auto px-4">
                            <table class="w-full min-w-[560px] text-left text-sm">
                                <thead>
                                    <tr class="border-b border-slate-200 text-xs font-bold text-slate-500">
                                        <th class="py-3 pr-4">No.</th>
                                        <th class="py-3 pr-4">Jenis Produk</th>
                                        <th class="py-3 pr-4">Deskripsi</th>
                                        <th class="py-3 text-right">Jumlah Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-b border-slate-200 align-top">
                                        <td class="py-4 pr-4">1</td>
                                        <td class="py-4 pr-4 font-semibold">{{ booking.product?.type === 'umroh_package' ? 'Paket Umroh' : 'Tiket Pesawat' }}</td>
                                        <td class="py-4 pr-4">
                                            <p class="font-bold text-slate-900">{{ booking.product?.title || 'Produk Elwafa' }}</p>
                                            <p v-if="booking.product" class="mt-1 text-xs text-slate-600">{{ booking.product.subtitle }}</p>
                                            <div v-if="booking.product?.type === 'flight_ticket'" class="mt-2 space-y-1 text-xs text-slate-600">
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
                                            <p v-else-if="booking.product?.departure_date" class="text-xs text-slate-600">
                                                Berangkat {{ formatDateShort(booking.product.departure_date) }}
                                            </p>
                                            <p class="mt-1 text-xs text-slate-600">
                                                {{ passengerCount }} penumpang<template v-if="booking.room_type"> · Kamar {{ booking.room_type }}</template>
                                            </p>
                                        </td>
                                        <td class="py-4 text-right font-semibold">{{ formatRupiah(booking.total_price) }}</td>
                                    </tr>
                                    <tr class="border-b border-slate-200">
                                        <td colspan="3" class="py-3 pr-4 text-right text-slate-600">Kode unik transfer</td>
                                        <td class="py-3 text-right font-semibold">{{ formatRupiah(booking.unique_code) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="py-4 pr-4 text-right font-extrabold text-slate-900">Total Pembayaran</td>
                                        <td class="py-4 text-right text-lg font-extrabold text-orange-600">{{ formatRupiah(booking.amount_due) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </section>

                <section v-if="booking.passengers?.length" class="px-6 pt-6 sm:px-8">
                    <h2 class="text-sm font-bold text-slate-900">Daftar Penumpang</h2>
                    <ul class="mt-2 divide-y divide-slate-200 rounded-lg border border-slate-200 text-sm">
                        <li v-for="passenger in booking.passengers" :key="passenger.id" class="flex justify-between gap-4 px-4 py-2.5">
                            <span class="font-semibold">{{ passenger.full_name }}</span>
                            <span class="text-slate-500">{{ passenger.type.label }}</span>
                        </li>
                    </ul>
                </section>

                <footer class="mt-7 border-t border-slate-200 bg-slate-50 px-6 py-5 text-xs text-slate-600 sm:px-8">
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <p class="text-slate-500">Nama Perusahaan</p>
                            <p class="mt-1 font-semibold text-slate-800">Elwafa Tour &amp; Travel</p>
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
                        Invoice ini diterbitkan secara elektronik oleh Elwafa Tour &amp; Travel.
                    </p>
                </footer>
            </article>
        </main>
    </div>
</template>
