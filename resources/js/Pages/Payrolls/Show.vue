<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import PageSection from '@/Components/PageSection.vue';
import StatCard from '@/Components/StatCard.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatCurrency, formatDate, getInitials, csrfHeaders } from '@/utils/format';
import { CurrencyPoundIcon, ArrowRightIcon } from '@heroicons/vue/24/outline';

const props = defineProps({
    payrollId: { type: [String, Number], required: true },
});

const payroll = ref(null);
const loading = ref(true);

const totalDeductions = computed(() => {
    if (!payroll.value) return 0;
    return (
        parseFloat(payroll.value.income_tax || 0) +
        parseFloat(payroll.value.employee_ni || 0) +
        parseFloat(payroll.value.employee_pension || 0) +
        parseFloat(payroll.value.student_loan || 0) +
        parseFloat(payroll.value.other_deductions || 0)
    );
});

const totalEmployerCost = computed(() => {
    if (!payroll.value) return 0;
    return (
        parseFloat(payroll.value.gross_pay || 0) +
        parseFloat(payroll.value.employer_ni || 0) +
        parseFloat(payroll.value.employer_pension || 0)
    );
});

const statusKey = computed(() => {
    if (!payroll.value) return 'pending';
    if (payroll.value.is_submitted_to_hmrc) return 'submitted';
    if (payroll.value.is_processed) return 'processed';
    return 'pending';
});

const formatPayPeriod = (period) => {
    if (!period) return '';
    const [year, month] = period.split('-');
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return `${months[parseInt(month) - 1]} ${year}`;
};

const loadPayroll = async () => {
    try {
        loading.value = true;
        const response = await fetch(`/api/payrolls/${props.payrollId}`, { headers: csrfHeaders() });
        if (response.ok) {
            const data = await response.json();
            payroll.value = data.payroll;
        }
    } catch (error) {
        console.error('Error loading payroll:', error);
    } finally {
        loading.value = false;
    }
};

const downloadPayslip = async () => {
    try {
        const response = await fetch(`/api/payrolls/${props.payrollId}/payslip`, {
            headers: csrfHeaders(),
        });
        if (response.ok) {
            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `payslip-${props.payrollId}.pdf`;
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        } else {
            alert('Error downloading payslip');
        }
    } catch (error) {
        console.error('Error downloading payslip:', error);
        alert('Error downloading payslip');
    }
};

onMounted(() => {
    loadPayroll();
});
</script>

