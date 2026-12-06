<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { formatRupiahShort } from '@/format';

const props = defineProps({
    destination: Object,
});

const city = computed(() => props.destination.city || props.destination.code);
const photoUrl = computed(() => props.destination.photo_url
    || (props.destination.code === 'MED' ? '/images/umroh/madinah.jpg' : '/images/umroh/makkah.jpg'));
</script>

<template>
    <Link
        :href="route('flight-tickets.index', { destination: destination.code })"
        class="group relative flex min-h-[220px] w-full overflow-hidden rounded-[18px] shadow-[0_10px_30px_rgba(7,31,74,0.12)] transition hover:-translate-y-0.5"
        :aria-label="`Tiket pesawat ke ${city}`"
    >
        <img :src="photoUrl" :alt="`Foto ${city}`" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105" />
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-950/25 to-transparent" aria-hidden="true" />
        <div class="relative mt-auto flex w-full flex-col gap-0.5 p-4 text-white">
            <p class="text-xl font-extrabold leading-tight">{{ city }}</p>
            <p class="text-sm font-extrabold text-gold-300">Mulai {{ formatRupiahShort(destination.starting_price) }}</p>
            <p class="text-xs font-semibold text-white/80">{{ destination.ticket_count }} jadwal</p>
        </div>
    </Link>
</template>
