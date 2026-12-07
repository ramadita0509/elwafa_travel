<script setup>
import { Link } from '@inertiajs/vue3';
import { formatRupiahShort } from '@/format';

defineProps({
    destination: Object,
});
</script>

<template>
    <Link
        :href="route('catalog.paket-la', { slug: destination.slug })"
        class="group relative flex min-h-[220px] w-full overflow-hidden rounded-[18px] bg-gradient-to-br from-brand-700 via-brand-900 to-brand-950 shadow-[0_10px_30px_rgba(7,31,74,0.12)] transition hover:-translate-y-0.5"
        :aria-label="`Paket LA ${destination.name}`"
    >
        <img v-if="destination.image_url" :src="destination.image_url" :alt="`Foto ${destination.name}`" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105" />
        <div v-if="destination.image_url" class="absolute inset-0 bg-gradient-to-t from-brand-950/85 via-brand-950/25 to-transparent" aria-hidden="true" />
        <div v-else class="bg-star-pattern absolute inset-0 opacity-40" aria-hidden="true" />
        <div class="absolute -right-10 -top-10 size-40 rounded-full bg-gold-500/30 blur-2xl transition duration-500 group-hover:scale-125" aria-hidden="true" />
        <div class="relative mt-auto flex w-full flex-col gap-0.5 p-4 text-white">
            <p class="text-xl font-extrabold leading-tight">{{ destination.name }}</p>
            <p class="text-sm font-extrabold text-gold-300">Mulai {{ formatRupiahShort(destination.starting_price) }}/pax</p>
            <p class="text-xs font-semibold text-white/80">{{ destination.package_count }} paket</p>
        </div>
    </Link>
</template>
