<script setup>
import { ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import { formatRupiah } from '@/format';

const props = defineProps({
    type: String,
    title: String,
    description: String,
    regions: Array,
    region: String,
    pax: Number,
    paxOptions: Array,
    items: Array,
});

const listRoute = { 'paket-la': 'catalog.paket-la', visa: 'catalog.visa' }[props.type];

const listUrl = (slug, pax) => {
    const params = { ...(slug ? { slug } : {}), ...(pax ? { pax } : {}) };

    return route(listRoute, params);
};

const customPax = ref(props.pax && !props.paxOptions.includes(props.pax) ? props.pax : '');

const searchCustomPax = () => {
    const pax = parseInt(customPax.value, 10);

    router.get(listUrl(props.region, pax > 0 ? pax : null), {}, { preserveScroll: true });
};
</script>

<template>
    <AppLayout :title="title">
        <section class="bg-brand-950 text-white">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-gold-300">Elwafa Travel</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-gold-300 sm:text-4xl">{{ title }}</h1>
                <p class="mt-2 max-w-2xl text-white/75">{{ description }}</p>
            </div>
        </section>

        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="space-y-4 rounded-3xl bg-white p-5 shadow-sm ring-1 ring-ink-200">
                <div v-if="regions.length" class="flex flex-wrap items-center gap-2">
                    <span class="me-1 text-sm font-semibold text-ink-500">Tujuan:</span>
                    <Link
                        :href="listUrl(null, pax)"
                        preserve-scroll
                        class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 transition"
                        :class="!region ? 'bg-brand-700 text-white ring-brand-700' : 'text-ink-700 ring-ink-200 hover:ring-brand-300'"
                    >Semua</Link>
                    <Link
                        v-for="option in regions"
                        :key="option.slug"
                        :href="listUrl(option.slug, pax)"
                        preserve-scroll
                        class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 transition"
                        :class="region === option.slug ? 'bg-brand-700 text-white ring-brand-700' : 'text-ink-700 ring-ink-200 hover:ring-brand-300'"
                    >{{ option.name }}</Link>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="me-1 text-sm font-semibold text-ink-500">Jumlah pax:</span>
                    <Link
                        :href="listUrl(region, null)"
                        preserve-scroll
                        class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 transition"
                        :class="!pax ? 'bg-gold-500 text-brand-950 ring-gold-500' : 'text-ink-700 ring-ink-200 hover:ring-gold-400'"
                    >Semua</Link>
                    <Link
                        v-for="option in paxOptions"
                        :key="option"
                        :href="listUrl(region, option)"
                        preserve-scroll
                        class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 transition"
                        :class="pax === option ? 'bg-gold-500 text-brand-950 ring-gold-500' : 'text-ink-700 ring-ink-200 hover:ring-gold-400'"
                    >{{ option }} pax</Link>
                    <form class="flex items-center gap-1.5" @submit.prevent="searchCustomPax">
                        <input
                            v-model="customPax"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="500"
                            placeholder="Tulis jumlah"
                            aria-label="Jumlah pax"
                            class="w-32 rounded-full border-0 px-4 py-1.5 text-sm font-semibold ring-1 focus:ring-2 focus:ring-gold-500"
                            :class="customPax && pax === Number(customPax) ? 'bg-gold-50 text-brand-950 ring-gold-500' : 'text-ink-700 ring-ink-200'"
                        >
                        <button type="submit" class="rounded-full bg-brand-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-800">Terapkan</button>
                    </form>
                    <Link :href="route('inquiry.request')" class="text-sm font-semibold text-brand-700 hover:text-brand-900">Lebih dari 100 pax? →</Link>
                </div>
            </div>

            <p class="mt-6 text-sm text-ink-500">{{ items.length }} produk ditemukan<template v-if="pax"> untuk rombongan {{ pax }} pax</template>.</p>

            <div v-if="items.length" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="item in items"
                    :key="item.id"
                    :href="route('catalog.show', item.slug)"
                    class="group relative flex flex-col overflow-hidden rounded-3xl bg-white p-5 shadow-sm ring-1 ring-ink-200 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-300"
                >
                    <div v-if="item.image_url" class="-mx-5 -mt-5 mb-4 h-40 overflow-hidden rounded-t-3xl bg-ink-100">
                        <img :src="item.image_url" :alt="`Foto ${item.region_name}`" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105" />
                    </div>
                    <span v-if="item.badge" class="absolute right-4 top-4 z-10 rounded-full bg-gold-500 px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wide text-brand-950 shadow">{{ item.badge }}</span>
                    <h2 class="mt-1 text-lg font-extrabold leading-snug text-ink-900" :class="{ 'pe-24': item.badge && !item.image_url }">{{ item.title }}</h2>
                    <p class="text-sm text-ink-500">{{ item.subtitle }}</p>

                    <template v-if="item.type === 'visa'">
                        <p class="mt-3 text-sm text-ink-600">Masa berlaku hingga <strong>{{ item.validity }}</strong></p>
                        <p v-if="item.estimated_finish" class="text-sm text-ink-600">Estimasi selesai: <strong>{{ item.estimated_finish }}</strong></p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span v-if="item.visa_kind" class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">{{ item.visa_kind }}</span>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="item.needs_appointment ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700'">{{ item.needs_appointment ? 'Butuh Appointment' : 'Tanpa Appointment' }}</span>
                        </div>
                    </template>
                    <ul v-if="item.meta.length" class="mt-3 flex flex-wrap gap-1.5">
                        <li v-for="meta in item.meta" :key="meta" class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-800">{{ meta }}</li>
                    </ul>

                    <ul v-if="item.includes.length && item.type !== 'visa'" class="mt-3 space-y-1 text-sm text-ink-700">
                        <li v-for="include in item.includes" :key="include" class="flex gap-2"><span class="text-emerald-600">✓</span>{{ include }}</li>
                    </ul>

                    <div class="mt-auto flex items-end justify-between gap-3 border-t border-ink-100 pt-4">
                        <div>
                            <p v-if="item.original_price" class="text-xs text-ink-400"><span class="line-through">{{ formatRupiah(item.original_price) }}</span></p>
                            <p class="text-xs text-ink-500">{{ item.type === 'visa' ? 'mulai dari' : `Harga /pax (${item.price_tier}+ pax)` }}</p>
                            <p class="text-xl font-extrabold text-brand-700">{{ formatRupiah(item.price_per_pax) }}</p>
                        </div>
                        <span class="rounded-2xl bg-brand-700 px-4 py-2 text-sm font-bold text-white shadow-sm transition group-hover:bg-brand-800">Lihat detail</span>
                    </div>
                </Link>
            </div>
            <div v-else class="mt-4 rounded-3xl border border-dashed border-ink-300 bg-white p-12 text-center">
                <p class="font-semibold text-ink-700">Belum ada produk untuk pilihan ini.</p>
                <Link :href="route('inquiry.request')" class="mt-4 inline-block rounded-full bg-brand-700 px-4 py-2 text-sm font-semibold text-white">Request ke admin</Link>
            </div>

            <p class="mt-6 text-xs text-ink-500">Harga contoh, dapat berubah sewaktu-waktu. Admin akan mengonfirmasi ketersediaan dan harga final via WhatsApp.</p>
        </div>
    </AppLayout>
</template>
