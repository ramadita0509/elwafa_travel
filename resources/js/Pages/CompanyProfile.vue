<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const page = usePage();
const company = computed(() => page.props.company ?? {});
const whatsappUrl = computed(() => {
    const digits = (company.value.whatsapp ?? '').replace(/\D+/g, '').replace(/^0/, '62');

    return digits ? `https://wa.me/${digits}` : null;
});

const services = [
    {
        title: 'Tiket pesawat grup',
        text: 'Seat grup dengan PNR terkonfirmasi untuk rute umroh dan internasional. Sisa seat yang tampil di website adalah stok sebenarnya.',
        href: route('flight-tickets.index'),
        cta: 'Lihat tiket',
    },
    {
        title: 'Paket umroh reguler',
        text: 'Paket lengkap tiket, visa, hotel di Makkah dan Madinah, makan, transportasi, serta bimbingan ibadah dari manasik hingga kembali.',
        href: route('umroh-packages.index'),
        cta: 'Lihat paket',
    },
];

const commitments = [
    { title: 'Amanah', text: 'Setiap jamaah kami layani sebagai tamu Allah, dengan informasi yang jujur sejak pendaftaran.' },
    { title: 'Harga transparan', text: 'Harga, fasilitas termasuk dan tidak termasuk tercantum jelas di setiap paket, tanpa biaya tersembunyi.' },
    { title: 'Pembayaran aman', text: 'Pembayaran hanya melalui transfer ke rekening resmi perusahaan dan diverifikasi oleh admin.' },
    { title: 'Bimbingan ibadah', text: 'Manasik sebelum berangkat dan pendampingan muthawwif selama di Tanah Suci.' },
];
</script>

<template>
    <AppLayout title="Profil Perusahaan">
        <section class="relative isolate overflow-hidden bg-brand-950">
            <img src="/images/umroh/madinah.jpg" alt="" class="absolute inset-0 -z-10 size-full object-cover" />
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-950/95 via-brand-950/80 to-brand-950/40" aria-hidden="true" />
            <div class="mx-auto max-w-[1200px] px-6 py-16 sm:py-24">
                <p class="text-xs font-semibold uppercase tracking-widest text-gold-300">Profil perusahaan</p>
                <h1 class="mt-2 max-w-2xl text-4xl font-extrabold leading-tight text-white sm:text-5xl">Elwafa Tour &amp; Travel</h1>
                <p class="mt-4 max-w-2xl text-lg leading-relaxed text-brand-100">
                    Biro perjalanan yang melayani tiket pesawat grup dan paket umroh, dengan proses pemesanan yang mudah dan pembayaran melalui transfer bank.
                </p>
                <p v-if="company.ppiu_license" class="mt-6 inline-flex rounded-full bg-white/15 px-4 py-1.5 text-sm font-semibold text-white ring-1 ring-white/25 backdrop-blur">
                    Izin PPIU: {{ company.ppiu_license }}
                </p>
            </div>
        </section>

        <div class="mx-auto max-w-[1200px] space-y-16 px-6 py-16">
            <section class="grid gap-8 lg:grid-cols-[1fr_1.2fr] lg:items-start">
                <div>
                    <h2 class="text-3xl font-extrabold">Tentang kami</h2>
                    <p class="mt-1.5 text-ink-500">Melayani perjalanan ibadah dengan amanah.</p>
                </div>
                <div class="space-y-4 leading-relaxed text-ink-700">
                    <p>
                        Elwafa Tour &amp; Travel hadir untuk membantu jamaah dan pelanggan merencanakan perjalanan dengan tenang: mulai dari memilih jadwal, memesan seat, hingga berangkat ke Tanah Suci.
                    </p>
                    <p>
                        Semua jadwal tiket dan paket umroh dapat dilihat langsung di website beserta sisa seat, harga, dan fasilitasnya. Setelah pembayaran diverifikasi, tim kami menghubungi Anda melalui WhatsApp untuk kelengkapan dokumen perjalanan.
                    </p>
                </div>
            </section>

            <section>
                <h2 class="text-3xl font-extrabold">Layanan kami</h2>
                <div class="mt-6 grid gap-5 md:grid-cols-2">
                    <article v-for="service in services" :key="service.title" class="flex flex-col rounded-[18px] border border-ink-200 bg-white p-6">
                        <h3 class="text-xl font-extrabold">{{ service.title }}</h3>
                        <p class="mt-2 flex-1 leading-relaxed text-ink-600">{{ service.text }}</p>
                        <Link :href="service.href" class="mt-5 font-bold text-brand-700 hover:text-brand-900">{{ service.cta }} →</Link>
                    </article>
                </div>
            </section>

            <section>
                <h2 class="text-3xl font-extrabold">Komitmen kami</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="item in commitments" :key="item.title" class="rounded-[18px] bg-brand-50 p-5">
                        <h3 class="font-extrabold text-brand-900">{{ item.title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-ink-700">{{ item.text }}</p>
                    </div>
                </div>
            </section>

            <section class="grid gap-6 rounded-[18px] border border-ink-200 bg-white p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-center">
                <div>
                    <h2 class="text-3xl font-extrabold">Kantor &amp; kontak</h2>
                    <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                        <div v-if="company.address">
                            <dt class="font-semibold text-ink-500">Alamat</dt>
                            <dd class="mt-0.5 whitespace-pre-line font-semibold text-ink-900">{{ company.address }}</dd>
                        </div>
                        <div v-if="company.office_hours">
                            <dt class="font-semibold text-ink-500">Jam operasional</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900">{{ company.office_hours }}</dd>
                        </div>
                        <div v-if="company.whatsapp">
                            <dt class="font-semibold text-ink-500">WhatsApp</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900">{{ company.whatsapp }}</dd>
                        </div>
                        <div v-if="company.email">
                            <dt class="font-semibold text-ink-500">Email</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900"><a :href="`mailto:${company.email}`" class="hover:text-brand-700">{{ company.email }}</a></dd>
                        </div>
                        <div v-if="company.ppiu_license">
                            <dt class="font-semibold text-ink-500">Izin PPIU</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900">{{ company.ppiu_license }}</dd>
                        </div>
                    </dl>
                </div>
                <a v-if="whatsappUrl" :href="whatsappUrl" target="_blank" rel="noopener" class="rounded-[10px] bg-brand-700 px-6 py-3.5 text-center font-bold text-white hover:bg-brand-900">
                    Hubungi via WhatsApp
                </a>
            </section>
        </div>
    </AppLayout>
</template>
