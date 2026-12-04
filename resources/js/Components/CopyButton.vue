<script setup>
import { ref } from 'vue';

const props = defineProps({
    value: [String, Number],
});

const copied = ref(false);

const copy = async () => {
    await navigator.clipboard.writeText(String(props.value));
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
};
</script>

<template>
    <button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50" @click="copy">
        {{ copied ? 'Tersalin' : 'Salin' }}
    </button>
</template>
