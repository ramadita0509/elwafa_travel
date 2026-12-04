<script setup>
const model = defineModel({ type: Number, required: true });

const props = defineProps({
    label: String,
    note: String,
    min: { type: Number, default: 0 },
    max: { type: Number, default: 50 },
});

const change = (delta) => {
    model.value = Math.min(props.max, Math.max(props.min, model.value + delta));
};
</script>

<template>
    <div class="flex items-center justify-between gap-3 rounded-2xl bg-stone-50 px-4 py-3 ring-1 ring-stone-100">
        <div>
            <p class="font-semibold text-stone-800">{{ label }}</p>
            <p v-if="note" class="text-xs text-stone-500">{{ note }}</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" class="grid size-8 place-items-center rounded-full bg-white text-lg font-bold text-brand-700 ring-1 ring-stone-200 disabled:opacity-30" :disabled="model <= min" :aria-label="`Kurangi ${label}`" @click="change(-1)">−</button>
            <span class="w-5 text-center font-bold">{{ model }}</span>
            <button type="button" class="grid size-8 place-items-center rounded-full bg-white text-lg font-bold text-brand-700 ring-1 ring-stone-200 disabled:opacity-30" :disabled="model >= max" :aria-label="`Tambah ${label}`" @click="change(1)">+</button>
        </div>
    </div>
</template>
