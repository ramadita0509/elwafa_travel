<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FlightSearchForm from '@/Components/FlightSearchForm.vue';
import FlightTicketCard from '@/Components/FlightTicketCard.vue';
import InputError from '@/Components/InputError.vue';
import UmrohPackageCard from '@/Components/UmrohPackageCard.vue';
import UmrohSearchForm from '@/Components/UmrohSearchForm.vue';

const props = defineProps({
    selectedMonth: String,
    flightTickets: Object,
    umrohPackages: Object,
    searchOptions: Object,
    umrohSearchOptions: Object,
});

const tab = ref('tiket');
const loadingMonth = ref(null);

const pickMonth = (month) => {
    loadingMonth.value = month;
    router.get(route('home'), { bulan: month }, {
        only: ['flightTickets', 'selectedMonth'],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => (loadingMonth.value = null),
    });
};

const checkForm = useForm({ code: '', phone: '' });
const checkBooking = () => checkForm.post(route('bookings.check'), { preserveScroll: true });

const promises = [
    { title: 'Seat pasti ada', text: 'Setiap jadwal punya PNR grup. Sisa seat yang tampil adalah stok sebenarnya.', icon: 'shield' },
    { title: 'Bayar via transfer bank', text: 'Tanpa kartu kredit. Upload bukti transfer, admin verifikasi.', icon: 'card' },
    { title: 'Dikonfirmasi admin', text: 'Setelah lunas, tim kami menghubungi Anda via WhatsApp untuk dokumen perjalanan.', icon: 'chat' },
];

const steps = [
    { title: 'Pilih jadwal', text: 'Cari tiket atau paket umroh berdasarkan bulan dan rute.' },
    { title: 'Isi data penumpang', text: 'Nama sesuai paspor. Seat langsung ditahan untuk Anda.' },
    { title: 'Transfer & upload bukti', text: 'Transfer sesuai nominal sebelum batas waktu, lalu upload buktinya.' },
    { title: 'Booking dikonfirmasi', text: 'Admin memverifikasi pembayaran dan menghubungi Anda via WhatsApp.' },
];

const tabClass = (active) => active
    ? 'border-brand-700 font-bold text-brand-700'
    : 'border-transparent font-semibold text-ink-500 hover:text-ink-900';
</script>

