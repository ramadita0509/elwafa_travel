<script setup>
defineProps({
    inverted: Boolean,
});
</script>

<template>
    <span class="flex items-center">
        <img
            src="/images/brand/elwafa-logo.png"
            alt="El Wafa Travel - Your Ticketing Solution"
            class="h-14 w-auto"
            :class="{ 'rounded-lg bg-white px-2 py-1': inverted }"
        />
    </span>
</template>
