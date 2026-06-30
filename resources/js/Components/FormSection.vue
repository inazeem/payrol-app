<script setup>
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="sm:col-span-2 border-t border-slate-100 pt-6 first:border-0 first:pt-0">
        <h3 class="text-base font-semibold text-slate-900">{{ title }}</h3>
        <p v-if="description" class="mt-0.5 text-sm text-slate-500">{{ description }}</p>
        <div class="mt-4 grid grid-cols-1 gap-5 sm:grid-cols-2">
            <slot />
        </div>
    </div>
</template>
