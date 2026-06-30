<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
    size: { type: String, default: 'sm' },
});

const config = computed(() => {
    const map = {
        active: { label: 'Active', class: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
        inactive: { label: 'Inactive', class: 'bg-slate-100 text-slate-600 ring-slate-500/10' },
        pending: { label: 'Pending', class: 'bg-amber-50 text-amber-700 ring-amber-600/20' },
        processed: { label: 'Processed', class: 'bg-sky-50 text-sky-700 ring-sky-600/20' },
        submitted: { label: 'Submitted', class: 'bg-brand-50 text-brand-700 ring-brand-600/20' },
        accepted: { label: 'Accepted', class: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20' },
        rejected: { label: 'Rejected', class: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
        failed: { label: 'Failed', class: 'bg-rose-50 text-rose-700 ring-rose-600/20' },
        acknowledged: { label: 'Acknowledged', class: 'bg-amber-50 text-amber-700 ring-amber-600/20' },
    };

    const key = props.status?.toLowerCase?.() || 'pending';
    return map[key] || { label: props.status, class: 'bg-slate-100 text-slate-600 ring-slate-500/10' };
});

const sizeClass = computed(() => (props.size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-1 text-sm'));
</script>

<template>
    <span
        :class="[
            'inline-flex items-center rounded-full font-medium ring-1 ring-inset',
            config.class,
            sizeClass,
        ]"
    >
        {{ config.label }}
    </span>
</template>
