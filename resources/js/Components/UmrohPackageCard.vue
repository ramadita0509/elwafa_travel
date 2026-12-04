<script setup>
import { Link } from '@inertiajs/vue3';
import { formatDate, formatRupiah } from '@/format';

defineProps({
    umrohPackage: Object,
});

const hotelLabel = (hotel) => (hotel.stars ? `Bintang ${hotel.stars}` : hotel.name ?? '-');
</script>

<template>
    <article class="flex flex-col overflow-hidden rounded-[18px] border border-ink-200 bg-white transition hover:-translate-y-0.5 hover:shadow-[0_10px_30px_rgba(14,90,77,0.12)]">
        <div class="relative flex h-[150px] items-end bg-brand-900 p-4">
            <svg class="absolute inset-0 size-full" viewBox="0 0 340 150" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
                <path d="M0 150V110h40V80l20-18 20 18v30h30V60h14V40l8-14 8 14v20h14v50h40V90h60v20h30V70l14-22 14 22v40h28v40z" fill="#0E5A4D" />
                <circle cx="285" cy="34" r="14" fill="#F2C76B" opacity=".9" />
                <circle cx="291" cy="30" r="12" fill="#0A3F37" />
            </svg>
            <span class="relative rounded-full bg-gold-300 px-2.5 py-1 text-xs font-extrabold text-gold-950">{{ umrohPackage.duration_days }} HARI</span>
        </div>

        <div class="flex flex-1 flex-col gap-3 p-[18px]">
            <h3 class="text-[19px] font-extrabold leading-snug">
                <Link :href="route('umroh-packages.show', umrohPackage.id)" class="hover:text-brand-700">{{ umrohPackage.name }}</Link>
            </h3>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-[13px] text-ink-600">
                <div><dt class="inline">Berangkat:</dt> <dd class="inline font-bold text-ink-900">{{ formatDate(umrohPackage.departure_date, { day: 'numeric', month: 'short', year: 'numeric' }) }}</dd></div>
                <div><dt class="inline">Maskapai:</dt> <dd class="inline font-bold text-ink-900">{{ umrohPackage.airline.name }}</dd></div>
                <div><dt class="inline">Makkah:</dt> <dd class="inline font-bold text-ink-900">{{ hotelLabel(umrohPackage.hotel_makkah) }}</dd></div>
                <div><dt class="inline">Madinah:</dt> <dd class="inline font-bold text-ink-900">{{ hotelLabel(umrohPackage.hotel_madinah) }}</dd></div>
            </dl>

            <div class="mt-auto flex items-end justify-between border-t border-dashed border-ink-200 pt-3.5">
                <div>
                    <p class="text-xs text-ink-500">Mulai ({{ umrohPackage.room_prices[0]?.label.split(' ')[0] ?? 'Quad' }})</p>
                    <p class="text-xl font-extrabold text-brand-900">{{ formatRupiah(umrohPackage.starting_price) }}</p>
                    <p class="text-xs font-semibold text-gold-800">Sisa {{ umrohPackage.available_seats }} kursi</p>
                </div>
                <Link :href="route('umroh-packages.show', umrohPackage.id)" class="rounded-[10px] border border-brand-700 px-[18px] py-[11px] text-sm font-bold text-brand-700 hover:bg-brand-50">Lihat Paket</Link>
            </div>
        </div>
    </article>
</template>
