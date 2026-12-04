<script setup>
defineProps({
    href: String,
});
</script>

<template>
    <a
        :href="href"
        target="_blank"
        rel="noopener"
        class="group fixed bottom-5 right-5 z-40 flex items-center gap-2 rounded-full bg-[#25D366] p-3.5 text-white shadow-[0_10px_30px_rgba(0,0,0,0.2)] transition hover:bg-[#1EBE5A] focus:outline-none focus-visible:ring-4 focus-visible:ring-[#25D366]/40 sm:bottom-6 sm:right-6"
        aria-label="Chat CS Elwafa via WhatsApp"
    >
        <svg class="size-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35zM12.05 21.5h-.01a9.4 9.4 0 0 1-4.79-1.31l-.34-.2-3.56.93.95-3.47-.22-.36A9.4 9.4 0 0 1 2.64 12C2.64 6.8 6.87 2.58 12.06 2.58a9.35 9.35 0 0 1 6.65 2.76 9.35 9.35 0 0 1 2.75 6.66c0 5.19-4.23 9.42-9.41 9.42zm8.01-17.43A11.25 11.25 0 0 0 12.05.75C5.82.75.75 5.82.75 12.05c0 1.99.52 3.94 1.51 5.65L.65 23.25l5.68-1.49a11.27 11.27 0 0 0 5.4 1.38h.01c6.23 0 11.3-5.07 11.3-11.3 0-3.02-1.17-5.86-3.31-8z" />
        </svg>
        <span class="hidden pe-1.5 text-sm font-bold sm:inline">Chat CS</span>
    </a>
</template>
