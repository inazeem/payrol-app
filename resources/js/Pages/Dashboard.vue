<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import StatCard from '@/Components/StatCard.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import { formatCurrency, formatDate, csrfHeaders } from '@/utils/format';
import {
    UsersIcon,
    CurrencyPoundIcon,
    DocumentTextIcon,
    ExclamationTriangleIcon,
    CheckIcon,
    ArrowRightIcon,
    SparklesIcon,
} from '@heroicons/vue/24/outline';

const stats = ref({});
const recentActivity = ref([]);
const loading = ref(true);

const loadDashboardData = async () => {
    try {
        loading.value = true;
        const headers = csrfHeaders();

        const [statsResponse, activityResponse] = await Promise.all([
            fetch('/api/dashboard/stats', { headers }),
            fetch('/api/payrolls?limit=10', { headers }),
        ]);

        if (statsResponse.ok) {
            const statsData = await statsResponse.json();
            stats.value = statsData.data || {};
        }

        if (activityResponse.ok) {
            const activityData = await activityResponse.json();
            recentActivity.value = activityData.data?.slice(0, 8) || [];
        }
    } catch (error) {
        console.error('Error loading dashboard data:', error);
    } finally {
        loading.value = false;
    }
};

const workflowCards = [
    {
        step: 1,
        title: 'Set up employees',
        description: 'Add staff with NINO, tax code, and salary. HMRC needs valid National Insurance numbers.',
        route: 'employees.create',
        cta: 'Add employee',
        icon: UsersIcon,
        color: 'brand',
    },
    {
        step: 2,
        title: 'Process payroll',
        description: 'Calculate gross pay, tax, NI and generate payslips for the pay period.',
        route: 'payrolls.create',
        cta: 'Run payroll',
        icon: CurrencyPoundIcon,
        color: 'emerald',
    },
    {
        step: 3,
        title: 'Submit to HMRC',
        description: 'Send FPS after each pay run. Submit EPS when required. Poll for acceptance.',
        route: 'hmrc.index',
        cta: 'Go to HMRC',
        icon: DocumentTextIcon,
        color: 'sky',
    },
];

onMounted(() => {
    loadDashboardData();
});
</script>

<template>
    <Head title="Home" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Welcome back"
                :subtitle="`Here's your payroll at a glance — follow the 3 steps below to run pay and report to HMRC.`"
            />
        </template>

        <div class="space-y-8">
            <WorkflowStepper :current-step="1" />

            <HelpCard title="New here? Start with step 1" variant="tip">
                <p>
                    Add at least one employee with a valid UK NINO (e.g. <code class="rounded bg-white/60 px-1">AB123456C</code>),
                    then process payroll for the month, then submit your FPS to HMRC and poll until accepted.
                </p>
            </HelpCard>

            <!-- Stats -->
            <div v-if="loading" class="app-card">
                <LoadingSpinner message="Loading your dashboard..." />
            </div>
            <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <StatCard
                    label="Employees"
                    :value="stats.total_employees ?? '—'"
                    :icon="UsersIcon"
                    accent="brand"
                />
                <StatCard
                    label="This month's payroll"
                    :value="stats.monthly_payroll ? `£${formatCurrency(stats.monthly_payroll)}` : '—'"
                    :icon="CurrencyPoundIcon"
                    accent="emerald"
                />
                <StatCard
                    label="Pending HMRC"
                    :value="stats.pending_submissions ?? '—'"
                    :icon="DocumentTextIcon"
                    accent="amber"
                />
                <StatCard
                    label="Failed submissions"
                    :value="stats.failed_submissions ?? '0'"
                    :icon="ExclamationTriangleIcon"
                    accent="rose"
                />
            </div>

            <!-- Workflow cards -->
            <div>
                <h2 class="mb-4 flex items-center gap-2 text-lg font-bold text-slate-900">
                    <SparklesIcon class="h-5 w-5 text-brand-600" />
                    Get started
                </h2>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <Link
                        v-for="card in workflowCards"
                        :key="card.step"
                        :href="route(card.route)"
                        class="group app-card flex flex-col p-5 transition hover:border-brand-200 hover:shadow-card-hover"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-100 text-sm font-bold text-brand-700">
                                {{ card.step }}
                            </span>
                            <component :is="card.icon" class="h-5 w-5 text-slate-400" />
                        </div>
                        <h3 class="mt-4 font-semibold text-slate-900 group-hover:text-brand-700">
                            {{ card.title }}
                        </h3>
                        <p class="mt-1 flex-1 text-sm leading-relaxed text-slate-500">
                            {{ card.description }}
                        </p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-brand-600">
                            {{ card.cta }}
                            <ArrowRightIcon class="h-4 w-4 transition group-hover:translate-x-0.5" />
                        </span>
                    </Link>
                </div>
            </div>

            <!-- Recent activity -->
            <div class="app-card">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h2 class="font-semibold text-slate-900">Recent payroll activity</h2>
                    <p class="text-sm text-slate-500">Latest processed pay runs</p>
                </div>
                <div class="p-5">
                    <LoadingSpinner v-if="loading" size="sm" />
                    <div v-else-if="recentActivity.length === 0" class="py-8 text-center">
                        <p class="text-sm text-slate-500">No payroll runs yet.</p>
                        <Link :href="route('payrolls.create')" class="btn-primary mt-4">
                            Process your first payroll
                        </Link>
                    </div>
                    <ul v-else class="divide-y divide-slate-100">
                        <li
                            v-for="activity in recentActivity"
                            :key="activity.id"
                            class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100">
                                    <CheckIcon class="h-4 w-4 text-emerald-600" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">
                                        {{ activity.employee?.full_name || 'Employee' }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Net pay £{{ formatCurrency(activity.net_pay) }}
                                    </p>
                                </div>
                            </div>
                            <time class="shrink-0 text-xs text-slate-400">{{ formatDate(activity.pay_date) }}</time>
                        </li>
                    </ul>
                    <div v-if="recentActivity.length > 0" class="mt-4 border-t border-slate-100 pt-4 text-center">
                        <Link :href="route('payrolls.index')" class="text-sm font-medium text-brand-600 hover:text-brand-700">
                            View all payrolls →
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
