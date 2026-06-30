<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: { type: String, required: true },
    active: { type: Boolean, default: false },
    step: { type: [Number, String], default: null },
    icon: { type: Object, default: null },
    description: { type: String, default: '' },
});

const classes = computed(() =>
    props.active
        ? 'bg-brand-600/15 text-white ring-1 ring-brand-500/40'
        : 'text-slate-300 hover:bg-slate-800 hover:text-white',
);
</script>

<template>
    <Link
        :href="href"
        :class="[
            'group flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition',
            classes,
        ]"
    >
        <span
            v-if="step"
            :class="[
                'flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs font-bold',
                active ? 'bg-brand-600 text-white' : 'bg-slate-800 text-slate-400 group-hover:bg-slate-700',
            ]"
        >
            {{ step }}
        </span>
        <component v-else-if="icon" :is="icon" class="h-5 w-5 shrink-0 opacity-80" />
        <div class="min-w-0 flex-1">
            <div class="truncate"><slot /></div>
            <div v-if="description" class="truncate text-xs font-normal opacity-60">{{ description }}</div>
        </div>
    </Link>
</template>
