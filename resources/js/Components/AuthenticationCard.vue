<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <AppLayout>
        <div class="flex justify-center px-6 py-12 sm:py-16">
            <div class="w-full max-w-md rounded-2xl border border-ink-200 bg-white px-6 py-6 shadow-sm sm:px-8">
                <slot />
            </div>
        </div>
    </AppLayout>
</template>
