<script setup>
import { Link } from '@inertiajs/vue3';
import { APP_NAME, APP_TAGLINE } from '@/config/brand';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center bg-slate-50 px-4 pt-8 sm:justify-center sm:pt-0">
        <Link :href="route('dashboard')" class="mb-8 flex items-center gap-3">
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-600 text-white shadow-lg">
                <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <div class="text-lg font-bold text-slate-900">{{ APP_NAME }}</div>
                <div class="text-sm text-slate-500">{{ APP_TAGLINE }}</div>
            </div>
        </Link>

        <div class="w-full overflow-hidden rounded-2xl border border-slate-200/80 bg-white px-6 py-8 shadow-card sm:max-w-md">
            <slot />
        </div>
    </div>
</template>
