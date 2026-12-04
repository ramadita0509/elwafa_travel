<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import AuthenticationCard from '@/Components/AuthenticationCard.vue';
import AuthenticationCardLogo from '@/Components/AuthenticationCardLogo.vue';

const props = defineProps({
    status: String,
});

const form = useForm({});
const email = computed(() => usePage().props.auth?.user?.email);

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="Verifikasi Email" />

    <AuthenticationCard>
        <div class="flex flex-col items-center text-center">
            <AuthenticationCardLogo />

            <span class="mt-5 grid size-14 place-items-center rounded-full bg-gold-100 text-gold-600">
                <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2" /><path d="m22 7-10 6L2 7" /></svg>
            </span>

            <h1 class="mt-4 text-2xl font-extrabold text-brand-900">Cek email Anda</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-600">
                Kami sudah mengirim link verifikasi ke
                <strong v-if="email" class="text-ink-900">{{ email }}</strong>
                <template v-else>email Anda</template>.
                Klik link tersebut untuk mengaktifkan akun sebelum memesan tiket atau paket umroh.
            </p>
            <p class="mt-2 text-xs text-ink-500">Tidak ada di kotak masuk? Coba cek folder Spam atau Promosi.</p>
        </div>

        <div v-if="verificationLinkSent" role="status" class="mt-5 rounded-xl bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-800">
            Link verifikasi baru sudah dikirim. Silakan cek email Anda.
        </div>

        <form class="mt-6" @submit.prevent="submit">
            <button
                type="submit"
                class="w-full rounded-xl bg-gold-500 px-5 py-3 font-extrabold text-white transition hover:bg-gold-600 disabled:opacity-60"
                :disabled="form.processing"
            >
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <div class="mt-5 flex items-center justify-center gap-4 text-sm">
            <Link :href="route('profile.show')" class="font-semibold text-brand-700 hover:text-brand-900">Ubah email</Link>
            <span class="text-ink-300" aria-hidden="true">|</span>
            <Link :href="route('logout')" method="post" as="button" class="font-semibold text-ink-500 hover:text-ink-900">Keluar</Link>
        </div>
    </AuthenticationCard>
</template>
