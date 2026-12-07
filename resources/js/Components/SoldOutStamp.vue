<script setup>
defineProps({
    size: { type: String, default: 'md' },
});
</script>

<template>
    <div class="pointer-events-none absolute inset-0 z-10 flex items-center justify-center" aria-hidden="true">
        <span
            class="-rotate-12 select-none rounded-xl border-[5px] border-red-600/80 bg-white/70 font-black uppercase tracking-[0.15em] text-red-600/80 shadow-sm backdrop-blur-[1px]"
            :class="size === 'lg' ? 'px-8 py-3 text-5xl sm:text-6xl' : 'px-6 py-2 text-3xl sm:text-4xl'"
        >Sold out</span>
    </div>
</template>
