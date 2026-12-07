<script setup>
import { reactive, ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import PartnerAirlines from '@/Components/PartnerAirlines.vue';
import CardCarousel from '@/Components/CardCarousel.vue';
import FlightSearchForm from '@/Components/FlightSearchForm.vue';
import FlightTicketCard from '@/Components/FlightTicketCard.vue';
import InputError from '@/Components/InputError.vue';
import PopularDestinationCard from '@/Components/PopularDestinationCard.vue';

const props = defineProps({
    selectedMonth: String,
    flightTickets: Object,
    popularDestinations: Array,
    partners: Array,
    searchOptions: Object,
    catalogRegions: Object,
});

const tab = ref('tiket');
const catalogSearch = reactive({ region: '', pax: '' });
const searchCatalog = () => {
    const paxKey = tab.value === 'group' ? 'passengers' : 'pax';
    const params = { ...(catalogSearch.region ? { slug: catalogSearch.region } : {}), ...(Number(catalogSearch.pax) > 0 ? { [paxKey]: Number(catalogSearch.pax) } : {}) };
    router.get(route(tab.value === 'group' ? 'catalog.group' : 'catalog.paket-la', params));
};
const pickTab = (value) => {
    tab.value = value;
    catalogSearch.region = '';
};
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
    { title: 'Pilih jadwal', text: 'Cari tiket group, paket LA, atau visa sesuai rombongan Anda.' },
    { title: 'Isi data perwakilan', text: 'Cukup 1 orang perwakilan untuk seluruh jamaah. Seat langsung ditahan.' },
    { title: 'Transfer & upload bukti', text: 'Transfer sesuai nominal sebelum batas waktu, lalu upload buktinya.' },
    { title: 'Booking dikonfirmasi', text: 'Admin memverifikasi pembayaran dan menghubungi Anda via WhatsApp.' },
];

const tabClass = (active) => active
    ? 'border-brand-700 font-bold text-brand-700'
    : 'border-transparent font-semibold text-ink-500 hover:text-ink-900';
</script>

