<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import HotelStars from '@/Components/HotelStars.vue';
import { formatDate, formatDateShort, formatRupiah } from '@/format';

const props = defineProps({
    umrohPackage: Object,
});

const page = usePage();

const whatsappUrl = computed(() => {
    const digits = (page.props.company?.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');
    const message = `Halo admin, saya ingin bertanya tentang paket ${props.umrohPackage.name} (${props.umrohPackage.code}).`;

    return digits ? `https://wa.me/${digits}?text=${encodeURIComponent(message)}` : null;
});

const departureCity = computed(() => props.umrohPackage.departure_airport.city ?? props.umrohPackage.departure_airport.code);

const hotels = computed(() => [
    { city: 'Makkah', ...props.umrohPackage.hotel_makkah },
    { city: 'Madinah', ...props.umrohPackage.hotel_madinah },
]);

const highlights = computed(() => {
    const umrohPackage = props.umrohPackage;
    const hotelText = (hotel) => [hotel.name ?? 'Akan diinformasikan', hotel.stars ? `bintang ${hotel.stars}` : null].filter(Boolean).join(', ');

    return [
        { title: `${umrohPackage.duration_days} hari perjalanan`, text: `${formatDate(umrohPackage.departure_date)} – ${formatDate(umrohPackage.return_date)}` },
        { title: `Tiket pesawat ${umrohPackage.airline.name}`, text: `Pulang-pergi dari ${departureCity.value}${umrohPackage.route ? ` · ${umrohPackage.route}` : ''}` },
        { title: 'Hotel di Makkah', text: hotelText(umrohPackage.hotel_makkah) },
        { title: 'Hotel di Madinah', text: hotelText(umrohPackage.hotel_madinah) },
    ];
});

const sectionClass = 'rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 sm:p-7';
</script>

<template>
    <AppLayout :title="umrohPackage.name">
        <section class="relative isolate overflow-hidden bg-brand-950">
            <img :src="umrohPackage.image_url" :alt="`Foto ${umrohPackage.name}`" class="absolute inset-0 -z-10 size-full object-cover" />
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-950/95 via-brand-950/75 to-brand-950/30" aria-hidden="true" />

            <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                <Link :href="route('umroh-packages.index')" class="text-sm font-semibold text-gold-300 hover:text-gold-200">← Semua paket</Link>
                <p class="mt-6 text-xs font-semibold uppercase tracking-widest text-gold-300">{{ umrohPackage.code }}</p>
                <h1 class="mt-1 max-w-2xl text-3xl font-extrabold tracking-tight text-white sm:text-5xl">{{ umrohPackage.name }}</h1>
                <p class="mt-3 text-brand-100">
                    {{ umrohPackage.duration_days }} hari · {{ formatDate(umrohPackage.departure_date) }} – {{ formatDate(umrohPackage.return_date) }}
                </p>
                <ul class="mt-6 flex flex-wrap gap-2 text-sm font-semibold text-white">
                    <li class="rounded-full bg-white/15 px-3.5 py-1.5 ring-1 ring-white/25 backdrop-blur">✈ {{ umrohPackage.airline.name }}</li>
                    <li class="rounded-full bg-white/15 px-3.5 py-1.5 ring-1 ring-white/25 backdrop-blur">Berangkat dari {{ departureCity }}</li>
                    <li v-if="umrohPackage.hotel_makkah.stars" class="rounded-full bg-white/15 px-3.5 py-1.5 ring-1 ring-white/25 backdrop-blur">Hotel Makkah ★{{ umrohPackage.hotel_makkah.stars }}</li>
                    <li v-if="umrohPackage.hotel_madinah.stars" class="rounded-full bg-white/15 px-3.5 py-1.5 ring-1 ring-white/25 backdrop-blur">Hotel Madinah ★{{ umrohPackage.hotel_madinah.stars }}</li>
                </ul>
            </div>
        </section>

        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
                <div class="space-y-6">
                    <section v-if="umrohPackage.description" :class="sectionClass">
                        <h2 class="text-xl font-extrabold text-ink-900">Tentang paket</h2>
                        <p class="mt-3 whitespace-pre-line leading-relaxed text-ink-700">{{ umrohPackage.description }}</p>
                    </section>

                    <section :class="sectionClass">
                        <h2 class="text-xl font-extrabold text-ink-900">Yang Anda dapatkan</h2>
                        <dl class="mt-5 grid gap-3 sm:grid-cols-2">
                            <div v-for="item in highlights" :key="item.title" class="rounded-2xl bg-brand-50 p-4">
                                <dt class="font-bold text-brand-900">{{ item.title }}</dt>
                                <dd class="mt-1 text-sm text-ink-700">{{ item.text }}</dd>
                            </div>
                        </dl>

                        <div v-if="umrohPackage.includes.length" class="mt-6">
                            <h3 class="font-bold text-ink-900">Fasilitas termasuk</h3>
                            <ul class="mt-3 grid gap-x-6 gap-y-2.5 text-sm text-ink-800 sm:grid-cols-2">
                                <li v-for="item in umrohPackage.includes" :key="item" class="flex gap-2.5">
                                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-700" aria-hidden="true">✓</span>
                                    {{ item }}
                                </li>
                            </ul>
                        </div>

                        <div v-if="umrohPackage.excludes.length" class="mt-6 border-t border-dashed border-ink-200 pt-6">
                            <h3 class="font-bold text-ink-900">Tidak termasuk</h3>
                            <ul class="mt-3 grid gap-x-6 gap-y-2.5 text-sm text-ink-700 sm:grid-cols-2">
                                <li v-for="item in umrohPackage.excludes" :key="item" class="flex gap-2.5">
                                    <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full bg-red-50 text-xs font-bold text-red-500" aria-hidden="true">✕</span>
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                    </section>

                    <section :class="sectionClass">
                        <h2 class="text-xl font-extrabold text-ink-900">Itinerary perjalanan</h2>
                        <ol v-if="umrohPackage.itinerary.length" class="mt-6">
                            <li v-for="(item, index) in umrohPackage.itinerary" :key="item.day" class="relative flex gap-4 pb-6 last:pb-0">
                                <span v-if="index < umrohPackage.itinerary.length - 1" class="absolute start-[19px] top-10 h-[calc(100%-2.5rem)] w-0.5 bg-brand-100" aria-hidden="true" />
                                <span class="grid size-10 shrink-0 place-items-center rounded-full bg-brand-700 text-sm font-extrabold text-white">{{ item.day }}</span>
                                <div class="pt-1">
                                    <p class="text-xs font-bold uppercase tracking-wide text-brand-600">Hari ke-{{ item.day }}</p>
                                    <p class="font-bold text-ink-900">{{ item.title }}</p>
                                    <p v-if="item.description" class="mt-1 text-sm leading-relaxed text-ink-600">{{ item.description }}</p>
                                </div>
                            </li>
                        </ol>
                        <p v-else class="mt-3 text-sm text-ink-600">
                            Itinerary lengkap akan dibagikan saat manasik.
                            <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="font-bold text-brand-700 hover:text-brand-900">Tanyakan via WhatsApp</a>
                        </p>
                    </section>

                    <section :class="sectionClass">
                        <h2 class="text-xl font-extrabold text-ink-900">Akomodasi & penerbangan</h2>
                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div v-for="hotel in hotels" :key="hotel.city" class="rounded-2xl p-5 ring-1 ring-ink-200">
                                <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Hotel {{ hotel.city }}</p>
                                <p class="mt-1 font-bold text-ink-900">{{ hotel.name ?? 'Akan diinformasikan' }}</p>
                                <HotelStars :count="hotel.stars" class="mt-1" />
                            </div>
                        </div>
                        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                            <div>
                                <dt class="text-ink-500">Maskapai</dt>
                                <dd class="font-semibold">{{ umrohPackage.airline.name }}</dd>
                            </div>
                            <div>
                                <dt class="text-ink-500">Berangkat dari</dt>
                                <dd class="font-semibold">{{ departureCity }} ({{ umrohPackage.departure_airport.code }})</dd>
                            </div>
                            <div v-if="umrohPackage.route">
                                <dt class="text-ink-500">Rute</dt>
                                <dd class="font-semibold">{{ umrohPackage.route }}</dd>
                            </div>
                        </dl>
                    </section>

                    <section :class="sectionClass">
                        <h2 class="text-xl font-extrabold text-ink-900">Pendaftaran & pembayaran</h2>
                        <ol class="mt-4 list-decimal space-y-2 ps-5 text-sm leading-relaxed text-ink-700">
                            <li>Pilih tipe kamar dan isi data jamaah sesuai paspor.</li>
                            <li v-if="umrohPackage.down_payment">Bayar uang muka {{ formatRupiah(umrohPackage.down_payment) }} per jamaah via transfer bank untuk mengamankan kursi.</li>
                            <li v-else>Lakukan pembayaran via transfer bank untuk mengamankan kursi.</li>
                            <li>Upload bukti transfer; admin memverifikasi dan menghubungi Anda via WhatsApp.</li>
                            <li v-if="umrohPackage.payment_deadline">Pelunasan paling lambat {{ formatDate(umrohPackage.payment_deadline) }}.</li>
                        </ol>
                    </section>

                    <div v-if="umrohPackage.notes" class="rounded-3xl bg-gold-50 p-6 text-sm text-ink-700 ring-1 ring-gold-200">
                        <p class="font-bold text-ink-900">Catatan</p>
                        <p class="mt-2 whitespace-pre-line">{{ umrohPackage.notes }}</p>
                    </div>
                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-ink-500">Harga per jamaah</p>
                    <ul class="mt-3 space-y-2">
                        <li v-for="room in umrohPackage.room_prices" :key="room.value">
                            <Link
                                v-if="umrohPackage.is_bookable"
                                :href="route('umroh-bookings.create', { umrohPackage: umrohPackage.slug, kamar: room.value })"
                                class="flex items-center justify-between rounded-2xl px-4 py-3 ring-1 ring-ink-200 transition hover:bg-brand-50 hover:ring-brand-300"
                            >
                                <span class="font-semibold text-ink-800">{{ room.label }}</span>
                                <span class="font-extrabold text-brand-700">{{ formatRupiah(room.price) }}</span>
                            </Link>
                            <div v-else class="flex items-center justify-between rounded-2xl px-4 py-3 ring-1 ring-ink-200">
                                <span class="font-semibold text-ink-800">{{ room.label }}</span>
                                <span class="font-extrabold text-ink-500">{{ formatRupiah(room.price) }}</span>
                            </div>
                        </li>
                    </ul>

                    <dl class="mt-4 space-y-1 rounded-xl bg-ink-50 px-3 py-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ink-500">Sisa kursi</dt>
                            <dd :class="umrohPackage.available_seats <= 5 ? 'font-semibold text-red-600' : 'font-semibold'">{{ umrohPackage.available_seats }}</dd>
                        </div>
                        <div v-if="umrohPackage.down_payment" class="flex justify-between">
                            <dt class="text-ink-500">Uang muka</dt>
                            <dd class="font-semibold">{{ formatRupiah(umrohPackage.down_payment) }}</dd>
                        </div>
                        <div v-if="umrohPackage.payment_deadline" class="flex justify-between">
                            <dt class="text-ink-500">Batas pelunasan</dt>
                            <dd class="font-semibold">{{ formatDateShort(umrohPackage.payment_deadline) }}</dd>
                        </div>
                    </dl>

                    <Link
                        v-if="umrohPackage.is_bookable"
                        :href="route('umroh-bookings.create', umrohPackage.slug)"
                        class="mt-4 block rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800"
                    >
                        Daftar Sekarang
                    </Link>
                    <p v-else class="mt-4 rounded-2xl bg-ink-100 py-3 text-center font-semibold text-ink-500">Tidak tersedia</p>

                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener"
                        class="mt-2 block rounded-2xl py-3 text-center text-sm font-bold text-brand-700 ring-1 ring-brand-300 transition hover:bg-brand-50"
                    >
                        Tanya paket via WhatsApp
                    </a>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
