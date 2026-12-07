<script setup>
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CountStepper from '@/Components/CountStepper.vue';
import { formatRupiah } from '@/format';

const props = defineProps({
    product: Object,
    typeLabel: String,
});

const listRoute = { 'paket-la': 'catalog.paket-la', visa: 'catalog.visa' }[props.product.type];
const isVisa = props.product.type === 'visa';

const visaSteps = [
    { title: 'Pesan & konsultasi', text: 'Isi form pemesanan, tim kami menghubungi Anda via WhatsApp untuk konsultasi dokumen.' },
    { title: 'Kirim dokumen', text: 'Kirim scan dokumen untuk dicek. Untuk visa kertas/stiker, paspor asli dikirim ke kantor kami.' },
    { title: 'Kami proses', text: 'Kami ajukan ke kedutaan dan mengabarkan setiap perkembangan pengajuan Anda.' },
    { title: 'Visa selesai', text: 'Visa dan paspor bisa diambil atau dikirim ke alamat Anda. Ada kebijakan pengembalian dana jika visa ditolak.' },
];

const paxCount = ref(props.product.min_pax);
const pricePerPax = computed(() => [...props.product.tier_prices].reverse().find((tier) => paxCount.value >= tier.pax)?.price ?? props.product.price_per_pax);
const discountPercent = computed(() => props.product.original_price
    ? Math.round((1 - props.product.price_per_pax / props.product.original_price) * 100)
    : 0);

const copied = ref(false);
const copyRequirements = async () => {
    await navigator.clipboard.writeText(props.product.includes.map((item) => `- ${item}`).join('\n'));
    copied.value = true;
    setTimeout(() => (copied.value = false), 2000);
};
</script>

