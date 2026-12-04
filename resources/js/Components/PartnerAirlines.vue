<script setup>
import AirlineLogo from '@/Components/AirlineLogo.vue';

defineProps({
    partners: Array,
});
</script>

<template>
    <section v-if="partners.length" aria-label="Partner maskapai" class="mx-auto max-w-[1200px] px-6 pt-[72px]">
        <h2 class="mb-2 text-center text-3xl font-extrabold text-brand-900">Partner Maskapai Kami</h2>
        <p class="mb-8 text-center text-ink-500">Seat grup dari maskapai domestik dan internasional pilihan.</p>
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
            <li v-for="airline in partners" :key="airline.code" class="flex h-24 items-center justify-center rounded-2xl border border-ink-200 bg-white px-4 transition hover:border-gold-300 hover:shadow-md" :title="airline.name">
                <AirlineLogo :airline="airline" class="h-12 w-full" />
            </li>
        </ul>
    </section>
</template>