<template>
    <Head title="Payroll details" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="payroll ? `Payroll — ${formatPayPeriod(payroll.pay_period)}` : 'Payroll details'"
                :subtitle="payroll?.employee?.full_name || ''"
            >
                <template #actions>
                    <button v-if="payroll" type="button" class="btn-secondary" @click="downloadPayslip">
                        Download payslip
                    </button>
                    <Link :href="route('payrolls.index')" class="btn-secondary">Back</Link>
                </template>
            </PageHeader>
        </template>

        <div class="mx-auto max-w-4xl space-y-6">
            <WorkflowStepper :current-step="2" />

            <LoadingSpinner v-if="loading" message="Loading payroll…" />

            <template v-else-if="payroll">
                <HelpCard
                    v-if="!payroll.is_submitted_to_hmrc"
                    title="Ready for HMRC?"
                    variant="tip"
                >
                    This payroll has been calculated. Go to <strong>HMRC</strong> (step 3) to submit your FPS for
                    <strong>{{ formatPayPeriod(payroll.pay_period) }}</strong>, then poll until accepted.
                    <Link :href="route('hmrc.index')" class="mt-2 inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:text-brand-800">
                        Submit to HMRC
                        <ArrowRightIcon class="h-4 w-4" />
                    </Link>
                </HelpCard>

                <HelpCard v-else title="Submitted to HMRC" variant="success" :dismissible="false">
                    This pay run has been included in an RTI submission. Check the HMRC page for acceptance status.
                </HelpCard>

                <!-- Employee header -->
                <div class="app-card flex flex-wrap items-center gap-4 p-5">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">
                        {{ getInitials(payroll.employee?.first_name, payroll.employee?.last_name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-900">
                            {{ payroll.employee?.full_name || `${payroll.employee?.first_name} ${payroll.employee?.last_name}` }}
                        </p>
                        <p class="text-sm text-slate-500">{{ payroll.employee?.employee_number }} · {{ payroll.employee?.email }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-sm">
                        <StatusBadge :status="statusKey" />
                        <span class="text-slate-500">Paid {{ formatDate(payroll.pay_date) }}</span>
                    </div>
                </div>

                <!-- Summary stats -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <StatCard label="Gross pay" :value="`£${formatCurrency(payroll.gross_pay)}`" :icon="CurrencyPoundIcon" accent="brand" />
                    <StatCard label="Total deductions" :value="`£${formatCurrency(totalDeductions)}`" accent="rose" />
                    <StatCard label="Net pay" :value="`£${formatCurrency(payroll.net_pay)}`" accent="emerald" />
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <PageSection title="Earnings">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Basic pay</dt><dd class="font-medium">£{{ formatCurrency(payroll.basic_pay) }}</dd></div>
                            <div v-if="payroll.overtime_pay > 0" class="flex justify-between"><dt class="text-slate-500">Overtime</dt><dd class="font-medium">£{{ formatCurrency(payroll.overtime_pay) }}</dd></div>
                            <div v-if="payroll.bonus > 0" class="flex justify-between"><dt class="text-slate-500">Bonus</dt><dd class="font-medium">£{{ formatCurrency(payroll.bonus) }}</dd></div>
                            <div v-if="payroll.allowances > 0" class="flex justify-between"><dt class="text-slate-500">Allowances</dt><dd class="font-medium">£{{ formatCurrency(payroll.allowances) }}</dd></div>
                            <div class="flex justify-between border-t border-slate-100 pt-3 font-semibold">
                                <dt>Total gross</dt><dd>£{{ formatCurrency(payroll.gross_pay) }}</dd>
                            </div>
                        </dl>
                    </PageSection>

                    <PageSection title="Deductions">
                        <dl class="space-y-3 text-sm">
                            <div class="flex justify-between"><dt class="text-slate-500">Income tax</dt><dd class="font-medium">£{{ formatCurrency(payroll.income_tax) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Employee NI</dt><dd class="font-medium">£{{ formatCurrency(payroll.employee_ni) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-slate-500">Pension</dt><dd class="font-medium">£{{ formatCurrency(payroll.employee_pension) }}</dd></div>
                            <div v-if="payroll.student_loan > 0" class="flex justify-between"><dt class="text-slate-500">Student loan</dt><dd class="font-medium">£{{ formatCurrency(payroll.student_loan) }}</dd></div>
                            <div v-if="payroll.other_deductions > 0" class="flex justify-between"><dt class="text-slate-500">Other</dt><dd class="font-medium">£{{ formatCurrency(payroll.other_deductions) }}</dd></div>
                            <div class="flex justify-between border-t border-slate-100 pt-3 font-semibold">
                                <dt>Total deductions</dt><dd>£{{ formatCurrency(totalDeductions) }}</dd>
                            </div>
                        </dl>
                    </PageSection>
                </div>

                <PageSection title="Tax & YTD figures">
                    <dl class="grid grid-cols-2 gap-4 text-sm lg:grid-cols-4">
                        <div><dt class="text-slate-500">Tax code used</dt><dd class="mt-1 font-mono font-medium">{{ payroll.tax_code_used }}</dd></div>
                        <div><dt class="text-slate-500">Tax-free allowance</dt><dd class="mt-1 font-medium">£{{ formatCurrency(payroll.tax_free_allowance) }}</dd></div>
                        <div><dt class="text-slate-500">Taxable pay YTD</dt><dd class="mt-1 font-medium">£{{ formatCurrency(payroll.taxable_pay_to_date) }}</dd></div>
                        <div><dt class="text-slate-500">Tax paid YTD</dt><dd class="mt-1 font-medium">£{{ formatCurrency(payroll.tax_paid_to_date) }}</dd></div>
                    </dl>
                </PageSection>

                <PageSection title="Employer costs" subtitle="NI and pension contributions you pay as employer">
                    <dl class="grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                        <div><dt class="text-slate-500">Employer NI</dt><dd class="mt-1 text-lg font-semibold">£{{ formatCurrency(payroll.employer_ni) }}</dd></div>
                        <div><dt class="text-slate-500">Employer pension</dt><dd class="mt-1 text-lg font-semibold">£{{ formatCurrency(payroll.employer_pension) }}</dd></div>
                        <div><dt class="text-slate-500">Total cost</dt><dd class="mt-1 text-lg font-bold text-slate-900">£{{ formatCurrency(totalEmployerCost) }}</dd></div>
                    </dl>
                </PageSection>
            </template>

            <div v-else class="app-card">
                <EmptyState title="Payroll not found" description="This record may have been deleted.">
                    <template #action>
                        <Link :href="route('payrolls.index')" class="btn-primary">Back to payrolls</Link>
                    </template>
                </EmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
