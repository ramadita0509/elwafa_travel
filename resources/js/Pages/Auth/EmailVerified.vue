<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';

defineProps({
    email: String,
});
</script>

<template>
    <Head title="Email Terverifikasi" />

    <AuthenticationCard>
        <div class="flex flex-col items-center text-center">
            <AuthenticationCardLogo />

            <span class="mt-5 grid size-14 place-items-center rounded-full bg-brand-50 text-brand-700">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14" /><path d="m9 11 3 3L22 4" /></svg>
            </span>

            <h1 class="mt-4 text-2xl font-extrabold text-brand-900">Email berhasil diverifikasi</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-600">
                Akun <strong class="text-ink-900">{{ email }}</strong> sudah aktif.
                Silakan kembali ke aplikasi El Wafa Travel dan masuk untuk mulai memesan tiket pesawat, tiket group, atau paket LA.
            </p>
        </div>

        <Link
            :href="route('login')"
            class="mt-6 block w-full rounded-xl bg-gold-500 px-5 py-3 text-center font-extrabold text-white transition hover:bg-gold-600"
        >
            Masuk di Website
        </Link>

        <div class="mt-5 text-center text-sm">
            <Link :href="route('home')" class="font-semibold text-brand-700 hover:text-brand-900">Kembali ke beranda</Link>
        </div>
    </AuthenticationCard>
</template>
