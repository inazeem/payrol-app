<script setup>
import { ref, onMounted } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import EmployeeForm from '@/Components/EmployeeForm.vue';
import LoadingSpinner from '@/Components/LoadingSpinner.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { csrfHeaders } from '@/utils/format';

const props = defineProps({
    employeeId: String,
});

const employee = ref(null);
const loading = ref(true);

const form = useForm({
    title: '',
    employee_number: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    address: '',
    postcode: '',
    date_of_birth: '',
    national_insurance_number: '',
    tax_code: '',
    annual_salary: '',
    employment_type: '',
    start_date: '',
    end_date: '',
    bank_name: '',
    bank_account_number: '',
    bank_sort_code: '',
    is_active: true,
    pension_opted_out: false,
    pension_contribution_percentage: 3,
});

const loadEmployee = async () => {
    try {
        loading.value = true;
        const response = await fetch(`/api/employees/${props.employeeId}`, { headers: csrfHeaders() });

        if (response.ok) {
            const data = await response.json();
            employee.value = data.data;
            Object.keys(form.data()).forEach((key) => {
                if (employee.value[key] !== undefined) {
                    form[key] = employee.value[key];
                }
            });
        }
    } catch (error) {
        console.error('Error loading employee:', error);
    } finally {
        loading.value = false;
    }
};

const submit = () => {
    form.put(route('employees.update', props.employeeId));
};

onMounted(() => {
    loadEmployee();
});
</script>

<template>
    <Head title="Edit employee" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                :title="employee ? `Edit ${employee.first_name} ${employee.last_name}` : 'Edit employee'"
                subtitle="Update details — changes apply to the next payroll run and HMRC submission."
            >
                <template #actions>
                    <Link :href="route('employees.index')" class="btn-secondary">Back</Link>
                </template>
            </PageHeader>
        </template>

        <div class="mx-auto max-w-3xl space-y-6">
            <WorkflowStepper :current-step="1" />

            <HelpCard v-if="employee?.national_insurance_number" title="NINO on file" variant="info">
                Current NINO: <code class="rounded bg-white/60 px-1">{{ employee.national_insurance_number }}</code>.
                If you change it, ensure the new number is valid or HMRC will reject your FPS.
            </HelpCard>

            <div v-if="loading" class="app-card">
                <LoadingSpinner message="Loading employee…" />
            </div>

            <form v-else-if="employee" class="app-card p-6 sm:p-8" @submit.prevent="submit">
                <EmployeeForm :form="form" show-advanced />

                <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="route('employees.show', employeeId)" class="btn-secondary text-center">Cancel</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Saving…' : 'Save changes' }}
                    </button>
                </div>
            </form>

            <div v-else class="app-card">
                <EmptyState title="Employee not found" description="This record may have been removed." />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