<template>
    <AppLayout title="Tiket Pesawat & Paket Umroh">
        <section class="bg-brand-900 text-white">
            <div class="mx-auto flex max-w-[1200px] flex-col gap-5 px-6 pb-24 pt-[72px]">
                <h1 class="text-4xl font-extrabold leading-tight sm:text-5xl">Tiket Pesawat &amp; Paket Umroh</h1>
                <p class="text-lg leading-relaxed text-brand-200">Pilih jadwal, booking, bayar via transfer.</p>
            </div>
        </section>

        <div class="mx-auto -mt-16 max-w-[1200px] px-6">
            <div class="rounded-[18px] bg-white px-6 pb-6 pt-2 shadow-[0_16px_40px_rgba(10,63,55,0.14)]">
                <div role="tablist" aria-label="Jenis produk" class="mb-5 flex gap-2 border-b border-ink-200">
                    <button type="button" role="tab" :aria-selected="tab === 'tiket'" class="border-b-[3px] px-3 py-4 text-[15px]" :class="tabClass(tab === 'tiket')" @click="tab = 'tiket'">Tiket Pesawat</button>
                    <button type="button" role="tab" :aria-selected="tab === 'umroh'" class="border-b-[3px] px-3 py-4 text-[15px]" :class="tabClass(tab === 'umroh')" @click="tab = 'umroh'">Paket Umroh</button>
                </div>
                <FlightSearchForm v-if="tab === 'tiket'" :options="searchOptions" />
                <UmrohSearchForm v-else :options="umrohSearchOptions" />
            </div>
        </div>

        <div class="mx-auto grid max-w-[1200px] gap-4 px-6 pt-8 md:grid-cols-3">
            <div v-for="promise in promises" :key="promise.title" class="flex items-start gap-3.5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-100 text-brand-700">
                    <svg class="size-[22px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <template v-if="promise.icon === 'shield'"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></template>
                        <template v-else-if="promise.icon === 'card'"><rect x="2" y="5" width="20" height="14" rx="2" /><path d="M2 10h20" /></template>
                        <path v-else d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 21l2-5.2A8.4 8.4 0 0 1 12 3a8.4 8.4 0 0 1 9 8.5z" />
                    </svg>
                </span>
                <div>
                    <p class="font-bold">{{ promise.title }}</p>
                    <p class="text-sm leading-normal text-ink-500">{{ promise.text }}</p>
                </div>
            </div>
        </div>

        <section class="mx-auto max-w-[1200px] px-6 pt-16">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="mb-1.5 text-3xl font-extrabold">Tiket tersedia</h2>
                    <p class="text-ink-500">Pilih bulan keberangkatan untuk melihat seat yang masih ada.</p>
                </div>
                <Link :href="route('flight-tickets.index', selectedMonth ? { month: selectedMonth } : {})" class="font-bold text-brand-700 hover:text-brand-900">Lihat semua tiket</Link>
            </div>

            <div v-if="searchOptions.months.length" role="group" aria-label="Bulan keberangkatan" class="mb-5 flex flex-wrap gap-2">
                <button
                    v-for="month in searchOptions.months"
                    :key="month.value"
                    type="button"
                    :aria-pressed="month.value === props.selectedMonth"
                    class="min-h-11 rounded-full border px-4 py-2.5 text-sm transition"
                    :class="month.value === props.selectedMonth
                        ? 'border-brand-700 bg-brand-700 font-bold text-white'
                        : 'border-ink-300 bg-white font-semibold text-ink-900 hover:border-brand-700'"
                    @click="pickMonth(month.value)"
                >
                    {{ month.short_label }}
                    <span class="font-medium" :class="month.value === props.selectedMonth ? 'opacity-80' : 'text-ink-500'">· {{ month.count }} jadwal</span>
                </button>
            </div>

            <div v-if="flightTickets.data.length" class="grid gap-4 transition-opacity sm:grid-cols-2 lg:grid-cols-4" :class="{ 'opacity-50': loadingMonth }">
                <FlightTicketCard v-for="ticket in flightTickets.data" :key="ticket.id" :ticket="ticket" />
            </div>
            <p v-else class="rounded-2xl border border-dashed border-ink-300 bg-white p-10 text-center text-ink-500">Belum ada seat tersedia. Cek lagi nanti, ya.</p>
        </section>

        <section id="paket-umroh" class="mx-auto max-w-[1200px] px-6 pt-[72px]">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="mb-1.5 text-3xl font-extrabold">Paket umroh</h2>
                    <p class="text-ink-500">Harga per orang, sudah termasuk tiket, visa dan hotel.</p>
                </div>
                <Link :href="route('umroh-packages.index')" class="font-bold text-brand-700 hover:text-brand-900">Lihat semua paket</Link>
            </div>
            <div v-if="umrohPackages.data.length" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <UmrohPackageCard v-for="item in umrohPackages.data" :key="item.id" :umroh-package="item" />
            </div>
            <p v-else class="rounded-2xl border border-dashed border-ink-300 bg-white p-10 text-center text-ink-500">Paket umroh berikutnya segera hadir.</p>
        </section>

        <section id="cara-pesan" class="mx-auto max-w-[1200px] scroll-mt-24 px-6 pt-[72px]">
            <h2 class="mb-6 text-3xl font-extrabold">Cara memesan</h2>
            <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="(step, index) in steps" :key="step.title" class="flex flex-col gap-2 rounded-2xl border border-ink-200 bg-white p-5">
                    <span
                        class="grid size-9 place-items-center rounded-full font-extrabold"
                        :class="index === steps.length - 1 ? 'bg-gold-300 text-gold-950' : 'bg-brand-700 text-white'"
                    >{{ index + 1 }}</span>
                    <p class="text-base font-bold">{{ step.title }}</p>
                    <p class="text-sm leading-normal text-ink-500">{{ step.text }}</p>
                </li>
            </ol>
        </section>

        <section id="cek-booking" class="mx-auto max-w-[1200px] scroll-mt-24 px-6 py-[72px]">
            <div class="flex flex-wrap items-center justify-between gap-6 rounded-[20px] bg-brand-700 p-8 text-white">
                <div class="max-w-[460px]">
                    <h2 class="mb-2 text-[26px] font-extrabold">Sudah pesan? Cek status booking</h2>
                    <p class="leading-normal text-brand-200">Masukkan kode booking dan nomor WhatsApp yang dipakai saat memesan.</p>
                </div>
                <form class="flex max-w-[560px] flex-1 flex-wrap gap-2.5" @submit.prevent="checkBooking">
                    <label class="flex flex-[1_1_180px] flex-col gap-1 text-[13px] font-semibold text-brand-200">
                        Kode booking
                        <input v-model="checkForm.code" type="text" placeholder="EWF-XXXXXX" required autocomplete="off" class="rounded-[10px] border-0 px-3.5 py-3 text-[15px] uppercase text-ink-900 placeholder:normal-case focus:ring-2 focus:ring-gold-300" />
                    </label>
                    <label class="flex flex-[1_1_180px] flex-col gap-1 text-[13px] font-semibold text-brand-200">
                        No. WhatsApp
                        <input v-model="checkForm.phone" type="tel" placeholder="08xx" required autocomplete="tel" class="rounded-[10px] border-0 px-3.5 py-3 text-[15px] text-ink-900 focus:ring-2 focus:ring-gold-300" />
                    </label>
                    <button type="submit" class="self-end rounded-[10px] bg-gold-300 px-[22px] py-3 font-extrabold text-gold-950 hover:bg-gold-200 disabled:opacity-60" :disabled="checkForm.processing">Cek</button>
                    <div class="basis-full">
                        <InputError :message="checkForm.errors.code || checkForm.errors.phone" class="[&_p]:font-semibold [&_p]:text-gold-200" />
                    </div>
                </form>
            </div>
        </section>
    </AppLayout>
</template>
