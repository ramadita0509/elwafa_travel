<script setup>
import { Link } from '@inertiajs/vue3';
import { formatDate, formatRupiah } from '@/format';

defineProps({
    umrohPackage: Object,
});

const hotelLabel = (hotel) => (hotel.stars ? `Bintang ${hotel.stars}` : hotel.name ?? '-');
</script>

<template>
    <article class="flex flex-col overflow-hidden rounded-[18px] border border-ink-200 bg-white transition hover:-translate-y-0.5 hover:shadow-[0_10px_30px_rgba(7,31,74,0.12)]">
        <div class="relative flex h-[170px] items-end p-4">
            <img :src="umrohPackage.image_url" :alt="`Foto ${umrohPackage.name}`" loading="lazy" class="absolute inset-0 size-full object-cover" />
            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/70 via-brand-950/10 to-transparent" aria-hidden="true" />
            <span class="relative rounded-full bg-gold-300 px-2.5 py-1 text-xs font-extrabold text-gold-950">{{ umrohPackage.duration_days }} HARI</span>
        </div>

        <div class="flex flex-1 flex-col gap-3 p-[18px]">
            <h3 class="text-[19px] font-extrabold leading-snug">
                <Link :href="route('umroh-packages.show', umrohPackage.slug)" class="hover:text-brand-700">{{ umrohPackage.name }}</Link>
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
                <Link :href="route('umroh-packages.show', umrohPackage.slug)" class="rounded-[10px] border border-brand-700 px-[18px] py-[11px] text-sm font-bold text-brand-700 hover:bg-brand-50">Lihat Paket</Link>
            </div>
        </div>
    </article>
</template>
