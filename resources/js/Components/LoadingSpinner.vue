<script setup>
defineProps({
    message: { type: String, default: 'Loading...' },
    size: { type: String, default: 'md' },
});

const sizeClasses = {
    sm: 'h-6 w-6',
    md: 'h-8 w-8',
    lg: 'h-10 w-10',
};
</script>

<template>
    <div class="flex flex-col items-center justify-center py-8">
        <div
            :class="[
                'animate-spin rounded-full border-2 border-slate-200 border-t-brand-600',
                sizeClasses[size],
            ]"
        />
        <p v-if="message" class="mt-3 text-sm text-slate-500">{{ message }}</p>
    </div>
</template>
