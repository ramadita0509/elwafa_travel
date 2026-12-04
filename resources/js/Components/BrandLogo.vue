<script setup>
import ApplicationMark from '@/Components/ApplicationMark.vue';

defineProps({
    inverted: Boolean,
});
</script>

<template>
    <span class="flex items-center gap-2.5">
        <ApplicationMark class="size-10 shrink-0" />
        <span class="flex flex-col leading-[1.1]">
            <span class="text-xl font-extrabold" :class="inverted ? 'text-white' : 'text-ink-900'">Elwafa</span>
            <span class="text-xs font-semibold tracking-[0.08em]" :class="inverted ? 'text-brand-200' : 'text-ink-500'">TOUR &amp; TRAVEL</span>
        </span>
    </span>
</template>
