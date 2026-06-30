<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], default: '—' },
    icon: { type: Object, default: null },
    accent: {
        type: String,
        default: 'brand',
        validator: (v) => ['brand', 'emerald', 'amber', 'rose', 'sky', 'slate'].includes(v),
    },
});

const accentMap = {
    brand: 'bg-brand-100 text-brand-700',
    emerald: 'bg-emerald-100 text-emerald-700',
    amber: 'bg-amber-100 text-amber-700',
    rose: 'bg-rose-100 text-rose-700',
    sky: 'bg-sky-100 text-sky-700',
    slate: 'bg-slate-100 text-slate-700',
};
</script>

<template>
    <div class="app-card p-5 transition hover:shadow-card-hover">
        <div class="flex items-start gap-4">
            <div
                v-if="icon"
                :class="['flex h-10 w-10 shrink-0 items-center justify-center rounded-lg', accentMap[accent]]"
            >
                <component :is="icon" class="h-5 w-5" />
            </div>
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-500">{{ label }}</p>
                <p class="mt-1 truncate text-2xl font-bold tracking-tight text-slate-900">{{ value }}</p>
                <p v-if="$slots.footer" class="mt-1 text-xs text-slate-400">
                    <slot name="footer" />
                </p>
            </div>
        </div>
    </div>
</template>
