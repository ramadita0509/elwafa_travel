<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Banner from '@/Components/Banner.vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import FlashMessage from '@/Components/FlashMessage.vue';
import NotificationBell from '@/Components/NotificationBell.vue';

defineProps({
    title: String,
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const company = computed(() => page.props.company ?? {});
const whatsappUrl = computed(() => {
    const digits = (company.value.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');

    return digits ? `https://wa.me/${digits}` : null;
});
const showingMobileMenu = ref(false);

const navigation = computed(() => [
    { label: 'Beranda', href: route('home'), active: route().current('home') },
    {
        label: 'Group',
        active: route().current('flight-tickets.*') || route().current('catalog.group') || route().current('inquiry.group'),
        children: [
            { label: 'Semua Group', href: route('catalog.group') },
            { label: 'Asia', href: route('catalog.group', { slug: 'asia' }) },
            { label: 'Afrika', href: route('catalog.group', { slug: 'afrika' }) },
            { label: 'Tiket Umroh', href: route('catalog.group', { slug: 'umroh' }) },
        ],
    },
    {
        label: 'Paket LA',
        active: route().current('catalog.paket-la') || route().current('inquiry.paket-la'),
        children: [
            { label: 'Semua Paket LA', href: route('catalog.paket-la') },
            { label: 'Mesir', href: route('catalog.paket-la', { slug: 'mesir' }) },
            { label: 'Turki', href: route('catalog.paket-la', { slug: 'turki' }) },
            { label: 'Abu Dhabi - Dubai', href: route('catalog.paket-la', { slug: 'abu-dhabi-dubai' }) },
            { label: 'Doha', href: route('catalog.paket-la', { slug: 'doha' }) },
            { label: 'Asia', href: route('catalog.paket-la', { slug: 'asia' }) },
        ],
    },
    { label: 'Visa', href: route('catalog.visa'), active: route().current('catalog.visa') || route().current('inquiry.visa') },
    { label: 'Pesanan Saya', href: route('bookings.index'), active: route().current('bookings.index') || route().current('bookings.show') },
    { label: 'Request Ticket Group', href: route('inquiry.request'), active: route().current('inquiry.request') },
]);

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="bg-site flex min-h-screen flex-col text-ink-900">
        <Head :title="title" />

        <Banner />
        <FlashMessage />

        <header class="sticky top-0 z-40 border-b border-ink-200 bg-white">
            <div class="mx-auto flex max-w-[1200px] items-center justify-between gap-4 px-6 py-4">
                <Link :href="route('home')" aria-label="Elwafa  Travel, beranda">
                    <BrandLogo />
                </Link>

                <nav aria-label="Menu utama" class="hidden items-center gap-7 text-[15px] font-semibold lg:flex">
                    <template v-for="item in navigation" :key="item.label">
                        <div v-if="item.children" class="group relative">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1"
                                :class="item.active ? 'text-brand-700' : 'text-ink-900 hover:text-brand-700'"
                            >
                                {{ item.label }}
                                <svg class="size-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5.5 7.5 4.5 4.5 4.5-4.5" /></svg>
                            </button>

                            <div class="invisible absolute left-0 top-full z-50 min-w-[220px] pt-3 opacity-0 transition group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                <div class="rounded-xl border border-ink-200 bg-white p-2 shadow-lg">
                                    <Link
                                        v-for="child in item.children"
                                        :key="child.label"
                                        :href="child.href"
                                        class="block rounded-lg px-3 py-2 text-sm font-semibold text-ink-900 hover:bg-brand-50 hover:text-brand-700"
                                    >
                                        {{ child.label }}
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <Link
                            v-else
                            :href="item.href"
                            :class="item.active ? 'text-brand-700' : 'text-ink-900 hover:text-brand-700'"
                        >
                            {{ item.label }}
                        </Link>
                    </template>
                </nav>

                <div class="hidden items-center gap-2.5 lg:flex">
                    <Link
                        :href="route('company-profile')"
                        class="inline-flex items-center gap-2 rounded-[10px] border border-ink-300 px-4 py-2.5 text-sm font-semibold text-brand-700 hover:border-brand-700"
                    >
                        <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M12 16v-4" />
                            <path d="M12 8h.01" />
                        </svg>
                        About Us
                    </Link>

                    <NotificationBell v-if="user" />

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
                            <div class="border-t border-ink-100" />
                            <form @submit.prevent="logout">
                                <DropdownLink as="button">Keluar</DropdownLink>
                            </form>
                        </template>
                    </Dropdown>
                    <Link v-else :href="route('login')" class="rounded-[10px] bg-brand-700 px-[18px] py-2.5 text-sm font-bold text-white hover:bg-brand-900">Masuk</Link>
                </div>

                <div class="flex items-center gap-2 lg:hidden">
                    <NotificationBell v-if="user" />
                    <button type="button" class="rounded-lg p-2 text-ink-500 hover:bg-ink-100" :aria-expanded="showingMobileMenu" aria-label="Menu" @click="showingMobileMenu = !showingMobileMenu">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path v-if="!showingMobileMenu" stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            <path v-else stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div v-if="showingMobileMenu" class="space-y-1 border-t border-ink-200 px-6 py-3 lg:hidden">
                <template v-for="item in navigation" :key="item.label">
                    <div v-if="item.children">
                        <p class="px-3 pb-1 pt-2.5 text-xs font-bold uppercase tracking-wider text-ink-500">{{ item.label }}</p>
                        <Link
                            v-for="child in item.children"
                            :key="child.label"
                            :href="child.href"
                            class="block rounded-lg px-3 py-2 ps-6 font-semibold hover:bg-ink-100"
                            @click="showingMobileMenu = false"
                        >
                            {{ child.label }}
                        </Link>
                    </div>

                    <Link
                        v-else
                        :href="item.href"
                        class="block rounded-lg px-3 py-2.5 font-semibold hover:bg-ink-100"
                        @click="showingMobileMenu = false"
                    >
                        {{ item.label }}
                    </Link>
                </template>
                <template v-if="user">
                    <Link :href="route('profile.show')" class="block rounded-lg px-3 py-2.5 font-semibold hover:bg-ink-100">Profil</Link>
                    <button type="button" class="block w-full rounded-lg px-3 py-2.5 text-start font-semibold hover:bg-ink-100" @click="logout">Keluar</button>
                </template>
                <div class="flex gap-2 pt-2">
                    <Link
                        :href="route('company-profile')"
                        class="flex-1 rounded-[10px] border border-ink-300 py-2.5 text-center font-semibold text-brand-700"
                        @click="showingMobileMenu = false"
                    >
                        About Us
                    </Link>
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
                    <p class="mb-2 text-xl font-extrabold text-white">Elwafa Travel</p>
                    <p v-if="company.address" class="whitespace-pre-line">{{ company.address }}</p>
                </div>
                <div>
                    <p class="mb-2 font-bold text-white">Layanan</p>
                    <ul>
                        <li><Link :href="route('flight-tickets.index')" class="hover:text-white">Tiket pesawat grup</Link></li>
                        <li><Link :href="route('catalog.group')" class="hover:text-white">Tiket Group</Link></li>
                        <li><Link :href="`${route('home')}#cek-booking`" class="hover:text-white">Paket  LA</Link></li>
                        <li><Link :href="route('company-profile')" class="hover:text-white">About Us</Link></li>
                    </ul>
                </div>
                <div>
                    <p class="mb-2 font-bold text-white">Kontak</p>
                    <p v-if="company.whatsapp">WhatsApp: <a :href="whatsappUrl" class="hover:text-white">{{ company.whatsapp }}</a></p>
                    <p v-if="company.email">Email: <a :href="`mailto:${company.email}`" class="hover:text-white">{{ company.email }}</a></p>
                    <p v-if="company.office_hours">{{ company.office_hours }}</p>
                </div>
            </div>
            <div class="border-t border-white/10 py-4 text-center text-[13px]">© {{ new Date().getFullYear() }} Elwafa Travel</div>
        </footer>

        <a
            v-if="whatsappUrl"
            :href="whatsappUrl"
            target="_blank"
            rel="noopener"
            aria-label="Chat via WhatsApp"
            title="Chat via WhatsApp"
            class="fixed bottom-5 end-5 z-30 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg transition hover:scale-105 hover:bg-[#1EBE5A] focus:outline-none focus:ring-4 focus:ring-[#25D366]/40 sm:bottom-6 sm:end-6"
        >
            <svg class="size-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.07.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.76-.72 2-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.43 9.43 0 0 1-4.8-1.32l-.35-.2-3.57.93.95-3.48-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.24-9.44 9.45-9.44a9.38 9.38 0 0 1 6.68 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.21-4.24 9.44-9.45 9.44zm8.04-17.48A11.3 11.3 0 0 0 12.05.7C5.78.7.68 5.8.68 12.06c0 2 .52 3.96 1.52 5.68L.58 23.3l5.7-1.5a11.33 11.33 0 0 0 5.43 1.39h.01c6.27 0 11.37-5.1 11.37-11.37 0-3.04-1.18-5.89-3.33-8.04z" /></svg>
        </a>
    </div>
</template>
