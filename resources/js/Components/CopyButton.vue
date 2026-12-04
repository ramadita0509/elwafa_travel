<script setup>
import { ref } from 'vue';

const props = defineProps({
    value: [String, Number],
    label: { type: String, default: 'Salin' },
    onDark: Boolean,
});

const copied = ref(false);

const copy = async () => {
    await navigator.clipboard.writeText(String(props.value));
    copied.value = true;
    setTimeout(() => (copied.value = false), 1500);
};
</script>

<template>
    <button
        type="button"
        class="whitespace-nowrap rounded-lg px-2.5 py-1 text-xs font-bold"
        :class="onDark ? 'px-3.5 py-2 text-sm text-white ring-1 ring-white/50 hover:bg-white/10' : 'text-brand-700 ring-1 ring-ink-200 hover:bg-brand-50'"
        @click="copy"
    >
        {{ copied ? 'Tersalin' : label }}
    </button>
</template>
