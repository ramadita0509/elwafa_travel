<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: Object,
});

const tones = {
    pending_payment: 'bg-gold-100 text-gold-800 ring-gold-200',
    waiting_verification: 'bg-sky-50 text-sky-700 ring-sky-200',
    paid: 'bg-brand-50 text-brand-700 ring-brand-200',
    cancelled: 'bg-red-50 text-red-700 ring-red-200',
    expired: 'bg-stone-100 text-stone-500 ring-stone-200',
};

const tone = computed(() => tones[props.status.value] ?? tones.expired);
</script>

<template>
    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset" :class="tone">
        {{ status.label }}
    </span>
</template>
