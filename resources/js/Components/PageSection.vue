<script setup>
defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="app-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="font-semibold text-slate-900">{{ title }}</h3>
            <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
        </div>
        <div class="p-5">
            <slot />
        </div>
    </div>
</template>
