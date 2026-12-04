<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
</script>

<template>
    <Link :href="'/'" aria-label="El Wafa Travel, beranda">
        <ApplicationMark class="size-16" />
    </Link>
</template>
