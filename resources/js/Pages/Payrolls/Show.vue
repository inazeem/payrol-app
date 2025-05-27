<template>
    <Head title="Payroll Details" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Payroll Details
                </h2>
                <div class="flex space-x-3">
                    <button 
                        @click="downloadPayslip"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                    >
                        Download Payslip
                    </button>
                    <Link :href="route('payrolls.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Back to Payrolls
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <div v-if="loading" class="text-center py-8">
                    <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                    <p class="mt-2 text-sm text-gray-500">Loading payroll details...</p>
                </div>

                <div v-else-if="payroll" class="space-y-6">
                    <!-- Employee & Period Info -->
                    <div class="bg-white shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Employee Information</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="flex items-center">
                                    <div class="h-16 w-16 flex-shrink-0">
                                        <div class="h-16 w-16 rounded-full bg-indigo-500 flex items-center justify-center">
                                            <span class="text-lg font-medium text-white">
                                                {{ getInitials(payroll.employee?.first_name, payroll.employee?.last_name) }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <h4 class="text-lg font-medium text-gray-900">
                                            {{ payroll.employee?.full_name || `${payroll.employee?.first_name} ${payroll.employee?.last_name}` }}
                                        </h4>
                                        <p class="text-sm text-gray-500">{{ payroll.employee?.employee_number }}</p>
                                        <p class="text-sm text-gray-500">{{ payroll.employee?.email }}</p>
                                    </div>
                                </div>
                                <div class="space-y-3">
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Pay Period</dt>
                                        <dd class="text-sm text-gray-900">{{ formatPayPeriod(payroll.pay_period) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Pay Date</dt>
                                        <dd class="text-sm text-gray-900">{{ formatDate(payroll.pay_date) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                                        <dd>
                                            <span :class="[
                                                'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                                getStatusClass(payroll)
                                            ]">
                                                {{ getStatusText(payroll) }}
                                            </span>
                                        </dd>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pay Summary -->
                    <div class="bg-white shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Pay Summary</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div class="text-center p-4 bg-blue-50 rounded-lg">
                                    <dt class="text-sm font-medium text-blue-600">Gross Pay</dt>
                                    <dd class="text-2xl font-bold text-blue-900">£{{ formatCurrency(payroll.gross_pay) }}</dd>
                                </div>
                                <div class="text-center p-4 bg-red-50 rounded-lg">
                                    <dt class="text-sm font-medium text-red-600">Total Deductions</dt>
                                    <dd class="text-2xl font-bold text-red-900">£{{ formatCurrency(totalDeductions) }}</dd>
                                </div>
                                <div class="text-center p-4 bg-green-50 rounded-lg">
                                    <dt class="text-sm font-medium text-green-600">Net Pay</dt>
                                    <dd class="text-2xl font-bold text-green-900">£{{ formatCurrency(payroll.net_pay) }}</dd>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Detailed Breakdown -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Earnings -->
                        <div class="bg-white shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b border-gray-200">
                                <h3 class="text-lg font-medium text-gray-900">Earnings</h3>
                            </div>
                            <div class="p-6">
                                <dl class="space-y-3">
                                    <div class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Basic Pay</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.basic_pay) }}</dd>
                                    </div>
                                    <div v-if="payroll.overtime_pay > 0" class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Overtime Pay</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.overtime_pay) }}</dd>
                                    </div>
                                    <div v-if="payroll.bonus > 0" class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Bonus</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.bonus) }}</dd>
                                    </div>
                                    <div v-if="payroll.allowances > 0" class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Allowances</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.allowances) }}</dd>
                                    </div>
                                    <div class="border-t pt-3">
                                        <div class="flex justify-between">
                                            <dt class="text-sm font-medium text-gray-900">Total Gross Pay</dt>
                                            <dd class="text-sm font-bold text-gray-900">£{{ formatCurrency(payroll.gross_pay) }}</dd>
                                        </div>
                                    </div>
                                </dl>
                            </div>
                        </div>

                        <!-- Deductions -->
                        <div class="bg-white shadow-sm sm:rounded-lg">
                            <div class="px-6 py-4 border-b border-gray-200">
                                <h3 class="text-lg font-medium text-gray-900">Deductions</h3>
                            </div>
                            <div class="p-6">
                                <dl class="space-y-3">
                                    <div class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Income Tax</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.income_tax) }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Employee NI</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.employee_ni) }}</dd>
                                    </div>
                                    <div class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Employee Pension</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.employee_pension) }}</dd>
                                    </div>
                                    <div v-if="payroll.student_loan > 0" class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Student Loan</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.student_loan) }}</dd>
                                    </div>
                                    <div v-if="payroll.other_deductions > 0" class="flex justify-between">
                                        <dt class="text-sm text-gray-500">Other Deductions</dt>
                                        <dd class="text-sm font-medium text-gray-900">£{{ formatCurrency(payroll.other_deductions) }}</dd>
                                    </div>
                                    <div class="border-t pt-3">
                                        <div class="flex justify-between">
                                            <dt class="text-sm font-medium text-gray-900">Total Deductions</dt>
                                            <dd class="text-sm font-bold text-gray-900">£{{ formatCurrency(totalDeductions) }}</dd>
                                        </div>
                                    </div>
                                </dl>
                            </div>
                        </div>
                    </div>

                    <!-- Tax Information -->
                    <div class="bg-white shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Tax Information</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Tax Code</dt>
                                    <dd class="text-sm text-gray-900">{{ payroll.tax_code_used }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Tax Free Allowance</dt>
                                    <dd class="text-sm text-gray-900">£{{ formatCurrency(payroll.tax_free_allowance) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Taxable Pay YTD</dt>
                                    <dd class="text-sm text-gray-900">£{{ formatCurrency(payroll.taxable_pay_to_date) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Tax Paid YTD</dt>
                                    <dd class="text-sm text-gray-900">£{{ formatCurrency(payroll.tax_paid_to_date) }}</dd>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Employer Costs -->
                    <div class="bg-white shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Employer Costs</h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Employer NI</dt>
                                    <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(payroll.employer_ni) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Employer Pension</dt>
                                    <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(payroll.employer_pension) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-gray-500">Total Employer Cost</dt>
                                    <dd class="text-lg font-bold text-gray-900">£{{ formatCurrency(totalEmployerCost) }}</dd>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Calculation Details -->
                    <div v-if="payroll.calculation_details" class="bg-white shadow-sm sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-medium text-gray-900">Calculation Details</h3>
                        </div>
                        <div class="p-6">
                            <div class="bg-gray-50 rounded-lg p-4">
                                <pre class="text-xs text-gray-600 whitespace-pre-wrap">{{ JSON.stringify(payroll.calculation_details, null, 2) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-8">
                    <h3 class="text-lg font-medium text-gray-900">Payroll not found</h3>
                    <p class="mt-2 text-sm text-gray-500">The requested payroll record could not be found.</p>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const props = defineProps({
    payrollId: {
        type: [String, Number],
        required: true
    }
})

const payroll = ref(null)
const loading = ref(true)

const totalDeductions = computed(() => {
    if (!payroll.value) return 0
    return parseFloat(payroll.value.income_tax || 0) + 
           parseFloat(payroll.value.employee_ni || 0) + 
           parseFloat(payroll.value.employee_pension || 0) + 
           parseFloat(payroll.value.student_loan || 0) + 
           parseFloat(payroll.value.other_deductions || 0)
})

const totalEmployerCost = computed(() => {
    if (!payroll.value) return 0
    return parseFloat(payroll.value.gross_pay || 0) + 
           parseFloat(payroll.value.employer_ni || 0) + 
           parseFloat(payroll.value.employer_pension || 0)
})

const loadPayroll = async () => {
    try {
        loading.value = true
        const response = await fetch(`/api/payrolls/${props.payrollId}`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const data = await response.json()
            payroll.value = data.payroll
        } else {
            console.error('Failed to load payroll:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading payroll:', error)
    } finally {
        loading.value = false
    }
}

const downloadPayslip = async () => {
    try {
        const response = await fetch(`/api/payrolls/${props.payrollId}/payslip`, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            const blob = await response.blob()
            const url = window.URL.createObjectURL(blob)
            const a = document.createElement('a')
            a.href = url
            a.download = `payslip-${props.payrollId}.pdf`
            document.body.appendChild(a)
            a.click()
            window.URL.revokeObjectURL(url)
            document.body.removeChild(a)
        } else {
            alert('Error downloading payslip')
        }
    } catch (error) {
        console.error('Error downloading payslip:', error)
        alert('Error downloading payslip')
    }
}

const getInitials = (firstName, lastName) => {
    return (firstName?.charAt(0) || '') + (lastName?.charAt(0) || '')
}

const formatCurrency = (amount) => {
    if (!amount) return '0.00'
    return parseFloat(amount).toLocaleString('en-GB', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })
}

const formatDate = (date) => {
    if (!date) return ''
    return new Date(date).toLocaleDateString('en-GB')
}

const formatPayPeriod = (period) => {
    if (!period) return ''
    const [year, month] = period.split('-')
    const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
    return `${monthNames[parseInt(month) - 1]} ${year}`
}

const getStatusClass = (payroll) => {
    if (payroll.is_submitted_to_hmrc) {
        return 'bg-blue-100 text-blue-800'
    } else if (payroll.is_processed) {
        return 'bg-green-100 text-green-800'
    } else {
        return 'bg-yellow-100 text-yellow-800'
    }
}

const getStatusText = (payroll) => {
    if (payroll.is_submitted_to_hmrc) {
        return 'Submitted to HMRC'
    } else if (payroll.is_processed) {
        return 'Processed'
    } else {
        return 'Pending'
    }
}

onMounted(() => {
    loadPayroll()
})
</script> 