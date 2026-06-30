<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import WorkflowStepper from '@/Components/WorkflowStepper.vue';
import HelpCard from '@/Components/HelpCard.vue';
import FormField from '@/Components/FormField.vue';
import StatCard from '@/Components/StatCard.vue';
import { formatCurrency, csrfHeaders } from '@/utils/format';
import { CurrencyPoundIcon } from '@heroicons/vue/24/outline';

const processingMode = ref('individual');
const employees = ref([]);
const preview = ref(null);
const calculating = ref(false);
const processing = ref(false);

const form = ref({
    pay_period: new Date().toISOString().slice(0, 7),
    pay_date: new Date().toISOString().split('T')[0],
    employee_id: '',
});

const activeCount = computed(() => employees.value.filter((e) => e.is_active).length);

const canPreview = computed(() => {
    if (processingMode.value === 'individual') {
        return form.value.pay_period && form.value.pay_date && form.value.employee_id;
    }
    return form.value.pay_period && form.value.pay_date;
});

const canProcess = computed(() => canPreview.value && (preview.value || processingMode.value === 'bulk'));

const loadEmployees = async () => {
    try {
        const response = await fetch('/api/employees', { headers: csrfHeaders() });
        if (response.ok) {
            const data = await response.json();
            employees.value = data.data || [];
        }
    } catch (error) {
        console.error('Error loading employees:', error);
    }
};

const calculatePreview = async () => {
    if (!canPreview.value || processingMode.value !== 'individual') return;

    try {
        calculating.value = true;
        preview.value = null;

        const response = await fetch('/api/payrolls/calculate', {
            method: 'POST',
            headers: { ...csrfHeaders(), 'Content-Type': 'application/json' },
            body: JSON.stringify({
                employee_id: form.value.employee_id,
                pay_period: form.value.pay_period,
                pay_date: form.value.pay_date,
            }),
        });

        if (response.ok) {
            const data = await response.json();
            preview.value = {
                ...data.payroll,
                employee: employees.value.find((e) => e.id == form.value.employee_id),
                total_deductions:
                    parseFloat(data.payroll.income_tax || 0) +
                    parseFloat(data.payroll.employee_ni || 0) +
                    parseFloat(data.payroll.employee_pension || 0) +
                    parseFloat(data.payroll.student_loan || 0) +
                    parseFloat(data.payroll.other_deductions || 0),
            };
        } else {
            const error = await response.json();
            alert(`Error: ${error.message}`);
        }
    } catch (error) {
        console.error('Error calculating preview:', error);
        alert('Error calculating payroll preview');
    } finally {
        calculating.value = false;
    }
};

const processPayroll = async () => {
    if (!canProcess.value) return;

    try {
        processing.value = true;
        const url = processingMode.value === 'individual' ? '/api/payrolls' : '/api/payrolls/bulk-calculate';
        const body =
            processingMode.value === 'individual'
                ? {
                      employee_id: form.value.employee_id,
                      pay_period: form.value.pay_period,
                      pay_date: form.value.pay_date,
                  }
                : { pay_period: form.value.pay_period, pay_date: form.value.pay_date };

        const response = await fetch(url, {
            method: 'POST',
            headers: { ...csrfHeaders(), 'Content-Type': 'application/json' },
            body: JSON.stringify(body),
        });

        if (response.ok) {
            const data = await response.json();
            const msg =
                processingMode.value === 'individual'
                    ? 'Payroll processed successfully!'
                    : `Bulk payroll completed. ${data.results?.length || 0} employees processed.`;
            alert(msg);
            router.visit(route('payrolls.index'));
        } else {
            const error = await response.json();
            alert(`Error: ${error.message}`);
        }
    } catch (error) {
        console.error('Error processing payroll:', error);
        alert('Error processing payroll');
    } finally {
        processing.value = false;
    }
};

onMounted(() => {
    loadEmployees();
    const params = new URLSearchParams(window.location.search);
    if (params.get('employee_id')) {
        form.value.employee_id = params.get('employee_id');
    }
});
</script>

