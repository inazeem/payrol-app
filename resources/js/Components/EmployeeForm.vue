<script setup>
import FormField from '@/Components/FormField.vue';

defineProps({
    form: { type: Object, required: true },
    showAdvanced: { type: Boolean, default: false },
});

const formatNino = (event, form) => {
    const value = event.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    form.national_insurance_number = value;
};
</script>

<template>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <FormField label="Title" for-id="title" :error="form.errors.title">
            <select id="title" v-model="form.title" class="app-input">
                <option value="">Select title</option>
                <option value="Mr">Mr</option>
                <option value="Mrs">Mrs</option>
                <option value="Miss">Miss</option>
                <option value="Ms">Ms</option>
                <option value="Dr">Dr</option>
            </select>
        </FormField>

        <FormField
            label="Employee number"
            for-id="employee_number"
            required
            hint="Your internal reference, e.g. EMP001. Shown on payslips."
            :error="form.errors.employee_number"
        >
            <input id="employee_number" v-model="form.employee_number" type="text" required class="app-input" />
        </FormField>

        <FormField label="First name" for-id="first_name" required :error="form.errors.first_name">
            <input id="first_name" v-model="form.first_name" type="text" required class="app-input" />
        </FormField>

        <FormField label="Last name" for-id="last_name" required :error="form.errors.last_name">
            <input id="last_name" v-model="form.last_name" type="text" required class="app-input" />
        </FormField>

        <FormField label="Email" for-id="email" required :error="form.errors.email">
            <input id="email" v-model="form.email" type="email" required class="app-input" />
        </FormField>

        <FormField label="Phone" for-id="phone" hint="Optional contact number." :error="form.errors.phone">
            <input id="phone" v-model="form.phone" type="tel" class="app-input" />
        </FormField>

        <FormField
            label="Date of birth"
            for-id="date_of_birth"
            required
            hint="Required for HMRC FPS submissions — must match employee records."
            :error="form.errors.date_of_birth"
        >
            <input id="date_of_birth" v-model="form.date_of_birth" type="date" required class="app-input" />
        </FormField>

        <FormField
            label="National Insurance number"
            for-id="national_insurance_number"
            required
            hint="UK format: 2 letters, 6 digits, suffix A–D (e.g. AB123456C). HMRC rejects invalid NINOs on RTI submit."
            :error="form.errors.national_insurance_number"
        >
            <input
                id="national_insurance_number"
                :value="form.national_insurance_number"
                type="text"
                required
                maxlength="9"
                placeholder="AB123456C"
                class="app-input uppercase"
                @input="formatNino($event, form)"
            />
        </FormField>

        <FormField
            label="Tax code"
            for-id="tax_code"
            required
            hint="Standard code is 1257L (2024/25 personal allowance). Use HMRC notice if different."
            :error="form.errors.tax_code"
        >
            <input id="tax_code" v-model="form.tax_code" type="text" required class="app-input uppercase" />
        </FormField>

        <FormField
            label="Annual salary"
            for-id="annual_salary"
            required
            hint="Gross annual pay before tax and NI. Used to calculate monthly payroll."
            :error="form.errors.annual_salary"
        >
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">£</span>
                <input
                    id="annual_salary"
                    v-model="form.annual_salary"
                    type="number"
                    step="0.01"
                    min="0"
                    required
                    class="app-input pl-7"
                />
            </div>
        </FormField>

        <FormField label="Employment type" for-id="employment_type" required :error="form.errors.employment_type">
            <select id="employment_type" v-model="form.employment_type" required class="app-input">
                <option value="">Select type</option>
                <option value="full_time">Full time</option>
                <option value="part_time">Part time</option>
                <option value="contract">Contract</option>
            </select>
        </FormField>

        <FormField
            label="Start date"
            for-id="start_date"
            required
            hint="First day of employment."
            :error="form.errors.start_date"
        >
            <input id="start_date" v-model="form.start_date" type="date" required class="app-input" />
        </FormField>

        <template v-if="showAdvanced">
            <FormField label="End date" for-id="end_date" hint="Leave blank if still employed." :error="form.errors.end_date">
                <input id="end_date" v-model="form.end_date" type="date" class="app-input" />
            </FormField>

            <FormField label="Status" hint="Inactive employees are excluded from bulk payroll.">
                <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                    <input
                        v-model="form.is_active"
                        type="checkbox"
                        class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                    />
                    <span class="text-sm text-slate-700">Employee is active</span>
                </label>
            </FormField>
        </template>
    </div>

    <FormSection title="Address" description="Optional but useful for payslips and records.">
        <FormField label="Address" for-id="address" col-span="sm:col-span-2" :error="form.errors.address">
            <textarea id="address" v-model="form.address" rows="3" class="app-input" />
        </FormField>

        <FormField
            label="Postcode"
            for-id="postcode"
            hint="UK format, e.g. SW1A 1AA"
            :error="form.errors.postcode"
        >
            <input id="postcode" v-model="form.postcode" type="text" class="app-input uppercase" />
        </FormField>
    </FormSection>

    <FormSection title="Bank details" description="For payslip and BACS payment reference.">
        <FormField label="Bank name" for-id="bank_name" :error="form.errors.bank_name">
            <input id="bank_name" v-model="form.bank_name" type="text" class="app-input" />
        </FormField>

        <FormField
            label="Account number"
            for-id="bank_account_number"
            hint="8 digits for most UK accounts."
            :error="form.errors.bank_account_number"
        >
            <input id="bank_account_number" v-model="form.bank_account_number" type="text" maxlength="8" class="app-input" />
        </FormField>

        <FormField
            label="Sort code"
            for-id="bank_sort_code"
            hint="6 digits, e.g. 12-34-56"
            :error="form.errors.bank_sort_code"
        >
            <input id="bank_sort_code" v-model="form.bank_sort_code" type="text" placeholder="12-34-56" class="app-input" />
        </FormField>
    </FormSection>

    <FormSection v-if="showAdvanced" title="Pension" description="Auto-enrolment settings.">
        <FormField label="Pension opt-out">
            <label class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                <input
                    v-model="form.pension_opted_out"
                    type="checkbox"
                    class="rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                />
                <span class="text-sm text-slate-700">Opted out of workplace pension</span>
            </label>
        </FormField>

        <FormField
            v-if="!form.pension_opted_out"
            label="Employee contribution %"
            for-id="pension_contribution_percentage"
            hint="Minimum 3% under auto-enrolment (employer pays separately)."
            :error="form.errors.pension_contribution_percentage"
        >
            <input
                id="pension_contribution_percentage"
                v-model="form.pension_contribution_percentage"
                type="number"
                step="0.1"
                min="0"
                max="100"
                class="app-input"
            />
        </FormField>
    </FormSection>
</template>
