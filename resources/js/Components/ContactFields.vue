<script setup>
import InputError from '@/Components/InputError.vue';

defineProps({
    form: Object,
});

const inputClass = 'mt-1 block w-full rounded-xl border-stone-200 text-sm focus:border-brand-500 focus:ring-brand-500';
const labelClass = 'block text-xs font-semibold text-stone-600';
</script>

<template>
    <div class="grid gap-3 sm:grid-cols-3">
        <label :class="labelClass">
            Nama pemesan
            <input v-model="form.contact_name" type="text" :class="inputClass" required autocomplete="name" />
            <InputError :message="form.errors.contact_name" class="mt-1" />
        </label>
        <label :class="labelClass">
            Nomor WhatsApp
            <input v-model="form.contact_phone" type="tel" :class="inputClass" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
            <InputError :message="form.errors.contact_phone" class="mt-1" />
        </label>
        <label :class="labelClass">
            Email
            <input v-model="form.contact_email" type="email" :class="inputClass" autocomplete="email" />
            <InputError :message="form.errors.contact_email" class="mt-1" />
        </label>
        <label :class="[labelClass, 'sm:col-span-3']">
            Catatan untuk kami <span class="font-normal text-stone-400">(opsional)</span>
            <textarea v-model="form.notes" rows="2" :class="inputClass" maxlength="500" />
            <InputError :message="form.errors.notes" class="mt-1" />
        </label>
    </div>
</template>
