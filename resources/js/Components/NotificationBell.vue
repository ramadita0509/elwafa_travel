<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Dropdown from '@/Components/Dropdown.vue';

const page = usePage();
const feed = computed(() => page.props.notificationFeed ?? { unreadCount: 0, items: [] });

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
</script>

<template>
    <Dropdown align="right" width="48" :content-classes="['py-0', 'bg-white']">
        <template #trigger>
            <button
                type="button"
                class="relative grid size-10 place-items-center rounded-full border border-ink-300 text-ink-700 hover:border-brand-700 hover:text-brand-700"
                :aria-label="`Notifikasi${feed.unreadCount ? `, ${feed.unreadCount} belum dibaca` : ''}`"
            >
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                    <path d="M10 21h4" />
                </svg>
                <span v-if="feed.unreadCount" class="absolute -end-1 -top-1 grid min-h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">
                    {{ feed.unreadCount > 9 ? '9+' : feed.unreadCount }}
                </span>
            </button>
        </template>

        <template #content>
            <div class="w-72 max-w-[calc(100vw-2rem)]">
                <div class="flex items-center justify-between border-b border-ink-100 px-4 py-3">
                    <p class="font-bold text-ink-900">Notifikasi</p>
                    <span v-if="feed.unreadCount" class="text-xs font-semibold text-brand-700">{{ feed.unreadCount }} baru</span>
                </div>
                <div v-if="feed.items.length" class="max-h-80 overflow-y-auto">
                    <button
                        v-for="notification in feed.items"
                        :key="notification.id"
                        type="button"
                        class="block w-full border-b border-ink-100 px-4 py-3 text-start hover:bg-ink-50"
                        :class="notification.readAt ? 'bg-white' : 'bg-brand-50'"
                        @click="openNotification(notification)"
                    >
                        <span class="block text-sm font-bold text-ink-900">{{ notification.title }}</span>
                        <span class="mt-1 block text-xs leading-relaxed text-ink-600">{{ notification.message }}</span>
                    </button>
                </div>
                <p v-else class="px-4 py-6 text-center text-sm text-ink-500">Belum ada notifikasi.</p>
                <div class="border-t border-ink-100 px-4 py-3 text-center">
                    <Link :href="route('notifications.index')" class="text-sm font-bold text-brand-700 hover:text-brand-900">
                        Lihat semua notifikasi
                    </Link>
                </div>
            </div>
        </template>
    </Dropdown>
</template>
