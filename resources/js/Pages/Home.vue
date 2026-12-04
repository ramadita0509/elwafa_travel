<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import FlightSearchForm from '@/Components/FlightSearchForm.vue';
import FlightTicketCard from '@/Components/FlightTicketCard.vue';
import UmrohPackageCard from '@/Components/UmrohPackageCard.vue';

defineProps({
    flightTickets: Object,
    umrohPackages: Object,
    searchOptions: Object,
});

const steps = [
    { title: 'Pilih seat atau paket', text: 'Harga per orang sudah jelas, sisa seat selalu terbaru.' },
    { title: 'Isi data penumpang', text: 'Nama sesuai paspor. Seat langsung kami tahan untuk Anda.' },
    { title: 'Transfer & unggah bukti', text: 'Transfer sesuai nominal + kode unik, unggah bukti, beres.' },
];
</script>

<template>
    <AppLayout title="Tiket Grup & Paket Umroh">
        <section class="relative overflow-hidden bg-brand-950">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_80%_20%,rgba(236,198,84,0.25),transparent_45%),radial-gradient(circle_at_10%_90%,rgba(16,179,138,0.3),transparent_40%)]" />
            <div class="relative mx-auto max-w-7xl px-4 pb-28 pt-16 sm:px-6 lg:px-8 lg:pt-24">
                <p class="inline-flex rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-gold-300 ring-1 ring-white/15">Seat grup · Umroh · Transfer bank</p>
                <h1 class="mt-5 max-w-3xl text-4xl font-extrabold leading-tight tracking-tight text-white sm:text-5xl">
                    Berangkat lebih tenang,<br /><span class="text-gold-300">harga grup</span> untuk semua.
                </h1>
                <p class="mt-4 max-w-xl text-lg text-brand-100/90">Seat tiket pesawat grup ke Jeddah, Madinah, dan tujuan lainnya, plus paket umroh terjadwal—langsung dari Elwafa Travel.</p>
            </div>
        </section>

        <div class="relative mx-auto -mt-16 max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white p-5 shadow-xl ring-1 ring-stone-200 sm:p-6">
                <FlightSearchForm :options="searchOptions" />
            </div>
        </div>

        <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-stone-900">Seat tiket grup terdekat</h2>
                    <p class="mt-1 text-stone-500">Keberangkatan paling dekat yang masih tersedia.</p>
                </div>
                <Link :href="route('flight-tickets.index')" class="shrink-0 text-sm font-semibold text-brand-700 hover:text-brand-900">Lihat semua →</Link>
            </div>
            <div v-if="flightTickets.data.length" class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <FlightTicketCard v-for="ticket in flightTickets.data" :key="ticket.id" :ticket="ticket" />
            </div>
            <p v-else class="mt-6 rounded-3xl border border-dashed border-stone-300 p-10 text-center text-stone-500">Belum ada seat tersedia. Cek lagi nanti, ya.</p>
        </section>

        <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-stone-900">Paket umroh</h2>
                    <p class="mt-1 text-stone-500">Program terjadwal dengan hotel dan maskapai pilihan.</p>
                </div>
                <Link :href="route('umroh-packages.index')" class="shrink-0 text-sm font-semibold text-brand-700 hover:text-brand-900">Lihat semua →</Link>
            </div>
            <div v-if="umrohPackages.data.length" class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <UmrohPackageCard v-for="item in umrohPackages.data" :key="item.id" :umroh-package="item" />
            </div>
            <p v-else class="mt-6 rounded-3xl border border-dashed border-stone-300 p-10 text-center text-stone-500">Paket umroh berikutnya segera hadir.</p>
        </section>

        <section class="mx-auto mt-16 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-5 rounded-3xl bg-gold-50 p-8 ring-1 ring-gold-200 md:grid-cols-3">
                <div v-for="(step, index) in steps" :key="step.title" class="flex gap-4">
                    <span class="grid size-10 shrink-0 place-items-center rounded-2xl bg-brand-700 font-extrabold text-white">{{ index + 1 }}</span>
                    <div>
                        <p class="font-bold text-stone-900">{{ step.title }}</p>
                        <p class="mt-1 text-sm text-stone-600">{{ step.text }}</p>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
