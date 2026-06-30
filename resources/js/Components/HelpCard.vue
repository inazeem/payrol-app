<script setup>
import { ref } from 'vue';
import { InformationCircleIcon, XMarkIcon } from '@heroicons/vue/24/outline';

defineProps({
    title: { type: String, required: true },
    dismissible: { type: Boolean, default: true },
    variant: {
        type: String,
        default: 'info',
        validator: (v) => ['info', 'success', 'warning', 'tip'].includes(v),
    },
});

const visible = ref(true);

const variantClasses = {
    info: 'border-sky-200 bg-sky-50 text-sky-900',
    success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    tip: 'border-brand-200 bg-brand-50 text-brand-900',
};

const iconClasses = {
    info: 'text-sky-500',
    success: 'text-emerald-500',
    warning: 'text-amber-500',
    tip: 'text-brand-600',
};
</script>

<template>
    <div
        v-if="visible"
        :class="['rounded-xl border p-4', variantClasses[variant]]"
        role="note"
    >
        <div class="flex gap-3">
            <InformationCircleIcon :class="['h-5 w-5 shrink-0', iconClasses[variant]]" />
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold">{{ title }}</p>
                <div class="mt-1 text-sm leading-relaxed opacity-90">
                    <slot />
                </div>
            </div>
            <button
                v-if="dismissible"
                type="button"
                class="shrink-0 rounded p-0.5 opacity-50 transition hover:opacity-100"
                aria-label="Dismiss"
                @click="visible = false"
            >
                <XMarkIcon class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
