<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    meta: Object,
});

const label = (text) => text.replace('&laquo;', '‹').replace('&raquo;', '›').replace('Previous', '').replace('Next', '').trim();
</script>

<template>
    <nav v-if="meta && meta.last_page > 1" class="flex flex-wrap justify-center gap-1" aria-label="Halaman">
        <template v-for="link in meta.links" :key="link.label">
            <Link
                v-if="link.url"
                :href="link.url"
                preserve-scroll
                class="min-w-10 rounded-lg px-3 py-2 text-center text-sm font-semibold"
                :class="link.active ? 'bg-brand-700 text-white' : 'bg-white text-stone-600 ring-1 ring-stone-200 hover:ring-brand-300'"
            >
                {{ label(link.label) }}
            </Link>
            <span v-else class="min-w-10 rounded-lg px-3 py-2 text-center text-sm text-stone-300">{{ label(link.label) }}</span>
        </template>
    </nav>
</template>
