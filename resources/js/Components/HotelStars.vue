<script setup>
defineProps({
    count: Number,
});
</script>

<template>
    <span v-if="count" class="inline-flex text-gold-400" :aria-label="`Bintang ${count}`">
        <svg v-for="star in count" :key="star" class="size-3.5" viewBox="0 0 20 20" fill="currentColor">
            <path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.9l-5.2 2.7 1-5.8L1.5 7.7l5.9-.9L10 1.5z" />
        </svg>
    </span>
</template>
