<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import ApplicationMark from '@/Components/ApplicationMark.vue';
import Banner from '@/Components/Banner.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';

defineProps({
    title: String,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const showingMobileMenu = ref(false);

const navigation = [
    { label: 'Tiket Pesawat', route: 'flight-tickets.index', active: 'flight-tickets.*' },
    { label: 'Paket Umroh', route: 'umroh-packages.index', active: 'umroh-packages.*' },
];

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="flex min-h-screen flex-col bg-stone-50 text-stone-800">
        <Head :title="title" />

        <Banner />
        <FlashMessage />

        <nav class="sticky top-0 z-40 border-b border-stone-200/70 bg-white/90 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
                <Link :href="route('home')" class="flex items-center gap-2.5">
                    <ApplicationMark class="size-9" />
                    <span class="text-lg font-extrabold tracking-tight text-brand-900">Elwafa<span class="text-gold-500"> Travel</span></span>
                </Link>

                <div class="hidden flex-1 items-center gap-1 md:flex">
                    <Link
                        v-for="item in navigation"
                        :key="item.route"
                        :href="route(item.route)"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="route().current(item.active) ? 'bg-brand-50 text-brand-800' : 'text-stone-600 hover:text-brand-800'"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        v-if="user"
                        :href="route('bookings.index')"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="route().current('bookings.*') ? 'bg-brand-50 text-brand-800' : 'text-stone-600 hover:text-brand-800'"
                    >
                        Booking Saya
                    </Link>
                </div>

                <div class="hidden items-center gap-3 md:flex">
                    <template v-if="user">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button type="button" class="flex items-center gap-2 rounded-full border border-stone-200 py-1.5 pe-3 ps-1.5 text-sm font-semibold text-stone-700 hover:border-brand-300">
                                    <span class="grid size-7 place-items-center rounded-full bg-brand-700 text-xs font-bold text-white">{{ user.name.charAt(0).toUpperCase() }}</span>
                                    {{ user.name.split(' ')[0] }}
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('bookings.index')">Booking Saya</DropdownLink>
                                <DropdownLink :href="route('profile.show')">Profil</DropdownLink>
                                <DropdownLink v-if="user.role === 'admin' || user.role === 'super_admin'" href="/admin" as="a">Panel Admin</DropdownLink>
                                <div class="border-t border-stone-100" />
                                <form @submit.prevent="logout">
                                    <DropdownLink as="button">Keluar</DropdownLink>
                                </form>
                            </template>
                        </Dropdown>
                    </template>
                    <template v-else>
                        <Link :href="route('login')" class="text-sm font-semibold text-stone-700 hover:text-brand-800">Masuk</Link>
                        <Link :href="route('register')" class="rounded-full bg-brand-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-800">Daftar</Link>
                    </template>
                </div>

                <button type="button" class="rounded-lg p-2 text-stone-500 hover:bg-stone-100 md:hidden" aria-label="Menu" @click="showingMobileMenu = !showingMobileMenu">
                    <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path v-if="!showingMobileMenu" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        <path v-else stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="showingMobileMenu" class="space-y-1 border-t border-stone-100 px-4 py-3 md:hidden">
                <Link v-for="item in navigation" :key="item.route" :href="route(item.route)" class="block rounded-lg px-3 py-2 font-semibold text-stone-700 hover:bg-stone-50">
                    {{ item.label }}
                </Link>
                <template v-if="user">
                    <Link :href="route('bookings.index')" class="block rounded-lg px-3 py-2 font-semibold text-stone-700 hover:bg-stone-50">Booking Saya</Link>
                    <Link :href="route('profile.show')" class="block rounded-lg px-3 py-2 font-semibold text-stone-700 hover:bg-stone-50">Profil</Link>
                    <button type="button" class="block w-full rounded-lg px-3 py-2 text-start font-semibold text-stone-700 hover:bg-stone-50" @click="logout">Keluar</button>
                </template>
                <div v-else class="flex gap-2 pt-2">
                    <Link :href="route('login')" class="flex-1 rounded-full border border-stone-300 py-2 text-center font-semibold">Masuk</Link>
                    <Link :href="route('register')" class="flex-1 rounded-full bg-brand-700 py-2 text-center font-semibold text-white">Daftar</Link>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="border-b border-stone-200 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="mt-16 bg-brand-950 text-brand-100">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-3 lg:px-8">
                <div>
                    <div class="flex items-center gap-2.5">
                        <ApplicationMark class="size-9" />
                        <span class="text-lg font-extrabold text-white">Elwafa<span class="text-gold-300"> Travel</span></span>
                    </div>
                    <p class="mt-3 max-w-xs text-sm text-brand-200/80">Seat tiket grup dan paket umroh dengan harga jelas, pembayaran via transfer bank.</p>
                </div>
                <div class="text-sm">
                    <p class="font-semibold text-white">Layanan</p>
                    <ul class="mt-3 space-y-2">
                        <li><Link :href="route('flight-tickets.index')" class="hover:text-white">Tiket Pesawat Grup</Link></li>
                        <li><Link :href="route('umroh-packages.index')" class="hover:text-white">Paket Umroh</Link></li>
                    </ul>
                </div>
                <div class="text-sm">
                    <p class="font-semibold text-white">Cara Pesan</p>
                    <ol class="mt-3 list-inside list-decimal space-y-2 text-brand-200/80">
                        <li>Pilih tiket atau paket, isi data penumpang.</li>
                        <li>Transfer sesuai nominal (termasuk kode unik).</li>
                        <li>Unggah bukti transfer, tunggu verifikasi.</li>
                    </ol>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-xs text-brand-300/70">
                © {{ new Date().getFullYear() }} Elwafa Travel
            </div>
        </footer>
    </div>
</template>
