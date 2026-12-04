<script setup>
import InputError from '@/Components/InputError.vue';

defineProps({
    passenger: Object,
    index: Number,
    heading: String,
    errors: Object,
    requireBirthDate: Boolean,
});

const titles = {
    adult: ['Tuan', 'Nyonya', 'Nona'],
    child: ['Master', 'Miss'],
    infant: ['Master', 'Miss'],
};

const inputClass = 'mt-1 block w-full rounded-xl border-stone-200 text-sm focus:border-brand-500 focus:ring-brand-500';
const labelClass = 'block text-xs font-semibold text-stone-600';
</script>

<template>
    <fieldset class="rounded-2xl border border-stone-200 p-4">
        <legend class="px-1 text-sm font-bold text-stone-800">{{ heading }}</legend>

        <div class="grid gap-3 sm:grid-cols-[120px_1fr_1fr]">
            <label :class="labelClass">
                Sapaan
                <select v-model="passenger.title" :class="inputClass" required>
                    <option v-for="title in titles[passenger.type]" :key="title" :value="title">{{ title }}</option>
                </select>
            </label>
            <label :class="labelClass">
                Nama depan
                <input v-model="passenger.first_name" type="text" :class="inputClass" required autocomplete="off" />
                <InputError :message="errors[`passengers.${index}.first_name`]" class="mt-1" />
            </label>
            <label :class="labelClass">
                Nama belakang
                <input v-model="passenger.last_name" type="text" :class="inputClass" autocomplete="off" />
                <InputError :message="errors[`passengers.${index}.last_name`]" class="mt-1" />
            </label>
        </div>

        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            <label :class="labelClass">
                Tanggal lahir <span v-if="!requireBirthDate" class="font-normal text-stone-400">(opsional)</span>
                <input v-model="passenger.birth_date" type="date" :class="inputClass" :required="requireBirthDate" />
                <InputError :message="errors[`passengers.${index}.birth_date`]" class="mt-1" />
            </label>
            <label :class="labelClass">
                No. paspor <span class="font-normal text-stone-400">(opsional)</span>
                <input v-model="passenger.passport_number" type="text" :class="inputClass" autocomplete="off" />
                <InputError :message="errors[`passengers.${index}.passport_number`]" class="mt-1" />
            </label>
            <label :class="labelClass">
                Paspor berlaku s.d.
                <input v-model="passenger.passport_expiry" type="date" :class="inputClass" />
                <InputError :message="errors[`passengers.${index}.passport_expiry`]" class="mt-1" />
            </label>
        </div>
        <p class="mt-2 text-xs text-stone-400">Tulis nama persis seperti di paspor.</p>
    </fieldset>
</template>
