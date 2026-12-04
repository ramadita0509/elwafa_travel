<script setup>
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const message = ref(null);
const tone = ref('success');
let timer = null;

watch(
    () => page.props.flash,
    (flash) => {
        if (!flash?.success && !flash?.error) {
            return;
        }

        tone.value = flash.error ? 'error' : 'success';
        message.value = flash.error || flash.success;
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = null), 6000);
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-20 z-50 flex justify-center px-4">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="-translate-y-2 opacity-0"
            leave-active-class="transition duration-200 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="message"
                role="status"
                class="pointer-events-auto flex max-w-lg items-start gap-3 rounded-2xl px-4 py-3 text-sm font-medium shadow-lg ring-1"
                :class="tone === 'error' ? 'bg-red-50 text-red-800 ring-red-200' : 'bg-brand-50 text-brand-900 ring-brand-200'"
            >
                <span>{{ message }}</span>
                <button type="button" class="ms-2 text-current opacity-60 hover:opacity-100" aria-label="Tutup" @click="message = null">✕</button>
            </div>
        </Transition>
    </div>
</template>
