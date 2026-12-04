<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Banner from '@/Components/Banner.vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import WhatsAppFloat from '@/Components/WhatsAppFloat.vue';

defineProps({
    title: String,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const company = computed(() => page.props.company ?? {});
const isAdmin = computed(() => ['admin', 'super_admin'].includes(user.value?.role));
const whatsappUrl = computed(() => {
    const digits = (company.value.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');

    return digits ? `https://wa.me/${digits}` : null;
});
const chatUrl = computed(() => whatsappUrl.value
    && `${whatsappUrl.value}?text=${encodeURIComponent('Halo Elwafa, saya mau tanya tentang tiket / paket umroh.')}`);
const showingMobileMenu = ref(false);

const navigation = computed(() => [
    { label: 'Beranda', href: route('home'), active: route().current('home') },
    { label: 'Tiket Pesawat', href: route('flight-tickets.index'), active: route().current('flight-tickets.*') },
    { label: 'Cek Booking', href: `${route('home')}#cek-booking`, active: route().current('bookings.check.*') },
    { label: 'Cara Pesan', href: `${route('home')}#cara-pesan`, active: false },
    { label: 'Pesanan Saya', href: route('bookings.index'), active: route().current('bookings.index') || route().current('bookings.show') },
]);

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-ink-50 text-ink-900">
        <Head :title="title" />

        <Banner />
        <FlashMessage />

        <header class="sticky top-0 z-40 border-b border-ink-200 bg-white">
            <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-4 px-6 py-4">
                <Link :href="route('home')" aria-label="Elwafa Tour & Travel, beranda">
                    <BrandLogo />
                </Link>

                <nav aria-label="Menu utama" class="hidden items-center gap-7 text-[15px] font-semibold lg:flex">
                    <Link
                        v-for="item in navigation"
                        :key="item.label"
                        :href="item.href"
                        :class="item.active ? 'text-brand-700' : 'text-ink-900 hover:text-brand-700'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="hidden items-center gap-2.5 lg:flex">
                    <a
                        v-if="whatsappUrl"
                        :href="whatsappUrl"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-2 rounded-[10px] border border-ink-300 px-4 py-2.5 text-sm font-semibold text-brand-700 hover:border-brand-700"
                    >
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z" /></svg>
                        Hubungi Kami
                    </a>

                    <Dropdown v-if="user" align="right" width="48">
                        <template #trigger>
                            <button type="button" class="flex items-center gap-2 rounded-[10px] border border-ink-300 py-1.5 pe-3 ps-1.5 text-sm font-semibold text-ink-900 hover:border-brand-700">
                                <span class="grid size-8 place-items-center rounded-full bg-brand-100 text-sm font-extrabold text-brand-900">{{ user.name.charAt(0).toUpperCase() }}</span>
                                {{ user.name.split(' ')[0] }}
                            </button>
                        </template>

                        <template #content>
                            <DropdownLink :href="route('bookings.index')">Pesanan Saya</DropdownLink>
                            <DropdownLink :href="route('profile.show')">Profil</DropdownLink>
                            <DropdownLink v-if="isAdmin" href="/admin" as="a">Panel Admin</DropdownLink>
                            <div class="border-t border-ink-100" />
                            <form @submit.prevent="logout">
                                <DropdownLink as="button">Keluar</DropdownLink>
                            </form>
                        </template>
                    </Dropdown>
                    <Link v-else :href="route('login')" class="rounded-[10px] bg-brand-700 px-[18px] py-2.5 text-sm font-bold text-white hover:bg-brand-900">Masuk</Link>
                </div>

                <button type="button" class="rounded-lg p-2 text-ink-500 hover:bg-ink-100 lg:hidden" :aria-expanded="showingMobileMenu" aria-label="Menu" @click="showingMobileMenu = !showingMobileMenu">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path v-if="!showingMobileMenu" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="showingMobileMenu" class="space-y-1 border-t border-ink-200 px-6 py-3 lg:hidden">
                <Link v-for="item in navigation" :key="item.label" :href="item.href" class="block rounded-lg px-3 py-2.5 font-semibold hover:bg-ink-100" @click="showingMobileMenu = false">
                    {{ item.label }}
                </Link>
                <template v-if="user">
                    <Link :href="route('profile.show')" class="block rounded-lg px-3 py-2.5 font-semibold hover:bg-ink-100">Profil</Link>
                    <button type="button" class="block w-full rounded-lg px-3 py-2.5 text-start font-semibold hover:bg-ink-100" @click="logout">Keluar</button>
                </template>
                <div class="flex gap-2 pt-2">
                    <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="flex-1 rounded-[10px] border border-ink-300 py-2.5 text-center font-semibold text-brand-700">Hubungi Kami</a>
                    <Link v-if="!user" :href="route('login')" class="flex-1 rounded-[10px] bg-brand-700 py-2.5 text-center font-bold text-white">Masuk</Link>
                </div>
            </div>
        </header>

        <div v-if="$slots.header" class="border-b border-ink-200 bg-white">
            <div class="mx-auto max-w-[1200px] px-6 py-6">
                <slot name="header" />
            </div>
        </div>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="bg-brand-900 text-brand-200">
            <div class="mx-auto grid max-w-[1200px] gap-8 px-6 py-12 text-sm leading-relaxed sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <p class="mb-2 text-xl font-extrabold text-white">Elwafa Tour &amp; Travel</p>
                    <p v-if="company.address" class="whitespace-pre-line">{{ company.address }}</p>
                    <p v-if="company.ppiu_license">Izin PPIU: {{ company.ppiu_license }}</p>
                </div>
                <div>
                    <p class="mb-2 font-bold text-white">Layanan</p>
                    <ul>
                        <li><Link :href="route('flight-tickets.index')" class="hover:text-white">Tiket pesawat grup</Link></li>
                        <li><Link :href="route('umroh-packages.index')" class="hover:text-white">Paket umroh</Link></li>
                        <li><Link :href="`${route('home')}#cek-booking`" class="hover:text-white">Cek booking</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 font-bold text-white">Kontak</p>
                    <p v-if="company.whatsapp">WhatsApp: <a :href="whatsappUrl" class="hover:text-white">{{ company.whatsapp }}</a></p>
                    <p v-if="company.email">Email: <a :href="`mailto:${company.email}`" class="hover:text-white">{{ company.email }}</a></p>
                    <p v-if="company.office_hours">{{ company.office_hours }}</p>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-[13px]">© {{ new Date().getFullYear() }} Elwafa Tour &amp; Travel</div>
        </footer>

        <WhatsAppFloat v-if="chatUrl" :href="chatUrl" />
    </div>
</template>
