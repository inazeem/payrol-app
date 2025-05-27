<template>
    <Head title="Process Payroll" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Process Payroll
                </h2>
                <Link :href="route('payrolls.index')" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                    Back to Payrolls
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
                <!-- Processing Mode Selection -->
                <div class="bg-white shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Processing Mode</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div 
                                @click="processingMode = 'individual'"
                                :class="[
                                    'cursor-pointer rounded-lg border-2 p-4 transition-colors',
                                    processingMode === 'individual' 
                                        ? 'border-indigo-500 bg-indigo-50' 
                                        : 'border-gray-200 hover:border-gray-300'
                                ]"
                            >
                                <div class="flex items-center">
                                    <input 
                                        type="radio" 
                                        v-model="processingMode" 
                                        value="individual"
                                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                    >
                                    <div class="ml-3">
                                        <h4 class="text-sm font-medium text-gray-900">Individual Employee</h4>
                                        <p class="text-sm text-gray-500">Process payroll for a specific employee</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div 
                                @click="processingMode = 'bulk'"
                                :class="[
                                    'cursor-pointer rounded-lg border-2 p-4 transition-colors',
                                    processingMode === 'bulk' 
                                        ? 'border-indigo-500 bg-indigo-50' 
                                        : 'border-gray-200 hover:border-gray-300'
                                ]"
                            >
                                <div class="flex items-center">
                                    <input 
                                        type="radio" 
                                        v-model="processingMode" 
                                        value="bulk"
                                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300"
                                    >
                                    <div class="ml-3">
                                        <h4 class="text-sm font-medium text-gray-900">Bulk Processing</h4>
                                        <p class="text-sm text-gray-500">Process payroll for all eligible employees</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payroll Form -->
                <div class="bg-white shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <form @submit.prevent="processPayroll">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <!-- Pay Period -->
                                <div>
                                    <label for="pay_period" class="block text-sm font-medium text-gray-700 mb-2">
                                        Pay Period *
                                    </label>
                                    <input 
                                        id="pay_period"
                                        v-model="form.pay_period" 
                                        type="month" 
                                        required
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    >
                                    <p class="mt-1 text-sm text-gray-500">Select the month for payroll processing</p>
                                </div>

                                <!-- Pay Date -->
                                <div>
                                    <label for="pay_date" class="block text-sm font-medium text-gray-700 mb-2">
                                        Pay Date *
                                    </label>
                                    <input 
                                        id="pay_date"
                                        v-model="form.pay_date" 
                                        type="date" 
                                        required
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    >
                                    <p class="mt-1 text-sm text-gray-500">Date when employees will be paid</p>
                                </div>

                                <!-- Employee Selection (Individual Mode) -->
                                <div v-if="processingMode === 'individual'" class="md:col-span-2">
                                    <label for="employee_id" class="block text-sm font-medium text-gray-700 mb-2">
                                        Select Employee *
                                    </label>
                                    <select 
                                        id="employee_id"
                                        v-model="form.employee_id" 
                                        required
                                        class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                    >
                                        <option value="">Choose an employee...</option>
                                        <option v-for="employee in employees" :key="employee.id" :value="employee.id">
                                            {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }} 
                                            ({{ employee.employee_number }})
                                        </option>
                                    </select>
                                </div>

                                <!-- Bulk Processing Info -->
                                <div v-if="processingMode === 'bulk'" class="md:col-span-2">
                                    <div class="bg-blue-50 border border-blue-200 rounded-md p-4">
                                        <div class="flex">
                                            <div class="flex-shrink-0">
                                                <svg class="h-5 w-5 text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                            <div class="ml-3">
                                                <h3 class="text-sm font-medium text-blue-800">Bulk Processing</h3>
                                                <div class="mt-2 text-sm text-blue-700">
                                                    <p>This will process payroll for all active employees ({{ employees.filter(e => e.is_active).length }} employees).</p>
                                                    <p class="mt-1">Employees who already have payroll for this period will be skipped.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Preview Section -->
                            <div v-if="preview" class="mt-8 border-t pt-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Payroll Preview</h3>
                                <div v-if="processingMode === 'individual'" class="bg-gray-50 rounded-lg p-4">
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div>
                                            <dt class="text-sm font-medium text-gray-500">Employee</dt>
                                            <dd class="text-sm text-gray-900">{{ preview.employee?.full_name }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-sm font-medium text-gray-500">Gross Pay</dt>
                                            <dd class="text-sm text-gray-900">£{{ formatCurrency(preview.gross_pay) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-sm font-medium text-gray-500">Total Deductions</dt>
                                            <dd class="text-sm text-gray-900">£{{ formatCurrency(preview.total_deductions) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-sm font-medium text-gray-500">Net Pay</dt>
                                            <dd class="text-sm font-medium text-green-600">£{{ formatCurrency(preview.net_pay) }}</dd>
                                        </div>
                                    </div>
                                    
                                    <!-- Detailed Breakdown -->
                                    <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                                        <div>
                                            <h4 class="text-sm font-medium text-gray-700 mb-2">Tax & NI</h4>
                                            <div class="space-y-1 text-sm">
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Income Tax:</span>
                                                    <span>£{{ formatCurrency(preview.income_tax) }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Employee NI:</span>
                                                    <span>£{{ formatCurrency(preview.employee_ni) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-medium text-gray-700 mb-2">Pension</h4>
                                            <div class="space-y-1 text-sm">
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Employee:</span>
                                                    <span>£{{ formatCurrency(preview.employee_pension) }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Employer:</span>
                                                    <span>£{{ formatCurrency(preview.employer_pension) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-medium text-gray-700 mb-2">Other</h4>
                                            <div class="space-y-1 text-sm">
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Student Loan:</span>
                                                    <span>£{{ formatCurrency(preview.student_loan) }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-500">Other Deductions:</span>
                                                    <span>£{{ formatCurrency(preview.other_deductions) }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="mt-8 flex justify-between">
                                <button 
                                    type="button"
                                    @click="calculatePreview"
                                    :disabled="!canPreview || calculating"
                                    class="bg-gray-600 hover:bg-gray-700 disabled:bg-gray-400 text-white px-4 py-2 rounded-md text-sm font-medium"
                                >
                                    {{ calculating ? 'Calculating...' : 'Preview Calculation' }}
                                </button>
                                
                                <div class="flex space-x-3">
                                    <Link 
                                        :href="route('payrolls.index')" 
                                        class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-md text-sm font-medium"
                                    >
                                        Cancel
                                    </Link>
                                    <button 
                                        type="submit"
                                        :disabled="!canProcess || processing"
                                        class="bg-indigo-600 hover:bg-indigo-700 disabled:bg-indigo-400 text-white px-4 py-2 rounded-md text-sm font-medium"
                                    >
                                        {{ processing ? 'Processing...' : 'Process Payroll' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue'

const processingMode = ref('individual')
const employees = ref([])
const preview = ref(null)
const calculating = ref(false)
const processing = ref(false)

const form = ref({
    pay_period: new Date().toISOString().slice(0, 7), // Current month
    pay_date: new Date().toISOString().split('T')[0], // Today
    employee_id: ''
})

const canPreview = computed(() => {
    if (processingMode.value === 'individual') {
        return form.value.pay_period && form.value.pay_date && form.value.employee_id
    } else {
        return form.value.pay_period && form.value.pay_date
    }
})

const canProcess = computed(() => {
    return canPreview.value && (preview.value || processingMode.value === 'bulk')
})

const loadEmployees = async () => {
    try {
        const response = await fetch('/api/employees', {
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
            employees.value = data.data || []
        } else {
            console.error('Failed to load employees:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading employees:', error)
    }
}

const calculatePreview = async () => {
    if (!canPreview.value) return
    
    try {
        calculating.value = true
        preview.value = null
        
        if (processingMode.value === 'individual') {
            const response = await fetch('/api/payrolls/calculate', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    employee_id: form.value.employee_id,
                    pay_period: form.value.pay_period,
                    pay_date: form.value.pay_date
                })
            })
            
            if (response.ok) {
                const data = await response.json()
                preview.value = {
                    ...data.payroll,
                    employee: employees.value.find(e => e.id == form.value.employee_id),
                    total_deductions: parseFloat(data.payroll.income_tax || 0) + 
                                    parseFloat(data.payroll.employee_ni || 0) + 
                                    parseFloat(data.payroll.employee_pension || 0) + 
                                    parseFloat(data.payroll.student_loan || 0) + 
                                    parseFloat(data.payroll.other_deductions || 0)
                }
            } else {
                const error = await response.json()
                alert(`Error: ${error.message}`)
            }
        }
    } catch (error) {
        console.error('Error calculating preview:', error)
        alert('Error calculating payroll preview')
    } finally {
        calculating.value = false
    }
}

const processPayroll = async () => {
    if (!canProcess.value) return
    
    try {
        processing.value = true
        
        if (processingMode.value === 'individual') {
            const response = await fetch('/api/payrolls', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    employee_id: form.value.employee_id,
                    pay_period: form.value.pay_period,
                    pay_date: form.value.pay_date
                })
            })
            
            if (response.ok) {
                const data = await response.json()
                alert('Payroll processed successfully!')
                router.visit(route('payrolls.index'))
            } else {
                const error = await response.json()
                alert(`Error: ${error.message}`)
            }
        } else {
            // Bulk processing
            const response = await fetch('/api/payrolls/bulk-calculate', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    pay_period: form.value.pay_period,
                    pay_date: form.value.pay_date
                })
            })
            
            if (response.ok) {
                const data = await response.json()
                alert(`Bulk payroll processing completed. ${data.results?.length || 0} employees processed.`)
                router.visit(route('payrolls.index'))
            } else {
                const error = await response.json()
                alert(`Error: ${error.message}`)
            }
        }
    } catch (error) {
        console.error('Error processing payroll:', error)
        alert('Error processing payroll')
    } finally {
        processing.value = false
    }
}

const formatCurrency = (amount) => {
    if (!amount) return '0.00'
    return parseFloat(amount).toLocaleString('en-GB', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })
}

onMounted(() => {
    loadEmployees()
})
</script> 