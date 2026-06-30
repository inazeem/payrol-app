<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import PageSection from '@/Components/PageSection.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { formatCurrency, formatDate, getInitials, csrfHeaders } from '@/utils/format';

const props = defineProps({
    employeeId: String,
});

const employee = ref(null);
const loading = ref(true);

const loadEmployee = async () => {
    try {
        loading.value = true;
        const response = await fetch(`/api/employees/${props.employeeId}`, { headers: csrfHeaders() });
        if (response.ok) {
            const data = await response.json();
            employee.value = data.data;
        }
    } catch (error) {
        console.error('Error loading employee:', error);
    } finally {
        loading.value = false;
    }
};

const formatEmploymentType = (type) => {
    const types = { full_time: 'Full time', part_time: 'Part time', contract: 'Contract' };
    return types[type] || type;
};

onMounted(() => {
    loadEmployee();
});
</script>

<template>
    <Head :title="employee ? `${employee.first_name} ${employee.last_name}` : 'Employee'" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="employee ? (employee.full_name || `${employee.first_name} ${employee.last_name}`) : 'Employee details'"
                :subtitle="employee ? `Employee #${employee.employee_number}` : ''"
            >
                <template #actions>
                    <Link
                        v-if="employee"
                        :href="`${route('payrolls.create')}?employee_id=${employee.id}`"
                        class="btn-secondary"
                    >
                        Run payroll
                    </Link>
                    <Link v-if="employee" :href="route('employees.edit', employeeId)" class="btn-primary">
                        Edit
                    </Link>
                    <Link v-else :href="route('employees.index')" class="btn-secondary">Back</Link>
                </template>
            </PageHeader>
        </template>

        <div class="mx-auto max-w-3xl space-y-6">
            <WorkflowStepper :current-step="1" />

            <LoadingSpinner v-if="loading" />

            <template v-else-if="employee">
                <div class="app-card flex items-center gap-4 p-5">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">
                        {{ getInitials(employee.first_name, employee.last_name) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <StatusBadge :status="employee.is_active ? 'active' : 'inactive'" />
                            <span class="text-sm text-slate-500">{{ employee.title }}</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500">{{ employee.email }}</p>
                    </div>
                </div>

                <HelpCard title="Next step" variant="tip">
                    When details are correct, go to <strong>Payrolls</strong> to calculate pay for this employee,
                    then submit FPS to HMRC.
                </HelpCard>

                <PageSection title="Personal details">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Date of birth</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ formatDate(employee.date_of_birth) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">NINO</dt>
                            <dd class="mt-1 font-mono text-sm font-medium text-slate-900">{{ employee.national_insurance_number }}</dd>
                        </div>
                        <div v-if="employee.phone">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Phone</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ employee.phone }}</dd>
                        </div>
                        <div v-if="employee.address" class="sm:col-span-2">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Address</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ employee.address }}<span v-if="employee.postcode">, {{ employee.postcode }}</span>
                            </dd>
                        </div>
                    </dl>
                </PageSection>

                <PageSection title="Employment & tax">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Tax code</dt>
                            <dd class="mt-1 font-mono text-sm font-medium text-slate-900">{{ employee.tax_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Annual salary</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">£{{ formatCurrency(employee.annual_salary) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Employment type</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ formatEmploymentType(employee.employment_type) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Start date</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ formatDate(employee.start_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Pension</dt>
                            <dd class="mt-1 text-sm text-slate-900">
                                {{ employee.pension_opted_out ? 'Opted out' : `${employee.pension_contribution_percentage}% employee contribution` }}
                            </dd>
                        </div>
                    </dl>
                </PageSection>

                <PageSection
                    v-if="employee.bank_name || employee.bank_account_number"
                    title="Bank details"
                >
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div v-if="employee.bank_name">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Bank</dt>
                            <dd class="mt-1 text-sm text-slate-900">{{ employee.bank_name }}</dd>
                        </div>
                        <div v-if="employee.bank_account_number">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Account</dt>
                            <dd class="mt-1 font-mono text-sm text-slate-900">{{ employee.bank_account_number }}</dd>
                        </div>
                        <div v-if="employee.bank_sort_code">
                            <dt class="text-xs font-medium uppercase tracking-wide text-slate-400">Sort code</dt>
                            <dd class="mt-1 font-mono text-sm text-slate-900">{{ employee.bank_sort_code }}</dd>
                        </div>
                    </dl>
                </PageSection>
            </template>

            <div v-else class="app-card">
                <EmptyState title="Employee not found" description="This record may have been removed.">
                    <template #action>
                        <Link :href="route('employees.index')" class="btn-primary">Back to employees</Link>
                    </template>
                </EmptyState>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
