<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    airline: Object,
});

const failed = ref(false);
watch(() => props.airline.code, () => (failed.value = false));
</script>

<template>
    <img
        v-if="!failed"
        :src="`/images/airlines/${airline.code}.png`"
        :alt="`Logo ${airline.name}`"
        loading="lazy"
        class="object-contain"
        @error="failed = true"
    />
    <span v-else class="grid place-items-center rounded-[10px] bg-brand-50 text-[13px] font-extrabold text-brand-800" :aria-label="airline.name">{{ airline.code }}</span>
</template>