<template>
    <Head title="Process payroll" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader
                title="Process payroll"
                subtitle="Step 2 — Choose the pay period, preview calculations, then confirm."
            >
                <template #actions>
                    <Link :href="route('payrolls.index')" class="btn-secondary">Back</Link>
                </template>
            </PageHeader>
        </template>

        <div class="mx-auto max-w-3xl space-y-6">
            <WorkflowStepper :current-step="2" />

            <HelpCard title="After processing" variant="tip">
                Download the payslip from the payroll list, then go to <strong>HMRC</strong> to submit your FPS
                for the same pay period.
            </HelpCard>

            <!-- Mode selection -->
            <div class="app-card p-5">
                <p class="mb-3 text-sm font-semibold text-slate-900">Processing mode</p>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <button
                        type="button"
                        :class="[
                            'rounded-xl border-2 p-4 text-left transition',
                            processingMode === 'individual'
                                ? 'border-brand-500 bg-brand-50'
                                : 'border-slate-200 hover:border-slate-300',
                        ]"
                        @click="processingMode = 'individual'"
                    >
                        <p class="font-semibold text-slate-900">One employee</p>
                        <p class="mt-1 text-sm text-slate-500">Calculate pay for a single person</p>
                    </button>
                    <button
                        type="button"
                        :class="[
                            'rounded-xl border-2 p-4 text-left transition',
                            processingMode === 'bulk'
                                ? 'border-brand-500 bg-brand-50'
                                : 'border-slate-200 hover:border-slate-300',
                        ]"
                        @click="processingMode = 'bulk'"
                    >
                        <p class="font-semibold text-slate-900">All active staff</p>
                        <p class="mt-1 text-sm text-slate-500">{{ activeCount }} employees — skips existing runs</p>
                    </button>
                </div>
            </div>

            <form class="app-card p-6 sm:p-8" @submit.prevent="processPayroll">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <FormField
                        label="Pay period"
                        for-id="pay_period"
                        required
                        hint="The tax month you're paying for (YYYY-MM)."
                    >
                        <input id="pay_period" v-model="form.pay_period" type="month" required class="app-input" />
                    </FormField>

                    <FormField
                        label="Pay date"
                        for-id="pay_date"
                        required
                        hint="The date salary is paid — appears on payslip and FPS."
                    >
                        <input id="pay_date" v-model="form.pay_date" type="date" required class="app-input" />
                    </FormField>

                    <FormField
                        v-if="processingMode === 'individual'"
                        label="Employee"
                        for-id="employee_id"
                        required
                        hint="Only active employees with valid NINO and tax details."
                        col-span="sm:col-span-2"
                    >
                        <select id="employee_id" v-model="form.employee_id" required class="app-input">
                            <option value="">Choose an employee…</option>
                            <option v-for="employee in employees" :key="employee.id" :value="employee.id">
                                {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                ({{ employee.employee_number }})
                            </option>
                        </select>
                    </FormField>
                </div>

                <HelpCard v-if="processingMode === 'bulk'" class="mt-5" title="Bulk processing" variant="info" :dismissible="false">
                    Processes all {{ activeCount }} active employees for the selected period.
                    Anyone already paid for this month is skipped automatically.
                </HelpCard>

                <!-- Preview -->
                <div v-if="preview" class="mt-8 border-t border-slate-100 pt-6">
                    <h3 class="mb-4 font-semibold text-slate-900">Preview — {{ preview.employee?.full_name }}</h3>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <StatCard label="Gross pay" :value="`£${formatCurrency(preview.gross_pay)}`" :icon="CurrencyPoundIcon" accent="brand" />
                        <StatCard label="Deductions" :value="`£${formatCurrency(preview.total_deductions)}`" accent="rose" />
                        <StatCard label="Net pay" :value="`£${formatCurrency(preview.net_pay)}`" accent="emerald" />
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                        <div><dt class="text-slate-500">Income tax</dt><dd class="font-medium">£{{ formatCurrency(preview.income_tax) }}</dd></div>
                        <div><dt class="text-slate-500">Employee NI</dt><dd class="font-medium">£{{ formatCurrency(preview.employee_ni) }}</dd></div>
                        <div><dt class="text-slate-500">Pension</dt><dd class="font-medium">£{{ formatCurrency(preview.employee_pension) }}</dd></div>
                        <div><dt class="text-slate-500">Student loan</dt><dd class="font-medium">£{{ formatCurrency(preview.student_loan) }}</dd></div>
                    </dl>
                </div>

                <div class="mt-8 flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <button
                        v-if="processingMode === 'individual'"
                        type="button"
                        class="btn-secondary"
                        :disabled="!canPreview || calculating"
                        @click="calculatePreview"
                    >
                        {{ calculating ? 'Calculating…' : 'Preview calculation' }}
                    </button>
                    <div v-else />

                    <div class="flex flex-col-reverse gap-3 sm:flex-row">
                        <Link :href="route('payrolls.index')" class="btn-secondary text-center">Cancel</Link>
                        <button type="submit" class="btn-primary" :disabled="!canProcess || processing">
                            {{ processing ? 'Processing…' : 'Process payroll' }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
