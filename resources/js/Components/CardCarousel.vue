<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    banners: Array,
});

const track = ref(null);

const scrollBy = (direction) => {
    const el = track.value;
    el.scrollBy({ left: direction * (el.clientWidth * 0.8), behavior: 'smooth' });
};

const isInternal = (url) => url.startsWith('/');
</script>

<template>
    <section v-if="banners.length" aria-label="Promo dan info perjalanan" class="mx-auto max-w-[1200px] px-6 pt-14">
        <h2 class="mb-5 text-2xl font-extrabold text-brand-900">Promo &amp; Info Perjalanan</h2>

        <div class="relative">
            <ul ref="track" class="-mx-1 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth px-1 pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <li v-for="banner in banners" :key="banner.id" class="w-[85%] shrink-0 snap-start sm:w-[calc((100%-1.25rem)/2)] lg:w-[calc((100%-2.5rem)/3)]">
                    <component
                        :is="banner.link_url ? (isInternal(banner.link_url) ? Link : 'a') : 'div'"
                        :href="banner.link_url ?? undefined"
                        class="block aspect-[96/50] overflow-hidden rounded-[20px] bg-brand-800 shadow-[0_10px_24px_rgba(7,31,74,0.12)] transition hover:-translate-y-0.5 hover:shadow-[0_16px_32px_rgba(7,31,74,0.2)]"
                    >
                        <img :src="banner.image_url" :alt="banner.title" loading="lazy" class="size-full object-cover" />
                    </component>
                </li>
            </ul>

            <button type="button" aria-label="Promo sebelumnya" class="absolute -left-4 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-brand-800 shadow-lg ring-1 ring-ink-200 transition hover:bg-brand-50 lg:grid" @click="scrollBy(-1)">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
            </button>
            <button type="button" aria-label="Promo berikutnya" class="absolute -right-4 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-brand-800 shadow-lg ring-1 ring-ink-200 transition hover:bg-brand-50 lg:grid" @click="scrollBy(1)">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
            </button>
        </div>
    </section>
</template>
