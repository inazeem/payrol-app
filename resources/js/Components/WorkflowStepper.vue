<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { CheckIcon } from '@heroicons/vue/24/solid';

const props = defineProps({
    currentStep: { type: Number, default: 1 },
});

const steps = [
    {
        number: 1,
        title: 'Employees',
        description: 'Add staff & tax details',
        route: 'employees.index',
        match: 'employees.*',
    },
    {
        number: 2,
        title: 'Payrolls',
        description: 'Calculate pay & tax',
        route: 'payrolls.index',
        match: 'payrolls.*',
    },
    {
        number: 3,
        title: 'HMRC',
        description: 'Submit FPS & EPS',
        route: 'hmrc.index',
        match: 'hmrc.*',
    },
];

const isActive = (step) => step.number === props.currentStep;
const isComplete = (step) => step.number < props.currentStep;

const progressWidth = computed(() => {
    const pct = ((props.currentStep - 1) / (steps.length - 1)) * 100;
    return `${Math.min(100, Math.max(0, pct))}%`;
});
</script>

<template>
    <div class="app-card p-4 sm:p-5">
        <div class="mb-4 flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Your payroll journey</p>
            <Link :href="route('dashboard')" class="text-xs font-medium text-brand-600 hover:text-brand-700">
                View guide on home →
            </Link>
        </div>

        <div class="relative hidden sm:block">
            <div class="absolute left-0 right-0 top-5 h-0.5 bg-slate-100" />
            <div
                class="absolute left-0 top-5 h-0.5 bg-brand-500 transition-all duration-500"
                :style="{ width: progressWidth }"
            />
            <ol class="relative flex justify-between">
                <li v-for="step in steps" :key="step.number" class="flex flex-col items-center text-center" style="width: 33%">
                    <Link
                        :href="route(step.route)"
                        :class="[
                            'relative z-10 flex h-10 w-10 items-center justify-center rounded-full border-2 text-sm font-bold transition',
                            isComplete(step)
                                ? 'border-brand-500 bg-brand-500 text-white'
                                : isActive(step)
                                  ? 'border-brand-500 bg-white text-brand-700 shadow-sm'
                                  : 'border-slate-200 bg-white text-slate-400 hover:border-slate-300',
                        ]"
                    >
                        <CheckIcon v-if="isComplete(step)" class="h-5 w-5" />
                        <span v-else>{{ step.number }}</span>
                    </Link>
                    <span
                        :class="[
                            'mt-2 text-sm font-semibold',
                            isActive(step) || isComplete(step) ? 'text-slate-900' : 'text-slate-400',
                        ]"
                    >
                        {{ step.title }}
                    </span>
                    <span class="mt-0.5 hidden text-xs text-slate-400 lg:block">{{ step.description }}</span>
                </li>
            </ol>
        </div>

        <!-- Mobile: compact current step -->
        <div class="sm:hidden">
            <p class="text-sm text-slate-600">
                Step <span class="font-bold text-brand-700">{{ currentStep }}</span> of 3 —
                <span class="font-medium text-slate-900">{{ steps.find((s) => s.number === currentStep)?.title }}</span>
            </p>
            <div class="mt-2 flex gap-1">
                <div
                    v-for="step in steps"
                    :key="step.number"
                    :class="[
                        'h-1.5 flex-1 rounded-full',
                        step.number <= currentStep ? 'bg-brand-500' : 'bg-slate-100',
                    ]"
                />
            </div>
        </div>
    </div>
</template>
