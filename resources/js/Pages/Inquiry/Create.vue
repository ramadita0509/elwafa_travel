<script setup>
import { ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue'; // sesuaikan dengan layout-mu

const props = defineProps({
    type: String,
    destination: String,
    title: String,
    paxOptions: Array,
});

const sent = ref(false);

const form = useForm({
    type: props.type,
    destination: props.destination ?? '',
    name: '',
    phone: '',
    email: '',
    pax: props.paxOptions[0],
    travel_date: '',
    message: '',
});

const customPax = ref(false);

function pickPax(n) {
    customPax.value = false;
    form.pax = n;
}

function pickCustomPax() {
    customPax.value = true;
    form.pax = '';
}

// Pindah antar menu dropdown memakai komponen yang sama, jadi nilainya perlu disinkronkan.
watch(() => [props.type, props.destination], () => {
    form.type = props.type;
    form.destination = props.destination ?? '';
    sent.value = false;
});

function submit() {
    form.post(route('inquiry.store'), {
        preserveScroll: true,
        onSuccess: () => {
            sent.value = true;
            form.reset('name', 'phone', 'email', 'travel_date', 'message');
        },
    });
}

const input = 'w-full rounded-xl border border-ink-100 px-4 py-3 outline-none focus:border-brand-700';
</script>

<template>
    <AppLayout>
        <Head :title="title" />

        <div class="mx-auto max-w-[720px] px-6 py-16">
            <h1 class="text-3xl font-extrabold">
                {{ title }}<span v-if="destination"> · {{ destination }}</span>
            </h1>
            <p class="mt-2 text-ink-500">Isi form berikut, tim kami akan menghubungi Anda via WhatsApp.</p>

            <div v-if="sent" class="mt-6 rounded-xl bg-green-50 p-4 text-green-800 ring-1 ring-green-200">
                Terima kasih! Permintaan Anda sudah kami terima dan akan segera kami hubungi.
            </div>

            <form class="mt-8 flex flex-col gap-5" @submit.prevent="submit">
                <div v-if="!destination">
                    <label class="mb-1 block text-sm font-semibold">Rute / tujuan</label>
                    <input v-model="form.destination" :class="input" placeholder="Contoh: Jakarta - Jeddah" />
                    <p v-if="form.errors.destination" class="mt-1 text-sm text-red-600">{{ form.errors.destination }}</p>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-semibold">Jumlah pax</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="n in paxOptions" :key="n" type="button"
                            class="rounded-full border px-4 py-2 text-sm font-semibold transition"
                            :class="!customPax && form.pax === n ? 'border-brand-700 bg-brand-700 text-white' : 'border-ink-100 hover:border-brand-700'"
                            @click="pickPax(n)"
                        >
                            {{ n }} pax
                        </button>
                        <button
                            type="button"
                            class="rounded-full border px-4 py-2 text-sm font-semibold transition"
                            :class="customPax ? 'border-brand-700 bg-brand-700 text-white' : 'border-ink-100 hover:border-brand-700'"
                            @click="pickCustomPax"
                        >
                            Lainnya
                        </button>
                    </div>

                    <input
                        v-if="customPax"
                        v-model.number="form.pax"
                        type="number"
                        min="1"
                        max="1000"
                        inputmode="numeric"
                        placeholder="Tulis jumlah pax, contoh: 75"
                        :class="[input, 'mt-3']"
                    />

                    <p v-if="form.errors.pax" class="mt-1 text-sm text-red-600">{{ form.errors.pax }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Nama</label>
                    <input v-model="form.name" :class="input" />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Nomor WhatsApp</label>
                        <input v-model="form.phone" type="tel" :class="input" />
                        <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">{{ form.errors.phone }}</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold">Email (opsional)</label>
                        <input v-model="form.email" type="email" :class="input" />
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Rencana berangkat (opsional)</label>
                    <input v-model="form.travel_date" type="date" :class="input" />
                    <p v-if="form.errors.travel_date" class="mt-1 text-sm text-red-600">{{ form.errors.travel_date }}</p>
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold">Catatan (opsional)</label>
                    <textarea v-model="form.message" rows="4" :class="input"></textarea>
                </div>

                <button
                    type="submit" :disabled="form.processing"
                    class="rounded-xl bg-brand-900 px-6 py-3 font-bold text-white disabled:opacity-60"
                >
                    {{ form.processing ? 'Mengirim...' : 'Kirim Permintaan' }}
                </button>
            </form>
        </div>
    </AppLayout>
</template>