<template>
    <AppLayout title="Tiket Pesawat, Tiket Group & Paket LA">
        <section class="relative isolate overflow-hidden bg-brand-950 text-white">
            <img src="/images/umroh/makkah.jpg" alt="" class="absolute inset-y-0 right-0 -z-10 h-full w-full object-cover object-[60%_60%] opacity-60 md:w-[62%]" />
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-950 via-brand-950/90 to-brand-900/30 md:via-brand-950/80" aria-hidden="true"></div>
            <div class="bg-star-pattern absolute inset-0 -z-10 [mask-image:linear-gradient(to_right,black,transparent_75%)]" aria-hidden="true"></div>
            <div class="absolute -bottom-48 -left-32 -z-10 size-[420px] rounded-full bg-gold-500/20 blur-[120px]" aria-hidden="true"></div>
            <div class="absolute -right-20 -top-32 -z-10 size-[380px] rounded-full bg-brand-500/40 blur-[110px]" aria-hidden="true"></div>

            <svg class="pointer-events-none absolute bottom-24 right-[8%] -z-10 hidden h-40 w-[440px] lg:block" viewBox="0 0 440 160" fill="none" aria-hidden="true">
                <path d="M4 150 C 120 140, 260 110, 400 24" stroke="#FFA03A" stroke-width="2.5" stroke-dasharray="2 10" stroke-linecap="round" />
                <path transform="translate(392 14) rotate(58) scale(1.3)" d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z" fill="#FFA03A" />
            </svg>

            <div class="mx-auto flex max-w-[1200px] flex-col gap-5 px-6 pb-28 pt-[72px]">
                <span class="inline-flex w-fit items-center gap-2 rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-bold uppercase tracking-[0.14em] text-gold-300 ring-1 ring-white/15 backdrop-blur">
                    <span class="size-1.5 rounded-full bg-gold-400"></span>
                    Your Ticketing Solution
                </span>
                <h1 class="text-4xl font-extrabold leading-tight text-gold-300 sm:text-5xl lg:whitespace-nowrap">
                    Tiket Pesawat Lengkap
                </h1>
                <p class="max-w-[520px] text-lg leading-relaxed text-white/80">Pilih jadwal, booking, bayar via transfer.</p>
            </div>

            <div class="absolute inset-x-0 bottom-0 h-1.5 bg-gradient-to-r from-gold-500 via-gold-300 to-brand-500" aria-hidden="true"></div>
        </section>

        <div class="relative z-10 mx-auto -mt-16 max-w-[1200px] px-6">
            <div class="rounded-[18px] bg-white px-6 pb-6 pt-2 shadow-[0_16px_40px_rgba(7,31,74,0.16)]">
                <div role="tablist" aria-label="Jenis produk" class="mb-5 flex gap-2 border-b border-ink-200">
                    <button type="button" role="tab" :aria-selected="tab === 'tiket'" class="border-b-[3px] px-3 py-4 text-[15px]" :class="tabClass(tab === 'tiket')" @click="pickTab('tiket')">Tiket Pesawat</button>
                    <button type="button" role="tab" :aria-selected="tab === 'group'" class="border-b-[3px] px-3 py-4 text-[15px]" :class="tabClass(tab === 'group')" @click="pickTab('group')">Tiket Group</button>
                    <button type="button" role="tab" :aria-selected="tab === 'paket-la'" class="border-b-[3px] px-3 py-4 text-[15px]" :class="tabClass(tab === 'paket-la')" @click="pickTab('paket-la')">Paket LA</button>
                </div>
                <FlightSearchForm v-if="tab === 'tiket'" :options="searchOptions" />
                <form v-else class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end" @submit.prevent="searchCatalog">
                    <label class="block">
                        <span class="text-sm font-semibold text-ink-500">Tujuan</span>
                        <select v-model="catalogSearch.region" class="mt-1.5 w-full rounded-xl border-ink-200 py-3 font-semibold text-ink-900 focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Semua tujuan</option>
                            <option v-for="(name, slug) in catalogRegions[tab]" :key="slug" :value="slug">{{ name }}</option>
                        </select>
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold text-ink-500">Jumlah pax</span>
                        <input v-model="catalogSearch.pax" type="number" inputmode="numeric" min="1" max="500" placeholder="Semua — tulis jumlah pax" class="mt-1.5 w-full rounded-xl border-ink-200 py-3 font-semibold text-ink-900 placeholder:font-normal placeholder:text-ink-400 focus:border-brand-500 focus:ring-brand-500">
                    </label>
                    <button type="submit" class="rounded-xl bg-brand-800 px-8 py-3.5 font-bold text-white transition hover:bg-brand-900">
                        Cari {{ tab === 'group' ? 'Tiket Group' : 'Paket LA' }}
                    </button>
                </form>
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

        <section id="tiket-tersedia" class="mx-auto max-w-[1200px] scroll-mt-24 px-6 pt-16">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="mb-1 text-xs font-extrabold uppercase tracking-[0.12em] text-gold-600">Seat grup</p>
                    <h2 class="text-3xl font-extrabold text-brand-900">Tiket tersedia</h2>
                </div>
                <Link :href="route('flight-tickets.index', selectedMonth ? { month: selectedMonth } : {})" class="group inline-flex items-center gap-1.5 text-sm font-bold text-brand-700 hover:text-brand-900">
                    Lihat semua tiket
                    <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </Link>
            </div>

            <div v-if="searchOptions.months.length" role="group" aria-label="Bulan keberangkatan" class="-mx-6 mb-6 flex gap-2 overflow-x-auto px-6 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <button
                    v-for="month in searchOptions.months"
                    :key="month.value"
                    type="button"
                    :aria-pressed="month.value === props.selectedMonth"
                    class="flex min-w-[104px] shrink-0 flex-col items-start rounded-xl border px-4 py-2.5 text-start transition"
                    :class="month.value === props.selectedMonth
                        ? 'border-brand-800 bg-brand-800 text-white shadow-[0_8px_20px_rgba(7,31,74,0.18)]'
                        : 'border-ink-200 bg-white text-ink-900 hover:border-brand-300'"
                    @click="pickMonth(month.value)"
                >
                    <span class="text-sm font-extrabold">{{ month.short_label }}</span>
                    <span class="text-xs" :class="month.value === props.selectedMonth ? 'text-gold-300' : 'text-ink-500'">{{ month.count }} jadwal</span>
                </button>
            </div>

            <div v-if="flightTickets.data.length" class="grid gap-4 transition-opacity sm:grid-cols-2 lg:grid-cols-4" :class="{ 'opacity-50': loadingMonth }">
                <FlightTicketCard v-for="ticket in flightTickets.data" :key="ticket.id" :ticket="ticket" />
            </div>
            <p v-else class="rounded-2xl border border-dashed border-ink-300 bg-white p-10 text-center text-ink-500">Belum ada seat tersedia. Cek lagi nanti, ya.</p>
        </section>

        <section id="destinasi-populer" class="mx-auto max-w-[1200px] px-6 pt-[72px]">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="mb-1 text-xs font-extrabold uppercase tracking-[0.12em] text-gold-600">Paket LA</p>
                    <h2 class="text-3xl font-extrabold text-brand-900">Destinasi populer</h2>
                </div>
                <Link :href="route('catalog.paket-la')" class="group inline-flex items-center gap-1.5 text-sm font-bold text-brand-700 hover:text-brand-900">
                    Semua paket LA
                    <svg class="size-4 transition group-hover:translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </Link>
            </div>
            <CardCarousel v-if="popularDestinations.length" :items="popularDestinations" item-key="slug" label="Destinasi populer">
                <template #default="{ item }">
                    <PopularDestinationCard :destination="item" />
                </template>
            </CardCarousel>
            <p v-else class="rounded-2xl border border-dashed border-ink-300 bg-white p-10 text-center text-ink-500">Belum ada paket LA.</p>
        </section>

        <PartnerAirlines :partners="partners" />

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
            <div class="flex flex-wrap items-center justify-between gap-6 rounded-[20px] bg-gradient-to-r from-brand-800 to-brand-600 p-8 text-white">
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
