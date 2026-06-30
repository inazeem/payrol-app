<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import EmployeeForm from '@/Components/EmployeeForm.vue';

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
    tax_code: '1257L',
    annual_salary: '',
    employment_type: '',
    start_date: '',
    bank_name: '',
    bank_account_number: '',
    bank_sort_code: '',
    is_active: true,
    pension_opted_out: false,
    pension_contribution_percentage: 3,
});

const submit = () => {
    form.post(route('employees.store'));
};
</script>

<template>
    <Head title="Add employee" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Add employee"
                subtitle="Step 1 — Enter payroll and HMRC details. Fields marked * are required."
            >
                <template #actions>
                    <Link :href="route('employees.index')" class="btn-secondary">Cancel</Link>
                </template>
            </PageHeader>
        </template>

        <div class="mx-auto max-w-3xl space-y-6">
            <WorkflowStepper :current-step="1" />

            <HelpCard title="HMRC-ready checklist" variant="tip">
                Before you run payroll, make sure the <strong>NINO</strong>, <strong>date of birth</strong>, and
                <strong>tax code</strong> are correct — HMRC validates these on every FPS submission.
            </HelpCard>

            <form class="app-card p-6 sm:p-8" @submit.prevent="submit">
                <EmployeeForm :form="form" />

                <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                    <Link :href="route('employees.index')" class="btn-secondary text-center">Cancel</Link>
                    <button type="submit" class="btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Creating…' : 'Create employee' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
