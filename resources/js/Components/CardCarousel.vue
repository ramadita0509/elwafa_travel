<script setup>
import { ref } from 'vue';

defineProps({
    items: Array,
    itemKey: { type: String, default: 'id' },
    label: String,
});

const track = ref(null);

const scrollBy = (direction) => {
    const el = track.value;
    el.scrollBy({ left: direction * (el.clientWidth * 0.8), behavior: 'smooth' });
};
</script>

<template>
    <div class="relative">
        <ul ref="track" :aria-label="label" class="-mx-1 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-smooth px-1 pb-3 pt-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            <li v-for="item in items" :key="item[itemKey]" class="flex w-[85%] shrink-0 snap-start sm:w-[calc((100%-1.25rem)/2)] lg:w-[calc((100%-2.5rem)/3)]">
                <slot :item="item" />
            </li>
        </ul>

        <template v-if="items.length > 3">
            <button type="button" aria-label="Sebelumnya" class="absolute -left-4 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-brand-800 shadow-lg ring-1 ring-ink-200 transition hover:bg-brand-50 lg:grid" @click="scrollBy(-1)">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
            </button>
            <button type="button" aria-label="Berikutnya" class="absolute -right-4 top-1/2 hidden size-10 -translate-y-1/2 place-items-center rounded-full bg-white text-brand-800 shadow-lg ring-1 ring-ink-200 transition hover:bg-brand-50 lg:grid" @click="scrollBy(1)">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
            </button>
        </template>
    </div>
</template>
