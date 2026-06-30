<script setup>
import { Link } from '@inertiajs/vue3';
import { APP_NAME, APP_TAGLINE } from '@/config/brand';

defineProps({
    compact: { type: Boolean, default: false },
    theme: { type: String, default: 'dark' },
});
</script>

<template>
    <Link :href="route('dashboard')" class="flex items-center gap-3 group">
        <div
            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-600 text-white shadow-sm transition group-hover:bg-brand-500"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
        <div v-if="!compact" class="min-w-0">
            <div
                :class="[
                    'truncate text-sm font-bold tracking-tight',
                    theme === 'light' ? 'text-slate-900' : 'text-white',
                ]"
            >
                {{ APP_NAME }}
            </div>
            <div
                :class="[
                    'truncate text-xs',
                    theme === 'light' ? 'text-slate-500' : 'text-slate-400',
                ]"
            >
                {{ APP_TAGLINE }}
            </div>
        </div>
    </Link>
</template>
