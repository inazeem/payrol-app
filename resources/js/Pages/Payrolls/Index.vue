<template>
    <Head title="Payrolls" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Payroll Management
                </h2>
                <div class="flex space-x-3">
                    <button 
                        @click="bulkCalculatePayroll"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md text-sm font-medium"
                    >
                        Bulk Process
                    </button>
                    <Link :href="route('payrolls.create')" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-md text-sm font-medium">
                        Process Payroll
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <!-- Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-6">
                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-indigo-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">£</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Total Gross Pay</dt>
                                        <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(summary.total_gross_pay) }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">£</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Total Net Pay</dt>
                                        <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(summary.total_net_pay) }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">£</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Total Tax</dt>
                                        <dd class="text-lg font-medium text-gray-900">£{{ formatCurrency(summary.total_tax) }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                                        <span class="text-white text-sm font-medium">#</span>
                                    </div>
                                </div>
                                <div class="ml-5 w-0 flex-1">
                                    <dl>
                                        <dt class="text-sm font-medium text-gray-500 truncate">Employees Paid</dt>
                                        <dd class="text-lg font-medium text-gray-900">{{ summary.total_employees }}</dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="bg-white shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Pay Period</label>
                                <input 
                                    v-model="filters.pay_period" 
                                    @input="debouncedFilter"
                                    type="month" 
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Employee</label>
                                <select 
                                    v-model="filters.employee_id" 
                                    @change="loadPayrolls"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Employees</option>
                                    <option v-for="employee in employees" :key="employee.id" :value="employee.id">
                                        {{ employee.full_name || `${employee.first_name} ${employee.last_name}` }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                <select 
                                    v-model="filters.status" 
                                    @change="loadPayrolls"
                                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                                >
                                    <option value="">All Status</option>
                                    <option value="processed">Processed</option>
                                    <option value="pending">Pending</option>
                                    <option value="submitted">Submitted to HMRC</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payrolls Table -->
                <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                    <div v-if="loading" class="text-center py-8">
                        <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600 mx-auto"></div>
                        <p class="mt-2 text-sm text-gray-500">Loading payrolls...</p>
                    </div>
                    <div v-else-if="payrolls.length === 0" class="text-center py-8">
                        <div class="mx-auto h-12 w-12 text-gray-400">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-medium text-gray-900">No payrolls found</h3>
                        <p class="mt-1 text-sm text-gray-500">Get started by processing payroll for your employees.</p>
                        <div class="mt-6">
                            <Link :href="route('payrolls.create')" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">
                                Process Payroll
                            </Link>
                        </div>
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pay Period</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pay Date</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Gross Pay</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Net Pay</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <tr v-for="payroll in payrolls" :key="payroll.id" class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="h-10 w-10 flex-shrink-0">
                                                <div class="h-10 w-10 rounded-full bg-indigo-500 flex items-center justify-center">
                                                    <span class="text-sm font-medium text-white">
                                                        {{ getInitials(payroll.employee?.first_name, payroll.employee?.last_name) }}
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">
                                                    {{ payroll.employee?.full_name || `${payroll.employee?.first_name} ${payroll.employee?.last_name}` }}
                                                </div>
                                                <div class="text-sm text-gray-500">{{ payroll.employee?.employee_number }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatPayPeriod(payroll.pay_period) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        {{ formatDate(payroll.pay_date) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        £{{ formatCurrency(payroll.gross_pay) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        £{{ formatCurrency(payroll.net_pay) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            getStatusClass(payroll)
                                        ]">
                                            {{ getStatusText(payroll) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <div class="flex space-x-2">
                                            <Link 
                                                :href="route('payrolls.show', payroll.id)" 
                                                class="text-indigo-600 hover:text-indigo-900"
                                            >
                                                View
                                            </Link>
                                            <button 
                                                @click="downloadPayslip(payroll.id)"
                                                class="text-green-600 hover:text-green-900"
                                            >
                                                Payslip
                                            </button>
                                            <button 
                                                v-if="!payroll.is_submitted_to_hmrc"
                                                @click="deletePayroll(payroll.id)"
                                                class="text-red-600 hover:text-red-900"
                                            >
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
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

const payrolls = ref([])
const employees = ref([])
const loading = ref(true)
const summary = ref({
    total_employees: 0,
    total_gross_pay: 0,
    total_net_pay: 0,
    total_tax: 0
})

const filters = ref({
    pay_period: '',
    employee_id: '',
    status: ''
})

const loadPayrolls = async () => {
    try {
        loading.value = true
        const params = new URLSearchParams()
        
        if (filters.value.pay_period) params.append('pay_period', filters.value.pay_period)
        if (filters.value.employee_id) params.append('employee_id', filters.value.employee_id)
        if (filters.value.status) params.append('status', filters.value.status)
        
        const response = await fetch(`/api/payrolls?${params.toString()}`, {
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
            payrolls.value = data.payrolls?.data || []
            employees.value = data.employees || []
            
            // Calculate summary
            summary.value = {
                total_employees: payrolls.value.length,
                total_gross_pay: payrolls.value.reduce((sum, p) => sum + parseFloat(p.gross_pay || 0), 0),
                total_net_pay: payrolls.value.reduce((sum, p) => sum + parseFloat(p.net_pay || 0), 0),
                total_tax: payrolls.value.reduce((sum, p) => sum + parseFloat(p.income_tax || 0), 0)
            }
        } else {
            console.error('Failed to load payrolls:', response.status, response.statusText)
        }
    } catch (error) {
        console.error('Error loading payrolls:', error)
    } finally {
        loading.value = false
    }
}

const bulkCalculatePayroll = async () => {
    if (!confirm('This will process payroll for all eligible employees. Continue?')) {
        return
    }
    
    try {
        const currentMonth = new Date().toISOString().slice(0, 7) // YYYY-MM format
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
                pay_period: currentMonth,
                pay_date: new Date().toISOString().split('T')[0]
            })
        })
        
        if (response.ok) {
            const data = await response.json()
            alert(`Bulk payroll processing completed. ${data.results?.length || 0} employees processed.`)
            loadPayrolls() // Reload the list
        } else {
            const error = await response.json()
            alert(`Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error in bulk calculation:', error)
        alert('Error processing bulk payroll')
    }
}

const downloadPayslip = async (payrollId) => {
    try {
        const response = await fetch(`/api/payrolls/${payrollId}/payslip`, {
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
            a.download = `payslip-${payrollId}.pdf`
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

const deletePayroll = async (payrollId) => {
    if (!confirm('Are you sure you want to delete this payroll record?')) {
        return
    }
    
    try {
        const response = await fetch(`/api/payrolls/${payrollId}`, {
            method: 'DELETE',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        
        if (response.ok) {
            loadPayrolls() // Reload the list
        } else {
            const error = await response.json()
            alert(`Error: ${error.message}`)
        }
    } catch (error) {
        console.error('Error deleting payroll:', error)
        alert('Error deleting payroll')
    }
}

// Debounced filter function
let filterTimeout
const debouncedFilter = () => {
    clearTimeout(filterTimeout)
    filterTimeout = setTimeout(() => {
        loadPayrolls()
    }, 300)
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
    // Convert YYYY-MM to Month YYYY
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
        return 'Submitted'
    } else if (payroll.is_processed) {
        return 'Processed'
    } else {
        return 'Pending'
    }
}

onMounted(() => {
    // Set default filter to current month
    filters.value.pay_period = new Date().toISOString().slice(0, 7)
    loadPayrolls()
})
</script> 