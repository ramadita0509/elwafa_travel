<script setup>
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Pagination from '@/Components/Pagination.vue';

defineProps({
    notifications: Object,
});

const openNotification = (notification) => {
    if (notification.readAt) {
        router.visit(notification.url);

        return;
    }

    router.post(route('notifications.read', notification.id), {}, {
        preserveScroll: true,
        onSuccess: () => router.visit(notification.url),
    });
};

const formattedDate = (date) => new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
}).format(new Date(date));
</script>

<template>
    <AppLayout title="Notifikasi">
        <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-ink-900">Notifikasi</h1>
                    <p class="mt-1 text-sm text-ink-600">Informasi terbaru tentang pesanan dan pembayaran Anda.</p>
                </div>
                <button
                    v-if="notifications.data.some((notification) => !notification.readAt)"
                    type="button"
                    class="self-start rounded-lg px-4 py-2 text-sm font-semibold text-brand-700 ring-1 ring-brand-200 hover:bg-brand-50 sm:self-auto"
                    @click="router.post(route('notifications.read-all'), {}, { preserveScroll: true })"
                >
                    Tandai semua dibaca
                </button>
            </div>

            <div v-if="notifications.data.length" class="mt-6 flex flex-col gap-3">
                <article
                    v-for="notification in notifications.data"
                    :key="notification.id"
                    class="flex flex-col gap-3 rounded-2xl p-5 shadow-sm ring-1 ring-ink-200 sm:flex-row sm:items-start sm:justify-between"
                    :class="notification.readAt ? 'bg-white' : 'bg-brand-50'"
                >
                    <div class="flex gap-3">
                        <span class="mt-1 size-2 shrink-0 rounded-full" :class="notification.readAt ? 'bg-transparent' : 'bg-brand-700'" aria-hidden="true" />
                        <div>
                            <h2 class="font-bold text-ink-900">{{ notification.title }}</h2>
                            <p class="mt-1 text-sm leading-relaxed text-ink-700">{{ notification.message }}</p>
                            <p class="mt-2 text-xs text-ink-500">{{ formattedDate(notification.createdAt) }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        class="shrink-0 self-start text-sm font-bold text-brand-700 hover:text-brand-900 sm:ms-4"
                        @click="openNotification(notification)"
                    >
                        Lihat pesanan
                    </button>
                </article>
            </div>
            <div v-else class="mt-6 rounded-3xl border border-dashed border-ink-300 bg-white p-12 text-center">
                <p class="font-semibold text-ink-700">Belum ada notifikasi.</p>
                <Link :href="route('bookings.index')" class="mt-4 inline-flex rounded-full bg-brand-700 px-4 py-2 text-sm font-semibold text-white">
                    Lihat pesanan saya
                </Link>
            </div>

            <div class="mt-8">
                <Pagination :meta="notifications.meta" />
            </div>
        </div>
    </AppLayout>
</template>