<template>
    <AppLayout :title="product.title">
        <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <nav class="text-sm font-semibold text-ink-500">
                <Link :href="route(listRoute)" class="text-brand-700 hover:text-brand-900">{{ isVisa ? 'Layanan Visa' : typeLabel }}</Link>
                <span class="mx-1.5">›</span>{{ product.title }}
            </nav>

            <div v-if="product.image_url" class="relative mt-4 h-56 overflow-hidden rounded-3xl bg-ink-100 sm:h-72">
                <img :src="product.image_url" :alt="`Foto ${product.region_name}`" class="size-full object-cover" />
                <div class="absolute inset-0 bg-gradient-to-t from-brand-950/60 via-transparent to-transparent" aria-hidden="true"></div>
                <span class="absolute bottom-4 left-5 text-lg font-extrabold text-white drop-shadow">{{ product.region_name }}</span>
            </div>

            <!-- Visa -->
            <template v-if="isVisa">
                <div class="mt-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink-900 sm:text-3xl">{{ product.title }}</h1>
                    <p v-if="product.estimated_finish" class="mt-1 text-ink-600">Lengkapi dokumen hari ini, estimasi selesai <strong class="text-ink-900">{{ product.estimated_finish }}</strong></p>
                </div>

                <div class="sticky top-16 z-10 -mx-4 mt-4 overflow-x-auto border-b border-ink-200 bg-white/90 px-4 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border sm:px-2">
                    <div class="flex gap-1 text-sm font-semibold">
                        <a v-for="anchor in ['Deskripsi', 'Persyaratan', 'Proses', 'FAQ']" :key="anchor" :href="`#${anchor.toLowerCase()}`" class="whitespace-nowrap px-3 py-3 text-ink-600 hover:text-brand-700">{{ anchor }}</a>
                    </div>
                </div>

                <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_340px]">
                    <div class="space-y-6">
                        <section id="deskripsi" class="scroll-mt-32 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                            <h2 class="text-lg font-bold text-ink-900">Deskripsi</h2>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <span v-if="product.visa_kind" class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-800">{{ product.visa_kind }}</span>
                                <span class="rounded-full px-3 py-1 text-xs font-bold" :class="product.needs_appointment ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700'">
                                    {{ product.needs_appointment ? 'Butuh Appointment' : 'Tanpa Appointment' }}
                                </span>
                                <span v-if="product.needs_physical_passport" class="rounded-full bg-ink-100 px-3 py-1 text-xs font-bold text-ink-700">Butuh paspor fisik</span>
                                <span v-if="product.badge" class="rounded-full bg-gold-500 px-3 py-1 text-xs font-extrabold uppercase tracking-wide text-brand-950">{{ product.badge }}</span>
                            </div>
                            <p v-if="product.description" class="mt-4 whitespace-pre-line leading-relaxed text-ink-700">{{ product.description }}</p>
                            <dl class="mt-5 grid gap-3 sm:grid-cols-3">
                                <div class="rounded-2xl bg-ink-50 p-4">
                                    <dt class="text-xs font-semibold text-ink-500">Waktu pemrosesan</dt>
                                    <dd class="mt-1 font-bold text-ink-900">± {{ product.processing_days }} hari</dd>
                                </div>
                                <div class="rounded-2xl bg-ink-50 p-4">
                                    <dt class="text-xs font-semibold text-ink-500">Masa berlaku visa</dt>
                                    <dd class="mt-1 font-bold text-ink-900">{{ product.validity || '-' }}</dd>
                                </div>
                                <div class="rounded-2xl bg-ink-50 p-4">
                                    <dt class="text-xs font-semibold text-ink-500">Estimasi selesai</dt>
                                    <dd class="mt-1 font-bold text-ink-900">{{ product.estimated_finish || '-' }}</dd>
                                </div>
                            </dl>
                            <p class="mt-3 text-xs text-ink-500">*Masa berlaku dan lama tinggal ditentukan oleh kedutaan / otoritas negara tujuan.</p>
                        </section>

                        <section id="persyaratan" class="scroll-mt-32 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                            <div class="flex items-center justify-between gap-3">
                                <h2 class="text-lg font-bold text-ink-900">Persyaratan</h2>
                                <button v-if="product.includes.length" type="button" class="rounded-full px-3 py-1.5 text-xs font-bold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50" @click="copyRequirements">
                                    {{ copied ? '✓ Tersalin' : '⧉ Salin daftar' }}
                                </button>
                            </div>
                            <ul class="mt-4 space-y-2">
                                <li v-for="item in product.includes" :key="item" class="flex gap-2 text-ink-700"><span class="text-emerald-600">✓</span>{{ item }}</li>
                            </ul>
                            <p class="mt-4 text-sm text-ink-600">Silakan lengkapi dokumen di atas, tim kami akan membantu mengecek kelengkapannya.</p>
                            <p class="mt-1 text-sm text-ink-500">Dokumen tambahan dapat diminta sesuai kondisi Anda atau permintaan kedutaan.</p>
                        </section>

                        <section id="proses" class="scroll-mt-32 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                            <h2 class="text-lg font-bold text-ink-900">Proses</h2>
                            <ol class="mt-4 grid gap-4 sm:grid-cols-2">
                                <li v-for="(step, index) in visaSteps" :key="step.title" class="flex gap-3">
                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-700 text-sm font-extrabold text-white">{{ index + 1 }}</span>
                                    <div>
                                        <p class="font-bold text-ink-900">{{ step.title }}</p>
                                        <p class="text-sm text-ink-600">{{ step.text }}</p>
                                    </div>
                                </li>
                            </ol>
                        </section>

                        <section v-if="product.faqs.length" id="faq" class="scroll-mt-32 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                            <h2 class="text-lg font-bold text-ink-900">FAQ</h2>
                            <div class="mt-3 divide-y divide-ink-100">
                                <details v-for="faq in product.faqs" :key="faq.question" class="group py-3">
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold text-ink-900">
                                        {{ faq.question }}
                                        <span class="text-ink-400 transition group-open:rotate-45">+</span>
                                    </summary>
                                    <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ faq.answer }}</p>
                                </details>
                            </div>
                        </section>
                    </div>

                    <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-32">
                        <p class="text-sm font-semibold text-ink-500">Jenis layanan</p>
                        <p class="font-bold text-ink-900">{{ product.subtitle || product.title }}</p>
                        <p class="mt-3 text-sm text-ink-600">⏱ Waktu pemrosesan: <strong>Regular (± {{ product.processing_days }} hari)</strong></p>
                        <div class="mt-4">
                            <CountStepper v-model="paxCount" label="👤 Aplikan" :note="`Minimal ${product.min_pax} orang`" :min="product.min_pax" />
                        </div>
                        <p class="mt-4 text-sm font-semibold text-ink-500">Harga termasuk</p>
                        <ul class="mt-1 space-y-1 text-sm text-ink-700">
                            <li>✓ Biaya visa &amp; layanan</li>
                            <li>✓ Cek kelengkapan dokumen</li>
                        </ul>
                        <div class="mt-4 border-t border-ink-100 pt-4">
                            <p v-if="product.original_price" class="text-sm text-ink-400">
                                <span class="line-through">{{ formatRupiah(product.original_price) }}</span>
                                <span class="ms-1 rounded bg-red-100 px-1.5 py-0.5 text-[11px] font-bold text-red-700">{{ discountPercent }}% OFF</span>
                            </p>
                            <p class="text-sm text-ink-500">{{ formatRupiah(pricePerPax) }} /aplikan</p>
                            <p class="text-2xl font-extrabold text-brand-700">{{ formatRupiah(pricePerPax * paxCount) }}</p>
                        </div>
                        <Link :href="route('catalog-bookings.create', { catalogProduct: product.slug, pax: paxCount })" class="mt-5 block w-full rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800">Pesan sekarang</Link>
                        <p class="mt-3 text-xs text-ink-500">🛡 Bayar via transfer bank. Admin kami mengonfirmasi setelah bukti transfer diunggah.</p>
                    </aside>
                </div>
            </template>

            <!-- Tiket Group & Paket LA -->
            <div v-else class="mt-4 grid gap-6 lg:grid-cols-[1fr_340px]">
                <div class="space-y-6">
                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-800">{{ typeLabel }} · {{ product.region_name }}</span>
                            <span v-if="product.badge" class="rounded-full bg-gold-500 px-3 py-1 text-xs font-extrabold uppercase tracking-wide text-brand-950">{{ product.badge }}</span>
                        </div>
                        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink-900 sm:text-3xl">{{ product.title }}</h1>
                        <p v-if="product.subtitle" class="mt-1 text-ink-500">{{ product.subtitle }}</p>
                        <ul v-if="product.meta.length" class="mt-4 flex flex-wrap gap-2">
                            <li v-for="meta in product.meta" :key="meta" class="rounded-full bg-ink-100 px-3 py-1 text-sm font-semibold text-ink-700">{{ meta }}</li>
                        </ul>
                        <p v-if="product.description" class="mt-5 whitespace-pre-line leading-relaxed text-ink-700">{{ product.description }}</p>
                    </section>

                    <section v-if="product.itinerary.length" class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Itinerary {{ product.itinerary.length }} hari</h2>
                        <ol class="mt-4 space-y-0">
                            <li v-for="(day, index) in product.itinerary" :key="index" class="relative flex gap-4 pb-5 last:pb-0">
                                <span v-if="index < product.itinerary.length - 1" class="absolute left-[19px] top-10 h-[calc(100%-2.5rem)] w-px bg-ink-200" aria-hidden="true"></span>
                                <span class="flex size-10 shrink-0 flex-col items-center justify-center rounded-full bg-brand-700 text-white">
                                    <span class="text-[9px] font-semibold uppercase leading-none">Hari</span>
                                    <span class="text-sm font-extrabold leading-none">{{ index + 1 }}</span>
                                </span>
                                <div class="pt-1">
                                    <p class="font-bold text-ink-900">{{ day.title }}</p>
                                    <p class="mt-0.5 text-sm leading-relaxed text-ink-600">{{ day.description }}</p>
                                    <p v-if="day.meals" class="mt-1 text-xs font-semibold text-gold-700">🍽 {{ day.meals }}</p>
                                </div>
                            </li>
                        </ol>
                    </section>


                    <section v-if="product.includes.length" class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Sudah termasuk</h2>
                        <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                            <li v-for="include in product.includes" :key="include" class="flex gap-2 text-ink-700"><span class="text-emerald-600">✓</span>{{ include }}</li>
                        </ul>
                    </section>

                    <section class="rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200">
                        <h2 class="font-bold text-ink-900">Harga per pax sesuai jumlah rombongan</h2>
                        <div class="mt-3 overflow-hidden rounded-2xl ring-1 ring-ink-200">
                            <table class="w-full text-sm">
                                <thead class="bg-ink-50 text-left text-ink-500">
                                    <tr><th class="px-4 py-2 font-semibold">Rombongan</th><th class="px-4 py-2 text-right font-semibold">Harga /pax</th></tr>
                                </thead>
                                <tbody>
                                    <tr v-for="tier in product.tier_prices" :key="tier.pax" class="border-t border-ink-100">
                                        <td class="px-4 py-2">{{ tier.pax }}+ pax</td>
                                        <td class="px-4 py-2 text-right font-bold text-brand-700">{{ formatRupiah(tier.price) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                </div>

                <aside class="h-fit rounded-3xl bg-white p-6 shadow-sm ring-1 ring-ink-200 lg:sticky lg:top-24">
                    <p class="text-sm font-semibold text-ink-500">Mulai dari</p>
                    <p class="mt-1 text-2xl font-extrabold text-brand-700">{{ formatRupiah(product.price_per_pax) }}<span class="text-sm font-semibold text-ink-500"> /pax</span></p>
                    <p class="mt-1 text-sm text-ink-500">Minimal {{ product.min_pax }} pax</p>
                    <Link :href="route('catalog-bookings.create', product.slug)" class="mt-5 block w-full rounded-2xl bg-brand-700 py-3 text-center font-bold text-white shadow-sm transition hover:bg-brand-800">Pesan sekarang</Link>
                    <p class="mt-3 text-xs text-ink-500">Bayar via transfer bank. Admin mengonfirmasi setelah bukti transfer diunggah.</p>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
