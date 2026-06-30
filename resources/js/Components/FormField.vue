<script setup>
defineProps({
    label: { type: String, required: true },
    forId: { type: String, default: '' },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    required: { type: Boolean, default: false },
    colSpan: { type: String, default: '' },
});
</script>

<template>
    <div :class="colSpan">
        <label :for="forId" class="block text-sm font-medium text-slate-700">
            {{ label }}<span v-if="required" class="text-rose-500"> *</span>
        </label>
        <div class="mt-1.5">
            <slot />
        </div>
        <p v-if="hint && !error" class="mt-1.5 text-xs leading-relaxed text-slate-500">
            {{ hint }}
        </p>
        <p v-if="error" class="mt-1.5 text-xs text-rose-600">{{ error }}</p>
    </div>
</template>
